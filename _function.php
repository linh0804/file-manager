<?php

use LinhLung\Fs;
use LinhLung\Http\Http;
use LinhLung\Http\Request;
use LinhLung\Zip;

defined('ACCESS') or exit;

function request(): Request
{
    static $instance = null;

    if ($instance === null) {
        $instance = new Request();
    }

    return $instance;
}

function response_api($data)
{
    $data = array_merge([
        'status' => false,
        'msg' => 'Lỗi máy chủ',
        'data' => null
    ], $data);
    Http::response($data)->send();
    exit;
}


// ========
//
//
function is_app_file($dir)
{
    return stripos((string) $dir, __DIR__) === 0;
}



// ========
// base64url
//
function base64url_encode(string $data): string
{
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode(string $data): string
{
    return base64_decode(strtr($data, '-_', '+/'));
}



// ========
// auth
//
function auth_login_file()
{
    return __DIR__ . '/tmp_login_' . md5(request()->ip());
}

function auth_get_login_fail()
{
    $file = auth_login_file();
    if (!is_file($file)) {
        return 0;
    }

    if (filemtime($file) + 3600 < time()) {
        @unlink($file);
        return 0;
    }

    return (int) file_get_contents($file);
}

function auth_increase_login_fail()
{
    $count = auth_get_login_fail() + 1;
    file_put_contents(auth_login_file(), (string) $count, LOCK_EX);
}

function auth_reset_fail_login()
{
    $file = auth_login_file();
    if (is_file($file)) {
        unlink($file);
    }
}

function auth_can_login()
{
    return auth_get_login_fail() < LOGIN_MAX;
}

function auth_encode_pwd($pass)
{
    return md5($pass);
}



// ========
// config
//
function config()
{
    static $instance = null;

    if ($instance === null) {
        $instance = new FmConfig(APP_CONFIG_FILE);
    }

    return $instance;
}

function response(...$args)
{
    Http::response(...$args)->send();
    exit;
}

function redirect($url)
{
    header('Location: ' . $url);
    exit;
}

function act_link(string $name, array $params = []): string
{
    $link = $name . '.php';

    // Tự động giữ trang danh sách hiện tại nếu link chưa chỉ định trang khác.
    // Truyền page_list => null để chủ động bỏ phân trang khỏi URL.
    if (!array_key_exists('page_list', $params) && isset($_GET['page_list'])) {
        $params['page_list'] = $_GET['page_list'];
    }

    $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);

    return $query === '' ? $link : $link . '?' . $query;
}

function file_get_ext($name)
{
    return strrchr((string) $name, '.') !== false
        ? strtolower(str_replace('.', '', strrchr((string) $name, '.')))
        : '';
}

function file_is_text($name)
{
    $format = file_get_ext($name);

    if (in_array($format, COMMON_FILE_FORMAT['text']) || in_array($format, COMMON_FILE_FORMAT['other'])) {
        return true;
    }

    $basename = strtolower(
        strpos($name, '.') !== false
            ? substr($name, 0, strpos($name, '.'))
            : $name
    );

    return in_array($basename, COMMON_FILE_FORMAT['source']);
}

function file_is_unknown($name)
{
    $format = file_get_ext($name);

    if (empty($format)) {
        return true;
    }

    foreach (COMMON_FILE_FORMAT as $array) {
        if (in_array($format, $array)) {
            return false;
        }
    }

    return true;
}

function str_replace_first($needle, $replace, $haystack)
{
    $pos = strpos((string) $haystack, (string) $needle);

    if ($pos !== false) {
        return substr_replace($haystack, $replace, $pos, strlen((string) $needle));
    }

    return $haystack;
}

function is_url($url)
{
    return filter_var($url, FILTER_VALIDATE_URL);
}

/**
 * @return string|false
 */
function create_tmp_file(string $name, bool $random = true)
{
    $prefix = APP_NAME . '_' . $name;

    if ($random) {
        return tempnam(sys_get_temp_dir(), $prefix . '_');
    }

    return sys_get_temp_dir() . '/' . $prefix;
}


