<?php
mo_require_any_login();

$years_all = function_exists('mo_visible_years_list')
	? mo_visible_years_list()
	: (function_exists('mo_years_list') ? mo_years_list() : array(MO_ACTIVE_YEAR => array('db' => DB_NAME, 'data_dir' => DATA_DIR)));
$q_text = trim((string)($_REQUEST['q'] ?? ''));
$sel_year = trim((string)($_REQUEST['y'] ?? 'all'));
if ($sel_year !== 'all' && !isset($years_all[$sel_year])) {
	$sel_year = 'all';
}
$sel_type = trim((string)($_REQUEST['type'] ?? 'all'));
$allowed_types = array('all', 'tkk1', 'tkk2', 'tkk4', 'tkk9', 'number');
if (!in_array($sel_type, $allowed_types, true)) {
	$sel_type = 'all';
}

$cur_user_id = 0;
$cur_user_name = '';
$is_admin = !empty($_SESSION['admin_user']);
if (!empty($_SESSION['user_user'])) {
	$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	$res_u = $db->select_query("SELECT id, category_name FROM " . TB_user . " WHERE username='" . mysql_real_escape_string((string)$_SESSION['user_user']) . "' LIMIT 1");
	$u_row = $res_u ? $db->fetch($res_u) : array();
	$cur_user_id = intval($u_row['id'] ?? 0);
	$cur_user_name = trim((string)($u_row['category_name'] ?? ''));
}

$results = array();
$searched_years = array();

