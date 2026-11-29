
<script language="JavaScript" type="text/JavaScript">
<!--
function MM_jumpMenu(targ,selObj,restore){ //v3.0
  eval(targ+".location='"+selObj.options[selObj.selectedIndex].value+"'");
  if (restore) selObj.selectedIndex=0;
}
//-->
</script>
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500  border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>	  
		  <?php 
if($_GET['op'] == "tkk6_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);		
?>
		
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0 >
<form action="?name=admin&file=tkk6&op=tkk6_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="5%"  align=center ><font color="#FFFFFF"><B>ที่</B></font></td>
   <td  align=center width="30%"><font color="#FFFFFF"><B>เจ้าของเรื่อง</B></font></td>
   <td width="15%" align=center ><font color="#FFFFFF"><B>เรื่อง</B></font></td>
  <td width="20%"  align=center ><font color="#FFFFFF"><B>ว/ด/ป ที่ลา</B></font></td>
   <td width="10%" align=center ><font color="#FFFFFF"><B>สถานะ</B></font></td>
   <td width="10%" align=center ><font color="#FFFFFF"><B>ดูรายการ</B></font></td>
   <td width="10%" align=center ><font color="#FFFFFF"><B>ยกเลิกวันลา</B></font></td>
  </tr>  
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKK6,"id","$SQLwhere  cat='".$arr['user']['id']."'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6."  WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  ORDER BY date1 DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk6'] = $db->fetch($res['tkk6'])){
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE edit='".$arr['tkk6']['id']."' ORDER BY id ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);		
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['category']."'  ");
		$arr['user'] = $db->fetch($res['user']);
	if ($count==0) { echo "<TR>"; }

  if ($i%2==0) 
{
	?><tr bgcolor="#C9FBC8" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#E6FE99" class="unnamed2"><?php 
} ?>
     <td align="center" >
      <IMG SRC="myoffice/100.png">
     </td> 
     <td valign="top"><?php  echo $arr['tkk6']['name'];?></td>
 <td><?php echo $arr['tkk6']['topic'];?></td>
  <td align="center"  ><?php echo ("".thai_date_short(strtotime($arr['tkk6']['date1']))."" );?> - <?php echo ("".thai_date_short(strtotime($arr['tkk6']['date2']))."" );?></td>
<td align="center"  >
<?php 
					 if(($arr['tkk6']['comment1']==1)OR($arr['tkk6']['comment1']==2)){ 	  
?>
เสนอแฟ้มลา
<?php }?>
<?php 
					 if(($arr['tkk6']['comment1']==3)OR($arr['tkk6']['comment1']==4)){ 	  
?>
เจ้าหน้าที่วันลา
<?php }?>
<?php 
					 if(($arr['tkk6']['comment1']==5)OR($arr['tkk6']['comment1']==6)){ 	  
?>
เสนอผู้อำนวยการกลุ่ม
<?php }?>
<?php 
					 if(($arr['tkk6']['comment1']==7)OR($arr['tkk6']['comment1']==8)){ 	  
?>
เสนอรองผู้อำนวยการ
<?php }?>
<?php 
					 if(($arr['tkk6']['comment1']==9)OR($arr['tkk6']['comment1']==10)){ 	  
?>
เสนอผู้บริหาร
<?php }?>
<?php 
					 if($arr['tkk6']['comment1']=='อนุญาต'){ 	  
?>
อนุญาต
<?php }?>
<?php 
					 if($arr['tkk6']['comment1']=='ไม่อนุญาต'){ 	  
?>
ไม่อนุญาต
<?php }?>
<?php 
					 if($arr['tkk6']['comment1']=='ส่งคืน'){ 	  
?>
แก้ไข
<?php }?>	
</td>
	
 <?php 
					 if(($arr['tkk6']['la']=='ป่วย') OR ($arr['tkk6']['la']=='กิจส่วนตัว') OR ($arr['tkk6']['la']=='คลอดบุตร')){ 	  
?>
     <td align="center" ><A HREF="javascript:NewWindow('popup2.php?name=tkk6&file=readtkk6_1&id=<?php echo $arr['tkk6']['id'];?> ','acepopup','1024','720','center','front');"><IMG alt=ดู SRC="images/View.png"></A> 
	 </td>
	  <?php   }?>
<?php 
					 if($arr['tkk6']['la']=='พักผ่อน'){ 	  
?>
     <td align="center" ><A HREF="javascript:NewWindow('popup2.php?name=tkk6&file=readtkk6&id=<?php echo $arr['tkk6']['id'];?> ','acepopup','1024','720','center','front');"><IMG alt=ดู SRC="images/View.png"></A> 
	  <?php   }?>
 </td>
 <td align="center" >
<?php 
					 if(($arr['tkk6']['la']=='พักผ่อน')OR($arr['tkk6']['la']=='กิจส่วนตัว')){ 	  
?>
<?php 
					 if(($arr['tkk6']['comment1']=='อนุญาต')AND($arr['tkk6']['fix']==1)and($arr['tkknola']['edit']=='')){ 	  
?>
<A HREF="?name=tkknola&file=add&op=tkknola_add&id=<?php echo $arr['tkk6']['id'];?>">เขียนคำขอ</A>
<?php   }?>
 <?php   }?>
</td>

</TR>
<?php 
	$i++;

?>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 				
			<!-- End tkk3 -->

				</table>

 </form>		</TR></TD></TABLE>
				<BR>
				<table border="0" cellpadding="0" cellspacing="1" width="100%" align=right>
					<tr>
						<td>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk6&file=checkall&op=tkk6_read&cat=".$_GET['cat']."");
	echo $ShowSumPages ;
	echo $ShowPages ;
				?> 

					
			<!-- End tkk3 -->
<?php 
	}
?>	

<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$value."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$value."' "); 

			@unlink("tkk6data/".$arr['tkk6']['post_date'].".txt");
			@unlink("tkk6icon/".$arr['tkk6']['post_date'].".jpg");
			@unlink("tkk6/".$arr['tkk6']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk3\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//	$db->del(TB_TKK3," id='".$_GET[id]."' ");
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$_GET['id']."' "); 

			@unlink("tkk6data/".$arr['tkk6']['post_date'].".txt");
			@unlink("tkk6icon/".$arr['tkk6']['post_date'].".jpg");
			@unlink("tkk6/".$arr['tkk6']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk6&file=index\"><B>กลับหน้าู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>

						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>