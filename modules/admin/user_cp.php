<?php  CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']); //SEC-040: the staff list (national ID numbers) is for admins only ?>
<script type="text/javascript">
function autoTab2(obj,typeCheck){
        if(typeCheck==1){
            var pattern=new String("__-____-____"); // กำหนดรูปแบบในนี้
            var pattern_ex=new String("-"); // กำหนดสัญลักษณ์หรือเครื่องหมายที่ใช้แบ่งในนี้                 
        }
        var returnText=new String("");
        var obj_l=obj.value.length;
        var obj_l2=obj_l-1;
        for(i=0;i<pattern.length;i++){           
            if(obj_l2==i && pattern.charAt(i+1)==pattern_ex){
                returnText+=obj.value+pattern_ex;
                obj.value=returnText;
            }
        }
        if(obj_l>=pattern.length){
            obj.value=obj.value.substr(0,pattern.length);           
        }
}
</script>
<div class="container-xl py-3 px-2 px-md-3">
<?php
//////////////////////////////////////////// แสดงรายชื่อ (แบ่งกลุ่ม + เรียงลำดับในกลุ่มได้)
if(($_GET['op'] ?? '') == ""){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);

	// ตรวจสอบและเพิ่มคอลัมน์ sort_order อัตโนมัติ (รองรับฐานข้อมูลทุกปี)
	$__col_res = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'sort_order'");
	$__has_sort = ($__col_res && $db->fetch($__col_res));
	if (!$__has_sort) {
		@$db->select_query("ALTER TABLE `" . TB_user . "` ADD COLUMN `sort_order` INT NOT NULL DEFAULT 0 AFTER `working`");
		$__col_res2 = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE 'sort_order'");
		$__has_sort = ($__col_res2 && $db->fetch($__col_res2));
	}

	$sort_order_sql = "ORDER BY working ASC, " . mo_user_order_sql('', true);

	$mo_cp_msg = '';
	if ($__has_sort && $_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['mo_sort_action'])) {
		$act_sort = (string)$_POST['mo_sort_action'];
		$wg_id    = intval($_POST['wg_id'] ?? 0);

		if ($act_sort === 'move') {
			$move_uid = intval($_POST['uid'] ?? 0);
			$dir      = ((string)($_POST['dir'] ?? '') === 'up') ? -1 : 1;
			$res_g = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE working='{$wg_id}' AND level>3 AND status!='2' {$sort_order_sql}");
			$g_ids = array();
			while ($res_g && ($gr = $db->fetch($res_g))) {
				$g_ids[] = intval($gr['id']);
			}
			$pos = array_search($move_uid, $g_ids, true);
			if ($pos !== false) {
				$swap = $pos + $dir;
				if ($swap >= 0 && $swap < count($g_ids)) {
					$tmp = $g_ids[$pos];
					$g_ids[$pos] = $g_ids[$swap];
					$g_ids[$swap] = $tmp;
					foreach ($g_ids as $idx => $uid_item) {
						$ord = $idx + 1;
						$db->update_db(TB_user, array('sort_order' => $ord), " id='{$uid_item}' ");
					}
					$mo_cp_msg = 'อัปเดตลำดับบุคลากรในกลุ่มเรียบร้อยแล้ว';
				}
			}
		} elseif ($act_sort === 'save_group' && !empty($_POST['sort_val']) && is_array($_POST['sort_val'])) {
			$pairs = array();
			foreach ($_POST['sort_val'] as $k_uid => $v_ord) {
				$uid_i = intval($k_uid);
				$ord_i = intval($v_ord);
				if ($uid_i > 0) {
					$pairs[] = array('id' => $uid_i, 'ord' => $ord_i);
				}
			}
			usort($pairs, function($a, $b) {
				if ($a['ord'] === $b['ord']) return $a['id'] <=> $b['id'];
				return $a['ord'] <=> $b['ord'];
			});
			foreach ($pairs as $idx => $p) {
				$ord = $idx + 1;
				$db->update_db(TB_user, array('sort_order' => $ord), " id='{$p['id']}' AND working='{$wg_id}' ");
			}
			$mo_cp_msg = 'บันทึกลำดับบุคลากรทั้งกลุ่มเรียบร้อยแล้ว';
		}
	}

	// ดึงชื่อกลุ่มงานและหน้าที่ทั้งหมดครั้งเดียว (เรียงตามลำดับกลุ่มงานใน working_cat)
	$wg_map = array();
	$res_wg = $db->select_query("SELECT id, category_name FROM `" . TB_WORKING_CAT . "` ORDER BY " . mo_workgroup_order_sql());
	while ($res_wg && ($w = $db->fetch($res_wg))) {
		$wg_map[intval($w['id'])] = trim((string)$w['category_name']);
	}
	$work_map = array();
	$res_wk = $db->select_query("SELECT id, category_name FROM `" . TB_WORK_CAT . "`");
	while ($res_wk && ($wk = $db->fetch($res_wk))) {
		$work_map[intval($wk['id'])] = trim((string)$wk['category_name']);
	}

	$search_val = trim((string)($_REQUEST['search'] ?? ''));
	$auth_db_list = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
	$auth_roles_by_un = array();
	if ($auth_db_list !== '' && $auth_db_list !== DB_NAME) {
		$db->connectdb($auth_db_list, DB_USERNAME, DB_PASSWORD);
		$q_ar = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE level>3 AND status!='2'");
		while ($q_ar && ($ar = $db->fetch($q_ar))) {
			$un_k = (string)($ar['username'] ?? '');
			if ($un_k !== '') $auth_roles_by_un[$un_k] = $ar;
		}
		$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
	}
	$res_u = $db->select_query("SELECT * FROM `" . TB_user . "` WHERE level>3 AND status!='2' {$sort_order_sql}");
	require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
	$__list_pt_opts = mo_leave_policy_type_options();
	$__list_pt_cls = array(
		'civil_servant' => 'bg-primary bg-opacity-10 text-primary border border-primary border-opacity-25',
		'gov_employee'  => 'bg-success bg-opacity-10 text-success border border-success border-opacity-25',
		'permanent_emp' => 'bg-info bg-opacity-10 text-info-emphasis border border-info border-opacity-25',
		'temp_emp'      => 'bg-warning bg-opacity-25 text-dark border border-warning',
		'contractor'    => 'bg-secondary bg-opacity-10 text-secondary border',
	);
	$__thai_short_months = array(1=>'ม.ค.',2=>'ก.พ.',3=>'มี.ค.',4=>'เม.ย.',5=>'พ.ค.',6=>'มิ.ย.',7=>'ก.ค.',8=>'ส.ค.',9=>'ก.ย.',10=>'ต.ค.',11=>'พ.ย.',12=>'ธ.ค.');
	$by_wg = array();
	$total_users = 0;
	while ($res_u && ($u = $db->fetch($res_u))) {
		$un_k = (string)($u['username'] ?? '');
		if ($un_k !== '' && isset($auth_roles_by_un[$un_k])) {
			foreach (array('room_mgr', 'driver_mgr', 'saraban', 'raekha', 'la', 'la_school', 'worktime', 'rad', 'car', 'lab', 'odgroup', 'work', 'level', 'personnel_type', 'hire_date') as $rk) {
				if (array_key_exists($rk, $auth_roles_by_un[$un_k])) {
					$u[$rk] = $auth_roles_by_un[$un_k][$rk];
				}
			}
		}
		$wid = intval($u['working'] ?? 0);
		$by_wg[$wid][] = $u;
		$total_users++;
	}

	$groups = array();
	foreach ($wg_map as $wid => $wname) {
		if (empty($by_wg[$wid])) continue;
		$groups[] = array('id' => $wid, 'name' => $wname, 'members' => $by_wg[$wid]);
		unset($by_wg[$wid]);
	}
	if (!empty($by_wg)) {
		$others = array();
		foreach ($by_wg as $list) {
			foreach ($list as $m) $others[] = $m;
		}
		if (!empty($others)) {
			$groups[] = array('id' => 0, 'name' => 'อื่น ๆ / ยังไม่ระบุกลุ่มงาน', 'members' => $others);
		}
	}
