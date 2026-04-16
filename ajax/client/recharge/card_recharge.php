<?php
/**
 * Card Recharge Handler with TheSieuRe.com API Integration
 * Handles card top-up requests (Viettel, Vinaphone, Mobifone)
 * Sends cards to TheSieuRe.com API for charging
 * Inserts data into 'topup' table and 'trans_log' table
 */
// START SESSION FIRST - CRITICAL FIX FOR 403 ERROR!
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header('Content-Type: application/json');
require_once '../../../includes/functions.php';
require_once '../../../includes/autoload.php';

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);


/**
 * Check rate limit for card recharge
 * Prevents spam and abuse
 */
function check_card_recharge_rate_limit($user_id, $username)
{
    global $pdo;

    // Maximum 5 card submissions per minute
    $limit = 5;
    $period = 60; // seconds

    $stmt = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM topup 
        WHERE username = ?
        AND time >= DATE_SUB(NOW(), INTERVAL ? SECOND)
    ");
    $stmt->execute([$username, $period]);
    $result = $stmt->fetch();

    if ($result['count'] >= $limit) {
        throw new Exception(
            'Bạn đã nạp quá nhiều thẻ trong thời gian ngắn. ' .
            'Vui lòng đợi ' . $period . ' giây trước khi thử lại.'
        );
    }

    // Daily limit: 20 cards per day
    $daily_limit = 20;

    $stmt_daily = $pdo->prepare("
        SELECT COUNT(*) as count 
        FROM topup 
        WHERE username = ?
        AND time >= CURDATE()
    ");
    $stmt_daily->execute([$username]);
    $result_daily = $stmt_daily->fetch();

    if ($result_daily['count'] >= $daily_limit) {
        throw new Exception(
            'Bạn đã đạt giới hạn nạp thẻ hôm nay (' . $daily_limit . ' thẻ/ngày). ' .
            'Vui lòng thử lại vào ngày mai.'
        );
    }
}


// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'data' => []
];



