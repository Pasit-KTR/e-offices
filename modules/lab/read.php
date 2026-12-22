<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=750 height=450 border=0>
      <TBODY>
        <TR>
          <TD align=center vAlign=top>
		  <!-- tkk2 -->
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_LAB." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
$db->closedb ();

$__is_admin_lab = !empty($_SESSION['admin_user']);
$__u_work_lab   = (string)($arr['user']['work'] ?? '');
$__is_full_lab  = $__is_admin_lab || in_array($__u_work_lab, array('2', '3', '17'), true) || ((string)($arr['user']['lab'] ?? '') === '17');
$__is_odg_lab   = ($__u_work_lab === '4' || (string)($arr['user']['odgroup'] ?? '') === '4');
$__is_sar_lab   = ($__u_work_lab === '8' || (string)($arr['user']['saraban'] ?? '') === '8');
$__cur_uid_lab  = intval($arr['user']['id'] ?? 0);
$__cur_wg_lab   = intval($arr['user']['working'] ?? 0);
$__cur_name_lab = trim((string)($arr['user']['category_name'] ?? ''));
$__posted_chk   = trim((string)($arr['tkk2']['posted'] ?? ''));
$__can_read_lab = $__is_full_lab
	|| ($__posted_chk !== '' && $__posted_chk === (string)$__cur_uid_lab)
	|| ($__is_odg_lab && $__cur_wg_lab > 0 && $__posted_chk === ('WG:' . $__cur_wg_lab))
	|| ($__is_sar_lab && $__posted_chk === 'B1');
if (!$__can_read_lab) {
	echo '<div class="container py-5 text-center"><div class="alert alert-danger fw-semibold">⛔ ไม่มีสิทธิ์เข้าดูหนังสือลับฉบับนี้ (เฉพาะ ผอ.กลุ่มปัจจุบัน หรือผู้มีสิทธิ์เท่านั้น)</div></div>';
	return;
}

{
?>
<BR>
<BR>
<TABLE align=center cellSpacing=0 cellPadding=0 width=750  border=0 background="images/1234.jpg">
		<tr>
			<td colspan="5"> <IMG SRC="images/crut.png"></td>
		</tr>
		<tr>
			<td colspan="5">&nbsp;&nbsp;<B><FONT COLOR="#003300" >เลขทะเบียน :  <?=$arr['tkk2']['tabain'];?> </B></td>
		</tr>
		<tr>
			<td colspan="5">&nbsp;&nbsp;<B><FONT COLOR="#003300">ลงวันที่ <?php echo ("".thai_date_fullmonth(strtotime($arr['tkk2']['date']))."" );?></B></td>
		</tr>
		<tr>
			<td  colspan="3">
			<B>&nbsp;&nbsp;เรื่อง : <?=$arr['tkk2']['topic'];?></B>
			<br>
			<B>&nbsp;&nbsp;<B>จาก :</B><?=$arr['tkk2']['school'];?>
			<br>
			&nbsp;&nbsp;ถึง : <?=WEB_AREA;?>
			<br>
			<?php
			$__posted_raw = trim((string)($arr['tkk2']['posted'] ?? ''));
			$__target_label = '';
			if ($__posted_raw !== '') {
				$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				if (strpos($__posted_raw, 'WG:') === 0) {
					$__twg = intval(substr($__posted_raw, 3));
					if ($__twg > 0 && defined('TB_WORKING_CAT')) {
						$__qwg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$__twg}' LIMIT 1");
						$__rwg = $__qwg ? $db->fetch($__qwg) : false;
						if (!empty($__rwg['category_name'])) $__target_label = (string)$__rwg['category_name'];
					}
				} elseif (ctype_digit($__posted_raw)) {
					$__tuid = intval($__posted_raw);
					$__qu = $db->select_query("SELECT category_name, working FROM " . TB_user . " WHERE id='{$__tuid}' LIMIT 1");
					$__ru = $__qu ? $db->fetch($__qu) : false;
					if ($__ru) {
						$__wg_name = '';
						$__uwg = intval($__ru['working'] ?? 0);
						if ($__uwg > 0 && defined('TB_WORKING_CAT')) {
							$__qwg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$__uwg}' LIMIT 1");
							$__rwg = $__qwg ? $db->fetch($__qwg) : false;
							$__wg_name = trim((string)($__rwg['category_name'] ?? ''));
						}
						$__uname = trim((string)($__ru['category_name'] ?? ''));
						$__target_label = $__wg_name !== '' ? ($__wg_name . ($__uname !== '' ? ' (' . $__uname . ')' : '')) : $__uname;
					}
				} elseif ($__posted_raw === 'B1') {
					$__target_label = 'สารบรรณกลาง';
				} else {
					$__target_label = $__posted_raw;
				}
				$db->closedb();
			}
			if ($__target_label !== '') {
			?>
			&nbsp;&nbsp;<B>นำส่งถึงกลุ่ม / ผู้รับ :</B> <?= htmlspecialchars($__target_label, ENT_QUOTES, 'UTF-8'); ?>
			<br>
			<?php } ?>
			&nbsp;&nbsp;วันที่ส่ง :<?= ThaiTimeConvert($arr['tkk2']['post_date'],"2");?>
			<br>
	<?php 
			//ทำการเพิ่มจำนวนคนเข้าชม
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['namecom']."'  ");
			$arr['user'] = $db->fetch($res['user']);
	?>
