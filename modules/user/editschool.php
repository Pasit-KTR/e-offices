<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<?php
include 'includes/connect.php';
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<script language="JavaScript" type="text/JavaScript">
<!--
function MM_jumpMenu(targ,selObj,restore){ //v3.0
  eval(targ+".location='"+selObj.options[selObj.selectedIndex].value+"'");
  if (restore) selObj.selectedIndex=0;
}
//-->
</script>

<?php 
#[AllowDynamicProperties]
class Paginator{
	var $items_per_page;
	var $items_total;
	var $current_page;
	var $num_pages;
	var $mid_range;
	var $low;
	var $high;
	var $limit;
	var $return;
	var $default_ipp;
	var $querystring;
	var $url_next;

	function __construct()
	{
		$this->current_page = 1;
		$this->mid_range = 7;
		$this->items_per_page = $this->default_ipp;
		$this->url_next = $this->url_next;
	}
	function paginate()
	{

		if(!is_numeric($this->items_per_page) OR $this->items_per_page <= 0) $this->items_per_page = $this->default_ipp;
		$this->num_pages = ceil($this->items_total/$this->items_per_page);

		if($this->current_page < 1 Or !is_numeric($this->current_page)) $this->current_page = 1;
		if($this->current_page > $this->num_pages) $this->current_page = $this->num_pages;
		$prev_page = $this->current_page-1;
		$next_page = $this->current_page+1;


		if($this->num_pages > 10)
		{
			$this->return = ($this->current_page != 1 And $this->items_total >= 10) ? "<a class=\"paginate\" href=\"".$this->url_next.$this->$prev_page."\">&laquo; ย้อนกลับ</a> ":"<span class=\"inactive\" href=\"#\">&laquo; ย้อนกลับ</span> ";

			$this->start_range = $this->current_page - floor($this->mid_range/2);
			$this->end_range = $this->current_page + floor($this->mid_range/2);

			if($this->start_range <= 0)
			{
				$this->end_range += abs($this->start_range)+1;
				$this->start_range = 1;
			}
			if($this->end_range > $this->num_pages)
			{
				$this->start_range -= $this->end_range-$this->num_pages;
				$this->end_range = $this->num_pages;
			}
			$this->range = range($this->start_range,$this->end_range);

			for($i=1;$i<=$this->num_pages;$i++)
			{
				if($this->range[0] > 2 And $i == $this->range[0]) $this->return .= " ... ";
				if($i==1 Or $i==$this->num_pages Or in_array($i,$this->range))
				{
					$this->return .= ($i == $this->current_page And $_GET['Page'] != 'All') ? "<a title=\"Go to page $i of $this->num_pages\" class=\"current\" href=\"#\">$i</a> ":"<a class=\"paginate\" title=\"Go to page $i of $this->num_pages\" href=\"".$this->url_next.$i."\">$i</a> ";
				}
				if($this->range[$this->mid_range-1] < $this->num_pages-1 And $i == $this->range[$this->mid_range-1]) $this->return .= " ... ";
			}
			$this->return .= (($this->current_page != $this->num_pages And $this->items_total >= 10) And ($_GET['Page'] != 'All')) ? "<a class=\"paginate\" href=\"".$this->url_next.$next_page."\">ถัดไป &raquo;</a>\n":"<span class=\"inactive\" href=\"#\">&raquo; ถัดไป</span>\n";
		}
		else
		{
			for($i=1;$i<=$this->num_pages;$i++)
			{
				$this->return .= ($i == $this->current_page) ? "<a class=\"current\" href=\"#\">$i</a> ":"<a class=\"paginate\" href=\"".$this->url_next.$i."\">$i</a> ";
			}
		}
		$this->low = ($this->current_page-1) * $this->items_per_page;
		$this->high = ($_GET['ipp'] == 'All') ? $this->items_total:($this->current_page * $this->items_per_page)-1;
		$this->limit = ($_GET['ipp'] == 'All') ? "":" LIMIT $this->low,$this->items_per_page";
	}

	function display_pages()
	{
		return $this->return;
	}
}
?>
<div class="container-md my-3" style="max-width: 960px;">
	<div class="card border-0 shadow-sm">
<?php 

if($_GET['sangkad']){
	$SQLwhere = " sangkad='".$_GET['sangkad']."' ";
	$SQLwhere4 = " WHERE sangkad='".$_GET['sangkad']."' ";
}

		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." $SQLwhere4  ORDER BY id DESC LIMIT 1 ");
		while ($arr['user'] = $db->fetch($res['user'])){

		$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."'  ");
		$arr['usersch'] = $db->fetch($res['usersch']);
