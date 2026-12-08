<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
function autoTab2(obj,typeCheck){
        if(typeCheck==1){
            var pattern=new String("__-____-____"); // กำหนดรูปแบบในนี้
            var pattern_ex=new String("-"); // กำหนดสัญลักษณ์หรือเครื่องหมายที่ใช้แบ่งในนี้                 
        }
        var returnText=new String("");
        var obj_l=obj.value.length;
        var obj_l2=obj_l-1;
        for(i=0;i<pattern.length;i++){           
            if(obj_l2==i && pattern.charAt(i+1)==pattern_ex){
                returnText+=obj.value+pattern_ex;
                obj.value=returnText;
            }
        }
        if(obj_l>=pattern.length){
            obj.value=obj.value.substr(0,pattern.length);           
        }
}
</script>
<script language="JavaScript">

function check_charname(ch){
var len, digit;
if(ch == " "){ 
return false;
len=0;
}else{
len = ch.length;
}
for(var i=0 ; i<len ; i++)
{
digit = ch.charAt(i)
if(!(digit >="0" && digit <="9")){
; 
}else{
return false; 
} 
} 
return true;
}

//***************************************
function check_number(ch){
var len, digit;
if(ch == " "){ 
return false;
len=0;
}else{
len = ch.length;
}
for(var i=0 ; i<len ; i++)
{
digit = ch.charAt(i)
if(digit >="0" && digit <="9"){
; 
}else{
return false; 
} 
} 
return true;
}

//******************************************
function checkregis() {

if(!check_charname(document.frmregis.CATEGORY.value) ){
alert('กรุณากรอก ตัวอักษร เท่านั้น');
document.frmregis.CATEGORY.select() ;
return false;
}

if(document.frmregis.CATEGORY.value=="") {
alert("กรุณากรอก ชื่อ-นามสกุล") ;
document.frmregis.CATEGORY.select() ;
return false ;
}

if(document.frmregis.POSIT.value=="") {
alert("กรุณากรอ") ;
document.frmregis.POSIT.select() ;
return false ;
}

if(document.frmregis.TEL.value=="") {
alert("กรุณากรอ") ;
document.frmregis.TEL.select() ;
return false ;
}
//********************************************
}
</script>
<div class="container-fluid px-0">
  <div class="card border-0 shadow-sm mx-auto" style="max-width: 860px;">
    <div class="card-header bg-white py-3 text-center">
      <h5 class="fw-bold mb-0">👤 ข้อมูลส่วนตัวของบุคลากร</h5>
    </div>
    <div class="card-body p-3 p-md-4">
