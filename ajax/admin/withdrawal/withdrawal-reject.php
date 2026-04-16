<?php
// Kiểm tra HTTP referer
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Forbidden'
    ]);
    exit;
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

/* ===== CHECK ADMIN LOGIN ===== */
if (empty($user) || empty($user['is_admin'])) {
    echo json_encode([
        'status' => false,
        'message' => 'Bạn chưa đăng nhập admin'
    ]);
    exit;
}

/* ===== VALIDATE REQUEST ===== */
if (!isset($_POST['action']) || $_POST['action'] !== 'reject') {
    echo json_encode([
        'status' => false,
        'message' => 'Request không hợp lệ'
    ]);
    exit;
}

/* ===== VALIDATE ID ===== */
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode([
        'status' => false,
        'message' => 'ID không hợp lệ'
    ]);
    exit;
}

/* ===== VALIDATE NOTE (REQUIRED FOR REJECTION) ===== */
$note = isset($_POST['note']) ? trim($_POST['note']) : '';

if (empty($note)) {
    echo json_encode([
        'status' => false,
        'message' => 'Vui lòng nhập lý do từ chối'
    ]);
    exit;
}

if (strlen($note) < 10) {
    echo json_encode([
        'status' => false,
        'message' => 'Lý do từ chối phải có ít nhất 10 ký tự'
    ]);
    exit;
}

if (strlen($note) > 500) {
    echo json_encode([
        'status' => false,
        'message' => 'Lý do từ chối không được vượt quá 500 ký tự'
    ]);
    exit;
}

/* ===== CHECK WITHDRAWAL REQUEST EXISTS AND STATUS ===== */
$withdrawal = $CVH->get_row("
    SELECT w.*, a.username, a.vnd
    FROM withdrawal_request w
    JOIN account a ON a.id = w.account_id
    WHERE w.id = $id
");

if (!$withdrawal) {
    echo json_encode([
        'status' => false,
        'message' => 'Yêu cầu rút tiền không tồn tại hoặc đã bị xóa'
    ]);
    exit;
}

/* ===== CHECK STATUS ===== */
if ($withdrawal['status'] != 0) {
    $status_text = $withdrawal['status'] == 1 ? 'đã được duyệt' : 'đã bị từ chối';
    echo json_encode([
        'status' => false,
        'message' => "Yêu cầu rút tiền này $status_text trước đó"
    ]);
    exit;
}

/* ===== UPDATE WITHDRAWAL STATUS AND REFUND ===== */
$conn = $CVH->connect_db();

// Prepare note for database
$note_safe = mysqli_real_escape_string($conn, $note);

// Start transaction
mysqli_begin_transaction($conn);

try {
    // Update withdrawal request status
    $update_sql = "
        UPDATE withdrawal_request 
        SET status = 2, 
            updated_at = NOW(),
            note = '$note_safe'
        WHERE id = $id AND status = 0 
        LIMIT 1
    ";
    
    $update_result = mysqli_query($conn, $update_sql);
    
    if (!$update_result) {
        throw new Exception('Không thể cập nhật trạng thái: ' . mysqli_error($conn));
    }
    
    $affected_rows = mysqli_affected_rows($conn);
    
    if ($affected_rows == 0) {
        throw new Exception('Không có thay đổi nào được thực hiện. Yêu cầu có thể đã được xử lý bởi admin khác');
    }
    
    // Refund money back to user account
    $refund_sql = "
        UPDATE account 
        SET vnd = vnd + {$withdrawal['amount']} 
        WHERE id = {$withdrawal['account_id']} 
        LIMIT 1
    ";
    
    $refund_result = mysqli_query($conn, $refund_sql);
    
    if (!$refund_result) {
        throw new Exception('Không thể hoàn tiền: ' . mysqli_error($conn));
    }
    
    // Commit transaction
    mysqli_commit($conn);
    
    /* ===== SUCCESS RESPONSE ===== */
    echo json_encode([
        'status' => true,
        'message' => 'Đã từ chối yêu cầu và hoàn tiền thành công!',
        'data' => [
            'withdrawal_id' => $id,
            'username' => $withdrawal['username'],
            'amount' => $withdrawal['amount'],
            'refunded' => true,
            'rejected_by' => $user['username'],
            'rejected_at' => date('Y-m-d H:i:s'),
            'reason' => $note
        ]
    ]);
    
} catch (Exception $e) {
    // Rollback on error
    mysqli_rollback($conn);
    
    echo json_encode([
        'status' => false,
        'message' => $e->getMessage()
    ]);
}

exit;