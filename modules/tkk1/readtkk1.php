<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.tkk1-print-footer, .tkk1-print-head, .tkk1-print-foot { display: none; }
.tkk1-print-shell { width: 80%; margin: 0 auto; background: #ffffff; table-layout: fixed; }
.tkk1-print-shell td { overflow-wrap: anywhere; word-break: break-word; }
.tkk1-head-wrap {
	position: relative;
	min-height: 64px;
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
	height: auto !important;
	display: block !important;
}
.tkk1-head-wrap .tkk1-head-title {
	font-weight: 700;
	color: #000000;
	line-height: 1.2;
}
@media print {
	@page { size: A4; margin: 0; }
	html, body { margin: 0 !important; padding: 0 !important; }
	.noprint, .mo-footer { display: none !important; }
	.tkk1-print-shell {
		width: 100% !important;
		height: auto !important;
		border-collapse: collapse;
		margin: 0 !important;
	}
	.tkk1-print-head { display: table-header-group; }
	.tkk1-print-foot { display: table-footer-group; }
	.tkk1-print-spacer-top { padding: 0 !important; border: 0 !important; }
	.tkk1-print-spacer-top > div { height: 1.8cm; }
	.tkk1-print-spacer-bottom { padding: 0 !important; border: 0 !important; }
	.tkk1-print-spacer-bottom > div { height: 2.2cm; }
	.tkk1-print-shell > tbody > tr > td {
		padding-left: 3cm !important;
		padding-right: 2cm !important;
	}
	.tkk1-print-shell > tbody > tr.tkk1-head-row > td {
		padding-left: 3cm !important;
		padding-right: 2cm !important;
	}
	.tkk1-no-break {
		page-break-inside: avoid;
		break-inside: avoid;
	}
	.tkk1-print-footer {
		display: block;
		position: fixed;
		bottom: 8mm;
		left: 3cm;
		right: 2cm;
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
$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='$_GET[id]' ");
$arr['tkk1'] = $db->fetch($res['tkk1']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);
$db->closedb ();
if(!$arr['tkk1']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$Filetkk1Topic = DATA_DIR."/tkk1text/".$arr['tkk1']['post_date'].".txt";
	$file_open = @fopen($Filetkk1Topic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($Filetkk1Topic)) > 0 ? @fread($file_open, $__sz) : "");
	if (is_resource($file_open)) @fclose($file_open);
	$Detail = stripslashes(FixQuotes($content));
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK1." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$db->closedb ();

	$detailHtml = thainumDigit($Detail);
	if (stripos($detailHtml, '<table') === false && !preg_match('~<div\b[^>]*>(?:(?!</div>).)*<div\b~is', $detailHtml)) {
		$detailBlocks = explode("\x00", preg_replace('~(</p>|</div>|<br\s*/?>)~i', "$1\x00", $detailHtml));
	} else {
		$detailBlocks = array($detailHtml);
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
	<tr class="tkk1-no-break"> 
		<td colspan="2" align="left"><FONT size=3><B>ส่วนราชการ </B>&nbsp;&nbsp;<?=WEB_TITLE;?>&nbsp;&nbsp;<?=$arr['tkk1']['kom'];?></FONT></td>
	</tr>
	<tr class="tkk1-no-break"> 
		<td colspan="2" align="left"><FONT size=3><B>ที่</B>.......................................................<?php echo thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''));?></FONT></td>
	</tr> 
	<tr class="tkk1-no-break"> 
		<td colspan="2" align="left"><FONT size=3><B>เรื่อง&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['topic']);?></FONT></td>
	</tr> 
	<tr class="tkk1-no-break"> 
		<td colspan="2" align="left"><FONT size=3><B>เรียน&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['tkk1']['num']);?></FONT></td>
	</tr> 
<?php foreach ($detailBlocks as $block) { if (trim($block) === '') continue; ?>
	<tr> 
		<td colspan="2" align="left" class="mo-memo-body"><?php echo $block;?></td>
	</tr> 
<?php } ?>
	<tr class="tkk1-no-break">
		<td width="100%" colspan="2" align="left">
			<BR>
<?php if (function_exists('mo_tkk1_refs_render')) echo mo_tkk1_refs_render($arr['tkk1']['id']); ?>
			เอกสารแนบ : 
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
while($arr['tkk1file'] = $db->fetch($res['tkk1file'])) {
	$str = $arr['tkk1file']['name'];
	$cutstr = substr($str,0,100);
	echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" ><font color=blue>".$cutstr." , </font></A>";
	$count++;
	$i++;
	if (($count%1) == 0) { echo ""; $count=0; }
}
?> 			
		
</td>
	</tr>
	<tr class="tkk1-no-break">
		<td width="100%" bgcolor="#ffffff" colspan="2" align="center">
<?php 
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<BR>
			(<?=$__tkk1_author['name'];?>)
			<BR>
			<?=$__tkk1_author['posit'];?>
<?php if($__tkk1_author['work']=='3'){ ?>
			<?=$__tkk1_author['school'];?>
<?php } ?>
			<BR><BR>
		</td>
	</tr>
<?php 
if($arr['tkk1']['enable_comment']){
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user']);
?>
	<TR class="tkk1-no-break">
		<TD colspan="2" align="center">
			<?php if($arr['comment']['detail']){ ?>
				<?php echo thainumDigit($arr['comment']['detail']);?><br>
			<?php }?>
			<?php if($arr['comment']['comment']){ ?>
				<?php echo thainumDigit($arr['comment']['comment']);?><br>
			<?php }?>
			<?php if($arr['comment']['comment3']){ ?>
				<?php echo thainumDigit($arr['comment']['comment3']);?><br>
			<?php }?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_signer['laysen'], ENT_QUOTES, 'UTF-8');?>"><br>
			(<?=($__tkk1_signer['name']);?>)<BR>
			<?php if($arr['comment']['work']==''){ ?>
				<?=($__tkk1_signer['posit']);?><BR>
			<?php }?>
			<?php if($arr['comment']['work']=='3'){ ?>
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if($arr['comment']['work']=='1'){ ?>
				<?=WEB_D_DIRECTOR;?> <?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if(($arr['comment']['work']=='2')AND($__tkk1_signer['working']!='12')){ ?>
				<?=($__tkk1_signer['posit']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if(($arr['comment']['work']=='2')AND($__tkk1_signer['working']=='12')){ ?>
				<?=($__tkk1_signer['posit']);?><?=($__tkk1_signer['school']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if($arr['comment']['work']=='4'){ ?>
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if($arr['comment']['work']=='5'){ ?>
				<?=($__tkk1_signer['posit']);?><BR><?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>
		</TD>
	</TR>
<?php 
		$count++;
	}
	$db->closedb ();
}
?>
	</TBODY>
</TABLE>
<?php 
}
?>
