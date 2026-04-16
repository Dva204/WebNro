<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

/**
 * CHECK ADMIN
 */
if (!isset($user) || empty($user['is_admin']) || $user['is_admin'] != 1) {
    http_response_code(403);
    $CVH->Ex(false, 'Bạn không có quyền!');
    exit;
}

/**
 * CHỈ CHẤP NHẬN POST
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

/**
 * VALIDATE DATA
 */
$id      = intval($_POST['id'] ?? 0);
$title   = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');
$avatar  = trim($_POST['avatar'] ?? '');
$status  = $_POST['status'] ?? 'draft';

if ($id <= 0) {
    $CVH->Ex(false, 'ID bài viết không hợp lệ!');
    exit;
}

if ($title === '' || $content === '') {
    $CVH->Ex(false, 'Vui lòng nhập đầy đủ tiêu đề và nội dung!');
    exit;
}

/**
 * CHECK POST TỒN TẠI
 */
$post = $CVH->selectOne('post', 'id = ?', [$id]);
if (!$post) {
    $CVH->Ex(false, 'Bài viết không tồn tại!');
    exit;
}

/**
 * VALIDATE STATUS
 */
$allowStatus = ['draft', 'published', 'hidden'];
if (!in_array($status, $allowStatus)) {
    $status = $post['status'];
}

/**
 * UPDATE DATA
 */
$data = [
    'title'      => $title,
    'content'    => $content,
    'excerpt'    => mb_substr(strip_tags($content), 0, 200),
    'status'     => $status,
    'updated_at' => date('Y-m-d H:i:s'),
];

/**
 * Update ảnh đại diện nếu có
 */
if ($avatar !== '') {
    $data['featured_image'] = $avatar;
}

/**
 * Nếu publish lần đầu
 */
if ($post['status'] !== 'published' && $status === 'published') {
    $data['published_at'] = date('Y-m-d H:i:s');
}
$id = (int)$id; // ÉP KIỂU CHỐNG SQL INJECTION

$update = $CVH->update(
    table: 'post',
    data: $data,
    where: "id = $id"
);


if ($update) {
    $CVH->Ex(true, 'Cập nhật bài viết thành công!');
} else {
    $CVH->Ex(false, 'Không có thay đổi nào!');
}
