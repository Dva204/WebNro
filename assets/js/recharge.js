/**
 * Recharge System JavaScript - FIXED VERSION
 * Handles card and bank recharge functionality
 * ✅ FIX: Reset UI to initial state after successful payment
 */

// Global variables
let paymentData = null;
let paymentCheckInterval = null;
let countdownInterval = null;

// ============================================================================
// INITIALIZATION
// ============================================================================

$(document).ready(function () {
    console.log('Recharge system initialized');

    // Load initial data
    loadCardHistory();
    loadBankHistory();

    // Setup event handlers
    setupEventHandlers();

    // ✅ NEW: Handle PayOS redirect callback
    handlePayOSCallback();

    // Check for existing pending payment on page load (only if not coming from PayOS)
    const urlParams = new URLSearchParams(window.location.search);
    if (!urlParams.has('status')) {
        checkExistingPayment();
    }
});

// ============================================================================
// ✅ NEW: HANDLE PAYOS CALLBACK
// ============================================================================

function handlePayOSCallback() {
    const urlParams = new URLSearchParams(window.location.search);
    const status = urlParams.get('status');
    const code = urlParams.get('code');
    const orderCode = urlParams.get('orderCode');

    // If redirected from PayOS
    if (status && (status === 'PAID' || status === 'success')) {
        console.log('PayOS callback detected:', { status, code, orderCode });

        // Show success message
        showAlert('✅ Thanh toán thành công! Đang kiểm tra và cập nhật số dư...', 'success');

        // Stop any existing intervals
        stopPaymentAutoCheck();
        if (countdownInterval) {
            clearInterval(countdownInterval);
            countdownInterval = null;
        }

        // ✅ CRITICAL: Reset UI to initial state
        resetPaymentUI();

        // Clean URL (remove query params) after 2 seconds
        setTimeout(() => {
            const cleanUrl = window.location.protocol + '//' + 
                           window.location.host + 
                           window.location.pathname + 
                           '?tab=bank';
            window.history.replaceState({}, document.title, cleanUrl);
        }, 2000);

        // Reload histories to show the successful transaction
        setTimeout(() => {
            loadBankHistory();
        }, 1000);

        // Clear any stored payment data
        paymentData = null;

    } else if (status === 'CANCELLED' || status === 'cancel') {
        console.log('Payment cancelled by user');
        showAlert('⚠️ Thanh toán đã bị hủy. Vui lòng thử lại.', 'warning');

        // Reset UI
        resetPaymentUI();

        // Clean URL
        setTimeout(() => {
            const cleanUrl = window.location.protocol + '//' + 
                           window.location.host + 
                           window.location.pathname + 
                           '?tab=bank';
            window.history.replaceState({}, document.title, cleanUrl);
        }, 1500);

    } else if (code === '00' && status === undefined) {
        // Also handle case where only code=00 is present (some PayOS versions)
        console.log('Payment completed (code=00)');
        showAlert('✅ Thanh toán thành công! Đang cập nhật...', 'success');
        
        resetPaymentUI();
        
        setTimeout(() => {
            const cleanUrl = window.location.protocol + '//' + 
                           window.location.host + 
                           window.location.pathname + 
                           '?tab=bank';
            window.history.replaceState({}, document.title, cleanUrl);
            loadBankHistory();
        }, 1500);
    }
}

// ============================================================================
// ✅ NEW: RESET PAYMENT UI TO INITIAL STATE
// ============================================================================

function resetPaymentUI() {
    console.log('Resetting payment UI to initial state...');

    // Hide bank info box
    $('#bankInfoBox').fadeOut(300, function() {
        $(this).hide();
    });

    // Reset QR container to placeholder
    $('#qrCodeContainer').fadeOut(300, function() {
        $(this).html(`
            <div class="qr-placeholder">
                <i class="fa-solid fa-qrcode"></i>
                <p>Nhập số tiền và nhấn "Tạo Mã QR"<br>để hiển thị mã QR</p>
            </div>
        `).fadeIn(300);
    });

    // Hide transfer info
    $('#transferInfo').fadeOut(300);

    // Reset form
    $('#bankRechargeForm')[0].reset();

    // Reset button state
    $('#bankSubmitBtn').prop('disabled', false).html('🚀 Tạo Mã Thanh Toán');

    // Clear payment data
    paymentData = null;

    // Stop all intervals
    stopPaymentAutoCheck();
    if (countdownInterval) {
        clearInterval(countdownInterval);
        countdownInterval = null;
    }

    console.log('✅ Payment UI reset complete');
}

