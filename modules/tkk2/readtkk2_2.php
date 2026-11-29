<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=700 height=500 border=0>
      <TBODY>
        <TR>
          <TD align=center vAlign=top>
		  <!-- tkk2 -->
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
$arr['tkk2'] = $db->fetch($res['tkk2']);

$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['tkk2']['group_ska']."' ");
$arr['working'] = $db->fetch($res['working']);
$db->closedb ();
{	
?>
<BR>
<BR>
<TABLE align=center cellSpacing=0 cellPadding=0 width=750  border=0 background="images/1234.jpg">
        <TR>
          <TD align=right vAlign=bottom>
		  <FONT COLOR=RED>
<?php 
		 if($arr['tkk2']['last_date']){ 	  
?>
		  <BR>เลขทะเบียนรับ <?=$arr['tkk2']['idtabain'];?>&nbsp;&nbsp;
		  <BR>ลงรับ :<?= ThaiTimeConvert($arr['tkk2']['last_date'],"","2");?>&nbsp;&nbsp;
<?php  } else {echo "";}?>
		  </FONT>
		  </TD>
		  </TR>
<tr>
    <td colspan="5"> <IMG SRC="images/crut.png"></td>
				 </tr>
 <tr>
    <td colspan="5"> <B><FONT COLOR="#003300" >เลขทะเบียน :  <?=$arr['tkk2']['tabain'];?> </B></td>
				 </tr>
 <tr>
    <td colspan="5"> <B><FONT COLOR="#003300">ลงวันที่  <?php echo ("".thai_date_fullmonth(strtotime($arr['tkk2']['date']))."" );?></B></B></td>
				 </tr>
 <tr>
    <td  colspan="3"><B><FONT COLOR="#003300">เรื่อง : <?=$arr['tkk2']['topic'];?></B>
	<br><B><FONT COLOR="#003300"><B>จาก :</B><?=$arr['tkk2']['school'];?><br>
	ถึง : <?php  echo $arr['working']['category_name'];?></FONT><br>
	วันที่ส่ง : วันที่ <?= ThaiTimeConvert($arr['tkk2']['post_date'],"");?>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['namecom']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<?php 
		 if($arr['tkk2']['namecom']==$arr['user']['id']){ 	  
?>
	<br>
	ผู้รับ : <?=$arr['user']['category_name'];?>  : วันที่ <?= ThaiTimeConvert($arr['tkk2']['update_date'],"");?>
<?php  } else {echo "";}?>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['category']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<br>
ที่อยู่หนังสือ :
<?php 
		 if($arr['tkk2']['category']==$arr['user']['id']){ 	  
?>
	 <?=$arr['user']['category_name'];?>
<?php  } else {echo "ทะเบียนรับ";}?>
	<BR>
	<BR>
	เอกสารแนบ : <?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
| <a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>" target="_blank"><b><u>หนังสือนำ</u></b></A> |
		  <?php  } else {echo "ไม่มีเอกสาร";}?>
	 <?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
 <a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย  1</u></b></A> |
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย  2</u></b></A> |
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย  3</u></b></A> | 
		  <?php  } else {
		 echo "";
	 }?>

	 <br><br> 
	 <?php  include("modules/tkk2/history.php"); ?>
	 <br><br>
	 </td>
  </tr>

<?php 
}
?>
			</TABLE>
			<!-- End tkk2 -->
		 </TD>
        </TR>
      </TBODY>
    </TABLE>