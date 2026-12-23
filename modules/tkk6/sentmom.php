<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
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
function checkregis() {
	var sel = document.getElementById('mo-handover-user');
	if (!sel || !sel.value) {
		alert('กรุณาเลือกผู้รับมอบหมายงาน');
		if (sel) sel.focus();
		return false;
	}
	return true;
}
</script>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD  vAlign=top>
<TABLE width="880" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
				<TR>
					<TD>
 <?php 
 if(($_GET['op'] ?? '') == "tkk6_edit" AND ($_GET['action'] ?? '') == "edit"){
	//////////////////////////////////////////// กรณีแก้ไข Database Edit
	$edit_id = intval($_GET['id'] ?? 0);
	$post_cat = trim((string)($_POST['CATEGORY'] ?? ''));
	$post_c1  = trim((string)($_POST['COMMENT1'] ?? 'B'));
	if ($post_c1 === '') $post_c1 = 'B';
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='{$__u_esc}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		if ($post_cat === '' || $edit_id <= 0){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาเลือกผู้รับมอบหมายงาน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

		$db->update_db(TB_TKK6,array(
			"category"=>mysql_real_escape_string($post_cat),
			"comment1"=>mysql_real_escape_string(htmlspecialchars($post_c1, ENT_QUOTES, 'UTF-8')),
			"enable_comment"=>"1"
		)," id='{$edit_id}' ");
		$db->closedb ();

		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการส่งมอบงานเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=tkk6&op=tkk6_read&category=".intval($arr['user']['id'] ?? 0)."\">";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	} else {
		$ProcessOutput = $PermissionFalse ;
	}

	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk6_edit"){
	//////////////////////////////////////////// กรณีแก้ไข Form
	if(CheckLevelUser($_SESSION['user_user'],$_GET['op'])){
	
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
	$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['user']['id']."'  ");
	$arr['category'] = $db->fetch($res['category']);

//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);		
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=tkk6&file=sentmom&op=tkk6_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">

<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk6'] = $db->select_query("SELECT * FROM ".TB_TKK6." WHERE id='$_GET[id]' ");
$arr['tkk6'] = $db->fetch($res['tkk6']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);
$res['category'] = $db->select_query("SELECT * FROM ".TB_TKK6_CAT." WHERE cat='".$arr['tkk6']['cat']."' and yearla='".$arr['yearla']['name']."'  ");
	$arr['category'] = $db->fetch($res['category']);
$db->closedb ();

	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK6." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
	$db->closedb ();
?>
<table width="850" align="center"border="0" cellspacing="0" cellpadding="0">
   <tr> 
   <td align="right"> 
   <BR>ที่ &nbsp;<?php echo thainumDigit("".$arr['tkk6']['address']."" );?>
   </td>
   </tr>
   <tr>
   <td>

&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbspวันที่&nbsp;&nbsp;<?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date']))."" );?>
	<BR>
 เรื่อง&nbsp;&nbsp;<?=$arr['tkk6']['topic'];?>
	<BR>
 เรียน&nbsp;&nbsp;ผู้อำนวยการ<?php echo thainumDigit("".WEB_TITLE."" );?>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ข้าพเจ้า&nbsp;&nbsp;<?=$arr['tkk6']['name'];?>  ตำแหน่ง  <?=$arr['tkk6']['position'];?> <?=$arr['tkk6']['kom'];?>  สังกัด <?=WEB_TITLE;?> มีวันลาพักผ่อนสะสม  <?php echo thainumDigit("".$arr['category']['cumulative']."" );?> วันทำการ มีสิทธิลาพักผ่อนประจำปีนี้อีก  <?php echo thainumDigit("".$arr['category']['claim']."" );?> วันทำการ รวมเป็น   <?php echo thainumDigit(((float)$arr['category']['cumulative']+(float)$arr['category']['claim']));?>   วันทำการ  ขอลา <?=$arr['tkk6']['la'];?>  ตั้งแต่วันที่  <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date1']))."" );?>    ถึงวันที่  <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['tkk6']['date2']))."" );?>  มีกำหนด  <?php echo thainumDigit("".$arr['tkk6']['numpoi']."" );?>   วัน
  ในระหว่างลาติดต่อข้าพเจ้าได้ที่  <?php echo thainumDigit("".$arr['tkk6']['satanti']."" );?>&nbsp;&nbsp;โทรศัพท์&nbsp;&nbsp;<?php echo thainumDigit("".$arr['tkk6']['tel']."");?></B>  