// ============================================================================
// EVENT HANDLERS SETUP
// ============================================================================

function setupEventHandlers() {
    // Card Recharge Form
    $('#cardRechargeForm').on('submit', handleCardRecharge);

    // Bank Recharge Form
    $('#bankRechargeForm').on('submit', handleBankRecharge);

    // Copy buttons
    $(document).on('click', '.copy-btn', function () {
        const text = $(this).data('copy');
        copyToClipboard(text, $(this));
    });

    // Page visibility change - recheck payment when user returns
    document.addEventListener('visibilitychange', function () {
        if (!document.hidden && paymentData && paymentData.request_id) {
            console.log('Page visible again, rechecking payment status...');
            checkPaymentStatus();
        }
    });
}

// ============================================================================
// TAB SWITCHING
// ============================================================================

function showTab(tabName) {
    // Hide all tabs
    $('.tab-content').removeClass('active');

    // Show selected tab
    $('#' + tabName + '-recharge').addClass('active');

    // Update active tab button
    $('.recharge-tabs button').removeClass('active');
    $('.recharge-tabs button').each(function () {
        if ($(this).attr('onclick').includes(tabName)) {
            $(this).addClass('active');
        }
    });

    // Update URL without reload
    const url = new URL(window.location);
    url.searchParams.set('tab', tabName);
    window.history.pushState({}, '', url);
}

// ============================================================================
// CARD RECHARGE
// ============================================================================

function handleCardRecharge(e) {
    e.preventDefault();

    const form = $(this);
    const submitBtn = $('#cardSubmitBtn');
    const formData = new FormData(form[0]);

    // Disable submit button
    submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Đang xử lý...');

    $.ajax({
        url: '/ajax/client/recharge/card_recharge.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                showAlert('✅ ' + response.message, 'success');
                form[0].reset();
                loadCardHistory();

                // Show bonus info if applicable
                if (response.data && response.data.bonus_amount > 0) {
                    const bonusMsg = `🎁 Bạn sẽ nhận thêm ${response.data.bonus_amount.toLocaleString('vi-VN')}đ tiền thưởng!`;
                    setTimeout(() => showAlert(bonusMsg, 'info'), 2000);
                }
            } else {
                showAlert('❌ ' + response.message, 'error');
            }
        },
        error: function (xhr) {
            let errorMsg = 'Có lỗi xảy ra khi nạp thẻ.';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) {
                    errorMsg = response.message;
                }
            } catch (e) {
                console.error('Parse error:', e);
            }
            showAlert('❌ ' + errorMsg, 'error');
        },
        complete: function () {
            submitBtn.prop('disabled', false).html('🚀 Nạp Thẻ');
        }
    });
}

function loadCardHistory() {
    $('#cardLoadingSpinner').show();
    $('#cardHistoryTable').hide();

    $.ajax({
        url: '/ajax/client/recharge/get_card_history.php',
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data) {
                displayCardHistory(response.data);
            } else {
                $('#cardHistoryTable tbody').html('<tr><td colspan="6" class="text-center">Không có dữ liệu</td></tr>');
            }
        },
        error: function () {
            $('#cardHistoryTable tbody').html('<tr><td colspan="6" class="text-center text-danger">Không thể tải lịch sử</td></tr>');
        },
        complete: function () {
            $('#cardLoadingSpinner').hide();
            $('#cardHistoryTable').show();
        }
    });
}

