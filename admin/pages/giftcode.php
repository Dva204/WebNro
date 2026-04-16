<?php
$kmess = 16;
$page = isset($_REQUEST['page']) && $_REQUEST['page'] > 0 ? intval($_REQUEST['page']) : 1;
$start = isset($_REQUEST['page']) ? $page * $kmess - $kmess : (isset($_GET['start']) ? abs(intval($_GET['start'])) : 0);

// Danh sách giftcode - dùng đúng tên bảng và cột
$list = mysqli_query(
    $CVH->connect_db(),
    "SELECT gc.* FROM giftcode gc ORDER BY gc.create_date DESC LIMIT $start, $kmess"
);

$tong_query = mysqli_query($CVH->connect_db(), "SELECT COUNT(*) as total FROM `giftcode`");
$tong_row = mysqli_fetch_assoc($tong_query);
$tong = $tong_row['total'];

// Lịch sử dùng giftcode - lấy từ cột listUser trong bảng giftcode
// listUser chứa JSON danh sách player_id đã dùng
$history_list = mysqli_query(
    $CVH->connect_db(),
    "SELECT id, code, listUser, create_date, expired 
     FROM giftcode 
     WHERE listUser IS NOT NULL AND listUser != '' AND listUser != '[]'
     ORDER BY create_date DESC LIMIT $start, $kmess"
);

$history_tong_query = mysqli_query($CVH->connect_db(), "SELECT COUNT(*) as total FROM `giftcode` WHERE listUser IS NOT NULL AND listUser != '' AND listUser != '[]'");
$history_tong_row = mysqli_fetch_assoc($history_tong_query);
$history_tong = $history_tong_row['total'];

$itemTemplates = [];
$q1 = mysqli_query($CVH->connect_db(), "SELECT id, NAME FROM item_template ORDER BY id ASC");
while ($r = mysqli_fetch_assoc($q1)) {
    $itemTemplates[$r['id']] = $r['NAME'];
}

$itemOptionTemplates = [];
$q2 = mysqli_query($CVH->connect_db(), "SELECT id, NAME FROM item_option_template ORDER BY id ASC");
while ($r = mysqli_fetch_assoc($q2)) {
    $itemOptionTemplates[$r['id']] = $r['NAME'];
}

// Build option HTML strings once (reused in JS template literals via PHP)
ob_start();
$q_items = mysqli_query($CVH->connect_db(), "SELECT id, NAME FROM item_template ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($q_items)) {
    echo '<option value="' . (int)$row['id'] . '">' . (int)$row['id'] . ' - ' . htmlspecialchars($row['NAME']) . '</option>';
}
$itemOptionsHTML = ob_get_clean();

