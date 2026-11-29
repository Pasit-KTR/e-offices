<?php
namespace App\Core;

class DbOptimizer
{
	/**
	 * Recommended performance indexes for core MyOffice tables
	 * @return array<int, array{table:string, index:string, cols:string, desc:string}>
	 */
	public static function recommendedIndexes(): array
	{
		return [
			['table' => TB_TKK1,          'index' => 'idx_mvc_year_kom',      'cols' => 'year, kom',           'desc' => 'เร่งค้นหาบันทึกข้อความตามปี/กลุ่มงาน'],
			['table' => TB_TKK1,          'index' => 'idx_mvc_posted',        'cols' => 'posted',              'desc' => 'เร่งค้นหาบันทึกข้อความของเจ้าของเรื่อง'],
			['table' => TB_TKK2,          'index' => 'idx_mvc_year_group',    'cols' => 'year, group_ska',     'desc' => 'เร่งค้นหาหนังสือรับระดับกลุ่ม/สำนักงาน'],
			['table' => TB_TKK2,          'index' => 'idx_mvc_cat',           'cols' => 'cat',                 'desc' => 'เร่งโหลดแฟ้มรับหนังสือระดับบุคคล'],
			['table' => TB_TKK4,          'index' => 'idx_mvc_year_kom',      'cols' => 'year, kom',           'desc' => 'เร่งค้นหาหนังสือส่งระดับกลุ่ม/สำนักงาน'],
			['table' => TB_TKK4,          'index' => 'idx_mvc_cat_posted',    'cols' => 'cat, posted',         'desc' => 'เร่งโหลดแฟ้มส่งหนังสือระดับบุคคล'],
			['table' => TB_TKK6,          'index' => 'idx_mvc_yearla_cat',    'cols' => 'yearla, cat, comment1', 'desc' => 'เร่งคำนวณสถิติการลาและตรวจสอบการลาวันนี้'],
			['table' => TB_APPROVAL,      'index' => 'idx_mvc_year_status',   'cols' => 'year, status, comment', 'desc' => 'เร่งโหลดทะเบียนไปราชการ'],
			['table' => TB_APPROVAL,      'index' => 'idx_mvc_working',       'cols' => 'working',             'desc' => 'เร่งโหลดทะเบียนไปราชการระดับกลุ่ม'],
			['table' => TB_CALENDARSWORK, 'index' => 'idx_mvc_person_date',   'cols' => 'person, date_event',  'desc' => 'เร่งตรวจสอบการลงเวลาปฏิบัติราชการรายวัน'],
			['table' => TB_TKK9_COMMENT,  'index' => 'idx_mvc_tkk9_catno',    'cols' => 'tkk9_id, catno',      'desc' => 'เร่งโหลดแฟ้มเอกสารส่วนบุคคล'],
		];
	}

	public static function inspect(): array
	{
		$out = [];
		foreach (self::recommendedIndexes() as $spec) {
			$exists = false;
			$tblExists = true;
			try {
				$rows = Database::fetchAll("SHOW INDEX FROM `{$spec['table']}` WHERE Key_name = ?", [$spec['index']]);
				$exists = !empty($rows);
			} catch (\Throwable $e) {
				$tblExists = false;
			}
			$out[] = $spec + ['exists' => $exists, 'table_exists' => $tblExists];
		}
		return $out;
	}

	/**
	 * @return array{created:int, skipped:int, errors:array<int,string>}
	 */
	public static function applyMissing(): array
	{
		$created = 0;
		$skipped = 0;
		$errors  = [];
		foreach (self::inspect() as $item) {
			if (!$item['table_exists'] || $item['exists']) {
				$skipped++;
				continue;
			}
			try {
				Database::execute("ALTER TABLE `{$item['table']}` ADD INDEX `{$item['index']}` ({$item['cols']})");
				$created++;
			} catch (\Throwable $e) {
				$errors[] = $item['table'] . '.' . $item['index'] . ': ' . $e->getMessage();
			}
		}
		return ['created' => $created, 'skipped' => $skipped, 'errors' => $errors];
	}
}
