<?php
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Forbidden'
    ]);
    exit;
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

/* ===== CHECK LOGIN ===== */
if (empty($user) || empty($user['is_admin'])) {
    echo json_encode([
        'status' => false,
        'message' => 'Bạn chưa đăng nhập admin'
    ]);
    exit;
}

/* ===== CHECK SUPER ADMIN ===== */
if (empty($user['is_super_admin'])) {
    echo json_encode([
        'status' => false,
        'message' => 'Chỉ Super Admin mới có quyền xóa item'
    ]);
    exit;
}

/* ===== CHECK TYPE ===== */
if (!isset($_POST['type']) || $_POST['type'] !== 'Del_Item') {
    echo json_encode([
        'status' => false,
        'message' => 'Request không hợp lệ'
    ]);
    exit;
}

/* ===== CHECK ID ===== */
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode([
        'status' => false,
        'message' => 'ID không hợp lệ'
    ]);
    exit;
}

/* ===== CHECK ITEM EXISTS ===== */
$item = $CVH->get_row("SELECT id FROM item_shop WHERE id = $id");
if (!$item) {
    echo json_encode([
        'status' => false,
        'message' => 'Item không tồn tại'
    ]);
    exit;
}

/* ===== DELETE OPTION ===== */
mysqli_query(
    $CVH->connect_db(),
    "DELETE FROM item_shop_option WHERE item_shop_id = $id"
);

/* ===== DELETE ITEM ===== */
mysqli_query(
    $CVH->connect_db(),
    "DELETE FROM item_shop WHERE id = $id LIMIT 1"
);

/* ===== LOG (OPTIONAL) ===== */
$CVH->insert('shop_log', [
    'admin_id' => $user['id'],
    'admin_username' => $user['username'],
    'item_id' => $id,
    'status' => 'deleted',
    'created_at' => date('Y-m-d H:i:s')
]);

/* ===== RESPONSE ===== */
echo json_encode([
    'status' => true,
    'message' => 'Xóa item thành công'
]);
exit;