<?php 
		 if($arr['tkk2']['namecom']==$arr['user']['id']){ 	  
?>
		&nbsp;&nbsp;ผู้รับ : <?=$arr['user']['category_name'];?>  : <?= ThaiTimeConvert($arr['tkk2']['update_date'],"2","2");?>
<?php  } else {echo "";}?>
<?php 
		 if($arr['tkk2']['namecom']=='o'){ 	  
?>
		&nbsp;&nbsp;ผู้รับ : ยังไม่รับ
<?php  } else {echo "";}?>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['category']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<br>
<?php 
		 if($arr['tkk2']['category']=='o'){ 	  
?>
		&nbsp;&nbsp;ที่อยู่หนังสือ : ทะเบียนรับ
<?php  } else {echo "";}?>
<?php 
		 if($arr['tkk2']['category']=='B1'){ 	  
?>
		&nbsp;&nbsp;ที่อยู่หนังสือ : สารบรรณกลาง
<?php  } else {echo "";}?>
<?php 
		 if($arr['tkk2']['category']==$arr['user']['id']){ 	  
?>
		&nbsp;&nbsp;ที่อยู่หนังสือ : <?=$arr['user']['category_name'];?>
<?php  } else {echo "";}?>
<br>
	&nbsp;&nbsp;<U>รายการเอกสาร :  </U></FONT>
<?php 
		if($arr['tkk2']['full_text']){ 	  
?>
		| <a href="data/lab/<?=$arr['tkk2']['full_text'];?>" target="_blank"><b><u>หนังสือนำ</u></b></A> |
<?php  } else { echo "ไม่มีเอกสาร";}?>
<?php 
		if($arr['tkk2']['full_texts']){ 	  
?>
		<a href="data/lab/<?=$arr['tkk2']['full_texts'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย 1</u></b></A> |
<?php  } else {echo "";}?>
<?php 
		if($arr['tkk2']['full_textu']){ 	  
?>
		<a href="data/lab/<?=$arr['tkk2']['full_textu'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย 2</u></b></A> |
<?php  } else {echo "";}?>
<?php 
		if($arr['tkk2']['full_texto']){ 	  
?>
		<a href="data/lab/<?=$arr['tkk2']['full_texto'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย 3</u></b></A> | 
<?php  } else {echo "";}?>
	 <br>
	 <br> 
	 </td>
  </tr>
<?php 
}
?>
			</TABLE>
			<!-- End tkk2 -->
