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
<TABLE width="100%" border="0" align="left" cellpadding="0" cellspacing="0">
	<TR>
		<TD Valign="top">
			<form name="form3" method="post" action="?name=del&amp;file=tabainrub<?= mo_del_esc($year_qs); ?>">
				<table width="100%" border="0" align="left" cellpadding="0" cellspacing="0">
					<tr class="unnamed1">
						<td align="left" width="60%" class="unnamed2"><A HREF="?name=del&amp;file=from">&nbsp;&nbsp;<img alt="ย้อนกลับ" src="images/back.png" align="absmiddle"></A>&nbsp;&nbsp;<B>ทะเบียนรับหนังสือราชการ ปี <?= mo_del_esc($year !== '' ? $year : 'ทั้งหมด'); ?></B></td>
						<td width="20%" class="unnamed2"><div align="right"><B>ระบุชื่อหนังสือที่ต้องการค้นหา&nbsp;&nbsp;</B></div></td>
						<td align="right" width="15%"><input name="search" type="text" id="search" value="<?= mo_del_esc($search); ?>"></td>
						<td width="5%"><div align="right"><input type="submit" name="Submit2" value="ค้นหา">&nbsp;&nbsp;</div></td>
					</tr>
				</table>
			</form>
		</TD>
	</TR>
	<TR>
		<TD Valign="top">
			<form action="?name=del&amp;file=tkk2del&amp;op=tkk2_del&amp;action=multidel<?= mo_del_esc($year_qs); ?>" name="myform" method="post">
				<input type="hidden" name="year" value="<?= mo_del_esc($year); ?>">
				<table width="100%" border="0" align="center" cellpadding="0" cellspacing="1">
					<tr height="25" bgcolor="#336633">
						<td width="5%" align="center"><font color="#FFFFFF"><B>เลขรับ</B></font></td>
						<td width="10%" align="center"><font color="#FFFFFF"><B>เลขหนังสือ</B></font></td>
						<td width="50%" align="center"><font color="#FFFFFF"><B>เรื่อง</B></font></td>
						<td width="35%" align="center"><font color="#FFFFFF"><B>เช็คเพื่อลบ</B></font></td>
					</tr>
<?php
$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " {$where_sql} ORDER BY id DESC LIMIT {$goto}, {$limit}");
if ($res['tkk2']) {
	while ($arr['tkk2'] = $db->fetch($res['tkk2'])) {
?>
					<tr bgcolor="#FFFFFF">
						<td align="left" valign="top">&nbsp;<?php echo thainumDigit($arr['tkk2']['idtabain']); ?></td>
						<td align="left" valign="top">
							<?php if (!empty($arr['tkk2']['tabain'])): ?>
								&nbsp;<?php echo thainumDigit($arr['tkk2']['tabain']); ?>
							<?php else: echo "&nbsp;"; endif; ?>
						</td>
						<td align="left" valign="top">
							<?php if (!empty($arr['tkk2']['topic'])): ?>
								&nbsp;<?php echo thainumDigit($arr['tkk2']['topic']); ?>
							<?php else: echo "&nbsp;<font color=red>หนังสือค้างส่ง</font>"; endif; ?>
						</td>
						<td align="left" valign="top">
							<input type="checkbox" name="list[]" value="<?php echo intval($arr['tkk2']['id']); ?>">
							<?php
							$res['comment'] = $db->select_query("SELECT id FROM " . TB_TKK2_COMMENT . " WHERE tkk2_id='" . intval($arr['tkk2']['id']) . "' ORDER BY id");
							if ($res['comment']) {
								while ($arr['comment'] = $db->fetch($res['comment'])) {
							?>
									<input type="checkbox" name="list[]" value="<?php echo intval($arr['comment']['id']); ?>">
							<?php
								}
							}
							?>
						</td>
					</tr>
					<tr>
						<td colspan="4" height="1" class="dotline"></td>
					</tr>
<?php
	}
}
$db->closedb();
?>
				</table>
				<div align="right">
					<?php
					SplitPage($page, $totalpage, "?name=del&file=tabainrub" . $year_qs . $search_qs);
					echo $ShowSumPages ?? '';
					echo $ShowPages ?? '';
					?>
					<input type="button" name="CheckAll" value="Check All" onclick="checkAll(document.myform)">
					<input type="button" name="UnCheckAll" value="Uncheck All" onclick="uncheckAll(document.myform)">
					<input type="hidden" name="ACTION" value="tkk2_del">
					<input type="submit" value="Delete" onclick="return delConfirm(document.myform)">
				</div>
			</form>
		</TD>
	</TR>
</TABLE>