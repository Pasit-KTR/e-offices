<?php 
// นับจำนวน
function tkk2sch_count_unread($u_id){
		
	$sql = "SELECT id FROM web_tkk2 WHERE posted='$u_id' and category='C1' ";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);
	
	return $num_rows;
	//return $sql.$sql2;
}
// นับจำนวน
?> 