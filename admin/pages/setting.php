<?php
// Fetch all settings from database and convert to associative array
$settingsData = $CVH->get_list("SELECT key_name, value FROM settings");
$setting = [];
foreach ($settingsData as $row) {
    $setting[$row['key_name']] = $row['value'];
}
?>

<div id="content" class="app-content">
    <div class="row">
        <div class="col-xl-12 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <h5>Chỉnh sửa thông tin website</h5>
                    <form class="form pt-3" includes="true" method="POST" action="/ajax/admin/setting/edit.php"
                        href="<?php echo getCurrentURL(); ?>">
                        
                        <div class="mb-3 row">
                            <label for="site_name" class="col-md-2 col-form-label">Tên Website</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['site_name']) ? $setting['site_name'] : ''; ?>"
                                    name="site_name" id="site_name">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="site_description" class="col-md-2 col-form-label">Mô tả Website</label>
                            <div class="col-md-10">
                                <textarea class="form-control" name="site_description" id="site_description"><?php echo isset($setting['site_description']) ? $setting['site_description'] : ''; ?></textarea>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="site_keywords" class="col-md-2 col-form-label">Từ khóa SEO</label>
                            <div class="col-md-10">
                                <textarea class="form-control" name="site_keywords" id="site_keywords"><?php echo isset($setting['site_keywords']) ? $setting['site_keywords'] : ''; ?></textarea>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="facebook_url" class="col-md-2 col-form-label">Link Facebook Fanpage</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['facebook_url']) ? $setting['facebook_url'] : ''; ?>"
                                    name="facebook_url" id="facebook_url">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="facebook_group_url" class="col-md-2 col-form-label">Link Facebook Group</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['facebook_group_url']) ? $setting['facebook_group_url'] : ''; ?>"
                                    name="facebook_group_url" id="facebook_group_url">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="ios_download_url" class="col-md-2 col-form-label">Link tải iOS</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['ios_download_url']) ? $setting['ios_download_url'] : ''; ?>"
                                    name="ios_download_url" id="ios_download_url" placeholder="#">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="android_download_url" class="col-md-2 col-form-label">Link tải Android</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['android_download_url']) ? $setting['android_download_url'] : ''; ?>"
                                    name="android_download_url" id="android_download_url" placeholder="#">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="window_download_url" class="col-md-2 col-form-label">Link tải Window</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['window_download_url']) ? $setting['window_download_url'] : ''; ?>"
                                    name="window_download_url" id="window_download_url" placeholder="#">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="payment_url" class="col-md-2 col-form-label">Link nạp tiền</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['payment_url']) ? $setting['payment_url'] : ''; ?>"
                                    name="payment_url" id="payment_url">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="thesieure_partner_id" class="col-md-2 col-form-label">TheSieuRe Partner ID</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['thesieure_partner_id']) ? $setting['thesieure_partner_id'] : ''; ?>"
                                    name="thesieure_partner_id" id="thesieure_partner_id">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="thesieure_partner_key" class="col-md-2 col-form-label">TheSieuRe Partner Key</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['thesieure_partner_key']) ? $setting['thesieure_partner_key'] : ''; ?>"
                                    name="thesieure_partner_key" id="thesieure_partner_key">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="recharge_bonus_percent" class="col-md-2 col-form-label">% nạp thưởng</label>
                            <div class="col-md-10">
                                <input class="form-control" type="number" value="<?php echo isset($setting['recharge_bonus_percent']) ? $setting['recharge_bonus_percent'] : '0'; ?>"
                                    name="recharge_bonus_percent" id="recharge_bonus_percent" min="0" max="100">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="thesieure_api_url" class="col-md-2 col-form-label">TheSieuRe API URL</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['thesieure_api_url']) ? $setting['thesieure_api_url'] : ''; ?>"
                                    name="thesieure_api_url" id="thesieure_api_url">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="payos_client_id" class="col-md-2 col-form-label">PayOS Client ID</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['payos_client_id']) ? $setting['payos_client_id'] : ''; ?>"
                                    name="payos_client_id" id="payos_client_id">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="payos_api_key" class="col-md-2 col-form-label">PayOS API Key</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['payos_api_key']) ? $setting['payos_api_key'] : ''; ?>"
                                    name="payos_api_key" id="payos_api_key">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="payos_checksum_key" class="col-md-2 col-form-label">PayOS Checksum Key</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['payos_checksum_key']) ? $setting['payos_checksum_key'] : ''; ?>"
                                    name="payos_checksum_key" id="payos_checksum_key">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="payos_return_url" class="col-md-2 col-form-label">PayOS Return URL</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['payos_return_url']) ? $setting['payos_return_url'] : ''; ?>"
                                    name="payos_return_url" id="payos_return_url">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="payos_cancel_url" class="col-md-2 col-form-label">PayOS Cancel URL</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" value="<?php echo isset($setting['payos_cancel_url']) ? $setting['payos_cancel_url'] : ''; ?>"
                                    name="payos_cancel_url" id="payos_cancel_url">
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="open_withdrawal_request" class="col-md-2 col-form-label">Mở rút tiền</label>
                            <div class="col-md-10">
                                <select class="form-select" name="open_withdrawal_request" id="open_withdrawal_request">
                                    <option value="0" <?php echo (isset($setting['open_withdrawal_request']) && $setting['open_withdrawal_request'] == '0') ? 'selected' : ''; ?>>Đóng</option>
                                    <option value="1" <?php echo (isset($setting['open_withdrawal_request']) && $setting['open_withdrawal_request'] == '1') ? 'selected' : ''; ?>>Mở</option>
                                </select>
                            </div>
                        </div>

                        <div class="mb-3 row">
                            <label for="bonus_withdrawal" class="col-md-2 col-form-label">% Bonus rút tiền</label>
                            <div class="col-md-10">
                                <input class="form-control" type="number" value="<?php echo isset($setting['bonus_withdrawal']) ? $setting['bonus_withdrawal'] : '0'; ?>"
                                    name="bonus_withdrawal" id="bonus_withdrawal" min="0" max="100">
                            </div>
                        </div>

                        <div class="mb-3 d-flex justify-content-end">
                            <button type="submit" class="btn btn-success">Lưu Lại</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
