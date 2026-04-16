<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/item_functions.php'; // Include the item functions

// Kiểm tra quyền
if(!$user['is_admin'] || (!$user['is_super_admin'])){
    echo json_encode(['status'=>false,'message'=>'Không có quyền xử lý buff item']);
    exit;
}

// Kiểm tra CSRF token
if(!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])){
    echo json_encode(['status'=>false,'message'=>'CSRF token không hợp lệ']);
    exit;
}

$request_id = isset($_POST['request_id']) ? intval($_POST['request_id']) : 0;
$action = isset($_POST['action']) ? trim($_POST['action']) : ''; // 'accept' or 'reject'

// Validation
if($request_id <= 0) {
    echo json_encode(['status'=>false,'message'=>'Request ID không hợp lệ']);
    exit;
}

if(!in_array($action, ['accept', 'reject'])) {
    echo json_encode(['status'=>false,'message'=>'Action không hợp lệ']);
    exit;
}

$conn = $CVH->connect_db();

// Lấy thông tin request
$stmt = mysqli_prepare($conn, "SELECT * FROM buff_requests WHERE id = ? AND status = 'pending'");
mysqli_stmt_bind_param($stmt, 'i', $request_id);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) == 0) {
    echo json_encode(['status'=>false,'message'=>'Không tìm thấy yêu cầu hoặc yêu cầu đã được xử lý']);
    exit;
}

$request = mysqli_fetch_assoc($result);

if($action == 'reject') {
    // Từ chối yêu cầu
    $stmt = mysqli_prepare($conn, "UPDATE buff_requests SET status = 'failed', result_message = 'Đã từ chối bởi admin', updated_at = NOW() WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $request_id);
    
    if(mysqli_stmt_execute($stmt)) {
        // Log admin action
        try {
            $CVH->insert('admin_log', [
                'admin_id' => $user['id'],
                'admin_name' => $user['username'],
                'action' => 'reject_buff_request',
                'details' => "Từ chối buff request #$request_id cho player {$request['player_name']}",
                'ip_address' => $_SERVER['REMOTE_ADDR'],
                'created_at' => date('Y-m-d H:i:s')
            ]);
        } catch(Exception $e) {
            // Silent error
        }
        
        echo json_encode(['status'=>true,'message'=>'Đã từ chối yêu cầu buff']);
    } else {
        echo json_encode(['status'=>false,'message'=>'Lỗi database: ' . mysqli_error($conn)]);
    }
    exit;
}

// Xử lý accept - Thực hiện buff item
$success = false;
$result_message = '';

try {
    // Parse options from string format to array
    $options_array = [];
    if(!empty($request['options_string'])) {
        $options = explode(';', $request['options_string']);
        foreach($options as $option) {
            $parts = explode('-', trim($option));
            if(count($parts) == 2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                $options_array[] = [
                    'id' => intval($parts[0]),
                    'param' => intval($parts[1])
                ];
            }
        }
    }
    
    // Use the addItemToPlayerBag function
    $add_result = addItemToPlayerBag(
        $CVH,
        $request['player_id'],
        $request['item_id'],
        $request['quantity'],
        $options_array
    );
    
    if($add_result['success']) {
        $success = true;
        $result_message = $add_result['message'];
        
        // Add detailed info
        $result_message .= " (Temp ID: {$add_result['item']['temp_id']})";
    } else {
        $success = false;
        $result_message = 'Lỗi khi thêm item: ' . $add_result['message'];
    }
    
} catch(Exception $e) {
    $success = false;
    $result_message = 'Lỗi: ' . $e->getMessage();
}

// Update request status
$new_status = $success ? 'completed' : 'failed';
$stmt = mysqli_prepare($conn, "UPDATE buff_requests SET status = ?, result_message = ?, updated_at = NOW() WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'ssi', $new_status, $result_message, $request_id);

if(mysqli_stmt_execute($stmt)) {
    // Log admin action
    try {
        $log_details = $success 
            ? "Chấp nhận buff request #$request_id cho player {$request['player_name']} - Item ID: {$request['item_id']} x{$request['quantity']}"
            : "Thất bại buff request #$request_id - {$result_message}";
            
        $CVH->insert('admin_log', [
            'admin_id' => $user['id'],
            'admin_name' => $user['username'],
            'action' => 'accept_buff_request',
            'details' => $log_details,
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } catch(Exception $e) {
        // Silent error
    }
    
    echo json_encode([
        'status' => $success,
        'message' => $result_message,
        'request_status' => $new_status
    ]);
} else {
    echo json_encode(['status'=>false,'message'=>'Lỗi database: ' . mysqli_error($conn)]);
}

mysqli_close($conn);
?>