function process_directory($var, $seSlash = false)
{
    if (empty($var)) {
        return '';
    }

    $var = str_replace('\\', '/', $var);
    $var = preg_replace('#/\./#', '//', $var);
    $var = preg_replace('#/\.\./#', '//', $var);
    $var = preg_replace('#/\.{1,2}$#', '//', $var);
    $var = preg_replace('|/{2,}|', '/', $var);
    $var = preg_replace('|(.+?)/$|', '$1', $var);

    // thêm / vào đầu và cuối
    if ($seSlash) {
        $var = trim($var, '/');
        $var = '/' . $var . '/';
    }

    return $var;
}

function process_path_zip($var)
{
    if (empty($var)) {
        $var = '';
    }

    $var = str_replace('\\', '/', $var);
    $var = preg_replace('#/\./#', '//', $var);
    $var = preg_replace('#/\.\./#', '//', $var);
    $var = preg_replace('#/\.{1,2}$#', '//', $var);
    $var = preg_replace('|/{2,}|', '/', $var);
    $var = preg_replace('|/?(.+?)/?$|', '$1', $var);

    return $var;
}

function file_name_valid($var)
{
    return strpos((string) $var, '\\') !== false || strpos((string) $var, '/') !== false;
}

function multi_remove($entrys, $dir)
{
    foreach ($entrys as $e) {
        if (!Fs::remove($dir . '/' . $e)) {
            return false;
        }
    }
    return true;
}

function copydir($old, $new, $isParent = true)
{
    $handler = @scandir($old);

    if ($handler !== false) {
        if ($isParent && $old != '/') {
            $arr = explode('/', (string) $old);
            $end = $new = $new . '/' . end($arr);

            if (@is_file($end) || (!@is_dir($end) && !@mkdir($end))) {
                return false;
            }
        } elseif (!$isParent && !@is_dir($new) && !@mkdir($new)) {
            return false;
        }

        foreach ($handler as $entry) {
            if ($entry != '.' && $entry != '..') {
                $paOld = $old . '/' . $entry;
                $paNew = $new . '/' . $entry;

                if (@is_file($paOld)) {
                    if (!@copy($paOld, $paNew)) {
                        return false;
                    }
                } elseif (@is_dir($paOld)) {
                    if (!copydir($paOld, $paNew, false)) {
                        return false;
                    }
                } else {
                    return false;
                }
            }
        }

        return true;
    }

    return false;
}

function movedir($old, $new, $isParent = true)
{
    $handler = @scandir($old);

    if ($handler !== false) {
        if ($isParent && $old != '/') {
            $s   = explode('/', (string) $old);
            $end = $new = $new . '/' . end($s);

            if (@is_file($end) || (!@is_dir($end) && !@mkdir($end))) {
                return false;
            }
        } elseif (!$isParent && !@is_dir($new) && !@mkdir($new)) {
            return false;
        }

        foreach ($handler as $entry) {
            if ($entry != '.' && $entry != '..') {
                $paOld = $old . '/' . $entry;
                $paNew = $new . '/' . $entry;

                if (@is_file($paOld)) {
                    if (!@rename($paOld, $paNew)) {
                        return false;
                    }
                } elseif (@is_dir($paOld)) {
                    if (!movedir($paOld, $paNew, false)) {
                        return false;
                    }
                } else {
                    return false;
                }
            }
        }

        return @rmdir($old);
    }

    return false;
}


if (!function_exists('str_ends_with')) {
    function str_ends_with($haystack, $needle)
    {
        $length = strlen((string) $needle);
        if ($length == 0) {
            return true;
        }
        return (substr((string) $haystack, -$length) === $needle);
    }
}

