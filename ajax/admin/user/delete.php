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

// Validate request type
$type = isset($_POST['type']) ? trim($_POST['type']) : '';

if ($type !== 'Del_Mem') {
    echo json_encode(['status' => false, 'message' => 'Invalid request type.']);
    exit;
}

// Validate and sanitize account ID
$id = isset($_POST['id']) ? abs(intval($_POST['id'])) : 0;

if ($id <= 0) {
    echo json_encode(['status' => false, 'message' => 'Invalid account ID.']);
    exit;
}

try {
    // Get database connection
    $db = $CVH->connect_db();
    
    if (!$db) {
        throw new Exception('Database connection failed');
    }
    
    // Check if account exists before deleting
    $check_query = "SELECT a.id, a.username, COUNT(p.id) as player_count 
                    FROM account a 
                    LEFT JOIN player p ON p.account_id = a.id 
                    WHERE a.id = ? 
                    GROUP BY a.id 
                    LIMIT 1";
    
    $check_stmt = mysqli_prepare($db, $check_query);
    
    if (!$check_stmt) {
        throw new Exception('Failed to prepare check statement');
    }
    
    mysqli_stmt_bind_param($check_stmt, "i", $id);
    mysqli_stmt_execute($check_stmt);
    $check_result = mysqli_stmt_get_result($check_stmt);
    
    if (mysqli_num_rows($check_result) === 0) {
        mysqli_stmt_close($check_stmt);
        echo json_encode(['status' => false, 'message' => 'Tài khoản không tồn tại!']);
        exit;
    }
    
    $account_data = mysqli_fetch_assoc($check_result);
    $username = $account_data['username'];
    $player_count = $account_data['player_count'];
    mysqli_stmt_close($check_stmt);
    
    // Start transaction for data integrity
    mysqli_begin_transaction($db);
    
    try {
        // Delete players associated with this account
        if ($player_count > 0) {
            $delete_player_query = "DELETE FROM player WHERE account_id = ?";
            $delete_player_stmt = mysqli_prepare($db, $delete_player_query);
            
            if (!$delete_player_stmt) {
                throw new Exception('Failed to prepare delete player statement');
            }
            
            mysqli_stmt_bind_param($delete_player_stmt, "i", $id);
            
            if (!mysqli_stmt_execute($delete_player_stmt)) {
                throw new Exception('Failed to delete player records');
            }
            
            mysqli_stmt_close($delete_player_stmt);
        }
        
        // Delete account
        $delete_account_query = "DELETE FROM account WHERE id = ?";
        $delete_account_stmt = mysqli_prepare($db, $delete_account_query);
        
        if (!$delete_account_stmt) {
            throw new Exception('Failed to prepare delete account statement');
        }
        
        mysqli_stmt_bind_param($delete_account_stmt, "i", $id);
        
        if (!mysqli_stmt_execute($delete_account_stmt)) {
            throw new Exception('Failed to delete account');
        }
        
        $affected_rows = mysqli_stmt_affected_rows($delete_account_stmt);
        mysqli_stmt_close($delete_account_stmt);
        
        if ($affected_rows > 0) {
            // Commit transaction
            mysqli_commit($db);
            
            echo json_encode([
                'status' => true, 
                'message' => "Xóa tài khoản '{$username}' (#{$id}) và {$player_count} nhân vật thành công!",
                'account_id' => $id,
                'username' => $username,
                'players_deleted' => $player_count
            ]);
        } else {
            // Rollback if no rows affected
            mysqli_rollback($db);
            echo json_encode(['status' => false, 'message' => 'Không thể xóa tài khoản.']);
        }
        
    } catch (Exception $e) {
        // Rollback transaction on error
        mysqli_rollback($db);
        throw $e;
    }
    
} catch (Exception $e) {
    // Log error (you should implement proper logging)
    error_log('Delete.php error: ' . $e->getMessage());
    
    http_response_code(500);
    echo json_encode([
        'status' => false, 
        'message' => 'Có lỗi xảy ra khi xóa tài khoản. Vui lòng thử lại!'
    ]);
}
?>