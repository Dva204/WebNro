<?php
// Kiểm tra HTTP referer
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    echo json_encode([
        'status' => false,
        'message' => 'Forbidden'
    ]);
    exit;
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

/* ===== CHECK ADMIN LOGIN ===== */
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
        'message' => 'Chỉ Super Admin mới có quyền xóa bài viết'
    ]);
    exit;
}

/* ===== VALIDATE REQUEST ===== */
if (!isset($_POST['action']) || $_POST['action'] !== 'delete') {
    echo json_encode([
        'status' => false,
        'message' => 'Request không hợp lệ'
    ]);
    exit;
}

/* ===== VALIDATE ID ===== */
$id = isset($_POST['id']) ? intval($_POST['id']) : 0;
if ($id <= 0) {
    echo json_encode([
        'status' => false,
        'message' => 'ID không hợp lệ'
    ]);
    exit;
}

/* ===== CHECK TOPIC EXISTS ===== */
$topic = $CVH->get_row("
    SELECT t.id, t.title, 
           (SELECT COUNT(*) FROM forum_replies WHERE topic_id = t.id) as reply_count
    FROM forum_topics t 
    WHERE t.id = $id
");

if (!$topic) {
    echo json_encode([
        'status' => false,
        'message' => 'Bài viết không tồn tại hoặc đã bị xóa'
    ]);
    exit;
}

/* ===== DELETE REPLIES FIRST ===== */
$conn = $CVH->connect_db();

$delete_replies = mysqli_query($conn, "DELETE FROM forum_replies WHERE topic_id = $id");

if (!$delete_replies) {
    echo json_encode([
        'status' => false,
        'message' => 'Không thể xóa các trả lời: ' . mysqli_error($conn)
    ]);
    exit;
}

$deleted_replies = mysqli_affected_rows($conn);

/* ===== DELETE TOPIC ===== */
$delete_topic = mysqli_query($conn, "DELETE FROM forum_topics WHERE id = $id LIMIT 1");

if (!$delete_topic) {
    echo json_encode([
        'status' => false,
        'message' => 'Không thể xóa bài viết: ' . mysqli_error($conn)
    ]);
    exit;
}

/* ===== SUCCESS RESPONSE ===== */
echo json_encode([
    'status' => true,
    'message' => 'Xóa bài viết thành công!',
    'data' => [
        'topic_id' => $id,
        'topic_title' => $topic['title'],
        'deleted_replies' => $deleted_replies
    ]
]);
exit;