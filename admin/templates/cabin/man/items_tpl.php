<?php
	$linkMan = "index.php?com=cabin&act=man&p=".$curPage;
	$linkDelete = "index.php?com=cabin&act=delete&p=".$curPage;
	$linkSave = "index.php?com=cabin&act=save&p=".$curPage;
	$canCreateCourse = !cabin_permission_denied(array('cabin_add'));
	$canManageCourse = !cabin_permission_denied(array('cabin_man', 'product_man_cabin'));
	$dtKhoaOptions = isset($dtKhoaOptions) ? (array)$dtKhoaOptions : array();
	$dtKhoaMap = array();
	foreach($dtKhoaOptions as $opt)
	{
		$label = trim($opt['ma_khoa'].(($opt['ten_khoa'] ?? '') !== '' && $opt['ten_khoa'] !== $opt['ma_khoa'] ? ' – '.$opt['ten_khoa'] : ''));
		$dtKhoaMap[(int)$opt['id']] = $label.(!empty($opt['hang']) ? ' ('.$opt['hang'].')' : '');
	}
?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<div class="row">
			<ol class="breadcrumb float-sm-left">
				<li class="breadcrumb-item"><a href="index.php" title="Bảng điều khiển">Bảng điều khiển</a></li>
				<li class="breadcrumb-item active">Quản lý khóa học cabin</li>
			</ol>
		</div>
	</div>
</section>

