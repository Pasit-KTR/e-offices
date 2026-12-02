<?php
// หากมีการเรียกไฟล์นี้โดยตรง
if (preg_match("/years\.in\.php/i", $_SERVER['PHP_SELF'] ?? "")) {
    Header("Location: ../index.php");
    die();
}

function mo_years_config_path() {
    return dirname(__FILE__) . '/years_config.json';
}

function mo_year_color_presets() {
    return array(
        '#0b5cad' => 'น้ำเงินกรมท่า',
        '#0f766e' => 'เขียวมรกต',
        '#6d28d9' => 'ม่วงคราม',
        '#b45309' => 'ส้มอำพัน',
        '#be123c' => 'แดงกุหลาบ',
        '#15803d' => 'เขียวใบไม้',
        '#0e7490' => 'ฟ้าเทอร์ควอยซ์',
        '#3730a3' => 'น้ำเงินครามเข้ม',
        '#9a3412' => 'ส้มอิฐ',
        '#334155' => 'เทาหินชนวน',
    );
}

function mo_year_default_color($yr) {
    $palette = array_keys(mo_year_color_presets());
    $n = intval($yr);
    if ($n <= 0) return $palette[0];
    // 2568 -> index 0 (#0b5cad), 2567 -> index 1 (#0f766e), 2566 -> index 2 (#6d28d9), 2565 -> index 3 (#b45309)
    $idx = ((2568 - $n) % count($palette) + count($palette)) % count($palette);
    return $palette[$idx];
}

function mo_year_sanitize_color($color, $yr = '') {
    $c = strtolower(trim((string)$color));
    if ($c !== '' && $c[0] !== '#') {
        $c = '#' . $c;
    }
    if (preg_match('/^#([0-9a-f]{3})$/', $c, $m)) {
        $c = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
    }
    if (preg_match('/^#[0-9a-f]{6}$/', $c)) {
        return $c;
    }
    return mo_year_default_color($yr);
}

function mo_hex_mix($hex, $target_r, $target_g, $target_b, $ratio) {
    $hex = ltrim((string)$hex, '#');
    if (strlen($hex) !== 6) $hex = '0b5cad';
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $nr = (int)round($r * (1 - $ratio) + $target_r * $ratio);
    $ng = (int)round($g * (1 - $ratio) + $target_g * $ratio);
    $nb = (int)round($b * (1 - $ratio) + $target_b * $ratio);
    return sprintf('#%02x%02x%02x', max(0, min(255, $nr)), max(0, min(255, $ng)), max(0, min(255, $nb)));
}

function mo_year_theme($yr = null) {
    $yr = ($yr === null || $yr === '') ? mo_active_year() : (string)$yr;
    $cfg = isset($GLOBALS['MO_YEARS'][$yr]) ? $GLOBALS['MO_YEARS'][$yr] : array();
    $primary = mo_year_sanitize_color(isset($cfg['color']) ? $cfg['color'] : '', $yr);
    $hex = ltrim($primary, '#');
    $r = hexdec(substr($hex, 0, 2));
    $g = hexdec(substr($hex, 2, 2));
    $b = hexdec(substr($hex, 4, 2));
    $presets = mo_year_color_presets();
    return array(
        'year'    => $yr,
        'primary' => $primary,
        'dark'    => mo_hex_mix($primary, 0, 0, 0, 0.28),
        'hover'   => mo_hex_mix($primary, 0, 0, 0, 0.14),
        'soft'    => mo_hex_mix($primary, 255, 255, 255, 0.89),
        'stripe'  => mo_hex_mix($primary, 255, 255, 255, 0.95),
        'rgb'     => $r . ', ' . $g . ', ' . $b,
        'name'    => isset($presets[$primary]) ? $presets[$primary] : $primary,
    );
}

function mo_years_default_config() {
    return array(
        'latest_year' => '2568',
        'years' => array(
            '2568' => array('db' => 'myoffice2568', 'data_dir' => 'data2568', 'readonly' => false, 'color' => '#0b5cad'),
            '2567' => array('db' => 'myoffice2567', 'data_dir' => 'data2567', 'readonly' => true,  'color' => '#0f766e'),
            '2566' => array('db' => 'myoffice2566', 'data_dir' => 'data2566', 'readonly' => true,  'color' => '#6d28d9'),
            '2565' => array('db' => 'myoffice2565', 'data_dir' => 'data2565', 'readonly' => true,  'color' => '#b45309'),
        ),
    );
}

