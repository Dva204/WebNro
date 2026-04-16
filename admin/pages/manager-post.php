<?php
$kmess = 16;
$page = isset($_GET['page']) && $_GET['page'] > 0 ? intval($_GET['page']) : 1;
$start = ($page - 1) * $kmess;

$conn = $CVH->connect_db();

/* Get statistics */
$stats_query = "
    SELECT 
        COUNT(*) as total_topics,
        SUM(view_count) as total_views,
        (SELECT COUNT(*) FROM forum_replies) as total_replies
    FROM forum_topics
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

/* List topics */
$sql = "
    SELECT t.*, a.username, a.is_super_admin, c.name as category_name, c.icon as category_icon,
           (SELECT COUNT(*) FROM forum_replies WHERE topic_id = t.id) as reply_count
    FROM forum_topics t
    JOIN account a ON a.id = t.user_id
    LEFT JOIN forum_categories c ON c.id = t.category_id
    ORDER BY t.created_at DESC
    LIMIT $start, $kmess
";
$result = $conn->query($sql);

/* Total count */
$total = $CVH->get_row("SELECT COUNT(*) as total FROM forum_topics")['total'];

?>
<div id="content" class="app-content">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-4">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fa fa-file-alt fa-3x opacity-50"></i>
                        </div>
                        <div>
                            <h6 class="text-white-50 mb-1">Tổng bài viết</h6>
                            <h3 class="mb-0"><?= number_format($stats['total_topics']); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fa fa-eye fa-3x opacity-50"></i>
                        </div>
                        <div>
                            <h6 class="text-white-50 mb-1">Tổng lượt xem</h6>
                            <h3 class="mb-0"><?= number_format($stats['total_views']); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-4">
            <div class="card bg-info text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fa fa-comments fa-3x opacity-50"></i>
                        </div>
                        <div>
                            <h6 class="text-white-50 mb-1">Tổng trả lời</h6>
                            <h3 class="mb-0"><?= number_format($stats['total_replies']); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-12 mb-3">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="card-title mb-0">
                        <i class="fa fa-comments me-2"></i>Quản lý bài viết diễn đàn
                    </h4>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th width="50">ID</th>
                                    <th width="150">Danh mục</th>
                                    <th>Tiêu đề</th>
                                    <th width="150">Tác giả</th>
                                    <th width="80" class="text-center"> Views</th>
                                    <th width="80" class="text-center"> Replies</th>
                                    <th width="150">Thời gian</th>
                                    <th width="150" class="text-center">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if ($result->num_rows > 0): ?>
                                    <?php while ($row = $result->fetch_assoc()): ?>
                                        <tr>
                                            <td>
                                                <span class="badge bg-secondary">#<?= $row['id']; ?></span>
                                            </td>

                                            <td>
                                                <span class="badge bg-info" style="font-size: 13px;">
                                                    <?= htmlspecialchars($row['category_icon'] ?? '📁'); ?> 
                                                    <?= htmlspecialchars($row['category_name'] ?? 'N/A'); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <div style="max-width: 350px; overflow: hidden; text-overflow: ellipsis;">
                                                    <strong><?= htmlspecialchars($row['title']); ?></strong>
                                                    <?php if ($row['view_count'] > 100): ?>
                                                        <span class="badge bg-warning text-dark ms-1">🔥 Hot</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <strong><?= htmlspecialchars($row['username']); ?></strong>
                                                    <?php if (!empty($row['is_super_admin'])): ?>
                                                        <span class="badge bg-danger ms-1" style="font-size: 10px;">👑 Admin</span>
                                                    <?php endif; ?>
                                                </div>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-light text-dark">
                                                    <?= number_format($row['view_count']); ?>
                                                </span>
                                            </td>

                                            <td class="text-center">
                                                <span class="badge bg-success">
                                                    <?= number_format($row['reply_count']); ?>
                                                </span>
                                            </td>

                                            <td>
                                                <small class="text-muted">
                                                    <?= date('d/m/Y H:i', strtotime($row['created_at'])); ?>
                                                    <br>
                                                    <span class="badge bg-light text-dark" style="font-size: 10px;">
                                                        <?= $CVH->time_ago($row['created_at']); ?>
                                                    </span>
                                                </small>
                                            </td>

                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button onclick="viewPost(<?= $row['id']; ?>)"
                                                       class="btn btn-sm btn-primary"
                                                       title="Xem chi tiết">
                                                        <i class="fa fa-eye"></i>
                                                    </button>
                                                    <button onclick="replyPost(<?= $row['id']; ?>, '<?= htmlspecialchars(addslashes($row['title'])); ?>')"
                                                       class="btn btn-sm btn-success"
                                                       title="Trả lời">
                                                        <i class="fa fa-reply"></i>
                                                    </button>
                                                    <button onclick="deletePost(<?= $row['id']; ?>)"
                                                       class="btn btn-sm btn-danger"
                                                       title="Xóa">
                                                        <i class="fa fa-trash-alt"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endwhile; ?>
                                <?php else: ?>
                                    <tr>
                                        <td colspan="8" class="text-center py-5">
                                            <div>
                                                <i class="fa fa-inbox fa-3x text-muted mb-3"></i>
                                                <p class="text-muted"><strong>Chưa có bài viết nào</strong></p>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                    
                    <?php if ($total > $kmess): ?>
                    <div class="d-flex align-items-center justify-content-center py-3 border-top">
                        <?= $CVH->phantrang('manager-post?', $start, $total, $kmess); ?>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Modal for viewing post details -->
