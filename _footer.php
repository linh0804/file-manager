<?php

defined('ACCESS') or exit;

$curr_path = get_curr_path();

if (IS_LOGIN) {
    if (auth_get_login_fail()) {
        $site_sidebar .= '<div class="list" style="font-size: small; font-style: italic">
            fail login: <span style="color: red; font-weight: bold">' . auth_get_login_fail() . '</span>
        </div>';
    }

    // function
    $site_sidebar .= '<div class="title">Chức năng</div>
    <ul class="list">
        <li><img src="icon/home.png"/> <a href="' . act_link('setting-home') . '">Sửa Trang chủ</a></li>
        <li><img src="icon/search.png"/> <a href="' . act_link('folder-compare-tree') . '">So sánh thư mục</a></li>
        <li><img src="icon/mime/unknown.png"/> <a href="' . act_link('command', ['path' => $curr_path]) . '">Chạy lệnh</a></li>
        <li><img src="icon/mime/unknown.png"/> <a href="' . act_link('composer', ['path' => $curr_path]) . '">Chạy lệnh Composer</a></li>
        <li><img src="icon/mime/unknown.png"/> <a href="' . act_link('file-fix-perms', ['path' => $curr_path]) . '">Fix chown/chmod</a></li>
        <li><img src="icon/mime/php.png"/> <a href="' . act_link('phpinfo') . '">phpinfo()</a></li>
    </ul>';
    
    $site_sidebar .= '<div class="list" style="font-size: small; font-style: italic">
        run on: ' . get_current_user() . ' (' . getmyuid() . ')
    </div>';

    echo '<div class="menu-toggle">' . $site_sidebar . '</div>';
}

echo '</div>';

echo '<div id="app-footer">
    <span>Version: <a href="https://github.com/linh0804/file-manager">' . APP_VERSION . '</a></span>
    <br><br>[ <a href="' . act_link('logout') . '">Đăng Xuất</a> ]
</div>';

echo '<script>nightmare_scrolltop.init();</script>';

echo '<div id="menu-overlay"></div>';
echo '<div id="box-overlay"></div>';

?>
</div>

<?php if (IS_LOGIN) { ?>
    <script>
        const appUpdate = document.getElementById('app-update');

        setInterval(() => {
            if (appUpdate.hasChildNodes()) {
                return;
            }

            fetch('update.ajax.php')
                .then(response => {
                    if (response.ok && !response.redirected) {
                        return response.text();
                    }
                })
                .then(html => {
                    if (html && !appUpdate.hasChildNodes()) {
                        appUpdate.innerHTML = html;
                    }
                })
                .catch(() => {});
        }, 60000);
    </script>
<?php } ?>

</body>
</html>
