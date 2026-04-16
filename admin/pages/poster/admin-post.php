<?php
$kmess = 10; // Số phim hiện trong mỗi page
$page = isset($_REQUEST['page']) && $_REQUEST['page'] > 0 ? intval($_REQUEST['page']) : 1;
$start = isset($_REQUEST['page']) ? $page * $kmess - $kmess : (isset($_GET['start']) ? abs(intval($_GET['start'])) : 0);
/* ===== LẤY DANH SÁCH BÀI VIẾT ADMIN ===== */
$sql = "
    SELECT post.*, a.username 
    FROM post 
    JOIN account a ON a.id = post.author_id
    WHERE a.is_admin = 1
    ORDER BY post.created_at DESC
    LIMIT $start, $kmess
";
$result = mysqli_query($CVH->connect_db(), $sql);

$tong = mysqli_num_rows(
    mysqli_query(
        $CVH->connect_db(),
        "SELECT post.id FROM post
         JOIN account a ON a.id = post.author_id 
         WHERE a.is_admin = 1"
    )
);

$categories = mysqli_query(
    $CVH->connect_db(),
    "SELECT id, name FROM categories ORDER BY name ASC"
);
?>
<div id="content" class="app-content">
    <div class="row">
        <div class="col-xl-12 mb-3">

            <div class="card">
                <div class="card-body">
                    <form id="addPostForm" class="form pt-3" includes="true" method="POST"
                        action="/ajax/admin/post/add.php" href="<?php echo getCurrentURL(); ?>">
                        <div class="mb-3 row">
                            <label for="example-text-input" class="col-md-2 col-form-label">Tiêu đề</label>
                            <div class="col-md-10">
                                <input class="form-control" type="text" name="title"
                                    placeholder="Nhập tiêu đề bài viết">
                            </div>
                        </div>
                        <!-- CATEGORY -->
                        <div class="mb-3 row">
                            <label class="col-md-2 col-form-label">Danh mục</label>
                            <div class="col-md-10">
                                <select name="category_id" class="form-select" required>
                                    <option value="">-- Chọn danh mục --</option>
                                    <?php while ($cat = mysqli_fetch_assoc($categories)) { ?>
                                        <option value="<?= $cat['id'] ?>">
                                            <?= htmlspecialchars($cat['name']) ?>
                                        </option>
                                    <?php } ?>
                                </select>
                            </div>
                        </div>
                        <!-- FEATURED IMAGE -->
                        <!-- <div class="mb-3 row">
                            <label class="col-md-2 col-form-label">
                                Ảnh đại diện
                                <button type="button" class="btn btn-sm btn-success" data-bs-toggle="modal"
                                    data-bs-target="#upAVT">Up AVT</button>
                            </label>
                            <div class="col-md-10">
                                <?php
                                $folder = $_SERVER['DOCUMENT_ROOT'] . '/images/avatar/admin';
                                foreach (scandir($folder) as $file) {
                                    if ($file !== '.' && $file !== '..') {
                                        $path = "/images/avatar/admin/$file";
                                        echo '
                                        <label class="me-2">
                                            <input type="radio" name="featured_image" value="' . $path . '" required>
                                            <img src="' . $path . '" style="width:60px;height:60px;object-fit:cover">
                                        </label>';
                                    }
                                }
                                ?>
                            </div>
                        </div> -->
                        <!-- CONTENT -->
                        <div class="mb-3 row">
                            <label class="col-md-2 col-form-label">Nội dung</label>
                            <div class="col-md-10">
                                <textarea class="form-control editor" name="content" required></textarea>
                            </div>
                        </div>
                        <!-- STATUS -->
                        <div class="mb-3 row">
                            <label class="col-md-2 col-form-label">Trạng thái</label>
                            <div class="col-md-10">
                                <select name="status" class="form-select">
                                    <option value="published">Published</option>
                                    <option value="draft">Draft</option>
                                    <option value="hidden">Hidden</option>
                                </select>
                            </div>
                        </div>
                        <div class="text-end">
                            <button type="button" onclick="confirmPost()" class="btn btn-success">Đăng bài</button>
                        </div>
                    </form>
                </div>
            </div>
            <div class="pt-3"></div>
            <div class="card card-body">
                <div class="table-responsive">
                    <table class="table search-table align-middle text-nowrap">
                        <thead class="header-item">
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Status</th>
                                <th>Views</th>
                                <th>Time</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody id="result">
                            <?php
                            $i = 1;
                            if (mysqli_num_rows($result) > 0) {
                                while ($row = mysqli_fetch_assoc($result)) {
                                    ?>
                                    <tr>
                                        <td><?= $row['id'] ?></td>
                                        <td><?= htmlspecialchars($row['title']) ?></td>
                                        <td>
                                            <span
                                                class="badge bg-<?= $row['status'] == 'published' ? 'success' : ($row['status'] == 'draft' ? 'warning' : 'secondary') ?>">
                                                <?= $row['status'] ?>
                                            </span>
                                        </td>
                                        <td><?= number_format($row['views']) ?></td>
                                        <td><?= $CVH->time_ago($row['created_at']) ?></td>
                                        <td>
                                            <button type="button" onclick="viewPost(<?php echo $row['id']; ?>)"
                                                class="btn btn-sm btn-info">
                                                <i class="fa fa-eye"></i>
                                            </button>
                                            <a href="/admin/edit-poster?id=<?= $row['id'] ?>"
                                                class="btn btn-success btn-sm">✏</a>
                                            <button class="btn btn-danger btn-sm" onclick="del_(<?= $row['id'] ?>)">🗑</button>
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
                <div class="d-flex align-items-center justify-content-end py-5">
                    <?php
                    if ($tong > $kmess) {
                        echo '<center>' . $CVH->phantrang('admin-post?', $start, $tong, $kmess) . '</center>';
                    }
                    ?>
                </div>
            </div>
        </div>
    </div>
</div>
</div>
</div>
<script type="text/javascript">
    tinymce.init({
        selector: 'textarea#content',
        plugins: 'preview importcss searchreplace autolink autosave save directionality code visualblocks visualchars fullscreen image link media template codesample table charmap pagebreak nonbreaking anchor insertdatetime advlist lists wordcount help charmap quickbars emoticons',
        imagetools_cors_hosts: ['picsum.photos'],
        menubar: 'file edit view insert format tools table help',
        toolbar: 'undo redo | bold italic underline strikethrough | fontfamily fontsize blocks | alignleft aligncenter alignright alignjustify | outdent indent |  numlist bullist | forecolor backcolor removeformat | pagebreak | charmap emoticons | fullscreen  preview save print | insertfile image media template link anchor codesample | ltr rtl',
        toolbar_sticky: true,
        autosave_ask_before_unload: true,
        autosave_interval: "30s",
        autosave_prefix: "{path}{query}-{id}-",
        autosave_restore_when_empty: false,
        autosave_retention: "2m",
        image_advtab: true,
        content_css: '//www.tiny.cloud/css/codepen.min.css',
        link_list: [{
            title: 'My page 1',
            value: 'http://www.tinymce.com'
        },
        {
            title: 'My page 2',
            value: 'http://www.moxiecode.com'
        }
        ],
        image_list: [{
            title: 'My page 1',
            value: 'http://www.tinymce.com'
        },
        {
            title: 'My page 2',
            value: 'http://www.moxiecode.com'
        }
        ],
        image_class_list: [{
            title: 'NRO AS',
            value: 'img-fluid rounded-4 w-100 object-fit-cover'
        },
        {
            title: 'NRO AS',
            value: 'img-fluid w-100 object-fit-cover'
        },
        {
            title: 'Some class',
            value: 'class-name'
        }
        ],
        importcss_append: true,
        file_picker_callback: function (callback, value, meta) {
            if (meta.filetype === 'file') {
                callback('https://www.google.com/logos/google.jpg', {
                    text: 'My text'
                });
            }
            if (meta.filetype === 'image') {
                callback('https://www.google.com/logos/google.jpg', {
                    alt: 'My alt text'
                });
            }
            if (meta.filetype === 'media') {
                callback('movie.mp4', {
                    source2: 'alt.ogg',
                    poster: 'https://www.google.com/logos/google.jpg'
                });
            }
        },
        templates: [{
            title: 'New Table',
            description: 'creates a new table',
            content: '<div class="mceTmpl"><table width="98%%"  border="0" cellspacing="0" cellpadding="0"><tr><th scope="col"> </th><th scope="col"> </th></tr><tr><td> </td><td> </td></tr></table></div>'
        },
        {
            title: 'Starting my story',
            description: 'A cure for writers block',
            content: 'Once upon a time...'
        },
        {
            title: 'New list with dates',
            description: 'New List with dates',
            content: '<div class="mceTmpl"><span class="cdate">cdate</span><br /><span class="mdate">mdate</span><h2>My List</h2><ul><li></li><li></li></ul></div>'
        }
        ],
        template_cdate_format: '[Date Created (CDATE): %m/%d/%Y : %H:%M:%S]',
        template_mdate_format: '[Date Modified (MDATE): %m/%d/%Y : %H:%M:%S]',
        height: 320,
        image_caption: true,
        quickbars_selection_toolbar: 'bold italic | quicklink h2 h3 blockquote quickimage quicktable',
        noneditable_noneditable_class: "mceNonEditable",
        toolbar_mode: 'sliding',
        contextmenu: "link image imagetools table",
    });
</script>

<!-- Modal -->
<div class="modal fade" id="upAVT" tabindex="-1" aria-labelledby="upAVTLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="upAVTLabel">Tải lên ảnh đại diện</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div class="avatar-upload text-center">
                    <input type="file" id="avatarUpload" accept="image/*" style="display: none;"
                        onchange="previewImage(event)">
                    <label for="avatarUpload" class="avatar-label">Chọn ảnh đại diện</label>
                    <div class="text-center py-3">
                        <div id="previewContainer" class="preview-container"></div>
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Đóng</button>
                <button type="button" class="btn btn-primary" onclick="uploadAvatar()">Tải lên</button>
            </div>
        </div>
    </div>
</div>
<script>
    function previewImage(event) {
        const previewContainer = document.getElementById('previewContainer');
        previewContainer.innerHTML = '';

        const file = event.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const img = document.createElement('img');
                img.src = e.target.result;
                previewContainer.appendChild(img);
            };
            reader.readAsDataURL(file);
        }
    }

    function uploadAvatar() {
        const fileInput = document.getElementById('avatarUpload');
        const file = fileInput.files[0];
        if (!file) {
            alert("Vui lòng chọn ảnh đại diện!");
            return;
        }
        const formData = new FormData();
        formData.append('avatar', file);

        fetch('/ajax/admin/post/upavt.php', {
            method: 'POST',
            body: formData
        })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    alert('Tải lên thành công! File: ' + data.fileName);
                    $('#upAVT').modal('hide');
                } else {
                    alert('Tải lên thất bại: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('Có lỗi xảy ra trong quá trình tải lên!');
            });
    }

    function viewPost(id) {
        $.ajax({
            url: '/ajax/admin/post/view.php',
            type: 'POST',
            data: {
                id: id,
                csrf_token: '<?php echo $_SESSION['csrf_token']; ?>'
            },
            success: function (response) {
                if (response.status) {
                    const data = response.data; // This is the post object
                    let html = `
                    <div class="mb-2"><strong>Nội dung :</strong></div>
                    <p>${data.content}</p>
                `;

                    // Display the content in a SweetAlert modal
                    Swal.fire({
                        title: data.title,
                        html: html,
                        width: '800px',
                        showCloseButton: true,
                        confirmButtonText: 'Đóng'
                    });
                } else {
                    Swal.fire('Thông báo', response.message, 'error');
                }
            },
            error: function (xhr, status, error) {
                console.error('Error:', error);
                Swal.fire('Thông báo', 'Có lỗi xảy ra khi tải bài viết!', 'error');
            }
        });
    }

    function del_(id) {
        Swal.fire({
            title: 'Thông Báo',
            text: 'Bạn có muốn xóa thông báo có ID #' + id + ' không!',
            icon: 'warning',
            showDenyButton: true,
            confirmButtonText: 'Đồng Ý',
            denyButtonText: `Đóng`,
        }).then((result) => {
            if (result.isConfirmed) {
                $.ajax({
                    type: 'POST',
                    url: '/ajax/admin/post/delete.php',
                    data: {
                        type: 'Del_Post',
                        id: id
                    },
                    success: function (response) {
                        var data = JSON.parse(response);
                        if (data.status == true) {
                            Swal.fire('Thông báo', data.message, 'success').then(() => {
                                window.location.reload();
                            });
                        } else {
                            Swal.fire('Thông báo', 'Có lỗi xảy ra vui lòng thử lại!', 'error').then(
                                () => { });
                        }
                    },
                    error: function () {
                        Swal.fire('Thông Báo', 'Có lỗi xảy ra vui lòng thử lại sau!', 'error');
                    }
                });
            }
        });
    }
    function confirmPost() {
        var slug = $('select[name="category_id"]').val();
        if (!slug) {
            Swal.fire({
                title: 'Thông Báo',
                text: 'Vui lòng chọn danh mục !',
                icon: 'warning',
                confirmButtonText: 'Đóng'
            });
            return;
        }

        Swal.fire({
            title: 'Xác Nhận',
            text: 'Bạn có muốn add danh mục này không?',
            icon: 'question',
            showCancelButton: true,
            confirmButtonText: 'Đồng Ý',
            cancelButtonText: 'Hủy',
            confirmButtonColor: '#28a745',
            cancelButtonColor: '#6c757d'
        }).then((result) => {
            if (result.isConfirmed) {
                submitPostForm();
            }
        });
    }
    function submitPostForm() {
        var formData = $('#addPostForm').serialize();

        $.ajax({
            type: 'POST',
            url: '/ajax/admin/post/add.php',
            data: formData,
            dataType: 'json',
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
                Swal.fire({
                    title: 'Lỗi',
                    text: 'Có lỗi xảy ra khi kết nối server!',
                    icon: 'error',
                    confirmButtonText: 'Đóng'
                });
            }
        });
    }
    $(document).ready(function(){
        $('#addPostForm').on('submit', function(e){
            e.preventDefault();
            return false;
        });
    });
</script>