?>
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
		<div>
			<h4 class="mb-0 fw-bold text-dark">
				👥 จัดการข้อมูลบุคลากรสำนักงาน
				<span class="badge rounded-pill text-bg-primary align-middle ms-1" id="mo-cp-count"><?= number_format($total_users) ?> คน</span>
			</h4>
			<div class="text-muted small">แบ่งตามกลุ่มงาน · กดปุ่ม ▲ / ▼ หรือกรอกเลขลำดับแล้วกด "บันทึกลำดับ" เพื่อเรียงลำดับคนในกลุ่ม</div>
		</div>
		<div class="d-flex flex-wrap gap-2">
			<a href="?name=admin&amp;file=user_cp&amp;op=user_add" class="btn btn-primary btn-sm fw-semibold">+ เพิ่มผู้ใช้ใหม่</a>
			<a href="?name=admin&amp;file=user_cpstatus2" class="btn btn-outline-secondary btn-sm">จัดการผู้ใช้ในอดีต</a>
			<a href="?name=admin&amp;file=main" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลักผู้ดูแลระบบ</a>
		</div>
	</div>

	<?php if ($mo_cp_msg !== ''): ?>
		<div class="alert alert-success py-2 px-3 small fw-semibold mb-3"><?= htmlspecialchars($mo_cp_msg, ENT_QUOTES, 'UTF-8') ?></div>
	<?php endif; ?>

	<div class="card border-0 shadow-sm mb-3">
		<div class="card-body py-3">
			<div class="row g-2 align-items-center">
				<div class="col-12 col-md-6">
					<input type="search" id="mo-cp-search" class="form-control form-control-sm"
						placeholder="🔍 ค้นหาชื่อผู้ใช้, ชื่อ-นามสกุล, ตำแหน่ง หรือกลุ่มงาน..."
						value="<?= htmlspecialchars($search_val, ENT_QUOTES, 'UTF-8') ?>" oninput="moFilterUserCp()">
				</div>
				<div class="col-12 col-md-4">
					<select id="mo-cp-group" class="form-select form-select-sm" onchange="moFilterUserCp()">
						<option value="">-- แสดงทุกกลุ่มงาน (<?= count($groups) ?> กลุ่ม) --</option>
						<?php foreach ($groups as $g): ?>
							<option value="<?= (int)$g['id'] ?>"><?= htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8') ?> (<?= count($g['members']) ?>)</option>
						<?php endforeach; ?>
					</select>
				</div>
				<div class="col-12 col-md-2 text-md-end">
					<button type="button" class="btn btn-outline-secondary btn-sm w-100" onclick="document.getElementById('mo-cp-search').value='';document.getElementById('mo-cp-group').value='';moFilterUserCp();">ล้างตัวกรอง</button>
				</div>
			</div>
		</div>
	</div>

	<div id="mo-cp-empty" class="card border-0 shadow-sm" style="display:none;">
		<div class="card-body text-center text-muted py-5">ไม่พบรายชื่อบุคลากรที่ตรงกับคำค้นหา</div>
	</div>

	<?php foreach ($groups as $g):
		$gid = (int)$g['id'];
		$gcount = count($g['members']);
	?>
	<div class="card border-0 shadow-sm mb-3 mo-cp-group" id="wg-<?= $gid ?>" data-gid="<?= $gid ?>">
		<div class="card-header bg-light d-flex flex-wrap align-items-center justify-content-between gap-2 py-2 px-3">
			<div class="fw-bold text-primary">
				🏢 <?= htmlspecialchars($g['name'], ENT_QUOTES, 'UTF-8') ?>
				<span class="badge rounded-pill text-bg-light border text-secondary ms-1 mo-cp-gcount"><?= $gcount ?> คน</span>
			</div>
			<?php if ($__has_sort && $gcount > 1): ?>
				<button type="submit" form="moSortGroupForm_<?= $gid ?>" class="btn btn-outline-primary btn-sm py-0 px-2 fw-semibold">💾 บันทึกลำดับกลุ่มนี้</button>
			<?php endif; ?>
		</div>
		<form method="post" action="?name=admin&amp;file=user_cp#wg-<?= $gid ?>" id="moSortGroupForm_<?= $gid ?>">
			<input type="hidden" name="mo_sort_action" value="save_group">
			<input type="hidden" name="wg_id" value="<?= $gid ?>">
		</form>
		<div class="table-responsive">
			<table class="table table-hover align-middle mb-0 small">
				<thead class="table-light border-bottom">
					<tr class="text-secondary">
						<th class="text-center" style="width:128px;">ลำดับ</th>
						<th class="text-center" style="width:52px;">แก้ไข</th>
						<th class="text-center" style="width:76px;">ลายเซ็น</th>
						<th style="width:120px;">ชื่อผู้ใช้</th>
						<th>ชื่อ - นามสกุล / ตำแหน่ง</th>
						<th style="width:210px;">ระดับสิทธิ์ / ปฏิบัติหน้าที่</th>
						<th class="text-center" style="width:58px;">ปิด</th>
					</tr>
				</thead>
				<tbody>
				<?php
				$__list_role_defs = array(
					array('col' => 'odgroup',  'val' => '4',  'label' => 'ผอ.กลุ่ม'),
					array('col' => 'saraban',  'val' => '8',  'label' => 'สารบรรณกลาง'),
					array('col' => 'raekha',   'val' => '9',  'label' => 'เลขานุการ'),
					array('col' => 'la',        'val' => '10', 'label' => 'จนท.วันลา (สำนักงาน) / ลงเวลา', 'alt_col' => 'worktime', 'alt_val' => '18'),
					array('col' => 'la_school', 'val' => '22', 'label' => 'จนท.วันลา (ผอ.สถานศึกษา)'),
					array('col' => 'rad',      'val' => '11', 'label' => 'จนท.ไปราชการ'),
					array('col' => 'car',      'val' => '13', 'label' => 'จนท.จองรถ'),
					array('col' => 'lab',        'val' => '17', 'label' => 'หนังสือลับ'),
					array('col' => 'room_mgr',   'val' => '19', 'label' => 'จัดการห้องประชุม'),
					array('col' => 'driver_mgr', 'val' => '20', 'label' => 'พนักงานขับรถ'),
				);
				foreach ($g['members'] as $idx => $u):
					$uid = intval($u['id']);
					$seq = $idx + 1;
					$work_id = intval($u['work'] ?? 0);
					if ($work_id === 2) {
						$tier_label = 'ผู้อำนวยการ';
						$tier_cls   = 'text-bg-danger';
					} elseif ($work_id === 3) {
						$tier_label = 'รองผู้อำนวยการ';
						$tier_cls   = 'text-bg-warning text-dark';
					} elseif ($work_id === 4) {
						$tier_label = 'ผอ.กลุ่ม';
						$tier_cls   = 'text-bg-primary';
					} elseif ($work_id === 21) {
						$tier_label = 'หัวหน้างาน';
						$tier_cls   = 'text-bg-success';
					} elseif ($work_id === 5 || in_array($work_id, array(7,8,9,10,11,13,14,15,17,18), true)) {
						$tier_label = 'เจ้าหน้าที่สำนักงาน';
						$tier_cls   = 'text-bg-info text-dark';
					} else {
						$tier_label = 'เจ้าหน้าที่ทั่วไป';
						$tier_cls   = 'text-bg-light border text-secondary';
					}
					$extra_badges = array();
					foreach ($__list_role_defs as $__rd) {
						if ($work_id === 4 && $__rd['col'] === 'odgroup') continue;
						$__has_role = ((string)($u[$__rd['col']] ?? '') === $__rd['val'] || (string)$work_id === $__rd['val']);
						if (!$__has_role && !empty($__rd['alt_col'])) {
							$__has_role = ((string)($u[$__rd['alt_col']] ?? '') === $__rd['alt_val'] || (string)$work_id === $__rd['alt_val']);
						}
						if ($__has_role) {
							$extra_badges[] = $__rd['label'];
						}
					}
					$u_pt_key = trim((string)($u['personnel_type'] ?? ''));
					$u_pt_lbl = ($u_pt_key !== '' && isset($__list_pt_opts[$u_pt_key])) ? $__list_pt_opts[$u_pt_key] : '';
					$u_pt_cls = ($u_pt_key !== '' && isset($__list_pt_cls[$u_pt_key])) ? $__list_pt_cls[$u_pt_key] : 'bg-light text-muted border';
					$u_hd_raw = trim((string)($u['hire_date'] ?? ''));
					$u_hd_txt = '';
					if ($u_hd_raw !== '' && $u_hd_raw !== '0000-00-00' && preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $u_hd_raw, $__hm)) {
						$__hd_d = intval($__hm[3]);
						$__hd_m = intval($__hm[2]);
						$__hd_y = intval($__hm[1]) + 543;
						$__hd_svc = mo_leave_policy_service_duration($u_hd_raw);
						$u_hd_txt = $__hd_d . ' ' . ($__thai_short_months[$__hd_m] ?? '') . ' ' . $__hd_y
							. ($__hd_svc['valid'] ? (' (' . $__hd_svc['label'] . ')') : '');
					}
					$sblob = mb_strtolower(
						trim((string)($u['username'] ?? '')) . ' ' .
						trim((string)($u['category_name'] ?? '')) . ' ' .
						$u_pt_lbl . ' ' .
						trim((string)($u['posit'] ?? '')) . ' ' .
						$u_hd_txt . ' ' .
						$g['name'] . ' ' . $tier_label . ' ' . implode(' ', $extra_badges),
						'UTF-8'
					);
				?>
					<tr class="mo-cp-row" data-search="<?= htmlspecialchars($sblob, ENT_QUOTES, 'UTF-8') ?>">
						<td class="text-center text-nowrap">
							<?php if ($__has_sort): ?>
								<div class="d-inline-flex align-items-center gap-1">
									<input type="number" name="sort_val[<?= $uid ?>]" form="moSortGroupForm_<?= $gid ?>" value="<?= $seq ?>" min="1" class="form-control form-control-sm text-center px-1" style="width:46px;" title="ลำดับในกลุ่ม">
									<form method="post" action="?name=admin&amp;file=user_cp#wg-<?= $gid ?>" class="d-inline">
										<input type="hidden" name="mo_sort_action" value="move">
										<input type="hidden" name="wg_id" value="<?= $gid ?>">
										<input type="hidden" name="uid" value="<?= $uid ?>">
										<input type="hidden" name="dir" value="up">
										<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-1" title="เลื่อนขึ้น"<?= $idx === 0 ? ' disabled' : '' ?>>▲</button>
									</form>
									<form method="post" action="?name=admin&amp;file=user_cp#wg-<?= $gid ?>" class="d-inline">
										<input type="hidden" name="mo_sort_action" value="move">
										<input type="hidden" name="wg_id" value="<?= $gid ?>">
										<input type="hidden" name="uid" value="<?= $uid ?>">
										<input type="hidden" name="dir" value="down">
										<button type="submit" class="btn btn-outline-secondary btn-sm py-0 px-1" title="เลื่อนลง"<?= $idx === $gcount - 1 ? ' disabled' : '' ?>>▼</button>
									</form>
								</div>
							<?php else: ?>
								<span class="text-muted fw-semibold"><?= $seq ?></span>
							<?php endif; ?>
						</td>
						<td class="text-center">
							<a href="?name=admin&amp;file=user_cp&amp;op=minepass_edit&amp;id=<?= $uid ?>" title="แก้ไข"><img src="images/icon/edit.gif" border="0" alt="แก้ไข"></a>
						</td>
						<td class="text-center text-nowrap">
							<a href="javascript:NewWindow('popup2.php?name=admin&file=signature2&op=minepass_edit&id=<?= $uid ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm py-0 px-2" title="จัดการ/ปรับแต่งลายเซ็น">✍️ ลายเซ็น</a>
						</td>
						<td class="text-muted font-monospace"><?= htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?></td>
						<td>
							<div class="fw-semibold text-dark"><?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></div>
							<div class="mt-1 mb-1">
								<span class="badge <?= $u_pt_cls ?>" style="font-size:10.5px;font-weight:600;">
									<?= htmlspecialchars($u_pt_lbl !== '' ? $u_pt_lbl : 'ยังไม่ระบุประเภท', ENT_QUOTES, 'UTF-8') ?>
								</span>
							</div>
							<?php if (!empty($u['posit'])): ?>
								<div class="text-muted" style="font-size:11.5px;"><?= htmlspecialchars((string)$u['posit'], ENT_QUOTES, 'UTF-8') ?></div>
							<?php endif; ?>
							<?php if ($u_hd_txt !== ''): ?>
								<div class="text-secondary" style="font-size:11px;">📅 บรรจุ <?= htmlspecialchars($u_hd_txt, ENT_QUOTES, 'UTF-8') ?></div>
							<?php else: ?>
								<div class="text-warning-emphasis" style="font-size:11px;">📅 ยังไม่ระบุวันบรรจุ</div>
							<?php endif; ?>
						</td>
						<td>
							<div class="d-flex flex-wrap gap-1">
								<span class="badge rounded-pill <?= $tier_cls ?>"><?= htmlspecialchars($tier_label, ENT_QUOTES, 'UTF-8') ?></span>
								<?php foreach ($extra_badges as $eb): ?>
									<span class="badge rounded-pill text-bg-light border text-primary"><?= htmlspecialchars($eb, ENT_QUOTES, 'UTF-8') ?></span>
								<?php endforeach; ?>
							</div>
						</td>
						<td class="text-center">
							<?php if ((string)($u['status'] ?? '') === '1'): ?>
								<form method="post" action="?name=admin&amp;file=user_cpout&amp;op=minepass_edit&amp;action=edit&amp;id=<?= $uid ?>" enctype="multipart/form-data" class="d-inline" onsubmit="return confirm('ยืนยันปิดการใช้งานบัญชี <?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> ?');">
									<input type="hidden" name="WORKING" value="0">
									<input type="hidden" name="LEVEL" value="<?= htmlspecialchars((string)($u['level'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
									<input type="hidden" name="STATUS" value="2">
									<input type="hidden" name="PASSWORD" value="111111">
									<button type="submit" name="submit" class="btn btn-outline-danger btn-sm py-0 px-2" title="ปิดการใช้งาน">✖ ปิดการใช้งาน</button>
								</form>
							<?php else: ?>
								<a href="?name=admin&amp;file=user_cp&amp;op=minepass_edit&amp;id=<?= $uid ?>"><img src="images/<?= htmlspecialchars((string)($u['status'] ?? '2'), ENT_QUOTES, 'UTF-8') ?>.png" alt="สถานะ"></a>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; ?>
				</tbody>
			</table>
		</div>
	</div>
	<?php endforeach; ?>

	<script>
	function moFilterUserCp() {
		var q = (document.getElementById('mo-cp-search').value || '').trim().toLowerCase();
		var gid = document.getElementById('mo-cp-group').value || '';
		var total = 0;
		document.querySelectorAll('.mo-cp-group').forEach(function(grp) {
			var matchG = (!gid || grp.getAttribute('data-gid') === gid);
			var shown = 0;
			grp.querySelectorAll('.mo-cp-row').forEach(function(row) {
				var ok = matchG && (!q || (row.getAttribute('data-search') || '').indexOf(q) !== -1);
				row.style.display = ok ? '' : 'none';
				if (ok) shown++;
			});
			grp.style.display = shown > 0 ? '' : 'none';
			var gc = grp.querySelector('.mo-cp-gcount');
			if (gc) gc.textContent = shown + ' คน';
			total += shown;
		});
		var cnt = document.getElementById('mo-cp-count');
		if (cnt) cnt.textContent = total.toLocaleString() + ' คน';
		var emp = document.getElementById('mo-cp-empty');
		if (emp) emp.style.display = total === 0 ? '' : 'none';
	}
	<?php if ($search_val !== ''): ?>
	document.addEventListener('DOMContentLoaded', moFilterUserCp);
	<?php endif; ?>
	</script>
