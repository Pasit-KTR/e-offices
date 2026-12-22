<?php 
mo_require_any_login();
$__tkk1_font_cfg = function_exists('mo_fonts_load_config') ? mo_fonts_load_config() : array();
$__tkk1_memo_font = trim((string)($__tkk1_font_cfg['default_font'] ?? ''));
$__tkk1_memo_font = str_replace(array("'", '"', ';', '<', '>'), '', $__tkk1_memo_font);
$__tkk1_font_stack = ($__tkk1_memo_font !== '' ? "'{$__tkk1_memo_font}', " : "") . "'TH Sarabun New', 'TH SarabunPSK', 'Sarabun', sans-serif";
$__pm = function_exists('mo_print_margins') ? mo_print_margins() : array('top'=>2.0,'bottom'=>2.0,'left'=>3.0,'right'=>2.0,'top_css'=>'2cm','right_css'=>'2cm','bottom_css'=>'2cm','left_css'=>'3cm','footer_bottom_css'=>'0.5cm','top_right_pb_css'=>'0.4cm');
?>
<link href="style_web.css" rel="stylesheet" type="text/css" />
<style type="text/css">
.tkk1-print-footer, .tkk1-print-head, .tkk1-print-foot { display: none; }
.tkk1-print-shell { width: 21cm; max-width: 100%; margin: 0 auto 24px; background: #ffffff; table-layout: fixed; box-shadow: 0 2px 12px rgba(0, 0, 0, 0.08); font-family: <?=$__tkk1_font_stack;?> !important; }
.tkk1-print-shell > tbody > tr > td { padding-left: <?=$__pm['left_css'];?>; padding-right: <?=$__pm['right_css'];?>; word-break: normal; overflow-wrap: break-word; line-break: strict; }
.tkk1-head-wrap {
	position: relative;
	min-height: 1.5cm;
	display: flex;
	align-items: flex-end;
	justify-content: center;
	text-align: center;
}
.tkk1-head-wrap .tkk1-head-left {
	position: absolute;
	left: 0;
	bottom: 0;
	display: flex;
	align-items: flex-end;
}
.tkk1-head-wrap .tkk1-crut-img {
	max-width: none !important;
	width: auto !important;
	height: 1.5cm !important;
	display: block !important;
}
.tkk1-head-wrap .tkk1-priority-spacer {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 16pt !important;
	white-space: pre;
}
.tkk1-head-wrap .tkk1-priority-stamp {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 32pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #cc0000 !important;
	line-height: 0.95;
	white-space: nowrap;
	-webkit-print-color-adjust: exact;
	print-color-adjust: exact;
}
.tkk1-head-wrap .tkk1-head-title,
.tkk1-head-wrap .tkk1-head-title font {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 29pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
	line-height: 1.05;
}
.tkk1-print-shell .tkk1-label-lg {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 20pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
}
.tkk1-print-shell .tkk1-label,
.tkk1-print-shell .tkk1-ref-label {
	font-family: <?=$__tkk1_font_stack;?> !important;
	font-size: 16pt !important;
	font-weight: 700 !important;
	font-synthesis: weight;
	color: #000000;
}
.tkk1-print-shell > tbody > tr.tkk1-head-row > td {
	padding-top: <?=$__pm['top_css'];?>;
	padding-bottom: 2mm !important;
}
.tkk1-print-shell > tbody > tr.tkk1-meta-row > td {
	padding-top: 0 !important;
	padding-bottom: 1mm !important;
	font-size: 16pt !important;
	line-height: 1.15 !important;
}
.tkk1-print-shell .mo-memo-body {
	padding-top: 0 !important;
	padding-bottom: 0 !important;
	font-size: 16pt !important;
	line-height: 1.15 !important;
}
.tkk1-print-shell .mo-memo-body p {
	margin-top: 0 !important;
	margin-bottom: 0 !important;
	line-height: 1.15 !important;
}
.tkk1-print-shell .mo-memo-body p:not([style*="text-align"]):not(.mo-justify-normal),
.tkk1-print-shell .mo-memo-body .mo-thai-dist {
	text-align: justify;
	text-justify: inter-character;
	text-align-last: left;
}
.tkk1-print-shell .mo-memo-body .mo-justify-normal {
	text-align: justify;
	text-justify: inter-word;
	text-align-last: left;
}
.tkk1-print-shell .mo-memo-body table {
	border-collapse: collapse;
	max-width: 100% !important;
	margin: 6px 0;
	font-family: inherit;
	font-size: inherit;
	line-height: 1.15;
	color: #000000;
}
.tkk1-print-shell .mo-memo-body table[border]:not([border="0"]) th,
.tkk1-print-shell .mo-memo-body table[border]:not([border="0"]) td {
	border: 1px solid #000000;
}
.tkk1-print-shell .mo-memo-body th,
.tkk1-print-shell .mo-memo-body td {
	padding: 3px 6px;
	vertical-align: top;
	word-break: normal;
	overflow-wrap: break-word;
}
.tkk1-print-shell .mo-memo-body th p,
.tkk1-print-shell .mo-memo-body td p,
.tkk1-print-shell .mo-memo-body th p:not([style*="text-align"]):not(.mo-thai-dist),
.tkk1-print-shell .mo-memo-body td p:not([style*="text-align"]):not(.mo-thai-dist) {
	margin: 0 !important;
	line-height: 1.15 !important;
	text-align: inherit;
	text-justify: auto;
}
.tkk1-print-shell .mo-memo-body thead { display: table-header-group; }
.tkk1-print-shell .mo-memo-body tr { page-break-inside: avoid; break-inside: avoid; }
.tkk1-print-shell .mo-memo-body.tkk1-center {
	text-align: center !important;
}
.tkk1-print-shell .mo-tkk1-refs {
	margin: 0 !important;
	font-size: inherit !important;
	line-height: inherit !important;
}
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
		max-width: none !important;
		height: auto !important;
		border-collapse: collapse;
		box-shadow: none !important;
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
	.tkk1-print-shell > tbody > tr.tkk1-head-row > td {
		padding-top: 0 !important;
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
<div align=right class="noprint"><input type="button" name="Button" value="  พิมพ์เอกสาร " onclick="javascript:this.style.display='none';printPage();">&nbsp;&nbsp;&nbsp;  </div>
<div class="tkk1-print-footer">
	<div class="tkk1-print-footer__line">พิมพ์เมื่อ <span id="tkk1-print-time"></span></div>
	<div class="tkk1-print-footer__line"><span id="tkk1-print-url"></span></div>
</div>
<BR class="noprint">
<?php 
$_GET['id'] = intval($_GET['id']);
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1'] = $db->select_query("SELECT * FROM ".TB_TKK1." WHERE id='$_GET[id]' ");
$arr['tkk1'] = $db->fetch($res['tkk1']);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['cat']."'  ");
$arr['user'] = $db->fetch($res['user']);
$db->closedb ();
if(!$arr['tkk1']['id']){
	echo "<BR><BR><BR><BR><CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\" ><BR><BR><B>ไม่มีเรื่อง</B></CENTER><BR><BR><BR><BR>";
}else{
	$Filetkk1Topic = DATA_DIR."/tkk1text/".trim((string)$arr['tkk1']['post_date']).".txt";
	$content = is_file($Filetkk1Topic) ? (string)@file_get_contents($Filetkk1Topic) : "";
	$Detail = stripslashes(FixQuotes($content));
	if (function_exists('mo_sec_sanitize_html')) $Detail = mo_sec_sanitize_html($Detail);
	if (function_exists('mo_tkk1_format_is_enabled_for_year') && mo_tkk1_format_is_enabled_for_year()) {
		$Detail = mo_tkk1_format_legacy_html($Detail);
	}
	//ทำการเพิ่มจำนวนคนเข้าชม
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_TKK1." SET pageview = pageview+1 WHERE id = '".$_GET['id']."' ";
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
			$__collectBlocks = function (DOMNode $container) use (&$__collectBlocks, $__dom, $__blockTags, &$detailBlocks) {
				$__buf = '';
				foreach ($container->childNodes as $__ch) {
					if ($__ch instanceof DOMElement) {
						$__tag = strtolower($__ch->nodeName);
						if ($__tag === 'br') {
							$detailBlocks[] = $__buf . $__dom->saveHTML($__ch);
							$__buf = '';
							continue;
						}
						if (in_array($__tag, $__blockTags, true)) {
							if (trim($__buf) !== '') {
								$detailBlocks[] = $__buf;
							}
							$__buf = '';
							if ($__tag === 'div' && $__ch->getElementsByTagName('table')->length > 0) {
								$__st = (string)$__ch->getAttribute('style');
								if (!preg_match('/\b(border|background)\b/i', $__st)) {
									$__collectBlocks($__ch);
									continue;
								}
							}
							$detailBlocks[] = $__dom->saveHTML($__ch);
							continue;
						}
					}
					$__buf .= $__dom->saveHTML($__ch);
				}
				if (trim($__buf) !== '') {
					$detailBlocks[] = $__buf;
				}
			};
			$__collectBlocks($__root);
		}
		if (empty($detailBlocks)) {
			$detailBlocks = array($detailHtml);
		}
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
	<THEAD class="tkk1-print-head"><TR><TD colspan="2" class="tkk1-print-spacer-top"><div></div></TD></TR></THEAD>
	<TFOOT class="tkk1-print-foot"><TR><TD colspan="2" class="tkk1-print-spacer-bottom"><div></div></TD></TR></TFOOT>
	<TBODY>
<?php
$__tkk1_pr_map = array(2 => 'ด่วน', 3 => 'ด่วนมาก', 4 => 'ด่วนที่สุด');
$__tkk1_pr_text = $__tkk1_pr_map[intval($arr['tkk1']['praphet'] ?? 0)] ?? '';
?>
	<TR class="tkk1-head-row tkk1-no-break">
		<TD colspan="2">
			<div class="tkk1-head-wrap">
				<div class="tkk1-head-left">
					<img src="images/crut.png" alt="ตราครุฑ" class="tkk1-crut-img">
					<?php if ($__tkk1_pr_text !== ''): ?>
					<span class="tkk1-priority-spacer">&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;</span><span class="tkk1-priority-stamp"><?= $__tkk1_pr_text ?></span>
					<?php endif; ?>
				</div>
				<span class="tkk1-head-title"><FONT COLOR="#000000" size="5">บันทึกข้อความ</FONT></span>
			</div>
		</TD>
	</tr>
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body"><span class="tkk1-label-lg">ส่วนราชการ</span>&nbsp;&nbsp;<?=WEB_TITLE;?>&nbsp;&nbsp;<?=$arr['tkk1']['kom'];?></td>
	</tr>
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body">
			<div style="display:flex; width:100%; align-items:baseline;">
				<div style="width:50%;"><span class="tkk1-label-lg">ที่</span>&nbsp;&nbsp;<?php echo thainumDigit(defined('WEB_ADDRESS') ? (string)WEB_ADDRESS : '');?></div>
				<div style="width:50%;"><?php $__tkk1_date_str = ltrim(thainumDigit(ThaiTimeConvert($arr['tkk1']['post_date'],'2',''))); $__tkk1_date_rep = preg_replace('/^\s*วันที่/u', '<span class="tkk1-label-lg">วันที่</span>', $__tkk1_date_str); echo is_string($__tkk1_date_rep) ? $__tkk1_date_rep : $__tkk1_date_str; ?></div>
			</div>
		</td>
	</tr> 
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body"><span class="tkk1-label-lg">เรื่อง</span>&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk1']['topic']);?></td>
	</tr> 
	<tr class="tkk1-no-break tkk1-meta-row"> 
		<td colspan="2" align="left" class="mo-memo-body"><span class="tkk1-label">เรียน</span>&nbsp;&nbsp;<?php echo thainumDigit($arr['tkk1']['num']);?></td>
	</tr> 
<?php
$__tkk1_refs_html = function_exists('mo_tkk1_refs_render') ? mo_tkk1_refs_render($arr['tkk1']['id'], true) : '';
if ($__tkk1_refs_html !== '') {
?>
	<tr class="tkk1-no-break tkk1-meta-row">
		<td colspan="2" align="left" class="mo-memo-body"><?php echo $__tkk1_refs_html; ?></td>
	</tr>
<?php } ?>
<?php foreach ($detailBlocks as $block) { if (trim($block) === '') continue; ?>
	<tr> 
		<td colspan="2" align="left" class="mo-memo-body"><?php echo $block;?></td>
	</tr> 
<?php } ?>
	<tr class="tkk1-no-break">
		<td width="100%" colspan="2" align="left" class="mo-memo-body">
			<BR>
			เอกสารแนบ : 
<?php 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['tkk1file'] = $db->select_query("SELECT * FROM ".TB_TKK1FILE." WHERE tkk1_id='".$arr['tkk1']['id']."'  ORDER BY id ASC");
while($arr['tkk1file'] = $db->fetch($res['tkk1file'])) {
	$str = $arr['tkk1file']['name'];
	$cutstr = substr($str,0,100);
	echo "<A HREF=\"".DATA_DIR."/tkk1/".$arr['tkk1file']['full_text']."\" target=\"_blank\" ><font color=blue>".$cutstr." , </font></A>";
	$count++;
	$i++;
	if (($count%1) == 0) { echo ""; $count=0; }
}
?> 			
		
</td>
	</tr>
	<tr class="tkk1-no-break">
		<td width="100%" bgcolor="#ffffff" colspan="2" align="center" class="mo-memo-body tkk1-center">
<?php 
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['tkk1']['posted']."'  ");
	$arr['user'] = $db->fetch($res['user']);
	$__tkk1_author = mo_tkk1_author_info($arr['tkk1'], $arr['user']);
