<?php
// Security check - ensure this file is accessed via proper HTTP referer
if (empty($_SERVER['HTTP_REFERER'])) {
    header('HTTP/1.0 403 Forbidden');
    echo json_encode(['status' => false, 'message' => 'Forbidden: Direct access not allowed.']);
    exit();
}

// Start session if not already started
if (!isset($_SESSION)) {
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

// Set content type to JSON
header('Content-Type: application/json');

// Admin access check
if (!isset($user['is_admin']) || !$user['is_admin']) {
    http_response_code(403);
    echo json_encode(['status' => false, 'message' => 'Access denied. Admin privileges required.']);
    exit;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['status' => false, 'message' => 'Method not allowed. Only POST requests accepted.']);
    exit;
}

// Validate and sanitize inputs
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
$key_name = isset($_POST['key_name']) ? trim($_POST['key_name']) : '';
$value = isset($_POST['value']) ? trim($_POST['value']) : '';
$description = isset($_POST['description']) ? trim($_POST['description']) : '';

// Validate ID
if ($id <= 0) {
    echo json_encode(['status' => false, 'message' => 'Invalid record ID.']);
    exit;
}

// Validate key_name (must be one of the allowed values)
$allowed_keys = ['ios_download_url', 'android_download_url', 'window_download_url'];
if (!in_array($key_name, $allowed_keys)) {
    echo json_encode(['status' => false, 'message' => 'Invalid platform type selected.']);
    exit;
}

// Validate URL
if (empty($value)) {
    echo json_encode(['status' => false, 'message' => 'Download URL is required.']);
    exit;
}

if (!filter_var($value, FILTER_VALIDATE_URL)) {
    echo json_encode(['status' => false, 'message' => 'Invalid URL format. Please enter a valid URL.']);
    exit;
}

// Validate URL scheme (must be http or https)
$url_parts = parse_url($value);
if (!isset($url_parts['scheme']) || !in_array($url_parts['scheme'], ['http', 'https'])) {
    echo json_encode(['status' => false, 'message' => 'URL must start with http:// or https://']);
    exit;
}

try {
    // Get database connection
    $db = $CVH->connect_db();
    
    if (!$db) {
        throw new Exception('Database connection failed');
    }
    
    // Check if record exists
    $check_query = "SELECT id, key_name FROM settings WHERE id = ? LIMIT 1";
    $check_stmt = mysqli_prepare($db, $check_query);
    
    if (!$check_stmt) {
        throw new Exception('Failed to prepare check statement');
    }
    
    mysqli_stmt_bind_param($check_stmt, "i", $id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) === 0) {
        mysqli_stmt_close($check_stmt);
        echo json_encode(['status' => false, 'message' => 'Record not found.']);
        exit;
    }
    
    $existing_data = mysqli_fetch_assoc($check_result);
    mysqli_stmt_close($check_stmt);
    
    // Verify key_name matches (can't change platform type)
    if ($existing_data['key_name'] !== $key_name) {
        echo json_encode(['status' => false, 'message' => 'Cannot change platform type. Please delete and create new.']);
        exit;
    }
    
    // Update download link
    $update_query = "UPDATE settings SET value = ?, description = ?, updated_at = NOW() WHERE id = ?";
    $update_stmt = mysqli_prepare($db, $update_query);
    
    if (!$update_stmt) {
        throw new Exception('Failed to prepare update statement');
    }
    
    mysqli_stmt_bind_param($update_stmt, "ssi", $value, $description, $id);
    $result = mysqli_stmt_execute($update_stmt);
    
    if ($result) {
        $affected_rows = mysqli_stmt_affected_rows($update_stmt);
        mysqli_stmt_close($update_stmt);
        
        // Get platform name for message
        $platform_names = [
            'ios_download_url' => 'iOS',
            'android_download_url' => 'Android',
            'window_download_url' => 'Windows'
        ];
        $platform_name = $platform_names[$key_name] ?? 'Unknown';
        
        if ($affected_rows > 0) {
            echo json_encode([
                'status' => true,
                'message' => "Cập nhật link download {$platform_name} thành công!",
                'id' => $id,
                'key_name' => $key_name,
                'value' => $value,
                'description' => $description
            ]);
        } else {
            echo json_encode([
                'status' => true,
                'message' => 'Không có thay đổi nào được thực hiện.',
                'id' => $id,
                'key_name' => $key_name,
                'value' => $value,
                'description' => $description
            ]);
        }
    } else {
        mysqli_stmt_close($update_stmt);
        throw new Exception('Failed to update download link');
    }
    
} catch (Exception $e) {
    // Log error
    error_log('Update download link error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'status' => false,
        'message' => 'Có lỗi xảy ra khi cập nhật link download. Vui lòng thử lại!'
    ]);
}
?>