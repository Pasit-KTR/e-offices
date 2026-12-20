
<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.chk1.checked == false && document.myform.chk2.checked == false && document.myform.chk3.checked == false )   
{        
alert('กรุณาเช็คเลือก 1 หัวข้อ ');       
return false;    
}    
//********************************************
}
</script>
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
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500  border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- user -->
				<TABLE width="880" align=center cellSpacing=0 cellPadding=0 bgcolor=FFFFFF border=0>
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
		$post_c1 = trim((string)($_POST['COMMENT1'] ?? ''));
		$post_cat = trim((string)($_POST['CATEGORY'] ?? ''));

		if ($post_c1 === 'อนุญาต') {
			// ส่งกลับไปยัง 1. เจ้าของเรื่อง  2. เจ้าหน้าที่จองรถยนต์  3. พนักงานขับรถ
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			// ขยายคอลัมน์ category ให้รองรับหลายรหัสผู้ใช้ (CSV)
			$__col_q = @mysql_query("SHOW COLUMNS FROM `" . TB_CAR . "` LIKE 'category'");
			if ($__col_q && ($__col_r = @mysql_fetch_assoc($__col_q))) {
				if (preg_match('/^varchar\((\d+)\)$/i', (string)($__col_r['Type'] ?? ''), $__cm) && intval($__cm[1]) < 100) {
					@mysql_query("ALTER TABLE `" . TB_CAR . "` MODIFY `category` VARCHAR(255) NOT NULL DEFAULT ''");
				}
			}
			$target_ids = array();
			$owner_id = intval($arr['car']['cat'] ?? 0);
			if ($owner_id > 0) $target_ids[$owner_id] = $owner_id;

			$officer_id = intval($arr['car']['laysen2'] ?? 0);
			if ($officer_id > 0) {
				$target_ids[$officer_id] = $officer_id;
			} else {
				$q_off = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE status='1' AND (car='13' OR work='13')");
				while ($q_off && ($orow = $db->fetch($q_off))) {
					$oid = intval($orow['id'] ?? 0);
					if ($oid > 0) $target_ids[$oid] = $oid;
				}
			}

			$drv_name = trim((string)($arr['car']['driver'] ?? ''));
			if ($drv_name !== '') {
				$drv_esc = mysql_real_escape_string($drv_name);
				$q_drv = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE status='1' AND TRIM(category_name)='{$drv_esc}' LIMIT 1");
				if ($q_drv && ($drow = $db->fetch($q_drv))) {
					$did = intval($drow['id'] ?? 0);
					if ($did > 0) $target_ids[$did] = $did;
				}
			}
			$db->closedb();
			$post_cat = !empty($target_ids) ? (',' . implode(',', array_values($target_ids)) . ',') : (string)$owner_id;
		} elseif ($post_c1 === 'ไม่อนุญาต') {
			// ส่งกลับไปยังเจ้าของเรื่องทันที
			$post_cat = (string)intval($arr['car']['cat'] ?? 0);
		}

		if ($post_c1 === '' || $post_cat === '' || $post_cat === '0') {
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาเลือกคำสั่งให้ครบถ้วน')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}

		if ($FILES['tmp_name'] != '' )
{
			   unlink($arr['car']['full_text'] ,"car/".$arr['car']['full_text']);
                if ( $upload=copy( $FILES['tmp_name'], "car/".TIMESTAMP."_$FILES[name]")) {
                }else{
                        print "<center><font color='red'>เกิดความผิดพลาด ไม่สามารถ UpLoad ไฟล์ $FILES[name] ได้</font></center><br>";
                }

		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>$post_cat,
			"comment1"=>$post_c1,
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=".intval($_GET['id'])." ");
		$db->closedb ();

} else {
		//ทำการแก้ไขข้อมูลลงดาต้าเบส
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$db->update_db(TB_CAR,array(
			"category"=>$post_cat,
			"comment1"=>$post_c1,
			"namecom"=>"$_POST[NAMECOM]",
			"update_date"=>"".TIMESTAMP."",
			"enable_comment"=>"1"
		)," id=".intval($_GET['id'])." ");
		$db->closedb ();
}
$_GET['id'] = intval($_GET['id']);
//ทำการเพิ่มข้อมูลลงดาต้าเบส
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$db->add_db(TB_CAR_COMMENT,array(
	"car_id"=>"$_GET[id]",
	"work"=>"$_POST[WORK]",
	"detail"=>"".($_POST['DETAIL'])."",
    "laysen1"=>"$_POST[LAYSEN1]",
	"comment1"=>"$_POST[COMMENT1]",
	"post_date"=>"".TIMESTAMP.""
));
$db->closedb ();
		
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการผ่านหนังสือ เรียบร้อยแล้ว</B></FONT><BR><BR>";
	$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=car&op=car_read&category=".$arr['user']['id']."\">";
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

		//อ่านค่าจากไฟล์ Text เพื่อแก้ไข
		$FilecarTopic = "cardata/".$arr['car']['post_date'].".txt";
		$file_open = @fopen($FilecarTopic, "r");
		$TextContent = (is_resource($file_open) && ($__sz = (int)@filesize($FilecarTopic)) > 0 ? @fread($file_open, $__sz) : "");
		if (is_resource($file_open)) @fclose($file_open);
		$TextContent = stripslashes($TextContent);
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		?>

<FORM NAME="myform" METHOD=POST ACTION="?name=car&file=readod&op=car_edit&action=edit&id=<?=$_GET['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
<FORM NAME="form2" METHOD=POST ACTION="?name=car&file=comment&id=<?=$_GET['id'];?>">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['car'] = $db->select_query("SELECT * FROM ".TB_CAR." WHERE id='$_GET[id]' ");
$arr['car'] = $db->fetch($res['car']);
$db->closedb ();
if(!$arr['car']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$FilecarTopic = "cardata/".$arr['car']['post_date'].".txt";
	$file_open = @fopen($FilecarTopic, "r");
	$content = (is_resource($file_open) && ($__sz = (int)@filesize($FilecarTopic)) > 0 ? @fread($file_open, $__sz) : "");
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_CAR." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );

	$db->closedb ();
?>

<table width="900" border="0" cellspacing="0" cellpadding="0">
    <tr> 
   <td width="850"align="center"><B>&nbsp;แบบขออนุญาตใช้รถยนต์ราชการ&nbsp;&nbsp;&nbsp;</B></td>
   </tr>
   <tr> 
   <td width="850"align="right"><B>&nbsp;แบบ 3&nbsp;&nbsp;&nbsp;</B></td>
   </tr>
<tr>
<td>
&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>วันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date']))."" );?>
</td>
  </tr>
   <tr>
   <td>
 <B>เรียน&nbsp;&nbsp;ผู้อำนวยการ<?=WEB_TITLE;?></B>
<BR>
 &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;<B>ข้าพเจ้า&nbsp;&nbsp;<?=$arr['car']['name'];?>&nbsp;&nbsp;ตำแหน่ง&nbsp;&nbsp;<?=$arr['car']['position'];?> <?=$arr['car']['kom'];?>&nbsp;&nbsp;สังกัด <?=WEB_TITLE;?>&nbsp;&nbsp;
 	  <?php 
		 if($arr['car']['person']){ 	  
	?>
 พร้อมด้วย&nbsp;&nbsp;<?=$arr['car']['person'];?> 
 <?php  } else {echo "";}?>
 ขออนุญาตใช้รถเพื่อ&nbsp;&nbsp;<?=$arr['car']['topic'];?> &nbsp;&nbsp;ณ&nbsp;&nbsp;<?=$arr['car']['na'];?> &nbsp;&nbsp; มีคนนั่ง&nbsp;&nbsp;<?=$arr['car']['num'];?>&nbsp;&nbsp;คน&nbsp;&nbsp;ตั้งแต่วันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date1']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time1'];?>&nbsp;&nbsp;น.&nbsp;&nbsp;ถึงวันที่&nbsp;&nbsp;<?php echo ("".thai_date_fullmonth(strtotime($arr['car']['date2']))."" );?>&nbsp;&nbsp;เวลา&nbsp;&nbsp;<?=$arr['car']['time2'];?>&nbsp;&nbsp;น.&nbsp;&nbsp; จำนวน&nbsp;&nbsp;<?=$arr['car']['sumday'];?>&nbsp;&nbsp;วัน&nbsp;&nbsp; จำนวน&nbsp;&nbsp;<?=$arr['car']['sumday'];?>&nbsp;&nbsp;วัน&nbsp;&nbsp;โดยใช้น้ำมันเชื้อเพลิงจาก  <?=($arr['car']['pay']);?></B>
  <td>
<tr>
<td align="center">
<BR>
		<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['cat']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<IMG SRC="laysen/<?=$arr['car']['cat'];?>.jpg">
<BR>
	(<?=$arr['user']['category_name'];?>)
	<BR>
	<?=$arr['user']['posit'];?>
<?php 
					 if($arr['user']['work']=='2'){ 	  
?>
<?=$arr['user']['school'];?>
<?php  }?>
<?php 
					 if($arr['user']['work']=='3'){ 	  
?>
<?=$arr['user']['school'];?>
<?php  }?>
	<BR>ผู้ขออนุญาต
<?php 
					 if($arr['car']['laysen3']){ 	  
?>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['laysen3']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<BR>
<IMG SRC="laysen/<?=$arr['car']['laysen3'];?>.jpg">
<BR>
	   (<?=$arr['user']['category_name'];?>)
	<BR>
	ผู้อำนวยการ<?=$arr['car']['kom'];?>
<?php  }?>
</td>
  </tr>
<tr>
<td>
<?php 
					 if($arr['car']['full_text']){ 	  
?>
<br><FONT COLOR="#990000">เอกสารแนบ</FONT></B> [<a href="data/car/<?=$arr['car']['full_text'];?>" target="_blank"><b>ไฟล์ที่ 1</b></A>]  
		<BR>  
		  <?php  } else {echo "";}?>
</td>
  </tr>
<tr>
<td align="center">
<BR>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['cat']."'  ");
		$arr['user'] = $db->fetch($res['user']);
