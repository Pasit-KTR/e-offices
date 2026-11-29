<?php 
// นับจำนวน
function tkk6_1_count_unread($u_id){
		
	$sql = "SELECT id FROM web_tkk6 WHERE  comment1='' and  cat='$u_id' ";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);


	return $num_rows+$num_rows2;
	//return $sql.$sql2;
}
// นับจำนวน
?> 