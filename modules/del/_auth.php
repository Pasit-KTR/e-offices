<?php
if (!function_exists('mo_del_require_auth')) {
	function mo_del_require_auth() {
		if (!empty($_SESSION['admin_user'])) {
			CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd'] ?? '');
			return true;
		}
		CheckUser($_SESSION['user_user'] ?? '', $_SESSION['user_pwd'] ?? '');
		return false;
	}
}

if (!function_exists('mo_del_can_delete')) {
	function mo_del_can_delete($op) {
		if (!empty($_SESSION['admin_user'])) {
			return true;
		}
		return (bool)CheckLevelUser($_SESSION['user_user'] ?? '', (string)$op);
	}
}

if (!function_exists('mo_del_build_where')) {
	function mo_del_build_where($year, $search) {
		$conds = array();
		$year = trim((string)$year);
		$search = trim((string)$search);
		if ($year !== '') {
			$conds[] = "year='" . mysql_real_escape_string($year) . "'";
		}
		if ($search !== '') {
			$conds[] = "topic LIKE '%" . mysql_real_escape_string($search) . "%'";
		}
		$where_no_kw = implode(' AND ', $conds);
		$where_sql = ($where_no_kw !== '') ? (' WHERE ' . $where_no_kw) : '';
		return array($where_no_kw, $where_sql);
	}
}

if (!function_exists('mo_del_esc')) {
	function mo_del_esc($str) {
		return htmlspecialchars((string)$str, ENT_QUOTES, 'UTF-8');
	}
}

if (!function_exists('mo_del_render_result')) {
	function mo_del_render_result($return_url, $message = 'ได้ทำการลบเรียบร้อยแล้ว', $is_warning = false) {
		$safe_url = mo_del_esc($return_url);
		$safe_msg = mo_del_esc($message);
		$alert_cls = $is_warning ? 'alert-warning text-warning-emphasis border-warning-subtle' : 'alert-success text-success-emphasis border-success-subtle';
		$icon_text = $is_warning ? '⚠️' : '✅';
		echo '<div class="container-xl py-4 px-2 px-md-3">';
		echo '<div class="card border-0 shadow-sm mx-auto" style="max-width:560px;">';
		echo '<div class="card-body p-4 text-center">';
		echo '<div class="alert ' . $alert_cls . ' border fw-semibold mb-3">' . $icon_text . ' ' . $safe_msg . '</div>';
		echo '<div class="text-muted small mb-3">กำลังนำกลับสู่หน้ารายการเดิมอัตโนมัติ...</div>';
		echo '<div class="d-flex flex-wrap justify-content-center gap-2">';
		echo '<a href="' . $safe_url . '" class="btn btn-primary btn-sm fw-semibold px-3">← กลับหน้ารายการทันที</a>';
		echo '<a href="?name=del&amp;file=from" class="btn btn-outline-secondary btn-sm px-3">← หน้าหลักระบบทำลายหนังสือ</a>';
		echo '</div>';
		echo '</div></div></div>';
		echo '<meta http-equiv="refresh" content="1;url=' . $safe_url . '">';
	}
}
