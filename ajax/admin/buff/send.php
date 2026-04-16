<?php
header('Content-Type: application/json; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';

// Kiểm tra quyền
if(!$user['is_admin'] || (!$user['is_super_admin'])){
    echo json_encode(['status'=>false,'message'=>'Không có quyền buff item']);
    exit;
}

// CSRF
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
if(!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])){
    echo json_encode(['status'=>false,'message'=>'CSRF token không hợp lệ']);
    exit;
}

$conn = $CVH->connect_db();

// ── Helper: verify player exists ─────────────────────────────────────────────
function verifyPlayer($conn, $player_id) {
    $player_id = intval($player_id);
    $checkPlayer = mysqli_query($conn, "SHOW TABLES LIKE 'player'");
    if(mysqli_num_rows($checkPlayer) > 0) {
        $stmt = mysqli_prepare($conn, "SELECT id, name FROM player WHERE id = ?");
        mysqli_stmt_bind_param($stmt, 'i', $player_id);
        mysqli_stmt_execute($stmt);
        $result = mysqli_stmt_get_result($stmt);
        if(mysqli_num_rows($result) > 0) {
            $row = mysqli_fetch_assoc($result);
            return ['found'=>true, 'name'=>$row['name']];
        }
    }
    // Fallback account table
    $stmt = mysqli_prepare($conn, "SELECT id, username FROM account WHERE id = ? AND is_admin = 0");
    mysqli_stmt_bind_param($stmt, 'i', $player_id);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    if(mysqli_num_rows($result) > 0) {
        $row = mysqli_fetch_assoc($result);
        return ['found'=>true, 'name'=>$row['username']];
    }
    return ['found'=>false, 'name'=>''];
}

// ── Detect mode: single vs multi ─────────────────────────────────────────────
// Multi-item: POST contains items_json = JSON array of items
// Single-item: classic POST fields

