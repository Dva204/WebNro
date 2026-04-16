<?php
// Quyền
if (!$user['is_admin']) {
  echo '<div class="alert alert-danger">Bạn không có quyền truy cập!</div>';
  exit;
}
if (!$user['is_super_admin']) {
  echo '<div class="alert alert-danger">Bạn không có quyền quản lý Item Template!</div>';
  exit;
}

$csrf_token = $CVH->getCSRFToken($user['id']);
?>

<style>
/* ===== ITEM TEMPLATE MANAGER ===== */
#itm-wrap {
  --c-bg:       #f0f2f5;
  --c-card:     #ffffff;
  --c-card-alt: #f8fafc;
  --c-border:   #dde1ea;
  --c-accent:   #d97706;
  --c-accent2:  #2563eb;
  --c-sell:     #16a34a;
  --c-nosell:   #dc2626;
  --c-noshop:   #6b7280;
  --c-text:     #1e293b;
  --c-muted:    #64748b;
  --c-gold:     #b45309;
  --c-gem:      #7c3aed;
  --c-icon-bg:  #eef2ff;
  font-family: 'Segoe UI', system-ui, sans-serif;
  color: var(--c-text);
  width: 100%;
  max-width: 100%;
  overflow-x: hidden;
  box-sizing: border-box;
}

/* Filters bar */
#itm-wrap .itm-filters {
  display: flex;
  flex-wrap: wrap;
  gap: 8px;
  align-items: center;
  background: #fff;
  border: 1px solid var(--c-border);
  border-radius: 10px;
  padding: 10px 14px;
  margin-bottom: 14px;
  min-width: 0;
  box-sizing: border-box;
  box-shadow: 0 1px 3px rgba(0,0,0,.06);
}
#itm-wrap .itm-filters input,
#itm-wrap .itm-filters select {
  background: #f8fafc;
  border: 1px solid #d1d5db;
  color: var(--c-text);
  border-radius: 6px;
  padding: 5px 9px;
  font-size: 12.5px;
  min-width: 0;
  flex-shrink: 1;
}
#itm-wrap .itm-filters input::placeholder { color: #94a3b8; }
#itm-wrap .itm-filters input:focus,
#itm-wrap .itm-filters select:focus {
  outline: none;
  border-color: var(--c-accent2);
  background: #fff;
  box-shadow: 0 0 0 3px rgba(37,99,235,.1);
}
#itm-wrap #itmQ     { width: 150px; }
#itm-wrap #itmMinId { width: 80px; }
#itm-wrap #itmType,
#itm-wrap #itmInShop,
#itm-wrap #itmIsSell { width: 145px; }
#itm-wrap .itm-filters .btn-search {
  background: var(--c-accent2);
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 6px 14px;
  font-size: 12.5px;
  font-weight: 600;
  cursor: pointer;
  transition: background .15s;
  white-space: nowrap;
  flex-shrink: 0;
}
#itm-wrap .itm-filters .btn-search:hover { background: #1d4ed8; }
#itm-wrap .itm-filters .btn-add {
  background: var(--c-accent);
  color: #fff;
  border: none;
  border-radius: 6px;
  padding: 6px 14px;
  font-size: 12.5px;
  font-weight: 700;
  cursor: pointer;
  margin-left: auto;
  transition: background .15s;
  white-space: nowrap;
  flex-shrink: 0;
}
#itm-wrap .itm-filters .btn-add:hover { background: #b45309; }

/* Stats badges */
#itm-wrap .itm-stats {
  display: flex;
  gap: 8px;
  flex-wrap: wrap;
  margin-bottom: 14px;
}
#itm-wrap .stat-badge {
  display: flex;
  align-items: center;
  gap: 6px;
  background: #fff;
  border: 1px solid var(--c-border);
  border-radius: 8px;
  padding: 5px 12px;
  font-size: 12px;
  color: var(--c-muted);
  box-shadow: 0 1px 2px rgba(0,0,0,.04);
}
#itm-wrap .stat-badge b { color: var(--c-text); font-size: 13px; }
#itm-wrap .stat-badge .dot {
  width: 8px; height: 8px; border-radius: 50%;
  display: inline-block;
}

/* Item grid */
#itm-wrap .itm-grid {
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(210px, 1fr));
  gap: 12px;
}

