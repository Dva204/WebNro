function deleteItem(id) {
    Swal.fire({
        title: 'Xác nhận',
        text: 'Bạn có chắc muốn xóa item này?',
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Xóa',
        cancelButtonText: 'Hủy'
    }).then((result) => {
        if (result.isConfirmed) {
            $.post('/ajax/admin/shop/delete.php', {
                type: 'Del_Item',
                id: id
            }, function (res) {
                let data = JSON.parse(res);
                if (data.status) {
                    Swal.fire('Thành công', data.message, 'success')
                        .then(() => location.reload());
                } else {
                    Swal.fire('Lỗi', data.message, 'error');
                }
            });
        }
    });
}
function removeOptionRow(code) {
    $('#row-' + code).remove();
}
let searchTimer = null;

function openItemSearch() {
    const modal = new bootstrap.Modal(document.getElementById('itemSearchModal'));
    modal.show();

    setTimeout(() => {
        document.getElementById('itemSearchInput').focus();
    }, 300);
}

document.getElementById('itemSearchInput').addEventListener('keyup', function () {
    clearTimeout(searchTimer);
    const keyword = this.value.trim();

    searchTimer = setTimeout(() => {
        searchItem(keyword);
    }, 300); // debounce
});

function searchItem(keyword) {
    const tbody = document.getElementById('itemSearchResults');

    if (keyword.length === 0) {
        tbody.innerHTML = `
            <tr>
                <td colspan="3" class="text-center text-muted py-4">
                    Nhập từ khóa để tìm kiếm
                </td>
            </tr>`;
        return;
    }

    tbody.innerHTML = `
        <tr>
            <td colspan="3" class="text-center py-4">
                <span class="spinner-border spinner-border-sm"></span>
                Đang tìm kiếm...
            </td>
        </tr>`;

    fetch('/ajax/admin/shop/search_items.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams({
            type: 'items',
            search: keyword
        })
    })
    .then(res => res.text())
    .then(html => {
        tbody.innerHTML = html || `
            <tr>
                <td colspan="3" class="text-center text-muted py-4">
                    Không tìm thấy kết quả
                </td>
            </tr>`;
    });
}

/* Được gọi từ PHP */
function selectItem(id, name) {
    const select = document.getElementById('item_select');
    if (select) {
        select.value = id;
        select.dispatchEvent(new Event('change'));
    }

    bootstrap.Modal.getInstance(
        document.getElementById('itemSearchModal')
    ).hide();
}

function postShopUpdate(data, callback) {
    fetch('/ajax/admin/shop/update_price.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded'
        },
        body: new URLSearchParams(data)
    })
    .then(res => res.json())
    .then(json => {
        if (!json.status) {
            alert(json.message || 'Có lỗi xảy ra');
            return;
        }
        if (callback) callback(json);
    })
    .catch(() => {
        alert('Không thể kết nối server');
    });
}
function editGold(itemId, currentGold = 0) {
    const gold = prompt('Nhập giá vàng mới:', currentGold);
    if (gold === null) return;

    const value = parseInt(gold);
    if (isNaN(value) || value < 0) {
        alert('Giá vàng không hợp lệ');
        return;
    }

    postShopUpdate({
        item_id: itemId,
        type: 'gold',
        value: value
    }, () => {
        alert('Đã cập nhật giá vàng');
        location.reload();
    });
}

function editGem(itemId, currentGem = 0) {
    const gem = prompt('Nhập giá ngọc mới:', currentGem);
    if (gem === null) return;

    const value = parseInt(gem);
    if (isNaN(value) || value < 0) {
        alert('Giá ngọc không hợp lệ');
        return;
    }

    postShopUpdate({
        item_id: itemId,
        type: 'gem',
        value: value
    }, () => {
        alert('Đã cập nhật giá ngọc');
        location.reload();
    });
}
function editExchange(itemId, currentItem = 0, currentQty = 0) {
    const item = prompt('Nhập ID item dùng để đổi:', currentItem);
    if (item === null) return;

    const qty = prompt('Nhập số lượng cần:', currentQty);
    if (qty === null) return;

    const item_exchange = parseInt(item);
    const quantity_exchange = parseInt(qty);

    if (
        isNaN(item_exchange) || item_exchange <= 0 ||
        isNaN(quantity_exchange) || quantity_exchange <= 0
    ) {
        alert('Thông tin đổi item không hợp lệ');
        return;
    }

    postShopUpdate({
        item_id: itemId,
        type: 'exchange',
        item_exchange: item_exchange,
        quantity_exchange: quantity_exchange
    }, () => {
        alert('Đã cập nhật đổi item');
        location.reload();
    });
}

