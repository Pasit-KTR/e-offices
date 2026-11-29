<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
<?php  if($update == '1' ){
//======================================================== BEGIN ===== UPLOAD 1 ============
	if (is_uploaded_file($_FILES['filesw']['tmp_name'])) { 
	$__vimg = mo_sec_validate_image_upload($_FILES['filesw'], (string)($_SESSION['admin_user'] ?? 'admin'));
	if (empty($__vimg['ok'])) {
		echo "<script language='javascript'>alert(" . json_encode($__vimg['error'], JSON_UNESCAPED_UNICODE) . ");javascript:history.back();</script>";
		exit();
	}
	$filesw_name = substr ($filesw, -4);
	$filesw_name=intval($idedit); //SEC-021: a numeric id, never a path
	#ตรวจสอบชนิดของไฟล์
	$sizefile = $_FILES["filesw"]["size"]; 
	if($sizefile>20248) {echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้รูปภาพ 30  kb ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}	
			if (function_exists('mo_tkk1_backfill_user_snapshots')) mo_tkk1_backfill_user_snapshots($filesw_name);
			if (function_exists('mo_approval_backfill_user_snapshots')) mo_approval_backfill_user_snapshots($filesw_name);
			if (function_exists('mo_comment_backfill_user_snapshots')) mo_comment_backfill_user_snapshots($filesw_name);
			copy($_FILES['filesw']['tmp_name'],"laysen/". $filesw_name.".jpg" );	
			mo_sec_audit_log('upload_laysen', (string)($_SESSION['admin_user'] ?? 'admin'), 'อัปโหลดลายเซ็นบุคลากร ID ' . $filesw_name, 'admin');
}
//======================================================== END ======= UPLOAD 1 ============
} ?>
      <table align="right"cellspacing="0" cellpadding="0" width="500" border="0">
        <tbody>
          <tr>
            <td valign=top>
<?php 
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
                   <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                         <tr>
                              <td height="1" class="dotline"><CENTER><a href="javascript:window.open('','_self');window.close()" >close window</a><br><br><IMG SRC="laysen/<?=$arr['user']['id'];?>.jpg" >
							  </CENTER>
							  </td>
                         </tr>
                          <tr>
                          <td>
						<BR>
 <!-- แสดงผลรายการ -->
<?php 
  if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
			    "update_date"=>"".TIMESTAMP.""						
//				)," username='$Admin_User' ");
			)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\">ลายเซ็นของ <BR>".$arr['user']['category_name']."<br></FONT><BR></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>จัดการลายเซ็นเรียบร้อยแล้ว</B><BR>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
                           <form method="post" name="frmregis" action="?name=admin&amp;file=signature2&amp;op=minepass_edit&amp;action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
                                        <table width="500">
											<tr>
											<td align=center>จัดการลายเซ็นของ<?=$arr['user']['category_name'];?>	</td>
											<tr>
                                            <td align=center width=400>
											<BR>
											<BR>
											<input name="filesw" type="file" id="filesw" size="30">
											</td>
											</tr>
											<tr>
                                            <td align=center>
											<BR><BR>
											<input name="idedit" type="hidden" id="idedit" value="<?=$arr['user']['id'];?>">
											<input name="update" type="hidden" id="update" value="1">
											<input type="submit" name="Submit" value="  บันทึกการแก้ไข    ">
											</td>
                                          </tr>
                                        </table>
                                    </form>
<?php 
 }
}
?>
		</td>
		</tr>
    </table>
    <br>
</form>
	</td>
	</tr>
 </tbody>
</table>
