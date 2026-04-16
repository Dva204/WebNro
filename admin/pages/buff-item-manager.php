<?php
if (!$user['is_admin']) {
  echo '<div class="alert alert-danger">Bạn không có quyền truy cập!</div>';
  exit;
}
if (!$user['is_super_admin']) {
  echo '<div class="alert alert-danger">Bạn không có quyền buff item!</div>';
  exit;
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$topNapBuff = $topPowerBuff = $topTaskBuff = [];

try {
    $stmt = $pdo->prepare("
        SELECT p.id as player_id, p.name as player_name, COALESCE(a.tongnap,0) as danap
        FROM account a JOIN player p ON a.id = p.account_id
        WHERE a.ban=0 AND a.is_admin=0
        ORDER BY a.tongnap DESC LIMIT 10
    ");
    $stmt->execute();
    $topNapBuff = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e){}

try {
    $stmt = $pdo->prepare("
        SELECT p.id as player_id, p.name as player_name,
               CAST(JSON_EXTRACT(p.data_point,'\$[1]') AS UNSIGNED) as power
        FROM account a JOIN player p ON a.id = p.account_id
        WHERE a.ban=0 AND a.is_admin=0
          AND p.data_point IS NOT NULL AND p.data_point!=''
        ORDER BY power DESC LIMIT 10
    ");
    $stmt->execute();
    $topPowerBuff = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e){}

try {
    $stmt = $pdo->prepare("
        SELECT p.id as player_id, p.name as player_name,
               CAST(JSON_EXTRACT(p.data_task,'\$[0]') AS UNSIGNED) as task_main,
               CAST(JSON_EXTRACT(p.data_task,'\$[1]') AS UNSIGNED) as task_sub,
               CAST(JSON_EXTRACT(p.data_task,'\$[2]') AS UNSIGNED) as task_rate
        FROM account a JOIN player p ON a.id = p.account_id
        WHERE a.ban=0 AND a.is_admin=0
          AND p.data_task IS NOT NULL AND p.data_task!=''
        ORDER BY task_main DESC, task_sub DESC, task_rate DESC,
                 CAST(JSON_EXTRACT(p.data_point,'\$[1]') AS UNSIGNED) DESC
        LIMIT 10
    ");
    $stmt->execute();
    $topTaskBuff = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch(Exception $e){}

function rankIcon2($i){
    if($i==0) return '🥇';
    if($i==1) return '🥈';
    if($i==2) return '🥉';
    return '#'.($i+1);
}
?>

<style>
@import url('https://fonts.googleapis.com/css2?family=Rajdhani:wght@500;600;700&family=DM+Sans:wght@400;500&display=swap');

/* ── Variables scoped to bxh-manager only ── */
#bxh-manager {
  --gold: #e67e00;
  --gold-dim: #b86200;
  --gold-light: #fff3e0;
  --bg-card: #ffffff;
  --bg-inner: #f8f9fa;
  --bg-item: #ffffff;
  --border: #e0e5ec;
  --border-gold: #f5a62366;
  --text: #1a2030;
  --text-dim: #6c757d;
  --danger: #dc3545;
  --success: #198754;
  --radius: 10px;
  font-family:'DM Sans',sans-serif;
  color:var(--text);
}

/* ── Toast ── */
.bxh-toast{position:fixed;top:22px;right:22px;z-index:9999;
  background:#fff;border:1px solid var(--border-gold);border-radius:8px;
  box-shadow:0 8px 32px rgba(0,0,0,.12);
  padding:12px 18px;min-width:280px;animation:bxhToastIn .25s cubic-bezier(.17,.67,.35,1.2)}
.bxh-toast-content{display:flex;align-items:center;gap:10px;font-size:13px;font-weight:500;color:var(--text)}
@keyframes bxhToastIn{from{transform:translateX(110%) scale(.9);opacity:0}to{transform:none;opacity:1}}
.bxh-toast.out{animation:bxhToastOut .2s ease-in forwards}
@keyframes bxhToastOut{to{transform:translateX(110%);opacity:0}}

/* ── Card wrapper ── */
.bxh-card{background:var(--bg-card);border:1px solid var(--border);border-radius:var(--radius);
  box-shadow:0 2px 12px rgba(0,0,0,.07);overflow:hidden}

/* ── Card header ── */
.bxh-card-header{
  display:flex;align-items:center;justify-content:space-between;
  padding:16px 24px;
  background:linear-gradient(90deg,var(--gold-light) 0%,#fff 60%);
  border-bottom:1px solid var(--border-gold);
}
.bxh-card-title{
  font-family:'Rajdhani',sans-serif;font-size:20px;font-weight:700;
  letter-spacing:.5px;color:var(--gold);
  display:flex;align-items:center;gap:10px;
}
.bxh-card-title i{font-size:18px}
.bxh-notice{
  background:var(--gold-light);border:1px solid var(--border-gold);
  border-radius:7px;padding:9px 14px;font-size:12px;color:#7a5500;
  margin:18px 24px 0;
}
.bxh-notice code{color:var(--gold);background:rgba(230,126,0,.1);border-radius:3px;padding:1px 5px}

/* ── Tab nav ── */
.bxh-tab-nav{display:flex;gap:4px;padding:16px 24px 0}
.bxh-tab-btn{
  padding:9px 20px;font-family:'Rajdhani',sans-serif;font-size:14px;font-weight:600;
  letter-spacing:.3px;border:1px solid transparent;border-radius:7px 7px 0 0;
  background:transparent;color:var(--text-dim);cursor:pointer;transition:.2s;
  position:relative;bottom:-1px;
}
.bxh-tab-btn:hover{color:var(--text);background:rgba(0,0,0,.03)}
.bxh-tab-btn.active{
  color:var(--gold);background:var(--bg-inner);
  border-color:var(--border-gold) var(--border-gold) var(--bg-inner);
}
.bxh-tab-body{
  border-top:1px solid var(--border-gold);
  padding:20px 24px;background:var(--bg-inner);
}
.bxh-pane{display:none}
.bxh-pane.active{display:block}

/* ── Action buttons row ── */
.bxh-actions{display:flex;gap:8px;margin-bottom:16px}
.bxh-btn-send{
  font-family:'Rajdhani',sans-serif;font-size:14px;font-weight:700;letter-spacing:.4px;
  background:linear-gradient(135deg,var(--gold),var(--gold-dim));color:#fff;
  border:none;border-radius:7px;padding:9px 22px;cursor:pointer;transition:.2s;
  display:flex;align-items:center;gap:7px;
}
.bxh-btn-send:hover{filter:brightness(1.08);transform:translateY(-1px);box-shadow:0 4px 14px rgba(230,126,0,.3)}
.bxh-btn-fill{
  font-family:'Rajdhani',sans-serif;font-size:13px;font-weight:600;
  background:#fff;color:var(--text-dim);border:1px solid var(--border);
  border-radius:7px;padding:9px 18px;cursor:pointer;transition:.2s;
  display:flex;align-items:center;gap:6px;
}
.bxh-btn-fill:hover{color:var(--text);border-color:#adb5bd;background:#f8f9fa}

/* ── Rank block ── */
.rank-block{
  border:1px solid var(--border);border-radius:8px;margin-bottom:8px;
  overflow:hidden;background:#fff;transition:border-color .2s;box-shadow:0 1px 4px rgba(0,0,0,.05);
}
.rank-block:hover{border-color:#adb5bd}

.rank-block-header{
  display:flex;justify-content:space-between;align-items:center;
  padding:9px 14px;
  background:#f8f9fa;
  border-bottom:1px solid var(--border);
}
.rank-block.top1 .rank-block-header{background:linear-gradient(90deg,#fff8e1,#f8f9fa)}
.rank-block.top2 .rank-block-header{background:linear-gradient(90deg,#f5f5f5,#f8f9fa)}
.rank-block.top3 .rank-block-header{background:linear-gradient(90deg,#fdf3e7,#f8f9fa)}

.rank-block-title{display:flex;align-items:center;gap:10px}
.rank-lbl{font-size:16px;min-width:28px;text-align:center}
.rank-name{font-family:'Rajdhani',sans-serif;font-size:15px;font-weight:700;color:var(--text)}
.rank-meta{font-size:11px;color:var(--text-dim);font-weight:500}

.rank-block-body{padding:10px 14px;background:#fff}

.bxh-add-item-btn{
  font-size:12px;font-weight:600;color:var(--success);
  background:rgba(25,135,84,.06);border:1px solid rgba(25,135,84,.2);
  border-radius:5px;padding:5px 12px;cursor:pointer;transition:.2s;
  display:flex;align-items:center;gap:5px;
}
.bxh-add-item-btn:hover{background:rgba(25,135,84,.12);border-color:rgba(25,135,84,.4)}

/* ── Item card ── */
.bxh-item-card{
  background:#f8f9fa;border:1px solid var(--border);
  border-radius:7px;padding:10px 12px;margin-bottom:8px;
  transition:border-color .2s;
}
.bxh-item-card:hover{border-color:#adb5bd}

.bxh-item-top{display:flex;align-items:center;gap:8px;margin-bottom:8px}
.bxh-item-picker{
  flex:1;display:flex;align-items:center;gap:0;
  background:#fff;border:1px solid var(--border);border-radius:6px;overflow:hidden;
}
.bxh-item-picker input{
  flex:1;background:transparent;border:none;color:var(--text);font-size:12px;
  padding:6px 10px;cursor:pointer;outline:none;
}
.bxh-item-picker input::placeholder{color:#adb5bd}
.bxh-item-picker button{
  background:#f8f9fa;border:none;border-left:1px solid var(--border);
  color:var(--text-dim);padding:6px 10px;cursor:pointer;transition:.2s;
}
.bxh-item-picker button:hover{background:#e9ecef;color:var(--text)}
.bxh-qty-input{
  width:110px;background:#fff;border:1px solid var(--border);
  border-radius:6px;color:var(--text);font-size:12px;padding:6px 10px;outline:none;
  text-align:right;
}
.bxh-qty-input:focus{border-color:var(--gold);box-shadow:0 0 0 2px rgba(230,126,0,.12)}
.bxh-del-btn{
  background:rgba(220,53,69,.06);border:1px solid rgba(220,53,69,.2);
  color:var(--danger);border-radius:6px;padding:6px 9px;cursor:pointer;transition:.2s;
}
.bxh-del-btn:hover{background:rgba(220,53,69,.12);border-color:rgba(220,53,69,.4)}

/* ── Options row ── */
.bxh-opts-row{display:flex;align-items:center;flex-wrap:wrap;gap:5px}
.bxh-opts-label{font-size:11px;color:var(--text-dim);white-space:nowrap}
.bxh-opt-badge{
  display:inline-flex;align-items:center;gap:4px;
  background:var(--gold-light);border:1px solid var(--border-gold);
  border-radius:5px;padding:3px 7px;font-size:11px;color:var(--gold);font-weight:600;
}
.bxh-opt-param{
  width:64px;background:transparent;border:none;border-bottom:1px solid var(--border-gold);
  color:var(--gold);font-size:11px;text-align:center;outline:none;padding:0 2px;
}
.bxh-opt-del{cursor:pointer;color:#adb5bd;font-size:13px;line-height:1;margin-left:2px;transition:.15s}
.bxh-opt-del:hover{color:var(--danger)}
.bxh-add-opt-btn{
  font-size:11px;font-weight:600;color:var(--gold);
  background:var(--gold-light);border:1px dashed var(--border-gold);
  border-radius:5px;padding:3px 9px;cursor:pointer;transition:.2s;
  display:inline-flex;align-items:center;gap:4px;
}
.bxh-add-opt-btn:hover{background:#ffe0b2;border-style:solid}

.bxh-empty{color:var(--text-dim);font-size:12px;padding:6px 2px;font-style:italic}
.bxh-hint{font-size:11px;color:var(--text-dim);margin-bottom:10px}
.bxh-hint code{color:var(--gold);background:var(--gold-light);border-radius:3px;padding:1px 4px}

/* ── Responsive ── */
@media(max-width:576px){
  .bxh-tab-body{padding:14px}
  .bxh-item-top{flex-wrap:wrap}
  .bxh-qty-input{width:80px}
}
/* ── Modal light override ── */
#optionSearchModal .modal-content,
#itemSearchModal .modal-content {
  border:1px solid var(--border-gold);border-radius:10px;
}
#optionSearchModal .modal-header,
#itemSearchModal .modal-header { border-bottom:1px solid var(--border-gold); }
#optionSearchModal .modal-title,
#itemSearchModal .modal-title {
  font-family:'Rajdhani',sans-serif;font-size:17px;font-weight:700;color:var(--gold);
}
.modal-pick-btn {
  font-family:'Rajdhani',sans-serif;font-size:12px;font-weight:700;
  background:#0d6efd;
  color:#fff;border:none;border-radius:5px;padding:4px 14px;cursor:pointer;transition:.15s;
}
.modal-pick-btn:hover{background:#0b5ed7;}
</style>

<div id="content" class="app-content">
  <div class="row">
    <div class="col-12">

<div id="bxh-manager">
<div class="bxh-card">

  <div class="bxh-card-header">
    <div class="bxh-card-title">
      <i class="fas fa-trophy"></i> Buff Phần Thưởng Top BXH
    </div>
    <span style="font-size:11px;color:var(--text-dim);font-family:'DM Sans',sans-serif;">
      Ghi thẳng vào cột <code style="color:var(--gold);background:rgba(245,166,35,.1);border-radius:3px;padding:1px 5px;">reward</code>
    </span>
  </div>

  <!-- Tab nav -->
  <div class="bxh-tab-nav">
    <button class="bxh-tab-btn active" onclick="bxhShowTab('nap',this)">🏆 Top Nạp</button>
    <button class="bxh-tab-btn" onclick="bxhShowTab('power',this)">⚡ Top Sức mạnh</button>
    <button class="bxh-tab-btn" onclick="bxhShowTab('task',this)">📜 Top Nhiệm vụ</button>
  </div>

  <div class="bxh-tab-body">

    <!-- Top Nạp -->
    <div id="bxh-pane-nap" class="bxh-pane active">
      <?php if(!empty($topNapBuff)): ?>
      <div class="bxh-hint">Format options: <code>optionId-param</code> — dùng nút "+ Thêm option" để chọn từ danh sách</div>
      <div class="bxh-actions">
        <button class="bxh-btn-send" onclick="bxhSend('nap')"><i class="fas fa-paper-plane"></i> Gửi reward Top Nạp</button>
        <button class="bxh-btn-fill" onclick="bxhFillDefault('nap',<?=count($topNapBuff)?>)"><i class="fas fa-magic"></i> Mẫu nhanh</button>
      </div>
      <?php foreach($topNapBuff as $i=>$row): ?>
      <div class="rank-block <?= $i==0?'top1':($i==1?'top2':($i==2?'top3':'')) ?>">
        <div class="rank-block-header">
          <div class="rank-block-title">
            <span class="rank-lbl"><?= rankIcon2($i) ?></span>
            <span class="rank-name"><?= htmlspecialchars($row['player_name']) ?></span>
            <span class="rank-meta"><?= number_format($row['danap']) ?> VND</span>
          </div>
          <button class="bxh-add-item-btn" onclick="bxhAddItem('nap',<?=$i?>)">
            <i class="fas fa-plus"></i> Thêm vật phẩm
          </button>
        </div>
        <div class="rank-block-body">
          <div id="bxh-items-nap-<?=$i?>">
            <div class="bxh-empty">Chưa có vật phẩm nào</div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?><div class="bxh-empty">Chưa có dữ liệu Top Nạp</div><?php endif; ?>
    </div>

    <!-- Top Sức mạnh -->
    <div id="bxh-pane-power" class="bxh-pane">
      <?php if(!empty($topPowerBuff)): ?>
      <div class="bxh-hint">Format options: <code>optionId-param</code> — dùng nút "+ Thêm option" để chọn từ danh sách</div>
      <div class="bxh-actions">
        <button class="bxh-btn-send" onclick="bxhSend('power')"><i class="fas fa-paper-plane"></i> Gửi reward Top Sức mạnh</button>
        <button class="bxh-btn-fill" onclick="bxhFillDefault('power',<?=count($topPowerBuff)?>)"><i class="fas fa-magic"></i> Mẫu nhanh</button>
      </div>
      <?php foreach($topPowerBuff as $i=>$row): ?>
      <div class="rank-block <?= $i==0?'top1':($i==1?'top2':($i==2?'top3':'')) ?>">
        <div class="rank-block-header">
          <div class="rank-block-title">
            <span class="rank-lbl"><?= rankIcon2($i) ?></span>
            <span class="rank-name"><?= htmlspecialchars($row['player_name']) ?></span>
            <span class="rank-meta"><?= number_format($row['power']) ?></span>
          </div>
          <button class="bxh-add-item-btn" onclick="bxhAddItem('power',<?=$i?>)">
            <i class="fas fa-plus"></i> Thêm vật phẩm
          </button>
        </div>
        <div class="rank-block-body">
          <div id="bxh-items-power-<?=$i?>">
            <div class="bxh-empty">Chưa có vật phẩm nào</div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?><div class="bxh-empty">Chưa có dữ liệu Top Sức mạnh</div><?php endif; ?>
    </div>

    <!-- Top Nhiệm vụ -->
    <div id="bxh-pane-task" class="bxh-pane">
      <?php if(!empty($topTaskBuff)): ?>
      <div class="bxh-hint">Format options: <code>optionId-param</code> — dùng nút "+ Thêm option" để chọn từ danh sách</div>
      <div class="bxh-actions">
        <button class="bxh-btn-send" onclick="bxhSend('task')"><i class="fas fa-paper-plane"></i> Gửi reward Top Nhiệm vụ</button>
        <button class="bxh-btn-fill" onclick="bxhFillDefault('task',<?=count($topTaskBuff)?>)"><i class="fas fa-magic"></i> Mẫu nhanh</button>
      </div>
      <?php foreach($topTaskBuff as $i=>$row): ?>
      <div class="rank-block <?= $i==0?'top1':($i==1?'top2':($i==2?'top3':'')) ?>">
        <div class="rank-block-header">
          <div class="rank-block-title">
            <span class="rank-lbl"><?= rankIcon2($i) ?></span>
            <span class="rank-name"><?= htmlspecialchars($row['player_name']) ?></span>
            <span class="rank-meta">NV<?=$row['task_main']?>.<?=$row['task_sub']?></span>
          </div>
          <button class="bxh-add-item-btn" onclick="bxhAddItem('task',<?=$i?>)">
            <i class="fas fa-plus"></i> Thêm vật phẩm
          </button>
        </div>
        <div class="rank-block-body">
          <div id="bxh-items-task-<?=$i?>">
            <div class="bxh-empty">Chưa có vật phẩm nào</div>
          </div>
        </div>
      </div>
      <?php endforeach; ?>
      <?php else: ?><div class="bxh-empty">Chưa có dữ liệu Top Nhiệm vụ</div><?php endif; ?>
    </div>

  </div><!-- /tab-body -->
</div><!-- /bxh-card -->
</div><!-- /bxh-manager -->

    </div><!-- /col-12 -->
  </div><!-- /row -->
</div><!-- /app-content -->

<!-- Modal: Option Search -->
<div class="modal fade" id="optionSearchModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-magic me-1"></i> Chọn Option</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="text" id="optionModalSearchInput" class="form-control mb-3" placeholder="Nhập ID hoặc tên option">
        <div class="table-responsive" style="max-height:350px">
          <table class="table table-hover">
            <thead><tr><th>ID</th><th>Tên option</th><th></th></tr></thead>
            <tbody id="optionModalResults">
              <tr><td colspan="3" class="text-center text-muted">Nhập từ khóa để tìm</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Modal: Item Search -->
<div class="modal fade" id="itemSearchModal" tabindex="-1">
  <div class="modal-dialog modal-lg modal-dialog-centered">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title"><i class="fas fa-box me-1"></i> Chọn Item</h5>
        <button class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body">
        <input type="text" id="itemModalSearchInput" class="form-control mb-3" placeholder="Nhập ID hoặc tên item">
        <div class="table-responsive" style="max-height:350px">
          <table class="table table-hover">
            <thead><tr><th>ID</th><th>Tên item</th><th>Type</th><th></th></tr></thead>
            <tbody id="itemModalResults">
              <tr><td colspan="4" class="text-center text-muted">Nhập từ khóa để tìm</td></tr>
            </tbody>
          </table>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const CSRF = '<?= htmlspecialchars($_SESSION['csrf_token'] ?? '') ?>';

const bxhData = { nap:{}, power:{}, task:{} };
let bxhPickerMode = false, bxhPickType = null, bxhPickRank = -1, bxhPickItemIdx = -1;

// Option picker state
let optPickType = null, optPickRank = -1, optPickItemIdx = -1;

const BXH_PLAYERS = {
  nap:   <?= json_encode(array_map(fn($r)=>['id'=>(int)$r['player_id'],'name'=>$r['player_name']], $topNapBuff),   JSON_UNESCAPED_UNICODE) ?>,
  power: <?= json_encode(array_map(fn($r)=>['id'=>(int)$r['player_id'],'name'=>$r['player_name']], $topPowerBuff), JSON_UNESCAPED_UNICODE) ?>,
  task:  <?= json_encode(array_map(fn($r)=>['id'=>(int)$r['player_id'],'name'=>$r['player_name']], $topTaskBuff),  JSON_UNESCAPED_UNICODE) ?>
};

document.addEventListener('DOMContentLoaded', function() {
  const debounce = (fn,ms)=>{let t;return(...a)=>{clearTimeout(t);t=setTimeout(()=>fn(...a),ms);}};
  const searchItems = debounce(q=>{
    const c = document.getElementById('itemModalResults');
    c.innerHTML = '<tr><td colspan="4" class="text-center"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    fetch(`/ajax/admin/buff/search_item.php?q=${encodeURIComponent(q)}`)
      .then(r=>r.json()).then(data=>{
        if(data.status && data.data.length>0){
          c.innerHTML = data.data.map(item=>`<tr>
            <td>${item.display_id}</td><td>${item.display_name}</td><td>${item.type||'N/A'}</td>
            <td><button class="modal-pick-btn" onclick="selectItemFromModal(${item.id},'${escapeHtml(item.name)}')">Chọn</button></td>
          </tr>`).join('');
        } else {
          c.innerHTML = '<tr><td colspan="4" class="text-center text-muted">Không tìm thấy</td></tr>';
        }
      }).catch(()=>{ c.innerHTML='<tr><td colspan="4" class="text-danger text-center">Lỗi</td></tr>'; });
  }, 300);

  document.getElementById('itemModalSearchInput').addEventListener('input', function(){
    this.value.trim() ? searchItems(this.value.trim())
      : document.getElementById('itemModalResults').innerHTML = '<tr><td colspan="4" class="text-center text-muted">Nhập từ khóa để tìm</td></tr>';
  });

  const searchOptions = debounce(q=>{
    const c = document.getElementById('optionModalResults');
    c.innerHTML = '<tr><td colspan="3" class="text-center"><i class="fas fa-spinner fa-spin"></i></td></tr>';
    fetch(`/ajax/admin/buff/search_option.php?q=${encodeURIComponent(q)}`)
      .then(r=>r.json()).then(data=>{
        if(data.status && data.data.length>0){
          c.innerHTML = data.data.map(opt=>`<tr>
            <td>${opt.display_id}</td><td>${opt.display_name}</td>
            <td><button class="modal-pick-btn" onclick="selectOptionFromModal(${opt.id},'${escapeHtml(opt.name)}')">Chọn</button></td>
          </tr>`).join('');
        } else {
          c.innerHTML = '<tr><td colspan="3" class="text-center text-muted">Không tìm thấy</td></tr>';
        }
      }).catch(()=>{ c.innerHTML='<tr><td colspan="3" class="text-danger text-center">Lỗi</td></tr>'; });
  }, 300);

  document.getElementById('optionModalSearchInput').addEventListener('input', function(){
    this.value.trim() ? searchOptions(this.value.trim())
      : document.getElementById('optionModalResults').innerHTML = '<tr><td colspan="3" class="text-center text-muted">Nhập từ khóa để tìm</td></tr>';
  });
});

function bxhShowTab(tab, btn) {
  document.querySelectorAll('.bxh-pane').forEach(p=>p.classList.remove('active'));
  document.querySelectorAll('.bxh-tab-btn').forEach(b=>b.classList.remove('active'));
  document.getElementById('bxh-pane-'+tab).classList.add('active');
  btn.classList.add('active');
}

function bxhAddItem(type, rank) {
  if(!bxhData[type][rank]) bxhData[type][rank] = [];
  bxhData[type][rank].push({itemId:null, itemName:'', qty:1, opts:''});
  bxhRenderRank(type, rank);
}

function bxhRemoveItem(type, rank, idx) {
  bxhData[type][rank].splice(idx, 1);
  bxhRenderRank(type, rank);
}

function bxhPickItem(type, rank, idx) {
  bxhPickType=type; bxhPickRank=rank; bxhPickItemIdx=idx; bxhPickerMode=true;
  document.getElementById('itemModalSearchInput').value = '';
  document.getElementById('itemModalResults').innerHTML = '<tr><td colspan="4" class="text-center text-muted">Nhập từ khóa để tìm</td></tr>';
  new bootstrap.Modal(document.getElementById('itemSearchModal')).show();
}

function bxhPickOption(type, rank, idx) {
  optPickType=type; optPickRank=rank; optPickItemIdx=idx;
  document.getElementById('optionModalSearchInput').value = '';
  document.getElementById('optionModalResults').innerHTML = '<tr><td colspan="3" class="text-center text-muted">Nhập từ khóa để tìm</td></tr>';
  new bootstrap.Modal(document.getElementById('optionSearchModal')).show();
}

function selectOptionFromModal(id, name) {
  if(optPickType===null || optPickRank<0 || optPickItemIdx<0) return;
  const item = bxhData[optPickType][optPickRank][optPickItemIdx];
  if(!item) return;

  // Parse opts hiện tại thành array [{id,param}]
  const opts = parseOpts(item.opts);

  // Nếu đã có option này thì không thêm lại
  if(opts.some(o=>o.id==id)) { showToast(`Option [${id}] đã có`,'warning'); return; }

  opts.push({id, name, param:0});
  item.opts = opts.map(o=>`${o.id}-${o.param}`).join(';');

  bxhRenderRank(optPickType, optPickRank);
  bootstrap.Modal.getInstance(document.getElementById('optionSearchModal'))?.hide();
  showToast(`Đã thêm option: ${name}`,'success');
  optPickType=null; optPickRank=-1; optPickItemIdx=-1;
}

function parseOpts(optsStr) {
  if(!optsStr || !optsStr.trim()) return [];
  return optsStr.trim().split(';').map(s=>s.trim()).filter(Boolean).map(p=>{
    const kv=p.split('-');
    return {id:parseInt(kv[0]), param:parseInt(kv[1])||0, name:''};
  });
}

function removeOpt(type, rank, itemIdx, optIdx) {
  const item = bxhData[type][rank][itemIdx];
  const opts = parseOpts(item.opts);
  opts.splice(optIdx, 1);
  item.opts = opts.map(o=>`${o.id}-${o.param}`).join(';');
  bxhRenderRank(type, rank);
}

function updateOptParam(type, rank, itemIdx, optIdx, val) {
  const item = bxhData[type][rank][itemIdx];
  const opts = parseOpts(item.opts);
  opts[optIdx].param = parseInt(val)||0;
  item.opts = opts.map(o=>`${o.id}-${o.param}`).join(';');
}

function selectItemFromModal(id, name) {
  if(bxhPickerMode && bxhPickType && bxhPickRank>=0 && bxhPickItemIdx>=0) {
    bxhData[bxhPickType][bxhPickRank][bxhPickItemIdx].itemId   = id;
    bxhData[bxhPickType][bxhPickRank][bxhPickItemIdx].itemName = name;
    bxhRenderRank(bxhPickType, bxhPickRank);
    bootstrap.Modal.getInstance(document.getElementById('itemSearchModal'))?.hide();
    bxhPickerMode=false; bxhPickType=null; bxhPickRank=-1; bxhPickItemIdx=-1;
    showToast(`Đã chọn: [${id}] ${name}`, 'success');
  }
}

function bxhRenderRank(type, rank) {
  const c = document.getElementById(`bxh-items-${type}-${rank}`);
  if(!c) return;
  const items = bxhData[type][rank] || [];
  if(!items.length) { c.innerHTML='<div class="bxh-empty">Chưa có vật phẩm nào</div>'; return; }
  c.innerHTML = items.map((item,idx)=>{
    const opts = parseOpts(item.opts);
    const optsHtml = opts.map((o,oi)=>`
      <span class="bxh-opt-badge">
        [${o.id}]
        <input class="bxh-opt-param" type="number" value="${o.param}" min="0" max="99999"
          title="param" onchange="updateOptParam('${type}',${rank},${idx},${oi},this.value)">
        <span class="bxh-opt-del" onclick="removeOpt('${type}',${rank},${idx},${oi})">×</span>
      </span>`).join('');

    return `<div class="bxh-item-card">
      <div class="bxh-item-top">
        <div class="bxh-item-picker">
          <input type="text"
            value="${item.itemId?'['+item.itemId+'] '+escapeHtml(item.itemName):''}"
            placeholder="Chọn item…" readonly onclick="bxhPickItem('${type}',${rank},${idx})">
          <button onclick="bxhPickItem('${type}',${rank},${idx})">
            <i class="fas fa-search" style="font-size:11px;"></i>
          </button>
        </div>
        <input class="bxh-qty-input" type="number" value="${item.qty}" min="1" max="100000000"
          title="Số lượng"
          onchange="bxhData['${type}'][${rank}][${idx}].qty=Math.max(1,parseInt(this.value)||1)">
        <button class="bxh-del-btn" onclick="bxhRemoveItem('${type}',${rank},${idx})">
          <i class="fas fa-trash" style="font-size:11px;"></i>
        </button>
      </div>
      <div class="bxh-opts-row">
        <span class="bxh-opts-label">Options:</span>
        ${optsHtml || '<span style="font-size:11px;color:var(--text-dim)">—</span>'}
        <button class="bxh-add-opt-btn" onclick="bxhPickOption('${type}',${rank},${idx})">
          <i class="fas fa-plus"></i> Thêm option
        </button>
      </div>
    </div>`;
  }).join('');
}

function bxhFillDefault(type, count) {
  const d=[{id:189,n:'Vàng',q:100000000},{id:189,n:'Vàng',q:50000000},{id:189,n:'Vàng',q:20000000},
    {id:189,n:'Vàng',q:10000000},{id:189,n:'Vàng',q:10000000},{id:189,n:'Vàng',q:5000000},
    {id:189,n:'Vàng',q:5000000},{id:189,n:'Vàng',q:5000000},{id:189,n:'Vàng',q:3000000},{id:189,n:'Vàng',q:3000000}];
  for(let i=0;i<count;i++){
    const x=d[i]||{id:189,n:'Vàng',q:1000000};
    if(!bxhData[type][i]) bxhData[type][i]=[];
    const entry={itemId:x.id,itemName:x.n,qty:x.q,opts:''};
    if(bxhData[type][i].length===0) bxhData[type][i].push(entry);
    else bxhData[type][i][0]=entry;
    bxhRenderRank(type,i);
  }
  showToast('Đã điền mẫu nhanh – có thể thêm item khác cho mỗi hạng','warning');
}

function buildOneItemReward(itemId, qty, optsStr) {
  // Format: itemId:qty|[optId:param],[optId:param]
  let str = `${itemId}:${qty}`;
  if(optsStr && optsStr.trim()) {
    str += '|' + optsStr.trim().split(';').map(s=>s.trim()).filter(Boolean)
      .map(p=>{ const kv=p.split('-'); return `[${kv[0]}:${kv[1]}]`; }).join(',');
  }
  return str;
}

function buildRankRewardString(type, rank) {
  // Format: [itemId:qty|[opt:param];itemId:qty|[opt:param]]
  const parts = (bxhData[type][rank]||[]).map(item=>buildOneItemReward(item.itemId,item.qty,item.opts));
  return '[' + parts.join(';') + ']';
}

function bxhSend(type) {
  const players=BXH_PLAYERS[type]||[];
  if(!players.length){Swal.fire('Lỗi','Không có dữ liệu BXH','error');return;}
  const entries=[],errors=[];
  players.forEach((p,i)=>{
    const items=bxhData[type][i]||[];
    if(!items.length){errors.push(`Hạng ${i+1} (${p.name}): chưa có vật phẩm`);return;}
    for(let j=0;j<items.length;j++){
      const item=items[j];
      if(!item.itemId){errors.push(`Hạng ${i+1} VP #${j+1}: chưa chọn item`);return;}
      if(item.qty<1){errors.push(`Hạng ${i+1} VP #${j+1}: số lượng không hợp lệ`);return;}
      if(item.opts){
        for(const part of item.opts.split(';')){
          const kv=part.trim().split('-');
          if(part.trim()&&(kv.length!==2||isNaN(kv[0])||isNaN(kv[1]))){errors.push(`Hạng ${i+1} VP #${j+1}: options sai format`);return;}
        }
      }
    }
    entries.push({rank:i+1,player:p,items,rewardStr:buildRankRewardString(type,i)});
  });
  if(errors.length){Swal.fire({title:'Lỗi',html:errors.map(m=>`• ${m}`).join('<br>'),icon:'warning'});return;}

  const rl=['🥇','🥈','🥉','#4','#5','#6','#7','#8','#9','#10'];
  let prev=`<div style="text-align:left;font-size:13px;max-height:380px;overflow-y:auto;">
    <table style="width:100%;border-collapse:collapse;">
      <tr style="background:#f8f9fa;">
        <th style="padding:5px 8px;border:1px solid #dee2e6;">Hạng</th>
        <th style="padding:5px 8px;border:1px solid #dee2e6;">Player</th>
        <th style="padding:5px 8px;border:1px solid #dee2e6;">Vật phẩm</th>
        <th style="padding:5px 8px;border:1px solid #dee2e6;">Reward string</th>
      </tr>`;
  entries.forEach(e=>{
    prev+=`<tr>
      <td style="padding:4px 8px;border:1px solid #dee2e6;">${rl[e.rank-1]}</td>
      <td style="padding:4px 8px;border:1px solid #dee2e6;font-weight:600;">${escapeHtml(e.player.name)}</td>
      <td style="padding:4px 8px;border:1px solid #dee2e6;font-size:12px;">${escapeHtml(e.items.map(it=>`[${it.itemId}]x${it.qty.toLocaleString()}`).join(', '))}</td>
      <td style="padding:4px 8px;border:1px solid #dee2e6;font-family:monospace;font-size:11px;word-break:break-all;">${escapeHtml(e.rewardStr)}</td>
    </tr>`;
  });
  prev+='</table></div>';

  Swal.fire({
    title:'⚠️ Xác nhận ghi reward',
    html:`<p style="font-size:13px;margin-bottom:10px;">Ghi vào cột <code>reward</code> cho <strong>${entries.length}</strong> player:</p>`+prev,
    icon:'warning',showCancelButton:true,
    confirmButtonText:'Xác nhận ghi',cancelButtonText:'Hủy',
    confirmButtonColor:'#fd7e14',width:'800px'
  }).then(r=>{if(r.isConfirmed) bxhDoWrite(entries);});
}

async function bxhDoWrite(entries) {
  Swal.fire({title:'Đang ghi...',html:`<div id="bxhProg">0/${entries.length}</div>`,allowOutsideClick:false,didOpen:()=>Swal.showLoading()});
  let ok=0,fail=0,errs=[];
  for(let i=0;i<entries.length;i++){
    const e=entries[i];
    const prog=document.getElementById('bxhProg');
    if(prog) prog.textContent=`${i+1}/${entries.length} – ${escapeHtml(e.player.name)}`;
    try{
      const fd=new FormData();
      fd.append('csrf_token',CSRF);fd.append('player_id',e.player.id);fd.append('reward_str',e.rewardStr);
      const data=await(await fetch('/ajax/admin/buff/write_reward.php',{method:'POST',body:fd})).json();
      if(data.status) ok++; else{fail++;errs.push(`Hạng ${e.rank} (${e.player.name}): ${data.message}`);}
    }catch(err){fail++;errs.push(`Hạng ${e.rank} (${e.player.name}): network error`);}
    await new Promise(r=>setTimeout(r,80));
  }
  Swal.close();
  let html=`<p>✅ Thành công: <strong>${ok}</strong> &nbsp; ❌ Thất bại: <strong>${fail}</strong></p>`;
  if(errs.length) html+=`<div style="text-align:left;font-size:12px;max-height:200px;overflow-y:auto;background:#fff3cd;padding:8px;border-radius:4px;">${errs.map(e=>`• ${escapeHtml(e)}`).join('<br>')}</div>`;
  Swal.fire({title:fail===0?'🎉 Hoàn thành!':'⚠️ Hoàn thành (có lỗi)',html,icon:fail===0?'success':'warning'});
}

function escapeHtml(text){
  if(!text) return '';
  return String(text).replace(/[&<>"']/g,m=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#039;'}[m]));
}
function showToast(message, type='success') {
  const colors = {
    success: {icon:'fa-check-circle', color:'#3ecf8e'},
    warning: {icon:'fa-exclamation-triangle', color:'#f5a623'},
    error:   {icon:'fa-times-circle', color:'#e05252'}
  };
  const c = colors[type] || colors.success;
  const t = document.createElement('div');
  t.className = 'bxh-toast';
  t.innerHTML = `<div class="bxh-toast-content">
    <i class="fas ${c.icon}" style="color:${c.color};font-size:15px;"></i>
    <span style="color:#1a2030;">${escapeHtml(message)}</span>
  </div>`;
  document.body.appendChild(t);
  setTimeout(()=>{ t.classList.add('out'); setTimeout(()=>t.remove(), 220); }, 3000);
}
</script>