<?php
namespace App\Models;

use App\Core\Database;

class DocumentFormModel
{
	public function getWorkgroups(?int $onlyId = null): array
	{
		$wgOrder = function_exists('mo_workgroup_order_sql') ? mo_workgroup_order_sql() : 'id ASC';
		if ($onlyId !== null && $onlyId > 0) {
			return Database::fetchAll("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` WHERE id = ? AND status = '1' ORDER BY {$wgOrder}", [$onlyId]);
		}
		return Database::fetchAll("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` WHERE status = '1' ORDER BY {$wgOrder}");
	}

	public function getGroupUsers(int $workingId): array
	{
		if ($workingId <= 0) return [];
		$userOrder = function_exists('mo_user_order_sql') ? mo_user_order_sql() : 'level ASC, id ASC';
		return Database::fetchAll("SELECT id, category_name FROM `" . TB_user . "` WHERE working = ? AND status = '1' ORDER BY {$userOrder}", [$workingId]);
	}

	public function createTkk4Number(array $data): int
	{
		// ตรวจสอบคอลัมน์ target_schools สำหรับจำปลายทางที่เลือกไว้ตอนออกเลขส่ง
		if (!Database::fetchOne("SHOW COLUMNS FROM `" . TB_TKK4 . "` LIKE 'target_schools'")) {
			try {
				Database::connection()->exec("ALTER TABLE `" . TB_TKK4 . "` ADD COLUMN `target_schools` TEXT NULL AFTER `group_ska`");
			} catch (\Throwable $e) {
				// ignore if unable to alter
			}
		}

		$last = (int)Database::fetchValue("SELECT idtabain FROM `" . TB_TKK4 . "` WHERE year = ? ORDER BY id DESC LIMIT 1", [$data['year']]);
		$nextId = $last + 1;
		$row = [
			'idtabain'  => (string)$nextId,
			'year'      => $data['year'],
			'category'  => (string)$data['category'],
			'cat'       => (string)$data['cat'],
			'praphet'   => (string)$data['praphet'],
			'tabain'    => $data['tabain'],
			'date'      => $data['date'],
			'tab'       => $data['tab'],
			'topic'     => $data['topic'],
			'kom'       => (string)$data['kom'],
			'group_ska' => $data['group_ska'],
			'posted'    => (string)$data['posted'],
			'post_date' => (string)time(),
		];
		if (isset($data['target_schools']) && Database::fetchOne("SHOW COLUMNS FROM `" . TB_TKK4 . "` LIKE 'target_schools'")) {
			$row['target_schools'] = (string)$data['target_schools'];
		}
		return Database::insert(TB_TKK4, $row);
	}

	public function createSecretSentNumber(array $data): int
	{
		$last = (int)Database::fetchValue("SELECT idtabain FROM `" . TB_SENT . "` WHERE year = ? ORDER BY id DESC LIMIT 1", [$data['year']]);
		$nextId = $last + 1;
		Database::insert(TB_SENT, [
			'idtabain'  => (string)$nextId,
			'year'      => $data['year'],
			'category'  => 'o',
			'praphet'   => (string)$data['praphet'],
			'tabain'    => $data['tabain'],
			'date'      => $data['date'],
			'topic'     => $data['topic'],
			'kom'       => $data['kom'],
			'cat'       => (string)$data['cat'],
			'posted'    => (string)$data['posted'],
			'post_date' => (string)time(),
		]);
		return $nextId;
	}

	public function createKamsangNumber(array $data): int
	{
		$last = (int)Database::fetchValue("SELECT idtabain FROM `" . TB_KAMSANG . "` WHERE year = ? ORDER BY id DESC LIMIT 1", [$data['year']]);
		$nextId = $last + 1;
		$now = (string)time();
		return Database::insert(TB_KAMSANG, [
			'idtabain'       => (string)$nextId,
			'year'           => $data['year'],
			'category'       => (string)$data['category'],
			'cate'           => (string)$data['cate'],
			'topic'          => $data['topic'],
			'date'           => $data['date'],
			'date1'          => $data['date1'],
			'kom'            => $data['kom'],
			'posted'         => $data['posted'],
			'post_date'      => $now,
			'update_date'    => $now,
			'enable_comment' => '1',
		]);
	}

