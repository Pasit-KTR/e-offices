<?php
/**
 * Smart Streaming Legacy SQL Importer (.sql / .sql.gz)
 * - อ่านทีละคำสั่ง SQL (ประหยัด RAM รองรับไฟล์ขนาดใหญ่)
 * - ตัด BOM และ DEFINER=... อัตโนมัติ
 * - แปลง INSERT INTO -> INSERT IGNORE INTO ป้องกันหยุดกลางทาง
 * - หากพบ #1062 Duplicate entry ตอน ADD PRIMARY KEY จะลบแถวซ้ำในตารางนั้นอัตโนมัติแล้วรันซ้ำให้ผ่าน 100%
 */
if (preg_match("/sql_importer\.in\.php/i", $_SERVER['PHP_SELF'] ?? "")) {
	header("Location: ../index.php");
	exit();
}

function mo_sql_auto_dedup_and_retry($conn, $stmt) {
	// ดึงชื่อตารางจาก ALTER TABLE `table_name` ...
	if (!preg_match('/^\s*ALTER\s+TABLE\s+`?([A-Za-z0-9_]+)`?/i', $stmt, $m)) {
		return array('ok' => false, 'note' => '');
	}
	$tbl = $m[1];
	$tmp = $tbl . '__dedup_' . substr(md5(uniqid('', true)), 0, 6);

	// แปลงคำสั่ง ALTER TABLE ให้ไปรันบนตารางชั่วคราวก่อน แล้ว INSERT IGNORE เพื่อตัดแถวซ้ำอัตโนมัติ
	$stmt_tmp = preg_replace('/^(\s*ALTER\s+TABLE\s+)`?' . preg_quote($tbl, '/') . '`?/i', '$1`' . $tmp . '`', $stmt, 1);

	@mysqli_query($conn, "DROP TABLE IF EXISTS `{$tmp}`");
	if (!@mysqli_query($conn, "CREATE TABLE `{$tmp}` LIKE `{$tbl}`")) {
		return array('ok' => false, 'note' => '');
	}
	if (!@mysqli_query($conn, $stmt_tmp)) {
		@mysqli_query($conn, "DROP TABLE IF EXISTS `{$tmp}`");
		return array('ok' => false, 'note' => '');
	}
	if (!@mysqli_query($conn, "INSERT IGNORE INTO `{$tmp}` SELECT * FROM `{$tbl}`")) {
		@mysqli_query($conn, "DROP TABLE IF EXISTS `{$tmp}`");
		return array('ok' => false, 'note' => '');
	}
	$old_cnt = 0; $new_cnt = 0;
	if ($q1 = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM `{$tbl}`")) {
		$r1 = mysqli_fetch_assoc($q1); $old_cnt = (int)$r1['c']; mysqli_free_result($q1);
	}
	if ($q2 = @mysqli_query($conn, "SELECT COUNT(*) AS c FROM `{$tmp}`")) {
		$r2 = mysqli_fetch_assoc($q2); $new_cnt = (int)$r2['c']; mysqli_free_result($q2);
	}
	if (!@mysqli_query($conn, "DROP TABLE `{$tbl}`") || !@mysqli_query($conn, "RENAME TABLE `{$tmp}` TO `{$tbl}`")) {
		return array('ok' => false, 'note' => '');
	}
	$removed = max(0, $old_cnt - $new_cnt);
	return array('ok' => true, 'note' => "แก้แถวซ้ำอัตโนมัติในตาราง `{$tbl}` (ตัดออก {$removed} แถวซ้ำ)");
}

function mo_sql_import_stream($conn, $file_path, $is_gzip = false) {
	@set_time_limit(600);
	@ini_set('memory_limit', '512M');

	$fh = $is_gzip ? @gzopen($file_path, 'rb') : @fopen($file_path, 'rb');
	if (!$fh) {
		return array('ok' => false, 'error' => 'ไม่สามารถเปิดไฟล์ SQL ได้');
	}

	@mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=0");
	@mysqli_query($conn, "SET SQL_MODE='NO_AUTO_VALUE_ON_ZERO'");
	@mysqli_query($conn, "SET NAMES utf8mb4");

	$executed = 0;
	$dedup_notes = array();
	$warnings = array();
	$buf = '';
	$in_single = false;
	$in_double = false;
	$escaped = false;
	$first_line = true;

	$exec_stmt = function ($raw_stmt) use ($conn, &$executed, &$dedup_notes, &$warnings) {
		$s = trim($raw_stmt);
		if ($s === '' || $s === ';') return;
		// ข้ามคำสั่งสร้าง/เลือก DB ใน dump (ให้ลงในฐานที่ผู้ใช้เลือกเท่านั้น)
		if (preg_match('/^(CREATE\s+DATABASE|USE\s+`?)/i', $s)) return;
		// ตัด DEFINER=`user`@`host` ที่มักพังบน aaPanel
		$s = preg_replace('/DEFINER\s*=\s*`[^`]+`@`[^`]+`\s*/i', '', $s);
		// แปลง INSERT INTO -> INSERT IGNORE INTO เพื่อกันแถวซ้ำหยุดกลางทาง
		$s = preg_replace('/^INSERT\s+INTO\s+/i', 'INSERT IGNORE INTO ', $s);

		if (@mysqli_query($conn, $s)) {
			$executed++;
			return;
		}
		$errno = mysqli_errno($conn);
		// #1062 Duplicate entry ตอน ALTER TABLE ADD PRIMARY KEY -> ตัดแถวซ้ำอัตโนมัติแล้วลองใหม่
		if ($errno === 1062 && preg_match('/^\s*ALTER\s+TABLE\s+/i', $s)) {
			$fix = mo_sql_auto_dedup_and_retry($conn, $s);
			if ($fix['ok']) {
				$executed++;
				$dedup_notes[] = $fix['note'];
				return;
			}
		}
		// #1050 Table already exists / #1068 Multiple primary key -> ข้ามได้อย่างปลอดภัย
		if (in_array($errno, array(1050, 1068), true)) {
			return;
		}
		if (count($warnings) < 10) {
			$warnings[] = "#{$errno}: " . mysqli_error($conn);
		}
	};

	while (!($is_gzip ? gzeof($fh) : feof($fh))) {
		$line = $is_gzip ? gzgets($fh, 1048576) : fgets($fh, 1048576);
		if ($line === false) break;
		if ($first_line) {
			$line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
			$first_line = false;
		}
		$trim = ltrim($line);
		if (!$in_single && !$in_double) {
			if ($trim === '' || strpos($trim, '--') === 0 || strpos($trim, '#') === 0) {
				continue;
			}
		}

		$len = strlen($line);
		for ($i = 0; $i < $len; $i++) {
			$ch = $line[$i];
			$buf .= $ch;
			if ($escaped) {
				$escaped = false;
				continue;
			}
			if ($ch === '\\' && ($in_single || $in_double)) {
				$escaped = true;
				continue;
			}
			if ($ch === "'" && !$in_double) {
				$in_single = !$in_single;
			} elseif ($ch === '"' && !$in_single) {
				$in_double = !$in_double;
			} elseif ($ch === ';' && !$in_single && !$in_double) {
				$exec_stmt($buf);
				$buf = '';
			}
		}
	}
	if (trim($buf) !== '') {
		$exec_stmt($buf);
	}

	if ($is_gzip) gzclose($fh); else fclose($fh);
	@mysqli_query($conn, "SET FOREIGN_KEY_CHECKS=1");

	return array(
		'ok'          => true,
		'executed'    => $executed,
		'dedup_notes' => $dedup_notes,
		'warnings'    => $warnings,
	);
}
