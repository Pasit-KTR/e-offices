<?php
require_once __DIR__ . '/_auth.php';
mo_del_require_auth();

$year = trim((string)($_GET['year'] ?? $_POST['year'] ?? ''));
$search = trim((string)($_REQUEST['search'] ?? ''));
$year_qs = ($year !== '') ? ('&year=' . urlencode($year)) : '';
$search_qs = ($search !== '') ? ('&search=' . urlencode($search)) : '';

$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
list($where_no_kw, $where_sql) = mo_del_build_where($year, $search);
$limit = 10;
$SUMPAGE = intval($db->num_rows(TB_TKK4, "id", $where_no_kw));
$page = intval($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$rt = $SUMPAGE % $limit;
$totalpage = ($rt != 0) ? (int)floor($SUMPAGE / $limit) + 1 : (int)floor($SUMPAGE / $limit);
if ($totalpage > 0 && $page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;
?>
<TABLE width="100%" border="0" align="left" cellpadding="0" cellspacing="0">
	<TR>
		<TD Valign="top">
			<form name="form3" method="post" action="?name=del&amp;file=tabainsent&amp;op=read<?= mo_del_esc($year_qs); ?>">
				<table width="100%" border="0" align="left" cellpadding="0" cellspacing="0">
					<tr class="unnamed1">
						<td width="60%" class="unnamed2"><A HREF="?name=del&amp;file=from">&nbsp;&nbsp;<img alt="ย้อนกลับ" src="images/back.png" align="absmiddle"></A>&nbsp;&nbsp;<B>ทะเบียนส่งหนังสือราชการ ปี <?= mo_del_esc($year !== '' ? $year : 'ทั้งหมด'); ?></B></td>
						<td width="20%" class="unnamed2"><div align="right"><strong>ระบุชื่อหนังสือที่ต้องการค้นหา&nbsp;&nbsp;</strong></div></td>
						<td align="right" width="15%"><input name="search" type="text" id="search" value="<?= mo_del_esc($search); ?>"></td>
						<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
					</tr>
				</table>
			</form>
		</TD>
	</TR>
	<TR>
		<TD>
			<form action="?name=del&amp;file=tkk4del&amp;op=tkk4_del&amp;action=multidel<?= mo_del_esc($year_qs); ?>" name="myform" method="post">
				<input type="hidden" name="year" value="<?= mo_del_esc($year); ?>">
				<table width="100%" border="0" align="center" cellpadding="1" cellspacing="1">
					<tr bgcolor="#6dbae0">
						<td width="10%" align="center"><font color="#FFFFFF">เลขหนังสือ</font></td>
						<td width="50%" align="center"><font color="#FFFFFF">เรื่อง</font></td>
						<td width="15%" align="center"><font color="#FFFFFF">วัน เดือน ปี</font></td>
						<td width="20%" align="center"><font color="#FFFFFF">จาก</font></td>
						<td width="5%" align="center"><font color="#FFFFFF">ลบ</font></td>
					</tr>
<?php
$res['tkk4'] = $db->select_query("SELECT * FROM " . TB_TKK4 . " {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
if ($res['tkk4']) {
	while ($arr['tkk4'] = $db->fetch($res['tkk4'])) {
?>
					<tr bgcolor="#FFFFFF">
						<td valign="top"><div align="left">&nbsp;<?php echo mo_del_esc($arr['tkk4']['tabain'] ?? ''); ?></div></td>
						<td valign="top"><div align="left">&nbsp;&nbsp;<A HREF="?name=tkk4&amp;file=readtkk4_3&amp;id=<?php echo intval($arr['tkk4']['id']); ?>">&nbsp;<?php echo mo_del_esc($arr['tkk4']['topic'] ?? ''); ?></A></div></td>
						<td align="center" valign="top"><?php echo !empty($arr['tkk4']['date']) ? thai_date_fullmonth(strtotime($arr['tkk4']['date']), '', '') : '-'; ?></td>
						<td valign="top"><div align="left">&nbsp;<?= WEB_AREA; ?></div></td>
						<td valign="top"><div align="left">&nbsp;<input type="checkbox" name="list[]" value="<?php echo intval($arr['tkk4']['id']); ?>"></div></td>
					</tr>
					<tr>
						<td colspan="5" height="1" class="dotline"></td>
					</tr>
<?php
	}
}
$db->closedb();
?>
				</table>
				<div align="right">
					<?php
					SplitPage($page, $totalpage, "?name=del&file=tabainsent&op=read" . $year_qs . $search_qs);
					echo $ShowSumPages ?? '';
					echo $ShowPages ?? '';
					?>
					<input type="button" name="CheckAll" value="Check All" onclick="checkAll(document.myform)">
					<input type="button" name="UnCheckAll" value="Uncheck All" onclick="uncheckAll(document.myform)">
					<input type="hidden" name="ACTION" value="tkk4_del">
					<input type="submit" value="Delete" onclick="return delConfirm(document.myform)">
				</div>
			</form>
		</TD>
	</TR>
</TABLE>