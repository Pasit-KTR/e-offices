<?php
mo_require_any_login();
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.tkk1-print-footer, .tkk1-print-head, .tkk1-print-foot { display: none; }
.tkk1-print-shell { width: 80%; margin: 0 auto; background: #ffffff; }
@media print {
	@page {
		size: A4;
		margin: <?=$__pm['top_css'];?> 0 0 0;
		@top-right {
			content: counter(page, thai) "/" counter(pages, thai);
			font-family: 'Sarabun', Tahoma, sans-serif;
			font-size: 10pt;
			color: #000000;
			vertical-align: bottom;
			padding-right: <?=$__pm['right_css'];?>;
			padding-bottom: <?=$__pm['top_right_pb_css'];?>;
		}
	}
	html, body { margin: 0 !important; padding: 0 !important; }
	.noprint, .mo-footer { display: none !important; }
	.tkk1-print-shell {
		width: 100% !important;
		height: auto !important;
		border-collapse: collapse;
		margin: 0 !important;
	}
	.tkk1-print-head { display: table-header-group; }
	.tkk1-print-foot { display: table-footer-group; }
	.tkk1-print-spacer-top { padding: 0 !important; border: 0 !important; }
	.tkk1-print-spacer-top > div { height: 0; }
	.tkk1-print-spacer-bottom { padding: 0 !important; border: 0 !important; }
	.tkk1-print-spacer-bottom > div { height: <?=$__pm['bottom_css'];?>; }
	.tkk1-print-shell > tbody > tr > td {
		padding-left: <?=$__pm['left_css'];?> !important;
		padding-right: <?=$__pm['right_css'];?> !important;
	}
	.tkk1-no-break {
		page-break-inside: avoid;
		break-inside: avoid;
	}
	.tkk1-print-footer {
		display: block;
		position: fixed;
		bottom: <?=$__pm['footer_bottom_css'];?>;
		left: <?=$__pm['left_css'];?>;
		right: <?=$__pm['right_css'];?>;
		font-family: Tahoma, sans-serif;
		font-size: 9pt;
		line-height: 1.35;
		color: #000000;
		text-align: left;
		background: #ffffff;
		overflow: hidden;
	}
	.tkk1-print-footer__line {
		white-space: nowrap;
		overflow: hidden;
		text-overflow: ellipsis;
	}
}
</style>
<SCRIPT LANGUAGE="JavaScript">
function updatePrintFooter() {
	var now = new Date();
	var d = String(now.getDate()).padStart(2, '0');
	var m = String(now.getMonth() + 1).padStart(2, '0');
	var y = now.getFullYear() + 543;
	var hh = String(now.getHours()).padStart(2, '0');
	var mm = String(now.getMinutes()).padStart(2, '0');
	var tEl = document.getElementById('tkk1-print-time');
	var uEl = document.getElementById('tkk1-print-url');
	if (tEl) tEl.textContent = d + '/' + m + '/' + y + ' ' + hh + ':' + mm;
	if (uEl) uEl.textContent = window.location.href;
}
window.addEventListener('beforeprint', updatePrintFooter);
function printPage() {
	updatePrintFooter();
	if (window.print)
		window.print();
	else
		alert("Sorry, your browser doesn't support this feature.");
}
</SCRIPT>
<div align=right class="noprint"><input type="button" name="Button" value="พิมพ์เอกสาร" onclick="javascript:this.style.display='none';printPage();">&nbsp;&nbsp;&nbsp;  </div>
<div class="tkk1-print-footer">
	<div class="tkk1-print-footer__line">พิมพ์เมื่อ <span id="tkk1-print-time"></span></div>
	<div class="tkk1-print-footer__line"><span id="tkk1-print-url"></span></div>
</div>
<BR class="noprint">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['supper'] = $db->select_query("SELECT * FROM ".TB_SUPPER." WHERE id='$_GET[id]' ");
$arr['supper'] = $db->fetch($res['supper']);

$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['supper']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);

