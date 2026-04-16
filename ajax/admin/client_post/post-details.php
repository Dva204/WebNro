<?php
// Kiểm tra HTTP referer
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    exit('Forbidden');
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

/* ===== CHECK ADMIN LOGIN ===== */
if (empty($user) || empty($user['is_admin'])) {
    echo '<div class="alert alert-danger">';
    echo '<i class="fa fa-lock me-2"></i><strong>Bạn chưa đăng nhập admin</strong>';
    echo '</div>';
    exit;
}

/* ===== VALIDATE REQUEST ===== */
if (!isset($_POST['id']) || !isset($_POST['action']) || $_POST['action'] !== 'view') {
    echo '<div class="alert alert-danger">';
    echo '<i class="fa fa-exclamation-triangle me-2"></i><strong>Dữ liệu không hợp lệ</strong>';
    echo '</div>';
    exit;
}

$id = intval($_POST['id']);

if ($id <= 0) {
    echo '<div class="alert alert-danger">ID không hợp lệ</div>';
    exit;
}

/* ===== GET TOPIC DETAILS ===== */
$conn = $CVH->connect_db();

$topic = $CVH->get_row("
    SELECT t.*, a.username, a.is_super_admin, 
           c.name as category_name, c.icon as category_icon
    FROM forum_topics t
    JOIN account a ON a.id = t.user_id
    LEFT JOIN forum_categories c ON c.id = t.category_id
    WHERE t.id = $id
");

if (!$topic) {
    echo '<div class="alert alert-warning">';
    echo '<i class="fa fa-search me-2"></i><strong>Không tìm thấy bài viết</strong>';
    echo '</div>';
    exit;
}

/* ===== GET REPLIES ===== */
$replies_query = $CVH->query("
    SELECT r.*, a.username, a.is_super_admin
    FROM forum_replies r
    JOIN account a ON a.id = r.user_id
    WHERE r.topic_id = $id
    ORDER BY r.created_at ASC
");

$replies = [];
while ($row = mysqli_fetch_assoc($replies_query)) {
    $replies[] = $row;
}

?>
<div class="post-details-container">
    <!-- Topic Header -->
    <div class="card mb-3 border-primary">
        <div class="card-header bg-primary text-white">
            <h5 class="mb-0">
                <i class="fa fa-file-alt me-2"></i>Thông tin bài viết
            </h5>
        </div>
        <div class="card-body">
            <!-- Category -->
            <div class="mb-3">
                <small class="text-muted d-block mb-1">
                    <i class="fa fa-folder me-1"></i>Danh mục
                </small>
                <span class="badge bg-info" style="font-size: 14px;">
                    <?= htmlspecialchars($topic['category_icon'] ?? '📁'); ?> 
                    <?= htmlspecialchars($topic['category_name'] ?? 'N/A'); ?>
                </span>
            </div>
            
            <!-- Title -->
            <div class="mb-3">
                <small class="text-muted d-block mb-1">
                    <i class="fa fa-heading me-1"></i>Tiêu đề
                </small>
                <h4 class="mb-0"><?= htmlspecialchars($topic['title']); ?></h4>
            </div>
            
            <!-- Content -->
            <div class="mb-3">
                <small class="text-muted d-block mb-2">
                    <i class="fa fa-align-left me-1"></i>Nội dung
                </small>
                <div class="border rounded p-3 bg-light" style="max-height: 300px; overflow-y: auto;">
                    <?= nl2br(htmlspecialchars($topic['content'])); ?>
                </div>
            </div>
            
            <!-- Meta Info -->
            <div class="row">
                <div class="col-md-4">
                    <small class="text-muted d-block mb-1">
                        <i class="fa fa-user me-1"></i>Tác giả
                    </small>
                    <div>
                        <strong><?= htmlspecialchars($topic['username']); ?></strong>
                        <?php if (!empty($topic['is_super_admin'])): ?>
                            <span class="badge bg-danger ms-1" style="font-size: 10px;">👑 Admin</span>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <small class="text-muted d-block mb-1">
                        <i class="fa fa-clock me-1"></i>Thời gian đăng
                    </small>
                    <div>
                        <?= date('d/m/Y H:i:s', strtotime($topic['created_at'])); ?>
                        <br>
                        <small class="text-muted">(<?= $CVH->time_ago($topic['created_at']); ?>)</small>
                    </div>
                </div>
                
                <div class="col-md-4">
                    <small class="text-muted d-block mb-1">
                        <i class="fa fa-chart-line me-1"></i>Thống kê
                    </small>
                    <div>
                        <span class="badge bg-light text-dark me-1">
                            👁️ <?= number_format($topic['view_count']); ?> views
                        </span>
                        <span class="badge bg-success">
                            💬 <?= number_format(count($replies)); ?> replies
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Replies Section -->
    <?php if (count($replies) > 0): ?>
    <div class="card border-success">
        <div class="card-header bg-success text-white">
            <h5 class="mb-0">
                <i class="fa fa-comments me-2"></i>Các trả lời (<?= count($replies); ?>)
            </h5>
        </div>
        <div class="card-body p-0">
            <div class="replies-list" style="max-height: 500px; overflow-y: auto;">
                <?php $reply_num = 1; ?>
                <?php foreach ($replies as $reply): ?>
                <div class="border-bottom p-3 <?= $reply['is_admin_reply'] ? 'bg-light-warning' : ''; ?>">
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-secondary me-2">#<?= $reply_num++; ?></span>
                            <strong><?= htmlspecialchars($reply['username']); ?></strong>
                            
                            <?php if (!empty($reply['is_super_admin'])): ?>
                                <span class="badge bg-danger ms-1" style="font-size: 10px;">👑 Admin</span>
                            <?php endif; ?>
                            
                            <?php if ($reply['is_admin_reply']): ?>
                                <span class="badge bg-warning text-dark ms-1" style="font-size: 10px;">
                                    📢 Phản hồi chính thức
                                </span>
                            <?php endif; ?>
                        </div>
                        <small class="text-muted">
                            <i class="fa fa-clock me-1"></i>
                            <?= date('d/m/Y H:i', strtotime($reply['created_at'])); ?>
                            <br>
                            <span style="font-size: 10px;"><?= $CVH->time_ago($reply['created_at']); ?></span>
                        </small>
                    </div>
                    <div class="reply-content ps-4">
                        <?= nl2br(htmlspecialchars($reply['content'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>
    <?php else: ?>
    <div class="card border-info">
        <div class="card-body text-center py-4">
            <i class="fa fa-comments fa-3x text-muted mb-3"></i>
            <p class="text-muted mb-0">
                <strong>Chưa có trả lời nào</strong><br>
                <small>Hãy là người đầu tiên trả lời bài viết này</small>
            </p>
        </div>
    </div>
    <?php endif; ?>
</div>

<style>
.bg-light-warning {
    background-color: #fff3cd !important;
}

.post-details-container .card {
    box-shadow: 0 2px 4px rgba(0,0,0,0.1);
}

.reply-content {
    border-left: 3px solid #e9ecef;
    padding-left: 1rem;
}
</style>