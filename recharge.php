<?php
require_once 'includes/functions.php';
require_once 'includes/autoload.php';

// Check if user is logged in - if not, redirect to login
if (!is_logged_in()) {
    redirect('/login?redirect=' . urlencode($_SERVER['REQUEST_URI']));
}

// Get logged in user
$user = get_logged_in_user();

// If still no user (shouldn't happen), show error
if (!$user) {
    show_error('Vui lòng đăng nhập để sử dụng chức năng nạp tiền.');
    redirect('/login');
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

// Determine active tab - Always show bank tab (card is disabled)
$activeTab = 'bank';

// Get bonus settings (PayOS handles bank account info dynamically)
$bonus_percent = floatval(get_setting('recharge_bonus_percent', 0));
?>
<!DOCTYPE HTML>
<html lang="vi">

<head>
    <?php include 'includes/header.php'; ?>
    <link rel="stylesheet" href="/assets/frontend/home/v1/css/stylea6ca.css?v=919" />
    <link rel="stylesheet" href="/assets/css/post.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <title>Nạp Tiền - <?= get_setting('site_name') ?></title>
    <link rel="stylesheet" href="/assets/css/recharge.css?v=<?= time() ?>" />
    
    <!-- ✅ RESPONSIVE CSS FOR HISTORY TABLE -->
    <style>
        /* Responsive Table Styles */
        @media (max-width: 768px) {
            /* Make table scrollable horizontally */
            .history-table-wrapper {
                overflow-x: auto;
                -webkit-overflow-scrolling: touch;
                margin: 0 -15px;
                padding: 0 15px;
            }
            
            .history-table {
                min-width: 600px;
                font-size: 13px;
            }
            
            .history-table th,
            .history-table td {
                padding: 8px 6px;
                white-space: nowrap;
            }
            
            .history-table th {
                font-size: 12px;
            }
            
            /* Make status badges smaller on mobile */
            .status-badge {
                font-size: 11px;
                padding: 3px 8px;
            }
            
            /* Adjust section title */
            .history-section h3 {
                font-size: 18px;
                margin-bottom: 15px;
            }
        }
        
        @media (max-width: 480px) {
            .history-table {
                font-size: 12px;
            }
            
            .history-table th,
            .history-table td {
                padding: 6px 4px;
            }
            
            .status-badge {
                font-size: 10px;
                padding: 2px 6px;
            }
        }
        
        /* Bank recharge grid responsive */
        @media (max-width: 992px) {
            .bank-recharge-grid {
                grid-template-columns: 1fr !important;
                gap: 20px;
            }
            
            .qr-box {
                order: -1; /* Show QR first on mobile */
            }
        }
        
        /* Alert warning responsive */
        @media (max-width: 768px) {
            .alert-warning-custom {
                font-size: 13px;
            }
            
            .alert-warning-custom ul {
                padding-left: 20px;
            }
        }
    </style>
</head>

<body>

    <div class="recharge-container">
        <div class="recharge-back">
            <a href="/" class="btn-back">
                <i class="fa-solid fa-arrow-left"></i>
                <span>Trang chủ</span>
            </a>
        </div>
        <!-- Alert Messages -->
        <div id="alertMessage" class="alert"></div>

        <div class="card" style="border-radius: 20px; overflow: hidden; box-shadow: 0 10px 40px rgba(0,0,0,0.1);">
            <div class="card-body" style="padding: 0;">
                
                <!-- ============================================================ -->
                <!-- TAB NAVIGATION - CARD TAB COMMENTED OUT -->
                <!-- ============================================================ -->
                <div class="recharge-tabs">
                    <!-- 
                    ❌ CARD RECHARGE DISABLED - Uncomment to enable
                    <button class="<?php echo $activeTab === 'card' ? 'active' : ''; ?>" onclick="showTab('card')">
                        💳 Nạp Thẻ Cào
                    </button>
                    -->
                    
                    <button class="active" onclick="showTab('bank')">
                        🏦 Nạp qua ngân hàng
                    </button>
                </div>

                <!-- ============================================================ -->
                <!-- CARD RECHARGE TAB - COMPLETELY COMMENTED OUT -->
                <!-- ============================================================ -->
                <!--
                <div id="card-recharge" class="tab-content <?php echo $activeTab === 'card' ? 'active' : ''; ?>"
                    style="padding: 30px;">
                    <h3
                        style="margin-bottom: 25px; color: #f8feffff; font-size: 24px; font-family: 'Bangers', cursive;">
                        💳 Nạp Thẻ Cào
                    </h3>

                    <div class="recharge-form">
                        <h4>📝 Thông Tin Thẻ Cào</h4>
                        <?php if ($bonus_percent > 0): ?>
                            <div class="bonus-info">
                                <i class="fa-solid fa-gift"></i>
                                <div class="bonus-text">
                                    <strong>🎉 Khuyến mãi nạp tiền: +<?= $bonus_percent ?>%</strong>
                                    <small>Nhận ngay <?= $bonus_percent ?>% tiền thưởng khi nạp !</small>
                                </div>
                            </div>
                        <?php endif; ?>
                        <form id="cardRechargeForm">
                            <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                            <div class="form-group">
                                <label for="card_type">Loại thẻ <span style="color:red;">*</span></label>
                                <select id="card_type" name="card_type" required>
                                    <option value="">-- Chọn loại thẻ --</option>
                                    <option value="VIETTEL">Viettel</option>
                                    <option value="VINAPHONE">Vinaphone</option>
                                    <option value="MOBIFONE">Mobifone</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="card_amount">Mệnh giá <span style="color:red;">*</span></label>
                                <select id="card_amount" name="card_amount" required>
                                    <option value="">-- Chọn mệnh giá --</option>
                                    <option value="10000">10,000đ</option>
                                    <option value="20000">20,000đ</option>
                                    <option value="30000">30,000đ</option>
                                    <option value="50000">50,000đ</option>
                                    <option value="100000">100,000đ</option>
                                    <option value="200000">200,000đ</option>
                                    <option value="300000">300,000đ</option>
                                    <option value="500000">500,000đ</option>
                                </select>
                            </div>

                            <div class="form-group">
                                <label for="card_serial">Số Seri <span style="color:red;">*</span></label>
                                <input type="text" id="card_serial" name="card_serial" placeholder="Nhập số seri thẻ"
                                    required pattern="[0-9]{10,20}" title="Số seri phải từ 10-20 chữ số">
                            </div>

                            <div class="form-group">
                                <label for="card_code">Mã thẻ <span style="color:red;">*</span></label>
                                <input type="text" id="card_code" name="card_code" placeholder="Nhập mã thẻ" required
                                    pattern="[0-9]{10,20}" title="Mã thẻ phải từ 10-20 chữ số">
                            </div>

                            <button type="submit" class="btn-submit" id="cardSubmitBtn">
                                🚀 Nạp Thẻ
                            </button>
                        </form>
                        <div class="alert-warning-custom">
                            <h6><i class="fa-solid fa-triangle-exclamation"></i> Lưu ý quan trọng:</h6>
                            <ul>
                                <li><strong>QUAN TRỌNG:</strong> Vui lòng nhập ĐÚNG số tiền trên thẻ cào
                                </li>
                                <li>Sau khi hệ thống quét thẻ thành công, tiền sẽ tự động cộng vào tài khoản trong 1-5
                                    phút
                                </li>
                                <li>Nếu quá 10 phút chưa nhận được tiền, vui lòng liên hệ Admin</li>
                                <?php if ($bonus_percent > 0): ?>
                                    <li>Bạn sẽ nhận thêm <strong>
                                            <?= $bonus_percent ?>%
                                        </strong> vào ngày <span id="today"></span> tiền thưởng khi nạp </li>
                                <?php endif; ?>
                            </ul>
                        </div>
                    </div>

                    <div class="history-section">
                        <h3 class="card-color">📜 Lịch Sử Nạp Thẻ Cào</h3>
                        <div class="loading-spinner" id="cardLoadingSpinner">
                            <div class="spinner"></div>
                            <p>Đang tải...</p>
                        </div>
                        <div class="history-table-wrapper">
                            <table class="history-table" id="cardHistoryTable">
                                <thead>
                                    <tr>
                                        <th>Thời Gian</th>
                                        <th>Loại Thẻ</th>
                                        <th>Số Tiền</th>
                                        <th>Serial</th>
                                        <th>Trạng Thái</th>
                                        <th>Mã GD</th>
                                    </tr>
                                </thead>
                                <tbody>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
                -->
                <!-- END CARD RECHARGE TAB -->

                <!-- ============================================================ -->
                <!-- BANK TRANSFER TAB - ACTIVE -->
                <!-- ============================================================ -->
                <div id="bank-recharge" class="tab-content active" style="padding: 30px;">
                    <h3
                        style="margin-bottom: 25px; color: #f6fdffff; font-size: 24px; font-family: 'Bangers', cursive;">
                        🏦 Nạp Tiền Qua Ngân Hàng
                    </h3>

                    <div class="bank-recharge-grid">
                        <!-- Left Column: Bank Info & Amount Input -->
                        <div>
                            <div class="bank-info-box" id="bankInfoBox" style="display:none;">
                                <h5><strong>🏦 Thông Tin Chuyển Khoản</strong></h5>

                                <div class="info-item">
                                    <small>Ngân hàng:</small>
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <strong id="displayBankName">-</strong>
                                        <button class="copy-btn" data-copy="" data-target="bank_name" type="button">📋</button>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <small>Số tài khoản:</small>
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <strong id="displayAccountNumber">-</strong>
                                        <button class="copy-btn" data-copy="" data-target="account_number" type="button">📋</button>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <small>Chủ tài khoản:</small>
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <strong id="displayAccountName">-</strong>
                                        <button class="copy-btn" data-copy="" data-target="account_name" type="button">📋</button>
                                    </div>
                                </div>

                                <div class="info-item">
                                    <small>Nội dung chuyển khoản:</small>
                                    <div style="display:flex;justify-content:space-between;align-items:center;">
                                        <strong id="displayTransferNote">-</strong>
                                        <button class="copy-btn" data-copy="" data-target="transfer_note" type="button">📋</button>
                                    </div>
                                </div>
                            </div>

                            <!-- Amount Input Form -->
                            <div class="bank-amount-form">
                                <h6>💰 Nhập Số Tiền Nạp</h6>

                                <?php if ($bonus_percent > 0): ?>
                                    <div class="bonus-info">
                                        <i class="fa-solid fa-gift"></i>
                                        <div class="bonus-text">
                                            <strong>🎉 Khuyến mãi nạp tiền: +<?= $bonus_percent ?>%</strong>
                                            <small>Nhận ngay <?= $bonus_percent ?>% tiền thưởng khi nạp qua ngân
                                                hàng!</small>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <form id="bankRechargeForm">
                                    <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                                    
                                    <div class="amount-input-group">
                                        <input type="number" id="bankAmount" name="amount" placeholder="Nhập số tiền cần nạp" 
                                               min="10000" max="50000000" step="1000" value="" required>
                                        <span class="currency">VNĐ</span>
                                    </div>

                                    <div class="quick-amounts">
                                        <button type="button" class="quick-amount-btn" data-amount="10000">10,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="20000">20,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="30000">30,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="50000">50,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="100000">100,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="200000">200,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="500000">500,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="1000000">1,000,000đ</button>
                                        <button type="button" class="quick-amount-btn" data-amount="2000000">2,000,000đ</button>
                                    </div>

                                    <button type="submit" class="btn-submit" id="bankSubmitBtn">
                                        🚀 Tạo Mã Thanh Toán
                                    </button>
                                </form>
                            </div>
                        </div>

                        <!-- Right Column: QR Code Display -->
                        <div>
                            <div class="qr-box">
                                <h6>📱 Quét Mã QR để Chuyển Khoản</h6>

                                <div id="qrCodeContainer">
                                    <div class="qr-placeholder">
                                        <i class="fa-solid fa-qrcode"></i>
                                        <p>Nhập số tiền và nhấn "Tạo Mã QR"<br>để hiển thị mã QR</p>
                                    </div>
                                </div>

                                <div id="transferInfo" style="display: none;">
                                    <div class="transfer-instructions">
                                        <h6><i class="fa-solid fa-circle-info"></i> Hướng dẫn chuyển khoản:</h6>
                                        <ol>
                                            <li>Mở ứng dụng <strong>Mobile Banking</strong> của bạn</li>
                                            <li>Quét mã QR hoặc chuyển khoản thủ công</li>
                                            <li>Kiểm tra số tiền: <strong id="displayAmount">0đ</strong></li>
                                            <li>Kiểm tra nội dung: <strong id="displayTransferNote2">-</strong></li>
                                            <li>Xác nhận chuyển tiền</li>
                                            <li>Tiền sẽ được cộng tự động sau <strong>1-5 phút</strong></li>
                                        </ol>
                                    </div>
                                </div>
                            </div>

                            <div class="alert-warning-custom">
                                <h6><i class="fa-solid fa-triangle-exclamation"></i> Lưu ý quan trọng:</h6>
                                <ul>
                                    <li><strong>QUAN TRỌNG:</strong> Vui lòng nhập CHÍNH XÁC nội dung chuyển khoản</li>
                                    <li>Sau khi chuyển khoản thành công, tiền sẽ tự động cộng vào tài khoản trong 1-5 phút</li>
                                    <li>Nếu quá 10 phút chưa nhận được tiền, vui lòng liên hệ Admin</li>
                                    <?php if ($bonus_percent > 0): ?>
                                        <li>Bạn sẽ nhận thêm <strong><?= $bonus_percent ?>%</strong> vào ngày
                                            <span id="today1"></span> tiền thưởng khi nạp
                                        </li>
                                    <?php endif; ?>
                                </ul>
                            </div>
                        </div>
                    </div>

                    <!-- ✅ Bank Recharge History - WITH RESPONSIVE WRAPPER -->
                    <div class="history-section" style="margin-top: 30px;">
                        <h3 class="card-color">📜 Lịch Sử Nạp Tiền Ngân Hàng</h3>
                        <div class="loading-spinner" id="bankLoadingSpinner">
                            <div class="spinner"></div>
                            <p>Đang tải...</p>
                        </div>
                        
                        <!-- ✅ RESPONSIVE TABLE WRAPPER -->
                        <div class="history-table-wrapper">
                            <table class="history-table" id="bankHistoryTable">
                                <thead>
                                    <tr>
                                        <th>Thời Gian</th>
                                        <th>Ngân Hàng</th>
                                        <th>Số Tiền</th>
                                        <th>Ghi Chú</th>
                                        <th>Trạng Thái</th>
                                        <th>Mã GD</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <!-- Data will be loaded via Ajax -->
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- jQuery -->
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    
    <!-- Recharge System JavaScript -->
    <script src="/assets/js/recharge.js?v=<?= time() ?>"></script>
    
    <!-- Inline functions for onclick attributes -->
    <script>
        // Quick amount selection
        $(document).on('click', '.quick-amount-btn', function() {
            const amount = $(this).data('amount');
            $('#bankAmount').val(amount);
        });

        // Copy bank info - updated to work with new copy system
        window.copyBankInfo = function(target) {
            let text = '';
            if (target === 'bank_name') {
                text = $('#displayBankName').text();
            } else if (target === 'account_number') {
                text = $('#displayAccountNumber').text();
            } else if (target === 'account_name') {
                text = $('#displayAccountName').text();
            } else if (target === 'transfer_note') {
                text = $('#displayTransferNote').text();
            }
            
            const button = $('[data-target="' + target + '"]');
            copyToClipboard(text, button);
        };
        
        // ✅ DISABLE CARD TAB - Only show bank tab
        function showTab(tabName) {
            // Force bank tab only
            if (tabName === 'card') {
                console.log('Card recharge is disabled');
                return;
            }
            
            // Show bank tab
            $('.tab-content').removeClass('active');
            $('#bank-recharge').addClass('active');
            
            $('.recharge-tabs button').removeClass('active');
            $('.recharge-tabs button[onclick*="bank"]').addClass('active');
        }
    </script>

    <?php include 'includes/footer.php'; ?>
</body>

</html>