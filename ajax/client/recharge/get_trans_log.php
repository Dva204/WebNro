<?php
/**
 * Get All Transaction Logs
 * Fetches all transaction logs from 'trans_log' table
 */

header('Content-Type: application/json; charset=UTF-8');
require_once '../../../includes/functions.php';
require_once '../../../includes/autoload.php';

// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Initialize response
$response = [
    'success' => false,
    'message' => '',
    'data' => [],
    'pagination' => []
];

try {
    // Check if user is logged in
    if (!is_logged_in()) {
        throw new Exception('Vui lòng đăng nhập để xem lịch sử.');
    }

    // Get logged in user
    $user = get_logged_in_user();
    if (!$user) {
        throw new Exception('Không thể xác thực người dùng.');
    }

    // Get pagination parameters
    $page = isset($_GET['page']) && $_GET['page'] > 0 ? intval($_GET['page']) : 1;
    $limit = isset($_GET['limit']) && $_GET['limit'] > 0 ? intval($_GET['limit']) : 10;
    $offset = ($page - 1) * $limit;

    // Get filter parameters
    $status = isset($_GET['status']) ? intval($_GET['status']) : null;
    $type = isset($_GET['type']) ? trim($_GET['type']) : null;
    $date_from = isset($_GET['date_from']) ? trim($_GET['date_from']) : null;
    $date_to = isset($_GET['date_to']) ? trim($_GET['date_to']) : null;

    // Get database connection
    global $pdo;

    // Build query with filters
    $where_conditions = ["account_id = ?"];
    $params = [$user['id']];

    if ($status !== null) {
        $where_conditions[] = "status = ?";
        $params[] = $status;
    }

    if ($type) {
        $where_conditions[] = "type LIKE ?";
        $params[] = '%' . $type . '%';
    }

    if ($date_from) {
        $where_conditions[] = "date >= ?";
        $params[] = $date_from . ' 00:00:00';
    }

    if ($date_to) {
        $where_conditions[] = "date <= ?";
        $params[] = $date_to . ' 23:59:59';
    }

    $where_clause = implode(' AND ', $where_conditions);

    // Get total count
    $stmt_count = $pdo->prepare("SELECT COUNT(*) as total FROM trans_log WHERE $where_clause");
    $stmt_count->execute($params);
    $total = $stmt_count->fetch()['total'];

    // Get data
    $params[] = $offset;
    $params[] = $limit;

    $stmt_data = $pdo->prepare("
        SELECT 
            id,
            account_id,
            name,
            amount,
            seri,
            pin,
            type,
            status,
            trans_id,
            date
        FROM trans_log 
        WHERE $where_clause 
        ORDER BY id DESC 
        LIMIT ?, ?
    ");
    $stmt_data->execute($params);
    $data = $stmt_data->fetchAll(PDO::FETCH_ASSOC);

    // Format data
    $formatted_data = [];
    foreach ($data as $row) {
        $status_text = '';
        $status_class = '';
        
        switch ($row['status']) {
            case 1:
                $status_text = 'Thành công';
                $status_class = 'success';
                break;
            case 0:
                $status_text = 'Đang xử lý';
                $status_class = 'processing';
                break;
            case -1:
                $status_text = 'Thất bại';
                $status_class = 'failed';
                break;
            default:
                $status_text = 'Không xác định';
                $status_class = 'unknown';
        }

        $formatted_data[] = [
            'id' => $row['id'],
            'account_id' => $row['account_id'],
            'name' => $row['name'],
            'amount' => $row['amount'],
            'amount_formatted' => number_format($row['amount']) . 'đ',
            'seri' => $row['seri'],
            'pin' => $row['pin'] ? substr($row['pin'], 0, 4) . '****' . substr($row['pin'], -4) : null, // Masked
            'type' => $row['type'],
            'status' => $row['status'],
            'status_text' => $status_text,
            'status_class' => $status_class,
            'trans_id' => $row['trans_id'],
            'date' => $row['date'],
            'date_formatted' => date('d/m/Y H:i', strtotime($row['date']))
        ];
    }

    // Calculate pagination
    $total_pages = ceil($total / $limit);

    // Success response
    $response['success'] = true;
    $response['message'] = 'Lấy dữ liệu thành công.';
    $response['data'] = $formatted_data;
    $response['pagination'] = [
        'current_page' => $page,
        'per_page' => $limit,
        'total_items' => $total,
        'total_pages' => $total_pages,
        'has_prev' => $page > 1,
        'has_next' => $page < $total_pages
    ];

} catch (Exception $e) {
    $response['success'] = false;
    $response['message'] = $e->getMessage();
}

// Return JSON response
echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;