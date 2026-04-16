<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

/* Check quyền */
if (!$user['is_admin'] || !$user['is_super_admin']) {
    echo json_encode(['status' => false, 'message' => 'Không có quyền']);
    exit;
}

/* Params */
$q       = isset($_GET['q'])      ? trim($_GET['q'])           : '';
$type    = isset($_GET['type']) && $_GET['type'] !== '' ? intval($_GET['type']) : null;
$minId   = isset($_GET['min_id']) ? intval($_GET['min_id'])    : 0;
$inShop  = isset($_GET['in_shop'])  ? $_GET['in_shop']         : '';   // '' | '1' | '0'
$isSell  = isset($_GET['is_sell'])  ? $_GET['is_sell']         : '';   // '' | '1' | '0'
$page    = isset($_GET['page'])   ? max(1, intval($_GET['page'])) : 1;
$perPage = 30;

$db = $CVH->connect_db();

/* WHERE base */
$WHERE = "WHERE it.id >= " . intval($minId);

if ($type !== null) {
    $WHERE .= " AND it.TYPE = " . intval($type);
}

if ($q !== '') {
    $esc = mysqli_real_escape_string($db, $q);
    if (ctype_digit($q)) {
        $WHERE .= " AND (it.id = " . intval($q) . " OR it.NAME LIKE '%$esc%')";
    } else {
        $WHERE .= " AND (it.NAME LIKE '%$esc%' OR it.description LIKE '%$esc%')";
    }
}

/* Lọc theo in_shop (có trong item_shop hay không) */
if ($inShop === '1') {
    $WHERE .= " AND ish.temp_id IS NOT NULL";
} elseif ($inShop === '0') {
    $WHERE .= " AND ish.temp_id IS NULL";
}

/* Lọc theo is_sell (chỉ có ý nghĩa khi item đang trong shop) */
if ($isSell === '1') {
    $WHERE .= " AND ish.is_sell = 1";
} elseif ($isSell === '0') {
    $WHERE .= " AND ish.is_sell = 0";
}

/* JOIN với item_shop (lấy bản ghi shop đầu tiên nếu có nhiều) */
$JOIN = "LEFT JOIN (
    SELECT temp_id,
           MIN(id)      AS shop_id,
           MIN(is_sell) AS is_sell,
           MIN(cost)    AS cost,
           MIN(tab_id)  AS tab_id,
           MIN(type_sell) AS type_sell,
           MIN(is_new)  AS is_new,
           MIN(icon_spec) AS icon_spec
    FROM item_shop
    GROUP BY temp_id
) ish ON ish.temp_id = it.id
LEFT JOIN item_template it2 ON it2.icon_id = ish.icon_spec AND ish.icon_spec > 0";

/* COUNT tong (toan bo ket qua theo filter, khong phan trang) */
$countSql = "SELECT
    COUNT(*) AS total,
    SUM(CASE WHEN ish.shop_id IS NOT NULL AND ish.is_sell = 1 THEN 1 ELSE 0 END) AS total_selling,
    SUM(CASE WHEN ish.shop_id IS NOT NULL AND ish.is_sell = 0 THEN 1 ELSE 0 END) AS total_paused,
    SUM(CASE WHEN ish.shop_id IS NULL THEN 1 ELSE 0 END) AS total_noshop
FROM item_template it
$JOIN
$WHERE";
$countRes     = mysqli_query($db, $countSql);
$total        = 0;
$totalSelling = 0;
$totalPaused  = 0;
$totalNoShop  = 0;
if ($countRes) {
    $row          = mysqli_fetch_assoc($countRes);
    $total        = (int)$row['total'];
    $totalSelling = (int)$row['total_selling'];
    $totalPaused  = (int)$row['total_paused'];
    $totalNoShop  = (int)$row['total_noshop'];
}

/* DATA */
$offset = ($page - 1) * $perPage;

$sql = "
    SELECT
        it.id,
        it.TYPE,
        it.gender,
        it.NAME,
        it.description,
        it.icon_id,
        it.part,
        it.is_up_to_up,
        it.power_require,
        it.gold,
        it.gem,
        it.head,
        it.body,
        it.leg,
        CASE WHEN ish.shop_id IS NOT NULL THEN 1 ELSE 0 END AS in_shop,
        IFNULL(ish.is_sell, -1)    AS shop_is_sell,
        IFNULL(ish.cost, 0)        AS shop_cost,
        IFNULL(ish.tab_id, 0)      AS shop_tab_id,
        IFNULL(ish.type_sell, 0)   AS shop_type_sell,
        IFNULL(ish.is_new, 0)      AS shop_is_new,
        IFNULL(ish.shop_id, 0)     AS shop_id,
        IFNULL(ish.icon_spec, 0)   AS shop_icon_spec,
        IFNULL(it2.NAME, '')       AS shop_spec_name
    FROM item_template it
    $JOIN
    $WHERE
    ORDER BY it.id ASC
    LIMIT $perPage OFFSET $offset
";

$res   = mysqli_query($db, $sql);
$items = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $items[] = $row;
    }
}

echo json_encode([
    'status'        => true,
    'items'         => $items,
    'page'          => $page,
    'per_page'      => $perPage,
    'total'         => $total,
    'total_selling' => $totalSelling,
    'total_paused'  => $totalPaused,
    'total_noshop'  => $totalNoShop,
]);