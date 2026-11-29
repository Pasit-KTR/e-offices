<?php
if (preg_match("/tkk1_refs\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

function mo_tkk1_ref_types() {
	return array(
		'tkk2'    => array('label' => 'ทะเบียนรับหนังสือราชการ', 'table' => 'web_tkk2',    'folder' => 'tkk2',    'num_cols' => array('idtabain', 'tabain', 'id')),
		'tkk4'    => array('label' => 'ทะเบียนส่งหนังสือราชการ', 'table' => 'web_tkk4',    'folder' => 'tkk4',    'num_cols' => array('idtabain', 'tabain', 'id')),
		'kamsang' => array('label' => 'ทะเบียนคำสั่ง',            'table' => 'web_kamsang', 'folder' => 'kamsang', 'num_cols' => array('idtabain', 'tabain', 'id')),
		'tkk3'    => array('label' => 'ทะเบียนหนังสือเวียนภายใน', 'table' => 'web_tkk3',    'folder' => 'tkk3',    'num_cols' => array('idtabain', 'tabain', 'id')),
		'publish' => array('label' => 'ทะเบียนประกาศ',            'table' => 'web_publish', 'folder' => 'publish', 'num_cols' => array('idtabain', 'tabain', 'id')),
		'tkk1'    => array('label' => 'ทะเบียนบันทึกข้อความ',     'table' => 'web_tkk1',    'folder' => 'tkk1',    'num_cols' => array('id')),
	);
}

function mo_tkk1_ref_popup_url($ref_type, $doc_id) {
	$did = intval($doc_id);
	if ($did <= 0) return '';
	$t = strtolower(trim((string)$ref_type));
	if ($t === 'tkk2') return 'popup.php?name=tkk2&file=readtkk2&id=' . $did;
	if ($t === 'tkk4') return 'popup.php?name=tkk4&file=readtkk4&id=' . $did;
	if ($t === 'tkk3') return 'popup.php?name=tkk3&file=readtkk3&id=' . $did;
	if ($t === 'tkk1') return 'popup2.php?name=tkk1&file=readtkk1&id=' . $did;
	return '';
}

function mo_tkk1_refs_ensure_table() {
	static $ready = false;
	if ($ready) return true;
	if (function_exists('__mysql_ensure_link')) __mysql_ensure_link();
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
	if ($ok) $ready = true;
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
		'ok'         => true,
		'ref_type'   => $type,
		'type_label' => $cfg['label'],
		'doc_id'     => $doc_id,
		'ref_no'     => $ref_no,
		'topic'      => $topic,
		'files'      => $files,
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
	return array('ok' => true, 'ref_type' => $type, 'type_label' => $cfg['label'], 'doc_id' => $did, 'ref_no' => $ref_no, 'topic' => $topic, 'files' => $files);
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

		$files_json = json_encode($info['files'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
		$sql = "INSERT INTO `web_tkk1_refs` (`tkk1_id`,`ref_type`,`ref_doc_id`,`ref_no`,`ref_topic`,`ref_files_json`,`created_at`) VALUES ("
			. "{$tid},'" . mysql_real_escape_string($rtype) . "',{$did},'"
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
	@mysql_query("DELETE FROM `web_tkk1_refs` WHERE tkk1_id='{$tid}'");
	if (!is_array($ref_items_post) || empty($ref_items_post)) return 0;
	return mo_tkk1_refs_save($tid, $ref_items_post);
}

function mo_tkk1_refs_get($tkk1_id) {
	$tid = intval($tkk1_id);
	if ($tid <= 0) return array();
	if (!mo_tkk1_refs_ensure_table()) return array();
	$res = @mysql_query("SELECT * FROM `web_tkk1_refs` WHERE tkk1_id='{$tid}' ORDER BY id ASC");
	$out = array();
	if ($res) {
		while ($r = @mysql_fetch_assoc($res)) {
			$files = @json_decode((string)($r['ref_files_json'] ?? '[]'), true);
			$r['files'] = is_array($files) ? $files : array();
			$out[] = $r;
		}
	}
	return $out;
}

function mo_tkk1_refs_render($tkk1_id) {
	$rows = mo_tkk1_refs_get($tkk1_id);
	if (empty($rows)) return '';
	$types = mo_tkk1_ref_types();
	$html = '<div class="mo-tkk1-refs" style="margin:8px 0 4px 0; padding:8px 10px; border:1px solid #cbd5e1; border-radius:6px; background:#f8fafc; font-size:13.5px; line-height:1.55;">';
	$html .= '<div style="font-weight:bold; color:#0f172a; margin-bottom:4px;">อ้างถึง :</div>';
	foreach ($rows as $idx => $r) {
		$tlbl = isset($types[$r['ref_type']]['label']) ? $types[$r['ref_type']]['label'] : $r['ref_type'];
		$no   = htmlspecialchars((string)($r['ref_no'] ?? ''), ENT_QUOTES, 'UTF-8');
		$top  = htmlspecialchars((string)($r['ref_topic'] ?? ''), ENT_QUOTES, 'UTF-8');
		$title_txt = htmlspecialchars($tlbl, ENT_QUOTES, 'UTF-8') . ' เลขที่ ' . $no;
		$pop_url = mo_tkk1_ref_popup_url($r['ref_type'] ?? '', $r['ref_doc_id'] ?? 0);
		$html .= '<div style="margin-bottom:4px;">';
		if ($pop_url !== '') {
			$pop_esc = htmlspecialchars($pop_url, ENT_QUOTES, 'UTF-8');
			$html .= ($idx + 1) . '. <a href="' . $pop_esc . '" onclick="window.open(this.href,\'moRefPopup\',\'width=1024,height=740,scrollbars=yes,resizable=yes\');return false;" style="color:#0b5cad; font-weight:bold; text-decoration:underline;" title="คลิกเพื่อเปิดดูรายละเอียดหนังสือ">' . $title_txt . '</a>';
		} else {
			$html .= ($idx + 1) . '. <b>' . $title_txt . '</b>';
		}
		if ($top !== '') $html .= ' เรื่อง ' . $top;
		if (!empty($r['files'])) {
			$html .= '<div style="margin-left:16px;">รายการเอกสาร : ';
			$links = array();
			foreach ($r['files'] as $f) {
				$u = htmlspecialchars((string)($f['url'] ?? ''), ENT_QUOTES, 'UTF-8');
				$l = htmlspecialchars((string)($f['label'] ?? 'ไฟล์'), ENT_QUOTES, 'UTF-8');
				$links[] = '<a href="' . $u . '" target="_blank" rel="noopener" style="color:#0b5cad; font-weight:bold; text-decoration:underline;">' . $l . '</a>';
			}
			$html .= '| ' . implode(' | ', $links) . ' |</div>';
		}
		$html .= '</div>';
	}
	$html .= '</div>';
	return $html;
}
