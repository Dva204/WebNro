<?php
/**
 * delete_option.php – remove a single option from item_shop_option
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

if ($item_shop_id <= 0 || $option_id <= 0) {
    echo json_encode(['status'=>false,'message'=>'Dữ liệu không hợp lệ']); exit;
}

$db  = $CVH->connect_db();
$res = mysqli_query($db, "DELETE FROM item_shop_option WHERE item_shop_id=$item_shop_id AND option_id=$option_id LIMIT 1");

if ($res && mysqli_affected_rows($db) > 0) {
    echo json_encode(['status'=>true,'message'=>'Đã xóa option']);
} else {
    echo json_encode(['status'=>false,'message'=>'Không tìm thấy option hoặc lỗi DB']);
}