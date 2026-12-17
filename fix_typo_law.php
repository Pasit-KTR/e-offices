<?php
/**
 * เครื่องมือแก้ไขคำผิดในฐานข้อมูลทุกปีงบประมาณ (และฐานข้อมูลหลัก Core DB)
 * แทนที่คำว่า "กฏหมาย" (ฏ ปฏัก) -> "กฎหมาย" (ฎ ชฎา)
 *
 * การใช้งาน:
 *   1. ผ่านเว็บเบราว์เซอร์: เปิด https://<domain>/fix_typo_law.php (ต้องล็อกอิน Admin + ยืนยัน Admin PIN ระดับ 2)
 *   2. ผ่าน Command Line (CLI):
 *        php fix_typo_law.php           # สแกนดูรายการที่จะแก้ไข (Dry-run ยังไม่แก้จริง)
 *        php fix_typo_law.php --apply   # แก้ไขจริงในทุกฐานข้อมูล
 *
 * หมายเหตุ: แนะนำให้สำรองฐานข้อมูลก่อนกดแก้ไข และลบไฟล์นี้ทิ้งหลังใช้งานเสร็จ
 */

define('FIX_TYPO_SEARCH',  'กฏหมาย'); // ฏ ปฏัก (U+0E0F)
define('FIX_TYPO_REPLACE', 'กฎหมาย'); // ฎ ชฎา (U+0E0E)

$is_cli = (PHP_SAPI === 'cli');

if (!$is_cli) {
    ini_set('session.cookie_httponly', 1);
    ini_set('session.cookie_samesite', 'Lax');
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        ini_set('session.cookie_secure', 1);
    }
    session_name('MO2570');
    session_start();
    $GLOBALS['MO_NO_DATA_REWRITE'] = true;
}

require_once(__DIR__ . '/mainfile.php');

@set_time_limit(300);

// ตรวจสอบสิทธิ์ผู้ดูแลระบบเมื่อรันผ่านเว็บ
if (!$is_cli) {
    if (empty($_SESSION['admin_user']) || empty($_SESSION['admin_pwd'])) {
        header('HTTP/1.1 403 Forbidden');
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>เฉพาะผู้ดูแลระบบ</title></head><body style="font-family:sans-serif;padding:40px;text-align:center;">';
        echo '<h2>สงวนสิทธิ์เฉพาะผู้ดูแลระบบ (Admin)</h2>';
        echo '<p>กรุณาเข้าสู่ระบบผู้ดูแลระบบก่อน แล้วเปิดหน้านี้อีกครั้ง</p>';
        echo '<p><a href="index.php?name=admin">ไปหน้าเข้าสู่ระบบผู้ดูแลระบบ</a></p>';
        echo '</body></html>';
        exit();
    }
    CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
    if (function_exists('mo_require_admin_pin')) {
        mo_require_admin_pin(2);
    }
}

/**
 * รวบรวมรายการฐานข้อมูลทั้งหมด (Core DB + ฐานข้อมูลรายปีทั้งหมดใน years_config.json)
 */
