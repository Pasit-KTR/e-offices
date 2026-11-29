
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script language="JavaScript">
	function chkNumber(ele)
	{
	var vchar = String.fromCharCode(event.keyCode);
	if ((vchar<'0' || vchar>'9') && (vchar != '.')) return false;
	ele.onKeyPress=vchar;
	}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
<?php 
	if($_GET['op'] == "tkk6_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE edit='".$arr['tkk6']['id']."'  ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
		//$FILE = $_FILES['FILE'];
		$FILES = $_FILES['filesw'];
		if (!$_POST['CATEGORY'] ){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"date1"=>"$_POST[DATE1]",
			"date2"=>"$_POST[DATE2]",
			"numpoi"=>"$_POST[NUMPOI]",
			"fix"=>"2",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK6,array(
			"category"=>"$_POST[CATEGORY]",
			"date1"=>"$_POST[DATE1]",
			"date2"=>"$_POST[DATE2]",
			"numpoi"=>"$_POST[NUMPOI]",
			"fix"=>"2",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลงทะเบียนส่งให้ธุรการ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=tkknola&category=".$arr['tkknola']['category']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
		$arr['tkk6'] = $db->fetch($res['tkk6']);
		
		$db->closedb ();
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE edit='".$arr['tkk6']['id']."'  ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
?>
<?php
$_GET['id'] = intval($_GET['id']);
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  "; 
$sql7="select sum(numpoi) as tt7 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  and la='พักผ่อน' and id<'$_GET[id]' ";
			$dbquery7= mysql_query($sql7);
			$result7 = mysql_fetch_array($dbquery7);
			$rest=$result7['tt7'];

$sql8="select numpoi as tt8 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='พักผ่อน' and id='$_GET[id]'   ";
			$dbquery8 = mysql_query($sql8);
			$num_rows8 = mysql_num_rows($dbquery8);
			$result8 = mysql_fetch_array($dbquery8);
			$rest1=$result8['tt8'];
?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=delnola&op=tkk6_del&action=multidel&id=<?=$_GET['id'];?>">
<table cellspacing="0" cellpadding="0" align="center"width="600" border="0">
  <tbody>
  <BR><B><U>หมายเหตุ</U><font color=blue>  ลา<?=$arr['tkk6']['la'];?> ของ <?=$arr['tkk6']['name'];?></font></B>
<BR>
    <tr bgcolor="#66FFFF"> 
      <td align="center"><B>ประเภทการลา</B></td>
      <td align="center"><B>จำนวนวันที่ลา</B></td>
      <td align="center"><B>ขอยกเลิก</B></td>
      <td align="center"height="25"><B>คงเหลือ</B></td>
    </tr>
 <tr bgcolor="#CC99ff"> 
      <td align="left"><B>ลาพักผ่อน</B></td>
       <td align="center"><b><?php $a=(float)$rest+(float)$rest1; echo "" .round((float)$a,1);?></b></td>
      <td align="center"><B><INPUT TYPE="hidden" NAME="NUMPOI" VALUE="<?php $a=($rest1); echo "" .round((float)$a,1)-(float)$arr['tkknola']['tel']; ?>" size="5"OnKeyPress="return chkNumber(this)"><?=$arr['tkknola']['tel'];?></B></td>
      <td align="center"><B><?php $a=($rest1); echo "" .round((float)$a,1)-(float)$arr['tkknola']['tel']; ?></B></td>
    </tr>
<tr> 
    <td  colspan="2" width="320"align="left">
<B>ตั้งแต่วันที่  </B><input type="date" name="DATE1" value="<?=$arr['tkk6']['date1'];?>" class="form-control form-control-sm d-inline-block" style="width:auto;background-color:#FFFF99">
</td>
    <td  colspan="2" width="300"align="left">
<B>ถึงวันที่  </B><input type="date" name="DATE2" value="<?=$arr['tkk6']['date2'];?>" class="form-control form-control-sm d-inline-block" style="width:auto;background-color:#FFFF99">
</td>
</tr>
</table><BR>
	  <p align="center"><strong> <font color="#0000FF" size="2" face="Microsoft Sans Serif" dir="ltr" lang="th"> 
 <font color="#FF0000" size="3" face="MS Sans Serif"><B>จัดการแก้ไขการลา<?=$arr['tkk6']['la'];?> ของ <?=$arr['tkk6']['name'];?></B></font><BR>
</td>
</tr>
	<tr> 
      <td><div align="center"><p align="center"><strong>  
<input type="hidden" name="CATEGORY" value="o"  checked>          
</td>
<td>
</tr>
	  <tr> 
      <td colspan="4"><div align="center">
				  <a href="javascript:Confirm('?name=tkk6&file=delnola&op=tkk6_del&id=<?php  echo $arr['tkk6']['id'];?>&prefix=<?php  echo $arr['tkk6']['post_date'];?>','ยกเลิกวันลาครั้งนี้ทั้งหมด?');"><B>บันทึกยกเลิกวันลา</B></a>
	</div></td>
    </tr>
  </table>
</td>
    </tr>
  </table>

</FORM>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
 if($_GET['op'] == "tkk6_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$value."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$value."' "); 

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE edit='".$arr['tkk6']['id']."'  ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
			@unlink(DATA_DIR."/tkk6/".$arr['tkk3']['full_text']);

			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";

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
			$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='".$_GET['id']."' ");
			$arr['tkk6'] = $db->fetch($res['tkk6']);
			$db->del(TB_TKK6," id='".$_GET['id']."' "); 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE edit='".$arr['tkk6']['id']."'  ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
			@unlink(DATA_DIR."/tkk3/".$arr['tkk6']['full_text']);

		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=tkknola&category=".$arr['tkknola']['category']."\">";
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
		  </TD>
        </TR>
      </TBODY>
    </TABLE>