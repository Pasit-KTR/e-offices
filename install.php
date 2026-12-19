<?php
/**
 * E-Offices WordPress-style Web Installer (Ultra-Minimal Core DB)
 * สร้างฐานข้อมูลระบบหลัก (Admin + Telegram) ลงทะเบียนผู้ดูแลคนแรก และตั้งค่า PIN ทั้ง 2 ระดับอัตโนมัติ
 */
date_default_timezone_set('Asia/Bangkok');
error_reporting(E_ALL & ~E_NOTICE & ~E_WARNING & ~E_DEPRECATED);
require_once __DIR__ . '/includes/session.in.php';
mo_session_start();

define('INSTALL_ROOT', __DIR__);
define('LOCK_FILE', INSTALL_ROOT . '/includes/installed.lock');
define('LOCAL_CFG_FILE', INSTALL_ROOT . '/includes/config.local.php');
define('ADMIN_PIN_FILE', INSTALL_ROOT . '/includes/admin_pin.in.php');
define('YEARS_CFG_FILE', INSTALL_ROOT . '/includes/years_config.json');
define('SCHEMA_SQL_FILE', INSTALL_ROOT . '/install/schema.sql');
define('SEED_SQL_FILE', INSTALL_ROOT . '/install/seed_essential.sql');

$app_version = is_file(INSTALL_ROOT . '/VERSION') ? trim((string)@file_get_contents(INSTALL_ROOT . '/VERSION')) : '1.0';
$is_installed = is_file(LOCK_FILE) && is_file(LOCAL_CFG_FILE);

function inst_h($str) {
    return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
}

function inst_csrf_token() {
    if (empty($_SESSION['inst_csrf'])) {
        $_SESSION['inst_csrf'] = bin2hex(random_bytes(24));
    }
    return $_SESSION['inst_csrf'];
}

function inst_verify_csrf() {
    $t = isset($_POST['csrf_token']) ? (string)$_POST['csrf_token'] : '';
    return $t !== '' && !empty($_SESSION['inst_csrf']) && hash_equals($_SESSION['inst_csrf'], $t);
}

function inst_connect_db($host, $port, $user, $pass, $db_name) {
    mysqli_report(MYSQLI_REPORT_OFF);
    $port_int = (int)$port > 0 ? (int)$port : 3306;
    $conn = @new mysqli($host, $user, $pass, $db_name, $port_int);
    if ($conn->connect_errno) {
        return array('ok' => false, 'error' => $conn->connect_error, 'errno' => $conn->connect_errno);
    }
    $conn->set_charset('utf8mb4');
    return array('ok' => true, 'conn' => $conn);
}

function inst_run_sql_file($conn, $file_path) {
    if (!is_file($file_path)) {
        return array('ok' => false, 'error' => 'ไม่พบไฟล์ SQL: ' . basename($file_path));
    }
    $sql = @file_get_contents($file_path);
    if ($sql === false) {
        return array('ok' => false, 'error' => 'ไม่สามารถอ่านไฟล์ SQL: ' . basename($file_path));
    }
    $sql = preg_replace('/^\xEF\xBB\xBF/', '', $sql);
    $sql = "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n" . $sql . "\nSET FOREIGN_KEY_CHECKS=1;\n";

    if (!$conn->multi_query($sql)) {
        return array('ok' => false, 'error' => 'SQL Error (' . basename($file_path) . '): ' . $conn->error);
    }
    do {
        if ($res = $conn->store_result()) {
            $res->free();
        }
        if ($conn->errno) {
            return array('ok' => false, 'error' => 'SQL Error (' . basename($file_path) . '): ' . $conn->error);
        }
    } while ($conn->more_results() && $conn->next_result());

    if ($conn->errno) {
        return array('ok' => false, 'error' => 'SQL Error (' . basename($file_path) . '): ' . $conn->error);
    }
    return array('ok' => true);
}

function inst_check_requirements() {
    $php_ok = version_compare(PHP_VERSION, '7.4.0', '>=');
    $exts_req = array(
        'mysqli'   => extension_loaded('mysqli'),
        'json'     => extension_loaded('json'),
        'mbstring' => extension_loaded('mbstring'),
    );
    $exts_opt = array(
        'gd (สำหรับ Captcha/ย่อรูป)' => extension_loaded('gd'),
        'fileinfo'                   => extension_loaded('fileinfo'),
    );
    $paths = array(
        'includes/'                  => is_writable(INSTALL_ROOT . '/includes'),
        'audit_log/'                 => is_dir(INSTALL_ROOT . '/audit_log') ? is_writable(INSTALL_ROOT . '/audit_log') : is_writable(INSTALL_ROOT),
        'backups/'                   => is_dir(INSTALL_ROOT . '/backups') ? is_writable(INSTALL_ROOT . '/backups') : is_writable(INSTALL_ROOT),
        'install/schema.sql'         => is_file(SCHEMA_SQL_FILE),
        'install/seed_essential.sql' => is_file(SEED_SQL_FILE),
    );
    $all_ok = $php_ok && !in_array(false, $exts_req, true) && !in_array(false, $paths, true);
    return array('all_ok' => $all_ok, 'php_ok' => $php_ok, 'exts' => $exts_req, 'exts_opt' => $exts_opt, 'paths' => $paths);
}