<div class="modal fade" id="viewPostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title">
                    <i class="fa fa-eye me-2"></i>Chi tiết bài viết
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body" id="postDetailsBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status">
                        <span class="visually-hidden">Đang tải...</span>
                    </div>
                    <p class="mt-2 text-muted">Đang tải dữ liệu...</p>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times me-1"></i>Đóng
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Modal for replying to post -->
<div class="modal fade" id="replyPostModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fa fa-reply me-2"></i>Trả lời bài viết
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-info mb-3">
                    <i class="fa fa-info-circle me-2"></i>
                    <strong>Bài viết:</strong> <span id="replyPostTitle"></span>
                </div>
                
                <form id="replyForm">
                    <input type="hidden" id="replyTopicId" name="topic_id">
                    
                    <div class="mb-3">
                        <label class="form-label fw-bold">
                            <i class="fa fa-comment-dots me-1"></i>Nội dung trả lời *
                        </label>
                        <textarea class="form-control" id="replyContent" name="content" rows="6" 
                                  placeholder="Nhập nội dung trả lời của bạn..." required></textarea>
                        <small class="text-muted">Tối thiểu 10 ký tự</small>
                    </div>
                    
                    <div class="form-check">
                        <input class="form-check-input" type="checkbox" id="isAdminReply" name="is_admin_reply" checked>
                        <label class="form-check-label fw-bold" for="isAdminReply">
                            <span class="badge bg-danger">👑</span> Trả lời với tư cách Admin (có badge đặc biệt)
                        </label>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times me-1"></i>Hủy
                </button>
                <button type="button" class="btn btn-success" id="submitReplyBtn" onclick="submitReply()">
                    <i class="fa fa-paper-plane me-1"></i>Gửi trả lời
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    // View post details
    function viewPost(id) {
        const modal = new bootstrap.Modal(document.getElementById('viewPostModal'));
        modal.show();
        
        $('#postDetailsBody').html(`
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status">
                    <span class="visually-hidden">Đang tải...</span>
                </div>
                <p class="mt-2 text-muted">Đang tải dữ liệu...</p>
            </div>
        `);
        
        $.ajax({
            url: '/ajax/admin/client_post/post-details.php',
            method: 'POST',
            data: { 
                id: id, 
                action: 'view' 
            },
            success: function(response) {
                $('#postDetailsBody').html(response);
            },
            error: function(xhr, status, error) {
                console.error('Error:', {status, error, response: xhr.responseText});
                $('#postDetailsBody').html(`
                    <div class="alert alert-danger">
                        <i class="fa fa-exclamation-triangle me-2"></i>
                        <strong>Không thể tải dữ liệu!</strong><br>
                        <small>Lỗi: ${error}</small>
                    </div>
                `);
            }
        });
    }

    // Open reply modal
    function replyPost(id, title) {
        $('#replyTopicId').val(id);
        $('#replyPostTitle').text(title);
        $('#replyContent').val('');
        $('#isAdminReply').prop('checked', true);
        $('#submitReplyBtn').prop('disabled', false).html('<i class="fa fa-paper-plane me-1"></i>Gửi trả lời');
        
        const modal = new bootstrap.Modal(document.getElementById('replyPostModal'));
        modal.show();
    }

    // Submit reply
    function submitReply() {
        const topicId = $('#replyTopicId').val();
        const content = $('#replyContent').val().trim();
        const isAdminReply = $('#isAdminReply').is(':checked') ? 1 : 0;

        if (!content) {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Vui lòng nhập nội dung trả lời'
            });
            return;
        }

        if (content.length < 10) {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Nội dung phải có ít nhất 10 ký tự'
            });
            return;
        }

        const submitBtn = $('#submitReplyBtn');
        submitBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i>Đang gửi...');

        $.ajax({
            url: '/ajax/admin/client_post/post-reply.php',
            method: 'POST',
            data: { 
                topic_id: topicId, 
                content: content,
                is_admin_reply: isAdminReply,
                action: 'reply'
            },
            dataType: 'json',
            success: function(response) {
                if (response.status) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công!',
                        text: response.message,
                        timer: 2000
                    }).then(() => {
                        location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: response.message
                    });
                    submitBtn.prop('disabled', false).html('<i class="fa fa-paper-plane me-1"></i>Gửi trả lời');
                }
            },
            error: function(xhr) {
                console.error('Error:', xhr.responseText);
                let msg = 'Có lỗi xảy ra';
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.message) msg = res.message;
                } catch(e) {}
                
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: msg
                });
                submitBtn.prop('disabled', false).html('<i class="fa fa-paper-plane me-1"></i>Gửi trả lời');
            }
        });
    }

    // Delete post
    function deletePost(id) {
        Swal.fire({
            title: '⚠️ Xác nhận xóa',
            text: 'Bạn có chắc chắn muốn xóa bài viết này? Tất cả replies cũng sẽ bị xóa!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Xóa',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                Swal.fire({
                    title: 'Đang xóa...',
                    allowOutsideClick: false,
                    didOpen: () => {
                        Swal.showLoading();
                    }
                });

                $.ajax({
                    url: '/ajax/admin/client_post/post-delete.php',
                    method: 'POST',
                    data: { id: id, action: 'delete' },
                    dataType: 'json',
                    success: function(response) {
                        if (response.status) {
                            Swal.fire({
                                icon: 'success',
                                title: 'Đã xóa!',
                                text: response.message,
                                timer: 2000
                            }).then(() => {
                                location.reload();
                            });
                        } else {
                            Swal.fire({
                                icon: 'error',
                                title: 'Lỗi',
                                text: response.message
                            });
                        }
                    },
                    error: function(xhr) {
                        console.error('Error:', xhr.responseText);
                        let msg = 'Có lỗi xảy ra';
                        try {
                            const res = JSON.parse(xhr.responseText);
                            if (res.message) msg = res.message;
                        } catch(e) {}
                        
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi',
                            text: msg
                        });
                    }
                });
            }
        });
    }
</script>

<?php
$conn->close();
?>