<?php
use App\Core\Security;
$today = date('Y-m-d');
$curSecret = (string)($_POST['SECRET_LEVEL'] ?? 'ไม่ลับ');
$secretOptions = [
	'ไม่ลับ'    => ['icon' => '🔓', 'label' => 'ไม่ลับ'],
	'ลับ'       => ['icon' => '🔒', 'label' => 'ลับ'],
	'ลับมาก'    => ['icon' => '🔐', 'label' => 'ลับมาก'],
	'ลับที่สุด' => ['icon' => '🚨', 'label' => 'ลับที่สุด'],
];
$isCurSecret = ($curSecret !== 'ไม่ลับ');
?>
<style>
.mo-ks-card {
	border: 1px solid #e2e8f0;
	border-radius: 14px;
	box-shadow: 0 4px 18px rgba(15, 23, 42, 0.06);
	overflow: hidden;
	background: #fff;
}
.mo-ks-header {
	background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%);
	border-bottom: 1px solid #e2e8f0;
	padding: 16px 20px;
}
.mo-ks-pill {
	display: flex;
	align-items: center;
	gap: 8px;
	padding: 10px 12px;
	border: 1.5px solid #e2e8f0;
	border-radius: 10px;
	background: #fff;
	cursor: pointer;
	transition: all .15s ease;
	font-weight: 600;
	font-size: 0.92rem;
	user-select: none;
	margin: 0;
	min-height: 44px;
}
.mo-ks-pill:hover { border-color: #93c5fd; background: #f8fafc; }
.mo-ks-pill.is-active {
	border-color: var(--mo-primary, #0b5cad);
	background: var(--mo-primary-soft, #eff6ff);
	color: var(--mo-primary-dark, #073f78);
	box-shadow: 0 0 0 2px rgba(11, 92, 173, 0.14);
}
.mo-ks-pill.is-secret-active {
	border-color: #dc2626;
	background: #fef2f2;
	color: #991b1b;
	box-shadow: 0 0 0 2px rgba(220, 38, 38, 0.16);
}
</style>

<div class="container py-3 px-2 px-md-3" style="max-width:860px;">
	<?php if ($error !== ''): ?>
		<div class="alert alert-danger py-2 px-3 small fw-semibold mb-3"><?= Security::e($error) ?></div>
	<?php endif; ?>

	<form method="post" action="?name=kamsang&amp;file=addtabain&amp;op=kamsang_add&amp;action=add" id="mo-ks-form">
		<?= Security::csrfField() ?>

		<div class="mo-ks-card">
			<div class="mo-ks-header d-flex flex-wrap align-items-center justify-content-between gap-2">
				<div>
					<h5 class="mb-0 fw-bold text-dark">📜 ออกเลขคำสั่ง</h5>
					<div class="text-muted small">รองรับทั้งคำสั่งปกติและคำสั่งลับ — ปีสารบรรณ พ.ศ. <?= Security::e($year) ?></div>
				</div>
				<a href="index.php" class="btn btn-outline-secondary btn-sm">&larr; หน้าหลัก</a>
			</div>

			<div class="p-3 p-md-4">
				<!-- 🔒 ชั้นความลับ -->
				<div class="mb-3">
					<label class="form-label fw-semibold small text-secondary mb-2">🔒 ชั้นความลับ</label>
					<div class="row g-2">
						<?php $sIdx = 0; foreach ($secretOptions as $sVal => $scfg):
							$sIdx++;
							$sChecked = ($curSecret === $sVal);
							$pillCls = $sChecked ? ($sVal === 'ไม่ลับ' ? 'is-active' : 'is-secret-active') : '';
						?>
						<div class="col-6 col-sm-3">
							<label class="mo-ks-pill <?= $pillCls ?>" for="ks_sec_<?= $sIdx ?>">
								<input type="radio" class="form-check-input m-0 mo-ks-sec-radio" name="SECRET_LEVEL" id="ks_sec_<?= $sIdx ?>" value="<?= Security::e($sVal) ?>"<?= $sChecked ? ' checked' : '' ?> onchange="moKsSecHighlight()">
								<span><?= $scfg['icon'] ?></span>
								<span><?= Security::e($scfg['label']) ?></span>
							</label>
						</div>
						<?php endforeach; ?>
					</div>
					<div id="mo-ks-secret-notice" class="alert alert-danger py-2 px-3 small mt-2 mb-0" style="<?= $isCurSecret ? '' : 'display:none;' ?>">
						🔒 <strong>โหมดคำสั่งลับ :</strong> คำสั่งลับจะถูกแยกออกเลขคำสั่งไปเก็บที่ <strong>ทะเบียนคำสั่งลับ</strong> โดยอัตโนมัติ และเอกสารจะต้องส่งถึงเจ้าของเรื่องเองเท่านั้น
					</div>
				</div>

				<div class="row g-3">
					<div class="col-12">
						<label for="mo-ks-topic" class="form-label fw-semibold small text-secondary mb-1">เรื่องคำสั่ง <span class="text-danger">*</span></label>
						<input type="text" id="mo-ks-topic" name="TOPIC" class="form-control" placeholder="ระบุชื่อเรื่องคำสั่ง..." value="<?= Security::e($_POST['TOPIC'] ?? '') ?>" required>
					</div>

					<div class="col-12 col-sm-6">
						<label for="mo-ks-date" class="form-label fw-semibold small text-secondary mb-1">ทั้งนี้ตั้งแต่วันที่ <span class="text-danger">*</span></label>
						<input type="date" id="mo-ks-date" name="DATE" class="form-control" value="<?= Security::e($_POST['DATE'] ?? $today) ?>" required>
					</div>

					<div class="col-12 col-sm-6">
						<label for="mo-ks-date1" class="form-label fw-semibold small text-secondary mb-1">สั่ง ณ วันที่ <span class="text-danger">*</span></label>
						<input type="date" id="mo-ks-date1" name="DATE1" class="form-control" value="<?= Security::e($_POST['DATE1'] ?? $today) ?>" required>
					</div>
				</div>

				<div class="row g-2 mt-4 pt-3 border-top">
					<div class="col-6 col-md-auto ms-md-auto">
						<a href="index.php" class="btn btn-outline-secondary w-100 px-4 py-2 fw-semibold" style="min-height:44px;">&larr; ยกเลิก</a>
					</div>
					<div class="col-6 col-md-auto">
						<button type="submit" id="mo-ks-submit-btn" class="btn <?= $isCurSecret ? 'btn-danger' : 'btn-primary' ?> w-100 px-5 py-2 fw-semibold" style="min-height:44px;">
							<?= $isCurSecret ? '🔒 บันทึกออกเลขคำสั่งลับ' : '💾 บันทึกออกเลขคำสั่ง' ?>
						</button>
					</div>
				</div>
			</div>
		</div>
	</form>
</div>
<script>
function moKsSecHighlight() {
	var radios = document.querySelectorAll('.mo-ks-sec-radio');
	var isSecret = false;
	radios.forEach(function(r) {
		var pill = r.closest('.mo-ks-pill');
		var sec = r.value !== 'ไม่ลับ';
		if (r.checked && sec) isSecret = true;
		if (!pill) return;
		pill.classList.remove('is-active', 'is-secret-active');
		if (r.checked) {
			pill.classList.add(sec ? 'is-secret-active' : 'is-active');
		}
	});
	var notice = document.getElementById('mo-ks-secret-notice');
	var btn = document.getElementById('mo-ks-submit-btn');
	if (notice) notice.style.display = isSecret ? '' : 'none';
	if (btn) {
		btn.classList.toggle('btn-danger', isSecret);
		btn.classList.toggle('btn-primary', !isSecret);
		btn.textContent = isSecret ? '🔒 บันทึกออกเลขคำสั่งลับ' : '💾 บันทึกออกเลขคำสั่ง';
	}
}
</script>
