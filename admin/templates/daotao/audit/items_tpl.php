<?php if(!defined('SOURCES')) die("Error"); $rows = isset($dt_audit_rows)?$dt_audit_rows:array(); ?>
<section class="content-header text-sm">
	<div class="container-fluid">
		<ol class="breadcrumb float-sm-left">
			<li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li>
			<li class="breadcrumb-item"><a href="index.php?com=daotao&act=dashboard">Đào tạo</a></li>
			<li class="breadcrumb-item active">Nhật ký thao tác</li>
		</ol>
	</div>
</section>
<section class="content">
	<div class="card card-secondary card-outline text-sm">
		<div class="card-header">
			<h3 class="card-title"><strong>Nhật ký thao tác</strong> <span class="dt-count"><?=number_format(count($rows))?></span></h3>
		</div>
		<div class="card-body pb-0">
			<form method="get" class="form-inline mb-0">
				<input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="audit">
				<input type="text" name="keyword" class="form-control form-control-sm mr-2 mb-1" placeholder="Chi tiết / người dùng" value="<?=isset($_REQUEST['keyword'])?htmlspecialchars($_REQUEST['keyword']):''?>">
				<select name="flt_action" class="form-control form-control-sm mr-2 mb-1">
					<option value="">— Hành động —</option>
					<?php foreach((isset($dt_audit_actions)?$dt_audit_actions:array()) as $a): ?><option value="<?=htmlspecialchars($a)?>" <?=(isset($_REQUEST['flt_action'])&&$_REQUEST['flt_action']==$a)?'selected':''?>><?=htmlspecialchars($a)?></option><?php endforeach; ?>
				</select>
				<select name="flt_entity" class="form-control form-control-sm mr-2 mb-1">
					<option value="">— Đối tượng —</option>
					<?php foreach((isset($dt_audit_entities)?$dt_audit_entities:array()) as $e): ?><option value="<?=htmlspecialchars($e)?>" <?=(isset($_REQUEST['flt_entity'])&&$_REQUEST['flt_entity']==$e)?'selected':''?>><?=htmlspecialchars($e)?></option><?php endforeach; ?>
				</select>
				<button class="btn btn-sm bg-gradient-primary mb-1 mr-2">Lọc</button>
				<a href="index.php?com=daotao&act=audit" class="btn btn-sm btn-outline-secondary mb-1">Xóa lọc</a>
			</form>
		</div>
		<div class="card-body p-0">
			<table class="table dt-list table-hover mb-0">
				<thead><tr><th>Thời gian</th><th>Hành động</th><th>Chi tiết</th><th>Người dùng</th><th>IP</th></tr></thead>
				<tbody>
				<?php if(!empty($rows)): foreach($rows as $r): ?>
					<tr>
						<td class="dt-sub"><i class="far fa-clock"></i><?=$r['ngaytao'] ? date('d/m/Y H:i', (int)$r['ngaytao']) : '—'?></td>
						<td><span class="dt-tag"><?=htmlspecialchars($r['action'])?></span>
							<div class="dt-sub"><?=htmlspecialchars($r['entity'])?><?=((int)$r['affected'])?' · '.(int)$r['affected'].' dòng':''?></div></td>
						<td class="dt-sub" style="max-width:420px;overflow-wrap:anywhere;">
							<?=htmlspecialchars($r['detail'] ?: '—')?>
							<?php if((int)$r['id'] === ($dt_audit_undo_id ?? 0)): ?>
								<form method="post" action="index.php?com=daotao&amp;act=auditUndoRestore" class="mt-1" onsubmit="return confirm('Hoàn tác lần khôi phục này? Các thay đổi trên những bảng liên quan kể từ lần khôi phục sẽ bị ghi đè. Hệ thống sẽ sao lưu hiện trạng trước khi hoàn tác.');">
									<input type="hidden" name="_csrf" value="<?=htmlspecialchars(admin_csrf_token())?>">
									<input type="hidden" name="audit_id" value="<?=(int)$r['id']?>">
									<button type="submit" class="btn btn-xs btn-outline-danger"><svg class="mr-1" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 10h12a5 5 0 0 1 0 10h-2M7 6l-4 4 4 4"/></svg>Hoàn tác</button>
								</form>
							<?php endif; ?>
						</td>
						<td class="dt-sub"><?=htmlspecialchars($r['user'] ?: '—')?></td>
						<td class="dt-sub"><?=htmlspecialchars($r['ip'] ?: '—')?></td>
					</tr>
				<?php endforeach; else: ?>
					<tr><td colspan="5"><div class="dt-empty-box"><i class="fas fa-clipboard-list"></i> Chưa có thao tác nào được ghi nhận.</div></td></tr>
				<?php endif; ?>
				</tbody>
			</table>
		</div>
	</div>
</section>
