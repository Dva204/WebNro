<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';

// Kiểm tra quyền
if(!$user['is_admin'] || !$user['is_super_admin']){
    echo json_encode(['status'=>false,'message'=>'Không có quyền tìm kiếm']);
    exit;
}

$search = isset($_GET['q']) ? trim($_GET['q']) : '';

if(empty($search)) {
    echo json_encode(['status'=>true, 'data'=>[]]);
    exit;
}

$conn = $CVH->connect_db();

// Search in history_transaction table for unique player names
$search_param = "%$search%";
$sql = "
    SELECT DISTINCT player_name, COUNT(*) as transaction_count
    FROM (
        SELECT player_1 as player_name FROM history_transaction WHERE player_1 LIKE ?
        UNION ALL
        SELECT player_2 as player_name FROM history_transaction WHERE player_2 LIKE ?
    ) as players
    GROUP BY player_name
    ORDER BY transaction_count DESC, player_name ASC
    LIMIT 20
";

$stmt = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, 'ss', $search_param, $search_param);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

$data = [];
while($row = mysqli_fetch_assoc($result)) {
    $data[] = [
        'name' => $row['player_name'],
        'transaction_count' => $row['transaction_count']
    ];
}

mysqli_close($conn);

echo json_encode(['status'=>true, 'data'=>$data]);
?>