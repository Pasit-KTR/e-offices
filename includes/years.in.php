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
            '2568' => array('db' => 'myoffice2568', 'data_dir' => 'data2568', 'readonly' => false, 'show_pending' => true, 'color' => '#0b5cad'),
            '2567' => array('db' => 'myoffice2567', 'data_dir' => 'data2567', 'readonly' => true,  'show_pending' => true, 'color' => '#0f766e'),
            '2566' => array('db' => 'myoffice2566', 'data_dir' => 'data2566', 'readonly' => true,  'show_pending' => true, 'color' => '#6d28d9'),
            '2565' => array('db' => 'myoffice2565', 'data_dir' => 'data2565', 'readonly' => true,  'show_pending' => true, 'color' => '#b45309'),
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
                    'show_pending' => array_key_exists('show_pending', $cfg) ? !empty($cfg['show_pending']) : true,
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
                $auto_rollover = array_key_exists('auto_rollover', $data) ? !empty($data['auto_rollover']) : true;
                return array('latest_year' => $latest, 'auto_rollover' => $auto_rollover, 'years' => $years);
            }
            // กรณีติดตั้งใหม่และยังไม่ได้เพิ่มฐานข้อมูลปีสารบรรณ
            return array('latest_year' => '', 'auto_rollover' => true, 'years' => array());
        }
    }
    return array('latest_year' => '', 'auto_rollover' => true, 'years' => array());
}