$res['approval'] = $db->select_query("SELECT * FROM ".TB_APPROVAL." WHERE id='".$arr['supper']['approval_id']."'  ");
$arr['approval'] = $db->fetch($res['approval']);
$db->closedb ();
if(!$arr['supper']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$FilesupperTopic = DATA_DIR."/suppertext/".trim((string)$arr['supper']['post_date']).".txt";
	$content = is_file($FilesupperTopic) ? (string)@file_get_contents($FilesupperTopic) : "";
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_SUPPER." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	$db->closedb ();

	$detailHtml = (string)thainumDigit($Detail);
	$__hasNestedDiv = false;
	if (stripos($detailHtml, '<div') !== false) {
		$__divDepth = 0;
		if (preg_match_all('~<(/?)div\b~i', $detailHtml, $__dm) === false) {
			$__hasNestedDiv = true;
		} else {
			foreach ($__dm[1] as $__slash) {
				if ($__slash === '') {
					$__divDepth++;
					if ($__divDepth > 1) { $__hasNestedDiv = true; break; }
				} elseif ($__divDepth > 0) {
					$__divDepth--;
				}
			}
		}
	}
	if (class_exists('DOMDocument')) {
		$detailBlocks = array();
		$__prevLibxml = libxml_use_internal_errors(true);
		$__dom = new DOMDocument('1.0', 'UTF-8');
		$__wrapped = '<?xml encoding="utf-8" ?><div id="__mo_split_root__">' . $detailHtml . '</div>';
		$__loaded = @$__dom->loadHTML($__wrapped, LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
		libxml_clear_errors();
		libxml_use_internal_errors($__prevLibxml);
		$__root = $__loaded ? $__dom->getElementById('__mo_split_root__') : null;
		if ($__root) {
			$__blockTags = array('p', 'div', 'table', 'ul', 'ol', 'blockquote', 'hr', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6');
			$__buf = '';
			foreach ($__root->childNodes as $__ch) {
				if ($__ch instanceof DOMElement) {
					$__tag = strtolower($__ch->nodeName);
					if ($__tag === 'br') {
						$detailBlocks[] = $__buf . $__dom->saveHTML($__ch);
						$__buf = '';
						continue;
					}
					if (in_array($__tag, $__blockTags, true)) {
						if (trim($__buf) !== '') $detailBlocks[] = $__buf;
						$__buf = '';
						$detailBlocks[] = $__dom->saveHTML($__ch);
						continue;
					}
				}
				$__buf .= $__dom->saveHTML($__ch);
			}
			if (trim($__buf) !== '') $detailBlocks[] = $__buf;
		}
		if (empty($detailBlocks)) $detailBlocks = array($detailHtml);
	} elseif (stripos($detailHtml, '<table') === false && !$__hasNestedDiv) {
		$__splitPat = (stripos($detailHtml, '<p') !== false) ? '~(</p>|</div>)~i' : '~(</p>|</div>|<br\s*/?>)~i';
		$__splitHtml = preg_replace($__splitPat, "$1\x00", $detailHtml);
		$detailBlocks = is_string($__splitHtml) ? explode("\x00", $__splitHtml) : array($detailHtml);
	} else {
		$detailBlocks = array($detailHtml);
	}
	if (trim($detailHtml) !== '') {
		$__hasNonEmptyBlock = false;
		foreach ($detailBlocks as $__blk) {
			if (trim($__blk) !== '') { $__hasNonEmptyBlock = true; break; }
		}
		if (!$__hasNonEmptyBlock) {
			$detailBlocks = array($detailHtml);
		}
	}
?>
<TABLE class="tkk1-print-shell" align=center bgcolor=#ffffff cellSpacing=0 cellPadding=0 border=0>
	<THEAD class="tkk1-print-head"><TR><TD class="tkk1-print-spacer-top"><div></div></TD></TR></THEAD>
	<TFOOT class="tkk1-print-foot"><TR><TD class="tkk1-print-spacer-bottom"><div></div></TD></TR></TFOOT>
	<TBODY>
	<TR class="tkk1-no-break">
		<TD align=center><B><FONT size=4>บันทึกการนิเทศ ออกตรวจเยี่ยม <?php echo thainumDigit($arr['supper']['school']);?></FONT></B></TD>
	</TR>
	<tr class="tkk1-no-break"> 
		<td align="left"><FONT size=3><B>เรื่อง&nbsp;&nbsp;</B> <?php echo thainumDigit($arr['supper']['topic']);?></FONT></td>
	</tr> 
	<tr class="tkk1-no-break"> 
		<td align="left">
		<?php if($arr['approval']['id']){ ?>
			<FONT size=3><B>อ้างถึง&nbsp;&nbsp;</B> หนังสือ<?php echo thainumDigit($arr['approval']['topic']);?>&nbsp;&nbsp; ตั้งแต่วันที่ <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['approval']['date']))."" );?>  ถึงวันที่ <?php echo thainumDigit("".thai_date_fullmonth(strtotime($arr['approval']['date1']))."" );?></FONT>
		<?php } else {echo "";}?>
		</td>
	</tr> 
