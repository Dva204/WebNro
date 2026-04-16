<?php
// Allow AJAX requests (no Referer) but block direct browser navigation
if (empty($_SERVER['HTTP_REFERER']) && empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('HTTP/1.0 403 Forbidden');
    exit();
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";
header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $CVH->Ex(false, "Phương thức không hợp lệ!");
}
if (empty($user) || empty($user['is_admin'])) {
    $CVH->Ex(false, "Bạn không có quyền thực hiện thao tác này!");
}
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $CVH->Ex(false, "CSRF token không hợp lệ!");
}

if (!isset($_POST['type']) || $_POST['type'] !== 'Del_Gift' || !isset($_POST['id'])) {
    $CVH->Ex(false, "Thiếu thông tin cần thiết!");
}

$id = abs(intval($_POST['id']));
if ($id <= 0) {
    $CVH->Ex(false, "ID không hợp lệ!");
}

$conn = $CVH->connect_db();

// Kiểm tra tồn tại — bảng đúng: giftcode
$check = mysqli_query($conn, "SELECT id, `Delete` FROM `giftcode` WHERE `id` = {$id} LIMIT 1");
if (mysqli_num_rows($check) === 0) {
    $CVH->Ex(false, "Giftcode không tồn tại!");
}

$row = mysqli_fetch_assoc($check);
if ((int)$row['Delete'] === 1) {
    $CVH->Ex(false, "Giftcode này đã bị xóa trước đó!");
}

// Soft-delete: set Delete = 1 (giữ lịch sử listUser)
$update = mysqli_query($conn, "UPDATE `giftcode` SET `Delete` = 1 WHERE `id` = {$id}");

if ($update && mysqli_affected_rows($conn) > 0) {
    $CVH->Ex(true, "Xóa giftcode thành công!");
} else {
    $error = mysqli_error($conn);
    $errno = mysqli_errno($conn);
    $CVH->Ex(false, "Có lỗi khi xóa giftcode: " . ($error ?: "Không rõ nguyên nhân") . " (Error: {$errno})");
}