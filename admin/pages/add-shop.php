<?php
/*
 * add-shop.php — Fragment nhúng vào admin panel
 * Lọc NPC → Tab gọn gàng, khi chọn NPC chỉ hiện tab của NPC đó
 */

if (empty($user['is_admin'])) {
    echo '<div class="alert alert-danger">Bạn không có quyền truy cập!</div>';
    exit;
}

$kmess       = 20;
$page        = max(1, intval($_REQUEST['page'] ?? 1));
$start       = ($page - 1) * $kmess;
$filter_tab  = intval($_GET['tab_id'] ?? 0);
$db          = $CVH->connect_db();

$wsql = $filter_tab > 0 ? "WHERE s.tab_id = $filter_tab" : '';

$result = mysqli_query($db, "
    SELECT s.id, s.tab_id, s.temp_id, s.is_new, s.is_sell,
           s.type_sell, s.cost, s.create_time, s.icon_spec,
           it.NAME AS item_name, it.TYPE AS item_type,
           ts.NAME AS tab_name,
           sh.id AS shop_id, sh.tag_name AS shop_tag,
           sh.npc_id AS npc_id,
           n.NAME AS npc_name,
           tst.NAME AS sell_type_name,
           ex.NAME AS exchange_item_name, ex.id AS exchange_item_id
    FROM item_shop s
    LEFT JOIN item_template        it  ON it.id  = s.temp_id
    LEFT JOIN tab_shop             ts  ON ts.id  = s.tab_id
    LEFT JOIN shop                 sh  ON sh.id  = ts.shop_id
    LEFT JOIN npc_template         n   ON n.id   = sh.npc_id
    LEFT JOIN type_sell_item_shop  tst ON tst.id = s.type_sell
    LEFT JOIN item_template        ex  ON ex.icon_id = s.icon_spec AND s.icon_spec != 0
    $wsql ORDER BY s.id DESC LIMIT $start, $kmess
");
$db_error    = $result ? null : mysqli_error($db);
$count_row   = mysqli_fetch_assoc(mysqli_query($db, "SELECT COUNT(*) c FROM item_shop s" . ($filter_tab > 0 ? " WHERE s.tab_id = $filter_tab" : "")));
$tong        = intval($count_row['c'] ?? 0);
$total_pages = max(1, ceil($tong / $kmess));

// all_shops không còn dùng cho filter ngoài bảng, chỉ giữ cho modal thêm item
$all_shops = [];
$q = mysqli_query($db, "SELECT sh.id, sh.npc_id, sh.tag_name, n.NAME AS npc_name FROM shop sh LEFT JOIN npc_template n ON n.id=sh.npc_id ORDER BY sh.id");
while ($r = mysqli_fetch_assoc($q)) $all_shops[] = $r;

// Build lookup: npc_id -> map info (cột npcs dạng [[npc_id, x, y], ...])
$npc_map_lookup = [];
$qm = mysqli_query($db, "SELECT id, NAME, npcs FROM map_template WHERE npcs IS NOT NULL AND npcs != '' AND npcs != '[]' ORDER BY id");
while ($rm = mysqli_fetch_assoc($qm)) {
    $npcs_arr = json_decode($rm['npcs'], true);
    if (!is_array($npcs_arr)) continue;
    foreach ($npcs_arr as $npc_entry) {
        if (!is_array($npc_entry) || !isset($npc_entry[0])) continue;
        $nid = intval($npc_entry[0]);
        if ($nid <= 0) continue;
        if (!isset($npc_map_lookup[$nid])) {
            $npc_map_lookup[$nid] = ['id' => $rm['id'], 'name' => $rm['NAME']];
        }
    }
}

$tabs_flat = [];
$q3 = mysqli_query($db, "SELECT t.id, t.NAME, t.shop_id, sh.tag_name AS shop_tag, n.NAME AS npc_name FROM tab_shop t LEFT JOIN shop sh ON sh.id=t.shop_id LEFT JOIN npc_template n ON n.id=sh.npc_id ORDER BY t.shop_id, t.id");
while ($r = mysqli_fetch_assoc($q3)) $tabs_flat[] = $r;

$sell_types = [];
$q4 = mysqli_query($db, "SELECT * FROM type_sell_item_shop ORDER BY id");
while ($r = mysqli_fetch_assoc($q4)) $sell_types[] = $r;

$tab_counts = [];
$q5 = mysqli_query($db, "SELECT tab_id, COUNT(*) c FROM item_shop GROUP BY tab_id");
while ($r = mysqli_fetch_assoc($q5)) $tab_counts[$r['tab_id']] = $r['c'];

$s_total   = intval(mysqli_fetch_assoc(mysqli_query($db,"SELECT COUNT(*) c FROM item_shop"))['c'] ?? 0);
$s_selling = intval(mysqli_fetch_assoc(mysqli_query($db,"SELECT COUNT(*) c FROM item_shop WHERE is_sell=1"))['c'] ?? 0);
$s_new     = intval(mysqli_fetch_assoc(mysqli_query($db,"SELECT COUNT(*) c FROM item_shop WHERE is_new=1"))['c'] ?? 0);
$s_tabs    = intval(mysqli_fetch_assoc(mysqli_query($db,"SELECT COUNT(*) c FROM tab_shop"))['c'] ?? 0);

// Không cần preload_tabs nữa vì hiện tất cả tabs trong select
?>

<style>
.as-stat-card { border-left: 3px solid #f0883e; transition: transform .15s; }
.as-stat-card:hover { transform: translateY(-2px); }
.as-stat-ico { width: 42px; height: 42px; border-radius: 8px; display: flex; align-items: center; justify-content: center; font-size: 16px; flex-shrink: 0; }
.as-ico-1 { background: rgba(240,136,62,.15); color: #f0883e; }
.as-ico-2 { background: rgba(63,185,80,.15);  color: #3fb950; }
.as-ico-3 { background: rgba(212,168,32,.15); color: #d4a820; }
.as-ico-4 { background: rgba(88,166,255,.15); color: #58a6ff; }
.as-stat-val { font-size: 22px; font-weight: 700; line-height: 1; }
.as-stat-lbl { font-size: 11px; opacity: .7; margin-top: 2px; }

/* ── Cascading filter selects ── */
.as-fsel {
    background: #21262d !important;
    border: 1px solid #30363d !important;
    border-radius: 6px;
    color: #c9d1d9 !important;
    font-size: 12px;
    padding: 5px 26px 5px 9px;
    cursor: pointer;
    appearance: none;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236e7681' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e") !important;
    background-repeat: no-repeat !important;
    background-position: right 6px center !important;
    background-size: 12px !important;
    transition: border-color .15s, background-color .15s;
    height: 30px;
    line-height: 1;
    min-width: 110px;
    max-width: 155px;
}
.as-fsel:focus { outline: none; border-color: #f0883e !important; }
.as-fsel:disabled { opacity: .4; cursor: not-allowed; }
.as-fsel.active {
    border-color: rgba(240,136,62,.55) !important;
    color: #f0883e !important;
    background-color: rgba(240,136,62,.07) !important;
}
/* Arrow between selects */
.as-fsel-arrow { color: #3d444d; font-size: 9px; margin: 0 1px; flex-shrink: 0; }

/* Clear button */
.as-fclear {
    width: 28px; height: 28px; border-radius: 5px; flex-shrink: 0;
    background: rgba(248,81,73,.08); border: 1px solid rgba(248,81,73,.2);
    color: #f85149; cursor: pointer; font-size: 11px;
    display: inline-flex; align-items: center; justify-content: center;
    transition: background .12s;
}
.as-fclear:hover { background: rgba(248,81,73,.2); }

/* Table */
.as-id-badge { font-family: monospace; font-size: 10.5px; background: rgba(255,255,255,.08); padding: 2px 6px; border-radius: 4px; color: #8b949e; }
.as-iname { font-weight: 500; font-size: 13px; }
.as-itype { font-size: 11px; color: #6e7681; margin-top: 1px; }
.as-npc-id { font-family: monospace; font-size: 10px; background: rgba(240,136,62,.15); color: #f0883e; padding: 1px 5px; border-radius: 3px; font-weight: 700; }
.as-map-badge { font-size: 10.5px; color: #58a6ff; margin-top: 2px; }
.as-new-badge { display: inline-flex; align-items: center; gap: 3px; padding: 1px 7px; border-radius: 20px; font-size: 10px; font-weight: 500; background: rgba(35,134,54,.2); color: #3fb950; border: 1px solid rgba(63,185,80,.3); margin-top: 3px; }
.as-ptag { display: inline-flex; align-items: center; gap: 4px; padding: 2px 8px; border-radius: 5px; font-size: 12px; font-family: monospace; }
.as-pt-g { background: rgba(212,168,32,.12); color: #d4a820; }
.as-pt-m { background: rgba(88,166,255,.12); color: #58a6ff; }
.as-pt-o { background: rgba(188,140,255,.12); color: #bc8cff; }
.as-cost  { font-family: monospace; font-size: 13px; font-weight: 600; color: #d4a820; }

/* Toggle */
.as-tg { position: relative; display: inline-block; width: 34px; height: 19px; }
.as-tg input { display: none; }
.as-tg-s { position: absolute; inset: 0; background: #2d333b; border: 1px solid #444c56; border-radius: 20px; cursor: pointer; transition: .2s; }
.as-tg-s:before { content: ''; position: absolute; width: 13px; height: 13px; background: #6e7681; border-radius: 50%; top: 2px; left: 2px; transition: .2s; }
.as-tg input:checked + .as-tg-s { background: rgba(63,185,80,.3); border-color: #3fb950; }
.as-tg input:checked + .as-tg-s:before { transform: translateX(15px); background: #3fb950; }

/* Action buttons */
.as-act { width: 28px; height: 28px; border-radius: 6px; border: 1px solid #30363d; background: transparent; color: #8b949e; cursor: pointer; display: inline-flex; align-items: center; justify-content: center; font-size: 11.5px; transition: all .13s; }
.as-act:hover { background: rgba(255,255,255,.07); color: #e6edf3; }
.as-act.price:hover { background: rgba(88,166,255,.15); color: #58a6ff; border-color: #58a6ff; }
.as-act.opts:hover  { background: rgba(63,185,80,.15);  color: #3fb950; border-color: #3fb950; }
.as-act.del:hover   { background: rgba(248,81,73,.15);  color: #f85149; border-color: #f85149; }

/* Dark modal content */
.modal-content.dark { background: #161b22 !important; border: 1px solid #3d444d !important; color: #e6edf3 !important; }
.modal-content.dark .modal-header { border-color: #30363d !important; }
.modal-content.dark .modal-footer { border-color: #30363d !important; }
.modal-content.dark .modal-title  { color: #e6edf3; }
.modal-content.dark .btn-close    { filter: invert(1) grayscale(1); }

/* Dark form controls */
.as-fc { width: 100%; background: #21262d !important; border: 1px solid #30363d !important; border-radius: 7px; color: #e6edf3 !important; padding: 7px 10px; font-size: 12.5px; transition: border-color .2s; }
.as-fc:focus { outline: none !important; border-color: #f0883e !important; box-shadow: none !important; background: #2d333b !important; }
select.as-fc { appearance: none; cursor: pointer; padding-right: 26px;
    background-image: url("data:image/svg+xml,%3csvg xmlns='http://www.w3.org/2000/svg' fill='none' viewBox='0 0 20 20'%3e%3cpath stroke='%236e7681' stroke-linecap='round' stroke-linejoin='round' stroke-width='1.5' d='m6 8 4 4 4-4'/%3e%3c/svg%3e") !important;
    background-repeat: no-repeat !important; background-position: right 7px center !important; background-size: 13px !important;
}
.as-fl { font-size: 10.5px; font-weight: 600; color: #8b949e; text-transform: uppercase; letter-spacing: .5px; display: block; margin-bottom: 4px; }
.as-divider { font-size: 10px; font-weight: 600; text-transform: uppercase; letter-spacing: .7px; color: #6e7681; padding: 10px 0 6px; border-bottom: 1px solid #30363d; margin-bottom: 10px; display: flex; align-items: center; gap: 6px; }

/* Item preview in modal */
.as-preview { background: #21262d; border: 1px solid #30363d; border-radius: 7px; padding: 9px 12px; display: flex; align-items: center; gap: 9px; margin-bottom: 9px; min-height: 42px; }
.as-preview.empty { color: #6e7681; font-style: italic; font-size: 12px; }
.as-prev-id { font-family: monospace; font-size: 11px; background: #f0883e; color: #0d1117; padding: 2px 7px; border-radius: 4px; font-weight: 700; }

/* Search result box in modal */
.as-srb { max-height: 185px; overflow-y: auto; border: 1px solid #30363d; border-radius: 7px; background: #21262d; margin-bottom: 0; }
.as-srb table { width: 100%; border-collapse: collapse; margin: 0; }
.as-srb thead th { position: sticky; top: 0; background: #2d333b; padding: 5px 9px; font-size: 9.5px; font-weight: 600; text-transform: uppercase; color: #6e7681; text-align: left; border: none; }
.as-srb tbody td { padding: 6px 9px; font-size: 12px; border-top: 1px solid #30363d; color: #c9d1d9; }
.as-srb tbody tr:hover td { background: #2d333b; cursor: pointer; }

/* Option rows */
.as-opt-row { display: grid; grid-template-columns: 1fr 80px 26px; gap: 7px; align-items: center; background: #21262d; border: 1px solid #30363d; border-radius: 7px; padding: 7px 9px; margin-bottom: 5px; }
.as-opt-rm { width: 24px; height: 24px; border-radius: 4px; background: rgba(248,81,73,.12); border: 1px solid rgba(248,81,73,.2); color: #f85149; cursor: pointer; display: flex; align-items: center; justify-content: center; font-size: 10px; }
.as-opt-rm:hover { background: rgba(248,81,73,.25); }
.as-add-opt { display: flex; align-items: center; gap: 5px; padding: 6px 10px; background: transparent; border: 1px dashed rgba(240,136,62,.4); border-radius: 7px; color: #f0883e; cursor: pointer; font-size: 11.5px; width: 100%; justify-content: center; transition: all .13s; margin-top: 4px; }
.as-add-opt:hover { background: rgba(240,136,62,.1); border-style: solid; }

/* Toast */
.as-toasts { position: fixed; bottom: 20px; right: 20px; z-index: 9999; display: flex; flex-direction: column; gap: 6px; pointer-events: none; }
.as-toast { background: #1c2128; border: 1px solid #3d444d; border-radius: 8px; padding: 10px 14px; min-width: 230px; display: flex; align-items: center; gap: 9px; font-size: 12.5px; box-shadow: 0 4px 20px rgba(0,0,0,.5); animation: asToastIn .2s ease; pointer-events: auto; color: #e6edf3; }
@keyframes asToastIn { from { opacity:0; transform:translateX(16px); } to { opacity:1; transform:none; } }
.as-toast.ok { border-left: 3px solid #3fb950; }
.as-toast.er { border-left: 3px solid #f85149; }
.as-toast.ok i { color: #3fb950; }
.as-toast.er i { color: #f85149; }
.as-srb::-webkit-scrollbar { width: 4px; }
.as-srb::-webkit-scrollbar-thumb { background: #3d444d; border-radius: 2px; }
</style>

<div class="app-content" id="as-root">

  <!-- ── Stats row ── -->
  <div class="row g-3 mb-3">
    <div class="col-6 col-xl-3">
      <div class="card as-stat-card h-100">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="as-stat-ico as-ico-1"><i class="fas fa-box"></i></div>
          <div><div class="as-stat-val"><?= number_format($s_total) ?></div><div class="as-stat-lbl">Tổng Item</div></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card as-stat-card h-100">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="as-stat-ico as-ico-2"><i class="fas fa-tag"></i></div>
          <div><div class="as-stat-val"><?= number_format($s_selling) ?></div><div class="as-stat-lbl">Đang Bán</div></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card as-stat-card h-100">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="as-stat-ico as-ico-3"><i class="fas fa-star"></i></div>
          <div><div class="as-stat-val"><?= number_format($s_new) ?></div><div class="as-stat-lbl">Item Mới</div></div>
        </div>
      </div>
    </div>
    <div class="col-6 col-xl-3">
      <div class="card as-stat-card h-100">
        <div class="card-body d-flex align-items-center gap-3 py-3">
          <div class="as-stat-ico as-ico-4"><i class="fas fa-folder-open"></i></div>
          <div><div class="as-stat-val"><?= number_format($s_tabs) ?></div><div class="as-stat-lbl">Tab Shop</div></div>
        </div>
      </div>
    </div>
  </div>

  <!-- ── Table card ── -->
  <div class="card">
    <div class="card-header d-flex flex-wrap align-items-center gap-2">
      <h5 class="card-title mb-0"><i class="fas fa-list me-2"></i>Danh Sách Item Shop</h5>
      <span class="badge bg-secondary"><?= number_format($tong) ?> items</span>

      <!-- ══ Filter theo Tab ══ -->
      <form method="GET" id="asFF" class="d-flex align-items-center gap-1 ms-auto flex-wrap">

        <!-- Tab select — tất cả tabs -->
        <select id="asTabSel" name="tab_id"
                class="as-fsel <?= $filter_tab ? 'active' : '' ?>"
                onchange="this.form.submit()">
          <option value="">Tất cả tab</option>
          <?php foreach ($tabs_flat as $tb): ?>
          <option value="<?= $tb['id'] ?>" <?= $filter_tab == $tb['id'] ? 'selected' : '' ?>>
            <?= htmlspecialchars($tb['NAME']) ?>
          </option>
          <?php endforeach; ?>
        </select>

        <?php if ($filter_tab): ?>
        <a href="?" class="as-fclear" title="Xóa bộ lọc"><i class="fas fa-xmark"></i></a>
        <?php endif; ?>

        <!-- Live search (không submit form) -->
        <div class="input-group input-group-sm ms-1" style="width:175px">
          <span class="input-group-text"><i class="fas fa-search"></i></span>
          <input type="text" class="form-control" id="asLsrch" placeholder="Tìm tên, ID...">
        </div>

      </form>
      <!-- ══ end filter ══ -->

      <button class="btn btn-sm btn-warning" onclick="asOpenAdd()">
        <i class="fas fa-plus me-1"></i>Thêm Item
      </button>
    </div>

    <?php if ($db_error): ?>
    <div class="card-body">
      <div class="alert alert-danger"><i class="fas fa-exclamation-circle me-1"></i><strong>SQL Error:</strong> <?= htmlspecialchars($db_error) ?></div>
    </div>
    <?php elseif (!$result || mysqli_num_rows($result) === 0): ?>
    <div class="card-body text-center text-muted py-5">
      <i class="fas fa-box-open fa-3x mb-3 opacity-25"></i>
      <p>Chưa có item nào<?= $filter_tab ? ' trong tab này' : '' ?></p>
    </div>
    <?php else: ?>
    <div class="table-responsive">
      <table class="table table-hover align-middle mb-0" id="asTbl">
        <thead>
          <tr>
            <th>ID</th>
            <th>Vật Phẩm</th>
            <th>Tab / NPC / Map</th>
            <th>Loại Bán</th>
            <th>Giá</th>
            <th>Trạng Thái</th>
            <th>Thao Tác</th>
          </tr>
        </thead>
        <tbody>
        <?php while ($row = mysqli_fetch_assoc($result)):
            $stype      = intval($row['type_sell']);
            $icon_spec  = intval($row['icon_spec'] ?? 0);
            $is_exchange = ($icon_spec !== 0);
            // Nếu icon_spec != 0 → hiện vật phẩm trao đổi, bỏ qua type_sell
            $pcls  = $is_exchange ? 'as-pt-o' : ($stype==1?'as-pt-g':($stype==2?'as-pt-m':'as-pt-o'));
            $pico  = $is_exchange ? 'fa-repeat' : ($stype==1?'fa-coins':($stype==2?'fa-gem':'fa-repeat'));
        ?>
        <tr data-name="<?= strtolower(htmlspecialchars($row['item_name']??'')) ?>" data-id="<?= $row['id'] ?>">
          <td><span class="as-id-badge">#<?= $row['id'] ?></span></td>
          <td>
            <div class="as-iname"><?= htmlspecialchars($row['item_name']??'Unknown') ?></div>
            <div class="as-itype">TempID: <?= $row['temp_id'] ?> · Type: <?= $row['item_type'] ?></div>
            <?php if ($row['is_new']): ?>
            <span class="as-new-badge"><i class="fas fa-sparkles"></i> Mới</span>
            <?php endif; ?>
          </td>
          <td>
            <div style="font-size:12.5px"><strong><?= htmlspecialchars($row['tab_name']??'-') ?></strong></div>
            <div class="text-muted" style="font-size:11px">
              <?php if ($row['npc_id']): ?>
              <span class="as-id-badge" style="color:#f0883e">NPC#<?= intval($row['npc_id']) ?></span>
              <?= htmlspecialchars($row['npc_name']??$row['shop_tag']??'') ?>
              <?php else: ?>
              <?= htmlspecialchars($row['shop_tag']??'') ?>
              <?php endif; ?>
            </div>
            <?php
              $map_info = isset($row['npc_id']) ? ($npc_map_lookup[intval($row['npc_id'])] ?? null) : null;
              if ($map_info):
            ?>
            <div style="font-size:10.5px;margin-top:2px">
              <span style="color:#58a6ff"><i class="fas fa-map-location-dot" style="font-size:9px"></i>
              [<?= $map_info['id'] ?>] <?= htmlspecialchars($map_info['name']) ?></span>
            </div>
            <?php endif; ?>
          </td>
          <td>
            <?php if ($is_exchange): ?>
              <?php if ($row['exchange_item_name']): ?>
              <span class="as-ptag as-pt-o" title="Trao đổi bằng vật phẩm (icon_spec=<?= $icon_spec ?>)">
                <i class="fas fa-repeat"></i>
                <span>
                  <?= htmlspecialchars($row['exchange_item_name']) ?>
                  <span style="font-size:10px;opacity:.65">#<?= $row['exchange_item_id'] ?></span>
                </span>
              </span>
              <?php else: ?>
              <span class="as-ptag as-pt-o" title="icon_spec=<?= $icon_spec ?>, không tìm thấy item">
                <i class="fas fa-repeat"></i>
                <span style="color:#f0883e">icon_spec:<?= $icon_spec ?></span>
              </span>
              <?php endif; ?>
            <?php elseif ($row['sell_type_name']): ?>
            <span class="as-ptag <?= $pcls ?>">
              <i class="fas <?= $pico ?>"></i> <?= htmlspecialchars($row['sell_type_name']) ?>
            </span>
            <?php else: ?>
            <span class="text-muted">—</span>
            <?php endif; ?>
          </td>
          <td><span class="as-cost"><?= number_format($row['cost']) ?></span></td>
          <td>
            <div class="d-flex align-items-center gap-2">
              <label class="as-tg mb-0">
                <input type="checkbox" class="as-sell-tg" data-id="<?= $row['id'] ?>"
                       <?= $row['is_sell']?'checked':'' ?>>
                <span class="as-tg-s"></span>
              </label>
              <small class="text-muted" id="asslbl-<?= $row['id'] ?>"><?= $row['is_sell']?'Bán':'Tắt' ?></small>
            </div>
          </td>
          <td>
            <div class="d-flex gap-1">
              <button class="as-act price" title="Sửa giá"
                onclick="asOpenPrice(<?= $row['id'] ?>,'<?= addslashes($row['item_name']??'') ?>',<?= $stype ?>,<?= $row['cost'] ?>)">
                <i class="fas fa-tag"></i>
              </button>
              <button class="as-act opts" title="Sửa options"
                onclick="asOpenOpt(<?= $row['id'] ?>,'<?= addslashes($row['item_name']??'') ?>')">
                <i class="fas fa-sliders"></i>
              </button>
              <button class="as-act del" title="Xóa"
                onclick="asDelItem(<?= $row['id'] ?>,'<?= addslashes($row['item_name']??'') ?>')">
                <i class="fas fa-trash"></i>
              </button>
            </div>
          </td>
        </tr>
        <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <?php if ($total_pages > 1): ?>
    <div class="card-footer d-flex justify-content-between align-items-center">
      <small class="text-muted">Trang <?= $page ?> / <?= $total_pages ?> · <?= number_format($tong) ?> items</small>
      <nav>
        <ul class="pagination pagination-sm mb-0">
          <?php if ($page>1): ?>
          <li class="page-item"><a class="page-link" href="?page=<?=$page-1?>&tab_id=<?=$filter_tab?>"><i class="fas fa-chevron-left"></i></a></li>
          <?php endif; ?>
          <?php for ($p=max(1,$page-3);$p<=min($total_pages,$page+3);$p++): ?>
          <li class="page-item <?=($p==$page)?'active':''?>">
            <a class="page-link" href="?page=<?=$p?>&tab_id=<?=$filter_tab?>"><?=$p?></a>
          </li>
          <?php endfor; ?>
          <?php if ($page<$total_pages): ?>
          <li class="page-item"><a class="page-link" href="?page=<?=$page+1?>&tab_id=<?=$filter_tab?>"><i class="fas fa-chevron-right"></i></a></li>
          <?php endif; ?>
        </ul>
      </nav>
    </div>
    <?php endif; ?>
    <?php endif; ?>
  </div>

</div><!-- #as-root -->

<!-- ════ MODAL: THÊM ITEM ════ -->
<div class="modal fade" id="asAddModal" tabindex="-1">
<div class="modal-dialog modal-lg modal-dialog-centered">
<div class="modal-content dark">
  <div class="modal-header">
    <h5 class="modal-title"><i class="fas fa-plus-circle me-2" style="color:#f0883e"></i>Thêm Item Vào Shop</h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <div class="modal-body">
    <form id="asAddForm" onsubmit="return false;">

      <!-- Chọn Tab Shop trực tiếp -->
      <div class="mb-3">
        <label class="as-fl">Tab Shop <span class="text-danger">*</span></label>
        <select name="tab_id" id="asAddTab" class="as-fc" required>
          <option value="">-- Chọn Tab --</option>
          <?php foreach ($tabs_flat as $tb): ?>
          <option value="<?= $tb['id'] ?>">[<?= htmlspecialchars($tb['shop_tag']??'') ?>] <?= htmlspecialchars($tb['NAME']) ?></option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="as-divider"><i class="fas fa-box"></i> Chọn Vật Phẩm</div>
      <div class="as-preview empty" id="asSprev">
        <i class="fas fa-box-open fa-lg opacity-50"></i>&nbsp; Chưa chọn vật phẩm
      </div>
      <input type="hidden" name="item" id="asSelId">

      <div class="input-group input-group-sm mb-2">
        <span class="input-group-text"><i class="fas fa-search"></i></span>
        <input type="text" class="form-control" id="asISrch" placeholder="Tìm vật phẩm...">
      </div>
      <div class="as-srb mb-3">
        <table><thead><tr><th>ID</th><th>Tên</th><th></th></tr></thead>
        <tbody id="asIRes"><tr><td colspan="3" class="text-center text-muted p-3"><i class="fas fa-spinner fa-spin"></i></td></tr>
        </tbody></table>
      </div>

      <div class="as-divider"><i class="fas fa-tag"></i> Giá Bán</div>
      <div class="row g-2 mb-3">
        <div class="col-6">
          <label class="as-fl">Loại tiền (type_sell)</label>
          <select name="type_sell" class="as-fc">
            <option value="0">-- Không có --</option>
            <?php foreach ($sell_types as $st): ?>
            <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['NAME']) ?></option>
            <?php endforeach; ?>
          </select>
        </div>
        <div class="col-6">
          <label class="as-fl">Giá (cost)</label>
          <input type="number" name="cost" class="as-fc" value="0" min="0">
        </div>
      </div>

      <div class="d-flex gap-3 mb-3">
        <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;font-size:12.5px;color:#c9d1d9">
          <input type="checkbox" name="is_sell" checked style="accent-color:#f0883e;width:14px;height:14px"> Cho phép bán
        </label>
        <label class="d-flex align-items-center gap-2 mb-0" style="cursor:pointer;font-size:12.5px;color:#c9d1d9">
          <input type="checkbox" name="is_new" style="accent-color:#f0883e;width:14px;height:14px"> Đánh dấu Mới
        </label>
      </div>

      <div class="as-divider"><i class="fas fa-sliders"></i> Options</div>
      <div id="asOptList"></div>
      <button type="button" class="as-add-opt" onclick="asAddOptRow()">
        <i class="fas fa-plus"></i> Thêm Option
      </button>
    </form>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
    <button class="btn btn-warning btn-sm" onclick="asSubmitAdd()">
      <i class="fas fa-check me-1"></i>Thêm Vào Shop
    </button>
  </div>
</div></div>
</div>

<!-- ════ MODAL: SỬA GIÁ ════ -->
<div class="modal fade" id="asPriceModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered" style="max-width:400px">
<div class="modal-content dark">
  <div class="modal-header">
    <h5 class="modal-title"><i class="fas fa-tag me-2" style="color:#f0883e"></i>Sửa Giá — <span id="asPmName" style="color:#8b949e;font-weight:400;font-size:13px"></span></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <div class="modal-body">
    <input type="hidden" id="asPmId">
    <div class="mb-3">
      <label class="as-fl">Loại tiền (type_sell)</label>
      <select id="asPmTs" class="as-fc">
        <option value="0">-- Không có --</option>
        <?php foreach ($sell_types as $st): ?>
        <option value="<?= $st['id'] ?>"><?= htmlspecialchars($st['NAME']) ?></option>
        <?php endforeach; ?>
      </select>
    </div>
    <div class="mb-3">
      <label class="as-fl">Giá (cost)</label>
      <input type="number" id="asPmCost" class="as-fc" min="0" value="0">
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
    <button class="btn btn-warning btn-sm" onclick="asSavePrice()">
      <i class="fas fa-floppy-disk me-1"></i>Lưu
    </button>
  </div>
</div></div>
</div>

<!-- ════ MODAL: OPTIONS ════ -->
<div class="modal fade" id="asOptModal" tabindex="-1">
<div class="modal-dialog modal-dialog-centered" style="max-width:500px">
<div class="modal-content dark">
  <div class="modal-header">
    <h5 class="modal-title"><i class="fas fa-sliders me-2" style="color:#f0883e"></i>Options — <span id="asOmName" style="color:#8b949e;font-weight:400;font-size:13px"></span></h5>
    <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
  </div>
  <div class="modal-body">
    <input type="hidden" id="asOmId">
    <div class="as-divider" style="margin-top:0"><i class="fas fa-list"></i> Options Hiện Tại</div>
    <div id="asCurOpts"><div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i></div></div>
    <div class="as-divider"><i class="fas fa-plus"></i> Thêm Option Mới</div>
    <div class="input-group input-group-sm mb-2">
      <span class="input-group-text"><i class="fas fa-search"></i></span>
      <input type="text" class="form-control" id="asOSrch" placeholder="Tìm option...">
    </div>
    <div class="as-srb">
      <table><thead><tr><th>ID</th><th>Tên</th><th>Param</th><th></th></tr></thead>
      <tbody id="asORes"><tr><td colspan="4" class="text-center text-muted p-3">Nhập để tìm...</td></tr>
      </tbody></table>
    </div>
  </div>
  <div class="modal-footer">
    <button class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Đóng</button>
  </div>
</div></div>
</div>

<div class="as-toasts" id="asToasts"></div>

<script>
(function() {
'use strict';

/* Tab select — submit khi thay đổi (inline onchange) */
var tabSel = document.getElementById('asTabSel');
tabSel.addEventListener('change', function() {
    if (this.value) tabSel.classList.add('active');
    else tabSel.classList.remove('active');
});

/* ADD MODAL — Tab select trực tiếp (không cần cascade NPC) */

/* ── Toast ── */
function toast(msg, t) {
    t = t || 'ok';
    var c = document.getElementById('asToasts');
    var el = document.createElement('div');
    el.className = 'as-toast ' + t;
    el.innerHTML = '<i class="fas ' + (t==='ok' ? 'fa-check-circle' : 'fa-circle-xmark') + '"></i> ' + msg;
    c.appendChild(el);
    setTimeout(function() {
        el.style.cssText = 'opacity:0;transform:translateX(16px);transition:.3s';
        setTimeout(function() { el.remove(); }, 320);
    }, 3000);
}

/* ── Live search ── */
document.getElementById('asLsrch').addEventListener('input', function() {
    var q = this.value.toLowerCase();
    document.querySelectorAll('#asTbl tbody tr').forEach(function(r) {
        r.style.display = (!q || (r.dataset.name||'').includes(q) || (r.dataset.id||'').includes(q)) ? '' : 'none';
    });
});

/* ── Toggle sell ── */
document.querySelectorAll('.as-sell-tg').forEach(function(cb) {
    cb.addEventListener('change', function() {
        var id = this.dataset.id, v = this.checked ? 1 : 0, self = this;
        fetch('/ajax/admin/shop/update_status.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'item_id=' + id + '&is_sell=' + v
        }).then(function(r){ return r.json(); }).then(function(d) {
            if (d.status) {
                toast(d.message);
                var lb = document.getElementById('asslbl-' + id);
                if (lb) lb.textContent = v ? 'Bán' : 'Tắt';
            } else {
                toast(d.message, 'er');
                self.checked = !self.checked;
            }
        });
    });
});

/* ── ADD MODAL ── */
var asOrIdx = 0, asOptTpls = [];

function asOpenAdd() {
    document.getElementById('asAddForm').reset();
    document.getElementById('asSelId').value = '';
    var p = document.getElementById('asSprev');
    p.className = 'as-preview empty';
    p.innerHTML = '<i class="fas fa-box-open fa-lg opacity-50"></i>&nbsp; Chưa chọn vật phẩm';
    document.getElementById('asOptList').innerHTML = '';
    new bootstrap.Modal(document.getElementById('asAddModal')).show();
    asLoadItems('');
    asLoadOptTpls();
}
window.asOpenAdd = asOpenAdd;

var asIT;
document.getElementById('asISrch').addEventListener('input', function() {
    clearTimeout(asIT);
    var q = this.value;
    asIT = setTimeout(function(){ asLoadItems(q); }, 280);
});

function asLoadItems(q) {
    document.getElementById('asIRes').innerHTML = '<tr><td colspan="3" class="text-center text-muted p-3"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    fetch('/ajax/admin/shop/search_items.php', {
        method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'type=items&search=' + encodeURIComponent(q)
    }).then(function(r){ return r.text(); }).then(function(html){
        // Ép tất cả <button> thành type="button" để tránh submit form
        html = html.replace(/<button\b(?![^>]*\btype\s*=)/gi, '<button type="button"');
        document.getElementById('asIRes').innerHTML = html;
    });
}

function asLoadOptTpls() {
    fetch('/ajax/admin/shop/search_items.php', {
        method: 'POST', headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: 'type=options&search='
    }).then(function(r){ return r.text(); }).then(function(html) {
        html = html.replace(/<button\b(?![^>]*\btype\s*=)/gi, '<button type="button"');
        var doc = new DOMParser().parseFromString('<table><tbody>' + html + '</tbody></table>', 'text/html');
        asOptTpls = [];
        doc.querySelectorAll('tr').forEach(function(tr) {
            var c = tr.querySelectorAll('td');
            if (c.length >= 2) asOptTpls.push({id: c[0].textContent.trim(), name: c[1].textContent.trim()});
        });
    });
}

function selectItem(id, name) {
    document.getElementById('asSelId').value = id;
    var p = document.getElementById('asSprev');
    p.className = 'as-preview';
    p.innerHTML = '<span class="as-prev-id">#' + id + '</span><span style="font-size:13px;font-weight:500;color:#e6edf3">' + name + '</span>';
}
window.selectItem = selectItem;

function asAddOptRow() {
    asOrIdx++;
    var list = document.getElementById('asOptList');
    var div = document.createElement('div');
    div.className = 'as-opt-row';
    div.id = 'asor-' + asOrIdx;
    var opts = '<option value="">-- Chọn option --</option>';
    asOptTpls.forEach(function(t){ opts += '<option value="' + t.id + '">[' + t.id + '] ' + t.name + '</option>'; });
    div.innerHTML = '<select name="option_id[]" class="as-fc" style="font-size:12px">' + opts + '</select>'
        + '<input type="number" name="param_option[]" class="as-fc" value="0" style="font-size:12px">'
        + '<button type="button" class="as-opt-rm" onclick="document.getElementById(\'asor-' + asOrIdx + '\').remove()">'
        + '<i class="fas fa-xmark"></i></button>';
    list.appendChild(div);
}
window.asAddOptRow = asAddOptRow;

function asSubmitAdd() {
    var itemId = document.getElementById('asSelId').value;
    var tabId  = document.getElementById('asAddTab').value;
    if (!itemId) { toast('Vui lòng chọn vật phẩm!', 'er'); return; }
    if (!tabId)  { toast('Vui lòng chọn tab shop!', 'er');  return; }
    var data = new FormData(document.getElementById('asAddForm'));
    // Ghi đè để đảm bảo giá trị đúng (tránh disabled/stale fields)
    data.set('item', itemId);
    data.set('tab_id', tabId);

    Swal.fire({ title:'Xác Nhận', text:'Thêm item vào shop?', icon:'question',
        showCancelButton:true, confirmButtonText:'Thêm', cancelButtonText:'Hủy',
        background:'#161b22', color:'#e6edf3', confirmButtonColor:'#f0883e'
    }).then(function(res) {
        if (!res.isConfirmed) return;
        Swal.fire({title:'Đang xử lý...', allowOutsideClick:false, didOpen:function(){ Swal.showLoading(); }, background:'#161b22', color:'#e6edf3'});
        fetch('/ajax/admin/shop/add.php', {method:'POST', body:data})
        .then(function(r){ return r.json(); }).then(function(d) {
            Swal.close();
            if (d.status) {
                toast(d.message);
                bootstrap.Modal.getInstance(document.getElementById('asAddModal'))?.hide();
                setTimeout(function(){ location.reload(); }, 800);
            } else toast(d.message, 'er');
        }).catch(function(){ Swal.close(); toast('Lỗi kết nối!', 'er'); });
    });
}
window.asSubmitAdd = asSubmitAdd;

/* ── PRICE MODAL ── */
function asOpenPrice(id, name, ts, cost) {
    document.getElementById('asPmId').value = id;
    document.getElementById('asPmName').textContent = name;
    document.getElementById('asPmTs').value = ts;
    document.getElementById('asPmCost').value = cost;
    new bootstrap.Modal(document.getElementById('asPriceModal')).show();
}
window.asOpenPrice = asOpenPrice;

function asSavePrice() {
    var id = document.getElementById('asPmId').value;
    var ts = document.getElementById('asPmTs').value;
    var cost = document.getElementById('asPmCost').value;
    fetch('/ajax/admin/shop/update_price.php', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'item_id='+id+'&type_sell='+ts+'&cost='+cost
    }).then(function(r){ return r.json(); }).then(function(d) {
        if (d.status) {
            toast(d.message);
            bootstrap.Modal.getInstance(document.getElementById('asPriceModal'))?.hide();
            setTimeout(function(){ location.reload(); }, 700);
        } else toast(d.message, 'er');
    });
}
window.asSavePrice = asSavePrice;

/* ── OPTION MODAL ── */
var asOT;
function asOpenOpt(id, name) {
    document.getElementById('asOmId').value = id;
    document.getElementById('asOmName').textContent = name;
    document.getElementById('asOSrch').value = '';
    document.getElementById('asORes').innerHTML = '<tr><td colspan="4" class="text-center text-muted p-3">Nhập để tìm...</td></tr>';
    new bootstrap.Modal(document.getElementById('asOptModal')).show();
    asLoadCurOpts(id);
}
window.asOpenOpt = asOpenOpt;

function asLoadCurOpts(isid) {
    document.getElementById('asCurOpts').innerHTML = '<div class="text-center text-muted py-3"><i class="fas fa-spinner fa-spin"></i></div>';
    fetch('/ajax/admin/shop/get_options.php', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'item_shop_id=' + isid
    }).then(function(r){ return r.text(); }).then(function(html) {
        document.getElementById('asCurOpts').innerHTML = html || '<div class="text-center text-muted py-2" style="font-size:12px">Chưa có option nào</div>';
    });
}
window.asLoadCurOpts = asLoadCurOpts;

document.getElementById('asOSrch').addEventListener('input', function() {
    clearTimeout(asOT);
    var q = this.value.trim();
    if (!q) {
        document.getElementById('asORes').innerHTML = '<tr><td colspan="4" class="text-center text-muted p-3">Nhập để tìm...</td></tr>';
        return;
    }
    asOT = setTimeout(function() {
        fetch('/ajax/admin/shop/search_items.php', {
            method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'type=options&search=' + encodeURIComponent(q)
        }).then(function(r){ return r.text(); }).then(function(html) {
            var doc = new DOMParser().parseFromString('<table><tbody>' + html + '</tbody></table>', 'text/html');
            var out = '';
            doc.querySelectorAll('tr').forEach(function(tr) {
                var c = tr.querySelectorAll('td');
                if (c.length >= 2) {
                    var oid = c[0].textContent.trim(), onm = c[1].textContent.trim().replace(/'/g,"\\'");
                    out += '<tr><td>' + oid + '</td><td>' + c[1].textContent.trim() + '</td>'
                        + '<td><input type="number" value="0" id="asnp-' + oid + '" style="width:62px;padding:2px 5px;font-size:11px;background:#2d333b;border:1px solid #30363d;border-radius:4px;color:#e6edf3"></td>'
                        + '<td><button class="btn btn-sm btn-success py-0 px-2" onclick="asAddOpt2(' + oid + ',\'' + onm + '\')"><i class="fas fa-plus"></i></button></td></tr>';
                }
            });
            document.getElementById('asORes').innerHTML = out || '<tr><td colspan="4" class="text-center text-muted p-3">Không tìm thấy</td></tr>';
        });
    }, 280);
});

function asAddOpt2(optId, optName) {
    var isid  = document.getElementById('asOmId').value;
    var param = (document.getElementById('asnp-' + optId) || {}).value || 0;
    fetch('/ajax/admin/shop/add_option.php', {
        method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
        body:'item_shop_id='+isid+'&option_id='+optId+'&param='+param
    }).then(function(r){ return r.json(); }).then(function(d) {
        if (d.status) { toast('Đã thêm "' + optName + '"'); asLoadCurOpts(isid); }
        else toast(d.message, 'er');
    });
}
window.asAddOpt2 = asAddOpt2;

function deleteOption(optId) {
    var isid = document.getElementById('asOmId').value;
    Swal.fire({title:'Xóa option?', icon:'warning', showCancelButton:true,
        confirmButtonText:'Xóa', cancelButtonText:'Hủy',
        background:'#161b22', color:'#e6edf3', confirmButtonColor:'#f85149'
    }).then(function(res) {
        if (!res.isConfirmed) return;
        fetch('/ajax/admin/shop/delete_option.php', {
            method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'item_shop_id='+isid+'&option_id='+optId
        }).then(function(r){ return r.json(); }).then(function(d) {
            if (d.status) { toast('Đã xóa option'); asLoadCurOpts(isid); }
            else toast(d.message, 'er');
        });
    });
}
window.deleteOption = deleteOption;

/* ── DELETE ── */
function asDelItem(id, name) {
    Swal.fire({title:'Xác Nhận Xóa', html:'Xóa <strong>' + name + '</strong>?', icon:'warning',
        showCancelButton:true, confirmButtonText:'Xóa', cancelButtonText:'Hủy',
        confirmButtonColor:'#f85149', background:'#161b22', color:'#e6edf3'
    }).then(function(res) {
        if (!res.isConfirmed) return;
        fetch('/ajax/admin/shop/delete.php', {
            method:'POST', headers:{'Content-Type':'application/x-www-form-urlencoded'},
            body:'type=Del_Item&id=' + id
        }).then(function(r){ return r.json(); }).then(function(d) {
            if (d.status) {
                toast(d.message);
                var row = document.querySelector('#asTbl tr[data-id="' + id + '"]');
                if (row) row.remove();
            } else toast(d.message, 'er');
        });
    });
}
window.asDelItem = asDelItem;

})();
</script>