// AJAX: ทดสอบการเชื่อมต่อฐานข้อมูล
if (isset($_POST['action']) && $_POST['action'] === 'test_db') {
    header('Content-Type: application/json; charset=utf-8');
    if ($is_installed) {
        echo json_encode(array('ok' => false, 'message' => 'ระบบถูกติดตั้งเรียบร้อยแล้ว'));
        exit();
    }
    if (!inst_verify_csrf()) {
        echo json_encode(array('ok' => false, 'message' => 'Session หมดอายุ กรุณารีเฟรชหน้าเว็บ'));
        exit();
    }
    $host = trim((string)($_POST['db_host'] ?? 'localhost'));
    $port = trim((string)($_POST['db_port'] ?? '3306'));
    $user = trim((string)($_POST['db_user'] ?? ''));
    $pass = (string)($_POST['db_pass'] ?? '');
    $name = trim((string)($_POST['db_name'] ?? ''));

    if ($host === '' || $user === '' || $name === '') {
        echo json_encode(array('ok' => false, 'message' => 'กรุณากรอก Host, ชื่อฐานข้อมูล และชื่อผู้ใช้ฐานข้อมูลให้ครบ'));
        exit();
    }
    $res = inst_connect_db($host, $port, $user, $pass, $name);
    if (!$res['ok']) {
        echo json_encode(array('ok' => false, 'message' => 'เชื่อมต่อไม่ได้: ' . $res['error']));
        exit();
    }
    $conn = $res['conn'];
    $tbl_count = 0;
    if ($q = $conn->query("SHOW TABLES")) {
        $tbl_count = (int)$q->num_rows;
        $q->free();
    }
    $ver = $conn->server_info;
    $conn->close();

    $msg = "เชื่อมต่อสำเร็จ! (MySQL/MariaDB {$ver})";
    if ($tbl_count > 0) {
        $msg .= " — พบตารางเดิม {$tbl_count} ตาราง (ระบบจะสร้างเฉพาะตารางที่ยังไม่มี)";
    } else {
        $msg .= " — ฐานข้อมูลว่าง พร้อมติดตั้ง";
    }
    echo json_encode(array('ok' => true, 'message' => $msg, 'tables' => $tbl_count));
    exit();
}

