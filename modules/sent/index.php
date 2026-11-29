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
	$__scope_where = " AND (cat='{$__uid}' OR posted='{$__uid}' OR posted='{$__un_esc}') ";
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
	$__scope_where = " AND (cat IN (" . implode(',', $__ids) . ") OR posted IN (" . implode(',', $__vals) . ")) ";
}
$__scope_qs = ($__scope === 'person' || $__scope === 'group') ? '&scope=' . $__scope : '';
$search = trim((string)($_REQUEST['search'] ?? ''));
?>
<TABLE width=100%   height=500 border="0" align="left" cellpadding="0" cellspacing="0">
    <TR>
		<TD Valign="top" >
<form name="form3" method="post" action="?name=sent<?=$__scope_qs;?>">
  <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
		<td  width="55%" class="unnamed2"><A HREF="index.php">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>&nbsp;&nbsp;<B>ทะเบียนส่งหนังสือลับ <?=WEB_AREA;?><?=$__scope_label;?></B></td>
		<td width="20%" class="unnamed2"><div align="right"><strong>ระบุชื่อหรือเลขทะเบียนที่ต้องการค้นหา&nbsp;&nbsp;</strong></div></td>
		<td align="right" width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($search ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
      <td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
<td width="5%"><div align="center"><A HREF="javascript:NewWindow('popup2.php?name=tkk4&amp;file=printtabain','acepopup','1024','720','center','front');">พิมพ์</FONT></a></div></td>
    </tr>
  </table>
  </form>
  </TD>
  </TR>
  <TR>
  <TD>
<table width=100%  height=500 border="0" align="left" cellpadding="0" cellspacing="0">
    <tr>
		<td Valign="top" >
<table width="100%"  border="0" align="center" cellpadding="1" cellspacing="1" bordercolor="#000000" >
	<tr bgcolor="#336633">
		<td width="12%" align="center" class="text-nowrap"><font color="#FFFFFF">เลขหนังสือ</font></td>
		<td width="38%" align="center"><font color="#FFFFFF">เรื่อง</font></td>
		<td width="15%" align="center" class="d-none d-lg-table-cell"><font color="#FFFFFF">วัน เดือน ปี</font></td>
		<td width="15%" align="center" class="d-none d-lg-table-cell"><font color="#FFFFFF">จาก</font></td>
		<td width="20%" align="center" class="d-none d-lg-table-cell"><font color="#FFFFFF">ถึง</font></td>
	</tr>
<?php 
//	CheckUser($_SESSION['user_user']);
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);
//แสดงบทความ
$limit = 20 ;
$__s_esc = mysql_real_escape_string((string)$search);
$__cond = "(tabain like '%{$__s_esc}%' or topic like '%{$__s_esc}%') and praphet!='0' and year='".$arr['year']['name']."'{$__scope_where}";
$SUMPAGE = $db->num_rows(TB_SENT,"id","$SQLwhere {$__cond}");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk4'] = $db->select_query("SELECT * FROM ".TB_SENT." WHERE {$__cond} ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk4'] = $db->fetch($res['tkk4'])){
?>
<tr bgcolor="#FFFFFF">
	<td valign="top" class="text-nowrap"><div align="left">&nbsp;<?php  echo $arr['tkk4']['tabain']; ?><?php  echo $arr['tkk4']['idtabain']; ?></div></td>
	<td valign="top"><div align="left">&nbsp;&nbsp;<a href="popup.php?name=sent&amp;file=read&amp;id=<?php echo intval($arr['tkk4']['id']); ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><?php echo $arr['tkk4']['topic']; ?></a></div></td>
	<td align="center" valign="top" class="d-none d-lg-table-cell"><?php echo thai_date_fullmonth(strtotime($arr['tkk4']['date']),'','');?></td>
	<td valign="top" class="d-none d-lg-table-cell"><div align="left">&nbsp;<?=WEB_AREA;?></div></td>
	<td valign="top" class="d-none d-lg-table-cell"><div align="left">&nbsp;<?php echo $arr['tkk4']['kom']; ?></div></td>
  </tr>
            <tr>
             <td colspan="5" height="1" class="dotline" color=FFFF00></td>
            </tr>
<?php 
}
?>
</table>
&nbsp;&nbsp;
				<?php 
				SplitPage($page,$totalpage,"?name=sent".$__scope_qs."&search=".urlencode($search));
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
		  </TD>
        </TR>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>