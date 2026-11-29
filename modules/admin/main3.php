<?php 
CheckAdmin($_SESSION['admin_user'], $_SESSION['admin_pwd']);
mo_require_admin_pin(2); //SEC-050: เมนูดูแลฐานข้อมูล PIN 2
?>
<script type="text/javascript">
function myoffice(val, group_num)
{
if(val==true)
{
	document.getElementById("group"+group_num+"").style.display="";
}
else
{
	document.getElementById("group"+group_num+"").style.display="none";
}

}
</script>
<link href="css/template.css" rel="stylesheet" type="text/css" />
	<TABLE cellSpacing=0 cellPadding=0 width=1005 height=450 align="center" border=0>
      <TBODY>
        <TR>
          <TD align="left"vAlign=top >  <BR>
<IMG SRC="images/menu/textmenu_admin.gif" width=260 BORDER="0">
<BR>
<table width="500" align="center"cellpadding="0" cellspacing="0" border="0"  >
<tr><td align="center" >
<div class="d-flex justify-content-center gap-2 mb-3"><a href="?name=admin&amp;file=main" class="btn btn-outline-secondary fw-semibold">← กลับหน้าจัดการระบบ</a><a href="?name=admin&amp;file=logout" class="btn btn-danger fw-semibold px-4"><?=mo_bi('box-arrow-right', 18);?><span>ออกจากระบบผู้ดูแล</span></a></div>
<?php
$mo_admin3_tiles = array(
	array('href' => '?name=admin&amp;file=logmysql',                      'icon' => 'trash',          'label' => 'จัดการล้างฐานข้อมูล',     'tone' => 'text-danger'),
	array('href' => '?name=admin&amp;file=years',                         'icon' => 'calendar-check', 'label' => 'จัดการปีสารบรรณ',         'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=addtabaintkk2&amp;op=tkk2_add', 'icon' => 'hash',           'label' => 'จัดการเลขรับ',            'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=addtabainsent&amp;op=tkk4_add', 'icon' => 'send',           'label' => 'จัดการเลขส่ง',            'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=addtabainkamsang&amp;op=kamsang_add', 'icon' => 'hash',     'label' => 'จัดการเลขคำสั่ง',          'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=addtabainnumbook&amp;op=numbook_add', 'icon' => 'hash',     'label' => 'จัดการเลขลำดับเอกสาร',     'tone' => 'text-primary'),
	array('href' => '?name=admin&amp;file=addtabainnumber&amp;op=numbook_add',  'icon' => 'award',    'label' => 'จัดการเลขเกียรติบัตร',     'tone' => 'text-primary'),
);
?>
<div class="container-lg px-0 my-3" style="max-width:760px;">
	<div class="row row-cols-2 row-cols-sm-3 row-cols-md-4 g-3 text-center">
		<?php foreach ($mo_admin3_tiles as $t) { ?>
		<div class="col">
			<a href="<?=$t['href'];?>" class="mo-tile h-100 text-decoration-none">
				<span class="<?=$t['tone'];?> mb-1"><?=mo_bi($t['icon'], 28);?></span>
				<span class="mo-tile__label"><?=mo_e($t['label']);?></span>
			</a>
		</div>
		<?php } ?>
	</div>
</div>
<table cellpadding=0 cellspacing=0 border=0  width=580>
<tr>
<td align=right><!--เมน2-->
<BR>
<BR>

                
</td>
</tr>
</table><br>
<table cellpadding=0 cellspacing=0 border=0  width=580>
<tr>
<td align=reft><!--เมน2-->
<font size="" color="#ff0099"><u><strong>การใช้งานแบบต่อเนื่อง</strong></u></font>
<font size="" color="#0000ff"><strong>การเริ่มใช้งานครั้งแรก ดำเนินการดังนี้</strong></font>
<br>
1. RESET  จัดการล้างข้อมูล  <br>
2. จัดการตั้งปีสารบรรณ  <br>
<strong><font size="" color="red">หมายเหตุ </font></strong>ปีต่อไปเป็นหน้าที่ของผู้ดูแลระบบตั้งปีสารบรรณอยางเดียว  ห้าม RESET  จัดการล้างฐานเป็นอันขาด</font>
<br>
<font size="" color="#ff00cc"><u><strong>การจัดทำระบบแบบรายปี</strong></u></font>
<br>
<font size="" color="#0000ff"><strong>ขั้นตอนที่ 1 จัดการระบบใน server</strong></font> 
<br>
1. จัดการสร้าง โฟลเดอร์ใหม่ ในห้อง www  แล้ว copy  ไฟล์ระบบจากในโฟลเดอร์เดิมทั้งหมด ยกเว้นโฟลเดอร์ data  <br>
2. copy  โฟลเดอร์ฐานข้อมูล  วางในห้องเดิม แล้วเปลี่ยนชื่อเป็นของปีใหม่ <br>
3. ที่ ห้อง www ในโฟลเดอร์ไฟล์ระบบที่ ได้ทำการคัดลอกมา  ให้ คัดลอกโฟล์เดอร์  data ปีต่อไป วางในห้องเดิม  แล้ว เปลี่ยนชื่อเป็น data <br> 
4. เปิดไฟล์ confic.in ในโฟลเดอร์ modules/inclues โดยเปลี่ยนตรงชื่อฐานข้อมูล จำนวน 2 รายการ  
<br>
<font size="" color="#0000cc"><strong>ขั้นตอนที่ 2 จัดการระบบในหน้าผู้ดูแลระบบ</strong></font><br>
1. คลิกเมนูจัดการเริ่มระบบใหม่<br>
2. RESET จัดการล้างฐานข้อมูล<br>
3. จัดการตั้งปีสารบรรณ (ส่วนการตั้งเลขไม่ต้องดำเนินการ เนื่องจากเลขจะเริ่มจาก 1 ทั้งหมด

<BR>
<BR>

                
</td>
</tr>
</table><br>


</td>
</tr>
</table>

</td>
</tr>
</table>



			<!-- Admin -->
		  </TD>
        </TR>
      </TBODY>
    </TABLE>