?>
		<div class="card-header bg-primary text-white py-3 px-4 d-flex flex-wrap align-items-center justify-content-between gap-2">
			<h5 class="mb-0 fw-bold">🏫 ทะเบียนบุคลากรของโรงเรียน<?=$arr['usersch']['name'];?></h5>
			<div class="d-flex flex-wrap gap-2">
				<a href="?name=user&amp;file=usersch_school&amp;op=user_add&id=<?=$arr['usersch']['id'];?>" class="btn btn-sm btn-light fw-semibold">➕ เพิ่มผู้ใช้ใหม่</a>
				<a href="?name=user&file=adeet&sangkad=<?=$arr['usersch']['id'];?>" class="btn btn-sm btn-outline-light fw-semibold">📋 จัดการบุคลากรในอดีต</a>
			</div>
		</div>
<?php 
}
 ?>
		<div class="card-body p-0">
			<div class="table-responsive">
				<table class="table table-hover table-striped align-middle mb-0">
					<thead class="table-light">
						<tr>
							<th class="text-center">ที่</th>
							<th>ชื่อ - นามสกุล</th>
							<th class="text-center">ตำแหน่ง</th>
							<th class="text-center">ลายเซ็น</th>
							<th class="text-center">แก้ไขข้อมูล</th>
							<th class="text-center">จัดการ</th>
							<th class="text-center">ปิดการใช้</th>
						</tr>
					</thead>
					<tbody>
<?php 

//แสดงบทความ
if($_GET['sangkad']){
	$SQLwhere = " sangkad='".$_GET['sangkad']."' ";
	$SQLwhere2 = " WHERE sangkad='".$_GET['sangkad']."' ";
}
	$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
$limit = 10 ;
$SUMPAGE = $db->num_rows(TB_user,"id","$SQLwhere");
$page=$_GET['page'];
if (empty($page)){
	$page=1;
}
$rt = $SUMPAGE%$limit ;
$totalpage = ($rt!=0) ? floor($SUMPAGE/$limit)+1 : floor($SUMPAGE/$limit); 
$goto = ($page-1)*$limit ;
$res['user'] = $db->select_query("SELECT * FROM ".TB_user." $SQLwhere2 AND status between  4 and 5 ORDER BY  status ASC LIMIT $goto, $limit   ");
$count=0;
$i=1;
while($arr['user'] = $db->fetch($res['user']))
	{
$res['usersch'] = $db->select_query("SELECT * FROM ".TB_usersch." WHERE id='".$arr['user']['sangkad']."' ");
$arr['usersch'] = $db->fetch($res['usersch']);
?>
						<tr>
							<td class="text-center"><?php echo $i; ?></td>
							<td class="fw-semibold"><?php echo $arr['user']['category_name'];?></td>
							<td class="text-center"><?php echo $arr['user']['posit'];?><?php echo $arr['user']['school'];?></td>
							<td class="text-center"><img src="laysen/<?php  echo $arr['user']['id'];?>.jpg" alt="Not Found!" class="img-fluid border rounded bg-white p-1" style="max-height:56px;"></td>
							<td class="text-center">
								<a href="?name=user&amp;file=usersch_school&amp;op=minepass_edit&amp;id=<?php  echo $arr['user']['id'];?>" class="btn btn-sm btn-outline-primary">✏️ แก้ไข</a>
							</td>
							<td class="text-center">
								<a href="javascript:NewWindow('popup2.php?name=usersch&file=signature2&showedit=<?php  echo $arr['user']['id'];?>','acepopup','500','400','center','front');" class="btn btn-sm btn-outline-danger">✍️ แก้ไขลายเซ็น</a>
							</td>
							<td class="text-center">
<?php 
		  if(($arr['user']['status']==4)OR($arr['user']['status']==5)){ 	  
?>
								<form method="post" action="?name=user&file=usersch_schoolout&op=minepass_edit&action=edit&id=<?php  echo $arr['user']['id'];?>" enctype="multipart/form-data" class="d-inline">
									<input type="hidden" name="WORKING" value="0">
									<input type="hidden" name="LEVEL" value="<?=$arr['user']['level'];?>">
									<input type="hidden" name="STATUS" value="2">
									<input type="hidden" name="PASSWORD" value="111111" id="PASSWORD" />
									<button type="submit" name="submit" value="ปิด" class="btn btn-sm btn-warning">ปิด</button>
								</form>
<?php  } ?>
							</td>
						</tr>
<?php 
$count++;
$i++;
if (($count%1) == 0) { echo ""; $count=0; }
}
$db->closedb ();
//จบการแสดงข่าวสาร
?>
					</tbody>
				</table>
			</div>
		</div>
		<div class="card-footer bg-white py-3 px-4">
<?php 
			$pages = new Paginator;
			$pages->items_total = $Num_Rows;
			$pages->mid_range = 10;
			$pages->current_page = $Page;
			$pages->default_ipp = $Per_Page;
				SplitPage($page,$totalpage,"?name=user&op=approvalkru_read&file=editschool&sangkad=".$_GET['sangkad']."");
				echo $ShowSumPages ;
				echo "<br>";
				echo $ShowPages ;
?>
		</div>
	</div>
</div>