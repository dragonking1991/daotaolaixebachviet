<?php if(!defined('SOURCES')) die("Error"); ?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item active">Thông tin kết quả đào tạo</li>
		</ol>
	</div>
</section>
<section class="content">
	<div class="card card-primary card-outline text-sm">
		<div class="card-header">
			<h3 class="card-title"><strong>Thông tin kết quả đào tạo</strong> <span class="dt-count"><?=number_format((int)$total_items)?></span></h3>
			<?php if((int)$total_items > count($items)): ?><div class="alert alert-warning py-1 px-2 mb-0 mt-2 small w-100">Đang hiển thị <?=number_format(count($items))?> / <?=number_format((int)$total_items)?> học viên. Thu hẹp bộ lọc (khóa, CCCD, họ tên) hoặc bấm Xuất Excel để lấy đầy đủ.</div><?php endif; ?>
			<div class="card-tools"><?php if(dt_can('ketqua','import')): ?><a href="index.php?com=daotao&act=ketquaImport" class="btn btn-sm bg-gradient-success mr-1"><i class="fas fa-file-import mr-1"></i>Import Excel</a><?php endif; ?><?php if(dt_can('ketqua','export')): ?><a href="<?=dt_export_link('exportKetqua', array('id_ky','id_khoa','cccd','hoten','ma_khoa'))?>" class="btn btn-sm bg-gradient-info" title="<?=$filters['id_ky'] ? 'Xuất cùng mẫu TTSH như Xuất kết quả kiểm tra của Ngày kiểm tra' : ''?>"><i class="fas fa-file-excel mr-1"></i><?=$filters['id_ky'] ? 'Xuất Excel (mẫu TTSH)' : 'Xuất Excel'?></a><?php endif; ?></div>
		</div>
		<div class="card-body">
			<form method="get" class="form-inline mb-3">
				<input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="ketquadaotao">
				<select name="id_ky" class="form-control form-control-sm mr-2" onchange="this.form.submit()" title="Chọn ngày kiểm tra để xem/xuất theo mẫu TTSH">
					<option value="0">— Ngày kiểm tra —</option>
					<?php foreach($ds_ky as $kt): ?><option value="<?=(int)$kt['id']?>" <?=$filters['id_ky']==$kt['id']?'selected':''?>><?=htmlspecialchars(($kt['ngay_kt'] ? date('d/m/Y', strtotime($kt['ngay_kt'])) : '—').' · '.($kt['ten'] ?: '(Không tên)').' ('.(int)$kt['so_hv'].' HV)')?></option><?php endforeach; ?>
				</select>
				<select name="id_khoa" class="form-control form-control-sm mr-2">
					<option value="0">— Chọn khóa —</option>
					<?php foreach($ds_khoa as $k): ?><option value="<?=$k['id']?>" <?=$filters['id_khoa']==$k['id']?'selected':''?>><?=htmlspecialchars(course_option_label($k))?></option><?php endforeach; ?>
				</select>
				<input type="text" name="cccd" class="form-control form-control-sm mr-2" placeholder="CCCD" value="<?=htmlspecialchars($filters['cccd'])?>">
				<input type="text" name="hoten" class="form-control form-control-sm mr-2" placeholder="Họ tên" value="<?=htmlspecialchars($filters['hoten'])?>">
				<input type="text" name="ma_khoa" class="form-control form-control-sm mr-2" placeholder="Mã khóa" value="<?=htmlspecialchars($filters['ma_khoa'])?>">
				<button class="btn btn-sm bg-gradient-primary">Lọc</button>
				<?php if($filters['id_ky'] || $filters['id_khoa'] || $filters['cccd'] !== '' || $filters['hoten'] !== '' || $filters['ma_khoa'] !== ''): ?><a href="index.php?com=daotao&act=ketquadaotao" class="btn btn-sm btn-default ml-1">Xóa lọc</a><?php endif; ?>
			</form>
			<div class="table-responsive">
			<table class="table dt-list table-hover table-bordered mb-0" style="white-space:nowrap;">
				<thead>
					<tr>
						<th rowspan="2">Học viên</th><th rowspan="2">Hạng</th><th rowspan="2">Khóa</th><th rowspan="2">Giáo viên</th>
						<th colspan="2" class="text-center">Thực hành hình</th><th colspan="2" class="text-center">DAT</th>
						<th rowspan="2">Ngày KT</th><th colspan="6" class="text-center">Kết quả kiểm tra</th>
					</tr>
					<tr>
						<th>Giờ</th><th>Km</th><th>Giờ</th><th>Km</th>
						<th>LT</th><th>MP</th><th>Hình</th><th>Đường</th><th>Chữ chi</th><th>Kết luận</th>
					</tr>
				</thead>
				<tbody>
					<?php if(!empty($items)): foreach($items as $it): $hv=$it['hv']; $s=$it['sum']; $ex=$it['exam']; $agg=$s['dat']['agg']; ?>
					<tr>
						<td><div class="dt-title"><?=htmlspecialchars($hv['hoten'])?></div><div class="dt-sub"><i class="fas fa-id-card"></i><?=htmlspecialchars($hv['cccd'])?></div></td>
						<td><?=htmlspecialchars($hv['hang'])?></td>
						<td><?php if(!empty($hv['ten_khoa'])): ?><strong><?=htmlspecialchars($hv['ten_khoa'])?></strong><small class="d-block text-muted"><?=htmlspecialchars($hv['ma_khoa'] ?? '')?></small><?php else: ?><?=htmlspecialchars($hv['ma_khoa'] ?? '—')?><?php endif; ?></td>
						<td><?=htmlspecialchars(isset($hv['gv_hoten'])?$hv['gv_hoten']:'—')?></td>
						<td><?=htmlspecialchars($s['hinh']['gio'])?></td>
						<td><?=htmlspecialchars($s['hinh']['km'])?></td>
						<td><?=htmlspecialchars($agg['a'])?></td>
						<td><?=htmlspecialchars($agg['e'])?></td>
						<td><?=($ex && !empty($ex['ngay_kt'])) ? date('d/m/Y', strtotime($ex['ngay_kt'])) : '—'?></td>
						<td><?=$ex?htmlspecialchars($ex['diem_lt'].' / '.$ex['lt']):'—'?></td>
						<td><?=($ex && (($ex['diem_mp'] ?? '') !== '' || ($ex['mp'] ?? '') !== '')) ? htmlspecialchars(trim(($ex['diem_mp'] ?? '').' / '.($ex['mp'] ?? ''), ' /')) : '—'?></td>
						<td><?=$ex?htmlspecialchars($ex['diem_hinh'].' / '.$ex['hinh']):'—'?></td>
						<td><?=$ex?htmlspecialchars($ex['diem_duong'].' / '.$ex['duong']):'—'?></td>
						<td><?=$ex?htmlspecialchars($ex['chu_chi']):'—'?></td>
						<td><?php if($ex && $ex['ket_luan']!==''): ?><span class="badge badge-<?=($ex['ket_luan']==='Đạt')?'success':'danger'?>"><?=htmlspecialchars($ex['ket_luan'])?></span><?php else: ?>—<?php endif; ?></td>
					</tr>
					<?php endforeach; else: ?>
					<tr><td colspan="15" class="text-center text-muted p-3">Chọn ngày kiểm tra, khóa hoặc nhập điều kiện để xem kết quả đào tạo kết hợp kết quả kiểm tra.</td></tr>
					<?php endif; ?>
				</tbody>
			</table>
			</div>
		</div>
	</div>
</section>
