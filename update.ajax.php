<?php

define('ACCESS', true);
require __DIR__ . '/_init.php';

ini_set('display_errors', '0');

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json; charset=utf-8');

    $update = app_get_update();

    if (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') !== 'XMLHttpRequest') {
        $result = 'Yêu cầu cập nhật không hợp lệ.';
    } elseif (!$update) {
        $result = 'Không có bản cập nhật.';
    } elseif (!$update['compatible']) {
        $result = 'Phiên bản PHP hiện tại không đáp ứng yêu cầu.';
    } elseif (!is_writable(dirname(__DIR__))) {
        $result = 'Không có quyền ghi vào thư mục cha. Vui lòng cập nhật thủ công.';
    } else {
        $result = app_reinstall($update);
    }

    echo json_encode($result === true ? ['success' => true] : ['success' => false, 'error' => $result]);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    exit;
}

$tmp_cron = __DIR__ . '/tmp_cron';
$last = (int) @filemtime($tmp_cron);

if ($last < time() - 86400) {
    @touch($tmp_cron);

    foreach (glob(__DIR__ . '/tmp_login_*') ?: [] as $f) {
        @unlink($f);
    }

    file_import(APP_UPDATE_FILE, REMOTE_VERSION_URL, 15);
}

$update = app_get_update();

if (!$update) {
    exit;
}
?>
<div class="list">
    <strong>CẬP NHẬT<?= $update['major'] ? ' LỚN' : '' ?> PHIÊN BẢN <?= htmlspecialchars($update['version']) ?></strong><br>
    YÊU CẦU PHP <?= htmlspecialchars($update['php']) ?><br>
    PHIÊN BẢN PHP HIỆN TẠI <span style="color: <?= $update['compatible'] ? 'green' : 'red' ?>"><?= PHP_VERSION ?></span><br>
    <a href="<?= act_link('update') ?>">Xem cập nhật</a>
</div>