/* Item card */
#itm-wrap .itm-card {
  background: #fff;
  border: 1px solid var(--c-border);
  border-radius: 10px;
  overflow: hidden;
  position: relative;
  transition: border-color .2s, box-shadow .2s, transform .15s;
  cursor: pointer;
}
#itm-wrap .itm-card:hover {
  border-color: var(--c-accent2);
  box-shadow: 0 4px 16px rgba(37,99,235,.12);
  transform: translateY(-2px);
}

/* Status ribbon */
#itm-wrap .itm-ribbon {
  position: absolute;
  top: 0; right: 0;
  font-size: 9px;
  font-weight: 700;
  letter-spacing: .5px;
  padding: 3px 9px;
  border-radius: 0 10px 0 8px;
  text-transform: uppercase;
}
#itm-wrap .ribbon-selling { background: #16a34a; color: #fff; }
#itm-wrap .ribbon-paused  { background: #dc2626; color: #fff; }
#itm-wrap .ribbon-noshop  { background: #e2e8f0; color: #94a3b8; }

/* Icon area */
#itm-wrap .itm-icon-wrap {
  display: flex;
  justify-content: center;
  align-items: center;
  height: 100px;
  background: linear-gradient(135deg, #eef2ff 0%, #f0f9ff 100%);
  border-bottom: 1px solid var(--c-border);
  position: relative;
}
#itm-wrap .itm-icon-wrap img {
  max-width: 72px;
  max-height: 72px;
  image-rendering: pixelated;
  filter: drop-shadow(0 2px 5px rgba(0,0,0,.18));
}
#itm-wrap .itm-icon-wrap .icon-id {
  position: absolute;
  bottom: 4px; left: 7px;
  font-size: 9px;
  color: #94a3b8;
}

/* Card body */
#itm-wrap .itm-body {
  padding: 10px 12px 8px;
}
#itm-wrap .itm-name {
  font-size: 13px;
  font-weight: 700;
  color: #0f172a;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-bottom: 2px;
}
#itm-wrap .itm-desc {
  font-size: 11px;
  color: #94a3b8;
  white-space: nowrap;
  overflow: hidden;
  text-overflow: ellipsis;
  margin-bottom: 8px;
}
#itm-wrap .itm-meta {
  display: flex;
  flex-wrap: wrap;
  gap: 4px;
  margin-bottom: 8px;
}
#itm-wrap .meta-tag {
  font-size: 10px;
  padding: 2px 6px;
  border-radius: 4px;
  border: 1px solid #e2e8f0;
  color: #64748b;
  background: #f8fafc;
}
#itm-wrap .meta-tag.gold  { border-color: #fcd34d; color: #92400e; background: #fffbeb; }
#itm-wrap .meta-tag.gem   { border-color: #c4b5fd; color: #5b21b6; background: #f5f3ff; }
#itm-wrap .meta-tag.type  { border-color: #bfdbfe; color: #1e40af; background: #eff6ff; }
#itm-wrap .meta-tag.id    { border-color: #e2e8f0; color: #94a3b8; background: #f8fafc; }

/* Shop info */
#itm-wrap .itm-shop-info {
  border-top: 1px solid #f1f5f9;
  margin-top: 4px;
  padding-top: 7px;
  font-size: 11px;
  display: flex;
  justify-content: space-between;
  align-items: center;
}
#itm-wrap .shop-cost {
  font-weight: 700;
  color: #b45309;
}
#itm-wrap .shop-cost .cost-type {
  font-weight: 400;
  font-size: 10px;
  color: #94a3b8;
  margin-left: 2px;
}
#itm-wrap .shop-cost-item {
  display: flex;
  align-items: center;
  gap: 5px;
  font-weight: 700;
  color: #0369a1;
}
#itm-wrap .shop-cost-item img {
  width: 22px;
  height: 22px;
  image-rendering: pixelated;
  border-radius: 3px;
  background: #e0f2fe;
  padding: 1px;
}
#itm-wrap .shop-cost-item .cost-qty {
  font-size: 13px;
  color: #0369a1;
}
#itm-wrap .shop-cost-item .cost-label {
  font-size: 10.5px;
  font-weight: 600;
  color: #0369a1;
  max-width: 110px;
  overflow: hidden;
  text-overflow: ellipsis;
  white-space: nowrap;
}
#itm-wrap .shop-status-pill {
  font-size: 10px;
  font-weight: 600;
  padding: 2px 8px;
  border-radius: 20px;
}
#itm-wrap .pill-selling { background: #dcfce7; color: #15803d; }
#itm-wrap .pill-paused  { background: #fee2e2; color: #b91c1c; }
#itm-wrap .pill-noshop  { background: #f1f5f9; color: #94a3b8; }

