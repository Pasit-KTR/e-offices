<?php 
// นับจำนวน
function approval_count_unread($u_id){
	$uid = intval($u_id);
	if ($uid <= 0) return 0;
	$is_rad = false;
	$ru = @mysql_query("SELECT rad FROM " . TB_user . " WHERE id='{$uid}' LIMIT 1");
	if ($ru && ($ur = @mysql_fetch_assoc($ru))) {
		$is_rad = ((string)($ur['rad'] ?? '') === '11');
	}
	$sql = $is_rad
		? "SELECT id FROM web_approval WHERE category='{$uid}' OR category='RAD_POOL' "
		: "SELECT id FROM web_approval WHERE category='{$uid}' ";

	$result = mysql_query($sql);
	$num_rows = $result ? mysql_num_rows($result) : 0;
	
	return $num_rows;
	//return $sql.$sql2;
}
// นับจำนวน
?> 