<?php
// ประวัติการส่งหนังสือ (เส้นทางเอกสาร)
require_once __DIR__ . '/_lab_helpers.php';
$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
mo_lab_ensure_history_schema();
$__lab_id_hist = intval($arr['tkk2']['id'] ?? 0);
$__lab_timeline = array();
if ($__lab_id_hist > 0) {
	$__res_lh = @mysql_query("SELECT * FROM `web_lab_history` WHERE lab_id='{$__lab_id_hist}' ORDER BY created_at ASC, history_id ASC");
	while ($__res_lh && ($__hr = @mysql_fetch_assoc($__res_lh))) {
		$__st = strtoupper(trim((string)($__hr['step_type'] ?? '')));
		$__badge = 'ส่งต่อหนังสือลับ';
		$__color = 'primary';
		$__icon  = '📨';
		if ($__st === 'REGISTER') {
			$__badge = 'ลงรับหนังสือลับ';
			$__color = 'danger';
			$__icon  = '🔒';
		} elseif ($__st === 'RETURN') {
			$__badge = 'ส่งกลับสารบรรณกลาง';
			$__color = 'warning';
			$__icon  = '↩️';
		} elseif ($__st === 'ACK') {
			$__badge = 'รับเรื่องแล้ว';
			$__color = 'info';
			$__icon  = '📥';
		} elseif ($__st === 'RECEIVE') {
			$__badge = 'รับทราบ / จัดเก็บ';
			$__color = 'success';
			$__icon  = '✅';
		}
		$__actor = trim((string)($__hr['actor_name'] ?? ''));
		$__from  = trim((string)($__hr['from_label'] ?? ''));
		$__to    = trim((string)($__hr['to_label'] ?? ''));
		$__title = ($__from !== '' && $__to !== '') ? "{$__from} → {$__to}" : ($__to !== '' ? "นำส่งถึง {$__to}" : 'บันทึกเส้นทางหนังสือลับ');
		$__lab_timeline[] = array(
			'badge'      => $__badge,
			'color'      => $__color,
			'icon'       => $__icon,
			'time'       => intval($__hr['created_at'] ?: $__hr['send_date']),
			'title'      => $__title,
			'meta'       => $__actor !== '' ? ('ผู้ดำเนินการ: ' . $__actor) : '',
			'meta_extra' => trim((string)($__hr['note'] ?? '')),
		);
	}
}
if (empty($__lab_timeline) && !empty($arr['tkk2']['id'])) {
	$__lab_timeline[] = array(
		'badge'      => 'ลงรับหนังสือลับ',
		'color'      => 'danger',
		'icon'       => '🔒',
		'time'       => intval($arr['tkk2']['post_date'] ?? 0),
		'title'      => trim((string)($arr['tkk2']['school'] ?? 'ต้นทาง')) . ' → ' . ($__target_label !== '' ? $__target_label : WEB_AREA),
		'meta'       => '',
		'meta_extra' => '',
	);
}
$db->closedb();
?>
<div class="mt-3 text-start mx-auto" style="max-width:750px;">
	<div class="d-flex align-items-center justify-content-between mb-2">
		<h6 class="mb-0 fw-bold text-dark">🕒 ประวัติการส่งหนังสือ (เส้นทางเอกสาร)</h6>
		<span class="badge bg-light text-secondary border"><?= count($__lab_timeline) ?> ขั้นตอน</span>
	</div>
	<div class="border rounded-3 bg-light p-3">
		<div class="d-flex flex-column gap-2">
			<?php foreach ($__lab_timeline as $__idx => $__item):
				$__tStr = ($__item['time'] > 0 && function_exists('ThaiTimeConvert'))
					? ThaiTimeConvert($__item['time'], '', '2')
					: ($__item['time'] > 0 ? date('d/m/Y H:i', $__item['time']) : '-');
			?>
				<div class="d-flex align-items-start gap-2 bg-white border rounded-3 p-2 px-3 shadow-sm">
					<div class="flex-shrink-0 d-flex flex-column align-items-center" style="min-width:28px;">
						<span class="badge rounded-pill bg-<?= htmlspecialchars($__item['color'], ENT_QUOTES, 'UTF-8') ?>"><?= $__idx + 1 ?></span>
						<span class="mt-1" style="font-size:1rem;line-height:1;"><?= $__item['icon'] ?></span>
					</div>
					<div class="flex-grow-1 min-w-0">
						<div class="d-flex flex-wrap align-items-center justify-content-between gap-1 mb-1">
							<span class="badge bg-<?= htmlspecialchars($__item['color'], ENT_QUOTES, 'UTF-8') ?> bg-opacity-10 text-<?= htmlspecialchars($__item['color'], ENT_QUOTES, 'UTF-8') ?> border border-<?= htmlspecialchars($__item['color'], ENT_QUOTES, 'UTF-8') ?> border-opacity-25">
								<?= htmlspecialchars($__item['badge'], ENT_QUOTES, 'UTF-8') ?>
							</span>
							<span class="text-muted" style="font-size:0.78rem;">🗓️ <?= htmlspecialchars((string)$__tStr, ENT_QUOTES, 'UTF-8') ?></span>
						</div>
						<div class="fw-semibold text-dark small"><?= htmlspecialchars($__item['title'], ENT_QUOTES, 'UTF-8') ?></div>
						<?php if (!empty($__item['meta'])): ?>
							<div class="text-muted mt-1" style="font-size:0.78rem;"><?= htmlspecialchars($__item['meta'], ENT_QUOTES, 'UTF-8') ?></div>
						<?php endif; ?>
						<?php if (!empty($__item['meta_extra'])): ?>
							<div class="text-primary fw-semibold mt-1" style="font-size:0.78rem;">➡️ <?= htmlspecialchars($__item['meta_extra'], ENT_QUOTES, 'UTF-8') ?></div>
						<?php endif; ?>
					</div>
				</div>
			<?php endforeach; ?>
		</div>
	</div>
</div>
		 </TD>
        </TR>
      </TBODY>
    </TABLE>