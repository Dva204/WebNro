<?php
/**
 * TheSieuRe.com Callback Handler - WITH SEPARATE LOGGING
 * Receives and processes callback from TheSieuRe.com API
 * Updates card recharge status based on API response
 * 
 * LOGGING FEATURES:
 * - card_invalid.log - Logs all invalid cards (status -1)
 * - card_wrong_amount.log - Logs all wrong amount cards (status 2)
 * 
 * STATUS CODES (from config.php):
 * 1 = Success
 * 0 = Processing
 * -1 = Failed - Invalid card
 * 2 = Failed - Amount invalid
 * 
 * DATABASE SCHEMA:
 * - account table: id, username, vnd, tongnap
 * - player table: id, account_id, tong_nap
 * - topup table: id, request_id, status, vnd, username, seri, code, loaithe, time
 * - trans_log table: id, account_id, name, amount, status, trans_id, date
 */

header('Content-Type: application/json');
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/functions.php';
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';


// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 0);

/**
 * Log invalid card to file
 */
function log_invalid_card($data) {
    $log_file = __DIR__ . '/logs/card_invalid.log';
    
    // Create logs directory if it doesn't exist
    if (!file_exists(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0755, true);
    }
    
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'request_id' => $data['request_id'] ?? 'N/A',
        'username' => $data['username'] ?? 'N/A',
        'telco' => $data['telco'] ?? 'N/A',
        'declared_value' => $data['declared_value'] ?? 0,
        'actual_value' => $data['actual_value'] ?? 0,
        'serial' => $data['serial'] ?? 'N/A',
        'code_masked' => $data['code_masked'] ?? 'N/A',
        'api_status' => $data['api_status'] ?? 'N/A',
        'api_message' => $data['api_message'] ?? 'N/A',
        'reason' => 'Invalid Card'
    ];
    
    $log_line = json_encode($log_entry, JSON_UNESCAPED_UNICODE) . "\n";
    file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
}

/**
 * Log wrong amount card to file
 */
function log_wrong_amount_card($data) {
    $log_file = __DIR__ . '/logs/card_wrong_amount.log';
    
    // Create logs directory if it doesn't exist
    if (!file_exists(__DIR__ . '/logs')) {
        mkdir(__DIR__ . '/logs', 0755, true);
    }
    
    $log_entry = [
        'timestamp' => date('Y-m-d H:i:s'),
        'request_id' => $data['request_id'] ?? 'N/A',
        'username' => $data['username'] ?? 'N/A',
        'telco' => $data['telco'] ?? 'N/A',
        'declared_value' => $data['declared_value'] ?? 0,
        'actual_value' => $data['actual_value'] ?? 0,
        'difference' => ($data['actual_value'] ?? 0) - ($data['declared_value'] ?? 0),
        'serial' => $data['serial'] ?? 'N/A',
        'code_masked' => $data['code_masked'] ?? 'N/A',
        'api_status' => $data['api_status'] ?? 'N/A',
        'api_message' => $data['api_message'] ?? 'N/A',
        'reason' => 'Wrong Amount'
    ];
    
    $log_line = json_encode($log_entry, JSON_UNESCAPED_UNICODE) . "\n";
    file_put_contents($log_file, $log_line, FILE_APPEND | LOCK_EX);
}

// Log all incoming requests for debugging
$log_data = [
    'timestamp' => date('Y-m-d H:i:s'),
    'method' => $_SERVER['REQUEST_METHOD'],
    'ip' => $_SERVER['REMOTE_ADDR'] ?? 'unknown',
    'post_data' => $_POST
];

// Save to general callback log file (optional - uncomment if needed)
// file_put_contents(__DIR__ . '/logs/thesieure_callback.log', json_encode($log_data, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND);

// Initialize response
$response = [
    'status' => 'error',
    'message' => 'Invalid request'
];

