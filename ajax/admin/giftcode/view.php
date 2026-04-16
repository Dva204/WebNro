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
    $CVH->Ex(false, "Bạn không có quyền!");
}
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $CVH->Ex(false, "CSRF token không hợp lệ!");
}

$id = isset($_POST['id']) ? abs(intval($_POST['id'])) : 0;
if ($id <= 0) {
    $CVH->Ex(false, "ID không hợp lệ!");
}

// Use intval inline to ensure no SQL injection via $id
$gift = $CVH->get_row("SELECT * FROM `giftcode` WHERE `id` = " . intval($id) . " AND `Delete` = 0 LIMIT 1");

if (!$gift) {
    $CVH->Ex(false, "Không tìm thấy giftcode!");
}

// Tính số lượt đã dùng từ listUser
$usedCount = 0;
if (!empty($gift['listUser'])) {
    $lu = json_decode($gift['listUser'], true);
    $usedCount = is_array($lu) ? count($lu) : 0;
}
$gift['used_count'] = $usedCount;

// Decode listItem for clean JSON output (avoid double-encoded string)
if (!empty($gift['listItem']) && is_string($gift['listItem'])) {
    $decoded = json_decode($gift['listItem'], true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $gift['listItem'] = $decoded;
    }
}

// Decode itemoption the same way
if (!empty($gift['itemoption']) && is_string($gift['itemoption'])) {
    $decoded = json_decode($gift['itemoption'], true);
    if (json_last_error() === JSON_ERROR_NONE) {
        $gift['itemoption'] = $decoded;
    }
}

echo json_encode([
    "status" => true,
    "data"   => $gift
], JSON_UNESCAPED_UNICODE);