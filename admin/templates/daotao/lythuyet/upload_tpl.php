<?php if(!defined('SOURCES')) die("Error");
	$monKw = array(
		'cau_tao' => array('cautao'),
		'ky_thuat' => array('kythuat'),
		'phan_1' => array('phan1', 'phapluat1', 'phapluatp1'),
		'phan_2' => array('phan2', 'phapluat2', 'phapluatp2'),
		'phan_3' => array('phan3', 'phapluat3', 'phapluatp3'),
		'dao_duc' => array('daoduc'),
		'mophong' => array('mophong'),
	);
	$monMeta = array();
	foreach($ds_mon as $mk => $lbl) $monMeta[] = array('v' => $mk, 'l' => $lbl, 'kw' => isset($monKw[$mk]) ? $monKw[$mk] : array());
	$monJson = htmlspecialchars(json_encode($monMeta, JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8');
?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item"><a href="index.php?com=daotao&act=lythuyet">Lý thuyết</a></li>
			<li class="breadcrumb-item active">Import môn</li>
		</ol>
	</div>
</section>
<section class="content">
	<form method="post" action="index.php?com=daotao&act=uploadLythuyetExcel" enctype="multipart/form-data">
		<div class="card card-primary card-outline text-sm">
			<div class="card-header"><h3 class="card-title"><strong>Import kết quả lý thuyết (tự nhận môn theo tên file)</strong></h3></div>
			<div class="card-body">
				<?php $ikStep = 1; $ikHasPreview = false; include TEMPLATE.LAYOUT.'import_steps.php'; $ikKey = 'daotao.lythuyet'; include TEMPLATE.LAYOUT.'import_guide.php'; ?>
				<div class="alert alert-warning"><i class="fas fa-info-circle mr-1"></i>Mẫu file LMS: cột <strong>Mã đăng nhập</strong>, 3 cột vàng <strong>Xem giáo trình + Ôn luyện + Kiểm tra</strong> và <strong>Điểm kiểm tra</strong>. Tiến độ = tổng 3 cột / mẫu số: Cấu tạo <?php $ltH = dt_lythuyet_denom_hang(); echo 'B11 '.$ltH['B11']['cau_tao'].', B1/C1 '.$ltH['B1']['cau_tao']; ?>; Đạo đức <?php echo 'B11 '.$ltH['B11']['dao_duc'].', B1/C1 '.$ltH['B1']['dao_duc']; ?>; Kỹ thuật lái <?=dt_lythuyet_denom('ky_thuat')?>; Pháp luật P1 <?=dt_lythuyet_denom('phan_1')?>, P2 <?=dt_lythuyet_denom('phan_2')?>, P3 <?=dt_lythuyet_denom('phan_3')?>. Đạt khi tiến độ ≥ 70% <strong>và</strong> điểm kiểm tra ≥ 5 (dưới 5: <em>Chưa đạt kiểm tra</em>). Mô phỏng: giờ / <?=dt_lythuyet_denom('mophong')?> ≥ 70%. Môn tự nhận theo tên file hoặc chọn lại cho từng file.</div>
				<div class="row">
					<div class="col-md-6 form-group">
						<label>Khóa <span class="text-muted">(tùy chọn)</span></label>
						<select name="id_khoa" class="form-control form-control-sm">
							<option value="">— Tất cả khóa (tự nhận theo học viên) —</option>
							<?php foreach($ds_khoa as $k): ?><option value="<?=$k['id']?>" <?=$id_khoa_sel==$k['id']?'selected':''?>><?=htmlspecialchars(course_option_label($k))?></option><?php endforeach; ?>
						</select>
					</div>
				</div>
				<div class="form-group">
					<label>File Excel (.xlsx, .xls) — có thể chọn/thả nhiều file (mỗi file một môn)</label>
					<div class="dt-dropzone" data-back="index.php?com=daotao&act=lythuyet" data-mon="<?=$monJson?>">
						<label class="dt-dz-area">
							<input type="file" class="dt-dz-input" name="file-excel" accept=".xlsx,.xls" multiple>
							<span class="dt-dz-hint"><i class="fas fa-cloud-upload-alt"></i>Kéo &amp; thả hoặc <b>bấm để chọn</b> file .xlsx/.xls (nhiều file cùng lúc)</span>
						</label>
						<ul class="dt-dz-list"></ul>
					</div>
				</div>
			</div>
			<div class="card-footer">
				<button type="submit" class="btn btn-sm bg-gradient-success"><i class="fas fa-upload mr-1"></i>Import</button>
				<a href="index.php?com=daotao&act=lythuyet" class="btn btn-sm bg-gradient-secondary text-white">Quay lại</a>
			</div>
		</div>
	</form>
</section>
