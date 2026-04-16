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

// Validate and sanitize input
$status = isset($_POST['status']) ? intval($_POST['status']) : null;
$id = isset($_POST['id']) ? intval($_POST['id']) : null;

// Validate status value (should be 0 or 1)
if ($status !== 0 && $status !== 1) {
    echo json_encode(['status' => false, 'message' => 'Invalid status value. Must be 0 or 1.']);
    exit;
}

// Validate ID
if ($id === null || $id <= 0) {
    echo json_encode(['status' => false, 'message' => 'Invalid account ID.']);
    exit;
}

try {
    // Get database connection
    $db = $CVH->connect_db();
    
    if (!$db) {
        throw new Exception('Database connection failed');
    }
    
    // Check if account exists before updating
    $check_query = "SELECT id, username FROM account WHERE id = ? LIMIT 1";
    $check_stmt = mysqli_prepare($db, $check_query);
    
    if (!$check_stmt) {
        throw new Exception('Failed to prepare check statement');
    }
    
    mysqli_stmt_bind_param($check_stmt, "i", $id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) === 0) {
        mysqli_stmt_close($check_stmt);
        echo json_encode(['status' => false, 'message' => 'Account not found.']);
        exit;
    }
    
    $account_data = mysqli_fetch_assoc($check_result);
    $username = $account_data['username'];
    mysqli_stmt_close($check_stmt);
    
    // Update account ban status using prepared statement
    $update_query = "UPDATE account SET ban = ? WHERE id = ?";
    $update_stmt = mysqli_prepare($db, $update_query);
    
    if (!$update_stmt) {
        throw new Exception('Failed to prepare update statement');
    }
    
    mysqli_stmt_bind_param($update_stmt, "ii", $status, $id);
    $result = mysqli_stmt_execute($update_stmt);
    
    if ($result) {
        $affected_rows = mysqli_stmt_affected_rows($update_stmt);
        mysqli_stmt_close($update_stmt);
        
        if ($affected_rows > 0) {
            $status_text = $status === 1 ? 'banned' : 'unbanned';
            echo json_encode([
                'status' => true, 
                'message' => "Account '{$username}' (#{$id}) has been {$status_text} successfully.",
                'account_id' => $id,
                'username' => $username,
                'new_status' => $status
            ]);
        } else {
            echo json_encode([
                'status' => true, 
                'message' => 'No changes made. Ban status already set.',
                'account_id' => $id,
                'username' => $username,
                'new_status' => $status
            ]);
        }
    } else {
        mysqli_stmt_close($update_stmt);
        throw new Exception('Failed to update ban status');
    }
    
} catch (Exception $e) {
    // Log error (you should implement proper logging)
    error_log('Baner.php error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'status' => false, 
        'message' => 'An error occurred while updating ban status.'
    ]);
}
?>