<section class="content">
	<div class="card-footer text-sm sticky-top">
		<?php if($canCreateCourse) { ?>
		<a class="btn btn-sm bg-gradient-primary text-white" href="#" data-toggle="modal" data-target="#modal-add" title="Tạo mới"><i class="fas fa-plus mr-2"></i>Tạo mới</a>
		<?php } ?>
		<?php if($canManageCourse) { ?>
		<a class="btn btn-sm bg-gradient-danger text-white" id="delete-all" data-url="<?=$linkDelete?>" title="Xóa"><i class="far fa-trash-alt mr-2"></i>Xóa</a>
		<?php } ?>
		<div class="form-inline form-search d-inline-block align-middle ml-3">
			<div class="input-group input-group-sm">
				<input class="form-control form-control-navbar text-sm" type="search" id="keyword" placeholder="Tìm theo tên khóa" aria-label="Tìm kiếm" value="<?=(isset($_GET['keyword'])) ? $_GET['keyword'] : ''?>" onkeypress="doEnter(event,'keyword','<?=$linkMan?>')">
				<div class="input-group-append bg-primary rounded-right">
					<button class="btn btn-navbar text-white" type="button" onclick="onSearch('keyword','<?=$linkMan?>')">
						<i class="fas fa-search"></i>
					</button>
				</div>
			</div>
		</div>
	</div>

	<div class="card card-primary card-outline text-sm mb-0">
		<div class="card-header">
			<h3 class="card-title">Danh sách khóa học cabin</h3>
		</div>
		<div class="card-body table-responsive p-0">
			<table class="table table-hover">
				<thead>
					<tr>
						<?php if($canManageCourse) { ?>
						<th class="align-middle" width="5%">
							<div class="custom-control custom-checkbox my-checkbox">
								<input type="checkbox" class="custom-control-input" id="selectall-checkbox">
								<label for="selectall-checkbox" class="custom-control-label"></label>
							</div>
						</th>
						<?php } ?>
						<th class="align-middle text-center" width="6%">STT</th>
						<th class="align-middle">Tên khóa</th>
						<th class="align-middle text-center" width="12%">Bắt đầu</th>
						<th class="align-middle text-center" width="12%">Kết thúc</th>
						<th class="align-middle text-center" width="12%">Hạn đăng ký</th>
						<th class="align-middle text-center" width="9%">Sức chứa/ca</th>
						<th class="align-middle text-center" width="10%">Học viên</th>
						<th class="align-middle text-center" width="10%">Đăng ký</th>
						<th class="align-middle" width="15%">Thời gian tạo</th>
						<th class="align-middle" width="10%">User tạo</th>
						<?php if($canManageCourse) { ?><th class="align-middle text-center" width="12%">Thao tác</th><?php } ?>
					</tr>
				</thead>
				<?php if(empty($items)) { ?>
					<tbody><tr><td colspan="100" class="text-center">Không có dữ liệu</td></tr></tbody>
				<?php } else { ?>
					<tbody>
						<?php for($i = 0; $i < count($items); $i++) { ?>
							<tr>
								<?php if($canManageCourse) { ?>
								<td class="align-middle">
									<div class="custom-control custom-checkbox my-checkbox">
										<input type="checkbox" class="custom-control-input select-checkbox" id="select-checkbox-<?=$items[$i]['id']?>" value="<?=$items[$i]['id']?>">
										<label for="select-checkbox-<?=$items[$i]['id']?>" class="custom-control-label"></label>
									</div>
								</td>
								<?php } ?>
								<td class="align-middle text-center"><?=$i + 1?></td>
								<?php $linkedDt = cabin_dt_decode_ids($items[$i]['dt_khoa_ids'] ?? ''); ?>
								<td class="align-middle">
									<span class="font-weight-bold"><?=htmlspecialchars($items[$i]['ten'])?></span>
									<?php if($canManageCourse && $linkedDt) { ?>
										<div class="mt-1 small text-muted" title="Danh sách học viên lấy từ khóa đào tạo">
											<i class="fas fa-link mr-1"></i><?php foreach($linkedDt as $dtId) { ?><span class="badge badge-light border mr-1"><?=htmlspecialchars($dtKhoaMap[$dtId] ?? ('#'.$dtId))?></span><?php } ?>
										</div>
									<?php } ?>
								</td>
								<td class="align-middle text-center"><?=date('d/m/Y', strtotime($items[$i]['ngay_batdau']))?></td>
								<td class="align-middle text-center"><?=date('d/m/Y', strtotime($items[$i]['ngay_ketthuc']))?></td>
								<td class="align-middle text-center"><?=(!empty($items[$i]['han_dangky']) && strpos($items[$i]['han_dangky'], '0000-00-00') !== 0) ? date('H:i d/m/Y', strtotime($items[$i]['han_dangky'])) : '<span class="text-muted">—</span>'?></td>
								<td class="align-middle text-center"><?=(int)$items[$i]['suc_chua_ca']?></td>
								<td class="align-middle text-center">
									<?php if($canManageCourse && (int)$items[$i]['so_hoc_vien'] > 0) { ?>
										<a href="index.php?com=cabin&act=data&id=<?=$items[$i]['id']?>" class="badge badge-info" title="Xem học viên"><?=(int)$items[$i]['so_hoc_vien']?> học viên</a>
									<?php } else { ?>
										<span class="badge badge-secondary"><?=(int)$items[$i]['so_hoc_vien']?></span>
									<?php } ?>
								</td>
								<td class="align-middle text-center">
									<?php if($canManageCourse && (int)$items[$i]['so_dang_ky'] > 0) { ?>
										<a href="index.php?com=cabin&act=dangky&id=<?=$items[$i]['id']?>" class="badge badge-success" title="Xem đăng ký"><?=(int)$items[$i]['so_dang_ky']?> lịch</a>
									<?php } else { ?>
										<span class="badge badge-secondary"><?=(int)$items[$i]['so_dang_ky']?></span>
									<?php } ?>
									<?php if($canManageCourse) { ?>
									<div class="mt-1"><a href="index.php?com=cabin&act=full_dangky&id=<?=$items[$i]['id']?>" class="badge badge-primary" title="Xem full lịch">Full lịch</a></div>
									<?php } ?>
								</td>
								<td class="align-middle"><?=($items[$i]['ngaytao'] > 0) ? date('H:i d-m-Y', $items[$i]['ngaytao']) : ''?></td>
								<td class="align-middle"><?=htmlspecialchars($items[$i]['user_tao'])?></td>
								<?php if($canManageCourse) { ?>
								<td class="align-middle text-center text-md text-nowrap">
									<a class="text-primary mr-2 btn-edit-khoa" href="#"
										data-id="<?=$items[$i]['id']?>"
										data-ten="<?=htmlspecialchars($items[$i]['ten'], ENT_QUOTES)?>"
										data-ngay-batdau="<?=$items[$i]['ngay_batdau']?>"
										data-ngay-ketthuc="<?=$items[$i]['ngay_ketthuc']?>"
										data-han-dangky="<?=(!empty($items[$i]['han_dangky']) && strpos($items[$i]['han_dangky'], '0000-00-00') !== 0) ? date('Y-m-d\TH:i', strtotime($items[$i]['han_dangky'])) : ''?>"
										data-suc-chua="<?=(int)$items[$i]['suc_chua_ca']?>"
										data-ngay-nghi="<?=htmlspecialchars($items[$i]['ngay_nghi'] ?? '[]', ENT_QUOTES, 'UTF-8')?>"
										data-dt-khoa="<?=htmlspecialchars(json_encode($linkedDt), ENT_QUOTES, 'UTF-8')?>"
										title="Chỉnh sửa"><i class="fas fa-edit"></i></a>
									<a class="text-info mr-2" href="index.php?com=cabin&act=full_dangky&id=<?=$items[$i]['id']?>" title="Full lịch đăng ký"><i class="far fa-calendar-alt"></i></a>
									<a class="text-success mr-2" href="index.php?com=cabin&act=upload&id=<?=$items[$i]['id']?>" title="Import học viên"><i class="fas fa-file-upload"></i></a>
									<?php if($linkedDt) { ?>
										<a class="text-primary mr-2" href="index.php?com=cabin&act=syncDaotao&id=<?=$items[$i]['id']?>" title="Lấy lại danh sách từ khóa đào tạo" aria-label="Lấy lại danh sách từ khóa đào tạo" onclick="return confirm('Lấy lại danh sách học viên từ khóa đào tạo đã liên kết? Học viên trùng CCCD sẽ được cập nhật, học viên nhập tay vẫn giữ.');"><i class="fas fa-sync-alt"></i></a>
									<?php } ?>
									<a class="text-danger" id="delete-item" data-url="<?=$linkDelete?>&id=<?=$items[$i]['id']?>" title="Xóa"><i class="fas fa-trash-alt"></i></a>
								</td>
								<?php } ?>
							</tr>
						<?php } ?>
					</tbody>
				<?php } ?>
			</table>
		</div>
	</div>

	<?php if($paging) { ?>
		<div class="card-footer text-sm pb-0"><?=$paging?></div>
	<?php } ?>

	<div class="card-footer text-sm">
		<?php if($canCreateCourse) { ?>
		<a class="btn btn-sm bg-gradient-primary text-white" href="#" data-toggle="modal" data-target="#modal-add" title="Tạo mới"><i class="fas fa-plus mr-2"></i>Tạo mới</a>
		<?php } ?>
		<?php if($canManageCourse) { ?>
		<a class="btn btn-sm bg-gradient-danger text-white" id="delete-all" data-url="<?=$linkDelete?>" title="Xóa"><i class="far fa-trash-alt mr-2"></i>Xóa</a>
		<?php } ?>
	</div>
