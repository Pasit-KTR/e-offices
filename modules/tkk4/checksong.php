<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
            <BR>
<TABLE width="500" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk2&op=tkk2_del&action=multidel" name="myform" method="post">
 <table align=center width="500" cellspacing="2" cellpadding="1" background="images/1234.jpg">
  <tr height=25>
   <td  width="100%" align=center ><font color=red><center><B><u>ตรวจสอบเอกสาร</u></B></center></font></td>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$query = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($query);
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query1 = $db->select_query("SELECT * FROM ".TB_TKK4."   WHERE cat='".$arr['user']['id']."' or posted='".$arr['user']['id']."' ORDER BY update_date DESC limit 1");
while($arr['tkk4'] = $db->fetch($query1)){

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['tkk4']['kom']."'  ");
$arr['category'] = $db->fetch($res['category']);

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk4']['cat']."'  ");
$arr['user'] = $db->fetch($query);
?>
</tr>
<tr > 
     <td valign="top" align="right"> <A HREF="popup.php?name=tkk4&file=addarea&op=tkk4_add" onClick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 900, objectHeight: 800} )" class="highslide"><font color="#000000" size="2" face="MS Sans Serif, Tahoma, sans-serif"><b><A HREF="?name=tkk4&file=editschool&op=tkk4_edit&&id=<?php echo $arr['tkk4']['id'];?> "><FONT COLOR="red" size=3><img src="images/textedit.gif"> แก้ไข</a></b></FONT></a><br></td>
</tr>
<tr>
    <td width="500"  colspan="5"> 
<FONT COLOR="#000000" >เลขทะเบียน :  <?php echo htmlspecialchars(function_exists('mo_tkk4_format_tabain') ? mo_tkk4_format_tabain($arr['tkk4'], true) : (string)($arr['tkk4']['tabain'] ?? ''), ENT_QUOTES, 'UTF-8');?>
	<BR>
	<FONT COLOR="#000000">เรื่อง : <?php echo $arr['tkk4']['topic'];?>
	<BR>
ลงวันที่  <?php echo "".thai_date_fullmonth(strtotime($arr['tkk4']['date'])." " );?>
	<BR>
ถึง <?=$arr['tkk4']['group_ska'];?>
	<BR>
<FONT COLOR="#000000">ผู้ส่ง : <?=$arr['user']['category_name'];?>  <?=$arr['category']['category_name'];?>
<BR>
<FONT COLOR="#000000">ว/ด/ป ที่ส่ง: <?php echo ThaiTimeConvert($arr['tkk4']['post_date'],'1','');?>
<BR>
	<?php 
					 if($arr['tkk4']['full_text']){ 	  
?>
<FONT COLOR="#0000FF">เอกสาร :
<a href="data/tkk4/<?=$arr['tkk4']['full_text'];?>" target="_blank"><FONT COLOR="#FF0000"><b>หนังสือนำ</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk4']['full_texts']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_texts'];?>" target="_blank"><FONT COLOR="#0000FF" ><b>แนบฉบับ 1</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk4']['full_textu']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_textu'];?>" target="_blank"><FONT COLOR="#0000FF"><b>แนบฉบับ 2</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk4']['full_texto']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_texto'];?>" target="_blank"><FONT COLOR="#0000FF" ><b>แนบฉบับ 3</b></A>,
		  <?php  } else {
		 echo "";
	 }?>
 <?php 
					 if($arr['tkk4']['full_texty']){ 	  
?>
<a href="data/tkk4/<?=$arr['tkk4']['full_texty'];?>" target="_blank"><FONT COLOR="#0000FF"><b>แนบฉบับ 4</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <BR><BR>
</td>


	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
				</table>

 </form>		</TR></TD></TABLE>
				<table border="0" cellpadding="0" cellspacing="1" width="770" align=center>
					<tr>
						<td>
				
						</td>
					</tr>
				</table>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
