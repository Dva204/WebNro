<?php
if (ob_get_level()) ob_end_clean();
header('Content-Type: application/json; charset=utf-8');
error_reporting(E_ALL);
ini_set('display_errors', 0);
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

try {

    /* ===== QUYỀN ===== */
    if (!$user['is_admin'] || !$user['is_super_admin']) {
        echo json_encode(['status' => false, 'message' => 'Không có quyền']);
        exit;
    }

    /* ===== CSRF ===== */
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }

    /* ===== FIELDS ===== */
    $fields = [
        'TYPE', 'gender', 'NAME', 'description',
        'icon_id', 'part', 'is_up_to_up', 'power_require',
        'gold', 'gem', 'head', 'body', 'leg',
    ];

    $data = [];
    foreach ($fields as $f) {
        $data[$f] = isset($_POST[$f]) ? trim($_POST[$f]) : null;
    }

    $id = isset($_POST['id']) && $_POST['id'] !== '' ? intval($_POST['id']) : 0;

    /* ===== CAST ===== */
    $data['TYPE']         = intval($data['TYPE']);
    $data['gender']       = intval($data['gender']);
    $data['icon_id']      = intval($data['icon_id']);
    $data['part']         = intval($data['part']);
    $data['is_up_to_up']  = intval($data['is_up_to_up']);
    $data['power_require'] = intval($data['power_require']);
    $data['gold']         = intval($data['gold']);
    $data['gem']          = intval($data['gem']);
    $data['head']         = ($data['head'] !== null && $data['head'] !== '') ? intval($data['head']) : -1;
    $data['body']         = ($data['body'] !== null && $data['body'] !== '') ? intval($data['body']) : -1;
    $data['leg']          = ($data['leg']  !== null && $data['leg']  !== '') ? intval($data['leg'])  : -1;

    $conn = $CVH->connect_db();

    /* ===== UPDATE ===== */
    if ($id > 0) {
        $sql = sprintf(
            "UPDATE `item_template` SET
                `TYPE`=%d, `gender`=%d,
                `NAME`='%s', `description`='%s',
                `icon_id`=%d, `part`=%d,
                `is_up_to_up`=%d, `power_require`=%d,
                `gold`=%d, `gem`=%d,
                `head`=%d, `body`=%d, `leg`=%d
             WHERE `id`=%d",
            $data['TYPE'], $data['gender'],
            mysqli_real_escape_string($conn, $data['NAME'] ?? ''),
            mysqli_real_escape_string($conn, $data['description'] ?? ''),
            $data['icon_id'], $data['part'],
            $data['is_up_to_up'], $data['power_require'],
            $data['gold'], $data['gem'],
            $data['head'], $data['body'], $data['leg'],
            $id
        );
        mysqli_query($conn, $sql);
        echo json_encode(['status' => true, 'message' => "Đã cập nhật item #$id"]);
        exit;
    }

    /* ===== INSERT ===== */
    $rs  = mysqli_query($conn, "SELECT IFNULL(MAX(id),0)+1 AS next_id FROM `item_template`");
    $row = mysqli_fetch_assoc($rs);
    $id  = intval($row['next_id']);

    $sql = sprintf(
        "INSERT INTO `item_template`
         (`id`,`TYPE`,`gender`,`NAME`,`description`,
          `icon_id`,`part`,`is_up_to_up`,`power_require`,
          `gold`,`gem`,`head`,`body`,`leg`)
         VALUES
         (%d,%d,%d,'%s','%s', %d,%d,%d,%d, %d,%d,%d,%d,%d)",
        $id,
        $data['TYPE'], $data['gender'],
        mysqli_real_escape_string($conn, $data['NAME'] ?? ''),
        mysqli_real_escape_string($conn, $data['description'] ?? ''),
        $data['icon_id'], $data['part'],
        $data['is_up_to_up'], $data['power_require'],
        $data['gold'], $data['gem'],
        $data['head'], $data['body'], $data['leg']
    );
    mysqli_query($conn, $sql);
    echo json_encode(['status' => true, 'message' => "Đã thêm item mới (ID: $id)"]);
    exit;

} catch (Throwable $e) {
    echo json_encode([
        'status'  => false,
        'message' => 'Lỗi server',
        'error'   => $e->getMessage(),
    ]);
}