function displayCardHistory(data) {
    let html = '';

    if (data.length === 0) {
        html = '<tr><td colspan="6" class="text-center">Chưa có giao dịch nào</td></tr>';
    } else {
        data.forEach(function (item) {
            const statusClass = item.status_class || 'unknown';
            const statusText = item.status_text || 'Không xác định';

            html += `
                <tr>
                    <td>${item.created_at_formatted || ''}</td>
                    <td>${item.card_type || ''}</td>
                    <td>${item.amount_formatted || ''}</td>
                    <td>${item.card_serial || ''}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>${item.request_id || ''}</td>
                </tr>
            `;
        });
    }

    $('#cardHistoryTable tbody').html(html);
}

// ============================================================================
// BANK RECHARGE (PAYOS)
// ============================================================================

function handleBankRecharge(e) {
    e.preventDefault();

    const form = $(this);
    const submitBtn = $('#bankSubmitBtn');
    const formData = new FormData(form[0]);

    // Disable submit button
    submitBtn.prop('disabled', true).html('<i class="fa-solid fa-spinner fa-spin"></i> Đang tạo mã thanh toán...');

    $.ajax({
        url: '/ajax/client/recharge/bank_recharge_payos.php',
        type: 'POST',
        data: formData,
        processData: false,
        contentType: false,
        dataType: 'json',
        success: function (response) {
            if (response.success) {
                showAlert('✅ ' + response.message, 'success');
                form[0].reset();

                // Display payment info
                if (response.data) {
                    displayPaymentInfo(response.data);
                }

                loadBankHistory();
            } else {
                showAlert('❌ ' + response.message, 'error');
            }
        },
        error: function (xhr) {
            let errorMsg = 'Có lỗi xảy ra khi tạo mã thanh toán.';
            try {
                const response = JSON.parse(xhr.responseText);
                if (response.message) {
                    errorMsg = response.message;
                }
            } catch (e) {
                console.error('Parse error:', e);
            }
            showAlert('❌ ' + errorMsg, 'error');
        },
        complete: function () {
            submitBtn.prop('disabled', false).html('🚀 Tạo Mã Thanh Toán');
        }
    });
}

function loadBankHistory() {
    $('#bankLoadingSpinner').show();
    $('#bankHistoryTable').hide();

    $.ajax({
        url: '/ajax/client/recharge/get_bank_history.php',
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data) {
                displayBankHistory(response.data);
            } else {
                $('#bankHistoryTable tbody').html('<tr><td colspan="6" class="text-center">Không có dữ liệu</td></tr>');
            }
        },
        error: function () {
            $('#bankHistoryTable tbody').html('<tr><td colspan="6" class="text-center text-danger">Không thể tải lịch sử</td></tr>');
        },
        complete: function () {
            $('#bankLoadingSpinner').hide();
            $('#bankHistoryTable').show();
        }
    });
}

function displayBankHistory(data) {
    let html = '';

    if (data.length === 0) {
        html = '<tr><td colspan="6" class="text-center">Chưa có giao dịch nào</td></tr>';
    } else {
        data.forEach(function (item) {
            const statusClass = item.status_class || 'unknown';
            const statusText = item.status_text || 'Không xác định';

            html += `
                <tr>
                    <td>${item.created_at_formatted || ''}</td>
                    <td>${item.bank_name || ''}</td>
                    <td>${item.amount_formatted || ''}</td>
                    <td>${item.transfer_note || ''}</td>
                    <td><span class="status-badge ${statusClass}">${statusText}</span></td>
                    <td>${item.request_id || ''}</td>
                </tr>
            `;
        });
    }

    $('#bankHistoryTable tbody').html(html);
}

// ============================================================================
// CHECK EXISTING PAYMENT ON PAGE LOAD
// ============================================================================

function checkExistingPayment() {
    $.ajax({
        url: '/ajax/client/recharge/get_pending_payment.php',
        type: 'GET',
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data) {
                console.log('Found existing pending payment:', response.data);
                displayPaymentInfo(response.data);
            }
        },
        error: function (xhr) {
            console.log('No existing pending payment found');
        }
    });
}

