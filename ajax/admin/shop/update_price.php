<?php
/**
 * update_price.php
 * Updates type_sell and cost for an item_shop row
 * POST: item_id, type_sell, cost
 */
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode(['status' => false, 'message' => 'Forbidden']);
    exit;
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

header('Content-Type: application/json');

// Auth
if (!$user || empty($user['is_admin'])) {
    echo json_encode(['status' => false, 'message' => 'Không có quyền truy cập!']);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => false, 'message' => 'Method không hợp lệ!']);
    exit;
}

$item_shop_id = intval($_POST['item_id']   ?? 0);
$type_sell    = intval($_POST['type_sell'] ?? 0);
$cost         = intval($_POST['cost']      ?? 0);

if ($item_shop_id <= 0) {
    echo json_encode(['status' => false, 'message' => 'ID item shop không hợp lệ!']);
    exit;
}

if ($cost < 0) {
    echo json_encode(['status' => false, 'message' => 'Giá không được âm!']);
    exit;
}

$db   = $CVH->connect_db();
$item = mysqli_fetch_assoc(mysqli_query($db, "SELECT id FROM item_shop WHERE id = $item_shop_id"));
if (!$item) {
    echo json_encode(['status' => false, 'message' => 'Item shop không tồn tại!']);
    exit;
}

$sql = "UPDATE item_shop SET type_sell = $type_sell, cost = $cost WHERE id = $item_shop_id";
$res = mysqli_query($db, $sql);

if (!$res) {
    echo json_encode(['status' => false, 'message' => 'Lỗi DB: ' . mysqli_error($db)]);
    exit;
}

echo json_encode(['status' => true, 'message' => 'Cập nhật giá thành công!']);