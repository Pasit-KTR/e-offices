<?php 
// นับจำนวน
function car_count_unread($u_id){
		
	$sql = "SELECT id FROM web_car WHERE  category='$u_id' and comment1!=''";

	$result = mysql_query($sql);
	$num_rows = mysql_num_rows($result);


	return $num_rows;
	//return $sql.$sql2;
}
// นับจำนวน
?> 