function mo_years_save_config($years, $latest_year, $auto_rollover = null) {
    if (!is_array($years) || empty($years)) return false;
    krsort($years, SORT_NUMERIC);
    $latest_year = (string)$latest_year;
    if (!isset($years[$latest_year])) {
        $keys = array_keys($years);
        $latest_year = $keys[0];
    }
    if ($auto_rollover === null) {
        $auto_rollover = isset($GLOBALS['MO_AUTO_ROLLOVER']) ? (bool)$GLOBALS['MO_AUTO_ROLLOVER'] : true;
    }
    $payload = array(
        'latest_year'   => $latest_year,
        'auto_rollover' => (bool)$auto_rollover,
        'years'         => $years,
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

/**
 * ลบ Symlink (รองรับทั้ง Linux และ Windows Directory Symlink/Junction)
 */
function mo_years_remove_symlink($link_path) {
    if (!@is_link($link_path)) return false;
    if (DIRECTORY_SEPARATOR === '\\') {
        if (@rmdir($link_path)) return true;
        return @unlink($link_path);
    }
    return @unlink($link_path);
}

/**
 * ตรวจสอบว่าโฟลเดอร์ไม่มีไฟล์ใช้งานจริง (มีเฉพาะ .htaccess และ/หรือโฟลเดอร์ย่อยมาตรฐานที่ว่างเปล่า)
 */
function mo_years_dir_is_empty_skeleton($dir) {
    if (!@is_dir($dir) || @is_link($dir)) return false;
    $items = @scandir($dir);
    if (!is_array($items)) return false;
    $allowed_subs = array_flip(mo_years_data_subfolders());
    foreach ($items as $it) {
        if ($it === '.' || $it === '..' || $it === '.htaccess') continue;
        $full = $dir . DIRECTORY_SEPARATOR . $it;
        if (@is_link($full) || !@is_dir($full) || !isset($allowed_subs[$it])) {
            return false;
        }
        $sub_items = @scandir($full);
        if (!is_array($sub_items)) return false;
        $sub_non_dot = array_diff($sub_items, array('.', '..', '.htaccess', 'index.html', 'index.htm'));
        if (!empty($sub_non_dot)) {
            return false;
        }
    }
    return true;
}

/**
 * ลบโครงโฟลเดอร์ว่างเปล่า (เฉพาะกรณีผ่าน mo_years_dir_is_empty_skeleton แล้ว)
 */
function mo_years_remove_empty_skeleton($dir) {
    if (!mo_years_dir_is_empty_skeleton($dir)) return false;
    $items = @scandir($dir);
    if (!is_array($items)) return false;
    foreach ($items as $it) {
        if ($it === '.' || $it === '..') continue;
        $full = $dir . DIRECTORY_SEPARATOR . $it;
        if (@is_dir($full)) {
            $sub_items = @scandir($full);
            if (is_array($sub_items)) {
                foreach ($sub_items as $si) {
                    if ($si === '.' || $si === '..') continue;
                    @unlink($full . DIRECTORY_SEPARATOR . $si);
                }
            }
            @rmdir($full);
        } else {
            @unlink($full);
        }
    }
    return @rmdir($dir);
}

/**
 * อ่านปลายทางของ Symlink อย่างปลอดภัย (ไม่พังแม้ PHP ปิดฟังก์ชัน readlink ใน disable_functions)
 */
function mo_years_read_symlink($path) {
    if (!@is_link($path)) return '';
    if (function_exists('readlink')) {
        $rl = @readlink($path);
        if ($rl !== false && $rl !== '') {
            return (string)$rl;
        }
    }
    $rp = @realpath($path);
    return ($rp !== false && $rp !== '') ? (string)$rp : '';
}

/**
 * Quote argument สำหรับแสดงคำสั่ง Linux Shell โดยไม่พึ่ง escapeshellarg()
 */
function mo_years_sh_quote($arg) {
    return "'" . str_replace("'", "'\\''", (string)$arg) . "'";
}

/**
 * Mount / เชื่อม Symlink โฟลเดอร์ไฟล์แนบรายปี (<webroot>/<data_dir> -> <external_path>)
 */
function mo_years_mount_symlink($data_dir, $external_path, $opts = array()) {
    $data_dir = trim((string)$data_dir, "/\\");
    $external_path = rtrim(trim((string)$external_path), "/\\");
    $backup_existing = !empty($opts['backup_existing']);
    $create_subfolders = !empty($opts['create_subfolders']);

    if (!preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $data_dir)) {
        return array('ok' => false, 'message' => 'ชื่อโฟลเดอร์หลักไม่ถูกต้อง', 'backup_name' => '', 'cmd' => '', 'target' => '');
    }
    if ($external_path === '' || !preg_match('#^(/|[A-Za-z]:[\\\\/])#', $external_path)) {
        return array('ok' => false, 'message' => 'กรุณาระบุ Path เต็มของโฟลเดอร์ปลายทาง (เช่น /www/wwwroot/myoffice65.sesaok.go.th/data หรือ /mnt/nas/data2569)', 'backup_name' => '', 'cmd' => '', 'target' => '');
    }
    if (strpos($external_path, '..') !== false) {
        return array('ok' => false, 'message' => 'Path ภายนอกไม่อนุญาตให้มี ".."', 'backup_name' => '', 'cmd' => '', 'target' => '');
    }

    $web_root = dirname(dirname(__FILE__));
    $link_path = $web_root . DIRECTORY_SEPARATOR . $data_dir;
    $cmd_hint = (DIRECTORY_SEPARATOR === '\\')
        ? ('mklink /D "' . $link_path . '" "' . $external_path . '"')
        : ('ln -sfn ' . mo_years_sh_quote($external_path) . ' ' . mo_years_sh_quote($link_path));

    $real_root = @realpath($web_root);
    $real_ext = @realpath($external_path);
    if ($real_ext !== false && $real_root !== false) {
        if ($real_ext === $real_root || $real_ext === @realpath($link_path)) {
            if (!@is_link($link_path)) {
                return array('ok' => false, 'message' => 'ไม่อนุญาตให้ Mount ชี้กลับมาที่โฟลเดอร์เว็บหลักหรือโฟลเดอร์เดิม', 'backup_name' => '', 'cmd' => $cmd_hint, 'target' => '');
            }
        }
    }

    if (!@is_dir($external_path)) {
        return array(
            'ok' => false,
            'message' => "PHP มองไม่เห็นโฟลเดอร์ {$external_path} — ตรวจสอบว่ามีโฟลเดอร์นี้อยู่จริง และปิด open_basedir (Anti-XSS) ใน aaPanel แล้ว หรือรันคำสั่งใน Terminal: {$cmd_hint}",
            'backup_name' => '',
            'cmd' => $cmd_hint,
            'target' => '',
        );
    }

    $backup_name = '';
    if (@is_link($link_path)) {
        if (!mo_years_remove_symlink($link_path)) {
            return array(
                'ok' => false,
                'message' => "ไม่สามารถลบ Symlink เดิมที่ {$data_dir} ได้ — กรุณารันใน Terminal: {$cmd_hint}",
                'backup_name' => '',
                'cmd' => $cmd_hint,
                'target' => '',
            );
        }
    } elseif (@is_dir($link_path)) {
        if (mo_years_dir_is_empty_skeleton($link_path)) {
            if (!mo_years_remove_empty_skeleton($link_path)) {
                return array(
                    'ok' => false,
                    'message' => "ไม่สามารถลบโฟลเดอร์ว่างเดิม {$data_dir}/ ได้ (ติดสิทธิ์ Permission) — กรุณาลบเองแล้วรัน: {$cmd_hint}",
                    'backup_name' => '',
                    'cmd' => $cmd_hint,
                    'target' => '',
                );
            }
        } elseif ($backup_existing) {
            $backup_name = $data_dir . '_bak_' . date('Ymd_His');
            $backup_path = $web_root . DIRECTORY_SEPARATOR . $backup_name;
            if (!@rename($link_path, $backup_path)) {
                return array(
                    'ok' => false,
                    'message' => "ไม่สามารถเปลี่ยนชื่อสำรองโฟลเดอร์เดิม {$data_dir}/ เป็น {$backup_name}/ ได้ (ติดสิทธิ์ Permission)",
                    'backup_name' => '',
                    'cmd' => $cmd_hint,
                    'target' => '',
                );
            }
        } else {
            return array(
                'ok' => false,
                'message' => "มีโฟลเดอร์ {$data_dir}/ ที่มีไฟล์อยู่แล้ว ระบบจึงไม่เขียนทับ — ติ๊ก \"สำรองโฟลเดอร์เดิมอัตโนมัติ\" เพื่อย้ายเก็บไว้แล้ว Mount ทับอย่างปลอดภัย หรือย้ายโฟลเดอร์เดิมออกเองแล้วรัน: {$cmd_hint}",
                'backup_name' => '',
                'cmd' => $cmd_hint,
                'target' => '',
            );
        }
    } elseif (@file_exists($link_path)) {
        return array(
            'ok' => false,
            'message' => "พบไฟล์ชื่อ {$data_dir} ขวางอยู่ที่โฟลเดอร์เว็บหลัก กรุณาย้ายหรือลบออกก่อน",
            'backup_name' => '',
            'cmd' => $cmd_hint,
            'target' => '',
        );
    }

    if (!function_exists('symlink') || !@symlink($external_path, $link_path)) {
        return array(
            'ok' => false,
            'message' => "ไม่สามารถสร้าง Symlink จาก PHP อัตโนมัติได้ (อาจถูกปิดฟังก์ชัน symlink หรือสิทธิ์ไม่พอ) กรุณารันใน Terminal: {$cmd_hint}",
            'backup_name' => $backup_name,
            'cmd' => $cmd_hint,
            'target' => '',
        );
    }

    if ($create_subfolders) {
        mo_years_create_data_dir($data_dir);
    }

    $actual_target = mo_years_read_symlink($link_path);
    if ($actual_target === '') {
        $actual_target = $external_path;
    }

    $msg = "Mount (Symlink) {$data_dir}/ → {$actual_target} สำเร็จ";
    if ($backup_name !== '') {
        $msg .= " (สำรองโฟลเดอร์เดิมไว้ที่ {$backup_name}/ แล้ว)";
    }
    return array(
        'ok' => true,
        'message' => $msg,
        'backup_name' => $backup_name,
        'cmd' => $cmd_hint,
        'target' => $actual_target,
    );
}

/**
 * ยกเลิกการ Mount (ลบเฉพาะ Symlink โดยไม่ลบไฟล์จริงที่ปลายทาง)
 */
function mo_years_unmount_symlink($data_dir) {
    $data_dir = trim((string)$data_dir, "/\\");
    if (!preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $data_dir)) {
        return array('ok' => false, 'message' => 'ชื่อโฟลเดอร์หลักไม่ถูกต้อง', 'was_link' => false);
    }
    $web_root = dirname(dirname(__FILE__));
    $link_path = $web_root . DIRECTORY_SEPARATOR . $data_dir;
    if (@is_link($link_path)) {
        if (mo_years_remove_symlink($link_path)) {
            return array('ok' => true, 'message' => "ยกเลิกการ Mount (ลบ Symlink {$data_dir}) เรียบร้อยแล้ว (ไฟล์ต้นทางยังอยู่ครบ)", 'was_link' => true);
        }
        return array('ok' => false, 'message' => "ไม่สามารถลบ Symlink {$data_dir} ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์", 'was_link' => true);
    }
    return array('ok' => true, 'message' => "ล้างค่า Path ภายนอกของ {$data_dir} แล้ว (ไม่ได้เป็น Symlink อยู่ก่อนแล้ว)", 'was_link' => false);
}

