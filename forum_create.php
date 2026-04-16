<?php
require_once 'includes/functions.php';

if (!is_logged_in()) {
    header("Location: /login");
    exit;
}

$user = get_logged_in_user();

$stmt = $pdo->query("SELECT * FROM forum_categories ORDER BY id");
$categories = $stmt->fetchAll();

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $cat_id = (int)($_POST['category_id'] ?? 0);
    $title = trim($_POST['title'] ?? '');
    $content = trim($_POST['content'] ?? '');
    
    if (!$cat_id || !$title || !$content) {
        $error = 'Vui lòng điền đầy đủ thông tin.';
    } elseif (strlen($title) < 5) {
        $error = 'Tiêu đề phải có ít nhất 5 ký tự.';
    } elseif (strlen($content) < 10) {
        $error = 'Nội dung phải có ít nhất 10 ký tự.';
    } else {
        $stmt = $pdo->prepare("INSERT INTO forum_topics (category_id, user_id, title, content) VALUES (?, ?, ?, ?)");
        $stmt->execute([$cat_id, $user['id'], $title, $content]);
        $new_id = $pdo->lastInsertId();
        header("Location: /forum/topic/$new_id");
        exit;
    }
}

$selected_cat = (int)($_GET['cat'] ?? 0);
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tạo chủ đề mới - Diễn đàn</title>
    <link rel="shortcut icon" type="ico" href="/favicon.ico" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/stylea6ca.css?v=919" />
    <link rel="stylesheet" href="/assets/css/forum.css" />
</head>
<body>
    <?php include 'includes/header.php'; ?>
    
    <div class="forum-wrap">
        <div class="breadcrumb">
            <a href="/">Trang chủ</a> &gt; <a href="/forum">Diễn đàn</a> &gt; Tạo bài viết mới
        </div>

        <div class="create-form">
            <h1>✍️ Tạo Bài Viết Mới</h1>
            
            <?php if ($error): ?>
            <div class="error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-group">
                    <label>Danh mục *</label>
                    <select name="category_id" required>
                        <option style="color: #0a0e27;" value="">-- Chọn danh mục --</option>
                        <?php foreach ($categories as $c): ?>
                        <option style="color: #0a0e27;" value="<?= $c['id'] ?>" <?= $c['id'] == $selected_cat ? 'selected' : '' ?>>
                            <?= $c['icon'] ?> <?= htmlspecialchars($c['name']) ?>
                        </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label>Tiêu đề *</label>
                    <input type="text" name="title" placeholder="Nhập tiêu đề" 
                           value="<?= htmlspecialchars($_POST['title'] ?? '') ?>" required>
                </div>

                <div class="form-group">
                    <label>Nội dung *</label>
                    <textarea name="content" rows="10" placeholder="Viết nội dung chi tiết" required><?= htmlspecialchars($_POST['content'] ?? '') ?></textarea>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn-submit">📤 Đăng bài viết</button>
                    <a href="/forum" class="btn-cancel">❌ Hủy</a>
                </div>
            </form>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="/assets/frontend/home/v1/js/jquery.min.js"></script>
    <script src="/assets/js/main.js"></script>
</body>
</html>