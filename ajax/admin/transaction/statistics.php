<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';

// Kiểm tra quyền
if(!$user['is_admin'] || !$user['is_super_admin']){
    echo json_encode(['status'=>false,'message'=>'Không có quyền xem lịch sử giao dịch']);
    exit;
}

$conn = $CVH->connect_db();

// Total transactions
$total_sql = "SELECT COUNT(*) as count FROM history_transaction";
$total_result = mysqli_query($conn, $total_sql);
$total = mysqli_fetch_assoc($total_result)['count'];

// Today's transactions
$today_sql = "SELECT COUNT(*) as count FROM history_transaction WHERE DATE(time_tran) = CURDATE()";
$today_result = mysqli_query($conn, $today_sql);
$today = mysqli_fetch_assoc($today_result)['count'];

// This week's transactions
$week_sql = "SELECT COUNT(*) as count FROM history_transaction WHERE time_tran >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
$week_result = mysqli_query($conn, $week_sql);
$week = mysqli_fetch_assoc($week_result)['count'];

// This month's transactions
$month_sql = "SELECT COUNT(*) as count FROM history_transaction WHERE time_tran >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
$month_result = mysqli_query($conn, $month_sql);
$month = mysqli_fetch_assoc($month_result)['count'];

mysqli_close($conn);

echo json_encode([
    'status' => true,
    'data' => [
        'total' => $total,
        'today' => $today,
        'week' => $week,
        'month' => $month
    ]
]);
?>