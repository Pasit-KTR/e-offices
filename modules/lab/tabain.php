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
	$__scope_where = " AND (posted='{$__uid}' OR posted='{$__un_esc}') ";
} elseif ($__scope === 'group') {
	$__scope_label = ' (ระดับกลุ่ม)';
	$__wg = intval($__cur_u['working'] ?? 0);
	$__vals = array("'" . $__uid . "'");
	if ($__uname !== '') $__vals[] = "'" . mysql_real_escape_string($__uname) . "'";
	if ($__wg > 0) {
		$__q_mem = $db->select_query("SELECT id, category_name FROM ".TB_user." WHERE working='{$__wg}'");
		while ($__q_mem && ($__m = $db->fetch($__q_mem))) {
			$__vals[] = "'" . intval($__m['id']) . "'";
			$__mn = trim((string)($__m['category_name'] ?? ''));
			if ($__mn !== '') $__vals[] = "'" . mysql_real_escape_string($__mn) . "'";
		}
	}
	$__vals = array_unique($__vals);
	$__scope_where = " AND posted IN (" . implode(',', $__vals) . ") ";
}
$__scope_qs = ($__scope === 'person' || $__scope === 'group') ? '&scope=' . $__scope : '';
$search = trim((string)($_REQUEST['search'] ?? ''));
?>
 <TABLE width=100%  border="0" height=500 align="left" cellpadding="0" cellspacing="0">
    <TR>
		<TD Valign="top" >
<form name="form3" method="post" action="?name=lab&file=tabain<?=$__scope_qs;?>">
<?php 
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);
?>
<table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
	<td align="left" width="60%" class="unnamed2"><A HREF="index.php">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<B>ทะเบียนรับหนังสือลับ <?=$arr['year']['name'];?><?=$__scope_label;?></B></td>
	<td width="20%" class="unnamed2"><div align="right"><B>ระบุชื่อหรือเลขทะเบียนที่ต้องการคันหา&nbsp;&nbsp;</B> </div></td>
	<td align="right" width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($search ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
	<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
    </tr>
  </table>
  </form>
</td>
</tr>
<tr>
<td Valign="top" >
<table width=100%  height=500   border="0" align="left" cellpadding="0" cellspacing="0">
    <tr >
		<td Valign="top" >
<table width="100%"   border="0" align="center" cellpadding="0" cellspacing="2" bordercolor="#999999" bordercolordark="#FFFFFF">
	<tr height=25 bgcolor="#336633">
		<td width="7%" align="center"><font color="#FFFFFF"><B>เลขรับ</B></font></td>
		<td width="15%" align="center" class="d-none d-lg-table-cell"><font color="#FFFFFF"><B>เลขหนังสือ</B></font></td>
		<td width="38%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
		<td width="15%" align="center" class="d-none d-lg-table-cell"><font color="#FFFFFF"><B>วัน-เดือน-ปี</B></font></td>
		<td width="15%" align="center" class="d-none d-lg-table-cell"><font color="#FFFFFF"><B>จาก</B></font></td>
		<td width="10%" align="center" class="d-none d-lg-table-cell"><font color="#FFFFFF"><B>ถึง</B></font></td>
	</tr>
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['year'] = $db->select_query("SELECT * FROM ".TB_YEARS_CAT." ORDER BY id DESC LIMIT 1 ");
		$arr['year'] = $db->fetch($res['year']);
$limit = 20 ;
$__s_esc = mysql_real_escape_string((string)$search);
$__cond = "(tabain like '%{$__s_esc}%' or topic like '%{$__s_esc}%') and praphet!='0' and year='".$arr['year']['name']."'{$__scope_where}";
$SUMPAGE = $db->num_rows(TB_LAB,"id","$SQLwhere {$__cond}");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;

$res['tkk2'] = $db->select_query("SELECT * FROM ".TB_LAB." WHERE {$__cond} ORDER BY id DESC LIMIT $goto, $limit ");
$count=0;
while($arr['tkk2'] = $db->fetch($res['tkk2'])){

$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk2']['category']."'  ");
$arr['user'] = $db->fetch($res['user']);
 ?> 
 <tr bgcolor="#FFFFFF">
	<td align="center" valign="top" class="text-nowrap">&nbsp;<?php echo thainumDigit($arr['tkk2']['idtabain']); ?></td>
	<td align="left" valign="top" class="d-none d-lg-table-cell">&nbsp;<?php echo thainumDigit($arr['tkk2']['tabain']); ?></td>
	<td align="left" valign="top">&nbsp;<a href="popup.php?name=lab&amp;file=read&amp;id=<?php echo intval($arr['tkk2']['id']); ?>" onclick="return hs.htmlExpand(this, { contentId: 'highslide-html', objectType: 'iframe', objectWidth: 800, objectHeight: 600} )" class="highslide"><?php echo thainumDigit($arr['tkk2']['topic']); ?></a></td>
	<td align="center" valign="top" class="d-none d-lg-table-cell"><?php echo @thainumDigit(thai_date_short($arr['tkk2']['post_date'],'',''));?></td>
	<td align="left" valign="top" class="d-none d-lg-table-cell">&nbsp;<?php echo thainumDigit($arr['tkk2']['school']); ?></td>
	<td align="left" valign="top" class="d-none d-lg-table-cell">&nbsp;<?=thainumDigit(WEB_AREA);?></td>
  </tr>
                                          <tr>
                                            <td colspan="6" height="1" class="dotline"></td>
                                          </tr>
<?php 
}
?>
</table>	
				<?php 
				SplitPage($page,$totalpage,"?name=lab&file=tabain".$__scope_qs."&search=".urlencode($search));
				echo $ShowSumPages ;
				echo $ShowPages ;
				?>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>