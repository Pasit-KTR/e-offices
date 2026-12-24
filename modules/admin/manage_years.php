<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2); // ต้องผ่าน Admin PIN ระดับ 2 (จัดการฐานข้อมูล)
require_once(dirname(dirname(dirname(__FILE__))) . '/includes/schema_upgrader.in.php');
require_once(dirname(dirname(dirname(__FILE__))) . '/includes/sql_importer.in.php');
require_once(dirname(dirname(dirname(__FILE__))) . '/includes/year_rollover.in.php');

$mo_msg = '';
$mo_err = '';
$mo_schema_report = null;

$cfg = mo_years_load_config();
$years = $cfg['years'];
$latest_year = $cfg['latest_year'];
$auto_rollover = !empty($cfg['auto_rollover']);

// ตารางเอกสารรายปีที่จะล้างเมื่อกดปุ่ม "ล้างข้อมูลสำหรับขึ้นปีใหม่" (เก็บผู้ใช้/โรงเรียน/หมวดหมู่ไว้ครบ)
$mo_new_year_wipe_tables = array(
	'web_tkk1', 'web_tkk1file', 'web_tkk2', 'web_tkk3', 'web_tkk4', 'web_tkk5', 'web_approval', 'web_tkk7', 'web_tkk8', 'web_tkk9',
	'web_number', 'web_numbook', 'web_tkk1_comment', 'web_tkk2_comment', 'web_tkk3_comment', 'web_tkk4_comment', 'web_approval_comment',
	'web_tkk7_comment', 'web_tkk8_comment', 'web_tkk9_comment', 'web_publish', 'web_kamsang', 'web_calendar', 'web_calendars',
	'web_supper', 'web_supperfile', 'web_news', 'web_news_comment', 'web_report', 'web_report_comment', 'web_reportfile',
	'web_report_category', 'web_car', 'web_car_comment', 'web_calendarcar', 'web_lab', 'web_sent', 'web_sang', 'web_years_category', 'web_tkk2_history',
	'web_tkk1_snapshot', 'web_tkk1_comment_snapshot', 'web_approval_snapshot', 'web_approval_comment_snapshot', 'web_comment_snapshot', 'web_doc_snapshot',
	'web_approvalkru', 'web_approvalkru_comment', 'web_useronline', 'web_calendarswork'
);
$mo_leave_tables = array('web_tkk6', 'web_tkk6_comment', 'web_tkknola', 'web_tkknola_comment');

