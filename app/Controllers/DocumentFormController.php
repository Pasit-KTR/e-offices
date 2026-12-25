<?php
namespace App\Controllers;

use App\Core\Controller;
use App\Core\Security;
use App\Models\DocumentFormModel;

class DocumentFormController extends Controller
{
	private DocumentFormModel $model;

	public function __construct()
	{
		$this->model = new DocumentFormModel();
	}

	/**
	 * ตรวจโหมดเลขาบันทึกในนาม ผอ.เขต (?for_director=1)
	 * @return array|null คืนค่า $proxy (หรือ null หากไม่มีสิทธิ์/ไม่พบ ผอ.เขต ซึ่งแสดงแจ้งเตือนแล้ว)
	 */
	private function resolveDirectorProxy(string $moduleLabel): ?array
	{
		require_once dirname(__DIR__, 2) . '/includes/director_proxy.in.php';
		$proxy = mo_proxy_resolve_actor($GLOBALS['db']);
		if (!empty($proxy['requested']) && empty($proxy['active'])) {
			mo_proxy_render_banner($proxy, $moduleLabel);
			return null;
		}
		return $proxy;
	}

	public function tkk4AddTabain(): void
	{
		$user = Security::requireUser();
		$year = Security::activeYearName();
		$uid  = (int)($user['id'] ?? 0);
		$isTurakan = ((string)($user['work'] ?? '') === '7' || (string)($user['turakan'] ?? '') === '7');
		$error = '';

		$schoolGroups = $this->model->getSchoolsGroupedByAmp();
		$externalAgencies = $this->model->getExternalAgencies();
		$schoolMap = [];
		foreach ($schoolGroups as $grp) {
			foreach ($grp['schools'] as $sch) {
				$schoolMap[(int)$sch['id']] = (string)$sch['name'];
			}
		}

		$destMode = Security::safeStr($_POST['DEST_MODE'] ?? 'internal', 20);
		if ($destMode !== 'external' && $destMode !== 'internal') {
			$destMode = 'internal';
		}
		$extSelect = Security::safeStr($_POST['GROUP_SKA_SELECT'] ?? '', 80);
		$extOtherText = Security::safeStr($_POST['GROUP_SKA_TEXT'] ?? ($_POST['GROUP_SKA'] ?? ''), 80);
		$extEntries = [];
		if (isset($_POST['GROUP_SKA_SELECT_LIST']) && is_array($_POST['GROUP_SKA_SELECT_LIST'])) {
			$txtList = (isset($_POST['GROUP_SKA_TEXT_LIST']) && is_array($_POST['GROUP_SKA_TEXT_LIST'])) ? $_POST['GROUP_SKA_TEXT_LIST'] : [];
			foreach ($_POST['GROUP_SKA_SELECT_LIST'] as $idx => $selVal) {
				$s = Security::safeStr($selVal, 80);
				$t = Security::safeStr($txtList[$idx] ?? '', 80);
				$extEntries[] = ['select' => $s, 'text' => $t];
			}
		} else {
			$extEntries[] = ['select' => $extSelect, 'text' => $extOtherText];
		}
		if (empty($extEntries)) {
			$extEntries[] = ['select' => '', 'text' => ''];
		}
		$selectedSchoolIds = [];
		if (isset($_POST['SCHOOL_IDS']) && is_array($_POST['SCHOOL_IDS'])) {
			foreach ($_POST['SCHOOL_IDS'] as $sid) {
				$sidInt = (int)$sid;
				if ($sidInt > 0 && isset($schoolMap[$sidInt])) {
					$selectedSchoolIds[$sidInt] = $sidInt;
				}
			}
		}

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$topic       = Security::safeStr($_POST['TOPIC'] ?? '', 255);
				$date        = Security::safeDate($_POST['DATE'] ?? '');
				$kom         = (int)($user['working'] ?? 0); // ใช้กลุ่มงานของผู้ส่งโดยอัตโนมัติ
				$praphet     = Security::safeInt($_POST['PRAPHET'] ?? 1, 1);
				if ($praphet < 1 || $praphet > 4) $praphet = 1;
				$secretLevel = Security::safeStr($_POST['SECRET_LEVEL'] ?? 'ไม่ลับ', 20);
				$isSecret    = in_array($secretLevel, ['ลับ', 'ลับมาก', 'ลับที่สุด'], true);
				$canSecret   = !empty($_SESSION['admin_user'])
					|| !function_exists('mo_role_can')
					|| mo_role_can($user, 'secret_docs')
					|| (string)($user['work'] ?? '') === '17'
					|| (string)($user['lab'] ?? '') === '17';
				$tab         = !empty($_POST['TAB']) ? 'ว' : '';
				$catOwner    = $isTurakan ? Security::safeInt($_POST['CAT'] ?? $uid, $uid) : $uid;

				$groupSka = '';
				if ($destMode === 'internal') {
					$totalSchools = count($schoolMap);
					$selCount = count($selectedSchoolIds);
					if ($selCount > 0) {
						if ($totalSchools > 0 && $selCount >= $totalSchools) {
							$groupSka = 'โรงเรียนในสังกัดทุกแห่ง (' . $selCount . ' แห่ง)';
						} else {
							$names = [];
							foreach ($selectedSchoolIds as $sid) {
								$names[] = $schoolMap[$sid];
							}
							$joined = implode(', ', $names);
							if (mb_strlen($joined, 'UTF-8') <= 80) {
								$groupSka = $joined;
							} else {
								$suffix = ' และอีก ' . ($selCount - 1) . ' แห่ง';
								$maxFirst = max(10, 80 - mb_strlen($suffix, 'UTF-8'));
								$groupSka = mb_substr($names[0], 0, $maxFirst, 'UTF-8') . $suffix;
							}
						}
					}
				} else {
					$extNames = [];
					foreach ($extEntries as $entry) {
						$name = ($entry['select'] === '__other__' || $entry['select'] === '')
							? $entry['text']
							: $entry['select'];
						$name = trim($name);
						if ($name !== '' && !in_array($name, $extNames, true)) {
							$extNames[] = $name;
						}
					}
					if (!empty($extNames)) {
						$joinedExt = implode(', ', $extNames);
						if (mb_strlen($joinedExt, 'UTF-8') <= 80) {
							$groupSka = $joinedExt;
						} else {
							$suffix = ' และอีก ' . (count($extNames) - 1) . ' แห่ง';
							$maxFirst = max(10, 80 - mb_strlen($suffix, 'UTF-8'));
							$groupSka = mb_substr($extNames[0], 0, $maxFirst, 'UTF-8') . $suffix;
						}
					}
				}

				if ($isSecret && !$canSecret) {
					$error = 'คุณไม่มีสิทธิ์ออกเลขส่งหนังสือลับ กรุณาเลือกชั้นความลับเป็น "ไม่ลับ"';
				} elseif ($topic === '') {
					$error = 'กรุณากรอกเรื่องให้ครบถ้วน';
				} elseif ($destMode === 'internal' && empty($selectedSchoolIds)) {
					$error = 'กรุณาเลือกโรงเรียนในสังกัดอย่างน้อย 1 แห่ง';
				} elseif ($groupSka === '') {
					$error = 'กรุณาเลือกหรือระบุชื่อหน่วยงานปลายทาง';
				} else {
					try {
						if ($isSecret) {
							$sentTopic = '[' . $secretLevel . '] ' . $topic;
							$tabPrefix = (defined('WEB_ADDRESS') ? (string)WEB_ADDRESS : '') . $tab;
							$nextSecretNo = $this->model->createSecretSentNumber([
								'year'    => $year,
								'praphet' => $praphet,
								'tabain'  => $tabPrefix,
								'date'    => $date,
								'topic'   => mb_substr($sentTopic, 0, 255, 'UTF-8'),
								'kom'     => $groupSka, // บันทึกชื่อหน่วยงานปลายทางเก็บไว้ในทะเบียนส่งหนังสือลับเท่านั้น (ไม่ส่งเข้ากล่องโรงเรียน)
								'cat'     => $catOwner > 0 ? $catOwner : $uid,
								'posted'  => (string)($user['category_name'] ?? $uid),
							]);
							$this->renderResult(
								'ออกเลขส่งหนังสือลับเรียบร้อยแล้ว (เลขที่ ' . $tabPrefix . $nextSecretNo . ')',
								'?name=sent&scope=person',
								'success',
								1,
								$sentTopic
							);
							return;
						}
						$targetSchoolsCsv = ($destMode === 'internal' && !empty($selectedSchoolIds))
							? (',' . implode(',', array_values($selectedSchoolIds)) . ',')
							: ',0,';
						$this->model->createTkk4Number([
							'year'           => $year,
							'category'       => $uid,
							'cat'            => $catOwner > 0 ? $catOwner : $uid,
							'praphet'        => $praphet,
							'tabain'         => defined('WEB_ADDRESS') ? (string)WEB_ADDRESS : '',
							'date'           => $date,
							'tab'            => $tab,
							'topic'          => $topic,
							'kom'            => $kom,
							'group_ska'      => $groupSka,
							'target_schools' => $targetSchoolsCsv,
							'posted'         => $uid,
						]);
						$this->renderResult('ออกเลขส่งหนังสือภายนอกเรียบร้อยแล้ว', '?name=tkk4&file=index2&op=tkk4_add&category=' . $uid, 'success', 1, $topic);
						return;
					} catch (\Throwable $e) {
						error_log('[DocumentFormController::tkk4AddTabain] ' . $e->getMessage());
						$error = 'ไม่สามารถบันทึกออกเลขส่งหนังสือได้: ' . $e->getMessage();
					}
				}
			}
		}

		$this->render('forms/tkk4_addtabain', [
			'user'              => $user,
			'year'              => $year,
			'isTurakan'         => $isTurakan,
			'workgroups'        => $this->model->getWorkgroups(),
			'groupUsers'        => $isTurakan ? $this->model->getGroupUsers((int)($user['working'] ?? 0)) : [],
			'schoolGroups'      => $schoolGroups,
			'externalAgencies'  => $externalAgencies,
			'totalSchools'      => count($schoolMap),
			'destMode'          => $destMode,
			'extSelect'         => $extSelect,
			'extOtherText'      => $extOtherText,
			'extEntries'        => $extEntries,
			'selectedSchoolIds' => $selectedSchoolIds,
			'error'             => $error,
			'webAddress'        => defined('WEB_ADDRESS') ? (string)WEB_ADDRESS : '',
		]);
	}

	public function kamsangAddTabain(): void
	{
		$user = Security::requireUser();
		$year = Security::activeYearName();
		$uid  = (int)($user['id'] ?? 0);
		$error = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$topic       = Security::safeStr($_POST['TOPIC'] ?? '', 255);
				$date        = Security::safeDate($_POST['DATE'] ?? '');
				$date1       = Security::safeDate($_POST['DATE1'] ?? '');
				$secretLevel = Security::safeStr($_POST['SECRET_LEVEL'] ?? 'ไม่ลับ', 20);
				$isSecret    = in_array($secretLevel, ['ลับ', 'ลับมาก', 'ลับที่สุด'], true);
				$canSecret   = !empty($_SESSION['admin_user'])
					|| !function_exists('mo_role_can')
					|| mo_role_can($user, 'secret_docs')
					|| (string)($user['work'] ?? '') === '17'
					|| (string)($user['lab'] ?? '') === '17';

				// ใช้กลุ่มงานของผู้ออกเลขคำสั่งโดยอัตโนมัติ
				$myWgId = (int)($user['working'] ?? 0);
				$myWgRows = $myWgId > 0 ? $this->model->getWorkgroups($myWgId) : [];
				$kom = !empty($myWgRows[0]['category_name']) ? (string)$myWgRows[0]['category_name'] : '';

				if ($isSecret && !$canSecret) {
					$error = 'คุณไม่มีสิทธิ์ออกเลขคำสั่งลับ กรุณาเลือกชั้นความลับเป็น "ไม่ลับ"';
				} elseif ($topic === '') {
					$error = 'กรุณากรอกชื่อเรื่องคำสั่งให้ครบถ้วน';
				} else {
					if ($isSecret) {
						$sangTopic = '[' . $secretLevel . '] ' . $topic;
						$nextNo = $this->model->createSecretKamsangNumber([
							'year'   => $year,
							'cate'   => $uid,
							'topic'  => mb_substr($sangTopic, 0, 255, 'UTF-8'),
							'date'   => $date,
							'date1'  => $date1,
							'posted' => (string)($user['category_name'] ?? ''),
						]);
						$this->renderResult(
							'ออกเลขคำสั่งลับเรียบร้อยแล้ว (คำสั่งที่ ' . $nextNo . '/' . $year . ')',
							'?name=sang&scope=person',
							'success',
							1,
							$sangTopic
						);
						return;
					}
					$this->model->createKamsangNumber([
						'year'     => $year,
						'category' => $uid,
						'cate'     => $uid,
						'topic'    => $topic,
						'date'     => $date,
						'date1'    => $date1,
						'kom'      => $kom,
						'posted'   => (string)($user['category_name'] ?? ''),
					]);
					$this->renderResult('ออกเลขคำสั่งเรียบร้อยแล้ว', '?name=kamsang&file=index2&op=kamsang_read', 'success', 1, $topic);
					return;
				}
			}
		}

		$myWgs = $this->model->getWorkgroups((int)($user['working'] ?? 0));
		if (empty($myWgs)) {
			$myWgs = $this->model->getWorkgroups();
		}

		$this->render('forms/kamsang_addtabain', [
			'user'       => $user,
			'year'       => $year,
			'workgroups' => $myWgs,
			'error'      => $error,
		]);
	}

	public function publishAdd(): void
	{
		$user = Security::requireUser();
		$year = Security::activeYearName();
		$uid  = (int)($user['id'] ?? 0);
		$error = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$topic = Security::safeStr($_POST['TOPIC'] ?? '', 500);
				$date  = Security::safeDate($_POST['DATE'] ?? '');
				if ($topic === '') {
					$error = 'กรุณากรอกชื่อเรื่องประกาศ';
				} else {
					$up1 = Security::handleUpload('files1', 'publish');
					$up2 = Security::handleUpload('files2', 'publish');
					$up3 = Security::handleUpload('files3', 'publish');
					$up4 = Security::handleUpload('files4', 'publish');
					foreach ([$up1, $up2, $up3, $up4] as $u) {
						if (!$u['ok']) {
							$error = $u['error'];
							break;
						}
					}
					if ($error === '') {
						$this->model->createPublish([
							'yearpublish' => $year,
							'topic'       => $topic,
							'date'        => $date,
							'posted'      => $uid,
							'full_text'   => $up1['filename'],
							'full_texts'  => $up2['filename'],
							'full_textu'  => $up3['filename'],
							'full_texto'  => $up4['filename'],
						]);
						$this->renderResult('บันทึกประกาศเรียบร้อยแล้ว', '?name=publish&file=tabainpublish', 'success', 1, $topic);
						return;
					}
				}
			}
		}

		$this->render('forms/publish_add', [
			'user'  => $user,
			'year'  => $year,
			'error' => $error,
		]);
	}

	public function numberAddTabain(): void
	{
		$user    = Security::requireUser();
		$year    = Security::activeYearName();
		$uid     = (int)($user['id'] ?? 0);
		$nextNum = $this->model->getNextCertificateNumber($year);
		$error   = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$num1  = $nextNum;
				$num2  = Security::safeInt($_POST['NUMBER2'] ?? 0);
				$topic = Security::safeStr($_POST['TOPIC'] ?? '', 500);
				$kom   = Security::safeStr($_POST['KOM'] ?? '', 255);

				if ($num2 < $num1) {
					$error = 'ลำดับสุดท้ายต้องมากกว่าหรือเท่ากับลำดับเริ่มต้น (' . $num1 . ')';
				} elseif ($topic === '' || $kom === '') {
					$error = 'กรุณากรอกเรื่องและเลือกกลุ่มงานผู้ขอให้ครบถ้วน';
				} elseif ($this->model->certificateNumberExists($year, $num2)) {
					$error = 'ช่วงเลขเกียรติบัตรนี้ถูกใช้งานในระบบแล้ว กรุณาตรวจสอบอีกครั้ง';
				} else {
					$up = Security::handleUpload('files1', 'number');
					if (!$up['ok']) {
						$error = $up['error'];
					} else {
						$this->model->createCertificateNumber([
							'number1'   => $num1,
							'number2'   => $num2,
							'category'  => $uid,
							'year'      => $year,
							'topic'     => $topic,
							'kom'       => $kom,
							'full_text' => $up['filename'],
							'posted'    => (string)($user['category_name'] ?? ''),
						]);
						$this->renderResult(
							'ออกเลขเกียรติบัตรเรียบร้อยแล้ว (' . $num1 . ' - ' . $num2 . ')',
							'?name=number&file=index2&op=number_add&category=' . $uid,
							'success',
							1,
							$topic
						);
						return;
					}
				}
			}
		}

		$this->render('forms/number_addtabain', [
			'user'       => $user,
			'year'       => $year,
			'nextNum'    => $nextNum,
			'workgroups' => $this->model->getWorkgroups(),
			'error'      => $error,
		]);
	}

	public function numbookAddTabain(): void
	{
		$user  = Security::requireUser();
		$year  = Security::activeYearName();
		$uid   = (int)($user['id'] ?? 0);
		$error = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$topic = Security::safeStr($_POST['TOPIC'] ?? '', 500);
				$kom   = Security::safeStr($_POST['KOM'] ?? '', 255);
				if ($topic === '' || $kom === '') {
					$error = 'กรุณากรอกเรื่องและเลือกกลุ่มงานผู้ขอให้ครบถ้วน';
				} else {
					$up = Security::handleUpload('files1', 'numbook');
					if (!$up['ok']) {
						$error = $up['error'];
					} else {
						$this->model->createNumbook([
							'category'  => $uid,
							'year'      => $year,
							'topic'     => $topic,
							'kom'       => $kom,
							'posted'    => (string)($user['category_name'] ?? ''),
							'full_text' => $up['filename'],
						]);
						$this->renderResult('ออกเลขลำดับเอกสารเรียบร้อยแล้ว', '?name=numbook&file=index2&op=numbook_add&category=' . $uid, 'success', 1, $topic);
						return;
					}
				}
			}
		}

		$this->render('forms/numbook_addtabain', [
			'user'       => $user,
			'year'       => $year,
			'workgroups' => $this->model->getWorkgroups(),
			'error'      => $error,
		]);
	}

	public function tkk3AddBook(): void
	{
		$this->handleCircularForm('tkk3', TB_TKK3, 'tkk3', 'tkk3text', '📨 ส่งหนังสือเวียนภายใน', '?name=tkk3&file=bookperson');
	}

	public function tkk8AddBook(): void
	{
		$user   = Security::requireUser();
		$year   = Security::activeYearName();
		$uid    = (int)($user['id'] ?? 0);
		$myWgs  = $this->model->getWorkgroups((int)($user['working'] ?? 0));
		$wgName = !empty($myWgs[0]['category_name']) ? (string)$myWgs[0]['category_name'] : '';
		$error  = '';

		$schoolGroups = $this->model->getSchoolsGroupedByAmp();
		$schoolMap = [];
		foreach ($schoolGroups as $grp) {
			foreach ($grp['schools'] as $sch) {
				$schoolMap[(int)$sch['id']] = (string)$sch['name'];
			}
		}

		$selectedIds = [];
		if (isset($_POST['CATEGORY']) && is_array($_POST['CATEGORY'])) {
			foreach ($_POST['CATEGORY'] as $sid) {
				$i = (int)$sid;
				if ($i > 0 && isset($schoolMap[$i])) {
					$selectedIds[$i] = $i;
				}
			}
		}

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถส่งเอกสารได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$topic  = Security::safeStr($_POST['TOPIC'] ?? '', 500);
				$detail = trim((string)($_POST['DETAIL'] ?? ''));

				if ($topic === '') {
					$error = 'กรุณากรอกชื่อเรื่อง';
				} elseif (empty($selectedIds)) {
					$error = 'กรุณาเลือกโรงเรียนปลายทางอย่างน้อย 1 แห่ง';
				} else {
					$u1 = Security::handleUpload('files1', 'tkk8');
					$u2 = Security::handleUpload('files2', 'tkk8');
					$u3 = Security::handleUpload('files3', 'tkk8');
					$u4 = Security::handleUpload('files4', 'tkk8');
					foreach ([$u1, $u2, $u3, $u4] as $u) {
						if (!$u['ok']) {
							$error = $u['error'];
							break;
						}
					}
					if ($error === '') {
						$this->model->createCircularDoc(TB_TKK8, 'tkk8text', [
							'year'       => $year,
							'recipients' => array_values($selectedIds),
							'cat'        => $uid,
							'topic'      => $topic,
							'namecom'    => $wgName,
							'posted'     => (string)($user['category_name'] ?? ''),
							'detail'     => $detail,
							'full_text'  => $u1['filename'],
							'full_texts' => $u2['filename'],
							'full_textu' => $u3['filename'],
							'full_texto' => $u4['filename'],
						]);
						$this->renderResult(
							'ส่งหนังสือเวียนไปยังโรงเรียนเรียบร้อยแล้ว (' . count($selectedIds) . ' แห่ง)',
							'?name=tkk8&file=bookperson&category=' . $uid,
							'success',
							1,
							$topic
						);
						return;
					}
				}
			}
		}

		$this->render('forms/circular_schools_addbook', [
			'user'         => $user,
			'year'         => $year,
			'wgName'       => $wgName,
			'schoolGroups' => $schoolGroups,
			'selectedIds'  => $selectedIds,
			'error'        => $error,
		]);
	}

	public function tkk9AddBook(): void
	{
		$this->handleCircularForm('tkk9', TB_TKK9, 'tkk9', 'tkk9text', '📄 ส่งเอกสารส่วนบุคคล', '?name=tkk9&file=bookperson');
	}

	private function handleCircularForm(string $mod, string $table, string $uploadSub, string $textSub, string $title, string $afterUrl): void
	{
		$user   = Security::requireUser();
		$year   = Security::activeYearName();
		$uid    = (int)($user['id'] ?? 0);
		$myWgs  = $this->model->getWorkgroups((int)($user['working'] ?? 0));
		$wgName = !empty($myWgs[0]['category_name']) ? (string)$myWgs[0]['category_name'] : '';
		$error  = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถส่งเอกสารได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$topic      = Security::safeStr($_POST['TOPIC'] ?? '', 500);
				$detail     = trim((string)($_POST['DETAIL'] ?? ''));
				$rawRecips  = isset($_POST['CATEGORY']) && is_array($_POST['CATEGORY']) ? $_POST['CATEGORY'] : [];
				$recipients = [];
				foreach ($rawRecips as $rid) {
					$i = (int)$rid;
					if ($i > 0) $recipients[$i] = $i;
				}
				if ($topic === '') {
					$error = 'กรุณากรอกชื่อเรื่อง';
				} elseif (empty($recipients)) {
					$error = 'กรุณาเลือกผู้รับอย่างน้อย 1 คน';
				} else {
					$u1 = Security::handleUpload('files1', $uploadSub);
					$u2 = Security::handleUpload('files2', $uploadSub);
					$u3 = Security::handleUpload('files3', $uploadSub);
					$u4 = Security::handleUpload('files4', $uploadSub);
					foreach ([$u1, $u2, $u3, $u4] as $u) {
						if (!$u['ok']) {
							$error = $u['error'];
							break;
						}
					}
					if ($error === '') {
						$newId = $this->model->createCircularDoc($table, $textSub, [
							'year'       => $year,
							'recipients' => array_values($recipients),
							'cat'        => $uid,
							'topic'      => $topic,
							'namecom'    => $wgName,
							'posted'     => (string)($user['category_name'] ?? ''),
							'detail'     => $detail,
							'full_text'  => $u1['filename'],
							'full_texts' => $u2['filename'],
							'full_textu' => $u3['filename'],
							'full_texto' => $u4['filename'],
						]);
						if ($mod === 'tkk3' && $newId > 0 && !empty($_POST['ref_items']) && is_array($_POST['ref_items']) && function_exists('mo_tkk3_refs_save')) {
							mo_tkk3_refs_save($newId, $_POST['ref_items']);
						}
						$this->renderResult('ส่งเอกสารเรียบร้อยแล้ว (' . count($recipients) . ' คน)', $afterUrl . '&category=' . $uid, 'success', 1, $topic);
						return;
					}
				}
			}
		}

		$this->render('forms/circular_addbook', [
			'mod'    => $mod,
			'title'  => $title,
			'user'   => $user,
			'year'   => $year,
			'wgName' => $wgName,
			'groups' => $this->model->getRecipientsGrouped(),
			'error'  => $error,
		]);
	}

	public function approvalAdd(): void
	{
		$user  = Security::requireUser();
		$proxy = $this->resolveDirectorProxy('ไปราชการ');
		if ($proxy === null) return;
		if (!empty($proxy['active'])) {
			$user = $proxy['director'];
		}
		$year  = Security::activeYearName();
		$uid   = (int)($user['id'] ?? 0);
		$cars  = $this->model->getTabainCars();
		$drivers = $this->model->getCarDrivers();
		$groups = $this->model->getRecipientsGrouped();
		$myWgs = $this->model->getWorkgroups((int)($user['working'] ?? 0));
		$defaultKom = !empty($myWgs[0]['category_name']) ? (string)$myWgs[0]['category_name'] : '';
		if (!empty($proxy['active'])) {
			$officeFull = trim(strip_tags(defined('WEB_TITLE') ? (string)WEB_TITLE : ''));
			if ($officeFull !== '') {
				$defaultKom = $officeFull;
			}
		}
		$error = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$rachakan = Security::safeStr($_POST['RACHAKAN'] ?? '', 500);
				$na       = Security::safeStr($_POST['NA'] ?? '', 300);
				$date     = Security::safeDate($_POST['DATE'] ?? '');
				$date1    = Security::safeDate($_POST['DATE1'] ?? '');
				$day3     = Security::safeStr($_POST['DAY3'] ?? '', 20);
				$pahanaRaw  = Security::safeStr($_POST['PAHANA'] ?? '', 120);
				$pahana     = ($pahanaRaw === '__OTHER__') ? '' : $pahanaRaw;
				$ao         = ($pahanaRaw === '__OTHER__') ? Security::safeStr($_POST['AO'] ?? '', 200) : '';
				$money      = Security::safeStr($_POST['MONEY'] ?? '', 40);
				$pramanRaw  = ($money === 'ขอเบิก') ? Security::safeStr($_POST['PRAMAN'] ?? '', 120) : '';
				$praman     = ($pramanRaw === '__OTHER__') ? '' : $pramanRaw;
				$ao2        = ($money === 'ขอเบิก' && $pramanRaw === '__OTHER__') ? Security::safeStr($_POST['AO2'] ?? '', 150) : '';
				$departFrom = ($money === 'ขอเบิก') ? Security::safeStr($_POST['DEPART_FROM'] ?? '', 255) : '';
				$distanceKm = ($money === 'ขอเบิก') ? Security::safeStr($_POST['DISTANCE_KM'] ?? '', 50) : '';

				$isPoolCar        = ($pahana === 'รถยนต์ส่วนกลาง หมายเลขทะเบียน');
				$isPrivateVehicle = ($pahana === 'รถยนต์ส่วนบุคคล หมายเลขทะเบียน');

				$carTabain = Security::safeStr($_POST['CAR_TABAIN'] ?? '', 100);
				$driverSel = Security::safeStr($_POST['DRIVER_SEL'] ?? '', 150);
				$driver    = ($driverSel === '__OTHER__')
					? Security::safeStr($_POST['DRIVER_OTHER'] ?? '', 150)
					: $driverSel;
				$carTime1  = Security::safeStr($_POST['CAR_TIME1'] ?? '08:30', 20);
				$carTime2  = Security::safeStr($_POST['CAR_TIME2'] ?? '16:30', 20);
				$carPay    = Security::safeStr($_POST['CAR_PAY'] ?? 'ส่วนกลาง', 50);

				if ($isPoolCar) {
					$tabain = $carTabain;
				} elseif ($isPrivateVehicle) {
					$tabain = Security::safeStr($_POST['TABAIN'] ?? '', 60);
					if (function_exists('thainumDigit')) {
						$tabain = thainumDigit($tabain);
					}
				} else {
					$tabain = '';
				}

				$persons = [];
				if (isset($_POST['PERSON']) && is_array($_POST['PERSON'])) {
					foreach ($_POST['PERSON'] as $pid) {
						$i = (int)$pid;
						if ($i > 0) $persons[$i] = $i;
					}
				}

				if ($rachakan === '' || $na === '' || $day3 === '') {
					$error = 'กรุณากรอกเรื่องที่ขอไปราชการ สถานที่ และจำนวนวันให้ครบถ้วน';
				} elseif (($date !== '' && $date1 !== '' && $date1 < $date) || (float)$day3 <= 0) {
					$error = 'กรอกวันที่ไม่ถูกต้อง: วันที่สิ้นสุดต้องไม่น้อยกว่าวันที่เริ่มต้น (จำนวนวันต้องมากกว่า 0)';
				} elseif ($pahana === '' && $ao === '') {
					$error = 'กรุณาเลือกยานพาหนะหรือระบุพาหนะอื่น ๆ';
				} elseif ($isPoolCar && $carTabain === '') {
					$error = 'กรุณาเลือกรถยนต์ส่วนกลาง (หมายเลขทะเบียน)';
				} elseif ($isPoolCar && ($carTime1 === '' || $carTime2 === '')) {
					$error = 'กรุณาระบุเวลาไปและเวลากลับสำหรับจองรถยนต์ส่วนกลาง';
				} elseif ($money === '') {
					$error = 'กรุณาเลือกความประสงค์ในการเบิกค่าใช้จ่าย';
				} else {
					if ($isPoolCar) {
						$chkConflict = $this->model->checkCarBookingConflict($carTabain, $driver, $date, $carTime1, $date1, $carTime2);
						if (!$chkConflict['ok']) {
							$error = (string)$chkConflict['message'];
						}
					}

					if ($error === '') {
						$u1 = Security::handleUpload('files1', 'approval');
						$u2 = Security::handleUpload('files2', 'approval');
						if (!$u1['ok']) {
							$error = $u1['error'];
						} elseif (!$u2['ok']) {
							$error = $u2['error'];
						} else {
							$isProxy = !empty($proxy['active']);
							$topic = ($money === 'ขอเบิก' && $isPrivateVehicle && (float)$distanceKm > 0)
								? 'ขออนุมัติไปราชการและขอเบิกค่าชดเชยพาหนะส่วนตัว'
								: 'ขออนุมัติไปราชการ';
							$newApprovalId = $this->model->createApproval([
								'category'    => $uid,
								'year'        => $year,
								'topic'       => $topic,
								'persons'    => array_values($persons),
								'name'       => (string)($user['category_name'] ?? ''),
								'working'    => (int)($user['working'] ?? 0),
								'rachakan'   => $rachakan,
								'na'         => $na,
								'date'       => $date,
								'date1'      => $date1,
								'day3'       => $day3,
								'pahana'      => $pahana,
								'ao'          => $ao,
								'depart_from' => $departFrom,
								'distance_km' => $distanceKm,
								'money'       => $money,
								'praman'     => $praman,
								'ao2'        => $ao2,
								'tabain'     => $tabain,
								'status'     => (string)($user['status'] ?? '1'),
								'cat'        => $uid,
								'full_text'  => $u1['filename'],
								'full_texts' => $u2['filename'],
							]);

							if ($isPoolCar) {
								$nameById = [];
								foreach ($groups as $g) {
									foreach ((array)($g['members'] ?? []) as $m) {
										$mid = (int)($m['id'] ?? 0);
										if ($mid > 0) $nameById[$mid] = (string)($m['name'] ?? '');
									}
								}
								$compNames = [];
								foreach ($persons as $pid) {
									if (!empty($nameById[$pid])) $compNames[] = $nameById[$pid];
								}
								$carPerson = implode(', ', array_unique($compNames));
								$numPassengers = 1 + count($persons);

								$this->model->createCarBooking([
									'year'      => $year,
									'category'  => $isProxy ? 'CAR_POOL' : $uid,
									'date'      => date('Y-m-d'),
									'name'      => (string)($user['category_name'] ?? ''),
									'position'  => (string)($user['posit'] ?? ''),
									'kom'       => $defaultKom,
									'person'    => $carPerson,
									'tabain'    => $carTabain,
									'driver'    => $driver,
									'topic'     => $rachakan,
									'na'        => $na,
									'num'       => (string)$numPassengers,
									'date1'     => $date,
									'time1'     => $carTime1,
									'date2'     => $date1,
									'time2'     => $carTime2,
									'sumday'    => $day3,
									'pay'       => $carPay !== '' ? $carPay : 'ส่วนกลาง',
									'cat'       => $uid,
									'comment1'  => $isProxy ? '3' : 'A',
									'full_text' => '',
								]);
								if ($isProxy) {
									mo_proxy_audit($proxy, 'proxy_car_add', 'จองรถยนต์ส่วนกลางพร้อมคำขอไปราชการ: ' . $rachakan . ' (' . $carTabain . ')');
								}
							}

							if ($isProxy) {
								mo_proxy_audit($proxy, 'proxy_approval_add', 'ขออนุมัติไปราชการ: ' . $rachakan);
							}
							$nextUrl = ($isProxy && $newApprovalId > 0)
								? ('?name=approval&file=sent&op=approval_edit&id=' . $newApprovalId . ($proxy['qs_raw'] ?? '&for_director=1'))
								: ('?name=approval&op=approval_read&category=' . $uid);
							$carTabainDisp = ($carTabain !== '' && function_exists('thainumDigit')) ? thainumDigit($carTabain) : $carTabain;
							$msg = $isProxy
								? ($isPoolCar ? 'บันทึกคำขอไปราชการและจองรถยนต์ส่วนกลาง (' . $carTabainDisp . ') ในนามผู้บริหารแล้ว — กำลังพาไปเลือกผู้อนุมัติ' : 'บันทึกคำขอไปราชการในนามผู้บริหารแล้ว — กำลังพาไปเลือกผู้อนุมัติ')
								: ($isPoolCar ? 'บันทึกคำขออนุญาตไปราชการและจองรถยนต์ส่วนกลาง (' . $carTabainDisp . ') เรียบร้อยแล้ว' : 'บันทึกคำขออนุญาตไปราชการเรียบร้อยแล้ว');
							$this->renderResult(
								$msg,
								$nextUrl,
								'success',
								1,
								$rachakan
							);
							return;
						}
					}
				}
			}
		}

		$this->render('forms/approval_add', [
			'user'           => $user,
			'year'           => $year,
			'groups'         => $groups,
			'cars'           => $cars,
			'drivers'        => $drivers,
			'activeBookings' => $this->model->getActiveCarBookings(),
			'proxy'          => $proxy,
			'error'          => $error,
		]);
	}

	public function tkk6AddSick(): void
	{
		$this->handleLeaveForm([
			'file'           => 'addsick',
			'title'          => '🩺 บันทึกใบลาป่วย',
			'topic'          => 'ขอลาป่วย',
			'la'             => 'ป่วย',
			'comment1'       => '1',
			'reason_label'   => 'ขอลาป่วยเนื่องจาก',
			'reason_req'     => true,
			'file_label'     => '📎 ใบรับรองแพทย์ (ถ้ามี · PDF, รูปภาพ, Word)',
			'show_file'      => true,
			'is_rest'        => false,
		]);
	}

	public function tkk6AddDis(): void
	{
		$this->handleLeaveForm([
			'file'           => 'adddis',
			'title'          => '📝 บันทึกใบลากิจส่วนตัว',
			'topic'          => 'ขอลากิจส่วนตัว',
			'la'             => 'กิจส่วนตัว',
			'comment1'       => '1',
			'reason_label'   => 'ขอลากิจส่วนตัวเนื่องจาก',
			'reason_req'     => true,
			'file_label'     => '📎 เอกสารแนบประกอบการลา (ถ้ามี · PDF, รูปภาพ, Word)',
			'show_file'      => true,
			'is_rest'        => false,
		]);
	}

	public function tkk6AddBirth(): void
	{
		$this->handleLeaveForm([
			'file'           => 'addbirth',
			'title'          => '👶 บันทึกใบลาคลอดบุตร',
			'topic'          => 'ขอลาคลอดบุตร',
			'la'             => 'คลอดบุตร',
			'comment1'       => '1',
			'reason_label'   => 'ขอลาคลอดบุตรเนื่องจาก',
			'reason_req'     => true,
			'file_label'     => '📎 ใบรับรองแพทย์ (ถ้ามี · PDF, รูปภาพ, Word)',
			'show_file'      => true,
			'is_rest'        => false,
		]);
	}

	public function tkk6AddRest(): void
	{
		$file = (strtolower((string)($_GET['file'] ?? '')) === 'addrest2') ? 'addrest2' : 'addrest';
		$this->handleLeaveForm([
			'file'           => $file,
			'title'          => '🏖️ บันทึกใบลาพักผ่อน',
			'topic'          => 'ขอลาพักผ่อน',
			'la'             => 'พักผ่อน',
			'comment1'       => ($file === 'addrest2') ? '2' : 'A',
			'reason_label'   => 'หมายเหตุ / เหตุผล (ถ้ามี)',
			'reason_req'     => false,
			'file_label'     => '',
			'show_file'      => false,
			'is_rest'        => true,
		]);
	}

	private function handleLeaveForm(array $cfg): void
	{
		$user   = Security::requireUser();
		$proxy  = $this->resolveDirectorProxy((string)($cfg['topic'] ?? 'ขออนุญาตลา'));
		if ($proxy === null) return;
		if (!empty($proxy['active'])) {
			$user = $proxy['director'];
		}
		$uid    = (int)($user['id'] ?? 0);
		$yearla = $this->model->getLatestLeaveYear();
		$level  = (int)($user['level'] ?? 0);
		$isSchoolDir = ((int)($user['status'] ?? 0) === 4 || $level === 3);

		$kom = '';
		if ($level === 3) {
			$kom = $this->model->getSchoolName((int)($user['sangkad'] ?? 0));
		} elseif ($level > 6 || ($cfg['is_rest'] && in_array($level, [4, 5], true))) {
			$wgs = $this->model->getWorkgroups((int)($user['working'] ?? 0));
			$kom = !empty($wgs[0]['category_name']) ? (string)$wgs[0]['category_name'] : '';
		}

		$restInfo = $cfg['is_rest'] ? $this->model->getRestEntitlement($uid, $yearla) : null;
		$needDelegate = !empty($cfg['is_rest']) && empty($proxy['active']) && !$isSchoolDir && (($cfg['file'] ?? '') === 'addrest');
		$handoverGroups = [];
		if ($needDelegate) {
			$actorWork = (int)($user['work'] ?? 0);
			$actorWg   = (int)($user['working'] ?? 0);
			$uOrd = function_exists('mo_user_order_sql') ? mo_user_order_sql('', true) : 'id ASC';
			$wOrd = function_exists('mo_workgroup_order_sql') ? mo_workgroup_order_sql() : 'id ASC';
			$pdo  = \App\Core\Database::connection();
			if ($actorWork === 2) {
				$st = $pdo->prepare("SELECT id, category_name, posit FROM " . TB_user . " WHERE work='3' AND status='1' AND id != ? ORDER BY " . $uOrd);
				$st->execute([$uid]);
				$rows = $st->fetchAll() ?: [];
				if (!empty($rows)) {
					$handoverGroups[] = ['label' => 'รองผู้อำนวยการสำนักงาน', 'members' => $rows];
				}
			} else {
				$wgRows = $pdo->query("SELECT id, category_name FROM " . TB_WORKING_CAT . " WHERE status='1' OR status='2' ORDER BY (id=" . $actorWg . ") DESC, " . $wOrd)->fetchAll() ?: [];
				$stMem = $pdo->prepare("SELECT id, category_name, posit FROM " . TB_user . " WHERE working = ? AND status='1' AND id != ? ORDER BY " . $uOrd);
				foreach ($wgRows as $wg) {
					$wgId   = (int)($wg['id'] ?? 0);
					$wgName = trim((string)($wg['category_name'] ?? ''));
					if ($wgId === $actorWg && $wgName !== '') {
						$wgName .= ' (กลุ่มงานของท่าน)';
					}
					$stMem->execute([$wgId, $uid]);
					$mems = $stMem->fetchAll() ?: [];
					if (!empty($mems)) {
						$handoverGroups[] = ['label' => $wgName, 'members' => $mems];
					}
				}
			}
		}
		$error = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกใบลาได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$address    = Security::safeStr($_POST['ADDRESS'] ?? '', 255);
				$date       = Security::safeDate($_POST['DATE'] ?? '');
				$reason     = Security::safeStr($_POST['REASON'] ?? '', 500);
				$delegateId = Security::safeInt($_POST['DELEGATE_ID'] ?? 0);
				$date1      = Security::safeDate($_POST['DATE1'] ?? '');
				$date2      = Security::safeDate($_POST['DATE2'] ?? '');
				$numpoi     = Security::safeStr($_POST['NUMPOI'] ?? '', 20);
				$satanti    = Security::safeStr($_POST['SATANTI'] ?? '', 300);
				$tel        = Security::safeStr($_POST['TEL'] ?? '', 40);

				if ($address === '' || ($cfg['reason_req'] && $reason === '') || $numpoi === '' || $satanti === '' || $tel === '') {
					$error = 'กรุณากรอกข้อมูลให้ครบทุกช่องที่มีเครื่องหมาย *';
				} elseif ($needDelegate && $delegateId <= 0) {
					$error = 'กรุณาเลือกผู้รับมอบหมายงาน (ผู้ปฏิบัติงานแทน)';
				} elseif (($date1 !== '' && $date2 !== '' && $date2 < $date1) || (float)$numpoi <= 0) {
					$error = 'กรอกวันที่ไม่ถูกต้อง: วันที่สิ้นสุดต้องไม่น้อยกว่าวันที่เริ่มต้น (จำนวนวันต้องมากกว่า 0)';
				} else {
					$up = $cfg['show_file'] ? Security::handleUpload('files1', 'tkk6') : ['ok' => true, 'filename' => '', 'error' => ''];
					if (!$up['ok']) {
						$error = $up['error'];
					} else {
						$isProxy        = !empty($proxy['active']);
						$isRestHandover = !empty($cfg['is_rest']) && !$isProxy;
						if ($needDelegate) {
							$saveCategory = (string)$delegateId;
							$saveComment1 = 'B';
							$reason       = (string)$delegateId;
						} elseif ($isRestHandover && !$isSchoolDir) {
							$saveCategory = (string)$uid;
							$saveComment1 = (string)($cfg['comment1'] ?? '2');
						} else {
							$saveCategory = $isSchoolDir ? 'LA_SCH' : 'LA_POOL';
							$saveComment1 = !empty($cfg['is_rest']) ? '4' : '3';
						}

						$this->model->createLeave([
							'category'  => $saveCategory,
							'yearla'    => $yearla,
							'address'   => $address,
							'date'      => $date,
							'topic'     => $cfg['topic'],
							'name'      => (string)($user['category_name'] ?? ''),
							'position'  => (string)($user['posit'] ?? ''),
							'kom'       => $kom,
							'la'        => $cfg['la'],
							'numpoi'    => $numpoi,
							'date1'     => $date1,
							'date2'     => $date2,
							'reason'    => $reason,
							'satanti'   => $satanti,
							'tel'       => $tel,
							'comment1'  => $saveComment1,
							'cat'       => $uid,
							'full_text' => $up['filename'],
						]);
						if ($isProxy) {
							mo_proxy_audit($proxy, 'proxy_leave_add', $cfg['topic'] . ' (' . $date1 . ' - ' . $date2 . ')');
						}
						if ($isProxy) {
							$resultMsg = 'บันทึก' . $cfg['topic'] . 'ในนามผู้บริหารเรียบร้อยแล้ว';
							$resultUrl = '?name=tkk6&file=from&op=tkk6_add' . ($proxy['qs_raw'] ?? '&for_director=1');
						} elseif ($needDelegate) {
							$resultMsg = 'บันทึกใบลาพักผ่อนและนำส่งผู้รับมอบหมายงานเรียบร้อยแล้ว';
							$resultUrl = '?name=tkk6&file=sentline&op=tkk6_read&category=' . $uid;
						} elseif ($isRestHandover && !$isSchoolDir) {
							$resultMsg = 'บันทึกใบลาพักผ่อนเรียบร้อยแล้ว กรุณาดำเนินการเสนอแฟ้มการลา';
							$resultUrl = '?name=tkk6&op=tkk6_read&category=' . $uid;
						} elseif ($isSchoolDir) {
							$resultMsg = 'บันทึกและนำส่งเจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา) (' . $cfg['topic'] . ') เรียบร้อยแล้ว';
							$resultUrl = '?name=tkk6&file=myla2&category=' . $uid;
						} else {
							$resultMsg = 'บันทึกและนำส่งเจ้าหน้าที่วันลา (' . $cfg['topic'] . ') เรียบร้อยแล้ว';
							$resultUrl = '?name=tkk6&file=sentline&op=tkk6_read&category=' . $uid;
						}
						$this->renderResult(
							$resultMsg,
							$resultUrl,
							'success',
							1,
							$cfg['topic'] . ' ' . $numpoi . ' วัน (' . $date1 . ' ถึง ' . $date2 . ')'
						);
						return;
					}
				}
			}
		}

		$this->render('forms/tkk6_leave', [
			'cfg'            => $cfg,
			'user'           => $user,
			'yearla'         => $yearla,
			'restInfo'       => $restInfo,
			'needDelegate'   => $needDelegate,
			'handoverGroups' => $handoverGroups,
			'isSchoolDir'    => $isSchoolDir,
			'proxy'          => $proxy,
			'error'          => $error,
		]);
	}

	public function supperAdd(): void
	{
		$user      = Security::requireUser();
		$year      = Security::activeYearName();
		$uid       = (int)($user['id'] ?? 0);
		$schools   = $this->model->getActiveSchools();
		$approvals = $this->model->getUserRecentApprovals($uid, 15);
		$error     = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$topic      = Security::safeStr($_POST['TOPIC'] ?? '', 500);
				$school     = Security::safeStr($_POST['SCHOOL'] ?? '', 255);
				$approvalId = Security::safeInt($_POST['APPROVAL_ID'] ?? 0);
				$detail     = trim((string)($_POST['DETAIL'] ?? ''));

				if ($topic === '') {
					$error = 'กรุณากรอกหัวข้อการนิเทศ';
				} else {
					$this->model->createSupervision([
						'category'    => $uid,
						'year'        => $year,
						'approval_id' => $approvalId > 0 ? (string)$approvalId : '',
						'topic'       => $topic,
						'school'      => $school,
						'laysen'      => $uid . '.jpg',
						'posted'      => $uid,
						'detail'      => $detail,
					]);
					$this->renderResult(
						'บันทึกการนิเทศเรียบร้อยแล้ว',
						'?name=supper&file=indexsent&category=' . $uid,
						'success',
						1,
						$topic
					);
					return;
				}
			}
		}

		$this->render('forms/supper_add', [
			'user'      => $user,
			'year'      => $year,
			'schools'   => $schools,
			'approvals' => $approvals,
			'error'     => $error,
		]);
	}

	public function carAdd(): void
	{
		$user       = Security::requireUser();
		$proxy      = $this->resolveDirectorProxy('จองรถยนต์');
		if ($proxy === null) return;
		if (!empty($proxy['active'])) {
			$user = $proxy['director'];
		}
		$year       = Security::activeYearName();
		$uid        = (int)($user['id'] ?? 0);
		$workgroups = $this->model->getWorkgroups();
		$cars       = $this->model->getTabainCars();
		$drivers    = $this->model->getCarDrivers();
		$groups     = $this->model->getRecipientsGrouped();
		$myWgs      = $this->model->getWorkgroups((int)($user['working'] ?? 0));
		$defaultKom = !empty($myWgs[0]['category_name']) ? (string)$myWgs[0]['category_name'] : '';
		if (!empty($proxy['active'])) {
			$officeFull = trim(strip_tags(defined('WEB_TITLE') ? (string)WEB_TITLE : ''));
			if ($officeFull !== '') {
				$defaultKom = $officeFull;
			}
		}
		$error      = '';

		if ($_SERVER['REQUEST_METHOD'] === 'POST' && ($_GET['action'] ?? '') === 'add') {
			if (Security::isReadonlyYear()) {
				$error = 'ไม่สามารถบันทึกข้อมูลได้เนื่องจากอยู่ในโหมดดูย้อนหลัง';
			} elseif (!Security::verifyCsrf()) {
				$error = 'แบบฟอร์มหมดอายุ กรุณารีเฟรชแล้วลองใหม่อีกครั้ง';
			} else {
				$kom    = Security::safeStr($_POST['KOM'] ?? '', 255);
				$date   = Security::safeDate($_POST['DATE'] ?? '');
				$pList  = [];
				if (isset($_POST['PERSON_NAMES']) && is_array($_POST['PERSON_NAMES'])) {
					foreach ($_POST['PERSON_NAMES'] as $pn) {
						$cleanPn = Security::safeStr($pn, 150);
						if ($cleanPn !== '') $pList[] = $cleanPn;
					}
				}
				$pOther = Security::safeStr($_POST['PERSON_OTHER'] ?? '', 500);
				if ($pOther !== '') $pList[] = $pOther;
				$person = !empty($pList) ? implode(', ', array_unique($pList)) : Security::safeStr($_POST['PERSON'] ?? '', 1000);

				$tabain = Security::safeStr($_POST['TABAIN'] ?? '', 100);
				$driverSel = Security::safeStr($_POST['DRIVER_SEL'] ?? '', 150);
				if ($driverSel === '__OTHER__') {
					$driver = Security::safeStr($_POST['DRIVER_OTHER'] ?? '', 150);
				} else {
					$driver = $driverSel;
				}
				$topic  = Security::safeStr($_POST['TOPIC'] ?? '', 500);
				$na     = Security::safeStr($_POST['NA'] ?? '', 300);
				$num    = Security::safeStr($_POST['NUM'] ?? '', 20);
				$date1  = Security::safeDate($_POST['DATE1'] ?? '');
				$time1  = Security::safeStr($_POST['TIME1'] ?? '', 20);
				$date2  = Security::safeDate($_POST['DATE2'] ?? '');
				$time2  = Security::safeStr($_POST['TIME2'] ?? '', 20);
				$sumday = Security::safeStr($_POST['SUMDAY'] ?? '', 20);
				$pay    = Security::safeStr($_POST['PAY'] ?? '', 50);

				if ($topic === '' || $na === '' || $num === '' || $time1 === '' || $time2 === '' || $sumday === '') {
					$error = 'กรุณากรอกข้อมูลให้ครบทุกช่องที่มีเครื่องหมาย *';
				} else {
					$chkConflict = $this->model->checkCarBookingConflict($tabain, $driver, $date1, $time1, $date2, $time2);
					if (!$chkConflict['ok']) {
						$error = (string)$chkConflict['message'];
					} else {
						$up = Security::handleUpload('files1', 'car');
						if (!$up['ok']) {
							$error = $up['error'];
						} else {
							$isProxy = !empty($proxy['active']);
							$newCarId = $this->model->createCarBooking([
								'year'      => $year,
								'category'  => $isProxy ? 'CAR_POOL' : $uid,
								'date'      => $date,
								'name'      => (string)($user['category_name'] ?? ''),
								'position'  => (string)($user['posit'] ?? ''),
								'kom'       => $isProxy ? $defaultKom : ($kom !== '' ? $kom : $defaultKom),
								'person'    => $person,
								'tabain'    => $tabain,
								'driver'    => $driver,
								'topic'     => $topic,
								'na'        => $na,
								'num'       => $num,
								'date1'     => $date1,
								'time1'     => $time1,
								'date2'     => $date2,
								'time2'     => $time2,
								'sumday'    => $sumday,
								'pay'       => $pay,
								'cat'       => $uid,
								'comment1'  => $isProxy ? '3' : 'A',
								'full_text' => $up['filename'],
							]);
							if ($isProxy) {
								mo_proxy_audit($proxy, 'proxy_car_add', 'จองรถยนต์ (ส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคนอัตโนมัติ): ' . $topic);
							}
							$nextCarUrl = $isProxy
								? 'index.php'
								: ('?name=car&op=car_read&category=' . $uid);
							$this->renderResult(
								$isProxy ? 'บันทึกคำขอจองรถยนต์ในนามผู้บริหาร และส่งถึงเจ้าหน้าที่รับจองรถยนต์ทุกคนโดยอัตโนมัติเรียบร้อยแล้ว' : 'บันทึกคำขอจองรถยนต์เรียบร้อยแล้ว',
								$nextCarUrl,
								'success',
								1,
								$topic . ' (' . $date1 . ' - ' . $date2 . ')'
							);
							return;
						}
					}
				}
			}
		}

		$this->render('forms/car_add', [
			'user'           => $user,
			'year'           => $year,
			'workgroups'     => $workgroups,
			'cars'           => $cars,
			'drivers'        => $drivers,
			'groups'         => $groups,
			'activeBookings' => $this->model->getActiveCarBookings(),
			'defaultKom'     => $defaultKom,
			'prefDate'       => Security::safeStr($_GET['dates'] ?? '', 20),
			'proxy'          => $proxy,
			'error'          => $error,
		]);
	}
}
