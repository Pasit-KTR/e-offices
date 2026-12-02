
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>

	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
				
				<TR>
					<TD>
<?php 
	if($_GET['op'] == "car_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
		$arr['car'] = $db->fetch($res['car']);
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
			@copy ($FILE['tmp_name'] , "caricon/".$arr[car][post_date].".jpg" );
			$original_image = "caricon/".$arr[car][post_date].".jpg" ;
			$desired_width = _Icar_W ;
			$desired_height = _Icar_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("caricon/".$arr[car][post_date].".jpg", "JPG");
*/		}

		// หาก category เป็นรายชื่อหลายคน (เช่น ,19,159,191,) ให้เอาเฉพาะรหัสผู้กดจัดเก็บออก เพื่อให้คนอื่นยังเห็นแจ้งเตือนของตัวเอง
		$new_cat = trim((string)($_POST['CATEGORY'] ?? 'o'));
		$cur_cat = trim((string)($arr['car']['category'] ?? ''));
		$cur_uid = intval($arr['user']['id'] ?? 0);
		if ($new_cat === 'o' && $cur_uid > 0 && strpos($cur_cat, ',') !== false) {
			$rem = array();
			foreach (explode(',', $cur_cat) as $__p) {
				$__pid = intval(trim($__p));
				if ($__pid > 0 && $__pid !== $cur_uid) {
					$rem[$__pid] = $__pid;
				}
			}
			$new_cat = !empty($rem) ? (',' . implode(',', array_values($rem)) . ',') : 'o';
		}

		if ($FILES['tmp_name'] != '' )
{
			   unlink($arr['car']['full_text'] ,"car/".$arr['car']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "car/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		@mysql_query("UPDATE `" . TB_CAR . "` SET `category`='" . mysql_real_escape_string($new_cat) . "', `enable_comment`='1' WHERE `id`=" . intval($_GET['id']) . " LIMIT 1");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส (ไม่ส่งแจ้งเตือนซ้ำเมื่อกดจัดเก็บ)
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		@mysql_query("UPDATE `" . TB_CAR . "` SET `category`='" . mysql_real_escape_string($new_cat) . "', `enable_comment`='1' WHERE `id`=" . intval($_GET['id']) . " LIMIT 1");
		$db->closedb ();
}	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>จัดเก็บเอกสารเรียบร้อยแล้ว</B></FONT><BR><BR>";
$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"0 ;url=?name=car&op=car_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'], $_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
		$arr['car'] = $db->fetch($res['car']);
		$db->closedb ();

//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

?>

<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=tabain2&op=car_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
	<tr> 
      <td align="center"><input type="hidden" name="CATEGORY" value="o"  checked>ทะเบียนการลา </td>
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
else if($_GET['op'] == "car_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$value."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$value."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=car\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "car_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_CAR," id='".$_GET[id]."' ");
			$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='".$_GET['id']."' ");
			$arr['car'] = $db->fetch($res['car']);
			$db->del(TB_CAR," id='".$_GET['id']."' "); 

			@unlink("cardata/".$arr['car']['post_date'].".txt");
			@unlink("caricon/".$arr['car']['post_date'].".jpg");
			@unlink("car/".$arr['car']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=car\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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