function mo_my_connect_year_db($db_name, $db_user = '', $db_pass = '') {
	$u = trim((string)$db_user) !== '' ? trim((string)$db_user) : DB_USERNAME;
	$p = trim((string)$db_user) !== '' ? (string)$db_pass : DB_PASSWORD;
	mysqli_report(MYSQLI_REPORT_OFF);
	$c = @mysqli_init();
	if (!$c) return array('ok' => false, 'error' => 'ไม่สามารถเริ่มต้น mysqli ได้');
	@mysqli_options($c, MYSQLI_OPT_CONNECT_TIMEOUT, 5);
	if (!@mysqli_real_connect($c, DB_HOST, $u, $p, $db_name)) {
		return array('ok' => false, 'error' => mysqli_connect_error());
	}
	@mysqli_set_charset($c, 'utf8');
	@mysqli_query($c, "SET SESSION sql_mode=''");
	return array('ok' => true, 'conn' => $c);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['mo_year_action'])) {
	$token_ok = mo_form_token_ok('manage_years', isset($_POST['mo_token']) ? $_POST['mo_token'] : '');
	if (!$token_ok) {
		$mo_err = 'แบบฟอร์มหมดอายุหรือส่งซ้ำ กรุณาลองใหม่อีกครั้ง';
	} else {
		$act = (string)$_POST['mo_year_action'];

		if ($act === 'toggle_auto_rollover') {
			$new_ar = !$auto_rollover;
			if (mo_years_save_config($years, $latest_year, $new_ar)) {
				$GLOBALS['MO_AUTO_ROLLOVER'] = $new_ar;
				$auto_rollover = $new_ar;
				$mo_msg = $new_ar
					? 'เปิดใช้งานระบบสลับปีอัตโนมัติ (Auto-Rollover) เรียบร้อยแล้ว'
					: 'ปิดระบบสลับปีอัตโนมัติแล้ว (แอดมินต้องมากดตั้งปีปัจจุบันเองเมื่อขึ้นปีใหม่)';
			} else {
				$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
			}
		}

		// สลับการโชว์/ไม่โชว์งานค้างหน้าแรกของแต่ละปี พ.ศ.
		elseif ($act === 'toggle_show_pending') {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการตั้งค่าการแสดงงานค้าง';
			} else {
				$cur_sp = array_key_exists('show_pending', $years[$target_yr]) ? !empty($years[$target_yr]['show_pending']) : true;
				$years[$target_yr]['show_pending'] = !$cur_sp;
				if (mo_years_save_config($years, $latest_year)) {
					$GLOBALS['MO_YEARS'] = $years;
					if (function_exists('mo_sec_audit_log')) {
						$sp_lbl = $years[$target_yr]['show_pending'] ? 'โชว์งานค้างหน้าแรก' : 'ไม่โชว์งานค้างหน้าแรก';
						mo_sec_audit_log('toggle_year_show_pending', (string)($_SESSION['admin_user'] ?? 'admin'), "ตั้งค่าปี พ.ศ. {$target_yr}: {$sp_lbl}", 'admin');
					}
					$mo_msg = $years[$target_yr]['show_pending']
						? "เปิดให้โชว์งานค้างหน้าแรกของปี พ.ศ. {$target_yr} เรียบร้อยแล้ว"
						: "ตั้งค่าเป็นไม่โชว์งานค้างหน้าแรกของปี พ.ศ. {$target_yr} เรียบร้อยแล้ว (ยังเปิดดูรายงานย้อนหลังได้ปกติ)";
				} else {
					$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
				}
			}
		}

		// ตั้งค่าด่วนการแสดงงานค้างหน้าแรกสำหรับปีเก่าทั้งหมด
		elseif ($act === 'pending_preset') {
			$preset = trim((string)($_POST['preset'] ?? ''));
			$prev_one = (string)(intval($latest_year) - 1);
			if (!in_array($preset, array('prev_one', 'all_on', 'all_off'), true)) {
				$mo_err = 'รูปแบบคำสั่งตั้งค่าด่วนไม่ถูกต้อง';
			} else {
				foreach ($years as $yk => $yinfo) {
					$yk_str = (string)$yk;
					if (function_exists('mo_is_future_year') && mo_is_future_year($yk_str, $latest_year)) {
						continue;
					}
					if ($yk_str === (string)$latest_year) {
						$years[$yk]['show_pending'] = true;
					} elseif ($preset === 'prev_one') {
						$years[$yk]['show_pending'] = ($yk_str === $prev_one);
					} elseif ($preset === 'all_on') {
						$years[$yk]['show_pending'] = true;
					} elseif ($preset === 'all_off') {
						$years[$yk]['show_pending'] = false;
					}
				}
				if (mo_years_save_config($years, $latest_year)) {
					$GLOBALS['MO_YEARS'] = $years;
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('pending_preset', (string)($_SESSION['admin_user'] ?? 'admin'), "ตั้งค่าด่วนปีงานค้างหน้าแรก: {$preset}", 'admin');
					}
					if ($preset === 'prev_one') {
						$mo_msg = "ตั้งค่าให้โชว์งานค้างหน้าแรกเฉพาะปีก่อนหน้าล่าสุด (พ.ศ. {$prev_one}) เรียบร้อยแล้ว (ปีเก่ากว่านี้จะซ่อนจากกล่องงานค้างหน้าแรก)";
					} elseif ($preset === 'all_on') {
						$mo_msg = 'เปิดให้โชว์งานค้างหน้าแรกสำหรับทุกปีเก่าเรียบร้อยแล้ว';
					} else {
						$mo_msg = 'ปิดการโชว์งานค้างหน้าแรกของปีเก่าทั้งหมดเรียบร้อยแล้ว (แสดงเฉพาะปีปัจจุบัน)';
					}
				} else {
					$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
				}
			}
		}

		// เตรียมฐานข้อมูลปีใหม่ล่วงหน้า (โคลนโครงสร้าง + ข้อมูลตั้งต้นจากปีปัจจุบัน)
		elseif ($act === 'prepare_future_year') {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการเตรียมฐานข้อมูล';
			} elseif ($target_yr === $latest_year) {
				$mo_err = 'ปีที่เลือกเป็นปีหลักปัจจุบันอยู่แล้ว';
			} else {
				$wipe_leave = !empty($_POST['wipe_leave']);
				$allow_partial = !mo_year_db_is_initialized($years[$target_yr]);
				$cres = mo_clone_year_database($latest_year, $target_yr, array(
					'wipe_leave'      => $wipe_leave,
					'allow_non_empty' => $allow_partial,
				));
				if (!empty($cres['ok'])) {
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('prepare_future_year', (string)($_SESSION['admin_user'] ?? 'admin'), "เตรียมฐานข้อมูลปี พ.ศ. {$target_yr} จาก {$latest_year} ({$cres['tables']} ตาราง, {$cres['rows']} แถว)", 'admin');
					}
					$mo_msg = "เตรียมฐานข้อมูลปี พ.ศ. {$target_yr} จากปี {$latest_year} เรียบร้อยแล้ว! (สร้าง {$cres['tables']} ตาราง, คัดลอกข้อมูลตั้งต้น {$cres['rows']} แถว, สร้างโฟลเดอร์ไฟล์แนบพร้อมใช้งาน)"
						. ($cres['error'] !== '' ? ' · หมายเหตุ: ' . $cres['error'] : '');
				} else {
					$mo_err = 'เตรียมฐานข้อมูลไม่สำเร็จ: ' . ($cres['error'] ?? 'เกิดข้อผิดพลาดไม่ทราบสาเหตุ');
				}
			}
		}

		// 1) สลับโหมดดูอย่างเดียว / เปิดแก้ไข (คงไว้เพื่อ backward-compat)
		elseif ($act === 'toggle_readonly') {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการแก้ไข';
			} else {
				$years[$target_yr]['readonly'] = empty($years[$target_yr]['readonly']);
				if (mo_years_save_config($years, $latest_year)) {
					$status_txt = $years[$target_yr]['readonly'] ? 'ล็อกเป็นโหมดดูอย่างเดียว (Read-only)' : 'ปลดล็อกให้แก้ไขข้อมูลได้';
					$mo_msg = "อัปเดตสถานะปี พ.ศ. {$target_yr} เป็น \"{$status_txt}\" เรียบร้อยแล้ว";
				} else {
					$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
				}
			}
		}

		// 2) เปลี่ยนสีธีมประจำปี พ.ศ.
		elseif ($act === 'set_color') {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			$new_color = trim((string)($_POST['year_color'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการเปลี่ยนสี';
			} elseif (!preg_match('/^#[0-9a-fA-F]{6}$/', $new_color)) {
				$mo_err = 'รูปแบบรหัสสีไม่ถูกต้อง (ต้องเป็น #RRGGBB เช่น #0b5cad)';
			} else {
				$years[$target_yr]['color'] = strtolower($new_color);
				if (mo_years_save_config($years, $latest_year)) {
					$GLOBALS['MO_YEARS'] = $years;
					$mo_msg = "อัปเดตสีธีมประจำปี พ.ศ. {$target_yr} เป็น {$years[$target_yr]['color']} เรียบร้อยแล้ว";
				} else {
					$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
				}
			}
		}

		// 3) เพิ่ม Index เร่งความเร็วฐานข้อมูลประจำปี
		elseif ($act === 'optimize_indexes') {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการปรับปรุง Index';
			} else {
				$yinfo = $years[$target_yr];
				$rc = mo_my_connect_year_db($yinfo['db'], $yinfo['db_user'] ?? '', $yinfo['db_pass'] ?? '');
				if (empty($rc['ok'])) {
					$mo_err = "เชื่อมต่อฐานข้อมูล {$yinfo['db']} ไม่สำเร็จ: " . $rc['error'];
				} else {
					$conn = $rc['conn'];
					$index_plan = array(
						'web_tkk1'          => array('category', 'posted', 'comment1'),
						'web_tkk2'          => array('category', 'namecom', 'cateschool', 'posted'),
						'web_tkk6'          => array('category', 'cat', 'comment1'),
						'web_tkknola'       => array('category', 'cat'),
						'web_approval'      => array('category', 'cat', 'comment'),
						'web_car'           => array('category', 'posted', 'comment1'),
						'web_kamsang'       => array('category'),
						'web_supper'        => array('category'),
						'web_calendarswork' => array('person', 'date_event'),
					);
					$added = 0; $existed = 0;
					foreach ($index_plan as $tbl => $cols) {
						$tchk = @mysqli_query($conn, "SHOW TABLES LIKE '{$tbl}'");
						if (!$tchk || mysqli_num_rows($tchk) === 0) continue;
						foreach ($cols as $col) {
							$cchk = @mysqli_query($conn, "SHOW COLUMNS FROM `{$tbl}` LIKE '{$col}'");
							if (!$cchk || mysqli_num_rows($cchk) === 0) continue;
							$ichk = @mysqli_query($conn, "SHOW INDEX FROM `{$tbl}` WHERE Column_name = '{$col}' AND Seq_in_index = 1");
							if ($ichk && mysqli_num_rows($ichk) > 0) { $existed++; continue; }
							if (@mysqli_query($conn, "ALTER TABLE `{$tbl}` ADD INDEX `idx_mo_{$col}` (`{$col}`)")) $added++;
						}
					}
					@mysqli_close($conn);
					$mo_msg = "ปรับปรุง Index ฐานข้อมูล {$yinfo['db']} (พ.ศ. {$target_yr}) เสร็จสิ้น: เพิ่มใหม่ {$added} รายการ (มีอยู่แล้ว {$existed} รายการ)";
				}
			}
		}

		// 4) ตั้งเป็นปีปัจจุบัน (ฐานข้อมูล Login กลาง)
		elseif ($act === 'set_latest') {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการตั้งเป็นปีปัจจุบัน';
			} else {
				$latest_year = $target_yr;
				if (mo_years_save_config($years, $latest_year)) {
					$mo_msg = "ตั้งปี พ.ศ. {$target_yr} เป็นปีปัจจุบัน (ฐานข้อมูลหลักสำหรับ Login และสร้างเอกสารใหม่) เรียบร้อยแล้ว";
				} else {
					$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
				}
			}
		}

		// 5) นำปีออกจากรายการ (ไม่ลบฐานข้อมูล/โฟลเดอร์จริง)
		elseif ($act === 'remove_year') {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการนำออก';
			} elseif ($target_yr === $latest_year) {
				$mo_err = 'ไม่สามารถนำปีปัจจุบัน (ฐานข้อมูล Login กลาง) ออกจากรายการได้ กรุณาเปลี่ยนปีปัจจุบันก่อน';
			} else {
				$old_db = $years[$target_yr]['db'];
				$old_dir = $years[$target_yr]['data_dir'];
				unset($years[$target_yr]);
				if (mo_years_save_config($years, $latest_year)) {
					$mo_msg = "นำปี พ.ศ. {$target_yr} ออกจากรายการแล้ว (ฐานข้อมูล {$old_db} และโฟลเดอร์ {$old_dir} ยังไม่ได้ถูกลบ)";
				} else {
					$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
				}
			}
		}

		// 6) เพิ่ม / บันทึกการเชื่อมต่อฐานข้อมูลปี พ.ศ. (เจ้าของนำเข้าฐานข้อมูลเองแล้วมากรอกเชื่อมต่อ)
		elseif ($act === 'save_year_conn') {
			$yr        = trim((string)($_POST['year_be'] ?? ''));
			$db_name   = trim((string)($_POST['db_name'] ?? ''));
			$db_user   = trim((string)($_POST['db_user'] ?? ''));
			$db_pass   = (string)($_POST['db_pass'] ?? '');
			$data_dir_raw = trim((string)($_POST['data_dir'] ?? ''));
			$external_path = '';
			$data_dir = $data_dir_raw;
			// รองรับการกรอก Path เต็มโดยตรง (เช่น /www/wwwroot/myoffice65.sesaok.go.th/data หรือ /mnt/nas/data2565)
			if (preg_match('#^(/|[A-Za-z]:[\\\\/])#', $data_dir_raw)) {
				$external_path = rtrim($data_dir_raw, "/\\");
				$data_dir = preg_match('/^25[0-9]{2}$/', $yr) ? ('data' . $yr) : '';
			}
			$new_color = mo_year_sanitize_color((string)($_POST['year_color'] ?? ''), $yr);
			$is_edit   = !empty($_POST['is_edit']);
			$set_lat   = !empty($_POST['set_as_latest']);
			$lock_old  = !empty($_POST['lock_old_years']);
			$skip_test = !empty($_POST['skip_db_test']);

			if ($data_dir === '' && preg_match('/^25[0-9]{2}$/', $yr)) {
				$data_dir = 'data' . $yr;
			}
			// กรณีแก้ไขปีเดิมแล้วเว้นว่างรหัสผ่าน ให้คงรหัสเดิมไว้ (ถ้าไม่ได้เปลี่ยน user)
			if ($is_edit && isset($years[$yr]) && $db_pass === '' && $db_user === ($years[$yr]['db_user'] ?? '')) {
				$db_pass = (string)($years[$yr]['db_pass'] ?? '');
			}

			if (!preg_match('/^25[0-9]{2}$/', $yr)) {
				$mo_err = 'กรุณาระบุปี พ.ศ. เป็นตัวเลข 4 หลัก (เช่น 2565, 2566, 2569)';
			} elseif (!$is_edit && isset($years[$yr])) {
				$mo_err = "ปี พ.ศ. {$yr} มีอยู่ในรายการแล้ว หากต้องการแก้ไขให้กดปุ่มแก้ไขในตารางด้านบน";
			} elseif (!preg_match('/^[a-zA-Z0-9_-]{1,64}$/', $db_name)) {
				$mo_err = 'ชื่อฐานข้อมูลไม่ถูกต้อง';
			} elseif ($external_path !== '' && strpos($external_path, '..') !== false) {
				$mo_err = 'Path ภายนอกไม่อนุญาตให้มี ".."';
			} elseif (!preg_match('/^[a-zA-Z0-9_-]{2,40}$/', $data_dir)) {
				$mo_err = 'ชื่อโฟลเดอร์ไฟล์แนบไม่ถูกต้อง (ใส่ชื่อสั้นเช่น data2566 หรือ Path เต็มเช่น /www/wwwroot/myoffice65.sesaok.go.th/data)';
			} else {
				if (!$skip_test) {
					$rc = mo_my_connect_year_db($db_name, $db_user, $db_pass);
					if (empty($rc['ok'])) {
						$mo_err = "เชื่อมต่อฐานข้อมูล {$db_name} ไม่สำเร็จ: " . $rc['error'] . ' (ตรวจสอบชื่อฐานข้อมูล ชื่อผู้ใช้ รหัสผ่าน และสิทธิ์ MySQL)';
					} else {
						@mysqli_close($rc['conn']);
					}
				}
				// ถ้ากรอก Path เต็ม ให้สร้าง Symlink อัตโนมัติ (<webroot>/dataXXXX -> $external_path)
				$symlink_note = '';
				if ($mo_err === '' && $external_path !== '') {
					$mres = mo_years_mount_symlink($data_dir, $external_path, array('backup_existing' => false, 'create_subfolders' => false));
					if (!empty($mres['ok'])) {
						$symlink_note = ' · ' . $mres['message'] . ' 🔗';
					} else {
						$symlink_note = ' (⚠️ ' . $mres['message'] . ')';
					}
				}
				if ($mo_err === '') {
					$keep_sp = !empty($_POST['has_show_pending_field'])
						? !empty($_POST['show_pending'])
						: ($is_edit && isset($years[$yr]) && array_key_exists('show_pending', $years[$yr]) ? !empty($years[$yr]['show_pending']) : true);
					$years[$yr] = array(
						'db'            => $db_name,
						'db_user'       => $db_user,
						'db_pass'       => $db_pass,
						'data_dir'      => $data_dir,
						'external_path' => $external_path,
						'readonly'      => false,
						'show_pending'  => $keep_sp,
						'color'         => $new_color,
					);
					if ($set_lat) $latest_year = $yr;
					if (mo_years_save_config($years, $latest_year)) {
						$GLOBALS['MO_YEARS'] = $years;
						$mo_msg = ($is_edit ? "อัปเดตการเชื่อมต่อปี พ.ศ. {$yr}" : "เพิ่มปี พ.ศ. {$yr} เข้าระบบ") . " เรียบร้อยแล้ว (ฐานข้อมูล: {$db_name}, โฟลเดอร์: {$data_dir})" . $symlink_note;
					} else {
						$mo_err = 'ไม่สามารถบันทึกไฟล์ includes/years_config.json ได้';
					}
				}
			}
		}

		// 7) ล้างข้อมูลเอกสารสำหรับขึ้นปีใหม่ (ต้องพิมพ์คำว่า "เริ่มปีใหม่" ยืนยัน)
		elseif ($act === 'reset_new_year') {
			$target_yr      = trim((string)($_POST['target_year'] ?? ''));
			$confirm_phrase = trim((string)($_POST['confirm_phrase'] ?? ''));
			$wipe_leave     = !empty($_POST['wipe_leave']);

			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการล้างข้อมูล';
			} elseif ($confirm_phrase !== 'เริ่มปีใหม่') {
				$mo_err = 'คำยืนยันไม่ถูกต้อง — กรุณาพิมพ์คำว่า "เริ่มปีใหม่" ให้ตรงทุกตัวอักษรเพื่อยืนยันการล้างข้อมูล';
			} else {
				$yinfo = $years[$target_yr];
				$rc = mo_my_connect_year_db($yinfo['db'], $yinfo['db_user'] ?? '', $yinfo['db_pass'] ?? '');
				if (empty($rc['ok'])) {
					$mo_err = "เชื่อมต่อฐานข้อมูล {$yinfo['db']} ไม่สำเร็จ: " . $rc['error'];
				} else {
					@set_time_limit(180);
					$conn = $rc['conn'];
					$targets = $mo_new_year_wipe_tables;
					if ($wipe_leave) {
						$targets = array_merge($targets, $mo_leave_tables);
					}
					$wiped = 0;
					foreach ($targets as $tbl) {
						$tchk = @mysqli_query($conn, "SHOW TABLES LIKE '{$tbl}'");
						if (!$tchk || mysqli_num_rows($tchk) === 0) continue;
						if (@mysqli_query($conn, "TRUNCATE TABLE `{$tbl}`")) {
							$wiped++;
						}
					}
					// รีเซ็ต pageview ผู้ใช้ และตั้งปีสารบรรณเป็นปีนี้
					@mysqli_query($conn, "UPDATE `web_user` SET pageview = 0");
					$esc_yr = mysqli_real_escape_string($conn, $target_yr);
					$tchk_yc = @mysqli_query($conn, "SHOW TABLES LIKE 'web_years_category'");
					if ($tchk_yc && mysqli_num_rows($tchk_yc) > 0) {
						@mysqli_query($conn, "INSERT INTO `web_years_category` (`name`, `level`) VALUES ('{$esc_yr}', '1')");
					}
					@mysqli_close($conn);
					if (function_exists('mo_sec_audit_log')) {
						mo_sec_audit_log('reset_new_year', (string)($_SESSION['admin_user'] ?? 'admin'), "ล้างข้อมูลขึ้นปีใหม่ พ.ศ. {$target_yr} (DB: {$yinfo['db']}, ล้าง {$wiped} ตาราง)", 'admin');
					}
					$mo_msg = "ล้างข้อมูลสำหรับขึ้นปีใหม่ พ.ศ. {$target_yr} (ฐานข้อมูล {$yinfo['db']}) เรียบร้อยแล้ว! ล้างตารางเอกสารไปทั้งหมด {$wiped} ตาราง (รายชื่อบุคลากร โรงเรียน และหมวดหมู่ยังคงอยู่ครบ)";
				}
			}
		}

		// 8) ตรวจสอบหรืออัปเกรดโครงสร้างฐานข้อมูลเก่า (myoffices) -> ใหม่ + แปลง MyISAM -> InnoDB + ลบตารางที่ไม่ได้ใช้งาน
		elseif (in_array($act, array('check_schema', 'upgrade_schema', 'convert_innodb', 'drop_unused_tables'), true)) {
			$target_yr = trim((string)($_POST['target_year'] ?? ''));
			if (!isset($years[$target_yr])) {
				$mo_err = 'ไม่พบปี พ.ศ. ที่ต้องการตรวจสอบโครงสร้าง';
			} else {
				$yinfo = $years[$target_yr];
				$rc = mo_my_connect_year_db($yinfo['db'], $yinfo['db_user'] ?? '', $yinfo['db_pass'] ?? '');
				if (empty($rc['ok'])) {
					$mo_err = "เชื่อมต่อฐานข้อมูล {$yinfo['db']} ไม่สำเร็จ: " . $rc['error'];
				} else {
					$conn = $rc['conn'];
					if ($act === 'check_schema') {
						$insp = mo_schema_inspect($conn, $yinfo['db']);
						$mo_schema_report = array(
							'year' => $target_yr,
							'db'   => $yinfo['db'],
							'plan' => $insp,
						);
						if (empty($insp['needs_attention'])) {
							$mo_msg = "ตรวจสอบฐานข้อมูลปี พ.ศ. {$target_yr} ({$yinfo['db']}): โครงสร้างครบถ้วน เป็น InnoDB ทุกตาราง และไม่พบตารางค้างที่ไม่ได้ใช้งานแล้ว ✅";
						}
					} elseif ($act === 'upgrade_schema') {
						$res_up = mo_schema_upgrade_apply($conn, $yinfo['db']);
						if ($res_up['ok']) {
							$mo_msg = $res_up['message'];
							if (function_exists('mo_sec_audit_log')) {
								mo_sec_audit_log('upgrade_legacy_schema', (string)($_SESSION['admin_user'] ?? 'admin'), "อัปเกรดโครงสร้างฐานเก่า พ.ศ. {$target_yr} (DB: {$yinfo['db']}, +{$res_up['tables_added']} ตาราง, +{$res_up['cols_added']} คอลัมน์, ขยาย {$res_up['cols_widened']} คอลัมน์)", 'admin');
							}
						} else {
							$mo_err = "อัปเกรดฐานข้อมูล {$yinfo['db']} พบข้อผิดพลาดบางส่วน: " . implode(' | ', $res_up['errors']);
						}
						$insp_after = mo_schema_inspect($conn, $yinfo['db']);
						if (!empty($insp_after['needs_attention'])) {
							$mo_schema_report = array('year' => $target_yr, 'db' => $yinfo['db'], 'plan' => $insp_after);
						}
					} elseif ($act === 'convert_innodb') {
						$res_cv = mo_schema_convert_to_innodb($conn, $yinfo['db']);
						if ($res_cv['ok']) {
							$mo_msg = $res_cv['message'] . ' ✅';
							if (function_exists('mo_sec_audit_log')) {
								mo_sec_audit_log('convert_innodb', (string)($_SESSION['admin_user'] ?? 'admin'), "แปลง MyISAM เป็น InnoDB พ.ศ. {$target_yr} (DB: {$yinfo['db']}, แปลง {$res_cv['converted']} ตาราง)", 'admin');
							}
						} else {
							$mo_err = "แปลง InnoDB ในฐานข้อมูล {$yinfo['db']} สำเร็จ {$res_cv['converted']} ตาราง แต่พบข้อผิดพลาด: " . implode(' | ', $res_cv['errors']);
						}
						$insp_after = mo_schema_inspect($conn, $yinfo['db']);
						if (!empty($insp_after['needs_attention'])) {
							$mo_schema_report = array('year' => $target_yr, 'db' => $yinfo['db'], 'plan' => $insp_after);
						}
					} elseif ($act === 'drop_unused_tables') {
						$sel_tbls = isset($_POST['unused_tables']) && is_array($_POST['unused_tables']) ? $_POST['unused_tables'] : array();
						if (empty($sel_tbls)) {
							$mo_err = 'กรุณาเลือกอย่างน้อย 1 ตารางที่ต้องการลบ';
						} else {
							$res_dr = mo_schema_drop_unused_tables($conn, $yinfo['db'], $sel_tbls);
							if ($res_dr['ok']) {
								$mo_msg = $res_dr['message'] . ' ✅';
								if (function_exists('mo_sec_audit_log')) {
									mo_sec_audit_log('drop_unused_tables', (string)($_SESSION['admin_user'] ?? 'admin'), "ลบตารางไม่ได้ใช้งาน พ.ศ. {$target_yr} (DB: {$yinfo['db']}, ลบ " . implode(', ', $res_dr['dropped_list']) . ")", 'admin');
								}
							} else {
								$mo_err = "ลบตารางไม่ได้ใช้งานใน {$yinfo['db']} พบข้อผิดพลาด: " . implode(' | ', $res_dr['errors']);
							}
						}
						$insp_after = mo_schema_inspect($conn, $yinfo['db']);
						if (!empty($insp_after['needs_attention'])) {
							$mo_schema_report = array('year' => $target_yr, 'db' => $yinfo['db'], 'plan' => $insp_after);
						}
					}
					@mysqli_close($conn);
				}
			}
		}

		// 9) นำเข้าไฟล์ฐานข้อมูลเก่า (.sql / .sql.gz) อัตโนมัติ (แก้แถวซ้ำ #1062 + อัปเกรดโครงสร้างให้อัตโนมัติ)
		elseif ($act === 'import_legacy_sql') {
			$target_yr    = trim((string)($_POST['target_year'] ?? ''));
			$server_file  = basename(trim((string)($_POST['server_sql_file'] ?? '')));
			$auto_upgrade = !empty($_POST['auto_upgrade_schema']);
			$bkp_dir      = dirname(dirname(dirname(__FILE__))) . '/backups';

			if (!isset($years[$target_yr])) {
				$mo_err = 'กรุณาเลือกปี พ.ศ. ที่ต้องการนำเข้าไฟล์ SQL';
			} else {
				$sql_path = '';
				$is_gz = false;
				$src_label = '';

				if (!empty($_FILES['sql_file']['tmp_name']) && is_uploaded_file($_FILES['sql_file']['tmp_name'])) {
					$sql_path = $_FILES['sql_file']['tmp_name'];
					$orig_name = (string)($_FILES['sql_file']['name'] ?? 'upload.sql');
					$is_gz = (strtolower(pathinfo($orig_name, PATHINFO_EXTENSION)) === 'gz');
					$src_label = $orig_name;
				} elseif ($server_file !== '' && preg_match('/^[A-Za-z0-9._-]+\.(sql|gz)$/i', $server_file) && is_file($bkp_dir . '/' . $server_file)) {
					$sql_path = $bkp_dir . '/' . $server_file;
					$is_gz = (strtolower(pathinfo($server_file, PATHINFO_EXTENSION)) === 'gz');
					$src_label = 'backups/' . $server_file;
				} else {
					$mo_err = 'กรุณาเลือกอัปโหลดไฟล์ .sql / .sql.gz หรือเลือกไฟล์ที่วางไว้ในโฟลเดอร์ backups/';
				}

				if ($mo_err === '') {
					$yinfo = $years[$target_yr];
					$rc = mo_my_connect_year_db($yinfo['db'], $yinfo['db_user'] ?? '', $yinfo['db_pass'] ?? '');
					if (empty($rc['ok'])) {
						$mo_err = "เชื่อมต่อฐานข้อมูล {$yinfo['db']} ไม่สำเร็จ: " . $rc['error'];
					} else {
						$conn = $rc['conn'];
						$imp = mo_sql_import_stream($conn, $sql_path, $is_gz);
						if (!$imp['ok']) {
							$mo_err = 'นำเข้าไฟล์ SQL ไม่สำเร็จ: ' . $imp['error'];
						} else {
							$extra = array("รันคำสั่ง SQL สำเร็จ {$imp['executed']} คำสั่ง");
							if (!empty($imp['dedup_notes'])) {
								$extra[] = implode(', ', $imp['dedup_notes']);
							}
							if ($auto_upgrade) {
								$up = mo_schema_upgrade_apply($conn, $yinfo['db']);
								if ($up['ok']) {
									$extra[] = "อัปเกรดโครงสร้างใหม่แล้ว (+{$up['tables_added']} ตาราง, +{$up['cols_added']} คอลัมน์, ขยาย {$up['cols_widened']} คอลัมน์)";
								}
							}
							if (!empty($imp['warnings'])) {
								$extra[] = 'คำเตือนเล็กน้อย: ' . implode(' | ', array_slice($imp['warnings'], 0, 3));
							}
							if (function_exists('mo_sec_audit_log')) {
								mo_sec_audit_log('import_legacy_sql', (string)($_SESSION['admin_user'] ?? 'admin'), "นำเข้า SQL เก่า พ.ศ. {$target_yr} (DB: {$yinfo['db']}, ไฟล์: {$src_label}, {$imp['executed']} คำสั่ง)", 'admin');
							}
							$mo_msg = "นำเข้าฐานข้อมูลเก่า ปี พ.ศ. {$target_yr} ({$yinfo['db']}) เสร็จสมบูรณ์! — " . implode(' · ', $extra);
						}
						@mysqli_close($conn);
					}
				}
			}
		}
	}

	$cfg = mo_years_load_config();
	$years = $cfg['years'];
	$latest_year = $cfg['latest_year'];
	$auto_rollover = !empty($cfg['auto_rollover']);
}