?>
<table cellspacing="1" cellpadding="1" align="center"width="850" border="0">
  <tr>
    <td valign="top">	
<tr> 
      <td colspan="4" valign="top" align="left">
	  <B><u>ความเห็นเจ้าหน้าที่ควบคุมยานพาหนะ</u>
	  <BR>
	  1.ควรอนุญาตให้ใช้รถยนต์ส่วนกลาง หมายเลขทะเบียน  <?=($arr['car']['tabain']);?> โดยมี  <?=($arr['car']['driver']);?> ทำหน้าที่พนักงานขับรถ 
	  <BR>
	  2.อื่นๆ
	  <?php 
		 if($arr['car']['reson']==''){ 	  
	?>
............................................................................
 <?php  } else {echo ""; }?>
	  </B><div align=center>
	  <BR>
	<?php 
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['car']['laysen2']."'  ");
		$arr['user'] = $db->fetch($res['user']);
?>
<table width="400" border="0" bordercolor="#000000">
  <tr> 
    <td height="5"align="center" </td>
    <td width="271" rowspan="2"align="center">
<IMG SRC="laysen/<?=($arr['car']['laysen2']);?>.jpg"align="top">
<BR>
<B>	(<?=$arr['user']['category_name'];?>)</B>
	<BR>
	<B><?=$arr['user']['posit'];?></B>
	</td>
    <td height="5"></td>
  </tr>
  <tr> 
    <td width="100" align="right" valign="top"><B>ลงชื่อ</B></td>
    <td width="100" height="25" align="left" valign="top"><B>ผู้ตรวจสอบ</B></td>
  </tr>
