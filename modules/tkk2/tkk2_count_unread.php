<?php 
// นับจำนวน
function tkk2_count_unread($u_work){
		
	$sql = "SELECT id FROM web_tkk2 WHERE category='B1'  ";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);
	
	return $num_rows;
	//return $sql.$sql2;
}
// นับจำนวน
?> 