<?php
$__all_yrs = function_exists('mo_visible_years_list')
	? mo_visible_years_list()
	: (function_exists('mo_years_list') ? mo_years_list() : array());
if (count($__all_yrs) > 1):
	$__cur_yr = defined('MO_ACTIVE_YEAR') ? (string)MO_ACTIVE_YEAR : '';
?>
<div class="col-12 col-sm-auto">
	<select name="yr" class="form-select form-select-sm fw-semibold" style="width:auto;min-width:180px;white-space:nowrap;-webkit-appearance:none;appearance:none;" aria-label="เลือกปี พ.ศ." onchange="this.form.submit()">
		<?php foreach ($__all_yrs as $__yk => $__ycfg):
			$__yr_lbl = 'พ.ศ. ' . (string)$__yk . ((defined('MO_LATEST_YEAR') && (string)$__yk === (string)MO_LATEST_YEAR) ? ' (ปัจจุบัน)' : '');
		?><option value="<?= htmlspecialchars((string)$__yk, ENT_QUOTES, 'UTF-8') ?>"<?= ((string)$__yk === $__cur_yr) ? ' selected' : '' ?>><?= htmlspecialchars($__yr_lbl, ENT_QUOTES, 'UTF-8') ?></option><?php endforeach; ?>
	</select>
</div>
<?php endif; ?>
