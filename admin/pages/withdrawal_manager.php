<?php
$kmess = 20;
$page = isset($_GET['page']) && $_GET['page'] > 0 ? intval($_GET['page']) : 1;
$start = ($page - 1) * $kmess;

$conn = $CVH->connect_db();

/* Get filter status */
$filter_status = isset($_GET['status']) ? intval($_GET['status']) : -1;

/* Get statistics */
$stats_query = "
    SELECT 
        COUNT(*) as total_requests,
        SUM(CASE WHEN status = 0 THEN 1 ELSE 0 END) as pending_count,
        SUM(CASE WHEN status = 1 THEN 1 ELSE 0 END) as approved_count,
        SUM(CASE WHEN status = 2 THEN 1 ELSE 0 END) as rejected_count,
        SUM(CASE WHEN status = 0 THEN amount ELSE 0 END) as pending_amount,
        SUM(CASE WHEN status = 1 THEN amount ELSE 0 END) as approved_amount
    FROM withdrawal_request
";
$stats_result = $conn->query($stats_query);
$stats = $stats_result->fetch_assoc();

/* Build WHERE clause for filter */
$where_clause = "";
if ($filter_status >= 0) {
    $where_clause = "WHERE w.status = $filter_status";
}

/* List withdrawal requests */
$sql = "
    SELECT w.*, a.username, a.vnd as current_balance, a.tongnap, a.is_super_admin
    FROM withdrawal_request w
    JOIN account a ON a.id = w.account_id
    $where_clause
    ORDER BY 
        CASE WHEN w.status = 0 THEN 0 ELSE 1 END,
        w.created_at DESC
    LIMIT $start, $kmess
";
$result = $conn->query($sql);

/* Total count */
$count_sql = "SELECT COUNT(*) as total FROM withdrawal_request w";
if ($where_clause) {
    $count_sql .= " " . $where_clause;
}
$total = $CVH->get_row($count_sql)['total'];

/* Get withdrawal settings */
$settings_query = "SELECT key_name, value FROM settings WHERE key_name IN ('open_withdrawal_request', 'bonus_withdrawal')";
$settings_result = $conn->query($settings_query);
$withdrawal_settings = [];
while ($setting = $settings_result->fetch_assoc()) {
    $withdrawal_settings[$setting['key_name']] = $setting['value'];
}

// Default values if not set
$open_withdrawal_request = isset($withdrawal_settings['open_withdrawal_request']) ? $withdrawal_settings['open_withdrawal_request'] : 0;
$bonus_withdrawal = isset($withdrawal_settings['bonus_withdrawal']) ? $withdrawal_settings['bonus_withdrawal'] : 0;

