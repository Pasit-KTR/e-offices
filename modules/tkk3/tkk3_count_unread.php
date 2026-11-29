<?php 
// นับจำนวน
function tkk3_count_unread($u_id){

		
	$sql = "SELECT a.id, b.tkk3_id
					FROM  `web_tkk3` a
					LEFT JOIN  `web_tkk3_comment` b ON a.id = b.tkk3_id
					AND catno =$u_id
					WHERE a.category LIKE  '%,$u_id,%'
					AND b.tkk3_id IS NULL";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);

	return $num_rows;
}
// นับจำนวน
?> 