$mo_token = mo_form_token_new('manage_years');
$max_yr = 2568;
foreach (array_keys($years) as $yk) {
	if (intval($yk) > $max_yr) $max_yr = intval($yk);
}
$suggested_next = (string)($max_yr + 1);
$suggested_color = mo_year_default_color($suggested_next);

$edit_yr = trim((string)($_GET['edit_year'] ?? ''));
$edit_cfg = ($edit_yr !== '' && isset($years[$edit_yr])) ? $years[$edit_yr] : null;
?>
<div class="container-xl py-3 px-2 px-md-3">
<?php
mo_ui_page_header(
	'จัดการปี พ.ศ. (Multi-Year) & เชื่อมต่อฐานข้อมูล',
	'โหมดใช้งานข้ามปีแบบไร้รอยต่อ · ปีหลักปัจจุบัน: พ.ศ. ' . $latest_year . ' (' . DB_NAME . ' / ' . DATA_DIR . '/)',
	array(
		array('label' => '← กลับหน้าจัดการระบบ', 'href' => 'index.php?name=admin&file=main', 'class' => 'btn-outline-secondary'),
		array('label' => '📁 จัดการ / Mount โฟลเดอร์รายปี', 'href' => 'index.php?name=admin&file=data_subfolders', 'class' => 'btn-outline-primary'),
	)
);
mo_ui_alert($mo_msg, 'success');
mo_ui_alert($mo_err, 'danger');
?>

