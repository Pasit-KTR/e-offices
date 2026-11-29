<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res_u   = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$cur_u   = $res_u ? $db->fetch($res_u) : null;
$uid     = intval($cur_u['id'] ?? 0);

$cal_month = !empty($_GET['month']) ? $_GET['month'] : date('m');
$cal_year  = !empty($_GET['year'])  ? $_GET['year']  : date('Y');

$limit = 15;
$page  = max(1, intval($_GET['page'] ?? 1));
$total_rows = $uid > 0 ? intval($db->num_rows(TB_CALENDAR, "id", "person='{$uid}'")) : 0;
$total_pages = max(1, (int)ceil($total_rows / $limit));
if ($page > $total_pages) $page = $total_pages;
$goto = ($page - 1) * $limit;

$my_rows = array();
if ($uid > 0) {
	$res_c = $db->select_query("SELECT * FROM " . TB_CALENDAR . " WHERE person='{$uid}' ORDER BY date_event DESC, timein DESC, id DESC LIMIT {$goto}, {$limit}");
	if ($res_c) {
		while ($r = $db->fetch($res_c)) $my_rows[] = $r;
	}
}
?>
<style>
.mo-cal-center table { margin-left: auto !important; margin-right: auto !important; }
</style>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'ระบบจองห้องประชุม (E-Meeting)',
	'ตรวจสอบตารางการใช้ห้องประชุมและจองห้องประชุมออนไลน์',
	array(
		array('label' => '← กลับหน้าแรก', 'href' => 'index.php', 'class' => 'btn-outline-secondary'),
	)
);
?>

	<!-- ปุ่มจองห้องประชุมเด่นชัด -->
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div class="small text-muted">คลิกวันที่ในปฏิทินเพื่อดูรายละเอียด หรือกดปุ่มด้านขวาเพื่อจองห้องประชุมใหม่</div>
		<a href="popup.php?name=calendar&amp;file=addevent"
		   onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 760, objectHeight: 620 });"
		   class="btn btn-primary text-white fw-semibold px-4 highslide" style="color:#ffffff !important;">
			<?=mo_bi('calendar-event', 18);?> <span>+ จองห้องประชุม</span>
		</a>
	</div>

	<!-- ปฏิทินการใช้ห้องประชุม -->
	<div class="card shadow-sm border mb-4">
		<div class="card-header bg-light fw-bold small">📅 ปฏิทินรายการจองห้องประชุม</div>
		<div class="card-body p-2 p-md-3 table-responsive text-center mo-cal-center">
			<?php
			$cal = new MyCalendar;
			echo $cal->getmonthView($cal_month, $cal_year);
			?>
		</div>
	</div>

	<!-- รายการจองห้องประชุมของฉัน -->
	<?php
	mo_ui_card_start('รายการจองห้องประชุมของ ' . ($cur_u['category_name'] ?? '') . ' (' . $total_rows . ' รายการ)');
	if (empty($my_rows)) {
		mo_ui_empty('ยังไม่มีรายการจองห้องประชุมของคุณ');
	} else {
		mo_ui_table_start(array(
			array('label' => 'ที่', 'class' => 'text-center', 'width' => '48'),
			'ห้องประชุม',
			array('label' => 'วัน เดือน ปี', 'class' => 'text-center', 'width' => '130'),
			array('label' => 'ช่วงเวลา', 'class' => 'text-center', 'width' => '135'),
			'หัวข้อการประชุม',
			array('label' => 'จำนวน (คน)', 'class' => 'text-center', 'width' => '95'),
			array('label' => 'ลบ', 'class' => 'text-center', 'width' => '70'),
		), 'table table-hover table-striped table-bordered align-middle mb-0 small');
		$rank = $goto + 1;
		$th_m_short = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
		foreach ($my_rows as $cr) {
			$ts = strtotime(trim((string)($cr['date_event'] ?? '')));
			$d_lbl = $ts ? (intval(date('j', $ts)) . ' ' . $th_m_short[intval(date('n', $ts))] . ' ' . (intval(date('Y', $ts)) + 543)) : trim((string)($cr['date_event'] ?? '-'));
			$tin  = trim((string)($cr['timein'] ?? ''));
			$tout = trim((string)($cr['timeout'] ?? ''));
	?>
		<tr>
			<td class="text-center text-muted fw-semibold"><?=$rank++;?></td>
			<td class="fw-semibold text-primary"><?=mo_e($cr['room'] ?? '-');?></td>
			<td class="text-center text-nowrap"><?=mo_e($d_lbl);?></td>
			<td class="text-center text-nowrap">
				<span class="badge rounded-pill text-bg-light border text-dark px-2 py-1">
					🕒 <?=mo_e($tin);?> – <?=mo_e($tout);?> น.
				</span>
			</td>
			<td><?=mo_e(strip_tags((string)($cr['subject'] ?? '-')));?></td>
			<td class="text-center"><?=mo_e($cr['detail'] ?? '-');?></td>
			<td class="text-center">
				<a href="?name=calendar&amp;file=delevent&amp;id=<?=intval($cr['id']);?>"
				   class="btn btn-outline-danger btn-sm py-0 px-2"
				   onclick="return confirm('คุณมั่นใจในการลบรายการจองห้องประชุมนี้?');">ลบ</a>
			</td>
		</tr>
	<?php
		}
		mo_ui_table_end();
		if ($total_pages > 1) {
			echo '<div class="mt-3">';
			mo_ui_pagination($page, $total_pages, '?name=calendar');
			echo '</div>';
		}
	}
	mo_ui_card_end();
	?>
</div>
