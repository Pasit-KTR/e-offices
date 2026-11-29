<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\DbOptimizer;
use App\Core\Security;

class AdminController extends Controller
{
	public function dbIndexes(): void
	{
		if (function_exists('CheckAdmin')) {
			CheckAdmin($_SESSION['admin_user'] ?? '', $_SESSION['admin_pwd'] ?? '');
		} elseif (empty($_SESSION['admin_user'])) {
			header('Location: index.php');
			exit;
		}

		$msg = '';
		$err = '';
		if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['apply_indexes'])) {
			if (!Security::verifyCsrf()) {
				$err = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่';
			} else {
				$res = DbOptimizer::applyMissing();
				$msg = 'สร้าง Index เพิ่มเรียบร้อยแล้ว ' . $res['created'] . ' รายการ (มีอยู่แล้ว ' . $res['skipped'] . ' รายการ)';
				if (!empty($res['errors'])) {
					$err = implode(' | ', $res['errors']);
				}
				if (function_exists('mo_sec_audit_log')) {
					mo_sec_audit_log('db_optimize', (string)($_SESSION['admin_user'] ?? 'admin'), $msg, 'admin');
				}
			}
		}

		$this->render('admin/db_indexes', [
			'indexes' => DbOptimizer::inspect(),
			'msg'     => $msg,
			'err'     => $err,
		]);
	}
}
