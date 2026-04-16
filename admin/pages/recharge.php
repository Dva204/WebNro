<?php
$kmess = 16; // Số phim hiện trong mỗi page
$page = isset($_REQUEST['page']) && $_REQUEST['page'] > 0 ? intval($_REQUEST['page']) : 1;
$start = isset($_REQUEST['page']) ? $page * $kmess - $kmess : (isset($_GET['start']) ? abs(intval($_GET['start'])) : 0);
$result = mysqli_query($CVH->connect_db(), "SELECT t.*, a.username FROM trans_log t LEFT JOIN account a ON t.account_id = a.id ORDER BY t.date DESC LIMIT $start, $kmess");
$tong = mysqli_num_rows(mysqli_query($CVH->connect_db(), "SELECT trans_log.* FROM trans_log INNER JOIN account ON trans_log.account_id = account.id"));

?>
<div id="content" class="app-content">
    <div class="row">
        <div class="col-xl-12 mb-3">

            <div class="card h-100">
                <div class="card card-body">
                    <div class="table-responsive">
                        <table class="table search-table align-middle text-nowrap">
                            <thead class="header-item">
                                <tr>
                                    <th>ID</th>
                                    <th>MÃ THẺ</th>
                                    <th>SERIAL</th>
                                    <th>MỆNH GIÁ</th>
                                    <th>LOẠI THẺ</th>
                                    <th>THỰC NHẬN</th>
                                    <th>TRẠNG THÁI</th>
                                    <th>THỜI GIAN</th>
                                </tr>
                            </thead>
                            <tbody id="result">
                                <?php
                                $i = 1;
                                if (mysqli_num_rows($result) > 0) {
                                    while ($row = mysqli_fetch_assoc($result)) {
                                        ?>
                                        <tr class="search-items">
                                            <!-- ID -->
                                            <td>
                                                <span class="usr-email-addr">
                                                    <?= $row['id']; ?>
                                                </span>
                                            </td>

                                            <!-- Mã thẻ (PIN) -->
                                            <td>
                                                <span class="usr-email-addr">
                                                    <?= htmlspecialchars($row['pin']); ?>
                                                </span>
                                            </td>

                                            <!-- Serial -->
                                            <td>
                                                <span class="usr-location">
                                                    <?= htmlspecialchars($row['seri']); ?>
                                                </span>
                                            </td>

                                            <!-- Mệnh giá -->
                                            <td>
                                                <span class="usr-ph-no">
                                                    <?= number_format($row['amount']); ?>đ
                                                </span>
                                            </td>

                                            <!-- Loại thẻ -->
                                            <td>
                                                <span class="usr-ph-no">
                                                    <?= htmlspecialchars($row['type']); ?>
                                                </span>
                                            </td>

                                            <!-- Thực nhận (chưa có cột riêng → dùng amount) -->
                                            <td>
                                                <span class="usr-ph-no">
                                                    <?= number_format($row['amount']); ?>đ
                                                </span>
                                            </td>

                                            <!-- Trạng thái -->
                                            <td>
                                                <span class="usr-ph-no">
                                                    <?= getStatus($row['status']); ?>
                                                </span>
                                            </td>

                                            <!-- Thời gian -->
                                            <td>
                                                <span class="usr-ph-no">
                                                    <?= $row['date']; ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php }
                                } else { ?>
                                    <tr class="text-center">
                                        <td colspan='8'>
                                            <img src="https://cdn-icons-png.flaticon.com/128/7466/7466139.png" width="50"
                                                class="img-fluid">
                                            <p class="pt-3"><b>Không có dữ liệu</b></p>
                                        </td>
                                    </tr>
                                <?php } ?>
                            </tbody>
                        </table>
                    </div>
                    <div class="d-flex align-items-center justify-content-end py-3">
                        <?php
                        if ($tong > $kmess) {
                            echo '<center>' . $CVH->phantrang('recharge?', $start, $tong, $kmess) . '</center>';
                        }
                        ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
</div>