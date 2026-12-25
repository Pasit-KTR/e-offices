<?php
/**
 * Shared 2-tab navigation for circular letters (Office side):
 * Tab 1 (default): เวียนภายในสำนักงาน (tkk3)
 * Tab 2:           เวียนไปยังโรงเรียน (tkk8)
 *
 * Expected variables before include:
 * - $mo_circ_tab_mode   string: 'add' | 'person' | 'group' | 'office'
 * - $mo_circ_tab_active string: 'tkk3' | 'tkk8'
 * - $mo_circ_tab_cat    int (optional, user id for person links)
 */
$__ct_mode   = isset($mo_circ_tab_mode) ? (string)$mo_circ_tab_mode : 'add';
$__ct_active = isset($mo_circ_tab_active) ? (string)$mo_circ_tab_active : 'tkk3';
$__ct_cat    = isset($mo_circ_tab_cat) ? intval($mo_circ_tab_cat) : 0;

if ($__ct_mode === 'person') {
	$__ct_qs = $__ct_cat > 0 ? ('&amp;category=' . $__ct_cat) : '';
	$__ct_url_tkk3 = '?name=tkk3&amp;file=bookperson' . $__ct_qs;
	$__ct_url_tkk8 = '?name=tkk8&amp;file=bookperson' . $__ct_qs;
} elseif ($__ct_mode === 'group') {
	$__ct_url_tkk3 = '?name=tkk3&amp;file=tabaingroup&amp;op=tkk3_group';
	$__ct_url_tkk8 = '?name=tkk8&amp;file=tabaingroup&amp;op=tkk8_read';
} elseif ($__ct_mode === 'office') {
	$__ct_url_tkk3 = '?name=tkk3&amp;file=tabainbook&amp;op=tkk3_read';
	$__ct_url_tkk8 = '?name=tkk8&amp;file=tabainbook';
} else {
	$__ct_url_tkk3 = '?name=tkk3&amp;file=addbook&amp;op=tkk3_add';
	$__ct_url_tkk8 = '?name=tkk8&amp;file=addbook&amp;op=tkk8_add';
}
?>
<ul class="nav nav-pills nav-fill gap-2 p-1 bg-light border rounded-3 mb-3" role="tablist">
	<li class="nav-item" role="presentation">
		<a class="nav-link fw-semibold py-2 px-3<?= $__ct_active === 'tkk3' ? ' active shadow-sm' : ' text-dark' ?>" href="<?= $__ct_url_tkk3 ?>"<?= $__ct_active === 'tkk3' ? ' aria-current="page"' : '' ?>>
			🏢 เวียนภายในสำนักงาน
		</a>
	</li>
	<li class="nav-item" role="presentation">
		<a class="nav-link fw-semibold py-2 px-3<?= $__ct_active === 'tkk8' ? ' active shadow-sm' : ' text-dark' ?>" href="<?= $__ct_url_tkk8 ?>"<?= $__ct_active === 'tkk8' ? ' aria-current="page"' : '' ?>>
			🏫 เวียนไปยังโรงเรียน
		</a>
	</li>
</ul>
