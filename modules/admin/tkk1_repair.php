	<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2); //SEC-050: PIN 2
?>
<TABLE cellSpacing=0 cellPadding=0 width=100% border=0>
      <TBODY>
        <TR>
          <TD width="10" vAlign=top><IMG src="images/fader.gif" border=0></TD>
          <TD width="710" vAlign=top><IMG src="images/topfader.gif" border=0><BR>
		  <!-- Admin -->
		  &nbsp;&nbsp;<IMG SRC="images/menu/textmenu_admin.gif" BORDER="0"><BR>
				<TABLE width="700" align=center cellSpacing=0 cellPadding=0 border=0>
				<TR>
					<TD height="1" class="dotline"></TD>
				</TR>
				<TR>
					<TD>
					<BR><B><IMG SRC="images/icon/plus.gif" BORDER="0" ALIGN="absmiddle"> <A HREF="?name=admin&file=main">หน้าหลักผู้ดูแลระบบ</A> &nbsp;&nbsp;<IMG SRC="images/icon/arrow_wap.gif" BORDER="0" ALIGN="absmiddle">&nbsp;&nbsp; </B>
					<BR><BR>
<?php 
	 if($_GET['op'] == "tkk1_del" AND $_GET['action'] == "multidel"){
//////////////////////////////////////////// กรณีลบ Multi
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		foreach ((array)($_POST['list'] ?? []) as $key => $value){
			$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
			mysql_query('REPAIR TABLE web_activeuser;');
			mysql_query('REPAIR TABLE web_admin;');
			mysql_query('REPAIR TABLE web_approval;');
			mysql_query('REPAIR TABLE web_approval_comment;');
			mysql_query('REPAIR TABLE web_calendar;');
			mysql_query('REPAIR TABLE web_calendars;');
			mysql_query('REPAIR TABLE web_groups;');
			mysql_query('REPAIR TABLE web_kamsang;');
			mysql_query('REPAIR TABLE web_meeting;');
			mysql_query('REPAIR TABLE web_news;');
			mysql_query('REPAIR TABLE web_news_comment;');
			mysql_query('REPAIR TABLE web_number;');
			mysql_query('REPAIR TABLE web_numbook;');
			mysql_query('REPAIR TABLE web_position_category;');
			mysql_query('REPAIR TABLE web_publish;');
			mysql_query('REPAIR TABLE web_report;');
			mysql_query('REPAIR TABLE web_reportfile;');
			mysql_query('REPAIR TABLE web_report_category;');
			mysql_query('REPAIR TABLE web_tkk1;');
			mysql_query('REPAIR TABLE web_tkk1file;');
			mysql_query('REPAIR TABLE web_tkk1_comment;');
			mysql_query('REPAIR TABLE web_tkk2;');
			mysql_query('REPAIR TABLE web_tkk2_comment;');
			mysql_query('REPAIR TABLE web_tkk3;');
			mysql_query('REPAIR TABLE web_tkk3_comment;');
			mysql_query('REPAIR TABLE web_tkk4;');
			mysql_query('REPAIR TABLE web_tkk5;');
			mysql_query('REPAIR TABLE web_tkk6;');
			mysql_query('REPAIR TABLE web_tkk6_category;');
			mysql_query('REPAIR TABLE web_tkk6_comment;');
			mysql_query('REPAIR TABLE web_tkk9;');
			mysql_query('REPAIR TABLE web_tkk9_comment;');
			mysql_query('REPAIR TABLE web_tkknola;');
			mysql_query('REPAIR TABLE web_tkknola_comment;');
			mysql_query('REPAIR TABLE web_supper;');
			mysql_query('REPAIR TABLE web_supperfile;');
			mysql_query('REPAIR TABLE web_car;');
			mysql_query('REPAIR TABLE web_car_comment;');
			mysql_query('REPAIR TABLE web_lab;');
			mysql_query('REPAIR TABLE web_sent;');
			mysql_query('REPAIR TABLE web_sang;');
			mysql_query('REPAIR TABLE web_useronline;');
			mysql_query('REPAIR TABLE web_user;');
			mysql_query('REPAIR TABLE web_workgroup_category;');
			mysql_query('REPAIR TABLE web_working_category;');
			mysql_query('REPAIR TABLE web_work_category;');
			mysql_query('REPAIR TABLE web_yearla_category;');
			mysql_query('REPAIR TABLE web_years_category;');
			mysql_query('REPAIR TABLE web_year_category;');
			$db->closedb ();
		}
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการซ่อมแซมปรับปรุงเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=tkk1\"><B>กลับหน้า จัดการ</B></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
else if($_GET['op'] == "tkk1_del"){
	//////////////////////////////////////////// กรณีลบ Form
	if(CheckLevel($_SESSION['admin_user'],$_GET['op'])){
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
//		$db->del(TB_SENT," id='".$_GET[id]."' ");
			mysql_query('REPAIR TABLE web_activeuser;');
			mysql_query('REPAIR TABLE web_admin;');
			mysql_query('REPAIR TABLE web_approval;');
			mysql_query('REPAIR TABLE web_approval_comment;');
			mysql_query('REPAIR TABLE web_calendar;');
			mysql_query('REPAIR TABLE web_calendars;');
			mysql_query('REPAIR TABLE web_groups;');
			mysql_query('REPAIR TABLE web_kamsang;');
			mysql_query('REPAIR TABLE web_meeting;');
			mysql_query('REPAIR TABLE web_news;');
			mysql_query('REPAIR TABLE web_news_comment;');
			mysql_query('REPAIR TABLE web_number;');
			mysql_query('REPAIR TABLE web_numbook;');
			mysql_query('REPAIR TABLE web_position_category;');
			mysql_query('REPAIR TABLE web_publish;');
			mysql_query('REPAIR TABLE web_report;');
			mysql_query('REPAIR TABLE web_reportfile;');
			mysql_query('REPAIR TABLE web_report_category;');
			mysql_query('REPAIR TABLE web_tkk1;');
			mysql_query('REPAIR TABLE web_tkk1file;');
			mysql_query('REPAIR TABLE web_tkk1_comment;');
			mysql_query('REPAIR TABLE web_tkk2;');
			mysql_query('REPAIR TABLE web_tkk2_comment;');
			mysql_query('REPAIR TABLE web_tkk3;');
			mysql_query('REPAIR TABLE web_tkk3_comment;');
			mysql_query('REPAIR TABLE web_tkk4;');
			mysql_query('REPAIR TABLE web_tkk5;');
			mysql_query('REPAIR TABLE web_tkk6;');
			mysql_query('REPAIR TABLE web_tkk6_category;');
			mysql_query('REPAIR TABLE web_tkk6_comment;');
			mysql_query('REPAIR TABLE web_tkk9;');
			mysql_query('REPAIR TABLE web_tkk9_comment;');
			mysql_query('REPAIR TABLE web_tkknola;');
			mysql_query('REPAIR TABLE web_tkknola_comment;');
			mysql_query('REPAIR TABLE web_supper;');
			mysql_query('REPAIR TABLE web_supperfile;');
			mysql_query('REPAIR TABLE web_car;');
			mysql_query('REPAIR TABLE web_car_comment;');
			mysql_query('REPAIR TABLE web_lab;');
			mysql_query('REPAIR TABLE web_sent;');
			mysql_query('REPAIR TABLE web_sang;');
			mysql_query('REPAIR TABLE web_useronline;');
			mysql_query('REPAIR TABLE web_user;');
			mysql_query('REPAIR TABLE web_workgroup_category;');
			mysql_query('REPAIR TABLE web_working_category;');
			mysql_query('REPAIR TABLE web_work_category;');
			mysql_query('REPAIR TABLE web_yearla_category;');
			mysql_query('REPAIR TABLE web_years_category;');
			mysql_query('REPAIR TABLE web_year_category;');

		$db->closedb ();
		$ProcessOutput .= "<BR><BR>";
		$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
		$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการซ่อมแซมปรับปรุงเรียบร้อยแล้ว</B></FONT><BR><BR>";
		$ProcessOutput .= "<A HREF=\"?name=admin&file=main\"><B>กลับหน้าผู้ดูแลระบบ</b>></A>";
		$ProcessOutput .= "</CENTER>";
		$ProcessOutput .= "<BR><BR>";
	}else{
		//กรณีไม่ผ่าน
		$ProcessOutput = $PermissionFalse ;
	}
	echo $ProcessOutput ;
}
?>
						<BR><BR>
					</TD>
				</TR>
			</TABLE>
			<BR><BR>
			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>