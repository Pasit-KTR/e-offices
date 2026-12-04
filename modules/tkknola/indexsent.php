<SCRIPT LANGUAGE='JAVASCRIPT' TYPE='TEXT/JAVASCRIPT'>
 <!--
var win=null;
function NewWindow(mypage,myname,w,h,pos,infocus){
if(pos=="random"){myleft=(screen.width)?Math.floor(Math.random()*(screen.width-w)):100;mytop=(screen.height)?Math.floor(Math.random()*((screen.height-h)-75)):100;}
if(pos=="center"){myleft=(screen.width)?(screen.width-w)/2:100;mytop=(screen.height)?(screen.height-h)/2:100;}
else if((pos!='center' && pos!="random") || pos==null){myleft=0;mytop=20}
settings="width=" + w + ",height=" + h + ",top=" + mytop + ",left=" + myleft + ",scrollbars=yes,location=no,directories=no,status=no,menubar=no,toolbar=no,resizable=no";win=window.open(mypage,myname,settings);
win.focus();}
// -->
</script>
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500  border=0>
      <TBODY>
        <TR>

          <TD vAlign=top>

		  <?php 
if($_GET['op'] == "tkknola_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);


	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);		

?>
		
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
			<h2 class="h5 fw-bold text-primary mb-0">📋 ทะเบียนยกเลิกวันลา</h2>
			<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
		</div>
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0 >

 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="5%"  align=center ><font color="#FFFFFF"><B>ประเภท</B></font></td>
   <td  align=center width="35%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="20%"  align=center ><font color="#FFFFFF"><B>ผู้ส่งเรื่อง</B></font></td>
   <td width="20%" align=center ><font color="#FFFFFF"><B>ผู้ผ่านเรื่อง</B></font></td>
   <td width="15%" align=center ><font color="#FFFFFF"><B>สถานะ</B></font></td>
   <td width="5%" align=center ><font color="#FFFFFF"><B>ยกเลิก</B></font></td>
  </tr>   
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_TKKNOLA,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkknola'] = $db->fetch($res['tkknola'])){
	if ($count==0) { echo "<TR>"; }
?>
			<tr bgcolor="#E6FEDE">
     <td align="center" >
      <IMG SRC="myoffice/100.png">
     </td> 
     <td ><A HREF="javascript:NewWindow('popup2.php?name=tkknola&file=readtkknola_1&id=<?php echo $arr['tkknola']['id'];?>','acepopup','1024','720','center','front');"><?php echo $arr['tkknola']['topic'];?></A> 
	 </td>
     <td > <CENTER><?php  echo $arr['tkknola']['name'];?><br><?php echo ThaiTimeConvert($arr['tkknola']['post_date'],'','');?></CENTER></td>
	 <td align="center"  >
 <?=$arr['tkknola']['namecom'];?><br>
	<?php 
					 if($arr['tkknola']['update_date']){ 	  
?>
  <?php echo ThaiTimeConvert($arr['tkknola']['update_date'],'','');?>
		  <?php  } else {
		 echo "-";
	 }?>
	 </td>
<td align="center"  >
<?php 
					 if($arr['tkknola']['comment1']==1){ 	  
?>
เสนอแฟ้ม
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']==3){ 	  
?>
เจ้าหน้าที่วันลา
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']==5){ 	  
?>
เสนอผู้อำนวยการกลุ่ม
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']==7){ 	  
?>
เสนอรองผู้อำนวยการ
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']==9){ 	  
?>
เสนอผู้บริหาร
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']==10){ 	  
?>
เสนอรักษาการ
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']=='อนุญาต'){ 	  
?>
อนุญาต
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']=='ไม่อนุญาต'){ 	  
?>
ไม่อนุญาต
<?php }?>
<?php 
					 if($arr['tkknola']['comment1']=='ส่งคืน'){ 	  
?>
แก้ไข
<?php }?>
</td>

	 <td align=center >

<?php 
					 if($arr['tkknola']['comment1']!='จัดเก็บ'){ 	  
?>
<?php 

if($_SESSION['user_user']){
	//Admin Login Show Icon
?>
				  <a href="javascript:Confirm('?name=tkknola&file=index2&op=tkknola_del&id=<?php  echo $arr['tkknola']['id'];?>&prefix=<?php  echo $arr['tkknola']['post_date'];?>','คุณมั่นใจในการลบหัวข้อนี้ ?');"><IMG SRC="images/delete.gif" border="0" alt="ลบ" ></a>
<?php 
}
?>
		  <?php  } else {
		 echo "";
	 }?>
 <?php 
					 if($arr['tkknola']['category']==2){ 	  
?>
<IMG SRC="images/tick.png">
		  <?php  } else {
		 echo "";
	 }?>
	 </td>
	 
	 </TR>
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
				<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
					<tr>
						<td>
				<?php 
				SplitPage($page,$totalpage,"?name=tkknola&file=indexsent&op=tkknola_read&category=".$_GET['category']."");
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