<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
require_once __DIR__ . '/_tkk2_helpers.php';
?>
<script type="text/javascript">
function myoffice(val, group_num)
{
if(val==true)
{
	document.getElementById("group"+group_num+"").style.display="";
}
else
{
	document.getElementById("group"+group_num+"").style.display="none";
}

}
</script>
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false  )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}

//********************************************
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		<BR>
				<TABLE width="550" align=center   cellSpacing=0 cellPadding=0 border=0 background="images/1234.jpg">
				<TR>
					<TD>
<?php 
 if($_GET['op'] == "tkk2_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
		//require("includes/class.resizepic.php");
	//	$FILE = $_FILES['FILE'];
		//$FILE = $_FILES['FILE'];
		if (!$_POST['CATEGORY']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณากรอกข้อมูลต่างๆให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}
		$__doc_id = intval($_GET['id'] ?? 0);
		$__target_cat = trim((string)$_POST['CATEGORY']);
		$__hist_rid = $__target_cat;
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		mo_tkk2_ensure_schema();
		// รองรับการส่งถึงกลุ่มงาน (WG:<working_id>) -> ส่งถึงบุคลากรทุกคนในกลุ่มงานนั้น
		if (preg_match('/^WG:(\d+)$/', $__target_cat, $__wm)) {
			$__wg_id = intval($__wm[1]);
			$__wgInfo = mo_tkk2_workgroup_category_value($__wg_id);
			$__target_cat = $__wgInfo['category'];
			$__hist_rid = 'G' . $__wg_id;
			$__to_lbl = 'กลุ่มงาน' . $__wgInfo['wg_name'];
		} else {
			$__to_lbl = mo_tkk2_format_category_label($__target_cat);
		}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->update_db(TB_TKK2,array(
			"category"=>$__target_cat,
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"update_date"=>"".TIMESTAMP."",
			"last_date"=>"".TIMESTAMP."",
			"enable_comment"=>"0"
		)," id={$__doc_id} ");
		$__actor_id = intval($arr['user']['id'] ?? 0);
		$__actor_name = trim((string)($arr['user']['category_name'] ?? $_SESSION['user_user']));
		mo_tkk2_log_history($__doc_id, 'forward', $__actor_id, $__actor_name, $__actor_name, $__to_lbl, "นำส่งโดย {$__actor_name} → {$__to_lbl}", (string)$__actor_id, $__hist_rid);
		$db->closedb ();

} else {
		$__target_cat = trim((string)$_POST['CATEGORY']);
		if (preg_match('/^WG:(\d+)$/', $__target_cat, $__wm)) {
			$__wg_id = intval($__wm[1]);
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$__res_tu = $db->select_query("SELECT id FROM ".TB_user." WHERE working='{$__wg_id}' AND turakan='7' AND status='1' ORDER BY id ASC");
			$__tu_ids = array();
			if ($__res_tu) {
				while ($__tr = $db->fetch($__res_tu)) {
					if (intval($__tr['id']) > 0) $__tu_ids[] = intval($__tr['id']);
				}
			}
			if (!empty($__tu_ids)) {
				$__target_cat = (count($__tu_ids) === 1) ? (string)$__tu_ids[0] : (',' . implode(',', $__tu_ids) . ',');
			}
		}
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_TKK2,array(
			"category"=>$__target_cat,
			"namecom"=>"$_POST[NAMECOM]",
			"edit"=>"$_POST[EDIT]",
			"sentback"=>"$_POST[SENTBACK]",
			"update_date"=>"".TIMESTAMP."",
			"last_date"=>"".TIMESTAMP."",
			"enable_comment"=>"0"
		)," id=$_GET[id] ");
		$db->closedb ();
}
	
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการจัดเก็บ เรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=tkk2&category=".$arr['user']['id']."\"><B>กลับหน้าหลักเอกสาร</B></A>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"2 ;url=?name=tkk2&file=sarabanarea&op=tkk2_read&category=".$arr['user']['id']."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
		$db->closedb ();
	//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		?>