<?php
}
else if($_GET['op'] == "user_add" AND $_GET['action'] == "add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Database
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	//ตรวจสอบมี user นี้หรือยัง
	$res['user'] = $db->select_query("SELECT id FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)($_POST['USERNAME'] ?? ''))."' ");
	$rows['user'] = $db->rows($res['user']); 
	$db->closedb ();
		if($rows['user']){
			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ชื่อสมาชิกเวป : ".$_POST['USERNAME']." มีในระบบแล้วไม่สามารถเพิ่มได้</B></FONT><BR><BR>";
			$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}else{
			//ทำการเพิ่มข้อมูลลงดาต้าเบส
			require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			mo_leave_policy_ensure_schema($db);
			$add_ptype = trim((string)($_POST['PERSONNEL_TYPE'] ?? ''));
			$add_hdate = trim((string)($_POST['HIRE_DATE'] ?? ''));
			if ($add_hdate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $add_hdate)) $add_hdate = '';
			$db->add_db(TB_user,array(
				"username"=>"$_POST[USERNAME]",
				"password"=>"".md5($_POST['PASSWORD'])."",
				"category_name"=>"$_POST[CATEGORY_NAME]",
				"posit"=>"$_POST[POSIT]",
				"personnel_type"=>$add_ptype,
				"hire_date"=>$add_hdate,
				"school"=>"$_POST[SCHOOL]",
				"working"=>"$_POST[WORKING]",
				"work"=>"$_POST[WORK]",
				"cotton"=>"$_POST[COTTON]",
				"sangkad"=>"$_POST[SANGKAD]",
				"odgroup"=>"1",
				"saraban"=>"1",
				"raekha"=>"1",
				"turakan"=>"1",
				"la"=>"1",
				"rad"=>"1",
				"odpr"=>"1",
				"finance"=>"1",
				"plan"=>"1",
				"car"=>"1",
				"pic"=>"$_POST[PIC]",
				"level"=>"$_POST[LEVEL]",
				"tel"=>"$_POST[TEL]",
				"status"=>"$_POST[STATUS]",
				"post_date"=>"".TIMESTAMP."",
			    "update_date"=>"".TIMESTAMP."",
			    "last_date"=>"".TIMESTAMP.""
			));
			$db->closedb ();

			$ProcessOutput .= "<BR><BR>";
			$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
			$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการเพิ่มชื่อสมาชิกเวป : ".$_POST['USERNAME']." เข้าสู่ระบบเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_cp_odgroup3&op=minepass_edit&username=".$_POST['USERNAME']." \">";
			$ProcessOutput .= "</CENTER>";
			$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "user_add"){
	//////////////////////////////////////////// กรณีเพิ่ม User Admin Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
?>
                                      <form method="post" action="?name=admin&amp;file=user_cp&amp;op=user_add&amp;action=add" enctype="multipart/form-data">่
									  <input type="hidden" name="SCHOOL" size="40" id="SCHOOL" value="<?=WEB_AREA;?>" /> 
 							<table width="100%">
									<tr>
										<td align=center valign=top><b>เพิ่มบุคลากรใหม</b>
										<table width="700" bgcolor="#98FB98">
                                          <tr>
                                            <td width="150"><div align="right"><b>ชื่อผู้ใช้ :</b></div></td>
                                            <td><input type="text" name="USERNAME" size="40" id="USERNAME" /> *** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>รหัสผ่าน :</b></div></td>
                                            <td><input type="password" name="PASSWORD" size="40" id="PASSWORD" />*** อักษรภาษาอังกฤษ/ตัวเลข</td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>ชื่อ - นามสกุล :</b></div></td>
                                            <td><input type="text" name="CATEGORY_NAME" size="40" id="CATEGORY_NAME" />  ***ภาษาไทย</td>
                                          </tr>
											<tr>
                                            <td><div align="right"><b>ตำแหน่ง :</b></div></td>
                                            <td><SELECT NAME="POSIT"><option></option>
											<?php 
												$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
												$res['category'] = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." where area='2' ORDER BY category_name ASC, id ASC");
												$pos_rows = array();
												while ($res['category'] && ($pos_row = $db->fetch($res['category']))) {
													$pos_rows[] = $pos_row;
												}
												$db->closedb ();
												if (function_exists('mo_sort_thai_rows')) {
													$pos_rows = mo_sort_thai_rows($pos_rows, 'category_name');
												}
												$cur_posit = isset($arr['user']['posit']) ? (string)$arr['user']['posit'] : '';
												foreach ($pos_rows as $pos_row) {
													$pos_name = (string)($pos_row['category_name'] ?? '');
													$sel = ($pos_name !== '' && $pos_name === $cur_posit) ? ' selected' : '';
													echo '<option value="' . htmlspecialchars($pos_name, ENT_QUOTES, 'UTF-8') . '"' . $sel . '>' . htmlspecialchars($pos_name, ENT_QUOTES, 'UTF-8') . '</option>';
												}
												?>
											</SELECT>
											</td>
                                          </tr>
											<tr>
                                            <td><div align="right"><b>ประเภทบุคลากร :</b></div></td>
                                            <td>
                                            	<?php
                                            	require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
                                            	$__pt_opts_add = mo_leave_policy_type_options();
                                            	?>
                                            	<select name="PERSONNEL_TYPE" id="PERSONNEL_TYPE">
                                            		<?php foreach ($__pt_opts_add as $__ptk => $__ptl): ?>
                                            			<option value="<?= htmlspecialchars($__ptk, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($__ptl, ENT_QUOTES, 'UTF-8') ?></option>
                                            		<?php endforeach; ?>
                                            	</select>
                                            </td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>วันที่บรรจุ / เริ่มปฏิบัติงาน :</b></div></td>
                                            <td><input type="date" name="HIRE_DATE" id="HIRE_DATE" data-thdp-confirm="1" /> <small>ใช้คำนวณอายุราชการและสิทธิวันลาพักผ่อนสะสม</small></td>
                                          </tr>
                                          <tr>
                                            <td><div align="right"><b>สังกัด :</b></div></td>
                                            <td><input type="text" name="SCHOOL" size="40" id="SCHOOL" value="<?=WEB_TITLE;?>"/> </td>
                                          </tr>
										 <tr>
                                            <td><div align="right"><b>กลุ่ม :</b></div></td>
                                            <td><SELECT NAME="WORKING"><option></option>
										<?php 
													$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
												$res['category'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' or status='2' ORDER BY " . mo_workgroup_order_sql());
												while ($arr['category'] = $db->fetch($res['category'])){
													echo "<option value=\"".$arr['category']['level']."\"";
													echo ">".$arr['category']['category_name']."</option>";
													}
													$db->closedb ();
													?>
													</SELECT>	
													</td>
											</tr>
											<tr>
                                            <td><div align="right"><b>ปฏิบัติหน้าที่ :</b></div></td>
                                            <td><SELECT NAME="WORK"><option></option>
											<?php 
														$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
														$res['work'] = $db->select_query("SELECT * FROM ".TB_WORK_CAT." WHERE status between 1 and 2 ORDER BY id ASC ");
														while ($arr['work'] = $db->fetch($res['work'])){
															echo "<option value=\"".$arr['work']['level']."\"";
															echo ">".$arr['work']['category_name']."</option>";
															}
															$db->closedb ();
															?>
														</SELECT>	
														</td>
												</tr>
                                          <tr>
                                            <td><div align="right"><b>โทรศัพท์ มือถือ :</b></div></td>
                                            <td><input type="text" name="TEL" size="20" id="TEL" onkeyup="autoTab2(this,1)"/></td>
                                          </tr>
											<tr>
                                            <td><div align="right"><b>สิทธิการใช้งาน :</b></div></td>
                                            <td>  <select name="LEVEL" id="LEVEL"><option></option> 
													<?php 
													$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
													$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE   id  between   4 and 5  ORDER BY id ");
													while ($arr['groups'] = $db->fetch($res['groups']))
														{
														echo "<option value=\"".$arr['groups']['id']."\">".$arr['groups']['name']."</option>";
														}
														$db->closedb ();
														?>
														 </select>							
												</td>
					                        </tr>
														<td><div align="right"><input type="hidden" name="STATUS"  id="status" value="1"></div></td>
														<td><input type="submit" value=" เพิ่มสมาชิก" /></td>
												</tr>
                                        </table>
										</td>
									</tr>
                                </table>
                                    </form>

                                    <?php 
	}else{
		//กรณีไม่ผ่าน
		echo  $PermissionFalse ;
	}
}
else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว + กำหนดสิทธิ์ในหน้าเดียว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$edit_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='{$edit_id}' LIMIT 1");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

		$post_username = trim((string)($_POST['USERNAME'] ?? ''));
		$post_name     = trim((string)($_POST['CATEGORY_NAME'] ?? ''));

		if($post_username === '' || $post_name === ''){
			echo '<div class="alert alert-danger py-3 px-4 my-3 mx-auto" style="max-width:600px;">';
			echo '<div class="fw-bold mb-2">กรุณากรอกชื่อผู้ใช้และชื่อ-นามสกุลให้ครบถ้วน</div>';
			echo '<a href="javascript:history.go(-1);" class="btn btn-outline-danger btn-sm">&larr; กลับไปแก้ไข</a>';
			echo '</div>';
		}else{
			if(!empty($_POST['PASSWORD'])){
				$NewPass = md5((string)$_POST['PASSWORD']);
			}else{
				$NewPass = (string)($arr['user']['password'] ?? ($_POST['oldpass'] ?? ''));
			}
			$new_working = intval($_POST['WORKING'] ?? 0);
			$new_posit   = (string)($_POST['POSIT'] ?? '');

			// แปลง "ระดับสิทธิ์การใช้ระบบ" (5 ระดับ) เป็น level + work ให้ระบบทั้งหมดใช้งานได้ตรงกัน
			$role_tier = trim((string)($_POST['ROLE_TIER'] ?? 'general_staff'));
			$tier_map = array(
				'director'      => array('level' => '4', 'work' => '2'),  // 1. ผู้อำนวยการ
				'deputy'        => array('level' => '4', 'work' => '3'),  // 2. รองผู้อำนวยการ
				'group_head'    => array('level' => '4', 'work' => '4'),  // 3. ผอ.กลุ่ม
				'unit_head'     => array('level' => '5', 'work' => '21'), // 4. หัวหน้างาน
				'office_staff'  => array('level' => '5', 'work' => '5'),  // 5. เจ้าหน้าที่สำนักงาน
				'general_staff' => array('level' => '5', 'work' => '6'),  // 6. เจ้าหน้าที่ทั่วไป
			);
			$mapped = $tier_map[$role_tier] ?? $tier_map['general_staff'];
			$val_odgroup  = ($role_tier === 'group_head') ? '4' : '';
			$val_saraban  = (string)($_POST['SARABAN'] ?? '');
			$val_raekha   = (string)($_POST['RAEKHA'] ?? '');
			$val_turakan  = ''; // ยกเลิกสิทธิ์เจ้าหน้าที่ธุรการ
			$val_la        = (string)($_POST['LA'] ?? '');
			$val_la_school = (string)($_POST['LA_SCHOOL'] ?? '');
			$val_rad       = (string)($_POST['RAD'] ?? '');
			$val_car       = (string)($_POST['CAR'] ?? '');
			$val_plan      = (string)($_POST['PLAN'] ?? '');
			$val_finance   = (string)($_POST['FINANCE'] ?? '');
			$val_lab        = (string)($_POST['LAB'] ?? '');
			$val_room_mgr   = (string)($_POST['ROOM_MGR'] ?? '');
			$val_driver_mgr = (string)($_POST['DRIVER_MGR'] ?? '');
			$val_worktime   = ($val_la === '10') ? '18' : '';
			if ($role_tier === 'director') {
				$new_posit   = 'ผู้อำนวยการ';
				$new_working = 1; // ผู้อำนวยการสำนักงาน
			} elseif ($role_tier === 'deputy') {
				$new_posit   = 'รองผู้อำนวยการ';
				$new_working = 2; // กลุ่มรองผู้อำนวยการสำนักงาน
			} elseif ($role_tier === 'group_head') {
				$val_odgroup = '4';
			}
			$URLre = "?name=admin&file=user_cp#wg-" . $new_working;

			$post_ptype = trim((string)($_POST['PERSONNEL_TYPE'] ?? ''));
			$post_hdate = trim((string)($_POST['HIRE_DATE'] ?? ''));
			if ($post_hdate !== '' && !preg_match('/^\d{4}-\d{2}-\d{2}$/', $post_hdate)) {
				$post_hdate = '';
			}
			$base_update_fields = array(
				"username"       => $post_username,
				"password"       => $NewPass,
				"category_name"  => $post_name,
				"posit"          => $new_posit,
				"personnel_type" => $post_ptype,
				"hire_date"      => $post_hdate,
				"working"        => (string)$new_working,
				"work"          => $mapped['work'],
				"school"        => (string)($_POST['SCHOOL'] ?? ''),
				"level"         => $mapped['level'],
				"tel"           => (string)($_POST['TEL'] ?? ''),
				"odgroup"       => $val_odgroup,
				"saraban"       => $val_saraban,
				"raekha"        => $val_raekha,
				"turakan"       => $val_turakan,
				"la"            => $val_la,
				"la_school"     => $val_la_school,
				"rad"           => $val_rad,
				"car"           => $val_car,
				"plan"          => $val_plan,
				"finance"       => $val_finance,
				"lab"           => $val_lab,
				"room_mgr"      => $val_room_mgr,
				"driver_mgr"    => $val_driver_mgr,
				"worktime"      => $val_worktime,
				"update_date"   => (string)TIMESTAMP,
				"status"        => (string)($_POST['STATUS'] ?? '1'),
			);

			$auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
			$target_dbs = array_values(array_unique(array_filter(array(DB_NAME, $auth_db))));
			$uname_esc = mysql_real_escape_string($post_username);
			foreach ($target_dbs as $tdb) {
				$db->connectdb($tdb, DB_USERNAME, DB_PASSWORD);
				// ตรวจสอบคอลัมน์ la_school / lab / worktime / room_mgr / driver_mgr / personnel_type / hire_date อัตโนมัติ
				foreach (array('la_school', 'lab', 'worktime', 'room_mgr', 'driver_mgr') as $__rc) {
					$__chk = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE '{$__rc}'");
					if (!$__chk || !$db->fetch($__chk)) {
						$__after = ($__rc === 'la_school') ? 'la' : 'car';
						@$db->select_query("ALTER TABLE `" . TB_user . "` ADD COLUMN `{$__rc}` VARCHAR(5) NOT NULL DEFAULT '' AFTER `{$__after}`");
					}
				}
				foreach (array('personnel_type' => "VARCHAR(30) NOT NULL DEFAULT '' AFTER `posit`", 'hire_date' => "VARCHAR(10) NOT NULL DEFAULT '' AFTER `personnel_type`") as $__lc => $__ldef) {
					$__chk = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "` LIKE '{$__lc}'");
					if (!$__chk || !$db->fetch($__chk)) {
						@$db->select_query("ALTER TABLE `" . TB_user . "` ADD COLUMN `{$__lc}` {$__ldef}");
					}
				}
				$update_fields = $base_update_fields;
				// กรองเฉพาะคอลัมน์ที่มีอยู่จริงในตาราง web_user ของปีนั้น (ป้องกัน UPDATE ล้มเหลวบนฐานปีเก่า)
				$__existing_cols = array();
				$__col_q = $db->select_query("SHOW COLUMNS FROM `" . TB_user . "`");
				while ($__col_q && ($__cr = $db->fetch($__col_q))) {
					if (!empty($__cr['Field'])) $__existing_cols[$__cr['Field']] = true;
				}
				if (!empty($__existing_cols)) {
					foreach (array_keys($update_fields) as $__uk) {
						if (!isset($__existing_cols[$__uk])) unset($update_fields[$__uk]);
					}
				}
				$__where = " id='{$edit_id}' ";
				if ($tdb !== DB_NAME) {
					$__chk_id = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE id='{$edit_id}' AND username='{$uname_esc}' LIMIT 1");
					if (!$__chk_id || !$db->fetch($__chk_id)) {
						$__by_un = $db->select_query("SELECT id FROM `" . TB_user . "` WHERE username='{$uname_esc}' LIMIT 1");
						if ($__by_un && ($__r_un = $db->fetch($__by_un))) {
							$__where = " id='" . intval($__r_un['id']) . "' ";
						}
					}
				}
				$db->update_db(TB_user, $update_fields, $__where);
			}
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
			$db->closedb ();

			if (function_exists('mo_ui_result_card')) {
				mo_ui_result_card(
					'บันทึกข้อมูลบุคลากรและสิทธิ์การปฏิบัติหน้าที่เรียบร้อยแล้ว',
					$URLre,
					'success',
					1,
					$post_name
				);
			} else {
				echo '<div class="alert alert-success text-center my-4">บันทึกข้อมูลเรียบร้อยแล้ว <meta http-equiv="refresh" content="1;url=' . htmlspecialchars($URLre, ENT_QUOTES, 'UTF-8') . '"></div>';
			}
		}
	}else{
		echo $PermissionFalse;
	}
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// ฟอร์มแก้ไขข้อมูลส่วนตัว + ปฏิบัติหน้าที่ + กำหนดสิทธิ์ในหน้าเดียว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$edit_id = intval($_GET['id'] ?? 0);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='{$edit_id}' LIMIT 1");
		$u = $res['user'] ? $db->fetch($res['user']) : null;
		$auth_db = function_exists('mo_user_auth_db') ? (string)mo_user_auth_db() : '';
		if ($u && $auth_db !== '' && $auth_db !== DB_NAME) {
			$db->connectdb($auth_db, DB_USERNAME, DB_PASSWORD);
			$un_esc = mysql_real_escape_string((string)($u['username'] ?? ''));
			$q_au = $un_esc !== ''
				? $db->select_query("SELECT * FROM `" . TB_user . "` WHERE username='{$un_esc}' LIMIT 1")
				: $db->select_query("SELECT * FROM `" . TB_user . "` WHERE id='{$edit_id}' LIMIT 1");
			$au = $q_au ? $db->fetch($q_au) : null;
			if ($au) {
				foreach (array('room_mgr', 'driver_mgr', 'saraban', 'raekha', 'la', 'la_school', 'worktime', 'rad', 'car', 'lab', 'odgroup', 'work', 'level', 'personnel_type', 'hire_date') as $rk) {
					if (array_key_exists($rk, $au)) {
						$u[$rk] = $au[$rk];
					}
				}
			}
			$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
		}

		$pos_list = array();
		$res_p = $db->select_query("SELECT * FROM ".TB_POSITION_CAT." WHERE area='2' ORDER BY category_name ASC, id ASC");
		while ($res_p && ($r = $db->fetch($res_p))) $pos_list[] = $r;
		if (function_exists('mo_sort_thai_rows')) {
			$pos_list = mo_sort_thai_rows($pos_list, 'category_name');
		}

		$wg_list = array();
		$res_w = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE status='1' OR status='2' ORDER BY " . mo_workgroup_order_sql());
		while ($res_w && ($r = $db->fetch($res_w))) $wg_list[] = $r;

		$work_list = array();
		$res_wk = $db->select_query("SELECT * FROM ".TB_WORK_CAT." WHERE status BETWEEN 1 AND 2 ORDER BY id");
		while ($res_wk && ($r = $db->fetch($res_wk))) $work_list[] = $r;

		$lvl_list = array();
		$res_g = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id>3 ORDER BY id");
		while ($res_g && ($r = $db->fetch($res_g))) $lvl_list[] = $r;

		$db->closedb ();

		$role_defs = array(
			array('col' => 'saraban',  'post' => 'SARABAN',  'val' => '8',  'label' => 'สารบรรณกลาง',                              'icon' => '📬'),
			array('col' => 'raekha',   'post' => 'RAEKHA',   'val' => '9',  'label' => 'หัวหน้าเลขานุการ (เลขารวม)',                   'icon' => '📋'),
			array('col' => 'la',        'post' => 'LA',        'val' => '10', 'label' => 'เจ้าหน้าที่รับเรื่องลา / ควบคุมสมุดลงเวลา (เจ้าหน้าที่สำนักงาน)', 'icon' => '🏖️', 'alt_col' => 'worktime', 'alt_val' => '18'),
			array('col' => 'la_school', 'post' => 'LA_SCHOOL', 'val' => '22', 'label' => 'เจ้าหน้าที่รับเรื่องลา (ผู้บริหารสถานศึกษา)',                'icon' => '🏖️'),
			array('col' => 'rad',      'post' => 'RAD',      'val' => '11', 'label' => 'เจ้าหน้าที่รับเรื่องขอไปราชการ',              'icon' => '✈️'),
			array('col' => 'car',      'post' => 'CAR',      'val' => '13', 'label' => 'เจ้าหน้าที่รับจองรถยนต์',                     'icon' => '🚗'),
			array('col' => 'lab',        'post' => 'LAB',        'val' => '17', 'label' => 'จนท.หนังสือลับ',                            'icon' => '🔒'),
			array('col' => 'room_mgr',   'post' => 'ROOM_MGR',   'val' => '19', 'label' => 'เจ้าหน้าที่จัดการห้องประชุม',                  'icon' => '🏢'),
			array('col' => 'driver_mgr', 'post' => 'DRIVER_MGR', 'val' => '20', 'label' => 'พนักงานขับรถ',                               'icon' => '🚘'),
		);

		if (!$u) {
			echo '<div class="alert alert-danger my-3">ไม่พบข้อมูลบุคลากรที่ต้องการแก้ไข</div>';
		} else {
			$u_wg = intval($u['working'] ?? 0);
?>
	<div class="mx-auto" style="max-width:780px;">
		<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
			<div>
				<h4 class="mb-0 fw-bold text-dark">✏️ แก้ไขข้อมูลบุคลากร &amp; กำหนดสิทธิ์</h4>
				<div class="text-muted small"><?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?> (<?= htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>)</div>
			</div>
			<a href="?name=admin&amp;file=user_cp#wg-<?= $u_wg ?>" class="btn btn-outline-secondary btn-sm">&larr; กลับหน้ารายชื่อบุคลากร</a>
		</div>

		<div class="card border-0 shadow-sm">
			<div class="card-body p-3 p-md-4">
				<form method="post" action="?name=admin&amp;file=user_cp&amp;op=minepass_edit&amp;action=edit&amp;id=<?= intval($u['id']) ?>" enctype="multipart/form-data">
					<input type="hidden" name="STATUS" value="<?= htmlspecialchars((string)($u['status'] ?? '1'), ENT_QUOTES, 'UTF-8') ?>">
					<input type="hidden" name="oldpass" value="<?= htmlspecialchars((string)($u['password'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">

					<?php
					$__cp_uid = intval($u['id']);
					$__cp_sign_file = 'laysen/' . $__cp_uid . '.jpg';
					clearstatcache(true, $__cp_sign_file);
					$__cp_has_sign = ($__cp_uid > 0 && is_file($__cp_sign_file));
					$__cp_sign_src = $__cp_has_sign ? ($__cp_sign_file . '?v=' . @filemtime($__cp_sign_file)) : '';
					?>
					<div class="p-3 rounded-3 bg-light border mb-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
						<div class="d-flex align-items-center gap-3">
							<?php if ($__cp_has_sign): ?>
								<img data-sig-raw="1" src="<?= htmlspecialchars($__cp_sign_src, ENT_QUOTES, 'UTF-8') ?>" alt="ลายเซ็น" class="rounded border bg-white p-1" style="max-height:60px;max-width:150px;object-fit:contain;">
							<?php else: ?>
								<div class="small text-muted rounded border bg-white px-3 py-2">ยังไม่มีรูปลายเซ็น</div>
							<?php endif; ?>
							<div>
								<div class="fw-semibold small text-dark">✍️ ลายเซ็นดิจิทัลบุคลากร</div>
								<div class="text-muted" style="font-size:0.75rem;">เปิดหน้าต่าง Popup เพื่ออัปโหลด ย่อ/ขยาย ลบพื้นหลังขาว และวางทับชื่อ</div>
							</div>
						</div>
						<a href="javascript:NewWindow('popup2.php?name=admin&file=signature2&op=minepass_edit&id=<?= $__cp_uid ?>','acepopup','860','760','center','front');" class="btn btn-outline-danger btn-sm fw-semibold text-nowrap">✍️ จัดการ / ปรับแต่งลายเซ็น</a>
					</div>

					<div class="row g-3 mb-3">
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="USERNAME">ชื่อผู้ใช้ <span class="text-danger">*</span></label>
							<input name="USERNAME" type="text" id="USERNAME" class="form-control" required value="<?= htmlspecialchars((string)($u['username'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="PASSWORD">รหัสผ่านใหม่</label>
							<input type="password" name="PASSWORD" id="PASSWORD" class="form-control" value="" placeholder="เว้นว่างไว้หากไม่ต้องการเปลี่ยน">
						</div>
					</div>

					<div class="row g-3 mb-3">
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="CATEGORY_NAME">ชื่อ - นามสกุล <span class="text-danger">*</span></label>
							<input name="CATEGORY_NAME" type="text" id="CATEGORY_NAME" class="form-control" required value="<?= htmlspecialchars((string)($u['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="TEL">โทรศัพท์มือถือ</label>
							<input type="text" name="TEL" id="TEL" class="form-control" value="<?= htmlspecialchars((string)($u['tel'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" onkeyup="autoTab2(this,1)">
						</div>
					</div>

					<div class="row g-3 mb-3">
						<div class="col-12 col-md-6">
							<?php
							$cur_w = intval($u['work'] ?? 0);
							if ($cur_w === 2) {
								$cur_tier = 'director';
							} elseif ($cur_w === 3) {
								$cur_tier = 'deputy';
							} elseif ($cur_w === 4) {
								$cur_tier = 'group_head';
							} elseif ($cur_w === 21) {
								$cur_tier = 'unit_head';
							} elseif ($cur_w === 5 || in_array($cur_w, array(7,8,9,10,11,13,14,15,17,18), true)) {
								$cur_tier = 'office_staff';
							} else {
								$cur_tier = 'general_staff';
							}
							$tier_options = array(
								'director'      => '1. ผู้อำนวยการ',
								'deputy'        => '2. รองผู้อำนวยการ',
								'group_head'    => '3. ผอ.กลุ่ม',
								'unit_head'     => '4. หัวหน้างาน',
								'office_staff'  => '5. เจ้าหน้าที่สำนักงาน',
								'general_staff' => '6. เจ้าหน้าที่ทั่วไป',
							);
							?>
							<label class="form-label fw-semibold small" for="ROLE_TIER">ระดับสิทธิ์การใช้ระบบ <span class="text-danger">*</span></label>
							<select name="ROLE_TIER" id="ROLE_TIER" class="form-select fw-semibold">
								<?php foreach ($tier_options as $tk => $tlabel): ?>
									<option value="<?= htmlspecialchars($tk, ENT_QUOTES, 'UTF-8') ?>"<?= $cur_tier === $tk ? ' selected' : '' ?>><?= htmlspecialchars($tlabel, ENT_QUOTES, 'UTF-8') ?></option>
								<?php endforeach; ?>
							</select>
							<div id="mo-auto-tier-note" class="form-text text-primary fw-semibold" style="<?= ($cur_tier === 'director' || $cur_tier === 'deputy') ? '' : 'display:none;' ?>">
								<?= $cur_tier === 'director' ? 'อัตโนมัติ: ตำแหน่ง "ผู้อำนวยการ" · กลุ่มงาน "ผู้อำนวยการสำนักงาน"' : ($cur_tier === 'deputy' ? 'อัตโนมัติ: ตำแหน่ง "รองผู้อำนวยการ" · กลุ่มงาน "กลุ่มรองผู้อำนวยการสำนักงาน"' : '') ?>
							</div>
						</div>
						<div class="col-12 col-md-6" id="mo-posit-wrap" style="<?= ($cur_tier === 'director' || $cur_tier === 'deputy') ? 'display:none;' : '' ?>">
							<label class="form-label fw-semibold small" for="POSIT">ตำแหน่ง</label>
							<select name="POSIT" id="POSIT" class="form-select">
								<option value="">-- เลือกตำแหน่ง --</option>
								<?php foreach ($pos_list as $p):
									$pname = (string)($p['category_name'] ?? '');
								?>
									<option value="<?= htmlspecialchars($pname, ENT_QUOTES, 'UTF-8') ?>"<?= $pname === (string)($u['posit'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars($pname, ENT_QUOTES, 'UTF-8') ?></option>
								<?php endforeach; ?>
							</select>
						</div>
					</div>

					<div class="row g-3 mb-3">
						<div class="col-12 col-md-6" id="mo-working-wrap" style="<?= ($cur_tier === 'director' || $cur_tier === 'deputy') ? 'display:none;' : '' ?>">
							<label class="form-label fw-semibold small" for="WORKING">กลุ่มงาน</label>
							<select name="WORKING" id="WORKING" class="form-select">
								<option value="">-- เลือกกลุ่มงาน --</option>
								<?php foreach ($wg_list as $w):
									$wval = (string)($w['level'] ?? $w['id']);
								?>
									<option value="<?= htmlspecialchars($wval, ENT_QUOTES, 'UTF-8') ?>"<?= $wval == (string)($u['working'] ?? '') ? ' selected' : '' ?>><?= htmlspecialchars((string)($w['category_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="SCHOOL">สังกัด</label>
							<input type="text" name="SCHOOL" id="SCHOOL" class="form-control" value="<?= htmlspecialchars((string)($u['school'] ?? ''), ENT_QUOTES, 'UTF-8') ?>">
						</div>
					</div>

					<?php
					require_once dirname(dirname(__DIR__)) . '/includes/leave_policy.in.php';
					$__pt_opts = mo_leave_policy_type_options();
					$__cur_pt  = trim((string)($u['personnel_type'] ?? ''));
					if ($__cur_pt === '' || !isset($__pt_opts[$__cur_pt])) $__cur_pt = 'civil_servant';
					$__cur_hd  = trim((string)($u['hire_date'] ?? ''));
					if ($__cur_hd === '0000-00-00') $__cur_hd = '';
					$__svc_info = mo_leave_policy_service_duration($__cur_hd);
					?>
					<div class="row g-3 mb-4 p-3 rounded-3 bg-light border mx-0">
						<div class="col-12 mt-0">
							<div class="fw-bold text-primary small">🏖️ ข้อมูลสำหรับคำนวณสิทธิวันลาพักผ่อนและวันลาสะสม</div>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="PERSONNEL_TYPE">ประเภทบุคลากร</label>
							<select name="PERSONNEL_TYPE" id="PERSONNEL_TYPE" class="form-select">
								<?php foreach ($__pt_opts as $__ptk => $__ptl): ?>
									<option value="<?= htmlspecialchars($__ptk, ENT_QUOTES, 'UTF-8') ?>"<?= $__cur_pt === $__ptk ? ' selected' : '' ?>><?= htmlspecialchars($__ptl, ENT_QUOTES, 'UTF-8') ?></option>
								<?php endforeach; ?>
							</select>
						</div>
						<div class="col-12 col-md-6">
							<label class="form-label fw-semibold small" for="HIRE_DATE">วันที่บรรจุ / วันเริ่มปฏิบัติงาน <span class="text-muted fw-normal">(กรณีย้ายมาให้ใช้วันบรรจุเดิม)</span></label>
							<input type="date" name="HIRE_DATE" id="HIRE_DATE" data-thdp-confirm="1" class="form-control" value="<?= htmlspecialchars($__cur_hd, ENT_QUOTES, 'UTF-8') ?>">
							<?php if ($__svc_info['valid']): ?>
								<div class="form-text text-success fw-semibold">อายุราชการ / อายุงานปัจจุบัน: <?= htmlspecialchars($__svc_info['label'], ENT_QUOTES, 'UTF-8') ?></div>
							<?php else: ?>
								<div class="form-text text-muted">ระบุวันบรรจุเพื่อให้ระบบคำนวณเกณฑ์ 6 เดือน / 1 ปี / 10 ปีอัตโนมัติ</div>
							<?php endif; ?>
						</div>
					</div>

					<!-- กำหนดสิทธิ์ปฏิบัติหน้าที่เพิ่มเติม -->
					<div class="border rounded-3 bg-light-subtle p-3 mb-4" id="mo-roles">
						<div class="fw-bold text-primary mb-1">🛡️ กำหนดสิทธิ์ปฏิบัติหน้าที่เพิ่มเติม</div>
						<div class="small text-muted mb-3">เปิดสวิตช์สำหรับงานเฉพาะด้านเพิ่มเติมที่ได้รับมอบหมาย (ไม่เลือก = ใช้สิทธิ์ตามระดับด้านบนอย่างเดียว)</div>
						<div class="row g-2">
							<?php foreach ($role_defs as $rd):
								$is_on = (
									((string)($u[$rd['col']] ?? '') === $rd['val']) || ((string)($u['work'] ?? '') === $rd['val'])
									|| (!empty($rd['alt_col']) && (((string)($u[$rd['alt_col']] ?? '') === $rd['alt_val']) || ((string)($u['work'] ?? '') === $rd['alt_val'])))
								);
								$fid = 'role_' . $rd['col'];
							?>
							<div class="col-12 col-sm-6">
								<label class="d-flex align-items-center justify-content-between gap-2 p-2 px-3 rounded border bg-white h-100" for="<?= $fid ?>" style="cursor:pointer;">
									<span class="small fw-semibold text-dark">
										<span class="me-1"><?= $rd['icon'] ?></span><?= htmlspecialchars($rd['label'], ENT_QUOTES, 'UTF-8') ?>
									</span>
									<span class="form-check form-switch m-0">
										<input class="form-check-input mo-role-switch" data-work-val="<?= htmlspecialchars($rd['val'], ENT_QUOTES, 'UTF-8') ?>" type="checkbox" role="switch" id="<?= $fid ?>" name="<?= htmlspecialchars($rd['post'], ENT_QUOTES, 'UTF-8') ?>" value="<?= htmlspecialchars($rd['val'], ENT_QUOTES, 'UTF-8') ?>"<?= $is_on ? ' checked' : '' ?>>
									</span>
								</label>
							</div>
							<?php endforeach; ?>
						</div>
						<?php
						if (!empty($u['id']) && file_exists('includes/director_proxy.in.php')) {
							require_once('includes/director_proxy.in.php');
							if (function_exists('mo_proxy_get_secretary_summary')) {
								$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
								$__psec_list = mo_proxy_get_secretary_summary($db, intval($u['id']));
								$db->closedb();
								if (!empty($__psec_list)) {
									echo '<div class="mt-3 pt-2 border-top small">';
									echo '<div class="fw-semibold text-secondary mb-1">📋 ได้รับแต่งตั้งเป็นเลขานุการส่วนตัวของ:</div>';
									echo '<div class="d-flex flex-wrap gap-2">';
									foreach ($__psec_list as $__pe) {
										$__perm = array();
										if (!empty($__pe['can_proxy_doc'])) $__perm[] = 'ทำเอกสารแทน';
										if (!empty($__pe['can_attendance'])) $__perm[] = 'ลงเวลาแทน';
										if (!empty($__pe['can_memo'])) $__perm[] = 'บันทึกข้อความ (ลงนัด/มอบ)';
										echo '<span class="badge rounded-pill text-bg-info text-dark fw-normal px-3 py-2">'
											. htmlspecialchars(trim((string)($__pe['category_name'] ?? '-')), ENT_QUOTES, 'UTF-8')
											. (!empty($__perm) ? ' (' . implode(', ', $__perm) . ')' : '')
											. '</span>';
									}
									echo '</div></div>';
								}
							}
						}
						?>
					</div>
					<script>
					(function(){
						var tSel = document.getElementById('ROLE_TIER');
						var posWrap = document.getElementById('mo-posit-wrap');
						var wgWrap  = document.getElementById('mo-working-wrap');
						var posSel  = document.getElementById('POSIT');
						var wgSel   = document.getElementById('WORKING');
						var noteEl  = document.getElementById('mo-auto-tier-note');
						var rolesBox = document.getElementById('mo-roles');
						var roleSwitches = document.querySelectorAll('.mo-role-switch');
						if (!tSel) return;
						function syncTierUI() {
							var v = tSel.value;
							if (v === 'director') {
								if (posWrap) posWrap.style.display = 'none';
								if (wgWrap)  wgWrap.style.display  = 'none';
								if (posSel)  posSel.value = 'ผู้อำนวยการ';
								if (wgSel)   wgSel.value  = '1';
								if (rolesBox) rolesBox.style.display = '';
								if (noteEl) { noteEl.textContent = 'อัตโนมัติ: ตำแหน่ง "ผู้อำนวยการ" · กลุ่มงาน "ผู้อำนวยการสำนักงาน"'; noteEl.style.display = ''; }
							} else if (v === 'deputy') {
								if (posWrap) posWrap.style.display = 'none';
								if (wgWrap)  wgWrap.style.display  = 'none';
								if (posSel)  posSel.value = 'รองผู้อำนวยการ';
								if (wgSel)   wgSel.value  = '2';
								if (rolesBox) rolesBox.style.display = '';
								if (noteEl) { noteEl.textContent = 'อัตโนมัติ: ตำแหน่ง "รองผู้อำนวยการ" · กลุ่มงาน "กลุ่มรองผู้อำนวยการสำนักงาน"'; noteEl.style.display = ''; }
							} else {
								if (posWrap) posWrap.style.display = '';
								if (wgWrap)  wgWrap.style.display  = '';
								if (rolesBox) rolesBox.style.display = '';
								if (noteEl) {
									if (v === 'group_head') {
										noteEl.textContent = 'อัตโนมัติ: กำหนดสิทธิ์ผู้อำนวยการกลุ่มตามระดับสิทธิ์นี้';
										noteEl.style.display = '';
									} else {
										noteEl.style.display = 'none';
									}
								}
							}
						}
						tSel.addEventListener('change', syncTierUI);
						syncTierUI();
					})();
					</script>

					<div class="d-grid d-sm-flex justify-content-sm-end gap-2">
						<a href="?name=admin&amp;file=user_cp#wg-<?= $u_wg ?>" class="btn btn-outline-secondary">ยกเลิก</a>
						<button type="submit" class="btn btn-primary fw-semibold px-4">บันทึกข้อมูลและสิทธิ์</button>
					</div>
				</form>
			</div>
		</div>
	</div>
<?php
		}
	}else{
		echo $PermissionFalse;
	}
}
?>
</div>
