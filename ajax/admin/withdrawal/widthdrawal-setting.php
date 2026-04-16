<?php
/**
 * Withdrawal Settings Handler
 * Matches your system's mysqli pattern
 */

// Check HTTP referer
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Forbidden'
    ]);
    exit;
}

header('Content-Type: application/json');

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

/* ===== CHECK ADMIN LOGIN ===== */
if (empty($user) || empty($user['is_super_admin'])) {
    echo json_encode([
        'status' => false,
        'message' => 'Không có quyền'
    ]);
    exit;
}

/* ===== GET POST DATA ===== */
$key = isset($_POST['key']) ? trim($_POST['key']) : '';
$value = isset($_POST['value']) ? trim($_POST['value']) : '';

/* ===== VALIDATE KEY ===== */
$allow_keys = ['open_withdrawal_request', 'bonus_withdrawal'];

if (!in_array($key, $allow_keys)) {
    echo json_encode([
        'status' => false,
        'message' => 'Key không hợp lệ'
    ]);
    exit;
}

/* ===== VALIDATE VALUE ===== */
if ($key === 'open_withdrawal_request' && !in_array($value, ['0', '1'])) {
    echo json_encode([
        'status' => false,
        'message' => 'Giá trị phải là 0 hoặc 1'
    ]);
    exit;
}

if ($key === 'bonus_withdrawal' && (!is_numeric($value) || $value < 0 || $value > 100)) {
    echo json_encode([
        'status' => false,
        'message' => 'Bonus phải từ 0-100'
    ]);
    exit;
}

/* ===== UPDATE SETTING ===== */
$conn = $CVH->connect_db();

// Escape values for safety
$key_safe = mysqli_real_escape_string($conn, $key);
$value_safe = mysqli_real_escape_string($conn, $value);

// Check if setting exists
$check_sql = "SELECT id, value FROM settings WHERE key_name = '$key_safe'";
$check_result = mysqli_query($conn, $check_sql);

if (!$check_result) {
    echo json_encode([
        'status' => false,
        'message' => 'Lỗi khi kiểm tra cài đặt: ' . mysqli_error($conn)
    ]);
    exit;
}

if (mysqli_num_rows($check_result) > 0) {
    // Update existing setting
    $update_sql = "UPDATE settings SET value = '$value_safe', updated_at = NOW() WHERE key_name = '$key_safe'";
    $result = mysqli_query($conn, $update_sql);
} else {
    // Insert new setting
    $insert_sql = "INSERT INTO settings (key_name, value, updated_at) VALUES ('$key_safe', '$value_safe', NOW())";
    $result = mysqli_query($conn, $insert_sql);
}

if ($result) {
    // Create friendly message
    if ($key === 'open_withdrawal_request') {
        $msg = $value == 1 ? 'Đã mở chức năng rút tiền' : 'Đã đóng chức năng rút tiền';
    } else {
        $msg = 'Đã cập nhật bonus rút tiền: ' . $value . '%';
    }
    
    echo json_encode([
        'status' => true,
        'message' => $msg
    ]);
} else {
    echo json_encode([
        'status' => false,
        'message' => 'Cập nhật thất bại: ' . mysqli_error($conn)
    ]);
}

mysqli_close($conn);
exit;