?>
<div id="content" class="app-content">
    <!-- Statistics Cards -->
    <div class="row mb-4">
        <div class="col-md-3">
            <div class="card bg-warning text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fa fa-clock fa-3x opacity-50"></i>
                        </div>
                        <div>
                            <h6 class="text-white-50 mb-1">Chờ duyệt</h6>
                            <h3 class="mb-0"><?= number_format($stats['pending_count']); ?></h3>
                            <small class="text-white-50">
                                <?= number_format($stats['pending_amount']); ?> VNĐ
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-success text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fa fa-check-circle fa-3x opacity-50"></i>
                        </div>
                        <div>
                            <h6 class="text-white-50 mb-1">Đã duyệt</h6>
                            <h3 class="mb-0"><?= number_format($stats['approved_count']); ?></h3>
                            <small class="text-white-50">
                                <?= number_format($stats['approved_amount']); ?> VNĐ
                            </small>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-danger text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fa fa-times-circle fa-3x opacity-50"></i>
                        </div>
                        <div>
                            <h6 class="text-white-50 mb-1">Từ chối</h6>
                            <h3 class="mb-0"><?= number_format($stats['rejected_count']); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="col-md-3">
            <div class="card bg-primary text-white">
                <div class="card-body">
                    <div class="d-flex align-items-center">
                        <div class="me-3">
                            <i class="fa fa-list fa-3x opacity-50"></i>
                        </div>
                        <div>
                            <h6 class="text-white-50 mb-1">Tổng yêu cầu</h6>
                            <h3 class="mb-0"><?= number_format($stats['total_requests']); ?></h3>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="row">
        <div class="col-xl-12 mb-3">
            <div class="card h-100">
                <div class="card-header d-flex justify-content-between align-items-center">
                    <h4 class="card-title mb-0">
                        <i class="fa fa-money-bill-wave me-2"></i>Quản lý yêu cầu rút tiền
                    </h4>

                    <!-- Filter buttons -->
                    <div class="btn-group" role="group">
                        <a href="?page_id=withdrawal_manager"
                            class="btn btn-sm <?= $filter_status == -1 ? 'btn-primary' : 'btn-outline-primary'; ?>">
                            <i class="fa fa-list me-1"></i>Tất cả
                        </a>
                        <a href="?page_id=withdrawal_manager&status=0"
                            class="btn btn-sm <?= $filter_status == 0 ? 'btn-warning' : 'btn-outline-warning'; ?>">
                            <i class="fa fa-clock me-1"></i>Chờ duyệt
                        </a>
                        <a href="?page_id=withdrawal_manager&status=1"
                            class="btn btn-sm <?= $filter_status == 1 ? 'btn-success' : 'btn-outline-success'; ?>">
                            <i class="fa fa-check me-1"></i>Đã duyệt
                        </a>
                        <a href="?page_id=withdrawal_manager&status=2"
                            class="btn btn-sm <?= $filter_status == 2 ? 'btn-danger' : 'btn-outline-danger'; ?>">
                            <i class="fa fa-times me-1"></i>Từ chối
                        </a>
                    </div>
                    <div class="d-flex gap-2">
                        <!-- Toggle withdrawal -->
                        <button class="btn btn-sm btn-outline-warning" onclick="openWithdrawalSetting()">
                            <i class="fa fa-toggle-on me-1"></i>Active
                        </button>

                        <!-- Bonus setting -->
                        <button class="btn btn-sm btn-outline-info" onclick="openBonusSetting()">
                            <i class="fa fa-percent me-1"></i>% Bonus rút
                        </button>
                    </div>

                </div>  
                <div class="card-body">
                    <?php if ($result->num_rows > 0): ?>
                        <?php while ($row = $result->fetch_assoc()): ?>
                            <div
                                class="card mb-3 border <?= $row['status'] == 0 ? 'border-warning' : ($row['status'] == 1 ? 'border-success' : 'border-danger'); ?>">
                                <div
                                    class="card-header <?= $row['status'] == 0 ? 'bg-warning bg-opacity-10' : ($row['status'] == 1 ? 'bg-success bg-opacity-10' : 'bg-danger bg-opacity-10'); ?>">
                                    <div class="row align-items-center">
                                        <div class="col-md-8">
                                            <h5 class="mb-0">
                                                <span class="badge bg-secondary me-2">#<?= $row['id']; ?></span>
                                                <strong><?= htmlspecialchars($row['username']); ?></strong>
                                                <?php if (!empty($row['is_super_admin'])): ?>
                                                    <span class="badge bg-danger ms-1" style="font-size: 10px;">👑 Admin</span>
                                                <?php endif; ?>

                                                <?php if ($row['status'] == 0): ?>
                                                    <span class="badge bg-warning ms-2">
                                                        <i class="fa fa-clock me-1"></i>Chờ duyệt
                                                    </span>
                                                <?php elseif ($row['status'] == 1): ?>
                                                    <span class="badge bg-success ms-2">
                                                        <i class="fa fa-check me-1"></i>Đã duyệt
                                                    </span>
                                                <?php else: ?>
                                                    <span class="badge bg-danger ms-2">
                                                        <i class="fa fa-times me-1"></i>Từ chối
                                                    </span>
                                                <?php endif; ?>
                                            </h5>
                                            <small class="text-muted">
                                                <i class="fa fa-calendar me-1"></i>
                                                <?= date('d/m/Y H:i:s', strtotime($row['created_at'])); ?>
                                                <span class="badge bg-light text-dark ms-1">
                                                    <?= $CVH->time_ago($row['created_at']); ?>
                                                </span>
                                            </small>
                                        </div>
                                        <div class="col-md-4 text-end">
                                            <h3 class="mb-0 text-primary">
                                                <?= number_format($row['amount']); ?> VNĐ
                                            </h3>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-body">
                                    <div class="row">
                                        <!-- Left column: Bank info -->
                                        <div class="col-md-6">
                                            <h6 class="text-muted mb-3">
                                                <i class="fa fa-university me-2"></i>Thông tin ngân hàng
                                            </h6>
                                            <table class="table table-sm table-borderless">
                                                <tr>
                                                    <td width="120"><strong>Ngân hàng:</strong></td>
                                                    <td>
                                                        <span class="badge bg-info text-dark" style="font-size: 13px;">
                                                            🏦 <?= htmlspecialchars($row['bank_name']); ?>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Số tài khoản:</strong></td>
                                                    <td>
                                                        <code
                                                            style="font-size: 14px; background: #f8f9fa; padding: 4px 8px; border-radius: 4px;">
                                                                                    <?= htmlspecialchars($row['bank_account']); ?>
                                                                                </code>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Chủ tài khoản:</strong></td>
                                                    <td><strong><?= htmlspecialchars($row['bank_owner']); ?></strong></td>
                                                </tr>
                                            </table>
                                        </div>

                                        <!-- Right column: User info -->
                                        <div class="col-md-6">
                                            <h6 class="text-muted mb-3">
                                                <i class="fa fa-user me-2"></i>Thông tin tài khoản
                                            </h6>
                                            <table class="table table-sm table-borderless">
                                                <tr>
                                                    <td width="120"><strong>Số dư hiện tại:</strong></td>
                                                    <td>
                                                        <span
                                                            class="<?= $row['current_balance'] >= $row['amount'] ? 'text-success' : 'text-danger'; ?>">
                                                            <strong><?= number_format($row['current_balance']); ?> VNĐ</strong>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <tr>
                                                    <td><strong>Tổng nạp:</strong></td>
                                                    <td>
                                                        <span class="text-info">
                                                            <strong><?= number_format($row['tongnap']); ?> VNĐ</strong>
                                                        </span>
                                                    </td>
                                                </tr>
                                                <?php if ($row['updated_at']): ?>
                                                    <tr>
                                                        <td><strong>Xử lý lúc:</strong></td>
                                                        <td>
                                                            <small class="text-success">
                                                                <i class="fa fa-check-circle me-1"></i>
                                                                <?= date('d/m/Y H:i:s', strtotime($row['updated_at'])); ?>
                                                            </small>
                                                        </td>
                                                    </tr>
                                                <?php endif; ?>
                                            </table>
                                        </div>
                                    </div>

                                    <?php if (!empty($row['note'])): ?>
                                        <div class="alert alert-info mt-3 mb-0">
                                            <strong><i class="fa fa-sticky-note me-2"></i>Ghi chú:</strong>
                                            <div class="mt-2"><?= nl2br(htmlspecialchars($row['note'])); ?></div>
                                        </div>
                                    <?php endif; ?>
                                </div>
                                <div class="card-footer bg-light">
                                    <div class="d-flex justify-content-end gap-2">
                                        <?php if ($row['status'] == 0): ?>
                                            <button
                                                onclick="approveWithdrawal(<?= $row['id']; ?>, '<?= htmlspecialchars(addslashes($row['username'])); ?>', <?= $row['amount']; ?>)"
                                                class="btn btn-success">
                                                <i class="fa fa-check me-1"></i>Duyệt yêu cầu
                                            </button>
                                            <button
                                                onclick="rejectWithdrawal(<?= $row['id']; ?>, '<?= htmlspecialchars(addslashes($row['username'])); ?>', <?= $row['amount']; ?>)"
                                                class="btn btn-danger">
                                                <i class="fa fa-times me-1"></i>Từ chối
                                            </button>
                                        <?php else: ?>
                                            <button class="btn btn-secondary" disabled>
                                                <i class="fa fa-lock me-1"></i>Đã xử lý
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </div>
                            </div>
                        <?php endwhile; ?>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <i class="fa fa-inbox fa-4x text-muted mb-3"></i>
                            <h5 class="text-muted">Không có yêu cầu rút tiền nào</h5>
                            <p class="text-muted">
                                <?php if ($filter_status >= 0): ?>
                                    Không có yêu cầu nào với trạng thái này.
                                <?php else: ?>
                                    Chưa có yêu cầu rút tiền nào được tạo.
                                <?php endif; ?>
                            </p>
                        </div>
                    <?php endif; ?>

                    <!-- Pagination -->
                    <?php if ($total > $kmess): ?>
                        <nav aria-label="Page navigation">
                            <ul class="pagination justify-content-center mt-4">
                                <?php
                                $total_pages = ceil($total / $kmess);
                                $base_url = "?page_id=withdrawal_manager";
                                if ($filter_status >= 0) {
                                    $base_url .= "&status=$filter_status";
                                }

                                // Previous button
                                if ($page > 1): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= $base_url; ?>&page=<?= $page - 1; ?>">
                                            <i class="fa fa-chevron-left"></i>
                                        </a>
                                    </li>
                                <?php endif;

                                // Page numbers
                                $start_page = max(1, $page - 2);
                                $end_page = min($total_pages, $page + 2);

                                for ($i = $start_page; $i <= $end_page; $i++): ?>
                                    <li class="page-item <?= $i == $page ? 'active' : ''; ?>">
                                        <a class="page-link" href="<?= $base_url; ?>&page=<?= $i; ?>">
                                            <?= $i; ?>
                                        </a>
                                    </li>
                                <?php endfor;

                                // Next button
                                if ($page < $total_pages): ?>
                                    <li class="page-item">
                                        <a class="page-link" href="<?= $base_url; ?>&page=<?= $page + 1; ?>">
                                            <i class="fa fa-chevron-right"></i>
                                        </a>
                                    </li>
                                <?php endif; ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Approve Modal -->