	public function createSecretKamsangNumber(array $data): int
	{
		$last = (int)Database::fetchValue("SELECT idtabain FROM `" . TB_SANG . "` WHERE year = ? ORDER BY id DESC LIMIT 1", [$data['year']]);
		$nextId = $last + 1;
		$now = (string)time();
		Database::insert(TB_SANG, [
			'idtabain'       => (string)$nextId,
			'year'           => $data['year'],
			'category'       => 'o',
			'cate'           => (string)$data['cate'],
			'topic'          => $data['topic'],
			'date'           => $data['date'],
			'date1'          => $data['date1'],
			'posted'         => $data['posted'],
			'post_date'      => $now,
			'update_date'    => $now,
			'enable_comment' => '1',
		]);
		return $nextId;
	}

	public function createPublish(array $data): int
	{
		$last = (int)Database::fetchValue("SELECT idpublish FROM `" . TB_PUBLISH . "` WHERE yearpublish = ? ORDER BY id DESC LIMIT 1", [$data['yearpublish']]);
		$nextId = $last + 1;
		$now = (string)time();
		return Database::insert(TB_PUBLISH, [
			'category'       => 'o',
			'idpublish'      => (string)$nextId,
			'yearpublish'    => $data['yearpublish'],
			'tabain'         => (string)$nextId,
			'topic'          => $data['topic'],
			'date'           => $data['date'],
			'posted'         => (string)$data['posted'],
			'post_date'      => $now,
			'update_date'    => $now,
			'full_text'      => $data['full_text'] ?? '',
			'full_texts'     => $data['full_texts'] ?? '',
			'full_textu'     => $data['full_textu'] ?? '',
			'full_texto'     => $data['full_texto'] ?? '',
			'enable_comment' => '1',
		]);
	}

	public function getNextCertificateNumber(string $year): int
	{
		$last = (int)Database::fetchValue("SELECT number2 FROM `" . TB_NUMBER . "` WHERE year = ? ORDER BY id DESC LIMIT 1", [$year]);
		return $last + 1;
	}

	public function certificateNumberExists(string $year, int $number2): bool
	{
		$found = Database::fetchValue("SELECT id FROM `" . TB_NUMBER . "` WHERE number2 >= ? AND year = ? ORDER BY number2 DESC LIMIT 1", [$number2, $year]);
		return !empty($found);
	}

	public function createCertificateNumber(array $data): int
	{
		$now = (string)time();
		return Database::insert(TB_NUMBER, [
			'number1'     => (string)$data['number1'],
			'number2'     => (string)$data['number2'],
			'category'    => (string)$data['category'],
			'year'        => $data['year'],
			'topic'       => $data['topic'],
			'kom'         => $data['kom'],
			'full_text'   => $data['full_text'] ?? '',
			'posted'      => $data['posted'],
			'post_date'   => $now,
			'update_date' => $now,
		]);
	}

	public function createNumbook(array $data): int
	{
		$last   = (int)Database::fetchValue("SELECT idtabain FROM `" . TB_NUMBOOK . "` WHERE year = ? ORDER BY id DESC LIMIT 1", [$data['year']]);
		$nextId = $last + 1;
		$now    = (string)time();
		return Database::insert(TB_NUMBOOK, [
			'idtabain'    => (string)$nextId,
			'category'    => (string)$data['category'],
			'year'        => $data['year'],
			'topic'       => $data['topic'],
			'kom'         => $data['kom'],
			'posted'      => $data['posted'],
			'full_text'   => $data['full_text'] ?? '',
			'post_date'   => $now,
			'update_date' => $now,
		]);
	}