// ============================================================================
// PAYMENT STATUS CHECK
// ============================================================================

function checkPaymentStatus() {
    if (!paymentData || !paymentData.request_id) {
        console.log('No payment data to check');
        return;
    }

    $.ajax({
        url: '/ajax/client/recharge/check_status.php',
        type: 'GET',
        data: {
            request_id: paymentData.request_id,
            type: 'bank'
        },
        dataType: 'json',
        success: function (response) {
            if (response.success && response.data) {
                console.log('Payment status:', response.data.status);

                if (response.data.status === 1) {
                    // Success
                    stopPaymentAutoCheck();
                    showAlert('✅ Thanh toán thành công! Tiền đã được cộng vào tài khoản.', 'success');

                    // ✅ IMPORTANT: Reset UI after successful payment
                    setTimeout(() => {
                        resetPaymentUI();
                        loadBankHistory();
                    }, 2000);
                }
                // Status 0 = still processing, continue checking
            }
        },
        error: function () {
            console.log('Error checking payment status');
        }
    });
}

function startPaymentAutoCheck() {
    // Stop any existing interval
    stopPaymentAutoCheck();

    // Check every 3 seconds
    paymentCheckInterval = setInterval(function () {
        checkPaymentStatus();
    }, 3000);

    console.log('Started auto-check for payment status');
}

function stopPaymentAutoCheck() {
    if (paymentCheckInterval) {
        clearInterval(paymentCheckInterval);
        paymentCheckInterval = null;
        console.log('Stopped auto-check for payment status');
    }
}

// ============================================================================
// PAYMENT INFO DISPLAY
// ============================================================================

function displayPaymentInfo(data) {
    paymentData = data;

    // Generate VietQR URL
    const accountNumber = data.bank_info.account_number || '';
    const amount = data.amount || 0;
    const orderCode = data.order_code || '';

    const qrUrl = `https://img.vietqr.io/image/970422-${accountNumber}-compact2.jpg?amount=${amount}&addInfo=${encodeURIComponent(orderCode)}`;

    const checkoutUrl = data.checkout_url || '';
    const bankInfo = data.bank_info || {};
    const formattedAmount = amount.toLocaleString('vi-VN') + 'đ';

    // Update bank info
    $('#displayBankName').text(bankInfo.bank_name || 'MBBANK');
    $('#displayAccountNumber').text(bankInfo.account_number || '');
    $('#displayAccountName').text(bankInfo.account_name || '');
    $('#displayTransferNote').text(orderCode);
    $('#displayTransferNote2').text(orderCode);
    $('#bankInfoBox').show();

    // Bonus info
    let bonusInfo = '';
    if (data.bonus_percent > 0) {
        const bonusAmount = (data.bonus_amount || 0).toLocaleString('vi-VN');
        const totalAmount = (data.total_amount || amount).toLocaleString('vi-VN');
        bonusInfo = `
            <div style="background: #d4edda; padding: 12px; border-radius: 8px; margin-top: 15px; border-left: 4px solid #28a745;">
                <strong style="color: #155724;">🎁 Khuyến mãi: +${bonusAmount}đ (${data.bonus_percent}%)</strong><br>
                <small style="color: #155724;">Tổng sẽ nhận: <strong>${totalAmount}đ</strong></small>
            </div>
        `;
    }

    // Display QR with VietQR
    let qrHtml = `
        <img src="${qrUrl}" 
            alt="VietQR Code" 
            style="max-width: 100%; height: auto; border-radius: 12px; box-shadow: 0 4px 12px rgba(0,0,0,0.1);">
        <p style="margin-top: 15px; color: #667eea; font-weight: 700; font-size: 18px;">
            Số tiền: ${formattedAmount}
        </p>
        ${bonusInfo}
        <a href="${checkoutUrl}" 
           target="_blank" 
           class="btn-checkout" 
           style="display: inline-block; margin-top: 15px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; padding: 12px 24px; border-radius: 8px; text-decoration: none; font-weight: 600;">
            🚀 Thanh Toán Ngay
        </a>
        <p style="margin-top: 10px; font-size: 12px; color: #6c757d;">
            💡 Quét QR bằng app Banking hoặc click nút trên
        </p>
    `;

    // Add countdown if has time_remaining
    if (data.time_remaining) {
        qrHtml += `
            <div id="countdownTimer" style="margin-top: 15px; padding: 10px; background: #6180deff; border-radius: 8px;">
                <i class="fa-solid fa-clock"></i> Thời gian còn lại: <strong id="timeLeft">--:--</strong>
            </div>
        `;
        startCountdown(data.time_remaining);
    }

    $('#qrCodeContainer').html(qrHtml);
    $('#displayAmount').text(formattedAmount);
    $('#transferInfo').show();

    // Start auto-check
    startPaymentAutoCheck();
}

