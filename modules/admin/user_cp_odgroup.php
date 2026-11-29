
<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
<script language="JavaScript">

//******************************************
function checkregis() {
if(document.myform.rdo1.checked == false && document.myform.rdo2.checked == false  )   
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
                                       <b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&amp;file=main">หน้าหลักผู้ดูแลระบบ</a><b><img src="images/icon/plus.gif" border="0" align="absmiddle" />กำหนดสิทธิการทำงาน
                                      <br />
                                      <!-- แสดงผลรายการ -->
  <?php 
//////////////////////////////////////////// แสดงรายชื่อ
if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 200 ;
$SUMPAGE = $db->num_rows(TB_user,"id"," level>4  and status='1'");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>
                                 <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#009900" height="25">
                                            <td width="100"><div align="center"><font color="#FFFFFF"><b>ชื่อผู้ใช้</b></font></div></td>
                                            <td width="200"><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td width="200"><div align="center"><font color="#FFFFFF"><b>กลุ่ม</b></font></div></td>
											<td width="300"><div align="center"><font color="#FFFFFF"><b>ปฏิบัติหน้าที่</b></font></div></td>
											<td  width="120"><div align="center"><font color="#FFFFFF"><b>กำหนดสิทธิ</b></font></div></td>

                                           
                                          </tr>
     <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  level>3 and status='1' ORDER BY working DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['working'] = $db->select_query("SELECT * FROM ".TB_WORKING_CAT." WHERE id='".$arr['user']['working']."'  ");
	$arr['working'] = $db->fetch($res['working']);
	$res['work'] = $db->select_query("SELECT * FROM ".TB_WORK_CAT." WHERE  id='".$arr['user']['work']."' ");
	$arr['work'] = $db->fetch($res['work']);
  if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="ffffff" class="unnamed1"><?php 
} ?>
                                            <td> <?php echo $arr['user']['username'];?></td>
                                            <td>&nbsp;&nbsp;<?php  echo $arr['user']['category_name'];?></td>
											<td><?php  echo $arr['working']['category_name'];?></td>
											<td><font color=red>
											<?php  
											if  (($arr['user']['odgroup']=='1')AND($arr['user']['turakan']=='1')AND($arr['user']['la']=='1')AND($arr['user']['rad']=='1')AND($arr['user']['work']!='9')AND($arr['user']['work']!='8')AND($arr['user']['work']!='2')AND($arr['user']['work']!='3')){  // 
											?>
											<font color=blue>เจ้าหน้าที่</font>
											<?php  } ?>
											<?php  
											if  (($arr['user']['work']=='2')OR($arr['user']['work']=='3')OR($arr['user']['work']=='9')OR($arr['user']['work']=='8')){  // 
											?>
											<font color=red><?php  echo $arr['work']['category_name'];?></font>
											<?php  } ?>
											<?php  
											if  (($arr['user']['odgroup']=='4')){  // 
											?>
											ผู้อำนวยการกลุ่ม&nbsp;&nbsp;
											<?php  } ?>
											<?php  
											if  ($arr['user']['la']=='10'){  // 
											?>
											เจ้าหน้าที่วันลา&nbsp;&nbsp;
												<?php  } ?>

											<?php  
											if  ($arr['user']['turakan']==7){  // 
											?>
											ธุรการกลุ่ม&nbsp;&nbsp;
											<?php  } ?>
											<?php  
											if  ($arr['user']['rad']=='11'){  // 
											?>
											จนท.รับคำขอไปราชการ&nbsp;&nbsp;
											<?php  } ?>											
											</font></td>
											<td align="center" width="60" >
											<a href="?name=admin&amp;file=user_cp_odgroup&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>"><font color="#FF0000"><img src="images/icon_add.gif"></font></a> 
											</td>
											
                                            
                                          </tr>

<?php 
	$i++;
 } 
?>
                                        </table>
                                      </form>
                                    <?php 
	SplitPage($page,$totalpage,"?name=admin&file=user_cp_odgroup");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";
}
else if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
					"odgroup"=>"$_POST[ODGROUP]",
					"la"=>"$_POST[LA]",
					"turakan"=>"$_POST[TURAKAN]",
					"rad"=>"$_POST[RAD]",
					"update_date"=>"".TIMESTAMP.""						
					)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_cp_odgroup\">";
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
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");		
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();
?>

<?php  echo $arr['user']['id'];?>


											<form NAME="myform" method="post" action="?name=admin&file=user_cp_odgroup&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data" onSubmit="return checkregis()">
                                        <table width="400" align="center" cellspacing="2" cellpadding="1" >
                                            <tr>
												<?php 
													if($arr['user']['odgroup']==4){ 	
											?>
											<td  width=200><input type="radio" name="ODGROUP" value="4" checked/> ผู้อำนวยการกลุ่ม</td>
											<td align="center" width=200><input type="radio" name="ODGROUP"  value="1"/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											<?php 
													if($arr['user']['odgroup']==1){ 	
											?>
											<td  width=200><input type="radio" name="ODGROUP" value="4" /> ผู้อำนวยการกลุ่ม</td>
											<td align="center" width=200><input type="radio" name="ODGROUP"  value="1"checked/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											</tr>
                                            <tr>
											<?php 
													if($arr['user']['turakan']==7){ 	
											?>
											<td  width=200><input type="radio" name="TURAKAN" value="7" checked/> ธุรการกลุ่ม</td>
											<td align="center" width=200><input type="radio" name="TURAKAN"  value="1"/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											<?php 
													if($arr['user']['turakan']==1){ 	
											?>
											<td  width=200><input type="radio" name="TURAKAN" value="7" /> ธุรการกลุ่ม</td>
											<td align="center" width=200><input type="radio" name="TURAKAN"  value="1"checked/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											</tr>
                                            <tr>
											<?php 
													if($arr['user']['la']==10){ 	
											?>
											<td  width=200><input type="radio" name="LA" value="10" checked/> เจ้าหน้าที่วันลา</td>
											<td align="center" width=200><input type="radio" name="LA"  value="1"/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											<?php 
													if($arr['user']['la']==1){ 	
											?>
											<td  width=200><input type="radio" name="LA" value="10" /> เจ้าหน้าที่วันลา</td>
											<td align="center" width=200><input type="radio" name="LA"  value="1"checked/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											</tr>
                                            <tr>
											<?php 
													if($arr['user']['rad']==11){ 	
											?>
											<td  width=200><input type="radio" name="RAD" value="11" checked/> จนท.รับคำขอไปราชการ</td>
											<td align="center" width=200><input type="radio" name="RAD"  value="1"/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											<?php 
													if($arr['user']['rad']==1){ 	
											?>
											<td  width=200><input type="radio" name="RAD" value="10" /> จนท.รับคำขอไปราชการ</td>
											<td align="center" width=200><input type="radio" name="RAD"  value="1"checked/> <font color=blue>เลิกปฏิบัติ</font></td>
											<?php  } else {echo "";}?>
											</tr>

                                            <td align="center" width="70"><input type="submit" value=" บันทึก " />											</td>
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
