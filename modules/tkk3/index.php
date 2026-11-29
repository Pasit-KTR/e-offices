<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='{$__u_esc}' LIMIT 1");
$arr['user'] = $db->fetch($res['user']);
$uid = intval($arr['user']['id'] ?? 0);
$user_name = (string)($arr['user']['category_name'] ?? '');

$res['tkk3'] = $db->select_query(
	"SELECT a.* FROM " . TB_TKK3 . " a "
	. "LEFT JOIN " . TB_TKK3_COMMENT . " b ON a.id = b.tkk3_id AND b.catno = '{$uid}' "
	. "WHERE a.category LIKE '%,{$uid},%' AND b.tkk3_id IS NULL "
	. "ORDER BY a.id DESC"
);
$rows = array();
while ($res['tkk3'] && ($r = $db->fetch($res['tkk3']))) {
	$rows[] = $r;
}
$db->closedb();
?>
<style>
.mo-tkk3-list {
	background: #fff;
	border: 1px solid #e2e8f0;
	border-radius: 12px;
	overflow: hidden;
	box-shadow: 0 2px 10px rgba(15, 23, 42, 0.04);
	text-align: left;
}
.mo-tkk3-head {
	display: grid;
	grid-template-columns: minmax(0, 1fr) 170px 190px 84px;
	gap: 12px;
	padding: 11px 16px;
	background: #f8fafc;
	border-bottom: 1px solid #e2e8f0;
	font-size: 0.85rem;
	font-weight: 700;
	color: #475569;
	align-items: center;
	text-align: left;
}
.mo-tkk3-row {
	display: grid;
	grid-template-columns: minmax(0, 1fr) 170px 190px 84px;
	gap: 12px;
	padding: 13px 16px;
	border-bottom: 1px solid #f1f5f9;
	align-items: center;
	transition: background .12s ease;
	text-align: left;
}
.mo-tkk3-row:last-child { border-bottom: 0; }
.mo-tkk3-row:hover { background: #f8fafc; }
.mo-tkk3-topic-cell { text-align: left; }
.mo-tkk3-topic {
	display: flex;
	align-items: flex-start;
	gap: 8px;
	text-decoration: none;
	color: #0f172a;
	font-weight: 600;
	line-height: 1.45;
	text-align: left;
}
.mo-tkk3-topic:hover { color: var(--mo-primary, #0b5cad); text-decoration: underline; }
.mo-tkk3-date { text-align: center; font-size: 0.88rem; color: #dc2626; }
.mo-tkk3-owner { font-size: 0.9rem; color: #334155; }
.mo-tkk3-owner-lbl { display: none; }
.mo-tkk3-chk-cell { display: flex; justify-content: center; align-items: center; }
.mo-tkk3-chk-cell input[type="checkbox"] { width: 20px; height: 20px; cursor: pointer; }

@media (max-width: 991.98px) {
	.mo-tkk3-head { display: none; }
	.mo-tkk3-row {
		grid-template-columns: minmax(0, 1fr) auto;
		grid-template-rows: auto auto;
		gap: 6px 12px;
		padding: 13px 14px;
	}
	.mo-tkk3-topic-cell { grid-column: 1 / 2; grid-row: 1 / 2; }
	.mo-tkk3-chk-cell { grid-column: 2 / 3; grid-row: 1 / 3; align-self: center; }
	.mo-tkk3-meta-inline {
		grid-column: 1 / 2;
		grid-row: 2 / 3;
		display: flex;
		flex-wrap: wrap;
		align-items: baseline;
		gap: 4px 10px;
		font-size: 0.85rem;
	}
	.mo-tkk3-owner { display: inline; font-size: 0.85rem; }
	.mo-tkk3-owner-lbl { display: inline; color: #64748b; }
	.mo-tkk3-date { display: inline; text-align: left; font-size: 0.82rem; }
}
@media (min-width: 992px) {
	.mo-tkk3-meta-inline { display: contents; }
}
</style>

<div class="container-fluid px-0">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				📨 หนังสือเวียนภายในเข้าใหม่ของ <?= htmlspecialchars($user_name, ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-primary align-middle ms-1"><?= count($rows) ?></span>
			</h4>
			<div class="text-muted small">คลิกที่ชื่อเรื่องเพื่อเปิดอ่านรายละเอียดหนังสือ</div>
		</div>
		<div>
			<a href="?name=tkk3&file=tabainperson" class="btn btn-outline-secondary btn-sm">
				&larr; ทะเบียนหนังสือเวียนของฉัน
			</a>
		</div>
	</div>

	<form name="myform" method="post" action="?name=tkk3&file=comment" enctype="multipart/form-data">
		<input type="hidden" name="CATNO" value="<?= $uid ?>">
		<input type="hidden" name="ACTION" value="tkk3_add">

		<div class="mo-tkk3-list">
			<div class="mo-tkk3-head">
				<div class="text-center">เรื่อง</div>
				<div class="text-center">วันที่ส่ง</div>
				<div>เจ้าของเรื่อง</div>
				<div class="text-center">จัดเก็บ</div>
			</div>

			<?php if (empty($rows)): ?>
				<div class="text-center text-muted py-5">
					ไม่มีหนังสือเวียนภายในเข้าใหม่ในขณะนี้
				</div>
			<?php else: ?>
				<?php foreach ($rows as $r):
					$rid = intval($r['id']);
					$posted_txt = htmlspecialchars((string)($r['posted'] ?? ''), ENT_QUOTES, 'UTF-8');
					$date_txt = !empty($r['post_date']) ? ThaiTimeConvert($r['post_date'], '', '2') : '-';
				?>
					<div class="mo-tkk3-row">
						<div class="mo-tkk3-topic-cell">
							<a href="popup.php?name=tkk3&file=readtkk3_1&id=<?= $rid ?>"
							   onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600 })"
							   class="highslide mo-tkk3-topic">
								<img src="images/krut.png" width="16" alt="" class="mt-1 flex-shrink-0">
								<span><?= $r['topic'] ?><?= NewsIcon(TIMESTAMP, $r['post_date'], "images/icon_new.gif") ?></span>
							</a>
						</div>
						<div class="mo-tkk3-meta-inline">
							<div class="mo-tkk3-date"><?= $date_txt ?></div>
							<div class="mo-tkk3-owner">
								<span class="mo-tkk3-owner-lbl">เจ้าของเรื่อง </span><?= $posted_txt ?>
							</div>
						</div>
						<div class="mo-tkk3-chk-cell">
							<input type="checkbox" class="form-check-input m-0 mo-tkk3-chk" name="list[]" value="<?= $rid ?>" aria-label="เลือกจัดเก็บ">
						</div>
					</div>
				<?php endforeach; ?>
			<?php endif; ?>
		</div>

		<?php if (!empty($rows)): ?>
			<div class="d-flex flex-wrap justify-content-end gap-2 mt-3">
				<button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold" onclick="moTkk3CheckAll(true);">
					เลือกทั้งหมด
				</button>
				<button type="button" class="btn btn-outline-secondary btn-sm px-3 py-2 fw-semibold" onclick="moTkk3CheckAll(false);">
					ยกเลิก
				</button>
				<button type="submit" class="btn btn-outline-success btn-sm px-4 py-2 fw-semibold">
					บันทึกจัดเก็บ
				</button>
			</div>
		<?php endif; ?>
	</form>
</div>

<script type="text/javascript">
function moTkk3CheckAll(flag) {
	var chks = document.querySelectorAll('.mo-tkk3-chk');
	for (var i = 0; i < chks.length; i++) {
		chks[i].checked = !!flag;
	}
}
</script>
