<?php if(!defined('SOURCES')) die("Error");
global $d;
$ds_ky = $d->rawQuery("select id, ten, ngay_kt from #_dt_ky_thi order by ngay_kt desc, id desc");
?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item"><a href="index.php?com=daotao&act=ketquadaotao">Thông tin kết quả đào tạo</a></li>
			<li class="breadcrumb-item active">Import Excel</li>
		</ol>
	</div>
</section>
<section class="content">
	<form method="post" action="index.php?com=daotao&act=ketquaImportExcel" enctype="multipart/form-data">
		<div class="card card-primary card-outline text-sm">
			<div class="card-header"><h3 class="card-title"><strong>Import kết quả kiểm tra từ file Excel</strong></h3></div>
			<div class="card-body">
				<div class="alert alert-info">
					<i class="fas fa-info-circle mr-1"></i>Dùng file mẫu: <em>STT, Họ và tên, Năm sinh, CCCD, Hạng, Khóa, Giáo viên, Điểm LT, LT, Điểm MP, MP, Kết luận CSĐT, Ngày kiểm tra</em>.
					Học viên ghép theo <strong>CCCD</strong>: nếu đã có trong hệ thống (khóa cũ) thì tự lấy <strong>mã khóa, hạng, giáo viên</strong>. Ngày kiểm tra lấy từ cột "Ngày kiểm tra", hoặc dòng "ĐỦ ĐIỀU KIỆN KIỂM TRA NGÀY …" ở đầu file; chưa có kỳ ngày đó thì tự tạo.
				</div>
				<div class="form-row">
					<div class="form-group col-md-6">
						<label>Ghi vào ngày kiểm tra có sẵn <small class="text-muted">(tùy chọn)</small></label>
						<select name="id_ky" class="form-control form-control-sm">
							<option value="0">— Tự xác định theo file —</option>
							<?php foreach($ds_ky as $kt): ?><option value="<?=(int)$kt['id']?>"><?=htmlspecialchars(($kt['ngay_kt'] ? date('d/m/Y', strtotime($kt['ngay_kt'])) : '—').' · '.($kt['ten'] ?: '(Không tên)'))?></option><?php endforeach; ?>
						</select>
					</div>
					<div class="form-group col-md-6">
						<label>Ngày kiểm tra dự phòng <small class="text-muted">(khi file không ghi ngày)</small></label>
						<input type="text" name="ngay_kt" class="form-control form-control-sm" placeholder="dd/mm/yyyy">
					</div>
				</div>
				<div class="form-group">
					<label>File Excel (.xlsx, .xls)</label>
					<div class="dt-dropzone" data-back="index.php?com=daotao&act=ketquadaotao">
						<label class="dt-dz-area">
							<input type="file" class="dt-dz-input" name="file-excel" accept=".xlsx,.xls">
							<span class="dt-dz-hint"><i class="fas fa-cloud-upload-alt"></i>Kéo &amp; thả hoặc <b>bấm để chọn</b> file .xlsx/.xls</span>
						</label>
						<ul class="dt-dz-list"></ul>
					</div>
				</div>
			</div>
			<div class="card-footer">
				<button type="submit" class="btn btn-sm bg-gradient-success"><i class="fas fa-upload mr-1"></i>Import kết quả</button>
				<a href="index.php?com=daotao&act=ketquadaotao" class="btn btn-sm bg-gradient-secondary text-white">Quay lại</a>
			</div>
		</div>
	</form>
</section>