<div class="modal fade" id="approveModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title">
                    <i class="fa fa-check-circle me-2"></i>Xác nhận duyệt yêu cầu
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-success">
                    <i class="fa fa-info-circle me-2"></i>
                    <strong>Xác nhận duyệt yêu cầu rút tiền</strong>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Tài khoản:</strong></label>
                    <div id="approveUsername" class="form-control-plaintext"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Số tiền:</strong></label>
                    <div id="approveAmount" class="form-control-plaintext text-success"></div>
                </div>

                <div class="mb-3">
                    <label for="approveNote" class="form-label">Ghi chú (tùy chọn):</label>
                    <textarea id="approveNote" class="form-control" rows="3"
                        placeholder="Nhập ghi chú nếu cần..."></textarea>
                </div>

                <input type="hidden" id="approveId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times me-1"></i>Hủy
                </button>
                <button type="button" class="btn btn-success" id="confirmApproveBtn" onclick="confirmApprove()">
                    <i class="fa fa-check me-1"></i>Xác nhận duyệt
                </button>
            </div>
        </div>
    </div>
</div>

<!-- Reject Modal -->
<div class="modal fade" id="rejectModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-danger text-white">
                <h5 class="modal-title">
                    <i class="fa fa-times-circle me-2"></i>Xác nhận từ chối yêu cầu
                </h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-danger">
                    <i class="fa fa-exclamation-triangle me-2"></i>
                    <strong>Từ chối yêu cầu sẽ hoàn tiền về tài khoản người dùng</strong>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Tài khoản:</strong></label>
                    <div id="rejectUsername" class="form-control-plaintext"></div>
                </div>

                <div class="mb-3">
                    <label class="form-label"><strong>Số tiền:</strong></label>
                    <div id="rejectAmount" class="form-control-plaintext text-danger"></div>
                </div>

                <div class="mb-3">
                    <label for="rejectNote" class="form-label">Lý do từ chối <span class="text-danger">*</span>:</label>
                    <textarea id="rejectNote" class="form-control" rows="3" required
                        placeholder="Nhập lý do từ chối..."></textarea>
                </div>

                <input type="hidden" id="rejectId">
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">
                    <i class="fa fa-times me-1"></i>Hủy
                </button>
                <button type="button" class="btn btn-danger" id="confirmRejectBtn" onclick="confirmReject()">
                    <i class="fa fa-times me-1"></i>Xác nhận từ chối
                </button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="withdrawalSettingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-warning">
                <h5 class="modal-title">
                    <i class="fa fa-toggle-on me-2"></i>Cấu hình rút tiền
                </h5>
                <button class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label fw-bold">Trạng thái rút tiền</label>
                <select id="withdrawalStatus" class="form-select">
                    <option value="1" <?= $open_withdrawal_request == 1 ? 'selected' : ''; ?>>✅ Mở rút tiền</option>
                    <option value="0" <?= $open_withdrawal_request == 0 ? 'selected' : ''; ?>>❌ Đóng rút tiền</option>
                </select>
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button class="btn btn-warning" onclick="saveWithdrawalSetting()">Lưu</button>
            </div>
        </div>
    </div>
