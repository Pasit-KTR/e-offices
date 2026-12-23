<?php
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);

$mo_admin_system_tiles = array(
	array('href' => '?name=admin&amp;file=security_center',   'icon' => 'shield-lock',    'label' => 'ความปลอดภัย / ปลดล็อกบัญชี', 'tone' => 'text-danger'),
	array('href' => '?name=admin&amp;file=manage_years',      'icon' => 'calendar-range', 'label' => 'จัดการปี พ.ศ. / เร่ง DB',   'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=db_indexes',        'icon' => 'database-gear',  'label' => 'เพิ่ม Index เร่งความเร็ว DB', 'tone' => 'text-success'),
	array('href' => '?name=admin&amp;file=system_toggles',    'icon' => 'sliders',        'label' => 'สารบรรณ / CAPTCHA / SSL',   'tone' => 'text-success'),
	array('href' => '?name=admin&amp;file=telegram_settings', 'icon' => 'send',           'label' => 'ตั้งค่า Login ด้วย Social',  'tone' => 'text-info'),
	array('href' => '?name=admin&amp;file=time_settings',     'icon' => 'geo-alt',        'label' => 'ตั้งค่าลงเวลา (GPS / IP)',   'tone' => 'text-warning'),
	array('href' => '?name=admin&amp;file=time_signers',      'icon' => 'pen',            'label' => 'ผู้ลงนามบัญชีลงเวลา',        'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=google_calendar',   'icon' => 'calendar-event', 'label' => 'Google Calendar หน้า Login', 'tone' => 'text-success'),
	array('href' => '?name=admin&amp;file=font_settings',     'icon' => 'pen',            'label' => 'จัดการฟอนต์ / ขอบกระดาษ',  'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=tkk1_format',       'icon' => 'sliders',        'label' => 'จัดรูปแบบบันทึกข้อความเก่า', 'tone' => 'text-info'),
	array('href' => '?name=admin&amp;file=module_colors',     'icon' => 'sliders',        'label' => 'ตั้งค่าสีเมนูและรายงาน',    'tone' => 'text-danger'),
	array('href' => '?name=admin&amp;file=system_images',     'icon' => 'image',          'label' => 'จัดการรูปภาพและโลโก้ระบบ', 'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=media_optimizer',   'icon' => 'image',          'label' => 'บีบอัดรูปภาพและ PDF',      'tone' => 'text-success'),
	array('href' => '?name=admin&amp;file=snapshot_tools',    'icon' => 'lock',           'label' => 'ล็อก Snapshot เอกสารเก่า',   'tone' => 'text-warning'),
	array('href' => '?name=admin&amp;file=data_subfolders',   'icon' => 'folder-check',   'label' => 'จัดการ / Mount โฟลเดอร์รายปี', 'tone' => 'text-info'),
	array('href' => '?name=admin&amp;file=system_update',     'icon' => 'arrow-clockwise','label' => 'อัปเดต / ดาวน์เกรดระบบ',    'tone' => 'text-primary'),
);

$mo_admin_data_tiles = array(
	array('href' => '?name=admin&amp;file=work_schedule',           'icon' => 'clock',           'label' => 'ตั้งวันและเวลาทำงาน',       'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=user',                    'icon' => 'shield-lock',     'label' => 'จัดการ Admin',             'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=meeting',                 'icon' => 'calendar-event',  'label' => 'จัดการห้องประชุม',          'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=working_cat',             'icon' => 'diagram-3',       'label' => 'จัดการกลุ่มงาน',            'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=user_cp',                 'icon' => 'people',          'label' => 'จัดการบุคลากรเขต',          'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=exec_secretaries',        'icon' => 'person-badge',    'label' => 'จัดการเลขานุการ',           'tone' => 'text-info'),
	array('href' => '?name=admin&amp;file=role_permissions',        'icon' => 'shield-lock',     'label' => 'จัดการระดับสิทธิ์การใช้ระบบ', 'tone' => 'text-danger'),
	array('href' => '?name=admin&amp;file=user_laysen',             'icon' => 'pen',             'label' => 'ลายเซ็นต์บุคลากร',          'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=position_category',       'icon' => 'briefcase',       'label' => 'จัดการตำแหน่ง',             'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=radab_cat',               'icon' => 'building',        'label' => 'จัดการต้นสังกัด / กลุ่มส่งหนังสือ', 'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=tabainuserschool',        'icon' => 'mortarboard',     'label' => 'จัดการโรงเรียน',            'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=user_cp_school',          'icon' => 'person-badge',    'label' => 'จัดการผู้บริหารโรงเรียน',     'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=tabaincar',               'icon' => 'car-front',       'label' => 'จัดการทะเบียนรถยนต์',       'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=years1&amp;op=tkk6_add',  'icon' => 'calendar-check',  'label' => 'จัดการปีสารบรรณ',           'tone' => 'text-primary'),
	array('href' => '?name=del&amp;file=from',                          'icon' => 'trash',         'label' => 'ระบบทำลายหนังสือ',          'tone' => 'text-danger'),
	array('href' => '?name=admin&amp;file=log',                         'icon' => 'arrow-clockwise', 'label' => 'จัดการเริ่มระบบงานใหม่',   'tone' => 'text-danger'),
);
?>
<div class="container-lg py-3 px-2 px-md-3" style="max-width:920px;">
	<div class="d-flex flex-wrap align-items-center justify-content-between gap-2 pb-3 mb-3 border-bottom">
		<div>
			<h2 class="h5 fw-bold text-dark mb-1">ศูนย์จัดการระบบ (Admin Dashboard)</h2>
			<div class="small text-muted">
				ปีที่กำลังใช้งาน: <strong class="text-primary">พ.ศ. <?=mo_e(MO_ACTIVE_YEAR);?></strong>
				· ฐานข้อมูล <code><?=mo_e(DB_NAME);?></code>
				· ปีหลัก Login: <strong>พ.ศ. <?=mo_e(MO_LATEST_YEAR);?></strong>
			</div>
		</div>
		<a href="?name=admin&amp;file=logout" class="btn btn-danger btn-sm fw-semibold px-3 d-inline-flex align-items-center gap-1">
			<?=mo_bi('box-arrow-right', 16);?>
			<span>ออกจากระบบผู้ดูแล</span>
		</a>
	</div>

	<div class="mb-4">
		<div class="small fw-bold text-uppercase text-secondary mb-2">ตั้งค่าระบบและเครื่องมือดูแล</div>
		<div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 g-3 text-center">
			<?php foreach ($mo_admin_system_tiles as $t) { ?>
			<div class="col">
				<a href="<?=$t['href'];?>" class="mo-tile h-100 text-decoration-none">
					<span class="<?=$t['tone'];?> mb-1"><?=mo_bi($t['icon'], 28);?></span>
					<span class="mo-tile__label"><?=mo_e($t['label']);?></span>
				</a>
			</div>
			<?php } ?>
		</div>
	</div>

	<div>
		<div class="small fw-bold text-uppercase text-secondary mb-2">จัดการข้อมูลหลักและฐานข้อมูล</div>
		<div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 g-3 text-center">
			<?php foreach ($mo_admin_data_tiles as $t) { ?>
			<div class="col">
				<a href="<?=$t['href'];?>" class="mo-tile h-100 text-decoration-none">
					<span class="<?=$t['tone'];?> mb-1"><?=mo_bi($t['icon'], 28);?></span>
					<span class="mo-tile__label"><?=mo_e($t['label']);?></span>
				</a>
			</div>
			<?php } ?>
		</div>
	</div>
</div>
