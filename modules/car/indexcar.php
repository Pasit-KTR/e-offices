<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<style type="text/css">
<!--
.calendarcar { 
    width:1000px;
    background-color: #d7fef6;
}
-->
</style>

<div align='left'>&nbsp;&nbsp;<IMG SRC="images/icon/calendar.gif" BORDER="0" ALIGN="absmiddle">&nbsp;&nbsp;<b>E-Note</b>&nbsp;&nbsp;
	<div align='center'><font color=red><b>ปฏิทินการใช้รถยนต์ส่วนกลาง</b></font>
						<?php 
						if(!$_GET['month']){
							$_GET['month'] = date("m");
						}
						if(!$_GET['year']){
							$_GET['year'] = date("Y");
						}
						$cal = new Mycalendarp;
						echo $cal->getmonthView($_GET['month'],$_GET['year'] );
						?>
	</div>
	