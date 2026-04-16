<?php
/**
 * Auto Check PayOS Payments (Cron Job) - FIXED VERSION
 * 
 * FIXES APPLIED:
 * 1. ✅ Auto-expire pending transactions after 2 minutes (set status = -1)
 * 2. ✅ Improved error handling for API calls
 * 3. ✅ Fixed transaction lookup with improved pattern matching
 * 4. ✅ Added duplicate payment prevention
 * 5. ✅ Improved logging and debugging
 * 
 * CRON SETUP (Linux) - Run every minute:
 * Run: crontab -e
 * Add line: * * * * * php /path/to/ajax/client/recharge/auto_check_payos.php >> /path/to/logs/cron_payos.log 2>&1
 */

// Prevent direct browser access
if (php_sapi_name() !== 'cli' && !isset($_GET['manual_run'])) {
    die('This script must be run from command line or with ?manual_run parameter');
}

// Set execution time limit
set_time_limit(300); // 5 minutes max

// Error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/payos_checker_errors.log');

// Load dependencies
require_once __DIR__ . '/../../../includes/functions.php';
require_once __DIR__ . '/../../../includes/autoload.php';
require_once __DIR__ . '/payos_api.php';

// Lock file to prevent concurrent execution
$lock_file = __DIR__ . '/payos_checker.lock';
$lock_fp = fopen($lock_file, 'c');
if (!flock($lock_fp, LOCK_EX | LOCK_NB)) {
    die("Another instance is already running.\n");
}

// Log function
function log_message($message)
{
    $timestamp = date('Y-m-d H:i:s');
    echo "[{$timestamp}] {$message}\n";
}

log_message("========== PayOS Payment Checker Started ==========");