<?php foreach ($detailBlocks as $block) { if (trim($block) === '') continue; ?>
	<tr>
		<td align="left" class="mo-memo-body"><?php echo $block;?></td>
	</tr> 
<?php } ?>
	<tr class="tkk1-no-break">
		<td bgcolor="#ffffff" align="center">
			<BR>
<?php 
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['supper']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__sup_actor = function_exists('mo_doc_actor_info')
		? mo_doc_actor_info('web_supper', intval($arr['supper']['id']), 'author', $arr['user'])
		: array('name' => ($arr['user']['category_name'] ?? ''), 'posit' => ($arr['user']['posit'] ?? ''), 'laysen' => ($arr['supper']['laysen'] ?? ''));
	$__sup_laysen = !empty($__sup_actor['laysen']) ? $__sup_actor['laysen'] : ($arr['supper']['laysen'] ?? '');
?>
			<?php if ($__sup_laysen !== '' && is_file('laysen/' . $__sup_laysen)): ?>
			<IMG SRC="laysen/<?= htmlspecialchars($__sup_laysen, ENT_QUOTES, 'UTF-8'); ?>">
			<BR>
			<?php endif; ?>
			(<?= htmlspecialchars((string)($__sup_actor['name'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>)
			<BR>
			<?= htmlspecialchars((string)($__sup_actor['posit'] ?? ''), ENT_QUOTES, 'UTF-8'); ?>
			<BR>
			<?php echo thainumDigit(ThaiTimeConvert($arr['supper']['post_date'],'2','1'));?>
			<BR>
		</td>
	</tr>
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['supperfile'] = $db->select_query("SELECT * FROM ".TB_SUPPERFILE." WHERE supper_id='".$arr['supper']['id']."'  ORDER BY id ASC LIMIT 4");
$photos = array();
while($arr['supperfile'] = $db->fetch($res['supperfile'])) {
	$photos[] = $arr['supperfile']['full_text'];
}
$db->closedb ();
foreach (array_chunk($photos, 2) as $pair) {
?>
	<tr class="tkk1-no-break">
		<td align="center">
			<TABLE width="100%" cellspacing="2" cellpadding="4">
				<TR>
				<?php foreach ($pair as $img) { ?>
					<TD width="50%" align="center"><IMG SRC="data/supper/<?=$img;?>" style="max-width:100%; height:auto; max-height:320px;"></TD>
				<?php } ?>
				<?php if (count($pair) == 1) { ?><TD width="50%"></TD><?php } ?>
				</TR>
			</TABLE>
		</td>
	</tr>
<?php 
}
?>
	</TBODY>
</TABLE>
<?php 
}
?>
