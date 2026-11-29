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
<TABLE cellSpacing=0 cellPadding=0 width=100% border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		   <?php 
if($_GET['op'] == "tkk9_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
	
?><!-- tkk4 -->
<hr>	

<form action="?name=admin&file=tkk9&op=tkk9_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
 <td width="5%"  align="center"><font color="#FFFFFF"><B>ที่</B></font></td>
   <td width="50%"align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="20%" align="center"><font color="#FFFFFF"><B>ผู้ส่ง</B></font></td>
   <td width="15%" align="center"><font color="#FFFFFF"><B>วันที่ส่ง</B></font></td>
   <td width="10%" align="center"><font color="#FFFFFF"><B>สถานะการรับ</B></font></td>
  </tr>  
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 15 ;
$SUMPAGE = $db->num_rows(TB_TKK9,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk9'] = $db->select_query("SELECT * FROM ".TB_TKK9." WHERE namecom='".$arr['user']['name']."' ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['tkk9'] = $db->fetch($res['tkk9']))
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
			<?php echo $arr['tkk9']['topic'];?><?=$CommentIcon;?><?=NewsIcon(TIMESTAMP, $arr['tkk9']['post_date'], "images/icon_new.gif");?>
		</td>
		<td valign="top"><CENTER>	
			<?php  echo $arr['tkk9']['posted'];?> </CENTER>
		</td>
		<td valign="top" align="center" ><IMG SRC="images/img_palakorn/mdate.gif">
			<font size=2  ><?php echo ThaiTimeConvert($arr['tkk9']['post_date'],'','2');?>
		</td>
		<td valign="top" align="center"  ><IMG SRC="images/img_palakorn/find.gif">  
			<a href="javascript:NewWindow('popup2.php?name=tkk9&file=readtkk9&id=<?php echo $arr['tkk9']['id'];?>','acepopup','450','400','center','front');">ตรวจสอบการรับ</a> 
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
		<!-- End tkk9 -->

<?php 
				SplitPage($page,$totalpage,"?name=tkk9&file=tabaingroup&op=tkk9_read");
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
else if($_GET['op'] == "tkk9_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk9'] = $db->select_query("SELECT * FROM ".TB_TKK9." WHERE id='".$value."' ");
			$arr['tkk9'] = $db->fetch($res['tkk9']);
			$db->del(TB_TKK9," id='".$value."' "); 

			@unlink("tkk9data/".$arr['tkk9']['post_date'].".txt");
			@unlink("tkk9icon/".$arr['tkk9']['post_date'].".jpg");
			@unlink("tkk9/".$arr['tkk9']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk9\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk9_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK9," id='".$_GET[id]."' ");
			$res['tkk9'] = $db->select_query("SELECT * FROM ".TB_TKK9." WHERE id='".$_GET['id']."' ");
			$arr['tkk9'] = $db->fetch($res['tkk9']);
			$db->del(TB_TKK9," id='".$_GET['id']."' "); 

			@unlink("tkk9data/".$arr['tkk9']['post_date'].".txt");
			@unlink("tkk9icon/".$arr['tkk9']['post_date'].".jpg");
			@unlink("tkk9/".$arr['tkk9']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk9\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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