<?php
if(!defined('SOURCES')) die("Error");
$opsRows = isset($ops_rows) ? $ops_rows : array();
$opsCom = htmlspecialchars($ops_config['com']);
$opsUndoId = isset($ops_undo_id) ? (int)$ops_undo_id : 0;
$opsIcon = function($path) { return '<svg class="mr-1" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false" style="vertical-align:-2px">'.$path.'</svg>'; };
?>
<section class="content-header text-sm">
	<div class="container-fluid clearfix">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item"><a href="index.php?com=<?=$opsCom?>"><?=htmlspecialchars($ops_config['title'])?></a></li>
			<li class="breadcrumb-item active">Nhật ký thao tác</li>
		</ol>
	</div>
</section>
<section class="content">
	<div class="card card-secondary card-outline text-sm">
		<div class="card-header">
			<h3 class="card-title"><?=$opsIcon('<path d="M15 12h-5M15 8h-5M19 17V5a2 2 0 0 0-2-2H4"/><path d="M8 21h12a2 2 0 0 0 2-2v-1a1 1 0 0 0-1-1H11a1 1 0 0 0-1 1v1a2 2 0 1 1-4 0V5a2 2 0 1 0-4 0v2a1 1 0 0 0 1 1h3"/>')?><strong>Nhật ký thao tác · <?=htmlspecialchars($ops_config['title'])?></strong> <span class="badge badge-secondary"><?=number_format(count($opsRows))?></span></h3>
			<div class="card-tools"><a href="index.php?com=<?=$opsCom?>&amp;act=backup" class="btn btn-sm btn-outline-info"><?=$opsIcon('<ellipse cx="12" cy="5" rx="9" ry="3"/><path d="M3 5v14a9 3 0 0 0 18 0V5"/><path d="M3 12a9 3 0 0 0 18 0"/>')?>Sao lưu &amp; khôi phục</a></div>
		</div>
		<div class="card-body pb-0">
			<form method="get" class="form-inline mb-0">
				<input type="hidden" name="com" value="<?=$opsCom?>"><input type="hidden" name="act" value="audit">
				<input type="text" name="keyword" class="form-control form-control-sm mr-2 mb-1" placeholder="Chi tiết / người dùng" value="<?=htmlspecialchars((string)($_GET['keyword'] ?? ''))?>">
				<select name="flt_action" class="form-control form-control-sm mr-2 mb-1">
					<option value="">— Hành động —</option>
					<?php foreach((isset($ops_actions) ? $ops_actions : array()) as $a): ?><option value="<?=htmlspecialchars($a)?>" <?=(($_GET['flt_action'] ?? '') === $a) ? 'selected' : ''?>><?=htmlspecialchars($a)?></option><?php endforeach; ?>
				</select>
				<select name="flt_entity" class="form-control form-control-sm mr-2 mb-1">
					<option value="">— Đối tượng —</option>
					<?php foreach((isset($ops_entities) ? $ops_entities : array()) as $e): ?><option value="<?=htmlspecialchars($e)?>" <?=(($_GET['flt_entity'] ?? '') === $e) ? 'selected' : ''?>><?=htmlspecialchars($e)?></option><?php endforeach; ?>
				</select>
				<button class="btn btn-sm bg-gradient-primary mb-1 mr-2"><?=$opsIcon('<path d="M10 20a1 1 0 0 0 .553.895l2 1A1 1 0 0 0 14 21v-7a2 2 0 0 1 .517-1.341L21.74 4.67A1 1 0 0 0 21 3H3a1 1 0 0 0-.742 1.67l7.225 7.989A2 2 0 0 1 10 14z"/>')?>Lọc</button>
				<a href="index.php?com=<?=$opsCom?>&amp;act=audit" class="btn btn-sm btn-outline-secondary mb-1">Xóa lọc</a>
			</form>
		</div>
		<div class="card-body p-0 table-responsive">
			<table class="table table-hover table-sm mb-0">
				<thead><tr><th>Thời gian</th><th>Hành động</th><th>Chi tiết</th><th>Người dùng</th><th>IP</th></tr></thead>
				<tbody>
				<?php if($opsRows): foreach($opsRows as $r): ?>
					<tr>
						<td class="text-nowrap"><?=$r['ngaytao'] ? date('d/m/Y H:i', (int)$r['ngaytao']) : '—'?></td>
						<td><span class="badge badge-light border"><?=htmlspecialchars($r['action'])?></span>
							<div class="text-muted small"><?=htmlspecialchars($r['entity'])?><?=((int)$r['affected']) ? ' · '.(int)$r['affected'].' dòng' : ''?></div></td>
						<td class="small" style="max-width:520px;overflow-wrap:anywhere;">
							<?=htmlspecialchars($r['detail'] ?: '—')?>
							<?php if($opsUndoId > 0 && (int)$r['id'] === $opsUndoId): ?>
								<form method="post" action="index.php?com=<?=$opsCom?>&amp;act=auditUndoRestore" class="mt-1" onsubmit="return confirm('Hoàn tác lần khôi phục này? Thay đổi kể từ lần khôi phục sẽ bị ghi đè. Hệ thống sẽ sao lưu hiện trạng trước khi hoàn tác.');">
									<input type="hidden" name="_csrf" value="<?=htmlspecialchars(admin_csrf_token())?>">
									<input type="hidden" name="audit_id" value="<?=(int)$r['id']?>">
									<button type="submit" class="btn btn-xs btn-outline-danger"><?=$opsIcon('<path d="M3 10h12a5 5 0 0 1 0 10h-2M7 6l-4 4 4 4"/>')?>Hoàn tác</button>
								</form>
							<?php endif; ?>
						</td>
						<td class="small"><?=htmlspecialchars($r['user'] ?: '—')?></td>
						<td class="small text-muted"><?=htmlspecialchars($r['ip'] ?: '—')?></td>
					</tr>
				<?php endforeach; else: ?>
					<tr><td colspan="5" class="text-center text-muted py-4">Chưa có thao tác nào được ghi nhận.</td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
