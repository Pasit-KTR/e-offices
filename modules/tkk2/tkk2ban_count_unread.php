<?php 
// นับจำนวน
function tkk2ban_count_unread($u_id){
		
	$sql = "SELECT id FROM web_tkk2 WHERE namecom='$u_id' and category='D1' ";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);
	
	return $num_rows;
	//return $sql.$sql2;
}
// นับจำนวน
?> 