try {
    global $pdo;

    // =======================================================================
    // LOAD PAYOS CREDENTIALS
    // =======================================================================
    log_message("Loading PayOS credentials from settings...");

    $payos_client_id = get_setting('payos_client_id', '');
    $payos_api_key = get_setting('payos_api_key', '');
    $payos_checksum_key = get_setting('payos_checksum_key', '');

    // Validate credentials
    if (empty($payos_client_id) || empty($payos_api_key) || empty($payos_checksum_key)) {
        throw new Exception('PayOS credentials not configured in settings table');
    }

    log_message("Client ID: " . substr($payos_client_id, 0, 10) . "***");

    // =======================================================================
    // CLEANUP: Mark pending records older than 2 minutes as failed
    // =======================================================================
    log_message("Cleaning up expired pending transactions (>2 minutes)...");
    
    $stmt = $pdo->prepare("
        UPDATE topup_bank 
        SET status = -1,
            transfer_note = CONCAT(
                IFNULL(transfer_note, ''), 
                ' - Auto-expired (timeout) at ', 
                NOW()
            )
        WHERE status = 0 
        AND bank_code = 'PAYOS'
        AND created_at < DATE_SUB(NOW(), INTERVAL 2 MINUTE)
    ");
    $stmt->execute();
    $cleaned = $stmt->rowCount();
    
    if ($cleaned > 0) {
        log_message("Expired {$cleaned} pending PayOS records (>2 minutes) → marked as failed (-1)");
        
        // Also update related tables
        $stmt = $pdo->prepare("
            UPDATE trans_log_bank 
            SET status = -1 
            WHERE status = 0 
            AND bank_code = 'PAYOS'
            AND created_at < DATE_SUB(NOW(), INTERVAL 2 MINUTE)
        ");
        $stmt->execute();
        
        $stmt = $pdo->prepare("
            UPDATE trans_log 
            SET status = -1 
            WHERE status = 0 
            AND type LIKE '%PayOS%'
            AND date < DATE_SUB(NOW(), INTERVAL 2 MINUTE)
        ");
        $stmt->execute();
        
        // Send telegram notification for expired transactions
        if ($cleaned > 0 && function_exists('sendTele') && function_exists('templateTele')) {
            $telegram_msg = "⏰ HẾT HẠN THANH TOÁN PAYOS!\n";
            $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━\n";
            $telegram_msg .= "📊 Số giao dịch hết hạn: {$cleaned}\n";
            $telegram_msg .= "⏱️ Thời gian timeout: 2 phút\n";
            $telegram_msg .= "📌 Các giao dịch đã được đánh dấu thất bại (-1)\n";
            $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y");
            sendTele(templateTele($telegram_msg));
        }
    }

    // =======================================================================
    // PAYOS API CONNECTION
    // =======================================================================
    log_message("Connecting to PayOS API...");

    $payos = new PayOSAPI($payos_client_id, $payos_api_key, $payos_checksum_key);

    log_message("PayOS API initialized!");

    // =======================================================================
    // CHECK FOR COMPLETED PAYMENTS (only within 2 minutes)
    // =======================================================================
    log_message("Checking for completed payments...");

    $processed_count = 0;
    $failed_count = 0;
    $total_amount = 0;

    $completed_transactions = $payos->checkCompletedPayments($pdo, function ($trans) use (&$processed_count, &$failed_count, &$total_amount) {
        global $pdo;

        log_message("Found completed payment: User #{$trans['user_id']} - Order: {$trans['order_code']} - Amount: " . number_format($trans['amount']) . " VND");

        try {
            $pdo->beginTransaction();

            // -----------------------------------------------------------
            // GET TRANSACTION AND LOCK IT
            // -----------------------------------------------------------
            $stmt = $pdo->prepare("
                SELECT * FROM topup_bank 
                WHERE request_id = ?
                LIMIT 1
                FOR UPDATE
            ");
            $stmt->execute([$trans['request_id']]);
            $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$transaction) {
                log_message("  ⚠️  Transaction not found in database: {$trans['request_id']}");
                $pdo->rollBack();
                $failed_count++;
                return;
            }

            // Check if already processed
            if ($transaction['status'] == 1) {
                log_message("  ⚠️  Transaction already processed (ID: {$transaction['id']}), skipping...");
                $pdo->rollBack();
                return;
            }

            // Check if expired (more than 2 minutes old)
            $elapsed_seconds = strtotime('now') - strtotime($transaction['created_at']);
            if ($elapsed_seconds > 120) {
                log_message("  ⚠️  Transaction expired (created {$elapsed_seconds}s ago), marking as failed");
                
                // Mark as failed
                $stmt = $pdo->prepare("UPDATE topup_bank SET status = -1 WHERE id = ?");
                $stmt->execute([$transaction['id']]);
                
                $pdo->commit();
                return;
            }

            // Get user account
            $stmt = $pdo->prepare("SELECT * FROM account WHERE id = ? LIMIT 1");
            $stmt->execute([$trans['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!$user) {
                log_message("  ❌ User not found: {$trans['user_id']}");
                $pdo->rollBack();
                $failed_count++;
                return;
            }

            $amount = floatval($trans['amount']);

            // -----------------------------------------------------------
            // CALCULATE BONUS
            // -----------------------------------------------------------
            $bonus_percent = floatval(get_setting('recharge_bonus_percent', 0));
            $bonus_amount = ($amount * $bonus_percent) / 100;
            $total_amount_with_bonus = $amount + $bonus_amount;

            // -----------------------------------------------------------
            // UPDATE ALL TABLES
            // -----------------------------------------------------------

            // 1. topup_bank
            $stmt = $pdo->prepare("
                UPDATE topup_bank 
                SET status = 1,
                    amount = ?,
                    transfer_note = CONCAT(
                        IFNULL(transfer_note, ''), 
                        ' - Auto-processed at ', 
                        NOW()
                    )
                WHERE id = ?
            ");
            $stmt->execute([$amount, $transaction['id']]);

            // 2. trans_log_bank
            $stmt = $pdo->prepare("
                UPDATE trans_log_bank 
                SET status = 1, amount = ?
                WHERE trans_code = ?
            ");
            $stmt->execute([$amount, $trans['request_id']]);

            // 3. trans_log
            $stmt = $pdo->prepare("
                UPDATE trans_log 
                SET status = 1, amount = ?
                WHERE trans_id = ?
            ");
            $stmt->execute([$amount, $trans['request_id']]);

            // 4. account.vnd (WITH bonus) + account.tongnap (WITHOUT bonus)
            $stmt = $pdo->prepare("
                UPDATE account 
                SET vnd = vnd + ?,
                    tongnap = tongnap + ?
                WHERE id = ?
            ");
            $stmt->execute([
                $total_amount_with_bonus,
                $amount,
                $user['id']
            ]);

            // Get updated account
            $stmt = $pdo->prepare("SELECT vnd, tongnap FROM account WHERE id = ?");
            $stmt->execute([$user['id']]);
            $updated_account = $stmt->fetch(PDO::FETCH_ASSOC);

            // 5. player.tong_nap (WITHOUT bonus)
            // $stmt = $pdo->prepare("
            //     UPDATE player 
            //     SET tong_nap = tong_nap + ?
            //     WHERE account_id = ?
            // ");
            // $stmt->execute([$amount, $user['id']]);
            // $player_updated = $stmt->rowCount();

            // $player_tong_nap = null;
            // if ($player_updated > 0) {
            //     $stmt = $pdo->prepare("SELECT tong_nap FROM player WHERE account_id = ?");
            //     $stmt->execute([$user['id']]);
            //     $player_data = $stmt->fetch(PDO::FETCH_ASSOC);
            //     $player_tong_nap = $player_data ? $player_data['tong_nap'] : null;
            // }

            // -----------------------------------------------------------
            // COMMIT
            // -----------------------------------------------------------
            $pdo->commit();

            log_message("  ✅ Payment processed successfully!");
            log_message("     Request ID: {$trans['request_id']}");
            log_message("     Order Code: {$trans['order_code']}");
            log_message("     Amount: " . number_format($amount) . " VND");
            if ($bonus_amount > 0) {
                log_message("     Bonus: " . number_format($bonus_amount) . " VND ({$bonus_percent}%)");
                log_message("     Total credited: " . number_format($total_amount_with_bonus) . " VND");
            }
            log_message("     Account VND: " . number_format($updated_account['vnd']) . " VND");
            log_message("     Account Total Recharge: " . number_format($updated_account['tongnap']) . " VND");
            // if ($player_tong_nap !== null) {
            //     log_message("     Player Total Recharge: " . number_format($player_tong_nap) . " VND");
            // }

            // -----------------------------------------------------------
            // TELEGRAM NOTIFICATION
            // -----------------------------------------------------------
            if (function_exists('sendTele') && function_exists('templateTele')) {
                $telegram_msg = "✅ NẠP TIỀN PAYOS TỰ ĐỘNG THÀNH CÔNG!\n";
                $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━\n";
                $telegram_msg .= "👤 Người dùng: {$user['email']} (ID: {$user['id']})\n";
                $telegram_msg .= "📦 Order Code: {$trans['order_code']}\n";
                $telegram_msg .= "💰 Số tiền: " . number_format($amount) . "đ\n";

                if ($bonus_amount > 0) {
                    $telegram_msg .= "🎁 Thưởng: " . number_format($bonus_amount) . "đ ({$bonus_percent}%)\n";
                    $telegram_msg .= "💵 Tổng cộng: " . number_format($total_amount_with_bonus) . "đ\n";
                }

                $telegram_msg .= "\n📊 CẬP NHẬT TÀI KHOẢN:\n";
                $telegram_msg .= "💳 Số dư VND: " . number_format($updated_account['vnd']) . "đ\n";
                $telegram_msg .= "📈 Tổng nạp (Account): " . number_format($updated_account['tongnap']) . "đ\n";

                // if ($player_tong_nap !== null) {
                //     $telegram_msg .= "🎮 Tổng nạp (Player): " . number_format($player_tong_nap) . "đ\n";
                // }

                $telegram_msg .= "\n🏦 Phương thức: PayOS (Auto-check)\n";
                $telegram_msg .= "🔢 Mã GD: {$trans['request_id']}\n";
                $telegram_msg .= "⏰ Thời gian: {$trans['transaction_date']}\n";
                $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━\n";
                $telegram_msg .= "✨ Đã cộng tiền tự động vào tài khoản!";

                sendTele(templateTele($telegram_msg));
            }

            $processed_count++;
            $total_amount += $amount;

        } catch (Exception $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }

            $failed_count++;
            log_message("  ❌ Error processing payment: " . $e->getMessage());
            log_message("     Stack trace: " . $e->getTraceAsString());

            if (function_exists('sendTele') && function_exists('templateTele')) {
                $telegram_msg = "🚫 LỖI XỬ LÝ NẠP TIỀN PAYOS TỰ ĐỘNG!\n";
                $telegram_msg .= "👤 User ID: {$trans['user_id']}\n";
                $telegram_msg .= "📦 Order Code: {$trans['order_code']}\n";
                $telegram_msg .= "💰 Số tiền: " . number_format($trans['amount']) . "đ\n";
                $telegram_msg .= "❌ Lỗi: " . $e->getMessage();

                sendTele(templateTele($telegram_msg));
            }
        }
    });

    log_message("\n========== Summary ==========");
    log_message("Total completed transactions found: " . count($completed_transactions));
    log_message("Successfully processed: {$processed_count}");
    log_message("Failed to process: {$failed_count}");

    if ($total_amount > 0) {
        log_message("Total amount processed: " . number_format($total_amount) . " VND");
    }

    if ($processed_count === 0 && $failed_count === 0 && $cleaned === 0) {
        log_message("No new payments to process and no expired transactions.");
    }

} catch (Exception $e) {
    log_message("❌ Fatal Error: " . $e->getMessage());
    log_message("Stack trace: " . $e->getTraceAsString());

    if (function_exists('sendTele') && function_exists('templateTele')) {
        $telegram_msg = "🚨 LỖI NGHIÊM TRỌNG - HỆ THỐNG KIỂM TRA PAYOS!\n";
        $telegram_msg .= "❌ Lỗi: " . $e->getMessage() . "\n";
        $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y");

        sendTele(templateTele($telegram_msg));
    }
}

// Release lock
flock($lock_fp, LOCK_UN);
fclose($lock_fp);

log_message("========== PayOS Payment Checker Finished ==========\n");