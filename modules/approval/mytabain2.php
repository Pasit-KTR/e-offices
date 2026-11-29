<?php 
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);
?>
<script type="text/javascript">
<!-- Begin
/* This script and many more are available free online at
The JavaScript Source!! http://javascript.internet.com
Created by: Jeremy Keith :: http://www.adactio.com/ */

function doPopups() {
  if (!document.getElementsByTagName) return false;
  var links=document.getElementsByTagName("a");
  for (var i=0; i < links.length; i++) {
    if (links[i].className.match("popup")) {
      links[i].onclick=function() {
        // Below - to open a full-sized window, just use: window.open(this.href);
        window.open(this.href, "", "top=40,left=40,width=600,height=800,scrollbars"); // กำหนดรูปแบบหน้าต่าง POPUP ที่นี่
        return false;
      }
    }
  }
}
window.onload=doPopups;
// End -->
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
<html>
<head>

</head>
<body>
<TABLE cellSpacing=0 cellPadding=0 width=100%  height=500 align=center  border=0>
      <TBODY>
 <TR>
          <TD vAlign=top>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
?> 
  <table width=100%  border="0" align="left" cellpadding="0" cellspacing="0">
    <tr class="unnamed1">
<td align=left width="60%" class="unnamed2"><A HREF="?name=approval&file=mytabain">&nbsp;&nbsp;<img alt=ย้อนกลับ src="images/back.png" align="absmiddle" ></A>&nbsp;&nbsp;<font color=red><B>ทะเบียนหนังสือขอไปราชการของ  <?php  echo $arr['user']['category_name'];?></font>&nbsp;&nbsp;&nbsp;&nbsp;ส่งไลน์แจ้งเตือน&nbsp;&nbsp;<a href="https://lineit.line.me/share/ui" class="popup"><img src="images/line.png"width=20></a></B></td>
<td width="20%"><B>ระบุชื่อหนังสือที่ต้องการค้นหา</B></td>
<td width="15%"><input name="search" type="text" id="search" value="<?=htmlspecialchars((string)($_REQUEST['search'] ?? ''), ENT_QUOTES, 'UTF-8');?>"></td>
 <td width="5%"><div align="left">&nbsp;&nbsp;<input type="submit" name="Submit2" value="ค้นหา"></div></td>
    </tr>
  </table>
  </form>
<?php 
//	CheckUser($_SESSION['user_user']);
		$db->connectdb(DB_NAME,DB_USERNAME,DB_PASSWORD);
		$res['user'] = $db->select_query("SELECT * FROM ".TB_user." WHERE username='".$_SESSION['user_user']."' ");
		$arr['user'] = $db->fetch($res['user']);
$strSQL = "SELECT * FROM ".TB_APPROVAL." where rachakan like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' and cat='".$arr['user']['id']."'  or rachakan like '%" . mysql_real_escape_string((string)($search ?? "")) . "%' and person like '%,".$arr['user']['id'].",%' ";
$objQuery = mysql_query($strSQL) or die ("Error Query [".$strSQL."]");
$Num_Rows = mysql_num_rows($objQuery);

$Per_Page = 10;   // Per Page

$Page = $_GET["Page"];
if(!$_GET["Page"])
{
	$Page=1;
}

$Prev_Page = $Page-1;
$Next_Page = $Page+1;

$Page_Start = (($Per_Page*$Page)-$Per_Page);
if($Num_Rows<=$Per_Page)
{
	$Num_Pages =1;
}
else if(($Num_Rows % $Per_Page)==0)
{
	$Num_Pages =($Num_Rows/$Per_Page) ;
}
else
{
	$Num_Pages =($Num_Rows/$Per_Page)+1;
	$Num_Pages = (int)$Num_Pages;
}

$strSQL .=" ORDER BY id desc LIMIT $Page_Start , $Per_Page";
$objQuery  = mysql_query($strSQL);
?>
<BR>
<form action="?name=approval&file=mydel&op=approval_del&action=multidel" name="myform" method="post">
<table width="100%"  border="0" align="center" cellpadding="2" cellspacing="2" bordercolor="#ccdd3d" bordercolordark="#FFFFFF">
	<tr bgcolor="#009900">
    <td width="5%"  align=center ><font color="#FFFFFF"><B>ที่</B></font></td>
   <td  align=center width="40%"><font color="#FFFFFF"><B>เรื่อง</B></font></td> 
   <td width="15%"  align=center ><font color="#FFFFFF"><B>วัน/เดือน/ปี</B></font></td>
   <td width="18%" align=center ><font color="#FFFFFF"><B>ผู้ขออนุญาต</B></font></td>
   <td width="12%" align=center ><font color="#FFFFFF"><B>สถานะ</B></font></td>
   <td width="5%" align=center ><font color="#FFFFFF"><B>จัดเก็บ</B></font></td>
   <td width="5%" align=center ><font color="#FFFFFF"><B>ลบ</B></font></td>
	</tr>
<?php 
$i=1;
while($objResult = mysql_fetch_array($objQuery))
{

  if ($i%2==0) 
{
	?><tr bgcolor="#FFFFC6" class="unnamed1"><?php 
} else {
	?><tr bgcolor="ffffff" class="unnamed1"><?php 
} ?>

		<td align="center" ><?php  echo"$objResult[id]"; ?></td> 
		<td valign="top"><A HREF="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?php  echo"$objResult[id]"; ?>','acepopup','1024','720','center','front');"><?php  echo"$objResult[rachakan]"; ?></A>
		</td>
		<td align="center" valign="top"><?php echo ("".thai_date_short(strtotime($objResult['date']))."" );?> - <?php echo ("".thai_date_short(strtotime($objResult['date1']))."" );?></td> 
		<td align="center"  ><?php  echo"$objResult[name]"; ?></td>
		<td align="center"  ><?php  echo"$objResult[comment]"; ?></td>
		<td align="center" >
		<?php 
					 if($objResult['category']=='o'){ 	  
		?>
		<img src="images/tick.png">
		<?php  } else {echo "รอ";}?>
		</td>
		<td align="center" >
		<?php 
					 if($objResult['cat']==$arr['user']['id']){ 	  
		?>
		<input type="checkbox" name="list[]" value="<?php  echo"$objResult[id]"; ?>">
		<?php }?>
		</td>
  </tr>
<?php 
	$i++;
}
?>
				</table>
<div align="right">
 <input type="hidden" name="ACTION" value="approval_del">
 <input type="submit" value="ลบเอกสาร" onclick="return delConfirm(document.myform)">
 </div>
 </form>	
<tr>
		<td colspan="8">

			<B>หน้า 
			<?php 
			$pages = new Paginator;
			$pages->items_total = $Num_Rows;
			$pages->mid_range = 10;
			$pages->current_page = $Page;
			$pages->default_ipp = $Per_Page;
			$pages->url_next = $_SERVER["PHP_SELF"]."?name=approval&file=mytabain&search=$search&QueryString=value&Page=";

			$pages->paginate();

			echo $pages->display_pages()
			?></B>
		</td>
	</tr>
</table>
<?php 
mysql_close();
?>
</body>
		  </TD>
        </TR>
      </TBODY>
    </TABLE>
</html>