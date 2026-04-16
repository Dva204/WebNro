<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';

if(!$user['is_admin'] || !$user['is_super_admin']){
    echo json_encode(['status'=>false,'message'=>'Không có quyền xem lịch sử giao dịch']);
    exit;
}

// Table has NO id column — use player_1 + player_2 + time_tran as composite key
$player_1  = isset($_GET['player_1'])  ? trim($_GET['player_1'])  : '';
$player_2  = isset($_GET['player_2'])  ? trim($_GET['player_2'])  : '';
$time_tran = isset($_GET['time_tran']) ? trim($_GET['time_tran']) : '';

if(empty($player_1) || empty($player_2) || empty($time_tran)) {
    echo json_encode(['status'=>false,'message'=>'Thiếu thông tin giao dịch (player_1, player_2, time_tran)']);
    exit;
}

$conn = $CVH->connect_db();

$stmt = mysqli_prepare($conn,
    "SELECT * FROM history_transaction WHERE player_1 = ? AND player_2 = ? AND time_tran = ? LIMIT 1"
);
mysqli_stmt_bind_param($stmt, 'sss', $player_1, $player_2, $time_tran);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

if(mysqli_num_rows($result) == 0) {
    echo json_encode(['status'=>false,'message'=>'Không tìm thấy giao dịch']);
    exit;
}

$row = mysqli_fetch_assoc($result);
mysqli_close($conn);

echo json_encode([
    'status' => true,
    'data'   => [
        'player_1'          => $row['player_1'],
        'player_2'          => $row['player_2'],
        'item_player_1'     => $row['item_player_1'],
        'item_player_2'     => $row['item_player_2'],
        'bag_1_before_tran' => $row['bag_1_before_tran'],
        'bag_2_before_tran' => $row['bag_2_before_tran'],
        'bag_1_after_tran'  => $row['bag_1_after_tran'],
        'bag_2_after_tran'  => $row['bag_2_after_tran'],
        'time_tran'         => date('d/m/Y H:i:s', strtotime($row['time_tran']))
    ]
]);
?>