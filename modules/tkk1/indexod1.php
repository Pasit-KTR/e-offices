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
<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
		  <?php 
if($_GET['op'] == "tkk1_read"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
{
	
?>	<!-- tkk4 -->
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-2 mb-3 border-bottom">
	<h2 class="h5 fw-bold text-primary mb-0">📂 ตรวจสอบทะเบียนเสนอ (ผู้อำนวยการสำนักงานเขตพื้นที่การศึกษา)</h2>
	<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้าหลัก</a>
</div>
<form action="?name=admin&file=tkk1&op=tkk1_del&action=multidel" name="myform" method="post">
 <table width="100%" cellspacing="2" cellpadding="1" >
  <tr bgcolor="#336633" height=25>
   <td width="5%"  align=center ><font color="#FFFFFF"><B>ประเภท</B></font></td>
   <td  width="40%"align=center ><font color="#FFFFFF"><B>เรื่อง</B></font></td>
   <td width="15%"  align=center ><font color="#FFFFFF"><B>เจ้าของเรื่อง</B></font></td>
   <td width="15%" align=center ><font color="#FFFFFF"><B>ผู้ผ่านแฟ้ม</B></font></td>
   <td width="15&" align=center ><font color="#FFFFFF"><B>สถานะหนังสือ</B></font></td>
	<td width="10%" align=center ><font color="#FFFFFF"><B>แฟ้มหนังสือ</B></font></td>
 

  </tr>  
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//แสดงบทความ
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 7 ;
$SUMPAGE = $db->num_rows(TB_TKK1,"id","$SQLwhere comment1 ='รองผู้อำนวยการ' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE comment1 ='รองผู้อำนวยการ' or comment1 ='ผู้อำนวยการกลุ่ม' ORDER BY id DESC LIMIT $goto, $limit   ");
$count=0;
while($arr['tkk1'] = $db->fetch($res['tkk1']))
	{
?>
	<tr bgcolor="#E6FEDE">
     <td align="center" >
      <IMG SRC="myoffice/<?php  echo $arr['tkk1']['praphet'];?>.png">
     </td> 
     <td valign="top"><A HREF="popup.php?name=tkk1&file=readtkk1&id=<?php echo $arr['tkk1']['id'];?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 800} )" class="highslide"><?php echo $arr['tkk1']['topic'];?></A><?=$CommentIcon;?><?=NewsIcon(TIMESTAMP, $arr['tkk1']['post_date'], "images/icon_new.gif");?>
</td>
    	 <td align="center"  >
	<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
	<?php  echo $__tkk1_author['name'];?><br><?php echo ThaiTimeConvert($arr['tkk1']['post_date'],'','2');?>
	 </td>
	 <td align="center"  >
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['namecom']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>	 
 <?=$arr['user']['category_name'];?>
 <br>
 <?php 
					 if($arr['tkk1']['update_date']){ 	  
?>
  <?php echo ThaiTimeConvert($arr['tkk1']['update_date'],'','2');?>
<?php  } else {echo "-";}?>
	 </td>
<td align="center"  >
<?php  echo $arr['tkk1']['comment1'];?>
	 </td>
<td  align="center"  >	
<?php 
					 if($arr['tkk1']['comment1']){ 	  
?>
<A HREF="?name=tkk1&file=readodcheck&op=tkk1_edit&id=<?php  echo $arr['tkk1']['id'];?>">ดำเนินการต่อ</A>
		  <?php  } else {
		 echo "";
	 }?>
	 </td></tr>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
				</table>
 </form>	
				<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
					<tr>
						<td>
				<?php 
				SplitPage($page,$totalpage,"?name=tkk1&file=indexod1&op=tkk1_readod2");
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
else if($_GET['op'] == "tkk1_del" AND $_GET['action'] == "multidel"){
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
else if($_GET['op'] == "tkk1_del"){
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
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>