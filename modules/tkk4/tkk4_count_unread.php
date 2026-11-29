<?php 
// นับจำนวน
function tkk4_count_unread($u_id){
		
	$sql = "SELECT a.id, b.tkk4_id
					FROM  `web_tkk4` a
					LEFT JOIN  `web_tkk4_comment` b ON a.id = b.tkk4_id
					AND catno =  $u_id 
					WHERE a.category LIKE  '%,$u_id,%' 
					AND b.tkk4_id IS NULL";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);

	return $num_rows;
}
// นับจำนวน
?> 