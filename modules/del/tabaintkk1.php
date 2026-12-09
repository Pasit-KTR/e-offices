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
$SUMPAGE = intval($db->num_rows(TB_TKK2, "id", $where_no_kw));
$page = intval($_GET['page'] ?? 1);
if ($page < 1) $page = 1;
$rt = $SUMPAGE % $limit;
$totalpage = ($rt != 0) ? (int)floor($SUMPAGE / $limit) + 1 : (int)floor($SUMPAGE / $limit);
if ($totalpage > 0 && $page > $totalpage) $page = $totalpage;
$goto = ($page - 1) * $limit;
?>
<TABLE width="100%" align="center" cellSpacing="0" cellPadding="0" border="0">
	<TR>
		<TD valign="top">
			<form name="form3" method="post" action="?name=del&amp;file=tabaintkk1&amp;op=tkk1_read<?= mo_del_esc($year_qs); ?>">
				<table width="100%" border="0" align="right" cellpadding="0" cellspacing="0">
					<tr class="unnamed1">
						<td width="60%" class="unnamed2"><A HREF="?name=del&amp;file=from">&nbsp;&nbsp;<img alt="ย้อนกลับ" src="images/back.png" align="absmiddle"></A>&nbsp;&nbsp;<B>ทะเบียนบันทึกเสนอ ปี <?= mo_del_esc($year !== '' ? $year : 'ทั้งหมด'); ?></B></td>
						<td width="20%" class="unnamed2"><div align="right"><strong>ระบุชื่อหนังสือที่ต้องการค้นหา&nbsp;&nbsp;</strong></div></td>
						<td width="15%" align="right"><input name="search" type="text" id="search" value="<?= mo_del_esc($search); ?>"></td>
						<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
					</tr>
				</table>
			</form>
		</TD>
	</TR>
	<TR>
		<TD valign="top">
			<form action="?name=del&amp;file=tkk1del&amp;op=tkk1_del&amp;action=multidel<?= mo_del_esc($year_qs); ?>" name="myform" method="post">
				<input type="hidden" name="csrf_token" value="<?= mo_del_esc(mo_csrf_token()); ?>">
				<input type="hidden" name="year" value="<?= mo_del_esc($year); ?>">
				<table width="99%" border="0" align="center" cellpadding="3" cellspacing="2">
					<tr bgcolor="#6dbae0">
						<td width="50" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">ลำดับที่</div></font></td>
						<td width="550" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">เรื่อง</div></font></td>
						<td width="150" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">วัน เดือน ปี</div></font></td>
						<td width="200" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">จาก</div></font></td>
						<td width="50" class="unnamed2"><font color="#FFFFFF"><div align="center" class="style3">ลบ</div></font></td>
					</tr>
<?php
$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
$i = 0;
if ($res['tkk1']) {
	while ($arr['tkk1'] = $db->fetch($res['tkk1'])) {
		$bg = ($i % 2 === 0) ? '#F0FFFF' : '#FFFFFF';
?>
					<tr bgcolor="<?= $bg; ?>">
						<td class="unnamed2"><div align="center">&nbsp;&nbsp;<?php echo intval($arr['tkk1']['id']); ?></div></td>
						<td class="unnamed2"><div align="left"><img src="images/krut.png" width="15" align="absmiddle">&nbsp;&nbsp;<?php echo mo_del_esc($arr['tkk1']['topic'] ?? ''); ?></div></td>
						<td class="unnamed2"><div align="center">&nbsp;<?php echo !empty($arr['tkk1']['post_date']) ? ThaiTimeConvert($arr['tkk1']['post_date'], '', '') : '-'; ?></div></td>
						<td class="unnamed2"><div align="left">&nbsp;<?php echo mo_del_esc($arr['tkk1']['posted'] ?? ''); ?></div></td>
						<td class="unnamed2" align="center"><input type="checkbox" name="list[]" value="<?php echo intval($arr['tkk1']['id']); ?>"></td>
					</tr>
<?php
		$i++;
	}
}
$db->closedb();
?>
				</table>
				<div align="right">
					<?php
					SplitPage($page, $totalpage, "?name=del&file=tabaintkk1&op=tkk1_read" . $year_qs . $search_qs);
					echo $ShowSumPages ?? '';
					echo $ShowPages ?? '';
					?>
					<input type="button" name="CheckAll" value="Check All" onclick="checkAll(document.myform)">
					<input type="button" name="UnCheckAll" value="Uncheck All" onclick="uncheckAll(document.myform)">
					<input type="hidden" name="ACTION" value="tkk1_del">
					<input type="submit" value="Delete" onclick="return delConfirm(document.myform)">
				</div>
			</form>
		</TD>
	</TR>
</TABLE>
