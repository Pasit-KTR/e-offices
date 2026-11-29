<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
	  <table cellspacing="0" cellpadding="0" width="1005" height=420 border="0">
        <tbody>
                                <tr>
                                  <td align="left"Valign="top"><br />
                                       <b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&amp;file=main">หน้าหลักผู้ดูแลระบบ</a><b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&file=user_la">จัดการบุคลากรปฏิบัติหน้าที่รับเรื่องขออนุญาตไปราชการ</a> 
                                      <br />
                                      <!-- แสดงผลรายการ -->
  <?php 
if($_GET['op'] == "minepass_edit" AND $_GET['action'] == "edit"){
	//////////////////////////////////////////// กรณีแก้ไขข้อมูลส่วนตัว
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$res[user] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE id='".$_GET['id']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$db->closedb ();

			if(!$_POST['RAD'] ){
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><IMG SRC=\"images/icon/notview.gif\" BORDER=\"0\"><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>กรุณากรอกข้อมูลต่างๆให้ครบถ้วน</B></FONT><BR><BR>";
				$ProcessOutput .= "<A HREF=\"javascript:history.go(-1);\"><B>กลับไปแก้ไข</B></A>";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
			}
				//ทำการแก้ไขข้อมูลลงดาต้าเบส
				$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
				$db->update_db(TB_user,array(
					"rad"=>"$_POST[RAD]",
					"update_date"=>"".TIMESTAMP.""						
					)," id='$_GET[id]' ");				
				$db->closedb ();
				$ProcessOutput .= "<BR><BR>";
				$ProcessOutput .= "<CENTER><A HREF=\"".$URLre."\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
				$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการแก้ไขข้อมูลเรียบร้อยแล้ว</B></FONT><BR><BR>";
				$ProcessOutput .= "<meta http-equiv=\"refresh\" content=\"1 ;url=?name=admin&file=user_approval\">";
				$ProcessOutput .= "</CENTER>";
				$ProcessOutput .= "<BR><BR>";
		
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}else if($_GET['op'] == ""){
$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 30 ;
$SUMPAGE = $db->num_rows(TB_user,"id","working='".$arr['user']['working']."' and status='1' ");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
?>

                                        <table width="100%" align="center" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#990000" height="25">
                                           <td><div align="center"><font color="#FFFFFF"><b>ที่</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>ตำแหน่ง</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>สถานะ</b></font></div></td>
											<td><div align="center"><font color="#FFFFFF"><b>เลือก</b></font></div></td>   
											<td><div align="center"><font color="#FFFFFF"><b>จัดการ</b></font></div></td> 
                                          </tr>
 <?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE work>3 and status='1' ORDER BY level ASC LIMIT $goto, $limit ");
		$count=0;
		$i=1;
		while($arr['user'] = $db->fetch($res['user'])){
		$res['work'] = $db->select_query("SELECT * FROM ".TB_DEGREE_CAT." WHERE  id='".$arr['user']['work']."'  ");
		$arr['work'] = $db->fetch($res['work']);
?>
                                          <tr>
											<td width="60" align="center"><?php  echo"".$i?></td>  
                                            <td width="200" ><?php  echo $arr['user']['category_name'];?></td>
                                            <td width="200" >                                   
<?php 
					 if($arr['user']['work']==11){ 	  
?>
											 <font color=red><?php  echo $arr['work']['category_name'];?></font>
<?php }?>
<?php 
					 if($arr['user']['work']!=11){ 	  
?>
											<?php  echo $arr['work']['category_name'];?>
<?php }?>
</td>    
<?php 
					 if($arr['user']['rad']==11){ 	  
?>
											 <td align="center" width="200" ><font color=blue>ปฏิบัติหน้าที่ผู้รับคำขอ</font></td>
<?php }?>

<?php 
					 if($arr['user']['rad']==1){ 	  
?>
											 <td align="center" width="200" >-</td>
<?php }?>

                                            <td align="center" width="300" >
											<form method="post" action="?name=admin&file=user_approval&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data">
											<INPUT TYPE="radio" NAME="RAD" VALUE="11" >จนท.รับคำขอไปราชการ
											<INPUT TYPE="radio" NAME="RAD" VALUE="1" >เจ้าหน้าที่ทั่วไป
											</td>
                                            <td align="center" width="100"><input type="submit" value=" บันทึก " />
											</form></td>
                                          </tr>
<?php 
$i++;
 } 
?>
                                        </table>
                                                                
                                    <?php 
	SplitPage($page,$totalpage,"?name=user&file=user_approval");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";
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
          </tr>
        </tbody>
      </table>
	 
</div>