</table>
</td>
    <td valign="top">
	<TABLE cellSpacing=0 cellPadding=0 width=400 border=0 align="center" >
<TR>
	<TD align="left">
				<B><u>ความเห็นผู้บังคับบัญชา</u></B>
				</TD>
			</TR>
<?php 
if($arr['car']['enable_comment']){
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

	
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_CAR_COMMENT." WHERE car_id='".$arr['car']['id']."' ORDER BY id ");
	$count=0;
	while($arr['comment'] = $db->fetch($res['comment'])){
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__cmt_actor = mo_comment_actor_info('web_car_comment', $arr['comment'], $arr['user']);
		$count  ++;
?>		
			
			<TR>
				<TD align="center">
				<B><?=($arr['comment']['detail']);?></B>
				</TD>
			</TR>
			<TR>
			<TD align="center">
			<IMG SRC="laysen/<?=htmlspecialchars($__cmt_actor['laysen'], ENT_QUOTES, 'UTF-8');?>"align="top">
			<BR>
			<B><?=($__cmt_actor['name']);?></B>
				<BR>
			<B><?=($__cmt_actor['posit']);?></B>
				<BR>
			<B><?php echo (ThaiTimeConvert($arr['comment']['post_date'],'1',''));?></B>
			</TD>
			</TR>
			
<?php 
}
?>
			</TABLE>
