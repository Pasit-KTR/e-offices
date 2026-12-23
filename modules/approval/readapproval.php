<?php
mo_require_any_login();
$__tkk1_font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__tkk1_memo_font = trim((string)($__tkk1_font_cfg['default_font'] ?? ''));
$__tkk1_memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__tkk1_memo_font);
$__tkk1_font_stack = ($__tkk1_memo_font !== '' ? "'{$__tkk1_memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.tkk1-print-footer, .tkk1-print-head, .tkk1-print-foot { display: none; }
.tkk1-print-shell { width: 21cm; max-width: 100%; margin: 0 auto 24px; background: #ffffff; table-layout: fixed; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08); font-family: <?=$__tkk1_font_stack;?> !important; }
.tkk1-print-shell td { word-break: normal; overflow-wrap: break-word; line-break: strict; }
.tkk1-print-shell > tbody > tr > td { padding-left: <?=$__pm['left_css'];?>; padding-right: <?=$__pm['right_css'];?>; }
.tkk1-head-wrap {
	position: relative;
	min-height: 1.5cm;
	display: flex;
	align-items: flex-end;
	justify-content: center;
	text-align: center;
}
.tkk1-head-wrap .tkk1-crut-img {
	position: absolute;
	left: 0;
	bottom: 0;
	max-width: none !important;
	width: auto !important;
	height: 1.5cm !important;
	display: block !important;
}
.tkk1-head-wrap .tkk1-head-title,
.tkk1-head-wrap .tkk1-head-title font {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 29pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
	line-height: 1.05;
}
.tkk1-print-shell .tkk1-label-lg {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 20pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
}
.tkk1-print-shell .tkk1-label,
.tkk1-print-shell .tkk1-ref-label {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 16pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
}
.tkk1-print-shell > tbody > tr.tkk1-head-row > td {
	padding-top: <?=$__pm['top_css'];?>;
	padding-bottom: 2mm !important;
}
.tkk1-print-shell > tbody > tr.tkk1-meta-row > td {
	padding-top: 0 !important;
	padding-bottom: 1mm !important;
	font-size: 16pt !important;
	line-height: 1.15 !important;
}
.tkk1-print-shell .mo-memo-body {
	padding-top: 0 !important;
	padding-bottom: 0 !important;
	font-size: 16pt !important;
	line-height: 1.15 !important;
}
.tkk1-print-shell .mo-memo-body p {
	margin-top: 0 !important;
	margin-bottom: 0 !important;
	line-height: 1.15 !important;
}
.tkk1-print-shell .mo-memo-body p:not([style*="text-align"]):not(.mo-justify-normal),
.tkk1-print-shell .mo-memo-body .mo-thai-dist {
	text-align: justify;
	text-justify: inter-character;
	text-align-last: left;
}
.tkk1-print-shell .mo-memo-body .mo-justify-normal {
	text-align: justify;
	text-justify: inter-word;
	text-align-last: left;
}
.tkk1-print-shell .mo-memo-body th p:not([style*="text-align"]):not(.mo-thai-dist),
.tkk1-print-shell .mo-memo-body td p:not([style*="text-align"]):not(.mo-thai-dist) {
	text-align: inherit;
	text-justify: auto;
}
.tkk1-print-shell .mo-memo-body.tkk1-center {
	text-align: center !important;
}
@media print {
	@page {
		size: A4;
		margin: <?=$__pm['top_css'];?> 0 0 0;
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: <?=$__pm['right_css'];?>;
			padding-bottom: <?=$__pm['top_right_pb_css'];?>;
		}
	}
	html, body { margin: 0 !important; padding: 0 !important; }
	.noprint, .mo-footer { display: none !important; }
	.tkk1-print-shell {
		width: 100% !important;
		max-width: none !important;
		height: auto !important;
		border-collapse: collapse;
		box-shadow: none !important;
		margin: 0 !important;
	}
	.tkk1-print-head { display: table-header-group; }
	.tkk1-print-foot { display: table-footer-group; }
	.tkk1-print-spacer-top { padding: 0 !important; border: 0 !important; }
	.tkk1-print-spacer-top > div { height: 0; }
	.tkk1-print-spacer-bottom { padding: 0 !important; border: 0 !important; }
	.tkk1-print-spacer-bottom > div { height: <?=$__pm['bottom_css'];?>; }
	.tkk1-print-shell > tbody > tr > td {
		padding-left: <?=$__pm['left_css'];?> !important;
		padding-right: <?=$__pm['right_css'];?> !important;
	}
	.tkk1-print-shell > tbody > tr.tkk1-head-row > td {
		padding-top: 0 !important;
		padding-left: <?=$__pm['left_css'];?> !important;
		padding-right: <?=$__pm['right_css'];?> !important;
	}
	.tkk1-no-break {
		page-break-inside: avoid;
		break-inside: avoid;
	}
	.tkk1-print-footer {
		display: block;
		position: fixed;
		bottom: <?=$__pm['footer_bottom_css'];?>;
		left: <?=$__pm['left_css'];?>;
		right: <?=$__pm['right_css'];?>;
		font-family: Tahoma, sans-serif;
		font-size: 9pt;
		line-height: 1.35;
		color: #000000;
		text-align: left;
		background: #ffffff;
		overflow: hidden;
	}
	.tkk1-print-footer__line {
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
}
</style>
<SCRIPT LANGUAGE="JavaScript">
function updatePrintFooter() {
	var now = new Date();
	var d = String(now.getDate()).padStart(2, '0');
	var m = String(now.getMonth() + 1).padStart(2, '0');
	var y = now.getFullYear() + 543;
	var hh = String(now.getHours()).padStart(2, '0');
	var mm = String(now.getMinutes()).padStart(2, '0');
	var tEl = document.getElementById('tkk1-print-time');
	var uEl = document.getElementById('tkk1-print-url');
	if (tEl) tEl.textContent = d + '/' + m + '/' + y + ' ' + hh + ':' + mm;
	if (uEl) uEl.textContent = window.location.href;
}
window.addEventListener('beforeprint', updatePrintFooter);
function printPage() {
	updatePrintFooter();
	if (window.print)
		window.print();
	else
		alert("Sorry, your browser doesn't support this feature.");
}
</SCRIPT>
<div align=right class="noprint"><input type="button" name="Button" value="  พิมพ์เอกสาร " onclick="javascript:this.style.display='none';printPage();">&nbsp;&nbsp;&nbsp;  </div>
<div class="tkk1-print-footer">
	<div class="tkk1-print-footer__line">พิมพ์เมื่อ <span id="tkk1-print-time"></span></div>
	<div class="tkk1-print-footer__line"><span id="tkk1-print-url"></span></div>
</div>
<BR class="noprint">
<?php 
$_GET['id'] = intval($_GET['id']);

//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='$_GET[id]' ");
$arr['approval'] = $db->fetch($res['approval']);

$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['approval']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);

$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['approval']['working']."'  ");
$arr['working'] = $db->fetch($res['working']);

