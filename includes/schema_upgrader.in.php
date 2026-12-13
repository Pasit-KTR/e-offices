<?php
/**
 * Backward-Compatible Legacy Database Schema Upgrader
 * อัปเกรดโครงสร้างฐานข้อมูล myoffices รุ่นเก่า (2565..2569) ให้รองรับ new-myoffices-MVC / e-offices
 * โดยใช้วิธี "เพิ่มเฉพาะส่วนที่ขาด" (Additive-only) — ไม่ลบ/ไม่แก้ชื่อตารางหรือคอลัมน์เดิม
 * ทำให้ระบบ myoffices เดิมยังคงใช้ฐานข้อมูลตัวเดียวกันได้ 100%
 */
if (preg_match("/schema_upgrader\.in\.php/i", $_SERVER['PHP_SELF'] ?? "")) {
    header("Location: ../index.php");
    exit();
}

function mo_schema_upgrade_expected_tables() {
    return array(
        'web_approval_comment_snapshot',
        'web_approval_snapshot',
        'web_comment_snapshot',
        'web_holidays',
        'web_odpr_history',
        'web_role_permissions',
        'web_telegram_config',
        'web_telegram_tokens',
        'web_tkk1_comment_snapshot',
        'web_tkk1_refs',
        'web_tkk1_snapshot',
        'web_tkk2_history',
        'web_user_telegram',
    );
}

function mo_schema_upgrade_expected_columns() {
    return array(
        'web_calendarswork' => array(
            'gps_in'      => "VARCHAR(64) DEFAULT NULL",
            'gps_out'     => "VARCHAR(64) DEFAULT NULL",
            'work_detail' => "TEXT DEFAULT NULL",
        ),
        'web_tkk1_comment' => array(
            'is_hidden' => "TINYINT(1) NOT NULL DEFAULT 0",
        ),
        'web_tkk4' => array(
            'target_schools' => "TEXT DEFAULT NULL",
        ),
        'web_user' => array(
            'sort_order' => "INT(11) NOT NULL DEFAULT 0",
            'worktime'   => "VARCHAR(5) NOT NULL DEFAULT ''",
            'lab'        => "VARCHAR(5) NOT NULL DEFAULT ''",
        ),
        'web_usersch' => array(
            'logo'        => "VARCHAR(255) NOT NULL DEFAULT ''",
            'book_prefix' => "VARCHAR(50) NOT NULL DEFAULT ''",
            'sort_order'  => "INT(11) NOT NULL DEFAULT 0",
        ),
        'web_working_category' => array(
            'sort_order' => "INT(11) NOT NULL DEFAULT 0",
        ),
        'web_tkk2_history' => array(
            'step_type'  => "VARCHAR(32) NOT NULL DEFAULT ''",
            'actor_id'   => "INT(11) NOT NULL DEFAULT 0",
            'actor_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
            'from_label' => "VARCHAR(200) NOT NULL DEFAULT ''",
            'to_label'   => "VARCHAR(200) NOT NULL DEFAULT ''",
            'note'       => "TEXT DEFAULT NULL",
            'created_at' => "INT(11) NOT NULL DEFAULT 0",
        ),
        'web_user_telegram' => array(
            'notify_prefs' => "TEXT DEFAULT NULL",
        ),
    );
}

/**
 * คอลัมน์ที่ควรขยายขนาดให้กว้างขึ้น (ปลอดภัย 100% กับ myoffices เดิม)
 */
function mo_schema_upgrade_widen_columns() {
    return array(
        array('table' => 'web_car',     'col' => 'tabain',   'min_len' => 30,  'ddl' => "VARCHAR(30) NOT NULL DEFAULT ''"),
        array('table' => 'web_tkk2',    'col' => 'category', 'want_text' => true, 'ddl' => "TEXT NOT NULL"),
        array('table' => 'web_admin',   'col' => 'password', 'min_len' => 255, 'ddl' => "VARCHAR(255) NOT NULL DEFAULT ''"),
        array('table' => 'web_user',    'col' => 'password', 'min_len' => 255, 'ddl' => "VARCHAR(255) NOT NULL DEFAULT ''"),
        array('table' => 'web_usersch', 'col' => 'password', 'min_len' => 255, 'ddl' => "VARCHAR(255) NOT NULL DEFAULT ''"),
    );
}

/**
 * ตรวจสอบความแตกต่างของโครงสร้างฐานข้อมูล (Read-only ไม่แก้ไขข้อมูล)
 */
