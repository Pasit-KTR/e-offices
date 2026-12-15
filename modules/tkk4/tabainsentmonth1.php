<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script src="assets/vendor/sheetjs-0.20.3/xlsx.full.min.js"></script>
<script src="assets/vendor/file-saver-2.0.5/FileSaver.min.js"></script>

<script>
function ExcelReport()//function สำหรับสร้าง ไฟล์ excel จากตาราง
{
    var sheet_name="excel_sheet";/* กำหหนดชื่อ sheet ให้กับ excel โดยต้องไม่เกิน 31 ตัวอักษร */
    var elt = document.getElementById('myTable');/*กำหนดสร้างไฟล์ excel จาก table element ที่มี id ชื่อว่า myTable*/

    /*------สร้างไฟล์ excel------*/
    var wb = XLSX.utils.table_to_book(elt, {sheet: sheet_name});
    XLSX.writeFile(wb,'ทะเบียนรับเดือนมกราคม.xlsx');//Download ไฟล์ excel จากตาราง html โดยใช้ชื่อว่า report.xlsx
}
</script>
<html>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<table width=100%  height=450 border="0" align="left" cellpadding="0" cellspacing="0">
    <tr>
		<td Valign="top" >
<?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

		$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC");
		$arr['category'] = $db->fetch($res['category']);
?>
<form name="form3" method="post" action="?name=tkk4&file=tabainsentmonth1">
  <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="55%" class="unnamed2"><b>&nbsp;&nbsp;ทะเบียนหนังสือส่ง</b></td>
<td width="45%"align="right">&nbsp;<img src="images/iconfile/excel.png" width="20"/>&nbsp;<a href='#' id='download_link' onClick='javascript:ExcelReport();'>ดาวน์โหลดเอกสาร Excel</a>&nbsp;&nbsp;&nbsp;</td>
    </tr>
  </table>
  <br>
  </form>

<table id='myTable'  width="100%"  border="1" align="center" cellpadding="0" cellspacing="0" bordercolor="#000000" >
    <tr >
		<td Valign="top" align="center" colspan="6">ทะเบียนส่งหนังสือราชการ เดือนมกราคม</td>
		</tr>
	<tr bgcolor="#FFFFFF">
		<td width="5%" align="center" "><b>ที่</b></td>
		<td width="15%" align="center" "><b>เลขหนังสือ</b></td>
		<td  width="40%align="center" "><b>เรื่อง</b></td>
	<td width="10%" align="center" "><b>วัน เดือน ปี</b></td>
		<td width="10%" align="center" "><b>จาก</b></td>
		<td width="25%" align="center" "><b>ถึง</b></td>
	</tr>
<?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
$arr['user'] = $db->fetch($res['user']);

$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC");
$arr['category'] = $db->fetch($res['category']);
//แสดงบทความ

$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_TKK4." WHERE year='".$arr['category']['name']."' and date(from_unixtime(post_date))   like '____-01-__'  ORDER BY id ASC  ");
$count=0;
while($arr['tkk4'] = $db->fetch($res['tkk4'])){
?>
<tr bgcolor="#FFFFFF">
	<td valign="top"><div align="left">&nbsp;<?php  echo $arr['tkk4']['idtabain']; ?></div></td>
	<td valign="top"><div align="left">&nbsp;<?php echo htmlspecialchars(function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($arr['tkk4'], true) : (string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></div></td>
	<td valign="top"><div align="left">&nbsp;&nbsp;<A HREF="?name=tkk4&file=readtkk4_3&id=<?php  echo $arr['tkk4']['id']; ?>">&nbsp;<?php echo $arr['tkk4']['topic']; ?></A></div></td>
		<td align="center" valign="top"><?php echo thai_date_short(strtotime($arr['tkk4']['date']),'','');?></td>
	<td valign="top"><div align="left">&nbsp;<?=WEB_AREA;?></div></td>
	<td valign="top"><div align="left">&nbsp;<?php echo $arr['tkk4']['group_ska']; ?></div></td>
  </tr>

<?php 
}
?>
</table>
&nbsp;&nbsp;
				<?php 
				SplitPage($page,$totalpage,"?name=tkk4&file=tabainsent&op=tkk4_read&search=$search");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
		  </TD>
        </TR>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>