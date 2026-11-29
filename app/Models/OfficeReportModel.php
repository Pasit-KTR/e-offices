<?php
namespace App\Models;

use App\Core\Database;
use App\Core\Security;

class OfficeReportModel
{
	/**
	 * @return array<int, array<string, mixed>>
	 */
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
		foreach ($rows as $r) {
			$map[(int)$r['id']] = $r;
		}
		return $map;
	}

	/**
	 * 1) ทะเบียนบันทึกข้อความ (tkk1/tabainban)
	 */
	public function getTkk1Register(string $year, string $search, int $category, int $page, int $limit = 20): array
	{
		$where  = ['year = ?'];
		$params = [$year];
		if ($category > 0) {
			$where[]  = 'category = ?';
			$params[] = $category;
		}
		if ($search !== '') {
			$where[]  = '(topic LIKE ? OR kom LIKE ?)';
			$params[] = '%' . $search . '%';
			$params[] = '%' . $search . '%';
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK1 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT * FROM `" . TB_TKK1 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);

		$userIds = [];
		foreach ($rows as $r) {
			$userIds[] = $r['posted'] ?? 0;
			$userIds[] = $r['namecom'] ?? 0;
		}
		$userMap = $this->fetchUsersByIds($userIds);

		foreach ($rows as &$r) {
			$au = $userMap[(int)($r['posted'] ?? 0)] ?? null;
			$authorInfo = function_exists('mo_tkk1_author_info') ? mo_tkk1_author_info($r, $au) : ['name' => $au['category_name'] ?? '-'];
			$r['_author_name']  = (string)($authorInfo['name'] ?? '-');
			$r['_handler_name'] = (string)($userMap[(int)($r['namecom'] ?? 0)]['category_name'] ?? '-');
		}
		unset($r);

		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/**
	 * 2) ทะเบียนรับหนังสือราชการ (tkk2/tabainrub)
	 */
	public function getTkk2Register(string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ["praphet != '0'", 'year = ?'];
		$params = [$year];
		if ($search !== '') {
			$where[]  = '(tabain LIKE ? OR topic LIKE ? OR school LIKE ? OR idtabain LIKE ?)';
			$like     = '%' . $search . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK2 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT * FROM `" . TB_TKK2 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/**
	 * 3) ทะเบียนส่งหนังสือราชการ (tkk4/tabainsent)
	 */
	public function getTkk4Register(string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ["praphet != '0'", 'year = ?'];
		$params = [$year];
		if ($search !== '') {
			$where[]  = '(tabain LIKE ? OR topic LIKE ? OR group_ska LIKE ?)';
			$like     = '%' . $search . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK4 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT * FROM `" . TB_TKK4 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/**
	 * 4) ทะเบียนคำสั่ง (kamsang/tabainkamsang)
	 */
	public function getKamsangRegister(string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ['year = ?'];
		$params = [$year];
		if ($search !== '') {
			$where[]  = '(topic LIKE ? OR idtabain LIKE ? OR kom LIKE ?)';
			$like     = '%' . $search . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_KAMSANG . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT * FROM `" . TB_KAMSANG . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	/**
	 * 5) ทะเบียนประกาศ (publish/tabainpublish)
	 */
	public function getPublishRegister(string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ['1=1'];
		$params = [];
		if ($year !== '') {
			$where[]  = "(yearpublish = ? OR yearpublish = '' OR yearpublish IS NULL)";
			$params[] = $year;
		}
		if ($search !== '') {
			$where[]  = '(topic LIKE ? OR tabain LIKE ?)';
			$like     = '%' . $search . '%';
			$params[] = $like;
			$params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_PUBLISH . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT id, tabain, topic, post_date, posted, full_text, full_texts, full_textu, full_texto, date, UNIX_TIMESTAMP(date) AS date2 FROM `" . TB_PUBLISH . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);
		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}

	public function getPublishById(int $id): ?array
	{
		if ($id <= 0) return null;
		$row = Database::fetchOne(
			"SELECT id, tabain, yearpublish, topic, date, UNIX_TIMESTAMP(date) AS date2, post_date, posted, full_text, full_texts, full_textu, full_texto FROM `" . TB_PUBLISH . "` WHERE id = ? LIMIT 1",
			[$id]
		);
		if (!$row) return null;
		$poster = null;
		if (!empty($row['posted'])) {
			$poster = Database::fetchOne("SELECT category_name, posit FROM `" . TB_user . "` WHERE id = ? LIMIT 1", [(int)$row['posted']]);
		}
		$row['_poster_name'] = (string)($poster['category_name'] ?? '-');
		return $row;
	}

	/**
	 * 6) ทะเบียนไปราชการสำนักงาน (approval/tabainratchakan)
	 */
	public function getApprovalRegister(string $year, string $search, int $page, int $limit = 20): array
	{
		$where  = ["year = ?", "status = '1'", "comment = 'อนุมัติ'"];
		$params = [$year];
		if ($search !== '') {
			$where[]  = '(rachakan LIKE ? OR name LIKE ?)';
			$like     = '%' . $search . '%';
			$params[] = $like;
			$params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_APPROVAL . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT * FROM `" . TB_APPROVAL . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);
		foreach ($rows as &$r) {
			$req = function_exists('mo_approval_requester_info') ? mo_approval_requester_info($r, null) : ['name' => $r['name'] ?? '-'];
			$r['_requester_name'] = (string)($req['name'] ?? ($r['name'] ?? '-'));
		}
		unset($r);

		return ['rows' => $rows, 'total' => $total, 'page' => $page, 'pages' => $pages];
	}
}
