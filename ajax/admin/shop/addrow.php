<?php
if (empty($_SERVER['HTTP_REFERER'])) {
    http_response_code(403);
    exit('Forbidden');
}

require_once $_SERVER['DOCUMENT_ROOT'] . '/includes/autoload.php';

$code = md5(uniqid('', true));
?>

<div class="row mb-2" id="row-<?= $code ?>">
    <div class="col-md-6">
        <select name="option_id[]" class="form-control select2" required>
            <option value="">-- Chọn option --</option>
            <?php
            $query = $CVH->query("SELECT id, NAME FROM item_option_template ORDER BY id ASC");
            while ($row = mysqli_fetch_assoc($query)) {
                echo '<option value="'.intval($row['id']).'">'
                        . htmlspecialchars($row['NAME']) .
                     '</option>';
            }
            ?>
        </select>
    </div>

    <div class="col-md-4">
        <input type="number"
               name="param[]"
               class="form-control"
               placeholder="Giá trị"
               value="0"
               required>
    </div>

    <div class="col-md-2 text-center">
        <button type="button"
                class="btn btn-danger"
                onclick="removeOptionRow('<?= $code ?>')">
            <i class="fa fa-trash"></i>
        </button>
    </div>
</div>

<script>
$('.select2').select2();
</script>