/* Card footer actions */
#itm-wrap .itm-footer {
  display: flex;
  gap: 6px;
  padding: 8px 12px;
  border-top: 1px solid #f1f5f9;
  background: #fafafa;
}
#itm-wrap .itm-footer button {
  flex: 1;
  font-size: 11px;
  padding: 5px 0;
  border: 1px solid #e2e8f0;
  border-radius: 5px;
  background: #fff;
  color: #64748b;
  cursor: pointer;
  transition: all .15s;
  font-weight: 500;
}
#itm-wrap .itm-footer button:hover {
  background: var(--c-accent2);
  border-color: var(--c-accent2);
  color: #fff;
}

/* Pagination */
#itm-wrap .itm-pagination {
  display: flex;
  align-items: center;
  justify-content: center;
  gap: 6px;
  margin-top: 20px;
  flex-wrap: wrap;
}
#itm-wrap .page-btn {
  background: #fff;
  border: 1px solid #d1d5db;
  color: #374151;
  border-radius: 6px;
  padding: 5px 11px;
  font-size: 12px;
  cursor: pointer;
  transition: all .15s;
}
#itm-wrap .page-btn:hover { border-color: var(--c-accent2); color: var(--c-accent2); background: #eff6ff; }
#itm-wrap .page-btn.active { background: var(--c-accent2); border-color: var(--c-accent2); color: #fff; }
#itm-wrap .page-btn:disabled { opacity: .35; cursor: not-allowed; }
#itm-wrap .page-select {
  background: #fff;
  border: 1px solid #d1d5db;
  color: #374151;
  border-radius: 6px;
  padding: 5px 8px;
  font-size: 12px;
}

/* Empty / loading */
#itm-wrap .itm-empty {
  text-align: center;
  padding: 60px 20px;
  color: #94a3b8;
  font-size: 14px;
}
#itm-wrap .itm-loading {
  text-align: center;
  padding: 60px 20px;
  color: #94a3b8;
}
#itm-wrap .spinner {
  width: 32px; height: 32px;
  border: 3px solid #e2e8f0;
  border-top-color: #2563eb;
  border-radius: 50%;
  animation: spin .7s linear infinite;
  margin: 0 auto 12px;
}
@keyframes spin { to { transform: rotate(360deg); } }

/* Modal overrides */
#itmModal .modal-content {
  background: #fff;
  border: 1px solid #e2e8f0;
  color: #1e293b;
  box-shadow: 0 20px 60px rgba(0,0,0,.15);
}
#itmModal .modal-header {
  border-bottom: 1px solid #f1f5f9;
  background: #f8fafc;
}
#itmModal .modal-footer {
  border-top: 1px solid #f1f5f9;
  background: #f8fafc;
}
#itmModal .modal-title { color: #0f172a; font-size: 15px; }
#itmModal .btn-close { filter: none; }
#itmModal .form-label { font-size: 12px; color: #475569; margin-bottom: 4px; font-weight: 500; }
#itmModal .form-control, #itmModal .form-select {
  background: #fff;
  border: 1px solid #d1d5db;
  color: #1e293b;
  font-size: 13px;
}
#itmModal .form-control:focus, #itmModal .form-select:focus {
  border-color: #2563eb;
  box-shadow: 0 0 0 3px rgba(37,99,235,.1);
  background: #fff;
  color: #1e293b;
}
#itmModal .section-title {
  font-size: 10.5px;
  font-weight: 700;
  letter-spacing: .8px;
  text-transform: uppercase;
  color: #94a3b8;
  margin: 14px 0 8px;
  border-bottom: 1px solid #f1f5f9;
  padding-bottom: 6px;
}
#itmModal .preview-icon {
  width: 64px; height: 64px;
  object-fit: contain;
  image-rendering: pixelated;
  background: #eef2ff;
  border: 1px solid #c7d2fe;
  border-radius: 8px;
  padding: 4px;
}
</style>

