<?php

define('ACCESS', true);
define('LOGIN_BYPASS_AUTO_REDIRECT', true);

require __DIR__ . '/_init.php';

// check cron
$tmp_cron = __DIR__ . '/tmp_cron';
$last = (int) @filemtime($tmp_cron);

if ($last >= (time() - 24 * 3600)) {
    exit;
}

@touch($tmp_cron);

// clean login fail
foreach (glob(__DIR__ . '/tmp_login_*') ?: [] as $f) {
    @unlink($f);
}

// updater
if (!file_import(APP_UPDATE_FILE, REMOTE_VERSION_URL, 15)) {
    exit('get version info error');
}

$update = app_get_update();

if (!$update || $update['major'] || !$update['compatible']) {
    exit;
}

if (app_reinstall()) {
    exit('auto update success');
}

exit('auto update error');
