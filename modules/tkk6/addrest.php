<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once('includes/director_proxy.in.php');
$__proxy = mo_proxy_resolve_actor($db);
if ($__proxy['requested'] && !$__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'ลาพักผ่อน');
	return;
}
?>
<script language="JavaScript">

//******************************************
function checkregis() {
 
if(document.myform.ADDRESS.value=="") {
alert("กรุณากรอกสถานที่") ;
document.myform.ADDRESS.select() ;
return false ;
}

if(document.myform.DATE.value=="") {
alert("กรุณาเลือกวันเดือนปีที่เขียน") ;
document.myform.DATE.select() ;
return false ;
}

if(document.myform.DATE1.value=="") {
alert("กรุณาเลือกวันเดือนปีที่ลา") ;
document.myform.DATE1.select() ;
return false ;
}

if(document.myform.DATE2.value=="") {
alert("กรุณาเลือกวันเดือนปีที่ลา") ;
document.myform.DATE2.select() ;
return false ;
}

if(document.myform.NUMPOI.value=="") {
alert("กรุณากรอกจำนวนวัน") ;
document.myform.NUMPOI.select() ;
return false ;
}

if(document.myform.SATANTI.value=="") {
alert("กรุณากรอกที่อยู่") ;
document.myform.SATANTI.select() ;
return false ;
}

if(document.myform.TEL.value=="") {
alert("กรุณากรอกหมายเลขโทรศัพท์") ;
document.myform.TEL.select() ;
return false ;
}

if(document.myform.DELEGATE_ID && document.myform.DELEGATE_ID.value=="") {
alert("กรุณาเลือกผู้รับมอบงาน (ผู้ปฏิบัติงานแทน)") ;
document.myform.DELEGATE_ID.focus() ;
return false ;
}
//********************************************
}
</script>
<script language="javascript">
function IsNumeric(sText,obj)
{
    var ValidChars = "0123456789.";
   var IsNumber=true;
   var Char;
   for (i = 0; i < sText.length && IsNumber == true; i++) 
      { 
      Char = sText.charAt(i); 
      if (ValidChars.indexOf(Char) == -1) 
         {
         IsNumber = false;
         }
      }
        if(IsNumber==false){
            alert("โปรดใช้ตัวเลขอารบิกครับ");
            obj.value=sText.substr(0,sText.length-1);
        }
   }
</script>

	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0 >
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0 >
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
					<BR>
<?php 
 if($_GET['op'] == "tkk6_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม Database
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
		}
		$is_school_dir = !$__proxy['active'] && function_exists('mo_is_school_director_user') && mo_is_school_director_user($arr['user']);
		$delegate_id = intval($_POST['DELEGATE_ID'] ?? 0);
		if (!$__proxy['active'] && !$is_school_dir && $delegate_id <= 0) {
			echo "<script language='javascript'>alert('กรุณาเลือกผู้รับมอบงาน (ผู้ปฏิบัติงานแทน)');history.back();</script>";
			exit();
		}
		if (!$_POST['TOPIC']) {
			echo "<script language='javascript'>alert('กรุณากรอกข้อมูลให้ครบถ้วน');history.back();</script>";
			exit();
		}

		//ทำการเพิ่มข้อมูลลงดาต้าเบส
		mo_require_valid_date_range($_POST['DATE1'] ?? '', $_POST['DATE2'] ?? '', $_POST['NUMPOI'] ?? null);
		$save_cat_rest = $__proxy['active'] ? "LA_POOL" : ($is_school_dir ? "LA_SCH" : (string)$delegate_id);
		$save_c1_rest  = ($__proxy['active'] || $is_school_dir) ? "4" : "B";
		$save_rs_rest  = ($__proxy['active'] || $is_school_dir) ? "" : (string)$delegate_id;
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		$db->add_db(TB_TKK6, array(
			"category"       => $save_cat_rest,
			"yearla"         => "$_POST[YEARLA]",
			"address"        => "$_POST[ADDRESS]",
			"date"           => "$_POST[DATE]",
			"topic"          => "$_POST[TOPIC]",
			"name"           => "$_POST[NAME]",
			"position"       => "$_POST[POSITION]",
			"kom"            => "$_POST[KOM]",
			"la"             => "$_POST[LA]",
			"numpoi"         => "$_POST[NUMPOI]",
			"reason"         => $save_rs_rest,
			"date1"          => "$_POST[DATE1]",
			"date2"          => "$_POST[DATE2]",
			"tel"            => "$_POST[TEL]",
			"satanti"        => "$_POST[SATANTI]",
			"comment1"       => $save_c1_rest,
			"cat"            => "$_POST[CAT]",
			"post_date"      => "" . TIMESTAMP . "",
			"enable_comment" => "1"
		));
		$db->closedb();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		if ($__proxy['active']) {
			mo_proxy_audit($__proxy, 'proxy_leave_add', 'ขออนุญาตลาพักผ่อน (' . (string)($_POST['DATE1'] ?? '') . ' - ' . (string)($_POST['DATE2'] ?? '') . ')');
		}
		$done_msg_rest = $__proxy['active']
			? 'ได้ทำการบันทึกลาพักผ่อนในนาม ผอ.เขต เรียบร้อยแล้ว'
			: ($is_school_dir ? 'ได้ทำการบันทึกและนำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) เรียบร้อยแล้ว' : 'ได้ทำการบันทึกและนำส่งผู้รับมอบงานเรียบร้อยแล้ว');
		$done_url_rest = $__proxy['active']
			? '?name=tkk6&file=from&op=tkk6_add&for_director=1'
			: ($is_school_dir ? ('?name=tkk6&file=myla2&category=' . $arr['user']['id']) : ('?name=tkk6&file=sentline&op=tkk6_read&category=' . $arr['user']['id']));
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>" . $done_msg_rest . "</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=" . $done_url_rest . "\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_add"){
	//////////////////////////////////////////// กรณีเพิ่ม Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		if ($__proxy['active']) {
			$arr['user'] = $__proxy['director'];
			$_POST['CAT'] = $arr['user']['id'];
			$_POST['CATEGORY'] = $arr['user']['id'];
		}
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
		$arr['working'] = $db->fetch($res['working']);
		
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."'  ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		
		$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE  yearla='".$arr['yearla']['name']."' ");
		$arr['category'] = $db->fetch($res['category']);
		?>