<div id="content" class="app-content">
<div class="row">
<div class="col-xl-12 mb-3">
<div class="card">
<div class="card-header d-flex justify-content-between align-items-center">
  <h4 class="card-title mb-0"><i class="fas fa-database me-2 text-primary"></i>Quản lý Item Template</h4>
</div>
<div class="card-body">
<div id="itm-wrap">
  <!-- ===== FILTERS ===== -->
  <div class="itm-filters">
    <input type="text" id="itmQ" placeholder="Tìm ID hoặc tên...">
    <input type="number" id="itmMinId" placeholder="Từ ID" value="0" min="0">
    <select id="itmType">
      <option value="">Tất cả TYPE</option>
      <option value="0">0 - Áo</option>
      <option value="1">1 - Quần</option>
      <option value="2">2 - Giày</option>
      <option value="3">3 - Mũ</option>
      <option value="4">4 - Rada</option>
      <option value="5">5 - Cánh</option>
      <option value="6">6 - Đậu thần</option>
      <option value="7">7 - Vũ khí</option>
      <option value="12">12 - Ngọc Rồng</option>
      <option value="75">75 - Mặc định</option>
    </select>
    <select id="itmInShop">
      <option value="">Tất cả (shop)</option>
      <option value="1">✅ Có trong shop</option>
      <option value="0">❌ Chưa có trong shop</option>
    </select>
    <select id="itmIsSell">
      <option value="">Tất cả (bán)</option>
      <option value="1">🟢 Đang bán (isSell=1)</option>
      <option value="0">🔴 Ngừng bán (isSell=0)</option>
    </select>
    <button class="btn-search" onclick="itmLoad(1)"><i class="fas fa-search"></i> Tìm</button>
    <button class="btn-add" onclick="itmShowForm()"><i class="fas fa-plus"></i> Thêm item</button>
  </div>

  <!-- ===== STATS ===== -->
  <div class="itm-stats" id="itmStats"></div>

  <!-- ===== GRID ===== -->
  <div id="itmGrid"></div>

  <!-- ===== PAGINATION ===== -->
  <div class="itm-pagination" id="itmPager"></div>
</div><!-- /itm-wrap -->
</div><!-- /card-body -->
</div><!-- /card -->
</div><!-- /col -->
</div><!-- /row -->
</div><!-- /app-content -->

<!-- ===== MODAL ===== -->
<div class="modal fade" id="itmModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title" id="itmModalTitle">
          <i class="fas fa-database me-2" style="color:#3b82f6"></i>Thêm / Sửa Item Template
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" style="padding:20px 24px">
        <form id="itmForm">
          <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrf_token); ?>">
          <input type="hidden" name="id" id="itF_id">

          <div class="section-title">Thông tin cơ bản</div>
          <div class="row g-2">
            <div class="col-md-2">
              <label class="form-label">ID (tự tăng nếu trống)</label>
              <input type="number" class="form-control" name="id_display" id="itF_id_display"
                     placeholder="auto">
            </div>
            <div class="col-md-2">
              <label class="form-label">TYPE <span style="color:#ef4444">*</span></label>
              <input type="number" class="form-control" name="TYPE" id="itF_type" required>
            </div>
            <div class="col-md-2">
              <label class="form-label">gender <span style="color:#ef4444">*</span></label>
              <input type="number" class="form-control" name="gender" id="itF_gender" required>
            </div>
            <div class="col-md-6">
              <label class="form-label">NAME <span style="color:#ef4444">*</span></label>
              <input type="text" class="form-control" name="NAME" id="itF_name" required>
            </div>
            <div class="col-md-12">
              <label class="form-label">description</label>
              <input type="text" class="form-control" name="description" id="itF_desc">
            </div>
          </div>

          <div class="section-title">Icon & Trang bị</div>
          <div class="row g-2 align-items-end">
            <div class="col-md-2">
              <label class="form-label">icon_id</label>
              <input type="number" class="form-control" name="icon_id" id="itF_icon"
                     oninput="itmPreviewIcon(this.value)">
            </div>
            <div class="col-md-1" style="padding-bottom:6px">
              <img id="itmIconPreview" class="preview-icon"
                   src="/assets/frontend/home/v1/images/x3/0.png"
                   onerror="this.src=''" alt="icon">
            </div>
            <div class="col-md-2">
              <label class="form-label">part</label>
              <input type="number" class="form-control" name="part" id="itF_part">
            </div>
            <div class="col-md-2">
              <label class="form-label">is_up_to_up</label>
              <input type="number" class="form-control" name="is_up_to_up" id="itF_isup">
            </div>
            <div class="col-md-2">
              <label class="form-label">power_require</label>
              <input type="number" class="form-control" name="power_require" id="itF_power">
            </div>
          </div>

          <div class="section-title">Giá & Chỉ số</div>
          <div class="row g-2">
            <div class="col-md-2">
              <label class="form-label">gold</label>
              <input type="number" class="form-control" name="gold" id="itF_gold">
            </div>
            <div class="col-md-2">
              <label class="form-label">gem</label>
              <input type="number" class="form-control" name="gem" id="itF_gem">
            </div>
            <div class="col-md-2">
              <label class="form-label">head</label>
              <input type="number" class="form-control" name="head" id="itF_head">
            </div>
            <div class="col-md-2">
              <label class="form-label">body</label>
              <input type="number" class="form-control" name="body" id="itF_body">
            </div>
            <div class="col-md-2">
              <label class="form-label">leg</label>
              <input type="number" class="form-control" name="leg" id="itF_leg">
            </div>
          </div>
        </form>
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary btn-sm" data-bs-dismiss="modal">Hủy</button>
        <button type="button" class="btn btn-primary btn-sm" onclick="itmSave()">
          <i class="fas fa-save me-1"></i>Lưu
        </button>
      </div>
    </div>
  </div>
