<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
if (empty($_GET['op'])) {
	require __DIR__ . '/portal.php';
	return;
}
?>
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
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>&nbsp;&nbsp;&nbsp;&nbsp;<b>บันทึกการขออนุญาตใช้รถยนต์ส่วนกลาง</>
<?php 
if($_GET['op'] == "car_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{

	//ดึงค่า
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);		
?>
		
<TABLE width="100%" align=center cellSpacing=1 cellPadding=1 border=0 >
  <tr bgcolor="#336633" height=25>
   <td width="5%"  align=center ><font color="#FFFFFF"><B>ประเภท</B></font></td>
   <td  align=center width="25%"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="20%"  align=center ><font color="#FFFFFF"><B>ผู้ส่งเรื่อง</B></font></td>
   <td width="20%" align=center ><font color="#FFFFFF"><B>ผู้ผ่านเรื่อง</B></font></td>
   <td width="15%" align=center ><font color="#FFFFFF"><B>สถานะ</B></font></td>
	<td width="10%" align=center ><font color="#FFFFFF"><B>แฟ้มเสนอ</B></font></td>
   <td width="5%" align=center ><font color="#FFFFFF"><B>ยกเลิก</B></font></td>
  </tr>  
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$__is_car_officer = (intval($arr['user']['car'] ?? 0) === 13 || intval($arr['user']['work'] ?? 0) === 13);
$__cat_param = mysql_real_escape_string((string)($_GET['category'] ?? ($arr['user']['id'] ?? '')));
if ($__cat_param !== '') {
	$__uid_cond = "category='{$__cat_param}' OR category LIKE '%,{$__cat_param},%' OR (cat='{$__cat_param}' AND COALESCE(category,'')!='o' AND COALESCE(comment1,'') NOT IN ('อนุญาต','ไม่อนุญาต'))";
	if ($__is_car_officer) {
		$__officer_pending = "(COALESCE(category,'')!='o' AND COALESCE(comment1,'') NOT IN ('อนุญาต','ไม่อนุญาต'))";
		$SQLwhere = " ({$__uid_cond} OR category='CAR_POOL' OR {$__officer_pending}) ";
		$SQLwhere2 = " WHERE ({$__uid_cond} OR category='CAR_POOL' OR {$__officer_pending}) ";
	} else {
		$SQLwhere = " ({$__uid_cond}) ";
		$SQLwhere2 = " WHERE ({$__uid_cond}) ";
	}
}
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_CAR,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR."  $SQLwhere2  ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['car'] = $db->fetch($res['car'])){
?>
<tr bgcolor="#FFFFFF">
     <td align="center" ><IMG SRC="myoffice/100.png"></td> 
     <td ><A HREF="javascript:NewWindow('popup2.php?name=car&file=readcar&id=<?php echo $arr['car']['id'];?> ','acepopup','1024','720','center','front');"><?php echo $arr['car']['topic'];?></A> 
	 </td>
     <td > <CENTER><?php  echo $arr['car']['name'];?><br><?php echo ThaiTimeConvert($arr['car']['post_date'],'','2');?></CENTER></td>
	 <td align="center"  >

 <?=$arr['car']['namecom'];?><br>
	<?php 
					 if($arr['car']['update_date']){ 	  
?>
  <?php echo ThaiTimeConvert($arr['car']['update_date'],'','2');?>
		  <?php  } else {
		 echo "-";
	 }?>
	 </td>
<td align="center"  >
<?php 
					 if($arr['car']['comment1']=='B'){ 	  
?>
เสนอ ผอ.กลุ่ม
<?php }?>
<?php 
					 if($arr['car']['comment1']=='A'){ 	  
?>
รอเสนอแฟ้ม
<?php }?>
<?php 
					 if($arr['car']['comment1']==1){ 	  
?>
รอเสนอแฟ้ม
<?php }?>
<?php 
					 if(($arr['car']['comment1']==3)OR($arr['car']['comment1']==4)){ 	  
?>
เจ้าหน้าที่
<?php }?>
<?php 
					 if(($arr['car']['comment1']==5)OR($arr['car']['comment1']==6)){ 	  
?>
เสนอ ผอ.กลุ่ม
<?php }?>
<?php 
					 if(($arr['car']['comment1']==7)OR($arr['car']['comment1']==8)){ 	  
?>
เสนอรองผู้บริหาร
<?php }?>
<?php 
					 if(($arr['car']['comment1']==9)OR($arr['car']['comment1']==10)){ 	  
?>
ผู้บริหาร
<?php }?>

<?php 
					 if($arr['car']['comment1']=='ไม่อนุญาต'){ 	  
?>
ไม่อนุญาต
<?php }?>
<?php 
					 if(($arr['car']['comment1']==11)OR($arr['car']['comment1']==12)){ 	  
?>
ส่งคืน<BR>
<?php  echo $arr['car']['reson'];?>

<?php }?>
<?php 
					 if($arr['car']['comment1']=='อนุญาต'){ 	  
?>
อนุญาต
<?php 
					 if(($arr['car']['comment1']=='อนุญาต')AND($arr['user']['car']==13)){ 	  
?>
<BR>
&nbsp;&nbsp;<A HREF="popup.php?name=car&file=addevent&id=<?php  echo $arr['car']['id']; ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><font color=blue><b><u><font color=red>บันทึกปฏิทินการใช้รถ</u><b></font></A>

<?php }?>
<?php }?>