<div class="card border-0 shadow-sm mb-3">
	<div class="card-body py-3 d-flex flex-wrap align-items-center justify-content-between gap-2">
		<div>
			<div class="fw-bold text-dark">🔄 ระบบสลับปีอัตโนมัติ (Auto-Rollover) &amp; การซ่อนปีอนาคต</div>
			<div class="small text-muted">
				สามารถสร้างฐานข้อมูลเปล่า (0 ตาราง) ล่วงหน้า 1–10 ปีมารอไว้ได้ โดยปีที่ยังไม่ถึงวันที่ 1 ม.ค. ของปีนั้นจะถูก <strong>ซ่อนจากผู้ใช้ทั่วไปอัตโนมัติ</strong>
				และเมื่อถึงปี พ.ศ. ใหม่ ระบบจะโคลนโครงสร้าง + ข้อมูลตั้งต้นจากปีปัจจุบันพร้อมสลับใช้งานทันที
			</div>
		</div>
		<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0 d-flex align-items-center gap-2">
			<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
			<input type="hidden" name="mo_year_action" value="toggle_auto_rollover">
			<span class="badge <?=$auto_rollover ? 'text-bg-success' : 'text-bg-secondary';?>">
				<?=$auto_rollover ? 'เปิดอัตโนมัติอยู่' : 'ปิดอยู่';?>
			</span>
			<button type="submit" class="btn btn-sm <?=$auto_rollover ? 'btn-outline-secondary' : 'btn-primary';?> fw-semibold">
				<?=$auto_rollover ? 'ปิดสลับปีอัตโนมัติ' : 'เปิดสลับปีอัตโนมัติ';?>
			</button>
		</form>
	</div>
</div>

<?php

