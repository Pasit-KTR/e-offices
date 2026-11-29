<?php
// นับจำนวน
function tkk16_count_unread($u_id) {
	$uid = intval($u_id);
	if ($uid <= 0) {
		return 0;
	}
	$sql = "SELECT id FROM web_tkk1 WHERE "
		. "(category='{$uid}' AND edit IN ('1','5','15')) "
		. "OR (comment1='' AND posted='{$uid}' AND category!='{$uid}' AND edit IN ('1','15'))";

	$result = mysql_query($sql);
	if (!$result) {
		return 0;
	}
	return (int)mysql_num_rows($result);
}
// นับจำนวน
?>