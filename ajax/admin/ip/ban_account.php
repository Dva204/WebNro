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

$account_id = intval($_POST['account_id'] ?? 0);
$action = trim($_POST['action'] ?? '');

// Validate account ID
if ($account_id <= 0) {
    echo json_encode(['status' => false, 'message' => 'ID tài khoản không hợp lệ!']);
    exit();
}

// Validate action
if (!in_array($action, ['ban', 'unban'])) {
    echo json_encode(['status' => false, 'message' => 'Hành động không hợp lệ!']);
    exit();
}

$db = $CVH->connect_db();

// Xác định giá trị ban mới
$ban_value = ($action === 'ban') ? 1 : 0;

// Cập nhật trạng thái ban cho tài khoản
$update_query = "UPDATE account SET ban = $ban_value WHERE id = $account_id";
$result = mysqli_query($db, $update_query);

if ($result) {
    $affected_rows = mysqli_affected_rows($db);
    
    if ($affected_rows > 0) {
        // Lấy thông tin tài khoản để hiển thị
        $account_query = mysqli_query($db, "SELECT username FROM account WHERE id = $account_id");
        $account = mysqli_fetch_assoc($account_query);
        $username = $account['username'] ?? 'Unknown';
        
        $message = $action === 'ban' 
            ? "Đã ban thành công tài khoản: $username" 
            : "Đã unban thành công tài khoản: $username";
        
        echo json_encode([
            'status' => true, 
            'message' => $message
        ]);
    } else {
        echo json_encode([
            'status' => false, 
            'message' => 'Không có thay đổi nào. Tài khoản có thể đã ở trạng thái mong muốn.'
        ]);
    }
} else {
    echo json_encode([
        'status' => false, 
        'message' => 'Lỗi database: ' . mysqli_error($db)
    ]);
}
?>