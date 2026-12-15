
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

	<TABLE cellSpacing=0 cellPadding=0 width="100%"  border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
				
				<TR>
					<TD>
<?php 
	if($_GET['op'] == "tkknola_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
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
			@copy ($FILE['tmp_name'] , "tkknolaicon/".$arr[tkknola][post_date].".jpg" );
			$original_image = "tkknolaicon/".$arr[tkknola][post_date].".jpg" ;
			$desired_width = _Itkknola_W ;
			$desired_height = _Itkknola_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("tkknolaicon/".$arr[tkknola][post_date].".jpg", "JPG");
*/		}

		if ($FILES['tmp_name'] != '' )
{
			if (!empty($arr['tkknola']['full_text'])) @unlink("tkknola/" . $arr['tkknola']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "tkknola/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"".htmlspecialchars($_POST['COMMENT1'])."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKKNOLA,array(
			"category"=>"$_POST[CATEGORY]",
			"comment1"=>"".htmlspecialchars($_POST['COMMENT1'])."",
			"enable_comment"=>"1"
		)," id=$_GET[id] ");
		$db->closedb ();
}	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลงทะเบียนส่งให้ธุรการ เรียบร้อยแล้ว</B></FONT><BR><BR>";
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=tkknola&op=tkknola_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
		$arr['tkknola'] = $db->fetch($res['tkknola']);
		$db->closedb ();

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql2="select sum(la='ป่วย') as tt2 from web_tkknola where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery2 = mysql_query($sql2);
			$result2 = mysql_fetch_array($dbquery2);
			$po=$result2['tt2'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql5="select sum(numpoi) as tt5 from web_tkknola where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery5 = mysql_query($sql5);
			$result5 = mysql_fetch_array($dbquery5);
			$po=$result5['tt5'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numkit SUM(numkit) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql6="select sum(numkit) as tt6 from web_tkknola where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery6 = mysql_query($sql6);
			$result6= mysql_fetch_array($dbquery6);
			$po=$result5['tt6'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql3="select sum(la='กิจส่วนตัว') as tt3 from web_tkknola where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery3 = mysql_query($sql3);
			$result3 = mysql_fetch_array($dbquery3);
			$po=$result3['tt3'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numklod SUM(numklod) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql7="select sum(numklod) as tt7 from web_tkknola where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery7 = mysql_query($sql7);
			$result7= mysql_fetch_array($dbquery7);
			$po=$result7['tt7'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' GROUP BY id"; 
$sql4="select sum(la='คลอดบุตร') as tt4 from web_tkknola where  cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery4 = mysql_query($sql4);
			$result4 = mysql_fetch_array($dbquery4);
			$po=$result4['tt4'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT la SUM(la) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql8="select sum(la='พักผ่อน') as tt8 from web_tkknola where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery8 = mysql_query($sql8);
			$result8 = mysql_fetch_array($dbquery8);
			$po=$result8['tt8'];
?>
<?php
// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numrest SUM(numrest) FROM web_tkknola  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql9="select sum(numrest) as tt9 from web_tkknola where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ";
			$dbquery9 = mysql_query($sql9);
			$result9= mysql_fetch_array($dbquery9);
			$po=$result9['tt9'];
?>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkknola&file=tabain2&op=tkknola_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
<table cellspacing="0" cellpadding="0" align="center"width="400" border="0">
 <tbody>สถิติการลาในปีงบประมาณนี้
<BR>
    <tr bgcolor="#66FFFF" > 
      <td align="center"><B>ประเภทการลา</B></td>
      <td align="center"><B>ครั้ง</B></td>
      <td align="center"><B>วัน</B></td>
    </tr>
    <tr bgcolor="#FFFFCC">
      <td align="left"><B>ลาป่วย</B></td>
      <td align="center"><b><font color=red><?php  echo number_format($result2['tt2'],''); ?></b></td>
      <td align="center"><B><?php  echo number_format($result5['tt5'],''); ?></B></td>
    </tr>
    <tr bgcolor="#CCFFCC"> 
      <td align="left"><B>ลากิจส่วนตัว</B></td>
     <td align="center"><b><?php  echo number_format($result3['tt3'],''); ?></b></td>
      <td align="center"><B><?php  echo number_format($result6['tt6'],''); ?></B></td>

    </tr>
    <tr bgcolor="#CCFF99"> 
      <td align="left"><B>ลาคลอดบุตร</B></td>
       <td align="center"><b><?php  echo number_format($result4['tt4'],''); ?></b></td>
      <td align="center"><B><?php  echo number_format($result7['tt7'],''); ?></B></td>

    </tr>
</tr>
    <tr bgcolor="#CCFF99"> 
      <td align="left"><B>ลาพักผ่อน</B></td>
       <td align="center"><b><?php  echo number_format($result8['tt8'],''); ?></b></td>
      <td align="center"><B><?php  echo number_format($result9['tt9'],''); ?></B></td>

    </tr>
</table>
	<tr> 
      <td align="center"><input type="hidden" name="CATEGORY" value="0"  checked>ทะเบียนยกเลิกการลา </td>
</tr>
</table>
</td>
</tr>
<tr> 
<td colspan="4"><div align="center"><INPUT TYPE="submit" value=" บันทึกจัดเก็บ" name="submit"> 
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
else if($_GET['op'] == "tkknola_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$value."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$value."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkknola\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkknola_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKKNOLA," id='".$_GET[id]."' ");
			$res['tkknola'] = $db->select_query("SELECT * FROM ".TB_TKKNOLA." WHERE id='".$_GET['id']."' ");
			$arr['tkknola'] = $db->fetch($res['tkknola']);
			$db->del(TB_TKKNOLA," id='".$_GET['id']."' "); 

			@unlink("tkknoladata/".$arr['tkknola']['post_date'].".txt");
			@unlink("tkknolaicon/".$arr['tkknola']['post_date'].".jpg");
			@unlink("tkknola/".$arr['tkknola']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkknola\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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