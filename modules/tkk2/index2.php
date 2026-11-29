<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>

<TABLE cellSpacing=0 cellPadding=0 width=100% height="450"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top align=center><center><B>ตรวจสอบหนังสือส่ง</B></center>
		  <!-- tkk2 -->
			<table align=center width="600" cellspacing="2" cellpadding="1" background="images/1234.jpg">
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$SUMPAGE = $db->num_rows(TB_TKK2,"id","category");
	$page=$_GET['page'];
	if (empty($page)){
	$page=1;
}

$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE posted='".$arr['usersch']['id']."'  and year='".$arr['year']['name']."' ORDER BY id DESC LIMIT 1 ");
while($arr['tkk2'] = $db->fetch($res['tkk2']))
	{

$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['tkk2']['group_ska']."' ");
$arr['working'] = $db->fetch($res['working']);
 if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#E6FEDE" class="unnamed2"><?php 
} ?>
<tr>
<td valign="top">
<table width="600" height="300">
  <tr> 
    <td width="100" height="22" align="right" valign="top"><strong></strong></td>
    <td width="500" align="right" valign="top">
	<A HREF="popup.php?name=tkk2&file=addarea&op=tkk2_add" onClick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 900, objectHeight: 800} )" class="highslide"></center>
	 <div align=right><b><A HREF="?name=tkk2&file=editsent&op=tkk2_edit&id=<?php echo $arr['tkk2']['id'];?>"><FONT COLOR="red" size=3>แก้ไขหนังสือ</a></b></td>
  </tr>
  <tr> 
   <div align=center><FONT COLOR="red" size=3><b>ทะเบียนรับสารบรรณกลาง เลขที่ : <?=$arr['tkk2']['idtabain'];?>
    <td height="22" align="right" valign="top"><strong>เลขที่หนังสือ :</strong></td>
    <td align="left" valign="top">
	<?php echo $arr['tkk2']['tabain'];?>
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ลงวันที่ :</strong></td>
    <td align="left" valign="top">
	<?php echo "".thai_date_fullmonth(strtotime($arr['tkk2']['date'])."" );?>
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>เรื่อง :</strong></td>
    <td align="left" valign="top">
	<?php echo $arr['tkk2']['topic'];?>
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>ผู้ส่ง :</strong></td>
    <td align="left" valign="top">
	<?=$arr['usersch']['name'];?>
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ส่งถึง :</strong></td>
    <td align="left" valign="top">
<?php  echo $arr['working']['category_name'];?>
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>เอกสารแนบ :</strong></td>
    <td align="left" valign="top">
	<?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>"target="_blank"><b>หนังสือนำ</b></A> , 
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>"target="_blank"><b>เอกสารแนบ1</b></A> , 
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>"target="_blank"><b>เอกสารแนบ2</b></A> , 
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>"target="_blank"><b>เอกสารแนบ3</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	</td>
  </tr>
</table>
 </td>
        
</TR>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
				</table>
				
			<!-- End tkk2 -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