// chi dung de doc tat ca file
function read_full_dir($path, $excludes = [])
{
    $directory = new RecursiveDirectoryIterator(
        $path,
        FilesystemIterator::UNIX_PATHS
        | FilesystemIterator::SKIP_DOTS
    );

    $filter = new RecursiveCallbackFilterIterator($directory, function ($current, $key, $iterator) use ($path, $excludes) {
        $relativePath = str_replace_first($path, '', $current->getPathname());

        foreach ($excludes as $exclude) {
            if (empty($exclude)) {
                continue;
            }
            //var_dump($relativePath);
            //var_dump($exclude);

            $exclude = trim($exclude);
            $exclude = trim($exclude, '/');
            $relativePath = trim($relativePath, '/');

            if (str_ends_with($relativePath, $exclude)) {
                return false;
            }
        }

        return true;
    });

    return new RecursiveIteratorIterator(
        $filter,
        RecursiveIteratorIterator::SELF_FIRST
    );
}

function file_import($path, $url, $timeout = 0)
{
    $fp = fopen($path, 'wb');

    if ($fp === false) {
        return false;
    }

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_FILE => $fp,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT => $timeout,
        CURLOPT_FAILONERROR => true,
        CURLOPT_SSL_VERIFYPEER => false,
        CURLOPT_SSL_VERIFYHOST => false,
    ]);

    $ok = curl_exec($ch);
    //curl_close($ch);
    fclose($fp);

    return $ok;
}

function app_get_update(): array
{
    $remote = json_decode((string) @file_get_contents(APP_UPDATE_FILE), true);

    if (
        !is_string($remote['version'] ?? null)
        || !is_string($remote['php'] ?? null)
        || !preg_match('/^[0-9]+\.[0-9]+\.[0-9]+$/D', $remote['version'])
        || !preg_match('/^[0-9]+\.[0-9]+(?:\.[0-9]+)?$/D', $remote['php'])
        || !version_compare($remote['version'], APP_VERSION, '>')
    ) {
        return [];
    }

    $local_major = (int) explode('.', APP_VERSION)[0];
    $remote_major = (int) explode('.', $remote['version'])[0];

    return [
        'version' => $remote['version'],
        'php' => $remote['php'],
        'major' => $remote_major > $local_major,
        'compatible' => version_compare(PHP_VERSION, $remote['php'], '>='),
    ];
}

function app_reinstall(array $update): bool|string
{
    $dir = __DIR__;

    do {
        $id = bin2hex(random_bytes(8));
        $dir_new = $dir . '_new_' . $id;
        $dir_old = $dir . '_old_' . $id;
    } while (file_exists($dir_new) || file_exists($dir_old));

    // Nạp hàm xóa trước khi đổi tên thư mục chứa autoloader.
    $remove = Fs::remove(...);
    $cleanup_new = false;
    $file = create_tmp_file('reinstall');

    if ($file === false) {
        return 'Không thể tạo file tạm.';
    }

    try {
        if (!file_import($file, REMOTE_FILE_URL)) {
            return 'Không thể tải bản cập nhật.';
        }

        $zip = new Zip();

        if ($zip->open($file) !== true) {
            return 'Không thể mở file ZIP.';
        }

        try {
            $version = json_decode((string) $zip->getFromName('version.json'), true);

            if (($version['version'] ?? null) !== $update['version'] || ($version['php'] ?? null) !== $update['php']) {
                return 'File ZIP không khớp với thông tin cập nhật.';
            }

            $config_name = basename(APP_CONFIG_FILE);
            if ($zip->locateName($config_name, Zip::FL_NODIR) !== false) {
                return 'File ZIP chứa file cấu hình.';
            }

            if (!mkdir($dir_new, 0755)) {
                return 'Không thể tạo thư mục cập nhật.';
            }

            $cleanup_new = true;

            if (!copy(APP_CONFIG_FILE, $dir_new . '/' . $config_name)) {
                return 'Không thể sao chép file cấu hình.';
            }

            if (!$zip->extractTo($dir_new)) {
                return 'Không thể giải nén bản cập nhật.';
            }
        } finally {
            $zip->close();
        }

        if (!rename($dir, $dir_old)) {
            return 'Không thể đổi tên thư mục hiện tại.';
        }

        if (!rename($dir_new, $dir)) {
            if (!rename($dir_old, $dir)) {
                return 'Không thể khôi phục phiên bản cũ. Vui lòng khôi phục thủ công từ thư mục ' . $dir_old;
            }

            return 'Cập nhật thất bại, đã khôi phục phiên bản cũ.';
        }

        $cleanup_new = false;
        try {
            $removed = $remove($dir_old);
        } catch (Throwable) {
            $removed = false;
        }

        if (!$removed) {
            return 'Đã cập nhật thành công nhưng không thể xóa thư mục cũ ' . $dir_old;
        }

        return true;
    } finally {
        @unlink($file);
        if ($cleanup_new) {
            $remove($dir_new);
        }
    }
}

