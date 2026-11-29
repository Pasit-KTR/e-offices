<?php
mo_require_any_login();
?>

<div align="left">
      <table cellspacing="0" cellpadding="0" width="760" border="0">
        <tbody>
          <tr>
            <td width="20"><img id="b1_r1_c1" height="15" alt="" 
                  src="images/main/b1_r1_c1.gif" width="20" border="0" /></td>
            <td background="images/main/b1_top_bg.gif"><img id="b1_r1_c3" 
                  height="15" alt="" src="images/main/b1_top_bg.gif" width="10" 
                  border="0" /></td>
            <td width="19"><img id="b1_r1_c4" height="15" alt="" 
                  src="images/main/b1_r1_c4.gif" width="19" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
	  <table cellspacing="0" cellpadding="0" width="700" border="0">
        <tbody>
          <tr>
            <td width="10" background="images/main/b1_r2_c1.gif" 
                  height="100%"><img id="b1_r2_c1" height="10" alt="" 
                  src="images/main/b1_r2_c1.gif" width="10" border="0" /></td>
            <td valign="top" width="100%" background="images/main/b1_ct_bg.gif" 
                height="100%"><div align="center">
                <table cellspacing="0" cellpadding="0" width="98%" border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                          <tr>
                            <td><img src="images/menu/userkm.gif" border="0" /><br />
                              <table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td height="1" class="dotline"></td>
                                </tr>
                                <tr>
                                  <td>
                                      <!-- แสดงผลรายการสมาชิกเว็บ -->
                                      <?php 
//////////////////////////////////////////// แสดงรายชื่อสมาชิกเว็บ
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
                                      <form action="?name=usersch&amp;file=user_cpsch&amp;op=user_del&amp;action=multidel" method="post" name="myform" id="myform">
                                        <table width="100%" cellspacing="2" cellpadding="1" >
                                          <tr bgcolor="#990000" height="25">
                                            <td><div align="center"><font color="#FFFFFF"><b>ภาพ</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>ชื่อ - นามสกุล</b></font></div></td>
                                            <td><div align="center"><font color="#FFFFFF"><b>อีเมล์</b></font></div></td>
											 <td><div align="center"><font color="#FFFFFF"><b>สถิติการเข้าชม</b></font></div></td>
                                          </tr>
                                          <?php 
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." ORDER BY id DESC LIMIT $goto, $limit ");
while($arr['usersch'] = $db->fetch($res['usersch'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['usersch']['level']."' ");
	$arr['groups'] = $db->fetch($res['groups']);
?>
                                          <tr>
                                            <td width="110" align="center">
											<?php  if ($arr['usersch']['update_date']<>""){?>
											<img src="usericon/<?=$arr['usersch']['post_date'];?>.jpg" name="view01" border="0" id="view01" <?php echo " WIDTH=\""._Iuser_W."\" HEIGHT=\""._Iuser_H."\" ";?> />
			<?php  } else {
			?>
										<img src="usericon/user.jpg" name="view01" border="0" id="view01" <?php echo " WIDTH=\""._Iuser_W."\" HEIGHT=\""._Iuser_H."\" ";?> />
			<?php  } ?></td>
                                            <td width="150" >  <?php  echo $arr['usersch']['name'];?></td>
                                            <td ><?php  echo $arr['usersch']['email'];?></td>
											<td width="50" align="center"><?=$arr['usersch']['pageview'];?></td>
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
	SplitPage($page,$totalpage,"?name=usersch&file=userkm");
	echo $ShowSumPages ;
	echo "<BR>";
	echo $ShowPages ;
	echo "<BR><BR>";

//$res[groupstext] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." ORDER BY id ");
//while ($arr[groupstext] = $db->fetch($res[groupstext]))
 //  {
		//echo "<LI><B>".$arr[groupstext][name]." : </B>".$arr[groupstext][description]."</LI>";
 //  }
//$db->closedb ();

}
?>
                                    <br />
                                  </td>
                                </tr>
                              </table>
</td>
                                </tr>
                              </table>
                            <br /></td>
                          </tr>
                      </table></td>
                    </tr>
                  </tbody>
                </table>
