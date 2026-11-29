<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($query);

$query = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE id='".$_GET['id']."' ");
$arr['tkk4'] = $db->fetch($query);

$__received_list = array();
$query1 = $db->select_query("SELECT * FROM ".TB_TKK4_COMMENT." WHERE tkk4_id='".$arr['tkk4']['id']."' and catno <>'' ORDER BY id");
while ($query1 && ($arr['comment'] = $db->fetch($query1))) {
	$__qsch = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['comment']['catno']."' ");
	$arr['usersch'] = $db->fetch($__qsch);
	$__cmt_actor = mo_comment_actor_info('web_tkk4_comment', $arr['comment'], $arr['usersch']);
	$__received_list[] = array(
		'id' => $arr['comment']['id'],
		'name' => $__cmt_actor['name'],
	);
}
$db->closedb();
?>
<div class="container-md py-3 px-2 px-md-3" style="max-width:780px;">
	<form action="?name=tkk4&file=delete_comment&op=comment_del&action=multidel" name="myformdel" method="post">
		<input type="hidden" name="ACTION" value="comment_del">
		<div class="card border-0 shadow-sm" style="border-radius:14px;overflow:hidden;">
			<div class="card-header bg-light border-bottom py-3 px-3 px-md-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">🏫 โรงเรียนที่รับหนังสือแล้ว</h5>
					<div class="text-muted small">จำนวนทั้งหมด <?=count($__received_list);?> หน่วยงาน</div>
				</div>
				<?php if (!empty($__received_list)): ?>
					<div class="d-flex gap-2">
						<button type="button" class="btn btn-outline-primary btn-sm" onclick="moTkk4RubToggle(true)">เลือกทั้งหมด</button>
						<button type="button" class="btn btn-outline-secondary btn-sm" onclick="moTkk4RubToggle(false)">ยกเลิกทั้งหมด</button>
					</div>
				<?php endif; ?>
			</div>
			<div class="card-body p-3 p-md-4">
				<?php if (empty($__received_list)): ?>
					<div class="text-center text-muted py-4">ยังไม่มีโรงเรียนที่รับหนังสือนี้</div>
				<?php else: ?>
					<div class="row g-2 mb-3">
						<?php foreach ($__received_list as $__item): ?>
							<div class="col-12 col-sm-6 col-md-4">
								<label class="d-flex align-items-center gap-2 p-2 px-3 rounded border bg-light small m-0" style="cursor:pointer;">
									<input type="checkbox" class="form-check-input m-0 mo-rub-chk" name="list[]" value="<?=htmlspecialchars((string)$__item['id'], ENT_QUOTES, 'UTF-8');?>" checked>
									<span><?=htmlspecialchars((string)$__item['name'], ENT_QUOTES, 'UTF-8');?></span>
								</label>
							</div>
						<?php endforeach; ?>
					</div>
					<div class="d-flex justify-content-end pt-3 border-top">
						<button type="submit" class="btn btn-danger px-4 py-2 fw-semibold" style="min-height:44px;" onclick="return delConfirm(document.myformdel)">
							ลบทั้งหมด
						</button>
					</div>
				<?php endif; ?>
			</div>
		</div>
	</form>
</div>
<script type="text/javascript">
function moTkk4RubToggle(state) {
	var chks = document.querySelectorAll('.mo-rub-chk');
	for (var i = 0; i < chks.length; i++) chks[i].checked = state;
}
</script>