	/**
	 * ดึงรายชื่อบุคลากรสำนักงานทั้งหมดจัดกลุ่มตามกลุ่มงาน (สำหรับเลือกผู้รับ tkk3 / tkk9)
	 * @return array<int, array{id:int, name:string, members:array<int, array{id:int, name:string, posit:string}>}>
	 */
	public function getRecipientsGrouped(): array
	{
		$wgOrder = function_exists('mo_workgroup_order_sql') ? mo_workgroup_order_sql('', true) : 'id ASC';
		$wgs = Database::fetchAll("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` ORDER BY {$wgOrder}");
		$userOrder = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'level ASC, id ASC';
		$users = Database::fetchAll("SELECT id, category_name, posit, working FROM `" . TB_user . "` WHERE level > 3 AND status != '2' ORDER BY working ASC, {$userOrder}");

		$byWg = [];
		foreach ($users as $u) {
			$wid = (int)($u['working'] ?? 0);
			$byWg[$wid][] = [
				'id'    => (int)$u['id'],
				'name'  => trim((string)($u['category_name'] ?? '')),
				'posit' => trim((string)($u['posit'] ?? '')),
			];
		}

		$groups = [];
		foreach ($wgs as $w) {
			$wid = (int)$w['id'];
			if (empty($byWg[$wid])) continue;
			$groups[] = [
				'id'      => $wid,
				'name'    => trim((string)$w['category_name']),
				'members' => $byWg[$wid],
			];
		}
		return $groups;
	}

	public function createCircularDoc(string $table, string $textSubDir, array $data): int
	{
		$ts = time();
		$id = Database::insert($table, [
			'year'           => $data['year'],
			'category'       => ',' . implode(',', $data['recipients']) . ',',
			'cat'            => (string)$data['cat'],
			'topic'          => $data['topic'],
			'namecom'        => $data['namecom'],
			'posted'         => $data['posted'],
			'post_date'      => (string)$ts,
			'update_date'    => (string)$ts,
			'enable_comment' => '1',
			'full_text'      => $data['full_text'] ?? '',
			'full_texts'     => $data['full_texts'] ?? '',
			'full_textu'     => $data['full_textu'] ?? '',
			'full_texto'     => $data['full_texto'] ?? '',
		]);

		$rootDir = dirname(__DIR__, 2);
		$dataDir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
		$txtDir  = $rootDir . DIRECTORY_SEPARATOR . $dataDir . DIRECTORY_SEPARATOR . $textSubDir;
		if (!is_dir($txtDir)) @mkdir($txtDir, 0775, true);
		@file_put_contents($txtDir . DIRECTORY_SEPARATOR . $ts . '.txt', (string)($data['detail'] ?? ''));
		return $id;
	}

	public function ensureApprovalTravelColumns(): void
	{
		try {
			$cols = Database::fetchAll("SHOW COLUMNS FROM `" . TB_APPROVAL . "` WHERE Field IN ('depart_from','distance_km')");
			$have = [];
			foreach ($cols as $c) {
				$have[(string)($c['Field'] ?? '')] = true;
			}
			if (empty($have['depart_from'])) {
				Database::execute("ALTER TABLE `" . TB_APPROVAL . "` ADD COLUMN `depart_from` VARCHAR(255) NOT NULL DEFAULT ''");
			}
			if (empty($have['distance_km'])) {
				Database::execute("ALTER TABLE `" . TB_APPROVAL . "` ADD COLUMN `distance_km` VARCHAR(50) NOT NULL DEFAULT ''");
			}
		} catch (\Throwable $e) {
			// ignore if insufficient privileges; schema_upgrader handles it
		}
	}

