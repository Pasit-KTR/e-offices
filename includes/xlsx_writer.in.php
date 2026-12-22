<?php
/**
 * Minimal, dependency-free OpenXML (.xlsx) writer using PHP ZipArchive.
 * Supports Thai UTF-8, TH Sarabun New 14pt, styled header row, and safe inlineStr cells.
 */

if (!function_exists('mo_xlsx_col_letter')) {
	function mo_xlsx_col_letter(int $index): string
	{
		$letter = '';
		$n = $index + 1;
		while ($n > 0) {
			$rem = ($n - 1) % 26;
			$letter = chr(65 + $rem) . $letter;
			$n = (int)(($n - 1) / 26);
		}
		return $letter;
	}
}

if (!function_exists('mo_xlsx_clean_text')) {
	function mo_xlsx_clean_text($val): string
	{
		$str = html_entity_decode(strip_tags((string)$val), ENT_QUOTES | ENT_HTML5, 'UTF-8');
		$str = (string)preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $str);
		$str = trim($str);
		return htmlspecialchars($str, ENT_XML1 | ENT_QUOTES, 'UTF-8');
	}
}

if (!function_exists('mo_xlsx_build_file')) {
	/**
	 * Build a temporary .xlsx file and return its path.
	 *
	 * @param string   $sheetName
	 * @param string[] $headers
	 * @param array[]  $rows
	 * @param int[]    $colWidths
	 * @param array    $options    Optional settings: title (string), landscape (bool), printBorders (bool)
	 * @return string|false
	 */
	function mo_xlsx_build_file(string $sheetName, array $headers, array $rows, array $colWidths = [], array $options = [])
	{
		if (!class_exists('ZipArchive')) {
			return false;
		}

		$tmpBase = @tempnam(sys_get_temp_dir(), 'moxlsx_');
		if ($tmpBase === false) {
			return false;
		}
		$tmpFile = $tmpBase . '.xlsx';
		@unlink($tmpBase);

		$zip = new ZipArchive();
		if ($zip->open($tmpFile, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
			return false;
		}

		$titleText    = trim((string)($options['title'] ?? ''));
		$hasTitle     = ($titleText !== '');
		$landscape    = !empty($options['landscape']);
		$printBorders = !empty($options['printBorders']);
		$noBorders    = !empty($options['noBorders']);
		$borderRgb    = $printBorders ? 'FF595959' : 'FFD9D9D9';
		$dataBorderId = $noBorders ? '0' : '1';

		// Sanitize sheet name (Excel limit: 31 chars, no \ / ? * [ ] :)
		$cleanSheet = (string)preg_replace('/[\\\\\/\?\*\[\]:]/u', '', $sheetName);
		$cleanSheet = mb_substr(trim($cleanSheet) !== '' ? trim($cleanSheet) : 'Sheet1', 0, 31, 'UTF-8');
		$sheetXmlName = htmlspecialchars($cleanSheet, ENT_XML1 | ENT_QUOTES, 'UTF-8');

		$contentTypes = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
			. '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
			. '<Default Extension="xml" ContentType="application/xml"/>'
			. '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
			. '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
			. '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
			. '</Types>';

		$rels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
			. '</Relationships>';

		$definedNamesXml = '';
		if ($landscape) {
			$sheetFormulaName = str_replace("'", "''", $cleanSheet);
			$sheetFormulaXml  = htmlspecialchars($sheetFormulaName, ENT_XML1 | ENT_QUOTES, 'UTF-8');
			$printTitleRange  = $hasTitle ? '$1:$2' : '$1:$1';
			$definedNamesXml  = '<definedNames><definedName name="_xlnm.Print_Titles" localSheetId="0">\'' . $sheetFormulaXml . '\'!' . $printTitleRange . '</definedName></definedNames>';
		}

		$workbook = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
			. '<sheets><sheet name="' . $sheetXmlName . '" sheetId="1" r:id="rId1"/></sheets>'
			. $definedNamesXml
			. '</workbook>';

		$workbookRels = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
			. '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
			. '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
			. '</Relationships>';

		$styles = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. '<fonts count="3">'
			.   '<font><sz val="14"/><color rgb="FF000000"/><name val="TH Sarabun New"/></font>'
			.   '<font><b/><sz val="14"/><color rgb="FFFFFFFF"/><name val="TH Sarabun New"/></font>'
			.   '<font><b/><sz val="16"/><color rgb="FF000000"/><name val="TH Sarabun New"/></font>'
			. '</fonts>'
			. '<fills count="3">'
			.   '<fill><patternFill patternType="none"/></fill>'
			.   '<fill><patternFill patternType="gray125"/></fill>'
			.   '<fill><patternFill patternType="solid"><fgColor rgb="FF1F6E43"/></patternFill></fill>'
			. '</fills>'
			. '<borders count="2">'
			.   '<border><left/><right/><top/><bottom/><diagonal/></border>'
			.   '<border>'
			.     '<left style="thin"><color rgb="' . $borderRgb . '"/></left>'
			.     '<right style="thin"><color rgb="' . $borderRgb . '"/></right>'
			.     '<top style="thin"><color rgb="' . $borderRgb . '"/></top>'
			.     '<bottom style="thin"><color rgb="' . $borderRgb . '"/></bottom>'
			.     '<diagonal/>'
			.   '</border>'
			. '</borders>'
			. '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
			. '<cellXfs count="4">'
			.   '<xf numFmtId="0" fontId="0" fillId="0" borderId="' . $dataBorderId . '" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment vertical="top" wrapText="1"/></xf>'
			.   '<xf numFmtId="0" fontId="1" fillId="2" borderId="' . $dataBorderId . '" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
			.   '<xf numFmtId="0" fontId="0" fillId="0" borderId="' . $dataBorderId . '" xfId="0" applyFont="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="top" wrapText="1"/></xf>'
			.   '<xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>'
			. '</cellXfs>'
			. '</styleSheet>';

		// Column widths XML
		$colCount = count($headers);
		$colsXml = '';
		if ($colCount > 0) {
			$colsXml = '<cols>';
			for ($ci = 0; $ci < $colCount; $ci++) {
				$w = isset($colWidths[$ci]) && (int)$colWidths[$ci] > 0 ? (int)$colWidths[$ci] : 20;
				$cNum = $ci + 1;
				$colsXml .= '<col min="' . $cNum . '" max="' . $cNum . '" width="' . $w . '" customWidth="1"/>';
			}
			$colsXml .= '</cols>';
		}

		// Center-aligned header names
		$centerHeaders = array_merge(
			['ลำดับ', 'เลขรับ', 'เลขส่ง', 'วัน-เดือน-ปี', 'วันที่ส่ง', 'เลขที่คำสั่ง', 'คำสั่งที่', 'ทั้งนี้ตั้งแต่วันที่', 'สั่ง ณ วันที่', 'ปี'],
			array_map('strval', range(1, 31))
		);
		$isCenterCol = [];
		foreach ($headers as $ci => $h) {
			$isCenterCol[$ci] = in_array(trim((string)$h), $centerHeaders, true);
		}

		$sheetData = '<sheetData>';
		$rowNum = 0;
		$mergeCellsXml = '';

		if ($hasTitle) {
			$rowNum = 1;
			$titleXml = mo_xlsx_clean_text($titleText);
			$sheetData .= '<row r="1" ht="30" customHeight="1">'
				. '<c r="A1" s="3" t="inlineStr"><is><t xml:space="preserve">' . $titleXml . '</t></is></c>'
				. '</row>';
			if ($colCount > 1) {
				$lastCol = mo_xlsx_col_letter($colCount - 1);
				$mergeCellsXml = '<mergeCells count="1"><mergeCell ref="A1:' . $lastCol . '1"/></mergeCells>';
			}
		}

		// Header row
		$rowNum++;
		$sheetData .= '<row r="' . $rowNum . '" ht="26" customHeight="1">';
		foreach (array_values($headers) as $ci => $h) {
			$ref = mo_xlsx_col_letter($ci) . $rowNum;
			$val = mo_xlsx_clean_text($h);
			$sheetData .= '<c r="' . $ref . '" s="1" t="inlineStr"><is><t>' . $val . '</t></is></c>';
		}
		$sheetData .= '</row>';

		// Data rows
		foreach ($rows as $r) {
			$rowNum++;
			$sheetData .= '<row r="' . $rowNum . '">';
			foreach (array_values($r) as $ci => $cell) {
				$ref = mo_xlsx_col_letter($ci) . $rowNum;
				if (is_int($cell)) {
					$sheetData .= '<c r="' . $ref . '" s="2" t="n"><v>' . $cell . '</v></c>';
				} else {
					$styleId = !empty($isCenterCol[$ci]) ? '2' : '0';
					$val = mo_xlsx_clean_text($cell);
					$sheetData .= '<c r="' . $ref . '" s="' . $styleId . '" t="inlineStr"><is><t xml:space="preserve">' . $val . '</t></is></c>';
				}
			}
			$sheetData .= '</row>';
		}
		$sheetData .= '</sheetData>';

		$freezeSplit   = $hasTitle ? '2' : '1';
		$freezeTopLeft = $hasTitle ? 'A3' : 'A2';

		$sheetPrXml       = $landscape ? '<sheetPr><pageSetUpPr fitToPage="1"/></sheetPr>' : '';
		$sheetViewsXml    = '<sheetViews><sheetView workbookViewId="0"><pane ySplit="' . $freezeSplit . '" topLeftCell="' . $freezeTopLeft . '" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>';
		$sheetFormatPrXml = $landscape ? '<sheetFormatPr defaultRowHeight="24"/>' : '';
		$printOptionsXml  = $landscape ? '<printOptions horizontalCentered="1"/>' : '';
		$pageMarginsXml   = $landscape ? '<pageMargins left="0.35" right="0.35" top="0.5" bottom="0.5" header="0.3" footer="0.3"/>' : '';
		$pageSetupXml     = $landscape ? '<pageSetup paperSize="9" orientation="landscape" fitToWidth="1" fitToHeight="0"/>' : '';

		// Strict ECMA-376 worksheet element order:
		// sheetPr -> sheetViews -> sheetFormatPr -> cols -> sheetData -> mergeCells -> printOptions -> pageMargins -> pageSetup
		$sheetXml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
			. '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
			. $sheetPrXml
			. $sheetViewsXml
			. $sheetFormatPrXml
			. $colsXml
			. $sheetData
			. $mergeCellsXml
			. $printOptionsXml
			. $pageMarginsXml
			. $pageSetupXml
			. '</worksheet>';

		$zip->addFromString('[Content_Types].xml', $contentTypes);
		$zip->addFromString('_rels/.rels', $rels);
		$zip->addFromString('xl/workbook.xml', $workbook);
		$zip->addFromString('xl/_rels/workbook.xml.rels', $workbookRels);
		$zip->addFromString('xl/styles.xml', $styles);
		$zip->addFromString('xl/worksheets/sheet1.xml', $sheetXml);
		$zip->close();

		return $tmpFile;
	}
}

if (!function_exists('mo_xlsx_download')) {
	/**
	 * Build an .xlsx file and stream it directly as a browser download.
	 *
	 * @param string   $filename
	 * @param string   $sheetName
	 * @param string[] $headers
	 * @param array[]  $rows
	 * @param int[]    $colWidths
	 * @param array    $options
	 */
	function mo_xlsx_download(string $filename, string $sheetName, array $headers, array $rows, array $colWidths = [], array $options = []): void
	{
		$tmpFile = mo_xlsx_build_file($sheetName, $headers, $rows, $colWidths, $options);
		if ($tmpFile === false || !is_file($tmpFile)) {
			http_response_code(500);
			header('Content-Type: text/plain; charset=utf-8');
			echo 'ไม่สามารถสร้างไฟล์ Excel ได้ (กรุณาตรวจสอบ PHP ZipArchive extension)';
			exit();
		}

		while (ob_get_level() > 0) {
			@ob_end_clean();
		}

		$size = (int)@filesize($tmpFile);
		header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
		header('Content-Disposition: attachment; filename="register.xlsx"; filename*=UTF-8\'\'' . rawurlencode($filename));
		header('Content-Transfer-Encoding: binary');
		header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
		header('Pragma: public');
		if ($size > 0) {
			header('Content-Length: ' . $size);
		}

		@readfile($tmpFile);
		@unlink($tmpFile);
		exit();
	}
}