</div>

<script>
(function () {
  const ICON_BASE = '/assets/frontend/home/v1/images/x3/';
  let _page = 1, _total = 0, _perPage = 30;

  /* ===== LOAD ===== */
  window.itmLoad = function (p) {
    _page = p || 1;
    const params = new URLSearchParams({
      q:       document.getElementById('itmQ').value.trim(),
      min_id:  document.getElementById('itmMinId').value || 0,
      type:    document.getElementById('itmType').value,
      in_shop: document.getElementById('itmInShop').value,
      is_sell: document.getElementById('itmIsSell').value,
      page:    _page,
    });

    const grid = document.getElementById('itmGrid');
    grid.innerHTML = '<div class="itm-loading"><div class="spinner"></div>Đang tải...</div>';
    document.getElementById('itmPager').innerHTML = '';
    document.getElementById('itmStats').innerHTML = '';

    fetch('/ajax/admin/item_template/list.php?' + params)
      .then(r => r.json())
      .then(d => {
        if (!d.status) {
          grid.innerHTML = '<div class="itm-empty"><i class="fas fa-box-open fa-2x mb-2"></i><br>Không có dữ liệu</div>';
          return;
        }
        _total   = d.total;
        _perPage = d.per_page;
        renderStats(d);
        renderGrid(d.items);
        renderPager(d.page, d.per_page, d.total);
      })
      .catch(() => {
        grid.innerHTML = '<div class="itm-empty text-danger">Lỗi kết nối server</div>';
      });
  };

  /* ===== STATS ===== */
  function renderStats(d) {
    const total   = d.total;
    const selling = d.total_selling;
    const paused  = d.total_paused;
    const noShop  = d.total_noshop;

    document.getElementById('itmStats').innerHTML = `
      <div class="stat-badge"><span class="dot" style="background:#3b82f6"></span>Tổng kết quả: <b style="color:#2563eb">${total}</b></div>
      <div class="stat-badge"><span class="dot" style="background:#16a34a"></span>Đang bán: <b style="color:#16a34a">${selling}</b></div>
      <div class="stat-badge"><span class="dot" style="background:#dc2626"></span>Ngừng bán: <b style="color:#dc2626">${paused}</b></div>
      <div class="stat-badge"><span class="dot" style="background:#6b7280"></span>Chưa trong shop: <b style="color:#6b7280">${noShop}</b></div>
    `;
  }

  /* ===== GRID ===== */
  function renderGrid(items) {
    const grid = document.getElementById('itmGrid');
    if (!items.length) {
      grid.innerHTML = '<div class="itm-empty"><i class="fas fa-box-open fa-2x mb-2"></i><br>Không tìm thấy vật phẩm nào</div>';
      return;
    }
    grid.innerHTML = '<div class="itm-grid">' + items.map(it => cardHtml(it)).join('') + '</div>';
  }

  function cardHtml(it) {
    // ribbon
    let ribbonCls = 'ribbon-noshop', ribbonTxt = 'Chưa có';
    if (it.in_shop == 1) {
      if (it.shop_is_sell == 1) { ribbonCls = 'ribbon-selling'; ribbonTxt = '● Đang bán'; }
      else                       { ribbonCls = 'ribbon-paused';  ribbonTxt = '● Ngừng bán'; }
    }

    // icon
    const iconSrc = `${ICON_BASE}${it.icon_id || 0}.png`;

    // shop info row
    let shopRow = '';
    if (it.in_shop == 1) {
      const pillCls = it.shop_is_sell == 1 ? 'pill-selling' : 'pill-paused';
      const pillTxt = it.shop_is_sell == 1 ? '🟢 Đang bán' : '🔴 Ngừng bán';
      const iconSpec  = parseInt(it.shop_icon_spec) || 0;
      const typeSell  = parseInt(it.shop_type_sell);

      let costHtml = '';
      if (iconSpec !== 0) {
        // Đổi bằng vật phẩm — icon_spec là icon của vật phẩm trao đổi
        const specIconSrc = `${ICON_BASE}${iconSpec}.png`;
        const costQty = Number(it.shop_cost).toLocaleString('vi-VN');
        const specName = it.shop_spec_name || `icon#${iconSpec}`;
        costHtml = `<span class="shop-cost-item">
          <img src="${specIconSrc}" onerror="this.style.opacity=0.3" title="${esc(it.shop_spec_name)}">
          <span class="cost-qty">x${costQty}</span>
          <span class="cost-label">${esc(specName)}</span>
        </span>`;
      } else if (typeSell === 1) {
        // Ngọc
        const costFmt = Number(it.shop_cost).toLocaleString('vi-VN');
        costHtml = `<span class="shop-cost">💎 ${costFmt}<span class="cost-type">ngọc</span></span>`;
      } else {
        // Vàng (type_sell == 0 hoặc mặc định)
        const costFmt = Number(it.shop_cost).toLocaleString('vi-VN');
        costHtml = `<span class="shop-cost">🪙 ${costFmt}<span class="cost-type">vàng</span></span>`;
      }

      shopRow = `
        <div class="itm-shop-info">
          ${costHtml}
          <span class="shop-status-pill ${pillCls}">${pillTxt}</span>
        </div>`;
    } else {
      shopRow = `
        <div class="itm-shop-info">
          <span style="font-size:11px;color:var(--c-muted)">Chưa có trong shop</span>
        </div>`;
    }

    const genderMap = { 0: 'Trái đất', 1: 'Namec', 2: 'Xayda', 3: '◆ All' };
    const genderLabel = genderMap[it.gender] || it.gender;

    return `
    <div class="itm-card" onclick='itmShowForm(${JSON.stringify(it)})'>
      <span class="itm-ribbon ${ribbonCls}">${ribbonTxt}</span>
      <div class="itm-icon-wrap">
        <img src="${iconSrc}" alt="icon" onerror="this.style.opacity=0.2">
        <span class="icon-id">icon#${it.icon_id}</span>
      </div>
      <div class="itm-body">
        <div class="itm-name" title="${esc(it.NAME)}">${esc(it.NAME)}</div>
        <div class="itm-desc" title="${esc(it.description)}">${esc(it.description) || '—'}</div>
        <div class="itm-meta">
          <span class="meta-tag id">#${it.id}</span>
          <span class="meta-tag type">T${it.TYPE}</span>
          <span class="meta-tag">${genderLabel}</span>
          ${it.gold > 0 ? `<span class="meta-tag gold">🪙 ${Number(it.gold).toLocaleString('vi-VN')}</span>` : ''}
          ${it.gem  > 0 ? `<span class="meta-tag gem">💎 ${Number(it.gem).toLocaleString('vi-VN')}</span>`  : ''}
        </div>
        ${shopRow}
      </div>
      <div class="itm-footer" onclick="event.stopPropagation()">
        <button onclick='itmShowForm(${JSON.stringify(it)})'><i class="fas fa-edit me-1"></i>Sửa</button>
      </div>
    </div>`;
  }

  function esc(s) {
    if (!s) return '';
    return String(s).replace(/&/g,'&amp;').replace(/</g,'&lt;').replace(/>/g,'&gt;').replace(/"/g,'&quot;');
  }

  /* ===== PAGINATION ===== */
  function renderPager(page, perPage, total) {
    const totalPages = Math.max(1, Math.ceil(total / perPage));
    let opts = '';
    for (let i = 1; i <= totalPages; i++) opts += `<option value="${i}" ${i === page ? 'selected' : ''}>${i}</option>`;

    const pager = document.getElementById('itmPager');
    pager.innerHTML = `
      <button class="page-btn" onclick="itmLoad(1)" ${page<=1?'disabled':''}>««</button>
      <button class="page-btn" onclick="itmLoad(${page-1})" ${page<=1?'disabled':''}>«</button>
      <span style="font-size:12px;color:#64748b">Trang</span>
      <select class="page-select" onchange="itmLoad(parseInt(this.value))">${opts}</select>
      <span style="font-size:12px;color:#64748b">/ ${totalPages}</span>
      <button class="page-btn" onclick="itmLoad(${page+1})" ${page>=totalPages?'disabled':''}>»</button>
      <button class="page-btn" onclick="itmLoad(${totalPages})" ${page>=totalPages?'disabled':''}>»»</button>
    `;
  }

  /* ===== FORM ===== */
  window.itmShowForm = function (it) {
    document.getElementById('itmForm').reset();
    document.getElementById('itmModalTitle').innerHTML =
      it ? `<i class="fas fa-edit me-2" style="color:#e8a020"></i>Sửa Item #${it.id}`
         : `<i class="fas fa-plus me-2" style="color:#3b82f6"></i>Thêm Item mới`;

    const f = v => it?.[v] ?? '';
    document.getElementById('itF_id').value         = f('id');
    document.getElementById('itF_id_display').value = f('id');
    document.getElementById('itF_type').value       = f('TYPE');
    document.getElementById('itF_gender').value     = f('gender');
    document.getElementById('itF_name').value       = f('NAME');
    document.getElementById('itF_desc').value       = f('description');
    document.getElementById('itF_icon').value       = f('icon_id');
    document.getElementById('itF_part').value       = f('part');
    document.getElementById('itF_isup').value       = f('is_up_to_up');
    document.getElementById('itF_power').value      = f('power_require');
    document.getElementById('itF_gold').value       = f('gold');
    document.getElementById('itF_gem').value        = f('gem');
    document.getElementById('itF_head').value       = it?.head ?? -1;
    document.getElementById('itF_body').value       = it?.body ?? -1;
    document.getElementById('itF_leg').value        = it?.leg  ?? -1;

    itmPreviewIcon(f('icon_id'));
    new bootstrap.Modal(document.getElementById('itmModal')).show();
  };

  window.itmPreviewIcon = function (iconId) {
    const img = document.getElementById('itmIconPreview');
    if (!img) return;
    img.src = `${ICON_BASE}${iconId || 0}.png`;
  };

  /* ===== SAVE ===== */
  window.itmSave = function () {
    // sync hidden id field with visible one
    document.getElementById('itF_id').value = document.getElementById('itF_id_display').value;

    const fd = new FormData(document.getElementById('itmForm'));
    // remove display-only field
    fd.delete('id_display');

    fetch('/ajax/admin/item_template/save.php', { method: 'POST', body: fd })
      .then(async r => {
        if (!r.ok) {
          const t = await r.text();
          Swal.fire('Lỗi', t || `Lỗi server (${r.status})`, 'error');
          throw new Error('HTTP ' + r.status);
        }
        return r.json();
      })
      .then(d => {
        if (!d) return;
        if (d.status) {
          Swal.fire({ icon: 'success', title: 'Thành công', text: d.message, timer: 1500, showConfirmButton: false });
          bootstrap.Modal.getInstance(document.getElementById('itmModal')).hide();
          itmLoad(_page);
        } else {
          Swal.fire('Lỗi', (d.message || 'Không thể lưu') + (d.error ? `<br><small>${d.error}</small>` : ''), 'error');
        }
      })
      .catch(e => Swal.fire('Lỗi kết nối', e.message, 'error'));
  };

  /* enter to search */
  document.getElementById('itmQ').addEventListener('keydown', e => { if (e.key === 'Enter') itmLoad(1); });

  /* init */
  itmLoad(1);
})();
</script>