function paging(
    string $id,
    string $page_id,
    array $params,
    int $curr_page,
    int $total_items,
    int $page_size
): string
{
    if ($page_size <= 0) {
        return '';
    }

    $total = (int) ceil($total_items / $page_size);
    $current = $curr_page < 1 || $curr_page > $total ? 1 : $curr_page;

    if ($total <= 1) {
        return '';
    }

    $link = static function (int $target_page, string $class, string $text) use ($id, $page_id, $params): string {
        return '<a href="' . act_link($id, array_merge($params, [$page_id => $target_page])) . '" class="' . $class . '">' . $text . '</a>';
    };
    $html = '<div class="page">';
    $center = PAGE_NUMBER - 2;

    if ($total <= PAGE_NUMBER) {
        for ($i = 1; $i <= $total; ++$i) {
            if ($current === $i) {
                $html .= '<strong class="current">' . $i . '</strong>';
            } else {
                $html .= $link($i, 'other', (string) $i);
            }
        }
    } else {
        if ($current === 1) {
            $html .= '<strong class="current">1</strong>';
        } else {
            $html .= $link(1, 'other', '1');
        }

        if ($current > $center) {
            $i = $current - $center < 1 ? 1 : $current - $center;
            $html .= $link($i, 'text', '...');
        }

        $offset = [];

        if ($current <= $center) {
            $offset['start'] = 2;
        } else {
            $offset['start'] = $current - ($current > $total - $center ? $current - ($total - $center) : floor($center >> 1));
        }

        if ($current >= $total - $center + 1) {
            $offset['end'] = $total - 1;
        } else {
            $offset['end'] = $current + ($current <= $center ? ($center + 1) - $current : floor($center >> 1));
        }

        for ($i = $offset['start']; $i <= $offset['end']; ++$i) {
            if ($current === $i) {
                $html .= '<strong class="current">' . $i . '</strong>';
            } else {
                $html .= $link($i, 'other', (string) $i);
            }
        }

        if ($current < $total - $center + 1) {
            $html .= $link($current + $center > $total ? $total : $current + $center, 'text', '...');
        }

        if ($current === $total) {
            $html .= '<strong class="current">' . $total . '</strong>';
        } else {
            $html .= $link($total, 'other', (string) $total);
        }
    }

    return $html . '</div>';
}

function paging_arr(array $arr, int $page, int $page_size): array
{
    if ($page_size <= 0) {
        return $arr;
    }

    $total_pages = (int) ceil(count($arr) / $page_size);

    if ($page < 1 || $page > $total_pages) {
        $page = 1;
    }

    $offset = ($page - 1) * $page_size;

    return array_slice($arr, $offset, $page_size);
}

function file_get_chmod($path)
{
    $perms = @fileperms($path);

    if ($perms !== false) {
        $perms = decoct($perms);
        $perms = substr($perms, strlen($perms) == 5 ? 2 : 3, 3);
    } else {
        $perms = 0;
    }

    return $perms;
}

function count_string_array($array, $search, $isLowerCase = false)
{
    $count = 0;

    if ($array != null && is_array($array)) {
        foreach ($array as $entry) {
            if ($isLowerCase) {
                $entry = strtolower((string) $entry);
            }

            if ($entry == $search) {
                ++$count;
            }
        }
    }

    return $count;
}

