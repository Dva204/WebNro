<?php
// Không chặn khi thiếu Referer để tránh lỗi AJAX trên một số thiết bị
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";
header('Content-Type: application/json; charset=utf-8');

if (empty($user) || empty($user['is_admin'])) {
    echo json_encode(["status" => false, "message" => "Bạn không có quyền!"]);
    exit();
}

$itemId = isset($_GET['item']) ? abs(intval($_GET['item'])) : 0;
if ($itemId <= 0) {
    echo json_encode(["status" => false, "message" => "Thiếu item id"]);
    exit();
}


exit();
?>


