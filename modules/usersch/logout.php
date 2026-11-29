
<?php 
//////////////////////		 เพิ่ม  สมาชิกออนไลน์   ////////////////////////////
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_useronline," useronline='".$_SESSION['usersch_user']."' "); 
			$db->closedb ();
//////////////////////		 เพิ่ม  สมาชิกออนไลน์   ////////////////////////////		
session_unset();
session_destroy();

?>
<div align="center">
      <table cellspacing="0" cellpadding="0" width="100%" border="0">
        <tbody>
          <tr>
            <td width="20"><img id="b1_r1_c7" height="15" alt="" 
                  src="images/main/b1_r1_c1.gif" width="20" border="0" /></td>
            <td background="images/main/b1_top_bg.gif" width="500" ><img id="b1_r1_c8" 
                  height="15" alt="" src="images/main/b1_top_bg.gif" width="500"
                  border="0" /></td>
            <td width="19"><img id="b1_r1_c9" height="15" alt="" 
                  src="images/main/b1_r1_c4.gif" width="19" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
	  <table align="center"cellspacing="0" cellpadding="0" width="540" border="0">
        <tbody>
          <tr>
            <td width="10" background="images/main/b1_r2_c1.gif" 
                  height="100%"><img id="b1_r2_c4" height="10" alt="" 
                  src="images/main/b1_r2_c1.gif" width="10" border="0" /></td>
            <td valign="top" width="100%" background="images/main/b1_ct_bg.gif" 
                height="100%"><div align="center">
                <table cellspacing="0" cellpadding="0" width="98%" border="0">
                  <tbody>
                    <tr>
                      <td><table width="100%">
                          <tr>
                            <td><table width="100%" align="center" cellspacing="0" cellpadding="0" border="0">
                                <tr>
                                  <td height="1"></td>
                                </tr>
                                <tr>
                                  <td><br />
                                      <br />
                                      <center>
                                        <img src="images/icon/login-welcome.gif" border="0" /><br />
                                        <br />
                                        <font color="#336600"><b>ได้ทำการออกจากระบบเรียบร้อยแล้ว</b></font>
                                      </center>
                                    <br />
                                    <br />
                                       <meta http-equiv='refresh' content='2 ;url=index.php'></td>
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
                  height="100%"><img id="b1_r2_c6" height="10" alt="" 
                  src="images/main/b1_r2_c5.gif" width="10" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
	  <table cellspacing="0" cellpadding="0" width="100%" border="0">
        <tbody>
          <tr>
            <td width="20"><img id="b1_r4_c7" height="15" alt="" 
                  src="images/main/b1_r4_c1.gif" width="20" border="0" /></td>
            <td background="images/main/b1_foot_bg.gif" width="500"><img id="b1_r4_c8" 
                  height="15" alt="" src="images/main/b1_foot_bg.gif" width="500"
                  border="0" /></td>
            <td width="19"><img id="b1_r4_c9" height="15" alt="" 
                  src="images/main/b1_r4_c4.gif" width="19" 
              border="0" /></td>
          </tr>
        </tbody>
      </table>
</div>