function is_in_array($array, $search, $isLowerCase)
{
    if ($array == null || !is_array($array)) {
        return false;
    }

    foreach ($array as $entry) {
        if ($isLowerCase) {
            $entry = strtolower((string) $entry);
        }

        if ($entry == $search) {
            return true;
        }
    }

    return false;
}

function file_print_path(string $path, bool $isHrefEnd = false)
{
    $html = '';

    if ($path && $path != '/' && strpos($path, '/') !== false) {
        $array = explode('/', (string) preg_replace('|^/(.*?)$|', '\1', $path));
        $item  = null;
        $url   = null;

        foreach ($array as $key => $entry) {
            if ($key === 0) {
                $seperator = preg_match('|^\/(.*?)$|', $path) ? '/' : null;
                $item      = $seperator . $entry;
            } else {
                $item = '/' . $entry;
            }

            if ($key < count($array) - 1 || ($key == count($array) - 1 && $isHrefEnd)) {
                $html .= '<span class="path_seperator">/</span><a href="' . act_link('index', ['path' => $url . $item, 'page_list' => null]) . '">';
            } else {
                $html .= '<span class="path_seperator">/</span>';
            }

            $url  .= $item;
            $html .= '<span class="path_entry">' . $entry . '</span>';

            if ($key < count($array) - 1 || ($key == count($array) - 1 && $isHrefEnd)) {
                $html .= '</a>';
            }
        }
    }

    return $html;
}

function function_can_use(...$func)
{
    foreach ($func as $f) {
        if (function_exists($f) == false || function_disabled($f)) {
            return false;
        }
    }
    return true;
}

function function_disabled($func)
{
    $list = @ini_get('disable_functions');

    if (empty($list) == false) {
        $func = strtolower(trim((string) $func));
        $list = explode(',', $list);

        foreach ($list as $e) {
            if (strtolower(trim($e)) == $func) {
                return true;
            }
        }
    }

    return false;
}
function run_command($command)
{
    $descriptorspec = [
        0 => ["pipe", "r"],  // stdin
        1 => ["pipe", "w"],  // stdout
        2 => ["pipe", "w"]   // stderr
    ];

    // Mở tiến trình
    $process = proc_open($command, $descriptorspec, $pipes);

    if (is_resource($process)) {
        // Đọc đầu ra từ stdout
        $output = stream_get_contents($pipes[1]);
        fclose($pipes[1]); // Đóng luồng stdout

        // Đọc lỗi từ stderr
        $error = stream_get_contents($pipes[2]);
        fclose($pipes[2]); // Đóng luồng stderr

        // Đóng tiến trình
        $return_value = proc_close($process);

        // Hiển thị kết quả
        return [
            'out' => $output,
            'err' => $error,
            'code' => $return_value
        ];
    } else {
        return false;
    }
}

function asset($asset)
{
    return $asset . '?' .  filemtime($asset);
}

function sort_natural(&$items)
{
    usort($items, function ($a, $b) {
        $a_is_letter = ctype_alpha($a[0]);
        $b_is_letter = ctype_alpha($b[0]);
        return $a_is_letter === $b_is_letter
            ? strnatcmp($a, $b)
            : ($a_is_letter ? 1 : -1);
    });
}

function file_get_icon(string $path): string
{
    if (is_dir($path)) {
        return 'icon/folder.png';
    }

    $name = basename($path);
    $type = file_get_ext($name);
    $icon = 'unknown';

    if (in_array($type, COMMON_FILE_FORMAT['other'])) {
        $icon = $type;
    } elseif (in_array($type, COMMON_FILE_FORMAT['text'])) {
        $icon = $type;
    } elseif (in_array($type, COMMON_FILE_FORMAT['archive'])) {
        $icon = $type;
    } elseif (in_array($type, COMMON_FILE_FORMAT['audio'])) {
        $icon = $type;
    } elseif (in_array($type, COMMON_FILE_FORMAT['font'])) {
        $icon = $type;
    } elseif (in_array($type, COMMON_FILE_FORMAT['binary'])) {
        $icon = $type;
    } elseif (in_array($type, COMMON_FILE_FORMAT['document'])) {
        $icon = $type;
    } elseif (in_array($type, COMMON_FILE_FORMAT['image'])) {
        $icon = 'image';
    } elseif (in_array(
        strtolower(strpos($name, '.') !== false ? substr($name, 0, strpos($name, '.')) : $name),
        COMMON_FILE_FORMAT['source']
    )) {
        $icon = strtolower(strpos($name, '.') !== false ? substr($name, 0, strpos($name, '.')) : $name);
    }

    return 'icon/mime/' . $icon . '.png';
}

