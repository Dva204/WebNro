<?php
// BUG FIX: Thêm referer check như các file khác
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode(['status' => false, 'message' => 'Forbidden']);
    exit;
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

header('Content-Type: application/json');

/* ================== CHECK QUYỀN ================== */
if (!$user || empty($user['is_admin'])) {
    echo json_encode([
        'status'  => false,
        'message' => 'Không có quyền truy cập!'
    ]);
    exit;
}

// BUG FIX: Lỗi operator precedence — phải dùng !(...) bọc toàn bộ
// Code cũ:  if (!$user['is_super_admin'] ?? false)
//   → PHP parse thành: if ((!$user['is_super_admin']) ?? false) → luôn pass
// Code mới: if (!($user['is_super_admin'] ?? false))
if (!($user['is_super_admin'] ?? false)) {
    echo json_encode(['status' => false, 'message' => 'Chỉ Super Admin mới có quyền thay đổi trạng thái!']);
    exit;
}

/* ================== CHECK METHOD ================== */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode([
        'status'  => false,
        'message' => 'Method không hợp lệ!'
    ]);
    exit;
}

/* ================== INPUT ================== */
$item_shop_id = intval($_POST['item_id']  ?? 0);
$is_sell      = intval($_POST['is_sell']  ?? 0);
$is_sell      = ($is_sell === 1) ? 1 : 0; // chỉ chấp nhận 0 hoặc 1

if ($item_shop_id <= 0) {
    echo json_encode([
        'status'  => false,
        'message' => 'ID item shop không hợp lệ!'
    ]);
    exit;
}

/* ================== CHECK ITEM ================== */
$item = $CVH->get_row("SELECT id, is_sell FROM item_shop WHERE id = $item_shop_id");
if (!$item) {
    echo json_encode([
        'status'  => false,
        'message' => 'Item shop không tồn tại!'
    ]);
    exit;
}

/* ================== UPDATE ================== */
$result = mysqli_query(
    $CVH->connect_db(),
    "UPDATE item_shop SET is_sell = $is_sell WHERE id = $item_shop_id"
);

if (!$result) {
    echo json_encode([
        'status'  => false,
        'message' => 'Không thể cập nhật trạng thái!'
    ]);
    exit;
}

echo json_encode([
    'status'  => true,
    'message' => $is_sell ? 'Đã bật bán item' : 'Đã tắt bán item',
    'is_sell' => $is_sell
]);