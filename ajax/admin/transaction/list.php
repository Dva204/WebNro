<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';

if(!$user['is_admin'] || !$user['is_super_admin']){
    echo json_encode(['status'=>false,'message'=>'Không có quyền xem lịch sử giao dịch']);
    exit;
}

$conn = $CVH->connect_db();

$page       = isset($_GET['page'])       ? max(1, intval($_GET['page']))               : 1;
$limit      = isset($_GET['limit'])      ? max(10, min(200, intval($_GET['limit'])))   : 20;
$search     = isset($_GET['search'])     ? trim($_GET['search'])                       : '';
$date_range = isset($_GET['date_range']) ? trim($_GET['date_range'])                   : '';
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date'])                   : '';
$end_date   = isset($_GET['end_date'])   ? trim($_GET['end_date'])                     : '';
$offset     = ($page - 1) * $limit;

// Build WHERE
$where  = [];
$params = [];
$types  = '';

if(!empty($search)) {
    $where[]      = "(player_1 LIKE ? OR player_2 LIKE ?)";
    $sp           = "%$search%";
    $params[]     = $sp;
    $params[]     = $sp;
    $types       .= 'ss';
}

if(!empty($date_range)) {
    switch($date_range) {
        case 'today':
            $where[] = "DATE(time_tran) = CURDATE()"; break;
        case 'yesterday':
            $where[] = "DATE(time_tran) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)"; break;
        case 'week':
            $where[] = "time_tran >= DATE_SUB(NOW(), INTERVAL 7 DAY)"; break;
        case 'month':
            $where[] = "time_tran >= DATE_SUB(NOW(), INTERVAL 30 DAY)"; break;
        case 'custom':
            if(!empty($start_date) && !empty($end_date)) {
                $where[]  = "DATE(time_tran) BETWEEN ? AND ?";
                $params[] = $start_date;
                $params[] = $end_date;
                $types   .= 'ss';
            }
            break;
    }
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Count
$count_sql = "SELECT COUNT(*) as total FROM history_transaction $where_sql";
if(!empty($params)) {
    $cs = mysqli_prepare($conn, $count_sql);
    mysqli_stmt_bind_param($cs, $types, ...$params);
    mysqli_stmt_execute($cs);
    $total_records = mysqli_fetch_assoc(mysqli_stmt_get_result($cs))['total'];
} else {
    $total_records = mysqli_fetch_assoc(mysqli_query($conn, $count_sql))['total'];
}

$total_pages = max(1, ceil($total_records / $limit));

// Fetch rows
$sql      = "SELECT * FROM history_transaction $where_sql ORDER BY time_tran DESC LIMIT ? OFFSET ?";
$p2       = array_merge($params, [$limit, $offset]);
$t2       = $types . 'ii';
$stmt     = mysqli_prepare($conn, $sql);
mysqli_stmt_bind_param($stmt, $t2, ...$p2);
mysqli_stmt_execute($stmt);
$result   = mysqli_stmt_get_result($stmt);

$data = [];
while($row = mysqli_fetch_assoc($result)) {
    // Composite key: used by frontend to fetch detail (no id column)
    $row_key = urlencode($row['player_1']) . '|' . urlencode($row['player_2']) . '|' . urlencode($row['time_tran']);
    $data[] = [
        'row_key'           => $row_key,
        'player_1'          => $row['player_1'],
        'player_2'          => $row['player_2'],
        'item_player_1'     => $row['item_player_1'],
        'item_player_2'     => $row['item_player_2'],
        'bag_1_before_tran' => $row['bag_1_before_tran'],
        'bag_2_before_tran' => $row['bag_2_before_tran'],
        'bag_1_after_tran'  => $row['bag_1_after_tran'],
        'bag_2_after_tran'  => $row['bag_2_after_tran'],
        'time_tran'         => date('d/m/Y H:i:s', strtotime($row['time_tran'])),
        'time_tran_raw'     => $row['time_tran']  // raw for detail lookup
    ];
}

mysqli_close($conn);

echo json_encode([
    'status'     => true,
    'data'       => $data,
    'pagination' => [
        'current_page'  => $page,
        'total_pages'   => $total_pages,
        'total_records' => $total_records,
        'limit'         => $limit
    ]
]);
?>