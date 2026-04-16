<?php
/**
 * get_options.php
 * Returns rendered HTML of current item_shop_option rows for a given item_shop_id
 */
if (empty($_SERVER['HTTP_REFERER'])) { http_response_code(403); exit('Forbidden'); }
require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

if (empty($user['is_admin'])) { http_response_code(403); exit; }

$item_shop_id = intval($_POST['item_shop_id'] ?? 0);
if ($item_shop_id <= 0) { echo '<div style="text-align:center;color:#6e7681;padding:12px">ID không hợp lệ</div>'; exit; }

$q = mysqli_query(
    $CVH->connect_db(),
    "SELECT iso.*, iot.NAME AS option_name
     FROM item_shop_option iso
     LEFT JOIN item_option_template iot ON iot.id = iso.option_id
     WHERE iso.item_shop_id = $item_shop_id
     ORDER BY iso.option_id ASC"
);

if (mysqli_num_rows($q) === 0) {
    echo '<div style="text-align:center;color:#6e7681;padding:14px;font-size:12px">Chưa có option nào</div>';
    exit;
}
?>
<style>
.cur-opt-row{display:grid;grid-template-columns:1fr 90px 34px;gap:8px;align-items:center;
    background:#21262d;border:1px solid #30363d;border-radius:8px;padding:8px 12px;margin-bottom:6px;}
.cur-opt-name{font-size:12.5px;color:#e6edf3;font-weight:500;}
.cur-opt-id{font-size:11px;color:#6e7681;font-family:'JetBrains Mono',monospace;}
.cur-opt-param{font-size:12px;font-family:'JetBrains Mono',monospace;color:#bc8cff;text-align:center;
    background:#161b22;border:1px solid #30363d;border-radius:6px;padding:4px;}
.btn-del-opt{width:28px;height:28px;background:rgba(248,81,73,.12);border:1px solid rgba(248,81,73,.2);
    border-radius:6px;color:#f85149;cursor:pointer;display:flex;align-items:center;justify-content:center;
    font-size:11px;transition:all .15s;}
.btn-del-opt:hover{background:rgba(248,81,73,.25);}
</style>
<?php while ($row = mysqli_fetch_assoc($q)): ?>
<div class="cur-opt-row">
    <div>
        <div class="cur-opt-name"><?= htmlspecialchars($row['option_name'] ?? '—') ?></div>
        <div class="cur-opt-id">ID: <?= $row['option_id'] ?></div>
    </div>
    <div class="cur-opt-param"><?= intval($row['param']) ?></div>
    <button class="btn-del-opt" onclick="deleteOption(<?= $row['option_id'] ?>)" title="Xóa option">
        <i class="fa-solid fa-xmark"></i>
    </button>
</div>
<?php endwhile; ?>