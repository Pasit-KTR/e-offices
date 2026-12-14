<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% height="500"border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
     <BR>
<TABLE width="770" align=center cellSpacing=0 cellPadding=0 border=0>
<form action="?name=admin&file=tkk2&op=tkk2_del&action=multidel" name="myform" method="post">
 <table align=center width="770" cellspacing="2" cellpadding="1" background="images/1234.jpg">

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
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$SUMPAGE = $db->num_rows(TB_TKK2,"id","category");
	$page=$_GET['page'];
	if (empty($page)){
	$page=1;
}

$__req_id = intval($_GET['id'] ?? 0);
$__req_idtabain = intval($_GET['idtabain'] ?? 0);
$__yr_esc = mysql_real_escape_string((string)($arr['year']['name'] ?? ''));

$res['tkk2'] = false;
if ($__req_id > 0) {
	$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE id='{$__req_id}' LIMIT 1");
} elseif ($__req_idtabain > 0) {
	$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE idtabain='{$__req_idtabain}' AND year='{$__yr_esc}' ORDER BY id DESC LIMIT 1");
}
if (!$res['tkk2'] || $db->rows($res['tkk2']) <= 0) {
	$res['tkk2'] = $db->select_query("SELECT * FROM " . TB_TKK2 . " WHERE year='{$__yr_esc}' ORDER BY id DESC LIMIT 1");
}
$i = 0;
$count = 0;
while($res['tkk2'] && ($arr['tkk2'] = $db->fetch($res['tkk2'])))
	{
 if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="#E6FEDE" class="unnamed2"><?php 
} ?>

			<tr>
     <td valign="top" style="padding:28px 16px;">
	 <div align="center" style="line-height:2;">
		<div style="font-size:1.35rem;font-weight:700;color:#0f172a;margin-bottom:8px;">
			เลขทะเบียนรับ : <span style="color:#0b5cad;"><?= htmlspecialchars((string)($arr['tkk2']['idtabain'] ?? ''), ENT_QUOTES, 'UTF-8'); ?></span>
		</div>
		<?php if (!empty($arr['tkk2']['topic'])): ?>
		<div style="font-size:0.95rem;color:#475569;margin-bottom:14px;">
			<?= htmlspecialchars((string)$arr['tkk2']['topic'], ENT_QUOTES, 'UTF-8'); ?>
		</div>
		<?php endif; ?>
		<div style="display:flex;flex-wrap:wrap;gap:8px;justify-content:center;">
			<?php if (!empty($arr['tkk2']['id'])): ?>
			<a href="?name=tkk2&file=readtkk2&id=<?= intval($arr['tkk2']['id']); ?>" class="btn btn-outline-primary btn-sm">📄 ดูรายละเอียดหนังสือ</a>
			<?php endif; ?>
			<a href="?name=tkk2&file=addgroup&op=tkk2_add" class="btn btn-danger btn-sm">📥 ลงรับหนังสือภายนอก</a>
			<a href="?name=tkk2&file=tabainrub" class="btn btn-outline-secondary btn-sm">📋 ทะเบียนหนังสือรับ</a>
		</div>
	 </div>
	 </td>
</TR>
	<?php 
$count++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?> 
				</table>

 </form>		</TR></TD></TABLE>
				
			<!-- End tkk2 -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
