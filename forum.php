<?php
require_once 'includes/functions.php';

$stmt = $pdo->query("SELECT * FROM forum_categories ORDER BY id");
$categories = $stmt->fetchAll();

$stmt = $pdo->query("
    SELECT ft.*, a.username, fc.name as category_name, fc.icon,
    (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id) as reply_count
    FROM forum_topics ft
    JOIN account a ON ft.user_id = a.id
    JOIN forum_categories fc ON ft.category_id = fc.id
    ORDER BY ft.created_at DESC LIMIT 10
");
$recent = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Diễn đàn - <?= get_setting('site_name') ?></title>
    <link rel="shortcut icon" type="ico" href="/favicon.ico" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/stylea6ca.css?v=919" />
    <link rel="stylesheet" href="/assets/css/forum.css?v=<?= time() ?>" />
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="forum-wrap">
        <div class="breadcrumb">
            <a href="/">Trang chủ</a> &gt;
            <a href="/forum">Diễn đàn</a>
        </div>
        <div class="forum-header">
            <h1>🎮 Diễn Đàn</h1>
            <p>Cộng đồng game thủ Ngọc Rồng AS</p>
        </div>

        <div class="categories">
            <?php foreach ($categories as $cat): ?>
                <div class="cat-box">
                    <div class="cat-icon"><?= $cat['icon'] ?></div>
                    <div class="cat-info">
                        <h2><?= htmlspecialchars($cat['name']) ?></h2>
                        <p><?= htmlspecialchars($cat['description']) ?></p>
                        <a href="/forum/category/<?= $cat['slug'] ?>" class="btn">Xem diễn đàn</a>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (is_logged_in()): ?>
            <div class="create-btn-wrap">
                <a href="/forum/create" class="btn-create">✏️ Tạo chủ đề mới</a>
            </div>
        <?php endif; ?>

        <div class="recent-box">
            <h2>🔥 Chủ đề mới nhất</h2>
            <?php if (empty($recent)): ?>
                <p class="empty">Chưa có chủ đề nào.</p>
            <?php else: ?>
                <?php foreach ($recent as $t): ?>
                    <div class="topic">
                        <div>
                            <h3><a href="/forum/topic/<?= $t['id'] ?>"><?= htmlspecialchars($t['title']) ?></a></h3>
                            <small><?= $t['icon'] ?>         <?= $t['category_name'] ?> • <?= $t['username'] ?> •
                                <?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></small>
                        </div>
                        <div class="stats">👁️ <?= $t['view_count'] ?> | 💬 <?= $t['reply_count'] ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>

    <script src="/assets/js/forum.js?v=<?= time() ?>"></script>
    <script src="/assets/frontend/home/v1/js/jquery.min.js"></script>
    <script src="/assets/js/main.js"></script>
</body>

</html>