<?php
// Make สถิติพักผ่อน
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  GROUP BY id"; 
$sql8="select sum(numpoi) as tt8 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='พักผ่อน' and comment1='อนุญาต'  ";
			$dbquery8 = mysql_query($sql8);
			$result8= mysql_fetch_array($dbquery8);
			$sumrest=$result8['tt8'];
?>
 <?php 
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' ");
$arr['category'] = $db->fetch($res['category']);
?>

<?php
if ($__proxy['active']) {
	mo_proxy_render_banner($__proxy, 'ลาพักผ่อน');
}
?>
<script type="text/javascript" src="datepicker.js"></script>
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=addrest&op=tkk6_add&action=add<?=$__proxy['qs_amp'];?>" enctype="multipart/form-data" id="myform" onSubmit="return checkregis()">
<?php if ($__proxy['active']) { ?><input type="hidden" name="for_director" value="1"><?php } ?>
<tr><td width="100%" align="center"><font size="3" color="blue"><B>บันทึกลาพักผ่อน ของ  <?=$arr['user']['category_name'];?></B></font>
<BR>
<?php 
					 if(($arr['category']['cumulative']=='')AND($arr['category']['claim']=='')){ 	  
?>
<font color=red><b>ยังไม่มีการบันทึกวันลาสะสม โปรดติดต่อเจ้าหน้าที่วันลา</font></B>
<?php  } else {echo ""; }?>

<?php 
					 if($result8['tt8']>((float)$arr['category']['cumulative']+(float)$arr['category']['claim'])){ 	  
?>	  
	  &nbsp;&nbsp;<font color=red>( คุณกำลังลาเกินจากสิทธิแล้ว <?php $a=((float)$arr['category']['cumulative']+(float)$arr['category']['claim']-(float)$sumrest);echo "" .round((float)$a,1)?> วัน )</font></B><?php $sumrest;?>
<?php  } else {echo ""; }?>
<?php 
					 if((($result8['tt8']==((float)$arr['category']['cumulative']+(float)$arr['category']['claim']))AND($arr['category']['cumulative'])OR($result8['tt8']==((float)$arr['category']['cumulative']+(float)$arr['category']['claim']))AND($arr['category']['claim']))){ 	  
?>	  

	  &nbsp;<font color=red><font color=red>วันลาของคุณหมดแล้ว</font></B>
<?php  } else {echo ""; }?>
<?php 
					 if(($result8['tt8']<((float)$arr['category']['cumulative']+(float)$arr['category']['claim']))){ 	  
?>	   
	  &nbsp;&nbsp;<font color=red>( คุณลาได้อีก <?php $a=((float)$arr['category']['cumulative']+(float)$arr['category']['claim']-(float)$sumrest);echo "" .round((float)$a,1)?> วัน )</font></B>
<?php  } else {echo ""; }?>	

