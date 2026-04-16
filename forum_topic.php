<?php
require_once 'includes/functions.php';

$id = (int) ($_GET['id'] ?? 0);
if (!$id) {
    header("Location: /forum");
    exit;
}

$stmt = $pdo->prepare("
    SELECT ft.*, a.username, a.is_super_admin, fc.name as cat_name, fc.slug as cat_slug
    FROM forum_topics ft
    JOIN account a ON ft.user_id = a.id
    JOIN forum_categories fc ON ft.category_id = fc.id
    WHERE ft.id = ?
");
$stmt->execute([$id]);
$topic = $stmt->fetch();
if (!$topic) {
    header("Location: /forum");
    exit;
}

// Tăng lượt xem
$pdo->prepare("UPDATE forum_topics SET view_count = view_count + 1 WHERE id = ?")->execute([$id]);

// Xử lý trả lời
$success = false;
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['reply']) && is_logged_in()) {
    $content = trim($_POST['content'] ?? '');
    if (empty($content)) {
        $error = 'Vui lòng nhập nội dung trả lời.';
    } else {
        try {
            $user = get_logged_in_user();
            $is_admin = !empty($user['is_super_admin']) ? 1 : 0;
            $stmt = $pdo->prepare("INSERT INTO forum_replies (topic_id, user_id, content, is_admin_reply) VALUES (?, ?, ?, ?)");
            $stmt->execute([$id, $user['id'], $content, $is_admin]);
            $success = true;
            header("Location: /forum/topic/$id?success=1");
            exit;
        } catch (Exception $e) {
            $error = 'Có lỗi xảy ra: ' . $e->getMessage();
        }
    }
}

// Lấy replies
$stmt = $pdo->prepare("
    SELECT fr.*, a.username, a.is_super_admin
    FROM forum_replies fr
    JOIN account a ON fr.user_id = a.id
    WHERE fr.topic_id = ?
    ORDER BY fr.created_at ASC
");
$stmt->execute([$id]);
$replies = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($topic['title']) ?></title>
    <link rel="shortcut icon" type="ico" href="/favicon.ico" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/stylea6ca.css?v=919" />
    <link rel="stylesheet" href="/assets/css/forum.css" />
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="forum-wrap">
        <div class="breadcrumb">
            <a href="/">Trang chủ</a> &gt; <a href="/forum">Diễn đàn</a> &gt;
            <a href="/forum/category/<?= $topic['cat_slug'] ?>">
                <?= htmlspecialchars($topic['cat_name']) ?></a>
            &gt;
            <?= htmlspecialchars($topic['title']) ?>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="success-msg">Comment của bạn đã được gửi thành công!</div>
        <?php endif; ?>

        <?php if ($error): ?>
            <div class="error-msg">❌ <?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <div class="topic-detail">
            <h1><?= htmlspecialchars($topic['title']) ?></h1>
            <div class="meta">
                bởi <strong><?= htmlspecialchars($topic['username']) ?></strong>
                <?php if (!empty($topic['is_super_admin'])): ?>
                    <span class="admin-badge">👑 Admin</span><?php endif; ?>
                • <?= date('d/m/Y H:i', strtotime($topic['created_at'])) ?>
                • 👁️ <?= $topic['view_count'] ?> lượt xem
            </div>
            <div class="content"><?= nl2br(htmlspecialchars($topic['content'])) ?></div>
        </div>

        <div class="replies-section">
            <h2>💬 Comments (<?= count($replies) ?>)</h2>

            <?php if (empty($replies)): ?>
                <p class="empty">Chưa có comment nào.</p>
            <?php else: ?>
                <?php foreach ($replies as $r): ?>
                    <div class="reply <?= $r['is_admin_reply'] ? 'admin-reply' : '' ?>">
                        <div class="reply-header">
                            <strong><?= htmlspecialchars($r['username']) ?></strong>
                            <?php if (!empty($r['is_super_admin'])): ?><span class="admin-badge">👑
                                    Admin</span><?php endif; ?>
                            <?php if ($r['is_admin_reply']): ?><span class="admin-badge">📢 Phản hồi chính
                                    thức</span><?php endif; ?>
                            <span class="time"><?= date('d/m/Y H:i', strtotime($r['created_at'])) ?></span>
                        </div>
                        <div class="reply-content"><?= nl2br(htmlspecialchars($r['content'])) ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <?php if (is_logged_in()): ?>
            <div class="reply-form">
                <h3>✍️ Comment</h3>
                <form method="POST">
                    <textarea name="content" rows="5" placeholder="Nhập nội dung ..." required></textarea>
                    <button type="submit" name="reply" class="btn-submit">📤 Gửi Comment</button>
                </form>
            </div>
        <?php else: ?>
            <p class="login-msg">Bạn cần <a href="/login">đăng nhập</a> để trả lời.</p>
        <?php endif; ?>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script src="/assets/frontend/home/v1/js/jquery.min.js"></script>
    <script src="/assets/js/main.js"></script>
</body>

</html>