function mo_schema_inspect($conn, $db_name) {
    $esc_db = mysqli_real_escape_string($conn, (string)$db_name);
    $existing_tables = array();
    $existing_cols = array();

    $q = @mysqli_query($conn, "SELECT TABLE_NAME, COLUMN_NAME, DATA_TYPE, CHARACTER_MAXIMUM_LENGTH, COLUMN_TYPE FROM information_schema.COLUMNS WHERE TABLE_SCHEMA='{$esc_db}'");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $t = $r['TABLE_NAME'];
            $c = $r['COLUMN_NAME'];
            $existing_tables[$t] = true;
            $existing_cols[$t][$c] = $r;
        }
        mysqli_free_result($q);
    }

    $missing_tables = array();
    foreach (mo_schema_upgrade_expected_tables() as $tbl) {
        if (empty($existing_tables[$tbl])) {
            $missing_tables[] = $tbl;
        }
    }

    $missing_cols = array();
    foreach (mo_schema_upgrade_expected_columns() as $tbl => $cols) {
        // ข้ามคอลัมน์ของตารางที่ยังไม่มี (เพราะ CREATE TABLE จะสร้างให้อยู่แล้ว)
        if (empty($existing_tables[$tbl])) continue;
        foreach ($cols as $col => $ddl) {
            if (!isset($existing_cols[$tbl][$col])) {
                $missing_cols[] = array('table' => $tbl, 'col' => $col, 'ddl' => $ddl);
            }
        }
    }

    $widen_cols = array();
    foreach (mo_schema_upgrade_widen_columns() as $w) {
        $t = $w['table'];
        $c = $w['col'];
        if (empty($existing_cols[$t][$c])) continue;
        $cur = $existing_cols[$t][$c];
        $dtype = strtolower((string)$cur['DATA_TYPE']);
        $len = (int)$cur['CHARACTER_MAXIMUM_LENGTH'];
        if (!empty($w['want_text'])) {
            if (!in_array($dtype, array('text', 'mediumtext', 'longtext'), true)) {
                $widen_cols[] = array('table' => $t, 'col' => $c, 'from' => $cur['COLUMN_TYPE'], 'ddl' => $w['ddl']);
            }
        } elseif (!empty($w['min_len'])) {
            if ($dtype === 'varchar' && $len > 0 && $len < (int)$w['min_len']) {
                $widen_cols[] = array('table' => $t, 'col' => $c, 'from' => $cur['COLUMN_TYPE'], 'ddl' => $w['ddl']);
            }
        }
    }

    $total_changes = count($missing_tables) + count($missing_cols) + count($widen_cols);
    return array(
        'up_to_date'     => ($total_changes === 0),
        'total_changes'  => $total_changes,
        'missing_tables' => $missing_tables,
        'missing_cols'   => $missing_cols,
        'widen_cols'     => $widen_cols,
    );
}

/**
 * อัปเกรดโครงสร้างฐานข้อมูลเก่า → ใหม่ (Additive-only ปลอดภัยกับ myoffices เดิม 100%)
 */
function mo_schema_upgrade_apply($conn, $db_name) {
    $plan = mo_schema_inspect($conn, $db_name);
    if ($plan['up_to_date']) {
        return array(
            'ok' => true,
            'tables_added' => 0,
            'cols_added' => 0,
            'cols_widened' => 0,
            'errors' => array(),
            'message' => 'โครงสร้างฐานข้อมูลครบถ้วนตามเวอร์ชันใหม่อยู่แล้ว ไม่ต้องอัปเกรดเพิ่มเติม',
        );
    }

    $root = dirname(dirname(__FILE__));
    $errors = array();
    $tables_added = 0;
    $cols_added = 0;
    $cols_widened = 0;

    // 1) สร้างตารางใหม่ที่ขาด (CREATE TABLE IF NOT EXISTS)
    if (!empty($plan['missing_tables'])) {
        $ddl_file = $root . '/install/upgrade_tables.sql';
        if (!is_file($ddl_file)) {
            $errors[] = 'ไม่พบไฟล์ install/upgrade_tables.sql';
        } else {
            $sql = preg_replace('/^\xEF\xBB\xBF/', '', (string)@file_get_contents($ddl_file));
            $sql = "SET FOREIGN_KEY_CHECKS=0;\nSET SQL_MODE='NO_AUTO_VALUE_ON_ZERO';\n" . $sql . "\nSET FOREIGN_KEY_CHECKS=1;\n";
            if (!mysqli_multi_query($conn, $sql)) {
                $errors[] = 'สร้างตารางใหม่ไม่สำเร็จ: ' . mysqli_error($conn);
            } else {
                do {
                    if ($res = mysqli_store_result($conn)) mysqli_free_result($res);
                    if (mysqli_errno($conn)) $errors[] = mysqli_error($conn);
                } while (mysqli_more_results($conn) && mysqli_next_result($conn));
                $tables_added = count($plan['missing_tables']);
            }
        }
    }

    // 2) เพิ่มคอลัมน์ที่ขาด (ALTER TABLE ADD COLUMN)
    foreach ($plan['missing_cols'] as $mc) {
        $sql = "ALTER TABLE `{$mc['table']}` ADD COLUMN `{$mc['col']}` {$mc['ddl']}";
        if (@mysqli_query($conn, $sql)) {
            $cols_added++;
        } else {
            $errors[] = "{$mc['table']}.{$mc['col']}: " . mysqli_error($conn);
        }
    }

    // 3) ขยายขนาดคอลัมน์ (ALTER TABLE MODIFY COLUMN)
    foreach ($plan['widen_cols'] as $wc) {
        $sql = "ALTER TABLE `{$wc['table']}` MODIFY COLUMN `{$wc['col']}` {$wc['ddl']}";
        if (@mysqli_query($conn, $sql)) {
            $cols_widened++;
        } else {
            $errors[] = "{$wc['table']}.{$wc['col']}: " . mysqli_error($conn);
        }
    }

    return array(
        'ok'           => empty($errors),
        'tables_added' => $tables_added,
        'cols_added'   => $cols_added,
        'cols_widened' => $cols_widened,
        'errors'       => $errors,
        'message'      => "อัปเกรดฐานข้อมูล {$db_name} สำเร็จ: เพิ่มตารางใหม่ {$tables_added} ตาราง, เพิ่มคอลัมน์ {$cols_added} คอลัมน์, ขยายคอลัมน์ {$cols_widened} คอลัมน์ (ระบบ myoffices เดิมยังคงใช้งานร่วมได้ปกติ)",
    );
}
