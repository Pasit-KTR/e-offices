<?php
CheckUser($_SESSION['user_user'], $_SESSION['user_pwd']);

// Initialize variables to prevent E_NOTICE warnings
$ProcessOutput = "";
$op = isset($_GET['op']) ? $_GET['op'] : "";
?>
<link href="style_web.css" rel="stylesheet" type="text/css">
<TABLE align=center cellSpacing=0 cellPadding=0 width=100% height="500" border=0>
	<TBODY>
		<TR>
			<TD valign="top">
				<?php
				if ($op == "approval_read") {
					//////////////////////////////////////////// กรณีแก้ไข Form
					if (CheckLevelUser($_SESSION['user_user'], $op)) {
				?>
						<TABLE width="100%" align=center cellSpacing=0 cellPadding=0 border=0>
							<table width="100%" cellspacing="2" cellpadding="1">
								<tr bgcolor="#336633" height=25>
									<td width="30%" align=center>
										<font color="#FFFFFF"><B>เรื่อง</B></font>
									</td>
									<td width="25%" align=center>
										<font color="#FFFFFF"><B>เจ้าของเรื่อง</B></font>
									</td>
									<td width="20%" align=center>
										<font color="#FFFFFF"><B>ผู้ผ่านแฟ้ม</B></font>
									</td>
									<td width="15%" align=center>
										<font color="#FFFFFF"><B>สถานะ</B></font>
									</td>
									<td width="10%" align=center>
										<font color="#FFFFFF"><B>การปฏิบัติ</B></font>
									</td>
								</tr>
								<?php
								//แสดงการขออนุญาตไปราชการ 
								$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);

								// Sanitize session username just in case
								$safe_user = mysql_real_escape_string($_SESSION['user_user']);
								$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $safe_user . "' ");
								$arr['user'] = $db->fetch($res['user']);

								$SQLwhere = "";
								$SQLwhere2 = "";
								if (!empty($_GET['category'])) {
									// Security Fix: Sanitize GET input to prevent SQL Injection
									$safe_category = mysql_real_escape_string($_GET['category']);
									$is_rad_officer = ((string)($arr['user']['rad'] ?? '') === '11') && ((string)$_GET['category'] === (string)($arr['user']['id'] ?? ''));
									if ($is_rad_officer) {
										$SQLwhere = " (category='" . $safe_category . "' OR category='RAD_POOL') ";
										$SQLwhere2 = " WHERE (category='" . $safe_category . "' OR category='RAD_POOL') ";
									} else {
										$SQLwhere = " category='" . $safe_category . "' ";
										$SQLwhere2 = " WHERE category='" . $safe_category . "' ";
									}
								}

								$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
								$limit = 10;
								$SUMPAGE1 = $db->num_rows(TB_APPROVAL, "id", $SQLwhere);

								$page1 = isset($_GET['page1']) ? (int)$_GET['page1'] : 0;
								if (empty($page1)) {
									$page1 = isset($_GET['page']) ? (int)$_GET['page'] : 1;
								}
								if (empty($page1)) {
									$page1 = 1;
								}

								$totalpage1 = ceil($SUMPAGE1 / $limit);
								if ($totalpage1 < 1) {
									$totalpage1 = 1;
								}

								$goto = ($page1 - 1) * $limit;

								$res['approval'] = $db->select_query("SELECT * FROM " . TB_APPROVAL . " $SQLwhere2 ORDER BY id DESC LIMIT $goto, $limit ");
								$count = 0;
								while ($arr['approval'] = $db->fetch($res['approval'])) {
								?>
									<tr bgcolor="#FFFFFF">
										<td align="left" valign="top">&nbsp;&nbsp;<IMG SRC="images/crut.png" width="20">&nbsp;&nbsp;<A HREF="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?php echo $arr['approval']['id']; ?>','acepopup','1024','720','center','front');"><?php echo $arr['approval']['topic']; ?></A>
										</td>
										<td>
											<CENTER><?php $__app_req = mo_approval_requester_info($arr['approval'], null); echo $__app_req['name']; ?><br><?php echo ThaiTimeConvert($arr['approval']['post_date'], '', '2'); ?></CENTER>
										</td>
										<td align="center">
											<?php echo $arr['approval']['namecom']; ?><br>
											<?php
											if ($arr['approval']['update_date']) {
											?>
												<?php echo ThaiTimeConvert($arr['approval']['update_date'], '', '2'); ?>
											<?php } else {
												echo "";
											} ?>
										</td>
										<td align="center">
											<?php echo $arr['approval']['comment']; ?>
											<?php
											// Bug Fix: Corrected typo in ['comment]'] to ['comment']
											if (($arr['approval']['comment'] == "") and ($arr['user']['rad'] == 10)) {
											?>
												เจ้าหน้าที่
											<?php } else {
												echo "";
											} ?>
											<?php
											if (($arr['approval']['comment'] == "") and ($arr['user']['odgroup'] == 4)) {
											?>
												ผู้อำนวยการกลุ่ม
											<?php } else {
												echo "";
											} ?>
											<?php
											if (($arr['approval']['comment'] == "") and ($arr['user']['work'] == 3)) {
											?>
												รองผู้อำนวยการ
											<?php } else {
												echo "";
											} ?>
											<?php
											if (($arr['approval']['comment'] == "") and ($arr['user']['work'] == 2)) {
											?>
												ผ.อ.เขต
											<?php } else {
												echo "";
											} ?>
											<?php
											if (($arr['approval']['comment'] == "") and ($arr['user']['odpr'] == 'D2')) {
											?>
												รักษาการ
											<?php } else {
												echo "";
											} ?>
											<BR>

											<?php
											if ($arr['approval']['status'] == '1') {
											?>
												<?php
												if ($arr['approval']['edit'] == 15) {
												?>
													<A HREF="?name=approval&file=editarea&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>"><strong>
															<font color="#FF0000">แก้ไข</font>
														</strong></A>
												<?php } else {
													echo "";
												} ?>
											<?php } else {
												echo "";
											} ?>

										</td>
										<td align="center">
											<?php
											if ($arr['approval']['comment'] == 'รอเสนอ') {
											?>
												<A HREF="?name=approval&file=sentkru&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
													<font color="#FF0000">เสนอแฟ้ม</font>
												</A>
											<?php } else {
												echo "";
											} ?>

											<?php
											if ($arr['approval']['comment'] == 'รอเสนอแฟ้ม') {
											?>
												<A HREF="?name=approval&file=sent&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
													<font color="#FF0000">เสนอแฟ้ม</font>
												</A>
											<?php } else {
												echo "";
											} ?>
											<?php
											if (($arr['approval']['comment'] == 'เจ้าหน้าที่') or ($arr['approval']['comment'] == "") and ($arr['user']['rad'] == 10)) {
											?>
												<A HREF="?name=approval&file=readtwo&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
													<font color="#FF0000">ดำเนินการต่อ</font>
												</A>
											<?php } else {
												echo "";
											} ?>
											<?php
											if (($arr['approval']['comment'] == 'ผู้อำนวยการกลุ่ม') or ($arr['approval']['comment'] == "") and ($arr['user']['odgroup'] == 4)) {
											?>
												<A HREF="?name=approval&file=readtwo&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
													<font color="#FF0000">ดำเนินการต่อ</font>
												</A>
											<?php } else {
												echo "";
											} ?>

											<?php
											if (($arr['approval']['comment'] == 'รองผู้อำนวยการ') or ($arr['approval']['comment'] == "") and ($arr['user']['work'] == 3)) {
											?>
												<A HREF="?name=approval&file=readtwo&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
													<font color="#FF0000">ดำเนินการต่อ</font>
												</A>
											<?php } else {
												echo "";
											} ?>
											<?php
											if (($arr['approval']['comment'] == 'ผู้อำนวยการ') or ($arr['approval']['comment'] == "") and ($arr['user']['work'] == 2)) {
											?>
												<A HREF="?name=approval&file=readtwo&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
													<font color="#FF0000">ดำเนินการต่อ</font>
												</A>
											<?php } else {
												echo "";
											} ?>

											<?php
											if (($arr['approval']['comment'] == 'รักษาการ') or ($arr['approval']['comment'] == "") and ($arr['user']['odpr'] == 'D2')) {
											?>
												<A HREF="?name=approval&file=readtwo&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
													<font color="#FF0000">ดำเนินการต่อ</font>
												</A>
											<?php } else {
												echo "";
											} ?>
											<?php
											if ($arr['approval']['comment'] == 'อนุมัติ') {
											?>
												<FORM NAME="myform" METHOD=POST ACTION="?name=approval&file=tabain2&op=approval_edit&action=edit&id=<?php echo $arr['approval']['id']; ?>" enctype="multipart/form-data">
													<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="o" readonly style="color: #FF0000">
													<INPUT TYPE="submit" value=" จัดเก็บ" style="background-color:#99cc99">
												</FORM>
											<?php } else {
												echo "";
											} ?>
											<?php
											if ($arr['approval']['comment'] == 'ไม่อนุมัติ') {
											?>
												<FORM NAME="myform" METHOD=POST ACTION="?name=approval&file=tabain2&op=approval_edit&action=edit&id=<?php echo $arr['approval']['id']; ?>" enctype="multipart/form-data">
													<INPUT TYPE="hidden" NAME="CATEGORY" VALUE="o" readonly style="color: #FF0000">
													<INPUT TYPE="submit" value=" จัดเก็บ" style="background-color:#99cc99">
												</FORM>
											<?php } else {
												echo "";
											} ?>
											<?php
											if ($arr['approval']['status'] == '4') {
											?>
												<?php
												if ($arr['approval']['comment'] == 'แก้ไข') {
												?>
													<A HREF="javascript:NewWindow('popup2.php?name=approval&file=readapproval&id=<?php echo $arr['approval']['id']; ?>','acepopup','1024','720','center','front');">ดูรายละเอียด</A>
													<BR>
													<A HREF="?name=approval&file=mytabain&op=approval_read">
														<font color="#FF0000">ลบเอกสาร</font>
													</A>
												<?php } else {
													echo "";
												} ?>
											<?php } else {
												echo "";
											} ?>
											<?php
											if ($arr['approval']['status'] == '1') {
											?>
												<?php
												if ($arr['approval']['comment'] == 'แก้ไข') {
												?>
													<A HREF="?name=approval&file=editarea&op=approval_edit&id=<?php echo $arr['approval']['id']; ?>">
														<font color="#FF0000">ดำเนินการต่อ</font>
													</A>
												<?php } else {
													echo "";
												} ?>
											<?php } else {
												echo "";
											} ?>
										</td>
									</TR>
								<?php
									$count++;
									if (($count % 1) == 0) {
										echo "";
										$count = 0;
									}
								}
								$db->closedb();
								//จบการแสดงข่าวสาร
								?>
							</table>
						</TABLE>

						<table border="0" cellpadding="0" cellspacing="1" width="100%" align=center>
							<tr>
								<td>
								</td>
								<td align=right>
									<?php
									$current_file = isset($_GET['file']) ? $_GET['file'] : "";
									$current_category = isset($_GET['category']) ? $_GET['category'] : "";

									SplitPage1($page1, $totalpage1, "?name=approval&file=" . $current_file . "&op=approval_read&category=" . $current_category);
									echo $ShowSumPages1;
									echo $ShowPages1;

									$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
									$res['user'] = $db->select_query("SELECT * FROM " . TB_user . " WHERE username='" . $safe_user . "' ");
									$arr['user'] = $db->fetch($res['user']);
									?>
								</td>
							</tr>
						</table>
				<?php
					} else {
						//กรณีไม่ผ่าน
						$ProcessOutput = $PermissionFalse;
					}
					echo $ProcessOutput;
				} else if ($op == "tkk1_del" && isset($_GET['action']) && $_GET['action'] == "multidel") {
					//////////////////////////////////////////// กรณีลบ Multi
					if (CheckLevelUser($_SESSION['user_user'], $op)) {
						if (isset($_POST['list']) && is_array($_POST['list'])) {
							// Bug Fix: Swapped deprecated `each()` for `foreach`
							foreach ($_POST['list'] as $key => $value) {
								$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
								// Security Fix: Cast ID to integer to prevent SQL Injection
								$safe_id = (int)$value;
								$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK1 . " WHERE id='" . $safe_id . "' ");
								$arr['tkk1'] = $db->fetch($res['tkk1']);
								$db->del(TB_TKK1, " id='" . $safe_id . "' ");

								@unlink("tkk1data/" . $arr['tkk1']['post_date'] . ".txt");
								@unlink("tkk1/" . $arr['tkk1']['full_text']);
								$db->closedb();
							}
						}
						$ProcessOutput .= "<BR><BR>";
						$ProcessOutput .= "<CENTER><A HREF=\"?name=user&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
						$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
						$ProcessOutput .= "<A HREF=\"?name=tkk1&file=indexsent\"><B>กลับหน้าบันทึกของฉัน</B></A>";
						$ProcessOutput .= "</CENTER>";
						$ProcessOutput .= "<BR><BR>";
					} else {
						//กรณีไม่ผ่าน
						$ProcessOutput = $PermissionFalse;
					}
					echo $ProcessOutput;
				} else if ($op == "tkk1_del") {
					//////////////////////////////////////////// กรณีลบ Form
					if (CheckLevelUser($_SESSION['user_user'], $op)) {
						$db->connectdb(DB_NAME, DB_USERNAME, DB_PASSWORD);
						// Security Fix: Cast ID to integer to prevent SQL Injection
						$safe_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;
						$res['tkk1'] = $db->select_query("SELECT * FROM " . TB_TKK1 . " WHERE id='" . $safe_id . "' ");
						$arr['tkk1'] = $db->fetch($res['tkk1']);
						$db->del(TB_TKK1, " id='" . $safe_id . "' ");

						@unlink("tkk1data/" . $arr['tkk1']['post_date'] . ".txt");
						@unlink("tkk1/" . $arr['tkk1']['full_text']);
						$db->closedb();
						$ProcessOutput .= "<BR><BR>";
						$ProcessOutput .= "<CENTER><A HREF=\"?name=admin&file=main\"><IMG SRC=\"images/icon/login-welcome.gif\" BORDER=\"0\"></A><BR><BR>";
						$ProcessOutput .= "<FONT COLOR=\"#336600\"><B>ได้ทำการลบเรียบร้อยแล้ว</B></FONT><BR><BR>";
						$ProcessOutput .= "<A HREF=\"?name=tkk1&file=indexsent\"><B>กลับหน้าบันทึกของฉัน</B></A>";
						$ProcessOutput .= "</CENTER>";
						$ProcessOutput .= "<BR><BR>";
					} else {
						//กรณีไม่ผ่าน
						$ProcessOutput = $PermissionFalse;
					}
					echo $ProcessOutput;
				}
				?>
			</TD>
		</TR>
	</TBODY>
</TABLE>