function mo_years_load_config() {
    $path = mo_years_config_path();
    if (is_file($path)) {
        $raw = @file_get_contents($path);
        $data = $raw !== false ? @json_decode($raw, true) : null;
        if (is_array($data) && isset($data['years']) && is_array($data['years'])) {
            $years = array();
            foreach ($data['years'] as $yr => $cfg) {
                $yr = trim((string)$yr);
                if (!preg_match('/^25[0-9]{2}$/', $yr) || !is_array($cfg)) continue;
                $db_name = isset($cfg['db']) ? trim((string)$cfg['db']) : ('myoffice' . $yr);
                $db_user = isset($cfg['db_user']) ? trim((string)$cfg['db_user']) : '';
                $db_pass = isset($cfg['db_pass']) ? (string)$cfg['db_pass'] : '';
                $data_dir = isset($cfg['data_dir']) ? trim((string)$cfg['data_dir']) : ('data' . $yr);
                $external_path = isset($cfg['external_path']) ? trim((string)$cfg['external_path']) : '';
                $color = mo_year_sanitize_color(isset($cfg['color']) ? $cfg['color'] : '', $yr);
                $years[$yr] = array(
                    'db' => $db_name,
                    'db_user' => $db_user,
                    'db_pass' => $db_pass,
                    'data_dir' => $data_dir,
                    'external_path' => $external_path,
                    'readonly' => !empty($cfg['readonly']),
                    'color' => $color,
                );
            }
            if (!empty($years)) {
                krsort($years, SORT_NUMERIC);
                $latest = isset($data['latest_year']) ? trim((string)$data['latest_year']) : '';
                if (!isset($years[$latest])) {
                    $keys = array_keys($years);
                    $latest = $keys[0];
                }
                return array('latest_year' => $latest, 'years' => $years);
            }
            // กรณีติดตั้งใหม่และยังไม่ได้เพิ่มฐานข้อมูลปีสารบรรณ
            return array('latest_year' => '', 'years' => array());
        }
    }
    return array('latest_year' => '', 'years' => array());
}

function mo_years_save_config($years, $latest_year) {
    if (!is_array($years) || empty($years)) return false;
    krsort($years, SORT_NUMERIC);
    $latest_year = (string)$latest_year;
    if (!isset($years[$latest_year])) {
        $keys = array_keys($years);
        $latest_year = $keys[0];
    }
    $payload = array(
        'latest_year' => $latest_year,
        'years' => $years,
    );
    $json = json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    if ($json === false) return false;
    return @file_put_contents(mo_years_config_path(), $json . "\n", LOCK_EX) !== false;
}

function mo_years_data_subfolders() {
    return array(
        'approval', 'approvaltext', 'car', 'kamsang', 'lab', 'newsdata', 'newsicon',
        'number', 'numbook', 'publish', 'report', 'sang', 'sent', 'supper', 'suppertext',
        'tkk1', 'tkk1text', 'tkk2', 'tkk2data', 'tkk2text', 'tkk3', 'tkk3text',
        'tkk4', 'tkk4text', 'tkk6', 'tkk7', 'tkk7text', 'tkk8', 'tkk8text',
        'tkk9', 'tkk9text', 'tkknola'
    );
}

function mo_years_create_data_dir($data_dir) {
    if (!preg_match('/^[a-zA-Z0-9_-]{2,40}$/', (string)$data_dir)) return false;
    $root = dirname(dirname(__FILE__));
    $base = $root . DIRECTORY_SEPARATOR . $data_dir;
    if (!is_dir($base) && !@mkdir($base, 0777, true)) {
        return false;
    }
    $htaccess = "# Upload folder: never execute PHP here\n"
        . "<FilesMatch \"(?i)\\.(php\\d?|phtml|pht|phar)(\\.|$)\">\n"
        . "\t<IfModule mod_authz_core.c>\n"
        . "\t\tRequire all denied\n"
        . "\t</IfModule>\n"
        . "\t<IfModule !mod_authz_core.c>\n"
        . "\t\tOrder allow,deny\n"
        . "\t\tDeny from all\n"
        . "\t</IfModule>\n"
        . "</FilesMatch>\n\n"
        . "Options -Indexes\n";
    @file_put_contents($base . DIRECTORY_SEPARATOR . '.htaccess', $htaccess);
    foreach (mo_years_data_subfolders() as $sub) {
        $sub_path = $base . DIRECTORY_SEPARATOR . $sub;
        if (!is_dir($sub_path)) {
            @mkdir($sub_path, 0777, true);
        }
    }
    return is_dir($base);
}

// โหลดการตั้งค่าปีทั้งหมด
$__mo_ycfg = mo_years_load_config();
$GLOBALS['MO_YEARS'] = $__mo_ycfg['years'];

