<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
<!-- Begin
/* This script and many more are available free online at
The JavaScript Source!! http://javascript.internet.com
Created by: Jeremy Keith :: http://www.adactio.com/ */

function doPopups() {
  if (!document.getElementsByTagName) return false;
  var links=document.getElementsByTagName("a");
  for (var i=0; i < links.length; i++) {
    if (links[i].className.match("popup")) {
      links[i].onclick=function() {
        // Below - to open a full-sized window, just use: window.open(this.href);
        window.open(this.href, "", "top=40,left=40,width=600,height=800,scrollbars"); // กำหนดรูปแบบหน้าต่าง POPUP ที่นี่
        return false;
      }
    }
  }
}
window.onload=doPopups;
// End -->
</script>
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
          <TD  vAlign=top>
		  <?php 
if($_GET['op'] == "tkk6_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
?>	
<!-- tkk4 -->
<form action="?name=admin&file=tkk6&op=tkk6_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="5%"  align=center ><font color="#FFFFFF"><B>ที่</B></font></td>
   <td  align=center width="25%"><font color="#FFFFFF"><B>เจ้าของเรื่อง</B></font></td>
   <td width="10%"  align=center ><font color="#FFFFFF"><B>ประเภทการลา</B></font></td>
   <td width="20%" align=center ><font color="#FFFFFF"><B>ตั้งแต่วันที่</B></font></td>
   <td width="20%" align=center ><font color="#FFFFFF"><B>ถึงวันที่</B></font></td>
   <td width="15%" align=center ><font color="#FFFFFF"><B>สถานะ</B></font></td>
   <td width="5%" align=center ><font color="#FFFFFF"><B>ส่งไลน์</B></font></td>
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6."  WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  ORDER BY id DESC LIMIT 1 ");
while($arr['tkk6'] = $db->fetch($res['tkk6']))
	{ 
 ?>
<?php 
					 if(($arr['tkk6']['comment1']=='1') OR ($arr['tkk6']['comment1']=='2')OR($arr['tkk6']['comment1']=='3') OR ($arr['tkk6']['comment1']=='4')OR ($arr['tkk6']['comment1']=='5') OR ($arr['tkk6']['comment1']=='6') OR ($arr['tkk6']['comment1']=='7') OR ($arr['tkk6']['comment1']=='8') OR ($arr['tkk6']['comment1']=='9') OR ($arr['tkk6']['comment1']=='10') OR ($arr['tkk6']['comment1']=='ผู้บริหารเขต') OR ($arr['tkk6']['comment1']=='')){ 	  
?>
   <td width="90" align=center ><font color="#FFFFFF"><B>ยกเลิก</B></font></td>
 <?php  }?>
 
<?php 
					 if($arr['tkk6']['comment1']=='อนุญาต'){ 	  
?>
   <td width="90" align=center ><font color="#FFFFFF"><B>ดู</B></font></td>
 <?php  }?>
<?php  }?>
  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