function mo_current_be_year() {
    $tz_prev = @date_default_timezone_get();
    if ($tz_prev !== 'Asia/Bangkok') {
        @date_default_timezone_set('Asia/Bangkok');
    }
    $be = (string)((int)date('Y') + 543);
    if ($tz_prev && $tz_prev !== 'Asia/Bangkok') {
        @date_default_timezone_set($tz_prev);
    }
    return $be;
}

function mo_is_future_year($yr, $latest_year = null) {
    $y_int = intval($yr);
    if ($y_int <= 0) return false;
    $ref = $latest_year !== null ? intval($latest_year) : (defined('MO_LATEST_YEAR') ? intval(MO_LATEST_YEAR) : 0);
    $limit = max(intval(mo_current_be_year()), $ref);
    return $y_int > $limit;
}

// โหลดการตั้งค่าปีทั้งหมด
$__mo_ycfg = mo_years_load_config();
$GLOBALS['MO_YEARS'] = $__mo_ycfg['years'];
$GLOBALS['MO_AUTO_ROLLOVER'] = isset($__mo_ycfg['auto_rollover']) ? (bool)$__mo_ycfg['auto_rollover'] : true;

$__init_latest = $__mo_ycfg['latest_year'] !== '' ? $__mo_ycfg['latest_year'] : mo_current_be_year();

