
<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
?>
<div align="center">
	  <table cellspacing="0" cellpadding="0" width="1000" border="0">
        <tbody>
          <tr>
           <td vAlign=top><br />
                                      <b><img src="images/icon/plus.gif" border="0" align="absmiddle" /> <a href="?name=admin&amp;file=main">หน้าหลักผู้ดูแลระบบ</a> &nbsp;&nbsp;<img src="images/icon/arrow_wap.gif" border="0" align="absmiddle" />&nbsp;&nbsp; จัดการลายเซ็น(รักษาราชการแทน)</b> 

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
                                            <td><font color="#FFFFFF"><b>
                                              <center>
                                                ทางเลือก
                                              </center>
                                            </b></font></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อผู้ใช้</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>การใช้งาน</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>กลุ่ม</b></font></div></td>
                                           
                                          </tr>
                                          <?php 
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE level = '6' and status='1' ORDER BY id DESC LIMIT $goto, $limit ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
?>
                                          <tr>
                                            <td width="50"><a href="?name=admin&amp;file=signatureod3&showedit=<?=$arr['user']['id'];?>"><img src="images/icon/edit.gif" border="0" alt="แก้ไข" /></a> </td>
                                            <td width="150"><?php echo $arr['user']['username'];?></td>
                                            <td width="150" ><?php  echo $arr['user']['category_name'];?></td>
                                            <td > <img src="laysen/<?php  echo $arr['user']['id'];?>.png" alt="Not Found!"  border="0"></td>
                                            <td align="center" width="170" ><?php  echo $arr['groups']['name'];?>
                                                <div align="center"></div></td>
                                           
                                          </tr>
                                          <tr>
                                            <td colspan="6" height="1" class="dotline"></td>
                                          </tr>
 <?php 
 } 
?>
                                        </table>                                    
                                      </form>
                                   
<?php 
	}
?>

                                  </td>
                                </tr>
                              </table>
                            </td>
                    </tr>
                  </tbody>
                </table>
            </div>
