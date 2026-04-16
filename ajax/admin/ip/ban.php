<?php
// Tắt output buffering
if (ob_get_level()) {
    ob_end_clean();
}

header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

// Kiểm tra quyền admin
if (!$user['is_admin']) {
    echo json_encode(['status' => false, 'message' => 'Bạn không có quyền truy cập!']);
    exit();
}

// Kiểm tra quyền IP Manager
if (!$user['is_super_admin']) {
    echo json_encode(['status' => false, 'message' => 'Bạn không có quyền quản lý IP!']);
    exit();
}

// Kiểm tra CSRF token
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo json_encode(['status' => false, 'message' => 'CSRF token không hợp lệ']);
    exit();
}

$ip = trim($_POST['ip'] ?? '');
$action = trim($_POST['action'] ?? '');

// Validate IP address
if (empty($ip) || !filter_var($ip, FILTER_VALIDATE_IP)) {
    echo json_encode(['status' => false, 'message' => 'IP không hợp lệ!']);
    exit();
}

// Validate action
if (!in_array($action, ['ban', 'unban'])) {
    echo json_encode(['status' => false, 'message' => 'Hành động không hợp lệ!']);
    exit();
}

$db = $CVH->connect_db();
$ip_escaped = mysqli_real_escape_string($db, $ip);

// Xác định giá trị ban mới
$ban_value = ($action === 'ban') ? 1 : 0;

// Cập nhật trạng thái ban cho tất cả tài khoản có IP này
$update_query = "UPDATE account SET ban = $ban_value WHERE ip_address = '$ip_escaped'";
$result = mysqli_query($db, $update_query);

if ($result) {
    $affected_rows = mysqli_affected_rows($db);
    
    if ($affected_rows > 0) {
        $message = $action === 'ban' 
            ? "Đã ban thành công $affected_rows tài khoản sử dụng IP $ip" 
            : "Đã unban thành công $affected_rows tài khoản sử dụng IP $ip";
        
        echo json_encode([
            'status' => true, 
            'message' => $message,
            'affected_rows' => $affected_rows
        ]);
    } else {
        echo json_encode([
            'status' => false, 
            'message' => 'Không có tài khoản nào bị ảnh hưởng. IP này có thể không có tài khoản hoặc đã ở trạng thái mong muốn.'
        ]);
    }
} else {
    echo json_encode([
        'status' => false, 
        'message' => 'Lỗi database: ' . mysqli_error($db)
    ]);
}
?>