<?php
if (preg_match("/doc_snapshot\.in\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

/**
 * Universal Document Snapshot (web_doc_snapshot)
 * ล็อกชื่อ ตำแหน่ง สังกัด และไฟล์ลายเซ็นของเจ้าของเรื่อง / ผู้ตรวจสอบ / ผู้รับมอบงาน
 * สำหรับเอกสารหลักทุกโมดูลที่ยังไม่มีตาราง snapshot เฉพาะ:
 *   - web_tkk6    (applicant=cat, checker=laysen2, delegate=reason เมื่อ la='พักผ่อน')
 *   - web_tkknola (applicant=cat)
 *   - web_car     (requester=cat)
 *   - web_supper  (author=posted)
 * Additive-only 100% ไม่แก้ไขคอลัมน์เดิมของฐานข้อมูล myoffice
 */

$GLOBALS['__MO_DOC_SNAP_ERR']       = '';
$GLOBALS['__MO_DOC_SNAP_CACHE']     = array();
$GLOBALS['__MO_DOC_SNAP_PRELOADED'] = array();

function mo_doc_snapshot_registry() {
	return array(
		'web_tkk6' => array(
			'label' => 'ใบขออนุญาตลา (tkk6)',
			'roles' => array(
				'applicant' => array('col' => 'cat',     'cond' => ''),
				'checker'   => array('col' => 'laysen2', 'cond' => ''),
				'delegate'  => array('col' => 'reason',  'cond' => "la='พักผ่อน'"),
			),
		),
		'web_tkknola' => array(
			'label' => 'ใบขอยกเลิกวันลา (tkknola)',
			'roles' => array(
				'applicant' => array('col' => 'cat', 'cond' => ''),
			),
		),
		'web_car' => array(
			'label' => 'ใบขอจองรถยนต์ (car)',
			'roles' => array(
				'requester'  => array('col' => 'cat',     'cond' => ''),
				'group_head' => array('col' => 'laysen3', 'cond' => ''),
				'checker'    => array('col' => 'laysen2', 'cond' => ''),
			),
		),
		'web_supper' => array(
			'label' => 'บันทึกนิเทศติดตาม (supper)',
			'roles' => array(
				'author' => array('col' => 'posted', 'cond' => ''),
			),
		),
	);
}

function mo_doc_ensure_snapshot_schema() {
	static $ready_db = '';
	$cur_db = defined('DB_NAME') ? (string)DB_NAME : '';
	if ($ready_db !== '' && $ready_db === $cur_db) return true;

	$link = function_exists('mo_tkk1_snap_db_connect') ? mo_tkk1_snap_db_connect() : null;
	if (!$link) {
		$GLOBALS['__MO_DOC_SNAP_ERR'] = (string)($GLOBALS['__MO_TKK1_SNAP_ERR'] ?? 'Cannot connect to MySQL');
		return false;
	}

	$sql = "CREATE TABLE IF NOT EXISTS `web_doc_snapshot` ("
		. "`id` INT NOT NULL AUTO_INCREMENT,"
		. "`doc_table` VARCHAR(64) NOT NULL DEFAULT '',"
		. "`doc_id` INT NOT NULL DEFAULT 0,"
		. "`role_key` VARCHAR(32) NOT NULL DEFAULT '',"
		. "`user_id` INT NOT NULL DEFAULT 0,"
		. "`actor_name` VARCHAR(255) NOT NULL DEFAULT '',"
		. "`actor_posit` VARCHAR(255) NOT NULL DEFAULT '',"
		. "`actor_school` VARCHAR(255) NOT NULL DEFAULT '',"
		. "`actor_working` VARCHAR(50) NOT NULL DEFAULT '',"
		. "`actor_work` VARCHAR(50) NOT NULL DEFAULT '',"
		. "`actor_level` VARCHAR(50) NOT NULL DEFAULT '',"
		. "`laysen_file` VARCHAR(120) NOT NULL DEFAULT '',"
		. "`snapped_at` INT NOT NULL DEFAULT 0,"
		. "PRIMARY KEY (`id`),"
		. "UNIQUE KEY `uniq_doc_role` (`doc_table`, `doc_id`, `role_key`),"
		. "KEY `idx_doc_lookup` (`doc_table`, `doc_id`),"
		. "KEY `idx_doc_user` (`user_id`)"
		. ") ENGINE=MyISAM DEFAULT CHARSET=utf8";

	if (!@mysql_query($sql)) {
		$GLOBALS['__MO_DOC_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	$GLOBALS['__MO_DOC_SNAP_ERR'] = '';
	$ready_db = $cur_db;
	return true;
}

function mo_doc_save_snapshot($doc_table, $doc_id, $role_key, $user_id, $overwrite = false) {
	$tbl = strtolower(trim((string)$doc_table));
	$did = intval($doc_id);
	$rk  = trim((string)$role_key);
	$uid = intval(preg_replace('/[^0-9]/', '', (string)$user_id));
	if ($tbl === '' || $did <= 0 || $rk === '' || $uid <= 0) return false;

	$reg = mo_doc_snapshot_registry();
	if (!isset($reg[$tbl]) || !isset($reg[$tbl]['roles'][$rk])) return false;
	if (!mo_doc_ensure_snapshot_schema()) return false;

	$tbl_e = mysql_real_escape_string($tbl);
	$rk_e  = mysql_real_escape_string($rk);

	if (!$overwrite) {
		$q_ex = @mysql_query("SELECT id, laysen_file FROM `web_doc_snapshot` WHERE doc_table='{$tbl_e}' AND doc_id='{$did}' AND role_key='{$rk_e}' LIMIT 1");
		if ($q_ex && ($ex = mysql_fetch_assoc($q_ex))) {
			if (trim((string)($ex['laysen_file'] ?? '')) === '') {
				$snap_f = function_exists('mo_tkk1_snapshot_signature') ? mo_tkk1_snapshot_signature($uid) : '';
				if ($snap_f !== '') {
					@mysql_query("UPDATE `web_doc_snapshot` SET laysen_file='" . mysql_real_escape_string($snap_f) . "' WHERE id='" . intval($ex['id']) . "'");
				}
			}
			return true;
		}
	}

	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$qu = @mysql_query("SELECT id, category_name, posit, school, working, work, level FROM `{$user_tbl}` WHERE id='{$uid}' LIMIT 1");
	$u  = $qu ? mysql_fetch_assoc($qu) : null;
	if (!$u) return false;

	$snap_file = function_exists('mo_tkk1_snapshot_signature') ? mo_tkk1_snapshot_signature($uid) : '';
	$now       = time();
	$verb      = $overwrite ? 'REPLACE INTO' : 'INSERT IGNORE INTO';
	$sql = $verb . " `web_doc_snapshot` "
		. "(doc_table, doc_id, role_key, user_id, actor_name, actor_posit, actor_school, actor_working, actor_work, actor_level, laysen_file, snapped_at) VALUES ("
		. "'{$tbl_e}', '{$did}', '{$rk_e}', '{$uid}', "
		. "'" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', "
		. "'" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', "
		. "'" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', "
		. "'" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', "
		. "'" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', "
		. "'" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', "
		. "'" . mysql_real_escape_string($snap_file) . "', '{$now}')";

	if (!@mysql_query($sql)) {
		$GLOBALS['__MO_DOC_SNAP_ERR'] = mysql_errno() . ': ' . mysql_error();
		return false;
	}
	unset($GLOBALS['__MO_DOC_SNAP_CACHE'][$tbl][$did]);
	unset($GLOBALS['__MO_DOC_SNAP_PRELOADED'][$tbl][$did]);
	return true;
}

function mo_doc_capture_row_snapshots($doc_table, $doc_id, $row_data, $overwrite = false) {
	$tbl = strtolower(trim((string)$doc_table));
	$did = intval($doc_id);
	if ($tbl === '' || $did <= 0 || !is_array($row_data)) return;

	$reg = mo_doc_snapshot_registry();
	if (!isset($reg[$tbl])) return;

	foreach ($reg[$tbl]['roles'] as $rk => $rcfg) {
		$col = $rcfg['col'];
		if (!array_key_exists($col, $row_data)) continue;
		$uid = intval(preg_replace('/[^0-9]/', '', (string)$row_data[$col]));
		if ($uid <= 0) continue;
		if ($tbl === 'web_tkk6' && $rk === 'delegate') {
			$la_v = trim((string)($row_data['la'] ?? ''));
			if ($la_v !== '' && $la_v !== 'พักผ่อน') continue;
			if ($la_v === '') {
				$qla = @mysql_query("SELECT la FROM `web_tkk6` WHERE id='{$did}' LIMIT 1");
				$rla = $qla ? mysql_fetch_assoc($qla) : null;
				if (!$rla || trim((string)($rla['la'] ?? '')) !== 'พักผ่อน') continue;
			}
		}
		mo_doc_save_snapshot($tbl, $did, $rk, $uid, $overwrite);
	}
}

function mo_doc_backfill_user_snapshots($user_id) {
	$uid = intval(preg_replace('/[^0-9]/', '', (string)$user_id));
	if ($uid <= 0) return 0;
	if (!mo_doc_ensure_snapshot_schema()) return 0;

	$count = 0;
	$reg   = mo_doc_snapshot_registry();
	foreach ($reg as $tbl => $cfg) {
		$q_chk = @mysql_query("SHOW TABLES LIKE '" . mysql_real_escape_string($tbl) . "'");
		if (!$q_chk || mysql_num_rows($q_chk) === 0) continue;

		foreach ($cfg['roles'] as $rk => $rcfg) {
			$col  = $rcfg['col'];
			$cond = $rcfg['cond'] !== '' ? (" AND " . $rcfg['cond']) : '';
			$rk_e = mysql_real_escape_string($rk);
			$tbl_e = mysql_real_escape_string($tbl);
			$sql = "SELECT d.id FROM `{$tbl}` d "
				. "LEFT JOIN `web_doc_snapshot` s ON s.doc_table='{$tbl_e}' AND s.doc_id=d.id AND s.role_key='{$rk_e}' "
				. "WHERE d.`{$col}`='{$uid}'{$cond} AND (s.id IS NULL OR s.laysen_file='')";
			$q = @mysql_query($sql);
			while ($q && ($row = mysql_fetch_assoc($q))) {
				if (mo_doc_save_snapshot($tbl, intval($row['id']), $rk, $uid, false)) {
					$count++;
				}
			}
		}
	}
	return $count;
}

function mo_doc_backfill_all_snapshots() {
	$res = array('ok' => false, 'created' => 0, 'updated_sig' => 0, 'tables' => array(), 'error' => '');
	if (!mo_doc_ensure_snapshot_schema()) {
		$res['error'] = (string)($GLOBALS['__MO_DOC_SNAP_ERR'] ?? 'Schema error');
		return $res;
	}

	$reg = mo_doc_snapshot_registry();
	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$u_cache = array();
	$qu_all = @mysql_query("SELECT id, category_name, posit, school, working, work, level FROM `{$user_tbl}`");
	while ($qu_all && ($ur = mysql_fetch_assoc($qu_all))) {
		$u_cache[intval($ur['id'])] = $ur;
	}
	$sig_cache = array();
	$now = time();

	foreach ($reg as $tbl => $cfg) {
		$q_chk = @mysql_query("SHOW TABLES LIKE '" . mysql_real_escape_string($tbl) . "'");
		if (!$q_chk || mysql_num_rows($q_chk) === 0) continue;
		$tbl_e = mysql_real_escape_string($tbl);
		$t_created = 0;

		foreach ($cfg['roles'] as $rk => $rcfg) {
			$col   = $rcfg['col'];
			$cond  = $rcfg['cond'] !== '' ? (" AND d." . $rcfg['cond']) : '';
			$rk_e  = mysql_real_escape_string($rk);
			$sql = "SELECT d.id, d.`{$col}` AS uid, s.id AS sid, IFNULL(s.laysen_file,'') AS snap_laysen "
				. "FROM `{$tbl}` d "
				. "LEFT JOIN `web_doc_snapshot` s ON s.doc_table='{$tbl_e}' AND s.doc_id=d.id AND s.role_key='{$rk_e}' "
				. "WHERE d.`{$col}` REGEXP '^[0-9]+$' AND CAST(d.`{$col}` AS UNSIGNED) > 0{$cond} "
				. "AND (s.id IS NULL OR s.laysen_file='')";
			$q = @mysql_query($sql);
			while ($q && ($row = mysql_fetch_assoc($q))) {
				$did = intval($row['id']);
				$uid = intval($row['uid']);
				if ($uid <= 0 || !isset($u_cache[$uid])) continue;
				if (!array_key_exists($uid, $sig_cache)) {
					$sig_cache[$uid] = function_exists('mo_tkk1_snapshot_signature') ? mo_tkk1_snapshot_signature($uid) : '';
				}
				$snap_f = $sig_cache[$uid];
				if (empty($row['sid'])) {
					$u = $u_cache[$uid];
					$ins = "INSERT IGNORE INTO `web_doc_snapshot` "
						. "(doc_table, doc_id, role_key, user_id, actor_name, actor_posit, actor_school, actor_working, actor_work, actor_level, laysen_file, snapped_at) VALUES ("
						. "'{$tbl_e}', '{$did}', '{$rk_e}', '{$uid}', "
						. "'" . mysql_real_escape_string((string)($u['category_name'] ?? '')) . "', "
						. "'" . mysql_real_escape_string((string)($u['posit'] ?? '')) . "', "
						. "'" . mysql_real_escape_string((string)($u['school'] ?? '')) . "', "
						. "'" . mysql_real_escape_string((string)($u['working'] ?? '')) . "', "
						. "'" . mysql_real_escape_string((string)($u['work'] ?? '')) . "', "
						. "'" . mysql_real_escape_string((string)($u['level'] ?? '')) . "', "
						. "'" . mysql_real_escape_string($snap_f) . "', '{$now}')";
					if (@mysql_query($ins)) {
						$res['created']++;
						$t_created++;
					}
				} elseif ((string)$row['snap_laysen'] === '' && $snap_f !== '') {
					if (@mysql_query("UPDATE `web_doc_snapshot` SET laysen_file='" . mysql_real_escape_string($snap_f) . "' WHERE id='" . intval($row['sid']) . "'")) {
						$res['updated_sig']++;
					}
				}
			}
		}
		$res['tables'][$tbl] = $t_created;
	}

	$GLOBALS['__MO_DOC_SNAP_CACHE']     = array();
	$GLOBALS['__MO_DOC_SNAP_PRELOADED'] = array();
	$res['ok'] = true;
	return $res;
}

function mo_doc_snapshot_stats() {
	$out = array('total' => 0, 'snapped' => 0, 'missing' => 0, 'tables' => array());
	if (!mo_doc_ensure_snapshot_schema()) return $out;

	$reg = mo_doc_snapshot_registry();
	$user_tbl = defined('TB_user') ? TB_user : 'web_user';

	foreach ($reg as $tbl => $cfg) {
		$q_chk = @mysql_query("SHOW TABLES LIKE '" . mysql_real_escape_string($tbl) . "'");
		if (!$q_chk || mysql_num_rows($q_chk) === 0) continue;
		$tbl_e = mysql_real_escape_string($tbl);
		$t_tot = 0;
		$t_snp = 0;
		foreach ($cfg['roles'] as $rk => $rcfg) {
			$col  = $rcfg['col'];
			$cond = $rcfg['cond'] !== '' ? (" AND d." . $rcfg['cond']) : '';
			$rk_e = mysql_real_escape_string($rk);
			$qt = @mysql_query("SELECT COUNT(*) AS c FROM `{$tbl}` d INNER JOIN `{$user_tbl}` u ON u.id = CAST(d.`{$col}` AS UNSIGNED) WHERE d.`{$col}` REGEXP '^[0-9]+$' AND CAST(d.`{$col}` AS UNSIGNED) > 0{$cond}");
			$rt = $qt ? mysql_fetch_assoc($qt) : null;
			$t_tot += intval($rt['c'] ?? 0);

			$qs = @mysql_query("SELECT COUNT(*) AS c FROM `web_doc_snapshot` WHERE doc_table='{$tbl_e}' AND role_key='{$rk_e}'");
			$rs = $qs ? mysql_fetch_assoc($qs) : null;
			$t_snp += intval($rs['c'] ?? 0);
		}
		if ($t_snp > $t_tot) $t_snp = $t_tot;
		$out['tables'][$tbl] = array(
			'label'   => $cfg['label'],
			'total'   => $t_tot,
			'snapped' => $t_snp,
			'missing' => max(0, $t_tot - $t_snp),
		);
		$out['total']   += $t_tot;
		$out['snapped'] += $t_snp;
	}
	$out['missing'] = max(0, $out['total'] - $out['snapped']);
	return $out;
}

function mo_doc_actor_info($doc_table, $doc_id, $role_key, $fallback_user = null) {
	$tbl = strtolower(trim((string)$doc_table));
	$did = intval($doc_id);
	$rk  = trim((string)$role_key);

	$snapRow = null;
	if ($tbl !== '' && $did > 0 && $rk !== '') {
		if (!isset($GLOBALS['__MO_DOC_SNAP_PRELOADED'][$tbl][$did])) {
			$GLOBALS['__MO_DOC_SNAP_PRELOADED'][$tbl][$did] = true;
			$GLOBALS['__MO_DOC_SNAP_CACHE'][$tbl][$did] = array();
			if (mo_doc_ensure_snapshot_schema()) {
				$tbl_e = mysql_real_escape_string($tbl);
				$q = @mysql_query("SELECT * FROM `web_doc_snapshot` WHERE doc_table='{$tbl_e}' AND doc_id='{$did}'");
				while ($q && ($r = mysql_fetch_assoc($q))) {
					$GLOBALS['__MO_DOC_SNAP_CACHE'][$tbl][$did][(string)$r['role_key']] = $r;
				}
			}
		}
		if (isset($GLOBALS['__MO_DOC_SNAP_CACHE'][$tbl][$did][$rk])) {
			$snapRow = $GLOBALS['__MO_DOC_SNAP_CACHE'][$tbl][$did][$rk];
		}
	}

	$fu = is_array($fallback_user) ? $fallback_user : array();
	$uid = is_array($snapRow) ? intval($snapRow['user_id'] ?? 0) : intval($fu['id'] ?? 0);

	$laysen = '';
	if (is_array($snapRow) && trim((string)($snapRow['laysen_file'] ?? '')) !== '') {
		$cand = trim((string)$snapRow['laysen_file']);
		if (is_file('laysen/' . $cand)) {
			$laysen = $cand;
		}
	}
	if ($laysen === '' && $uid > 0 && is_file('laysen/' . $uid . '.jpg')) {
		$laysen = $uid . '.jpg';
	}

	if (is_array($snapRow)) {
		return array(
			'id'       => $uid,
			'name'     => trim((string)($snapRow['actor_name'] ?? ($fu['category_name'] ?? ''))),
			'posit'    => trim((string)($snapRow['actor_posit'] ?? ($fu['posit'] ?? ''))),
			'school'   => trim((string)($snapRow['actor_school'] ?? ($fu['school'] ?? ''))),
			'working'  => trim((string)($snapRow['actor_working'] ?? ($fu['working'] ?? ''))),
			'work'     => trim((string)($snapRow['actor_work'] ?? ($fu['work'] ?? ''))),
			'level'    => trim((string)($snapRow['actor_level'] ?? ($fu['level'] ?? ''))),
			'laysen'   => $laysen,
			'has_snap' => true,
		);
	}

	return array(
		'id'       => $uid,
		'name'     => trim((string)($fu['category_name'] ?? '')),
		'posit'    => trim((string)($fu['posit'] ?? '')),
		'school'   => trim((string)($fu['school'] ?? '')),
		'working'  => trim((string)($fu['working'] ?? '')),
		'work'     => trim((string)($fu['work'] ?? '')),
		'level'    => trim((string)($fu['level'] ?? '')),
		'laysen'   => $laysen,
		'has_snap' => false,
	);
}
