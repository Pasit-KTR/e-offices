<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<link href="style.css" rel="stylesheet" type="text/css">
<?php 
	//ดึงค่า
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['yearla'] = $db->select_query("SELECT * FROM ".TB_YEARLA_CAT." ORDER BY id ");
		$arr['yearla'] = $db->fetch($res['yearla']);	
		$db->closedb ();
?>
	<TABLE align="center" bgcolor=#fffff cellSpacing=0 cellPadding=0 width=1000 height=500 border=0>
      <TBODY>
        <TR >
          <TD align="center" vAlign=top><b><u>รายงานทะเบียนรับรายเดือน</u></b>
	<TABLE align="center"  cellSpacing=0 cellPadding=0 width=900  border=0>
		<TR bgcolor=99cccc>>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth1">มกราคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth2">กุมภาพันธ์</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth3">มีนาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="popup2?name=tkk2&file=tabainrubmonth4">เมษายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="popup2?name=tkk2&file=tabainrubmonth5">พฤษภาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth6">มิถุนายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth7">กุรกฎาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth8">สิงหาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth9">กันยายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth10">ตุลาคม</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth11">พฤศจิกายน</a></u></b></TD>
          <TD align="center" vAlign=top><b><u><A HREF="?name=tkk2&file=tabainrubmonth12">ธันวาคม</a></u></b></TD>
        </TR>        
    </TABLE>
		</TD>
        </TR>        
      </TBODY>
    </TABLE>