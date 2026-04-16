<?php
// Security check - ensure this file is accessed via proper HTTP referer
if (empty($_SERVER['HTTP_REFERER'])) {
    header('HTTP/1.0 403 Forbidden');
    echo "Forbidden: You don't have permission to access this resource.";
    exit();
}

// Start session if not already started
if (!isset($_SESSION)) {
    session_start();
}

require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

// Admin access check
if (!isset($user['is_admin']) || !$user['is_admin']) {
    http_response_code(403);
    echo '<tr class="text-center py-3">
            <td colspan="7">
                <p class="text-danger"><b>Access denied. Admin privileges required.</b></p>
            </td>
          </tr>';
    exit;
}

// Check if request method is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo '<tr class="text-center py-3">
            <td colspan="7">
                <p class="text-danger"><b>Method not allowed.</b></p>
            </td>
          </tr>';
    exit;
}

// Initialize output
$output = '';

// Check if query is set
if (isset($_POST['query'])) {
    try {
        // Get database connection
        $db = $CVH->connect_db();
        
        if (!$db) {
            throw new Exception('Database connection failed');
        }
        
        // Sanitize input - trim whitespace
        $search = trim($_POST['query']);
        
        // Prepare the base query with proper JOIN
        if (empty($search)) {
            // Empty search - return all users with pagination consideration
            $query = "SELECT player.*, account.* 
                      FROM player 
                      INNER JOIN account ON player.account_id = account.id
                      ORDER BY account.id DESC 
                      LIMIT 100"; // Add reasonable limit for performance
            
            $stmt = mysqli_prepare($db, $query);
            
            if (!$stmt) {
                throw new Exception('Failed to prepare statement');
            }
            
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
        } else {
            // Search query - use prepared statements to prevent SQL injection
            $search_param = "%{$search}%";
            
            $query = "SELECT player.*, account.* 
                      FROM player 
                      INNER JOIN account ON player.account_id = account.id
                      WHERE player.name LIKE ? 
                         OR account.vnd LIKE ? 
                         OR account.username LIKE ? 
                         OR account.id LIKE ? 
                         OR account.ip_address LIKE ?
                      ORDER BY account.id DESC 
                      LIMIT 100"; // Add reasonable limit
            
            $stmt = mysqli_prepare($db, $query);
            
            if (!$stmt) {
                throw new Exception('Failed to prepare statement');
            }
            
            mysqli_stmt_bind_param($stmt, "sssss", $search_param, $search_param, $search_param, $search_param, $search_param);
            mysqli_stmt_execute($stmt);
            $result = mysqli_stmt_get_result($stmt);
        }
        
        // Check if results exist
        if (mysqli_num_rows($result) > 0) {
            while ($row = mysqli_fetch_array($result)) {
                // Sanitize output to prevent XSS attacks
                $name = htmlspecialchars($row["name"], ENT_QUOTES, 'UTF-8');
                $username = htmlspecialchars($row["username"], ENT_QUOTES, 'UTF-8');
                $head = intval($row["head"]); // Ensure numeric value for image
                $vnd = number_format(floatval($row["vnd"]));
                $ip_address = htmlspecialchars($row["ip_address"], ENT_QUOTES, 'UTF-8');
                $create_time = htmlspecialchars($row["create_time"], ENT_QUOTES, 'UTF-8');
                $account_id = intval($row["account_id"]);
                $ban_status = intval($row["ban"]);
                $active_status = intval($row["active"]);
                
                // Build output HTML
                $output .= '<tr class="search-items">
                                <td>
                                    <div class="d-flex align-items-center">
                                        <div class="w-30px h-30px">
                                            <img src="/images/avatar/' . $head . '.png" alt="Avatar"
                                                class="ms-100 mh-100" onerror="this.src=\'/images/avatar/default.png\'">
                                        </div>
                                        <div class="ms-3 flex-grow-1">
                                            <div class="fw-600 text-body">Tên: ' . $name . '</div>
                                            <div class="fs-13px">TK: ' . $username . '</div>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <span class="usr-email-addr">' . $vnd . 'đ</span>
                                </td>
                                <td>
                                    <span class="usr-location">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" class="form-check-input baner-check"
                                                data-id="' . $account_id . '"
                                                ' . ($ban_status == 1 ? 'checked' : '') . '>
                                        </div>
                                    </span>
                                </td>
                                <td>
                                    <span class="usr-ph-no">
                                        <div class="form-check form-switch">
                                            <input type="checkbox" class="form-check-input hide-checkbox"
                                                data-id="' . $account_id . '"
                                                ' . ($active_status == 1 ? 'checked' : '') . '>
                                        </div>
                                    </span>
                                </td>
                                <td>
                                    <span class="usr-ph-no">' . $ip_address . '</span>
                                </td>
                                <td>
                                    <span class="usr-ph-no">' . $create_time . '</span>
                                </td>
                                <td>
                                    <div class="action-btn">
                                        <a href="javascript:void(0)" onclick="del_(' . $account_id . ');" class="btn btn-sm btn-danger delete ms-2">
                                            <i class="fa fa-trash-alt fs-5"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>';
            }
        } else {
            // No results found
            $output .= '<tr class="text-center py-3">
                            <td colspan="7">
                                <img src="https://cdn-icons-png.flaticon.com/128/7466/7466139.png"
                                    width="50" class="img-fluid" alt="No data">
                                <p class="pt-3"><b>Không có dữ liệu</b></p>
                            </td>
                        </tr>';
        }
        
        // Close statement
        if (isset($stmt)) {
            mysqli_stmt_close($stmt);
        }
        
        // Output the result
        echo $output;
        
    } catch (Exception $e) {
        // Log error (you should implement proper logging)
        error_log('Search.php error: ' . $e->getMessage());
        
        echo '<tr class="text-center py-3">
                <td colspan="7">
                    <p class="text-danger"><b>Có lỗi xảy ra khi tìm kiếm. Vui lòng thử lại!</b></p>
                </td>
              </tr>';
    }
} else {
    // No query parameter
    echo '<tr class="text-center py-3">
            <td colspan="7">
                <p class="text-warning"><b>Vui lòng nhập từ khóa tìm kiếm.</b></p>
            </td>
          </tr>';
}
?>