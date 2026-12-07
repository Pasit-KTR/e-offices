<?php
if (preg_match("/ui\.php/i", $_SERVER['PHP_SELF'] ?? '')) {
	Header("Location: ../index.php");
	die();
}

/**
 * Shared Bootstrap 5 UI Components for MyOffice
 * ลดโค้ด HTML ซ้ำซ้อนในโมดูลต่างๆ และทำให้หน้าตาเป็นมาตรฐานเดียวกันทั้งระบบ
 */

if (!function_exists('mo_e')) {
	function mo_e($str) {
		return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
	}
}

/**
 * แถบหัวข้อหน้า (Page Header) พร้อมปุ่มจัดการด้านขวา
 * $actions = [ ['label' => 'เพิ่มรายการ', 'href' => '...', 'class' => 'btn-primary'], ... ]
 */
function mo_ui_page_header($title, $subtitle = '', $actions = array()) {
	echo '<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3 pb-2 border-bottom">';
	echo '<div>';
	echo '<h2 class="h4 fw-bold text-primary mb-0">' . mo_e($title) . '</h2>';
	if ($subtitle !== '') {
		echo '<p class="text-muted small mb-0 mt-1">' . mo_e($subtitle) . '</p>';
	}
	echo '</div>';
	if (!empty($actions)) {
		echo '<div class="d-flex flex-wrap gap-2">';
		foreach ($actions as $act) {
			$cls = isset($act['class']) ? $act['class'] : 'btn-outline-secondary';
			$href = isset($act['href']) ? $act['href'] : '#';
			$label = isset($act['label']) ? $act['label'] : '';
			$target = !empty($act['target']) ? ' target="' . mo_e($act['target']) . '" rel="noopener"' : '';
			echo '<a href="' . mo_e($href) . '" class="btn btn-sm ' . mo_e($cls) . '"' . $target . '>' . mo_e($label) . '</a>';
		}
		echo '</div>';
	}
	echo '</div>';
}

/**
 * กล่องแจ้งเตือน Bootstrap 5 (success, danger, warning, info)
 */
function mo_ui_alert($message, $type = 'info', $dismissible = true) {
	if ((string)$message === '') return;
	$allowed = array('success', 'danger', 'warning', 'info', 'primary', 'secondary');
	if (!in_array($type, $allowed, true)) $type = 'info';
	$cls = 'alert alert-' . $type . ($dismissible ? ' alert-dismissible fade show' : '') . ' py-2 px-3 mb-3';
	echo '<div class="' . $cls . '" role="alert">';
	echo '<div class="fw-semibold">' . mo_e($message) . '</div>';
	if ($dismissible) {
		echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="ปิด"></button>';
	}
	echo '</div>';
}

/**
 * เปิด/ปิด Bootstrap 5 Card
 */
function mo_ui_card_start($title = '', $subtitle = '', $header_right = '', $extra_class = 'mb-3') {
	echo '<div class="card shadow-sm border ' . mo_e($extra_class) . '">';
	if ($title !== '' || $header_right !== '') {
		echo '<div class="card-header bg-white d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">';
		echo '<div>';
		if ($title !== '') echo '<h3 class="h6 fw-bold mb-0 text-dark">' . mo_e($title) . '</h3>';
		if ($subtitle !== '') echo '<div class="text-muted small">' . mo_e($subtitle) . '</div>';
		echo '</div>';
		if ($header_right !== '') echo '<div>' . $header_right . '</div>';
		echo '</div>';
	}
	echo '<div class="card-body p-3">';
}

function mo_ui_card_end() {
	echo '</div></div>';
}

/**
 * เปิด/ปิดตาราง Bootstrap 5 Responsive
 * $headers = [ 'คอลัมน์ 1', ['label' => 'จัดการ', 'class' => 'text-center'] ]
 */
function mo_ui_table_start($headers = array(), $table_class = 'table table-hover table-bordered align-middle mb-0 small') {
	echo '<div class="table-responsive">';
	echo '<table class="' . mo_e($table_class) . '">';
	if (!empty($headers)) {
		echo '<thead><tr>';
		foreach ($headers as $h) {
			if (is_array($h)) {
				$lbl = isset($h['label']) ? $h['label'] : '';
				$cls = isset($h['class']) ? ' class="' . mo_e($h['class']) . '"' : '';
				echo '<th' . $cls . '>' . mo_e($lbl) . '</th>';
			} else {
				echo '<th>' . mo_e($h) . '</th>';
			}
		}
		echo '</tr></thead>';
	}
	echo '<tbody>';
}

function mo_ui_table_end() {
	echo '</tbody></table></div>';
}

/**
 * ป้ายสถานะ (Badge Pill)
 */
function mo_ui_badge($text, $variant = 'primary') {
	$map = array(
		'primary'   => 'text-bg-primary',
		'success'   => 'text-bg-success',
		'warning'   => 'text-bg-warning text-dark',
		'danger'    => 'text-bg-danger',
		'info'      => 'text-bg-info text-dark',
		'secondary' => 'text-bg-secondary',
		'light'     => 'text-bg-light border text-dark',
	);
	$cls = isset($map[$variant]) ? $map[$variant] : 'text-bg-primary';
	return '<span class="badge rounded-pill ' . $cls . '">' . mo_e($text) . '</span>';
}

/**
 * แถบแบ่งหน้า Bootstrap 5 Pagination
 */
