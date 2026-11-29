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
    XLSX.writeFile(wb,'ทะเบียนรับเดือนพฤศจิกายน.xlsx');//Download ไฟล์ excel จากตาราง html โดยใช้ชื่อว่า report.xlsx
}
</script>
<body>
  <table width=100%  height=450 border="0" align="left" cellpadding="0" cellspacing="0">
    <tr >
		<td Valign="top" >
  <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
	<td align="left" width="55%" class="unnamed2"><A HREF="?name=tkk2&file=tabainrub"><img src="images/back.png" width="20"align="absmiddle" >ทะเบียนรับ <?=WEB_AREA;?></A></td>
	<td width="45%"align="right"><img src="images/iconfile/excel.png" width="20"/>&nbsp;<a href='#' id='download_link' onClick='javascript:ExcelReport();'>ดาวน์โหลดเอกสาร Excel</a>&nbsp;&nbsp;&nbsp;</td>
    </tr>
  </table>
<?php 
$strSQL = "SELECT * FROM ".TB_TKK2." where  topic like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' and date(from_unixtime(post_date)) like '____-11-__' ";
$objQuery = mysql_query($strSQL) or die ("Error Query [".$strSQL."]");
$Num_Rows = mysql_num_rows($objQuery);


$strSQL .=" ORDER BY post_date asc ";
$objQuery  = mysql_query($strSQL);
?>
<br>
<table id='myTable' width="100%"   border="1" align="center" cellpadding="0" cellspacing="0" bordercolor="#999999" bordercolordark="#FFFFFF">
    <tr >
		<td Valign="top" align="center" colspan="6">ทะเบียนรับหนังสือราชการ เดือนพฤศจิกายน</td>
		</tr>
	<tr height=25 bgcolor="#009900">
		<td width="5%" class="unnamed1"><font color="#FFFFFF"><div align="center" class="style3"><B>เลขรับ</B></div></font></td>
		<td width="15%" class="unnamed1"><font color="#FFFFFF"><div align="center" class="style3"><B>เลขหนังสือ</B></div></font></td>
		<td width="30%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>เรื่อง</B></div></font></td>
		<td width="10%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>วัน-เดือน-ปี</B></div></font></td>
		<td width="25%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>จาก</B></div></font></td>
		<td width="25%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3"><B>ถึง</B></div></font></td>
	</tr>
<?php 
$i=1;
while($objResult = mysql_fetch_array($objQuery))
{

  if ($i%2==0) 
{
	?><tr height=25 bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr height=25 bgcolor="ffffff" class="unnamed1"><?php 
} ?>    
	<td class="unnamed2"><div align="left">&nbsp;<?php echo thainumDigit("$objResult[idtabain]"); ?></div></td>
	<td class="unnamed2"><div align="left">&nbsp;<?php echo thainumDigit("$objResult[tabain]"); ?></div></td>
	<td class="unnamed2"><div align="left"><A HREF="popup.php?name=tkk2&file=readtkk2&id=<?php  echo"$objResult[id]"; ?> " onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide">&nbsp;<?php echo thainumDigit("$objResult[topic]"); ?></A>
</div></td>
	<td class="unnamed2">	
	<?php 
		 $res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='$objResult[id]'  ");
		$arr['tkk2'] = $db->fetch($res['tkk2']); 
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['category']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
	<div align="center"><?php echo ("".thai_date_fullmonth(strtotime($arr['tkk2']['date']))."" );?></div></td>
	<td class="unnamed2"><div align="left">&nbsp;<?php  echo thainumDigit("$objResult[school]"); ?></div></td>
	<td class="unnamed2"><div align="left">&nbsp; <?=thainumDigit(WEB_AREA);?> </div></td>
  </tr>
<?php 
	$i++;
}
?>
</table>	
		<table width="100%"   border="0" align="center" c bordercolor="#999999" bordercolordark="#FFFFFF">
		<tr height=25>
		<td>
		</B>
			</td>
			</tr>
			</table>	
		</td>
	</tr>
  </table>
</body>
</html>