	public function createApproval(array $data): int
	{
		$this->ensureApprovalTravelColumns();
		$personCsv = !empty($data['persons']) ? (',' . implode(',', $data['persons']) . ',') : ',,';
		return Database::insert(TB_APPROVAL, [
			'category'       => (string)$data['category'],
			'year'           => $data['year'],
			'topic'          => !empty($data['topic']) ? (string)$data['topic'] : 'ขออนุมัติไปราชการ',
			'person'         => $personCsv,
			'name'           => $data['name'],
			'working'        => (string)$data['working'],
			'rachakan'       => $data['rachakan'],
			'na'             => $data['na'],
			'date'           => $data['date'],
			'date1'          => $data['date1'],
			'day3'           => (string)$data['day3'],
			'pahana'         => $data['pahana'],
			'ao'             => $data['ao'],
			'depart_from'    => (string)($data['depart_from'] ?? ''),
			'distance_km'    => (string)($data['distance_km'] ?? ''),
			'money'          => $data['money'],
			'praman'         => $data['praman'],
			'ao2'            => $data['ao2'],
			'tabain'         => $data['tabain'],
			'comment'        => 'รอเสนอแฟ้ม',
			'edit'           => '15',
			'status'         => (string)$data['status'],
			'cat'            => (string)$data['cat'],
			'post_date'      => (string)time(),
			'enable_comment' => '1',
			'full_text'      => $data['full_text'] ?? '',
			'full_texts'     => $data['full_texts'] ?? '',
		]);
	}

	public function getLatestLeaveYear(): string
	{
		$yl = Database::fetchValue("SELECT name FROM `" . TB_YEARLA_CAT . "` ORDER BY id DESC LIMIT 1");
		return trim((string)($yl ?: (date('Y') + 543)));
	}

	public function getSchoolName(int $sangkadId): string
	{
		if ($sangkadId <= 0) return '';
		$name = Database::fetchValue("SELECT name FROM `" . TB_usersch . "` WHERE id = ? LIMIT 1", [$sangkadId]);
		return trim((string)($name ?: ''));
	}

	public function getRestEntitlement(int $uid, string $yearla): array
	{
		$cat = Database::fetchOne(
			"SELECT cumulative, claim FROM `" . TB_TKK6_CAT . "` WHERE cat = ? AND yearla = ? LIMIT 1",
			[$uid, $yearla]
		);
		$used = (float)Database::fetchValue(
			"SELECT COALESCE(SUM(numpoi), 0) FROM `" . TB_TKK6 . "` WHERE cat = ? AND yearla = ? AND la = 'พักผ่อน' AND comment1 = 'อนุญาต'",
			[$uid, $yearla]
		);
		$hasRecord = !empty($cat) && ((string)($cat['cumulative'] ?? '') !== '' || (string)($cat['claim'] ?? '') !== '');
		$total     = (float)($cat['cumulative'] ?? 0) + (float)($cat['claim'] ?? 0);
		$remain    = round($total - $used, 1);
		return [
			'has_record' => $hasRecord,
			'total'      => round($total, 1),
			'used'       => round($used, 1),
			'remain'     => $remain,
		];
	}

	public function createLeave(array $data): int
	{
		return Database::insert(TB_TKK6, [
			'category'       => (string)$data['category'],
			'yearla'         => $data['yearla'],
			'address'        => $data['address'],
			'date'           => $data['date'],
			'topic'          => $data['topic'],
			'name'           => $data['name'],
			'position'       => $data['position'],
			'kom'            => $data['kom'],
			'la'             => $data['la'],
			'numpoi'         => (string)$data['numpoi'],
			'date1'          => $data['date1'],
			'date2'          => $data['date2'],
			'reason'         => $data['reason'],
			'satanti'        => $data['satanti'],
			'tel'            => $data['tel'],
			'comment1'       => (string)($data['comment1'] ?? '1'),
			'cat'            => (string)$data['cat'],
			'post_date'      => (string)time(),
			'enable_comment' => '1',
			'full_text'      => $data['full_text'] ?? '',
		]);
	}

	public function getActiveSchools(): array
	{
		return Database::fetchAll("SELECT id, name FROM `" . TB_usersch . "` WHERE radab = '1' AND status = '1' ORDER BY name ASC");
	}

