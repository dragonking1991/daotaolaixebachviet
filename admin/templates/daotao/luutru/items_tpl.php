<?php
if(!defined('SOURCES')) die("Error");
$rows = isset($dt_luutru_rows) ? $dt_luutru_rows : array();
$categories = isset($dt_luutru_categories) ? $dt_luutru_categories : dt_luutru_categories();
$form = isset($dt_luutru_form) ? $dt_luutru_form : array();
$e = function($value) { return htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8'); };
$sizeFormat = function($bytes) {
	$bytes = (int)$bytes;
	if($bytes < 1024) return $bytes.' B';
	if($bytes < 1048576) return number_format($bytes / 1024, 1, ',', '.').' KB';
	return number_format($bytes / 1048576, 1, ',', '.').' MB';
};
?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item"><a href="index.php?com=daotao&amp;act=dashboard">Đào tạo</a></li>
			<li class="breadcrumb-item active">Lưu trữ giáo vụ</li>
		</ol>
	</div>
</section>
<section class="content">
	<div class="card card-primary card-outline text-sm">
		<div class="card-header d-flex align-items-center justify-content-between">
			<h3 class="card-title"><strong><i class="fas fa-archive mr-1" aria-hidden="true"></i>Lưu trữ giáo vụ</strong></h3>
			<span class="badge badge-light"><?=number_format((int)($dt_luutru_total ?? 0))?> hồ sơ</span>
		</div>
		<?php if(dt_can('luutru', 'import')): ?>
		<div class="card-body border-bottom">
			<div class="d-flex align-items-start mb-3">
				<i class="fas fa-info-circle text-primary mt-1 mr-2" aria-hidden="true"></i>
				<div class="text-muted">Tạo hoặc chọn tên khóa/hồ sơ, nhập thông tin văn bản rồi tải file scan lên. Có thể tìm theo khóa, số công văn, nội dung, nơi nhận hoặc tên file; mở bản scan để in lại.</div>
			</div>
			<form method="post" action="index.php?com=daotao&amp;act=luutruUpload" enctype="multipart/form-data">
				<input type="hidden" name="q" value="<?=$e($dt_luutru_query ?? '')?>">
				<div class="form-row">
					<div class="form-group col-md-4">
						<label for="luutru-ten-khoa">Tên khóa / hồ sơ <span class="text-danger">*</span></label>
						<input type="text" class="form-control form-control-sm" id="luutru-ten-khoa" name="ten_khoa" list="luutru-khoa-options" maxlength="255" required value="<?=$e($form['ten_khoa'] ?? '')?>" placeholder="Nhập tên khóa hoặc tên đợt lưu trữ">
						<datalist id="luutru-khoa-options"><?php foreach((array)($dt_luutru_names ?? array()) as $name): ?><option value="<?=$e($name['ten'])?>"><?php endforeach; ?></datalist>
						<small class="form-text text-muted">Nhập tên mới để tạo hồ sơ khóa; lần sau có thể chọn gợi ý.</small>
					</div>
					<div class="form-group col-md-4">
						<label for="luutru-loai">Loại tài liệu <span class="text-danger">*</span></label>
						<select class="form-control form-control-sm" id="luutru-loai" name="loai_tai_lieu" required>
							<option value="">— Chọn loại tài liệu —</option>
							<?php foreach($categories as $key => $label): ?><option value="<?=$e($key)?>" <?=($form['loai_tai_lieu'] ?? '')===$key?'selected':''?>><?=$e($label)?></option><?php endforeach; ?>
						</select>
					</div>
					<div class="form-group col-md-4">
						<label for="luutru-file">File scan (chọn được nhiều file) <span class="text-danger">*</span></label>
						<input type="file" class="form-control-file" id="luutru-file" name="file_scan[]" multiple accept=".pdf,.jpg,.jpeg,.png,.tif,.tiff,application/pdf,image/jpeg,image/png,image/tiff" required>
						<small class="form-text text-muted">PDF, JPG, PNG hoặc TIFF · tối đa 30 MB/file, 20 file mỗi lần. Các file dùng chung thông tin văn bản bên cạnh (TIFF sẽ tải về để mở).</small>
					</div>
				</div>
				<div class="form-row">
					<div class="form-group col-md-3">
						<label for="luutru-so">Số công văn / số văn bản</label>
						<input type="text" class="form-control form-control-sm" id="luutru-so" name="so_cong_van" maxlength="120" value="<?=$e($form['so_cong_van'] ?? '')?>" placeholder="Ví dụ: 12/QĐ-BV">
					</div>
					<div class="form-group col-md-3">
						<label for="luutru-ngay">Ngày văn bản</label>
						<input type="date" class="form-control form-control-sm" id="luutru-ngay" name="ngay_cong_van" value="<?=$e($form['ngay_cong_van'] ?? '')?>">
					</div>
					<div class="form-group col-md-6">
						<label for="luutru-noi-nhan">Nơi nhận</label>
						<input type="text" class="form-control form-control-sm" id="luutru-noi-nhan" name="noi_nhan" maxlength="500" value="<?=$e($form['noi_nhan'] ?? '')?>" placeholder="Cơ quan, đơn vị hoặc người nhận">
					</div>
				</div>
				<div class="form-row align-items-end">
					<div class="form-group col-md-8">
						<label for="luutru-noi-dung">Nội dung / tên tài liệu <span class="text-danger">*</span></label>
						<textarea class="form-control form-control-sm" id="luutru-noi-dung" name="noi_dung" rows="2" maxlength="5000" required placeholder="Mô tả ngắn để dễ tìm kiếm"><?=$e($form['noi_dung'] ?? '')?></textarea>
					</div>
					<div class="form-group col-md-4">
						<label for="luutru-ghi-chu">Ghi chú</label>
						<textarea class="form-control form-control-sm" id="luutru-ghi-chu" name="ghi_chu" rows="2" maxlength="5000" placeholder="Thông tin bổ sung (nếu có)"><?=$e($form['ghi_chu'] ?? '')?></textarea>
					</div>
				</div>
				<button type="submit" class="btn btn-sm bg-gradient-primary"><i class="fas fa-upload mr-1" aria-hidden="true"></i>Lưu các file scan</button>
			</form>
		</div>
		<?php endif; ?>

		<?php if(!empty($dt_luutru_summary)): ?>
		<div class="card-body border-bottom py-2">
			<div class="mb-1 text-muted"><i class="fas fa-folder mr-1" aria-hidden="true"></i>Hồ sơ theo khóa</div>
			<a href="index.php?com=daotao&amp;act=luutru" class="btn btn-xs mb-1 <?=($dt_luutru_khoa ?? '')===''?'btn-primary':'btn-outline-primary'?>">Tất cả</a>
			<?php foreach($dt_luutru_summary as $s): ?>
			<a href="index.php?com=daotao&amp;act=luutru&amp;khoa=<?=rawurlencode($s['ten_khoa'])?>" class="btn btn-xs mb-1 <?=($dt_luutru_khoa ?? '')===$s['ten_khoa']?'btn-primary':'btn-outline-primary'?>"><?=$e($s['ten_khoa'])?> <span class="badge badge-light"><?=(int)$s['so_file']?></span></a>
			<?php endforeach; ?>
		</div>
		<?php endif; ?>

		<div class="card-body border-bottom">
			<form method="get" class="form-row align-items-end mb-0" role="search">
				<input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="luutru"><?php if(($dt_luutru_khoa ?? '') !== ''): ?><input type="hidden" name="khoa" value="<?=$e($dt_luutru_khoa)?>"><?php endif; ?>
				<div class="form-group col-md-6 mb-2">
					<label for="luutru-search">Tìm hồ sơ</label>
					<div class="input-group input-group-sm">
						<div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search" aria-hidden="true"></i></span></div>
						<input type="search" class="form-control" id="luutru-search" name="q" value="<?=$e($dt_luutru_query ?? '')?>" placeholder="Tên khóa, số công văn, nội dung, nơi nhận, tên file">
					</div>
				</div>
				<div class="form-group col-md-4 mb-2">
					<label for="luutru-filter">Loại tài liệu</label>
					<select class="form-control form-control-sm" id="luutru-filter" name="loai">
						<option value="">Tất cả loại tài liệu</option>
						<?php foreach($categories as $key => $label): ?><option value="<?=$e($key)?>" <?=($dt_luutru_category ?? '')===$key?'selected':''?>><?=$e($label)?></option><?php endforeach; ?>
					</select>
				</div>
				<div class="form-group col-md-2 mb-2">
					<button type="submit" class="btn btn-sm bg-gradient-info mr-1"><i class="fas fa-search mr-1" aria-hidden="true"></i>Tìm</button>
					<a href="index.php?com=daotao&amp;act=luutru" class="btn btn-sm btn-outline-secondary" title="Xóa bộ lọc"><i class="fas fa-times" aria-hidden="true"></i></a>
				</div>
			</form>
		</div>

		<div class="table-responsive">
			<table class="table table-sm table-hover mb-0 dt-list">
				<thead><tr><th>Khóa / hồ sơ</th><th>Loại tài liệu</th><th>Số, ngày văn bản</th><th>Nội dung / nơi nhận</th><th>File scan</th><th>Người lưu</th><th class="text-nowrap">Thao tác</th></tr></thead>
				<tbody>
				<?php if($rows): foreach($rows as $row): ?>
					<tr>
						<td><strong><?= $e($row['ten_khoa']) ?></strong></td>
						<td><span class="badge badge-info"><?=$e($categories[$row['loai_tai_lieu']] ?? $row['loai_tai_lieu'])?></span></td>
						<td class="text-nowrap"><?= $e($row['so_cong_van'] ?: '—') ?><div class="dt-sub"><?=!empty($row['ngay_cong_van']) ? date('d/m/Y', strtotime($row['ngay_cong_van'])) : '—'?></div></td>
						<td style="min-width:220px;max-width:380px;overflow-wrap:anywhere;">
							<div><?=$e($row['noi_dung'])?></div>
							<?php if($row['noi_nhan'] !== ''): ?><div class="dt-sub"><i class="fas fa-paper-plane mr-1" aria-hidden="true"></i><?=$e($row['noi_nhan'])?></div><?php endif; ?>
							<?php if($row['ghi_chu'] !== ''): ?><div class="dt-sub"><i class="far fa-sticky-note mr-1" aria-hidden="true"></i><?=$e($row['ghi_chu'])?></div><?php endif; ?>
						</td>
						<td style="min-width:150px;overflow-wrap:anywhere;">
							<div><i class="far fa-file-alt mr-1 text-muted" aria-hidden="true"></i><?=$e($row['ten_file'])?></div>
							<div class="dt-sub"><?=$sizeFormat($row['file_size'])?></div>
						</td>
						<td class="text-nowrap"><?=$e($row['nguoi_tao'] ?: '—')?><div class="dt-sub"><?=date('d/m/Y H:i', (int)$row['ngaytao'])?></div></td>
						<td class="text-nowrap">
							<a class="btn btn-xs bg-gradient-info" href="index.php?com=daotao&amp;act=luutruFile&amp;id=<?=(int)$row['id']?>" target="_blank" rel="noopener" title="Mở bản scan để xem hoặc in"><i class="fas fa-print mr-1" aria-hidden="true"></i>Mở / in</a>
							<?php if(dt_can('luutru', 'delete')): ?>
							<form method="post" action="index.php?com=daotao&amp;act=luutruDelete" class="d-inline dt-luutru-delete" data-confirm="Xóa hồ sơ “<?=$e($row['ten_khoa'])?>” — <?=$e($row['ten_file'])?>? File scan sẽ bị xóa vĩnh viễn.">
								<input type="hidden" name="id" value="<?=(int)$row['id']?>"><input type="hidden" name="q" value="<?=$e($dt_luutru_query ?? '')?>">
								<button type="submit" class="btn btn-xs btn-outline-danger" title="Xóa hồ sơ"><i class="fas fa-trash" aria-hidden="true"></i></button>
							</form>
							<?php endif; ?>
						</td>
					</tr>
				<?php endforeach; else: ?>
					<tr><td colspan="7"><div class="dt-empty-box"><i class="fas fa-folder-open" aria-hidden="true"></i><?=(($dt_luutru_query ?? '') !== '' || ($dt_luutru_category ?? '') !== '' || ($dt_luutru_khoa ?? '') !== '') ? 'Không tìm thấy hồ sơ phù hợp.' : 'Chưa có hồ sơ scan. Nhập tên khóa, thông tin văn bản và file đầu tiên để bắt đầu lưu trữ.'?></div></td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
		<?php if(!empty($dt_luutru_paging)): ?><div class="card-footer py-2"><?=$dt_luutru_paging?></div><?php endif; ?>
	</div>
</section>
<script>
document.addEventListener('submit', function(event) {
	var form = event.target.closest('.dt-luutru-delete');
	if(form && !confirm(form.dataset.confirm)) event.preventDefault();
});
</script>