try {

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        if (
            !isset($_POST['csrf_token']) ||
            !isset($_SESSION['csrf_token']) ||
            !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])
        ) {
            http_response_code(403);
            echo json_encode([
                'success' => false,
                'message' => 'CSRF token không hợp lệ!'
            ], JSON_UNESCAPED_UNICODE);
            exit;
        }
    }
    // Check if user is logged in
    if (!is_logged_in()) {
        throw new Exception('Vui lòng đăng nhập để sử dụng chức năng này.');
    }

    // Get logged in user
    $user = get_logged_in_user();
    if (!$user) {
        throw new Exception('Không thể xác thực người dùng.');
    }
    // USE IT: Add this line after user verification
    check_card_recharge_rate_limit($user['id'], $user['username']);
    // Check request method
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        throw new Exception('Phương thức request không hợp lệ.');
    }

    // Get and validate input data
    $card_type = isset($_POST['card_type']) ? trim($_POST['card_type']) : '';
    $card_serial = isset($_POST['card_serial']) ? trim($_POST['card_serial']) : '';
    $card_code = isset($_POST['card_code']) ? trim($_POST['card_code']) : '';
    $card_amount = isset($_POST['card_amount']) ? intval($_POST['card_amount']) : 0;

    // Validation
    if (empty($card_type)) {
        throw new Exception('Vui lòng chọn loại thẻ.');
    }

    if (empty($card_serial)) {
        throw new Exception('Vui lòng nhập số seri.');
    }

    if (empty($card_code)) {
        throw new Exception('Vui lòng nhập mã thẻ.');
    }

    if ($card_amount <= 0) {
        throw new Exception('Vui lòng chọn mệnh giá thẻ.');
    }

    // Validate card type
    $valid_card_types = ['VIETTEL', 'VINAPHONE', 'MOBIFONE'];
    if (!in_array(strtoupper($card_type), $valid_card_types)) {
        throw new Exception('Loại thẻ không hợp lệ.');
    }

    // Validate card amount
    $valid_amounts = [10000, 20000, 30000, 50000, 100000, 200000, 300000, 500000];
    if (!in_array($card_amount, $valid_amounts)) {
        throw new Exception('Mệnh giá thẻ không hợp lệ.');
    }

    // Validate serial and code format
    if (strlen($card_serial) < 10 || strlen($card_serial) > 20) {
        throw new Exception('Số seri không hợp lệ (10-20 ký tự).');
    }

    if (strlen($card_code) < 10 || strlen($card_code) > 20) {
        throw new Exception('Mã thẻ không hợp lệ (10-20 ký tự).');
    }

    // Get database connection
    global $pdo;

    // Check for duplicate card in last 24 hours
    $stmt_check = $pdo->prepare("
        SELECT id FROM topup 
        WHERE code = ? AND seri = ? 
        AND time >= DATE_SUB(NOW(), INTERVAL 24 HOUR)
    ");
    $stmt_check->execute([$card_code, $card_serial]);

    if ($stmt_check->fetch()) {
        throw new Exception('Thẻ này đã được sử dụng trong vòng 24 giờ qua.');
    }

    // Generate unique request ID
    $request_id = 'CARD_' . strtoupper($card_type) . '_' . time() . '_' . rand(1000, 9999);

    // ===== THESIEURE.COM API CONFIGURATION =====
    // TODO: Move these to config file or database
    $api_partner_id = get_setting('thesieure_partner_id');
    $api_partner_key = get_setting('thesieure_partner_key');

    if (empty($api_partner_id) || empty($api_partner_key)) {
        throw new Exception('API credentials not configured. Please contact administrator.');
    }

    // Move to config or database
    $api_url = get_setting('thesieure_api_url') ?? 'https://thesieure.com/chargingws/v2';
    // Map card types to API telco codes
    $telco_map = [
        'VIETTEL' => 'VIETTEL',
        'VINAPHONE' => 'VINAPHONE',
        'MOBIFONE' => 'MOBIFONE'
    ];

    // Prepare API request data
    $api_data = [
        'telco' => $telco_map[strtoupper($card_type)],
        'amount' => $card_amount,
        'serial' => $card_serial,
        'code' => $card_code,
        'request_id' => $request_id,
        'partner_id' => $api_partner_id,
        'command' => 'charging'
    ];

    // Generate signature (sign = md5(partner_key + code + serial))
    $sign = md5($api_partner_key . $card_code . $card_serial);
    $api_data['sign'] = $sign;

    // Send request to TheSieuRe.com API
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $api_url);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($api_data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
    curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, false);
    curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36');

    $api_response = curl_exec($ch);
    $curl_error = curl_error($ch);
    $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    // Check for cURL errors
    if ($curl_error) {
        throw new Exception('Lỗi kết nối API: ' . $curl_error);
    }

    // Parse API response
    $api_result = json_decode($api_response, true);

    // Check if API call was successful
    if (!$api_result) {
        throw new Exception('Không thể kết nối đến hệ thống nạp thẻ. Vui lòng thử lại sau.');
    }

    // $api_result = [
    //     'status' => 99,
    //     'message' => 'FAKE API - TEST LOCAL'
    // ];

    // TheSieuRe.com API Response Status Codes:
    // 99 = Processing (Card sent successfully, waiting for callback)
    // 100 = Success (Card charged successfully)
    // 1 = Wrong card/serial
    // 2 = Card used
    // 3 = Wrong amount
    // 4 = System maintenance
    // Other = Error

    $api_status = isset($api_result['status']) ? intval($api_result['status']) : 0;
    $api_message = isset($api_result['message']) ? $api_result['message'] : 'Unknown error';

    // Check API status
    if ($api_status == 99 || $api_status == 100) {
        // Card accepted by API - Save to database
        $pdo->beginTransaction();

        try {
            // Insert into 'topup' table
            $stmt_topup = $pdo->prepare("
                INSERT INTO topup (
                    request_id, 
                    status, 
                    vnd, 
                    username, 
                    seri, 
                    code, 
                    loaithe, 
                    time
                ) VALUES (?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt_topup->execute([
                $request_id,
                0, // 0 = Processing (waiting for callback)
                $card_amount,
                $user['username'],
                $card_serial,
                $card_code,
                strtoupper($card_type)
            ]);

            $topup_id = $pdo->lastInsertId();

            // Insert into 'trans_log' table
            $stmt_trans = $pdo->prepare("
                INSERT INTO trans_log (
                    account_id,
                    name,
                    amount,
                    seri,
                    pin,
                    type,
                    status,
                    trans_id,
                    date
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())
            ");

            $stmt_trans->execute([
                $user['id'],
                $user['username'],
                $card_amount,
                $card_serial,
                $card_code,
                strtoupper($card_type),
                0, // 0 = Processing
                $request_id
            ]);

            // Commit transaction
            $pdo->commit();

            // Success response
            $response['success'] = true;
            $response['message'] = 'Gửi thẻ thành công! Vui lòng đợi hệ thống xử lý (1-5 phút).';
            $response['data'] = [
                'topup_id' => $topup_id,
                'request_id' => $request_id,
                'card_type' => strtoupper($card_type),
                'amount' => $card_amount,
                'status' => 'processing',
                'api_status' => $api_status,
                'api_message' => $api_message
            ];

            // Send Telegram notification - Success
            if (function_exists('sendTele') && function_exists('templateTele')) {
                $telegram_msg = "⏳ NẠP THẺ MỚI - ĐANG CHỜ DUYỆT!\n";
                $telegram_msg .= "👤 Người dùng: " . $user['username'] . " (ID: " . $user['id'] . ")\n";
                $telegram_msg .= "💰 Số tiền: Đang xử lý...\n";
                $telegram_msg .= "🎫 Mệnh giá: " . number_format($card_amount) . "đ\n";
                $telegram_msg .= "📱 Loại thẻ: " . strtoupper($card_type) . "\n";
                $telegram_msg .= "🔢 Mã GD: " . $request_id . "\n";
                $telegram_msg .= "🔑 Mã thẻ: " . substr($card_code, 0, 4) . "****" . substr($card_code, -4) . "\n";
                $telegram_msg .= "📟 Serial: " . $card_serial . "\n";
                $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y") . "\n";
                $telegram_msg .= "📊 Trạng thái: Đã gửi lên API, chờ callback";

                sendTele(templateTele($telegram_msg));
            }

            // Log the action
            if (function_exists('log_user_action')) {
                log_user_action($user['id'], 'CARD_RECHARGE', 'Nạp thẻ ' . strtoupper($card_type) . ' mệnh giá ' . number_format($card_amount) . 'đ');
            }

        } catch (Exception $e) {
            // Rollback on error
            $pdo->rollBack();

            // Send Telegram notification - Database Error
            if (function_exists('sendTele') && function_exists('templateTele')) {
                $telegram_msg = "🚫 LỖI XỬ LÝ NẠP THẺ!\n";
                $telegram_msg .= "👤 Người dùng: " . $user['username'] . " (ID: " . $user['id'] . ")\n";
                $telegram_msg .= "💰 Số tiền: 0đ (không được xử lý)\n";
                $telegram_msg .= "🎫 Mệnh giá: " . number_format($card_amount) . "đ\n";
                $telegram_msg .= "📱 Loại thẻ: " . strtoupper($card_type) . "\n";
                $telegram_msg .= "🔑 Mã thẻ: " . substr($card_code, 0, 4) . "****" . substr($card_code, -4) . "\n";
                $telegram_msg .= "📟 Serial: " . $card_serial . "\n";
                $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y") . "\n";
                $telegram_msg .= "❌ Lỗi: " . $e->getMessage();

                sendTele(templateTele($telegram_msg));
            }

            throw new Exception('Lỗi khi xử lý giao dịch: ' . $e->getMessage());
        }

    } else {
        // API rejected the card
        $error_messages = [
            1 => 'Sai mã thẻ hoặc seri. Vui lòng kiểm tra lại.',
            2 => 'Thẻ đã được sử dụng.',
            3 => 'Sai mệnh giá thẻ.',
            4 => 'Hệ thống đang bảo trì. Vui lòng thử lại sau.',
            0 => 'Lỗi không xác định từ hệ thống nạp thẻ.'
        ];

        $error_message = isset($error_messages[$api_status]) ? $error_messages[$api_status] : $api_message;

        // Send Telegram notification - API Error
        if (function_exists('sendTele') && function_exists('templateTele')) {
            $telegram_msg = "🚫 GỬI THẺ THẤT BẠI!\n";
            $telegram_msg .= "👤 Người dùng: " . $user['username'] . " (ID: " . $user['id'] . ")\n";
            $telegram_msg .= "💰 Số tiền: 0đ (không được xử lý)\n";
            $telegram_msg .= "🎫 Mệnh giá: " . number_format($card_amount) . "đ\n";
            $telegram_msg .= "📱 Loại thẻ: " . strtoupper($card_type) . "\n";
            $telegram_msg .= "🔑 Mã thẻ: " . substr($card_code, 0, 4) . "****" . substr($card_code, -4) . "\n";
            $telegram_msg .= "📟 Serial: " . $card_serial . "\n";
            $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y") . "\n";
            $telegram_msg .= "❌ Lỗi API: " . $error_message . "\n";
            $telegram_msg .= "🔥 Status API: " . $api_status;

            sendTele(templateTele($telegram_msg));
        }

        throw new Exception($error_message);
    }

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();

    // Send Telegram notification - Validation Error (if user info available)
    if (isset($user) && !isset($api_status) && function_exists('sendTele') && function_exists('templateTele')) {
        $telegram_msg = "⚠️ NẠP THẺ THẤT BẠI - LỖI VALIDATION!\n";
        $telegram_msg .= "👤 Người dùng: " . $user['username'] . " (ID: " . $user['id'] . ")\n";
        $telegram_msg .= "❌ Lỗi: " . $e->getMessage() . "\n";
        $telegram_msg .= "⏰ Thời gian: " . date("H:i:s d/m/Y");

        sendTele(templateTele($telegram_msg));
    }
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;