<tr>
<td align="center">
<BR> <FONT face="TH SarabunPSK,TH SarabunIT๙,TH Sarabun New,MS sans-serif,Tahoma, Arial, Verdana, sans-serif" COLOR="#000000"  size=5px>
ขอแสดงความนับถือ
</td>
  </tr>
<tr>
<td align="center">
<IMG SRC="laysen/<?=$arr['tkk6']['cat'];?>.jpg">
	<BR>(<?=$arr['tkk6']['name'];?>)<BR><?=$arr['user']['posit'];?>
		<?php 
			if  (($arr['user']['level']=='5')OR($arr['user']['level']=='6')){  
		?>
		<?=$arr['user']['school'];?>
		<?php }?>
</td>
  </tr>
<tr>
<td>

<?php 
					 if($arr['tkk6']['full_text']){ 	  
?>
<FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="<?=DATA_DIR;?>/tkk6/<?=$arr['tkk6']['post_date'];?><?=$arr['tkk6']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</A>]  
<BR>
		  <?php  } else {
		 echo "";
	 }?>
</td>
  </tr>
<tr>
<td align="center">
<?php
$_GET['id'] = intval($_GET['id']);

// Make a MySQL Connection
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$query = "SELECT numpoi SUM(numpoi) FROM web_tkk6  WHERE  cat='".$arr['user']['id']."'and yearla='".$arr['yearla']['name']."'  "; 
$sql7="select sum(numpoi) as tt7 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."'  and la='".$arr['tkk6']['la']."' and id<'$_GET[id]' ";
			$dbquery7= mysql_query($sql7);
			$result7 = mysql_fetch_array($dbquery7);
			$rest=$result7['tt7'];

$sql8="select numpoi as tt8 from web_tkk6 where   cat='".$arr['user']['id']."' and yearla='".$arr['yearla']['name']."' and la='".$arr['tkk6']['la']."' and id='$_GET[id]'   ";
			$dbquery8 = mysql_query($sql8);
			$num_rows8 = mysql_num_rows($dbquery8);
			$result8 = mysql_fetch_array($dbquery8);
			$rest1=$result8['tt8'];


?>
<table width="850" align="center"  border="0">
  <tr>
    <td width="400"  align="center" valign="top" > 
	<table cellspacing="0" cellpadding="0" align="left"width="400" align="center"  border="0" >
  <tr>
    <td width="400"  align="center" valign="top" > 
	<table cellspacing="0" cellpadding="0" align="left"width="400" border="1" >
  <tbody>		สถิติการลาในปีงบประมาณนี้
<BR>
    <tr> 
      <td align="center"><B>ประเภทการลา</B></td>
      <td align="center"><B>ลามาแล้ว<BR>วันทำการ</B></td>
      <td align="center"><B>ลาครั้งนี้<BR>วันทำการ</B></td>
      <td align="center"height="25"><B>รวมเป็น<BR>วันทำการ</B></td>
    </tr>
    <tr>
      <td align="left"><B>ลาพักผ่อน</B></td>
   <td align="center"><b><?php $a=$rest; echo thainumDigit("" .round((float)$a,1));?></b></td>
      <td align="center"><B><?php $a=$rest1; echo thainumDigit("" .round((float)$a,1));?></B>
	  </td><td align="center"> <B><?php $a=(float)$rest+(float)$rest1;echo thainumDigit("" .round((float)$a,1))?></B></td>
    </tr>
</table>
  </td>
    </tr>
	<tr>
	<td>
	<table cellspacing="0" cellpadding="0" align="left"width="400" border="0" >
<BR>
    <tr>
	<td colspan="4"  align="center"Valign="top">ลงชื่อ .................................................ผู้ตรวจสอบ
	  </td>
    </tr>
</table>
 </td>
    </tr>
	<tr>
	<td>
 <?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk6']['reason']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
	  <u>หมายเหตุ</u> ในการลาพักผ่อนครั้งนี้ข้าพเจ้าได้มอบหมาย<BR>งานในหน้าที่ให้ ............................&nbsp;ปฏิบัติหน้าที่แทน
	  <div align=center>
	  <BR>
	   ลงชื่อ&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<IMG SRC="laysen/<?=($arr['tkk6']['cat']);?>.jpg">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;ผู้มอบ
	  	<BR>(<?=$arr['tkk6']['name'];?>)<BR><?=$arr['tkk6']['position'];?>
		<?php 
			if  (($arr['user']['level']=='5')OR($arr['user']['level']=='6')){  
		?>
		<?=$arr['user']['school'];?>
		<?php }?>
	  <BR>
	  ลงชื่อ...................................ผู้รับมอบ
