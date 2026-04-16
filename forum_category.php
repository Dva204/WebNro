<?php
require_once 'includes/functions.php';

$slug = $_GET['slug'] ?? '';
if (!$slug) {
    header("Location: /forum");
    exit;
}

$stmt = $pdo->prepare("SELECT * FROM forum_categories WHERE slug = ?");
$stmt->execute([$slug]);
$cat = $stmt->fetch();
if (!$cat) {
    header("Location: /forum");
    exit;
}

$stmt = $pdo->prepare("
    SELECT ft.*, a.username,
    (SELECT COUNT(*) FROM forum_replies WHERE topic_id = ft.id) as reply_count
    FROM forum_topics ft
    JOIN account a ON ft.user_id = a.id
    WHERE ft.category_id = ?
    ORDER BY ft.created_at DESC
");
$stmt->execute([$cat['id']]);
$topics = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($cat['name']) ?> - Diễn đàn</title>
    <link rel="shortcut icon" type="ico" href="/favicon.ico" />
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/stylea6ca.css?v=919" />
    <link rel="stylesheet" href="/assets/css/forum.css" />
</head>

<body>
    <?php include 'includes/header.php'; ?>

    <div class="forum-wrap">
        <div class="breadcrumb">
            <a href="/">Trang chủ</a> &gt; <a href="/forum">Diễn đàn</a> &gt; <?= htmlspecialchars($cat['name']) ?>
        </div>

        <div class="cat-header">
            <div class="cat-icon-big"><?= $cat['icon'] ?></div>
            <div>
                <h1><?= htmlspecialchars($cat['name']) ?></h1>
                <p><?= htmlspecialchars($cat['description']) ?></p>
            </div>
            <?php if (is_logged_in()): ?>
                <a href="/forum/create?cat=<?= $cat['id'] ?>" class="btn-create">✍️ Tạo chủ đề</a>
            <?php endif; ?>
        </div>

        <div class="topics-list">
            <?php if (empty($topics)): ?>
                <p class="empty">Chưa có chủ đề nào trong danh mục này.</p>
            <?php else: ?>
                <?php foreach ($topics as $t): ?>
                    <div class="topic">
                        <div>
                            <h3><a href="/forum/topic/<?= $t['id'] ?>"><?= htmlspecialchars($t['title']) ?></a></h3>
                            <small>bởi <?= htmlspecialchars($t['username']) ?> •
                                <?= date('d/m/Y H:i', strtotime($t['created_at'])) ?></small>
                        </div>
                        <div class="stats">👁️ <?= $t['view_count'] ?> | 💬 <?= $t['reply_count'] ?></div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php include 'includes/footer.php'; ?>
    <script src="/assets/frontend/home/v1/js/jquery.min.js"></script>
    <script src="/assets/js/main.js"></script>
</body>

</html>