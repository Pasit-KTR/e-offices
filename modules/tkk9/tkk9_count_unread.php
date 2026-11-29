<?php 
// นับจำนวน
function tkk9_count_unread($u_id){
		
	$sql = "SELECT a.id, b.tkk9_id
					FROM  `web_tkk9` a
					LEFT JOIN  `web_tkk9_comment` b ON a.id = b.tkk9_id
					AND catno = $u_id
					WHERE a.category LIKE  '%,$u_id,%'
					AND b.tkk9_id IS NULL";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);

	return $num_rows;
}
// นับจำนวน
?> 