$db->closedb ();

if(!$arr['approval']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_APPROVAL." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$__app_req = mo_approval_requester_info($arr['approval'], $arr['user']);

	$__app_persons_text = '';
	if (!empty($arr['approval']['person']) && $arr['approval']['person'] != ',0,') {
		if (!empty($__app_req['has_snap'])) {
			$__app_persons_text = trim((string)($__app_req['person_names'] ?? ''));
		} else {
			$__person_list = array();
			$__raw_ids = array_filter(array_map('intval', explode(',', (string)$arr['approval']['person'])));
			if (!empty($__raw_ids)) {
				$__res_p = $db->select_query("SELECT id, category_name FROM ".TB_user." WHERE status='1' ORDER BY id");
				while ($__res_p && ($__pr = $db->fetch($__res_p))) {
					if (in_array(intval($__pr['id']), $__raw_ids, true)) {
						$__person_list[] = trim((string)$__pr['category_name']);
					}
				}
			}
			$__app_persons_text = implode(' ', $__person_list);
		}
	}
	$db->closedb ();

	$__req_school = '';
	if ($__app_req['working'] == 12 || $__app_req['work'] == '2' || $__app_req['work'] == '3') {
		$__req_school = trim((string)($__app_req['school'] ?? ''));
	}
	$__thai_date_str = preg_replace('/^\s*วันที่/u', '<span class="tkk1-label-lg">วันที่</span>', ltrim(thainumDigit(ThaiTimeConvert($arr['approval']['post_date'],'2',''))));
	$__expense_tail = '';
	if ((string)$arr['approval']['praman'] !== '') {
		$__expense_tail .= ' ' . $arr['approval']['praman'];
	}
	if ((string)$arr['approval']['ao2'] !== '') {
		$__expense_tail .= ' ' . $arr['approval']['ao2'];
	}
	$__veh_comp = ((string)($arr['approval']['money'] ?? '') === 'ขอเบิก' && function_exists('mo_approval_vehicle_compensation'))
		? mo_approval_vehicle_compensation($arr['approval']['pahana'] ?? '', $arr['approval']['distance_km'] ?? '')
		: null;
	$__display_topic = (string)($arr['approval']['topic'] ?? '');
	if ($__veh_comp !== null && trim($__display_topic) === 'ขออนุมัติไปราชการ') {
		$__display_topic = 'ขออนุมัติไปราชการและขอเบิกค่าชดเชยพาหนะส่วนตัว';
	}
?>
<TABLE class="tkk1-print-shell" align=center bgcolor=#ffffff cellSpacing=0 cellPadding=0 border=0>
	<THEAD class="tkk1-print-head"><TR><TD colspan="2" class="tkk1-print-spacer-top"><div></div></TD></TR></THEAD>
	<TFOOT class="tkk1-print-foot"><TR><TD colspan="2" class="tkk1-print-spacer-bottom"><div></div></TD></TR></TFOOT>
	<TBODY>
	<TR class="tkk1-head-row tkk1-no-break">
		<TD colspan="2">
			<div class="tkk1-head-wrap">
				<img src="images/crut.png" alt="ตราครุฑ" class="tkk1-crut-img">
				<span class="tkk1-head-title"><FONT COLOR="#000000" size="5">บันทึกข้อความ</FONT></span>
			</div>
		</TD>
	</tr>
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body"><span class="tkk1-label-lg">ส่วนราชการ</span>&nbsp;&nbsp;<?=WEB_TITLE;?></td>
	</tr>
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body">
			<div style="display:flex; width:100%; align-items:baseline;">
				<div style="width:50%;"><span class="tkk1-label-lg">ที่</span>&nbsp;&nbsp;<?php echo thainumDigit(defined('WEB_ADDRESS') ? (string)WEB_ADDRESS : '');?></div>
				<div style="width:50%;"><?php echo $__thai_date_str;?></div>
			</div>
		</td>
	</tr> 
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body"><span class="tkk1-label-lg">เรื่อง</span>&nbsp;&nbsp;<?php echo thainumDigit($__display_topic);?></td>
	</tr> 
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body"><span class="tkk1-label">เรียน</span>&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></td>
	</tr> 
	<tr>
		<td colspan="2" align="left" class="mo-memo-body">
			<p style="text-indent:2.5cm;">
				ข้าพเจ้า <?=$__app_req['name'];?>
				ตำแหน่ง <?=$__app_req['posit'];?><?=($__req_school !== '' ? ' ' . $__req_school : '');?>
				<?php if ($arr['approval']['person'] != ',0,' && $__app_persons_text !== '') { ?>
					พร้อมด้วย <?=$__app_persons_text;?>
				<?php } ?>
				ขออนุญาตไปราชการเพื่อ <?=$arr['approval']['rachakan'];?> ณ <?=$arr['approval']['na'];?>
				ตั้งแต่วันที่ <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['approval']['date']))."");?>
				ถึงวันที่ <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['approval']['date1']))."");?>
				มีกำหนด <?php echo thainumDigit("".$arr['approval']['day3']."");?> วัน
				ในการเดินทางไปราชการครั้งนี้ ข้าพเจ้าขออนุญาตเดินทางไปราชการโดยยานพาหนะ
				<?= htmlspecialchars(thainumDigit(trim((string)($arr['approval']['pahana'] ?? '') . ' ' . (string)($arr['approval']['tabain'] ?? '') . ' ' . (string)($arr['approval']['ao'] ?? ''))), ENT_QUOTES, 'UTF-8'); ?>
				และมีความประสงค์ <?=$arr['approval']['money'];?> ค่าใช้จ่ายในการเดินทางไปราชการ<?=$__expense_tail;?>
				<?php if (!empty($arr['approval']['depart_from'])) { ?> โดยออกเดินทางจาก <?=thainumDigit(htmlspecialchars((string)$arr['approval']['depart_from'], ENT_QUOTES, 'UTF-8'));?><?php } ?>
				<?php if (isset($arr['approval']['distance_km']) && trim((string)$arr['approval']['distance_km']) !== '') { ?> เป็นระยะทางไปกลับ รวม <?=thainumDigit((string)$arr['approval']['distance_km']);?> กิโลเมตร<?php } ?>
				<?php if ($__veh_comp !== null) { ?> เป็นจำนวนเงิน <?=$__veh_comp['amount_thai'];?> บาท (<?=$__veh_comp['text'];?>)<?php } ?>
			</p>
			<p style="text-indent:2.5cm;">
				ทั้งนี้ ข้าพเจ้าจะถือปฏิบัติตามพระราชกฤษฎีกาค่าใช้จ่ายในการเดินทางไปราชการ พ.ศ. ๒๕๒๖ และที่แก้ไขเพิ่มเติม ระเบียบกระทรวงการคลังว่าด้วยการเบิกค่าใช้จ่ายในการเดินทางไปราชการ พ.ศ. ๒๕๕๐ และที่แก้ไขเพิ่มเติม และอื่น ๆ ที่เกี่ยวข้องทุกประการ
			</p>
			<p style="text-indent:2.5cm;">
				จึงเรียนมาเพื่อโปรดพิจารณาอนุมัติ
			</p>
		</td>
	</tr>
	<?php if(!empty($arr['approval']['full_text']) || !empty($arr['approval']['full_texts'])){ ?>
	<tr class="tkk1-no-break">
		<td width="100%" colspan="2" align="left" class="mo-memo-body">
			<BR>
			เอกสารแนบ :
			<?php if($arr['approval']['full_text']){ ?>
				<a href="data/approval/<?=$arr['approval']['full_text'];?>" target="_blank"><font color=blue>ไฟล์ที่ 1</font></a>
			<?php } ?>
			<?php if($arr['approval']['full_texts']){ ?>
				<a href="data/approval/<?=$arr['approval']['full_texts'];?>" target="_blank"><font color=blue>ไฟล์ที่ 2</font></a>
			<?php } ?>
		</td>
	</tr>
	<?php } ?>
	<tr class="tkk1-no-break">
		<td width="100%" bgcolor="#ffffff" colspan="2" align="center" class="mo-memo-body tkk1-center">
			<BR>
			<IMG SRC="laysen/<?=htmlspecialchars($__app_req['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<BR>
			(<?=$__app_req['name'];?>)
			<BR>
			<?=$__app_req['posit'];?>
			<?php if($__req_school !== '' && $__req_school !== trim(strip_tags((string)WEB_TITLE))){ ?>
			<BR>
			<?=$__req_school;?>
			<?php } ?>
			<BR><BR>
		</td>
	</tr>