function mo_ui_pagination($current_page, $total_pages, $base_url) {
	$current_page = max(1, intval($current_page));
	$total_pages = max(1, intval($total_pages));
	if ($total_pages <= 1) return;

	$sep = (strpos($base_url, '?') === false) ? '?' : '&';
	$start = max(1, $current_page - 2);
	$end = min($total_pages, $current_page + 2);

	echo '<nav aria-label="แบ่งหน้า" class="mt-3"><ul class="pagination pagination-sm justify-content-center flex-wrap mb-0">';
	$prev_dis = ($current_page <= 1) ? ' disabled' : '';
	echo '<li class="page-item' . $prev_dis . '"><a class="page-link" href="' . mo_e($base_url . $sep . 'page=' . max(1, $current_page - 1)) . '">&laquo; ก่อนหน้า</a></li>';

	if ($start > 1) {
		echo '<li class="page-item"><a class="page-link" href="' . mo_e($base_url . $sep . 'page=1') . '">1</a></li>';
		if ($start > 2) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
	}
	for ($p = $start; $p <= $end; $p++) {
		$act = ($p === $current_page) ? ' active' : '';
		echo '<li class="page-item' . $act . '"><a class="page-link" href="' . mo_e($base_url . $sep . 'page=' . $p) . '">' . $p . '</a></li>';
	}
	if ($end < $total_pages) {
		if ($end < $total_pages - 1) echo '<li class="page-item disabled"><span class="page-link">&hellip;</span></li>';
		echo '<li class="page-item"><a class="page-link" href="' . mo_e($base_url . $sep . 'page=' . $total_pages) . '">' . $total_pages . '</a></li>';
	}

	$next_dis = ($current_page >= $total_pages) ? ' disabled' : '';
	echo '<li class="page-item' . $next_dis . '"><a class="page-link" href="' . mo_e($base_url . $sep . 'page=' . min($total_pages, $current_page + 1)) . '">ถัดไป &raquo;</a></li>';
	echo '</ul></nav>';
}

/**
 * กล่องแสดงเมื่อไม่มีข้อมูล
 */
function mo_ui_empty($message = 'ไม่พบข้อมูลที่ต้องการ') {
	echo '<div class="text-center text-muted py-4 px-3 bg-light rounded border border-dashed">';
	echo '<div class="fw-semibold">' . mo_e($message) . '</div>';
	echo '</div>';
}

/**
 * การ์ดแสดงผลลัพธ์หลังบันทึก/ส่งข้อมูล (Bootstrap 5)
 */
function mo_ui_result_card($title, $redirect_url = '', $type = 'success', $delay_sec = 1, $subtitle = '') {
	$is_err = ($type === 'danger' || $type === 'error');
	$sub = $subtitle !== '' ? $subtitle : ($redirect_url !== '' ? 'กำลังนำท่านไปยังหน้าถัดไปโดยอัตโนมัติ...' : '');
	echo '<div class="mo-result-wrap"><div class="mo-result-card' . ($is_err ? ' mo-result-card--danger' : '') . '">';
	echo '<div class="mo-result-card__icon" aria-hidden="true">';
	if ($is_err) {
		echo '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><path d="M12 8v5M12 16h.01"/></svg>';
	} else {
		echo '<svg width="34" height="34" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"><path d="M20 6L9 17l-5-5"/></svg>';
	}
	echo '</div>';
	echo '<h2 class="mo-result-card__title">' . mo_e($title) . '</h2>';
	if ($sub !== '') echo '<p class="mo-result-card__sub">' . mo_e($sub) . '</p>';
	if ($redirect_url !== '') {
		echo '<div class="mo-result-card__bar"><span></span></div>';
		echo '<div class="d-grid"><a class="btn btn-primary fw-semibold" href="' . mo_e($redirect_url) . '">ดำเนินการต่อทันที</a></div>';
		echo '<meta http-equiv="refresh" content="' . max(0, intval($delay_sec)) . ';url=' . mo_e($redirect_url) . '">';
	}
	echo '</div></div>';
}

/**
 * Bootstrap Icons (Official 16x16 SVG paths, self-hosted inline — zero CDN dependency)
 */
