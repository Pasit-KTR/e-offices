<?php 
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			$db->del(TB_useronline," useronline='".$_SESSION['admin_user']."' "); 
			$db->closedb ();
session_unset();
session_destroy();
?>
	<TABLE cellSpacing=0 cellPadding=0 width=100% height=500 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- Admin -->

				<TABLE width="700" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
<BR><BR>
<CENTER><IMG SRC="images/icon/login-welcome.gif" BORDER="0"><BR><BR>
<FONT COLOR="#336600"><B>ได้ทำการออกจากระบบเรียบร้อยแล้ว</B></FONT>
</CENTER>
<BR><BR>
				<meta http-equiv='refresh' content='1 ;url=index.php'>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>