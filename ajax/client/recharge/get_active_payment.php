<?php
/**
 * Get Active PayOS Payment - COMPLETELY FIXED
 * 
 * ROOT CAUSE FIX:
 * ✅ Database CÓ các cột: order_code, payment_link_id, bank_account_number, bank_account_name, bin, description
 * ✅ Code cũ KHÔNG SELECT các cột này → không lấy được data
 * ✅ Fix: SELECT tất cả các cột cần thiết từ database
 */

header('Content-Type: application/json');
require_once '../../../includes/functions.php';
require_once '../../../includes/autoload.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

$response = [
    'success' => false,
    'message' => '',
    'data' => null
];

try {
    if (!is_logged_in()) {
        throw new Exception('Vui lòng đăng nhập.');
    }

    $user = get_logged_in_user();
    if (!$user) {
        throw new Exception('Không thể xác thực người dùng.');
    }

    global $pdo;

    // =========================================================================
    // ✅ FIX: SELECT ALL PAYOS COLUMNS FROM DATABASE
    // =========================================================================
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
            created_at,
            order_code,
            payment_link_id,
            bank_account_number,
            bank_account_name,
            bin,
            description,
            TIMESTAMPDIFF(SECOND, created_at, NOW()) as elapsed_seconds
        FROM topup_bank 
        WHERE account_id = ? 
        AND bank_code = 'PAYOS'
        AND status = 0
        AND created_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
        ORDER BY created_at DESC
        LIMIT 1
    ");

    $stmt->execute([$user['id']]);
    $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$transaction) {
        throw new Exception('Không tìm thấy giao dịch đang chờ.');
    }

    // =========================================================================
    // ✅ USE DATA FROM DATABASE COLUMNS (NOT transfer_note!)
    // =========================================================================
    $orderCode = $transaction['order_code'];
    $paymentLinkId = $transaction['payment_link_id'];
    $bank_account_number = $transaction['bank_account_number'];
    $bank_account_name = $transaction['bank_account_name'];
    $bank_bin = $transaction['bin'];
    $payos_description = $transaction['description'];

    // Fallback if columns are empty (old data)
    if (empty($orderCode)) {
        // Try to extract from request_id
        $parts = explode('_', $transaction['request_id']);
        if (count($parts) >= 2) {
            $orderCode = end($parts);
        }
    }

    if (empty($payos_description)) {
        $payos_description = $orderCode;
    }

    if (empty($bank_bin)) {
        $bank_bin = '970422'; // Default MBBANK
    }

    if (!$orderCode) {
        throw new Exception('Không thể xác định mã đơn hàng.');
    }

    // =========================================================================
    // BUILD CHECKOUT URL
    // =========================================================================
    $checkout_url = '';
    if ($paymentLinkId) {
        $checkout_url = 'https://pay.payos.vn/web/' . $paymentLinkId;
    } else {
        $checkout_url = 'https://pay.payos.vn/web/' . $orderCode;
    }

    // =========================================================================
    // GENERATE VIETQR - MUST MATCH PAYOS EXACTLY!
    // =========================================================================
    $vietqr_url = sprintf(
        'https://img.vietqr.io/image/%s-%s-compact2.jpg?amount=%d&addInfo=%s',
        $bank_bin,
        $bank_account_number,
        $transaction['amount'],
        urlencode($payos_description)
    );

    // =========================================================================
    // CALCULATE BONUS
    // =========================================================================
    $bonus_percent = floatval(get_setting('recharge_bonus_percent', 0));
    $bonus_amount = ($transaction['amount'] * $bonus_percent) / 100;
    $total_amount = $transaction['amount'] + $bonus_amount;

    // =========================================================================
    // CALCULATE TIME REMAINING (2 minutes = 120 seconds)
    // =========================================================================
    $elapsed_seconds = intval($transaction['elapsed_seconds']);
    $total_duration = 120;  // 2 minutes
    $time_remaining = $total_duration - $elapsed_seconds;

    if ($time_remaining < 0) {
        $time_remaining = 0;
    }

    // =========================================================================
    // SUCCESS RESPONSE
    // =========================================================================
    $response['success'] = true;
    $response['message'] = 'Tìm thấy giao dịch đang chờ';
    $response['data'] = [
        'topup_bank_id' => $transaction['id'],
        'request_id' => $transaction['request_id'],
        'order_code' => $orderCode,
        'payment_link_id' => $paymentLinkId,
        'bank_info' => [
            'bank_code' => $bank_bin,
            'bank_name' => 'MBBANK',
            'account_number' => $bank_account_number,
            'account_name' => $bank_account_name,
            'transfer_content' => $payos_description  // Exact PayOS description
        ],
        'amount' => $transaction['amount'],
        'bonus_percent' => $bonus_percent,
        'bonus_amount' => $bonus_amount,
        'total_amount' => $total_amount,
        'qr_code_url' => $vietqr_url,
        'checkout_url' => $checkout_url,
        'status' => 'pending',
        'created_at' => $transaction['created_at'],
        'time_remaining' => $time_remaining,
        'elapsed_seconds' => $elapsed_seconds,
        'expires_at' => date('Y-m-d H:i:s', strtotime($transaction['created_at']) + $total_duration)
    ];

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;