if ($q_text !== '' && mb_strlen($q_text, 'UTF-8') >= 2) {
	$target_years = ($sel_year === 'all') ? $years_all : array($sel_year => $years_all[$sel_year]);
	$per_table_limit = 20;

	foreach ($target_years as $yr => $ycfg) {
		$y_db = trim((string)($ycfg['db'] ?? ''));
		if ($y_db === '') continue;
		$y_user = !empty($ycfg['db_user']) ? (string)$ycfg['db_user'] : DB_USERNAME;
		$y_pass = isset($ycfg['db_pass']) && $ycfg['db_pass'] !== '' ? (string)$ycfg['db_pass'] : DB_PASSWORD;
		$y_data = !empty($ycfg['data_dir']) ? rtrim((string)$ycfg['data_dir'], '/') : 'data';

		$conn = @mysqli_connect(DB_HOST, $y_user, $y_pass, $y_db);
		if (!$conn) continue;
		@mysqli_set_charset($conn, 'utf8');
		$searched_years[] = (string)$yr;
		$q_esc = mysqli_real_escape_string($conn, $q_text);
		$sw = ((string)$yr !== (string)MO_ACTIVE_YEAR) ? '&yr=' . urlencode((string)$yr) : '';

		// 1) บันทึกข้อความ (tkk1)
		if ($sel_type === 'all' || $sel_type === 'tkk1') {
			$rs = @mysqli_query($conn, "SELECT id, topic, kom, post_date FROM " . TB_TKK1 . " WHERE topic LIKE '%{$q_esc}%' OR kom LIKE '%{$q_esc}%' ORDER BY id DESC LIMIT {$per_table_limit}");
			while ($rs && ($r = mysqli_fetch_assoc($rs))) {
				$results[] = array(
					'year'  => (string)$yr,
					'type'  => 'บันทึกข้อความ',
					'badge' => 'primary',
					'ref'   => (string)($r['kom'] ?? ''),
					'topic' => (string)($r['topic'] ?? ''),
					'date'  => intval($r['post_date'] ?? 0),
					'url'   => 'popup.php?name=tkk1&file=readtkk1&id=' . intval($r['id']) . $sw,
				);
			}
		}

		// 2) หนังสือรับ (tkk2)
		if ($sel_type === 'all' || $sel_type === 'tkk2') {
			$rs = @mysqli_query($conn, "SELECT id, tabain, topic, school, post_date FROM " . TB_TKK2 . " WHERE topic LIKE '%{$q_esc}%' OR tabain LIKE '%{$q_esc}%' OR school LIKE '%{$q_esc}%' ORDER BY id DESC LIMIT {$per_table_limit}");
			while ($rs && ($r = mysqli_fetch_assoc($rs))) {
				$results[] = array(
					'year'  => (string)$yr,
					'type'  => 'หนังสือรับ',
					'badge' => 'success',
					'ref'   => trim((string)($r['tabain'] ?? '') . ' ' . (string)($r['school'] ?? '')),
					'topic' => (string)($r['topic'] ?? ''),
					'date'  => intval($r['post_date'] ?? 0),
					'url'   => 'popup.php?name=tkk2&file=readtkk2_2&id=' . intval($r['id']) . $sw,
				);
			}
		}

		// 3) หนังสือส่ง (tkk4)
		if ($sel_type === 'all' || $sel_type === 'tkk4') {
			$rs = @mysqli_query($conn, "SELECT id, tabain, topic, group_ska, post_date FROM " . TB_TKK4 . " WHERE topic LIKE '%{$q_esc}%' OR tabain LIKE '%{$q_esc}%' OR group_ska LIKE '%{$q_esc}%' ORDER BY id DESC LIMIT {$per_table_limit}");
			while ($rs && ($r = mysqli_fetch_assoc($rs))) {
				$results[] = array(
					'year'  => (string)$yr,
					'type'  => 'หนังสือส่ง',
					'badge' => 'info',
					'ref'   => trim((string)($r['tabain'] ?? '') . ' ' . (string)($r['group_ska'] ?? '')),
					'topic' => (string)($r['topic'] ?? ''),
					'date'  => intval($r['post_date'] ?? 0),
					'url'   => 'popup.php?name=tkk4&file=' . ((!empty($_SESSION['usersch_user']) && empty($_SESSION['user_user']) && empty($_SESSION['admin_user'])) ? 'readtkk4_2' : 'readtkk4_1') . '&id=' . intval($r['id']) . $sw,
				);
			}
		}

		// 4) เอกสารส่วนบุคคล (tkk9) — กรองเฉพาะที่ผู้ใช้มีสิทธิ์ดู
		if (($sel_type === 'all' || $sel_type === 'tkk9') && ($is_admin || $cur_user_id > 0)) {
			$priv_sql = $is_admin
				? '1=1'
				: "(category LIKE '%," . intval($cur_user_id) . ",%' OR posted='" . mysqli_real_escape_string($conn, $cur_user_name) . "')";
			$rs = @mysqli_query($conn, "SELECT id, topic, posted, post_date FROM " . TB_TKK9 . " WHERE {$priv_sql} AND (topic LIKE '%{$q_esc}%' OR posted LIKE '%{$q_esc}%') ORDER BY id DESC LIMIT {$per_table_limit}");
			while ($rs && ($r = mysqli_fetch_assoc($rs))) {
				$results[] = array(
					'year'  => (string)$yr,
					'type'  => 'เอกสารส่วนบุคคล',
					'badge' => 'warning',
					'ref'   => (string)($r['posted'] ?? ''),
					'topic' => (string)($r['topic'] ?? ''),
					'date'  => intval($r['post_date'] ?? 0),
					'url'   => 'index.php?name=tkk9&file=readtkk9_2&id=' . intval($r['id']) . $sw,
				);
			}
		}

		// 5) ทะเบียนเลขเกียรติบัตร (number)
		if ($sel_type === 'all' || $sel_type === 'number') {
			$rs = @mysqli_query($conn, "SELECT id, number1, number2, topic, kom, post_date, full_text FROM " . TB_NUMBER . " WHERE topic LIKE '%{$q_esc}%' OR number1 LIKE '%{$q_esc}%' OR kom LIKE '%{$q_esc}%' ORDER BY id DESC LIMIT {$per_table_limit}");
			while ($rs && ($r = mysqli_fetch_assoc($rs))) {
				$n1 = trim((string)($r['number1'] ?? ''));
				$n2 = trim((string)($r['number2'] ?? ''));
				$fn = trim((string)($r['full_text'] ?? ''));
				$results[] = array(
					'year'  => (string)$yr,
					'type'  => 'เลขเกียรติบัตร',
					'badge' => 'secondary',
					'ref'   => 'ฉบับที่ ' . ($n2 !== '' && $n2 !== $n1 ? ($n1 . '-' . $n2) : $n1) . ($r['kom'] ? ' · ' . $r['kom'] : ''),
					'topic' => (string)($r['topic'] ?? ''),
					'date'  => intval($r['post_date'] ?? 0),
					'url'   => $fn !== '' ? ($y_data . '/number/' . $fn) : ('index.php?name=number&search=' . urlencode($n1) . $sw),
				);
			}
		}

		@mysqli_close($conn);
	}

	usort($results, function ($a, $b) {
		if ($a['year'] !== $b['year']) return strcmp($b['year'], $a['year']);
		return $b['date'] <=> $a['date'];
	});
}
?>
<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">🔍 สืบค้นเอกสารข้ามปี พ.ศ.</h4>
			<div class="text-muted small">ค้นหาได้พร้อมกันทุกปีสารบรรณ ทั้งบันทึกข้อความ หนังสือรับ หนังสือส่ง เอกสารส่วนบุคคล และเลขเกียรติบัตร</div>
		</div>
		<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
	</div>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<form method="get" action="index.php" class="row g-2 align-items-end">
				<input type="hidden" name="name" value="search">
				<div class="col-12 col-md-5">
					<label for="mo-global-q" class="form-label small fw-semibold text-secondary mb-1">คำค้นหา (ชื่อเรื่อง / เลขที่หนังสือ / หน่วยงาน)</label>
					<input type="text" id="mo-global-q" name="q" class="form-control form-control-sm" placeholder="พิมพ์อย่างน้อย 2 ตัวอักษร..." value="<?= htmlspecialchars($q_text, ENT_QUOTES, 'UTF-8') ?>" required>
				</div>
				<div class="col-6 col-md-3">
					<label for="mo-global-type" class="form-label small fw-semibold text-secondary mb-1">ประเภทเอกสาร</label>
					<select id="mo-global-type" name="type" class="form-select form-select-sm">
						<option value="all"<?= $sel_type === 'all' ? ' selected' : '' ?>>ทุกประเภท</option>
						<option value="tkk1"<?= $sel_type === 'tkk1' ? ' selected' : '' ?>>บันทึกข้อความ</option>
						<option value="tkk2"<?= $sel_type === 'tkk2' ? ' selected' : '' ?>>หนังสือรับ</option>
						<option value="tkk4"<?= $sel_type === 'tkk4' ? ' selected' : '' ?>>หนังสือส่ง</option>
						<option value="tkk9"<?= $sel_type === 'tkk9' ? ' selected' : '' ?>>เอกสารส่วนบุคคล</option>
						<option value="number"<?= $sel_type === 'number' ? ' selected' : '' ?>>เลขเกียรติบัตร</option>
					</select>
				</div>
				<div class="col-6 col-md-2">
					<label for="mo-global-year" class="form-label small fw-semibold text-secondary mb-1">ปี พ.ศ.</label>
					<select id="mo-global-year" name="y" class="form-select form-select-sm">
						<option value="all"<?= $sel_year === 'all' ? ' selected' : '' ?>>ทุกปี พ.ศ.</option>
						<?php foreach ($years_all as $yr => $ycfg): ?>
							<option value="<?= htmlspecialchars((string)$yr, ENT_QUOTES, 'UTF-8') ?>"<?= (string)$sel_year === (string)$yr ? ' selected' : '' ?>>พ.ศ. <?= htmlspecialchars((string)$yr, ENT_QUOTES, 'UTF-8') ?></option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md-2 d-grid">
					<button type="submit" class="btn btn-outline-primary btn-sm fw-semibold">🔍 ค้นหา</button>
				</div>
			</form>
		</div>
	</div>

	<?php if ($q_text === ''): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">
				พิมพ์คำค้นหาด้านบนเพื่อค้นหาเอกสารจากทุกปี พ.ศ. ที่เปิดให้บริการ (<?= htmlspecialchars(implode(', ', array_keys($years_all)), ENT_QUOTES, 'UTF-8') ?>)
			</div>
		</div>
	<?php elseif (mb_strlen($q_text, 'UTF-8') < 2): ?>
		<div class="alert alert-warning small">กรุณาระบุคำค้นหาอย่างน้อย 2 ตัวอักษร</div>
	<?php elseif (empty($results)): ?>
		<div class="card border-0 shadow-sm">
			<div class="card-body text-center text-muted py-5">
				ไม่พบเอกสารที่ตรงกับคำว่า "<strong><?= htmlspecialchars($q_text, ENT_QUOTES, 'UTF-8') ?></strong>"
				<?php if (!empty($searched_years)): ?>
					<div class="small mt-1">(ค้นหาแล้วจากปี พ.ศ. <?= htmlspecialchars(implode(', ', $searched_years), ENT_QUOTES, 'UTF-8') ?>)</div>
				<?php endif; ?>
			</div>
		</div>
	<?php else: ?>
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-2 px-1 small text-muted">
			<span>พบทั้งหมด <strong class="text-dark"><?= number_format(count($results)) ?></strong> รายการ (ค้นจากปี พ.ศ. <?= htmlspecialchars(implode(', ', $searched_years), ENT_QUOTES, 'UTF-8') ?>)</span>
		</div>

		<!-- เดสก์ท็อป -->
		<div class="card border-0 shadow-sm d-none d-lg-block">
			<div class="table-responsive">
				<table class="table table-hover align-middle mb-0">
					<thead class="table-light border-bottom">
						<tr class="text-secondary small">
							<th class="text-center" style="width:80px;">ปี พ.ศ.</th>
							<th style="width:140px;">ประเภท</th>
							<th>เรื่อง</th>
							<th style="width:220px;">เลขที่ / หน่วยงาน</th>
							<th class="text-center" style="width:145px;">วันที่</th>
						</tr>
					</thead>
					<tbody>
					<?php foreach ($results as $r): ?>
						<tr>
							<td class="text-center"><span class="badge text-bg-light border text-dark"><?= htmlspecialchars($r['year'], ENT_QUOTES, 'UTF-8') ?></span></td>
							<td><span class="badge text-bg-<?= $r['badge'] ?>"><?= htmlspecialchars($r['type'], ENT_QUOTES, 'UTF-8') ?></span></td>
							<td>
								<a href="<?= htmlspecialchars($r['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-decoration-none fw-medium text-dark">
									<?= $r['topic'] ?>
								</a>
							</td>
							<td class="small text-secondary"><?= htmlspecialchars($r['ref'] !== '' ? $r['ref'] : '-', ENT_QUOTES, 'UTF-8') ?></td>
							<td class="text-center small text-muted text-nowrap"><?= $r['date'] > 0 ? ThaiTimeConvert($r['date'], '', '') : '-' ?></td>
						</tr>
					<?php endforeach; ?>
					</tbody>
				</table>
			</div>
		</div>

		<!-- มือถือ & แท็บเล็ต -->
		<div class="d-lg-none">
			<?php foreach ($results as $r): ?>
				<div class="card border-0 shadow-sm mb-2">
					<div class="card-body p-3">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-1">
							<div class="d-flex align-items-center gap-1">
								<span class="badge text-bg-light border text-dark">พ.ศ. <?= htmlspecialchars($r['year'], ENT_QUOTES, 'UTF-8') ?></span>
								<span class="badge text-bg-<?= $r['badge'] ?>"><?= htmlspecialchars($r['type'], ENT_QUOTES, 'UTF-8') ?></span>
							</div>
							<span class="small text-muted"><?= $r['date'] > 0 ? ThaiTimeConvert($r['date'], '', '') : '' ?></span>
						</div>
						<a href="<?= htmlspecialchars($r['url'], ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener" class="text-decoration-none fw-semibold text-dark d-block mb-1">
							<?= $r['topic'] ?>
						</a>
						<?php if ($r['ref'] !== ''): ?>
							<div class="small text-secondary"><?= htmlspecialchars($r['ref'], ENT_QUOTES, 'UTF-8') ?></div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	<?php endif; ?>
</div>
