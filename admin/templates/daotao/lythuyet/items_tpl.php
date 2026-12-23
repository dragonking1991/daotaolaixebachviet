<?php if(!defined('SOURCES')) die("Error"); ?>
<?php $is_check = (isset($lt_mode) && $lt_mode === 'check'); ?>
<?php $lt_ret_q = array('com'=>'daotao','act'=>'lythuyet'); foreach(array('id_khoa','keyword','trang_thai','du_lieu','gv','tu_ngay','den_ngay','p') as $__k) if(isset($_REQUEST[$__k]) && $_REQUEST[$__k] !== '') $lt_ret_q[$__k] = $_REQUEST[$__k]; $__inc = isset($_GET['ret']) ? rawurldecode((string)$_GET['ret']) : ''; $lt_ret = (strpos($__inc, 'index.php?com=daotao') === 0) ? rawurlencode($__inc) : rawurlencode('index.php?'.http_build_query($lt_ret_q)); ?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item active">Lý thuyết</li>
		</ol>
	</div>
</section>
<section class="content">
	<div class="card card-primary card-outline text-sm">
		<div class="card-header">
			<h3 class="card-title"><strong>Kết quả các môn lý thuyết theo hạng</strong> <span class="dt-count"><?=number_format((int)$total_items)?></span></h3>
			<div class="card-tools"><?php if(dt_can('lythuyet','edit')): ?><button type="submit" form="dt-module-lythuyet" onclick="return confirm('Đánh dấu Đạt các môn lý thuyết cần thiết theo hạng cho học viên đã chọn?')" class="btn btn-sm bg-gradient-success"><i class="fas fa-check mr-1"></i>Đạt mục đã chọn</button> <a href="index.php?com=daotao&act=crudEdit&entity=lythuyet" class="btn btn-sm bg-gradient-primary"><i class="fas fa-plus mr-1"></i>Thêm kết quả</a> <?php endif; ?><?php if(dt_can('lythuyet','delete')): ?><button type="submit" form="dt-module-lythuyet" formaction="index.php?com=daotao&act=moduleDeleteSelected" onclick="return confirm('Xóa kết quả lý thuyết của các học viên đã chọn?')" class="btn btn-sm bg-gradient-danger"><i class="fas fa-trash mr-1"></i>Xóa mục đã chọn</button> <?php endif; ?><?php if(dt_can('lythuyet','import')): ?><a href="index.php?com=daotao&act=uploadLythuyet<?=$id_khoa_sel?'&id_khoa='.$id_khoa_sel:''?>" class="btn btn-sm bg-gradient-success"><i class="fas fa-upload mr-1"></i>Import môn</a> <?php endif; ?><?php if(dt_can('lythuyet','export')): ?>			<a href="<?=dt_export_link('exportLythuyet', array('id_khoa','keyword','trang_thai','du_lieu','gv','tu_ngay','den_ngay'))?>" class="btn btn-sm bg-gradient-info"><i class="fas fa-file-excel mr-1"></i>Xuất Excel</a> <?php endif; ?></div>
		</div>
		<div class="card-body">
			<?php if(dt_can('lythuyet','edit') || dt_can('lythuyet','delete')): ?><form id="dt-module-lythuyet" method="post" action="index.php?com=daotao&act=modulePassSelected"><input type="hidden" name="entity" value="lythuyet"><input type="hidden" name="id_khoa" value="<?=(int)$id_khoa_sel?>"><input type="hidden" name="ret" value="<?=$lt_ret?>"></form><?php endif; ?>
			<?php if(dt_can('lythuyet','edit')): ?>
			<form method="post" action="index.php?com=daotao&act=saveLythuyetOnlineUrl" class="form-inline mb-3">
				<label for="lythuyet-online-url" class="mr-2 font-weight-bold">Link lý thuyết online (mở tab mới)</label>
				<input id="lythuyet-online-url" type="url" name="lythuyet_online_url" class="form-control form-control-sm mr-2" style="min-width:420px" placeholder="Để trống = dùng link mặc định" value="<?=htmlspecialchars(dt_setting_get('lythuyet_online_url', ''), ENT_QUOTES, 'UTF-8')?>">
				<button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-save mr-1"></i>Lưu link</button>
			</form>
			<?php endif; ?>
			<form method="get" class="form-inline mb-2">
				<input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="lythuyet">
				<select name="id_khoa" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
					<option value="0">— Chọn khóa —</option>
					<?php foreach($ds_khoa as $k): ?><option value="<?=$k['id']?>" <?=$id_khoa_sel==$k['id']?'selected':''?>><?=htmlspecialchars(course_option_label($k))?></option><?php endforeach; ?>
				</select>
				<input type="text" name="keyword" class="form-control form-control-sm mr-2" placeholder="Tên / CCCD / Mã HV" value="<?=isset($_REQUEST['keyword'])?htmlspecialchars($_REQUEST['keyword']):''?>">
				<input type="text" name="gv" class="form-control form-control-sm mr-2" placeholder="Giáo viên" value="<?=isset($_REQUEST['gv'])?htmlspecialchars($_REQUEST['gv']):''?>">
				<select name="trang_thai" class="form-control form-control-sm mr-2">
					<option value="">— Trạng thái —</option>
					<option value="dat" <?=(isset($_REQUEST['trang_thai'])&&$_REQUEST['trang_thai']=='dat')?'selected':''?>>Đạt đủ môn lý thuyết theo hạng</option>
					<option value="chua" <?=(isset($_REQUEST['trang_thai'])&&$_REQUEST['trang_thai']=='chua')?'selected':''?>>Chưa đủ</option>
				</select>
				<select name="du_lieu" class="form-control form-control-sm mr-2">
					<option value="co" <?=($du_lieu_filter==='co')?'selected':''?>>Có kết quả lý thuyết</option>
					<option value="tat_ca" <?=($du_lieu_filter==='tat_ca')?'selected':''?>>Tất cả học viên</option>
					<option value="chua" <?=($du_lieu_filter==='chua')?'selected':''?>>Chưa có kết quả lý thuyết</option>
				</select>
				<input type="date" name="tu_ngay" class="form-control form-control-sm mr-1" title="Từ ngày nhập/cập nhật kết quả" value="<?=isset($_REQUEST['tu_ngay'])?htmlspecialchars($_REQUEST['tu_ngay']):''?>">
				<input type="date" name="den_ngay" class="form-control form-control-sm mr-2" title="Đến ngày nhập/cập nhật kết quả" value="<?=isset($_REQUEST['den_ngay'])?htmlspecialchars($_REQUEST['den_ngay']):''?>">
				<button class="btn btn-sm bg-gradient-primary">Lọc</button>
			</form>
			<?php if($id_khoa_sel && dt_can('lythuyet','edit')): ?>
			<?php $ltParts = json_decode(dt_setting_get('lt_parts_'.(int)$id_khoa_sel, '{}'), true) ?: array(); ?>
			<form method="post" action="index.php?com=daotao&act=saveLythuyetHours" class="border-top border-bottom py-3 mb-3">
				<input type="hidden" name="id_khoa" value="<?=(int)$id_khoa_sel?>">
				<h6 class="font-weight-bold d-flex align-items-center"><svg class="mr-1" xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>Giờ LT của khóa đang chọn (theo hệ thống LT online)</h6>
				<p class="small text-muted mb-2">Tiến độ = (Xem × bài hoàn thành/tổng bài + Ôn luyện × % + Kiểm tra × %) / tổng giờ. Đạt khi ≥ 70%. Để trống = mặc định.</p>
				<div class="table-responsive">
					<table class="table table-sm table-bordered mb-2" style="max-width:760px">
						<thead class="thead-light"><tr><th>Môn</th><th>Xem giáo trình</th><th>Ôn luyện</th><th>Kiểm tra</th><th class="text-right">Tổng</th></tr></thead>
						<tbody>
						<?php foreach(dt_lythuyet_parts_default() as $mon => $def): $cur = dt_lythuyet_parts($mon, (int)$id_khoa_sel); $saved = $ltParts[$mon] ?? null; ?>
						<tr>
							<td class="align-middle"><?=htmlspecialchars(dt_mon_lythuyet()[$mon])?></td>
							<?php foreach(array('xem' => 'Xem giáo trình', 'on' => 'Ôn luyện', 'kt' => 'Kiểm tra') as $key => $keyLabel): $i = array_search($key, array('xem', 'on', 'kt'), true); ?>
							<td><input type="number" name="lt_parts[<?=$mon?>][<?=$key?>]" class="form-control form-control-sm" min="0" step="0.01" aria-label="<?=htmlspecialchars(dt_mon_lythuyet()[$mon].' – '.$keyLabel)?>" placeholder="<?=(float)$def[$i]?>" value="<?=is_array($saved) ? htmlspecialchars((string)(float)$saved[$i]) : ''?>"></td>
							<?php endforeach; ?>
							<td class="align-middle text-right"><?=(float)array_sum($cur)?> giờ</td>
						</tr>
						<?php endforeach; ?>
						</tbody>
					</table>
				</div>
				<button class="btn btn-sm btn-primary" type="submit"><i class="fas fa-save mr-1"></i>Lưu giờ LT</button>
			</form>
			<?php endif; ?>
			<div class="dt-stats mb-2">
				<div class="dt-stat is-green"><div class="dt-stat-label">Đạt đủ các môn lý thuyết theo hạng</div><div class="dt-stat-num"><?=(int)$module_stats['dat']?></div></div>
				<div class="dt-stat is-red"><div class="dt-stat-label">Chưa đạt đủ các môn lý thuyết theo hạng</div><div class="dt-stat-num"><?=(int)$module_stats['chua']?></div></div>
				<?php foreach($module_stats['mon'] as $__mk => $__mstat): ?>
				<div class="dt-stat is-blue"><div class="dt-stat-label"><?=htmlspecialchars($__mstat['label'])?></div><div class="dt-stat-num"><?=(int)$__mstat['dat']?> <small class="text-muted">Đạt</small> / <?=(int)$__mstat['chua']?> <small class="text-muted">Chưa đạt</small></div></div>
				<?php endforeach; ?>
			</div>
			<?php if(!$id_khoa_sel && empty($items)): ?>
			<div class="alert alert-info mb-0">Chọn khóa để xem kết quả các môn lý thuyết theo hạng, hoặc nhập CCCD/tên để tra cứu toàn bộ khóa.</div>
			<?php else: ?>
			<?php if($is_check): ?>
			<div class="alert alert-warning py-1 mb-2"><i class="fas fa-info-circle mr-1"></i>Khóa nâng hạng: tích chọn các môn <strong>Đạt</strong> rồi bấm <strong>Lưu</strong>. Có thể dùng nút “Đạt toàn bộ học viên”.</div>
			<form method="post" action="index.php?com=daotao&act=saveLythuyetCheck&id_khoa=<?=$id_khoa_sel?>">
			<div class="mb-2">
				<button type="submit" class="btn btn-sm bg-gradient-success"><i class="fas fa-save mr-1"></i>Lưu kết quả</button>
				<button type="submit" name="dat_all" value="1" class="btn btn-sm bg-gradient-warning" onclick="return confirm('Đánh dấu ĐẠT toàn bộ 4 môn cho TẤT CẢ học viên?')"><i class="fas fa-check-double mr-1"></i>Đạt toàn bộ học viên</button>
			</div>
			<?php endif; ?>
			<div class="table-responsive">
			<table class="table dt-list dt-lythuyet-list table-hover mb-0">
				<thead><tr><th class="text-center" style="width:34px"><?php if(dt_can('lythuyet','edit') || dt_can('lythuyet','delete')): ?><input type="checkbox" class="dt-bulk-all" data-form="dt-module-lythuyet" title="Chọn tất cả"><?php endif; ?></th><th>Học viên</th><th>Kết quả các môn bắt buộc (gồm mô phỏng)</th><th class="text-center">Tổng kết LT</th></tr></thead>
				<tbody>
					<?php if(!empty($items)): foreach($items as $it): $hv=$it['hv']; $soDat=0; $tongMon=count($it['ds_mon']); ?>
					<tr>
						<td class="text-center"><?php if(dt_can('lythuyet','edit') || dt_can('lythuyet','delete')): ?><input type="checkbox" class="dt-bulk-item" form="dt-module-lythuyet" name="ids[]" value="<?=(int)$hv['id']?>"><?php endif; ?></td>
						<td>
							<div class="dt-title"><?=htmlspecialchars($hv['hoten'] ?: '—')?></div>
							<div class="dt-sub"><i class="fas fa-id-card"></i><?=htmlspecialchars($hv['cccd'] ?: '—')?></div>
							<div class="dt-sub"><i class="fas fa-chalkboard-teacher"></i><?=htmlspecialchars(!empty($hv['gv_hoten']) ? $hv['gv_hoten'] : '—')?></div>
						</td>
						<td>
							<div class="dt-ly-modules">
								<?php foreach($it['ds_mon'] as $mk=>$lbl): $m=isset($it['mon'][$mk])?$it['mon'][$mk]:null; if($m && (int)$m['dat']===1) $soDat++; ?>
								<?php if($is_check): ?>
								<label class="dt-ly-module dt-ly-check<?=(!$m || (int)$m['dat']!==1)?' is-chuadat':''?>" style="display:inline-flex;align-items:center;gap:4px;margin-right:10px;">
									<input type="checkbox" name="check[<?=htmlspecialchars($hv['cccd'])?>][<?=$mk?>]" value="1" <?=($m && (int)$m['dat']===1)?'checked':''?>>
									<span class="dt-ly-label"><?=htmlspecialchars($lbl)?></span>
								</label>
								<?php else: ?>
								<div class="dt-ly-module<?=(!$m || (int)$m['dat']!==1)?' is-chuadat':''?>">
									<span class="dt-ly-label"><?=htmlspecialchars($lbl)?></span>
									<?php if(!$m): ?>
										<a class="dt-ly-add text-danger" href="index.php?com=daotao&amp;act=crudEdit&amp;entity=lythuyet&amp;id_khoa=<?=(int)$hv['id_khoa']?>&amp;cccd=<?=urlencode($hv['cccd'])?>&amp;mon=<?=urlencode($mk)?>&amp;ret=<?=$lt_ret?>" title="Chưa có dữ liệu — bấm để thêm"><i class="fas fa-plus"></i> Chưa có</a>
									<?php elseif(!empty($m['standalone'])): ?>
										<span class="dt-ly-val"><a href="index.php?com=daotao&act=mophong&id_khoa=<?=(int)$hv['id_khoa']?>&keyword=<?=urlencode($hv['cccd'])?>" title="Tiến độ mô phỏng <?=htmlspecialchars($m['tien_do'])?>% — xem mô phỏng"><span class="badge badge-<?=$m['dat']?'success':'danger'?>"><?=$m['dat']?'Đạt':'Chưa đạt'?></span></a></span>
									<?php else: ?>
										<span class="dt-ly-val">
											<a href="index.php?com=daotao&act=crudEdit&entity=lythuyet&id=<?=$m['id']?>&ret=<?=$lt_ret?>" title="TĐ <?=htmlspecialchars($m['tien_do'])?><?=$mk==='mophong'?'%':''?> / Điểm <?=htmlspecialchars($m['diem_kt'])?> — bấm để sửa"><?php $kt=($m['trang_thai'] ?? '')==='chua_dat_kt'; ?><span class="badge badge-<?=$m['dat']?'success':($kt?'warning':'danger')?>"><?=$m['dat']?'Đạt':($kt?'Chưa đạt KT':'Chưa đạt')?></span></a>
											<a href="index.php?com=daotao&act=crudDelete&entity=lythuyet&id=<?=$m['id']?>&ret=<?=$lt_ret?>" onclick="return confirm('Xóa kết quả môn này?')" class="text-danger dt-ly-del" title="Xóa"><i class="fas fa-times"></i></a>
										</span>
									<?php endif; ?>
								</div>
								<?php endif; ?>
								<?php endforeach; ?>
							</div>
						</td>
						<td class="text-center">
							<div class="dt-summary-score"><?=$soDat?>/<?=$tongMon?></div>
							<?php if($soDat>=$tongMon): ?><span class="badge badge-success">Đạt lý thuyết</span><?php else: ?><span class="badge badge-danger">Chưa đủ</span><?php endif; ?>
						</td>
					</tr>
					<?php endforeach; else: ?>
					<tr><td colspan="4" class="text-center text-muted p-3"><?php if($du_lieu_filter==='co'): ?>Chưa có học viên có kết quả lý thuyết. Chọn “Tất cả học viên” để xem roster.<?php elseif($du_lieu_filter==='chua'): ?>Không có học viên nào chưa có kết quả lý thuyết.<?php else: ?>Chưa có học viên trong khóa này.<?php endif; ?></td></tr>
					<?php endif; ?>
				</tbody>
			</table>
			</div>
			<?php if($is_check): ?>
			<div class="mt-2"><button type="submit" class="btn btn-sm bg-gradient-success"><i class="fas fa-save mr-1"></i>Lưu kết quả</button></div>
			</form>
			<?php endif; ?>
			<?php endif; ?>
		</div>
	</div>
</section>
<style>.dt-ly-module.is-chuadat{background:#fff0f0;border-color:#fde2e2;} .dt-ly-module.is-chuadat .dt-ly-label{color:#c0392b;}</style>
