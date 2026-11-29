<style type="text/css">
<!--
.calendar { 
    width:600px;
    background-color: #FFFFFF;
}
-->
</style>
<TABLE cellSpacing=0 cellPadding=0 width=1005 height=500 border=0 align="center">
      <TBODY>
        <TR>
          <TD align="center" vAlign=top><BR><font color=blue><B>ปฏิทินการปฏิบัติราชการของผู้บริหาร</B></font><BR>
<TABLE cellSpacing=0 cellPadding=0 width=100% border=0 align="center"background="images/1234.jpg" >
      <TBODY>
        <TR>
          <TD  width=30% vAlign=top>
 <?php 
if($_GET['op'] == ""){
	//////////////////////////////////////////// กรณีแก้ไข Form

$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);	
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE  level between 5 and 7 and status='1' ORDER BY level ASC  ");
while($arr['user'] = $db->fetch($res['user'])){
	$res['groups'] = $db->select_query("SELECT * FROM ".TB_ADMIN_GROUP." WHERE id='".$arr['user']['level']."'  ");
	$arr['groups'] = $db->fetch($res['groups']);
?>
<font color=blue><B><u><img src="images/admin/user.gif"  border="0" align="absmiddle" /> <A HREF="?name=calendar&file=person&person=<?=$arr['user']['category_name'];?>"><?=$arr['user']['category_name'];?></A></u></B></font><BR>
<?php 

} 
}
 ?>

</TD>
<TD width=70% >
	<div align='center'>
						<?php 
						if(!$_GET['month']){
							$_GET['month'] = date("m");
						}
						if(!$_GET['year']){
							$_GET['year'] = date("Y");
						}
						$cal = new MyCalendar;
						echo $cal->getmonthView($_GET['month'],$_GET['year'] );
						?>
	</div>
</TD>
        </TR>
      </TBODY>
    </TABLE>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
