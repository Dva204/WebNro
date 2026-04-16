<?php
require_once $_SERVER['DOCUMENT_ROOT'].'/includes/autoload.php';

// Kiểm tra quyền
if(!$user['is_admin'] || !$user['is_super_admin']){
    die('Không có quyền xuất dữ liệu');
}

$conn = $CVH->connect_db();

// Get parameters
$format = isset($_GET['format']) ? trim($_GET['format']) : 'excel';
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$date_range = isset($_GET['date_range']) ? trim($_GET['date_range']) : '';
$start_date = isset($_GET['start_date']) ? trim($_GET['start_date']) : '';
$end_date = isset($_GET['end_date']) ? trim($_GET['end_date']) : '';

// Build WHERE clause
$where = [];
$params = [];
$types = '';

// Search filter
if(!empty($search)) {
    $where[] = "(player_1 LIKE ? OR player_2 LIKE ?)";
    $search_param = "%$search%";
    $params[] = $search_param;
    $params[] = $search_param;
    $types .= 'ss';
}

// Date range filter
if(!empty($date_range)) {
    switch($date_range) {
        case 'today':
            $where[] = "DATE(time_tran) = CURDATE()";
            break;
        case 'yesterday':
            $where[] = "DATE(time_tran) = DATE_SUB(CURDATE(), INTERVAL 1 DAY)";
            break;
        case 'week':
            $where[] = "time_tran >= DATE_SUB(NOW(), INTERVAL 7 DAY)";
            break;
        case 'month':
            $where[] = "time_tran >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            break;
        case 'custom':
            if(!empty($start_date) && !empty($end_date)) {
                $where[] = "DATE(time_tran) BETWEEN ? AND ?";
                $params[] = $start_date;
                $params[] = $end_date;
                $types .= 'ss';
            }
            break;
    }
}

$where_sql = !empty($where) ? 'WHERE ' . implode(' AND ', $where) : '';

// Get transactions (limit to 1000 for export)
$sql = "SELECT * FROM history_transaction $where_sql ORDER BY time_tran DESC LIMIT 1000";

if(!empty($params)) {
    $stmt = mysqli_prepare($conn, $sql);
    if($types) {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
} else {
    $result = mysqli_query($conn, $sql);
}

$data = [];
while($row = mysqli_fetch_assoc($result)) {
    $data[] = $row;
}

mysqli_close($conn);

// Export based on format
if($format === 'excel') {
    exportToExcel($data);
} else if($format === 'pdf') {
    exportToPDF($data);
} else {
    die('Định dạng không hợp lệ');
}

function exportToExcel($data) {
    header('Content-Type: application/vnd.ms-excel; charset=utf-8');
    header('Content-Disposition: attachment; filename="transaction_history_' . date('Y-m-d_H-i-s') . '.xls"');
    header('Pragma: no-cache');
    header('Expires: 0');
    
    echo "\xEF\xBB\xBF"; // UTF-8 BOM
    
    echo '<html xmlns:x="urn:schemas-microsoft-com:office:excel">';
    echo '<head>';
    echo '<meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
    echo '<xml>';
    echo '<x:ExcelWorkbook>';
    echo '<x:ExcelWorksheets>';
    echo '<x:ExcelWorksheet>';
    echo '<x:Name>Lịch sử giao dịch</x:Name>';
    echo '<x:WorksheetOptions>';
    echo '<x:Print>';
    echo '<x:ValidPrinterInfo/>';
    echo '</x:Print>';
    echo '</x:WorksheetOptions>';
    echo '</x:ExcelWorksheet>';
    echo '</x:ExcelWorksheets>';
    echo '</x:ExcelWorkbook>';
    echo '</xml>';
    echo '</head>';
    echo '<body>';
    
    echo '<table border="1">';
    echo '<thead>';
    echo '<tr style="background-color: #4472C4; color: white; font-weight: bold;">';
    echo '<th>STT</th>';
    echo '<th>Người chơi 1</th>';
    echo '<th>Người chơi 2</th>';
    echo '<th>Item của người 1</th>';
    echo '<th>Item của người 2</th>';
    echo '<th>Túi 1 trước GD</th>';
    echo '<th>Túi 2 trước GD</th>';
    echo '<th>Túi 1 sau GD</th>';
    echo '<th>Túi 2 sau GD</th>';
    echo '<th>Thời gian</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    $stt = 1;
    foreach($data as $row) {
        echo '<tr>';
        echo '<td>' . $stt++ . '</td>';
        echo '<td>' . htmlspecialchars($row['player_1']) . '</td>';
        echo '<td>' . htmlspecialchars($row['player_2']) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars($row['item_player_1'])) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars($row['item_player_2'])) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars($row['bag_1_before_tran'])) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars($row['bag_2_before_tran'])) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars($row['bag_1_after_tran'])) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars($row['bag_2_after_tran'])) . '</td>';
        echo '<td>' . date('d/m/Y H:i:s', strtotime($row['time_tran'])) . '</td>';
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    echo '</body>';
    echo '</html>';
}

