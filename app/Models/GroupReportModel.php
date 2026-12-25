<?php
namespace App\Models;

use App\Core\Database;

class GroupReportModel
{
	public function getWorkgroup(int $workingId): array
	{
		if ($workingId <= 0) return ['id' => 0, 'category_name' => 'กลุ่มงานของฉัน'];
		$row = Database::fetchOne("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` WHERE id = ? LIMIT 1", [$workingId]);
		return $row ?: ['id' => $workingId, 'category_name' => 'กลุ่มงานของฉัน'];
	}

	private function fetchUsersByIds(array $ids): array
	{
		$clean = [];
		foreach ($ids as $id) {
			$i = (int)$id;
			if ($i > 0) $clean[$i] = $i;
		}
		if (empty($clean)) return [];
		$in = implode(',', array_values($clean));
		$rows = Database::fetchAll("SELECT * FROM `" . TB_user . "` WHERE id IN ({$in})");
		$map = [];
		foreach ($rows as $r) $map[(int)$r['id']] = $r;
		return $map;
	}

	/** 1) บันทึกข้อความของกลุ่ม (tkk1/tabaingroup) */
	public function getTkk1Group(string $groupName, string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ['kom = ?', 'year = ?'];
		$params = [$groupName, $year];
		if ($search !== '') {
			$where[]  = 'topic LIKE ?';
			$params[] = '%' . $search . '%';
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK1 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll("SELECT * FROM `" . TB_TKK1 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $params);
		$uids = [];
		foreach ($rows as $r) {
			$uids[] = $r['posted'] ?? 0;
			$uids[] = $r['namecom'] ?? 0;
		}
		$uMap = $this->fetchUsersByIds($uids);
		foreach ($rows as &$r) {
			$au = $uMap[(int)($r['posted'] ?? 0)] ?? null;
			$info = function_exists('mo_tkk1_author_info') ? mo_tkk1_author_info($r, $au) : ['name' => $au['category_name'] ?? '-'];
			$r['_author_name']  = (string)($info['name'] ?? '-');
			$r['_handler_name'] = (string)($uMap[(int)($r['namecom'] ?? 0)]['category_name'] ?? '-');
		}
		unset($r);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/** 2) ทะเบียนรับของกลุ่ม (tkk2/tabaingroup) */
	public function getTkk2Group(int $groupId, string $year, string $search, int $page, int $limit = 20): array
	{
		$fullTotal = (int)Database::fetchValue(
			"SELECT COUNT(*) FROM `" . TB_TKK2 . "` WHERE group_ska = ? AND year = ?",
			[$groupId, $year]
		);

		$where  = ['group_ska = ?', 'year = ?'];
		$params = [$groupId, $year];
		if ($search !== '') {
			$where[]  = '(idtabain LIKE ? OR tabain LIKE ? OR topic LIKE ? OR school LIKE ?)';
			$like = '%' . $search . '%';
			$params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = ($search === '') ? $fullTotal : (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK2 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll("SELECT * FROM `" . TB_TKK2 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $params);
		if ($search === '') {
			foreach ($rows as $idx => &$r) {
				$r['_seq'] = max(1, $fullTotal - $offset - $idx);
			}
			unset($r);
		} elseif (!empty($rows)) {
			$allIds = Database::fetchAll("SELECT id FROM `" . TB_TKK2 . "` WHERE group_ska = ? AND year = ? ORDER BY id ASC", [$groupId, $year]);
			$posMap = [];
			$pos = 0;
			foreach ($allIds as $ar) {
				$pos++;
				$posMap[(int)$ar['id']] = $pos;
			}
			foreach ($rows as &$r) {
				$r['_seq'] = $posMap[(int)$r['id']] ?? 0;
			}
			unset($r);
		}

		return [
			'rows'      => $rows,
			'total'     => $total,
			'page'      => $page,
			'pages'     => $pages,
			'fullTotal' => $fullTotal,
			'minSeq'    => $fullTotal > 0 ? 1 : 0,
			'maxSeq'    => $fullTotal,
		];
	}

	/** 3) ทะเบียนส่งของกลุ่ม (tkk4/tabainsentgroup) */
	public function getTkk4Group(int $groupId, string $year, string $search, int $page, int $limit = 20): array
	{
		$fullTotal = (int)Database::fetchValue(
			"SELECT COUNT(*) FROM `" . TB_TKK4 . "` WHERE kom = ? AND year = ?",
			[$groupId, $year]
		);

		$where  = ['kom = ?', 'year = ?'];
		$params = [$groupId, $year];
		if ($search !== '') {
			$where[]  = '(idtabain LIKE ? OR tabain LIKE ? OR topic LIKE ? OR group_ska LIKE ?)';
			$like = '%' . $search . '%';
			$params[] = $like; $params[] = $like; $params[] = $like; $params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = ($search === '') ? $fullTotal : (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK4 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll("SELECT * FROM `" . TB_TKK4 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $params);
		$uids = array_map(static fn($r) => $r['posted'] ?? 0, $rows);
		$uMap = $this->fetchUsersByIds($uids);

		$posMap = [];
		if ($search !== '' && !empty($rows)) {
			$allIds = Database::fetchAll("SELECT id FROM `" . TB_TKK4 . "` WHERE kom = ? AND year = ? ORDER BY id ASC", [$groupId, $year]);
			$pos = 0;
			foreach ($allIds as $ar) {
				$pos++;
				$posMap[(int)$ar['id']] = $pos;
			}
		}

		foreach ($rows as $idx => &$r) {
			$r['_sender_name'] = (string)($uMap[(int)($r['posted'] ?? 0)]['category_name'] ?? '-');
			$r['_seq'] = ($search === '') ? max(1, $fullTotal - $offset - $idx) : ($posMap[(int)$r['id']] ?? 0);
		}
		unset($r);

		return [
			'rows'      => $rows,
			'total'     => $total,
			'page'      => $page,
			'pages'     => $pages,
			'fullTotal' => $fullTotal,
			'minSeq'    => $fullTotal > 0 ? 1 : 0,
			'maxSeq'    => $fullTotal,
		];
	}

	/** 4) หนังสือภายในของกลุ่ม (tkk3/tabaingroup) */
	public function getTkk3Group(string $groupName, string $search, int $page, int $limit = 20): array
	{
		$where  = ['namecom = ?'];
		$params = [$groupName];
		if ($search !== '') {
			$where[]  = '(topic LIKE ? OR posted LIKE ?)';
			$like = '%' . $search . '%';
			$params[] = $like; $params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK3 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll("SELECT * FROM `" . TB_TKK3 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $params);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/** 4b) หนังสือเวียนไปยังโรงเรียนของกลุ่ม (tkk8/tabaingroup) */
	public function getTkk8Group(string $groupName, string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ['namecom = ?', 'year = ?'];
		$params = [$groupName, $year];
		if ($search !== '') {
			$where[]  = '(topic LIKE ? OR posted LIKE ?)';
			$like = '%' . $search . '%';
			$params[] = $like; $params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK8 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll("SELECT * FROM `" . TB_TKK8 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $params);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/** 5) ทะเบียนคำสั่งของกลุ่ม (kamsang/kamsanggroup) */
	public function getKamsangGroup(string $groupName, string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ['kom = ?', 'year = ?'];
		$params = [$groupName, $year];
		if ($search !== '') {
			$where[]  = '(topic LIKE ? OR idtabain LIKE ?)';
			$like = '%' . $search . '%';
			$params[] = $like; $params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_KAMSANG . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll("SELECT * FROM `" . TB_KAMSANG . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $params);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/** 6) ทะเบียนไปราชการของกลุ่ม (approval/tabainratchakangroup) */
	public function getApprovalGroup(int $groupId, string $search, int $page, int $limit = 20): array
	{
		$where  = ['working = ?'];
		$params = [$groupId];
		if ($search !== '') {
			$where[]  = '(rachakan LIKE ? OR topic LIKE ? OR name LIKE ?)';
			$like = '%' . $search . '%';
			$params[] = $like; $params[] = $like; $params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_APPROVAL . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll("SELECT * FROM `" . TB_APPROVAL . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}", $params);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/** 7) สถิติการลาของกลุ่ม (tkk6/lagroup) — ลดจาก ~100+ query เหลือ 3 query! */
	public function getTkk6GroupStats(int $groupId): array
	{
		$yearla = (string)Database::fetchValue("SELECT name FROM `" . TB_YEARLA_CAT . "` ORDER BY id DESC LIMIT 1");
		$hasSort = (bool)Database::fetchOne("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'sort_order'");
		$orderBy = $hasSort
			? "(CASE WHEN sort_order > 0 THEN 0 ELSE 1 END) ASC, sort_order ASC, level ASC, id ASC"
			: "level ASC, id ASC";
		$users  = Database::fetchAll(
			"SELECT id, category_name, posit FROM `" . TB_user . "` WHERE working = ? AND status = '1' ORDER BY {$orderBy}",
			[$groupId]
		);
		if (empty($users)) {
			return ['rows' => [], 'yearla' => $yearla];
		}

		$uids = array_map(static fn($u) => (int)$u['id'], $users);
		$in   = implode(',', $uids);

		// Aggregate leave counts & days in 1 query
		$aggRows = Database::fetchAll(
			"SELECT cat,
				SUM(la = 'ป่วย') AS poi_cnt,
				SUM(CASE WHEN la = 'ป่วย' THEN numpoi ELSE 0 END) AS poi_days,
				SUM(la = 'กิจส่วนตัว') AS kit_cnt,
				SUM(CASE WHEN la = 'กิจส่วนตัว' THEN numpoi ELSE 0 END) AS kit_days,
				SUM(la = 'คลอดบุตร') AS klod_cnt,
				SUM(CASE WHEN la = 'คลอดบุตร' THEN numpoi ELSE 0 END) AS klod_days,
				SUM(la = 'พักผ่อน' AND numpoi > 0) AS rest_cnt,
				SUM(CASE WHEN la = 'พักผ่อน' THEN numpoi ELSE 0 END) AS rest_days
			FROM `" . TB_TKK6 . "`
			WHERE cat IN ({$in}) AND yearla = ? AND comment1 = 'อนุญาต'
			GROUP BY cat",
			[$yearla]
		);
		$aggMap = [];
		foreach ($aggRows as $ar) {
			$aggMap[(int)$ar['cat']] = $ar;
		}

		// Vacation entitlement (cumulative + claim) in 1 query
		$catRows = Database::fetchAll(
			"SELECT cat, cumulative, claim FROM `" . TB_TKK6_CAT . "` WHERE cat IN ({$in}) AND yearla = ?",
			[$yearla]
		);
		$catMap = [];
		foreach ($catRows as $cr) {
			$catMap[(int)$cr['cat']] = $cr;
		}

		$rows = [];
		foreach ($users as $u) {
			$uid = (int)$u['id'];
			$a   = $aggMap[$uid] ?? [];
			$c   = $catMap[$uid] ?? [];
			$restDays = (float)($a['rest_days'] ?? 0);
			$remain   = (float)($c['cumulative'] ?? 0) + (float)($c['claim'] ?? 0) - $restDays;
			$rows[] = [
				'id'        => $uid,
				'name'      => (string)($u['category_name'] ?? '-'),
				'posit'     => (string)($u['posit'] ?? ''),
				'poi_cnt'   => (int)($a['poi_cnt'] ?? 0),
				'poi_days'  => round((float)($a['poi_days'] ?? 0), 1),
				'kit_cnt'   => (int)($a['kit_cnt'] ?? 0),
				'kit_days'  => round((float)($a['kit_days'] ?? 0), 1),
				'klod_cnt'  => (int)($a['klod_cnt'] ?? 0),
				'klod_days' => round((float)($a['klod_days'] ?? 0), 1),
				'rest_cnt'  => (int)($a['rest_cnt'] ?? 0),
				'rest_days' => round($restDays, 1),
				'remain'    => round($remain, 1),
			];
		}
		return ['rows' => $rows, 'yearla' => $yearla];
	}
}