// โหมดติดตั้งแล้ว -> ล็อกหน้าติดตั้งทันที
if ($is_installed && (!isset($_GET['done']) || empty($_SESSION['inst_done_summary']))) {
    $lock_info = @json_decode((string)@file_get_contents(LOCK_FILE), true);
    ?>
    <!doctype html>
    <html lang="th">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>ติดตั้งระบบเรียบร้อยแล้ว — E-Offices</title>
        <style>
            body{margin:0;font-family:'Sarabun','Segoe UI',sans-serif;background:#f1f5f9;color:#1e293b;display:flex;align-items:center;justify-content:center;min-height:100vh;padding:20px}
            .card{background:#fff;max-width:520px;width:100%;border-radius:16px;box-shadow:0 10px 30px rgba(15,23,42,.08);padding:32px;text-align:center}
            .badge{display:inline-block;background:#dcfce7;color:#166534;padding:6px 14px;border-radius:999px;font-weight:700;font-size:14px;margin-bottom:14px}
            h1{margin:0 0 10px;font-size:22px}
            p{color:#475569;line-height:1.6;font-size:15px}
            .btn{display:inline-block;margin:8px 6px 0;padding:10px 20px;border-radius:10px;text-decoration:none;font-weight:600;font-size:15px}
            .btn-primary{background:#0b5cad;color:#fff}
            .btn-outline{border:1px solid #cbd5e1;color:#334155}
            code{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:13px}
        </style>
    </head>
    <body>
        <div class="card">
            <div class="badge">✅ ระบบติดตั้งเรียบร้อยแล้ว</div>
            <h1>E-Offices v<?= inst_h($app_version) ?> พร้อมใช้งาน</h1>
            <p>ตัวติดตั้งถูกล็อกอัตโนมัติเพื่อความปลอดภัย<?php if (!empty($lock_info['installed_at'])): ?><br>ติดตั้งเมื่อ: <?= inst_h($lock_info['installed_at']) ?><?php endif; ?></p>
            <p style="font-size:13px;color:#64748b">หากต้องการติดตั้งใหม่ทั้งหมด กรุณาลบไฟล์ <code>includes/installed.lock</code> บนเซิร์ฟเวอร์ก่อน</p>
            <div>
                <a class="btn btn-primary" href="index.php">เข้าสู่หน้าแรก</a>
                <a class="btn btn-outline" href="index.php?name=admin">เข้าสู่ระบบผู้ดูแล</a>
            </div>
        </div>
    </body>
    </html>
    <?php
    exit();
}

$reqs = inst_check_requirements();
$errors = array();
$step = isset($_GET['done']) && !empty($_SESSION['inst_done_summary']) ? 'done' : 'form';

$form = array(
    'db_host'        => 'localhost',
    'db_port'        => '3306',
    'db_name'        => '',
    'db_user'        => '',
    'db_pass'        => '',
    'web_title'      => 'สำนักงานเขตพื้นที่การศึกษา...',
    'web_area'       => 'สพม.',
    'web_address'    => 'ศธ 04xxx/',
    'web_address2'   => 'ศธ 04xxx.',
    'web_email'      => '',
    'web_d_director' => 'รองผู้อำนวยการสำนักงานเขตพื้นที่การศึกษา',
    'web_r_director' => 'รักษาราชการแทน<br>ผู้อำนวยการ',
    'web_p_director' => 'ปฏิบัติราชการแทน<br>ผู้อำนวยการ',
    'use_captcha'    => '0',
    'admin_user'     => 'admin',
    'admin_pass'     => '',
    'admin_pass2'    => '',
    'admin_name'     => 'ผู้ดูแลระบบ',
    'admin_email'    => '',
    'admin_pin1'     => '',
    'admin_pin1_c'   => '',
    'admin_pin2'     => '',
    'admin_pin2_c'   => '',
);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_POST['action'] ?? '') === 'install') {
    foreach ($form as $k => $v) {
        if (isset($_POST[$k])) {
            $form[$k] = is_string($_POST[$k]) ? trim($_POST[$k]) : $v;
        }
    }
    $form['db_pass']     = (string)($_POST['db_pass'] ?? '');
    $form['admin_pass']  = (string)($_POST['admin_pass'] ?? '');
    $form['admin_pass2'] = (string)($_POST['admin_pass2'] ?? '');
    $form['use_captcha'] = !empty($_POST['use_captcha']) ? '1' : '0';

    if (!inst_verify_csrf()) {
        $errors[] = 'โทเคนความปลอดภัยไม่ถูกต้อง กรุณาลองใหม่อีกครั้ง';
    }
    if (!$reqs['all_ok']) {
        $errors[] = 'ความพร้อมของเซิร์ฟเวอร์ยังไม่ครบตามเงื่อนไข กรุณาตรวจสอบรายการด้านบน';
    }
    if ($form['db_host'] === '' || $form['db_name'] === '' || $form['db_user'] === '') {
        $errors[] = 'กรุณากรอกข้อมูลการเชื่อมต่อฐานข้อมูล (Host, ชื่อฐานข้อมูล, ชื่อผู้ใช้) ให้ครบถ้วน';
    }
    if ($form['web_title'] === '') {
        $errors[] = 'กรุณากรอกชื่อหน่วยงาน';
    }
    if (!preg_match('/^[a-zA-Z0-9._-]{3,50}$/', $form['admin_user'])) {
        $errors[] = 'ชื่อผู้ใช้ผู้ดูแลระบบ (Admin Username) ต้องเป็นภาษาอังกฤษ/ตัวเลข 3–50 ตัวอักษร';
    }
    if (strlen($form['admin_pass']) < 6) {
        $errors[] = 'รหัสผ่านผู้ดูแลระบบต้องมีอย่างน้อย 6 ตัวอักษร';
    } elseif ($form['admin_pass'] !== $form['admin_pass2']) {
        $errors[] = 'รหัสผ่านและยืนยันรหัสผ่านไม่ตรงกัน';
    }
    if ($form['admin_name'] === '') {
        $errors[] = 'กรุณากรอกชื่อ-นามสกุลผู้ดูแลระบบ';
    }
    if (!preg_match('/^[0-9]{4,12}$/', $form['admin_pin1'])) {
        $errors[] = 'รหัส PIN ระดับ 1 (ผู้ดูแลระบบทั่วไป) ต้องเป็นตัวเลข 4–12 หลัก';
    } elseif ($form['admin_pin1'] !== $form['admin_pin1_c']) {
        $errors[] = 'รหัส PIN ระดับ 1 และยืนยันรหัส PIN ไม่ตรงกัน';
    }
    if (!preg_match('/^[0-9]{4,12}$/', $form['admin_pin2'])) {
        $errors[] = 'รหัส PIN ระดับ 2 (ระดับสูง / จัดการฐานข้อมูล) ต้องเป็นตัวเลข 4–12 หลัก';
    } elseif ($form['admin_pin2'] !== $form['admin_pin2_c']) {
        $errors[] = 'รหัส PIN ระดับ 2 และยืนยันรหัส PIN ไม่ตรงกัน';
    }
    if ($form['admin_pin1'] !== '' && $form['admin_pin1'] === $form['admin_pin2']) {
        $errors[] = 'รหัส PIN ระดับ 1 และระดับ 2 ต้องไม่ซ้ำกัน เพื่อความปลอดภัย';
    }

    if (empty($errors)) {
        $conn_res = inst_connect_db($form['db_host'], $form['db_port'], $form['db_user'], $form['db_pass'], $form['db_name']);
        if (!$conn_res['ok']) {
            $errors[] = 'ไม่สามารถเชื่อมต่อฐานข้อมูลได้: ' . $conn_res['error'];
        } else {
            $conn = $conn_res['conn'];

            // 1. สร้างเฉพาะ 9 ตารางหลักของระบบ (Admin + Auth + Telegram เท่านั้น)
            $r1 = inst_run_sql_file($conn, SCHEMA_SQL_FILE);
            if (!$r1['ok']) {
                $errors[] = $r1['error'];
            }

            // 2. นำเข้าข้อมูลกลุ่มสิทธิ์ผู้ดูแลและเมทริกซ์สิทธิ์ (web_groups + web_role_permissions)
            if (empty($errors)) {
                $r2 = inst_run_sql_file($conn, SEED_SQL_FILE);
                if (!$r2['ok']) {
                    $errors[] = $r2['error'];
                }
            }

            // 3. สร้าง/อัปเดตบัญชีผู้ดูแลระบบคนแรก (ระดับ 1 = Super Admin)
            if (empty($errors)) {
                $hash = password_hash($form['admin_pass'], PASSWORD_DEFAULT);
                $chk = $conn->prepare("SELECT `id` FROM `web_admin` WHERE `username` = ? LIMIT 1");
                $existing_id = 0;
                if ($chk) {
                    $chk->bind_param('s', $form['admin_user']);
                    if ($chk->execute() && ($res_chk = $chk->get_result()) && ($row_chk = $res_chk->fetch_assoc())) {
                        $existing_id = (int)$row_chk['id'];
                    }
                    $chk->close();
                }
                if ($existing_id > 0) {
                    $stmt = $conn->prepare("UPDATE `web_admin` SET `password` = ?, `name` = ?, `email` = ?, `level` = 1, `status` = 0 WHERE `id` = ?");
                    if ($stmt) {
                        $stmt->bind_param('sssi', $hash, $form['admin_name'], $form['admin_email'], $existing_id);
                        if (!$stmt->execute()) {
                            $errors[] = 'ไม่สามารถอัปเดตบัญชีผู้ดูแลระบบได้: ' . $stmt->error;
                        }
                        $stmt->close();
                    }
                } else {
                    $stmt = $conn->prepare("INSERT INTO `web_admin` (`username`, `password`, `name`, `email`, `level`, `status`, `picture`) VALUES (?, ?, ?, ?, 1, 0, '')");
                    if ($stmt) {
                        $stmt->bind_param('ssss', $form['admin_user'], $hash, $form['admin_name'], $form['admin_email']);
                        if (!$stmt->execute()) {
                            $errors[] = 'ไม่สามารถสร้างบัญชีผู้ดูแลระบบได้: ' . $stmt->error;
                        }
                        $stmt->close();
                    } else {
                        $errors[] = 'ไม่สามารถเตรียมคำสั่งสร้างผู้ดูแลระบบได้: ' . $conn->error;
                    }
                }
            }

            $conn->close();

            // 4. เขียนไฟล์ includes/config.local.php (กำหนด AUTH_DB_NAME เป็นฐานข้อมูลระบบหลัก)
            if (empty($errors)) {
                $db_host_final = $form['db_host'];
                if ($form['db_port'] !== '' && $form['db_port'] !== '3306' && strpos($db_host_final, ':') === false) {
                    $db_host_final .= ':' . (int)$form['db_port'];
                }
                $web_area = $form['web_area'] !== '' ? $form['web_area'] : $form['web_title'];
                $cfg_php = "<?php\n"
                    . "// ไฟล์นี้ถูกสร้างอัตโนมัติโดย install.php เมื่อ " . date('Y-m-d H:i:s') . "\n"
                    . "if (preg_match('/config\\.local\\.php/i', \$_SERVER['PHP_SELF'] ?? '')) { header('Location: ../index.php'); exit(); }\n\n"
                    . "// การเชื่อมต่อฐานข้อมูลระบบหลัก (Admin + Auth + Telegram)\n"
                    . "define('DB_HOST', " . var_export($db_host_final, true) . ");\n"
                    . "define('DB_USERNAME', " . var_export($form['db_user'], true) . ");\n"
                    . "define('DB_PASSWORD', " . var_export($form['db_pass'], true) . ");\n"
                    . "define('AUTH_DB_NAME', " . var_export($form['db_name'], true) . ");\n\n"
                    . "// ข้อมูลหน่วยงาน\n"
                    . "define('WEB_TITLE', " . var_export($form['web_title'], true) . ");\n"
                    . "define('WEB_FOOTER1', " . var_export($form['web_title'], true) . ");\n"
                    . "define('WEB_FOOTER2', " . var_export($form['web_email'], true) . ");\n"
                    . "define('WEB_EMAIL', " . var_export($form['web_email'], true) . ");\n"
                    . "define('WEB_AREA', " . var_export($web_area, true) . ");\n"
                    . "define('WEB_ADDRESS', " . var_export($form['web_address'], true) . ");\n"
                    . "define('WEB_ADDRESS2', " . var_export($form['web_address2'], true) . ");\n"
                    . "define('WEB_D_DIRECTOR', " . var_export($form['web_d_director'], true) . ");\n"
                    . "define('WEB_R_DIRECTOR', " . var_export($form['web_r_director'], true) . ");\n"
                    . "define('WEB_P_DIRECTOR', " . var_export($form['web_p_director'], true) . ");\n";

                if (@file_put_contents(LOCAL_CFG_FILE, $cfg_php, LOCK_EX) === false) {
                    $errors[] = 'ไม่สามารถเขียนไฟล์ includes/config.local.php ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์ includes/';
                }
            }

            // 5. เขียนไฟล์ includes/admin_pin.in.php (เก็บเฉพาะ bcrypt hash ของ PIN ทั้ง 2 ระดับ)
            if (empty($errors)) {
                $pin1_hash = password_hash($form['admin_pin1'], PASSWORD_BCRYPT);
                $pin2_hash = password_hash($form['admin_pin2'], PASSWORD_BCRYPT);
                $pin_php = "<?php\n"
                    . "// สร้างโดย install.php เมื่อ " . date('Y-m-d H:i') . " — เก็บเฉพาะ hash ห้ามใส่ PIN จริงในไฟล์นี้\n"
                    . "define('ADMIN_PIN_HASH', " . var_export($pin1_hash, true) . ");\n"
                    . "define('ADMIN_PIN_HASH_DB', " . var_export($pin2_hash, true) . ");\n";
                if (@file_put_contents(ADMIN_PIN_FILE, $pin_php, LOCK_EX) === false) {
                    $errors[] = 'ไม่สามารถเขียนไฟล์ includes/admin_pin.in.php ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์ includes/';
                }
            }

            // 6. สร้าง includes/years_config.json แบบว่าง (พร้อมให้เพิ่มฐานข้อมูลปีสารบรรณภายหลังในหน้าจัดการปี)
            if (empty($errors)) {
                $years_payload = array(
                    'latest_year' => '',
                    'years'       => new stdClass(),
                );
                $years_json = json_encode($years_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
                if (@file_put_contents(YEARS_CFG_FILE, $years_json, LOCK_EX) === false) {
                    $errors[] = 'ไม่สามารถเขียนไฟล์ includes/years_config.json ได้';
                }
            }

            // 7. ตั้งค่า Captcha + สร้างไฟล์ล็อก includes/installed.lock
            if (empty($errors)) {
                @file_put_contents(INSTALL_ROOT . '/includes/captcha_status.txt', $form['use_captcha']);
                $lock_payload = array(
                    'installed_at'   => date('Y-m-d H:i:s'),
                    'version'        => $app_version,
                    'core_database'  => $form['db_name'],
                    'admin_username' => $form['admin_user'],
                );
                @file_put_contents(LOCK_FILE, json_encode($lock_payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n", LOCK_EX);
                $_SESSION['inst_done_summary'] = $lock_payload;
                header('Location: install.php?done=1');
                exit();
            }
        }
    }
}

$csrf = inst_csrf_token();
?>
<!doctype html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ติดตั้งระบบสำนักงานอิเล็กทรอนิกส์ (E-Offices v<?= inst_h($app_version) ?>)</title>
    <style>
        :root{--primary:#0b5cad;--primary-dark:#084685;--bg:#f1f5f9;--card:#fff;--border:#e2e8f0;--text:#0f172a;--muted:#64748b;--ok:#15803d;--ok-bg:#dcfce7;--err:#b91c1c;--err-bg:#fee2e2}
        *{box-sizing:border-box}
        body{margin:0;font-family:'Sarabun','Segoe UI',Tahoma,sans-serif;background:var(--bg);color:var(--text);line-height:1.55;padding:24px 16px 48px}
        .wrap{max-width:860px;margin:0 auto}
        .hero{background:linear-gradient(135deg,#0b5cad 0%,#0f766e 100%);color:#fff;border-radius:18px;padding:26px 28px;margin-bottom:20px;box-shadow:0 12px 28px rgba(11,92,173,.18)}
        .hero h1{margin:0 0 6px;font-size:24px;font-weight:700}
        .hero p{margin:0;opacity:.92;font-size:15px}
        .card{background:var(--card);border:1px solid var(--border);border-radius:16px;padding:24px;margin-bottom:18px;box-shadow:0 4px 16px rgba(15,23,42,.04)}
        .card h2{margin:0 0 14px;font-size:18px;display:flex;align-items:center;gap:8px;color:var(--primary)}
        .step-num{display:inline-flex;align-items:center;justify-content:center;width:26px;height:26px;border-radius:50%;background:var(--primary);color:#fff;font-size:13px;font-weight:700}
        .grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:14px}
        @media(max-width:680px){.grid{grid-template-columns:1fr}}
        .field{display:flex;flex-direction:column;gap:5px}
        .field.full{grid-column:1 / -1}
        label{font-size:14px;font-weight:600;color:#334155}
        .hint{font-size:12px;color:var(--muted)}
        input[type=text],input[type=password],input[type=email]{width:100%;padding:10px 12px;border:1px solid #cbd5e1;border-radius:10px;font-size:14px;font-family:inherit;background:#fff}
        input:focus{outline:none;border-color:var(--primary);box-shadow:0 0 0 3px rgba(11,92,173,.14)}
        .req-list{display:grid;grid-template-columns:repeat(auto-fill,minmax(220px,1fr));gap:8px}
        .req-item{display:flex;align-items:center;justify-content:space-between;padding:8px 12px;border-radius:10px;font-size:13px;background:#f8fafc;border:1px solid var(--border)}
        .tag-ok{background:var(--ok-bg);color:var(--ok);padding:2px 8px;border-radius:999px;font-weight:700;font-size:12px}
        .tag-warn{background:#fef3c7;color:#92400e;padding:2px 8px;border-radius:999px;font-weight:700;font-size:12px}
        .tag-err{background:var(--err-bg);color:var(--err);padding:2px 8px;border-radius:999px;font-weight:700;font-size:12px}
        .alert{padding:14px 16px;border-radius:12px;margin-bottom:18px;font-size:14px}
        .alert-err{background:var(--err-bg);color:var(--err);border:1px solid #fecaca}
        .alert-ok{background:var(--ok-bg);color:var(--ok);border:1px solid #bbf7d0}
        .btn{display:inline-flex;align-items:center;justify-content:center;gap:8px;padding:11px 20px;border-radius:10px;border:0;font-size:15px;font-weight:700;cursor:pointer;font-family:inherit;text-decoration:none}
        .btn-primary{background:var(--primary);color:#fff}
        .btn-primary:hover{background:var(--primary-dark)}
        .btn-primary:disabled{opacity:.55;cursor:not-allowed}
        .btn-outline{background:#fff;color:#334155;border:1px solid #cbd5e1}
        .btn-outline:hover{background:#f8fafc}
        .check-row{display:flex;align-items:center;gap:8px;font-size:14px;margin-top:10px}
        .check-row input{width:17px;height:17px}
        .test-bar{display:flex;align-items:center;gap:12px;flex-wrap:wrap;margin-top:12px}
        #dbTestMsg{font-size:13px;font-weight:600}
        .summary-table{width:100%;border-collapse:collapse;margin:14px 0}
        .summary-table th,.summary-table td{text-align:left;padding:10px 12px;border-bottom:1px solid var(--border);font-size:14px}
        .summary-table th{width:38%;color:#475569;background:#f8fafc}
        code{background:#f1f5f9;padding:2px 6px;border-radius:6px;font-size:13px}
    </style>
</head>
<body>
<div class="wrap">
    <div class="hero">
        <h1>ติดตั้งระบบสำนักงานอิเล็กทรอนิกส์ (E-Offices v<?= inst_h($app_version) ?>)</h1>
        <p>สร้างฐานข้อมูลระบบหลักแบบเบาที่สุด (เฉพาะ Admin + Telegram 9 ตาราง) พร้อมตั้งรหัส PIN ทั้ง 2 ระดับ — แล้วค่อยเพิ่มฐานสารบรรณแต่ละปีทีหลัง</p>
    </div>

    <?php if ($step === 'done'): $s = $_SESSION['inst_done_summary']; ?>
        <div class="card">
            <div class="alert alert-ok" style="margin-bottom:16px">
                <strong>🎉 ติดตั้งระบบหลักสำเร็จเรียบร้อยแล้ว!</strong> ตัวติดตั้งถูกล็อกอัตโนมัติ (<code>includes/installed.lock</code>)
            </div>
            <table class="summary-table">
                <tr><th>ฐานข้อมูลระบบหลัก (Core DB)</th><td><code><?= inst_h($s['core_database']) ?></code> (9 ตาราง: Admin, สิทธิ์, ผู้ใช้/โรงเรียน, Telegram)</td></tr>
                <tr><th>บัญชีผู้ดูแลระบบ (Admin)</th><td><code><?= inst_h($s['admin_username']) ?></code></td></tr>
                <tr><th>รหัส PIN ผู้ดูแลระบบ</th><td>บันทึกแบบเข้ารหัส (bcrypt) ครบทั้งระดับ 1 และระดับ 2 แล้ว</td></tr>
            </table>
            <div style="background:#f8fafc;border:1px solid var(--border);border-radius:12px;padding:14px 16px;font-size:14px;margin-bottom:18px">
                <strong>ขั้นตอนถัดไป:</strong>
                <ul style="margin:8px 0 0;padding-left:20px;color:#334155">
                    <li>เข้าสู่ระบบผู้ดูแลด้วยบัญชีและรหัส PIN ที่ตั้งไว้</li>
                    <li>ไปที่เมนู <strong>จัดการปี / ฐานข้อมูล</strong> เพื่อเพิ่มฐานข้อมูลสารบรรณของแต่ละปี พ.ศ. (เช่น 2566–2569) และเชื่อมโฟลเดอร์ <code>data25XX</code></li>
                </ul>
            </div>
            <div style="display:flex;gap:10px;flex-wrap:wrap">
                <a class="btn btn-primary" href="index.php?name=admin">🔐 เข้าสู่ระบบผู้ดูแล (Admin)</a>
                <a class="btn btn-outline" href="index.php">🏠 ไปหน้าแรกเว็บไซต์</a>
            </div>
        </div>
    <?php else: ?>
        <?php if (!empty($errors)): ?>
            <div class="alert alert-err">
                <strong>พบข้อผิดพลาด:</strong>
                <ul style="margin:6px 0 0;padding-left:20px">
                    <?php foreach ($errors as $e): ?>
                        <li><?= inst_h($e) ?></li>
                    <?php endforeach; ?>
                </ul>
            </div>
        <?php endif; ?>

        <!-- Step 1: Server Check -->
        <div class="card">
            <h2><span class="step-num">1</span> ตรวจสอบความพร้อมของเซิร์ฟเวอร์</h2>
            <div class="req-list">
                <div class="req-item">
                    <span>PHP <?= inst_h(PHP_VERSION) ?></span>
                    <span class="<?= $reqs['php_ok'] ? 'tag-ok' : 'tag-err' ?>"><?= $reqs['php_ok'] ? 'ผ่าน' : 'ต้อง ≥ 7.4' ?></span>
                </div>
                <?php foreach ($reqs['exts'] as $ext => $ok): ?>
                    <div class="req-item">
                        <span>Extension: <?= inst_h($ext) ?></span>
                        <span class="<?= $ok ? 'tag-ok' : 'tag-err' ?>"><?= $ok ? 'พร้อม' : 'ไม่พบ' ?></span>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($reqs['exts_opt'] as $ext => $ok): ?>
                    <div class="req-item">
                        <span>Extension: <?= inst_h($ext) ?></span>
                        <span class="<?= $ok ? 'tag-ok' : 'tag-warn' ?>"><?= $ok ? 'พร้อม' : 'แนะนำให้เปิด' ?></span>
                    </div>
                <?php endforeach; ?>
                <?php foreach ($reqs['paths'] as $label => $ok): ?>
                    <div class="req-item">
                        <span><?= inst_h($label) ?></span>
                        <span class="<?= $ok ? 'tag-ok' : 'tag-err' ?>"><?= $ok ? 'พร้อม' : 'เขียนไม่ได้' ?></span>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>

        <form method="post" action="install.php" id="installForm">
            <input type="hidden" name="csrf_token" value="<?= inst_h($csrf) ?>">
            <input type="hidden" name="action" value="install">

            <!-- Step 2: Core Database -->
            <div class="card">
                <h2><span class="step-num">2</span> เชื่อมต่อฐานข้อมูลระบบหลัก (สร้างฐานเปล่าไว้รอได้เลย)</h2>
                <p class="hint" style="margin:-6px 0 14px;font-size:13px">ระบบจะสร้างเฉพาะ 9 ตารางหลัก (Admin, สิทธิ์, ผู้ใช้/โรงเรียน, Telegram) เท่านั้น — ฐานข้อมูลสารบรรณแต่ละปีค่อยเพิ่มในหน้าจัดการปีภายหลัง</p>
                <div class="grid">
                    <div class="field">
                        <label>Database Host</label>
                        <input type="text" name="db_host" id="db_host" value="<?= inst_h($form['db_host']) ?>" required>
                    </div>
                    <div class="field">
                        <label>Port</label>
                        <input type="text" name="db_port" id="db_port" value="<?= inst_h($form['db_port']) ?>" required>
                    </div>
                    <div class="field">
                        <label>ชื่อฐานข้อมูลระบบหลัก (Database Name) *</label>
                        <input type="text" name="db_name" id="db_name" value="<?= inst_h($form['db_name']) ?>" placeholder="เช่น e_offices_core" required>
                    </div>
                    <div class="field">
                        <label>ชื่อผู้ใช้ฐานข้อมูล (DB Username) *</label>
                        <input type="text" name="db_user" id="db_user" value="<?= inst_h($form['db_user']) ?>" placeholder="เช่น root หรือ user จาก aaPanel" required>
                    </div>
                    <div class="field full">
                        <label>รหัสผ่านฐานข้อมูล (DB Password)</label>
                        <input type="password" name="db_pass" id="db_pass" value="<?= inst_h($form['db_pass']) ?>">
                    </div>
                </div>
                <div class="test-bar">
                    <button type="button" class="btn btn-outline" id="btnTestDb">🔌 ทดสอบการเชื่อมต่อฐานข้อมูล</button>
                    <span id="dbTestMsg"></span>
                </div>
            </div>

            <!-- Step 3: Agency Config -->
            <div class="card">
                <h2><span class="step-num">3</span> ตั้งค่าข้อมูลหน่วยงาน (ตามไฟล์คอนฟิกที่จำเป็น)</h2>
                <div class="grid">
                    <div class="field full">
                        <label>ชื่อหน่วยงานเต็ม (WEB_TITLE) *</label>
                        <input type="text" name="web_title" value="<?= inst_h($form['web_title']) ?>" required>
                    </div>
                    <div class="field">
                        <label>ชื่อย่อหน่วยงาน (WEB_AREA)</label>
                        <input type="text" name="web_area" value="<?= inst_h($form['web_area']) ?>" placeholder="เช่น สพม.กาญจนบุรี">
                    </div>
                    <div class="field">
                        <label>อีเมลหน่วยงาน (WEB_EMAIL)</label>
                        <input type="email" name="web_email" value="<?= inst_h($form['web_email']) ?>" placeholder="office@example.go.th">
                    </div>
                    <div class="field">
                        <label>รหัสเลขหนังสือออก (WEB_ADDRESS)</label>
                        <input type="text" name="web_address" value="<?= inst_h($form['web_address']) ?>" placeholder="เช่น ศธ 04292/">
                    </div>
                    <div class="field">
                        <label>รหัสเลขหนังสือออกภายใน (WEB_ADDRESS2)</label>
                        <input type="text" name="web_address2" value="<?= inst_h($form['web_address2']) ?>" placeholder="เช่น ศธ 04292.">
                    </div>
                    <div class="field full">
                        <label>ตำแหน่งรองผู้อำนวยการ (WEB_D_DIRECTOR)</label>
                        <input type="text" name="web_d_director" value="<?= inst_h($form['web_d_director']) ?>">
                    </div>
                    <div class="field">
                        <label>ข้อความรักษาราชการแทน (WEB_R_DIRECTOR)</label>
                        <input type="text" name="web_r_director" value="<?= inst_h($form['web_r_director']) ?>">
                    </div>
                    <div class="field">
                        <label>ข้อความปฏิบัติราชการแทน (WEB_P_DIRECTOR)</label>
                        <input type="text" name="web_p_director" value="<?= inst_h($form['web_p_director']) ?>">
                    </div>
                </div>
                <label class="check-row">
                    <input type="checkbox" name="use_captcha" value="1" <?= $form['use_captcha'] === '1' ? 'checked' : '' ?>>
                    <span>เปิดใช้รหัสยืนยัน (Captcha) ตอนเข้าสู่ระบบ (ปรับเปิด/ปิดทีหลังได้ในหน้า Admin)</span>
                </label>
            </div>

            <!-- Step 4: First Admin -->
            <div class="card">
                <h2><span class="step-num">4</span> ลงทะเบียนผู้ดูแลระบบคนแรก (Super Admin)</h2>
                <div class="grid">
                    <div class="field">
                        <label>ชื่อผู้ใช้ (Username) *</label>
                        <input type="text" name="admin_user" value="<?= inst_h($form['admin_user']) ?>" required>
                    </div>
                    <div class="field">
                        <label>ชื่อ-นามสกุลผู้ดูแลระบบ *</label>
                        <input type="text" name="admin_name" value="<?= inst_h($form['admin_name']) ?>" required>
                    </div>
                    <div class="field">
                        <label>รหัสผ่าน (อย่างน้อย 6 ตัวอักษร) *</label>
                        <input type="password" name="admin_pass" required minlength="6">
                    </div>
                    <div class="field">
                        <label>ยืนยันรหัสผ่าน *</label>
                        <input type="password" name="admin_pass2" required minlength="6">
                    </div>
                    <div class="field full">
                        <label>อีเมลผู้ดูแลระบบ</label>
                        <input type="email" name="admin_email" value="<?= inst_h($form['admin_email']) ?>" placeholder="admin@example.go.th">
                    </div>
                </div>
            </div>

            <!-- Step 5: Admin PINs (Tier 1 & Tier 2) -->
            <div class="card">
                <h2><span class="step-num">5</span> กำหนดรหัส PIN ผู้ดูแลระบบทั้ง 2 ระดับ</h2>
                <p class="hint" style="margin:-6px 0 14px;font-size:13px">ใช้ตัวเลข 4–12 หลัก โดย PIN ระดับ 1 และระดับ 2 ต้องไม่ซ้ำกัน (เก็บเฉพาะค่า Hash แบบ bcrypt)</p>
                <div class="grid">
                    <div class="field">
                        <label>PIN ระดับ 1 (ผู้ดูแลระบบทั่วไป) *</label>
                        <input type="password" name="admin_pin1" inputmode="numeric" pattern="[0-9]{4,12}" maxlength="12" placeholder="ตัวเลข 4–12 หลัก" required>
                        <span class="hint">ใช้ยืนยันตัวตนเมื่อเข้าหน้าจัดการระบบทั่วไป</span>
                    </div>
                    <div class="field">
                        <label>ยืนยัน PIN ระดับ 1 *</label>
                        <input type="password" name="admin_pin1_c" inputmode="numeric" pattern="[0-9]{4,12}" maxlength="12" placeholder="กรอก PIN ระดับ 1 อีกครั้ง" required>
                    </div>
                    <div class="field">
                        <label>PIN ระดับ 2 (ระดับสูง / จัดการฐานข้อมูล) *</label>
                        <input type="password" name="admin_pin2" inputmode="numeric" pattern="[0-9]{4,12}" maxlength="12" placeholder="ตัวเลข 4–12 หลัก (ห้ามซ้ำระดับ 1)" required>
                        <span class="hint">ใช้สำหรับสำรองฐานข้อมูล, จัดการปี, ศูนย์ความปลอดภัย ฯลฯ</span>
                    </div>
                    <div class="field">
                        <label>ยืนยัน PIN ระดับ 2 *</label>
                        <input type="password" name="admin_pin2_c" inputmode="numeric" pattern="[0-9]{4,12}" maxlength="12" placeholder="กรอก PIN ระดับ 2 อีกครั้ง" required>
                    </div>
                </div>
            </div>

            <div style="text-align:right">
                <button type="submit" class="btn btn-primary" id="btnSubmit" <?= !$reqs['all_ok'] ? 'disabled' : '' ?>>
                    🚀 เริ่มติดตั้งระบบอัตโนมัติ
                </button>
            </div>
        </form>
    <?php endif; ?>
</div>
<script>
(function(){
    var btnTest = document.getElementById('btnTestDb');
    var msgEl = document.getElementById('dbTestMsg');
    if (btnTest && msgEl) {
        btnTest.addEventListener('click', function(){
            msgEl.style.color = '#475569';
            msgEl.textContent = 'กำลังทดสอบการเชื่อมต่อ...';
            var fd = new FormData();
            fd.append('action', 'test_db');
            fd.append('csrf_token', <?= json_encode($csrf) ?>);
            fd.append('db_host', document.getElementById('db_host').value);
            fd.append('db_port', document.getElementById('db_port').value);
            fd.append('db_name', document.getElementById('db_name').value);
            fd.append('db_user', document.getElementById('db_user').value);
            fd.append('db_pass', document.getElementById('db_pass').value);
            fetch('install.php', { method: 'POST', body: fd })
                .then(function(r){ return r.json(); })
                .then(function(j){
                    msgEl.style.color = j.ok ? '#15803d' : '#b91c1c';
                    msgEl.textContent = (j.ok ? '✅ ' : '❌ ') + j.message;
                })
                .catch(function(){
                    msgEl.style.color = '#b91c1c';
                    msgEl.textContent = '❌ เกิดข้อผิดพลาดในการเชื่อมต่อกับเซิร์ฟเวอร์';
                });
        });
    }
    var form = document.getElementById('installForm');
    var btnSub = document.getElementById('btnSubmit');
    if (form && btnSub) {
        form.addEventListener('submit', function(){
            btnSub.disabled = true;
            btnSub.textContent = '⏳ กำลังสร้างฐานข้อมูลระบบหลักและตั้งค่า...';
        });
    }
})();
</script>
</body>
</html>
