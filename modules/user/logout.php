<?php
$__logout_u = '';
if (!empty($_SESSION['user_user'])) $__logout_u = (string)$_SESSION['user_user'];
elseif (!empty($_SESSION['usersch_user'])) $__logout_u = (string)$_SESSION['usersch_user'];
elseif (!empty($_SESSION['admin_user'])) $__logout_u = (string)$_SESSION['admin_user'];

if ($__logout_u !== '') {
	$__safe_logout_u = mysql_real_escape_string($__logout_u);
	$__online_db = function_exists('mo_online_auth_db') ? mo_online_auth_db() : (defined('AUTH_DB_NAME') ? AUTH_DB_NAME : DB_NAME);
	if ($__online_db !== '') {
		$db->connectdb($__online_db, DB_USERNAME, DB_PASSWORD);
		if (!empty($db->db)) {
			$db->del(TB_useronline, " useronline='" . $__safe_logout_u . "' ");
		}
	}
	$__u_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
	if ($__u_db !== '' && $__u_db !== $__online_db) {
		$db->connectdb($__u_db, DB_USERNAME, DB_PASSWORD);
		if (!empty($db->db)) {
			$db->del(TB_useronline, " useronline='" . $__safe_logout_u . "' ");
		}
	}
	$db->closedb();
}

$__logout_reason = (string)($_GET['reason'] ?? '');
if ($__logout_reason !== 'idle') {
	require_once(dirname(dirname(dirname(__FILE__))) . '/includes/pwa_auth.in.php');
	if (function_exists('mo_pwa_revoke_current_cookie')) {
		mo_pwa_revoke_current_cookie();
	}
}

session_unset();
session_destroy();

if ($__logout_reason === 'idle' || $__logout_reason === 'new_year') {
	$__exp_val = ($__logout_reason === 'new_year') ? 'new_year' : '1';
	if (!headers_sent()) {
		header('Location: index.php?expired=' . $__exp_val);
	} else {
		echo "<script language='javascript'>window.top.location.replace('index.php?expired=" . $__exp_val . "');</script>";
	}
	exit();
}
?>
<div class="container py-5">
	<div class="row justify-content-center">
		<div class="col-12 col-sm-9 col-md-6 col-lg-5">
			<div class="card shadow-sm border text-center p-4">
				<div class="mb-3 text-success">
					<svg width="48" height="48" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
						<circle cx="12" cy="12" r="10"/>
						<path d="M9 12l2 2 4-4"/>
					</svg>
				</div>
				<h2 class="h5 fw-bold text-success mb-2">ออกจากระบบเรียบร้อยแล้ว</h2>
				<p class="text-muted small mb-3">กำลังนำท่านกลับสู่หน้าหลักโดยอัตโนมัติ...</p>
				<div class="d-grid">
					<a href="index.php?logged_out=1" class="btn btn-primary text-white fw-semibold" style="color:#ffffff !important;">กลับสู่หน้าหลักทันที</a>
				</div>
			</div>
		</div>
	</div>
</div>
<meta http-equiv="refresh" content="2;url=index.php?logged_out=1">
