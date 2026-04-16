<?php
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Forbidden'
    ]);
    exit;
}
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

if (!isset($user) || $user['is_admin'] != 1) {
    echo json_encode([
        'status' => false,
        'message' => 'Bạn không phải là admin'
    ]);
    exit;
}

/* ===== VALIDATE ===== */
$temp_id   = intval($_POST['item']      ?? 0);
$tab_id    = intval($_POST['tab_id']    ?? 0);
// BUG FIX: Frontend gửi type_sell + cost, không phải gold/gem
$type_sell = intval($_POST['type_sell'] ?? 0);
$cost      = intval($_POST['cost']      ?? 0);
$is_sell   = isset($_POST['is_sell'])   ? 1 : 0;
$is_new    = isset($_POST['is_new'])    ? 1 : 0;

if ($temp_id <= 0 || $tab_id <= 0) {
    echo json_encode([
        'status'  => false,
        'message' => 'Thiếu dữ liệu item'
    ]);
    exit;
}

if ($cost < 0) {
    echo json_encode([
        'status'  => false,
        'message' => 'Giá không được âm'
    ]);
    exit;
}

/* ===== INSERT item_shop ===== */
$item_shop_data = [
    'tab_id'      => $tab_id,
    'temp_id'     => $temp_id,
    'type_sell'   => $type_sell,   // BUG FIX: đúng tên cột
    'cost'        => $cost,        // BUG FIX: đúng tên cột
    'is_new'      => $is_new,
    'is_sell'     => $is_sell,
    'create_time' => date('Y-m-d H:i:s')
];

$item_shop_id = $CVH->insertId('item_shop', $item_shop_data);

if (!$item_shop_id) {
    echo json_encode([
        'status'  => false,
        'message' => 'Không thể thêm item vào shop'
    ]);
    exit;
}

/* ===== INSERT OPTIONS ===== */
$option_ids = $_POST['option_id']     ?? [];
$params     = $_POST['param_option']  ?? [];
$options_added = 0;
$db = $CVH->connect_db();

if (is_array($option_ids) && count($option_ids) > 0) {
    foreach ($option_ids as $i => $opt_id) {
        if (empty($opt_id) || trim($opt_id) === '' || $opt_id === '0') {
            continue;
        }

        // BUG FIX: escape tất cả giá trị trước khi đưa vào SQL
        $option_id_safe = intval($opt_id);
        $param_safe     = isset($params[$i]) && $params[$i] !== '' ? intval($params[$i]) : 0;
        $isid_safe      = intval($item_shop_id);

        $sql    = "INSERT INTO item_shop_option (item_shop_id, option_id, param)
                   VALUES ($isid_safe, $option_id_safe, $param_safe)";
        $result = mysqli_query($db, $sql);

        if ($result) {
            $options_added++;
        } else {
            error_log("Failed to add option $option_id_safe: " . mysqli_error($db));
        }
    }
}

/* ===== DONE ===== */
echo json_encode([
    'status'       => true,
    'message'      => 'Thêm item vào shop thành công! (' . $options_added . ' options)',
    'item_shop_id' => $item_shop_id,
    'options_count'=> $options_added
]);
exit;