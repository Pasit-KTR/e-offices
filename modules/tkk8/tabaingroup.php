<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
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
<TABLE cellSpacing=0 cellPadding=0 width=1000 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		   <?php 
if($_GET['op'] == "tkk8_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
	
?><!-- tkk4 -->
<hr>	

<form action="?name=admin&file=tkk8&op=tkk8_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
 <td width="20"  align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
   <td width=""align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="170" align="center"><font color="#FFFFFF"><B>ผู้ส่ง</B></font></td>
   <td width="130" align="center"><font color="#FFFFFF"><B>วันที่ส่ง</B></font></td>
   <td width="100" align="center"><font color="#FFFFFF"><B>สถานะการรับ</B></font></td>
  </tr>  
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 15 ;
$SUMPAGE = $db->num_rows(TB_TKK8,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_TKK8." WHERE namecom='".$arr['usersch']['name']."' ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['tkk8'] = $db->fetch($res['tkk8']))
	{
	if ($count==0) { echo "<TR>"; }

	if ($i%2==0) 
			{
				?><tr bgcolor="#FFFFCC"><?php 
			} else {
				?><tr bgcolor="#E6FE99" ><?php 
			} ?>

		<td valign="top"align="center" >
			 <?php  echo"".$i?>
		</td>
		<td valign="top">
			<?php echo $arr['tkk8']['topic'];?><?=$CommentIcon;?><?=NewsIcon(TIMESTAMP, $arr['tkk8']['post_date'], "images/icon_new.gif");?>
		</td>
		<td valign="top"><CENTER>	
			<?php  echo $arr['tkk8']['posted'];?> </CENTER>
		</td>
		<td valign="top" align="center" ><IMG SRC="images/img_palakorn/mdate.gif">
			<font size=2  ><?php echo ThaiTimeConvert($arr['tkk8']['post_date'],'','2');?>
		</td>
		<td valign="top" align="center"  ><IMG SRC="images/img_palakorn/find.gif">  
			<a href="javascript:NewWindow('popup2.php?name=tkk8&file=readtkk8&id=<?php echo $arr['tkk8']['id'];?>','acepopup','450','400','center','front');">ตรวจสอบการรับ</a> 
		</td>
	 </tr>

	<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 																																	
</table>
 </form>		
		<!-- End tkk8 -->

<?php 
				SplitPage($page,$totalpage,"?name=tkk8&file=tabaingroup&op=tkk8_read");
				echo $ShowSumPages ;
				echo "<BR>";
				echo $ShowPages ;
				?>	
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
else if($_GET['op'] == "tkk8_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_tkk8." WHERE id='".$value."' ");
			$arr['tkk8'] = $db->fetch($res['tkk8']);
			$db->del(TB_tkk8," id='".$value."' "); 

			@unlink("tkk8data/".$arr['tkk8']['post_date'].".txt");
			@unlink("tkk8icon/".$arr['tkk8']['post_date'].".jpg");
			@unlink("tkk8/".$arr['tkk8']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk8\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk8_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_tkk8," id='".$_GET[id]."' ");
			$res['tkk8'] = $db->select_query("SELECT * FROM ".TB_tkk8." WHERE id='".$_GET['id']."' ");
			$arr['tkk8'] = $db->fetch($res['tkk8']);
			$db->del(TB_tkk8," id='".$_GET['id']."' "); 

			@unlink("tkk8data/".$arr['tkk8']['post_date'].".txt");
			@unlink("tkk8icon/".$arr['tkk8']['post_date'].".jpg");
			@unlink("tkk8/".$arr['tkk8']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk8\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>