<BR>(..........................................)
		<?php 
			if  (($arr['user']['level']=='5')OR($arr['user']['level']=='6')){  
		?>
		...............................................
		<?php }?>
 </td>
    </tr>
</table>
</td>
    <td width="450" align="center" valign="top" >
<?php
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$__u_esc = mysql_real_escape_string((string)$_SESSION['user_user']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='{$__u_esc}' LIMIT 1");
		$cur_actor = $db->fetch($res['user']);
		$cur_actor_id = intval($cur_actor['id'] ?? 0);
		$cur_actor_work = intval($cur_actor['work'] ?? 0);
		$cur_actor_wg = intval($cur_actor['working'] ?? 0);
?>
<div class="card border shadow-sm text-start mx-auto" style="max-width:440px;">
	<div class="card-header bg-success-subtle text-success-emphasis fw-bold text-center py-2">
		ดำเนินการส่งมอบหมายงาน
	</div>
	<div class="card-body p-3">
		<input type="hidden" name="COMMENT1" value="B">
		<input type="hidden" name="LAYSEN1" value="<?=$cur_actor_id;?>">
		<div class="mb-3">
			<label for="mo-handover-user" class="form-label fw-semibold small mb-1">
				เลือกผู้รับมอบหมายงาน <span class="text-danger">*</span>
			</label>
			<select name="CATEGORY" id="mo-handover-user" class="form-select" required>
				<option value="">-- กรุณาเลือกผู้รับมอบหมายงาน --</option>
				<?php if ($cur_actor_work === 2): ?>
					<?php
					$res_u2 = $db->select_query("SELECT id, category_name, posit FROM ".TB_user." WHERE work='3' AND status='1' AND id!='{$cur_actor_id}' ORDER BY id ASC");
					while ($res_u2 && ($u_opt = $db->fetch($res_u2))):
						$opt_label = trim((string)($u_opt['category_name'] ?? ''));
						$opt_pos = trim((string)($u_opt['posit'] ?? ''));
						if ($opt_pos !== '') $opt_label .= ' (' . $opt_pos . ')';
					?>
						<option value="<?=intval($u_opt['id']);?>"><?=htmlspecialchars($opt_label, ENT_QUOTES, 'UTF-8');?></option>
					<?php endwhile; ?>
				<?php else: ?>
					<?php
					$wg_list = array();
					$res_wg = $db->select_query("SELECT id, category_name FROM ".TB_WORKING_CAT." WHERE status='1' OR status='2' ORDER BY (id='{$cur_actor_wg}') DESC, id ASC");
					while ($res_wg && ($wg_row = $db->fetch($res_wg))) {
						$wg_list[] = $wg_row;
					}
					foreach ($wg_list as $wg_row):
						$wg_id = intval($wg_row['id']);
						$wg_name = trim((string)($wg_row['category_name'] ?? ''));
						if ($wg_id === $cur_actor_wg && $wg_name !== '') {
							$wg_name .= ' (กลุ่มงานของท่าน)';
						}
						$res_mu = $db->select_query("SELECT id, category_name, posit FROM ".TB_user." WHERE working='{$wg_id}' AND status='1' AND id!='{$cur_actor_id}' ORDER BY id ASC");
						$wg_members = array();
						while ($res_mu && ($u_opt = $db->fetch($res_mu))) {
							$wg_members[] = $u_opt;
						}
						if (empty($wg_members)) continue;
					?>
						<optgroup label="<?=htmlspecialchars($wg_name, ENT_QUOTES, 'UTF-8');?>">
						<?php foreach ($wg_members as $u_opt):
							$opt_label = trim((string)($u_opt['category_name'] ?? ''));
							$opt_pos = trim((string)($u_opt['posit'] ?? ''));
							if ($opt_pos !== '') $opt_label .= ' (' . $opt_pos . ')';
						?>
							<option value="<?=intval($u_opt['id']);?>"><?=htmlspecialchars($opt_label, ENT_QUOTES, 'UTF-8');?></option>
						<?php endforeach; ?>
						</optgroup>
					<?php endforeach; ?>
				<?php endif; ?>
				<?php $db->closedb(); ?>
			</select>
			<div class="form-text small">ระบบจะส่งรายการไปยังผู้รับมอบหมายงานเพื่อกดยืนยันรับปฏิบัติหน้าที่แทน</div>
		</div>
		<div class="d-grid">
			<button type="submit" name="submit" class="btn btn-primary fw-semibold">ส่งมอบหมายงาน</button>
		</div>
	</div>
</div>
</td>
    </tr>
  </table>
</FORM>
<BR><BR>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}

?>


			<!-- user -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>