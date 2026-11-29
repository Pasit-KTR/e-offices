<div align="center"> 
  <table cellspacing="0" cellpadding="0" width="100%" height="420"border="0">
    <tbody>
      <tr>      
        <td>
          <table cellspacing="0" cellpadding="0" width="98%" border="0">
            <tbody>
              <tr>
                <td><table width="100%">
                  <tr>
                    <td>
<?php 
//SEC-003: this form logged people in by username alone (no password). Disabled: ask an administrator to reset the password.
echo "<br><br><center><b>กรุณาติดต่อผู้ดูแลระบบเพื่อตั้งรหัสผ่านใหม่</b></center><br><br>";
return;
//Check Admin
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_POST['username']."'  "); 
$rows['user'] = $db->rows($res['user']); 
if($rows['user']){
	$arr['user'] = $db->fetch($res['user']);
}
$db->closedb ();

//Can Login
if($arr['user']['id']){
	//Login ผ่าน
	ob_start();
	$_SESSION['user_user'] = $_POST['username'] ;
	$_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
	session_write_close();
	ob_end_flush();
			$timeoutseconds=10*60;
			$_SESSION['timestamp2']=time();
			$timeout=$_SESSION['timestamp2'] - $timeoutseconds;
//////////////////////		 เพิ่ม  สมาชิกออนไลน์   ////////////////////////////
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$res['user2'] = $db->select_query("SELECT * FROM ".TB_useronline." WHERE useronline='".$_SESSION['user_user']."' ");
			$rows['user2'] = $db->rows($res['user2']); 
			$db->closedb ();
			
			if($rows['user2']){

				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_useronline,array(
					"post_date"=>"".$_SESSION['timestamp2'].""
//					"useronline"=>"".$_SESSION['user_user'].""
				)," useronline='".$_SESSION['user_user']."' ");
				$db->closedb ();
			
			}else{
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);	
				$db->add_db(TB_useronline,array(
					"post_date"=>"".$_SESSION['timestamp2']."",
					"useronline"=>"".$_SESSION['user_user'].""
			));
			
			}
			
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_useronline," post_date<$timeout "); 
			$db->closedb ();


	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_user." SET last_date = update_date,pageview = pageview+1,ip = '".$_SESSION['ip'] ."' WHERE username='".$_POST['username']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
?>
                      <br />
                      <br />
                      <center>
                        <a href="indexarea"><b>รอสักครู่กำลังนำคุณเข้าสู่หน้าเปลี่ยนรห้สผ่าน</b></a>
					  </center>
                      <br />
					<meta http-equiv='refresh' content='1 ;url=?name=user&file=newpass&op=minepass_edit&showedit=<?=$arr['user']['id'];?>'>
                      <br />
                      <?php 
}else{
	//Login ไม่ผ่าน
?>
<?php 
}
?>

<?php 
//Check ผู้ใช้โรงเรียน
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE username='".$_POST['username']."'  "); 
$rows['usersch'] = $db->rows($res['usersch']); 
if($rows['usersch']){
	$arr['usersch'] = $db->fetch($res['usersch']);
}
$db->closedb ();

//Can Login
if($arr['usersch']['id']){
	//Login ผ่าน
	ob_start();
	$_SESSION['usersch_user'] = $_POST['username'] ;
	$_SESSION['ip'] = $_SERVER['REMOTE_ADDR'];
	session_write_close();
	ob_end_flush();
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


	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
	$q['Pageview'] = "UPDATE ".TB_usersch." SET last_date = update_date,pageview = pageview+1,ip = '".$_SESSION['ip'] ."' WHERE username='".$_POST['username']."' ";
	$sql['Pageview'] = mysql_query ( $q['Pageview'] ) or sql_error ( "db-query",mysql_error() );
	
?>
                      <br />
                      <br />
                      <center>
                        <a href="?name=usersch&amp;file=main"><img src="images/icon/login-welcome.gif" border="0" /></a><br />
                        <br />
                        <font color="#336600"><b>ได้ทำการเข้าระบบเรียบร้อยแล้ว</b></font><br />
                        <br />
                        <a href="indexarea"><b>รอสักครู่กำลังนำคุณเข้าสู่หน้าหลัก</b></a>
					  </center>
                      <br />
					<meta http-equiv='refresh' content='1 ;url=?name=usersch&file=usersch&op=minepass_edit&id=<?=$arr['usersch']['id'];?>'>
                      <br />
                    <?php 
}else{
	//Login ไม่ผ่าน
?>
<?php 
		 if ($_SESSION['user_user']=="") { 
?>
                      <br />
                      <br />
                      <center>
                        <b><font color="#FF0000"></font></b>
                      </center>
 <?php 
}
?>   
<meta http-equiv='refresh' content='2 ;url=?name=user&file=indexno'>
<?php  } ?></td>
                  </tr>
                </table></td>
              </tr>
            </tbody>
          </table>
        </div></td>
      </tr>
    </tbody>
  </table>
  
</div>
 