<?php

define('ACCESS', true);
require __DIR__ . '/_init.php';

$site_title = 'Cập nhật';
$update = app_get_update();

require SITE_HEADER;
?>
<div class="title"><?= $site_title ?></div>
<div class="list">
    Phiên bản hiện tại: <strong><?= APP_VERSION ?></strong><br>
    Phiên bản PHP hiện tại: <strong><?= PHP_VERSION ?></strong>
    <?php if ($update) { ?>
        <br>Phiên bản mới: <strong><?= htmlspecialchars($update['version']) ?></strong>
        <br>Yêu cầu PHP: <strong><?= htmlspecialchars($update['php']) ?></strong>
    <?php } ?>
</div>

<?php if (!$update) { ?>
    <div class="list">Không có thông tin cập nhật mới.</div>
<?php } elseif ($update['major']) { ?>
    <div class="notice_failure">Đây là bản cập nhật lớn, vui lòng cập nhật thủ công.</div>
<?php } elseif (!$update['compatible']) { ?>
    <div class="notice_failure">Phiên bản PHP hiện tại không đáp ứng yêu cầu.</div>
<?php } else { ?>
    <div class="list">
        <button type="button" id="update-button">Cập nhật</button>
        <div id="update-error" style="color: red"></div>
    </div>
    <script>
        $('#update-button').on('click', function() {
            const button = $(this);
            const error = $('#update-error');

            button.prop('disabled', true);
            error.empty();
            NProgress.start();

            $.ajax({
                url: 'update.ajax.php',
                method: 'POST',
                dataType: 'json',
                global: false
            }).done(function(response) {
                if (response.success) {
                    location.reload();
                    return;
                }

                error.text(response.error);
                button.prop('disabled', false);
            }).fail(function() {
                error.text('Không thể thực hiện cập nhật.');
                button.prop('disabled', false);
            }).always(function() {
                NProgress.done();
            });
        });
    </script>
<?php } ?>

<?php require SITE_FOOTER; ?>
