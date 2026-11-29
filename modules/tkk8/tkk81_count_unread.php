<?php 
// นับจำนวน
function tkk81_count_unread($u_sangkad){
		
	$sql = "SELECT a.id, b.tkk8_id
					FROM  `web_tkk8` a
					LEFT JOIN  `web_tkk8_comment` b ON a.id = b.tkk8_id
					AND catno =  $u_sangkad
					WHERE a.category LIKE  '%,$u_sangkad,%'
					AND b.tkk8_id IS NULL";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);

	return $num_rows;
}
// นับจำนวน
?> 