<BR><INPUT TYPE="hidden" NAME="YEARLA" VALUE="<?=$arr['yearla']['name'];?>">
<table width="1000" height="300">
 <tr> 
    <td width="330" height="22" align="right" valign="top"><strong>เขียนที่ :</strong></td>
    <td width="670" align="left" valign="top">
	<INPUT TYPE="text" NAME="ADDRESS" size="50"style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="22" align="right" valign="top"><strong>วันที่เขียน :</strong></td>
    <td align="left" valign="top">
	<input name="DATE" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE', false, 'ymd', '-');" align="absmiddle">
	<INPUT TYPE="hidden" NAME="TOPIC" size="30"   VALUE="ขอลาพักผ่อน">
	<INPUT TYPE="hidden" NAME="LA" size="30"   VALUE="พักผ่อน">
	<INPUT TYPE="hidden" NAME="NAME" size="30"   VALUE="<?=$arr['user']['category_name'];?>">
	<?php 
					 if($arr['user']['level']==3){ 	  
?>
<INPUT TYPE="hidden" NAME="POSITION" size="30"VALUE="<?=$arr['user']['posit'];?>">
<INPUT TYPE="hidden" NAME="KOM" size="30"VALUE="<?=$arr['usersch']['name'];?>">
  <?php   }?>	 
 <?php 
					 if($arr['user']['level']>6){ 	  
?>
<INPUT TYPE="hidden" NAME="POSITION" size="30"VALUE="<?=$arr['user']['posit'];?>">
<INPUT TYPE="hidden" NAME="KOM" size="30"VALUE="<?=$arr['working']['category_name'];?>">
  <?php   }?>	 
 <?php 
					 if(($arr['user']['level']==4)OR($arr['user']['level']==5)){ 	  
?>
<INPUT TYPE="hidden" NAME="POSITION" size="30"VALUE="<?=$arr['user']['posit'];?>">
<INPUT TYPE="hidden" NAME="KOM" size="30"VALUE="<?=$arr['working']['category_name'];?>">
  <?php   }?>	 
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ขอลาพักผ่อน ตั้งแต่วันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE1" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE1', false, 'ymd', '-');" align="absmiddle"> 
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ถึงวันที่ :</strong></td>
    <td align="left" valign="top">
	<input name="DATE2" readonly value="<?=$_GET['dates'];?>"style="background-color:#FFFF99"> <IMG SRC="images/admin/dateselect.gif" BORDER="0" ALT="เลือกวันที่" onclick="displayDatePicker('DATE2', false, 'ymd', '-');" align="absmiddle">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>มีกำหนด :</strong></td>
    <td align="left" valign="top">
	<input NAME="NUMPOI" type="text"size="20"onKeyUp="IsNumeric(this.value,this)"style="background-color:#FFFF99"> วัน</B></td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>ในระหว่างลาติดต่อข้าพเจ้าได้ที่ 
      : </strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="SATANTI" VALUE="<?=$arr['tkk6']['satanti'];?>" size="50"  style="background-color:#FFFF99">
	</td>
  </tr>
  <tr> 
    <td height="24" align="right" valign="top"><strong>โทรศัพท์ :</strong></td>
    <td align="left" valign="top">
	<INPUT TYPE="text" NAME="TEL" VALUE="<?=htmlspecialchars((string)($arr['tkk6']['tel'] ?? ($arr['user']['tel'] ?? '')), ENT_QUOTES, 'UTF-8');?>" size="20" onKeyUp="IsNumeric(this.value,this)" style="background-color:#FFFF99">
	</td>
  </tr>
<?php
$is_school_dir_form = function_exists('mo_is_school_director_user') && mo_is_school_director_user($arr['user']);
if (!$__proxy['active'] && !$is_school_dir_form):
	$cur_actor_id   = intval($arr['user']['id'] ?? 0);
	$cur_actor_work = intval($arr['user']['work'] ?? 0);
	$cur_actor_wg   = intval($arr['user']['working'] ?? 0);
	$user_ord_del   = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
	$wg_ord_del     = function_exists('mo_workgroup_order_sql') ? mo_workgroup_order_sql() : 'id ASC';