// ตรวจสอบและสลับปีอัตโนมัติเมื่อถึงวันที่ 1 มกราคม ของปี พ.ศ. ใหม่ หรือหลังปิดทำการวันทำการสุดท้ายของปี (หากสร้างฐานข้อมูลรอไว้แล้ว)
$__rollover_file = dirname(__FILE__) . '/year_rollover.in.php';
if (is_file($__rollover_file)) {
    require_once $__rollover_file;
    if ($GLOBALS['MO_AUTO_ROLLOVER'] && !empty($GLOBALS['MO_YEARS'])) {
        $__now_be_i = intval(mo_current_be_year());
        $__lat_i    = intval($__init_latest);
        $__maybe_due = ($__now_be_i > $__lat_i)
            || ($__now_be_i === $__lat_i && isset($GLOBALS['MO_YEARS'][(string)($__lat_i + 1)]) && intval(date('n')) === 12 && intval(date('j')) >= 19);
        if ($__maybe_due) {
            $__rolled = mo_auto_rollover_if_due($__init_latest);
            if ($__rolled !== null && $__rolled !== '') {
                $__init_latest = $__rolled;
            }
        }
        unset($__now_be_i, $__lat_i, $__maybe_due, $__rolled);
    }
}
unset($__rollover_file);

if (!defined('MO_LATEST_YEAR')) {
    define('MO_LATEST_YEAR', $__init_latest);
}
unset($__init_latest);

if (!defined('AUTH_DB_NAME')) {
    $__auth_fallback = (!empty($GLOBALS['MO_YEARS']) && isset($GLOBALS['MO_YEARS'][MO_LATEST_YEAR]['db']))
        ? $GLOBALS['MO_YEARS'][MO_LATEST_YEAR]['db']
        : '';
    define('AUTH_DB_NAME', $__auth_fallback);
    unset($__auth_fallback);
}
unset($__mo_ycfg);

// ยกเลิกระบบสลับปีค้างใน Session: ค่าเริ่มต้นเป็นปีปัจจุบัน (MO_LATEST_YEAR) เสมอ
// และรองรับ ?yr=256X (หรือ ?switch_year=256X จากลิงก์เดิม) เฉพาะคำขอ (Scoped Per-Request) แบบไร้รอยต่อ
if (session_status() === PHP_SESSION_ACTIVE && isset($_SESSION['mo_active_year'])) {
    unset($_SESSION['mo_active_year']);
}