function mo_bi($name, $size = 20, $class = '') {
	static $paths = array(
		'box-arrow-right' => '<path fill-rule="evenodd" d="M10 12.5a.5.5 0 0 1-.5.5h-8a.5.5 0 0 1-.5-.5v-9a.5.5 0 0 1 .5-.5h8a.5.5 0 0 1 .5.5v2a.5.5 0 0 0 1 0v-2A1.5 1.5 0 0 0 9.5 2h-8A1.5 1.5 0 0 0 0 3.5v9A1.5 1.5 0 0 0 1.5 14h8a1.5 1.5 0 0 0 1.5-1.5v-2a.5.5 0 0 0-1 0z"/><path fill-rule="evenodd" d="M15.854 8.354a.5.5 0 0 0 0-.708l-3-3a.5.5 0 0 0-.708.708L14.293 7.5H5.5a.5.5 0 0 0 0 1h8.793l-2.147 2.146a.5.5 0 0 0 .708.708z"/>',
		'newspaper'       => '<path d="M0 2.5A1.5 1.5 0 0 1 1.5 1h11A1.5 1.5 0 0 1 14 2.5v10.528c0 .3-.05.654-.238.972h.738a.5.5 0 0 0 .5-.5v-9a.5.5 0 0 1 1 0v9a1.5 1.5 0 0 1-1.5 1.5H1.497A1.497 1.497 0 0 1 0 13.5zM12 14c.37 0 .654-.211.853-.441.092-.106.147-.279.147-.531V2.5a.5.5 0 0 0-.5-.5h-11a.5.5 0 0 0-.5.5v11c0 .278.223.5.497.5z"/><path d="M2 3h10v2H2zm0 3h4v3H2zm0 4h4v1H2zm0 2h4v1H2zm5-6h2v1H7zm3 0h2v1h-2zM7 8h2v1H7zm3 0h2v1h-2zm-3 2h2v1H7zm3 0h2v1h-2zm-3 2h2v1H7zm3 0h2v1h-2z"/>',
		'shield-lock'     => '<path d="M5.338 1.59a61 61 0 0 0-2.837.856.48.48 0 0 0-.328.39c-.554 4.157.726 7.19 2.253 9.188a10.7 10.7 0 0 0 2.287 2.233c.346.244.652.42.893.533q.18.085.293.118a1 1 0 0 0 .101.025 1 1 0 0 0 .1-.025q.114-.034.294-.118c.24-.113.547-.29.893-.533a10.7 10.7 0 0 0 2.287-2.233c1.527-1.997 2.807-5.031 2.253-9.188a.48.48 0 0 0-.328-.39c-.651-.213-1.75-.56-2.837-.855C9.552 1.29 8.531 1.067 8 1.067c-.53 0-1.552.223-2.662.524zM5.072.56C6.157.265 7.31 0 8 0s1.843.265 2.928.56c1.11.3 2.229.655 2.887.87a1.54 1.54 0 0 1 1.044 1.262c.596 4.477-.787 7.795-2.465 9.99a11.8 11.8 0 0 1-2.517 2.453 7 7 0 0 1-1.048.625c-.28.132-.581.24-.829.24s-.548-.108-.829-.24a7 7 0 0 1-1.048-.625 11.8 11.8 0 0 1-2.517-2.453C1.928 10.487.545 7.169 1.141 2.692A1.54 1.54 0 0 1 2.185 1.43 63 63 0 0 1 5.072.56"/><path d="M9.5 6.5a1.5 1.5 0 0 1-1 1.415l.385 1.99a.5.5 0 0 1-.491.595h-.788a.5.5 0 0 1-.49-.595l.384-1.99a1.5 1.5 0 1 1 2-1.415"/>',
		'link-45deg'      => '<path d="M4.715 6.542 3.343 7.914a3 3 0 1 0 4.243 4.243l1.828-1.829A3 3 0 0 0 8.586 5.5L8 6.086a1 1 0 0 0-.154.199 2 2 0 0 1 .861 3.337L6.88 11.45a2 2 0 1 1-2.83-2.83l.793-.792a4 4 0 0 1-.128-1.287z"/><path d="M6.586 4.672A3 3 0 0 0 7.414 9.5l.775-.776a2 2 0 0 1-.896-3.346L9.12 3.55a2 2 0 1 1 2.83 2.83l-.793.792c.112.42.155.855.128 1.287l1.372-1.372a3 3 0 1 0-4.243-4.243z"/>',
		'calendar-event'  => '<path d="M11 6.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5z"/><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>',
		'calendar-range'  => '<path d="M9 7a1 1 0 0 1 1-1h5v2h-5a1 1 0 0 1-1-1M1 9h4a1 1 0 0 1 0 2H1z"/><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>',
		'calendar-check'  => '<path d="M10.854 7.146a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.708 0l-1.5-1.5a.5.5 0 1 1 .708-.708L7.5 9.793l2.646-2.647a.5.5 0 0 1 .708 0"/><path d="M3.5 0a.5.5 0 0 1 .5.5V1h8V.5a.5.5 0 0 1 1 0V1h1a2 2 0 0 1 2 2v11a2 2 0 0 1-2 2H2a2 2 0 0 1-2-2V3a2 2 0 0 1 2-2h1V.5a.5.5 0 0 1 .5-.5M1 4v10a1 1 0 0 0 1 1h12a1 1 0 0 0 1-1V4z"/>',
		'diagram-3'       => '<path fill-rule="evenodd" d="M6 3.5A1.5 1.5 0 0 1 7.5 2h1A1.5 1.5 0 0 1 10 3.5v1A1.5 1.5 0 0 1 8.5 6v1H14a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-1 0V8h-5v.5a.5.5 0 0 1-1 0V8h-5v.5a.5.5 0 0 1-1 0v-1A.5.5 0 0 1 2 7h5.5V6A1.5 1.5 0 0 1 6 4.5zM8.5 5a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5h-1a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5zM0 11.5A1.5 1.5 0 0 1 1.5 10h1A1.5 1.5 0 0 1 4 11.5v1A1.5 1.5 0 0 1 2.5 14h-1A1.5 1.5 0 0 1 0 12.5zm1.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm4.5.5A1.5 1.5 0 0 1 7.5 10h1a1.5 1.5 0 0 1 1.5 1.5v1A1.5 1.5 0 0 1 8.5 14h-1A1.5 1.5 0 0 1 6 12.5zm1.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm4.5.5a1.5 1.5 0 0 1 1.5-1.5h1a1.5 1.5 0 0 1 1.5 1.5v1a1.5 1.5 0 0 1-1.5 1.5h-1a1.5 1.5 0 0 1-1.5-1.5zm1.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5z"/>',
		'people'          => '<path d="M15 14s1 0 1-1-1-4-5-4-5 3-5 4 1 1 1 1zm-7.978-1L7 12.996c.001-.264.167-1.03.76-1.72C8.312 10.629 9.282 10 11 10c1.717 0 2.687.63 3.24 1.276.593.69.758 1.457.76 1.72l-.008.002-.014.002zM11 7a2 2 0 1 0 0-4 2 2 0 0 0 0 4m3-2a3 3 0 1 1-6 0 3 3 0 0 1 6 0M6.936 9.28a6 6 0 0 0-1.23-.247A7 7 0 0 0 5 9c-4 0-5 3-5 4q0 1 1 1h4.216A2.24 2.24 0 0 1 5 13c0-1.01.377-2.042 1.09-2.904.243-.294.526-.569.846-.816M4.92 10A5.5 5.5 0 0 0 4 13H1c0-.26.164-1.03.76-1.724.545-.636 1.492-1.256 3.16-1.275ZM1.5 5.5a3 3 0 1 1 6 0 3 3 0 0 1-6 0m3-2a2 2 0 1 0 0 4 2 2 0 0 0 0-4"/>',
		'pen'             => '<path d="m13.498.795.149-.149a1.207 1.207 0 1 1 1.707 1.708l-.149.148a1.5 1.5 0 0 1-.059 2.059L4.854 14.854a.5.5 0 0 1-.233.131l-4 1a.5.5 0 0 1-.606-.606l1-4a.5.5 0 0 1 .131-.232l9.642-9.642a.5.5 0 0 0-.642.056L6.854 4.854a.5.5 0 1 1-.708-.708L9.44.854A1.5 1.5 0 0 1 11.5.796a1.5 1.5 0 0 1 1.998-.001"/>',
		'briefcase'       => '<path d="M6.5 1A1.5 1.5 0 0 0 5 2.5V3H1.5A1.5 1.5 0 0 0 0 4.5v8A1.5 1.5 0 0 0 1.5 14h13a1.5 1.5 0 0 0 1.5-1.5v-8A1.5 1.5 0 0 0 14.5 3H11v-.5A1.5 1.5 0 0 0 9.5 1zm0 1h3a.5.5 0 0 1 .5.5V3H6v-.5a.5.5 0 0 1 .5-.5m1.886 6.914L15 7.151V12.5a.5.5 0 0 1-.5.5h-13a.5.5 0 0 1-.5-.5V7.15l6.614 1.764a1.5 1.5 0 0 0 .772 0M1.5 4h13a.5.5 0 0 1 .5.5v1.616L8.129 7.948a.5.5 0 0 1-.258 0L1 6.116V4.5a.5.5 0 0 1 .5-.5"/>',
		'building'        => '<path d="M4 2.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5zm3 0a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5zm3.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zM4 5.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5zM7.5 5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm2.5.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5zM4.5 8a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5zm2.5.5a.5.5 0 0 1 .5-.5h1a.5.5 0 0 1 .5.5v1a.5.5 0 0 1-.5.5h-1a.5.5 0 0 1-.5-.5zm3.5-.5a.5.5 0 0 0-.5.5v1a.5.5 0 0 0 .5.5h1a.5.5 0 0 0 .5-.5v-1a.5.5 0 0 0-.5-.5z"/><path d="M2 1a1 1 0 0 1 1-1h10a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1H3a1 1 0 0 1-1-1zm11 0H3v14h3v-2.5a.5.5 0 0 1 .5-.5h3a.5.5 0 0 1 .5.5V15h3z"/>',
		'send'            => '<path d="M15.854.146a.5.5 0 0 1 .11.54l-5.819 14.547a.75.75 0 0 1-1.329.124l-3.178-4.995L.643 7.184a.75.75 0 0 1 .124-1.33L15.314.037a.5.5 0 0 1 .54.11ZM6.636 10.07l2.761 4.338L14.13 2.576zm6.787-8.201L1.591 6.602l4.339 2.76z"/>',
		'mortarboard'     => '<path d="M8.211 2.047a.5.5 0 0 0-.422 0l-7.5 3.5a.5.5 0 0 0 .025.917l7.5 3a.5.5 0 0 0 .372 0L14 7.14V13a1 1 0 0 0-1 1v2h3v-2a1 1 0 0 0-1-1V6.739l.686-.275a.5.5 0 0 0 .025-.917zM8 8.46 1.758 5.965 8 3.052l6.242 2.913z"/><path d="M4.176 9.032a.5.5 0 0 0-.656.327l-.5 1.7a.5.5 0 0 0 .294.605l4.5 1.8a.5.5 0 0 0 .372 0l4.5-1.8a.5.5 0 0 0 .294-.605l-.5-1.7a.5.5 0 0 0-.656-.327L8 10.466zm-.068 1.873.22-.748 3.496 1.311a.5.5 0 0 0 .352 0l3.496-1.311.22.748L8 12.46z"/>',
		'person-badge'    => '<path d="M6.5 2a.5.5 0 0 0 0 1h3a.5.5 0 0 0 0-1zM11 8a3 3 0 1 1-6 0 3 3 0 0 1 6 0"/><path d="M4.5 0A2.5 2.5 0 0 0 2 2.5V14a2 2 0 0 0 2 2h8a2 2 0 0 0 2-2V2.5A2.5 2.5 0 0 0 11.5 0zM3 2.5A1.5 1.5 0 0 1 4.5 1h7A1.5 1.5 0 0 1 13 2.5v10.795a4.2 4.2 0 0 0-.776-.492C11.392 12.387 10.063 12 8 12s-3.392.387-4.224.803a4.2 4.2 0 0 0-.776.492z"/>',
		'car-front'       => '<path d="M4 9a1 1 0 1 1-2 0 1 1 0 0 1 2 0m10 0a1 1 0 1 1-2 0 1 1 0 0 1 2 0M6 8a1 1 0 0 0 0 2h4a1 1 0 1 0 0-2zM4.862 4.276 3.906 6.19a.51.51 0 0 0 .497.731c.91-.073 2.35-.17 3.597-.17s2.688.097 3.597.17a.51.51 0 0 0 .497-.731l-.956-1.913A.5.5 0 0 0 10.691 4H5.309a.5.5 0 0 0-.447.276"/><path d="M2.52 3.515A2.5 2.5 0 0 1 4.82 2h6.362c1 0 1.904.596 2.298 1.515l.792 1.848c.075.175.21.319.38.404.5.25.855.715.965 1.262l.335 1.679q.05.242.049.49v.413c0 .814-.39 1.543-1 1.997V13.5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1-.5-.5v-1.338c-1.292.048-2.745.088-4 .088s-2.708-.04-4-.088V13.5a.5.5 0 0 1-.5.5h-2a.5.5 0 0 1-.5-.5v-1.892c-.61-.454-1-1.183-1-1.997v-.413a2.5 2.5 0 0 1 .049-.49l.335-1.68c.11-.546.465-1.012.964-1.261a.8.8 0 0 0 .381-.404l.792-1.848ZM4.82 3a1.5 1.5 0 0 0-1.379.91l-.792 1.847a1.8 1.8 0 0 1-.853.904.8.8 0 0 0-.43.564L1.03 8.904a1.5 1.5 0 0 0-.03.294v.413c0 .796.62 1.448 1.408 1.484 1.555.07 3.786.155 5.592.155s4.037-.084 5.592-.155A1.48 1.48 0 0 0 15 9.611v-.413q0-.148-.03-.294l-.335-1.68a.8.8 0 0 0-.43-.563 1.8 1.8 0 0 1-.853-.904l-.792-1.848A1.5 1.5 0 0 0 11.18 3z"/>',
		'database-gear'   => '<path d="M12.096 6.223A5 5 0 0 0 13 5.698V7c0 .289-.213.654-.753 1.007a4.5 4.5 0 0 1 1.753.25V4c0-1.007-.875-1.755-1.904-2.223C11.022 1.289 9.573 1 8 1s-3.022.289-4.096.777C2.875 2.245 2 2.993 2 4v9c0 1.007.875 1.755 1.904 2.223C4.978 15.71 6.427 16 8 16q.536 0 1.05-.045a4.5 4.5 0 0 1-.873-.965Q8.088 15 8 15c-1.464 0-2.766-.27-3.682-.687C3.356 13.875 3 13.373 3 13v-1.302c.271.202.58.378.904.525C4.978 12.71 6.427 13 8 13h.027a4.6 4.6 0 0 1 0-1H8c-1.464 0-2.766-.27-3.682-.687C3.356 10.875 3 10.373 3 10V8.698c.271.202.58.378.904.525C4.978 9.71 6.427 10 8 10q.393 0 .774-.024a4.5 4.5 0 0 1 1.102-1.132C9.298 8.944 8.666 9 8 9c-1.464 0-2.766-.27-3.682-.687C3.356 7.875 3 7.373 3 7V5.698c.271.202.58.378.904.525C4.978 6.711 6.427 7 8 7s3.022-.289 4.096-.777M3 4c0-.374.356-.875 1.318-1.313C5.234 2.271 6.536 2 8 2s2.766.27 3.682.687C12.644 3.125 13 3.627 13 4c0 .374-.356.875-1.318 1.313C10.766 5.729 9.464 6 8 6s-2.766-.27-3.682-.687C3.356 4.875 3 4.373 3 4"/><path d="M11.886 9.46c.18-.613 1.048-.613 1.229 0l.043.148a.64.64 0 0 0 .921.382l.136-.074c.561-.306 1.175.308.87.869l-.075.136a.64.64 0 0 0 .382.92l.149.045c.612.18.612 1.048 0 1.229l-.15.043a.64.64 0 0 0-.38.921l.074.136c.305.561-.309 1.175-.87.87l-.136-.075a.64.64 0 0 0-.92.382l-.045.149c-.18.612-1.048.612-1.229 0l-.043-.15a.64.64 0 0 0-.921-.38l-.136.074c-.561.305-1.175-.309-.87-.87l.075-.136a.64.64 0 0 0-.382-.92l-.148-.045c-.613-.18-.613-1.048 0-1.229l.148-.043a.64.64 0 0 0 .382-.921l-.074-.136c-.306-.561.308-1.175.869-.87l.136.075a.64.64 0 0 0 .92-.382zM14 12.5a1.5 1.5 0 1 0-3 0 1.5 1.5 0 0 0 3 0"/>',
		'arrow-clockwise' => '<path fill-rule="evenodd" d="M8 3a5 5 0 1 0 4.546 2.914.5.5 0 0 1 .908-.417A6 6 0 1 1 8 2z"/><path d="M8 4.466V.534a.25.25 0 0 1 .41-.192l2.36 1.966c.12.1.12.284 0 .384L8.41 4.658A.25.25 0 0 1 8 4.466"/>',
		'trash'           => '<path d="M5.5 5.5A.5.5 0 0 1 6 6v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m2.5 0a.5.5 0 0 1 .5.5v6a.5.5 0 0 1-1 0V6a.5.5 0 0 1 .5-.5m3 .5a.5.5 0 0 0-1 0v6a.5.5 0 0 0 1 0z"/><path d="M14.5 3a1 1 0 0 1-1 1H13v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V4h-.5a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1H6a1 1 0 0 1 1-1h2a1 1 0 0 1 1 1h3.5a1 1 0 0 1 1 1zM4.118 4 4 4.059V13a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V4.059L11.882 4zM2.5 3h11V2h-11z"/>',
		'hash'            => '<path d="M8.39 12.648a1 1 0 0 0-.015.18c0 .305.21.508.5.508.266 0 .492-.172.555-.477l.554-2.703h1.204c.421 0 .617-.234.617-.547 0-.312-.188-.53-.617-.53h-.985l.516-2.524h1.265c.43 0 .618-.227.618-.547 0-.313-.188-.524-.618-.524h-1.046l.476-2.304a1 1 0 0 0 .016-.164.51.51 0 0 0-.516-.516.54.54 0 0 0-.539.43l-.523 2.554H7.617l.477-2.304c.008-.04.015-.118.015-.164a.51.51 0 0 0-.523-.516.54.54 0 0 0-.531.43L6.53 5.484H5.414c-.43 0-.617.22-.617.532s.187.539.617.539h.906l-.515 2.523H4.609c-.421 0-.609.219-.609.531s.188.547.61.547h.976l-.516 2.492c-.008.04-.015.125-.015.18 0 .305.21.508.5.508.265 0 .492-.172.554-.477l.555-2.703h2.242zm-1-6.109h2.266l-.515 2.563H6.859l.532-2.563z"/>',
		'award'           => '<path d="M9.669.864 8 0 6.331.864l-1.858.282-.842 1.68-1.337 1.32L2.6 6l-.306 1.854 1.337 1.32.842 1.68 1.858.282L8 12l1.669-.864 1.858-.282.842-1.68 1.337-1.32L13.4 6l.306-1.854-1.337-1.32-.842-1.68zm1.196 1.193.684 1.365 1.086 1.072L12.387 6l.248 1.506-1.086 1.072-.684 1.365-1.51.229L8 10.874l-1.355-.702-1.51-.229-.684-1.365-1.086-1.072L3.614 6l-.25-1.506 1.087-1.072.684-1.365 1.51-.229L8 1.126l1.356.702z"/><path d="M4 11.794V16l4-1 4 1v-4.206l-2.018.306L8 13.126 6.018 12.1z"/>',
		'geo-alt'         => '<path d="M12.166 8.94c-.524 1.062-1.234 2.12-1.96 3.07A32 32 0 0 1 8 14.58a32 32 0 0 1-2.206-2.57c-.726-.95-1.436-2.008-1.96-3.07C3.304 7.867 3 6.862 3 6a5 5 0 0 1 10 0c0 .862-.305 1.867-.834 2.94M8 16s6-5.686 6-10A6 6 0 0 0 2 6c0 4.314 6 10 6 10"/><path d="M8 8a2 2 0 1 1 0-4 2 2 0 0 1 0 4m0 1a3 3 0 1 0 0-6 3 3 0 0 0 0 6"/>',
		'journal-text'    => '<path d="M5 10.5a.5.5 0 0 1 .5-.5h2a.5.5 0 0 1 0 1h-2a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5m0-2a.5.5 0 0 1 .5-.5h5a.5.5 0 0 1 0 1h-5a.5.5 0 0 1-.5-.5"/><path d="M3 0h10a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H3a2 2 0 0 1-2-2v-1h1v1a1 1 0 0 0 1 1h10a1 1 0 0 0 1-1V2a1 1 0 0 0-1-1H3a1 1 0 0 0-1 1v1H1V2a2 2 0 0 1 2-2"/><path d="M1 5v-.5a.5.5 0 0 1 1 0V5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1zm0 3v-.5a.5.5 0 0 1 1 0V8h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1zm0 3v-.5a.5.5 0 0 1 1 0v.5h.5a.5.5 0 0 1 0 1h-2a.5.5 0 0 1 0-1z"/>',
		'sliders'         => '<path fill-rule="evenodd" d="M11.5 2a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M9.05 3a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0V3zM4.5 7a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3M2.05 8a2.5 2.5 0 0 1 4.9 0H16v1H6.95a2.5 2.5 0 0 1-4.9 0H0V8zm9.45 4a1.5 1.5 0 1 0 0 3 1.5 1.5 0 0 0 0-3m-2.45 1a2.5 2.5 0 0 1 4.9 0H16v1h-2.05a2.5 2.5 0 0 1-4.9 0H0v-1z"/>',
		'lock'            => '<path d="M8 1a2 2 0 0 1 2 2v4H6V3a2 2 0 0 1 2-2m3 6V3a3 3 0 0 0-6 0v4a2 2 0 0 0-2 2v5a2 2 0 0 0 2 2h6a2 2 0 0 0 2-2V9a2 2 0 0 0-2-2M5 8h6a1 1 0 0 1 1 1v5a1 1 0 0 1-1 1H5a1 1 0 0 1-1-1V9a1 1 0 0 1 1-1"/>',
		'folder-check'    => '<path d="m.5 3 .04.87a2 2 0 0 0-.342 1.311l.637 7A2 2 0 0 0 2.826 14H9v-1H2.826a1 1 0 0 1-.995-.91l-.637-7A1 1 0 0 1 2.19 4h11.62a1 1 0 0 1 .996 1.09L14.54 8h1.005l.256-2.819A2 2 0 0 0 13.81 3H9.828a2 2 0 0 1-1.414-.586l-.828-.828A2 2 0 0 0 6.172 1H2.5a2 2 0 0 0-2 2m5.672-1a1 1 0 0 1 .707.293L7.586 3H2.19q-.362.002-.683.12L1.5 2.98a1 1 0 0 1 1-.98z"/><path d="M15.854 10.146a.5.5 0 0 1 0 .708l-3 3a.5.5 0 0 1-.707 0l-1.5-1.5a.5.5 0 0 1 .707-.708l1.146 1.147 2.646-2.647a.5.5 0 0 1 .708 0"/>',
		'clock'           => '<path d="M8 3.5a.5.5 0 0 0-1 0V9a.5.5 0 0 0 .252.434l3.5 2a.5.5 0 0 0 .496-.868L8 8.71z"/><path d="M8 16A8 8 0 1 0 8 0a8 8 0 0 0 0 16m7-8A7 7 0 1 1 1 8a7 7 0 0 1 14 0"/>',
		'image'           => '<path d="M6.002 5.5a1.5 1.5 0 1 1-3 0 1.5 1.5 0 0 1 3 0"/><path d="M2.002 1a2 2 0 0 0-2 2v10a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V3a2 2 0 0 0-2-2zm12 1a1 1 0 0 1 1 1v6.5l-3.777-1.947a.5.5 0 0 0-.577.093l-3.71 3.71-2.66-1.772a.5.5 0 0 0-.63.062L1.002 12V3a1 1 0 0 1 1-1z"/>',
	);
	$p = isset($paths[$name]) ? $paths[$name] : $paths['hash'];
	$sz = intval($size);
	$cls = trim('bi ' . $class);
	return '<svg xmlns="http://www.w3.org/2000/svg" width="' . $sz . '" height="' . $sz . '" fill="currentColor" class="' . mo_e($cls) . '" viewBox="0 0 16 16" aria-hidden="true">' . $p . '</svg>';
}

