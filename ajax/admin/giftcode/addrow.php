<?php
if (empty($_SERVER['HTTP_REFERER'])) {
    header('HTTP/1.0 403 Forbidden');
    echo "Forbidden: You don't have permission to access this resource.";
    exit();
}
require_once $_SERVER['DOCUMENT_ROOT'] . "/includes/autoload.php";
$isAdmin = !empty($user) && !empty($user['is_admin']);
if (!$isAdmin) {
    http_response_code(403);
    exit('Forbidden');
}
$code = md5(rand_string(10));
?>
<div class="row form_gift" data-row="<?= $code; ?>">
    <div class="col-sm-12 col-md-6">
        <div class="input-group mb-3">
            <select class="select2 form-control custom-select col-12" data-row="<?= $code; ?>" name="option_id[]">
                <option selected="">Chọn ID Option</option>
                <?php
                $query = $CVH->query(
                    "SELECT id, NAME 
                             FROM item_option_template 
                             ORDER BY id ASC"
                );

                if (mysqli_num_rows($query) > 0) {
                    while ($row = mysqli_fetch_assoc($query)) {
                        ?>
                        <option value="<?= $row['id'] ?>">
                            <?= $row['id'] ?> - <?= htmlspecialchars($row['NAME']) ?>
                        </option>
                        <?php
                    }
                } else {
                    echo '<option value="">Không có dữ liệu</option>';
                }
                ?>
            </select>
        </div>
    </div>
    <div class="col-sm-12 col-md-6">
        <div class="input-group mb-3">
            <div class="w-100">
                <label class="form-label mb-1">Chỉ số (param)</label>
                <input type="number" class="form-control" name="param_option[]" value="0" min="0" step="1"
                    inputmode="numeric" oninput="this.value=this.value.replace(/[^0-9]/g,'')">
            </div>
            <button class="btn btn-info" onclick="removeChild__('<?= $code; ?>')" type="button">
                <i class="fa fa-minus"></i>
            </button>
        </div>
    </div>
</div>
<script>
    $(".select2").select2();
</script>