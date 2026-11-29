<?php
// นับจำนวนหนังสือเข้าใหม่ที่ยังไม่ได้ดำเนินการ (รวมหนังสือที่ส่งถึงกลุ่มงานของผู้ใช้)
function tkk2_2_count_unread($u_id) {
	$uid = intval($u_id);
	$wg  = 0;
	$tbUser = defined('TB_user') ? TB_user : 'web_user';
	$ru = @mysql_query("SELECT working FROM `{$tbUser}` WHERE id='{$uid}' LIMIT 1");
	if ($ru && ($rowu = @mysql_fetch_assoc($ru))) {
		$wg = intval($rowu['working'] ?? 0);
	}
	$parts = array(
		"category='{$uid}'",
		"category LIKE '%,{$uid},%'",
	);
	if ($wg > 0) {
		$parts[] = "category='G{$wg}'";
		$parts[] = "category LIKE '%,G{$wg},%'";
	}
	$cond = '(' . implode(' OR ', $parts) . ')';
	$sql = "SELECT id FROM web_tkk2 WHERE {$cond}";
	$result = @mysql_query($sql);
	return $result ? @mysql_num_rows($result) : 0;
}
?>