/**
 * รายการหมวดหมู่สีพร้อมชื่อภาษาไทยและรายละเอียดสำหรับหน้าตั้งค่าสีในผู้ดูแลระบบ
 */
function mo_module_color_catalog() {
	return array(
		'tkk1'      => array('label' => 'เขียนบันทึกเสนอ / บันทึกข้อความ',            'desc' => 'เมนูเขียนบันทึกเสนอ และทะเบียนบันทึกข้อความทุกระดับ',          'default' => '#16a34a'),
		'tkk2'      => array('label' => 'ทะเบียนรับหนังสือราชการ',                      'desc' => 'ลงทะเบียนรับหนังสือนอกระบบ และทะเบียนรับทุกระดับ',             'default' => '#be123c'),
		'tkk4'      => array('label' => 'ออกเลขส่งหนังสือภายนอก / ทะเบียนส่ง',         'desc' => 'ออกเลขส่งหนังสือภายนอก และทะเบียนส่งหนังสือราชการทุกระดับ',    'default' => '#2563eb'),
		'tkk3'      => array('label' => 'หนังสือเวียนภายใน',                           'desc' => 'ส่งหนังสือเวียนภายใน และทะเบียนหนังสือภายในทุกระดับ',          'default' => '#92400e'),
		'kamsang'   => array('label' => 'ออกเลขคำสั่ง / ทะเบียนคำสั่ง',                'desc' => 'ออกเลขคำสั่ง และทะเบียนคำสั่งทุกระดับ',                        'default' => '#7c3aed'),
		'publish'   => array('label' => 'แนบไฟล์ประกาศ / ทะเบียนประกาศ',               'desc' => 'แนบไฟล์ประกาศ และทะเบียนประกาศทุกระดับ',                       'default' => '#ea580c'),
		'tkk9'      => array('label' => 'เอกสารส่วนบุคคล',                             'desc' => 'ส่งเอกสารส่วนบุคคล และทะเบียนรับ-ส่งเอกสารส่วนบุคคล',          'default' => '#0891b2'),
		'number'    => array('label' => 'ออกเลขเกียรติบัตร / ทะเบียนเกียรติบัตร',      'desc' => 'ออกเลขเกียรติบัตร และทะเบียนเลขเกียรติบัตรทุกระดับ',           'default' => '#ca8a04'),
		'numbook'   => array('label' => 'ออกเลขลำดับเอกสาร / ทะเบียนลำดับเอกสาร',      'desc' => 'ออกเลขลำดับเอกสาร และทะเบียนลำดับเอกสารทุกระดับ',             'default' => '#4f46e5'),
		'calendar'  => array('label' => 'จองห้องประชุม',                               'desc' => 'เมนูจองห้องประชุม',                                           'default' => '#db2777'),
		'supper'    => array('label' => 'บันทึกการนิเทศ / รายงานการนิเทศ',             'desc' => 'บันทึกการนิเทศ และทะเบียนรายงานการนิเทศทุกระดับ',              'default' => '#0d9488'),
		'car'       => array('label' => 'บันทึกจองรถยนต์ / ทะเบียนจองรถยนต์',          'desc' => 'บันทึกจองรถยนต์ และทะเบียนการจองรถยนต์',                      'default' => '#d97706'),
		'calendars' => array('label' => 'บันทึกปฏิทินผู้บริหาร',                       'desc' => 'เมนูบันทึกปฏิทินผู้บริหาร',                                    'default' => '#9333ea'),
		'approval'  => array('label' => 'เขียนขอไปราชการ / ทะเบียนไปราชการ',          'desc' => 'ขอไปราชการ ทะเบียนไปราชการ และสถิติไปราชการทุกระดับ',          'default' => '#0284c7'),
		'tkk6'      => array('label' => 'ระบบขออนุญาตลา / สถิติการลา',                 'desc' => 'ขออนุญาตลา ทะเบียนลา ยกเลิกวันลา และสถิติการลาทุกระดับ',       'default' => '#e11d48'),
		'secret'    => array('label' => 'ทะเบียนหนังสือลับ (รับ / ส่ง / คำสั่ง)',       'desc' => 'ทะเบียนรับ-ส่ง-คำสั่งหนังสือลับระดับบุคคลและกลุ่ม',            'default' => '#475569'),
	);
}