?>
  <tr>
    <td colspan="2" style="padding-top:14px;">
      <div class="row g-2 align-items-end" style="max-width:860px;margin:0 auto;">
        <div class="col-12 col-md-8 text-start">
          <label for="DELEGATE_ID" class="form-label fw-semibold mb-1">
            เลือกผู้รับมอบหมายงาน <span class="text-danger">*</span>
          </label>
          <select name="DELEGATE_ID" id="DELEGATE_ID" class="form-select" style="background-color:#FFFF99;" required>
            <option value="">-- กรุณาเลือกผู้รับมอบหมายงาน --</option>
            <?php if ($cur_actor_work === 2): ?>
              <?php
              $res_u2 = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE work='3' AND status='1' AND id!='{$cur_actor_id}' ORDER BY " . $user_ord_del);
              while ($res_u2 && ($u_opt = $db->fetch($res_u2))):
                $opt_label = trim((string)($u_opt['category_name'] ?? ''));
                $opt_pos   = trim((string)($u_opt['posit'] ?? ''));
                if ($opt_pos !== '') $opt_label .= ' (' . $opt_pos . ')';
              ?>
                <option value="<?= intval($u_opt['id']); ?>"><?= htmlspecialchars($opt_label, ENT_QUOTES, 'UTF-8'); ?></option>
              <?php endwhile; ?>
            <?php else: ?>
              <?php
              $wg_list = array();
              $res_wg = $db->select_query("SELECT id, category_name FROM " . TB_WORKING_CAT . " WHERE status='1' OR status='2' ORDER BY (id='{$cur_actor_wg}') DESC, " . $wg_ord_del);
              while ($res_wg && ($wg_row = $db->fetch($res_wg))) {
                $wg_list[] = $wg_row;
              }
              foreach ($wg_list as $wg_row):
                $wg_id   = intval($wg_row['id']);
                $wg_name = trim((string)($wg_row['category_name'] ?? ''));
                if ($wg_id === $cur_actor_wg && $wg_name !== '') {
                  $wg_name .= ' (กลุ่มงานของท่าน)';
                }
                $res_mu = $db->select_query("SELECT id, category_name, posit FROM " . TB_user . " WHERE working='{$wg_id}' AND status='1' AND id!='{$cur_actor_id}' ORDER BY " . $user_ord_del);
                $wg_members = array();
                while ($res_mu && ($u_opt = $db->fetch($res_mu))) {
                  $wg_members[] = $u_opt;
                }
                if (empty($wg_members)) continue;
              ?>
                <optgroup label="<?= htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8'); ?>">
                <?php foreach ($wg_members as $u_opt):
                  $opt_label = trim((string)($u_opt['category_name'] ?? ''));
                  $opt_pos   = trim((string)($u_opt['posit'] ?? ''));
                  if ($opt_pos !== '') $opt_label .= ' (' . $opt_pos . ')';
                ?>
                  <option value="<?= intval($u_opt['id']); ?>"><?= htmlspecialchars($opt_label, ENT_QUOTES, 'UTF-8'); ?></option>
                <?php endforeach; ?>
                </optgroup>
              <?php endforeach; ?>
            <?php endif; ?>
          </select>
        </div>
        <div class="col-12 col-md-4 text-md-end">
          <INPUT TYPE="hidden" NAME="CAT" VALUE="<?=$arr['user']['id'];?>" readonly>
          <INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly>
          <INPUT TYPE="submit" value="บันทึกและส่งผู้รับมอบงาน" name="submit" class="btn btn-primary px-4 fw-semibold">
        </div>
      </div>
    </td>
  </tr>
<?php else: ?>
  <tr> 
    <td height="24" colspan="2" align="right" valign="top">
      <INPUT TYPE="hidden" NAME="CAT" VALUE="<?=$arr['user']['id'];?>" readonly>
      <INPUT TYPE="hidden" NAME="CATEGORY" VALUE="<?=$arr['user']['id'];?>" readonly>
      <div align="center" style="margin-top:10px;"><INPUT TYPE="submit" value="<?= $is_school_dir_form ? 'นำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)' : 'บันทึกการลา'; ?>" name="submit" class="btn btn-primary px-4 fw-semibold"></div>
    </td>
  </tr>
<?php endif; ?>
</table>

</FORM>


<?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}

?>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>