<?php 
// นับจำนวน
function tkk7_count_unread($u_id){
		
	$sql = "SELECT a.id, b.tkk7_id
					FROM  `web_tkk7` a
					LEFT JOIN  `web_tkk7_comment` b ON a.id = b.tkk7_id
					AND catno = $u_id
					WHERE a.category LIKE  '%,$u_id,%'
					AND b.tkk7_id IS NULL";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);

	return $num_rows;
}
// นับจำนวน
?> 