<TABLE width="100%" align="center" cellSpacing=0 cellPadding=0 border=0>
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
$arr['tkk2'] = $db->fetch($res['tkk2']);

$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['tkk2']['group_ska']."' ");
$arr['working'] = $db->fetch($res['working']);
$db->closedb ();
{
?>
<table width="500"  border="0" cellspacing="0" cellpadding="0">
	 <tr>
    <td width="550"  colspan="5"> <IMG SRC="images/crut.png"></td>
	 </tr>
 <tr>
    <td width="600"  colspan="5"> เลขทะเบียน :  <?php echo thainumDigit($arr['tkk2']['tabain']);?>  ลงวันที่  <?php echo thainumDigit(thai_date_fullmonth(strtotime($arr['tkk2']['date'])));?>  </td>
				 </tr>
 <tr>
    <td width="600" align="left"  colspan="3">เรื่อง : <?php echo thainumDigit($arr['tkk2']['topic']);?>
	<br>
	จาก : <?=$arr['tkk2']['school'];?> (<?php echo thainumDigit("".ThaiTimeConvert($arr['tkk2']['post_date'],'','')."" );?>)	
	<br>
	ถึง : <?php  echo $arr['working']['category_name'];?> <br>
	เอกสาร : 
	<?php 
					 if($arr['tkk2']['full_text']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_text'];?>" target="_blank"><b>หนังสือนำ</b></A>
		  <?php  } else {
		 echo "ไม่มีเอกสารแนบ";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texts']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texts'];?>" target="_blank"><b>เอกสารแนบ ๑</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_textu']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_textu'];?>" target="_blank"><b>เอกสารแนบ ๒</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 <?php 
					 if($arr['tkk2']['full_texto']){ 	  
?>
<a href="data/tkk2/<?=$arr['tkk2']['full_texto'];?>" target="_blank"><b>เอกสารแนบ ๓</b></A>
		  <?php  } else {
		 echo "";
	 }?>
	 </td>
  </tr>

<?php 
}
?>
</table>	
<FORM NAME="myform" METHOD=POST ACTION="?name=tkk2&file=sentgroup&op=tkk2_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data">
 <table width="550" align="center"  border="0" cellspacing="0" cellpadding="0">
	  <tr> 
      <td colspan="4"><table width="550"  bgcolor="#FFFFD5"align="center" border="0"  cellspacing="0" cellpadding="0">