if (!empty($mo_schema_report) && !empty($mo_schema_report['plan']['needs_attention'])) {
	$sr_yr = $mo_schema_report['year'];
	$sr_db = $mo_schema_report['db'];
	$sr_p  = $mo_schema_report['plan'];
	$sr_myisam = !empty($sr_p['myisam_tables']) ? $sr_p['myisam_tables'] : array();
	$sr_unused = !empty($sr_p['unused_tables']) ? $sr_p['unused_tables'] : array();
?>
<div class="card border-info shadow-sm mb-3">
	<div class="card-header bg-info bg-opacity-10 fw-bold d-flex flex-wrap justify-content-between align-items-center gap-2">
		<span>🔍 ผลตรวจสอบฐานข้อมูล ปี พ.ศ. <?=mo_e($sr_yr);?> (<code><?=mo_e($sr_db);?></code>)</span>
		<div class="d-flex flex-wrap gap-1">
			<?php if ($sr_p['up_to_date']) { ?>
				<span class="badge bg-success">โครงสร้างครบถ้วน</span>
			<?php } else { ?>
				<span class="badge bg-primary">ต้องเพิ่มโครงสร้าง <?=intval($sr_p['total_changes']);?> รายการ</span>
			<?php } ?>
			<?php if (!empty($sr_myisam)) { ?>
				<span class="badge bg-warning text-dark">MyISAM <?=count($sr_myisam);?> ตาราง</span>
			<?php } else { ?>
				<span class="badge bg-success">InnoDB ครบแล้ว</span>
			<?php } ?>
			<?php if (!empty($sr_unused)) { ?>
				<span class="badge bg-danger">ตารางไม่ใช้งาน <?=count($sr_unused);?> ตาราง</span>
			<?php } else { ?>
				<span class="badge bg-success">ไม่มีตารางค้าง</span>
			<?php } ?>
		</div>
	</div>
	<div class="card-body small">
		<?php if (!$sr_p['up_to_date']) { ?>
		<div class="p-3 mb-3 rounded border bg-light">
			<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
				<strong class="text-primary">1) อัปเกรดโครงสร้างตาราง/คอลัมน์ (พบ <?=intval($sr_p['total_changes']);?> รายการที่ขาด)</strong>
				<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
					<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
					<input type="hidden" name="mo_year_action" value="upgrade_schema">
					<input type="hidden" name="target_year" value="<?=mo_e($sr_yr);?>">
					<button type="submit" class="btn btn-primary btn-sm fw-bold" onclick="return confirm('ยืนยันอัปเกรดโครงสร้างฐานข้อมูล <?=mo_e($sr_db);?> ?\n\n(ระบบจะเพิ่มเฉพาะตาราง/คอลัมน์ที่ขาด ไม่ลบข้อมูลเดิม และ myoffices เดิมยังคงใช้งานร่วมได้ปกติ)');">
						⚡ อัปเกรดโครงสร้างทันที
					</button>
				</form>
			</div>
			<?php if (!empty($sr_p['missing_tables'])) { ?>
				<div class="mb-2"><strong>ตารางใหม่ที่จะสร้างเพิ่ม (<?=count($sr_p['missing_tables']);?> ตาราง):</strong> <code><?=mo_e(implode(', ', $sr_p['missing_tables']));?></code></div>
			<?php } ?>
			<?php if (!empty($sr_p['missing_cols'])) { ?>
				<div class="mb-2"><strong>คอลัมน์ใหม่ที่จะเพิ่ม (<?=count($sr_p['missing_cols']);?> คอลัมน์):</strong>
					<?php foreach ($sr_p['missing_cols'] as $mc) { echo '<code class="me-1">' . mo_e($mc['table'] . '.' . $mc['col']) . '</code>'; } ?>
				</div>
			<?php } ?>
			<?php if (!empty($sr_p['widen_cols'])) { ?>
				<div class="mb-0"><strong>คอลัมน์ที่จะขยายขนาด (<?=count($sr_p['widen_cols']);?> คอลัมน์):</strong>
					<?php foreach ($sr_p['widen_cols'] as $wc) { echo '<code class="me-1">' . mo_e($wc['table'] . '.' . $wc['col'] . ' (' . $wc['from'] . ')') . '</code>'; } ?>
				</div>
			<?php } ?>
		</div>
		<?php } ?>

		<?php if (!empty($sr_unused)) { ?>
		<div class="p-3 mb-3 rounded border border-danger border-opacity-50 bg-danger bg-opacity-10">
			<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
				<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
				<input type="hidden" name="mo_year_action" value="drop_unused_tables">
				<input type="hidden" name="target_year" value="<?=mo_e($sr_yr);?>">
				<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
					<strong class="text-danger">🗑️ ตารางเก่าที่ไม่ได้ใช้งานในระบบแล้ว (พบ <?=count($sr_unused);?> ตาราง)</strong>
					<button type="submit" class="btn btn-danger btn-sm fw-bold" onclick="return confirm('ยืนยันลบตารางเก่าที่เลือกออกจากฐานข้อมูล <?=mo_e($sr_db);?> ?\n\n(การลบตารางไม่สามารถย้อนกลับได้ แนะนำให้สำรองฐานข้อมูลก่อนดำเนินการ)');">
						🗑️ ลบตารางที่เลือก
					</button>
				</div>
				<div class="table-responsive bg-white rounded border">
					<table class="table table-sm table-hover mb-0 align-middle">
						<thead class="table-light">
							<tr>
								<th style="width:36px;" class="text-center">เลือก</th>
								<th>ชื่อตาราง</th>
								<th class="text-center">Engine</th>
								<th class="text-end">แถว</th>
								<th class="text-end">ขนาด (KB)</th>
								<th>หมายเหตุ</th>
							</tr>
						</thead>
						<tbody>
							<?php foreach ($sr_unused as $ut) { ?>
							<tr>
								<td class="text-center">
									<input type="checkbox" class="form-check-input" name="unused_tables[]" value="<?=mo_e($ut['table']);?>" checked>
								</td>
								<td class="font-monospace fw-semibold"><?=mo_e($ut['table']);?></td>
								<td class="text-center"><span class="badge bg-secondary"><?=mo_e($ut['engine']);?></span></td>
								<td class="text-end"><?=number_format($ut['rows']);?></td>
								<td class="text-end"><?=number_format($ut['size_kb'], 2);?></td>
								<td class="text-muted"><?=mo_e($ut['reason']);?></td>
							</tr>
							<?php } ?>
						</tbody>
					</table>
				</div>
			</form>
		</div>
		<?php } ?>

		<?php if (!empty($sr_myisam)) { ?>
		<div class="p-3 mb-0 rounded border border-warning border-opacity-75 bg-warning bg-opacity-10">
			<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
				<div>
					<strong class="text-dark">🔄 แปลง Storage Engine (MyISAM → InnoDB) — พบตาราง MyISAM <?=count($sr_myisam);?> ตาราง</strong>
					<div class="text-muted mt-1">InnoDB รองรับผู้ใช้งานพร้อมกันได้ดีกว่า ไม่ล็อกทั้งตาราง และมีระบบกู้คืนอัตโนมัติเมื่อเซิร์ฟเวอร์ดับ (แนะนำให้ลบตารางที่ไม่ได้ใช้งานก่อนแปลง)</div>
				</div>
				<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
					<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
					<input type="hidden" name="mo_year_action" value="convert_innodb">
					<input type="hidden" name="target_year" value="<?=mo_e($sr_yr);?>">
					<button type="submit" class="btn btn-warning btn-sm fw-bold text-dark" onclick="return confirm('ยืนยันแปลงตาราง MyISAM ทั้งหมด (<?=count($sr_myisam);?> ตาราง) ในฐานข้อมูล <?=mo_e($sr_db);?> เป็น InnoDB ?\n\n(อาจใช้เวลาสักครู่ตามขนาดข้อมูล แนะนำให้สำรองฐานข้อมูลไว้ก่อน)');">
						🔄 แปลงทั้งหมดเป็น InnoDB (<?=count($sr_myisam);?> ตาราง)
					</button>
				</form>
			</div>
			<details class="mt-2">
				<summary class="text-secondary" style="cursor:pointer;">ดูรายชื่อตาราง MyISAM ทั้งหมด (<?=count($sr_myisam);?> ตาราง)</summary>
				<div class="mt-2 p-2 bg-white rounded border font-monospace" style="max-height:160px;overflow-y:auto;line-height:1.8;">
					<?php foreach ($sr_myisam as $mt) {
						echo '<span class="badge bg-light text-dark border me-1 mb-1">' . mo_e($mt['table']) . ' (' . number_format($mt['rows']) . ')</span>';
					} ?>
				</div>
			</details>
		</div>
		<?php } ?>
	</div>
</div>
<?php }

mo_ui_card_start('รายการปี พ.ศ. ที่มีในระบบ (' . count($years) . ' ปี)');
$__past_shown = array();
$__past_hidden = array();
foreach ($years as $__yk => $__ycfg) {
	$__yk_s = (string)$__yk;
	if ($__yk_s === (string)$latest_year) continue;
	if (function_exists('mo_is_future_year') && mo_is_future_year($__yk_s, $latest_year)) continue;
	if (function_exists('mo_year_shows_pending') && mo_year_shows_pending($__yk_s, $years)) {
		$__past_shown[] = $__yk_s;
	} else {
		$__past_hidden[] = $__yk_s;
	}
}
$__prev_one_yr = (string)(intval($latest_year) - 1);
?>
<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 p-2 px-3 mb-3 rounded border bg-light">
	<div class="small">
		<strong>📋 การแสดง "งานค้างหน้าแรก" (ปีเก่า):</strong>
		<?php if (!empty($__past_shown)) { ?>
			<span class="badge text-bg-success ms-1">โชว์อยู่: พ.ศ. <?=mo_e(implode(', ', $__past_shown));?></span>
		<?php } else { ?>
			<span class="badge text-bg-secondary ms-1">ปิดโชว์งานค้างปีเก่าทั้งหมด</span>
		<?php } ?>
		<?php if (!empty($__past_hidden)) { ?>
			<span class="badge text-bg-light text-dark border ms-1">ไม่โชว์: พ.ศ. <?=mo_e(implode(', ', $__past_hidden));?></span>
		<?php } ?>
		<div class="text-muted mt-1" style="font-size:0.78rem;">ปีที่ตั้งเป็น <strong>ไม่โชว์งานค้าง</strong> จะถูกซ่อนจากกล่อง "เอกสารรอดำเนินการ" หน้าแรกและข้ามการคิวรีเพื่อให้หน้าแรกเร็วขึ้น (ยังเปิดดูรายงานย้อนหลังได้ปกติ)</div>
	</div>
	<div class="d-flex flex-wrap gap-1">
		<?php if (isset($years[$__prev_one_yr])) { ?>
		<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
			<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
			<input type="hidden" name="mo_year_action" value="pending_preset">
			<input type="hidden" name="preset" value="prev_one">
			<button type="submit" class="btn btn-outline-primary btn-sm">โชว์เฉพาะปี <?=mo_e($__prev_one_yr);?></button>
		</form>
		<?php } ?>
		<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
			<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
			<input type="hidden" name="mo_year_action" value="pending_preset">
			<input type="hidden" name="preset" value="all_on">
			<button type="submit" class="btn btn-outline-success btn-sm">โชว์ทุกปีเก่า</button>
		</form>
		<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
			<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
			<input type="hidden" name="mo_year_action" value="pending_preset">
			<input type="hidden" name="preset" value="all_off">
			<button type="submit" class="btn btn-outline-secondary btn-sm">ซ่อนปีเก่าทั้งหมด</button>
		</form>
	</div>