ob_start();
$q_opts = mysqli_query($CVH->connect_db(), "SELECT id, NAME FROM item_option_template ORDER BY id ASC");
while ($row = mysqli_fetch_assoc($q_opts)) {
    echo '<option value="' . (int)$row['id'] . '">' . (int)$row['id'] . ' - ' . htmlspecialchars($row['NAME']) . '</option>';
}
$optionOptionsHTML = ob_get_clean();

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
?>
<div id="content" class="app-content">
    <div class="row">
        <div class="col-xl-12 mb-3">
            <div class="card h-100">
                <div class="card-body">
                    <style>
                        #gift-left .card-title {
                            font-weight: 600;
                        }

                        #gift-preview .card-title {
                            font-weight: 600;
                        }

                        .preview-card {
                            border: 1px solid #e5e7eb;
                            border-radius: 10px;
                            background: #fafafa;
                        }

                        .thumb-box {
                            width: 96px;
                            height: 96px;
                            border-radius: 10px;
                            background: linear-gradient(135deg, #f3f4f6 0%, #ffffff 100%);
                            border: 1px solid #e5e7eb;
                            display: flex;
                            align-items: center;
                            justify-content: center;
                            margin-right: 14px;
                            overflow: hidden;
                        }

                        .thumb-box img {
                            width: 100%;
                            height: 100%;
                            object-fit: contain;
                        }

                        .meta-line {
                            color: #6b7280;
                            font-size: 12px;
                        }

                        .divider-soft {
                            height: 1px;
                            background: #eee;
                            margin: 10px 0;
                        }

                        .item-row {
                            border: 1px solid #e5e7eb;
                            border-radius: 8px;
                            padding: 15px;
                            margin-bottom: 15px;
                            background: #f9fafb;
                        }

                        .item-row-header {
                            display: flex;
                            justify-content: space-between;
                            align-items: center;
                            margin-bottom: 10px;
                            font-weight: 600;
                        }
                    </style>
                    <form id="addgiftForm" class="row" includes="true" method="POST"
                        action="/ajax/admin/giftcode/addgift.php" href="<?php echo getCurrentURL(); ?>">
                        <input type="hidden" name="csrf_token"
                            value="<?php echo htmlspecialchars($_SESSION['csrf_token']); ?>" />
                        <div class="row g-3">
                            <div class="col-12 col-lg-8" id="gift-left">
                                <div class="card h-100">
                                    <div class="card-body">
                                        <div class="card-title mb-3">Thiết lập Giftcode</div>

                                        <div class="row">
                                            <div class="col-sm-12 col-md-4">
                                                <div class="input-group mb-3">
                                                    <div class="w-100">
                                                        <label class="form-label mb-1">Mã giftcode</label>
                                                        <input type="text" class="form-control" name="code"
                                                            placeholder="Nhập mã giftcode (ví dụ: SUMMER2025)" required>
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-12 col-md-4">
                                                <div class="input-group mb-3">
                                                    <div class="w-100">
                                                        <!-- Tên field đúng với cột DB: expired -->
                                                        <label class="form-label mb-1">Ngày hết hạn</label>
                                                        <input type="date" class="form-control" name="expired">
                                                    </div>
                                                </div>
                                            </div>
                                            <div class="col-sm-12 col-md-4">
                                                <div class="input-group mb-3">
                                                    <div class="w-100">
                                                        <!-- Cột limit trong bảng giftcode -->
                                                        <label class="form-label mb-1">Giới hạn lượt dùng</label>
                                                        <input type="number" class="form-control" name="limit"
                                                            placeholder="0 = không giới hạn" min="0" value="0">
                                                    </div>
                                                </div>
                                            </div>
                                        </div>

                                        <!-- Danh sách vật phẩm -->
                                        <div class="mb-3">
                                            <label class="form-label fw-semibold">Danh sách vật phẩm</label>
                                            <div id="items-container"></div>
                                            <button type="button" class="btn btn-primary btn-sm" onclick="addItemRow()">
                                                <i class="fa fa-plus"></i> Thêm vật phẩm
                                            </button>
                                        </div>

                                        <div class="col-sm-12 col-md-6 mt-3">
                                            <button type="button" class="btn btn-danger" id="btn-save-giftcode"
                                                onclick="confirmSaveGiftcode()">
                                                <i class="fa fa-save"></i> Lưu Lại
                                            </button>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <div class="col-12 col-lg-4" id="gift-preview">
                                <div class="card preview-card h-100">
                                    <div class="card-body">
                                        <div class="card-title mb-3">Xem trước giftcode</div>
                                        <div class="meta-line mb-2">Mã: <span id="preview_code" class="fw-bold">-</span>
                                        </div>
                                        <div class="meta-line mb-2">Ngày hết hạn: <span id="preview_expires">-</span>
                                        </div>
                                        <div class="meta-line mb-3">Giới hạn: <span id="preview_limit">-</span></div>
                                        <div class="divider-soft"></div>
                                        <div class="fw-semibold mb-2">Danh sách vật phẩm:</div>
                                        <div id="preview_items" class="small">Chưa có vật phẩm nào</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Accordion with two tabs -->
    <div class="accordion" id="giftcodeAccordion">
        <!-- Tab 1: Danh Sách Giftcode -->
        <div class="accordion-item mb-3 shadow-none border rounded-top">
            <h2 class="accordion-header" id="headingGiftcodes">
                <button class="accordion-button fs-4 fw-semibold px-3 py-6 lh-base border-0 rounded-top"
                    type="button" data-bs-toggle="collapse" data-bs-target="#collapseGiftcodes"
                    aria-expanded="true" aria-controls="collapseGiftcodes">
                    Danh Sách Giftcode
                </button>
            </h2>
            <div id="collapseGiftcodes" class="accordion-collapse collapse show"
                aria-labelledby="headingGiftcodes" data-bs-parent="#giftcodeAccordion">
                <div class="accordion-body px-3 fw-normal">
                    <div class="table-responsive">
                        <table class="table search-table align-middle text-nowrap">
                            <thead class="header-item">
                                <tr>
                                    <th>STT</th>
                                    <th>Mã</th>
                                    <th>Giới hạn</th>
                                    <th>Đã dùng</th>
                                    <th>Ngày hết hạn</th>
                                    <th>Ngày tạo</th>
                                    <th>Thao tác</th>
                                </tr>
                            </thead>
                            <tbody id="result">
                                <?php
                                $i = $start + 1;
                                if (mysqli_num_rows($list) > 0) {
                                    while ($row = mysqli_fetch_assoc($list)) {
                                        // Đếm số người đã dùng từ listUser JSON
                                        $usedCount = 0;
                                        if (!empty($row['listUser'])) {
                                            $lu = json_decode($row['listUser'], true);
                                            $usedCount = is_array($lu) ? count($lu) : 0;
                                        }
                                        $isDeleted = (int)$row['Delete'] === 1;
                                        ?>
                                        <tr class="search-items <?php echo $isDeleted ? 'table-secondary' : ''; ?>">
                                            <td><?php echo $i++; ?></td>
                                            <td>
                                                <span class="fw-bold"><?php echo htmlspecialchars($row['code']); ?></span>
                                                <?php if ($isDeleted): ?>
                                                    <span class="badge bg-danger ms-1">Đã xóa</span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <?php echo (int)$row['limit'] > 0
                                                    ? (int)$row['limit'] . ' lượt'
                                                    : '<span class="text-muted">Không giới hạn</span>'; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-info"><?php echo $usedCount; ?> lượt</span>
                                            </td>
                                            <td>
                                                <?php echo !empty($row['expired'])
                                                    ? htmlspecialchars($row['expired'])
                                                    : '<span class="text-muted">Không giới hạn</span>'; ?>
                                            </td>
                                            <td><?php echo htmlspecialchars($row['create_date']); ?></td>
                                            <td>
                                                <div class="action-btn">
                                                    <button type="button" onclick="viewGiftcode(<?php echo (int)$row['id']; ?>)"
                                                        class="btn btn-sm btn-info">
                                                        <i class="fa fa-eye"></i>
                                                    </button>
                                                    <?php if (!$isDeleted): ?>
                                                    <button type="button" onclick="del_(<?php echo (int)$row['id']; ?>)"
                                                        class="btn btn-sm btn-danger ms-2">
                                                        <i class="fa fa-trash"></i>
                                                    </button>
                                                    <?php endif; ?>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php }
                                } else { ?>
                                    <tr class="text-center">
                                        <td colspan='7'>
                                            <img src="https://cdn-icons-png.flaticon.com/128/7466/7466139.png" width="50"
                                                class="img-fluid">
                                            <p class="pt-3"><b>Không có dữ liệu</b></p>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    if ($tong > $kmess) {
                        echo '<center>' . $CVH->phantrang('giftcode?', $start, $tong, $kmess) . '</center>';
                    }
                    ?>
                </div>
            </div>
        </div>

        <!-- Tab 2: Lịch Sử Sử Dụng Giftcode (từ cột listUser) -->
        <div class="accordion-item mb-3 shadow-none border rounded-top">
            <h2 class="accordion-header" id="headingHistory">
                <button class="accordion-button collapsed fs-4 fw-semibold px-3 py-6 lh-base border-0 rounded-top"
                    type="button" data-bs-toggle="collapse" data-bs-target="#collapseHistory"
                    aria-expanded="false" aria-controls="collapseHistory">
                    Lịch Sử Sử Dụng Giftcode
                </button>
            </h2>
            <div id="collapseHistory" class="accordion-collapse collapse"
                aria-labelledby="headingHistory" data-bs-parent="#giftcodeAccordion">
                <div class="accordion-body px-3 fw-normal">
                    <div class="table-responsive">
                        <table class="table search-table align-middle text-nowrap">
                            <thead class="header-item">
                                <tr>
                                    <th>STT</th>
                                    <th>Mã Giftcode</th>
                                    <th>Danh sách Player đã dùng</th>
                                    <th>Tổng lượt</th>
                                    <th>Ngày hết hạn</th>
                                    <th>Ngày tạo</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php
                                $j = $start + 1;
                                if (mysqli_num_rows($history_list) > 0) {
                                    while ($hrow = mysqli_fetch_assoc($history_list)) {
                                        $players = json_decode($hrow['listUser'], true);
                                        $playerCount = is_array($players) ? count($players) : 0;
                                        $playerList  = is_array($players) ? implode(', ', array_map('intval', $players)) : '-';
                                        ?>
                                        <tr class="search-items">
                                            <td><?php echo $j++; ?></td>
                                            <td>
                                                <span class="badge bg-primary">
                                                    <?php echo htmlspecialchars($hrow['code']); ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-muted small" title="<?php echo htmlspecialchars($playerList); ?>">
                                                    <?php
                                                    // Hiện tối đa 5 player ID đầu để gọn
                                                    if (is_array($players) && count($players) > 5) {
                                                        echo htmlspecialchars(implode(', ', array_slice(array_map('intval', $players), 0, 5))) . ' ...';
                                                    } else {
                                                        echo htmlspecialchars($playerList);
                                                    }
                                                    ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="badge bg-secondary"><?php echo $playerCount; ?> người</span>
                                            </td>
                                            <td><?php echo !empty($hrow['expired']) ? htmlspecialchars($hrow['expired']) : '<span class="text-muted">-</span>'; ?></td>
                                            <td><?php echo htmlspecialchars($hrow['create_date']); ?></td>
                                        </tr>
                                    <?php }
                                } else { ?>
                                    <tr class="text-center">
                                        <td colspan='6'>
                                            <img src="https://cdn-icons-png.flaticon.com/128/7466/7466139.png" width="50"
                                                class="img-fluid">
                                            <p class="pt-3"><b>Không có dữ liệu</b></p>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <?php
                    if ($history_tong > $kmess) {
                        echo '<center>' . $CVH->phantrang('giftcode?', $start, $history_tong, $kmess) . '</center>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    let itemCounter = 0;
    const itemTemplates = <?php echo json_encode($itemTemplates); ?>;
    const optionTemplates = <?php echo json_encode($itemOptionTemplates); ?>;

    // Build option HTML once from PHP — avoids re-querying DB per dynamic row
    const itemOptionsHTML = `<?php echo addslashes($itemOptionsHTML); ?>`;
    const optionOptionsHTML = `<?php echo addslashes($optionOptionsHTML); ?>`;

    function addItemRow() {
        itemCounter++;
        const html = `
            <div class="item-row" data-item-id="${itemCounter}">
                <div class="item-row-header">
                    <span>Vật phẩm #${itemCounter}</span>
                    <button type="button" class="btn btn-danger btn-sm" onclick="removeItemRow(${itemCounter})">
                        <i class="fa fa-trash"></i>
                    </button>
                </div>
                <div class="row">
                    <div class="col-md-6 mb-2">
                        <label class="form-label mb-1">Chọn vật phẩm</label>
                        <select class="form-control item-select" name="items[${itemCounter}][id]"
                                onchange="updatePreview()" required>
                            <option value="">Chọn vật phẩm</option>
                            ${itemOptionsHTML}
                        </select>
                    </div>
                    <div class="col-md-6 mb-2">
                        <label class="form-label mb-1">Số lượng</label>
                        <input type="number" class="form-control" name="items[${itemCounter}][quantity]"
                               value="1" min="1" onchange="updatePreview()" required>
                    </div>
                </div>
                <div class="mt-2">
                    <label class="form-label mb-1">Options</label>
                    <div class="options-container-${itemCounter}"></div>
                    <button type="button" class="btn btn-sm btn-secondary" onclick="addOptionRow(${itemCounter})">
                        <i class="fa fa-plus"></i> Thêm option
                    </button>
                </div>
            </div>
        `;
        $('#items-container').append(html);
        updatePreview();
    }

    function removeItemRow(itemId) {
        $(`.item-row[data-item-id="${itemId}"]`).remove();
        updatePreview();
    }

    function addOptionRow(itemId) {
        const optionCounter = $(`.options-container-${itemId} .option-row`).length;
        if (optionCounter >= 10) {
            notice("Chỉ được thêm tối đa 10 options", "info");
            return;
        }

        const html = `
            <div class="row option-row mb-2">
                <div class="col-md-5">
                    <select class="form-control" name="items[${itemId}][options][${optionCounter}][id]" onchange="updatePreview()">
                        <option value="">Chọn option</option>
                        ${optionOptionsHTML}
                    </select>
                </div>
                <div class="col-md-5">
                    <input type="number" class="form-control" name="items[${itemId}][options][${optionCounter}][param]"
                           placeholder="Chỉ số" value="0" min="0" onchange="updatePreview()">
                </div>
                <div class="col-md-2">
                    <button type="button" class="btn btn-danger btn-sm" onclick="$(this).closest('.option-row').remove(); updatePreview();">
                        <i class="fa fa-minus"></i>
                    </button>
                </div>
            </div>
        `;
        $(`.options-container-${itemId}`).append(html);
        updatePreview();
    }

    function updatePreview() {
        const code    = $('input[name="code"]').val() || '-';
        const expires = $('input[name="expired"]').val() || 'Không giới hạn';
        const limit   = $('input[name="limit"]').val();
        const limitTxt = (limit && parseInt(limit) > 0) ? limit + ' lượt' : 'Không giới hạn';

        $('#preview_code').text(code);
        $('#preview_expires').text(expires);
        $('#preview_limit').text(limitTxt);

        let itemsHtml = '';
        $('.item-row').each(function () {
            const itemId   = $(this).find('.item-select').val();
            const itemName = $(this).find('.item-select option:selected').text();
            const quantity = $(this).find('input[type="number"]').first().val() || 1;

            if (itemId) {
                itemsHtml += `<div class="mb-2 p-2 border rounded">
                    <div class="fw-bold">${itemName}</div>
                    <div class="small text-muted">Số lượng: ${quantity}</div>`;

                const options = [];
                $(this).find('.option-row').each(function () {
                    const optId   = $(this).find('select').val();
                    const optName = $(this).find('select option:selected').text();
                    const param   = $(this).find('input').val();
                    if (optId) {
                        options.push(`${optName}: ${param}`);
                    }
                });

                if (options.length > 0) {
                    itemsHtml += `<div class="small">Options: ${options.join(', ')}</div>`;
                }
                itemsHtml += '</div>';
            }
        });

        $('#preview_items').html(itemsHtml || 'Chưa có vật phẩm nào');
    }

    function viewGiftcode(id) {
        $.ajax({
            url: '/ajax/admin/giftcode/view.php',
            type: 'POST',
            data: { id: id, csrf_token: '<?php echo $_SESSION['csrf_token']; ?>' },
            success: function (response) {
                if (response.status) {
                    const data = response.data;
                    // Dùng đúng tên cột: expired, listItem, listUser
                    let usedCount = 0;
                    try {
                        const lu = JSON.parse(data.listUser || '[]');
                        usedCount = Array.isArray(lu) ? lu.length : 0;
                    } catch(e) {}

                    let itemsStr = 'N/A';
                    try {
                        itemsStr = JSON.stringify(JSON.parse(data.listItem || '[]'), null, 2);
                    } catch(e) { itemsStr = data.listItem || 'N/A'; }

                    let html = `
                        <div class="mb-2"><strong>Mã:</strong> ${data.code}</div>
                        <div class="mb-2"><strong>Giới hạn:</strong> ${parseInt(data.limit) > 0 ? data.limit + ' lượt' : 'Không giới hạn'}</div>
                        <div class="mb-2"><strong>Đã dùng:</strong> ${usedCount} lượt</div>
                        <div class="mb-2"><strong>Hết hạn:</strong> ${data.expired || 'Không giới hạn'}</div>
                        <div class="mb-2"><strong>Ngày tạo:</strong> ${data.create_date || '-'}</div>
                        <div class="mb-2"><strong>Items (listItem):</strong></div>
                        <pre class="bg-light p-2 rounded small" style="max-height:200px;overflow:auto">${itemsStr}</pre>
                    `;
                    Swal.fire({
                        title: 'Chi tiết Giftcode',
                        html: html,
                        width: 650
                    });
                }
            }
        });
    }

    function del_(id) {
        Swal.fire({
            title: 'Thông Báo',
            text: 'Bạn có muốn xóa giftcode có ID #' + id + ' không!',
            icon: 'warning',
            showCancelButton: true,
            confirmButtonText: 'Đồng Ý',
            cancelButtonText: 'Đóng',
            confirmButtonColor: '#d33',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: 'POST',
                    url: '/ajax/admin/giftcode/delete.php',
                    dataType: 'json',
                    data: {
                        type: 'Del_Gift',
                        id: id,
                        csrf_token: $('input[name="csrf_token"]').val()
                    },
                    success: function (data) {
                        if (data.status == true || data.status === true) {
                            Swal.fire({
                                title: 'Thành công',
                                text: data.message,
                                icon: 'success',
                                confirmButtonText: 'OK'
                            }).then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire({
                                title: 'Lỗi',
                                text: data.message || 'Có lỗi xảy ra vui lòng thử lại!',
                                icon: 'error',
                                confirmButtonText: 'Đóng'
                            });
                        }
                    },
                    error: function (xhr, status, error) {
                        let errorMsg = 'Có lỗi xảy ra vui lòng thử lại sau!';
                        try {
                            let errorData = JSON.parse(xhr.responseText);
                            if (errorData.message) {
                                errorMsg = errorData.message;
                            }
                        } catch (e) {}

                        Swal.fire({
                            title: 'Lỗi',
                            text: errorMsg,
                            icon: 'error',
                            confirmButtonText: 'Đóng'
                        });
                    }
                });
            }
        });
    }

    function confirmSaveGiftcode() {
        var code = $('input[name="code"]').val();
        if (!code) {
            Swal.fire({
                title: 'Thông Báo',
                text: 'Vui lòng nhập mã code!',
                icon: 'warning',
                confirmButtonText: 'Đóng'
            });
            return;
        }

        if ($('.item-row').length === 0) {
            Swal.fire({
                title: 'Thông Báo',
                text: 'Vui lòng thêm ít nhất 1 vật phẩm!',
                icon: 'warning',
                confirmButtonText: 'Đóng'
            });
            return;
        }

        let hasValidItem = false;
        $('.item-row').each(function () {
            if ($(this).find('.item-select').val()) {
                hasValidItem = true;
                return false;
            }
        });

        if (!hasValidItem) {
            Swal.fire({
                title: 'Thông Báo',
                text: 'Vui lòng chọn vật phẩm!',
                icon: 'warning',
                confirmButtonText: 'Đóng'
            });
            return;
        }

        Swal.fire({
            title: 'Xác Nhận',
            text: 'Bạn có muốn thêm giftcode này vào không?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Đồng Ý',
            cancelButtonText: 'Hủy',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                submitGiftcodeForm();
            }
        });
    }

    function submitGiftcodeForm() {
        // Build FormData manually — $.serialize() cannot handle nested arrays like items[i][options][j][id]
        var formData = new FormData();
        formData.append('csrf_token', $('input[name="csrf_token"]').val());
        formData.append('code',       $('input[name="code"]').val().trim());
        formData.append('expired',    $('input[name="expired"]').val());
        formData.append('limit',      $('input[name="limit"]').val() || 0);

        var itemIndex = 0;
        $('.item-row').each(function () {
            var $row   = $(this);
            var itemId = $row.find('.item-select').val();
            if (!itemId) return; // skip rows with no item selected

            var qty = $row.find('input[type="number"]').first().val() || 1;
            formData.append('items[' + itemIndex + '][id]',       itemId);
            formData.append('items[' + itemIndex + '][quantity]', qty);

            var optIndex = 0;
            $row.find('.option-row').each(function () {
                var $opt  = $(this);
                var optId = $opt.find('select').val();
                if (optId === null || optId === '') return; // skip unselected options

                var param = $opt.find('input[type="number"]').val() || 0;
                formData.append('items[' + itemIndex + '][options][' + optIndex + '][id]',    optId);
                formData.append('items[' + itemIndex + '][options][' + optIndex + '][param]', param);
                optIndex++;
            });

            itemIndex++;
        });

        $.ajax({
            type:        'POST',
            url:         '/ajax/admin/giftcode/addgift.php',
            data:        formData,
            dataType:    'json',
            processData: false, // required — let browser set multipart boundary
            contentType: false, // required — do not override Content-Type
            headers: {
                'X-Requested-With': 'XMLHttpRequest' // explicit — jQuery omits this when contentType:false
            },
            success: function (data) {
                if (data.status == true || data.status === true) {
                    Swal.fire({
                        title: 'Thành Công',
                        text: data.message || 'Đã thêm giftcode thành công!',
                        icon: 'success',
                        confirmButtonText: 'OK'
                    }).then(() => {
                        window.location.reload();
                    });
                } else {
                    Swal.fire({
                        title: 'Lỗi',
                        text: data.message || 'Có lỗi xảy ra!',
                        icon: 'error',
                        confirmButtonText: 'Đóng'
                    });
                }
            },
            error: function (xhr, status, error) {
                var msg = 'Có lỗi xảy ra khi kết nối server!';
                try {
                    var res = JSON.parse(xhr.responseText);
                    if (res && res.message) msg = res.message;
                } catch(e) {
                    if (xhr.responseText) msg = xhr.responseText.substring(0, 300);
                }
                Swal.fire({
                    title: 'Lỗi',
                    text: msg,
                    icon: 'error',
                    confirmButtonText: 'Đóng'
                });
            }
        });
    }

    $(document).ready(function () {
        addItemRow();

        $('#addgiftForm').on('submit', function (e) {
            e.preventDefault();
            return false;
        });

        // Bind đúng tên field: expired thay vì expires_at
        $('input[name="code"], input[name="expired"], input[name="limit"]').on('input change', updatePreview);
    });
</script>