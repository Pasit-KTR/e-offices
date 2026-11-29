<?php 
// นับจำนวน
function tkk2_1_count_unread($u_id){
		
	$sql = "SELECT id FROM web_tkk2 WHERE cateschool='$u_id' ";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);
	
	return $num_rows;
	//return $sql.$sql2;
}
// นับจำนวน
?> 