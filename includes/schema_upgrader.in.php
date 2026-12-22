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
        'web_exec_secretary',
        'web_holidays',
        'web_lab_history',
        'web_odpr_history',
        'web_role_permissions',
        'web_telegram_config',
        'web_telegram_tokens',
        'web_tkk1_comment_snapshot',
        'web_tkk1_refs',
        'web_tkk1_snapshot',
        'web_tkk2_history',
        'web_tkk3_refs',
        'web_user_telegram',
    );
}

function mo_schema_upgrade_expected_columns() {
    return array(
        'web_calendarswork' => array(
            'gps_in'           => "VARCHAR(64) DEFAULT NULL",
            'gps_out'          => "VARCHAR(64) DEFAULT NULL",
            'work_detail'      => "TEXT DEFAULT NULL",
            'recorded_by'      => "INT(11) NOT NULL DEFAULT 0",
            'recorded_by_name' => "VARCHAR(150) NOT NULL DEFAULT ''",
        ),
        'web_tkk1_comment' => array(
            'is_hidden' => "TINYINT(1) NOT NULL DEFAULT 0",
        ),
        'web_approval' => array(
            'depart_from' => "VARCHAR(255) NOT NULL DEFAULT ''",
            'distance_km' => "VARCHAR(50) NOT NULL DEFAULT ''",
        ),
        'web_tkk4' => array(
            'target_schools' => "TEXT DEFAULT NULL",
        ),
        'web_user' => array(
            'sort_order' => "INT(11) NOT NULL DEFAULT 0",
            'la_school'  => "VARCHAR(5) NOT NULL DEFAULT ''",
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
 * รายชื่อตารางเก่าที่ไม่ได้ถูกเรียกใช้งานในระบบแล้ว (Whitelist เพื่อความปลอดภัยในการลบ)
 */
function mo_schema_unused_tables_catalog() {
    return array(
        'web_admin23'       => 'ตารางสำรองผู้ดูแลระบบรุ่นเก่า (ระบบใช้ web_admin)',
        'web_ampp_category' => 'ตารางอำเภอเก่าจากเทมเพลตเดิม (ระบบใช้ web_amp_category)',
        'web_nitad'         => 'ตารางนิเทศรุ่นเก่า (ระบบใช้ web_supper)',
        'web_page55'        => 'ตารางเมนู/ลิงก์รุ่นเก่า (ระบบใช้ web_page)',
        'web_tkk5_category' => 'หมวดข่าวด่วนเก่าที่ระบบไม่ได้เรียกใช้งานแล้ว',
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

    $myisam_tables = array();
    $unused_tables = array();
    $unused_catalog = mo_schema_unused_tables_catalog();

    $qt = @mysqli_query($conn, "SELECT TABLE_NAME, ENGINE, TABLE_ROWS, ROUND((IFNULL(DATA_LENGTH,0) + IFNULL(INDEX_LENGTH,0)) / 1024, 2) AS SIZE_KB FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$esc_db}' AND TABLE_TYPE='BASE TABLE' ORDER BY TABLE_NAME ASC");
    if ($qt) {
        while ($rt = mysqli_fetch_assoc($qt)) {
            $tname = (string)$rt['TABLE_NAME'];
            $eng   = (string)$rt['ENGINE'];
            $rows  = (int)$rt['TABLE_ROWS'];
            $kb    = (float)$rt['SIZE_KB'];
            if (strcasecmp($eng, 'MyISAM') === 0) {
                $myisam_tables[] = array(
                    'table'   => $tname,
                    'rows'    => $rows,
                    'size_kb' => $kb,
                );
            }
            if (isset($unused_catalog[$tname])) {
                $unused_tables[] = array(
                    'table'   => $tname,
                    'engine'  => $eng,
                    'rows'    => $rows,
                    'size_kb' => $kb,
                    'reason'  => $unused_catalog[$tname],
                );
            }
        }
        mysqli_free_result($qt);
    }

    $total_changes = count($missing_tables) + count($missing_cols) + count($widen_cols);
    $needs_attention = ($total_changes > 0 || !empty($myisam_tables) || !empty($unused_tables));
    return array(
        'up_to_date'      => ($total_changes === 0),
        'needs_attention' => $needs_attention,
        'total_changes'   => $total_changes,
        'missing_tables'  => $missing_tables,
        'missing_cols'    => $missing_cols,
        'widen_cols'      => $widen_cols,
        'myisam_tables'   => $myisam_tables,
        'unused_tables'   => $unused_tables,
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

/**
 * แปลงตาราง MyISAM ทั้งหมดในฐานข้อมูลที่เลือกให้เป็น InnoDB (ROW_FORMAT=DYNAMIC)
 */
function mo_schema_convert_to_innodb($conn, $db_name) {
    @set_time_limit(300);
    $esc_db = mysqli_real_escape_string($conn, (string)$db_name);
    @mysqli_query($conn, "SET SESSION sql_mode=''");

    $targets = array();
    $q = @mysqli_query($conn, "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$esc_db}' AND TABLE_TYPE='BASE TABLE' AND LOWER(ENGINE)='myisam' ORDER BY TABLE_NAME ASC");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $targets[] = (string)$r['TABLE_NAME'];
        }
        mysqli_free_result($q);
    }

    if (empty($targets)) {
        return array(
            'ok'        => true,
            'converted' => 0,
            'errors'    => array(),
            'message'   => "ฐานข้อมูล {$db_name} เป็น InnoDB ครบทุกตารางอยู่แล้ว",
        );
    }

    $converted = 0;
    $errors = array();
    foreach ($targets as $tbl) {
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $tbl)) continue;
        $ok = @mysqli_query($conn, "ALTER TABLE `{$tbl}` ENGINE=InnoDB ROW_FORMAT=DYNAMIC");
        if (!$ok) {
            // Fallback กรณี MySQL รุ่นเก่าที่ไม่รองรับ ROW_FORMAT=DYNAMIC
            $ok = @mysqli_query($conn, "ALTER TABLE `{$tbl}` ENGINE=InnoDB");
        }
        if ($ok) {
            $converted++;
        } else {
            $errors[] = "{$tbl}: " . mysqli_error($conn);
        }
    }

    return array(
        'ok'        => empty($errors),
        'converted' => $converted,
        'errors'    => $errors,
        'message'   => "แปลง Storage Engine ฐานข้อมูล {$db_name} เป็น InnoDB สำเร็จ {$converted}/" . count($targets) . " ตาราง",
    );
}

/**
 * ลบตารางเก่าที่ไม่ได้ใช้งานแล้ว (อนุญาตเฉพาะตารางใน Whitelist เท่านั้น)
 */
function mo_schema_drop_unused_tables($conn, $db_name, $selected_tables = null) {
    $catalog = mo_schema_unused_tables_catalog();
    $esc_db = mysqli_real_escape_string($conn, (string)$db_name);

    $existing = array();
    $q = @mysqli_query($conn, "SELECT TABLE_NAME FROM information_schema.TABLES WHERE TABLE_SCHEMA='{$esc_db}' AND TABLE_TYPE='BASE TABLE'");
    if ($q) {
        while ($r = mysqli_fetch_assoc($q)) {
            $existing[(string)$r['TABLE_NAME']] = true;
        }
        mysqli_free_result($q);
    }

    $want = array();
    if (is_array($selected_tables)) {
        foreach ($selected_tables as $st) {
            $st = trim((string)$st);
            if (isset($catalog[$st]) && isset($existing[$st])) {
                $want[] = $st;
            }
        }
    } else {
        foreach (array_keys($catalog) as $tname) {
            if (isset($existing[$tname])) {
                $want[] = $tname;
            }
        }
    }
    $want = array_values(array_unique($want));

    if (empty($want)) {
        return array(
            'ok'           => true,
            'dropped'      => 0,
            'dropped_list' => array(),
            'errors'       => array(),
            'message'      => "ไม่พบตารางเก่าที่ไม่ได้ใช้งานในฐานข้อมูล {$db_name}",
        );
    }

    $dropped_list = array();
    $errors = array();
    foreach ($want as $tbl) {
        if (@mysqli_query($conn, "DROP TABLE IF EXISTS `{$tbl}`")) {
            $dropped_list[] = $tbl;
        } else {
            $errors[] = "{$tbl}: " . mysqli_error($conn);
        }
    }

    return array(
        'ok'           => empty($errors),
        'dropped'      => count($dropped_list),
        'dropped_list' => $dropped_list,
        'errors'       => $errors,
        'message'      => "ลบตารางที่ไม่ได้ใช้งานใน {$db_name} เรียบร้อยแล้ว " . count($dropped_list) . " ตาราง (" . implode(', ', $dropped_list) . ")",
    );
}
