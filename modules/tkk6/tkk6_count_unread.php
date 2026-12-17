<?php 
// นับจำนวน
function tkk6_count_unread($u_id){
	$u_esc = mysql_real_escape_string((string)$u_id);
	$user_tbl = defined('TB_user') ? TB_user : 'web_user';
	$tkk6_tbl = defined('TB_TKK6') ? TB_TKK6 : 'web_tkk6';

	if (function_exists('mo_ensure_la_school_column')) {
		mo_ensure_la_school_column();
	}

	$ur = array();
	if ($u_esc !== '') {
		$uq = @mysql_query("SELECT * FROM {$user_tbl} WHERE id='{$u_esc}' LIMIT 1");
		if ($uq && ($row = @mysql_fetch_assoc($uq))) {
			$ur = $row;
		}
	}
	if (function_exists('mo_tkk6_merge_auth_role_flags')) {
		$ur = mo_tkk6_merge_auth_role_flags($ur);
	}

	if (function_exists('mo_tkk6_inbox_where_sql')) {
		$where = mo_tkk6_inbox_where_sql($u_id, $ur, $user_tbl);
		$sql = "SELECT id FROM {$tkk6_tbl} WHERE {$where} AND comment1!=''";
	} else {
		$is_la_officer = ((string)($ur['la'] ?? '') === '10' || (string)($ur['work'] ?? '') === '10');
		if ($is_la_officer) {
			$sql = "SELECT id FROM {$tkk6_tbl} WHERE (category='{$u_esc}' OR category='LA_POOL' OR (comment1 IN ('3','4') AND (category IN ('LA_POOL','0','') OR category NOT IN (SELECT id FROM {$user_tbl} WHERE (la='10' OR work='10') AND status='1')))) AND comment1!=''";
		} else {
			$sql = "SELECT id FROM {$tkk6_tbl} WHERE category='{$u_esc}' AND comment1!='' AND comment1 NOT IN ('3','4')";
		}
	}

	$result = @mysql_query($sql);
	$num_rows = $result ? intval(mysql_num_rows($result)) : 0;

	return $num_rows;
}
// นับจำนวน
?>