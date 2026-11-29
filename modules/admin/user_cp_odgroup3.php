
<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.rdo1. == false && document.myform.rdo2. == false  )   
{        
alert('กรุณาเลือกประเภท ');       
return false;    
}    


//********************************************
}
</script>
 <table cellspacing="0" cellpadding="0" width="100%" height=420 border="0">
<tbody>
<tr>
<td align="left"Valign="top"><br />
<b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&amp;file=user_cp">หน้าจัดการบุคลากร</a><b>
</td>
</tr>
<tr>
<td align="center"Valign="top">
                                      <!-- แสดงผลรายการ -->
  <?php 
//////////////////////////////////////////// แสดงรายชื่อ
 if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)($_GET['username'] ?? ''))."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
					"odgroup"=>"$_POST[ODGROUP]",
					"saraban"=>"$_POST[SARABAN]",
					"raekha"=>"$_POST[RAEKHA]",
					"turakan"=>"$_POST[TURAKAN]",
					"la"=>"$_POST[LA]",
					"rad"=>"$_POST[RAD]",
					"car"=>"$_POST[CAR]",
					"plan"=>"$_POST[PLAN]",
					"finance"=>"$_POST[FINANCE]",
					"update_date"=>"".TIMESTAMP.""						
					)," username='$_GET[username]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
			$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_cp_odgroup3&op=minepass_edit&username=".$arr['user']['username']."\">";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
		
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
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".mysql_real_escape_string((string)($_GET['username'] ?? ''))."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>

											
											<form NAME="myform" method="post" action="?name=admin&file=user_cp_odgroup3&op=minepass_edit&action=edit&username=<?php  echo $arr['user']['username'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
                                        <table width="500" align="center" cellspacing="2" cellpadding="1" >
											<tr>การปฏิบัติหน้าที่ของ <?php  echo $arr['user']['category_name'];?></div>
     
                                            <tr>
											<td  width=250>
											<?php 
											if($arr['user']['odgroup']==4){ 	  
											?>
											<input type="checkbox" name="ODGROUP" value="4" checked/> ผู้อำนวยการกลุ่ม
											<?php }?>	
											<?php 
											if($arr['user']['odgroup']!=4){ 	  
											?>
											<input type="checkbox" name="ODGROUP" value="4" /> ผู้อำนวยการกลุ่ม
											<?php }?>	
											</td>
											</tr>
                                            <tr>
											<?php 
											if($arr['user']['saraban']==8){ 	  
											?>
											<td  width=250><input type="checkbox" name="SARABAN" value="8" checked/> สารบรรณกลาง</td>
											<?php }?>	
											<?php 
											if($arr['user']['saraban']!=8){ 	  
											?>
											<td  width=250><input type="checkbox" name="SARABAN" value="8" /> สารบรรณกลาง</td>
											<?php }?>	

											</tr>
                                            <tr>
											<?php 
											if($arr['user']['turakan']==7){ 	  
											?>
											<td  width=250><input type="checkbox" name="TURAKAN" value="7" checked/> เจ้าหน้าที่ธุรการ</td>
											<?php }?>	
											<?php 
											if($arr['user']['turakan']!=7){ 	  
											?>
											<td  width=250><input type="checkbox" name="TURAKAN" value="7" />  เจ้าหน้าที่ธุรการ</td>
											<?php }?>	
											</tr>
                                            <tr>
											<?php 
											if($arr['user']['raekha']==9){ 	  
											?>
											<td  width=250><input type="checkbox" name="RAEKHA" value="9" checked/> เลขานุการ</td>
											<?php }?>	
											<?php 
											if($arr['user']['raekha']!=9){ 	  
											?>
											<td  width=250><input type="checkbox" name="RAEKHA" value="9" /> เลขานุการ</td>
											<?php }?>	
											</tr>
                                            <tr>
											<?php 
											if($arr['user']['la']==10){ 	  
											?>
											<td  width=250><input type="checkbox" name="LA" value="10" checked/> เจ้าหน้าที่รับเรื่องลา</td>
											<?php }?>	
											<?php 
											if($arr['user']['la']!=10){ 	  
											?>
											<td  width=250><input type="checkbox" name="LA" value="10" /> เจ้าหน้าที่รับเรื่องลา</td>
											<?php }?>	
											</tr>
											<?php 
											if($arr['user']['rad']==11){ 	  
											?>
											<td  width=250><input type="checkbox" name="RAD" value="11" checked/> เจ้าหน้าที่รับเรื่องขอไปราชการ</td>
											<?php }?>	
											<?php 
											if($arr['user']['rad']!=11){ 	  
											?>
											<td  width=250><input type="checkbox" name="RAD" value="11" /> เจ้าหน้าที่รับเรื่องขอไปราชการ</td>
											<?php }?>	
											</tr>
 <tr>
											<?php 
											if($arr['user']['car']==13){ 	  
											?>
											<td  width=250><input type="checkbox" name="CAR" value="13" checked/> เจ้าหนาที่รับจองรถยนต์</td>
											<?php }?>	
											<?php 
											if($arr['user']['car']!=13){ 	  
											?>
											<td  width=250><input type="checkbox" name="CAR" value="13" /> เจ้าหนาที่รับจองรถยนต์</td>
											<?php }?>	
											</tr>
                                            <tr>
											<?php 
											if($arr['user']['finance']==14){ 	  
											?>
											<td  width=250><input type="checkbox" name="FINANCE" value="14" checked/> เจ้าหนาที่การเงิน</td>
											<?php }?>	
											<?php 
											if($arr['user']['finance']!=14){ 	  
											?>
											<td  width=250><input type="checkbox" name="FINANCE" value="14" /> เจ้าหนาที่การเงิน</td>
											<?php }?>	
											</tr>
                                                <tr>
											<?php 
											if($arr['user']['plan']==15){ 	  
											?>
											<td  width=250><input type="checkbox" name="PLAN" value="15" checked/> เจ้าหน้าที่แผนงาน</td>
											<?php }?>	
											<?php 
											if($arr['user']['plan']!=15){ 	  
											?>
											<td  width=250><input type="checkbox" name="PLAN" value="15" /> เจ้าหน้าที่แผนงาน</td>
											<?php }?>	
											</tr>
                                            <td align="center" width="70"><input type="submit" value=" บันทึก " /></td>
											</tr>
											</form>
                               </table>
<?php 
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
                                                            
                                      <br />
                                    <br />
                                  </td>
                                </tr>
                              </table>
                            <br /></td>
                          </tr>
                      </table>
 
	 
</div>
