<?php
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(["status" => false, "message" => "Phương thức không hợp lệ"]);
    exit;
}

if (empty($user) || !$user['is_admin']) {
    echo json_encode(['status' => false, 'message' => 'Bạn không có quyền']);
    exit;
}

if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo json_encode(['status' => false, 'message' => 'CSRF token không hợp lệ']);
    exit;
}

$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    echo json_encode(['status' => false, 'message' => 'ID không hợp lệ']);
    exit;
}

$post = $CVH->get_row("SELECT * FROM post WHERE id = {$id} LIMIT 1");

if (!$post) {
    echo json_encode(['status' => false, 'message' => 'Không tìm thấy bài viết']);
    exit;
}

echo json_encode([
    'status' => true,
    'data' => $post
]);
