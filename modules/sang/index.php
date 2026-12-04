<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$__u_esc = mysql_real_escape_string((string)($_SESSION['user_user'] ?? ''));
$__cur_u = $db->fetch($db->select_query("SELECT id, category_name, work, odgroup, working, lab FROM ".TB_user." WHERE username='{$__u_esc}' LIMIT 1")) ?: array();
$__uid = intval($__cur_u['id'] ?? 0);
$__uname = trim((string)($__cur_u['category_name'] ?? ''));
$__uwork = (string)($__cur_u['work'] ?? '');
$__is_admin = !empty($_SESSION['admin_user']);
$__is_full_secret = $__is_admin || in_array($__uwork, array('2','3','17'), true) || ((string)($__cur_u['lab'] ?? '') === '17');
$__is_odgroup = ($__uwork === '4' || (string)($__cur_u['odgroup'] ?? '') === '4');

$__scope = trim((string)($_REQUEST['scope'] ?? ''));
if ($__scope !== 'person' && $__scope !== 'group') {
	$__scope = $__is_full_secret ? 'all' : ($__is_odgroup ? 'group' : 'person');
}
if ($__scope === 'group' && !$__is_odgroup && !$__is_full_secret) {
	$__scope = 'person';
}

$__scope_where = '';
$__scope_label = '';
if ($__scope === 'person') {
	$__scope_label = ' (เฉพาะของฉัน)';
	$__un_esc = mysql_real_escape_string($__uname);
	$__scope_where = " AND (cate='{$__uid}' OR posted='{$__uid}' OR posted='{$__un_esc}') ";
} elseif ($__scope === 'group') {
	$__scope_label = ' (ระดับกลุ่ม)';
	$__wg = intval($__cur_u['working'] ?? 0);
	$__ids = array("'" . $__uid . "'");
	$__vals = array("'" . $__uid . "'");
	if ($__uname !== '') $__vals[] = "'" . mysql_real_escape_string($__uname) . "'";
	if ($__wg > 0) {
		$__q_mem = $db->select_query("SELECT id, category_name FROM ".TB_user." WHERE working='{$__wg}'");
		while ($__q_mem && ($__m = $db->fetch($__q_mem))) {
			$__mid = "'" . intval($__m['id']) . "'";
			$__ids[] = $__mid;
			$__vals[] = $__mid;
			$__mn = trim((string)($__m['category_name'] ?? ''));
			if ($__mn !== '') $__vals[] = "'" . mysql_real_escape_string($__mn) . "'";
		}
	}
	$__ids = array_unique($__ids);
	$__vals = array_unique($__vals);
	$__scope_where = " AND (cate IN (" . implode(',', $__ids) . ") OR posted IN (" . implode(',', $__vals) . ")) ";
}
$__scope_qs = ($__scope === 'person' || $__scope === 'group') ? '&scope=' . $__scope : '';
$search = trim((string)($_REQUEST['search'] ?? ''));
?>
  <table width=100%  height=500 border="0" align="left" cellpadding="0" cellspacing="0">
    <tr >
		<td Valign="top" >
		<form name="form3" method="post" action="?name=sang<?=$__scope_qs;?>">
		<table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
			<tr class="unnamed1">
				<td align="left" width="60%" class="unnamed2"><A HREF="index.php">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนคำสั่ง หนังสือลับ <?=WEB_AREA;?><?=$__scope_label;?></B></td>
				<td width="20%" class="unnamed2"><div align="right"><B>ระบุชื่อหนังสือที่ต้องการค้นหา&nbsp;&nbsp;</B> </div></td>
				<td align="right" width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($search ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
				<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
			</tr>
		</table>
  </form>
<br>
<table width="100%"   border="0" align="center" cellpadding="1" cellspacing="1" bordercolor="#999999" bordercolordark="#FFFFFF">
	<tr height=25 bgcolor="#6dbae0">
		<td width="15%" class="unnamed2 text-nowrap"><font color="#FFFFFF"><div align="center" class="style3"><B>เลขที่คำสั่ง</B></div></font></td>
		<td width="55%" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">เรื่อง</div></font></td>
		<td width="15%" class="unnamed2 d-none d-lg-table-cell"><font color="#FFFFFF"><div align="center" class="style3"><B>ทั้งนี้ต้งแต่วันที่</B></div></font></td>
		<td width="15%" class="unnamed2 d-none d-lg-table-cell"><font color="#FFFFFF"><div align="center" class="style3"><B>สั่ง ณ วันที่</B></div></font></td>
	</tr>
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);

		$res['category'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1");
		$arr['category'] = $db->fetch($res['category']);
 ?>
 <?php 
//แสดงบทความ
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$__s_esc = mysql_real_escape_string((string)$search);
$__cond = "year='".$arr['category']['name']."' and topic like '%{$__s_esc}%'{$__scope_where}";
$SUMPAGE = $db->num_rows(TB_SANG,"id","$SQLwhere {$__cond}");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['kamsang'] = $db->select_query("SELECT * FROM ".TB_SANG." WHERE {$__cond} ORDER BY id DESC LIMIT $goto, $limit   ");

while($arr['kamsang'] = $db->fetch($res['kamsang']))
	{
 ?>
<tr bgcolor="#FFFFFF" >
	<td align="center" class="text-nowrap"><?php  echo $arr['kamsang']['idtabain']; ?>/<?php  echo $arr['kamsang']['year']; ?></td>
	<td align="left"><?php  echo $arr['kamsang']['topic']; ?></td>
	<td valign="top" align="left" class="d-none d-lg-table-cell">&nbsp;<?php echo thai_date_fullmonth(strtotime($arr['kamsang']['date']),'','');?></td>
	<td valign="top" align="left" class="d-none d-lg-table-cell">&nbsp;<?php echo thai_date_fullmonth(strtotime($arr['kamsang']['date1']),'','');?></td>
</tr>
<tr>
<td colspan="4" height="1" class="dotline" color=FFFF00></td>
</tr>
<?php 
}
?>
</table>
				<?php 
				SplitPage($page,$totalpage,"?name=sang".$__scope_qs."&search=".urlencode($search));
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
			</td>
			</tr>
			</table>	

