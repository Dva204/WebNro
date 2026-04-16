<?php
if (empty($_SERVER['HTTP_REFERER'])) {
    header('HTTP/1.0 403 Forbidden');
    echo "Forbidden: You don't have permission to access this resource.";
    exit();
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

// Define all settings that can be updated based on your database structure
$settingsToUpdate = [
    'site_name',
    'site_description',
    'site_keywords',
    'facebook_url',
    'facebook_group_url',
    'ios_download_url',
    'android_download_url',
    'window_download_url',
    'payment_url',
    'thesieure_partner_id',
    'thesieure_partner_key',
    'recharge_bonus_percent',
    'thesieure_api_url',
    'payos_client_id',
    'payos_api_key',
    'payos_checksum_key',
    'payos_return_url',
    'payos_cancel_url',
    'open_withdrawal_request',
    'bonus_withdrawal'
];

$table = "settings";
$success = true;
$updatedCount = 0;

// Update each setting
foreach ($settingsToUpdate as $key) {
    if (isset($_POST[$key])) {
        $value = $_POST[$key];
        
        // Check if the key exists in the database
        $existing = $CVH->get_row("SELECT * FROM $table WHERE key_name = '$key'");
        
        if ($existing) {
            // Update existing setting
            $data = [
                'value' => $value,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            $where = "key_name = '$key'";
            
            if ($CVH->update($table, $data, $where)) {
                $updatedCount++;
            } else {
                $success = false;
            }
        } else {
            // Insert new setting if it doesn't exist
            // Get appropriate description based on key
            $descriptions = [
                'site_name' => 'Tên website',
                'site_description' => 'Mô tả website',
                'site_keywords' => 'Từ khóa SEO',
                'facebook_url' => 'Link Facebook fanpage',
                'facebook_group_url' => 'Link Facebook group',
                'ios_download_url' => 'Link tải iOS',
                'android_download_url' => 'Link tải Android',
                'window_download_url' => 'Link tải Window',
                'payment_url' => 'Link nạp tiền',
                'thesieure_partner_id' => 'partner_id',
                'thesieure_partner_key' => 'partner_key',
                'recharge_bonus_percent' => '% nạp',
                'thesieure_api_url' => 'url api thesieure',
                'payos_client_id' => 'PayOS Client ID',
                'payos_api_key' => 'PayOS API Key',
                'payos_checksum_key' => 'PayOS Checksum Key for sign',
                'payos_return_url' => 'PayOS return URL after payment',
                'payos_cancel_url' => 'PayOS cancel URL',
                'open_withdrawal_request' => 'Mở, đóng chức năng rút tiền',
                'bonus_withdrawal' => '% Bonus rút tiền'
            ];
            
            $data = [
                'key_name' => $key,
                'value' => $value,
                'description' => isset($descriptions[$key]) ? $descriptions[$key] : '',
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            if ($CVH->insert($table, $data)) {
                $updatedCount++;
            } else {
                $success = false;
            }
        }
    }
}

if ($success && $updatedCount > 0) {
    echo json_encode([
        'status' => 'success',
        'success' => true,
        'message' => "Cập nhật thành công $updatedCount cài đặt!"
    ]);
} else if ($updatedCount == 0) {
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => "Không có dữ liệu nào được cập nhật!"
    ]);
} else {
    echo json_encode([
        'status' => 'error',
        'success' => false,
        'message' => "Có lỗi xảy ra khi cập nhật dữ liệu!"
    ]);
}
?>