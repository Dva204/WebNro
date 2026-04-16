<?php
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";

if (empty($user['is_admin'])) {
    http_response_code(403);
    exit('Bạn không có quyền truy cập!');
}

$type   = $_POST['type'] ?? '';
$search = trim($_POST['search'] ?? '');

$unique_results = [];

function prioritySearch($table, $search, $CVH) {
    $db = $CVH->connect_db();
    $search_safe  = mysqli_real_escape_string($db, $search);
    $search_lower = strtolower($search_safe);

    $queries = [
        ["`id` = '$search_safe'", 1],
        ["`id` LIKE '$search_safe%'", 2],
        ["LOWER(`NAME`) = '$search_lower'", 3],
        ["LOWER(`NAME`) LIKE '$search_lower%'", 4],
        ["LOWER(`NAME`) LIKE '%$search_lower%'", 5],
        ["`id` LIKE '%$search_safe%'", 6],
    ];

    $results = [];
    foreach ($queries as [$cond, $priority]) {
        $sql = "SELECT *, $priority AS priority FROM `$table` WHERE $cond";
        $q = $CVH->query($sql);
        while ($row = mysqli_fetch_assoc($q)) {
            $results[$row['id']] = $row;
        }
    }

    usort($results, function ($a, $b) {
        return $a['priority'] <=> $b['priority'] ?: $a['id'] <=> $b['id'];
    });

    return array_slice($results, 0, 30);
}

if ($type === 'items') {
    if ($search !== '') {
        $unique_results = prioritySearch('item_template', $search, $CVH);
    } else {
        $q = $CVH->query("SELECT * FROM item_template ORDER BY id ASC LIMIT 30");
        while ($row = mysqli_fetch_assoc($q)) {
            $unique_results[] = $row;
        }
    }

    foreach ($unique_results as $row) {
        $name = htmlspecialchars($row['NAME'], ENT_QUOTES);
        $id   = (string)$row['id'];

        if ($search !== '') {
            $pattern = '/' . preg_quote($search, '/') . '/i';
            $name = preg_replace($pattern, '<mark>$0</mark>', $name);
            $id   = preg_replace($pattern, '<mark>$0</mark>', $id);
        }

        $nameJson = htmlspecialchars(json_encode($row['NAME']), ENT_QUOTES);
        $itemId = (int)$row['id'];

        echo '<tr>
            <td>'.$id.'</td>
            <td>'.$name.'</td>
            <td>
                <button class="btn btn-sm btn-success"
                    onclick="selectItem('.$itemId.', '.$nameJson.')">
                    Chọn
                </button>
            </td>
        </tr>';
    }

    if (empty($unique_results)) {
        echo '<tr><td colspan="3" class="text-center">Không tìm thấy vật phẩm</td></tr>';
    }

} elseif ($type === 'options') {
    if ($search !== '') {
        $unique_results = prioritySearch('item_option_template', $search, $CVH);
    } else {
        $q = $CVH->query("SELECT * FROM item_option_template ORDER BY id ASC LIMIT 30");
        while ($row = mysqli_fetch_assoc($q)) {
            $unique_results[] = $row;
        }
    }

    foreach ($unique_results as $row) {
        $name = htmlspecialchars($row['NAME'], ENT_QUOTES);
        $id   = (string)$row['id'];

        if ($search !== '') {
            $pattern = '/' . preg_quote($search, '/') . '/i';
            $name = preg_replace($pattern, '<mark>$0</mark>', $name);
            $id   = preg_replace($pattern, '<mark>$0</mark>', $id);
        }

        $nameJson = htmlspecialchars(json_encode($row['NAME']), ENT_QUOTES);
        $optionId = (int)$row['id'];

        echo '<tr>
            <td>'.$id.'</td>
            <td>'.$name.'</td>
            <td>
                <button class="btn btn-sm btn-success"
                    onclick="selectOption('.$optionId.', '.$nameJson.')">
                    Chọn
                </button>
            </td>
        </tr>';
    }

    if (empty($unique_results)) {
        echo '<tr><td colspan="3" class="text-center">Không tìm thấy option</td></tr>';
    }

} else {
    http_response_code(400);
    echo 'Loại tìm kiếm không hợp lệ';
}