</div>
<?php
mo_ui_table_start(array(
	array('label' => 'ปี พ.ศ.', 'class' => 'text-center'),
	'สีธีมประจำปี',
	'ฐานข้อมูล / ผู้ใช้ DB',
	'โฟลเดอร์ไฟล์แนบ',
	array('label' => 'สถานะระบบปี', 'class' => 'text-center'),
	array('label' => 'จัดการ', 'class' => 'text-center'),
));
foreach ($years as $yr => $ycfg) {
	$tbl_cnt = mo_year_db_table_count($ycfg);
	$db_ok = ($tbl_cnt >= 0);
	$db_initialized = $db_ok && ($tbl_cnt > 0) && mo_year_db_is_initialized($ycfg);
	$dir_ok = is_dir(dirname(dirname(dirname(__FILE__))) . DIRECTORY_SEPARATOR . $ycfg['data_dir']);
	$is_latest = ((string)$yr === (string)$latest_year);
	$is_future = function_exists('mo_is_future_year') && mo_is_future_year($yr, $latest_year);
	$y_color = mo_year_sanitize_color(isset($ycfg['color']) ? $ycfg['color'] : '', $yr);
	$y_user_lbl = !empty($ycfg['db_user']) ? $ycfg['db_user'] : (DB_USERNAME . ' (ค่ากลาง)');
?>
	<tr class="<?=$is_latest ? 'table-primary' : ($is_future ? 'table-light' : '');?>">
		<td class="text-center">
			<div class="fw-bold fs-6">พ.ศ. <?=mo_e($yr);?></div>
			<div class="d-flex flex-wrap justify-content-center gap-1 mt-1">
				<?php if ($is_latest) echo mo_ui_badge('ปีหลักปัจจุบัน', 'primary'); ?>
				<?php if ($is_future) echo mo_ui_badge('ปีอนาคต', 'secondary'); ?>
			</div>
		</td>
		<td>
			<form method="post" action="index.php?name=admin&amp;file=manage_years" class="d-flex align-items-center gap-2 m-0 mo-year-hex-form">
				<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
				<input type="hidden" name="mo_year_action" value="set_color">
				<input type="hidden" name="target_year" value="<?=mo_e($yr);?>">
				<span class="d-inline-block rounded border shadow-sm mo-hex-swatch" style="width:28px;height:28px;background:<?=mo_e($y_color);?>;flex-shrink:0;" title="ตัวอย่างสี <?=mo_e($y_color);?>"></span>
				<input type="text" name="year_color" value="<?=mo_e($y_color);?>" maxlength="7" pattern="^#?[0-9a-fA-F]{3,6}$" class="form-control form-control-sm font-monospace text-center mo-hex-input" style="width:92px;" placeholder="#0b5cad" title="รหัสสี HEX ประจำปี พ.ศ. <?=mo_e($yr);?>" required>
				<button type="submit" class="btn btn-outline-primary btn-sm">บันทึกสี</button>
			</form>
		</td>
		<td>
			<div class="fw-semibold font-monospace"><?=mo_e($ycfg['db']);?></div>
			<div class="small text-muted">User: <code><?=mo_e($y_user_lbl);?></code></div>
			<div class="mt-1">
				<?php if (!$db_ok) { ?>
					<?=mo_ui_badge('เชื่อมต่อไม่ได้', 'danger');?>
				<?php } elseif (!$db_initialized && $tbl_cnt === 0) { ?>
					<?=mo_ui_badge('เชื่อมต่อได้ · ฐานข้อมูลเปล่า (0 ตาราง)', 'warning');?>
				<?php } elseif (!$db_initialized) { ?>
					<?=mo_ui_badge('เชื่อมต่อได้ · รอโคลนตารางหลัก (มี ' . $tbl_cnt . ' ตารางล่วงหน้า)', 'warning');?>
				<?php } else { ?>
					<?=mo_ui_badge('เชื่อมต่อได้ปกติ (' . $tbl_cnt . ' ตาราง)', 'success');?>
				<?php } ?>
			</div>
		</td>
		<td>
			<div class="fw-semibold font-monospace"><?=mo_e($ycfg['data_dir']);?>/</div>
			<?php if (!empty($ycfg['external_path'])) { ?>
				<div class="small text-muted font-monospace">🔗 <?=mo_e($ycfg['external_path']);?></div>
			<?php } ?>
			<div class="mt-1"><?=$dir_ok ? mo_ui_badge('พบโฟลเดอร์', 'success') : mo_ui_badge('ยังไม่พบโฟลเดอร์', 'warning');?></div>
		</td>
		<td class="text-center">
			<?php if ($is_future) { ?>
				<div class="d-flex flex-column align-items-center gap-1">
					<?=mo_ui_badge('🔒 ซ่อนจากผู้ใช้ทั่วไป (ยังไม่ถึงปี)', 'secondary');?>
					<span class="text-muted" style="font-size:0.75rem;">
						<?=!$db_initialized ? 'รอโคลนอัตโนมัติเมื่อขึ้นปี ' . mo_e($yr) : 'เตรียมฐานข้อมูลแล้ว · รอขึ้นปี ' . mo_e($yr);?>
					</span>
				</div>
			<?php } elseif ($is_latest) { ?>
				<div class="d-flex flex-column align-items-center gap-1">
					<?=mo_ui_badge('ปีปัจจุบัน (บันทึกใหม่)', 'success');?>
					<span class="text-muted" style="font-size:0.74rem;">แสดงงานค้างปีปัจจุบันอัตโนมัติ</span>
				</div>
			<?php } else {
				$show_pending = function_exists('mo_year_shows_pending') ? mo_year_shows_pending($yr, $years) : true;
			?>
				<div class="d-flex flex-column align-items-center gap-1">
					<?php if ($show_pending) { ?>
						<?=mo_ui_badge('📋 โชว์งานค้าง', 'success');?>
					<?php } else { ?>
						<?=mo_ui_badge('🙈 ไม่โชว์งานค้าง', 'secondary');?>
					<?php } ?>
					<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
						<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
						<input type="hidden" name="mo_year_action" value="toggle_show_pending">
						<input type="hidden" name="target_year" value="<?=mo_e($yr);?>">
						<button type="submit" class="btn btn-sm py-0 px-2 <?=$show_pending ? 'btn-outline-secondary' : 'btn-outline-primary';?>" style="font-size:0.76rem;white-space:nowrap;">
							<?=$show_pending ? 'ซ่อนงานค้างปีนี้' : 'เปิดโชว์งานค้างปีนี้';?>
						</button>
					</form>
					<span class="text-muted" style="font-size:0.72rem;">ดูรายงานย้อนหลังได้ปกติ</span>
				</div>
			<?php } ?>
		</td>
		<td class="text-center">
			<div class="d-flex flex-wrap justify-content-center gap-1">
				<?php if (!$is_future && $db_initialized) { ?>
					<a href="index.php?name=tkk1&amp;file=tabainban&amp;op=tkk1_read&amp;yr=<?=urlencode($yr);?>" class="btn btn-outline-primary btn-sm">ดูรายงานปีนี้</a>
				<?php } ?>
				<a href="index.php?name=admin&amp;file=manage_years&amp;edit_year=<?=urlencode($yr);?>#mo-year-form" class="btn btn-outline-secondary btn-sm">แก้ไข DB</a>

				<?php if ($db_ok && !$db_initialized && !$is_latest) { ?>
				<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
					<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
					<input type="hidden" name="mo_year_action" value="prepare_future_year">
					<input type="hidden" name="target_year" value="<?=mo_e($yr);?>">
					<button type="submit" class="btn btn-warning btn-sm fw-semibold text-dark" onclick="return confirm('โคลนโครงสร้างและข้อมูลตั้งต้น (บุคลากร โรงเรียน หมวดหมู่ และข้อมูลลาปีงบประมาณ) จากปี <?=mo_e($latest_year);?> ไปเตรียมไว้ในฐานข้อมูล <?=mo_e($ycfg['db']);?> ล่วงหน้า?');">⚡ เตรียมฐานข้อมูลล่วงหน้า</button>
				</form>
				<?php } ?>

				<?php if (!$is_latest && $db_initialized) { ?>
				<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
					<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
					<input type="hidden" name="mo_year_action" value="set_latest">
					<input type="hidden" name="target_year" value="<?=mo_e($yr);?>">
					<button type="submit" class="btn btn-primary btn-sm" onclick="return confirm('ตั้งปี พ.ศ. <?=mo_e($yr);?> เป็นปีปัจจุบัน (ฐานข้อมูลหลักสำหรับ Login) ?');">ตั้งเป็นปีปัจจุบัน</button>
				</form>
				<?php } ?>

				<?php if ($db_initialized) { ?>
				<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
					<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
					<input type="hidden" name="mo_year_action" value="check_schema">
					<input type="hidden" name="target_year" value="<?=mo_e($yr);?>">
					<button type="submit" class="btn btn-outline-info btn-sm" title="ตรวจสอบและอัปเกรดโครงสร้างฐานข้อมูลเก่า แปลง MyISAM เป็น InnoDB และลบตารางที่ไม่ได้ใช้งาน">🔧 ตรวจ/อัปเกรดฐานเก่า</button>
				</form>
				<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
					<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
					<input type="hidden" name="mo_year_action" value="optimize_indexes">
					<input type="hidden" name="target_year" value="<?=mo_e($yr);?>">
					<button type="submit" class="btn btn-outline-success btn-sm" title="เพิ่ม Index ช่วยให้หน้าแรกและค้นหาเร็วขึ้น">เร่งความเร็ว DB</button>
				</form>
				<?php } ?>

				<?php if (!$is_latest) { ?>
				<form method="post" action="index.php?name=admin&amp;file=manage_years" class="m-0">
					<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
					<input type="hidden" name="mo_year_action" value="remove_year">
					<input type="hidden" name="target_year" value="<?=mo_e($yr);?>">
					<button type="submit" class="btn btn-outline-danger btn-sm" onclick="return confirm('นำปี พ.ศ. <?=mo_e($yr);?> ออกจากรายการ? (ไม่ลบฐานข้อมูลและไฟล์จริง)');">นำออก</button>
				</form>
				<?php } ?>
			</div>
		</td>
	</tr>
<?php
}
mo_ui_table_end();
mo_ui_card_end();
?>