<TR>
<TD>
<B>นำส่ง</B>
&nbsp;&nbsp;<input type="checkbox" NAME="EDIT" VALUE="จัดเก็บ" id="chk3" onclick="myoffice(this.checked, '1')" /><FONT COLOR="red"><B>เจ้าหน้าที่ในกลุ่ม</B></FONT>
<input type="checkbox" NAME="EDIT" VALUE="จัดเก็บ"  id="chk1"   onclick="myoffice(this.checked, '2')" /><FONT  COLOR="blue"><B>ธุรการกลุ่ม</B></FONT>
<input type="checkbox" NAME="EDIT" VALUE="จัดเก็บ" id="chk3"   onclick="myoffice(this.checked, '3')" /><B>ผู้อำนวยการกลุ่ม</B>
<input type="checkbox"NAME="EDIT" VALUE="เสนอแฟ้ม"  id="chk2" onclick="myoffice(this.checked, '4')" /><FONT COLOR="green"><B>เลขานุการ</B></FONT>
</TD>
</TR>
</table>
<!--กำหนดเมนูย่อยของมนู2-->
<div id="group1" style="display:none;">
<table width="550"  border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['category'] = $db->select_query("SELECT * FROM ".TB_user." WHERE working='".$arr['user']['working']."'  and work!='7' and status='1' ORDER BY level ");
while ($arr['category'] = $db->fetch($res['category'])){


?>

<td width="35%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['category']['id'];?>"><b> <?=$arr['category']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<div id="group2" style="display:none;">
<table width="550"    align="center" border="0" bgcolor="#FFFFD5" cellspacing="0" cellpadding="4">
<tr>

<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
// จัดกลุ่มเจ้าหน้าที่ธุรการกลุ่ม (turakan='7') ตามกลุ่มงาน (TB_WORKING_CAT) เพื่อแสดงชื่อกลุ่มงานแทนชื่อบุคคล
$__wg_turakan = array();
$res['tu_all'] = $db->select_query(
	"SELECT u.id, u.category_name, u.working, w.category_name AS wg_name "
	. "FROM " . TB_user . " u "
	. "INNER JOIN " . TB_WORKING_CAT . " w ON w.id = u.working "
	. "WHERE u.turakan='7' AND u.status='1' "
	. "ORDER BY w.id ASC, u.id ASC"
);
if ($res['tu_all']) {
	while ($__tr = $db->fetch($res['tu_all'])) {
		$__wid = intval($__tr['working']);
		if ($__wid <= 0) continue;
		if (!isset($__wg_turakan[$__wid])) {
			$__wg_turakan[$__wid] = array('name' => trim((string)$__tr['wg_name']), 'members' => array());
		}
		$__wg_turakan[$__wid]['members'][] = trim((string)$__tr['category_name']);
	}
}
$count = 0;
foreach ($__wg_turakan as $__wid => $__winfo) {
	$__m_cnt = count($__winfo['members']);
	$__m_txt = implode(', ', $__winfo['members']);
?>
<td width="50%" valign="top" style="padding:6px 8px;">
<label style="cursor:pointer; display:block;">
	<input type="radio" name="CATEGORY" value="WG:<?=$__wid;?>">
	<b><?=htmlspecialchars($__winfo['name'], ENT_QUOTES, 'UTF-8');?></b>
	<div style="font-size:11.5px; color:#475569; margin-left:18px;">
		(จนท.ธุรการ <?=$__m_cnt;?> คน: <?=htmlspecialchars($__m_txt, ENT_QUOTES, 'UTF-8');?>)
	</div>
</label>
<?php 
$count++;
if (($count%2) == 0) { echo "<TR><TD colspan=2 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; }
else { echo "</TD>"; }
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<!--กำหนดเมนูย่อยของมนู2-->
<div id="group3" style="display:none;">
<table width="550"   border="0" bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>

<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE odgroup='4'  and status='1' ORDER by id");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="25%"  valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>
<!--กำหนดเมนูย่อยของมนู2-->
<div id="group4" style="display:none;">
<table width="550"   align="center" border="0"  bgcolor="#FFFFD5" cellspacing="0" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE raekha='9'  and status='1' ORDER by id ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td width="35%"  valign="top">
<input type="radio" name="CATEGORY" id="v8" value="<?=$arr['user']['id'];?>"><b> <?=$arr['user']['category_name'];?></b>
<?php 
$count++;

if (($count%2) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>

<tr>
<td>
<br><div align="center">
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>
	<INPUT TYPE="hidden" NAME="SENTBACK" VALUE="ส่งคืน" readonly style=\"color: #FF0000">
	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit">
	</div>
	  </td>
	  </tr>
</td>
    </tr>
    </tr>
  </table>
</FORM>
<BR>
				</TD>
				</TR>
			</TABLE>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del" AND $_GET['action'] == "multidel"){
	//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLeveluser($_SESSION['user_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$value."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$value."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk2\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk2_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLeveluser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_TKK2," id='".$_GET[id]."' ");
			$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_TKK2." WHERE id='".$_GET['id']."' ");
			$arr['tkk2'] = $db->fetch($res['tkk2']);
			$db->del(TB_TKK2," id='".$_GET['id']."' "); 

			@unlink("tkk2data/".$arr['tkk2']['post_date'].".txt");
			@unlink("tkk2icon/".$arr['tkk2']['post_date'].".jpg");
			@unlink("tkk2/".$arr['tkk2']['full_text']);
		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=user&file=tkk2\"><B>กลับหน้า จัดการขุมความรู้</B></A>";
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
			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>