function file_get_icon_display(string $path): string
{
    return '<img src="' . file_get_icon($path) . '"/>';
}

function file_can_format_code($path)
{
    $ext = file_get_ext(basename($path));
    return in_array($ext, [
        'php',
        'html',
        'js',
        'ts',
        'css',
        'scss',
        'json',
        'yaml'
    ]);
}


function check_path($path, $type = '')
{
    extract($GLOBALS);

    if ($type == 'file') {
        $name = 'Tập tin';

        if (@is_file($path)) {
            return;
        }
    } else if ($type == 'folder') {
        $name = 'Thư mục';

        if (@is_dir($path)) {
            return;
        }
    } else {
        $name = 'Đường dẫn';

        if (@file_exists($path)) {
            return;
        }
    }

    $site_title = 'Lỗi - ' . $path;

    require SITE_HEADER;

    echo '<div class="title">' . file_print_path($path, true) . '</div>';
    echo '<div class="notice_failure">' . $name . ' <b><i>bị hệ thống chặn</i></b> hoặc <b><i>không tồn tại</i></b>!</div>';
    echo '<br>';

    require SITE_FOOTER;
    exit;
}

function get_curr_path()
{
    $path = request()->has_post('path')
        ? request()->post('path')
        : request()->query('path');
    $path = (string) $path;

    if (!empty($path) && $path[0] !== '/') {
        $path = base64url_decode($path);
    }

    return $path;
}

function file_display_actions($filename)
{
    global $pages;

    $file = new SplFileInfo($filename);
    $path = $file->getPathname();
    $name = $file->getFilename();
    $ext = file_get_ext($name);
    $dir = dirname($path);

    echo '<div class="title">Chức năng</div>';
    echo '<ul class="list">';

    if ($file->isFile()) {
        if (in_array($ext, COMMON_FILE_FORMAT['zip'])) {
            echo '<li><img src="icon/unzip.png"/> <a href="' . act_link('file-zip-view', ['path' => $path]) . '">Xem</a></li>
              <li><img src="icon/unzip.png"/> <a href="' . act_link('file-unzip', ['path' => $path]) . '">Giải nén</a></li>';
        } elseif (file_is_text($name) || file_is_unknown($name)) {
            echo '<li><img src="icon/edit.png"/> <a href="' . act_link('file-edit-text', ['path' => base64url_encode($path)]) . '">Sửa văn bản</a></li>
              <li><img src="icon/edit-text-line.png"/> <a href="' . act_link('file-edit-code', ['path' => $path]) . '">Sửa code</a></li>
               <li><img src="icon/edit-text-line.png"/> <a href="' . act_link('file-edit-text-line', ['path' => $path]) . '">Sửa theo dòng</a></li>
              <li><img src="icon/columns.png"/> <a href="' . act_link('file-view-code', ['path' => $path]) . '">Xem code</a></li>';
        }
        echo '<li><img src="icon/download.png"/> <a href="' . act_link('file-download', ['path' => $path]) . '">Tải về</a></li>';
    } else {
        echo '<li><img src="icon/zip.png"/> <a href="' . act_link('folder-zip', ['dir' => $dir, 'name' => $name]) . '">Nén zip</a></li>';
    }

    echo '<li><img src="icon/rename.png"/> <a href="' . act_link('file-rename', ['path' => $path]) . '">Đổi tên</a></li>';
    echo '<li><img src="icon/copy.png"/> <a href="' . act_link('file-copy', ['path' => $path]) . '">Sao chép</a></li>';
    echo '<li><img src="icon/move.png"/> <a href="' . act_link('file-move', ['path' => $path]) . '">Di chuyển</a></li>';
    echo '<li><img src="icon/access.png"/> <a href="' . act_link('file-chmod', ['path' => $path]) . '">Chmod</a></li>';
    echo '<li><img src="icon/delete.png"/> <a href="' . act_link('file-delete', ['path' => $path]) . '">Xóa</a></li>';
    echo '<li><img src="icon/info.png"/> <a href="' . act_link('file-info', ['path' => $path]) . '">Thông tin</a></li>';  
    echo '</ul>';

}