</td>
<td  align="center"  >
<?php
$__row_cat = trim((string)($arr['car']['category'] ?? ''));
$__cur_uid_str = (string)intval($arr['user']['id'] ?? 0);
$__is_car_assignee = (
	$__row_cat === $__cur_uid_str
	|| ($__cur_uid_str !== '0' && strpos(',' . $__row_cat . ',', ',' . $__cur_uid_str . ',') !== false)
	|| ($__is_car_officer && $__row_cat === 'CAR_POOL')
);
if (!$__is_car_assignee) {
	echo '<span style="color:#64748b;">รอผู้เกี่ยวข้องดำเนินการ</span>';
} else {
?>
	
<!--เสนอแฟ้มลาพักผ่อน-->
<?php 
					 if($arr['car']['comment1']=='A'){ 	  
?>

<A HREF="?name=car&file=sent&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font></A>
<?php  }?>
<?php 
					 if($arr['car']['comment1']=='B'){ 	  
?>

<A HREF="?name=car&file=readone&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font></A>
<?php  }?>

<?php 
					 if($arr['car']['comment1']==2){ 	  
?>

<A HREF="?name=car&file=sent1&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>เสนอแฟ้ม</font></A>
<?php  }?>
<!--เสนอแฟ้มลาป่วย กิจ คลอด-->
<?php 
					 if(($arr['car']['comment1']==1) AND ($arr['user']['status']==1)){ 	  
?>
<A HREF="?name=car&file=sent&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>เสนอแฟ้ม</font></A>
<?php }?>

<?php 
					 if(($arr['car']['comment1']==1) AND ($arr['user']['status']==4)){ 	  
?>
<A HREF="?name=car&file=sentkru&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
<?php }?>

<!--นำส่งเจ้าหน้าที่วันลาป่วย-->
<?php 
					 if($arr['car']['comment1']==3){ 	  
?>
<A HREF="?name=car&file=sentturagan&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
<?php  } ?>
<!--นำส่งเจ้าหน้าที่วันลาพักผ่อน-->
<?php 
					 if($arr['car']['comment1']==4){ 	  
?>
<A HREF="?name=car&file=sentrest&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
<?php }?>
<!--เสนอ ผอ.กลุ่ม ลาป่วย กิจ คลอด-->
<?php 
					 if(($arr['car']['comment1']==5)){ 	  
?>
<A HREF="?name=car&file=readtwo&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
<?php }?>
<!--เสนอ ผอลกลุ่ม ลาพักผ่แน-->
<?php 
					 if(($arr['car']['comment1']==6)){ 	  
?>
<A HREF="?name=car&file=readtworest&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
<?php }?>
<!--เสนอรอง ลาป่วย-->
<?php 
					 if(($arr['car']['comment1']==7)){ 	  
?>
<A HREF="?name=car&file=readtree&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
<?php }?>
<!--เสนอรอง ลาพักผ่อน-->
<?php 
					 if(($arr['car']['comment1']==8)){ 	  
?>
<A HREF="?name=car&file=readtworest&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
<?php }?>

<!--เสนอ ผอ  ลาป่วย-->
<?php 
					 if($arr['car']['comment1']==9){ 	  
?>
<A HREF="?name=car&file=readod&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
  <?php }?>
<!--เสนอ ผอ  ลาผ่อน-->
<?php 
					 if($arr['car']['comment1']==10){ 	  
?>
<A HREF="?name=car&file=readodrest&op=car_edit&id=<?php  echo $arr['car']['id'];?>"><font color=red>ดำเนินการต่อ</font.</A>
		  <?php }?>
<!--อนุญาต / ไม่อนุญาต (ให้จัดเก็บได้อย่างเดียว)-->
<?php 
					 if($arr['car']['comment1']=='อนุญาต' || $arr['car']['comment1']=='ไม่อนุญาต'){ 	  
?>
<FORM NAME="myform_arc_<?=$arr['car']['id'];?>" METHOD=POST ACTION="?name=car&file=tabain2&op=car_edit&action=edit&id=<?php  echo $arr['car']['id'];?>" enctype="multipart/form-data">
<input type="hidden" name="CATEGORY" value="o">
<INPUT TYPE="submit" value="จัดเก็บ" name="submit" class="btn btn-outline-success btn-sm py-0 px-2"> 
</FORM>
<?php }?>
<?php } ?>
</td>
	 <td align=center >
<?php 
					 if($arr['car']['comment1']!='อนุญาต' && $arr['car']['comment1']!='ไม่อนุญาต' && ($arr['car']['cat']==$arr['user']['id'] || $__is_car_officer)){ 	  
?>
<?php 

if($_SESSION['user_user']){
?>
				  <a href="javascript:Confirm('?name=car&file=index2&op=car_del&id=<?php  echo $arr['car']['id'];?>&prefix=<?php  echo $arr['car']['post_date'];?>','กรณีไม่อนุญาตลบวันลาออกไป');"><IMG alt=ลบ SRC="images/delete.gif"></a>
<?php 
}
?>
<?php }?>

 <?php 
					 if($arr['car']['category']=='o'){ 	  
?>
<IMG SRC="images/tick.png">
<?php }?>
	
	 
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

 </form>		
 </TR>
 </TD>
 </TABLE>
				<BR>
				<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
					<tr>
						<td>
				<?php 
				SplitPage($page,$totalpage,"?name=car&op=car_read&category=".$_GET['category']."");
				echo $ShowSumPages ;	
				echo $ShowPages ;
				//	CheckUser($_SESSION['user_user']);
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
				$arr['user'] = $db->fetch($res['user']);
				?> 
				<meta http-equiv="refresh" content="60 ;url=?name=car&op=car_read&category=<?=$arr['user']['id'];?>">			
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
					</TD>
				</TR>
			</TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>