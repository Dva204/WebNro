<?php
// Security check - ensure proper access
if (!isset($_SESSION)) {
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

// Admin access check
if (!$user['is_admin']) {
    header("Location: /");
    exit;
}

// CSRF token generation if not exists
if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Pagination settings
$kmess = 20; // Items per page
$page = isset($_REQUEST['page']) && $_REQUEST['page'] > 0 ? intval($_REQUEST['page']) : 1;
$start = isset($_REQUEST['page']) ? $page * $kmess - $kmess : (isset($_GET['start']) ? abs(intval($_GET['start'])) : 0);

// Get database connection
$db = $CVH->connect_db();

// Prepare and execute query with prepared statement for better security
$query = "SELECT player.*, account.* 
          FROM player 
          INNER JOIN account ON player.account_id = account.id 
          ORDER BY account.id DESC 
          LIMIT ?, ?";

$stmt = mysqli_prepare($db, $query);
mysqli_stmt_bind_param($stmt, "ii", $start, $kmess);
mysqli_stmt_execute($stmt);
$result = mysqli_stmt_get_result($stmt);

// Count total records
$count_query = "SELECT COUNT(*) as total 
                FROM player 
                INNER JOIN account ON player.account_id = account.id";
$count_result = mysqli_query($db, $count_query);
$count_row = mysqli_fetch_assoc($count_result);
$tong = $count_row['total'];
?>
<div id="content" class="app-content">
    <div class="row">
        <div class="col-xl-12 mb-3">

            <div class="card h-100">

                <div class="card card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-semibold">Quản lý thành viên</div>
                        <div>
                            <button class="btn btn-sm btn-danger" onclick="logoutAllSystem()">Đăng xuất TẤT CẢ phiên (toàn hệ thống)</button>
                        </div>
                    </div>
                    <div class="row">
                        <div class="col-md-12 col-xl-12">
                            <div class="position-relative">
                                <input type="text" class="form-control product-search ps-5" id="search"
                                    placeholder="Tìm kiếm thành viên..." autocomplete="off">
                                <i class="fa fa-search position-absolute top-50 start-0 translate-middle-y fs-6 text-dark ms-3"></i>
                            </div>
                            <script type="text/javascript">
                            // Debounce function to prevent excessive API calls
                            function debounce(func, wait) {
                                var timeout;
                                return function executedFunction(...args) {
                                    var later = function() {
                                        clearTimeout(timeout);
                                        func(...args);
                                    };
                                    clearTimeout(timeout);
                                    timeout = setTimeout(later, wait);
                                };
                            }

                            $(document).ready(function() {
                                var searchUsers = debounce(function(query) {
                                    if (query.trim() !== '') {
                                        $('#result').html('<tr><td colspan="7" class="text-center"><i class="fas fa-spinner fa-spin"></i> Đang tìm kiếm...</td></tr>');
                                        $.ajax({
                                            url: '/ajax/admin/user/search.php',
                                            method: 'POST',
                                            data: {
                                                query: query
                                            },
                                            success: function(data) {
                                                $('#result').html(data);
                                            },
                                            error: function() {
                                                $('#result').html('<tr><td colspan="7" class="text-center text-danger">Lỗi tìm kiếm. Vui lòng thử lại.</td></tr>');
                                            }
                                        });
                                    } else {
                                        // Reload original data when search is cleared
                                        window.location.reload();
                                    }
                                }, 300); // Wait 300ms after user stops typing

                                $("#search").on('keyup', function() {
                                    var query = $(this).val();
                                    searchUsers(query);
                                });
                            });
                            </script>
                        </div>
                    </div>
                </div>
                <div class="card card-body">
                    <div class="table-responsive">
                        <table class="table search-table align-middle text-nowrap">
                            <thead class="header-item">
                                <tr>
                                    <th>Information</th>
                                    <th>Wallet</th>
                                    <th>Banned</th>
                                    <th>Active</th>
                                    <th>IP</th>
                                    <th>Time</th>
                                    <th>Control</th>
                                </tr>
                            </thead>
                            <tbody id="result">
                                <?php
                        if (mysqli_num_rows($result) > 0) {
                            while ($row = mysqli_fetch_assoc($result)) {
                                // Sanitize output to prevent XSS
                                $name = htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8');
                                $username = htmlspecialchars($row["username"], ENT_QUOTES, 'UTF-8');
                                $head = intval($row["head"]);
                                $vnd = number_format(floatval($row["vnd"]));
                                $ip_address = htmlspecialchars($row["ip_address"], ENT_QUOTES, 'UTF-8');
                                $create_time = htmlspecialchars($row["create_time"], ENT_QUOTES, 'UTF-8');
                                $account_id = intval($row["account_id"]);
                                $user_id = intval($row["id"]);
                                $ban_status = intval($row["ban"]);
                                $active_status = intval($row["active"]);
                                ?>
                                <tr class="search-items">
                                    <td>
                                        <div class="d-flex align-items-center">
                                            <div class="w-30px h-30px">
                                                <img src="/images/avatar/<?php echo $head; ?>.png" alt="Avatar"
                                                    class="ms-100 mh-100" onerror="this.src='/images/avatar/default.png'">
                                            </div>
                                            <div class="ms-3 flex-grow-1">
                                                <div class="fw-600 text-body">Tên: <?php echo $name; ?></div>
                                                <div class="fs-13px">TK: <?php echo $username; ?></div>
                                            </div>
                                        </div>
                                    </td>

                                    <td>
                                        <span class="usr-email-addr"><?php echo $vnd; ?>đ</span>
                                    </td>
                                    <td>
                                        <span class="usr-location">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" class="form-check-input baner-check"
                                                data-id="<?php echo $account_id; ?>"
                                                <?php echo ($ban_status == 1) ? 'checked' : ''; ?>>
                                        </div>
                                        </span>
                                    </td>
                                    <td>
                                        <div class="form-check form-switch">
                                            <input type="checkbox" class="form-check-input hide-checkbox"
                                                data-id="<?php echo $account_id; ?>"
                                                <?php echo ($active_status == 1) ? 'checked' : ''; ?>>
                                        </div>
                                    </td>
                                    <td>
                                        <span class="usr-ph-no"><?php echo $ip_address; ?></span>
                                    </td>
                                    <td>
                                        <span class="usr-ph-no"><?php echo $create_time; ?></span>
                                    </td>
                                    <td>
                                        <div class="action-btn">
                                            <a href="javascript:void(0)" 
                                               onclick="del_(<?php echo $account_id; ?>);" 
                                               class="btn btn-sm btn-danger delete ms-2"
                                               title="Delete account">
                                                <i class="fa fa-trash-alt fs-5"></i>
                                            </a>
                                        </div>
                                    </td>
                                </tr>
                                <?php }
                        } else { ?>
                                <tr class="text-center py-3">
                                    <td colspan='7'>
                                        <img src="https://cdn-icons-png.flaticon.com/128/7466/7466139.png" 
                                             width="50" class="img-fluid" alt="No data">
                                        <p class="pt-3"><b>Không có dữ liệu</b></p>
                                    </td>
                                </tr>
                                <?php } 
                                
                                // Close prepared statement
                                mysqli_stmt_close($stmt);
                                ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex align-items-center justify-content-end py-3">
                        <?php
                          if ($tong > $kmess) {
                             echo '<center>' . $CVH->phantrang('users-manager?', $start, $tong, $kmess) . '</center>';
                         }
                    ?>
                    </div>
                    <script>
                    // Logout all users in system
                    function logoutAllSystem(){
                        Swal.fire({
                            title: 'Xác nhận',
                            text: 'Đăng xuất toàn bộ phiên của TẤT CẢ tài khoản?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Đồng ý',
                            cancelButtonText: 'Hủy'
                        }).then((r)=>{
                            if(r.isConfirmed){
                                $.post('/ajax/admin/user/logout_all.php', { 
                                    all: '1', 
                                    csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' 
                                })
                                 .done(function(res){ 
                                     try{ 
                                         var d = JSON.parse(res);
                                         if(d.status === true){
                                             Swal.fire('Thành công', 'Đã đăng xuất tất cả phiên!', 'success');
                                         } else {
                                             Swal.fire('Lỗi', d.message || 'Không thể xử lý', 'error');
                                         }
                                     } catch(e){
                                         Swal.fire('Thành công', 'Đã đăng xuất tất cả phiên!', 'success');
                                     }
                                 })
                                 .fail(function(){ 
                                     Swal.fire('Lỗi', 'Không thể kết nối đến máy chủ', 'error'); 
                                 });
                            }
                        });
                    }

                    // Logout specific user
                    function logoutUser(id, username){
                        Swal.fire({
                            title: 'Xác nhận',
                            text: 'Đăng xuất toàn bộ phiên của '+username+' (#'+id+')?',
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Đồng ý',
                            cancelButtonText: 'Hủy'
                        }).then((r)=>{
                            if(r.isConfirmed){
                                $.post('/ajax/admin/user/logout_all.php', { 
                                    user_id: id, 
                                    csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' 
                                })
                                 .done(function(res){ 
                                     try{ 
                                         var d = JSON.parse(res);
                                         if(d.status === true){
                                             Swal.fire('Thành công', 'Đã đăng xuất '+username, 'success');
                                         } else {
                                             Swal.fire('Lỗi', d.message || 'Không thể xử lý', 'error');
                                         }
                                     } catch(e){
                                         Swal.fire('Thành công', 'Đã đăng xuất '+username, 'success');
                                     }
                                 })
                                 .fail(function(){ 
                                     Swal.fire('Lỗi', 'Không thể kết nối đến máy chủ', 'error'); 
                                 });
                            }
                        });
                    }

                    // Toggle active status
                    $(document).ready(function() {
                        $('.hide-checkbox').change(function() {
                            var status = $(this).is(':checked') ? 1 : 0;
                            var id = $(this).data('id');
                            var checkbox = $(this);

                            $.ajax({
                                url: '/ajax/admin/user/active.php',
                                type: 'POST',
                                data: {
                                    status: status,
                                    id: id
                                },
                                success: function(response) {
                                    console.log('Active status updated:', response);
                                },
                                error: function(xhr, status, error) {
                                    console.error('Error updating active status:', error);
                                    // Revert checkbox on error
                                    checkbox.prop('checked', !checkbox.is(':checked'));
                                    Swal.fire('Lỗi', 'Không thể cập nhật trạng thái', 'error');
                                }
                            });
                        });
                    });

                    // Toggle ban status
                    $(document).ready(function() {
                        $('.baner-check').change(function() {
                            var status = $(this).is(':checked') ? 1 : 0;
                            var id = $(this).data('id');
                            var checkbox = $(this);

                            $.ajax({
                                url: '/ajax/admin/user/baner.php',
                                type: 'POST',
                                data: {
                                    status: status,
                                    id: id
                                },
                                success: function(response) {
                                    console.log('Ban status updated:', response);
                                },
                                error: function(xhr, status, error) {
                                    console.error('Error updating ban status:', error);
                                    // Revert checkbox on error
                                    checkbox.prop('checked', !checkbox.is(':checked'));
                                    Swal.fire('Lỗi', 'Không thể cập nhật trạng thái khóa', 'error');
                                }
                            });
                        });
                    });

                    // Delete user account
                    function del_(id) {
                        Swal.fire({
                            title: 'Thông Báo',
                            text: 'Bạn có muốn xóa tài khoản và nhân vật của #' + id + ' không!',
                            icon: 'warning',
                            showDenyButton: true,
                            confirmButtonText: 'Đồng Ý',
                            denyButtonText: 'Đóng',
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $.ajax({
                                    type: 'POST',
                                    url: '/ajax/admin/user/delete.php',
                                    data: {
                                        type: 'Del_Mem',
                                        id: id
                                    },
                                    success: function(response) {
                                        try {
                                            var data = JSON.parse(response);
                                            if (data.status === true) {
                                                Swal.fire('Thông báo', data.message, 'success').then(() => {
                                                    window.location.reload();
                                                });
                                            } else {
                                                Swal.fire('Thông báo', data.message || 'Có lỗi xảy ra vui lòng thử lại!', 'error');
                                            }
                                        } catch(e) {
                                            Swal.fire('Thông báo', 'Có lỗi xảy ra khi xử lý phản hồi!', 'error');
                                        }
                                    },
                                    error: function() {
                                        Swal.fire('Thông Báo', 'Có lỗi xảy ra vui lòng thử lại sau!', 'error');
                                    }
                                });
                            }
                        });
                    }
                    </script>
                </div>
            </div>
        </div>
    </div>
</div>