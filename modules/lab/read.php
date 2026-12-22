<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE align=center cellSpacing=0 cellPadding=0 width=750 height=450 border=0>
      <TBODY>
        <TR>
          <TD align=center vAlign=top>
		  <!-- tkk2 -->
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_LAB." WHERE id='".$_GET['id']."' ");
		$arr['tkk2'] = $db->fetch($res['tkk2']);
$db->closedb ();
{
?>
<BR>
<BR>
<TABLE align=center cellSpacing=0 cellPadding=0 width=750  border=0 background="images/1234.jpg">
		<tr>
			<td colspan="5"> <IMG SRC="images/crut.png"></td>
		</tr>
		<tr>
			<td colspan="5">&nbsp;&nbsp;<B><FONT COLOR="#003300" >เลขทะเบียน :  <?=$arr['tkk2']['tabain'];?> </B></td>
		</tr>
		<tr>
			<td colspan="5">&nbsp;&nbsp;<B><FONT COLOR="#003300">ลงวันที่ <?php echo ("".thai_date_fullmonth(strtotime($arr['tkk2']['date']))."" );?></B></td>
		</tr>
		<tr>
			<td  colspan="3">
			<B>&nbsp;&nbsp;เรื่อง : <?=$arr['tkk2']['topic'];?></B>
			<br>
			<B>&nbsp;&nbsp;<B>จาก :</B><?=$arr['tkk2']['school'];?>
			<br>
			&nbsp;&nbsp;ถึง : <?=WEB_AREA;?>
			<br>
			<?php
			$__posted_raw = trim((string)($arr['tkk2']['posted'] ?? ''));
			$__target_label = '';
			if ($__posted_raw !== '') {
				$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
				if (strpos($__posted_raw, 'WG:') === 0) {
					$__twg = intval(substr($__posted_raw, 3));
					if ($__twg > 0 && defined('TB_WORKING_CAT')) {
						$__qwg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$__twg}' LIMIT 1");
						$__rwg = $__qwg ? $db->fetch($__qwg) : false;
						if (!empty($__rwg['category_name'])) $__target_label = (string)$__rwg['category_name'];
					}
				} elseif (ctype_digit($__posted_raw)) {
					$__tuid = intval($__posted_raw);
					$__qu = $db->select_query("SELECT category_name, working FROM " . TB_user . " WHERE id='{$__tuid}' LIMIT 1");
					$__ru = $__qu ? $db->fetch($__qu) : false;
					if ($__ru) {
						$__wg_name = '';
						$__uwg = intval($__ru['working'] ?? 0);
						if ($__uwg > 0 && defined('TB_WORKING_CAT')) {
							$__qwg = $db->select_query("SELECT category_name FROM " . TB_WORKING_CAT . " WHERE id='{$__uwg}' LIMIT 1");
							$__rwg = $__qwg ? $db->fetch($__qwg) : false;
							$__wg_name = trim((string)($__rwg['category_name'] ?? ''));
						}
						$__uname = trim((string)($__ru['category_name'] ?? ''));
						$__target_label = $__wg_name !== '' ? ($__wg_name . ($__uname !== '' ? ' (' . $__uname . ')' : '')) : $__uname;
					}
				} else {
					$__target_label = $__posted_raw;
				}
				$db->closedb();
			}
			if ($__target_label !== '') {
			?>
			&nbsp;&nbsp;<B>นำส่งถึงกลุ่ม / ผู้รับ :</B> <?= htmlspecialchars($__target_label, ENT_QUOTES, 'UTF-8'); ?>
			<br>
			<?php } ?>
			&nbsp;&nbsp;วันที่ส่ง :<?= ThaiTimeConvert($arr['tkk2']['post_date'],"2");?>
			<br>
	<?php 
			//ทำการเพิ่มจำนวนคนเข้าชม
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['namecom']."'  ");
			$arr['user'] = $db->fetch($res['user']);
	?>
<?php 
		 if($arr['tkk2']['namecom']==$arr['user']['id']){ 	  
?>
		&nbsp;&nbsp;ผู้รับ : <?=$arr['user']['category_name'];?>  : <?= ThaiTimeConvert($arr['tkk2']['update_date'],"2","2");?>
<?php  } else {echo "";}?>
<?php 
		 if($arr['tkk2']['namecom']=='o'){ 	  
?>
		&nbsp;&nbsp;ผู้รับ : ยังไม่รับ
<?php  } else {echo "";}?>
<?php 
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['category']."'  ");
	$arr['user'] = $db->fetch($res['user']);
?>
<br>
<?php 
		 if($arr['tkk2']['category']=='o'){ 	  
?>
		&nbsp;&nbsp;ที่อยู่หนังสือ : ทะเบียนรับ
<?php  } else {echo "";}?>
<?php 
		 if($arr['tkk2']['category']=='B1'){ 	  
?>
		&nbsp;&nbsp;ที่อยู่หนังสือ : สารบรรณกลาง
<?php  } else {echo "";}?>
<?php 
		 if($arr['tkk2']['category']==$arr['user']['id']){ 	  
?>
		&nbsp;&nbsp;ที่อยู่หนังสือ : <?=$arr['user']['category_name'];?>
<?php  } else {echo "";}?>
<br>
	&nbsp;&nbsp;<U>รายการเอกสาร :  </U></FONT>
<?php 
		if($arr['tkk2']['full_text']){ 	  
?>
		| <a href="data/lab/<?=$arr['tkk2']['full_text'];?>" target="_blank"><b><u>หนังสือนำ</u></b></A> |
<?php  } else { echo "ไม่มีเอกสาร";}?>
<?php 
		if($arr['tkk2']['full_texts']){ 	  
?>
		<a href="data/lab/<?=$arr['tkk2']['full_texts'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย 1</u></b></A> |
<?php  } else {echo "";}?>
<?php 
		if($arr['tkk2']['full_textu']){ 	  
?>
		<a href="data/lab/<?=$arr['tkk2']['full_textu'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย 2</u></b></A> |
<?php  } else {echo "";}?>
<?php 
		if($arr['tkk2']['full_texto']){ 	  
?>
		<a href="data/lab/<?=$arr['tkk2']['full_texto'];?>" target="_blank"><b><u>สิ่งที่ส่งมาด้วย 3</u></b></A> | 
<?php  } else {echo "";}?>
	 <br>
	 <br> 
	 </td>
  </tr>
<?php 
}
?>
			</TABLE>
			<!-- End tkk2 -->
		 </TD>
        </TR>
      </TBODY>
    </TABLE>