document.addEventListener('change', function (e) {
    if (!e.target.classList.contains('shop-toggle')) return;

    const itemId = e.target.dataset.id;
    const status = e.target.checked ? 1 : 0;

    fetch('/ajax/admin/shop/update_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: new URLSearchParams({
            item_id: itemId,
            is_sell: status
        })
    })
    .then(res => res.json())
    .then(json => {
        if (!json.status) {
            alert(json.message);
            e.target.checked = !e.target.checked;
        }
    })
    .catch(() => {
        alert('Lỗi kết nối');
        e.target.checked = !e.target.checked;
    });
});
let priceModal;

function openEditPriceModal(item) {
    document.getElementById('editItemId').value = item.id;
    document.getElementById('editItemName').value = item.name;

    document.getElementById('editGold').value = item.gold || 0;
    document.getElementById('editGem').value = item.gem || 0;
    document.getElementById('editExchangeItem').value = item.item_exchange || '';
    document.getElementById('editExchangeQty').value = item.quantity_exchange || 1;

    document.getElementById('editPriceType').value = 'gold';
    switchPriceType();

    priceModal = new bootstrap.Modal(document.getElementById('editPriceModal'));
    priceModal.show();
}

function switchPriceType() {
    document.querySelectorAll('.price-box').forEach(el => el.classList.add('d-none'));

    const type = document.getElementById('editPriceType').value;
    if (type === 'gold') document.getElementById('priceGoldBox').classList.remove('d-none');
    if (type === 'gem') document.getElementById('priceGemBox').classList.remove('d-none');
    if (type === 'exchange') document.getElementById('priceExchangeBox').classList.remove('d-none');
}

function savePriceModal() {
    const id   = document.getElementById('editItemId').value;
    const type = document.getElementById('editPriceType').value;

    let data = { item_id: id, type: type };

    if (type === 'gold') {
        data.value = document.getElementById('editGold').value;
    } 
    else if (type === 'gem') {
        data.value = document.getElementById('editGem').value;
    } 
    else {
        data.item_exchange = document.getElementById('editExchangeItem').value;
        data.quantity_exchange = document.getElementById('editExchangeQty').value;
    }

    postShopUpdate(data, () => {
        alert('Cập nhật thành công!');
        priceModal.hide();
        location.reload();
    });
}


let buffOptions = []; 
// { id: 50, name: "HP +#", param: 20 }

function openOptionSearch() {
    new bootstrap.Modal(document.getElementById('optionSearchModal')).show();
    document.getElementById('optionSearchInput').value = '';
    document.getElementById('optionSearchResults').innerHTML = `
        <tr><td colspan="3" class="text-center text-muted">Nhập từ khóa để tìm</td></tr>`;
}

/* SEARCH OPTION */
document.getElementById('optionSearchInput').addEventListener('keyup', function () {
    const q = this.value.trim();
    if (!q) return;

    fetch('/ajax/admin/search.php', {
        method: 'POST',
        headers: {'Content-Type': 'application/x-www-form-urlencoded'},
        body: new URLSearchParams({
            type: 'options',
            search: q
        })
    })
    .then(res => res.text())
    .then(html => {
        document.getElementById('optionSearchResults').innerHTML = html;
    });
});

/* ĐƯỢC GỌI TỪ PHP */
function selectOption(id, name) {
    if (buffOptions.find(o => o.id === id)) {
        alert('Option này đã được chọn!');
        return;
    }

    buffOptions.push({
        id: id,
        name: name,
        param: 0
    });

    renderOptions();
    bootstrap.Modal.getInstance(
        document.getElementById('optionSearchModal')
    ).hide();
}

/* HIỂN THỊ OPTION */
function renderOptions() {
    const wrap = document.getElementById('optionList');
    wrap.innerHTML = '';

    buffOptions.forEach((opt, index) => {
        const previewName = opt.name.replace('#', opt.param || 0);

        wrap.innerHTML += `
            <div class="border rounded p-2 mb-2 d-flex justify-content-between align-items-center">
                <div>
                    <b>${previewName}</b>
                    <div class="small text-muted">ID: ${opt.id}</div>
                </div>

                <div class="d-flex align-items-center gap-2">
                    <input type="number"
                        class="form-control form-control-sm"
                        style="width:100px"
                        placeholder="Param"
                        value="${opt.param}"
                        onchange="updateOptionParam(${index}, this.value)">

                    <button class="btn btn-sm btn-danger"
                        onclick="removeOption(${index})">
                        ✕
                    </button>
                </div>
            </div>
        `;
    });

    syncOptionsInput();
}

/* UPDATE PARAM */
function updateOptionParam(index, value) {
    buffOptions[index].param = parseInt(value) || 0;
    renderOptions();
}

/* REMOVE */
function removeOption(index) {
    buffOptions.splice(index, 1);
    renderOptions();
}

/* CLEAR */
function clearOptions() {
    if (!confirm('Xóa toàn bộ option?')) return;
    buffOptions = [];
    renderOptions();
}

/* BUILD STRING GỬI BACKEND */
function syncOptionsInput() {
    const str = buffOptions
        .filter(o => o.param > 0)
        .map(o => `${o.id}-${o.param}`)
        .join(';');

    document.getElementById('options').value = str;
}
