<?php
/**
 * Bank Transfer Recharge Handler with PayOS - COMPLETELY FIXED
 * 
 * CRITICAL FIX:
 * ✅ Lưu ĐẦY ĐỦ thông tin PayOS vào các cột riêng trong database
 * ✅ Không dùng transfer_note để lưu JSON (vì get_active_payment sẽ đọc từ cột riêng)
 * ✅ VietQR URL khớp CHÍNH XÁC với PayOS
 */

header('Content-Type: application/json');
require_once '../../../includes/functions.php';
require_once '../../../includes/autoload.php';
require_once 'payos_api.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);

$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    // Check login
    if (!is_logged_in()) {
        throw new Exception('Vui lòng đăng nhập để sử dụng chức năng nạp tiền.');
    }

    $user = get_logged_in_user();
    if (!$user) {
        throw new Exception('Không thể xác thực người dùng.');
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Phương thức request không hợp lệ.');
    }

    // CSRF VALIDATION
    if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'] ?? '', $_POST['csrf_token'])) {
        throw new Exception('CSRF token không hợp lệ!');
    }

    // INPUT VALIDATION
    $amount = isset($_POST['amount']) ? intval($_POST['amount']) : 0;

    if ($amount < 10000) {
        throw new Exception('Số tiền nạp tối thiểu là 10,000đ.');
    }

    if ($amount > 50000000) {
        throw new Exception('Số tiền nạp tối đa là 50,000,000đ.');
    }

    global $pdo;

    // =========================================================================
    // CHECK FOR DUPLICATE PENDING REQUESTS (trong vòng 2 phút)
    // =========================================================================
    $stmt = $pdo->prepare("
        SELECT COUNT(*) as pending_count 
        FROM topup_bank 
        WHERE account_id = ? 
        AND status = 0 
        AND bank_code = 'PAYOS'
        AND created_at >= DATE_SUB(NOW(), INTERVAL 2 MINUTE)
    ");
    $stmt->execute([$user['id']]);
    $pending = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($pending['pending_count'] > 0) {
        throw new Exception('Bạn có giao dịch đang chờ xử lý. Vui lòng hoàn thành hoặc đợi 2 phút.');
    }

    // =========================================================================
    // LOAD PAYOS CREDENTIALS
    // =========================================================================
    $payos_client_id = get_setting('payos_client_id', '');
    $payos_api_key = get_setting('payos_api_key', '');
    $payos_checksum_key = get_setting('payos_checksum_key', '');

    if (empty($payos_client_id) || empty($payos_api_key) || empty($payos_checksum_key)) {
        throw new Exception('PayOS chưa được cấu hình. Vui lòng liên hệ admin.');
    }

    $site_url = defined('SITE_URL') ? SITE_URL : 'http://localhost';
    $return_url = get_setting('payos_return_url', $site_url . '/recharge?status=success');
    $cancel_url = get_setting('payos_cancel_url', $site_url . '/recharge?status=cancel');

    // Initialize PayOS API
    $payos = new PayOSAPI(
        $payos_client_id,
        $payos_api_key,
        $payos_checksum_key,
        $return_url,
        $cancel_url
    );

    // =========================================================================
    // GENERATE ORDER CODE & PAYMENT LINK
    // =========================================================================
    $orderCode = intval(time());
    $request_id = 'BANK_' . $orderCode;

    // IMPORTANT: Use same description as PayOS
    $description = strval($orderCode);

    $buyerName = preg_replace('/[^a-zA-Z0-9\s]/', '', $user['username']);
    if (empty($buyerName)) {
        $buyerName = 'User' . $user['id'];
    }

    // Create payment link
    $payment = $payos->createPaymentLink([
        'orderCode' => $orderCode,
        'amount' => $amount,
        'description' => $description,
        'buyerName' => $buyerName,
        'buyerEmail' => $user['email'],
        'returnUrl' => $return_url,
        'cancelUrl' => $cancel_url,
        'items' => [
            [
                'name' => 'Nap tien vao tai khoan',
                'quantity' => 1,
                'price' => $amount
            ]
        ]
    ]);

    if (!$payment || !isset($payment['data']['checkoutUrl'])) {
        $error_msg = 'Không thể tạo liên kết thanh toán.';
        if (isset($payment['desc'])) {
            $error_msg .= ' Lỗi: ' . $payment['desc'];
        }

        error_log('PayOS Create Payment Error: ' . json_encode($payment));
        throw new Exception($error_msg);
    }

    // =========================================================================
    // ✅ EXTRACT PAYOS DATA - USE RESPONSE, NOT HARDCODED!
    // =========================================================================
    $paymentLinkId = $payment['data']['paymentLinkId'] ?? '';
    $checkoutUrl = $payment['data']['checkoutUrl'];

    // CRITICAL: Use account info from PayOS response
    $bank_account_number = $payment['data']['accountNumber'] ?? '';
    $bank_account_name = $payment['data']['accountName'] ?? '';
    $bank_bin = $payment['data']['bin'] ?? '970422';

    // PayOS description (may be different from our description)
    $payos_description = $payment['data']['description'] ?? $description;

    // =========================================================================
    // GENERATE VIETQR URL - MUST MATCH PAYOS EXACTLY!
    // =========================================================================
    $vietqr_url = sprintf(
        'https://img.vietqr.io/image/%s-%s-compact2.jpg?amount=%d&addInfo=%s',
        $bank_bin,  // Use PayOS bin code
        $bank_account_number,  // Use PayOS account number
        $amount,
        urlencode($payos_description)  // Use PayOS description
    );

    // =========================================================================
    // ✅ INSERT PENDING RECORDS - SAVE ALL PAYOS INFO TO SEPARATE COLUMNS
    // =========================================================================
    $pdo->beginTransaction();

    try {
        // Simple transfer_note (not JSON!)
        $transfer_note = 'PAYOS ' . $orderCode;

        // ✅ CRITICAL: Save PayOS info to SEPARATE COLUMNS
        $stmt = $pdo->prepare("
            INSERT INTO topup_bank (
                request_id, 
                account_id, 
                username, 
                amount,
                bank_code, 
                bank_name, 
                transfer_note, 
                status, 
                order_code, 
                payment_link_id, 
                bank_account_number, 
                bank_account_name, 
                bin, 
                description, 
                created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        
        $stmt->execute([
            $request_id,
            $user['id'],
            $user['username'],
            $amount,
            'PAYOS',
            'MBBANK',
            $transfer_note,
            0,  // status = pending
            $orderCode,  // ✅ Save to order_code column
            $paymentLinkId,  // ✅ Save to payment_link_id column
            $bank_account_number,  // ✅ Save to bank_account_number column
            $bank_account_name,  // ✅ Save to bank_account_name column
            $bank_bin,  // ✅ Save to bin column
            $payos_description  // ✅ Save to description column
        ]);
        
        $topup_bank_id = $pdo->lastInsertId();

        // trans_log_bank
        $stmt = $pdo->prepare("
            INSERT INTO trans_log_bank (
                account_id, username, amount, bank_code, bank_name,
                trans_code, content, status, created_at
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $user['id'],
            $user['username'],
            $amount,
            'PAYOS',
            'MBBANK',
            $request_id,
            'PayOS Payment - Order: ' . $orderCode,
            0
        ]);

        // trans_log
        $stmt = $pdo->prepare("
            INSERT INTO trans_log (
                account_id, name, amount, type, status, trans_id, date
            ) VALUES (?, ?, ?, ?, ?, ?, NOW())
        ");
        $stmt->execute([
            $user['id'],
            $user['username'],
            $amount,
            'Thanh toán PayOS',
            0,
            $request_id
        ]);

        $pdo->commit();

        // =====================================================================
        // SUCCESS RESPONSE
        // =====================================================================
        $bonus_percent = floatval(get_setting('recharge_bonus_percent', 0));
        $bonus_amount = ($amount * $bonus_percent) / 100;
        $total_amount = $amount + $bonus_amount;

        // EXPIRY TIME: 2 minutes (120 seconds)
        $expiry_seconds = 120;

        $response['success'] = true;
        $response['message'] = 'Đã tạo mã thanh toán. Vui lòng quét QR hoặc nhấn "Thanh toán ngay".';
        $response['data'] = [
            'topup_bank_id' => $topup_bank_id,
            'request_id' => $request_id,
            'order_code' => $orderCode,
            'payment_link_id' => $paymentLinkId,
            'bank_info' => [
                'bank_code' => $bank_bin,
                'bank_name' => 'MBBANK',
                'account_number' => $bank_account_number,
                'account_name' => $bank_account_name,
                'transfer_content' => $payos_description  // Show PayOS description
            ],
            'amount' => $amount,
            'bonus_percent' => $bonus_percent,
            'bonus_amount' => $bonus_amount,
            'total_amount' => $total_amount,
            'qr_code_url' => $vietqr_url,
            'qrCode' => $vietqr_url,
            'checkout_url' => $checkoutUrl,
            'status' => 'pending',
            'time_remaining' => $expiry_seconds,  // 2 minutes
            'expires_at' => date('Y-m-d H:i:s', time() + $expiry_seconds),
            'instructions' => [
                '1. Quét mã QR bằng ứng dụng Banking (khuyến nghị)',
                '2. HOẶC nhấn "Thanh toán ngay" để vào trang PayOS',
                '3. HOẶC chuyển khoản thủ công theo thông tin trên',
                '4. ⚠️ NỘI DUNG CHUYỂN KHOẢN: ' . $payos_description,
                '5. Tiền sẽ được cộng tự động sau khi thanh toán',
                '6. ⏱️ Thời gian thanh toán: 2 phút'
            ],
            'note' => 'Lưu ý: Nội dung chuyển khoản phải CHÍNH XÁC để được duyệt tự động! Thanh toán trong vòng 2 phút!'
        ];

        // Telegram notification
        if (function_exists('sendTele') && function_exists('templateTele')) {
            $telegram_msg = "⏳ YÊU CẦU NẠP TIỀN MỚI!\n";
            $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━━\n";
            $telegram_msg .= "👤 User: {$user['username']} (ID: {$user['id']})\n";
            $telegram_msg .= "💰 Số tiền: " . number_format($amount) . "đ\n";
            $telegram_msg .= "🏦 STK: {$bank_account_number}\n";
            $telegram_msg .= "📝 Nội dung: {$payos_description}\n";
            $telegram_msg .= "📢 Order: {$orderCode}\n";
            $telegram_msg .= "⏰ Hết hạn: " . date("H:i d/m/Y", time() + $expiry_seconds);
            sendTele(templateTele($telegram_msg));
        }

    } catch (Exception $e) {
        $pdo->rollBack();
        throw new Exception('Lỗi khi xử lý giao dịch: ' . $e->getMessage());
    }

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;