<?php 
if($arr['approval']['enable_comment']){
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_APPROVAL_COMMENT." WHERE approval_id='".$arr['approval']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$__app_signer = mo_approval_signer_info($arr['comment'], $arr['user']);
		$count++;
?>
	<TR class="tkk1-no-break">
		<TD colspan="2" align="center" class="mo-memo-body tkk1-center">
			<?php if($arr['comment']['comment']=='อนุมัติ' || $arr['comment']['comment']=='ไม่อนุมัติ'){ ?>
				<?=thainumDigit($arr['comment']['comment']);?><BR>
			<?php } ?>
			<?php if($arr['comment']['detail']){ ?>
				<?=thainumDigit($arr['comment']['detail']);?><br>
			<?php } ?>
			<IMG SRC="laysen/<?=htmlspecialchars($__app_signer['laysen'], ENT_QUOTES, 'UTF-8');?>"><br>
			(<?=($__app_signer['name']);?>)<br>
			<?php if($arr['comment']['work']==''){ ?>
				<?=($__app_signer['posit']);?><BR>
			<?php }?>
			<?php if($arr['comment']['work']=='1'){ ?>
				<?=WEB_D_DIRECTOR;?> <?=WEB_P_DIRECTOR;?><br>
			<?php }?>
			<?php if(($arr['comment']['work']=='2')AND($__app_signer['working']=='2')){ ?>
				<?=WEB_D_DIRECTOR;?> <?=WEB_R_DIRECTOR;?><BR>
			<?php }?>
			<?php if(($arr['comment']['work']=='2')AND($__app_signer['working']=='4')){ ?>
				<?=($__app_signer['posit']);?> <?=WEB_R_DIRECTOR;?><BR>
			<?php }?>
			<?php if(($arr['comment']['work']=='2')AND($__app_signer['working']=='12')){ ?>
				<?=($__app_signer['posit']);?><?=($__app_signer['school']);?> <?=WEB_R_DIRECTOR;?><BR>
			<?php }?>
			<?php if($arr['comment']['work']=='3'){ ?>
				<?=($__app_signer['posit']);?><br>
			<?php }?>
			<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'1','')." ");?></font>
			<BR><BR>
		</TD>
	</TR>
<?php 
	}
	$db->closedb ();
}
?>
	</TBODY>
</TABLE>
<?php
}
?>
