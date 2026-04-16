<?php
if (!$user['is_admin']) {
  echo '<div class="alert alert-danger">Bạn không có quyền truy cập!</div>';
  exit;
}
if (!$user['is_super_admin']) {
  echo '<div class="alert alert-danger">Bạn không có quyền xem lịch sử giao dịch!</div>';
  exit;
}
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>

<style>
  .transaction-card {
    transition: all 0.3s ease;
    border-left: 4px solid #007bff;
  }
  
  .transaction-card:hover {
    box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    transform: translateY(-2px);
  }
  
  .transaction-card .card-body {
    padding: 1rem;
  }
  
  .transaction-badge {
    font-size: 0.85rem;
    padding: 0.35rem 0.65rem;
  }
  
  .search-box {
    position: relative;
  }
  
  .search-box .search-icon {
    position: absolute;
    left: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #6c757d;
  }
  
  .search-box input {
    padding-left: 40px;
  }
  
  .filter-chip {
    display: inline-flex;
    align-items: center;
    padding: 0.4rem 0.8rem;
    margin: 0.2rem;
    background: #f8f9fa;
    border: 1px solid #dee2e6;
    border-radius: 20px;
    cursor: pointer;
    transition: all 0.2s;
  }
  
  .filter-chip:hover {
    background: #e9ecef;
    border-color: #adb5bd;
  }
  
  .filter-chip.active {
    background: #007bff;
    color: white;
    border-color: #007bff;
  }
  
  .stats-card {
    border-radius: 10px;
    padding: 1.5rem;
    background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
    color: white;
    margin-bottom: 1rem;
  }
  
  .stats-card.success {
    background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
  }
  
  .stats-card.info {
    background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
  }
  
  .stats-card.warning {
    background: linear-gradient(135deg, #fa709a 0%, #fee140 100%);
  }
  
  .timeline-item {
    position: relative;
    padding-left: 30px;
    padding-bottom: 15px;
    border-left: 2px solid #dee2e6;
  }
  
  .timeline-item:last-child {
    border-left: 2px solid transparent;
  }
  
  .timeline-item::before {
    content: '';
    position: absolute;
    left: -6px;
    top: 0;
    width: 12px;
    height: 12px;
    border-radius: 50%;
    background: #007bff;
  }
  
  .item-badge {
    display: inline-block;
    padding: 0.25rem 0.5rem;
    margin: 0.2rem;
    background: white;
    border: 1px solid #dee2e6;
    border-radius: 4px;
    font-size: 0.85rem;
  }
  
  .export-buttons {
    display: flex;
    gap: 0.5rem;
  }
  
  @media (max-width: 768px) {
    .stats-card {
      margin-bottom: 0.5rem;
    }
  }
</style>

<div id="content" class="app-content">
  <!-- Statistics Cards -->
  <div class="row mb-4">
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="stats-card">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h6 class="mb-1">Tổng giao dịch</h6>
            <h3 class="mb-0" id="totalTransactions">0</h3>
          </div>
          <i class="fas fa-exchange-alt fa-2x opacity-50"></i>
        </div>
      </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="stats-card success">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h6 class="mb-1">Hôm nay</h6>
            <h3 class="mb-0" id="todayTransactions">0</h3>
          </div>
          <i class="fas fa-calendar-day fa-2x opacity-50"></i>
        </div>
      </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="stats-card info">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h6 class="mb-1">Tuần này</h6>
            <h3 class="mb-0" id="weekTransactions">0</h3>
          </div>
          <i class="fas fa-calendar-week fa-2x opacity-50"></i>
        </div>
      </div>
    </div>
    
    <div class="col-md-3 col-sm-6 mb-3">
      <div class="stats-card warning">
        <div class="d-flex justify-content-between align-items-center">
          <div>
            <h6 class="mb-1">Tháng này</h6>
            <h3 class="mb-0" id="monthTransactions">0</h3>
          </div>
          <i class="fas fa-calendar-alt fa-2x opacity-50"></i>
        </div>
      </div>
    </div>
  </div>

  <!-- Main Content -->
  <div class="row">
    <div class="col-12">
      <div class="card">
        <div class="card-header">
          <div class="d-flex justify-content-between align-items-center flex-wrap">
            <h4 class="card-title mb-0">
              <i class="fas fa-history me-2"></i>Quản lý lịch sử giao dịch
            </h4>
            <div class="export-buttons">
              <button class="btn btn-sm btn-success" onclick="exportTransactions('excel')">
                <i class="fas fa-file-excel me-1"></i>Excel
              </button>
              <button class="btn btn-sm btn-danger" onclick="exportTransactions('pdf')">
                <i class="fas fa-file-pdf me-1"></i>PDF
              </button>
              <button class="btn btn-sm btn-outline-primary" onclick="loadTransactions()">
                <i class="fas fa-sync-alt"></i>
              </button>
            </div>
          </div>
        </div>
        
        <div class="card-body">
          <!-- Search and Filters -->
          <div class="row mb-4">
            <div class="col-md-6 mb-3">
              <div class="search-box">
                <i class="fas fa-search search-icon"></i>
                <input type="text" class="form-control" id="searchInput" 
                       placeholder="Tìm kiếm theo tên người chơi...">
              </div>
            </div>
            
            <div class="col-md-3 mb-3">
              <select class="form-select" id="dateFilter">
                <option value="">Tất cả thời gian</option>
                <option value="today">Hôm nay</option>
                <option value="yesterday">Hôm qua</option>
                <option value="week">7 ngày qua</option>
                <option value="month">30 ngày qua</option>
                <option value="custom">Tùy chỉnh</option>
              </select>
            </div>
            
            <div class="col-md-3 mb-3">
              <select class="form-select" id="limitFilter">
                <option value="20">20 bản ghi</option>
                <option value="50">50 bản ghi</option>
                <option value="100">100 bản ghi</option>
                <option value="200">200 bản ghi</option>
              </select>
            </div>
          </div>
          
          <!-- Custom Date Range (Hidden by default) -->
          <div class="row mb-3" id="customDateRange" style="display: none;">
            <div class="col-md-5">
              <label class="form-label">Từ ngày</label>
              <input type="date" class="form-control" id="startDate">
            </div>
            <div class="col-md-5">
              <label class="form-label">Đến ngày</label>
              <input type="date" class="form-control" id="endDate">
            </div>
            <div class="col-md-2 d-flex align-items-end">
              <button class="btn btn-primary w-100" onclick="applyCustomDateRange()">
                <i class="fas fa-filter"></i> Lọc
              </button>
            </div>
          </div>
          
          <!-- Transactions List -->
          <div id="transactionsList">
            <div class="text-center text-muted py-5">
              <i class="fas fa-spinner fa-spin fa-3x mb-3"></i>
              <p>Đang tải dữ liệu...</p>
            </div>
          </div>
          
          <!-- Pagination -->
          <div class="mt-4" id="paginationContainer">
            <!-- Pagination will be inserted here -->
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- Transaction Detail Modal -->
<div class="modal fade" id="transactionDetailModal" tabindex="-1">
  <div class="modal-dialog modal-xl">
    <div class="modal-content">
      <div class="modal-header">
        <h5 class="modal-title">
          <i class="fas fa-info-circle me-2"></i>Chi tiết giao dịch
        </h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
      </div>
      <div class="modal-body" id="transactionDetailContent">
        <!-- Detail content will be loaded here -->
      </div>
      <div class="modal-footer">
        <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
      </div>
    </div>
  </div>
</div>

<script>
  // Global variables
  let currentPage = 1;
  let totalPages = 1;
  let currentFilters = {
    search: '',
    dateRange: '',
    startDate: '',
    endDate: '',
    limit: 20
  };

  // Initialize
  document.addEventListener('DOMContentLoaded', function() {
    loadTransactions();
    loadStatistics();
    setupEventListeners();
  });

  function setupEventListeners() {
    // Search input
    let searchTimeout;
    document.getElementById('searchInput').addEventListener('input', function(e) {
      clearTimeout(searchTimeout);
      searchTimeout = setTimeout(() => {
        currentFilters.search = e.target.value;
        currentPage = 1;
        loadTransactions();
      }, 500);
    });

    // Date filter
    document.getElementById('dateFilter').addEventListener('change', function(e) {
      const customRange = document.getElementById('customDateRange');
      if (e.target.value === 'custom') {
        customRange.style.display = 'flex';
      } else {
        customRange.style.display = 'none';
        currentFilters.dateRange = e.target.value;
        currentPage = 1;
        loadTransactions();
      }
    });

    // Limit filter
    document.getElementById('limitFilter').addEventListener('change', function(e) {
      currentFilters.limit = parseInt(e.target.value);
      currentPage = 1;
      loadTransactions();
    });
  }

  function applyCustomDateRange() {
    const startDate = document.getElementById('startDate').value;
    const endDate = document.getElementById('endDate').value;
    
    if (!startDate || !endDate) {
      Swal.fire('Lỗi', 'Vui lòng chọn cả ngày bắt đầu và ngày kết thúc', 'error');
      return;
    }
    
    if (new Date(startDate) > new Date(endDate)) {
      Swal.fire('Lỗi', 'Ngày bắt đầu phải nhỏ hơn ngày kết thúc', 'error');
      return;
    }
    
    currentFilters.startDate = startDate;
    currentFilters.endDate = endDate;
    currentFilters.dateRange = 'custom';
    currentPage = 1;
    loadTransactions();
  }

  function loadStatistics() {
    fetch('/ajax/admin/transaction/statistics.php')
      .then(r => r.json())
      .then(data => {
        if (data.status) {
          document.getElementById('totalTransactions').textContent = formatNumber(data.data.total || 0);
          document.getElementById('todayTransactions').textContent = formatNumber(data.data.today || 0);
          document.getElementById('weekTransactions').textContent = formatNumber(data.data.week || 0);
          document.getElementById('monthTransactions').textContent = formatNumber(data.data.month || 0);
        }
      })
      .catch(err => console.error('Load statistics error:', err));
  }

  function loadTransactions() {
    const params = new URLSearchParams({
      page: currentPage,
      limit: currentFilters.limit,
      search: currentFilters.search,
      date_range: currentFilters.dateRange,
      start_date: currentFilters.startDate,
      end_date: currentFilters.endDate
    });

    fetch(`/ajax/admin/transaction/list.php?${params}`)
      .then(r => r.json())
      .then(data => {
        const container = document.getElementById('transactionsList');
        
        if (data.status && data.data.length > 0) {
          totalPages = data.pagination.total_pages;
          renderTransactions(data.data);
          renderPagination(data.pagination);
        } else {
          container.innerHTML = `
            <div class="text-center text-muted py-5">
              <i class="fas fa-inbox fa-3x mb-3"></i>
              <p>Không tìm thấy giao dịch nào</p>
            </div>
          `;
          document.getElementById('paginationContainer').innerHTML = '';
        }
      })
      .catch(err => {
        console.error('Load transactions error:', err);
        document.getElementById('transactionsList').innerHTML = `
          <div class="text-center text-danger py-5">
            <i class="fas fa-exclamation-triangle fa-3x mb-3"></i>
            <p>Lỗi tải dữ liệu</p>
          </div>
        `;
      });
  }

  function renderTransactions(transactions) {
    const container = document.getElementById('transactionsList');
    let html = '<div class="timeline">';
    
    transactions.forEach(transaction => {
      // Count items for summary
      const items1Count = countItems(transaction.item_player_1);
      const items2Count = countItems(transaction.item_player_2);
      
      html += `
        <div class="timeline-item">
          <div class="transaction-card card mb-3">
            <div class="card-body">
              <div class="d-flex justify-content-between align-items-center">
                <div class="flex-grow-1">
                  <h5 class="mb-1">
                    <i class="fas fa-user text-primary me-2"></i>
                    ${escapeHtml(transaction.player_1)} (${items1Count})
                    <i class="fas fa-exchange-alt text-muted mx-2"></i>
                    ${escapeHtml(transaction.player_2)} (${items2Count})
                  </h5>
                  <small class="text-muted">
                    <i class="far fa-clock me-1"></i>${transaction.time_tran}
                  </small>
                </div>
                <button class="btn btn-sm btn-primary"
                  onclick="viewTransactionDetail('${escapeJs(transaction.player_1)}','${escapeJs(transaction.player_2)}','${escapeJs(transaction.time_tran_raw)}')">
                  <i class="fas fa-eye me-1"></i>Chi tiết
                </button>
              </div>
            </div>
          </div>
        </div>
      `;
    });
    
    html += '</div>';
    container.innerHTML = html;
  }

  function renderPagination(pagination) {
    const container = document.getElementById('paginationContainer');
    
    if (pagination.total_pages <= 1) {
      container.innerHTML = '';
      return;
    }
    
    let html = `
      <nav>
        <ul class="pagination justify-content-center">
          <li class="page-item ${currentPage === 1 ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${currentPage - 1}); return false;">
              <i class="fas fa-chevron-left"></i>
            </a>
          </li>
    `;
    
    // Page numbers
    const maxVisible = 5;
    let startPage = Math.max(1, currentPage - Math.floor(maxVisible / 2));
    let endPage = Math.min(pagination.total_pages, startPage + maxVisible - 1);
    
    if (endPage - startPage < maxVisible - 1) {
      startPage = Math.max(1, endPage - maxVisible + 1);
    }
    
    if (startPage > 1) {
      html += `
        <li class="page-item">
          <a class="page-link" href="#" onclick="changePage(1); return false;">1</a>
        </li>
      `;
      if (startPage > 2) {
        html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
      }
    }
    
    for (let i = startPage; i <= endPage; i++) {
      html += `
        <li class="page-item ${currentPage === i ? 'active' : ''}">
          <a class="page-link" href="#" onclick="changePage(${i}); return false;">${i}</a>
        </li>
      `;
    }
    
    if (endPage < pagination.total_pages) {
      if (endPage < pagination.total_pages - 1) {
        html += '<li class="page-item disabled"><span class="page-link">...</span></li>';
      }
      html += `
        <li class="page-item">
          <a class="page-link" href="#" onclick="changePage(${pagination.total_pages}); return false;">${pagination.total_pages}</a>
        </li>
      `;
    }
    
    html += `
          <li class="page-item ${currentPage === pagination.total_pages ? 'disabled' : ''}">
            <a class="page-link" href="#" onclick="changePage(${currentPage + 1}); return false;">
              <i class="fas fa-chevron-right"></i>
            </a>
          </li>
        </ul>
      </nav>
      <div class="text-center text-muted">
        Trang ${currentPage} / ${pagination.total_pages} 
        (Tổng ${pagination.total_records} giao dịch)
      </div>
    `;
    
    container.innerHTML = html;
  }

  function changePage(page) {
    if (page < 1 || page > totalPages) return;
    currentPage = page;
    loadTransactions();
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function viewTransactionDetail(player1, player2, timeTranRaw) {
    if (!player1 || !player2 || !timeTranRaw) return;
    
    const modal = new bootstrap.Modal(document.getElementById('transactionDetailModal'));
    const content = document.getElementById('transactionDetailContent');
    
    content.innerHTML = `<div class="text-center py-5"><i class="fas fa-spinner fa-spin fa-2x"></i></div>`;
    modal.show();
    
    const params = new URLSearchParams({
      player_1:  player1,
      player_2:  player2,
      time_tran: timeTranRaw
    });
    
    fetch(`/ajax/admin/transaction/detail.php?${params}`)
      .then(r => r.json())
      .then(data => {
        if (data.status) {
          const t = data.data;
          content.innerHTML = `
            <div class="row mb-4">
              <div class="col-12">
                <div class="alert alert-info">
                  <div class="row">
                    <div class="col-md-4">
                      <strong><i class="fas fa-user me-2"></i>Người chơi 1:</strong> ${escapeHtml(t.player_1)}
                    </div>
                    <div class="col-md-4">
                      <strong><i class="fas fa-user me-2"></i>Người chơi 2:</strong> ${escapeHtml(t.player_2)}
                    </div>
                    <div class="col-md-4">
                      <strong><i class="far fa-clock me-2"></i>Thời gian:</strong> ${t.time_tran}
                    </div>
                  </div>
                </div>
              </div>
            </div>
            
            <div class="row">
              <div class="col-md-6 mb-4">
                <div class="card border-primary">
                  <div class="card-header bg-primary text-white">
                    <h6 class="mb-0"><i class="fas fa-user me-2"></i>${escapeHtml(t.player_1)}</h6>
                  </div>
                  <div class="card-body">
                    <h6 class="text-success mb-2"><i class="fas fa-box-open me-2"></i>Items giao đi:</h6>
                    <div class="mb-3 p-2 bg-light rounded" style="max-height:200px;overflow-y:auto;">
                      ${formatItemsList(t.item_player_1)}
                    </div>
                    <h6 class="text-muted mb-2"><i class="fas fa-briefcase me-2"></i>Túi trước GD:</h6>
                    <div class="mb-3 p-2 bg-light rounded" style="max-height:200px;overflow-y:auto;">
                      ${formatItemsList(t.bag_1_before_tran)}
                    </div>
                    <h6 class="text-info mb-2"><i class="fas fa-briefcase me-2"></i>Túi sau GD:</h6>
                    <div class="p-2 bg-light rounded" style="max-height:200px;overflow-y:auto;">
                      ${formatItemsList(t.bag_1_after_tran)}
                    </div>
                  </div>
                </div>
              </div>
              
              <div class="col-md-6 mb-4">
                <div class="card border-success">
                  <div class="card-header bg-success text-white">
                    <h6 class="mb-0"><i class="fas fa-user me-2"></i>${escapeHtml(t.player_2)}</h6>
                  </div>
                  <div class="card-body">
                    <h6 class="text-success mb-2"><i class="fas fa-box-open me-2"></i>Items giao đi:</h6>
                    <div class="mb-3 p-2 bg-light rounded" style="max-height:200px;overflow-y:auto;">
                      ${formatItemsList(t.item_player_2)}
                    </div>
                    <h6 class="text-muted mb-2"><i class="fas fa-briefcase me-2"></i>Túi trước GD:</h6>
                    <div class="mb-3 p-2 bg-light rounded" style="max-height:200px;overflow-y:auto;">
                      ${formatItemsList(t.bag_2_before_tran)}
                    </div>
                    <h6 class="text-info mb-2"><i class="fas fa-briefcase me-2"></i>Túi sau GD:</h6>
                    <div class="p-2 bg-light rounded" style="max-height:200px;overflow-y:auto;">
                      ${formatItemsList(t.bag_2_after_tran)}
                    </div>
                  </div>
                </div>
              </div>
            </div>
          `;
        } else {
          content.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>${escapeHtml(data.message)}</div>`;
        }
      })
      .catch(err => {
        console.error('Load detail error:', err);
        content.innerHTML = `<div class="alert alert-danger"><i class="fas fa-exclamation-triangle me-2"></i>Lỗi tải dữ liệu</div>`;
      });
  }

  function exportTransactions(format) {
    Swal.fire({
      title: 'Xuất dữ liệu',
      text: `Bạn có muốn xuất dữ liệu sang ${format.toUpperCase()}?`,
      icon: 'question',
      showCancelButton: true,
      confirmButtonText: 'Xuất',
      cancelButtonText: 'Hủy'
    }).then((result) => {
      if (result.isConfirmed) {
        const params = new URLSearchParams({
          format: format,
          search: currentFilters.search,
          date_range: currentFilters.dateRange,
          start_date: currentFilters.startDate,
          end_date: currentFilters.endDate
        });
        
        window.open(`/ajax/admin/transaction/export.php?${params}`, '_blank');
      }
    });
  }

  // ── Item helpers ─────────────────────────────────────────────────────────
  // Fields are comma-separated plain text: "Capsule Đệ Gogeta (x51),Picolo Sama (x1),..."

  function parseItems(raw) {
    if (!raw || raw.trim() === '') return [];
    return raw.split(',').map(s => s.trim()).filter(s => s.length > 0);
  }

  function countItems(raw) {
    return parseItems(raw).length;
  }

  function formatItems(raw) {
    const items = parseItems(raw);
    if (items.length === 0) return '<em class="text-muted">Trống</em>';
    const preview = items.slice(0, 3).map(i => `<div>${escapeHtml(i)}</div>`).join('');
    return preview + (items.length > 3
      ? `<div class="text-muted"><em>...và ${items.length - 3} item khác</em></div>` : '');
  }

  function formatItemsList(raw) {
    const items = parseItems(raw);
    if (items.length === 0) return '<div class="text-muted"><em>Trống</em></div>';
    return '<div class="list-group list-group-flush">' +
      items.map((item, idx) => `
        <div class="list-group-item py-1 px-2 border-0">
          <small><span class="badge bg-secondary me-2">${idx + 1}</span>${escapeHtml(item)}</small>
        </div>`).join('') +
      '</div>';
  }

  function escapeJs(text) {
    if (!text) return '';
    return String(text)
      .replace(/\\/g, '\\\\')
      .replace(/'/g, "\\'")
      .replace(/"/g, '\\"')
      .replace(/\n/g, '\\n')
      .replace(/\r/g, '');
  }

  function formatNumber(num) {
    return new Intl.NumberFormat('vi-VN').format(num);
  }

  function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
  }
</script>