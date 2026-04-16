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

$action = isset($_POST['action']) ? trim($_POST['action']) : ''; // 'accept_all' or 'reject_all'

// Validation
if(!in_array($action, ['accept_all', 'reject_all'])) {
    echo json_encode(['status'=>false,'message'=>'Action không hợp lệ']);
    exit;
}

$conn = $CVH->connect_db();

// Lấy tất cả pending requests
$sql = "SELECT * FROM buff_requests WHERE status = 'pending' ORDER BY created_at ASC";
$result = mysqli_query($conn, $sql);

if(!$result) {
    echo json_encode(['status'=>false,'message'=>'Lỗi database: ' . mysqli_error($conn)]);
    exit;
}

$requests = [];
while($row = mysqli_fetch_assoc($result)) {
    $requests[] = $row;
}

if(empty($requests)) {
    echo json_encode(['status'=>false,'message'=>'Không có yêu cầu nào đang chờ']);
    exit;
}

$success_count = 0;
$failed_count = 0;
$total_count = count($requests);

foreach($requests as $request) {
    if($action == 'reject_all') {
        // Từ chối tất cả
        $result_message = 'Đã từ chối hàng loạt bởi admin';
        $stmt = mysqli_prepare($conn, "UPDATE buff_requests SET status = 'failed', result_message = ?, updated_at = NOW() WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'si', $result_message, $request['id']);
        
        if(mysqli_stmt_execute($stmt)) {
            $success_count++;
        } else {
            $failed_count++;
        }
    } else {
        // Chấp nhận tất cả - Thực hiện buff item
        try {
            // Parse options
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
            
            // Add item to player's bag
            $add_result = addItemToPlayerBag(
                $CVH,
                $request['player_id'],
                $request['item_id'],
                $request['quantity'],
                $options_array
            );
            
            if($add_result['success']) {
                $result_message = $add_result['message'] . " (Temp ID: {$add_result['item']['temp_id']})";
                $new_status = 'completed';
                $success_count++;
            } else {
                $result_message = 'Lỗi: ' . $add_result['message'];
                $new_status = 'failed';
                $failed_count++;
            }
            
            // Update request
            $stmt = mysqli_prepare($conn, "UPDATE buff_requests SET status = ?, result_message = ?, updated_at = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'ssi', $new_status, $result_message, $request['id']);
            mysqli_stmt_execute($stmt);
            
        } catch(Exception $e) {
            // Error handling
            $result_message = 'Lỗi: ' . $e->getMessage();
            $stmt = mysqli_prepare($conn, "UPDATE buff_requests SET status = 'failed', result_message = ?, updated_at = NOW() WHERE id = ?");
            mysqli_stmt_bind_param($stmt, 'si', $result_message, $request['id']);
            mysqli_stmt_execute($stmt);
            $failed_count++;
        }
    }
}

// Log admin action
try {
    $action_text = $action == 'accept_all' ? 'Chấp nhận' : 'Từ chối';
    $CVH->insert('admin_log', [
        'admin_id' => $user['id'],
        'admin_name' => $user['username'],
        'action' => 'batch_buff_request',
        'details' => "$action_text hàng loạt $total_count yêu cầu buff - Thành công: $success_count, Thất bại: $failed_count",
        'ip_address' => $_SERVER['REMOTE_ADDR'],
        'created_at' => date('Y-m-d H:i:s')
    ]);
} catch(Exception $e) {
    // Silent error
}

mysqli_close($conn);

$message = "Đã xử lý $total_count yêu cầu - Thành công: $success_count";
if($failed_count > 0) {
    $message .= ", Thất bại: $failed_count";
}

echo json_encode([
    'status' => true,
    'message' => $message,
    'success_count' => $success_count,
    'failed_count' => $failed_count,
    'total_count' => $total_count
]);
?>