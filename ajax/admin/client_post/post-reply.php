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

/* ===== VALIDATE REQUEST ===== */
if (!isset($_POST['topic_id']) || !isset($_POST['content']) || !isset($_POST['action']) || $_POST['action'] !== 'reply') {
    echo json_encode([
        'status' => false,
        'message' => 'Dữ liệu không hợp lệ'
    ]);
    exit;
}

/* ===== VALIDATE INPUT ===== */
$topic_id = intval($_POST['topic_id']);
$content = trim($_POST['content']);
$is_admin_reply = isset($_POST['is_admin_reply']) ? intval($_POST['is_admin_reply']) : 1;
$user_id = $user['id'];

// Validate content
if (empty($content)) {
    echo json_encode([
        'status' => false,
        'message' => 'Nội dung không được để trống'
    ]);
    exit;
}

if (strlen($content) < 10) {
    echo json_encode([
        'status' => false,
        'message' => 'Nội dung phải có ít nhất 10 ký tự'
    ]);
    exit;
}

if (strlen($content) > 5000) {
    echo json_encode([
        'status' => false,
        'message' => 'Nội dung không được vượt quá 5000 ký tự'
    ]);
    exit;
}

if ($topic_id <= 0) {
    echo json_encode([
        'status' => false,
        'message' => 'ID bài viết không hợp lệ'
    ]);
    exit;
}

/* ===== CHECK TOPIC EXISTS ===== */
$topic = $CVH->get_row("SELECT id, title FROM forum_topics WHERE id = $topic_id");
if (!$topic) {
    echo json_encode([
        'status' => false,
        'message' => 'Bài viết không tồn tại hoặc đã bị xóa'
    ]);
    exit;
}

/* ===== INSERT REPLY ===== */
$conn = $CVH->connect_db();
$content_safe = mysqli_real_escape_string($conn, $content);

$sql = "
    INSERT INTO forum_replies (topic_id, user_id, content, is_admin_reply, created_at)
    VALUES ($topic_id, $user_id, '$content_safe', $is_admin_reply, NOW())
";

$result = mysqli_query($conn, $sql);

if (!$result) {
    echo json_encode([
        'status' => false,
        'message' => 'Không thể gửi trả lời: ' . mysqli_error($conn)
    ]);
    exit;
}

$reply_id = mysqli_insert_id($conn);

/* ===== SUCCESS RESPONSE ===== */
echo json_encode([
    'status' => true,
    'message' => 'Đã gửi trả lời thành công!',
    'data' => [
        'reply_id' => $reply_id,
        'topic_id' => $topic_id,
        'topic_title' => $topic['title'],
        'is_admin_reply' => $is_admin_reply
    ]
]);
exit;