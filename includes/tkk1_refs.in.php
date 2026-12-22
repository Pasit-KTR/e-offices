<?php
if (preg_match("/tkk1_refs\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_tkk1_ref_types() {
	return array(
		'tkk2'    => array('label' => 'ทะเบียนรับหนังสือราชการ', 'table' => 'web_tkk2',    'folder' => 'tkk2',    'num_cols' => array('idtabain', 'tabain', 'id')),
		'tkk4'    => array('label' => 'ทะเบียนส่งหนังสือราชการ', 'table' => 'web_tkk4',    'folder' => 'tkk4',    'num_cols' => array('idtabain', 'tabain', 'id')),
		'tkk1'    => array('label' => 'ทะเบียนบันทึกข้อความ',     'table' => 'web_tkk1',    'folder' => 'tkk1',    'num_cols' => array('id')),
		'kamsang' => array('label' => 'ทะเบียนคำสั่ง',            'table' => 'web_kamsang', 'folder' => 'kamsang', 'num_cols' => array('idtabain', 'tabain', 'id')),
		'tkk3'    => array('label' => 'ทะเบียนหนังสือเวียนภายใน', 'table' => 'web_tkk3',    'folder' => 'tkk3',    'num_cols' => array('idtabain', 'tabain', 'id')),
		'publish' => array('label' => 'ทะเบียนประกาศ',            'table' => 'web_publish', 'folder' => 'publish', 'num_cols' => array('idtabain', 'tabain', 'id')),
	);
}

function mo_tkk1_ref_display_title($ref_type, $ref_doc_id, $ref_no, $school = null) {
	static $tkk2_school_cache = array();
	$t = strtolower(trim((string)$ref_type));
	$did = intval($ref_doc_id);
	$no = trim((string)$ref_no);

	if ($t === 'tkk2') {
		if ($school === null && $did > 0) {
			if (!array_key_exists($did, $tkk2_school_cache)) {
				mo_tkk1_refs_select_active_db();
				$r = @mysql_query("SELECT `school` FROM `web_tkk2` WHERE `id`={$did} LIMIT 1");
				$f = $r ? @mysql_fetch_assoc($r) : null;
				$tkk2_school_cache[$did] = trim((string)($f['school'] ?? ''));
			}
			$school = $tkk2_school_cache[$did];
		}
		$from = trim((string)$school);
		$prefix = ($from !== '') ? ('หนังสือ ' . $from) : 'หนังสือ';
		return $prefix . ($no !== '' ? ' เลขที่ ' . $no : '');
	}
	$area = (defined('WEB_AREA') && trim((string)WEB_AREA) !== '') ? trim((string)WEB_AREA) : 'สพม.กาญจนบุรี';
	if ($t === 'tkk4') {
		return 'หนังสือ ' . $area . ($no !== '' ? ' เลขที่ ' . $no : '');
	}
	if ($t === 'tkk1') {
		return 'หนังสือภายใน ' . $area . ($no !== '' ? ' เลขที่ ' . $no : '');
	}
	if ($t === 'kamsang') {
		$sys_yr = function_exists('mo_active_year')
			? (string)mo_active_year()
			: (defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : (string)(intval(date('Y')) + 543));
		$k_no = $no;
		if ($k_no !== '' && strpos($k_no, '/') === false && $sys_yr !== '') {
			$k_no .= '/' . $sys_yr;
		}
		return 'คำสั่ง ' . $area . ($k_no !== '' ? ' ที่ ' . $k_no : '');
	}

	$types = mo_tkk1_ref_types();
	$tlbl = isset($types[$t]['label']) ? $types[$t]['label'] : $t;
	return $tlbl . ($no !== '' ? ' เลขที่ ' . $no : '');
}

function mo_tkk1_ref_popup_url($ref_type, $doc_id) {
	$did = intval($doc_id);
	if ($did <= 0) return '';
	$t = strtolower(trim((string)$ref_type));
	$yr_qs = (defined('MO_ACTIVE_YEAR') && MO_ACTIVE_YEAR !== '') ? ('&yr=' . rawurlencode((string)MO_ACTIVE_YEAR)) : '';
	if ($t === 'tkk2') return 'popup.php?name=tkk2&file=readtkk2&id=' . $did . $yr_qs;
	if ($t === 'tkk4') return 'popup.php?name=tkk4&file=readtkk4&id=' . $did . $yr_qs;
	if ($t === 'tkk3') return 'popup.php?name=tkk3&file=readtkk3&id=' . $did . $yr_qs;
	if ($t === 'tkk1') return 'popup2.php?name=tkk1&file=readtkk1&id=' . $did . $yr_qs;
	if ($t === 'kamsang') return 'popup.php?name=kamsang&file=readkamsang&id=' . $did . $yr_qs;
	if ($t === 'publish') return 'index.php?name=publish&file=readpublish&id=' . $did . $yr_qs;
	return '';
}

function mo_tkk1_refs_select_active_db() {
	global $db;
	if (isset($db) && is_object($db) && defined('DB_NAME') && DB_NAME !== '') {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}
	if (function_exists('__mysql_ensure_link')) {
		$lnk = __mysql_ensure_link();
		if ($lnk && defined('DB_NAME') && DB_NAME !== '') {
			@mysql_select_db(DB_NAME, $lnk);
		}
	}
}

function mo_tkk1_refs_ensure_table() {
	static $ready_db = '';
	mo_tkk1_refs_select_active_db();
	$cur_db = defined('DB_NAME') ? (string)DB_NAME : '';
	if ($ready_db !== '' && $ready_db === $cur_db) return true;
	$ok = @mysql_query("CREATE TABLE IF NOT EXISTS `web_tkk1_refs` (
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
		`tkk1_id` INT(11) NOT NULL DEFAULT 0,
		`ref_type` VARCHAR(24) NOT NULL DEFAULT '',
		`ref_doc_id` INT(11) NOT NULL DEFAULT 0,
		`ref_no` VARCHAR(120) NOT NULL DEFAULT '',
		`ref_topic` VARCHAR(500) NOT NULL DEFAULT '',
		`ref_files_json` TEXT NULL,
		`created_at` INT(11) NOT NULL DEFAULT 0,
		KEY `idx_tkk1_id` (`tkk1_id`)
	) ENGINE=MyISAM DEFAULT CHARSET=utf8");
	if ($ok) $ready_db = $cur_db;
	return (bool)$ok;
}

function mo_tkk1_ref_lookup($type, $no_raw) {
	$types = mo_tkk1_ref_types();
	$type  = strtolower(trim((string)$type));
	$no    = trim((string)$no_raw);
	if (!isset($types[$type])) {
		return array('ok' => false, 'error' => 'ไม่พบประเภททะเบียนที่เลือก');
	}
	if ($no === '') {
		return array('ok' => false, 'error' => 'กรุณากรอกเลขทะเบียนที่ต้องการอ้างถึง');
	}

	global $db;
	if (isset($db) && is_object($db)) {
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}
	$cfg = $types[$type];
	$tbl = $cfg['table'];

	// ตรวจว่าตารางมีคอลัมน์ไหนบ้าง
	$have_cols = array();
	$cres = @mysql_query("SHOW COLUMNS FROM `{$tbl}`");
	if (!$cres) {
		return array('ok' => false, 'error' => 'ไม่พบตาราง ' . $tbl . ' ในฐานข้อมูล');
	}
	while ($cr = @mysql_fetch_assoc($cres)) {
		$have_cols[strtolower($cr['Field'])] = true;
	}

	$no_esc = mysql_real_escape_string($no);
	$no_int = preg_match('/^\d+$/', $no) ? intval($no) : 0;

	$row = null;
	// 1) ค้นหาตรงตัวจาก idtabain / tabain / id ก่อน
	foreach ($cfg['num_cols'] as $col) {
		if (!isset($have_cols[$col])) continue;
		if ($col === 'id' && $no_int <= 0) continue;
		$val = ($col === 'id') ? $no_int : "'{$no_esc}'";
		$r = @mysql_query("SELECT * FROM `{$tbl}` WHERE `{$col}` = {$val} ORDER BY id DESC LIMIT 1");
		if ($r && ($f = @mysql_fetch_assoc($r))) {
			$row = $f;
			break;
		}
	}
	// 2) ถ้ายังไม่เจอ ค้นหาแบบ LIKE บน tabain (เช่น กรอก 515 แล้วใน DB เป็น 515/2569 หรือ ศธ 04292/515)
	if (!$row && isset($have_cols['tabain'])) {
		$r = @mysql_query("SELECT * FROM `{$tbl}` WHERE `tabain` LIKE '%{$no_esc}%' ORDER BY id DESC LIMIT 1");
		if ($r && ($f = @mysql_fetch_assoc($r))) {
			$row = $f;
		}
	}

	if (!$row) {
		return array('ok' => false, 'error' => "ไม่พบเลขทะเบียน \"{$no}\" ใน{$cfg['label']}");
	}

	$doc_id = intval($row['id'] ?? 0);
	$ref_no = '';
	if (!empty($row['tabain'])) $ref_no = trim((string)$row['tabain']);
	elseif (!empty($row['idtabain'])) $ref_no = trim((string)$row['idtabain']);
	else $ref_no = (string)$doc_id;

	$topic = trim(strip_tags((string)($row['topic'] ?? ($row['headline'] ?? ''))));
	$data_prefix = (defined('DATA_DIR') && DATA_DIR !== '') ? DATA_DIR : 'data';
	$folder = $cfg['folder'];

	$files = array();
	if ($type === 'tkk1') {
		$rf = @mysql_query("SELECT name, full_text FROM `web_tkk1file` WHERE tkk1_id='{$doc_id}' ORDER BY id ASC");
		if ($rf) {
			$idx = 1;
			while ($fr = @mysql_fetch_assoc($rf)) {
				$ft = trim((string)($fr['full_text'] ?? ''));
				if ($ft === '') continue;
				$lbl = trim((string)($fr['name'] ?? '')) ?: ('ไฟล์แนบ ' . $idx);
				$files[] = array('label' => $lbl, 'url' => $data_prefix . '/tkk1/' . $ft);
				$idx++;
			}
		}
	} else {
		$file_cols = array(
			'full_text'  => 'หนังสือนำ',
			'full_texts' => 'สิ่งที่ส่งมาด้วย 1',
			'full_textu' => 'สิ่งที่ส่งมาด้วย 2',
			'full_texto' => 'สิ่งที่ส่งมาด้วย 3',
		);
		foreach ($file_cols as $fc => $flbl) {
			if (!empty($row[$fc])) {
				$ft = trim((string)$row[$fc]);
				if ($ft !== '') {
					$files[] = array('label' => $flbl, 'url' => $data_prefix . '/' . $folder . '/' . $ft);
				}
			}
		}
	}

	return array(
		'ok'            => true,
		'ref_type'      => $type,
		'type_label'    => $cfg['label'],
		'doc_id'        => $doc_id,
		'ref_no'        => $ref_no,
		'display_title' => mo_tkk1_ref_display_title($type, $doc_id, $ref_no, $row['school'] ?? ''),
		'topic'         => $topic,
		'files'         => $files,
	);
}

function mo_tkk1_ref_lookup_by_id($type, $doc_id) {
	$types = mo_tkk1_ref_types();
	$type  = strtolower(trim((string)$type));
	$did   = intval($doc_id);
	if (!isset($types[$type]) || $did <= 0) return array('ok' => false);
	global $db;
	if (isset($db) && is_object($db)) $db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$cfg = $types[$type];
	$tbl = $cfg['table'];
	$r = @mysql_query("SELECT * FROM `{$tbl}` WHERE `id`={$did} LIMIT 1");
	$row = $r ? @mysql_fetch_assoc($r) : null;
	if (!$row) return array('ok' => false);

	$ref_no = !empty($row['tabain']) ? trim((string)$row['tabain']) : (!empty($row['idtabain']) ? trim((string)$row['idtabain']) : (string)$did);
	$topic  = trim(strip_tags((string)($row['topic'] ?? ($row['headline'] ?? ''))));
	$data_prefix = (defined('DATA_DIR') && DATA_DIR !== '') ? DATA_DIR : 'data';
	$folder = $cfg['folder'];
	$files = array();
	if ($type === 'tkk1') {
		$rf = @mysql_query("SELECT name, full_text FROM `web_tkk1file` WHERE tkk1_id='{$did}' ORDER BY id ASC");
		if ($rf) {
			$idx = 1;
			while ($fr = @mysql_fetch_assoc($rf)) {
				$ft = trim((string)($fr['full_text'] ?? ''));
				if ($ft === '') continue;
				$lbl = trim((string)($fr['name'] ?? '')) ?: ('ไฟล์แนบ ' . $idx);
				$files[] = array('label' => $lbl, 'url' => $data_prefix . '/tkk1/' . $ft);
				$idx++;
			}
		}
	} else {
		foreach (array('full_text'=>'หนังสือนำ','full_texts'=>'สิ่งที่ส่งมาด้วย 1','full_textu'=>'สิ่งที่ส่งมาด้วย 2','full_texto'=>'สิ่งที่ส่งมาด้วย 3') as $fc => $flbl) {
			if (!empty($row[$fc])) {
				$ft = trim((string)$row[$fc]);
				if ($ft !== '') $files[] = array('label' => $flbl, 'url' => $data_prefix . '/' . $folder . '/' . $ft);
			}
		}
	}
	return array('ok' => true, 'ref_type' => $type, 'type_label' => $cfg['label'], 'doc_id' => $did, 'ref_no' => $ref_no, 'display_title' => mo_tkk1_ref_display_title($type, $did, $ref_no, $row['school'] ?? ''), 'topic' => $topic, 'files' => $files);
}

function mo_tkk1_refs_save($tkk1_id, $ref_items_post) {
	$tid = intval($tkk1_id);
	if ($tid <= 0 || !is_array($ref_items_post) || empty($ref_items_post)) return 0;
	if (!mo_tkk1_refs_ensure_table()) return 0;

	$saved = 0;
	$seen = array();
	$now = time();
	foreach ($ref_items_post as $raw_spec) {
		$spec = trim((string)$raw_spec);
		if (!preg_match('/^([a-z0-9_]+):(\d+)$/i', $spec, $m)) continue;
		$rtype = strtolower($m[1]);
		$did   = intval($m[2]);
		$dk    = $rtype . ':' . $did;
		if ($did <= 0 || isset($seen[$dk])) continue;
		$seen[$dk] = true;

		$info = mo_tkk1_ref_lookup_by_id($rtype, $did);
		if (empty($info['ok'])) continue;

		mo_tkk1_refs_select_active_db();
		$rt_esc = mysql_real_escape_string($rtype);
		// บังคับให้อ้างถึงเรื่องเดิมได้ไม่เกิน 1 รายการต่อบันทึกข้อความ
		$dup_q = @mysql_query("SELECT id FROM `web_tkk1_refs` WHERE `tkk1_id`={$tid} AND `ref_type`='{$rt_esc}' AND `ref_doc_id`={$did} LIMIT 1");
		if ($dup_q && @mysql_num_rows($dup_q) > 0) continue;

		$files_json = json_encode($info['files'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$sql = "INSERT INTO `web_tkk1_refs` (`tkk1_id`,`ref_type`,`ref_doc_id`,`ref_no`,`ref_topic`,`ref_files_json`,`created_at`) VALUES ("
			. "{$tid},'{$rt_esc}',{$did},'"
			. mysql_real_escape_string($info['ref_no']) . "','"
			. mysql_real_escape_string($info['topic']) . "','"
			. mysql_real_escape_string((string)$files_json) . "',{$now})";
		if (@mysql_query($sql)) $saved++;
	}
	return $saved;
}

function mo_tkk1_refs_replace($tkk1_id, $ref_items_post) {
	$tid = intval($tkk1_id);
	if ($tid <= 0) return 0;
	if (!mo_tkk1_refs_ensure_table()) return 0;
	mo_tkk1_refs_select_active_db();
	@mysql_query("DELETE FROM `web_tkk1_refs` WHERE tkk1_id='{$tid}'");
	if (!is_array($ref_items_post) || empty($ref_items_post)) return 0;
	return mo_tkk1_refs_save($tid, $ref_items_post);
}

function mo_tkk1_refs_get($tkk1_id) {
	$tid = intval($tkk1_id);
	if ($tid <= 0) return array();
	if (!mo_tkk1_refs_ensure_table()) return array();
	mo_tkk1_refs_select_active_db();
	$res = @mysql_query("SELECT * FROM `web_tkk1_refs` WHERE tkk1_id='{$tid}' ORDER BY id ASC");
	$out = array();
	$seen = array();
	if ($res) {
		while ($r = @mysql_fetch_assoc($res)) {
			$dk = strtolower((string)($r['ref_type'] ?? '')) . ':' . intval($r['ref_doc_id'] ?? 0);
			if (isset($seen[$dk])) continue;
			$seen[$dk] = true;
			$files = @json_decode((string)($r['ref_files_json'] ?? '[]'), true);
			$r['files'] = is_array($files) ? $files : array();
			$out[] = $r;
		}
	}
	return $out;
}

function mo_tkk1_refs_render($tkk1_id, $thai_digits = false) {
	$rows = mo_tkk1_refs_get($tkk1_id);
	if (empty($rows)) return '';
	$types = mo_tkk1_ref_types();
	$to_num = function ($s) use ($thai_digits) {
		return ($thai_digits && function_exists('thainumDigit')) ? thainumDigit((string)$s) : (string)$s;
	};
	$html = '<div class="mo-tkk1-refs" style="margin:4px 0 2px 0; font-size:13.5px; line-height:1.55; display:flex; align-items:flex-start; gap:6px;">';
	$html .= '<div class="tkk1-ref-label" style="font-weight:bold; color:#0f172a; white-space:nowrap;">อ้างถึง :</div>';
	$html .= '<div style="flex:1; min-width:0;">';
	foreach ($rows as $idx => $r) {
		$top  = htmlspecialchars($to_num((string)($r['ref_topic'] ?? '')), ENT_QUOTES, 'UTF-8');
		$num_prefix = $to_num((string)($idx + 1)) . '. ';
		$title_raw = mo_tkk1_ref_display_title($r['ref_type'] ?? '', $r['ref_doc_id'] ?? 0, $r['ref_no'] ?? '');
		$title_txt = htmlspecialchars($to_num($title_raw), ENT_QUOTES, 'UTF-8');
		$pop_url = mo_tkk1_ref_popup_url($r['ref_type'] ?? '', $r['ref_doc_id'] ?? 0);
		$html .= '<div style="margin-bottom:' . ($idx < count($rows) - 1 ? '4px' : '0') . ';">';
		if ($pop_url !== '') {
			$pop_esc = htmlspecialchars($pop_url, ENT_QUOTES, 'UTF-8');
			$html .= $num_prefix . '<a href="' . $pop_esc . '" onclick="window.open(this.href,\'moRefPopup\',\'width=1024,height=740,scrollbars=yes,resizable=yes\');return false;" style="color:#0b5cad; font-weight:bold; text-decoration:underline;" title="คลิกเพื่อเปิดดูรายละเอียดหนังสือ">' . $title_txt . '</a>';
		} else {
			$html .= $num_prefix . '<b>' . $title_txt . '</b>';
		}
		if ($top !== '') $html .= ' เรื่อง ' . $top;
		if (!empty($r['files'])) {
			$html .= '<div style="margin-left:16px;">รายการเอกสาร : ';
			$links = array();
			foreach ($r['files'] as $f) {
				$u = htmlspecialchars((string)($f['url'] ?? ''), ENT_QUOTES, 'UTF-8');
				$l = htmlspecialchars($to_num((string)($f['label'] ?? 'ไฟล์')), ENT_QUOTES, 'UTF-8');
				$links[] = '<a href="' . $u . '" target="_blank" rel="noopener" style="color:#0b5cad; font-weight:bold; text-decoration:underline;">' . $l . '</a>';
			}
			$html .= '| ' . implode(' | ', $links) . ' |</div>';
		}
		$html .= '</div>';
	}
	$html .= '</div></div>';
	return $html;
}

// =========================================================================
// ระบบ "อ้างถึงเอกสารในระบบ" สำหรับหนังสือเวียนภายใน (tkk3)
// ใช้ตารางแยก web_tkk3_refs เพื่อไม่ชนกับ web_tkk1_refs และใช้ lookup ร่วมกันได้ 100%
// =========================================================================
function mo_tkk3_refs_ensure_table() {
	static $ready_db = '';
	mo_tkk1_refs_select_active_db();
	$cur_db = defined('DB_NAME') ? (string)DB_NAME : '';
	if ($ready_db !== '' && $ready_db === $cur_db) return true;
	$ok = @mysql_query("CREATE TABLE IF NOT EXISTS `web_tkk3_refs` (
		`id` INT(11) NOT NULL AUTO_INCREMENT PRIMARY KEY,
		`tkk3_id` INT(11) NOT NULL DEFAULT 0,
		`ref_type` VARCHAR(24) NOT NULL DEFAULT '',
		`ref_doc_id` INT(11) NOT NULL DEFAULT 0,
		`ref_no` VARCHAR(120) NOT NULL DEFAULT '',
		`ref_topic` VARCHAR(500) NOT NULL DEFAULT '',
		`ref_files_json` TEXT NULL,
		`created_at` INT(11) NOT NULL DEFAULT 0,
		KEY `idx_tkk3_id` (`tkk3_id`)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8");
	if ($ok) $ready_db = $cur_db;
	return (bool)$ok;
}

function mo_tkk3_refs_save($tkk3_id, $ref_items_post) {
	$tid = intval($tkk3_id);
	if ($tid <= 0 || !is_array($ref_items_post) || empty($ref_items_post)) return 0;
	if (!mo_tkk3_refs_ensure_table()) return 0;

	$saved = 0;
	$seen = array();
	$now = time();
	foreach ($ref_items_post as $raw_spec) {
		$spec = trim((string)$raw_spec);
		if (!preg_match('/^([a-z0-9_]+):(\d+)$/i', $spec, $m)) continue;
		$rtype = strtolower($m[1]);
		$did   = intval($m[2]);
		$dk    = $rtype . ':' . $did;
		if ($did <= 0 || isset($seen[$dk])) continue;
		$seen[$dk] = true;

		$info = mo_tkk1_ref_lookup_by_id($rtype, $did);
		if (empty($info['ok'])) continue;

		mo_tkk1_refs_select_active_db();
		$rt_esc = mysql_real_escape_string($rtype);
		$dup_q = @mysql_query("SELECT id FROM `web_tkk3_refs` WHERE `tkk3_id`={$tid} AND `ref_type`='{$rt_esc}' AND `ref_doc_id`={$did} LIMIT 1");
		if ($dup_q && @mysql_num_rows($dup_q) > 0) continue;

		$files_json = json_encode($info['files'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$sql = "INSERT INTO `web_tkk3_refs` (`tkk3_id`,`ref_type`,`ref_doc_id`,`ref_no`,`ref_topic`,`ref_files_json`,`created_at`) VALUES ("
			. "{$tid},'{$rt_esc}',{$did},'"
			. mysql_real_escape_string($info['ref_no']) . "','"
			. mysql_real_escape_string($info['topic']) . "','"
			. mysql_real_escape_string((string)$files_json) . "',{$now})";
		if (@mysql_query($sql)) $saved++;
	}
	return $saved;
}

function mo_tkk3_refs_get($tkk3_id) {
	$tid = intval($tkk3_id);
	if ($tid <= 0) return array();
	if (!mo_tkk3_refs_ensure_table()) return array();
	mo_tkk1_refs_select_active_db();
	$res = @mysql_query("SELECT * FROM `web_tkk3_refs` WHERE tkk3_id='{$tid}' ORDER BY id ASC");
	$out = array();
	$seen = array();
	if ($res) {
		while ($r = @mysql_fetch_assoc($res)) {
			$dk = strtolower((string)($r['ref_type'] ?? '')) . ':' . intval($r['ref_doc_id'] ?? 0);
			if (isset($seen[$dk])) continue;
			$seen[$dk] = true;
			$files = @json_decode((string)($r['ref_files_json'] ?? '[]'), true);
			$r['files'] = is_array($files) ? $files : array();
			$out[] = $r;
		}
	}
	return $out;
}