<div id="mo-year-form" class="mt-4">
<?php
mo_ui_card_start(
	$edit_cfg ? ('แก้ไขการเชื่อมต่อฐานข้อมูล ปี พ.ศ. ' . $edit_yr) : 'เพิ่ม / เชื่อมต่อฐานข้อมูลปี พ.ศ.',
	'สร้างและนำเข้าฐานข้อมูลใน phpMyAdmin / โฮสติ้งให้เรียบร้อยก่อน แล้วกรอกข้อมูลเชื่อมต่อด้านล่าง'
);
?>
	<form method="post" action="index.php?name=admin&amp;file=manage_years" autocomplete="off">
		<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
		<input type="hidden" name="mo_year_action" value="save_year_conn">
		<?php if ($edit_cfg) { ?><input type="hidden" name="is_edit" value="1"><?php } ?>

		<div class="row g-3">
			<div class="col-12 col-sm-4 col-md-2">
				<label class="form-label fw-semibold small" for="mo-year-be">ปี พ.ศ.</label>
				<input id="mo-year-be" type="text" name="year_be" value="<?=mo_e($edit_cfg ? $edit_yr : $suggested_next);?>" maxlength="4" pattern="25[0-9]{2}" class="form-control fw-bold" <?=$edit_cfg ? 'readonly' : 'required';?>>
			</div>
			<div class="col-12 col-sm-8 col-md-4">
				<label class="form-label fw-semibold small" for="mo-db-name">ชื่อฐานข้อมูล (DB Name)</label>
				<input id="mo-db-name" type="text" name="db_name" value="<?=mo_e($edit_cfg ? $edit_cfg['db'] : '');?>" class="form-control font-monospace" placeholder="เช่น e_office_2566" required>
			</div>
			<div class="col-12 col-sm-6 col-md-3">
				<label class="form-label fw-semibold small" for="mo-db-user">ชื่อผู้ใช้ฐานข้อมูล (DB User)</label>
				<input id="mo-db-user" type="text" name="db_user" value="<?=mo_e($edit_cfg ? ($edit_cfg['db_user'] ?? '') : '');?>" class="form-control font-monospace" placeholder="เว้นว่าง = ใช้ค่ากลาง">
			</div>
			<div class="col-12 col-sm-6 col-md-3">
				<label class="form-label fw-semibold small" for="mo-db-pass">รหัสผ่านฐานข้อมูล (DB Pass)</label>
				<input id="mo-db-pass" type="password" name="db_pass" value="" class="form-control font-monospace" autocomplete="new-password" placeholder="<?=$edit_cfg && !empty($edit_cfg['db_user']) ? 'เว้นว่าง = ใช้รหัสเดิม' : 'เว้นว่าง = ใช้ค่ากลาง';?>">
			</div>

			<div class="col-12 col-md-4">
				<label class="form-label fw-semibold small" for="mo-data-dir">โฟลเดอร์ไฟล์แนบ (ชื่อโฟลเดอร์ หรือ Path เต็ม)</label>
				<input id="mo-data-dir" type="text" name="data_dir" value="<?=mo_e($edit_cfg ? (!empty($edit_cfg['external_path']) ? $edit_cfg['external_path'] : $edit_cfg['data_dir']) : ('data' . $suggested_next));?>" class="form-control font-monospace" placeholder="เช่น data2566 หรือ /www/wwwroot/myoffice65.sesaok.go.th/data" required>
				<div class="form-text">ใส่ Path เต็มได้ ระบบจะสร้าง Symlink เป็น <code>data25XX</code> ให้อัตโนมัติ</div>
			</div>
			<div class="col-12 col-md-8">
				<label class="form-label fw-semibold small" for="mo-year-color">สีธีมประจำปี (โค้ด HEX)</label>
				<?php $init_yr_color = $edit_cfg ? ($edit_cfg['color'] ?? $suggested_color) : $suggested_color; ?>
				<div class="d-flex flex-wrap align-items-center gap-2 mo-year-hex-form">
					<span id="mo-year-color-swatch" class="d-inline-block rounded border shadow-sm mo-hex-swatch" style="width:36px;height:36px;background:<?=mo_e($init_yr_color);?>;flex-shrink:0;"></span>
					<input type="text" id="mo-year-color" name="year_color" value="<?=mo_e($init_yr_color);?>" maxlength="7" pattern="^#?[0-9a-fA-F]{3,6}$" class="form-control font-monospace text-center mo-hex-input" style="width:110px;" placeholder="#0b5cad" required>
					<?php foreach (mo_year_color_presets() as $phex => $plabel) { ?>
						<button type="button" onclick="moSetYearHex('<?=$phex;?>')" title="<?=mo_e($plabel);?> (<?=$phex;?>)" class="btn p-0 rounded-circle border border-2 border-white shadow-sm" style="width:26px;height:26px;background:<?=$phex;?>;"></button>
					<?php } ?>
				</div>
			</div>

			<?php $init_show_pending = $edit_cfg ? (array_key_exists('show_pending', $edit_cfg) ? !empty($edit_cfg['show_pending']) : true) : true; ?>
			<div class="col-12">
				<input type="hidden" name="has_show_pending_field" value="1">
				<div class="form-check mb-1">
					<input class="form-check-input" type="checkbox" id="mo-show-pending" name="show_pending" value="1" <?=$init_show_pending ? 'checked' : '';?>>
					<label class="form-check-label small" for="mo-show-pending">โชว์งานค้างข้ามปีบนหน้าแรก (<code>เอกสารรอดำเนินการ</code> / <code>หนังสือรอดำเนินการ</code>)</label>
				</div>
				<?php if (!$edit_cfg) { ?>
				<div class="form-check mb-1">
					<input class="form-check-input" type="checkbox" id="mo-set-latest" name="set_as_latest" value="1">
					<label class="form-check-label small" for="mo-set-latest">ตั้งปีนี้เป็น <strong>ปีปัจจุบัน (ฐานข้อมูลหลักสำหรับ Login และสร้างเอกสารใหม่)</strong> ทันที</label>
				</div>
				<?php } ?>
			</div>

			<div class="col-12 pt-1 d-flex flex-wrap gap-2">
				<button type="submit" class="btn btn-primary fw-semibold px-4">
					<?=$edit_cfg ? 'บันทึกการแก้ไขปี พ.ศ. ' . mo_e($edit_yr) : '+ ทดสอบเชื่อมต่อ & เพิ่มปี พ.ศ.';?>
				</button>
				<?php if ($edit_cfg) { ?>
					<a href="index.php?name=admin&amp;file=manage_years" class="btn btn-outline-secondary fw-semibold">ยกเลิกการแก้ไข</a>
				<?php } ?>
			</div>
		</div>
	</form>
<?php mo_ui_card_end(); ?>
</div>