if(!empty($_POST['items_json'])) {
    // ── MULTI-ITEM MODE ───────────────────────────────────────────────────────
    $player_id = isset($_POST['player_id']) ? intval($_POST['player_id']) : 0;

    if($player_id <= 0) {
        echo json_encode(['status'=>false,'message'=>'Player ID không hợp lệ']);
        exit;
    }

    $player = verifyPlayer($conn, $player_id);
    if(!$player['found']) {
        echo json_encode(['status'=>false,'message'=>'Người chơi không tồn tại']);
        exit;
    }
    $player_name = $player['name'];

    $items_raw = json_decode($_POST['items_json'], true);
    if(!is_array($items_raw) || empty($items_raw)) {
        echo json_encode(['status'=>false,'message'=>'Danh sách items không hợp lệ']);
        exit;
    }

    // Validate each item
    $items_validated = [];
    foreach($items_raw as $idx => $item) {
        $item_id  = intval($item['item_id'] ?? 0);
        $quantity = intval($item['quantity'] ?? 1);
        $opts_str = trim($item['options_string'] ?? '');

        if($item_id <= 0) {
            echo json_encode(['status'=>false,'message'=>"Item #".($idx+1).": ID không hợp lệ"]);
            exit;
        }
        if($quantity < 1 || $quantity > 100000000) {
            echo json_encode(['status'=>false,'message'=>"Item #".($idx+1).": Số lượng không hợp lệ"]);
            exit;
        }

        // Parse options
        $options = [];
        if(!empty($opts_str)) {
            foreach(explode(';', $opts_str) as $opt) {
                $parts = explode('-', trim($opt));
                if(count($parts)==2 && is_numeric($parts[0]) && is_numeric($parts[1])) {
                    $options[] = ['id'=>intval($parts[0]),'param'=>intval($parts[1])];
                } else {
                    echo json_encode(['status'=>false,'message'=>"Item #".($idx+1).": Format options sai (vd: 73-0;95-5)"]);
                    exit;
                }
            }
        }

        $items_validated[] = [
            'item_id'        => $item_id,
            'quantity'       => $quantity,
            'options'        => $options,
            'options_string' => $opts_str,
        ];
    }

    // Insert all into buff_requests as separate rows
    $request_ids = [];
    foreach($items_validated as $item) {
        $stmt = mysqli_prepare($conn, "
            INSERT INTO buff_requests (player_id, player_name, item_id, options_string, quantity, admin_name, admin_id, status)
            VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
        ");
        mysqli_stmt_bind_param($stmt, 'isisisi',
            $player_id, $player_name,
            $item['item_id'], $item['options_string'],
            $item['quantity'], $user['username'], $user['id']
        );
        if(mysqli_stmt_execute($stmt)) {
            $request_ids[] = mysqli_insert_id($conn);
        }
    }

    // Log
    try {
        $CVH->insert('admin_log', [
            'admin_id'   => $user['id'],
            'admin_name' => $user['username'],
            'action'     => 'buff_item_multi',
            'details'    => "Buff ".count($items_validated)." items cho $player_name (ID: $player_id) - Request IDs: ".implode(',',$request_ids),
            'ip_address' => $_SERVER['REMOTE_ADDR'],
            'created_at' => date('Y-m-d H:i:s')
        ]);
    } catch(Exception $e) {}

    mysqli_close($conn);
    echo json_encode([
        'status'  => true,
        'message' => "Đã gửi ".count($request_ids)." yêu cầu buff thành công",
        'request_ids' => $request_ids
    ]);

} else {
    // ── SINGLE-ITEM MODE (backward compatible) ────────────────────────────────
    $player_id      = isset($_POST['player_id'])   ? intval($_POST['player_id'])        : 0;
    $item_id        = isset($_POST['item_id'])      ? intval($_POST['item_id'])          : 0;
    $options_string = isset($_POST['options'])      ? trim($_POST['options'])            : '';
    $quantity       = isset($_POST['quantity'])     ? intval($_POST['quantity'])         : 1;

    if($player_id <= 0) { echo json_encode(['status'=>false,'message'=>'Player ID không hợp lệ']); exit; }
    if($item_id   <= 0) { echo json_encode(['status'=>false,'message'=>'Item ID không hợp lệ']);   exit; }
    if($quantity < 1 || $quantity > 100000000) {
        echo json_encode(['status'=>false,'message'=>'Số lượng phải từ 1-100000000']); exit;
    }

    // Validate options format
    if(!empty($options_string)) {
        foreach(explode(';', $options_string) as $option) {
            $parts = explode('-', trim($option));
            if(count($parts)!=2 || !is_numeric($parts[0]) || !is_numeric($parts[1])) {
                echo json_encode(['status'=>false,'message'=>'Format options sai (vd: 73-0;95-5)']); exit;
            }
        }
    }

    $player = verifyPlayer($conn, $player_id);
    if(!$player['found']) {
        echo json_encode(['status'=>false,'message'=>'Người chơi không tồn tại']); exit;
    }
    $player_name = $player['name'];

    $stmt = mysqli_prepare($conn, "
        INSERT INTO buff_requests (player_id, player_name, item_id, options_string, quantity, admin_name, admin_id, status)
        VALUES (?, ?, ?, ?, ?, ?, ?, 'pending')
    ");
    mysqli_stmt_bind_param($stmt, 'isisisi',
        $player_id, $player_name, $item_id, $options_string, $quantity, $user['username'], $user['id']
    );

    if(mysqli_stmt_execute($stmt)) {
        try {
            $log = "Buff item: $player_name (ID:$player_id) - Item:$item_id x$quantity";
            if($options_string) $log .= " - Options: $options_string";
            $CVH->insert('admin_log', [
                'admin_id'=>$user['id'],'admin_name'=>$user['username'],
                'action'=>'buff_item','details'=>$log,
                'ip_address'=>$_SERVER['REMOTE_ADDR'],'created_at'=>date('Y-m-d H:i:s')
            ]);
        } catch(Exception $e) {}
        echo json_encode(['status'=>true,'message'=>'Đã gửi yêu cầu buff item thành công']);
    } else {
        echo json_encode(['status'=>false,'message'=>'Lỗi database: '.mysqli_error($conn)]);
    }

    mysqli_close($conn);
}
?>