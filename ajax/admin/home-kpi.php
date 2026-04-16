<?php
declare(strict_types=1);

header('Content-Type: application/json; charset=utf-8');

try {
    require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload_api.php';

    // Check login
    if (empty($_SESSION['user_id'])) {
        http_response_code(401);
        echo json_encode([
            'success' => false,
            'message' => 'Vui lòng đăng nhập'
        ], JSON_UNESCAPED_UNICODE);
        exit;
    }

    // Get range
    $range = $_GET['range'] ?? 'today';
    switch ($range) {
        case '7d':
            $start = date('Y-m-d 00:00:00', strtotime('-7 days'));
            break;
        case '30d':
            $start = date('Y-m-d 00:00:00', strtotime('-30 days'));
            break;
        default:
            $start = date('Y-m-d 00:00:00');
    }

    // KPI
    $data = [
        // Tổng tài khoản
        'total_accounts'   => (int) $CVH->count('account'),

        // Tổng nhân vật
        'total_players'    => (int) $CVH->count('player'),

        // Tài khoản active
        'active_accounts'  => (int) ($CVH->get_row(
            "SELECT COUNT(*) AS total FROM account WHERE active = 1"
        )['total'] ?? 0),

        // Tổng doanh thu
        'total_revenue'    => (int) ($CVH->get_row(
            "SELECT COALESCE(SUM(amount),0) AS total 
             FROM trans_log 
             WHERE status = 1"
        )['total'] ?? 0),

        // Doanh thu hôm nay / theo range
        // 👉 trans_log dùng cột `date`
        'today_revenue'    => (int) ($CVH->get_row(
            "SELECT COALESCE(SUM(amount),0) AS total 
             FROM trans_log 
             WHERE status = 1 
               AND `date` >= '{$start}'"
        )['total'] ?? 0),

        // Tài khoản đăng ký hôm nay / theo range
        // 👉 account dùng cột `create_time`
        'today_accounts'   => (int) ($CVH->get_row(
            "SELECT COUNT(*) AS total 
             FROM account 
             WHERE create_time >= '{$start}'"
        )['total'] ?? 0),
    ];

    echo json_encode([
        'success' => true,
        'data' => $data
    ], JSON_UNESCAPED_UNICODE);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'error'   => $e->getMessage(),
        'file'    => $e->getFile(),
        'line'    => $e->getLine()
    ], JSON_UNESCAPED_UNICODE);
}
