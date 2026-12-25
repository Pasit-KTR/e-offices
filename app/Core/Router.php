<?php
namespace App\Core;

class Router
{
	/** @var array<string, array{0:class-string, 1:string}> */
	private static array $routes = [
		// เฟส 1: หน้ารายงานระดับสำนักงาน (6 หน้า — Bootstrap 5 + Mobile Cards + PDO)
		'tkk1/tabainban'                 => [\App\Controllers\OfficeReportController::class, 'tkk1Tabainban'],
		'tkk2/tabainrub'                 => [\App\Controllers\OfficeReportController::class, 'tkk2Tabainrub'],
		'tkk4/tabainsent'                => [\App\Controllers\OfficeReportController::class, 'tkk4Tabainsent'],
		'kamsang/tabainkamsang'          => [\App\Controllers\OfficeReportController::class, 'kamsangTabain'],
		'publish/tabainpublish'          => [\App\Controllers\OfficeReportController::class, 'publishTabain'],
		'publish/readpublish'            => [\App\Controllers\OfficeReportController::class, 'publishRead'],
		'approval/tabainratchakan'       => [\App\Controllers\OfficeReportController::class, 'approvalTabain'],

		// เฟส 2: หน้ารายงานระดับกลุ่ม (7 หน้า — Bootstrap 5 + Mobile Cards + PDO)
		'tkk1/tabaingroup'               => [\App\Controllers\GroupReportController::class, 'tkk1Group'],
		'tkk2/tabaingroup'               => [\App\Controllers\GroupReportController::class, 'tkk2Group'],
		'tkk4/tabainsentgroup'           => [\App\Controllers\GroupReportController::class, 'tkk4Group'],
		'tkk3/tabaingroup'               => [\App\Controllers\GroupReportController::class, 'tkk3Group'],
		'tkk8/tabaingroup'               => [\App\Controllers\GroupReportController::class, 'tkk8Group'],
		'kamsang/kamsanggroup'           => [\App\Controllers\GroupReportController::class, 'kamsangGroup'],
		'approval/tabainratchakangroup'  => [\App\Controllers\GroupReportController::class, 'approvalGroup'],
		'tkk6/lagroup'                   => [\App\Controllers\GroupReportController::class, 'tkk6Group'],

		// เฟส 3: หน้าฟอร์มสร้าง / ออกเลข / ส่งเอกสาร (7 หน้า — Bootstrap 5 + Mobile + PDO + CSRF)
		'tkk4/addtabain'                 => [\App\Controllers\DocumentFormController::class, 'tkk4AddTabain'],
		'kamsang/addtabain'              => [\App\Controllers\DocumentFormController::class, 'kamsangAddTabain'],
		'publish/add'                    => [\App\Controllers\DocumentFormController::class, 'publishAdd'],
		'number/addtabain'               => [\App\Controllers\DocumentFormController::class, 'numberAddTabain'],
		'numbook/addtabain'              => [\App\Controllers\DocumentFormController::class, 'numbookAddTabain'],
		'tkk3/addbook'                   => [\App\Controllers\DocumentFormController::class, 'tkk3AddBook'],
		'tkk8/addbook'                   => [\App\Controllers\DocumentFormController::class, 'tkk8AddBook'],
		'tkk9/addbook'                   => [\App\Controllers\DocumentFormController::class, 'tkk9AddBook'],
		'approval/add'                   => [\App\Controllers\DocumentFormController::class, 'approvalAdd'],
		'tkk6/addsick'                   => [\App\Controllers\DocumentFormController::class, 'tkk6AddSick'],
		'tkk6/adddis'                    => [\App\Controllers\DocumentFormController::class, 'tkk6AddDis'],
		'tkk6/addbirth'                  => [\App\Controllers\DocumentFormController::class, 'tkk6AddBirth'],
		'tkk6/addrest'                   => [\App\Controllers\DocumentFormController::class, 'tkk6AddRest'],
		'tkk6/addrest2'                  => [\App\Controllers\DocumentFormController::class, 'tkk6AddRest'],
		'supper/add'                     => [\App\Controllers\DocumentFormController::class, 'supperAdd'],
		'car/add'                        => [\App\Controllers\DocumentFormController::class, 'carAdd'],

		// เฟส 4: เครื่องมือผู้ดูแลระบบ MVC
		'admin/db_indexes'               => [\App\Controllers\AdminController::class, 'dbIndexes'],
	];

	public static function key(?string $name, ?string $file): string
	{
		$n = strtolower(trim((string)($name ?? '')));
		$f = strtolower(trim((string)($file ?? '')));
		if ($f === '') $f = 'index';
		return $n . '/' . $f;
	}

	public static function hasRoute(?string $name, ?string $file): bool
	{
		return isset(self::$routes[self::key($name, $file)]);
	}

	public static function dispatch(?string $name, ?string $file): bool
	{
		$k = self::key($name, $file);
		if (!isset(self::$routes[$k])) {
			return false;
		}
		[$class, $method] = self::$routes[$k];
		$controller = new $class();
		$controller->$method();
		return true;
	}
}
