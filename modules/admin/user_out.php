
<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
<STYLE type="text/css">
<!--
a:visited { color: #CC0033}
a:link { color: #CC0033}
a:active { color: #CC0033}
a:hover { color: #FF0033}
-->
</STYLE>
<script language="javascript">
<!--
var Open = ""
var Closed = ""

function preload(){
if(document.images){

Closed = new Image(16,13)

Closed.src = "closed.gif"
}}


function showhide(what,what2){
if (what.style.display=='none'){
what.style.display='';
}
else{
what.style.display='none'

}
}
-->
</script>
<div align="center">
	  <table cellspacing="0" cellpadding="0" width="300" border="0">
        <tbody>
       
                                <tr>
                                  <td><br />
                                     
                                      <!-- แสดงผลรายการ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 20 ;
$SUMPAGE = $db->num_rows(TB_user,"id","");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                      <form action="?name=admin&amp;file=user_cp&amp;op=user_del&amp;action=multidel" method="post" name="myform" id="myform">
                                        <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#990000" height="25">
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อผู้ใช้</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>กลุ่ม</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>สถานะ</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>แก้ไข</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>เพิ่มรูป</b></font></div></td>
                                           
                                          </tr>
                                          <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level between   5 and 18  ORDER BY id ASC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
?>
                                          <tr>
                                          
                                            <td colspan="6" height="1" class="dotline"></td>
                                          </tr>
                                          <?php 
 } 
?>
                                        </table>
                                      
                                      </form>
                                    <?php 
	SplitPage($page,$totalpage,"?name=admin&file=user_cp");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";

$res['groupstext'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." ORDER BY id ");
while ($arr['groupstext'] = $db->fetch($res['groupstext']))
   {
		echo "<LI><B>".$arr['groupstext']['name']." : </B>".$arr['groupstext']['description']."</LI>";
   }
$db->closedb ();

}
else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

			if(!$_POST['USERNAME'] OR !$_POST['CATEGORY'] OR !$_POST['EMAIL']){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>กรุณากรอกข้อมูลต่างๆให้ครบถ้วน</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}else{
				$User_User = $_GET['id'];                     //$_SESSION[admin_user];
				if($_POST['PASSWORD']){
					$NewPass = md5($_POST['PASSWORD']);
					$URLre = "?name=admin&file=user_cp";
					//session_unset();
					//session_destroy();
				}else{
					$NewPass = $_POST['oldpass'];
					$URLre = "?name=admin&file=user_cp";
				}
				
		/*require("includes/class.resizepic.php");
		$FILE = $_FILES['FILE'];
		if ((($FILE['type']!="image/jpg") AND ($FILE['type']!="image/jpeg") AND ($FILE['type']!="image/pjpeg")) AND $FILE['size']){
			echo "<script language='javascript'>" ;
			echo "alert('กรุณาใช้ไฟล์นามสกุล jpg เท่านั้น')" ;
			echo "</script>" ;
			echo "<script language='javascript'>javascript:history.back()</script>";
			exit();
		}else{
			@copy ($FILE['tmp_name'] , "usericon/".$arr[user][post_date].".jpg" );
			$original_image = "usericon/".$arr[user][post_date].".jpg" ;
			$desired_width = _Iuser_W ;
			$desired_height = _Iuser_H ;
			$image = new hft_image($original_image);
			$image->resize($desired_width, $desired_height, '0');
			$image->output_resized("usericon/".$arr[user][post_date].".jpg", "JPG");
		}
		*/		
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
					"username"=>"$_POST[USERNAME]",
					"password"=>"$NewPass",
					"category_name"=>"$_POST[CATEGORY]",
					"posit"=>"$_POST[POSIT]",
					"level"=>"$_POST[LEVEL]",					
					"update_date"=>"".TIMESTAMP."",							
					"tel"=>"$_POST[TEL]"
//				)," username='$Admin_User' ");
			)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=tkk1out_category&op=tkk1cat_edit&id=".$_GET['id']."\">";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
		}
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "minepass_edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		//ดึงค่าของสมาชิกเวปออกมา
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>
                                      <form method="post" action="?name=admin&file=user_out&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">
                                        <table width="100%">
                                         <tr>
                                          <td><input name="USERNAME" type="hidden" id="USERNAME" value="<?=$arr['user']['username'];?>" size="40" /></td>
                                        </tr>
                                        <tr>
                                          <td><div align="right">
                                            <input type="hidden" name="USERNAME_OLD" value="<?=$arr['user']['username'];?>" />
                                         </div></td>
                                          <td><input name="PASSWORD" type="hidden" id="PASSWORD" value="111111" size="40" <?=$Readonly;?> /></td>
                                        </tr>
                                        <tr>
                                          <td><input name="CATEGORY" type="hidden" id="CATEGORY" value="<?=$arr['user']['category_name'];?>" size="40" /></td>
                                        </tr>
										     <tr>
                                          <td><input name="POSIT" type="hidden" id="POSIT" value="<?=$arr['user']['posit'];?>" size="40" /></td>
                                        </tr>
                                         
										 <tr>

                                          <td><input name="TEL" type="hidden" id="EMAIL" value="เลิกปฏิบัติงาน" size="40" /></td>
                                        </tr> 
                                        <tr>
                                          <td>
										 <input name="LEVEL" type="hidden" id="LEVEL" value="0" size="40" />
										  <input name="STATUS" type="hidden" id="STATUS" value="0" size="40" />
										 </td>
                                        </tr>
										</span>
                                          <tr>
                                            <td><div align="right"></div></td>
                                            <td align="center"><input type="submit" value=" บันทึกเอกสาร " />
                                                <input type="hidden" name="oldpass" value="<?=$arr['user']['password'];?>" /></td>
                                          </tr>
                                        </table>
                                    </form>
                                    <?php 
	}else{
		//กรณีไม่ผ่าน
		echo $PermissionFalse ;
	}
}
?>
                                      <br />
                                    <br />
                                  </td>
                                </tr>
                              </table>
                            <br /></td>
                          </tr>
                      </table></td>
                    </tr>
                  </tbody>
                </table>
            </div></td>
            <td width="10" background="images/main/b1_r2_c5.gif" 
                  height="100%"><img id="b1_r2_c5" height="10" alt="" 
                  src="images/main/b1_r2_c5.gif" width="10" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
	  <table cellspacing="0" cellpadding="0" width="700" border="0">
        <tbody>
          <tr>
            <td width="20"><img id="b1_r4_c1" height="15" alt="" 
                  src="images/main/b1_r4_c1.gif" width="20" border="0" /></td>
            <td background="images/main/b1_foot_bg.gif"><img id="b1_r4_c3" 
                  height="15" alt="" src="images/main/b1_foot_bg.gif" width="10" 
                  border="0" /></td>
            <td width="19"><img id="b1_r4_c4" height="15" alt="" 
                  src="images/main/b1_r4_c4.gif" width="19" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
</div>