function exportToPDF($data) {
    // Simple HTML to PDF conversion
    header('Content-Type: text/html; charset=utf-8');
    
    echo '<!DOCTYPE html>';
    echo '<html>';
    echo '<head>';
    echo '<meta charset="UTF-8">';
    echo '<title>Lịch sử giao dịch</title>';
    echo '<style>';
    echo 'body { font-family: "DejaVu Sans", Arial, sans-serif; font-size: 12px; }';
    echo 'table { width: 100%; border-collapse: collapse; margin-top: 20px; }';
    echo 'th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }';
    echo 'th { background-color: #4472C4; color: white; font-weight: bold; }';
    echo 'tr:nth-child(even) { background-color: #f2f2f2; }';
    echo 'h1 { text-align: center; color: #333; }';
    echo '.header { text-align: center; margin-bottom: 20px; }';
    echo '.footer { text-align: center; margin-top: 20px; font-size: 10px; color: #666; }';
    echo '@media print { body { -webkit-print-color-adjust: exact; } }';
    echo '</style>';
    echo '</head>';
    echo '<body>';
    
    echo '<div class="header">';
    echo '<h1>LỊCH SỬ GIAO DỊCH</h1>';
    echo '<p>Ngày xuất: ' . date('d/m/Y H:i:s') . '</p>';
    echo '</div>';
    
    echo '<table>';
    echo '<thead>';
    echo '<tr>';
    echo '<th>STT</th>';
    echo '<th>Người chơi 1</th>';
    echo '<th>Người chơi 2</th>';
    echo '<th>Item của người 1</th>';
    echo '<th>Item của người 2</th>';
    echo '<th>Thời gian</th>';
    echo '</tr>';
    echo '</thead>';
    echo '<tbody>';
    
    $stt = 1;
    foreach($data as $row) {
        echo '<tr>';
        echo '<td>' . $stt++ . '</td>';
        echo '<td>' . htmlspecialchars($row['player_1']) . '</td>';
        echo '<td>' . htmlspecialchars($row['player_2']) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars(substr($row['item_player_1'], 0, 100))) . '</td>';
        echo '<td>' . nl2br(htmlspecialchars(substr($row['item_player_2'], 0, 100))) . '</td>';
        echo '<td>' . date('d/m/Y H:i:s', strtotime($row['time_tran'])) . '</td>';
        echo '</tr>';
    }
    
    echo '</tbody>';
    echo '</table>';
    
    echo '<div class="footer">';
    echo '<p>Tổng số giao dịch: ' . count($data) . '</p>';
    echo '<p>Hệ thống quản lý giao dịch</p>';
    echo '</div>';
    
    echo '<script>';
    echo 'window.onload = function() { window.print(); };';
    echo '</script>';
    
    echo '</body>';
    echo '</html>';
}
?>