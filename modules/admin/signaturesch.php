
<?php  CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']); //SEC-021: admin only, like the other signature pages
if($update == '1' ){
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================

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
if($sizefile>20480) {echo "<script language='javascript'>" ;
				echo "alert('กรุณาใช้รูปภาพ 20  kb ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}

			
			if (function_exists('mo_tkk1_backfill_user_snapshots')) mo_tkk1_backfill_user_snapshots($filesw_name);
			if (function_exists('mo_approval_backfill_user_snapshots')) mo_approval_backfill_user_snapshots($filesw_name);
			if (function_exists('mo_comment_backfill_user_snapshots')) mo_comment_backfill_user_snapshots($filesw_name);
			move_uploaded_file($_FILES['filesw']['tmp_name'],"laysen/" . $filesw_name.".jpg" );	
			mo_sec_audit_log('upload_laysen', (string)($_SESSION['admin_user'] ?? 'admin'), 'อัปโหลดลายเซ็นโรงเรียน ID ' . $filesw_name, 'admin');
	}
//==========================================================================================
//======================================================== END ======= UPLOAD 1 ============
//==========================================================================================
	
} ?>

      <table align="right"cellspacing="0" cellpadding="0" width="1000" border="0">
        <tbody>
          <tr>
            <td width="20"><img id="b1_r1_c1" height="15" alt="" 
                  src="images/main/b1_r1_c1.gif" width="20" border="0" /></td>
            <td background="images/main/b1_top_bg.gif"><img id="b1_r1_c3" 
                  height="15" alt="" src="images/main/b1_top_bg.gif" width="10" 
                  border="0" /></td>
            <td width="19"><img id="b1_r1_c4" height="15" alt="" 
                  src="images/main/b1_r1_c4.gif" width="19" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
	  <table cellspacing="0" cellpadding="0" width="500" border="0">
        <tbody>
          <tr>
            <td width="10" background="images/main/b1_r2_c1.gif" 
                  height="100%"><img id="b1_r2_c1" height="10" alt="" 
                  src="images/main/b1_r2_c1.gif" width="10" border="0" /></td>
            <td valign="top" width="100%" background="images/main/b1_ct_bg.gif" 
                height="100%"><div align="center">
                <table cellspacing="0" cellpadding="0" width="98%" border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                          <tr>
                            <td>
                              <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td height="1" class="dotline"><CENTER><a href="javascript:window.open('','_self');window.close()" >ปิดหน้าต่างนี้</a><BR> เมื่อปิดหน้าต่างนี้แล้ว กรุณารีเฟรซหน้าข้อมูลบุคลากร หรือ กด F5  หรือ ctrl+f5</CENTER></td>
                                </tr>
                                <tr>
                                  <td>
                                      <!-- แสดงผลรายการ -->

<?php  if($showedit != '') { ?>
<br>
  <form name="form2" method="post" action="?name=admin&file=signaturesch" enctype="multipart/form-data">
  <div align="left"><br>
    <table width="450"  border="0" align="center" cellpadding="0" cellspacing="0">
      
      <tr class="unnamed1">
        
		

<?php 
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$sql="select * from web_user where id=".intval($showedit)." "; //SEC-021
	//echo"$sql";
	$dbquery = mysql_query($sql);
	
		$result = mysql_fetch_array($dbquery);
		
	
?>

			<td class="unnamed2"><div align="center">
				แก้ไขลายเซ็นต์ ของ<BR> <b><?php  echo"$result[category_name]"; ?></b><BR>&nbsp;
				
			</div></td>
</tr>
<tr>
			<td class="unnamed2"><div align="center">
				
				<input name="filesw" type="file" id="filesw" size="30" >&nbsp;&nbsp;
				<input name="idedit" type="hidden" id="idedit" value="<?php  echo"$result[id]"; ?>">
				<input name="update" type="hidden" id="update" value="1">
			</div></td>
			</tr>
			<tr>
        <BR>
        <td><div align="center">
           <BR> <input type="submit" name="Submit" value="  บันทึกการแก้ไข    ">
        </div></td></tr>
        <td><label>
        </label></td>
      </tr>
    </table>
    <br>
</form>
  <?php  } ?>
<br>

<br>
									  <!-- แสดงผลรายการ -->
                                      
                                      <br />
                                    <br />
                                  </td>
                                </tr>
                              </table>
                            <br /></td>
                          </tr>
                      </table></td>
                    </tr>
                  </tbody>
                </table>
            </div></td>
            <td width="10" background="images/main/b1_r2_c5.gif" 
                  height="100%"><img id="b1_r2_c5" height="10" alt="" 
                  src="images/main/b1_r2_c5.gif" width="10" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
	  <table cellspacing="0" cellpadding="0" width="700" border="0">
        <tbody>
          <tr>
            <td width="20"><img id="b1_r4_c1" height="15" alt="" 
                  src="images/main/b1_r4_c1.gif" width="20" border="0" /></td>
            <td background="images/main/b1_foot_bg.gif"><img id="b1_r4_c3" 
                  height="15" alt="" src="images/main/b1_foot_bg.gif" width="10" 
                  border="0" /></td>
            <td width="19"><img id="b1_r4_c4" height="15" alt="" 
                  src="images/main/b1_r4_c4.gif" width="19" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
</div>
<script language="javascript">


function DoSearch()
{
	var id=document.form3.search.value;
			
				 location.href("?name=admin&file=signature2&search="+id);
			
}
function DoCancel()
{
	
				 location.href("?name=admin&file=signature2");
			
}

</script>