try {
    // Get callback data from TheSieuRe.com
    // Use $_POST for security instead of $_REQUEST
    $request_id = isset($_POST['request_id']) ? trim($_POST['request_id']) : '';
    $status = isset($_POST['status']) ? intval($_POST['status']) : 0;
    $declared_value = isset($_POST['declared_value']) ? intval($_POST['declared_value']) : 0;
    $value = isset($_POST['value']) ? intval($_POST['value']) : 0;
    $amount = isset($_POST['amount']) ? intval($_POST['amount']) : 0;
    $code = isset($_POST['code']) ? trim($_POST['code']) : '';
    $serial = isset($_POST['serial']) ? trim($_POST['serial']) : '';
    $telco = isset($_POST['telco']) ? trim($_POST['telco']) : '';
    $message = isset($_POST['message']) ? trim($_POST['message']) : '';

    // Validate required fields
    if (empty($request_id)) {
        throw new Exception('Missing request_id');
    }

    // Validate request_id format
    if (!preg_match('/^CARD_[A-Z]+_[0-9]+_[0-9]+$/', $request_id)) {
        throw new Exception('Invalid request_id format');
    }

    // Get API configuration
    $api_partner_key = get_setting('thesieure_partner_key');
    
    if (empty($api_partner_key)) {
        throw new Exception('API partner key not configured');
    }

    // Verify signature (REQUIRED - not optional)
    if (!isset($_POST['sign'])) {
        throw new Exception('Missing signature');
    }

    $received_sign = $_POST['sign'];
    $expected_sign = md5($api_partner_key . $code . $serial);
    
    if ($received_sign !== $expected_sign) {
        throw new Exception('Invalid signature');
    }

    // Get database connection
    global $pdo;

    // Start transaction FIRST to maintain lock consistency
    $pdo->beginTransaction();

    try {
        // Find the transaction in database WITH ROW LOCK to prevent race conditions
        $stmt = $pdo->prepare("
            SELECT id, username, vnd, status, seri, code 
            FROM topup 
            WHERE request_id = ?
            FOR UPDATE
        ");
        $stmt->execute([$request_id]);
        $transaction = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$transaction) {
            throw new Exception('Transaction not found: ' . $request_id);
        }

        // Check if already processed (prevent duplicate processing)
        if ($transaction['status'] != 0) {
            // Already processed - rollback and return success to prevent retries
            $pdo->rollBack();
            
            $response['status'] = 'success';
            $response['message'] = 'Transaction already processed';
            echo json_encode($response);
            exit;
        }

        // TheSieuRe.com API status codes:
        // 1 = Success (card is valid and charged)
        // 2 = Wrong amount (card value different from declared) - TREAT AS FAILED per config.php
        // 3 = Invalid card
        // 99 = Processing

        $new_status = -1; // Default: failed
        $actual_amount = $value > 0 ? $value : $amount;
        
        // Mask card code for logging (show first 4 and last 4 digits)
        $code_masked = strlen($code) >= 8 
            ? substr($code, 0, 4) . '****' . substr($code, -4) 
            : '****';
        
        if ($status == 1) {
            // Success - correct amount
            $new_status = 1;
        } elseif ($status == 2) {
            // Wrong amount - FAILED per config.php (status code 2 = failed - amount invalid)
            $new_status = 2;
            
            // LOG WRONG AMOUNT CARD
            log_wrong_amount_card([
                'request_id' => $request_id,
                'username' => $transaction['username'],
                'telco' => $telco,
                'declared_value' => $declared_value,
                'actual_value' => $value,
                'serial' => $serial,
                'code_masked' => $code_masked,
                'api_status' => $status,
                'api_message' => $message
            ]);
            
        } elseif ($status == 3) {
            // Invalid card
            $new_status = -1;
            
            // LOG INVALID CARD
            log_invalid_card([
                'request_id' => $request_id,
                'username' => $transaction['username'],
                'telco' => $telco,
                'declared_value' => $declared_value,
                'actual_value' => $value,
                'serial' => $serial,
                'code_masked' => $code_masked,
                'api_status' => $status,
                'api_message' => $message
            ]);
            
        } elseif ($status == 4) {
            // Processing (rare edge case)
            $new_status = 0;
        } elseif ($status == 99) {
            // Still processing - don't update, rollback and exit
            $pdo->rollBack();
            
            $response['status'] = 'success';
            $response['message'] = 'Still processing';
            echo json_encode($response);
            exit;
        } else {
            // Unknown status - mark as failed and log as invalid
            $new_status = -1;
            $actual_amount = 0;
            
            // LOG INVALID CARD (unknown status)
            log_invalid_card([
                'request_id' => $request_id,
                'username' => $transaction['username'],
                'telco' => $telco,
                'declared_value' => $declared_value,
                'actual_value' => $value,
                'serial' => $serial,
                'code_masked' => $code_masked,
                'api_status' => $status,
                'api_message' => $message ?: 'Unknown status code'
            ]);
        }

        // Update topup table
        $stmt_update_topup = $pdo->prepare("
            UPDATE topup 
            SET status = ?, vnd = ?
            WHERE request_id = ?
        ");
        $stmt_update_topup->execute([$new_status, $actual_amount, $request_id]);

        // Update trans_log table
        $stmt_update_log = $pdo->prepare("
            UPDATE trans_log 
            SET status = ?, amount = ?
            WHERE trans_id = ?
        ");
        $stmt_update_log->execute([$new_status, $actual_amount, $request_id]);

        if ($new_status == 1) {
            // ============================================================
            // SUCCESS - ADD MONEY TO USER ACCOUNT AND PLAYER
            // ============================================================

            // Get user account information
            $stmt_account = $pdo->prepare("
                SELECT id, username, vnd, tongnap
                FROM account 
                WHERE username = ?
            ");
            $stmt_account->execute([$transaction['username']]);
            $account = $stmt_account->fetch(PDO::FETCH_ASSOC);

            if (!$account) {
                throw new Exception('User account not found: ' . $transaction['username']);
            }

            // Calculate bonus (if any)
            $bonus_percent = get_setting('recharge_bonus_percent') ?? 0;
            $bonus_percent = max(0, min((float)$bonus_percent, 100)); // Limit to 0-100%
            $bonus_amount = 0;
            
            if ($bonus_percent > 0) {
                $bonus_amount = floor(($actual_amount * $bonus_percent) / 100);
            }
            
            $total_amount = $actual_amount + $bonus_amount;

            // ============================================================
            // UPDATE ACCOUNT TABLE
            // ============================================================
            $stmt_update_account = $pdo->prepare("
                UPDATE account 
                SET vnd = vnd + ?,
                    tongnap = tongnap + ?
                WHERE id = ?
            ");
            $stmt_update_account->execute([
                $total_amount,      // Credit balance with bonus
                $actual_amount,     // Track total recharge without bonus
                $account['id']
            ]);
            
            if ($stmt_update_account->rowCount() === 0) {
                throw new Exception('Failed to update account balance');
            }

            // ============================================================
            // UPDATE PLAYER TABLE
            // ============================================================
            // Note: Player table uses account_id as foreign key
            $stmt_update_player = $pdo->prepare("
                UPDATE player 
                SET tong_nap = tong_nap + ?
                WHERE account_id = ?
            ");
            $stmt_update_player->execute([
                $actual_amount,     // Track total recharge without bonus
                $account['id']
            ]);
            
            // Check if player record was updated
            $player_updated = $stmt_update_player->rowCount() > 0;
            
            // Get updated balances for telegram notification
            $stmt_balances = $pdo->prepare("
                SELECT 
                    a.vnd as current_balance, 
                    a.tongnap as total_recharge_account,
                    p.tong_nap as total_recharge_player,
                    p.id as player_id
                FROM account a
                LEFT JOIN player p ON a.id = p.account_id
                WHERE a.id = ?
            ");
            $stmt_balances->execute([$account['id']]);
            $balances = $stmt_balances->fetch(PDO::FETCH_ASSOC);

            // Commit transaction BEFORE sending telegram
            $pdo->commit();

            // ============================================================
            // SEND TELEGRAM NOTIFICATION - SUCCESS
            // ============================================================
            try {
                if (function_exists('sendTele') && function_exists('templateTele')) {
                    $telegram_msg = "✅ NẠP THẺ THÀNH CÔNG!\n";
                    $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    $telegram_msg .= "👤 Người dùng: " . $transaction['username'] . "\n";
                    $telegram_msg .= "🆔 Account ID: " . $account['id'] . "\n";
                    
                    if ($balances['player_id']) {
                        $telegram_msg .= "🎮 Player ID: " . $balances['player_id'] . "\n";
                    } else {
                        $telegram_msg .= "⚠️ Player: Chưa tạo nhân vật\n";
                    }
                    
                    $telegram_msg .= "\n💳 THÔNG TIN THẺ:\n";
                    $telegram_msg .= "💰 Giá trị thực: " . number_format($actual_amount) . "đ\n";
                    
                    if ($bonus_amount > 0) {
                        $telegram_msg .= "🎁 Thưởng: " . number_format($bonus_amount) . "đ (" . $bonus_percent . "%)\n";
                        $telegram_msg .= "💵 Tổng cộng: " . number_format($total_amount) . "đ\n";
                    }
                    
                    $telegram_msg .= "🎫 Mệnh giá: " . number_format($declared_value) . "đ\n";
                    $telegram_msg .= "📱 Loại thẻ: " . strtoupper($telco) . "\n";
                    $telegram_msg .= "🔑 Mã thẻ: " . $code_masked . "\n";
                    $telegram_msg .= "📟 Serial: " . $serial . "\n";
                    
                    $telegram_msg .= "\n📊 CẬP NHẬT TÀI KHOẢN:\n";
                    $telegram_msg .= "💳 Số dư VND: " . number_format($balances['current_balance'] ?? 0) . "đ\n";
                    $telegram_msg .= "📈 Tổng nạp (Account): " . number_format($balances['total_recharge_account'] ?? 0) . "đ\n";
                    
                    if ($player_updated && isset($balances['total_recharge_player'])) {
                        $telegram_msg .= "🎮 Tổng nạp (Player): " . number_format($balances['total_recharge_player']) . "đ\n";
                    } else {
                        $telegram_msg .= "🎮 Tổng nạp (Player): Chưa có nhân vật\n";
                    }
                    
                    $telegram_msg .= "\n🔢 Mã GD: " . $request_id . "\n";
                    $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y") . "\n";
                    $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    $telegram_msg .= "✨ Trạng thái: Đã cộng tiền thành công";
                    
                    sendTele(templateTele($telegram_msg));
                }
            } catch (Exception $e) {
                // Log telegram error but don't fail the transaction
                error_log('Telegram notification failed: ' . $e->getMessage());
            }

            // Success response
            $response['status'] = 'success';
            $response['message'] = 'Callback processed successfully';
            $response['data'] = [
                'account_id' => $account['id'],
                'username' => $transaction['username'],
                'actual_amount' => $actual_amount,
                'bonus_amount' => $bonus_amount,
                'total_amount' => $total_amount,
                'player_updated' => $player_updated
            ];

        } else {
            // ============================================================
            // FAILED - CARD INVALID OR WRONG AMOUNT
            // ============================================================
            
            // Commit the status update (mark as failed)
            $pdo->commit();
            
            // Get status message from config
            $status_messages = [
                1 => 'Thành công',
                0 => 'Đang xử lý',
                -1 => 'Thất bại - Thẻ sai hoặc đã qua sử dụng',
                2 => 'Thất bại - Thẻ sai mệnh giá'
            ];
            
            $status_message = $status_messages[$new_status] ?? 'Thất bại';
            
            // Send Telegram notification - Failed
            try {
                if (function_exists('sendTele') && function_exists('templateTele')) {
                    $telegram_msg = "❌ NẠP THẺ THẤT BẠI!\n";
                    $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    $telegram_msg .= "👤 Người dùng: " . $transaction['username'] . "\n";
                    $telegram_msg .= "💰 Số tiền: 0đ (thẻ không hợp lệ)\n";
                    $telegram_msg .= "🎫 Mệnh giá khai báo: " . number_format($declared_value) . "đ\n";
                    
                    if ($status == 2) {
                        $telegram_msg .= "⚠️ Giá trị thực tế: " . number_format($value) . "đ (SAI MỆNH GIÁ)\n";
                        $telegram_msg .= "📊 Chênh lệch: " . number_format(abs($value - $declared_value)) . "đ\n";
                    }
                    
                    $telegram_msg .= "📱 Loại thẻ: " . strtoupper($telco) . "\n";
                    $telegram_msg .= "🔑 Mã thẻ: " . $code_masked . "\n";
                    $telegram_msg .= "📟 Serial: " . $serial . "\n";
                    $telegram_msg .= "🔢 Mã GD: " . $request_id . "\n";
                    $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y") . "\n";
                    $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
                    $telegram_msg .= "❌ Lỗi: " . $status_message . "\n";
                    $telegram_msg .= "📝 Chi tiết: " . ($message ?: 'Không có thông tin') . "\n";
                    $telegram_msg .= "🔥 Trạng thái API: " . $status;
                    
                    sendTele(templateTele($telegram_msg));
                }
            } catch (Exception $e) {
                // Log telegram error but don't fail
                error_log('Telegram notification failed: ' . $e->getMessage());
            }

            // Success response (callback was processed even though card failed)
            $response['status'] = 'success';
            $response['message'] = 'Callback processed - ' . $status_message;
        }

    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        throw new Exception('Database error: ' . $e->getMessage());
    }

} catch (Exception $e) {
    $response['status'] = 'error';
    $response['message'] = $e->getMessage();
    
    // Log error
    error_log('TheSieuRe Callback Error: ' . $e->getMessage());
    
    // Send error notification to telegram
    try {
        if (function_exists('sendTele') && function_exists('templateTele')) {
            $telegram_msg = "🚨 LỖI XỬ LÝ CALLBACK!\n";
            $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
            $telegram_msg .= "❌ Lỗi: " . $e->getMessage() . "\n";
            $telegram_msg .= "🔢 Request ID: " . ($request_id ?? 'N/A') . "\n";
            $telegram_msg .= "📍 IP: " . ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . "\n";
            $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y") . "\n";
            $telegram_msg .= "━━━━━━━━━━━━━━━━━━━━━━━━\n";
            $telegram_msg .= "⚠️ Cần kiểm tra hệ thống!";
            
            sendTele(templateTele($telegram_msg));
        }
    } catch (Exception $te) {
        // Ignore telegram errors in error handler
    }
}

// Return response
echo json_encode($response);
exit;