$(document).ready(function() {
    $('form[action="/ajax/admin/setting/edit.php"]').submit(function(e) {
        e.preventDefault();
        
        var form = $(this);
        var formData = new FormData(this);
        
        // Show loading
        Swal.fire({
            title: 'Đang xử lý...',
            text: 'Vui lòng đợi',
            allowOutsideClick: false,
            allowEscapeKey: false,
            didOpen: () => {
                Swal.showLoading();
            }
        });
        
        $.ajax({
            url: form.attr('action'),
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            success: function(response) {
                try {
                    var res = typeof response === 'string' ? JSON.parse(response) : response;
                    
                    if (res.status == 'success' || res.status == true || res.success == true) {
                        Swal.fire({
                            icon: 'success',
                            title: 'Thành công!',
                            text: res.message || res.msg || 'Cập nhật dữ liệu thành công!',
                            timer: 2000,
                            showConfirmButton: false
                        }).then(function() {
                            if (form.attr('href')) {
                                window.location.href = form.attr('href');
                            } else {
                                location.reload();
                            }
                        });
                    } else {
                        Swal.fire({
                            icon: 'error',
                            title: 'Lỗi!',
                            text: res.message || res.msg || 'Có lỗi xảy ra, vui lòng thử lại!',
                            confirmButtonText: 'Đóng'
                        });
                    }
                } catch (e) {
                    Swal.fire({
                        icon: 'error',
                        title: 'Lỗi!',
                        text: 'Có lỗi xảy ra khi xử lý dữ liệu!',
                        confirmButtonText: 'Đóng'
                    });
                }
            },
            error: function(xhr, status, error) {
                Swal.fire({
                    icon: 'error',
                    title: 'Lỗi!',
                    text: 'Không thể kết nối đến máy chủ. Vui lòng thử lại!',
                    confirmButtonText: 'Đóng'
                });
            }
        });
    });
});
</script>