<?php 
	}
	$db->closedb ();
?>
		<!-- Enable Comment -->
<?php  } ?>
 <table align="center" width="450" border="0" cellpadding="0" cellspacing="0" >
    <tr> 
<td  valign="top" align="left"><strong> 
	<font color="#FF0000" ><b>คำสั่ง</b></font><hr>
	<table width="450" border="0" cellspacing="0" cellpadding="0" bgcolor=6699CC>
                        <tr>
                          <td valign="top">
   <INPUT TYPE="checkbox" NAME="COMMENT1" id="chk1" VALUE="อนุญาต" onclick="myoffice(this.checked, '1')" />
   <b> อนุญาต </b> 
<INPUT TYPE="checkbox" NAME="COMMENT1" id="chk2" VALUE="ไม่อนุญาต" onclick="myoffice(this.checked, '2')" />
<b>ไม่อนุญาต </b>
<?php 
 if($arr['user']['odpr']=='D2'){ 	  
?>
&nbsp;&nbsp;<input type="checkbox" NAME="COMMENT1" id="chk3" VALUE="9"  onclick="myoffice(this.checked, '3')" /><b>เสนอศึกษาธิการ</b>
 <?php  } else {echo ""; }?>
<div id="group1" style="display:none;">
<table width="450" border="0" bgcolor="#ecfdf5" cellspacing="3" cellpadding="8">
<tr>
<td align="left" width="100%" valign="top" style="color:#065f46;font-size:13px;">
<b>✅ เมื่อกดบันทึก ระบบจะส่งกลับอัตโนมัติไปยัง:</b><br>
1. เจ้าของเรื่อง · 2. เจ้าหน้าที่จองรถยนต์ · 3. พนักงานขับรถ
</td></tr>
  </table>
</div>			
<div id="group2" style="display:none;">
<table width="450" border="0" bgcolor="#fef2f2" cellspacing="3" cellpadding="8">
<tr>
<td align="left" width="100%" valign="top" style="color:#991b1b;font-size:13px;">
<b>❌ เมื่อกดบันทึก ระบบจะส่งกลับไปยังเจ้าของเรื่องทันที</b>
</td></tr>
  </table>
</div>						
<div id="group3" style="display:none;">
<table width="450" border="0" bgcolor=6699CC cellspacing="3" cellpadding="0">
<tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work='2' ");
while ($arr['user'] = $db->fetch($res['user'])){
?>
<td align="left"width="100%"  align="rigth"valign="top">
<input type="radio" name="CATEGORY" value="<?=$arr['user']['id'];?>"> <?=$arr['user']['category_name'];?>
<?php 
$count++;

if (($count%1) == 0) { echo "<TR><TD colspan=3 height=\"1\" class=\"dotline\"></TD></TR>"; $count=0; 
} else{
	echo "</TD>";
} 
}
$db->closedb ();
?>
</td></tr>
  </table>
</div>						
						</td>
                        </tr>
                      </table>
  </td></tr>
	  <tr> 
      <td colspan="4"><div align="center">ความคิดเห็น<BR>
<textarea cols="60" id="DETAIL" rows="3" class="ckeditor"  name="DETAIL" ></textarea>

<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?>

<?php 
					 if($arr['user']['work']==2){ 	  
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="WORK" VALUE="4" readonly style=\"color: #FF0000">
<?php }?>
<?php 
					 if($arr['user']['odpr']=='D2'){ 	  
?>
	<INPUT TYPE="hidden" NAME="LAYSEN1" VALUE="<?=$arr['user']['id'];?>" readonly style=\"color: #FF0000">	
	<INPUT TYPE="hidden" NAME="WORK" VALUE="2" readonly style=\"color: #FF0000">
<?php }?>

	<INPUT TYPE="hidden" NAME="NAMECOM" VALUE="<?=$arr['user']['category_name'];?>" readonly style=\"color: #FF0000">
	<INPUT TYPE="submit" value=" บันทึกเอกสาร" name="submit">
	</div></td>
    </tr>
  </table>

</td>
  </tr>
</table>
					</TD>
				</TR>				
			</TABLE>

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
				
		  </TD>
        </TR>
      </TBODY>
    </TABLE>