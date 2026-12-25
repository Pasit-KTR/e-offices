<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Security;
use App\Models\GroupReportModel;

class GroupReportController extends Controller
{
	private GroupReportModel $model;

	public function __construct()
	{
		$this->model = new GroupReportModel();
	}

	private function requireGroupReports(): ?array
	{
		$user = Security::requireUser();
		if (empty($_SESSION['admin_user']) && function_exists('mo_role_can') && !mo_role_can($user, 'group_reports')) {
			echo '<div class="container py-4"><div class="alert alert-danger d-flex align-items-center justify-content-between flex-wrap gap-2 shadow-sm" role="alert">';
			echo '<div><strong>⛔ ไม่มีสิทธิ์เข้าถึง:</strong> บัญชีผู้ใช้ของท่านไม่ได้รับอนุญาตให้ดูรายงานระดับกลุ่ม</div>';
			echo '<a href="index.php" class="btn btn-outline-danger btn-sm">กลับหน้าหลัก</a>';
			echo '</div></div>';
			return null;
		}
		return $user;
	}

	public function tkk1Group(): void
	{
		$user   = $this->requireGroupReports();
		if ($user === null) return;
		$wg     = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk1Group((string)$wg['category_name'], $year, $search, $page, 20);
		$baseUrl = '?name=tkk1&file=tabaingroup&op=tkk1_read&category=' . (int)$user['id'] . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('group_reports/tkk1_group', [
			'groupName' => (string)$wg['category_name'],
			'year'      => $year,
			'search'    => $search,
			'baseUrl'   => $baseUrl,
		] + $result);
	}

	public function tkk2Group(): void
	{
		$user   = $this->requireGroupReports();
		if ($user === null) return;
		$wg     = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk2Group((int)$wg['id'], $year, $search, $page, 20);
		$baseUrl = '?name=tkk2&file=tabaingroup&op=tkk2_read&category=' . (int)$wg['id'] . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('group_reports/tkk2_group', [
			'groupName' => (string)$wg['category_name'],
			'year'      => $year,
			'search'    => $search,
			'baseUrl'   => $baseUrl,
		] + $result);
	}

	public function tkk4Group(): void
	{
		$user   = $this->requireGroupReports();
		if ($user === null) return;
		$wg     = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk4Group((int)$wg['id'], $year, $search, $page, 20);
		$baseUrl = '?name=tkk4&file=tabainsentgroup&category=' . (int)$user['id'] . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('group_reports/tkk4_group', [
			'groupName' => (string)$wg['category_name'],
			'year'      => $year,
			'search'    => $search,
			'baseUrl'   => $baseUrl,
		] + $result);
	}

	public function tkk3Group(): void
	{
		$user   = $this->requireGroupReports();
		if ($user === null) return;
		$wg     = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk3Group((string)$wg['category_name'], $search, $page, 20);
		$baseUrl = '?name=tkk3&file=tabaingroup&op=tkk3_group' . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('group_reports/tkk3_group', [
			'groupName' => (string)$wg['category_name'],
			'search'    => $search,
			'baseUrl'   => $baseUrl,
		] + $result);
	}

	public function tkk8Group(): void
	{
		$user   = $this->requireGroupReports();
		if ($user === null) return;
		$wg     = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getTkk8Group((string)$wg['category_name'], $year, $search, $page, 20);
		$baseUrl = '?name=tkk8&file=tabaingroup&op=tkk8_read' . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('group_reports/tkk8_group', [
			'groupName' => (string)$wg['category_name'],
			'year'      => $year,
			'search'    => $search,
			'baseUrl'   => $baseUrl,
		] + $result);
	}

	public function kamsangGroup(): void
	{
		$user   = $this->requireGroupReports();
		if ($user === null) return;
		$wg     = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$year   = Security::activeYearName();
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? 1, 1));

		$result  = $this->model->getKamsangGroup((string)$wg['category_name'], $year, $search, $page, 20);
		$baseUrl = '?name=kamsang&file=kamsanggroup&op=kamsang_read&category=' . (int)$user['id'] . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('group_reports/kamsang_group', [
			'groupName'  => (string)$wg['category_name'],
			'year'       => $year,
			'search'     => $search,
			'baseUrl'    => $baseUrl,
			'dataDir'    => Security::dataDir(),
			'isReadonly' => Security::isReadonlyYear(),
		] + $result);
	}

	public function approvalGroup(): void
	{
		$user   = $this->requireGroupReports();
		if ($user === null) return;
		$wg     = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$search = Security::safeStr($_REQUEST['search'] ?? '', 120);
		$page   = max(1, Security::safeInt($_GET['page'] ?? ($_GET['Page'] ?? 1), 1));

		$result  = $this->model->getApprovalGroup((int)$wg['id'], $search, $page, 20);
		$baseUrl = '?name=approval&file=tabainratchakangroup&op=approval_read&category=' . (int)$user['id'] . ($search !== '' ? '&search=' . urlencode($search) : '');

		$this->render('group_reports/approval_group', [
			'groupName' => (string)$wg['category_name'],
			'search'    => $search,
			'baseUrl'   => $baseUrl,
		] + $result);
	}

	public function tkk6Group(): void
	{
		$user = $this->requireGroupReports();
		if ($user === null) return;
		$wg   = $this->model->getWorkgroup((int)($user['working'] ?? 0));
		$res  = $this->model->getTkk6GroupStats((int)$wg['id']);

		$this->render('group_reports/tkk6_group', [
			'groupName' => (string)$wg['category_name'],
			'yearla'    => $res['yearla'],
			'rows'      => $res['rows'],
		]);
	}
}
