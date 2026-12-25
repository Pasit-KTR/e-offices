<?php
/**
 * Shared 2-tab navigation for received documents from District Office (School / Director side):
 * Tab 1 (default): หนังสือราชการจากเขต (tkk4)
 * Tab 2:           หนังสือเวียนจากเขต (tkk8)
 *
 * Expected variables before include:
 * - $mo_srv_tab_role   string: 'school' | 'od'
 * - $mo_srv_tab_active string: 'tkk4' | 'tkk8'
 * - $mo_srv_tab_cat    int (school id)
 */
$__st_role   = isset($mo_srv_tab_role) ? (string)$mo_srv_tab_role : 'school';
$__st_active = isset($mo_srv_tab_active) ? (string)$mo_srv_tab_active : 'tkk4';
$__st_cat    = isset($mo_srv_tab_cat) ? intval($mo_srv_tab_cat) : 0;
$__st_qs     = $__st_cat > 0 ? ('&amp;category=' . $__st_cat) : '';

if ($__st_role === 'od') {
	$__st_url_tkk4 = '?name=tkk4&amp;file=rubod' . $__st_qs;
	$__st_url_tkk8 = '?name=tkk8&amp;file=rubod' . $__st_qs;
} else {
	$__st_url_tkk4 = '?name=tkk4&amp;file=rub' . $__st_qs;
	$__st_url_tkk8 = '?name=tkk8&amp;file=rub' . $__st_qs;
}
?>
<ul class="nav nav-pills nav-fill gap-2 p-1 bg-light border rounded-3 mb-3" role="tablist">
	<li class="nav-item" role="presentation">
		<a class="nav-link fw-semibold py-2 px-3<?= $__st_active === 'tkk4' ? ' active shadow-sm' : ' text-dark' ?>" href="<?= $__st_url_tkk4 ?>"<?= $__st_active === 'tkk4' ? ' aria-current="page"' : '' ?>>
			📄 หนังสือราชการจากเขต
		</a>
	</li>
	<li class="nav-item" role="presentation">
		<a class="nav-link fw-semibold py-2 px-3<?= $__st_active === 'tkk8' ? ' active shadow-sm' : ' text-dark' ?>" href="<?= $__st_url_tkk8 ?>"<?= $__st_active === 'tkk8' ? ' aria-current="page"' : '' ?>>
			📨 หนังสือเวียนจากเขต
		</a>
	</li>
</ul>
