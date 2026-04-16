<?php
/**
 * add_option.php  – add a single option to item_shop_option
 */
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode(['status'=>false,'message'=>'Forbidden']); exit;
}
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

if (empty($user['is_admin'])) {
    echo json_encode(['status'=>false,'message'=>'Không có quyền']); exit;
}

$item_shop_id = intval($_POST['item_shop_id'] ?? 0);
$option_id    = intval($_POST['option_id']    ?? 0);
$param        = intval($_POST['param']        ?? 0);

if ($item_shop_id <= 0 || $option_id <= 0) {
    echo json_encode(['status'=>false,'message'=>'Dữ liệu không hợp lệ']); exit;
}

// Check duplicate
$exists = $CVH->get_row("SELECT 1 FROM item_shop_option WHERE item_shop_id=$item_shop_id AND option_id=$option_id");
if ($exists) {
    echo json_encode(['status'=>false,'message'=>'Option này đã tồn tại cho item!']); exit;
}

$db  = $CVH->connect_db();
$sql = "INSERT INTO item_shop_option (item_shop_id, option_id, param) VALUES ($item_shop_id, $option_id, $param)";
$res = mysqli_query($db, $sql);

if ($res) {
    echo json_encode(['status'=>true,'message'=>'Đã thêm option thành công']);
} else {
    echo json_encode(['status'=>false,'message'=>'Lỗi DB: ' . mysqli_error($db)]);
}