function fix_typo_collect_databases() {
    $targets = array();
    $seen = array();

    // 1. ฐานข้อมูลรายปีทั้งหมด
    $years = function_exists('mo_years_list') ? mo_years_list() : array();
    if (is_array($years)) {
        foreach ($years as $yr => $cfg) {
            $db_name = isset($cfg['db']) ? trim((string)$cfg['db']) : '';
            if ($db_name === '' || isset($seen[$db_name])) continue;
            $seen[$db_name] = true;
            $creds = function_exists('mo_year_creds_for_db') ? mo_year_creds_for_db($db_name) : array('db_user' => '', 'db_pass' => '');
            $targets[] = array(
                'key'      => 'year_' . $yr,
                'label'    => 'ปี พ.ศ. ' . $yr,
                'db'       => $db_name,
                'db_user'  => !empty($creds['db_user']) ? $creds['db_user'] : (defined('DB_USERNAME') ? DB_USERNAME : 'root'),
                'db_pass'  => !empty($creds['db_user']) ? $creds['db_pass'] : (defined('DB_PASSWORD') ? DB_PASSWORD : ''),
                'readonly' => !empty($cfg['readonly']),
                'is_core'  => false,
            );
        }
    }

    // 2. ฐานข้อมูลหลัก Core DB (ถ้าไม่ซ้ำกับฐานข้อมูลรายปี)
    $core_db = function_exists('mo_admin_auth_db') ? trim((string)mo_admin_auth_db()) : (defined('DB_NAME') ? trim((string)DB_NAME) : '');
    if ($core_db !== '' && !isset($seen[$core_db])) {
        $seen[$core_db] = true;
        array_unshift($targets, array(
            'key'      => 'core',
            'label'    => 'ฐานข้อมูลหลัก (Core DB)',
            'db'       => $core_db,
            'db_user'  => defined('DB_USERNAME') ? DB_USERNAME : 'root',
            'db_pass'  => defined('DB_PASSWORD') ? DB_PASSWORD : '',
            'readonly' => false,
            'is_core'  => true,
        ));
    }

    return $targets;
}

/**
 * เปิดการเชื่อมต่อ mysqli แยกต่อฐานข้อมูล
 */
