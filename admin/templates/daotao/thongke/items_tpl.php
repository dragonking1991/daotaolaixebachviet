<?php if(!defined('SOURCES')) die("Error");
$tkMeta = dt_thongke_groups();
$tkF = $thongke_filters;
$tkKeys = array('nhom','id_khoa','hang','tu_ngay','den_ngay','keyword','canh_bao');
$tkUrl = function($over = array()) use ($tkF) {
	$q = array_merge(array('com' => 'daotao', 'act' => 'thongke'), array_filter(array_merge($tkF, $over), function($v) { return $v !== '' && $v !== 0 && $v !== null; }));
	return 'index.php?'.htmlspecialchars(http_build_query($q));
};
$tkRange = function($from, $to) use ($tkUrl) { return $tkUrl(array('tu_ngay' => $from, 'den_ngay' => $to, 'canh_bao' => '')); };
$tkToday = date('Y-m-d');
$tkHasFilter = $tkF['id_khoa'] || $tkF['hang'] !== '' || $tkF['tu_ngay'] !== '' || $tkF['den_ngay'] !== '' || $tkF['keyword'] !== '';
$tkCur = $tkMeta[$tkF['nhom']];
$tkShowCount = in_array($tkF['nhom'], array('kt_chua_dat','sh_chua_dat'), true);
?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item active">Thống kê hồ sơ</li>
		</ol>
	</div>
