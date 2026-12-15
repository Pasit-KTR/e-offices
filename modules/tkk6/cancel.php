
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
/*		}
		if ((( $FILE['type']!="image/gif" ) AND ($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "tkk6icon/".$arr[tkk6][post_date].".jpg" );
			$original_image = "tkk6icon/".$arr[tkk6][post_date].".jpg" ;
			$desired_width = _Itkk6_W ;
			$desired_height = _Itkk6_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("tkk6icon/".$arr[tkk6][post_date].".jpg", "JPG");
*/		}

		if ($FILES['tmp_name'] != '' )
{
			if (!empty($arr['tkk6']['full_text'])) @unlink("tkk6/" . $arr['tkk6']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "tkk6/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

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
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=tkknola&op=tkknola_read&category=".$arr['tkknola']['category']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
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

		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE edit='".$arr['tkk6']['id']."'  ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		?>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
?>
<?php
// Make a MySQL Connection
$_GET['id'] = intval($_GET['id']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi SUM(numpoi)  FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  and la='กิจส่วนตัว'  "; 
$sql3="select sum(numpoi) as tt3 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='กิจส่วนตัว' and id<'$_GET[id]'  ";
			$dbquery3 = mysql_query($sql3);
			$result3= mysql_fetch_array($dbquery3);
			$kit=$result3['tt3'];

$sql4="select numpoi as tt4 from web_tkk6 where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='กิจส่วนตัว' and id='$_GET[id]' ";
			$dbquery4 = mysql_query($sql4);
			$result4= mysql_fetch_array($dbquery4);
			$kit1=$result4['tt4'];


?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=cancel&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
<table cellspacing="0" cellpadding="0" align="center"width="600" border="0">
  <tbody>
  <BR><B><U>หมายเหตุ</U><font color=blue>  ลา<?=$arr['tkk6']['la'];?> ของ <?=$arr['tkk6']['name'];?></font></B>
<BR>
  &nbsp;&nbsp;สถิติการลา
  
</b></font>
<BR>
    <tr bgcolor="#66FFFF"> 
      <td align="center"><B>ประเภทการลา</B></td>
      <td align="center"><B>จำนวนวันที่ลา</B></td>
      <td align="center"><B>ขอยกเลิก</B></td>
      <td height="25"><B>คงเหลือ</B></td>
    </tr>
   
    <tr bgcolor="#CCFFCC"> 
      <td align="left"><B>ลากิจส่วนตัว</B></td>
    <td align="center"><b><?php $a=(float)$kit+(float)$kit1; echo "" .round((float)$a,1);?></b></td>
      <td align="center"><B><INPUT TYPE="hidden" NAME="NUMPOI" VALUE="<?php $a=($kit1); echo "" .round((float)$a,1)-(float)$arr['tkknola']['tel']; ?>" size="5"OnKeyPress="return chkNumber(this)"><?=$arr['tkknola']['tel'];?></B></td>
      <td align="center"><B><?php $a=($kit1); echo "" .round((float)$a,1)-(float)$arr['tkknola']['tel'];?></B></td>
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
	<INPUT TYPE="submit" value=" บันทึกแก้ไขวันลา " name="submit"> 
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
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk6\"><B>กลับหน้า จัดการ</B></A>";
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
//		$db->del(TB_TKK6," id='".$_GET[id]."' ");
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
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk6\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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