</div>

<div class="modal fade" id="bonusSettingModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title">
                    <i class="fa fa-percent me-2"></i>Chỉnh % Bonus rút tiền
                </h5>
                <button class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <label class="form-label fw-bold">% Bonus</label>
                <input type="number" min="0" max="100" id="bonusValue" class="form-control" placeholder="VD: 5 = +5%" value="<?= htmlspecialchars($bonus_withdrawal); ?>">
            </div>
            <div class="modal-footer">
                <button class="btn btn-secondary" data-bs-dismiss="modal">Hủy</button>
                <button class="btn btn-info" onclick="saveBonusSetting()">Lưu</button>
            </div>
        </div>
    </div>
</div>

<script>
    // Open approve modal
    function approveWithdrawal(id, username, amount) {
        $('#approveId').val(id);
        $('#approveUsername').text(username);
        $('#approveAmount').html('<strong class="text-success">' + amount.toLocaleString() + ' VNĐ</strong>');
        $('#approveNote').val('');
        $('#confirmApproveBtn').prop('disabled', false).html('<i class="fa fa-check me-1"></i>Xác nhận duyệt');

        const modal = new bootstrap.Modal(document.getElementById('approveModal'));
        modal.show();
    }

    // Confirm approve
    function confirmApprove() {
        const id = $('#approveId').val();
        const note = $('#approveNote').val().trim();

        const confirmBtn = $('#confirmApproveBtn');
        confirmBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i>Đang xử lý...');

        $.ajax({
            url: '/ajax/admin/withdrawal/withdrawal-approve.php',
            method: 'POST',
            data: {
                id: id,
                note: note,
                action: 'approve'
            },
            dataType: 'json',
            success: function (response) {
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
                    confirmBtn.prop('disabled', false).html('<i class="fa fa-check me-1"></i>Xác nhận duyệt');
                }
            },
            error: function (xhr) {
                console.error('Error:', xhr.responseText);
                let msg = 'Có lỗi xảy ra';
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.message) msg = res.message;
                } catch (e) { }

                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: msg
                });
                confirmBtn.prop('disabled', false).html('<i class="fa fa-check me-1"></i>Xác nhận duyệt');
            }
        });
    }

    // Open reject modal
    function rejectWithdrawal(id, username, amount) {
        $('#rejectId').val(id);
        $('#rejectUsername').text(username);
        $('#rejectAmount').html('<strong class="text-danger">' + amount.toLocaleString() + ' VNĐ</strong>');
        $('#rejectNote').val('');
        $('#confirmRejectBtn').prop('disabled', false).html('<i class="fa fa-times me-1"></i>Xác nhận từ chối');

        const modal = new bootstrap.Modal(document.getElementById('rejectModal'));
        modal.show();
    }

    // Confirm reject
    function confirmReject() {
        const id = $('#rejectId').val();
        const note = $('#rejectNote').val().trim();

        if (!note) {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Vui lòng nhập lý do từ chối'
            });
            return;
        }

        if (note.length < 10) {
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Lý do từ chối phải có ít nhất 10 ký tự'
            });
            return;
        }

        const confirmBtn = $('#confirmRejectBtn');
        confirmBtn.prop('disabled', true).html('<i class="fa fa-spinner fa-spin me-1"></i>Đang xử lý...');

        $.ajax({
            url: '/ajax/admin/withdrawal/withdrawal-reject.php',
            method: 'POST',
            data: {
                id: id,
                note: note,
                action: 'reject'
            },
            dataType: 'json',
            success: function (response) {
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
                    confirmBtn.prop('disabled', false).html('<i class="fa fa-times me-1"></i>Xác nhận từ chối');
                }
            },
            error: function (xhr) {
                console.error('Error:', xhr.responseText);
                let msg = 'Có lỗi xảy ra';
                try {
                    const res = JSON.parse(xhr.responseText);
                    if (res.message) msg = res.message;
                } catch (e) { }

                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: msg
                });
                confirmBtn.prop('disabled', false).html('<i class="fa fa-times me-1"></i>Xác nhận từ chối');
            }
        });
    }


    function openWithdrawalSetting() {
        new bootstrap.Modal(document.getElementById('withdrawalSettingModal')).show();
    }

    function openBonusSetting() {
        new bootstrap.Modal(document.getElementById('bonusSettingModal')).show();
    }

    /* Save withdrawal active */
    function saveWithdrawalSetting() {
        $.post('../ajax/admin/withdrawal/widthdrawal-setting.php', {
            key: 'open_withdrawal_request',
            value: $('#withdrawalStatus').val()
        }, function (res) {
            Swal.fire('Thành công', res.message, 'success')
                .then(() => location.reload());
        }, 'json').fail(function(xhr, status, error) {
            console.error('AJAX Error:', xhr.responseText);
            Swal.fire('Lỗi', 'Không thể kết nối: ' + (xhr.responseJSON ? xhr.responseJSON.message : error), 'error');
        });
    }

    /* Save bonus */
    function saveBonusSetting() {
        let val = $('#bonusValue').val();

        if (val === '' || val < 0) {
            Swal.fire('Lỗi', 'Giá trị không hợp lệ', 'error');
            return;
        }

        $.post('../ajax/admin/withdrawal/widthdrawal-setting.php', {
            key: 'bonus_withdrawal',
            value: val
        }, function (res) {
            Swal.fire('Thành công', res.message, 'success')
                .then(() => location.reload());
        }, 'json').fail(function(xhr, status, error) {
            console.error('AJAX Error:', xhr.responseText);
            Swal.fire('Lỗi', 'Không thể kết nối: ' + (xhr.responseJSON ? xhr.responseJSON.message : error), 'error');
        });
    }
</script>

<style>
    .card {
        box-shadow: 0 2px 4px rgba(0, 0, 0, 0.08);
    }

    .gap-2 {
        gap: 0.5rem !important;
    }
</style>

<?php
$conn->close();
?>