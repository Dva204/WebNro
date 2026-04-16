<?php
// Block direct browser navigation but allow AJAX requests (XMLHttpRequest)
if (empty($_SERVER['HTTP_REFERER']) && empty($_SERVER['HTTP_X_REQUESTED_WITH'])) {
    header('HTTP/1.0 403 Forbidden');
    exit();
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";
header('Content-Type: application/json; charset=utf-8');

// METHOD + ADMIN + CSRF
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    $CVH->Ex(false, "Phương thức không hợp lệ!");
}
if (empty($user) || empty($user['is_admin'])) {
    $CVH->Ex(false, "Bạn không có quyền!");
}
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
    $CVH->Ex(false, "CSRF token không hợp lệ!");
}

// Validate cơ bản
if (empty($_POST['code'])) {
    $CVH->Ex(false, "Thiếu mã giftcode!");
}
if (empty($_POST['items']) || !is_array($_POST['items'])) {
    $CVH->Ex(false, "Phải có ít nhất 1 vật phẩm!");
}

$code    = trim($_POST['code']);
// Cột DB: expired (datetime)
$expired = !empty($_POST['expired']) ? $_POST['expired'] . " 23:59:59" : "3000-01-01 23:59:59";

$limit   = isset($_POST['limit']) ? max(0, intval($_POST['limit'])) : 1000;

// Kiểm tra trùng mã — bảng đúng: giftcode
$conn = $CVH->connect_db();
$checkCode = mysqli_query($conn, "SELECT id FROM `giftcode` WHERE `code` = '" . mysqli_real_escape_string($conn, $code) . "' AND `Delete` = 0 LIMIT 1");
if (mysqli_num_rows($checkCode) > 0) {
    $CVH->Ex(false, "Mã giftcode đã tồn tại!");
}

// Build listItem array — tên cột DB: listItem
$listItem   = [];
$allOptions = [];

foreach ($_POST['items'] as $itemData) {
    if (empty($itemData['id'])) continue;

    $itemId   = intval($itemData['id']);
    $quantity = isset($itemData['quantity']) ? max(1, intval($itemData['quantity'])) : 1;

    // Build options cho từng item — lưu vào cột itemoption
    $options = [];
    if (!empty($itemData['options']) && is_array($itemData['options'])) {
        foreach ($itemData['options'] as $optData) {
            // Skip if id is missing, empty string, or not numeric
            if (!isset($optData['id']) || $optData['id'] === '' || !is_numeric($optData['id'])) continue;
            $opt = [
                "id"    => intval($optData['id']),
                "param" => intval($optData['param'] ?? 0)
            ];
            $options[]    = $opt;
            $allOptions[] = $opt;
        }
    }

    $listItem[] = [
        "id"       => $itemId,
        "quantity" => $quantity,
        "options"  => $options
    ];
}

if (empty($listItem)) {
    $CVH->Ex(false, "Không có vật phẩm hợp lệ!");
}

// Insert vào bảng giftcode với đúng tên cột
$listItemJson  = json_encode($listItem, JSON_UNESCAPED_UNICODE);
$allOptionsJson = json_encode($allOptions, JSON_UNESCAPED_UNICODE);
$createDate    = date('Y-m-d H:i:s');
$expiredVal    = $expired ? "'" . mysqli_real_escape_string($conn, $expired) . "'" : "NULL";

$sql = "INSERT INTO `giftcode`
        (`type`, `code`, `Delete`, `limit`, `listUser`, `listItem`, `bagCount`, `itemoption`, `create_date`, `expired`)
        VALUES
        (1,
         '" . mysqli_real_escape_string($conn, $code) . "',
         0,
         " . intval($limit) . ",
         '[]',
         '" . mysqli_real_escape_string($conn, $listItemJson) . "',
         " . count($listItem) . ",
         '[]',
         '" . mysqli_real_escape_string($conn, $createDate) . "',
         $expiredVal
        )";

$insert = mysqli_query($conn, $sql);

if ($insert && mysqli_affected_rows($conn) > 0) {
    $CVH->Ex(true, "Thêm giftcode thành công!");
} else {
    $dbError = mysqli_error($conn) ?: "mysqli_affected_rows = " . mysqli_affected_rows($conn);
    $CVH->Ex(false, "Lỗi DB: " . $dbError);
}