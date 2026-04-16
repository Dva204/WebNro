<?php
// Security check and session start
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

// Get database connection
$db = $CVH->connect_db();

// Get download link settings using prepared statement
$download_links_query = "SELECT * FROM settings WHERE key_name IN ('ios_download_url', 'android_download_url', 'window_download_url') ORDER BY id ASC";
$download_links_result = mysqli_query($db, $download_links_query);

// Helper function to get platform info
function getPlatformInfo($key_name) {
    $info = [
        'icon' => 'fa fa-download',
        'label' => 'Unknown',
        'color' => 'secondary'
    ];
    
    switch ($key_name) {
        case 'ios_download_url':
            $info['icon'] = 'fab fa-apple';
            $info['label'] = 'iOS App Store';
            $info['color'] = 'dark';
            break;
        case 'android_download_url':
            $info['icon'] = 'fab fa-google-play';
            $info['label'] = 'Google Play';
            $info['color'] = 'success';
            break;
        case 'window_download_url':
            $info['icon'] = 'fab fa-windows';
            $info['label'] = 'Windows PC';
            $info['color'] = 'primary';
            break;
    }
    
    return $info;
}
?>

<div id="content" class="app-content">
    <div class="row">
        <div class="col-xl-12 mb-3">
            <div class="card h-100">
                <div class="card card-body">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <div class="fw-semibold">
                            <i class="fa fa-download me-2"></i>Quản lý Link Download
                        </div>
                        <div>
                            <button class="btn btn-sm btn-primary" onclick="showAddModal()">
                                <i class="fa fa-plus me-1"></i>Thêm Link Mới
                            </button>
                        </div>
                    </div>
                </div>
                
                <div class="card card-body">
                    <div class="table-responsive">
                        <table class="table search-table align-middle text-nowrap">
                            <thead class="header-item">
                                <tr>
                                    <th width="5%">ID</th>
                                    <th width="20%">Loại</th>
                                    <th width="35%">Link Download</th>
                                    <th width="25%">Mô tả</th>
                                    <th width="15%">Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="downloadLinksTable">
                                <?php
                                if (mysqli_num_rows($download_links_result) > 0) {
                                    while ($row = mysqli_fetch_assoc($download_links_result)) {
                                        $id = intval($row['id']);
                                        $key_name = htmlspecialchars($row['key_name'], ENT_QUOTES, 'UTF-8');
                                        $value = htmlspecialchars($row['value'], ENT_QUOTES, 'UTF-8');
                                        $description = htmlspecialchars($row['description'], ENT_QUOTES, 'UTF-8');
                                        
                                        // Determine platform icon and label
                                        $platform_info = getPlatformInfo($key_name);
                                        ?>
                                        <tr id="row-<?php echo $id; ?>">
                                            <td><?php echo $id; ?></td>
                                            <td>
                                                <span class="badge bg-<?php echo $platform_info['color']; ?> fs-6">
                                                    <i class="<?php echo $platform_info['icon']; ?> me-1"></i>
                                                    <?php echo $platform_info['label']; ?>
                                                </span>
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center">
                                                    <input type="text" class="form-control form-control-sm" 
                                                           id="url-<?php echo $id; ?>" 
                                                           value="<?php echo $value; ?>" 
                                                           readonly>
                                                    <button class="btn btn-sm btn-outline-secondary ms-2" 
                                                            onclick="copyToClipboard('<?php echo $id; ?>')" 
                                                            title="Copy link">
                                                        <i class="fa fa-copy"></i>
                                                    </button>
                                                </div>
                                            </td>
                                            <td><?php echo $description; ?></td>
                                            <td>
                                                <div class="btn-group" role="group">
                                                    <button class="btn btn-sm btn-warning" 
                                                            onclick="editLink(<?php echo $id; ?>, '<?php echo addslashes($key_name); ?>', '<?php echo addslashes($value); ?>', '<?php echo addslashes($description); ?>')"
                                                            title="Chỉnh sửa">
                                                        <i class="fa fa-edit"></i>
                                                    </button>
                                                    <a href="<?php echo $value; ?>" 
                                                       target="_blank" 
                                                       class="btn btn-sm btn-info"
                                                       title="Kiểm tra link">
                                                        <i class="fa fa-external-link-alt"></i>
                                                    </a>
                                                    <button class="btn btn-sm btn-danger" 
                                                            onclick="deleteLink(<?php echo $id; ?>, '<?php echo $platform_info['label']; ?>')"
                                                            title="Xóa">
                                                        <i class="fa fa-trash-alt"></i>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                        <?php
                                    }
                                } else {
                                    ?>
                                    <tr>
                                        <td colspan="5" class="text-center py-4">
                                            <img src="https://cdn-icons-png.flaticon.com/128/7466/7466139.png" 
                                                 width="50" class="img-fluid" alt="No data">
                                            <p class="pt-3 mb-0"><b>Chưa có link download nào</b></p>
                                        </td>
                                    </tr>
                                    <?php
                                }
                                ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Add/Edit Modal -->
