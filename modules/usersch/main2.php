<?php
CheckUsersch($_SESSION['usersch_user'], $_SESSION['usersch_pwd']);
?>

<table width="100%" align="center">
  <tr>
    <td width="8%" valign="top">
<?php 
			$timeoutseconds=10*60;
			$_SESSION['timestamp2']=time();
			$timeout=$_SESSION['timestamp2'] - $timeoutseconds;

//////////////////////		 เพิ่ม  สมาชิกออนไลน์   ////////////////////////////
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['user2'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$_SESSION['usersch_user']."' ");
			$rows['user2'] = $db->rows($res['user2']); 
			$db->closedb ();
			
			if($rows['user2']){

				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_useronline,array(
					"post_date"=>"".$_SESSION['timestamp2'].""
//					"useronline"=>"".$_SESSION['user_user'].""
				)," useronline='".$_SESSION['usersch_user']."' ");
				$db->closedb ();

			
			
			}else{
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);	
				$db->add_db(TB_useronline,array(
					"post_date"=>"".$_SESSION['timestamp2']."",
					"useronline"=>"".$_SESSION['usersch_user'].""
			));
			
			}
			
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_useronline," post_date<$timeout "); 
			$db->closedb ();

//////////////////////		 เพิ่ม  สมาชิกออนไลน์   ////////////////////////////

		
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_SESSION['usersch_user']."' ");
		$arr['usersch'] = $db->fetch($res['usersch']);
		$db->closedb ();
?>
<table width="700" border="0" cellpadding="0" cellspacing="0">
      <tr>
        <td colspan="3">&nbsp;</td>
      </tr>
      <tr>
        <td width="200" align="left" valign="top"><img src="images/menu/textmenu_memberlogin.gif" border="0" /><br>
		<img src="images/10.png" width="16" height="16" /><a href="?name=usersch&amp;file=user&amp;op=minepass_edit"><FONT COLOR="#CC0000"><b> แก้ไขข้อมูล </b></a><br>
		<img src="images/10.png" width="16" height="16" /><a href="?name=usersch&amp;file=logout"><FONT COLOR="#CC0000"><b> ออกจากระบบ </b></a></FONT></td>
        <td><TABLE width="100%" valign="top" cellSpacing=0 cellPadding=0 border=0>
<tr><td valign="top">
<img src="images/kura.png" width="15"  hight=15 border="0" /><B><font color=blue size=2> ข่าวล่าสุด <?=WEB_AREA;?></font></B>
<BR>
<?php 
//แสดงข่าวสาร/ประชาสัมพันธ์ 
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['news'] = $db->select_query("SELECT * FROM ".TB_NEWS." ORDER BY id DESC LIMIT 10 ");
while($arr['news'] = $db->fetch($res['news'])){

?>
<tr><td>
&nbsp;&nbsp;&nbsp;<img src="images/21.png" width="15"  hight=15 border="0" /> <A HREF="?name=news&file=readnews&id=<?=$arr['news']['id'];?>" target="_blank">
<?=$arr['news']['topic'];?></A><?php NewsIcon(TIMESTAMP, $arr['news']['post_date'], "images/icon_new.gif");?>
</td></tr>						  
<?php 
}
$db->closedb ();
//จบการแสดงข่าวสาร
?>
</td></tr>
</TABLE></td>
		
      </tr>
      <tr>
        <td colspan="3"></td>
      </tr>
		<tr>
        <td colspan="3"></td>
      </tr>
		<tr>
        </td>
      </tr>
    </table>
 </tr>
</table>
