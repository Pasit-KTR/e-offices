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
    XLSX.writeFile(wb,'ทะเบียนรับ.xlsx');//Download ไฟล์ excel จากตาราง html โดยใช้ชื่อว่า report.xlsx
}
</script>
<?php 
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);
?>
<table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
	<td align="left" width="60%" class="unnamed2"><A HREF="?name=tkk2&file=tabainrub">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนรับหนังสือราชการ<?=$arr['year']['name'];?></B>&nbsp;</td>
	<td width="20%" class="unnamed2"><div align="right"><img src="images/iconfile/excel.png" width="20"/>&nbsp;<a href='#' id='download_link' onClick='javascript:ExcelReport();'>ดาวน์โหลดเอกสาร Excel</a>&nbsp;&nbsp;&nbsp;</div></td>
    </tr>
  </table>
</td>
</tr>
<tr>
<td Valign="top" >
<table width=100%  height=500   border="0" align="left" cellpadding="0" cellspacing="0">
    <tr >
		<td Valign="top" >
<table  id='myTable' width="100%"   border="0" align="center" cellpadding="0" cellspacing="2" bordercolor="#999999" bordercolordark="#FFFFFF">
	<tr height=25 bgcolor="#336633">
		<td width="5%"align="center"><font color="#FFFFFF"><B>เลขรับ</B></font></td>
		<td width="15%"align="center"><font color="#FFFFFF"><B>เลขหนังสือ</B></font></td>
		<td width="40%"align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="15%"align="center"><font color="#FFFFFF"><B>วัน-เดือน-ปี</B></font></td>
		<td width="20%"align="center"><font color="#FFFFFF"><B>จาก</B></font></td>
		<td width="10%"align="center"><font color="#FFFFFF"><B>ถึง</B></font></td>
	</tr>
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);


$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE (tabain like '%" . mysql_real_escape_string((string)($search ?? "")) . "%'   or topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%')  and praphet!='0' and year='".$arr['year']['name']."' ORDER BY id ASC ");
$count=0;
while($arr['tkk2'] = $db->fetch($res['tkk2'])){

$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['category']."'  ");
$arr['user'] = $db->fetch($res['user']);
 ?> 
 <tr bgcolor="#FFFFFF">
	<td  align="left"valign="top">&nbsp;<?php echo thainumDigit($arr['tkk2']['idtabain']); ?></td>
	<td  align="left"valign="top">&nbsp;<?php echo thainumDigit($arr['tkk2']['tabain']); ?></td>
	<td  align="left"valign="top">&nbsp;<?php echo thainumDigit($arr['tkk2']['topic']); ?></td>
	<td align="center"valign="top">	<?php echo @thainumDigit(thai_date_short($arr['tkk2']['post_date'],'',''));?></td>
	<td align="left"valign="top">&nbsp;<?php  echo thainumDigit($arr['tkk2']['school']); ?></td>
	<td align="left"valign="top">&nbsp; <?=thainumDigit(WEB_AREA);?></td>
  </tr>
<?php 
}
?>
</table>	

		  </TD>
        </TR>
      </TBODY>
    </TABLE>