function fix_typo_connect_db($target) {
    $host = defined('DB_HOST') ? DB_HOST : 'localhost';
    $mysqli = @mysqli_connect($host, $target['db_user'], $target['db_pass'], $target['db']);
    if (!$mysqli) {
        return array(null, mysqli_connect_error() ?: 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้');
    }
    @mysqli_set_charset($mysqli, 'utf8mb4');
    @mysqli_query($mysqli, "SET SESSION sql_mode=''");
    return array($mysqli, '');
}

/**
 * ดึงคอลัมน์ข้อความทั้งหมดของ BASE TABLE ในฐานข้อมูล (ข้ามคอลัมน์รหัสผ่าน/โทเค็น)
 */
function fix_typo_get_text_columns($mysqli, $db_name) {
    $sql = "SELECT c.TABLE_NAME, c.COLUMN_NAME, c.DATA_TYPE
            FROM information_schema.COLUMNS c
            INNER JOIN information_schema.TABLES t
                ON t.TABLE_SCHEMA = c.TABLE_SCHEMA AND t.TABLE_NAME = c.TABLE_NAME
            WHERE c.TABLE_SCHEMA = ?
              AND t.TABLE_TYPE = 'BASE TABLE'
              AND c.DATA_TYPE IN ('char','varchar','tinytext','text','mediumtext','longtext')
            ORDER BY c.TABLE_NAME, c.ORDINAL_POSITION";
    $stmt = @mysqli_prepare($mysqli, $sql);
    if (!$stmt) return array();
    mysqli_stmt_bind_param($stmt, 's', $db_name);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $cols = array();
    if ($res) {
        while ($row = mysqli_fetch_assoc($res)) {
            $col_lower = strtolower((string)$row['COLUMN_NAME']);
            if (preg_match('/(password|passwd|pwd|secret|token|hash)/', $col_lower)) {
                continue;
            }
            $cols[] = $row;
        }
        mysqli_free_result($res);
    }
    mysqli_stmt_close($stmt);
    return $cols;
}

/**
 * ตัดข้อความตัวอย่างรอบคำที่พบ
 */
function fix_typo_excerpt($text, $needle, $radius = 40) {
    $text = preg_replace('/\s+/u', ' ', trim((string)$text));
    if (function_exists('mb_strpos') && function_exists('mb_substr') && function_exists('mb_strlen')) {
        $pos = mb_strpos($text, $needle, 0, 'UTF-8');
        if ($pos === false) return mb_substr($text, 0, 100, 'UTF-8');
        $start = max(0, $pos - $radius);
        $len = mb_strlen($needle, 'UTF-8') + ($radius * 2);
        $prefix = $start > 0 ? '…' : '';
        $suffix = ($start + $len) < mb_strlen($text, 'UTF-8') ? '…' : '';
        return $prefix . mb_substr($text, $start, $len, 'UTF-8') . $suffix;
    }
    return substr($text, 0, 140);
}

/**
 * สแกนและ/หรือแก้ไขคำผิดใน 1 ฐานข้อมูล
 */
function fix_typo_process_db($target, $apply = false) {
    $report = array(
        'target'        => $target,
        'error'         => '',
        'tables_scanned'=> 0,
        'cols_scanned'  => 0,
        'total_rows'    => 0,
        'updated_rows'  => 0,
        'matches'       => array(),
    );

    list($mysqli, $err) = fix_typo_connect_db($target);
    if (!$mysqli) {
        $report['error'] = $err;
        return $report;
    }

    $cols = fix_typo_get_text_columns($mysqli, $target['db']);
    $seen_tables = array();
    $search = FIX_TYPO_SEARCH;
    $replace = FIX_TYPO_REPLACE;
    $like_param = '%' . $search . '%';

    foreach ($cols as $c) {
        $tbl = (string)$c['TABLE_NAME'];
        $col = (string)$c['COLUMN_NAME'];
        $seen_tables[$tbl] = true;
        $report['cols_scanned']++;

        $tbl_q = '`' . str_replace('`', '``', $tbl) . '`';
        $col_q = '`' . str_replace('`', '``', $col) . '`';

        // นับจำนวนแถวที่พบคำว่า "กฏหมาย" แบบตรงตัวอักษร (utf8mb4_bin)
        $cnt_sql = "SELECT COUNT(*) AS cnt FROM {$tbl_q} WHERE CONVERT({$col_q} USING utf8mb4) COLLATE utf8mb4_bin LIKE ?";
        $stmt = @mysqli_prepare($mysqli, $cnt_sql);
        if (!$stmt) continue;
        mysqli_stmt_bind_param($stmt, 's', $like_param);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $cnt = 0;
        if ($res && ($r = mysqli_fetch_assoc($res))) {
            $cnt = (int)$r['cnt'];
        }
        if ($res) mysqli_free_result($res);
        mysqli_stmt_close($stmt);

        if ($cnt <= 0) continue;

        // ดึงตัวอย่างข้อความไม่เกิน 3 ตัวอย่าง
        $samples = array();
        $smp_sql = "SELECT {$col_q} AS val FROM {$tbl_q} WHERE CONVERT({$col_q} USING utf8mb4) COLLATE utf8mb4_bin LIKE ? LIMIT 3";
        $s_stmt = @mysqli_prepare($mysqli, $smp_sql);
        if ($s_stmt) {
            mysqli_stmt_bind_param($s_stmt, 's', $like_param);
            mysqli_stmt_execute($s_stmt);
            $s_res = mysqli_stmt_get_result($s_stmt);
            if ($s_res) {
                while ($sr = mysqli_fetch_assoc($s_res)) {
                    $samples[] = fix_typo_excerpt($sr['val'], $search);
                }
                mysqli_free_result($s_res);
            }
            mysqli_stmt_close($s_stmt);
        }

        $affected = 0;
        $upd_err = '';
        if ($apply) {
            $upd_sql = "UPDATE {$tbl_q} SET {$col_q} = REPLACE({$col_q}, ?, ?) WHERE CONVERT({$col_q} USING utf8mb4) COLLATE utf8mb4_bin LIKE ?";
            $u_stmt = @mysqli_prepare($mysqli, $upd_sql);
            if ($u_stmt) {
                mysqli_stmt_bind_param($u_stmt, 'sss', $search, $replace, $like_param);
                if (mysqli_stmt_execute($u_stmt)) {
                    $affected = max(0, (int)mysqli_stmt_affected_rows($u_stmt));
                } else {
                    $upd_err = mysqli_stmt_error($u_stmt);
                }
                mysqli_stmt_close($u_stmt);
            } else {
                $upd_err = mysqli_error($mysqli);
            }
        }

        $report['total_rows'] += $cnt;
        $report['updated_rows'] += $affected;
        $report['matches'][] = array(
            'table'    => $tbl,
            'column'   => $col,
            'type'     => $c['DATA_TYPE'],
            'count'    => $cnt,
            'updated'  => $affected,
            'error'    => $upd_err,
            'samples'  => $samples,
        );
    }

    $report['tables_scanned'] = count($seen_tables);
    mysqli_close($mysqli);
    return $report;
}

$targets = fix_typo_collect_databases();

// ==================== โหมด CLI ====================
if ($is_cli) {
    $apply = in_array('--apply', $argv, true);
    echo "============================================================\n";
    echo "แก้ไขคำผิดในฐานข้อมูลทุกปี: \"" . FIX_TYPO_SEARCH . "\" -> \"" . FIX_TYPO_REPLACE . "\"\n";
    echo "โหมด: " . ($apply ? "APPLY (แก้ไขจริง)" : "DRY-RUN (สแกนดูอย่างเดียว — ใส่ --apply เพื่อแก้จริง)") . "\n";
    echo "============================================================\n\n";

    if (empty($targets)) {
        echo "ไม่พบฐานข้อมูลในระบบ\n";
        exit(1);
    }

    $grand_found = 0;
    $grand_updated = 0;

    foreach ($targets as $t) {
        $rep = fix_typo_process_db($t, $apply);
        $ro = $t['readonly'] ? ' [Read-only]' : '';
        echo "[{$t['label']}] DB: {$t['db']}{$ro}\n";
        if ($rep['error'] !== '') {
            echo "  ! ERROR: {$rep['error']}\n\n";
            continue;
        }
        echo "  สแกน {$rep['tables_scanned']} ตาราง ({$rep['cols_scanned']} คอลัมน์) -> พบ {$rep['total_rows']} แถว";
        if ($apply) echo " | แก้ไขแล้ว {$rep['updated_rows']} แถว";
        echo "\n";

        foreach ($rep['matches'] as $m) {
            echo "    - {$m['table']}.{$m['column']} ({$m['type']}): พบ {$m['count']} แถว";
            if ($apply) echo " -> แก้ไข {$m['updated']} แถว";
            if ($m['error'] !== '') echo " [ERROR: {$m['error']}]";
            echo "\n";
            if (!empty($m['samples'])) {
                echo "      ตัวอย่าง: " . $m['samples'][0] . "\n";
            }
        }
        echo "\n";
        $grand_found += $rep['total_rows'];
        $grand_updated += $rep['updated_rows'];
    }

    echo "------------------------------------------------------------\n";
    echo "สรุปรวมทั้งหมด: พบ {$grand_found} แถว";
    if ($apply) {
        echo " | แก้ไขสำเร็จ {$grand_updated} แถว";
    } else {
        echo " (ยังไม่แก้ไข — รัน php fix_typo_law.php --apply เพื่อแก้ไขจริง)";
    }
    echo "\n";
    exit(0);
}

// ==================== โหมด WEB ====================
$action = '';
$flash_msg = '';
$flash_type = 'info';
$reports = array();
$did_apply = false;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $tok = trim((string)($_POST['csrf_token'] ?? ''));
    if ($tok === '' || !function_exists('mo_csrf_token') || !hash_equals(mo_csrf_token(), $tok)) {
        $flash_msg = 'CSRF Token ไม่ถูกต้อง กรุณารีเฟรชหน้าแล้วลองใหม่อีกครั้ง';
        $flash_type = 'danger';
    } else {
        $action = trim((string)($_POST['action'] ?? ''));

        if ($action === 'self_delete') {
            $ok = @unlink(__FILE__);
            header('Content-Type: text/html; charset=UTF-8');
            if ($ok) {
                if (function_exists('mo_sec_audit_log')) {
                    mo_sec_audit_log('fix_typo_law_delete', (string)$_SESSION['admin_user'], 'ลบไฟล์ fix_typo_law.php ออกจากเซิร์ฟเวอร์', 'admin');
                }
                echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>ลบไฟล์เรียบร้อย</title></head><body style="font-family:sans-serif;padding:40px;text-align:center;">';
                echo '<h2 style="color:#15803d;">ลบไฟล์ fix_typo_law.php เรียบร้อยแล้ว</h2>';
                echo '<p><a href="index.php?name=admin&file=main">กลับหน้าหลักผู้ดูแลระบบ</a></p>';
                echo '</body></html>';
            } else {
                echo '<!DOCTYPE html><html lang="th"><head><meta charset="UTF-8"><title>ลบไฟล์ไม่สำเร็จ</title></head><body style="font-family:sans-serif;padding:40px;text-align:center;">';
                echo '<h2 style="color:#b91c1c;">ไม่สามารถลบไฟล์อัตโนมัติได้</h2>';
                echo '<p>กรุณาลบไฟล์ <code>fix_typo_law.php</code> ด้วยตนเองผ่าน File Manager หรือ aaPanel</p>';
                echo '</body></html>';
            }
            exit();
        }

        if ($action === 'apply') {
            $selected = isset($_POST['dbs']) && is_array($_POST['dbs']) ? $_POST['dbs'] : array();
            $selected_map = array_flip(array_map('strval', $selected));
            if (empty($selected_map)) {
                $flash_msg = 'กรุณาเลือกอย่างน้อย 1 ฐานข้อมูลที่ต้องการแก้ไข';
                $flash_type = 'warning';
            } else {
                $did_apply = true;
                $total_upd = 0;
                $db_done = array();
                foreach ($targets as $t) {
                    if (!isset($selected_map[$t['db']])) continue;
                    $rep = fix_typo_process_db($t, true);
                    $reports[] = $rep;
                    $total_upd += $rep['updated_rows'];
                    if ($rep['error'] === '' && $rep['updated_rows'] > 0) {
                        $db_done[] = $t['db'] . '(' . $rep['updated_rows'] . ')';
                    }
                }
                $summary_txt = 'แก้ไขคำว่า "' . FIX_TYPO_SEARCH . '" -> "' . FIX_TYPO_REPLACE . '" รวม ' . $total_upd . ' แถว [' . implode(', ', $db_done) . ']';
                if (function_exists('mo_sec_audit_log')) {
                    mo_sec_audit_log('fix_typo_law_apply', (string)$_SESSION['admin_user'], $summary_txt, 'admin');
                }
                $flash_msg = 'ดำเนินการแก้ไขเรียบร้อยแล้ว รวมทั้งหมด ' . number_format($total_upd) . ' แถว';
                $flash_type = 'success';
            }
        }
    }
}

