<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);
// ตรวจสิทธิ์ ธุรการ (เงื่อนไขเดียวกับเมนูใน index.php)
if (!((($arr['user']['work']=='7')OR($arr['user']['turakan']=='7'))AND($arr['user']['status']==1))) {
	echo "ไม่มีสิทธิ์";
	return;
}
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
$arr['category'] = $db->fetch($res['category']);

$d = $_GET['d'];
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $d)) $d = date('Y-m-d');
$t = strtotime($d);
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');
?>
<link href="css/fonts/thsarabunnew.css" rel="stylesheet" type="text/css">
<style>
.rb { font-family:'THSarabunNew'; font-size:16pt; }
.rb .head { width:100%; margin-bottom:4px; }
.rb .head td { font-size:18pt; font-weight:bold; }
.rb table.reg { width:100%; border-collapse:collapse; border:1px solid #000; }
.rb table.reg th { border:1px solid #000; font-weight:bold; padding:2px 4px; }
.rb table.reg td { border-left:1px solid #000; border-right:1px solid #000; border-bottom:1px dotted #000; padding:2px 4px; vertical-align:top; }
.rb thead { display:table-header-group; }
.rb tr { page-break-inside:avoid; }
@media print {
	@page {
		size: A4 landscape;
		margin: <?=$__pm['top_css'];?> <?=$__pm['right_css'];?> <?=$__pm['bottom_css'];?> <?=$__pm['left_css'];?>;
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: 0;
			padding-bottom: <?=$__pm['top_right_pb_css'];?>;
		}
	}
	html, body { margin: 0 !important; padding: 0 !important; }
	.mo-doc-print-footer { display: none !important; }
	.noprint { display: none !important; }
}
</style>
<div class="rb">
<form class="noprint" method="get" action="popup.php">
	<input type="hidden" name="name" value="tkk2">
	<input type="hidden" name="file" value="printdaygroup">
	เลือกวันที่ <input type="date" name="d" value="<?=$d;?>">
	<input type="submit" value="แสดง">
	<input type="button" value="พิมพ์ / บันทึก PDF" onclick="window.print();">
	<hr>
</form>
<table class="head">
	<tr>
		<td align="left">ทะเบียนหนังสือรับ &nbsp;<?=$arr['category']['category_name'];?></td>
		<td align="right">วันที่ <?=thainumDigit(date("j",$t));?> เดือน <?=$thai_month_arr[date("n",$t)];?> พ.ศ. <?=thainumDigit(date("Y",$t)+543);?></td>
	</tr>
</table>
<table class="reg">
	<thead>
	<tr>
		<th width="8%">เลข<br>ทะเบียนรับ</th>
		<th width="10%">ที่</th>
		<th width="9%">ลงวันที่</th>
		<th width="12%">จาก</th>
		<th width="10%">ถึง</th>
		<th width="27%">เรื่อง</th>
		<th width="12%">การปฏิบัติ</th>
		<th width="12%">หมายเหตุ</th>
	</tr>
	</thead>
	<tbody>
<?php 
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE group_ska='".$arr['category']['id']."' AND DATE(FROM_UNIXTIME(post_date))='$d' ORDER BY idtabain ASC, id ASC ");
$count = 0;
while($arr['tkk2'] = $db->fetch($res['tkk2'])){
	$count++;
?>
	<tr>
		<td align="center"><?=thainumDigit($arr['tkk2']['idtabain']);?></td>
		<td><?=thainumDigit($arr['tkk2']['tabain']);?></td>
		<td align="center"><?=($arr['tkk2']['date']!="") ? thainumDigit(thai_date_short(strtotime($arr['tkk2']['date']))) : "-";?></td>
		<td><?=thainumDigit($arr['tkk2']['school']);?></td>
		<td>ผอ.<?=WEB_AREA;?></td>
		<td><?=thainumDigit($arr['tkk2']['topic']);?></td>
		<td>&nbsp;</td>
		<td>&nbsp;</td>
	</tr>
<?php 
}
if ($count==0) {
?>
	<tr><td colspan="8" align="center">ไม่มีหนังสือรับในวันนี้</td></tr>
<?php  } ?>
	</tbody>
</table>
</div>
