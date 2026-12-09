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

	private function parseSeqInt($val): int
	{
		$s = strtr(trim((string)$val), ['๐'=>'0','๑'=>'1','๒'=>'2','๓'=>'3','๔'=>'4','๕'=>'5','๖'=>'6','๗'=>'7','๘'=>'8','๙'=>'9']);
		$s = preg_replace('/[^\d]/', '', $s);
		return ($s !== '' && $s !== null) ? (int)$s : 0;
	}

	private function parseTkk4SeqInt($idtabain, $tabain): int
	{
		$n = $this->parseSeqInt($idtabain);
		if ($n > 0) return $n;
		$t = strtr(trim((string)$tabain), ['๐'=>'0','๑'=>'1','๒'=>'2','๓'=>'3','๔'=>'4','๕'=>'5','๖'=>'6','๗'=>'7','๘'=>'8','๙'=>'9']);
		if (preg_match('/\/\D*(\d+)\s*$/', $t, $m)) {
			$n = (int)$m[1];
			if ($n > 0) return $n;
		}
		return 0;
	}

	/**
	 * 2) ทะเบียนรับหนังสือราชการ (tkk2/tabainrub)
	 */
	public function getTkk2Register(string $year, string $search, int $page, int $limit = 20): array
	{
		$stats = Database::fetchOne(
			"SELECT COUNT(*) AS cnt, MIN(NULLIF(CAST(idtabain AS UNSIGNED), 0)) AS min_no, MAX(CAST(idtabain AS UNSIGNED)) AS max_no FROM `" . TB_TKK2 . "` WHERE praphet != '0' AND year = ?",
			[$year]
		) ?: [];
		$fullTotal = (int)($stats['cnt'] ?? 0);
		$minSeq    = (int)($stats['min_no'] ?? 0);
		$maxSeq    = (int)($stats['max_no'] ?? 0);
		if ($fullTotal > 0) {
			if ($minSeq <= 0) $minSeq = 1;
			if ($maxSeq < $minSeq) $maxSeq = $fullTotal;
		}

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
		$total    = ($search === '') ? $fullTotal : (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK2 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT * FROM `" . TB_TKK2 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);

		$needSeqMap = false;
		foreach ($rows as &$r) {
			$seqVal = $this->parseSeqInt($r['idtabain'] ?? '');
			$r['_seq'] = $seqVal;
			if ($seqVal <= 0) $needSeqMap = true;
		}
		unset($r);

		if ($needSeqMap && !empty($rows)) {
			$allIds = Database::fetchAll("SELECT id FROM `" . TB_TKK2 . "` WHERE praphet != '0' AND year = ? ORDER BY id ASC", [$year]);
			$posMap = [];
			$pos = 0;
			foreach ($allIds as $ar) {
				$pos++;
				$posMap[(int)$ar['id']] = $pos;
			}
			foreach ($rows as &$r) {
				if ((int)$r['_seq'] <= 0) {
					$r['_seq'] = $posMap[(int)$r['id']] ?? 0;
				}
			}
			unset($r);
		}

		return [
			'rows'      => $rows,
			'total'     => $total,
			'page'      => $page,
			'pages'     => $pages,
			'fullTotal' => $fullTotal,
			'minSeq'    => $minSeq,
			'maxSeq'    => $maxSeq,
		];
	}

	/**
	 * 3) ทะเบียนส่งหนังสือราชการ (tkk4/tabainsent)
	 */
	public function getTkk4Register(string $year, string $search, int $page, int $limit = 20): array
	{
		$stats = Database::fetchOne(
			"SELECT COUNT(*) AS cnt, MIN(NULLIF(CAST(idtabain AS UNSIGNED), 0)) AS min_no, MAX(CAST(idtabain AS UNSIGNED)) AS max_no FROM `" . TB_TKK4 . "` WHERE praphet != '0' AND year = ?",
			[$year]
		) ?: [];
		$fullTotal = (int)($stats['cnt'] ?? 0);
		$minSeq    = (int)($stats['min_no'] ?? 0);
		$maxSeq    = (int)($stats['max_no'] ?? 0);
		if ($fullTotal > 0) {
			if ($minSeq <= 0) $minSeq = 1;
			if ($maxSeq < $minSeq) $maxSeq = $fullTotal;
		}

		$where  = ["praphet != '0'", 'year = ?'];
		$params = [$year];
		if ($search !== '') {
			$where[]  = '(idtabain LIKE ? OR tabain LIKE ? OR topic LIKE ? OR group_ska LIKE ?)';
			$like     = '%' . $search . '%';
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
			$params[] = $like;
		}
		$whereSql = implode(' AND ', $where);
		$total    = ($search === '') ? $fullTotal : (int)Database::fetchValue("SELECT COUNT(*) FROM `" . TB_TKK4 . "` WHERE {$whereSql}", $params);
		$pages    = max(1, (int)ceil($total / $limit));
		$page     = max(1, min($page, $pages));
		$offset   = ($page - 1) * $limit;

		$rows = Database::fetchAll(
			"SELECT * FROM `" . TB_TKK4 . "` WHERE {$whereSql} ORDER BY id DESC LIMIT {$limit} OFFSET {$offset}",
			$params
		);

		$needSeqMap = false;
		foreach ($rows as &$r) {
			$seqVal = $this->parseTkk4SeqInt($r['idtabain'] ?? '', $r['tabain'] ?? '');
			$r['_seq'] = $seqVal;
			if ($seqVal <= 0) $needSeqMap = true;
		}
		unset($r);

		if ($needSeqMap && !empty($rows)) {
			$allIds = Database::fetchAll("SELECT id FROM `" . TB_TKK4 . "` WHERE praphet != '0' AND year = ? ORDER BY id ASC", [$year]);
			$posMap = [];
			$pos = 0;
			foreach ($allIds as $ar) {
				$pos++;
				$posMap[(int)$ar['id']] = $pos;
			}
			foreach ($rows as &$r) {
				if ((int)$r['_seq'] <= 0) {
					$r['_seq'] = $posMap[(int)$r['id']] ?? 0;
				}
			}
			unset($r);
		}

		return [
			'rows'      => $rows,
			'total'     => $total,
			'page'      => $page,
			'pages'     => $pages,
			'fullTotal' => $fullTotal,
			'minSeq'    => $minSeq,
			'maxSeq'    => $maxSeq,
		];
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
