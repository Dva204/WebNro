<?php
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

/**
 * CHECK ADMIN
 */
if (!isset($user) || empty($user['is_admin']) || $user['is_admin'] != 1) {
    http_response_code(403);
    echo json_encode([
        'success' => false,
        'message' => 'Bạn không có quyền!'
    ]);
    exit;
}

/**
 * CHỈ NHẬN POST
 */
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit;
}

/**
 * CHECK FILE
 */
if (!isset($_FILES['avatar']) || $_FILES['avatar']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode([
        'success' => false,
        'message' => 'Không tìm thấy file upload!'
    ]);
    exit;
}

$file = $_FILES['avatar'];

/**
 * GIỚI HẠN DUNG LƯỢNG (2MB)
 */
if ($file['size'] > 2 * 1024 * 1024) {
    echo json_encode([
        'success' => false,
        'message' => 'File quá lớn (tối đa 2MB)!'
    ]);
    exit;
}

/**
 * CHECK MIME THẬT
 */
$finfo = finfo_open(FILEINFO_MIME_TYPE);
$mime  = finfo_file($finfo, $file['tmp_name']);
finfo_close($finfo);

$allowMime = [
    'image/png'  => 'png',
    'image/jpeg' => 'jpg',
    'image/gif'  => 'gif',
];

if (!isset($allowMime[$mime])) {
    echo json_encode([
        'success' => false,
        'message' => 'Định dạng file không hợp lệ!'
    ]);
    exit;
}

/**
 * CHECK UPLOAD THẬT
 */
if (!is_uploaded_file($file['tmp_name'])) {
    echo json_encode([
        'success' => false,
        'message' => 'Upload không hợp lệ!'
    ]);
    exit;
}

/**
 * THƯ MỤC LƯU
 */
$targetDir = $_SERVER['DOCUMENT_ROOT'] . '/images/avatar/admin/';
if (!is_dir($targetDir)) {
    mkdir($targetDir, 0755, true);
}

/**
 * TẠO TÊN FILE KHÔNG TRÙNG
 */
$files = glob($targetDir . '*.png');
$next  = count($files) + 1;

$extension  = $allowMime[$mime];
$fileName   = $next . '.' . $extension;
$targetFile = $targetDir . $fileName;

/**
 * MOVE FILE
 */
if (move_uploaded_file($file['tmp_name'], $targetFile)) {
    echo json_encode([
        'success'  => true,
        'message'  => 'Tải lên thành công!',
        'fileName' => $fileName
    ]);
} else {
    echo json_encode([
        'success' => false,
        'message' => 'Không thể lưu file!'
    ]);
}