if (!defined('MO_LATEST_YEAR')) {
    define('MO_LATEST_YEAR', $__mo_ycfg['latest_year'] !== '' ? $__mo_ycfg['latest_year'] : (string)(date('Y') + 543));
}
if (!defined('AUTH_DB_NAME')) {
    $__auth_fallback = (!empty($GLOBALS['MO_YEARS']) && isset($GLOBALS['MO_YEARS'][MO_LATEST_YEAR]['db']))
        ? $GLOBALS['MO_YEARS'][MO_LATEST_YEAR]['db']
        : '';
    define('AUTH_DB_NAME', $__auth_fallback);
    unset($__auth_fallback);
}
unset($__mo_ycfg);

// รองรับการสลับปีผ่าน ?switch_year=2565..25XX
if (isset($_REQUEST['switch_year']) && is_scalar($_REQUEST['switch_year'])) {
    $__req_year = trim((string)$_REQUEST['switch_year']);
    if (isset($GLOBALS['MO_YEARS'][$__req_year])) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION['mo_active_year'] = $__req_year;
        }
        // รีไดเรกต์กลับหน้าแรกอย่างสะอาดเมื่อกดสลับปีจากหน้า index.php
        if (
            isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] === 'GET'
            && isset($_SERVER['SCRIPT_NAME']) && basename($_SERVER['SCRIPT_NAME']) === 'index.php'
            && !headers_sent()
        ) {
            if (session_status() === PHP_SESSION_ACTIVE) {
                session_write_close();
            }
            $__next = 'index.php';
            if (isset($_GET['return']) && is_string($_GET['return']) && $_GET['return'] === 'manage_years') {
                $__next = 'index.php?name=admin&file=manage_years';
            }
            header('Location: ' . $__next);
            exit();
        }
    }
    unset($__req_year);
}

$__active_year = MO_LATEST_YEAR;
if (
    isset($_SESSION['mo_active_year'])
    && is_scalar($_SESSION['mo_active_year'])
    && isset($GLOBALS['MO_YEARS'][(string)$_SESSION['mo_active_year']])
) {
    $__active_year = (string)$_SESSION['mo_active_year'];
}

if (!defined('MO_ACTIVE_YEAR')) {
    define('MO_ACTIVE_YEAR', $__active_year);
}
if (!defined('MO_IS_READONLY_YEAR')) {
    define('MO_IS_READONLY_YEAR', !empty($GLOBALS['MO_YEARS'][$__active_year]['readonly']));
}
if (!defined('MO_ACTIVE_DB_NAME')) {
    $__active_db = isset($GLOBALS['MO_YEARS'][$__active_year]['db']) && $GLOBALS['MO_YEARS'][$__active_year]['db'] !== ''
        ? $GLOBALS['MO_YEARS'][$__active_year]['db']
        : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : '');
    define('MO_ACTIVE_DB_NAME', $__active_db);
    unset($__active_db);
}
if (!defined('DATA_DIR')) {
    $__active_dir = isset($GLOBALS['MO_YEARS'][$__active_year]['data_dir']) && $GLOBALS['MO_YEARS'][$__active_year]['data_dir'] !== ''
        ? $GLOBALS['MO_YEARS'][$__active_year]['data_dir']
        : 'data';
    define('DATA_DIR', $__active_dir);
    unset($__active_dir);
}
unset($__active_year);

function mo_years_list() {
    return $GLOBALS['MO_YEARS'];
}

function mo_active_year() {
    return defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : MO_LATEST_YEAR;
}

function mo_is_readonly_year() {
    return defined('MO_IS_READONLY_YEAR') && MO_IS_READONLY_YEAR;
}

function mo_data_dir($sub = '') {
    $base = defined('DATA_DIR') ? DATA_DIR : 'data';
    $sub = ltrim((string)$sub, '/\\');
    return $sub === '' ? $base : ($base . '/' . $sub);
}

/**
 * ฐานข้อมูลหลักสำหรับผู้ดูแลระบบ (Admin / Groups / Role Permissions / Telegram)
 */
function mo_admin_auth_db() {
    if (defined('CORE_DB_NAME') && CORE_DB_NAME !== '') return CORE_DB_NAME;
    if (defined('AUTH_DB_NAME') && AUTH_DB_NAME !== '') return AUTH_DB_NAME;
    return defined('DB_NAME') ? DB_NAME : '';
}

/**
 * ฐานข้อมูลหลักสำหรับบุคลากร (web_user) และโรงเรียน (web_usersch)
 * ยึดตาม "ปีหลัก Login" (MO_LATEST_YEAR) ที่ตั้งไว้ในหน้าจัดการปี หากยังไม่มีปีใดเลยจะ fallback ไปฐานหลัก
 */
