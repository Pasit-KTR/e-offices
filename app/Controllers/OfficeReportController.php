<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Security;
use App\Models\OfficeReportModel;

class OfficeReportController extends Controller
{
	private OfficeReportModel $model;

	public function __construct()
	{
		$this->model = new OfficeReportModel();
	}

	private function requireOfficeReports(): ?array
	{
		$user = Security::requireUser();
		if (empty($_SESSION['admin_user']) && function_exists('mo_role_can') && !mo_role_can($user, 'office_reports')) {
			echo '<div class="container py-4"><div class="alert alert-danger d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-sm" role="alert">';
			echo '<div><strong>⛔ ไม่มีสิทธิ์เข้าถึง:</strong> บัญชีผู้ใช้ของท่านไม่ได้รับอนุญาตให้ดูรายงานระดับสำนักงาน</div>';
			echo '<a href="index.php" class="btn btn-outline-danger btn-sm">กลับหน้าหลัก</a>';
			echo '</div></div>';
			return null;
		}
		return $user;
	}

	public function tkk1Tabainban(): void
	{
		$user     = $this->requireOfficeReports();
		if ($user === null) return;
		$year     = Security::activeYearName();
		$search   = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$category = Security::safeInt($_GET['category'] ?? 0);
		$page     = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk1Register($year, $search, $category, $page, 20);
		$baseUrl = '?name=tkk1&file=tabainban&op=tkk1_read'
			. ($category > 0 ? '&category=' . $category : '')
			. ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('reports/tkk1_tabainban', [
			'user'       => $user,
			'year'       => $year,
			'search'     => $search,
			'baseUrl'    => $baseUrl,
			'isReadonly' => Security::isReadonlyYear(),
		] + $result);
	}

	public function tkk2Tabainrub(): void
	{
		$user   = $this->requireOfficeReports();
		if ($user === null) return;
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk2Register($year, $search, $page, 20);
		$baseUrl = '?name=tkk2&file=tabainrub' . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('reports/tkk2_tabainrub', [
			'user'    => $user,
			'year'    => $year,
			'search'  => $search,
			'baseUrl' => $baseUrl,
		] + $result);
	}

	public function tkk4Tabainsent(): void
	{
		$user   = $this->requireOfficeReports();
		if ($user === null) return;
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk4Register($year, $search, $page, 20);
		$baseUrl = '?name=tkk4&file=tabainsent&op=read' . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('reports/tkk4_tabainsent', [
			'user'    => $user,
			'year'    => $year,
			'search'  => $search,
			'baseUrl' => $baseUrl,
		] + $result);
	}

	public function kamsangTabain(): void
	{
		$user   = $this->requireOfficeReports();
		if ($user === null) return;
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getKamsangRegister($year, $search, $page, 20);
		$baseUrl = '?name=kamsang&file=tabainkamsang&op=kamsang_read' . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('reports/kamsang_tabain', [
			'user'       => $user,
			'year'       => $year,
			'search'     => $search,
			'baseUrl'    => $baseUrl,
			'dataDir'    => Security::dataDir(),
			'isReadonly' => Security::isReadonlyYear(),
		] + $result);
	}

	public function publishTabain(): void
	{
		$user   = Security::requireUser();
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getPublishRegister($year, $search, $page, 20);
		$baseUrl = '?name=publish&file=tabainpublish' . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('reports/publish_tabain', [
			'user'       => $user,
			'year'       => $year,
			'search'     => $search,
			'baseUrl'    => $baseUrl,
			'dataDir'    => Security::dataDir(),
			'isReadonly' => Security::isReadonlyYear(),
		] + $result);
	}

	public function publishRead(): void
	{
		$user = Security::requireUser();
		$id   = Security::safeInt($_GET['id'] ?? 0);
		$doc  = $this->model->getPublishById($id);

		$this->render('reports/publish_read', [
			'user'       => $user,
			'doc'        => $doc,
			'dataDir'    => Security::dataDir(),
			'isReadonly' => Security::isReadonlyYear(),
		]);
	}

	public function approvalTabain(): void
	{
		$user   = $this->requireOfficeReports();
		if ($user === null) return;
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getApprovalRegister($year, $search, $page, 20);
		$baseUrl = '?name=approval&file=tabainratchakan&op=approval_read' . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('reports/approval_tabain', [
			'user'    => $user,
			'year'    => $year,
			'search'  => $search,
			'baseUrl' => $baseUrl,
		] + $result);
	}
}
