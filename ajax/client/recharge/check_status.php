<?php
/**
 * Check Transaction Status
 * Allows users to check the status of their recharge transactions
 */

header('Content-Type: application/json');
require_once '../../../includes/functions.php';
require_once '../../../includes/autoload.php';

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

try {
    // Check if user is logged in
    if (!is_logged_in()) {
        throw new Exception('Vui lòng đăng nhập để kiểm tra trạng thái.');
    }

    // Get logged in user
    $user = get_logged_in_user();
    if (!$user) {
        throw new Exception('Không thể xác thực người dùng.');
    }

    // Get request ID or transaction ID
    $request_id = isset($_GET['request_id']) ? trim($_GET['request_id']) : '';
    $trans_type = isset($_GET['type']) ? trim($_GET['type']) : 'card'; // card or bank

    if (empty($request_id)) {
        throw new Exception('Vui lòng cung cấp mã giao dịch.');
    }

    // Get database connection
    global $pdo;

    $transaction_data = null;

    // Check based on transaction type
    if ($trans_type === 'card') {
        // Check in topup table
        $stmt = $pdo->prepare("
            SELECT 
                id,
                request_id,
                status,
                vnd as amount,
                username,
                seri,
                code,
                loaithe as card_type,
                time as created_at
            FROM topup 
            WHERE request_id = ? AND username = ?
        ");
        $stmt->execute([$request_id, $user['username']]);
        $transaction_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($transaction_data) {
            $transaction_data['type'] = 'card';
            $transaction_data['amount_formatted'] = number_format($transaction_data['amount']) . 'đ';
        }

    } elseif ($trans_type === 'bank') {
        // Check in topup_bank table
        $stmt = $pdo->prepare("
            SELECT 
                id,
                request_id,
                account_id,
                username,
                amount,
                bank_code,
                bank_name,
                transfer_note,
                status,
                created_at
            FROM topup_bank 
            WHERE request_id = ? AND username = ?
        ");
        $stmt->execute([$request_id, $user['username']]);
        $transaction_data = $stmt->fetch(PDO::FETCH_ASSOC);

        if ($transaction_data) {
            $transaction_data['type'] = 'bank';
            $transaction_data['amount_formatted'] = number_format($transaction_data['amount']) . 'đ';
        }
    } else {
        throw new Exception('Loại giao dịch không hợp lệ.');
    }

    if (!$transaction_data) {
        throw new Exception('Không tìm thấy giao dịch với mã: ' . $request_id);
    }

    // Format status
    $status_info = [];
    switch ($transaction_data['status']) {
        case 1:
            $status_info = [
                'code' => 1,
                'text' => 'Thành công',
                'class' => 'success',
                'icon' => '✅',
                'description' => 'Giao dịch đã được xử lý thành công và tiền đã được cộng vào tài khoản.'
            ];
            break;
        case 0:
            $status_info = [
                'code' => 0,
                'text' => 'Đang xử lý',
                'class' => 'processing',
                'icon' => '⏳',
                'description' => 'Giao dịch đang được xử lý. Vui lòng đợi 1-5 phút.'
            ];
            break;
        case -1:
            $status_info = [
                'code' => -1,
                'text' => 'Thất bại',
                'class' => 'failed',
                'icon' => '❌',
                'description' => 'Giao dịch thất bại. Vui lòng liên hệ Admin để được hỗ trợ.'
            ];
            break;
        default:
            $status_info = [
                'code' => $transaction_data['status'],
                'text' => 'Không xác định',
                'class' => 'unknown',
                'icon' => '❓',
                'description' => 'Trạng thái giao dịch không xác định.'
            ];
    }

    $transaction_data['status_info'] = $status_info;
    $transaction_data['created_at_formatted'] = date('d/m/Y H:i:s', strtotime($transaction_data['created_at']));

    // Success response
    $response['success'] = true;
    $response['message'] = 'Lấy thông tin giao dịch thành công.';
    $response['data'] = $transaction_data;

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;