<?php 

 if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา	
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET[id]."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
		}		
 if($update == '1' ){
//==========================================================================================
//======================================================== BEGIN ===== UPLOAD 1 ============
//==========================================================================================

	if (is_uploaded_file($_FILES['filesw']['tmp_name'])) { 
	$filesw_name = substr ($filesw, -4);
			
	
	//SEC-019: name the avatar after the logged-in user's own id, never a request value
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['me'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
	$arr['me'] = $db->fetch($res['me']);
	$filesw_name = intval($arr['me']['id']);

#ตรวจสอบชนิดและขนาดของไฟล์
$sizefile = $_FILES["filesw"]["size"]; 
if($sizefile>102400) {echo "<script language='javascript'>" ;
				echo "alert('กรุณาใช้รูปภาพ 30  kb ')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
}

			
			move_uploaded_file($_FILES['filesw']['tmp_name'],"usericon/" . $filesw_name.".jpg" );	
	}
//==========================================================================================
//======================================================== END ======= UPLOAD 1 ============
//==========================================================================================
	
	
			if(!$_POST['WORKING'] OR !$_POST['POSIT'] OR !$_POST['SANGKAD'] OR !$_POST['CATEGORY_NAME'] OR !$_POST['STATUS'] OR !$_POST['SCHOOL'] OR !$_POST['COTTON'] OR !$_POST['TEL']){
				$ProcessOutput .= "<div class=\"text-center py-4\">";
				$ProcessOutput .= "<div class=\"alert alert-warning d-inline-block\">⚠️ <b>กรอกข้อมูลไม่ครบ</b></div><br>";
				$ProcessOutput .= "<a href=\"javascript:history.go(-1);\" class=\"btn btn-outline-secondary btn-sm\">⬅️ กลับไปแก้ไข</a>";
				$ProcessOutput .= "</div>";
			}else{
				$User_User = $_SESSION['user_user'];
				$__pw_changed = ((string)($_POST['PASSWORD'] ?? '') !== '');
				if($__pw_changed){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "index.php";
				}else{
					//SEC-003: keep the stored hash; never take one from the browser
					$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
					$res['oldpass'] = $db->select_query("SELECT password FROM ".TB_user." WHERE username='".mysql_real_escape_string($_SESSION['user_user'])."' ");
					$arr['oldpass'] = $db->fetch($res['oldpass']);
					$NewPass = $arr['oldpass']['password'];
					$URLre = "?name=user&file=main";
				}
				
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$__upd_data = array(
					//SEC-003: the username is read-only; never rename the account from POST
					"password"=>"$NewPass",
					"category_name"=>"$_POST[CATEGORY_NAME]",
					"posit"=>"$_POST[POSIT]",
					//SEC-020: sangkad is set by an administrator
					"school"=>"$_POST[SCHOOL]",
					//SEC-020: working is set by an administrator
					"cotton"=>"$_POST[COTTON]",
					"tel"=>"".((preg_match('/^[123]$/', trim($arr['user']['tel'])) || preg_match('/^\s*[123]\s*$/', $_POST['TEL'])) ? $arr['user']['tel'] : $_POST['TEL'])."", //SEC-039		
					"level"=>"3", //SEC-018: the form always posts 3; never take the permission level from the browser		
					"status"=>"".(in_array($_POST['STATUS'], array('4', '5')) ? $_POST['STATUS'] : '5')."", //SEC-018: only the two radio values
					"pic"=>"$_POST[PIC]",
					"update_date"=>"".TIMESTAMP.""
				);
				$db->update_db(TB_user, $__upd_data, " username='$User_User' ");
				$__auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
				if ($__auth_db !== '' && $__auth_db !== DB_NAME) {
					$db->connectdb($__auth_db, DB_USERNAME, DB_PASSWORD);
					$__cols = array();
					$__cq = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "`");
					while ($__cq && ($__cr = $db->fetch($__cq))) {
						if (!empty($__cr['Field'])) $__cols[$__cr['Field']] = true;
					}
					$__sync_data = $__upd_data;
					if (!empty($__cols)) {
						foreach (array_keys($__sync_data) as $__sk) {
							if (!isset($__cols[$__sk])) unset($__sync_data[$__sk]);
						}
					}
					if (!empty($__sync_data)) {
						$db->update_db(TB_user, $__sync_data, " username='" . mysql_real_escape_string((string)$User_User) . "' ");
					}
					$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				}
				$db->closedb ();
				if ($__pw_changed) {
					mo_clear_auth_session($User_User);
					$ProcessOutput .= "<div class=\"text-center py-4\">";
					$ProcessOutput .= "<div class=\"alert alert-success d-inline-block\">✅ <b>เปลี่ยนรหัสผ่านเรียบร้อยแล้ว</b><br><span class=\"small\">ระบบกำลังออกจากระบบอัตโนมัติ กรุณาเข้าสู่ระบบใหม่</span></div><br>";
					$ProcessOutput .= "<a href=\"index.php\" class=\"btn btn-primary btn-sm\">เข้าสู่ระบบใหม่ทันที</a>";
					$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2;url=index.php\">";
					$ProcessOutput .= "</div>";
				} else {
					$ProcessOutput .= "<div class=\"text-center py-4\">";
					$ProcessOutput .= "<div class=\"alert alert-success d-inline-block\">✅ <b>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</b></div><br>";
					$ProcessOutput .= "<a href=\"?name=user&amp;file=login\" class=\"btn btn-primary btn-sm\">กรุณารอกลับหน้าหลักสมาชิก</a>";
					$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=user&file=user&op=minepass_edit&showedit=".$arr['user']['id']."\">";
					$ProcessOutput .= "</div>";
				}
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่าของผู้ดูแลระบบออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
      <form method="post" name="frmregis" action="?name=user&amp;file=user&amp;op=minepass_edit&amp;action=edit" enctype="multipart/form-data" onSubmit="return checkregis()">
        <div class="row g-3 align-items-center mb-4 p-3 rounded bg-light border">
          <div class="col-12 col-sm-4 text-center">
<?php 
		  $__u_uid  = intval($arr['user']['id'] ?? 0);
		  $__u_cand = !empty($arr['user']['pic']) ? ('usericon/' . basename((string)$arr['user']['pic']) . '.jpg') : '';
		  $__u_fb   = $__u_uid > 0 ? ('usericon/' . $__u_uid . '.jpg') : '';
		  if ($__u_cand !== '') clearstatcache(true, $__u_cand);
		  if ($__u_fb !== '') clearstatcache(true, $__u_fb);
		  if ($__u_cand !== '' && is_file($__u_cand)) {
			  $__u_pic = $__u_cand . '?v=' . @filemtime($__u_cand);
		  } elseif ($__u_fb !== '' && is_file($__u_fb)) {
			  $__u_pic = $__u_fb . '?v=' . @filemtime($__u_fb);
		  } else {
			  $__u_pic = 'usericon/user.jpg';
		  }
		  $__u_sign_file = 'laysen/' . $__u_uid . '.jpg';
		  clearstatcache(true, $__u_sign_file);
		  $__u_has_sign = ($__u_uid > 0 && is_file($__u_sign_file));
		  $__u_sign = $__u_has_sign ? ($__u_sign_file . '?v=' . @filemtime($__u_sign_file)) : '';
?>
            <img src="<?= htmlspecialchars($__u_pic, ENT_QUOTES, 'UTF-8'); ?>" alt="ภาพสมาชิก" class="img-thumbnail" width="100" height="120" style="object-fit:cover;">
          </div>
          <div class="col-12 col-sm-8 text-center">
<?php if ($__u_has_sign) { ?>
            <img src="<?= htmlspecialchars($__u_sign, ENT_QUOTES, 'UTF-8'); ?>" alt="ลายเซ็น" class="img-fluid mb-2" style="max-height: 90px;">
<?php } else { ?>
            <div class="small text-muted border rounded bg-white py-3 px-4 mb-2">ยังไม่มีรูปลายเซ็น</div>
<?php } ?>
            <div class="fw-semibold mb-2"><?=$arr['user']['category_name'];?></div>
            <a href="javascript:NewWindow('popup2.php?name=usersch&file=signature2&showedit=<?php echo $arr['user']['id'];?>','acepopup','500','400','center','front');" class="btn btn-sm btn-outline-danger">✍️ แก้ไขลายเซ็น</a>
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">ชื่อผู้ใช้ :</label>
          <div class="col-sm-9">
            <input type="text" name="USERNAME" class="form-control bg-light text-danger" value="<?=$arr['user']['username'];?>" readonly="readonly" />
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">รหัสผ่าน :</label>
          <div class="col-sm-9">
            <input type="password" name="PASSWORD" class="form-control" value="" />
            <div class="form-text text-danger">*ถ้าไม่ต้องการเปลี่ยนรหัสผ่านให้คงค่าว่างไว้</div>
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">ชื่อ-นามสกุล :</label>
          <div class="col-sm-9">
            <input type="text" NAME="CATEGORY_NAME" class="form-control" value="<?=$arr['user']['category_name'];?>" />
          </div>
        </div>

<?php 
 if($arr['user']['status']==1){ 	  
?>
        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">ตำแหน่ง :</label>
          <div class="col-sm-9">
            <select NAME="POSIT" class="form-select"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." ORDER BY level,category_name ");
while ($arr['category'] = $db->fetch($res['category'])){
	 echo "<option value=\"".$arr['category']['category_name']."\" ";
		if($arr['category']['category_name'] == $arr['user']['posit']){echo " Selected";};
		echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
            </select>
          </div>
        </div>
        <input type="hidden" name="SCHOOL" value="<?=WEB_AREA;?>" readonly="readonly" />
<?php  } else {echo ""; }?>

<?php 
 if(($arr['user']['status']==4) OR ($arr['user']['status']==5)){ 	  
?>
        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">โรงเรียน :</label>
          <div class="col-sm-9">
            <select NAME="SANGKAD" class="form-select"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' ORDER BY name ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['id']."\"";
if($arr['usersch']['id'] == $arr['user']['sangkad']){echo " Selected";};
	   echo ">".$arr['usersch']['name']."</option>";
}
$db->closedb ();
?>
            </select>
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">ยืนยันโรงเรียน :</label>
          <div class="col-sm-9">
            <select NAME="SCHOOL" class="form-select"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE radab='1' ORDER BY name ");
while ($arr['usersch'] = $db->fetch($res['usersch'])){
	   echo "<option value=\"".$arr['usersch']['name']."\"";
if($arr['usersch']['name'] == $arr['user']['school']){echo " Selected";};
	   echo ">".$arr['usersch']['name']."</option>";
}
$db->closedb ();
?>
            </select>
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">ตำแหน่ง :</label>
          <div class="col-sm-9">
            <select NAME="POSIT" class="form-select"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE school='1' ORDER BY id ASC");
while ($arr['category'] = $db->fetch($res['category'])){
	 echo "<option value=\"".$arr['category']['category_name']."\" ";
		if($arr['category']['category_name'] == $arr['user']['posit']){echo " Selected";};
		echo ">".$arr['category']['category_name']."</option>";
}
$db->closedb ();
?>
            </select>
          </div>
        </div>
<?php  } else {echo ""; }?>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">ฝ่าย :</label>
          <div class="col-sm-9">
            <select NAME="COTTON" class="form-select"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['cotton'] = $db->select_query("SELECT * FROM ".TB_COTTOM_CAT."  ORDER BY id  ");
while ($arr['cotton'] = $db->fetch($res['cotton'])){
	   echo "<option value=\"".$arr['cotton']['id']."\"";
if($arr['cotton']['id'] == $arr['user']['cotton']){echo " Selected";};
	   echo ">".$arr['cotton']['category_name']."</option>";
}
$db->closedb ();
?>
            </select>
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">กลุ่ม :</label>
          <div class="col-sm-9">
            <select NAME="WORKING" class="form-select"><option></option>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='4' or status='5'ORDER BY id ");
while ($arr['category'] = $db->fetch($res['category'])){

echo "<option value=\"".$arr['category']['level']."\" ";
		if($arr['category']['level'] == $arr['user']['working']){echo " Selected";};
		echo ">".$arr['category']['category_name']."</option>";

}
$db->closedb ();
?>
            </select>
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">โทรศัพท์ มือถือ :</label>
          <div class="col-sm-9">
            <input type="text" name="TEL" id="TEL" class="form-control" value="<?=$arr['user']['tel'];?>" onkeyup="autoTab2(this,1)" />
          </div>
        </div>

        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">สิทธิการใช้ :</label>
          <div class="col-sm-9">
            <input type="hidden" name="LEVEL" id="LEVEL" value="3">
            <div class="form-check">
<?php 
if($arr['user']['status']=='4'){ 	
?>
              <input type="radio" class="form-check-input" name="STATUS" id="status4" value="4" checked>
<?php  } else {echo '<input type="radio" class="form-check-input" name="STATUS" id="status4" value="4">'; }?>
              <label class="form-check-label fw-semibold" for="status4">ผ.อ.ร.ร./รักษาการในตำแหน่ง</label>
            </div>
          </div>
        </div>

        <input type="hidden" name="PIC" id="PIC" value="<?=$arr['user']['id'];?>" />

<?php  if($showedit != '') { ?>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$sql="select * from web_user where id=$showedit ";
	$dbquery = mysql_query($sql);
	$result = mysql_fetch_array($dbquery);
?>
        <div class="row mb-3 align-items-center">
          <label class="col-sm-3 col-form-label text-sm-end fw-semibold">รูปภาพ :</label>
          <div class="col-sm-9">
            <input name="filesw" type="file" id="filesw" class="form-control" />
            <input name="idedit" type="hidden" id="idedit" value="<?php echo "$result[id]"; ?>">
            <input name="update" type="hidden" id="update" value="1">
            <div class="form-text text-danger">ขนาดของไฟล์ไม่เกิน 100kb หรือรูปขนาด 120x160</div>
          </div>
        </div>
<?php  } ?>

        <div class="row mt-4">
          <div class="col-sm-9 offset-sm-3">
            <button type="submit" class="btn btn-primary px-4 fw-semibold">💾 แก้ไขข้อมูลส่วนตัว</button>
          </div>
        </div>
      </form>
      <div class="mt-4">
<?php mo_telegram_render_profile_widget('user', intval($arr['user']['id'])); ?>
      </div>
<?php 
	}else{
		//กรณีไม่ผ่าน
		echo $PermissionFalse ;
	}
}
?>
    </div>
  </div>
</div>