	/**
	 * ดึงรายชื่อโรงเรียนในสังกัดที่ใช้งานอยู่ จัดกลุ่มตาม TB_AMP_CAT (เหมือน addschool.php)
	 * @return array<int, array{id:int, level:string, name:string, schools:array<int, array{id:int, name:string}>}>
	 */
	public function getSchoolsGroupedByAmp(): array
	{
		$amps = Database::fetchAll("SELECT id, level, category_name FROM `" . TB_AMP_CAT . "` ORDER BY id ASC");
		$schOrder = function_exists('mo_school_order_sql') ? mo_school_order_sql() : 'id ASC';
		$schools = Database::fetchAll("SELECT id, name, address FROM `" . TB_usersch . "` WHERE status = '1' ORDER BY {$schOrder}");

		$byLevel = [];
		foreach ($schools as $s) {
			$lvl = trim((string)($s['address'] ?? ''));
			$byLevel[$lvl][] = [
				'id'   => (int)$s['id'],
				'name' => trim((string)($s['name'] ?? '')),
			];
		}

		$groups = [];
		$usedLevels = [];
		foreach ($amps as $a) {
			$lvl = trim((string)($a['level'] ?? ''));
			$usedLevels[$lvl] = true;
			$list = $byLevel[$lvl] ?? [];
			if (empty($list)) continue;
			$groups[] = [
				'id'      => (int)$a['id'],
				'level'   => $lvl,
				'name'    => trim((string)($a['category_name'] ?? '')),
				'schools' => $list,
			];
		}

		$others = [];
		foreach ($byLevel as $lvl => $list) {
			if (!isset($usedLevels[$lvl])) {
				foreach ($list as $item) {
					$others[] = $item;
				}
			}
		}
		if (!empty($others)) {
			$groups[] = [
				'id'      => 0,
				'level'   => '',
				'name'    => 'โรงเรียนในสังกัดอื่น ๆ',
				'schools' => $others,
			];
		}

		return $groups;
	}

	/**
	 * ดึงรายชื่อหน่วยงานภายนอก/สังกัดจาก TB_RADAB_CAT (จัดการได้ที่ ?name=admin&file=radab_cat)
	 * @return array<int, array{id:int, name:string}>
	 */
	public function getExternalAgencies(): array
	{
		$rows = Database::fetchAll("SELECT id, category_name FROM `" . TB_RADAB_CAT . "` ORDER BY sort ASC, id ASC");
		$out = [];
		foreach ($rows as $r) {
			$name = trim((string)($r['category_name'] ?? ''));
			if ($name === '') continue;
			$out[] = [
				'id'   => (int)$r['id'],
				'name' => $name,
			];
		}
		return $out;
	}

	public function getUserRecentApprovals(int $uid, int $limit = 15): array
	{
		$like = '%,' . $uid . ',%';
		return Database::fetchAll(
			"SELECT id, topic, rachakan, date, date1 FROM `" . TB_APPROVAL . "` WHERE cat = ? OR person LIKE ? ORDER BY id DESC LIMIT {$limit}",
			[$uid, $like]
		);
	}

	public function createSupervision(array $data): int
	{
		$ts = time();
		$id = Database::insert(TB_SUPPER, [
			'category'       => (string)$data['category'],
			'year'           => $data['year'],
			'approval_id'    => (string)$data['approval_id'],
			'topic'          => $data['topic'],
			'school'         => $data['school'],
			'laysen'         => $data['laysen'],
			'edit'           => '15',
			'posted'         => (string)$data['posted'],
			'post_date'      => (string)$ts,
			'enable_comment' => '1',
		]);

		$rootDir = dirname(__DIR__, 2);
		$dataDir = defined('DATA_DIR') ? rtrim((string)DATA_DIR, '/\\') : 'data';
		$txtDir  = $rootDir . DIRECTORY_SEPARATOR . $dataDir . DIRECTORY_SEPARATOR . 'suppertext';
		if (!is_dir($txtDir)) @mkdir($txtDir, 0775, true);
		@file_put_contents($txtDir . DIRECTORY_SEPARATOR . $ts . '.txt', (string)($data['detail'] ?? ''));
		return $id;
	}