// ถ้ายังไม่ได้รัน apply ให้สแกน (Dry-run) แสดงผลทันที
if (!$did_apply) {
    foreach ($targets as $t) {
        $reports[] = fix_typo_process_db($t, false);
    }
}

$grand_found = 0;
$grand_updated = 0;
foreach ($reports as $rep) {
    $grand_found += $rep['total_rows'];
    $grand_updated += $rep['updated_rows'];
}

function fix_typo_h($s) {
    return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8');
}

function fix_typo_highlight($excerpt, $search, $replace, $is_after = false) {
    $escaped = fix_typo_h($excerpt);
    $s_esc = fix_typo_h($search);
    $r_esc = fix_typo_h($replace);
    if ($is_after) {
        return str_replace($s_esc, '<mark class="mk-after">' . $r_esc . '</mark>', $escaped);
    }
    return str_replace($s_esc, '<mark class="mk-before">' . $s_esc . '</mark>', $escaped);
}

$csrf = function_exists('mo_csrf_token') ? mo_csrf_token() : '';
?>
<!DOCTYPE html>
<html lang="th">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>แก้ไขคำผิดในฐานข้อมูลทุกปี (กฏหมาย → กฎหมาย)</title>
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0; padding: 24px 16px;
    font-family: system-ui, -apple-system, 'Sarabun', 'Segoe UI', Tahoma, sans-serif;
    background: #f1f5f9; color: #1e293b; line-height: 1.55;
  }
  .wrap { max-width: 1080px; margin: 0 auto; }
  .card {
    background: #fff; border: 1px solid #e2e8f0; border-radius: 12px;
    padding: 20px 24px; margin-bottom: 18px;
    box-shadow: 0 1px 3px rgba(15,23,42,.06);
  }
  .head { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
  h1 { margin: 0; font-size: 20px; color: #0f172a; }
  .sub { margin: 4px 0 0; color: #475569; font-size: 14px; }
  .pill {
    display: inline-block; padding: 2px 10px; border-radius: 999px;
    font-size: 12px; font-weight: 600; vertical-align: middle;
  }
  .pill-bad { background: #fee2e2; color: #b91c1c; border: 1px solid #fca5a5; }
  .pill-ok  { background: #dcfce7; color: #15803d; border: 1px solid #86efac; }
  .pill-ro  { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
  .pill-neu { background: #f1f5f9; color: #475569; border: 1px solid #cbd5e1; }
  .alert {
    padding: 12px 16px; border-radius: 8px; margin-bottom: 16px; font-size: 14px; font-weight: 500;
  }
  .alert-success { background: #dcfce7; color: #166534; border: 1px solid #86efac; }
  .alert-danger  { background: #fee2e2; color: #991b1b; border: 1px solid #fca5a5; }
  .alert-warning { background: #fef3c7; color: #92400e; border: 1px solid #fcd34d; }
  .alert-info    { background: #e0f2fe; color: #075985; border: 1px solid #7dd3fc; }
  .stats { display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 12px; margin: 16px 0; }
  .stat { background: #f8fafc; border: 1px solid #e2e8f0; border-radius: 10px; padding: 12px 16px; }
  .stat .k { font-size: 12px; color: #64748b; }
  .stat .v { font-size: 22px; font-weight: 700; color: #0f172a; margin-top: 2px; }
  .btn {
    display: inline-flex; align-items: center; gap: 6px;
    padding: 9px 16px; border-radius: 8px; border: 1px solid transparent;
    font-size: 14px; font-weight: 600; cursor: pointer; text-decoration: none;
  }
  .btn-primary { background: #0b5cad; color: #fff; }
  .btn-primary:hover { background: #094a8c; }
  .btn-danger  { background: #dc2626; color: #fff; }
  .btn-danger:hover  { background: #b91c1c; }
  .btn-outline { background: #fff; color: #334155; border-color: #cbd5e1; }
  .btn-outline:hover { background: #f8fafc; }
  .btn:disabled { opacity: .5; cursor: not-allowed; }
  .db-box { border: 1px solid #e2e8f0; border-radius: 10px; margin-bottom: 14px; overflow: hidden; }
  .db-hdr {
    background: #f8fafc; padding: 12px 16px; border-bottom: 1px solid #e2e8f0;
    display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 8px;
  }
  .db-hdr label { display: flex; align-items: center; gap: 8px; font-weight: 600; cursor: pointer; }
  table { width: 100%; border-collapse: collapse; font-size: 13.5px; }
  th, td { padding: 9px 12px; border-bottom: 1px solid #f1f5f9; text-align: left; vertical-align: top; }
  th { background: #fcfcfd; color: #475569; font-weight: 600; font-size: 12.5px; }
  tr:last-child td { border-bottom: 0; }
  .sample { font-size: 12.5px; color: #334155; margin-top: 4px; background: #f8fafc; padding: 5px 8px; border-radius: 6px; }
  mark.mk-before { background: #fecaca; color: #991b1b; padding: 0 3px; border-radius: 3px; font-weight: 700; }
  mark.mk-after  { background: #bbf7d0; color: #166534; padding: 0 3px; border-radius: 3px; font-weight: 700; }
  .actions { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 10px; margin-top: 16px; }
  code { background: #f1f5f9; padding: 1px 5px; border-radius: 4px; font-size: 12.5px; }
</style>
</head>
<body>
<div class="wrap">
  <div class="card">
    <div class="head">
      <div>
        <h1>เครื่องมือแก้ไขคำผิดในฐานข้อมูลทุกปี</h1>
        <p class="sub">
          ค้นหาและแทนที่ <span class="pill pill-bad"><?php echo fix_typo_h(FIX_TYPO_SEARCH); ?></span>
          (ฏ ปฏัก) &rarr; <span class="pill pill-ok"><?php echo fix_typo_h(FIX_TYPO_REPLACE); ?></span>
          (ฎ ชฎา) ในทุกตารางและทุกคอลัมน์ข้อความ
        </p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <a class="btn btn-outline" href="fix_typo_law.php">สแกนใหม่อีกครั้ง</a>
        <a class="btn btn-outline" href="index.php?name=admin&file=main">กลับหน้าผู้ดูแลระบบ</a>
      </div>
    </div>

    <?php if ($flash_msg !== ''): ?>
      <div class="alert alert-<?php echo fix_typo_h($flash_type); ?>" style="margin-top:16px;">
        <?php echo fix_typo_h($flash_msg); ?>
      </div>
    <?php endif; ?>

    <div class="stats">
      <div class="stat">
        <div class="k">จำนวนฐานข้อมูลทั้งหมด</div>
        <div class="v"><?php echo count($reports); ?> ฐาน</div>
      </div>
      <div class="stat">
        <div class="k"><?php echo $did_apply ? 'จำนวนแถวที่พบก่อนแก้' : 'จำนวนแถวที่พบคำผิด'; ?></div>
        <div class="v" style="color:<?php echo $grand_found > 0 ? '#b91c1c' : '#15803d'; ?>;">
          <?php echo number_format($grand_found); ?> แถว
        </div>
      </div>
      <?php if ($did_apply): ?>
      <div class="stat">
        <div class="k">แก้ไขสำเร็จแล้ว</div>
        <div class="v" style="color:#15803d;"><?php echo number_format($grand_updated); ?> แถว</div>
      </div>
      <?php endif; ?>
    </div>

    <?php if (!$did_apply && $grand_found > 0): ?>
      <div class="alert alert-warning">
        คำแนะนำ: กรุณาสำรองฐานข้อมูลก่อนกดยืนยันการแก้ไข และเมื่อแก้ไขเสร็จเรียบร้อยแล้วควรกดปุ่ม "ลบไฟล์สคริปต์นี้ออกจากเซิร์ฟเวอร์" ด้านล่างเพื่อความปลอดภัย
      </div>
    <?php elseif (!$did_apply && $grand_found === 0): ?>
      <div class="alert alert-success">
        ไม่พบคำว่า "<?php echo fix_typo_h(FIX_TYPO_SEARCH); ?>" ในฐานข้อมูลใดๆ ของระบบแล้ว
      </div>
    <?php endif; ?>
  </div>

  <form method="post" onsubmit="return confirm('ยืนยันแก้ไขคำว่า \"กฏหมาย\" เป็น \"กฎหมาย\" ในฐานข้อมูลที่เลือกทั้งหมดใช่หรือไม่?');">
    <input type="hidden" name="csrf_token" value="<?php echo fix_typo_h($csrf); ?>">
    <input type="hidden" name="action" value="apply">

    <?php foreach ($reports as $rep):
      $t = $rep['target'];
      $has_match = ($rep['total_rows'] > 0);
    ?>
    <div class="db-box">
      <div class="db-hdr">
        <label>
          <?php if (!$did_apply): ?>
            <input type="checkbox" name="dbs[]" value="<?php echo fix_typo_h($t['db']); ?>" <?php echo ($has_match && $rep['error'] === '') ? 'checked' : ''; ?> <?php echo (!$has_match || $rep['error'] !== '') ? 'disabled' : ''; ?>>
          <?php endif; ?>
          <span><?php echo fix_typo_h($t['label']); ?></span>
          <code><?php echo fix_typo_h($t['db']); ?></code>
          <?php if ($t['readonly']): ?>
            <span class="pill pill-ro">ปีเก่า (Read-only)</span>
          <?php endif; ?>
        </label>
        <div>
          <?php if ($rep['error'] !== ''): ?>
            <span class="pill pill-bad">เชื่อมต่อไม่สำเร็จ</span>
          <?php elseif ($did_apply): ?>
            <span class="pill pill-ok">แก้ไขแล้ว <?php echo number_format($rep['updated_rows']); ?> แถว</span>
          <?php elseif ($has_match): ?>
            <span class="pill pill-bad">พบ <?php echo number_format($rep['total_rows']); ?> แถว (<?php echo count($rep['matches']); ?> คอลัมน์)</span>
          <?php else: ?>
            <span class="pill pill-neu">ไม่พบคำผิด (สแกน <?php echo (int)$rep['tables_scanned']; ?> ตาราง)</span>
          <?php endif; ?>
        </div>
      </div>

      <?php if ($rep['error'] !== ''): ?>
        <div style="padding:12px 16px;color:#b91c1c;font-size:13.5px;">
          ข้อผิดพลาด: <?php echo fix_typo_h($rep['error']); ?>
        </div>
      <?php elseif (!empty($rep['matches'])): ?>
        <table>
          <thead>
            <tr>
              <th style="width:24%;">ตาราง / คอลัมน์</th>
              <th style="width:12%;">จำนวนแถว</th>
              <th>ตัวอย่างข้อความ (ก่อน &rarr; หลัง)</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rep['matches'] as $m): ?>
            <tr>
              <td>
                <strong><?php echo fix_typo_h($m['table']); ?></strong><br>
                <code><?php echo fix_typo_h($m['column']); ?></code>
                <span style="color:#64748b;font-size:12px;">(<?php echo fix_typo_h($m['type']); ?>)</span>
              </td>
              <td>
                <?php if ($did_apply): ?>
                  <strong style="color:#15803d;"><?php echo number_format($m['updated']); ?></strong> / <?php echo number_format($m['count']); ?>
                <?php else: ?>
                  <strong style="color:#b91c1c;"><?php echo number_format($m['count']); ?></strong>
                <?php endif; ?>
                <?php if ($m['error'] !== ''): ?>
                  <div style="color:#b91c1c;font-size:12px;">Error: <?php echo fix_typo_h($m['error']); ?></div>
                <?php endif; ?>
              </td>
              <td>
                <?php foreach ($m['samples'] as $smp): ?>
                  <div class="sample">
                    <div>ก่อน: <?php echo fix_typo_highlight($smp, FIX_TYPO_SEARCH, FIX_TYPO_REPLACE, false); ?></div>
                    <div>หลัง: <?php echo fix_typo_highlight($smp, FIX_TYPO_SEARCH, FIX_TYPO_REPLACE, true); ?></div>
                  </div>
                <?php endforeach; ?>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      <?php endif; ?>
    </div>
    <?php endforeach; ?>

    <?php if (!$did_apply && $grand_found > 0): ?>
    <div class="card">
      <div class="actions">
        <div style="font-size:13.5px;color:#475569;">
          ติ๊กเลือกฐานข้อมูลด้านบน (ค่าเริ่มต้นเลือกทุกฐานที่พบคำผิด) แล้วกดปุ่มยืนยัน
        </div>
        <button type="submit" class="btn btn-primary">ยืนยันแก้ไขคำผิดทั้งหมด (กฏหมาย &rarr; กฎหมาย)</button>
      </div>
    </div>
    <?php endif; ?>
  </form>

  <div class="card">
    <div class="actions" style="margin-top:0;">
      <div style="font-size:13.5px;color:#475569;">
        <strong>ความปลอดภัย:</strong> หลังใช้งานเสร็จแล้ว ควรลบไฟล์ <code>fix_typo_law.php</code> ออกจากเซิร์ฟเวอร์
      </div>
      <form method="post" onsubmit="return confirm('ยืนยันลบไฟล์ fix_typo_law.php ออกจากเซิร์ฟเวอร์?');">
        <input type="hidden" name="csrf_token" value="<?php echo fix_typo_h($csrf); ?>">
        <input type="hidden" name="action" value="self_delete">
        <button type="submit" class="btn btn-danger">ลบไฟล์สคริปต์นี้ออกจากเซิร์ฟเวอร์</button>
      </form>
    </div>
  </div>
</div>
</body>
</html>