function file_get_display_link($file)
{
    global $pages;

    $path = $file->getPathname();
    $file_dir = $file->isDir() ? $file->getPathname() : dirname($file->getPathname());
    $name = $file->getFilename();
    $is_edit = false;

    $file_icon = file_get_icon_display($path);

    if ($file->isFile()) {
        if (in_array(file_get_ext($name), COMMON_FILE_FORMAT['text'])) {
            $is_edit = true;
        } elseif (in_array(
            strtolower(strpos($name, '.') !== false ? substr($name, 0, strpos($name, '.')) : $name),
            COMMON_FILE_FORMAT['source']
        )) {
            $is_edit = true;
        } elseif (file_is_unknown($name)) {
            $is_edit = true;
        }

        if (strtolower($file->getFilename()) === 'error_log' || $is_edit) {
            $file_link = act_link('file-edit-text', ['path' => base64url_encode($file->getPathname())]);
        } elseif (in_array(file_get_ext($name), COMMON_FILE_FORMAT['zip'])) {
            $file_link = act_link('file-unzip', ['path' => $file->getPathname()]);
        } else {
            $file_link = act_link('file-rename', ['path' => $path]);
        }
    } else {
        $file_link = act_link('file-rename', ['path' => $path]);
    }

    $file_icon = sprintf('<a href="%s">%s</a>', $file_link, $file_icon);

    if (is_app_file($path)) {
        $name_display = '<span style="color: red !important">' . $name . '</span>';
    } else {
        $name_display = $name;
    }

    if ($file->isLink()) {
        $name_display = '<span style="color:darkcyan">' . $name_display . '</span>';
    }

    return sprintf(
        '%s <a href="%s">%s</a>',
        $file_icon,
        $file->isDir() ? act_link('index', ['path' => $file_dir, 'page_list' => null]) : act_link('file-info', ['path' => $path]),
        $name_display
    );
}


class FmConfig
{
    private array $configs = [];
    private string $config_file;
    private string $prefix;

    public function __construct(string $config_file)
    {
        $this->config_file = $config_file;
        $this->prefix = "<?php defined('ACCESS') or exit; ?>";
        $this->init();
    }

    public function init(): void
    {
        $tmp = dirname($this->config_file) . '/.env.tmp.php';
        if (is_file($tmp)) {
            @unlink($tmp);
        }

        $content = (string) @file_get_contents($this->config_file);

        if (strncmp($content, $this->prefix, strlen($this->prefix)) !== 0) {
            $this->configs = [];
            return;
        }

        $json = substr($content, strlen($this->prefix));
        $data = json_decode($json, true);
        $this->configs = is_array($data) ? $data : [];
    }

    public function save(): void
    {
        $content = $this->prefix . json_encode($this->configs, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        $tmp = dirname($this->config_file) . '/.env.tmp.php';
        file_put_contents($tmp, $content, LOCK_EX);
        rename($tmp, $this->config_file);
    }

    public function get(string $key, $default = null)
    {
        return $this->configs[$key] ?? $default;
    }

    public function set(array $data): void
    {
        $this->configs = array_merge($this->configs, $data);
        $this->save();
    }

    public function unset(string $key): void
    {
        unset($this->configs[$key]);
        $this->save();
    }
}
