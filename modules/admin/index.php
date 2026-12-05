<?php 
if($_SESSION['admin_user']){
	echo "<meta http-equiv=\"refresh\" content=\"0;URL=?name=admin&file=main\">";
}
?>
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=420 border=0>
      <TBODY>
        <TR>
          <TD vAlign=top>
		  <!-- Admin --><BR>
				<TABLE width="700" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD align=center ><IMG SRC="images/menu/textmenu_admin.gif" width="260"BORDER="0"><BR></TD>
				</TR>
				<TR>
					<TD>
					<FORM METHOD=POST ACTION="?name=admin&file=login">
					<TABLE width=300 align=center>
					<TR>
						<TD width="100" align="right"><B>ชื่อผู้ใช้ : </B></TD>
						<TD><INPUT TYPE="text" NAME="username"></TD>
					</TR>
					<TR>
						<TD width="100" align="right"><B>รหัสผ่าน : </B></TD>
						<TD><INPUT TYPE="password" NAME="password"></TD>
					</TR>
<?php echo function_exists('mo_challenge_render_html') ? mo_challenge_render_html('mo-admin-login', true) : ''; ?>
					<TR>
						<TD width="100" align="right"></TD>
						<TD><INPUT TYPE="submit" VALUE=" เข้าระบบ "></TD>
					</TR>
					</TABLE>
					</FORM>
					</TD>
				</TR>
			</TABLE>
  <div align="center"><br>
    <br>
   <br />
   <br />
	<br /></div>
			<BR><BR><BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>