$__active_year = MO_LATEST_YEAR;
$__req_year = '';
if (isset($_REQUEST['yr']) && is_scalar($_REQUEST['yr'])) {
    $__req_year = trim((string)$_REQUEST['yr']);
} elseif (isset($_REQUEST['switch_year']) && is_scalar($_REQUEST['switch_year'])) {
    $__req_year = trim((string)$_REQUEST['switch_year']);
}
if ($__req_year !== '' && isset($GLOBALS['MO_YEARS'][$__req_year]) && !mo_is_future_year($__req_year)) {
    $__active_year = $__req_year;
}
unset($__req_year);

if (!defined('MO_ACTIVE_YEAR')) {
    define('MO_ACTIVE_YEAR', $__active_year);
}
if (!defined('MO_IS_READONLY_YEAR')) {
    // ยกเลิกระบบล็อกปี (Read-only): ให้พิจารณางานค้างข้ามปีและใช้งานแบบไร้รอยต่อได้ตลอด
    define('MO_IS_READONLY_YEAR', false);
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

function mo_visible_years_list() {
    $all = is_array($GLOBALS['MO_YEARS'] ?? null) ? $GLOBALS['MO_YEARS'] : array();
    $visible = array();
    foreach ($all as $yr => $ycfg) {
        if (mo_is_future_year($yr)) continue;
        $visible[$yr] = $ycfg;
    }
    return $visible;
}

/**
 * ตรวจสอบว่าปี พ.ศ. นี้เปิดให้แสดงกล่องงานค้างหน้าแรกหรือไม่ (ค่าเริ่มต้น: เปิด)
 */
function mo_year_shows_pending($yr, $years = null) {
    $y = (string)$yr;
    $list = is_array($years) ? $years : (is_array($GLOBALS['MO_YEARS'] ?? null) ? $GLOBALS['MO_YEARS'] : array());
    if (!isset($list[$y]) || !is_array($list[$y])) return false;
    if (mo_is_future_year($y)) return false;
    return array_key_exists('show_pending', $list[$y]) ? !empty($list[$y]['show_pending']) : true;
}

function mo_active_year() {
    return defined('MO_ACTIVE_YEAR') ? MO_ACTIVE_YEAR : MO_LATEST_YEAR;
}

function mo_is_readonly_year() {
    return false;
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

function mo_append_year_to_url($url, $yr, $docs_only = false) {
    $u = trim((string)$url);
    $y = trim((string)$yr);
    if ($u === '' || $y === '') return $url;
    if ($u[0] === '#' || preg_match('#^(?:https?:|//|javascript:|mailto:|tel:|data:)#i', $u)) {
        return $url;
    }
    if (preg_match('/(?:^|[?&])(?:yr|switch_year)=/i', $u)) {
        return $url;
    }
    if (preg_match('/(?:^|[?&])file=logout(?:&|#|$)/i', $u)) {
        return $url;
    }
    $hash_pos = strpos($u, '#');
    $frag = '';
    $base = $u;
    if ($hash_pos !== false) {
        $frag = substr($u, $hash_pos);
        $base = substr($u, 0, $hash_pos);
    }
    if (strpos($base, '?') === false) {
        return $url;
    }
    if (!preg_match('/^(?:\?|(?:\.\/)?(?:index|popup|popup2|export_register_excel)\.php\?)/i', $base)) {
        return $url;
    }
    if ($docs_only) {
        $is_popup_or_export = (bool)preg_match('/^(?:\.\/)?(?:popup|popup2|export_register_excel)\.php\?/i', $base);
        $is_doc_index_link = (bool)(
            preg_match('/^(?:\?|(?:\.\/)?index\.php\?)/i', $base)
            && preg_match('/(?:^|[?&])id=\d+(?:&|$)/i', $base)
        );
        if (!$is_popup_or_export && !$is_doc_index_link) {
            return $url;
        }
    }
    $sep = (substr($base, -1) === '?' || substr($base, -1) === '&') ? '' : '&';
    return $base . $sep . 'yr=' . rawurlencode($y) . $frag;
}

// แปลงลิงก์ "data/..." ไปโฟลเดอร์ DATA_DIR ของปีปัจจุบัน + แปลงไอคอนรูปภาพ myoffice/(1|2|3|4|100).png เป็น CSS Badge น้ำหนักเบา (ไม่ใช้รูปภาพ)
if (PHP_SAPI !== 'cli' && empty($GLOBALS['MO_NO_DATA_REWRITE'])) {
    ob_start(function ($buf) {
        if ($buf === '') return $buf;
        if (defined('DATA_DIR') && DATA_DIR !== '' && DATA_DIR !== 'data' && stripos($buf, 'data/') !== false) {
            $__rewritten = preg_replace(
                '#(\b(?:href|src)\s*=\s*["\'](?:\./|/)?)data/([^"\']+)#i',
                '$1' . DATA_DIR . '/$2',
                $buf
            );
            if (is_string($__rewritten)) {
                $buf = $__rewritten;
            }
        }
        // แนบ yr=... ในลิงก์เปิดดู/ส่งออกเอกสารทุกปี (รวมปีปัจจุบัน) เพื่อให้กลับมาดูย้อนหลังได้ไม่สับสนปี
        // และเมื่อเปิดดู/พิจารณางานของปีอื่น (MO_ACTIVE_YEAR != MO_LATEST_YEAR) ให้แนบ yr=... ทุกหน้าและฟอร์มอัตโนมัติ
        if (defined('MO_ACTIVE_YEAR') && MO_ACTIVE_YEAR !== '') {
            $__scoped_yr = (string)MO_ACTIVE_YEAR;
            $__scoped_yr_esc = htmlspecialchars($__scoped_yr, ENT_QUOTES, 'UTF-8');
            $__docs_only = !(defined('MO_LATEST_YEAR') && MO_ACTIVE_YEAR !== MO_LATEST_YEAR);
            $__rewritten = preg_replace_callback(
                '#\b(href|action)\s*=\s*(["\'])([^"\']+)\2#i',
                function ($m) use ($__scoped_yr, $__docs_only) {
                    $attr = $m[1];
                    $q = $m[2];
                    $val = $m[3];
                    $decoded = html_entity_decode($val, ENT_QUOTES, 'UTF-8');
                    $updated = mo_append_year_to_url($decoded, $__scoped_yr, $__docs_only);
                    if ($updated === $decoded) {
                        return $m[0];
                    }
                    return $attr . '=' . $q . htmlspecialchars($updated, ENT_QUOTES, 'UTF-8') . $q;
                },
                $buf
            );
            if (is_string($__rewritten)) {
                $buf = $__rewritten;
            }
            if (stripos($buf, 'NewWindow(') !== false) {
                $__rewritten = preg_replace_callback(
                    '#\bNewWindow\(\s*(["\'])([^"\']+)\1#i',
                    function ($m) use ($__scoped_yr, $__docs_only) {
                        $q = $m[1];
                        $updated = mo_append_year_to_url($m[2], $__scoped_yr, $__docs_only);
                        if ($updated === $m[2]) return $m[0];
                        return 'NewWindow(' . $q . $updated . $q;
                    },
                    $buf
                );
                if (is_string($__rewritten)) {
                    $buf = $__rewritten;
                }
            }
            if (!$__docs_only) {
                if (stripos($buf, 'http-equiv') !== false) {
                    $__rewritten = preg_replace_callback(
                        '#(<meta\b[^>]*\bcontent\s*=\s*(["\'])\s*\d+\s*;\s*url\s*=\s*)([^"\']+?)(\2[^>]*>)#i',
                        function ($m) use ($__scoped_yr) {
                            $decoded = html_entity_decode($m[3], ENT_QUOTES, 'UTF-8');
                            $updated = mo_append_year_to_url($decoded, $__scoped_yr);
                            if ($updated === $decoded) return $m[0];
                            return $m[1] . htmlspecialchars($updated, ENT_QUOTES, 'UTF-8') . $m[4];
                        },
                        $buf
                    );
                    if (is_string($__rewritten)) {
                        $buf = $__rewritten;
                    }
                }
                if (stripos($buf, '<form') !== false) {
                    $__rewritten = preg_replace_callback(
                        '#<form\b[^>]*>#i',
                        function ($m) use ($__scoped_yr_esc) {
                            $tag = $m[0];
                            if (stripos($tag, 'data-mo-year-picker') !== false || stripos($tag, 'switch_year') !== false) {
                                return $tag;
                            }
                            return $tag . '<input type="hidden" name="yr" value="' . $__scoped_yr_esc . '">';
                        },
                        $buf
                    );
                    if (is_string($__rewritten)) {
                        $buf = $__rewritten;
                    }
                }
            }
        }
        if (stripos($buf, 'myoffice/') !== false) {
            $badge_map = array(
                '1'   => array('label' => 'ปกติ',          'bg' => '#f1f5f9', 'fg' => '#334155', 'bd' => '#cbd5e1', 'dot' => '#64748b'),
                '2'   => array('label' => 'ด่วน',          'bg' => '#fef3c7', 'fg' => '#b45309', 'bd' => '#fcd34d', 'dot' => '#d97706'),
                '3'   => array('label' => 'ด่วนมาก',       'bg' => '#ffedd5', 'fg' => '#c2410c', 'bd' => '#fdba74', 'dot' => '#ea580c'),
                '4'   => array('label' => 'ด่วนที่สุด',     'bg' => '#fee2e2', 'fg' => '#b91c1c', 'bd' => '#fca5a5', 'dot' => '#dc2626'),
                '100' => array('label' => '📄',            'bg' => '#f1f5f9', 'fg' => '#475569', 'bd' => '#cbd5e1', 'dot' => '#64748b'),
            );
            $__rewritten = preg_replace_callback(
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
            if (is_string($__rewritten)) {
                $buf = $__rewritten;
            }
        }
        // เติม ?v=<filemtime> ให้รูปภาพหลักของระบบ (crut/krut/logohead/my1) ในหน้า legacy เพื่อให้เห็นรูปใหม่ทันทีโดยไม่ต้องล้างแคช
        if (stripos($buf, 'images/') !== false) {
            $__sys_imgs = array(
                'images/crut.png',
                'images/krut.png',
                'images/icon/logohead.png',
                'images/icon/my1.png',
            );
            $__sys_v = array();
            $__root_dir = dirname(__DIR__);
            foreach ($__sys_imgs as $__p) {
                if (stripos($buf, $__p) !== false) {
                    $__sys_v[strtolower($__p)] = (int)(@filemtime($__root_dir . '/' . $__p) ?: 1);
                }
            }
            if (!empty($__sys_v)) {
                $__rewritten = preg_replace_callback(
                    '#(\bsrc\s*=\s*["\'](?:\./|/)?)(images/(?:crut|krut|icon/logohead|icon/my1)\.png)(["\'])#i',
                    function ($m) use ($__sys_v) {
                        $k = strtolower($m[2]);
                        if (!isset($__sys_v[$k])) return $m[0];
                        return $m[1] . $m[2] . '?v=' . $__sys_v[$k] . $m[3];
                    },
                    $buf
                );
                if (is_string($__rewritten)) {
                    $buf = $__rewritten;
                }
            }
        }
        // แทรก CSRF token อัตโนมัติในทุก <form method="post"> ที่ยังไม่มี mo_csrf
        if (session_status() === PHP_SESSION_ACTIVE && function_exists('mo_csrf_token') && stripos($buf, '<form') !== false) {
            $__csrf_val = htmlspecialchars((string)mo_csrf_token(), ENT_QUOTES, 'UTF-8');
            $__csrf_inp = '<input type="hidden" name="mo_csrf" value="' . $__csrf_val . '">';
            $__rewritten = preg_replace_callback(
                '#(<form\b[^>]*\bmethod\s*=\s*(?:"post"|\'post\'|post)(?=[\s>])[^>]*>)(\s*<input\b[^>]*\bname\s*=\s*(?:"mo_csrf"|\'mo_csrf\'|mo_csrf)[^>]*>)?#i',
                function ($m) use ($__csrf_inp) {
                    if (!empty($m[2])) {
                        return $m[0];
                    }
                    return $m[1] . $__csrf_inp;
                },
                $buf
            );
            if (is_string($__rewritten)) {
                $buf = $__rewritten;
            }
        }
        if (!function_exists('mo_sig_layout_rewrite_html')) {
            $__sig_helper = dirname(__FILE__) . '/signature_layout.in.php';
            if (is_file($__sig_helper)) require_once $__sig_helper;
        }
        if (function_exists('mo_sig_layout_rewrite_html') && stripos($buf, 'laysen/') !== false) {
            $__rewritten = mo_sig_layout_rewrite_html($buf);
            if (is_string($__rewritten)) {
                $buf = $__rewritten;
            }
        }
        return $buf;
    });
}
?>