	public function getTabainCars(): array
	{
		try {
			return Database::fetchAll("SELECT id, name FROM `" . TB_TABAINCAR . "` WHERE status='1' ORDER BY id ASC");
		} catch (\Throwable $e) {
			return [];
		}
	}

	public function getCarDrivers(): array
	{
		try {
			$cols = Database::fetchAll("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_mgr'");
			if (empty($cols)) {
				Database::execute("ALTER TABLE `" . TB_user . "` ADD COLUMN `driver_mgr` VARCHAR(5) NOT NULL DEFAULT '' AFTER `car`");
			}
			$sortCols = Database::fetchAll("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'driver_sort'");
			if (empty($sortCols)) {
				Database::execute("ALTER TABLE `" . TB_user . "` ADD COLUMN `driver_sort` INT NOT NULL DEFAULT 0 AFTER `driver_mgr`");
			}
			return Database::fetchAll(
				"SELECT id, category_name FROM `" . TB_user . "` "
				. "WHERE status='1' AND (driver_mgr='20' OR work='20') "
				. "ORDER BY (CASE WHEN driver_sort > 0 THEN 0 ELSE 1 END) ASC, driver_sort ASC, id ASC"
			);
		} catch (\Throwable $e) {
			return [];
		}
	}

	public function getActiveCarBookings(): array
	{
		try {
			$minDate = date('Y-m-d', strtotime('-7 day'));
			return Database::fetchAll(
				"SELECT id, tabain, driver, date1, time1, date2, time2, topic, comment1 "
				. "FROM `" . TB_CAR . "` "
				. "WHERE date2 >= ? AND (comment1 IS NULL OR comment1 <> 'ไม่อนุญาต') "
				. "AND (TRIM(tabain) <> '' OR TRIM(driver) <> '') "
				. "ORDER BY date1 ASC, time1 ASC",
				[$minDate]
			);
		} catch (\Throwable $e) {
			return [];
		}
	}

