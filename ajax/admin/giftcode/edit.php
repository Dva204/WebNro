<?php
if (empty($_SERVER['HTTP_REFERER'])) {
    header('HTTP/1.0 403 Forbidden');
    echo "Forbidden: You don't have permission to access this resource.";
    exit();
}
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";
header('Content-Type: application/json; charset=utf-8');
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $CVH->Ex(false, "Phương thức không hợp lệ!");
    exit();
}
if (empty($user) || empty($user['is_admin'])) {
    $CVH->Ex(false, "Bạn không có quyền thực hiện thao tác này!");
    exit();
}
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $CVH->Ex(false, "CSRF token không hợp lệ!");
    exit();
}
{
    if ($_POST['type'] === 'Add') {

    $id = abs(intval($_POST['id']));
    $expires = trim($_POST['number']); // nhận ngày từ input

    if ($id <= 0 || empty($expires)) {
        $CVH->Ex(false, "Dữ liệu không hợp lệ!");
        exit();
    }

    // Chuẩn hóa datetime
    // Nếu admin nhập dạng YYYY-MM-DD
    if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $expires)) {
        $expires_at = $expires . ' 23:59:59';
    } else {
        $expires_at = $expires;
    }

    $table = 'gift_codes';
    $data = [
        'expires_at' => $expires_at,
        'updated_at' => date('Y-m-d H:i:s')
    ];
    $where = "`id` = '{$id}'";

    $CVH->update($table, $data, $where);
    $CVH->Ex(true, "Cập nhật ngày hết hạn thành công!");
    exit();
}

}
?>