<?php
if(!defined('SOURCES')) die("Error");
$opsRows = isset($ops_rows) ? $ops_rows : array();
$opsCom = htmlspecialchars($ops_config['com']);
$opsIcon = function($path) { return '<svg class="mr-1" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="vertical-align:-2px">'.$path.'</svg>'; };
$opsSize = function($b) { $b = (int)$b; if($b < 1024) return $b.' B'; if($b < 1048576) return number_format($b / 1024, 1).' KB'; return number_format($b / 1048576, 2).' MB'; };
$opsKind = function($name) {
	if(preg_match('/_pre_undo_restore_/', $name)) return 'Trước hoàn tác';
	if(preg_match('/_pre_restore_/', $name)) return 'Trước khôi phục';
	if(preg_match('/_manual_/', $name)) return 'Thủ công';
	return 'Tự động';
};
$opsToken = htmlspecialchars(admin_csrf_token());
?>
<section class="content-header text-sm">
	<div class="container-fluid clearfix">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item"><a href="index.php?com=<?=$opsCom?>"><?=htmlspecialchars($ops_config['title'])?></a></li>
			<li class="breadcrumb-item active">Sao lưu &amp; khôi phục</li>
		</ol>
	</div>
</section>
<section class="content">
	<div class="card card-info card-outline text-sm">
		<div class="card-header">
			<h3 class="card-title"><?=$opsIcon('<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>')?><strong>Sao lưu · <?=htmlspecialchars($ops_config['title'])?></strong> <span class="badge badge-info"><?=number_format(count($opsRows))?></span></h3>
			<div class="card-tools">
				<a href="index.php?com=<?=$opsCom?>&amp;act=audit" class="btn btn-sm btn-outline-secondary mr-1"><?=$opsIcon('<path d="M15 12h-5M15 8h-5M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/>')?>Nhật ký thao tác</a>
				<form method="post" action="index.php?com=<?=$opsCom?>&amp;act=backupCreate" style="display:inline-block;margin:0">
					<input type="hidden" name="_csrf" value="<?=$opsToken?>">
					<button type="submit" class="btn btn-sm bg-gradient-primary"><?=$opsIcon('<path d="M12 5v14M5 12h14"/>')?>Tạo bản sao lưu</button>
				</form>
			</div>
		</div>
		<div class="card-body p-2">
			<p class="text-muted mb-2">Hệ thống tự sao lưu trước mỗi lần xóa, import hoặc duyệt/thanh toán. Giữ 30 bản gần nhất và riêng 10 bản chụp trước khôi phục. Khôi phục sẽ <b>ghi đè</b> dữ liệu hiện tại của mục này (đã tự sao lưu hiện trạng trước khi khôi phục, có thể Hoàn tác trong Nhật ký thao tác).</p>
		</div>
		<div class="card-body p-0 table-responsive">
			<table class="table table-hover table-sm mb-0">
				<thead><tr><th>Tên file</th><th>Loại</th><th>Dung lượng</th><th>Thời gian</th><th class="text-right">Hành động</th></tr></thead>
				<tbody>
				<?php if($opsRows): foreach($opsRows as $r): ?>
					<tr>
						<td style="overflow-wrap:anywhere;"><?=$opsIcon('<path d="M15 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V7Z"/><path d="M14 2v4a2 2 0 0 0 2 2h4"/>')?><?=htmlspecialchars($r['name'])?></td>
						<td class="small"><?=$opsKind($r['name'])?></td>
						<td class="small text-nowrap"><?=$opsSize($r['size'])?></td>
						<td class="small text-nowrap"><?=date('d/m/Y H:i:s', (int)$r['time'])?></td>
						<td class="text-right text-nowrap">
							<a href="index.php?com=<?=$opsCom?>&amp;act=backupDownload&amp;file=<?=urlencode($r['name'])?>" class="btn btn-xs bg-gradient-secondary" title="Tải về"><?=$opsIcon('<path d="M12 15V3M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5"/>')?>Tải</a>
							<form method="post" action="index.php?com=<?=$opsCom?>&amp;act=backupRestore" style="display:inline-block;margin:0" onsubmit="return confirm('Khôi phục từ file này? Dữ liệu hiện tại của mục sẽ bị ghi đè (hệ thống sẽ sao lưu hiện trạng trước).');">
								<input type="hidden" name="_csrf" value="<?=$opsToken?>">
								<input type="hidden" name="file" value="<?=htmlspecialchars($r['name'])?>">
								<button type="submit" class="btn btn-xs bg-gradient-warning"><?=$opsIcon('<path d="M3 12a9 9 0 1 0 9-9 9.75 9.75 0 0 0-6.74 2.74L3 8"/><path d="M3 3v5h5"/>')?>Khôi phục</button>
							</form>
						</td>
					</tr>
				<?php endforeach; else: ?>
					<tr><td colspan="5" class="text-center text-muted py-4">Chưa có file sao lưu nào.</td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
