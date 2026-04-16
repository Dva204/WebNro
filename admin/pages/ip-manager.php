<?php
// Kiểm tra quyền truy cập
if (!$user['is_admin']) {
    echo '<div class="alert alert-danger">Bạn không có quyền truy cập trang này!</div>';
    exit;
}

// Kiểm tra quyền IP Manager
if (!$user['is_super_admin']) {
    echo '<div class="alert alert-danger">Bạn không có quyền quản lý IP!</div>';
    exit;
}

$kmess = 20;
$page = isset($_REQUEST['page']) && $_REQUEST['page'] > 0 ? intval($_REQUEST['page']) : 1;
$start = isset($_REQUEST['page']) ? $page * $kmess - $kmess : (isset($_GET['start']) ? abs(intval($_GET['start'])) : 0);

// Lấy danh sách IP và thống kê tài khoản
$result = mysqli_query($CVH->connect_db(), "
        SELECT 
            ip_address,
            COUNT(*) as account_count,
            SUM(CASE WHEN ban = 1 THEN 1 ELSE 0 END) as banned_count,
            SUM(CASE WHEN ban = 0 THEN 1 ELSE 0 END) as active_count,
            MAX(last_time_login) as last_time_login,
            GROUP_CONCAT(DISTINCT username ORDER BY username SEPARATOR ', ') as usernames
        FROM account 
        WHERE ip_address IS NOT NULL AND ip_address != ''
        GROUP BY ip_address 
        ORDER BY account_count DESC, last_time_login DESC
        LIMIT $start, $kmess
    ");

$total_query = mysqli_query($CVH->connect_db(), "
        SELECT COUNT(DISTINCT ip_address) as total 
        FROM account 
        WHERE ip_address IS NOT NULL AND ip_address != ''
    ");
$total = mysqli_fetch_assoc($total_query)['total'];

// Tạo CSRF token
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];
?>

<div id="content" class="app-content">
    <div class="row">
        <div class="col-xl-12 mb-3">
            <div class="card h-100">
                <div class="card-header">
                    <h4 class="card-title mb-0">
                        <i class="fas fa-shield-alt me-2"></i>
                        Quản lý IP - Ban/Unban & Thống kê tài khoản
                    </h4>
                </div>
                <div class="card-body">
                    <!-- Thống kê tổng quan -->
                    <div class="row mb-4">
                        <div class="col-md-3">
                            <div class="card bg-primary text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Tổng IP</h6>
                                            <h3 class="mb-0"><?php echo number_format($total); ?></h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-network-wired fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-success text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">IP Hoạt động</h6>
                                            <h3 class="mb-0" id="active-ip-count">-</h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-check-circle fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-danger text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">IP Bị Ban</h6>
                                            <h3 class="mb-0" id="banned-ip-count">-</h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-ban fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-3">
                            <div class="card bg-warning text-white">
                                <div class="card-body">
                                    <div class="d-flex justify-content-between">
                                        <div>
                                            <h6 class="card-title">Tài khoản đa IP</h6>
                                            <h3 class="mb-0" id="multi-ip-count">-</h3>
                                        </div>
                                        <div class="align-self-center">
                                            <i class="fas fa-users fa-2x"></i>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Bảng danh sách IP -->
                    <div class="table-responsive">
                        <table class="table table-hover">
                            <thead class="table-dark">
                                <tr>
                                    <th>IP Address</th>
                                    <th>Số tài khoản</th>
                                    <th>Trạng thái</th>
                                    <th>Hoạt động cuối</th>
                                    <th>Danh sách tài khoản</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $active_ips = 0;
                                $banned_ips = 0;
                                $multi_account_ips = 0;

                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        $ip = $row['ip_address'];
                                        $account_count = $row['account_count'];
                                        $banned_count = $row['banned_count'];
                                        $active_count = $row['active_count'];
                                        $last_time_login = $row['last_time_login'];
                                        $usernames = $row['usernames'];

                                        // Đếm thống kê
                                        if ($banned_count > 0) {
                                            $banned_ips++;
                                        } else {
                                            $active_ips++;
                                        }
                                        if ($account_count > 1) {
                                            $multi_account_ips++;
                                        }

                                        // Xác định trạng thái
                                        $status_class = '';
                                        $status_text = '';
                                        if ($banned_count == $account_count) {
                                            $status_class = 'badge bg-danger';
                                            $status_text = 'Tất cả bị ban';
                                        } elseif ($banned_count > 0) {
                                            $status_class = 'badge bg-warning text-dark';
                                            $status_text = 'Một số bị ban';
                                        } else {
                                            $status_class = 'badge bg-success';
                                            $status_text = 'Hoạt động';
                                        }

                                        // Format thời gian
                                        $last_login_time = null;
                                        if ($last_time_login) {
                                            if (is_numeric($last_time_login)) {
                                                $last_login_time = $last_time_login;
                                            } else {
                                                $timestamp = strtotime($last_time_login);
                                                if ($timestamp !== false) {
                                                    $last_login_time = $timestamp;
                                                }
                                            }
                                        }
                                        $last_activity = $last_login_time ? $CVH->time_ago($last_login_time) : 'Chưa đăng nhập';

                                        // Rút ngắn danh sách username
                                        $username_list = strlen($usernames) > 50 ? substr($usernames, 0, 50) . '...' : $usernames;

                                        echo '<tr>';
                                        echo '<td><code>' . htmlspecialchars($ip) . '</code></td>';
                                        echo '<td>';
                                        echo '<span class="badge bg-primary">' . $account_count . '</span>';
                                        echo '<small class="text-muted ms-2">(' . $active_count . ' hoạt động, ' . $banned_count . ' ban)</small>';
                                        echo '</td>';
                                        echo '<td><span class="' . $status_class . '">' . $status_text . '</span></td>';
                                        echo '<td><small class="text-muted">' . htmlspecialchars($last_activity) . '</small></td>';
                                        echo '<td><small>' . htmlspecialchars($username_list) . '</small></td>';
                                        echo '<td>';
                                        echo '<div class="btn-group" role="group">';
                                        echo '<button type="button" class="btn btn-sm btn-info" onclick="showDetails(\'' . htmlspecialchars($ip, ENT_QUOTES) . '\')" title="Xem chi tiết">';
                                        echo '<i class="fas fa-info-circle"></i>';
                                        echo '</button>';
                                        echo '<button type="button" class="btn btn-sm btn-primary" onclick="showAccounts(\'' . htmlspecialchars($ip, ENT_QUOTES) . '\')" title="Xem tài khoản">';
                                        echo '<i class="fas fa-users"></i>';
                                        echo '</button>';
                                        if ($banned_count == $account_count) {
                                            echo '<button type="button" class="btn btn-sm btn-success" onclick="unbanIP(\'' . htmlspecialchars($ip, ENT_QUOTES) . '\')" title="Unban IP">';
                                            echo '<i class="fas fa-check"></i>';
                                            echo '</button>';
                                        } else {
                                            echo '<button type="button" class="btn btn-sm btn-danger" onclick="banIP(\'' . htmlspecialchars($ip, ENT_QUOTES) . '\')" title="Ban IP">';
                                            echo '<i class="fas fa-ban"></i>';
                                            echo '</button>';
                                        }
                                        echo '</div>';
                                        echo '</td>';
                                        echo '</tr>';
                                    }
                                } else {
                                    echo '<tr><td colspan="6" class="text-center text-muted">Không có dữ liệu</td></tr>';
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>

                    <!-- Phân trang -->
                    <?php if ($total > $kmess): ?>
                        <nav aria-label="Page navigation" class="mt-3">
                            <ul class="pagination justify-content-center">
                                <?php
                                $total_pages = ceil($total / $kmess);
                                $current_page = $page;

                                // Previous button
                                if ($current_page > 1) {
                                    echo '<li class="page-item"><a class="page-link" href="?page=' . ($current_page - 1) . '">Trước</a></li>';
                                }

                                // Page numbers
                                for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++) {
                                    $active = $i == $current_page ? 'active' : '';
                                    echo '<li class="page-item ' . $active . '"><a class="page-link" href="?page=' . $i . '">' . $i . '</a></li>';
                                }

                                // Next button
                                if ($current_page < $total_pages) {
                                    echo '<li class="page-item"><a class="page-link" href="?page=' . ($current_page + 1) . '">Sau</a></li>';
                                }
                                ?>
                            </ul>
                        </nav>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal chi tiết IP -->
    <div class="modal fade" id="ipDetailsModal" tabindex="-1" aria-labelledby="ipDetailsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="ipDetailsModalLabel">
                        <i class="fas fa-info-circle me-2"></i>Chi tiết IP
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="ipDetailsContent">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Đang tải...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal danh sách tài khoản -->
    <div class="modal fade" id="accountsModal" tabindex="-1" aria-labelledby="accountsModalLabel" aria-hidden="true">
        <div class="modal-dialog modal-xl">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="accountsModalLabel">
                        <i class="fas fa-users me-2"></i>Danh sách tài khoản
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body" id="accountsList">
                    <div class="text-center py-5">
                        <div class="spinner-border text-primary" role="status">
                            <span class="visually-hidden">Đang tải...</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // Cập nhật thống kê
    document.addEventListener('DOMContentLoaded', function () {
        document.getElementById('active-ip-count').textContent = <?php echo $active_ips; ?>;
        document.getElementById('banned-ip-count').textContent = <?php echo $banned_ips; ?>;
        document.getElementById('multi-ip-count').textContent = <?php echo $multi_account_ips; ?>;
    });

    // Hiển thị chi tiết IP
    function showDetails(ip) {
        // Tạm thời disable anti-debug
        window.adminActionInProgress = true;

        var modal = new bootstrap.Modal(document.getElementById('ipDetailsModal'));
        modal.show();

        $.ajax({
            url: '/ajax/admin/ip/get_details.php',
            type: 'POST',
            data: {
                ip: ip,
                csrf_token: '<?php echo $csrf_token; ?>'
            },
            success: function (response) {
                $('#ipDetailsContent').html(response);
                window.adminActionInProgress = false;
            },
            error: function () {
                $('#ipDetailsContent').html('<div class="alert alert-danger">Lỗi tải dữ liệu</div>');
                window.adminActionInProgress = false;
            }
        });
    }

    // Hiển thị danh sách tài khoản
    function showAccounts(ip) {
        // Tạm thời disable anti-debug
        window.adminActionInProgress = true;

        var modal = new bootstrap.Modal(document.getElementById('accountsModal'));
        modal.show();

        $.ajax({
            url: '/ajax/admin/ip/get_accounts.php',
            type: 'POST',
            data: {
                ip: ip,
                csrf_token: '<?php echo $csrf_token; ?>'
            },
            success: function (response) {
                $('#accountsList').html(response);
                // Re-enable anti-debug
                window.adminActionInProgress = false;
            },
            error: function () {
                $('#accountsList').html('<div class="alert alert-danger">Lỗi tải dữ liệu</div>');
                // Re-enable anti-debug
                window.adminActionInProgress = false;
            }
        });
    }

    // Ban IP
    function banIP(ip) {
        // Tạm thời disable anti-debug để tránh popup lỗi
        window.adminActionInProgress = true;

        Swal.fire({
            title: 'Xác nhận Ban IP',
            text: `Bạn có chắc muốn ban IP ${ip}? Tất cả tài khoản sử dụng IP này sẽ bị khóa.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ban IP',
            cancelButtonText: 'Hủy',
            confirmButtonColor: '#d33'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/ajax/admin/ip/ban.php',
                    type: 'POST',
                    data: {
                        ip: ip,
                        action: 'ban',
                        csrf_token: '<?php echo $csrf_token; ?>'
                    },
                    dataType: 'json',
                    success: function (response) {
                        if (response.status) {
                            Swal.fire('Thành công', response.message, 'success').then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Lỗi', response.message || 'Có lỗi xảy ra', 'error');
                        }
                        window.adminActionInProgress = false;
                    },
                    error: function (xhr, status, error) {
                        let errorMessage = 'Có lỗi xảy ra, vui lòng thử lại!';
                        
                        if (xhr.status === 403) {
                            errorMessage = 'Bạn không có quyền thực hiện thao tác này!';
                        } else if (xhr.status === 404) {
                            errorMessage = 'Không tìm thấy API endpoint!';
                        } else if (xhr.status === 500) {
                            errorMessage = 'Lỗi server, vui lòng thử lại sau!';
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        
                        Swal.fire('Lỗi', errorMessage, 'error');
                        window.adminActionInProgress = false;
                    }
                });
            } else {
                // Re-enable anti-debug nếu user cancel
                window.adminActionInProgress = false;
            }
        });
    }

    // Unban IP
    function unbanIP(ip) {
        // Tạm thời disable anti-debug để tránh popup lỗi
        window.adminActionInProgress = true;

        Swal.fire({
            title: 'Xác nhận Unban IP',
            text: `Bạn có chắc muốn unban IP ${ip}? Tất cả tài khoản sử dụng IP này sẽ được mở khóa.`,
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Unban IP',
            cancelButtonText: 'Hủy',
            confirmButtonColor: '#28a745'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/ajax/admin/ip/ban.php',
                    type: 'POST',
                    data: {
                        ip: ip,
                        action: 'unban',
                        csrf_token: '<?php echo $csrf_token; ?>'
                    },
                    dataType: 'json',
                    success: function (response) {
                        if (response.status) {
                            Swal.fire('Thành công', response.message, 'success').then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Lỗi', response.message || 'Có lỗi xảy ra', 'error');
                        }
                        window.adminActionInProgress = false;
                    },
                    error: function (xhr, status, error) {
                        let errorMessage = 'Có lỗi xảy ra, vui lòng thử lại!';
                        
                        if (xhr.status === 403) {
                            errorMessage = 'Bạn không có quyền thực hiện thao tác này!';
                        } else if (xhr.status === 404) {
                            errorMessage = 'Không tìm thấy API endpoint!';
                        } else if (xhr.status === 500) {
                            errorMessage = 'Lỗi server, vui lòng thử lại sau!';
                        } else if (xhr.responseJSON && xhr.responseJSON.message) {
                            errorMessage = xhr.responseJSON.message;
                        }
                        
                        Swal.fire('Lỗi', errorMessage, 'error');
                        window.adminActionInProgress = false;
                    }
                });
            } else {
                // Re-enable anti-debug nếu user cancel
                window.adminActionInProgress = false;
            }
        });
    }
</script>