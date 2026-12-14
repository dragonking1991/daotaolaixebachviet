<?php
	$xdPaidReturnParams = array();
	foreach(array('keyword','paid_from','paid_to') as $key)
		if(isset($_REQUEST[$key]) && is_scalar($_REQUEST[$key]) && (string)$_REQUEST[$key] !== '') $xdPaidReturnParams[$key] = (string)$_REQUEST[$key];
	$xdPaidReturnUrl = rawurlencode('index.php?com=xangdau&act=locDaThanhToan'.($xdPaidReturnParams ? '&'.http_build_query($xdPaidReturnParams) : ''));
?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<div class="row">
			<ol class="breadcrumb float-sm-left">
				<li class="breadcrumb-item"><a href="index.php" title="Bảng điều khiển">Bảng điều khiển</a></li>
				<li class="breadcrumb-item active">Danh sách đã thanh toán</li>
			</ol>
		</div>
	</div>
</section>

<section class="content">
	<?php $xdDotOpenCount = count(array_filter($xd_loc_dot_mo_map ?? array())); $xdDotCanEdit = xd_can_duyet(); ?>
	<div class="card card-info card-outline text-sm" id="xd-dot-mo">
		<div class="card-header"><h3 class="card-title"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px"><path d="M8 2v4"/><path d="M16 2v4"/><rect width="18" height="18" x="3" y="4" rx="2"/><path d="M3 10h18"/><path d="m9 16 2 2 4-4"/></svg> Mở kiểm tra theo đợt trên cổng giáo viên <span class="badge badge-info ml-1"><?=$xdDotOpenCount?>/<?=count($xd_loc_dot_mo_data ?? array())?> đợt đang mở</span></h3></div>
		<div class="card-body py-2 border-bottom">
			<div class="small text-muted mb-2">Mỗi đợt là một ngày thanh toán. Giáo viên chỉ thấy học viên được thanh toán XD của các đợt <b>đang mở</b> (tab "Thanh toán XD" trên cổng giáo viên); đợt mới mặc định đóng.<?=(($xd_loc_paid_from ?? '') !== '' || ($xd_loc_paid_to ?? '') !== '') ? ' Đang áp dụng bộ lọc ngày thanh toán ở dưới.' : ''?></div>
			<?php if($xdDotCanEdit && !empty($xd_loc_dot_mo_data)) { ?>
			<form id="xd-dot-mo-form" method="post" action="index.php?com=xangdau&act=dotMoGiaoVien" class="form-inline" style="gap:.5rem;" onsubmit="var m=document.getElementById('xd-dot-mo-msg');if(!document.querySelector('[form=xd-dot-mo-form]:checked')){m.textContent='Vui lòng tích chọn ít nhất một đợt.';m.style.display='block';return false;}m.style.display='none';return true;">
				<input type="hidden" name="ret" value="<?=$xdPaidReturnUrl?>">
				<button class="btn btn-sm btn-success" type="submit" name="open" value="1"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg> Mở kiểm tra các đợt đã chọn</button>
				<button class="btn btn-sm btn-outline-secondary" type="submit" name="open" value="0"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg> Đóng các đợt đã chọn</button>
				<div id="xd-dot-mo-msg" class="alert alert-danger py-1 px-2 mb-0 w-100" style="display:none" role="alert"></div>
			</form>
			<?php } ?>
		</div>
		<div class="card-body table-responsive p-0" style="max-height:340px;overflow:auto;">
			<table class="table table-hover table-sm mb-0">
				<thead>
					<tr>
						<?php if($xdDotCanEdit): ?><th class="text-center" style="width:34px"><input type="checkbox" class="xd-bulk-all" data-form="xd-dot-mo-form" title="Chọn tất cả đợt"></th><?php endif; ?>
						<th>Đợt (ngày thanh toán)</th>
						<th class="text-center">Số GV</th>
						<th class="text-center">Số HV</th>
						<th class="text-right">Tổng tiền HV</th>
						<th>Trạng thái trên cổng GV</th>
						<?php if($xdDotCanEdit): ?><th>Thao tác</th><?php endif; ?>
					</tr>
				</thead>
				<tbody>
					<?php if(!empty($xd_loc_dot_mo_data)) { foreach($xd_loc_dot_mo_data as $dot) { $dotDate = (string)$dot['ngay_thanh_toan']; $dotOpen = !empty($dot['ngaymo']); ?>
					<tr>
						<?php if($xdDotCanEdit): ?><td class="text-center"><input type="checkbox" class="xd-bulk-item" form="xd-dot-mo-form" name="dates[]" value="<?=htmlspecialchars($dotDate, ENT_QUOTES, 'UTF-8')?>" aria-label="Chọn đợt <?=date('d/m/Y', strtotime($dotDate))?>"></td><?php endif; ?>
						<td><b><?=date('d/m/Y', strtotime($dotDate))?></b></td>
						<td class="text-center"><?=(int)$dot['so_gv']?></td>
						<td class="text-center"><?=(int)$dot['so_hv']?></td>
						<td class="text-right"><?=number_format((float)$dot['tong_tien'], 0, ',', '.')?></td>
						<td>
							<?php if($dotOpen) { ?>
							<span class="badge badge-success"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg> Đang mở – GV xem được</span>
							<span class="small text-muted ml-1"><?=date('d/m/Y H:i', (int)$dot['ngaymo'])?><?=$dot['user_mo'] !== '' ? ' · '.htmlspecialchars($dot['user_mo']) : ''?></span>
							<?php } else { ?>
							<span class="badge badge-secondary"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg> Đang đóng</span>
							<?php } ?>
						</td>
						<?php if($xdDotCanEdit): ?><td>
							<form method="post" action="index.php?com=xangdau&act=dotMoGiaoVien" class="d-inline">
								<input type="hidden" name="ret" value="<?=$xdPaidReturnUrl?>">
								<input type="hidden" name="dates[]" value="<?=htmlspecialchars($dotDate, ENT_QUOTES, 'UTF-8')?>">
								<input type="hidden" name="open" value="<?=$dotOpen ? '0' : '1'?>">
								<?php if($dotOpen) { ?>
								<button class="btn btn-sm btn-outline-secondary" type="submit"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px"><path d="M10.733 5.076a10.744 10.744 0 0 1 11.205 6.575 1 1 0 0 1 0 .696 10.747 10.747 0 0 1-1.444 2.49"/><path d="M14.084 14.158a3 3 0 0 1-4.242-4.242"/><path d="M17.479 17.499a10.75 10.75 0 0 1-15.417-5.151 1 1 0 0 1 0-.696 10.75 10.75 0 0 1 4.446-5.143"/><path d="m2 2 20 20"/></svg> Đóng</button>
								<?php } else { ?>
								<button class="btn btn-sm btn-success" type="submit"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="vertical-align:-3px"><path d="M2.062 12.348a1 1 0 0 1 0-.696 10.75 10.75 0 0 1 19.876 0 1 1 0 0 1 0 .696 10.75 10.75 0 0 1-19.876 0"/><circle cx="12" cy="12" r="3"/></svg> Mở kiểm tra</button>
								<?php } ?>
							</form>
						</td><?php endif; ?>
					</tr>
					<?php } } else { ?>
					<tr><td colspan="<?=$xdDotCanEdit?7:5?>" class="text-center text-muted">Chưa có đợt thanh toán học viên nào<?=(($xd_loc_paid_from ?? '') !== '' || ($xd_loc_paid_to ?? '') !== '') ? ' trong khoảng ngày đang lọc' : ''?>.</td></tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</div>

	<div class="card card-secondary card-outline text-sm">
		<div class="card-header"><h3 class="card-title">Giáo viên đã quyết toán / đã thanh toán</h3></div>
		<div class="card-body border-bottom">
			<form method="get" action="index.php" class="form-inline flex-wrap" style="gap:.5rem;">
				<input type="hidden" name="com" value="xangdau">
				<input type="hidden" name="act" value="locDaThanhToan">
				<label class="mb-0">Tên GV</label>
				<input class="form-control form-control-sm" type="text" name="keyword" placeholder="Nhập tên giáo viên" value="<?=htmlspecialchars($xd_loc_paid_keyword ?? '')?>" style="min-width:220px;">
				<label class="mr-2 mb-0">Ngày thanh toán từ</label>
				<input class="form-control form-control-sm mr-2" type="date" name="paid_from" value="<?=htmlspecialchars($xd_loc_paid_from ?? '')?>">
				<label class="mr-2 mb-0">đến</label>
				<input class="form-control form-control-sm mr-2" type="date" name="paid_to" value="<?=htmlspecialchars($xd_loc_paid_to ?? '')?>">
				<button class="btn btn-sm btn-primary mr-2" type="submit"><i class="fas fa-search mr-1"></i>Lọc</button>
				<a class="btn btn-sm btn-secondary" href="index.php?com=xangdau&act=locDaThanhToan">Bỏ lọc</a>
			</form>
			<div class="small text-muted mt-2">Danh sách tách theo từng ngày thanh toán. Có thể chọn cùng một ngày ở hai ô lọc để xem riêng ngày đó; thao tác hủy duyệt chỉ áp dụng cho giáo viên và ngày trên dòng được chọn.</div>
		</div>
		<div class="card-body border-top border-bottom bg-light text-sm">
			<?php if(xd_can_duyet() || xd_can_kiem_tra()) {
				$exportUrl = 'index.php?com=xangdau&act=xuatTongHopDaDuyet&keyword='.urlencode($xd_loc_paid_keyword ?? '').'&paid_from='.urlencode($xd_loc_paid_from ?? '').'&paid_to='.urlencode($xd_loc_paid_to ?? '');
			?>
			<a class="btn btn-sm btn-success" href="<?=$exportUrl?>" title="Xuất tổng hợp giáo viên đã quyết toán"><i class="fas fa-file-excel mr-1"></i>Xuất tổng hợp</a>
			<?php } ?>
		</div>
		<?php if(xd_can_duyet() && !empty($xd_loc_dathanhtoan_data)) { ?>
		<div class="card-body py-2 border-bottom">
			<form id="xd-paid-bulk-form" method="post" action="index.php?com=xangdau&act=huyDuyetGiaoVienChon" class="form-inline" style="gap:.5rem;" onsubmit="var m=document.getElementById('xd-paid-bulk-msg');if(!document.querySelector('[form=xd-paid-bulk-form]:checked')){m.textContent='Vui lòng tích chọn ít nhất một dòng cần bỏ duyệt.';m.style.display='block';return false;}m.style.display='none';return confirm('Hủy duyệt đúng các giáo viên/ngày thanh toán đã chọn? Những ngày khác được giữ nguyên.');">
				<input type="hidden" name="ret" value="<?=$xdPaidReturnUrl?>">
				<button class="btn btn-sm btn-danger" type="submit"><i class="fas fa-undo mr-1"></i>Bỏ duyệt các mục đã chọn</button>
				<span class="small text-muted">Mỗi dòng tương ứng một giáo viên và một ngày thanh toán.</span>
				<div id="xd-paid-bulk-msg" class="alert alert-danger py-1 px-2 mb-0 w-100" style="display:none" role="alert"></div>
			</form>
		</div>
		<?php } ?>
		<div class="card-body table-responsive p-0">
			<table class="table table-hover">
				<thead>
					<tr>
						<?php if(xd_can_duyet()): ?><th class="text-center" style="width:34px"><input type="checkbox" class="xd-bulk-all" data-form="xd-paid-bulk-form" title="Chọn tất cả đợt thanh toán"></th><?php endif; ?>
						<th>STT</th>
						<th>Giáo viên</th>
						<th class="text-center">Số HĐ đã quyết toán</th>
						<th class="text-center">Số HV đã thanh toán</th>
						<th class="text-right">Tổng tiền</th>
						<th>Ngày thanh toán</th>
						<th>Thao tác</th>
					</tr>
				</thead>
				<tbody>
					<?php if(!empty($xd_loc_dathanhtoan_data)) { $i = 0; foreach($xd_loc_dathanhtoan_data as $gv) { $i++; ?>
					<tr>
						<?php if(xd_can_duyet()): ?><td class="text-center">
							<?php if((int)$gv['so_bangke'] > 0): ?>
							<input type="checkbox" class="xd-bulk-item" form="xd-paid-bulk-form" name="rows[<?=$i?>][selected]" value="1" aria-label="Chọn <?=htmlspecialchars($gv['gv_hoten'], ENT_QUOTES, 'UTF-8')?> ngày <?=htmlspecialchars($gv['ngay_thanh_toan'], ENT_QUOTES, 'UTF-8')?>">
							<input type="hidden" form="xd-paid-bulk-form" name="rows[<?=$i?>][gv_key]" value="<?=htmlspecialchars($gv['gv_key'], ENT_QUOTES, 'UTF-8')?>">
							<input type="hidden" form="xd-paid-bulk-form" name="rows[<?=$i?>][payment_date]" value="<?=htmlspecialchars($gv['ngay_thanh_toan'], ENT_QUOTES, 'UTF-8')?>">
							<?php endif; ?>
						</td><?php endif; ?>
						<td><?=$i?></td>
						<td><?=htmlspecialchars($gv['gv_hoten'] !== '' ? $gv['gv_hoten'] : $gv['gv_key'])?></td>
						<td class="text-center"><?=(int)$gv['so_hd']?></td>
						<td class="text-center"><?=(int)$gv['so_hv']?></td>
						<td class="text-right"><?=number_format((float)$gv['tong_tien'], 0, ',', '.')?></td>
						<td><?=(!empty($gv['ngay_thanh_toan']) ? date('d/m/Y', strtotime($gv['ngay_thanh_toan'])) : '-')?><?php if(!empty($gv['ngay_thanh_toan']) && !empty($xd_loc_dot_mo_map[(string)$gv['ngay_thanh_toan']])) { ?> <span class="badge badge-success" title="Đợt đang mở kiểm tra trên cổng giáo viên">GV xem được</span><?php } ?></td>
						<td>
							<a class="btn btn-sm btn-info" href="index.php?com=xangdau&act=xemGiaoVien&paid=1&gv_key=<?=urlencode($gv['gv_key'])?>"><i class="fas fa-eye mr-1"></i>Xem bảng kê</a>
							<?php if(xd_can_duyet() || xd_can_kiem_tra()) { ?><a class="btn btn-sm btn-success ml-1" href="index.php?com=xangdau&act=xuatBangKeDaDuyetGiaoVien&gv_key=<?=urlencode($gv['gv_key'])?>"><i class="fas fa-file-excel mr-1"></i>Xuất Excel</a><?php } ?>
							<?php if(xd_can_duyet() && (int)$gv['so_bangke'] > 0) {
							?>
							<form method="post" action="index.php?com=xangdau&act=huyDuyetGiaoVien" class="d-inline ml-1" onsubmit="return confirm('Chỉ hủy duyệt cho giáo viên này trong ngày <?=htmlspecialchars(date('d/m/Y', strtotime($gv['ngay_thanh_toan'])))?>? Các ngày thanh toán khác sẽ được giữ nguyên.');">
								<input type="hidden" name="gv_key" value="<?=htmlspecialchars($gv['gv_key'], ENT_QUOTES, 'UTF-8')?>">
								<input type="hidden" name="payment_date" value="<?=htmlspecialchars($gv['ngay_thanh_toan'], ENT_QUOTES, 'UTF-8')?>">
								<input type="hidden" name="keyword" value="<?=htmlspecialchars($xd_loc_paid_keyword ?? '', ENT_QUOTES, 'UTF-8')?>">
								<input type="hidden" name="paid_from" value="<?=htmlspecialchars($xd_loc_paid_from ?? '', ENT_QUOTES, 'UTF-8')?>">
								<input type="hidden" name="paid_to" value="<?=htmlspecialchars($xd_loc_paid_to ?? '', ENT_QUOTES, 'UTF-8')?>">
								<button class="btn btn-sm btn-danger" type="submit" title="Chỉ hủy duyệt giao dịch của giáo viên này trong ngày thanh toán đang hiển thị"><i class="fas fa-undo mr-1"></i>Hủy ngày này</button>
							</form>
							<?php } ?>
						</td>
					</tr>
					<?php } } else { ?>
					<tr><td colspan="<?=xd_can_duyet()?8:7?>" class="text-center text-muted">Chưa có giáo viên nào đã thanh toán.</td></tr>
					<?php } ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
<script src="assets/js/xangdau-bulk.js?v=<?=@filemtime(__DIR__.'/../../../assets/js/xangdau-bulk.js')?>"></script>