</section>
<section class="content">
	<div class="card card-primary card-outline text-sm">
		<div class="card-header">
			<h3 class="card-title"><i class="fas fa-chart-bar mr-1"></i><strong>Thống kê hồ sơ kiểm tra - sát hạch</strong></h3>
			<div class="card-tools"><?php if(dt_can('thongke','export')): ?><a href="<?=dt_export_link('exportThongke', $tkKeys)?>" class="btn btn-sm bg-gradient-info"><i class="fas fa-file-excel mr-1"></i>Xuất Excel nhóm này</a><?php endif; ?></div>
		</div>
		<div class="card-body">
			<form method="get" class="form-inline mb-2">
				<input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="thongke"><input type="hidden" name="nhom" value="<?=htmlspecialchars($tkF['nhom'])?>">
				<select name="id_khoa" class="form-control form-control-sm mr-2 mb-1" title="Thống kê theo khóa">
					<option value="0">— Tất cả khóa —</option>
					<?php foreach($thongke_courses as $k): ?><option value="<?=(int)$k['id']?>" <?=$tkF['id_khoa']==$k['id']?'selected':''?>><?=htmlspecialchars(course_option_label($k))?></option><?php endforeach; ?>
				</select>
				<label for="tk-hang" class="mr-1 mb-1 text-muted small"><svg class="mr-1" xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m12 3 10 5-10 5L2 8Z"/><path d="m2 12 10 5 10-5M2 16l10 5 10-5"/></svg>Hạng</label>
				<select id="tk-hang" name="hang" class="form-control form-control-sm mr-2 mb-1">
					<option value="">— Tất cả hạng —</option>
					<?php foreach($thongke_hangs as $hang => $label): ?><option value="<?=htmlspecialchars($hang)?>" <?=$tkF['hang']===$hang?'selected':''?>><?=htmlspecialchars($label)?></option><?php endforeach; ?>
				</select>
				<label class="mr-1 mb-1 text-muted small">Từ</label><input type="date" name="tu_ngay" class="form-control form-control-sm mr-2 mb-1" value="<?=htmlspecialchars($tkF['tu_ngay'])?>">
				<label class="mr-1 mb-1 text-muted small">đến</label><input type="date" name="den_ngay" class="form-control form-control-sm mr-2 mb-1" value="<?=htmlspecialchars($tkF['den_ngay'])?>">
				<input type="text" name="keyword" class="form-control form-control-sm mr-2 mb-1" placeholder="Họ tên / CCCD" value="<?=htmlspecialchars($tkF['keyword'])?>">
				<button class="btn btn-sm bg-gradient-primary mb-1"><i class="fas fa-filter mr-1"></i>Lọc</button>
				<?php if($tkHasFilter): ?><a href="<?=$tkUrl(array('id_khoa'=>0,'hang'=>'','tu_ngay'=>'','den_ngay'=>'','keyword'=>'','canh_bao'=>''))?>" class="btn btn-sm btn-default ml-1 mb-1">Xóa lọc</a><?php endif; ?>
			</form>
			<div class="mb-3 small">
				<span class="text-muted mr-1"><i class="far fa-clock mr-1"></i>Chọn nhanh:</span>
				<a class="badge badge-light border mr-1" href="<?=$tkRange(date('Y-m-01'), $tkToday)?>">Tháng này</a>
				<a class="badge badge-light border mr-1" href="<?=$tkRange(date('Y-m-d', strtotime('first day of last month')), date('Y-m-d', strtotime('last day of last month')))?>">Tháng trước</a>
				<a class="badge badge-light border mr-1" href="<?=$tkRange(date('Y-m-d', strtotime('-3 months')), $tkToday)?>">3 tháng</a>
				<a class="badge badge-light border mr-1" href="<?=$tkRange(date('Y-m-d', strtotime('-6 months')), $tkToday)?>">6 tháng</a>
				<a class="badge badge-light border mr-1" href="<?=$tkRange(date('Y-01-01'), $tkToday)?>">Năm nay</a>
			</div>

			<div class="row mb-3">
				<?php foreach($tkMeta as $key => $m): $on = $tkF['nhom'] === $key; ?>
				<div class="col-6 col-lg-3 mb-2">
					<a href="<?=$tkUrl(array('nhom' => $key, 'canh_bao' => ''))?>" class="d-block rounded border p-2 h-100 <?=$on ? 'bg-light border-'.$m['color'] : ''?>" style="<?=$on ? 'border-width:2px!important;' : ''?>text-decoration:none;color:inherit" <?=$on ? 'aria-current="true"' : ''?>>
						<div class="d-flex align-items-center">
							<span class="text-<?=$m['color']?> mr-2" style="font-size:1.4rem"><i class="fas fa-<?=$m['icon']?>"></i></span>
							<div><div class="h4 mb-0"><?=number_format(count($thongke_groups[$key]))?></div><div class="small text-muted"><?=htmlspecialchars($m['short'])?></div></div>
						</div>
					</a>
				</div>
				<?php endforeach; ?>
			</div>

			<div class="d-flex flex-wrap align-items-center mb-2">
				<h5 class="mb-0 mr-3"><i class="fas fa-<?=$tkCur['icon']?> text-<?=$tkCur['color']?> mr-1"></i><?=htmlspecialchars($tkCur['label'])?> <span class="badge badge-<?=$tkCur['color']?>"><?=number_format((int)$thongke_total)?></span></h5>
				<?php if($tkF['nhom'] === 'kt_chua_dat'): ?>
				<a href="<?=$tkUrl(array('canh_bao' => $tkF['canh_bao'] === '1' ? '' : '1'))?>" class="btn btn-sm <?=$tkF['canh_bao']==='1' ? 'btn-warning' : 'btn-outline-warning'?>" title="Chưa đạt kiểm tra tính từ ngày kiểm tra gần nhất"><i class="fas fa-bell mr-1"></i>Cảnh báo: <?=(int)$thongke_warn['warn']?> hồ sơ 6 tháng – 1 năm<?php if($thongke_warn['over']): ?> · <?=(int)$thongke_warn['over']?> quá 1 năm<?php endif; ?></a>
				<?php endif; ?>
			</div>
			<?php if((int)$thongke_total > (int)$thongke_shown): ?><div class="alert alert-warning py-1 px-2 small">Đang hiển thị <?=number_format((int)$thongke_shown)?> / <?=number_format((int)$thongke_total)?> hồ sơ. Thu hẹp bộ lọc hoặc bấm Xuất Excel để lấy đầy đủ.</div><?php endif; ?>

			<div class="table-responsive">
				<table class="table dt-list table-hover table-bordered mb-0" style="white-space:nowrap;">
					<thead><tr>
						<th style="width:44px">#</th><th>Học viên</th><th>Hạng</th><th>Khóa</th><th>Giáo viên</th>
						<th><?=htmlspecialchars($tkCur['date'])?></th><th>Kết quả</th><?php if($tkShowCount): ?><th>Số lần</th><?php endif; ?><?php if($tkF['nhom'] === 'kt_chua_dat'): ?><th>Cảnh báo</th><?php endif; ?>
					</tr></thead>
					<tbody>
					<?php if(!empty($thongke_items)): $i = 0; foreach($thongke_items as $r): $i++; ?>
					<tr class="<?=$r['warning']==='over' ? 'table-danger' : ($r['warning']==='warn' ? 'table-warning' : '')?>">
						<td><?=$i?></td>
						<td><div class="dt-title"><?=htmlspecialchars($r['hoten'])?></div><div class="dt-sub"><i class="fas fa-id-card"></i><?=htmlspecialchars($r['cccd'])?></div></td>
						<td><?=htmlspecialchars($r['hang'])?></td>
						<td><?=htmlspecialchars($r['ma_khoa'] !== '' ? $r['ma_khoa'] : '—')?></td>
						<td><?=htmlspecialchars($r['giaovien'] !== '' ? $r['giaovien'] : '—')?></td>
						<td><?=$r['date'] !== '' ? date('d/m/Y', strtotime($r['date'])) : '—'?></td>
						<td><span class="badge badge-<?=$tkCur['color']?>"><?=htmlspecialchars($r['ket_luan'] !== '' ? $r['ket_luan'] : '—')?></span></td>
						<?php if($tkShowCount): ?><td><?=(int)$r['so_lan']?></td><?php endif; ?>
						<?php if($tkF['nhom'] === 'kt_chua_dat'): ?><td><?php if($r['warning']==='warn'): ?><span class="badge badge-warning"><i class="fas fa-bell mr-1"></i>Trên 6 tháng</span><?php elseif($r['warning']==='over'): ?><span class="badge badge-danger"><i class="fas fa-exclamation-circle mr-1"></i>Quá 1 năm</span><?php else: ?><span class="text-muted">—</span><?php endif; ?></td><?php endif; ?>
					</tr>
					<?php endforeach; else: ?>
					<tr><td colspan="9" class="text-center text-muted p-3">Không có hồ sơ nào trong nhóm này<?=$tkHasFilter ? ' theo bộ lọc hiện tại' : ''?>.</td></tr>
					<?php endif; ?>
					</tbody>
				</table>
			</div>
			<p class="small text-muted mt-2 mb-0">Mỗi học viên chỉ xuất hiện ở một nhóm theo kết quả mới nhất (đã đạt sát hạch &gt; sát hạch chưa đạt &gt; đạt kiểm tra &gt; kiểm tra chưa đạt). Mốc thời gian là ngày kiểm tra / ngày sát hạch của kết quả đó.</p>
		</div>
	</div>
</section>
