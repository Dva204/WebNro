<?php
/**
 * Get Recharge Configuration
 * Returns supported cards, banks, and settings as JSON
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
    'data' => []
];

try {
    // Load configuration
    $config = require_once 'config.php';

    // Check if user is logged in for personalized content
    $user = null;
    if (is_logged_in()) {
        $user = get_logged_in_user();
    }

    // Add transfer code to config if user is logged in
    if ($user) {
        $config['transfer_code'] = 'NT' . $user['id'];
        $config['user'] = [
            'id' => $user['id'],
            'username' => $user['username']
        ];
    }

    // Success response
    $response['success'] = true;
    $response['message'] = 'Lấy cấu hình thành công.';
    $response['data'] = $config;

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;