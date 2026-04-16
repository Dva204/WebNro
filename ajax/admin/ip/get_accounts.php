<?php
header('Content-Type: text/html; charset=utf-8');
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

// Kiểm tra quyền admin
if (!$user['is_admin']) {
    echo "Bạn không có quyền truy cập!";
    exit();
}

// Kiểm tra quyền IP Manager
if (!$user['is_super_admin']) {
    echo "Bạn không có quyền quản lý IP!";
    exit();
}

// Kiểm tra CSRF token
if (!isset($_POST['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $_POST['csrf_token'])) {
    echo '<div class="alert alert-danger">CSRF token không hợp lệ</div>';
    exit;
}

$ip = trim($_POST['ip'] ?? '');
if (empty($ip)) {
    echo '<div class="alert alert-danger">IP không hợp lệ!</div>';
    exit();
}

// Lấy danh sách tài khoản theo IP
$db = $CVH->connect_db();
$ip_escaped = mysqli_real_escape_string($db, $ip);

$query = mysqli_query($db, "
    SELECT 
        id,
        username,
        email,
        ban,
        last_time_login,
        create_time,
        update_time,
        ip_address
    FROM account 
    WHERE ip_address = '$ip_escaped'
    ORDER BY last_time_login DESC
");

if (mysqli_num_rows($query) > 0) {
    // Generate CSRF token for the account actions
    $csrf_token_value = $_SESSION['csrf_token'];
    echo '<script>';
    echo 'var accountsCsrfToken = "' . htmlspecialchars($csrf_token_value, ENT_QUOTES, 'UTF-8') . '";';
    echo '</script>';

    echo '<div class="table-responsive">';
    echo '<table class="table table-hover">';
    echo '<thead class="table-dark">';
    echo '<tr>';
    echo '<th>ID</th>';
    echo '<th>Username</th>';
    echo '<th>Email</th>';
    echo '<th>Trạng thái</th>';
    echo '<th>Đăng nhập cuối</th>';
    echo '<th>Ngày tạo</th>';
    echo '<th>Cập nhật cuối</th>';
    echo '<th>Thao tác</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';

    while ($row = mysqli_fetch_assoc($query)) {
        $status_class = $row['ban'] ? 'badge bg-danger' : 'badge bg-success';
        $status_text = $row['ban'] ? 'Bị Ban' : 'Hoạt động';
        
        // Xử lý last_time_login - có thể là timestamp hoặc datetime string
        $last_login_time = null;
        if ($row['last_time_login']) {
            if (is_numeric($row['last_time_login'])) {
                // Nếu là timestamp
                $last_login_time = $row['last_time_login'];
            } else {
                // Nếu là datetime string
                $timestamp = strtotime($row['last_time_login']);
                if ($timestamp !== false) {
                    $last_login_time = $timestamp;
                }
            }
        }
        $last_login = $last_login_time ? $CVH->time_ago($last_login_time) : 'Chưa đăng nhập';
        $created_at = $row['create_time'] ? date('d/m/Y H:i', strtotime($row['create_time'])) : '-';
        $updated_at = $row['update_time'] ? date('d/m/Y H:i', strtotime($row['update_time'])) : '-';

        echo '<tr>';
        echo '<td>' . intval($row['id']) . '</td>';
        echo '<td><strong>' . htmlspecialchars($row['username']) . '</strong></td>';
        echo '<td>' . htmlspecialchars($row['email']) . '</td>';
        echo '<td><span class="' . $status_class . '">' . $status_text . '</span></td>';
        echo '<td><small class="text-muted">' . htmlspecialchars($last_login) . '</small></td>';
        echo '<td><small class="text-muted">' . htmlspecialchars($created_at) . '</small></td>';
        echo '<td><small class="text-muted">' . htmlspecialchars($updated_at) . '</small></td>';
        echo '<td>';
        if ($row['ban']) {
            echo '<button type="button" class="btn btn-sm btn-success" onclick="unbanAccount(' . intval($row['id']) . ')">';
            echo '<i class="fas fa-check"></i> Unban';
            echo '</button>';
        } else {
            echo '<button type="button" class="btn btn-sm btn-danger" onclick="banAccount(' . intval($row['id']) . ')">';
            echo '<i class="fas fa-ban"></i> Ban';
            echo '</button>';
        }
        echo '</td>';
        echo '</tr>';
    }

    echo '</tbody>';
    echo '</table>';
    echo '</div>';
} else {
    echo '<div class="alert alert-info">Không có tài khoản nào sử dụng IP này.</div>';
}
?>

<script>
    // Ban tài khoản
    function banAccount(accountId) {
        Swal.fire({
            title: 'Xác nhận Ban tài khoản',
            text: 'Bạn có chắc muốn ban tài khoản này?',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Ban',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/ajax/admin/ip/ban_account.php',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        account_id: accountId,
                        action: 'ban',
                        csrf_token: accountsCsrfToken
                    },
                    success: function (response) {
                        if (response.status) {
                            Swal.fire('Thành công', response.message, 'success').then(() => {
                                showAccounts('<?php echo htmlspecialchars($ip, ENT_QUOTES, 'UTF-8'); ?>');
                            });
                        } else {
                            Swal.fire('Lỗi', response.message, 'error');
                        }
                    },
                    error: function (xhr) {
                        Swal.fire('Lỗi', 'Có lỗi xảy ra: ' + (xhr.responseJSON?.message || 'Vui lòng thử lại'), 'error');
                    }
                });
            }
        });
    }

    // Unban tài khoản
    function unbanAccount(accountId) {
        Swal.fire({
            title: 'Xác nhận Unban tài khoản',
            text: 'Bạn có chắc muốn unban tài khoản này?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Unban',
            cancelButtonText: 'Hủy'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    url: '/ajax/admin/ip/ban_account.php',
                    type: 'POST',
                    dataType: 'json',
                    data: {
                        account_id: accountId,
                        action: 'unban',
                        csrf_token: accountsCsrfToken
                    },
                    success: function (response) {
                        if (response.status) {
                            Swal.fire('Thành công', response.message, 'success').then(() => {
                                showAccounts('<?php echo htmlspecialchars($ip, ENT_QUOTES, 'UTF-8'); ?>');
                            });
                        } else {
                            Swal.fire('Lỗi', response.message, 'error');
                        }
                    },
                    error: function (xhr) {
                        Swal.fire('Lỗi', 'Có lỗi xảy ra: ' + (xhr.responseJSON?.message || 'Vui lòng thử lại'), 'error');
                    }
                });
            }
        });
    }
</script>