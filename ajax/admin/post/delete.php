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
 * CHECK ACTION
 */
if (($_POST['type'] ?? '') !== 'Del_Post') {
    $CVH->Ex(false, 'Yêu cầu không hợp lệ!');
    exit;
}

/**
 * VALIDATE ID
 */
$id = intval($_POST['id'] ?? 0);
if ($id <= 0) {
    $CVH->Ex(false, 'ID bài viết không hợp lệ!');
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
 * ĐÃ ẨN RỒI
 */
if ($post['status'] === 'hidden') {
    $CVH->Ex(false, 'Bài viết đã bị ẩn trước đó!');
    exit;
}

/**
 * SOFT DELETE = ẨN BÀI VIẾT
 */
$id = (int)$id; // ÉP KIỂU CHỐNG SQL INJECTION

$update = $CVH->update(
    table: 'post',
    data: [
        'status' => 'hidden',
        'updated_at' => date('Y-m-d H:i:s')
    ],
    where: "id = $id"
);


if ($update) {
    $CVH->Ex(true, 'Đã ẩn bài viết #' . $id);
} else {
    $CVH->Ex(false, 'Không thể ẩn bài viết!');
}
