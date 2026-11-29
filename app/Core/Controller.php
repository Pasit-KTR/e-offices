<?php
namespace App\Core;

abstract class Controller
{
	protected function render(string $view, array $data = []): void
	{
		$viewPath = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'Views' . DIRECTORY_SEPARATOR . str_replace(['/', '\\'], DIRECTORY_SEPARATOR, $view) . '.php';
		if (!is_file($viewPath)) {
			echo '<div class="alert alert-danger m-3">ไม่พบไฟล์ View: ' . Security::e($view) . '</div>';
			return;
		}
		extract($data, EXTR_SKIP);
		require $viewPath;
	}

	protected function renderResult(string $title, string $redirectUrl, string $type = 'success', int $seconds = 1, string $subtitle = ''): void
	{
		if (function_exists('mo_ui_result_card')) {
			mo_ui_result_card($title, $redirectUrl, $type, $seconds, $subtitle);
			return;
		}
		echo '<div class="container py-4"><div class="alert alert-' . Security::e($type) . ' text-center">';
		echo '<h5 class="fw-bold mb-1">' . Security::e($title) . '</h5>';
		if ($subtitle !== '') echo '<p class="small mb-2">' . Security::e($subtitle) . '</p>';
		echo '<a href="' . Security::e($redirectUrl) . '" class="btn btn-outline-primary btn-sm">ดำเนินการต่อ</a>';
		echo '</div><meta http-equiv="refresh" content="' . (int)$seconds . ';url=' . Security::e($redirectUrl) . '"></div>';
	}
}
