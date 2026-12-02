<?php 
// นับจำนวน
function car_count_unread($u_id){
	$uid = intval($u_id);
	$is_car_officer = false;
	if ($uid > 0) {
		$ru = @mysql_query("SELECT car, work FROM " . TB_user . " WHERE id='{$uid}' LIMIT 1");
		if ($ru && ($ur = @mysql_fetch_assoc($ru))) {
			$is_car_officer = (intval($ur['car'] ?? 0) === 13 || intval($ur['work'] ?? 0) === 13);
		}
	}
	if ($is_car_officer) {
		$sql = "SELECT id FROM web_car WHERE (category='{$uid}' OR category LIKE '%,{$uid},%' OR category='CAR_POOL') AND comment1!=''";
	} else {
		$sql = "SELECT id FROM web_car WHERE (category='{$uid}' OR category LIKE '%,{$uid},%') AND comment1!=''";
	}
	$result = @mysql_query($sql);
	return $result ? @mysql_num_rows($result) : 0;
}
?>
