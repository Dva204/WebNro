<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

/**
 * BẮT BUỘC CHECK ADMIN
 */
if (!isset($user) || empty($user['is_admin']) || $user['is_admin'] != 1) {
    http_response_code(403);
    $CVH->Ex(false, 'Bạn không có quyền thực hiện hành động này!');
    exit;
}

/**
 * CHECK DỮ LIỆU
 */
$title   = trim($_POST['title'] ?? '');
$content = trim($_POST['content'] ?? '');

if ($title === '' || $content === '') {
    $CVH->Ex(false, 'Vui lòng nhập đầy đủ tiêu đề và nội dung!');
    exit;
}

/**
 * TẠO SLUG
 */

$slug = create_slug($title);

/**
 * TRÁNH TRÙNG SLUG
 */
$checkSlug = $CVH->selectOne("post", "slug = ?", [$slug]);
if ($checkSlug) {
    $slug .= '-' . time();
}

/**
 * DỮ LIỆU INSERT
 */
$data = [
    'title'          => $title,
    'slug'           => $slug,
    'content'        => $content,
    'excerpt'        => mb_substr(strip_tags($content), 0, 200),
    'category_id'    => intval($_POST['category_id'] ?? 1),
    'author_id'      => intval($user['id']),
    'status'         => 'published',
    'views'          => 0,
    'created_at'     => date('Y-m-d H:i:s'),
    'updated_at'     => date('Y-m-d H:i:s'),
    'published_at'   => date('Y-m-d H:i:s'),
];

/**
 * INSERT
 */
$insert = $CVH->insert('post', $data);

if ($insert) {
    $CVH->Ex(true, 'Đăng bài viết thành công!');
} else {
    $CVH->Ex(false, 'Có lỗi xảy ra khi đăng bài!');
}