</section>

<div class="modal fade" id="modal-add" tabindex="-1" role="dialog" aria-labelledby="modal-add-label" aria-hidden="true">
	<div class="modal-dialog" role="document">
		<div class="modal-content">
			<form method="post" action="<?=$linkSave?>" class="validation-form" novalidate>
				<div class="modal-header">
					<h5 class="modal-title" id="modal-add-label">Tạo mới khóa học cabin</h5>
					<button type="button" class="close" data-dismiss="modal" aria-label="Close">
						<span aria-hidden="true">&times;</span>
					</button>
				</div>
				<div class="modal-body">
					<input type="hidden" name="id" id="modal-id" value="0">
					<div class="form-group">
						<label for="ten">Tên khóa <span class="text-danger">*</span></label>
						<input type="text" class="form-control" name="data[ten]" id="ten" placeholder="Ví dụ: Khóa cabin tháng 06/2026" required>
					</div>
					<div class="form-row">
						<div class="form-group col-md-6">
							<label for="ngay_batdau">Ngày bắt đầu <span class="text-danger">*</span></label>
							<input type="date" class="form-control" name="data[ngay_batdau]" id="ngay_batdau" required>
						</div>
						<div class="form-group col-md-6">
							<label for="ngay_ketthuc">Ngày kết thúc <span class="text-danger">*</span></label>
							<input type="date" class="form-control" name="data[ngay_ketthuc]" id="ngay_ketthuc" required>
						</div>
					</div>
					<div class="form-row">
						<div class="form-group col-md-6">
							<label for="han_dangky">Hạn đăng ký</label>
							<input type="datetime-local" class="form-control" name="data[han_dangky]" id="han_dangky">
							<small class="form-text text-muted">Để trống nếu không giới hạn riêng. Quá thời điểm này học viên không tự đăng ký được.</small>
						</div>
						<div class="form-group col-md-6">
							<label for="suc_chua_ca">Sức chứa mỗi ca</label>
							<input type="number" class="form-control" name="data[suc_chua_ca]" id="suc_chua_ca" min="1" value="3">
						</div>
					</div>
					<?php if($canManageCourse) { ?>
					<div class="form-group">
						<label for="dt_khoa_ids"><i class="fas fa-link mr-1"></i>Lấy danh sách học viên từ khóa đào tạo</label>
						<select class="form-control" name="dt_khoa_ids[]" id="dt_khoa_ids" multiple data-placeholder="Chọn khóa trong Hồ sơ &amp; nguồn lực">
							<?php foreach($dtKhoaOptions as $opt) { ?>
								<option value="<?=(int)$opt['id']?>"><?=htmlspecialchars($dtKhoaMap[(int)$opt['id']].' · '.(int)$opt['so_hv'].' HV')?></option>
							<?php } ?>
						</select>
						<small class="form-text text-muted">Khi lưu, học viên của các khóa được chọn sẽ được thêm vào khóa cabin (trùng CCCD thì cập nhật). Có thể chọn nhiều khóa.</small>
					</div>
					<?php } ?>
					<div class="form-group">
						<label for="cabin-holiday-date">Ngày nghỉ / ngày lễ</label>
						<div class="input-group">
							<input type="date" class="form-control" id="cabin-holiday-date">
							<div class="input-group-append"><button type="button" class="btn btn-outline-primary" id="cabin-holiday-add" title="Thêm ngày nghỉ"><i class="fas fa-plus"></i></button></div>
						</div>
						<div id="cabin-holiday-list" class="mt-2"></div>
					</div>
				</div>
				<div class="modal-footer">
					<button type="button" class="btn btn-secondary" data-dismiss="modal">Đóng</button>
					<button type="submit" class="btn btn-primary submit-check">Lưu</button>
				</div>
			</form>
		</div>
	</div>
