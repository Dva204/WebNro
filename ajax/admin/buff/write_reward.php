<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';

// Kiểm tra quyền
if(!$user['is_admin'] || !$user['is_super_admin']){
    echo json_encode(['status'=>false,'message'=>'Không có quyền']);
    exit;
}

// CSRF
if(!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])){
    echo json_encode(['status'=>false,'message'=>'CSRF token không hợp lệ']);
    exit;
}

$player_id  = isset($_POST['player_id'])  ? intval($_POST['player_id'])        : 0;
$reward_str = isset($_POST['reward_str']) ? trim($_POST['reward_str'])          : '';

if($player_id <= 0){
    echo json_encode(['status'=>false,'message'=>'Player ID không hợp lệ']);
    exit;
}
if(empty($reward_str)){
    echo json_encode(['status'=>false,'message'=>'Reward string trống']);
    exit;
}

// Validate reward_str format: [itemId:qty|[optId:param],...;itemId:qty]
if(!preg_match('/^\[[\d]/', $reward_str) || substr($reward_str,-1) !== ']'){
    echo json_encode(['status'=>false,'message'=>'Reward string sai format. Ví dụ: [457:1000|[73:0];1861:1000|[73:0]]']);
    exit;
}

$conn = $CVH->connect_db();

// Kiểm tra player tồn tại và lấy account_id
// Thử bảng player trước
$account_id = 0;
$player_name = '';

$chk = mysqli_query($conn, "SHOW TABLES LIKE 'player'");
if(mysqli_num_rows($chk) > 0){
    $stmt = mysqli_prepare($conn, "SELECT account_id, name FROM player WHERE id = ?");
    mysqli_stmt_bind_param($stmt, 'i', $player_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($res)){
        $account_id  = $row['account_id'];
        $player_name = $row['name'];
    }
}

// Fallback: player_id chính là account id
if($account_id <= 0){
    $stmt = mysqli_prepare($conn, "SELECT id, username FROM account WHERE id = ? AND is_admin = 0");
    mysqli_stmt_bind_param($stmt, 'i', $player_id);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    if($row = mysqli_fetch_assoc($res)){
        $account_id  = $row['id'];
        $player_name = $row['username'];
    }
}

if($account_id <= 0){
    echo json_encode(['status'=>false,'message'=>'Không tìm thấy account của player này']);
    mysqli_close($conn);
    exit;
}

// Đọc reward cũ, merge với reward mới
$old_reward = '';
$stmt = mysqli_prepare($conn, "SELECT reward FROM account WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'i', $account_id);
mysqli_stmt_execute($stmt);
$res = mysqli_stmt_get_result($stmt);
if($row = mysqli_fetch_assoc($res)){
    $old_reward = trim($row['reward'] ?? '');
}

// Merge: tách inner của cả 2 rồi gộp lại thành 1 [...] duy nhất
// Format: [item1;item2;item3]
function extractInner($s) {
    $s = trim($s);
    if(substr($s,0,1)==='[') $s = substr($s,1);
    if(substr($s,-1)===']')  $s = substr($s,0,-1);
    return trim($s, ';');
}

$old_inner = !empty($old_reward) ? extractInner($old_reward) : '';
$new_inner = extractInner($reward_str);

if(!empty($old_inner)) {
    $merged = '[' . $old_inner . ';' . $new_inner . ']';
} else {
    $merged = '[' . $new_inner . ']';
}

if(empty(trim($new_inner))) {
    echo json_encode(['status'=>false,'message'=>'Reward string trống, bỏ qua']);
    mysqli_close($conn);
    exit;
}

$new_reward = $merged;

// Ghi vào DB
$stmt = mysqli_prepare($conn, "UPDATE account SET reward = ? WHERE id = ?");
mysqli_stmt_bind_param($stmt, 'si', $new_reward, $account_id);

if(mysqli_stmt_execute($stmt)){
    // Log
    try {
        $CVH->insert('admin_log', [
            'admin_id'   => $user['id'],
            'admin_name' => $user['username'],
            'action'     => 'write_reward_bxh',
            'details'    => "Ghi reward cho {$player_name} (account_id:{$account_id}): {$reward_str}",
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } catch(Exception $e){}

    echo json_encode([
        'status'  => true,
        'message' => "Đã ghi reward cho {$player_name}"
    ]);
} else {
    echo json_encode(['status'=>false,'message'=>'Lỗi DB: '.mysqli_error($conn)]);
}

mysqli_close($conn);
?>