<!-- นำเข้าไฟล์ฐานข้อมูลเก่า (.sql / .sql.gz) อัตโนมัติ (แก้แถวซ้ำ #1062 + อัปเกรดโครงสร้างในขั้นตอนเดียว) -->
<?php
$mo_bkp_sql_files = array();
$__bkp_scan = dirname(dirname(dirname(__FILE__))) . '/backups';
if (is_dir($__bkp_scan)) {
	foreach (array_merge((array)glob($__bkp_scan . '/*.sql'), (array)glob($__bkp_scan . '/*.sql.gz')) as $__sf) {
		if (is_file($__sf)) {
			$mo_bkp_sql_files[] = array('name' => basename($__sf), 'mb' => round(filesize($__sf) / 1048576, 2));
		}
	}
}
?>
<div class="mt-4">
	<div class="card border-primary shadow-sm">
		<div class="card-header bg-primary bg-opacity-10 fw-bold text-primary">
			📥 นำเข้าไฟล์ฐานข้อมูลเก่า (.sql / .sql.gz) อัตโนมัติ (แก้แถวซ้ำ #1062 + อัปเกรดโครงสร้างทันที)
		</div>
		<div class="card-body">
			<p class="small text-muted mb-3">
				สร้างฐานข้อมูลเปล่าใน aaPanel แล้วเพิ่มการเชื่อมต่อปีด้านบนก่อน จากนั้นนำเข้าไฟล์ <code>.sql</code> หรือ <code>.sql.gz</code> ของปีนั้นผ่านช่องนี้ได้เลย
				ระบบจะ <strong>ตัดแถวซ้ำอัตโนมัติ (ไม่ติด Error #1062)</strong> และอัปเกรดโครงสร้างให้รองรับระบบใหม่โดยไม่กระทบ <code>myoffices</code> เดิม
				<br><span class="text-secondary">💡 หากไฟล์ใหญ่กว่าขนาดอัปโหลดของ PHP (<?=mo_e(ini_get('upload_max_filesize'));?>) ให้โยนไฟล์ไปไว้ในโฟลเดอร์ <code>backups/</code> ผ่าน aaPanel แล้วเลือกจากช่องด้านขวาได้เลย</span>
			</p>
			<form method="post" action="index.php?name=admin&amp;file=manage_years" enctype="multipart/form-data">
				<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
				<input type="hidden" name="mo_year_action" value="import_legacy_sql">
				<div class="row g-3 align-items-end">
					<div class="col-12 col-md-3">
						<label class="form-label fw-semibold small">เลือกปี พ.ศ. ปลายทาง</label>
						<select name="target_year" class="form-select form-select-sm" required>
							<option value="">-- เลือกปี พ.ศ. --</option>
							<?php foreach ($years as $yr => $ycfg) { ?>
								<option value="<?=mo_e($yr);?>">พ.ศ. <?=mo_e($yr);?> (<?=mo_e($ycfg['db']);?>)</option>
							<?php } ?>
						</select>
					</div>
					<div class="col-12 col-md-4">
						<label class="form-label fw-semibold small">อัปโหลดไฟล์ .sql หรือ .sql.gz</label>
						<input type="file" name="sql_file" accept=".sql,.gz" class="form-control form-control-sm">
					</div>
					<div class="col-12 col-md-3">
						<label class="form-label fw-semibold small">หรือเลือกจากโฟลเดอร์ <code>backups/</code></label>
						<select name="server_sql_file" class="form-select form-select-sm">
							<option value="">-- ไม่เลือก (ใช้อัปโหลด) --</option>
							<?php foreach ($mo_bkp_sql_files as $sf) { ?>
								<option value="<?=mo_e($sf['name']);?>"><?=mo_e($sf['name']);?> (<?=mo_e($sf['mb']);?> MB)</option>
							<?php } ?>
						</select>
					</div>
					<div class="col-12 col-md-2">
						<button type="submit" class="btn btn-primary btn-sm fw-bold w-100 py-2" onclick="return confirm('ยืนยันนำเข้าไฟล์ SQL ลงฐานข้อมูลปีที่เลือก? (อาจใช้เวลา 10-60 วินาทีตามขนาดไฟล์)');">
							🚀 นำเข้าทันที
						</button>
					</div>
					<div class="col-12">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" id="mo-auto-up" name="auto_upgrade_schema" value="1" checked>
							<label class="form-check-label small" for="mo-auto-up">
								อัปเกรดโครงสร้างฐานข้อมูลเก่า → ใหม่ (เพิ่มตาราง <code>*_snapshot</code> และคอลัมน์ใหม่) อัตโนมัติทันทีหลังนำเข้าเสร็จ
							</label>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>

<!-- ล้างข้อมูลสำหรับขึ้นปีใหม่ (ต้องพิมพ์คำว่า "เริ่มปีใหม่" ยืนยันซ้ำ) -->
<div class="mt-4">
	<div class="card border-danger shadow-sm">
		<div class="card-header bg-danger text-white fw-bold">
			⚠️ ล้างข้อมูลเอกสารสำหรับขึ้นปีใหม่ (Reset เริ่มนับ 1 ใหม่)
		</div>
		<div class="card-body">
			<p class="small text-muted mb-3">
				ใช้หลังจากที่คุณคัดลอก/นำเข้าฐานข้อมูลสำหรับปี พ.ศ. ใหม่เรียบร้อยแล้ว เพื่อล้างเอกสารเก่าทั้งหมดให้เริ่มนับเลข 1 ใหม่
				โดยระบบจะ <strong>เก็บรายชื่อบุคลากร โรงเรียน ผู้ดูแลระบบ กลุ่มงาน และหมวดหมู่ต่างๆ ไว้ครบถ้วน</strong>
				<span class="text-danger fw-semibold">(คำเตือน: การลบนี้ไม่สามารถย้อนกลับได้ กรุณาเลือกปีให้ถูกต้อง!)</span>
			</p>
			<form method="post" action="index.php?name=admin&amp;file=manage_years" id="mo-reset-year-form" onsubmit="return moConfirmResetYear(this);">
				<input type="hidden" name="mo_token" value="<?=mo_e($mo_token);?>">
				<input type="hidden" name="mo_year_action" value="reset_new_year">

				<div class="row g-3 align-items-end">
					<div class="col-12 col-md-4">
						<label class="form-label fw-semibold small" for="mo-reset-yr">เลือกปี พ.ศ. ที่ต้องการล้างข้อมูลเอกสาร</label>
						<select id="mo-reset-yr" name="target_year" class="form-select form-select-sm" required>
							<option value="">-- เลือกปี พ.ศ. --</option>
							<?php foreach ($years as $yr => $ycfg) { ?>
								<option value="<?=mo_e($yr);?>" data-db="<?=mo_e($ycfg['db']);?>">พ.ศ. <?=mo_e($yr);?> (ฐานข้อมูล: <?=mo_e($ycfg['db']);?>)</option>
							<?php } ?>
						</select>
					</div>

					<div class="col-12 col-md-4">
						<label class="form-label fw-semibold small" for="mo-confirm-phrase">
							พิมพ์คำว่า <code class="text-danger fw-bold">เริ่มปีใหม่</code> เพื่อยืนยัน
						</label>
						<input id="mo-confirm-phrase" type="text" name="confirm_phrase" class="form-control form-control-sm" placeholder="พิมพ์คำว่า เริ่มปีใหม่" autocomplete="off" required>
					</div>

					<div class="col-12 col-md-4">
						<button type="submit" class="btn btn-danger btn-sm fw-bold w-100 py-2">
							🗑️ ล้างข้อมูลเอกสารเพื่อเริ่มปีใหม่
						</button>
					</div>

					<div class="col-12">
						<div class="form-check">
							<input class="form-check-input" type="checkbox" id="mo-reset-leave" name="wipe_leave" value="1">
							<label class="form-check-label small text-muted" for="mo-reset-leave">
								ล้างข้อมูลการลา (<code>web_tkk6</code>, <code>web_tkknola</code>) ด้วย (ปกติไม่ต้องติ๊กเพราะปีการลานับตามปีงบประมาณ)
							</label>
						</div>
					</div>
				</div>
			</form>
		</div>
	</div>
</div>
</div>
<script>
function moConfirmResetYear(form) {
	var sel = form.querySelector('#mo-reset-yr');
	var phrase = (form.querySelector('#mo-confirm-phrase').value || '').trim();
	if (!sel || !sel.value) {
		alert('กรุณาเลือกปี พ.ศ. ที่ต้องการล้างข้อมูล');
		return false;
	}
	if (phrase !== 'เริ่มปีใหม่') {
		alert('กรุณาพิมพ์คำว่า "เริ่มปีใหม่" ในช่องยืนยันให้ถูกต้อง');
		form.querySelector('#mo-confirm-phrase').focus();
		return false;
	}
	var opt = sel.options[sel.selectedIndex];
	var dbName = opt ? (opt.getAttribute('data-db') || '') : '';
	if (!confirm('คำเตือนครั้งที่ 1: คุณกำลังจะล้างเอกสารทั้งหมดของปี พ.ศ. ' + sel.value + ' (ฐานข้อมูล: ' + dbName + ')\n\nข้อมูลเอกสารเดิมจะไม่สามารถกู้คืนได้ ยืนยันหรือไม่?')) {
		return false;
	}
	return confirm('คำเตือนครั้งที่ 2 (ยืนยันสุดท้าย): ดำเนินการล้างข้อมูลเอกสารของปี พ.ศ. ' + sel.value + ' (' + dbName + ') เพื่อเริ่มปีใหม่ทันที?');
}
function moNormHex(raw) {
	var v = String(raw || '').trim().toLowerCase();
	if (v && v.charAt(0) !== '#') v = '#' + v;
	if (/^#[0-9a-f]{3}$/.test(v)) {
		v = '#' + v[1] + v[1] + v[2] + v[2] + v[3] + v[3];
	}
	return /^#[0-9a-f]{6}$/.test(v) ? v : '';
}
function moSetYearHex(hex) {
	var inp = document.getElementById('mo-year-color');
	var sw  = document.getElementById('mo-year-color-swatch');
	var c = moNormHex(hex);
	if (!c) return;
	if (inp) inp.value = c;
	if (sw) sw.style.background = c;
}
(function(){
	var forms = document.querySelectorAll('.mo-year-hex-form');
	for (var i = 0; i < forms.length; i++) {
		(function(box){
			var inp = box.querySelector('.mo-hex-input');
			var sw  = box.querySelector('.mo-hex-swatch');
			if (!inp || !sw) return;
			inp.addEventListener('input', function(){
				var c = moNormHex(this.value);
				if (c) sw.style.background = c;
			});
			inp.addEventListener('blur', function(){
				var c = moNormHex(this.value);
				if (c) {
					this.value = c;
					sw.style.background = c;
				}
			});
		})(forms[i]);
	}
})();
</script>