?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_author['laysen'], ENT_QUOTES, 'UTF-8');?>">
			<BR>
			(<?=$__tkk1_author['name'];?>)
			<BR>
			<?=$__tkk1_author['posit'];?>
<?php if($__tkk1_author['work']=='3'){ ?>
			<?=$__tkk1_author['school'];?>
<?php } ?>
			<BR><BR>
		</td>
	</tr>
<?php 
if($arr['tkk1']['enable_comment']){
	//Check Comment
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$res['comment'] = $db->select_query("SELECT * FROM ".TB_TKK1_COMMENT." WHERE tkk1_id='".$arr['tkk1']['id']."'".mo_tkk1_cmt_visible()." ORDER BY id ");
	$count=0;
	$__prev_cmt_sig = null;
	$__prev_cmt_ts  = 0;
	$__seen_exec_cmts = array();
	while($arr['comment'] = $db->fetch($res['comment'])){
		$__cur_cmt_sig = implode('|', array(
			trim((string)($arr['comment']['laysen1'] ?? '')),
			trim((string)($arr['comment']['detail'] ?? '')),
			trim((string)($arr['comment']['comment'] ?? '')),
			trim((string)($arr['comment']['comment3'] ?? '')),
		));
		$__cur_cmt_ts = intval($arr['comment']['post_date'] ?? 0);
		$__has_c3 = (trim((string)($arr['comment']['comment3'] ?? '')) !== '');
		if ($__has_c3) {
			if (isset($__seen_exec_cmts[$__cur_cmt_sig])) {
				continue;
			}
			$__seen_exec_cmts[$__cur_cmt_sig] = true;
		} elseif ($__prev_cmt_sig !== null && $__cur_cmt_sig === $__prev_cmt_sig && abs($__cur_cmt_ts - $__prev_cmt_ts) <= 30) {
			continue;
		}
		$__prev_cmt_sig = $__cur_cmt_sig;
		$__prev_cmt_ts  = $__cur_cmt_ts;
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$arr['comment']['laysen1']."'  ");
		$arr['user'] = $db->fetch($res['user']);
		$__tkk1_signer = mo_tkk1_signer_info($arr['comment'], $arr['user']);
		$__cmt_work = (string)($arr['comment']['work'] ?? '');
		if ($__cmt_work === '' && trim((string)($arr['comment']['comment3'] ?? '')) !== '') {
			$__cmt_work = ((string)($arr['user']['work'] ?? '') === '2') ? '4' : '2';
		}
?>
	<TR class="tkk1-no-break">
		<TD colspan="2" align="center" class="mo-memo-body tkk1-center">
			<?php if($arr['comment']['detail']){ ?>
				<?php echo thainumDigit($arr['comment']['detail']);?><br>
			<?php }?>
			<?php if($arr['comment']['comment']){ ?>
				<?php echo thainumDigit($arr['comment']['comment']);?><br>
			<?php }?>
			<?php if($arr['comment']['comment3']){ ?>
				<?php echo thainumDigit($arr['comment']['comment3']);?><br>
			<?php }?>
			<IMG SRC="laysen/<?=htmlspecialchars($__tkk1_signer['laysen'], ENT_QUOTES, 'UTF-8');?>"><br>
			(<?=($__tkk1_signer['name']);?>)<BR>
			<?php if($__cmt_work==''){ ?>
				<?=($__tkk1_signer['posit']);?><BR>
			<?php }?>
			<?php if($__cmt_work=='3'){ ?>
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if($__cmt_work=='1'){ ?>
				<?=WEB_D_DIRECTOR;?> <?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if(($__cmt_work=='2')AND($__tkk1_signer['working']!='12')){ ?>
				<?=($__tkk1_signer['posit']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if(($__cmt_work=='2')AND($__tkk1_signer['working']=='12')){ ?>
				<?=($__tkk1_signer['posit']);?><?=($__tkk1_signer['school']);?> <?=WEB_R_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if($__cmt_work=='4'){ ?>
				<?=($__tkk1_signer['posit']);?><?=WEB_TITLE;?><BR>
			<?php }?>
			<?php if($__cmt_work=='5'){ ?>
				<?=($__tkk1_signer['posit']);?><BR><?=WEB_P_DIRECTOR;?><?=WEB_TITLE;?><BR>
			<?php }?>
			<font color=blue><?php echo thainumDigit("".ThaiTimeConvert($arr['comment']['post_date'],'','')." " );?></font>
		</TD>
	</TR>
<?php 
		$count++;
	}
	$db->closedb ();
}
?>
	</TBODY>
</TABLE>
<?php
}
?>