/**
 * ค่าสีเริ่มต้นประจำหมวดหมู่/ระบบงาน (เตรียมรองรับหน้าตั้งค่าสีในผู้ดูแลระบบภายหลัง)
 */
function mo_module_color_defaults() {
	$out = array();
	foreach (mo_module_color_catalog() as $k => $info) {
		$out[$k] = $info['default'];
	}
	return $out;
}

/**
 * บันทึกค่าสีประจำหมวดหมู่ลง includes/module_colors.json
 */
function mo_module_colors_save($colors_in) {
	$defaults = mo_module_color_defaults();
	$clean = array();
	foreach ($defaults as $k => $def_hex) {
		$val = is_array($colors_in) && isset($colors_in[$k]) ? strtolower(trim((string)$colors_in[$k])) : $def_hex;
		if ($val !== '' && $val[0] !== '#') {
			$val = '#' . $val;
		}
		if (preg_match('/^#([0-9a-f]{3})$/', $val, $m)) {
			$val = '#' . $m[1][0] . $m[1][0] . $m[1][1] . $m[1][1] . $m[1][2] . $m[1][2];
		}
		if (!preg_match('/^#[0-9a-f]{6}$/', $val)) {
			$val = $def_hex;
		}
		$clean[$k] = strtolower($val);
	}
	$cfg_file = __DIR__ . '/module_colors.json';
	$json = json_encode($clean, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
	if (@file_put_contents($cfg_file, $json) === false) {
		return array('ok' => false, 'error' => 'ไม่สามารถเขียนไฟล์ includes/module_colors.json ได้ กรุณาตรวจสอบสิทธิ์โฟลเดอร์');
	}
	mo_module_colors(true);
	return array('ok' => true, 'message' => 'บันทึกการตั้งค่าสีเมนูและรายงานเรียบร้อยแล้ว');
}

/**
 * คืนค่าสีประจำหมวดหมู่ทั้งหมดกลับเป็นค่าเริ่มต้น
 */
function mo_module_colors_reset() {
	$cfg_file = __DIR__ . '/module_colors.json';
	if (is_file($cfg_file) && !@unlink($cfg_file)) {
		return array('ok' => false, 'error' => 'ไม่สามารถลบไฟล์ includes/module_colors.json ได้');
	}
	mo_module_colors(true);
	return array('ok' => true, 'message' => 'คืนค่าสีเริ่มต้นทั้งหมดเรียบร้อยแล้ว');
}

/**
 * อ่านตารางสีประจำหมวดหมู่ (รวมค่าที่ผู้ดูแลระบบปรับแต่งจาก includes/module_colors.json หากมี)
 */
function mo_module_colors($force_reload = false) {
	static $cache = null;
	if ($cache !== null && !$force_reload) {
		return $cache;
	}
	$colors = mo_module_color_defaults();
	$cfg_file = __DIR__ . '/module_colors.json';
	if (is_file($cfg_file)) {
		$raw = @file_get_contents($cfg_file);
		$dec = $raw ? @json_decode($raw, true) : null;
		if (is_array($dec)) {
			foreach ($dec as $k => $v) {
				$k = trim((string)$k);
				$v = trim((string)$v);
				if ($k !== '' && preg_match('/^#[0-9a-fA-F]{6}$/', $v)) {
					$colors[$k] = strtolower($v);
				}
			}
		}
	}
	$cache = $colors;
	return $cache;
}

/**
 * คืนค่ารหัสสี Hex ของหมวดหมู่ที่ระบุ (คืนค่าว่างหากยังไม่ได้กำหนดสีประจำหมวดหมู่)
 */
function mo_module_color($group_key) {
	$k = strtolower(trim((string)$group_key));
	if ($k === '') return '';
	$colors = mo_module_colors();
	return isset($colors[$k]) ? (string)$colors[$k] : '';
}

/**
 * หาคีย์หมวดหมู่จากลิงก์ (เช่น ?name=tkk1&... -> 'tkk1')
 */
function mo_module_group_from_href($href) {
	$h = html_entity_decode((string)$href, ENT_QUOTES, 'UTF-8');
	if (preg_match('/[?&]name=([a-zA-Z0-9_]+)/', $h, $m)) {
		$g = strtolower($m[1]);
		if ($g === 'tkknola') return 'tkk6';
		if (in_array($g, array('lab', 'sent', 'sang'), true)) return 'secret';
		return $g;
	}
	return '';
}

/**
 * คืนค่า attribute style สำหรับ Left Accent Border ของเมนูรายงานตามหมวดหมู่
 */
function mo_report_accent_style($href_or_group) {
	$s = trim((string)$href_or_group);
	$group = (strpos($s, 'name=') !== false) ? mo_module_group_from_href($s) : strtolower($s);
	$hex = mo_module_color($group);
	if ($hex === '') return '';
	return ' style="border-left:4px solid ' . $hex . ' !important;"';
}