// ============================================================================
// COUNTDOWN TIMER
// ============================================================================

function startCountdown(seconds) {
    if (countdownInterval) clearInterval(countdownInterval);

    let timeLeft = seconds;

    function updateTimer() {
        if (timeLeft <= 0) {
            $('#timeLeft').text('Hết hạn').css('color', '#dc3545');
            clearInterval(countdownInterval);
            countdownInterval = null;

            // Stop auto-check
            if (paymentCheckInterval) {
                clearInterval(paymentCheckInterval);
                paymentCheckInterval = null;
            }

            // Show expiration message
            showAlert('⚠️ Mã thanh toán đã hết hạn. Vui lòng tạo mã mới.', 'warning');

            // ✅ Reset UI after expiration
            setTimeout(() => {
                resetPaymentUI();
            }, 2000);

            return;
        }

        const minutes = Math.floor(timeLeft / 60);
        const secs = timeLeft % 60;
        $('#timeLeft').text(`${minutes}:${secs.toString().padStart(2, '0')}`);

        // Warning color when less than 60 seconds
        if (timeLeft <= 60) {
            $('#timeLeft').css('color', '#dc3545');
        }

        timeLeft--;
    }

    updateTimer();
    countdownInterval = setInterval(updateTimer, 1000);
}

// ============================================================================
// UTILITY FUNCTIONS
// ============================================================================

function showAlert(message, type = 'info') {
    const alertBox = $('#alertMessage');
    alertBox.removeClass('success error warning info').addClass(type);
    alertBox.text(message).fadeIn();

    setTimeout(() => {
        alertBox.fadeOut();
    }, 5000);
}

function copyToClipboard(text, button) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(text).then(() => {
            const originalHtml = button.html();
            button.html('<i class="fa-solid fa-check"></i> Đã sao chép!');
            setTimeout(() => {
                button.html(originalHtml);
            }, 2000);
        }).catch(err => {
            console.error('Failed to copy:', err);
            fallbackCopy(text, button);
        });
    } else {
        fallbackCopy(text, button);
    }
}

function fallbackCopy(text, button) {
    const textarea = document.createElement('textarea');
    textarea.value = text;
    textarea.style.position = 'fixed';
    textarea.style.opacity = '0';
    document.body.appendChild(textarea);
    textarea.select();
    
    try {
        document.execCommand('copy');
        const originalHtml = button.html();
        button.html('<i class="fa-solid fa-check"></i> Đã sao chép!');
        setTimeout(() => {
            button.html(originalHtml);
        }, 2000);
    } catch (err) {
        console.error('Fallback copy failed:', err);
        showAlert('❌ Không thể sao chép. Vui lòng copy thủ công.', 'error');
    }
    
    document.body.removeChild(textarea);
}

// Display today's date for bonus section
document.addEventListener('DOMContentLoaded', function () {
    const el = document.getElementById('today');
    if (!el) return;
    
    const d = new Date();
    const formatted =
        String(d.getDate()).padStart(2, '0') + '/' +
        String(d.getMonth() + 1).padStart(2, '0') + '/' +
        d.getFullYear();

    el.innerText = formatted;
});