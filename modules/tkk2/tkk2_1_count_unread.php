<?php 
// นับจำนวน
function tkk2_1_count_unread($u_id){
	$uid = intval($u_id);
	if ($uid <= 0) return 0;
	$sql = "SELECT id FROM web_tkk2 WHERE cateschool='{$uid}' AND edit='แก้ไข' AND (category='' OR category IS NULL) ";

	$result = mysql_query($sql);
	$num_rows = $result ? mysql_num_rows($result) : 0;
	
	return $num_rows;
	//return $sql.$sql2;
}
// นับจำนวน
?> 