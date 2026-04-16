<?php
/**
 * PayOS Webhook Handler - FIXED VERSION
 * Receives and processes payment notifications from PayOS
 * Automatically updates transactions and credits user accounts
 * 
 * REPLACES: auto_check_payments_secure.php (MBBank polling)
 * NO ENCRYPTION - Uses plain credentials from settings table
 * 
 * FIXES:
 * 1. Fixed signature verification
 * 2. Added better error handling and logging
 * 3. Fixed transaction lookup with proper pattern matching
 * 4. Added duplicate payment prevention
 * 5. Improved database transaction handling
 * 
 * Webhook URL: https://yourdomain.com/ajax/client/recharge/payos_webhook.php
 * Configure this URL in your PayOS dashboard
 */

header('Content-Type: application/json; charset=UTF-8');
require_once '../../../includes/functions.php';
require_once '../../../includes/autoload.php';
require_once 'payos_api.php';

error_reporting(E_ALL);
ini_set('display_errors', 0);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/payos_webhook_errors.log');

// Log function
function log_webhook($message)
{
    $timestamp = date('Y-m-d H:i:s');
    $log_message = "[{$timestamp}] {$message}\n";
    error_log($log_message);
    
    // Also log to file for debugging
    $log_file = __DIR__ . '/payos_webhook.log';
    file_put_contents($log_file, $log_message, FILE_APPEND);
}

log_webhook("========== PayOS Webhook Received ==========");

$response = [
    'success' => false,
    'message' => '',
    'data' => []
];