function mo_user_auth_db() {
    if (!empty($GLOBALS['MO_YEARS']) && defined('MO_LATEST_YEAR') && isset($GLOBALS['MO_YEARS'][MO_LATEST_YEAR]['db']) && $GLOBALS['MO_YEARS'][MO_LATEST_YEAR]['db'] !== '') {
        return $GLOBALS['MO_YEARS'][MO_LATEST_YEAR]['db'];
    }
    return mo_admin_auth_db();
}

function mo_year_creds_for_db($db_name) {
    $db_name = trim((string)$db_name);
    if ($db_name !== '' && !empty($GLOBALS['MO_YEARS']) && is_array($GLOBALS['MO_YEARS'])) {
        foreach ($GLOBALS['MO_YEARS'] as $ycfg) {
            if (isset($ycfg['db']) && (string)$ycfg['db'] === $db_name) {
                $u = isset($ycfg['db_user']) ? trim((string)$ycfg['db_user']) : '';
                if ($u !== '') {
                    return array(
                        'db_user' => $u,
                        'db_pass' => isset($ycfg['db_pass']) ? (string)$ycfg['db_pass'] : '',
                    );
                }
            }
        }
    }
    return array('db_user' => '', 'db_pass' => '');
}

// แปลงลิงก์ "data/..." ไปโฟลเดอร์ DATA_DIR ของปีปัจจุบัน + แปลงไอคอนรูปภาพ myoffice/(1|2|3|4|100).png เป็น CSS Badge น้ำหนักเบา (ไม่ใช้รูปภาพ)
if (PHP_SAPI !== 'cli' && empty($GLOBALS['MO_NO_DATA_REWRITE'])) {
    ob_start(function ($buf) {
        if ($buf === '') return $buf;
        if (defined('DATA_DIR') && DATA_DIR !== '' && DATA_DIR !== 'data' && stripos($buf, 'data/') !== false) {
            $buf = preg_replace(
                '#(\b(?:href|src)\s*=\s*["\'](?:\./|/)?)data/([^"\']+)#i',
                '$1' . DATA_DIR . '/$2',
                $buf
            );
        }
        if (stripos($buf, 'myoffice/') !== false) {
            $badge_map = array(
                '1'   => array('label' => 'ปกติ',          'bg' => '#f1f5f9', 'fg' => '#334155', 'bd' => '#cbd5e1', 'dot' => '#64748b'),
                '2'   => array('label' => 'ด่วน',          'bg' => '#fef3c7', 'fg' => '#b45309', 'bd' => '#fcd34d', 'dot' => '#d97706'),
                '3'   => array('label' => 'ด่วนมาก',       'bg' => '#ffedd5', 'fg' => '#c2410c', 'bd' => '#fdba74', 'dot' => '#ea580c'),
                '4'   => array('label' => 'ด่วนที่สุด',     'bg' => '#fee2e2', 'fg' => '#b91c1c', 'bd' => '#fca5a5', 'dot' => '#dc2626'),
                '100' => array('label' => '✓ เสร็จสิ้น',    'bg' => '#dcfce7', 'fg' => '#15803d', 'bd' => '#86efac', 'dot' => '#16a34a'),
            );
            $buf = preg_replace_callback(
                '#<img\b[^>]*\bsrc\s*=\s*["\'](?:\./|/)?myoffice/(\d+)\.(?:png|gif|jpg)["\'][^>]*>(\s*(?:ปกติ|ด่วนที่สุด|ด่วนมาก|ด่วน))?#iu',
                function ($m) use ($badge_map) {
                    $code = $m[1];
                    $trailing = isset($m[2]) ? $m[2] : '';
                    if (!isset($badge_map[$code])) {
                        return $trailing;
                    }
                    $b = $badge_map[$code];
                    // กรณีมีข้อความกำกับต่อท้ายอยู่แล้ว (เช่น ปุ่ม radio) แสดงจุดสีแทนเพื่อไม่ให้ข้อความซ้ำ
                    if ($trailing !== '') {
                        return '<span style="display:inline-block;width:10px;height:10px;border-radius:50%;background:' . $b['dot'] . ';vertical-align:middle;margin-right:3px;" aria-hidden="true"></span>' . $trailing;
                    }
                    return '<span style="display:inline-block;padding:2px 8px;border-radius:999px;font-size:11.5px;font-weight:600;line-height:1.3;white-space:nowrap;background:' . $b['bg'] . ';color:' . $b['fg'] . ';border:1px solid ' . $b['bd'] . ';">' . $b['label'] . '</span>';
                },
                $buf
            );
        }
        return $buf;
    });
}
?>