	private static function carDateTimeToTs(string $date, string $time, bool $isEnd = false): int
	{
		$d = trim($date);
		if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) return 0;
		$t = str_replace('.', ':', trim($time));
		if (preg_match('/^(\d{1,2}):(\d{2})/', $t, $m)) {
			$hh = str_pad((string)min(23, max(0, (int)$m[1])), 2, '0', STR_PAD_LEFT);
			$mm = str_pad((string)min(59, max(0, (int)$m[2])), 2, '0', STR_PAD_LEFT);
			return (int)strtotime("{$d} {$hh}:{$mm}:00");
		}
		return (int)strtotime($d . ($isEnd ? ' 23:59:00' : ' 00:00:00'));
	}

	public function checkCarBookingConflict(string $tabain, string $driver, string $date1, string $time1, string $date2, string $time2, int $excludeId = 0): array
	{
		$tabain = trim($tabain);
		$driver = trim($driver);
		if ($tabain === '' && $driver === '') {
			return ['ok' => true, 'type' => '', 'message' => ''];
		}
		$startTs = self::carDateTimeToTs($date1, $time1, false);
		$endTs   = self::carDateTimeToTs($date2, $time2, true);
		if ($startTs <= 0 || $endTs <= 0) {
			return ['ok' => true, 'type' => '', 'message' => ''];
		}
		if ($endTs <= $startTs) {
			return ['ok' => false, 'type' => 'time', 'message' => 'วันและเวลากลับต้องมากกว่าวันและเวลาไป'];
		}

		$rows = Database::fetchAll(
			"SELECT id, tabain, driver, date1, time1, date2, time2, topic, comment1 "
			. "FROM `" . TB_CAR . "` "
			. "WHERE date1 <= ? AND date2 >= ? AND (comment1 IS NULL OR comment1 <> 'ไม่อนุญาต')",
			[$date2, $date1]
		);

		$carHit = null;
		$drvHit = null;
		foreach ($rows as $r) {
			if ($excludeId > 0 && (int)($r['id'] ?? 0) === $excludeId) continue;
			$exStart = self::carDateTimeToTs((string)($r['date1'] ?? ''), (string)($r['time1'] ?? ''), false);
			$exEnd   = self::carDateTimeToTs((string)($r['date2'] ?? ''), (string)($r['time2'] ?? ''), true);
			if ($exStart <= 0 || $exEnd <= $exStart) continue;
			if (!($exStart < $endTs && $exEnd > $startTs)) continue;

			$rTab = trim((string)($r['tabain'] ?? ''));
			$rDrv = trim((string)($r['driver'] ?? ''));
			if ($carHit === null && $tabain !== '' && $rTab !== '' && $rTab === $tabain) {
				$carHit = $r;
			}
			if ($drvHit === null && $driver !== '' && $rDrv !== '' && $rDrv === $driver) {
				$drvHit = $r;
			}
			if ($carHit !== null && $drvHit !== null) break;
		}

		if ($carHit !== null && $drvHit !== null) {
			return [
				'ok'      => false,
				'type'    => 'both',
				'message' => "ทั้งรถยนต์ (ทะเบียน {$tabain}) และพนักงานขับรถ ({$driver}) ไม่ว่างในช่วงวันและเวลานี้ (มีรายการใช้รถวันที่ {$carHit['date1']} {$carHit['time1']} น. – {$carHit['date2']} {$carHit['time2']} น.)",
			];
		}
		if ($carHit !== null) {
			return [
				'ok'      => false,
				'type'    => 'car',
				'message' => "รถยนต์หมายเลขทะเบียน \"{$tabain}\" ไม่ว่างในช่วงวันและเวลานี้ (มีรายการใช้รถวันที่ {$carHit['date1']} {$carHit['time1']} น. – {$carHit['date2']} {$carHit['time2']} น.)",
			];
		}
		if ($drvHit !== null) {
			return [
				'ok'      => false,
				'type'    => 'driver',
				'message' => "พนักงานขับรถ \"{$driver}\" ไม่ว่างในช่วงวันและเวลานี้ (มีภารกิจวันที่ {$drvHit['date1']} {$drvHit['time1']} น. – {$drvHit['date2']} {$drvHit['time2']} น.)",
			];
		}
		return ['ok' => true, 'type' => '', 'message' => ''];
	}

	public function createCarBooking(array $data): int
	{
		$now = (string)time();
		return Database::insert(TB_CAR, [
			'year'           => $data['year'],
			'category'       => (string)$data['category'],
			'date'           => $data['date'],
			'name'           => $data['name'],
			'position'       => $data['position'],
			'kom'            => $data['kom'],
			'person'         => $data['person'],
			'topic'          => $data['topic'],
			'na'             => $data['na'],
			'num'            => (string)$data['num'],
			'date1'          => $data['date1'],
			'time1'          => $data['time1'],
			'date2'          => $data['date2'],
			'time2'          => $data['time2'],
			'sumday'         => (string)$data['sumday'],
			'tabain'         => (string)($data['tabain'] ?? ''),
			'driver'         => (string)($data['driver'] ?? ''),
			'pay'            => $data['pay'],
			'reson'          => '',
			'laysen2'        => '',
			'laysen3'        => '',
			'cat'            => (string)$data['cat'],
			'comment1'       => (string)($data['comment1'] ?? 'A'),
			'status'         => '',
			'post_date'      => $now,
			'update_date'    => $now,
			'enable_comment' => '1',
			'namecom'        => '',
			'full_text'      => $data['full_text'] ?? '',
		]);
	}
}