//แสดงบทความ

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 1 ;
$SUMPAGE = $db->num_rows(TB_TKK6,"id","$SQLwhere cat='".$arr['user']['id']."'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6."  WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
while($arr['tkk6'] = $db->fetch($res['tkk6']))
	{
  if ($i%2==0) 
{
	?><tr bgcolor="#C9FBC8" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#E6FE99" class="unnamed2"><?php 
} ?>
     <td align="center" >
      <IMG SRC="myoffice/100.png">
     </td> 
     <td >
<?php  echo $arr['tkk6']['name'];?>
</td>

<?php 
					 if(($arr['tkk6']['la']=='ป่วย') OR ($arr['tkk6']['la']=='กิจส่วนตัว') OR ($arr['tkk6']['la']=='คลอดบุตร')){ 	  
?>
     <td ><A HREF="popup2.php?name=tkk6&file=readtkk6_1&id=<?php echo $arr['tkk6']['id'];?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 500, objectHeight: 500} )" class="highslide">ลา<?php echo $arr['tkk6']['la'];?></A> 
	 </td>
	  <?php   }?>
<?php 
					 if($arr['tkk6']['la']=='พักผ่อน'){ 	  
?>
     <td ><A HREF="javascript:NewWindow('popup2.php?name=tkk6&file=readtkk6&id=<?php echo $arr['tkk6']['id'];?>','acepopup','1024','720','center','front');">ลา<?php echo $arr['tkk6']['la'];?></A> 
	 </td>
	  <?php   }?>
	 <td>
<?php echo ("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" );?>	
	 </td>
<td>
<?php echo ("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" );?>
	 </td>
	 <td align=center>
<?php 
					 if(($arr['tkk6']['comment1']=='')){ 	  
?>
<font color=red>ดำเนินการต่อไม่ได้</font>
<?php }?>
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
<?php 
if($arr['tkk6']['edit']){ 	  
?>
<A HREF="?name=tkk6&file=sent&op=tkk6_edit&id=<?php  echo $arr['tkk6']['id'];?>">เสนอแฟ้ม</A>
<?php  }?>
</td>
     <td align=center><a href="https://lineit.line.me/share/ui" class="popup"><img src="images/line.png"width=20></a></td>
<?php 
					 if(($arr['tkk6']['comment1']=='3') OR ($arr['tkk6']['comment1']=='1')OR ($arr['tkk6']['comment1']=='2') OR ($arr['tkk6']['comment1']=='4') OR ($arr['tkk6']['comment1']=='5')OR ($arr['tkk6']['comment1']=='7') OR ($arr['tkk6']['comment1']=='6') OR ($arr['tkk6']['comment1']=='8') OR ($arr['tkk6']['comment1']=='9') OR ($arr['tkk6']['comment1']=='10')  OR ($arr['tkk6']['comment1']=='')){ 	  
?>
	 <td align=center>
<?php 

if($_SESSION['user_user']){
	//Admin Login Show Icon
?>
				  <a href="javascript:Confirm('?name=tkk6&file=index2&op=tkk6_del&id=<?php  echo $arr['tkk6']['id'];?>&prefix=<?php  echo $arr['tkk6']['post_date'];?>','ยกเลิกวันลาครั้งนี้ทั้งหมด?');"><IMG alt=ลบ SRC="images/delete.gif"></a>
<?php }?>
	 </td>

<?php }?>
<?php 
					 if($arr['tkk6']['comment1']=='อนุญาต'){ 	  
?>
<?php 
					 if($arr['tkk6']['la']=='พักผ่อน'){ 	  
?>
    <td align=center><A HREF="javascript:NewWindow('popup2.php?name=tkk6&file=readtkk6&id=<?php echo $arr['tkk6']['id'];?>','acepopup','1024','720','center','front');"><IMG alt=ดู SRC="images/View.png"></A> 
	 </td>
<?php   }?>
<?php 
					 if(($arr['tkk6']['la']=='ป่วย') OR ($arr['tkk6']['la']=='กิจส่วนตัว') OR ($arr['tkk6']['la']=='คลอดบุตร')){ 	  
?>
     <td align=center><A HREF="javascript:NewWindow('popup2.php?name=tkk6&file=readtkk6_1&id=<?php echo $arr['tkk6']['id'];?>','acepopup','1024','720','center','front');"><IMG alt=ดู SRC="images/View.png"></A> 
	 </td>
<?php   }?>
<?php   }?>
<?php 
					 if(($arr['tkk6']['la']=='ป่วย') OR ($arr['tkk6']['la']=='กิจส่วนตัว') OR ($arr['tkk6']['la']=='คลอดบุตร')){ 	  
?>
     <td align=center><A HREF="popup2.php?name=tkk6&file=readtkk6_1&id=<?php echo $arr['tkk6']['id'];?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 500, objectHeight: 500} )" class="highslide"></A> 
	 </td>
	  <?php   }?>
	 </tr>
	<?php 
$i++;
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
				</table>
 </form>	
				<table border="0" cellpadding="0" cellspacing="1" >
					<tr>
						<td>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk6&file=indexsent&category=".$_GET['category']."");
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
			</TD>
        </TR>

    </TABLE>	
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
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE id='".$value."' ");
			$arr['tkk3'] = $db->fetch($res['tkk3']);
			$db->del(TB_TKK3," id='".$value."' "); 

			@unlink("tkk3data/".$arr['tkk3']['post_date'].".txt");
			@unlink("tkk3icon/".$arr['tkk3']['post_date'].".jpg");
			@unlink("tkk3/".$arr['tkk3']['full_text']);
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
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK3," id='".$_GET[id]."' ");
			$res['tkk3'] = $db->select_query("SELECT * FROM ".TB_TKK3." WHERE id='".$_GET['id']."' ");
			$arr['tkk3'] = $db->fetch($res['tkk3']);
			$db->del(TB_TKK3," id='".$_GET['id']."' "); 

			@unlink("tkk3data/".$arr['tkk3']['post_date'].".txt");
			@unlink("tkk3icon/".$arr['tkk3']['post_date'].".jpg");
			@unlink("tkk3/".$arr['tkk3']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk3\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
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
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>