</div>

<script type="text/javascript">
$(document).ready(function(){
	var dtSelect = $('#dt_khoa_ids');
	if(dtSelect.length && $.fn.select2) dtSelect.select2({ width: '100%', dropdownParent: $('#modal-add'), placeholder: dtSelect.data('placeholder'), language: { noResults: function(){ return 'Không tìm thấy khóa'; } } });
	function renderHolidays(dates) {
		var list = $('#cabin-holiday-list').empty();
		dates.sort().forEach(function(date) {
			var row = $('<div class="d-flex align-items-center mb-1"></div>');
			$('<input type="hidden" name="ngay_nghi[]">').val(date).appendTo(row);
			$('<span class="mr-2"></span>').text(date.split('-').reverse().join('/')).appendTo(row);
			$('<button type="button" class="btn btn-sm btn-outline-danger" title="Bỏ ngày nghỉ"><i class="fas fa-times"></i></button>').on('click', function(){ row.remove(); }).appendTo(row);
			list.append(row);
		});
	}
	$('#cabin-holiday-add').on('click', function(){
		var input = document.getElementById('cabin-holiday-date');
		if(!input.value || !input.reportValidity()) return;
		var dates = $('#cabin-holiday-list input').map(function(){ return this.value; }).get();
		if(dates.indexOf(input.value) === -1) dates.push(input.value);
		renderHolidays(dates); input.value = '';
	});
	$('[data-target="#modal-add"]').click(function(){
		$('#modal-add-label').text('Tạo mới khóa học cabin');
		$('#modal-id').val(0);
		$('#ten').val('');
		$('#ngay_batdau').val('');
		$('#ngay_ketthuc').val('');
		$('#han_dangky').val('');
		$('#suc_chua_ca').val(3);
		renderHolidays([]);
		$('#cabin-holiday-date').val('');
		dtSelect.val([]).trigger('change');
	});

	$('.btn-edit-khoa').click(function(e){
		e.preventDefault();
		$('#modal-add-label').text('Chỉnh sửa khóa học cabin');
		$('#modal-id').val($(this).data('id'));
		$('#ten').val($(this).data('ten'));
		$('#ngay_batdau').val($(this).data('ngay-batdau'));
		$('#ngay_ketthuc').val($(this).data('ngay-ketthuc'));
		$('#han_dangky').val($(this).data('han-dangky'));
		$('#suc_chua_ca').val($(this).data('suc-chua'));
		var holidays;
		try { holidays = JSON.parse($(this).attr('data-ngay-nghi') || '[]'); } catch(error) { holidays = []; }
		renderHolidays(Array.isArray(holidays) ? holidays : []);
		$('#cabin-holiday-date').val('');
		var linked;
		try { linked = JSON.parse($(this).attr('data-dt-khoa') || '[]'); } catch(error) { linked = []; }
		dtSelect.val((Array.isArray(linked) ? linked : []).map(String)).trigger('change');
		$('#modal-add').modal('show');
	});
});
</script>