<div class="modal fade" id="linkModal" tabindex="-1">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="modalTitle">Thêm Link Download</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body">
                <form id="linkForm">
                    <input type="hidden" id="linkId" name="id">
                    <input type="hidden" id="formAction" name="action" value="add">
                    
                    <div class="mb-3">
                        <label for="platformType" class="form-label">Loại Platform <span class="text-danger">*</span></label>
                        <select class="form-select" id="platformType" name="key_name" required>
                            <option value="">-- Chọn platform --</option>
                            <option value="ios_download_url">iOS App Store</option>
                            <option value="android_download_url">Android (Google Play)</option>
                            <option value="window_download_url">Windows (PC)</option>
                        </select>
                    </div>
                    
                    <div class="mb-3">
                        <label for="downloadUrl" class="form-label">Link Download <span class="text-danger">*</span></label>
                        <input type="url" class="form-control" id="downloadUrl" name="value" 
                               placeholder="https://example.com/download" required>
                        <div class="form-text">Nhập URL đầy đủ bắt đầu với http:// hoặc https://</div>
                    </div>
                    
                    <div class="mb-3">
                        <label for="description" class="form-label">Mô tả</label>
                        <textarea class="form-control" id="description" name="description" 
                                  rows="2" placeholder="Mô tả về link download này"></textarea>
                    </div>
                </form>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="saveLink()">
                    <i class="fa fa-save me-1"></i>Lưu
                </button>
            </div>
        </div>
    </div>
</div>

<script>
let linkModal;

$(document).ready(function() {
    // Initialize Bootstrap modal
    linkModal = new bootstrap.Modal(document.getElementById('linkModal'));
});

// Show add modal
function showAddModal() {
    $('#modalTitle').text('Thêm Link Download');
    $('#linkForm')[0].reset();
    $('#linkId').val('');
    $('#formAction').val('add');
    
    // Reset platform type field for add mode
    $('#platformType option').prop('disabled', false);
    $('#platformType').css('pointer-events', 'auto');
    $('#platformType').css('background-color', '');
    
    linkModal.show();
}

// Edit link
function editLink(id, keyName, value, description) {
    $('#modalTitle').text('Chỉnh sửa Link Download');
    $('#linkId').val(id);
    $('#formAction').val('edit');
    
    // Set the platform type and make it readonly (not disabled, so it submits)
    $('#platformType').val(keyName);
    
    // For edit mode, show the platform but make it clear it can't be changed
    $('#platformType option').prop('disabled', false); // Reset all options
    $('#platformType option').not(':selected').prop('disabled', true); // Disable non-selected
    $('#platformType').css('pointer-events', 'none'); // Prevent dropdown opening
    $('#platformType').css('background-color', '#e9ecef'); // Gray background
    
    $('#downloadUrl').val(value);
    $('#description').val(description);
    linkModal.show();
}

// Save link (add or edit)
function saveLink() {
    const form = $('#linkForm');
    const formData = form.serialize();
    
    // Validate form
    if (!form[0].checkValidity()) {
        form[0].reportValidity();
        return;
    }
    
    const action = $('#formAction').val();
    const url = action === 'add' ? '/ajax/admin/download/add_download_link.php' : '/ajax/admin/download/update_download_link.php';
    
    $.ajax({
        url: url,
        type: 'POST',
        data: formData,
        success: function(response) {
            
            try {
                // If response is already an object, use it directly
                const data = typeof response === 'object' ? response : JSON.parse(response);                
                if (data.status === true) {
                    Swal.fire({
                        icon: 'success',
                        title: 'Thành công',
                        text: data.message,
                        timer: 1500
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi',
                        text: data.message
                    });
                }
            } catch (e) {
                console.error('Parse error:', e);
                console.error('Response was:', response);
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi',
                    text: 'Có lỗi xảy ra khi xử lý phản hồi: ' + e.message
                });
            }
        },
        error: function(xhr, status, error) {
            console.error('AJAX error:', status, error);
            console.error('Response:', xhr.responseText);
            Swal.fire({
                icon: 'error',
                title: 'Lỗi',
                text: 'Không thể kết nối đến máy chủ: ' + error
            });
        }
    });
}

// Delete link
function deleteLink(id, platformName) {
    Swal.fire({
        title: 'Thông Báo',
        text: 'Bạn có muốn xóa link download ' + platformName + ' không?',
        icon: 'warning',
        showDenyButton: true,
        confirmButtonText: 'Đồng Ý',
        denyButtonText: 'Đóng',
    }).then((result) => {
        if (result.isConfirmed) {
            $.ajax({
                type: 'POST',
                url: '/ajax/admin/download/delete_download_link.php',
                data: {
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

// Copy to clipboard
function copyToClipboard(id) {
    const input = document.getElementById('url-' + id);
    input.select();
    input.setSelectionRange(0, 99999); // For mobile devices
    
    try {
        document.execCommand('copy');
        Swal.fire({
            icon: 'success',
            title: 'Đã copy!',
            text: 'Link đã được copy vào clipboard',
            timer: 1000,
            showConfirmButton: false
        });
    } catch (err) {
        Swal.fire({
            icon: 'error',
            title: 'Lỗi',
            text: 'Không thể copy link'
        });
    }
}
</script>