try {
    global $pdo;

    // =========================================================================
    // VALIDATE REQUEST METHOD
    // =========================================================================
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        log_webhook("Invalid request method: " . $_SERVER['REQUEST_METHOD']);
        throw new Exception('Invalid request method');
    }

    // =========================================================================
    // GET WEBHOOK DATA
    // =========================================================================
    $raw_input = file_get_contents('php://input');
    log_webhook("Raw webhook data received (length: " . strlen($raw_input) . ")");

    if (empty($raw_input)) {
        log_webhook("Empty webhook data received");
        throw new Exception('Empty webhook data');
    }

    $webhook_data = json_decode($raw_input, true);

    if (!$webhook_data) {
        log_webhook("Invalid JSON data: " . json_last_error_msg());
        throw new Exception('Invalid JSON data');
    }

    log_webhook("Webhook data parsed successfully");

    // =========================================================================
    // LOAD PAYOS CREDENTIALS & VERIFY SIGNATURE
    // =========================================================================
    $payos_client_id = get_setting('payos_client_id', '');
    $payos_api_key = get_setting('payos_api_key', '');
    $payos_checksum_key = get_setting('payos_checksum_key', '');

    if (empty($payos_client_id) || empty($payos_api_key) || empty($payos_checksum_key)) {
        log_webhook("PayOS credentials not configured");
        throw new Exception('PayOS credentials not configured');
    }

    // Initialize PayOS API
    $payos = new PayOSAPI(
        $payos_client_id,
        $payos_api_key,
        $payos_checksum_key
    );

    // Verify webhook signature
    if (!$payos->verifyWebhookSignature($webhook_data)) {
        log_webhook("❌ Invalid webhook signature!");
        log_webhook("Webhook data: " . json_encode($webhook_data));
        throw new Exception('Invalid webhook signature');
    }

    log_webhook("✅ Webhook signature verified");

    // =========================================================================
    // EXTRACT PAYMENT DATA
    // =========================================================================
    $data = $webhook_data['data'] ?? [];
    
    $orderCode = isset($data['orderCode']) ? intval($data['orderCode']) : null;
    $amount = floatval($data['amount'] ?? 0);
    $amountPaid = floatval($data['amountPaid'] ?? $amount);
    
    // PayOS webhook may send status in different formats:
    // Format 1: "status": "PAID" (explicit)
    // Format 2: "code": "00", "desc": "success" (implicit success)
    $status = $data['status'] ?? null;
    $code = $data['code'] ?? '';
    $desc = $data['desc'] ?? '';
    
    // Determine if payment is successful
    $isPaymentSuccess = false;
    if ($status === 'PAID') {
        $isPaymentSuccess = true;
        log_webhook("Payment status: PAID (explicit)");
    } elseif ($code === '00' && $desc === 'success') {
        $isPaymentSuccess = true;
        log_webhook("Payment status: SUCCESS (code=00, desc=success)");
    } else {
        log_webhook("Payment status: PENDING or FAILED (status={$status}, code={$code}, desc={$desc})");
    }
    
    $description = $data['description'] ?? '';
    $transactionDateTime = $data['transactionDateTime'] ?? time();
    $reference = $data['reference'] ?? '';

    if (!$orderCode) {
        log_webhook("Order code not found in webhook data");
        log_webhook("Webhook data: " . json_encode($data));
        throw new Exception('Order code not found in webhook data');
    }

    log_webhook("Processing order code: {$orderCode}");
    log_webhook("Status determined: " . ($isPaymentSuccess ? "SUCCESS" : "PENDING/FAILED"));
    log_webhook("Amount: {$amount}");
    log_webhook("Amount Paid: {$amountPaid}");
    log_webhook("Reference: {$reference}");

    // =========================================================================
    // PROCESS ONLY SUCCESSFUL PAYMENTS
    // =========================================================================
    if (!$isPaymentSuccess) {
        log_webhook("⚠️  Payment not completed yet, skipping processing");
        
        $response['success'] = true;
        $response['message'] = 'Webhook received but payment not completed';
        echo json_encode($response);
        exit;
    }
    
    log_webhook("✅ Payment is successful, proceeding with processing...");

    // =========================================================================
    // FIND PENDING TRANSACTION (IMPROVED PATTERN MATCHING)
    // =========================================================================
    // Try multiple patterns to find the transaction
    $request_id_patterns = [
        'PAYOS_%_' . $orderCode,           // Standard format
        'PAYOS_' . $orderCode,             // Short format
        '%' . $orderCode . '%'             // Fallback: anywhere in request_id
    ];
    
    $transaction = null;
    $pdo->beginTransaction();

    foreach ($request_id_patterns as $pattern) {
        $stmt = $pdo->prepare("
            SELECT * FROM topup_bank 
            WHERE request_id LIKE ?
            AND bank_code = 'PAYOS'
            LIMIT 1
            FOR UPDATE
        ");
        $stmt->execute([$pattern]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($transaction) {
            log_webhook("Transaction found with pattern: {$pattern}");
            break;
        }
    }

    if (!$transaction) {
        $pdo->rollBack();
        log_webhook("❌ Transaction not found for order code: {$orderCode}");
        log_webhook("Tried patterns: " . json_encode($request_id_patterns));
        throw new Exception('Transaction not found for order code: ' . $orderCode);
    }

    log_webhook("Found transaction ID: {$transaction['id']}, Request ID: {$transaction['request_id']}");

    // Check if already processed
    if ($transaction['status'] == 1) {
        $pdo->rollBack();
        log_webhook("⚠️  Transaction already processed (status=1), skipping");
        
        $response['success'] = true;
        $response['message'] = 'Transaction already processed';
        echo json_encode($response);
        exit;
    }

    // Get user account
    $stmt = $pdo->prepare("SELECT * FROM account WHERE id = ? LIMIT 1");
    $stmt->execute([$transaction['account_id']]);
    $account = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        $pdo->rollBack();
        log_webhook("❌ Account not found: {$transaction['account_id']}");
        throw new Exception('Account not found: ' . $transaction['account_id']);
    }

    log_webhook("Found user: {$account['email']} (ID: {$account['id']})");

    // =========================================================================
    // VERIFY AMOUNT (Use amountPaid if available)
    // =========================================================================
    $final_amount = $amountPaid > 0 ? $amountPaid : $amount;
    
    if ($final_amount != $transaction['amount']) {
        log_webhook("⚠️  Warning: Amount mismatch! Expected: {$transaction['amount']}, Received: {$final_amount}");
        // Continue processing but use the received amount
    }

    // =========================================================================
    // CALCULATE BONUS
    // =========================================================================
    $bonus_percent = floatval(get_setting('recharge_bonus_percent', 0));
    $bonus_amount = ($final_amount * $bonus_percent) / 100;
    $total_amount_with_bonus = $final_amount + $bonus_amount;

    log_webhook("Final amount: {$final_amount}");
    log_webhook("Bonus: {$bonus_amount} ({$bonus_percent}%)");
    log_webhook("Total with bonus: {$total_amount_with_bonus}");

    // =========================================================================
    // UPDATE ALL TABLES
    // =========================================================================
    try {
        // 1. Update topup_bank
        $stmt = $pdo->prepare("
            UPDATE topup_bank 
            SET status = 1,
                amount = ?,
                transfer_note = CONCAT(
                    IFNULL(transfer_note, ''), 
                    ' - Webhook processed at ', 
                    NOW(),
                    ' - Ref: ',
                    ?
                )
            WHERE id = ?
        ");
        $stmt->execute([$final_amount, $reference, $transaction['id']]);
        log_webhook("✓ Updated topup_bank");

        // 2. Update trans_log_bank
        $stmt = $pdo->prepare("
            UPDATE trans_log_bank 
            SET status = 1, amount = ?
            WHERE trans_code = ?
        ");
        $stmt->execute([$final_amount, $transaction['request_id']]);
        log_webhook("✓ Updated trans_log_bank");

        // 3. Update trans_log
        $stmt = $pdo->prepare("
            UPDATE trans_log 
            SET status = 1, amount = ?
            WHERE trans_id = ?
        ");
        $stmt->execute([$final_amount, $transaction['request_id']]);
        log_webhook("✓ Updated trans_log");

        // 4. Update account.vnd (WITH bonus) + account.tongnap (WITHOUT bonus)
        $stmt = $pdo->prepare("
            UPDATE account 
            SET vnd = vnd + ?,
                tongnap = tongnap + ?
            WHERE id = ?
        ");
        $stmt->execute([
            $total_amount_with_bonus,
            $final_amount,
            $account['id']
        ]);
        log_webhook("✓ Updated account balance");

        // Get updated account
        $stmt = $pdo->prepare("SELECT vnd, tongnap FROM account WHERE id = ?");
        $stmt->execute([$account['id']]);
        $updated_account = $stmt->fetch(PDO::FETCH_ASSOC);

        // COMMIT
        $pdo->commit();

        log_webhook("✅ Payment processed successfully!");
        log_webhook("User VND balance: " . number_format($updated_account['vnd']));
        log_webhook("User total recharge: " . number_format($updated_account['tongnap']));

        // =====================================================================
        // SUCCESS RESPONSE
        // =====================================================================
        $response['success'] = true;
        $response['message'] = 'Payment processed successfully!';
        $response['data'] = [
            'order_code' => $orderCode,
            'request_id' => $transaction['request_id'],
            'account_id' => $account['id'],
            'username' => $account['email'],
            'amount' => $final_amount,
            'bonus_amount' => $bonus_amount,
            'total_credited' => $total_amount_with_bonus,
            'updated_balances' => [
                'account_vnd' => floatval($updated_account['vnd']),
                'account_tongnap' => floatval($updated_account['tongnap'])
            ],
            'processed_at' => date('Y-m-d H:i:s'),
            'reference' => $reference
        ];

        // =====================================================================
        // TELEGRAM NOTIFICATION
        // =====================================================================
        if (function_exists('sendTele') && function_exists('templateTele')) {
            $telegram_msg = "✅ NẠP TIỀN PAYOS THÀNH CÔNG!\n";
            $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $telegram_msg .= "👤 Người dùng: {$account['email']} (ID: {$account['id']})\n";
            $telegram_msg .= "💰 Số tiền: " . number_format($final_amount) . "đ\n";

            if ($bonus_amount > 0) {
                $telegram_msg .= "🎁 Thưởng: " . number_format($bonus_amount) . "đ ({$bonus_percent}%)\n";
                $telegram_msg .= "💵 Tổng cộng: " . number_format($total_amount_with_bonus) . "đ\n";
            }

            $telegram_msg .= "\n📊 CẬP NHẬT TÀI KHOẢN:\n";
            $telegram_msg .= "💳 Số dư VND: " . number_format($updated_account['vnd']) . "đ\n";
            $telegram_msg .= "📈 Tổng nạp (Account): " . number_format($updated_account['tongnap']) . "đ\n";

            $telegram_msg .= "\n🏦 Phương thức: PayOS\n";
            $telegram_msg .= "🔢 Mã GD: {$transaction['request_id']}\n";
            $telegram_msg .= "📦 Order Code: {$orderCode}\n";
            if ($reference) {
                $telegram_msg .= "🔖 Reference: {$reference}\n";
            }
            $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y", $transactionDateTime) . "\n";
            $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $telegram_msg .= "✨ Đã cộng tiền tự động vào tài khoản qua webhook!";

            sendTele(templateTele($telegram_msg));
        }

        if (function_exists('log_user_action')) {
            log_user_action(
                $account['id'],
                'PAYOS_PAYMENT_SUCCESS',
                "Nạp tiền PayOS thành công: " . number_format($total_amount_with_bonus) . "đ"
            );
        }

    } catch (Exception $e) {
        $pdo->rollBack();

        log_webhook("❌ Error processing payment: " . $e->getMessage());
        log_webhook("Stack trace: " . $e->getTraceAsString());

        if (function_exists('sendTele') && function_exists('templateTele')) {
            $telegram_msg = "🚫 LỖI XỬ LÝ WEBHOOK PAYOS!\n";
            $telegram_msg .= "👤 User ID: {$account['id']}\n";
            $telegram_msg .= "💰 Số tiền: " . number_format($final_amount) . "đ\n";
            $telegram_msg .= "🔢 Order Code: {$orderCode}\n";
            $telegram_msg .= "❌ Lỗi: " . $e->getMessage();

            sendTele(templateTele($telegram_msg));
        }

        throw $e;
    }

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();

    log_webhook("❌ Webhook processing failed: " . $e->getMessage());
}

log_webhook("========== PayOS Webhook Finished ==========\n");

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;