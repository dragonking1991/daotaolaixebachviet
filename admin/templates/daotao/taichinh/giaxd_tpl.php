<?php if(!defined('SOURCES')) die('Error');
    $gxMoney = function($value) { return (float)$value > 0 ? number_format((float)$value, 0, ',', '.') : '—'; };
    $gxCanEdit = dt_can('taichinh', 'edit');
?>
<section class="content-header text-sm"><div class="container-fluid"><ol class="breadcrumb float-sm-left"><li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li><li class="breadcrumb-item"><a href="index.php?com=daotao&amp;act=taichinh">Tài chính</a></li><li class="breadcrumb-item active">Giá xăng dầu theo ngày</li></ol></div></section>
<section class="content">
<div class="card card-primary card-outline text-sm">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-gas-pump mr-1" aria-hidden="true"></i><strong>Giá xăng dầu theo ngày</strong> <span class="dt-count"><?=count($gia_xd_rows)?></span></h3>
        <div class="card-tools"><a class="btn btn-sm btn-outline-secondary" href="index.php?com=daotao&amp;act=taichinh"><i class="fas fa-arrow-left mr-1" aria-hidden="true"></i>Về tài chính</a></div></div>
    <div class="card-body">
        <div class="alert alert-info py-2"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Kế toán nhập giá xăng / dầu hằng ngày. Khi thanh toán, hệ thống lấy <strong>bình quân các ngày đã nhập từ ngày khai giảng đến ngày mãn khóa</strong> của khóa (tạm ứng: từ khai giảng đến ngày tạm ứng), không cần nhập X1/D1, X2/D2. Khóa chưa có giá ngày nào trong khoảng đó thì vẫn dùng X1/D1, X2/D2 như cũ. Giá không đổi nhiều ngày: nhập Từ ngày → Đến ngày một lần.</div>
        <?php if($gxCanEdit): ?>
        <form method="post" action="index.php?com=daotao&amp;act=saveGiaXd" class="form-row align-items-end mb-3">
            <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['dt_finance_csrf'] ?? '')?>">
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="gx-ngay"><i class="fas fa-calendar-day mr-1" aria-hidden="true"></i>Từ ngày</label><input id="gx-ngay" required type="date" name="ngay" value="<?=date('Y-m-d')?>" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="gx-den"><i class="fas fa-calendar-week mr-1" aria-hidden="true"></i>Đến ngày <span class="text-muted">(tùy chọn)</span></label><input id="gx-den" type="date" name="den_ngay" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="gx-xang"><i class="fas fa-gas-pump mr-1" aria-hidden="true"></i>Giá xăng (đ/lít)</label><input id="gx-xang" type="number" min="0" max="999999" step="1" name="gia_xang" class="form-control form-control-sm" placeholder="VD 23500"></div>
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="gx-dau"><i class="fas fa-oil-can mr-1" aria-hidden="true"></i>Giá dầu (đ/lít)</label><input id="gx-dau" type="number" min="0" max="999999" step="1" name="gia_dau" class="form-control form-control-sm" placeholder="VD 20500"></div>
            <div class="col-12 col-md-2 form-group mb-2"><button class="btn btn-sm bg-gradient-success btn-block"><i class="fas fa-save mr-1" aria-hidden="true"></i>Lưu giá</button></div>
            <small class="col-12 text-muted">Lưu lại cùng ngày sẽ ghi đè giá cũ. Tối đa 92 ngày mỗi lần.</small>
        </form>
        <?php endif; ?>
        <div class="table-responsive"><table class="table table-sm table-hover dt-list">
            <thead><tr><th>Ngày</th><th class="text-right">Giá xăng</th><th class="text-right">Giá dầu</th><th>Người nhập</th><?php if($gxCanEdit): ?><th class="text-right">Thao tác</th><?php endif; ?></tr></thead>
            <tbody>
            <?php if(!$gia_xd_rows): ?><tr><td colspan="5" class="text-center text-muted py-3"><i class="fas fa-inbox mr-1" aria-hidden="true"></i>Chưa có giá ngày nào — thanh toán đang dùng X1/D1, X2/D2.</td></tr><?php endif; ?>
            <?php foreach($gia_xd_rows as $gx): ?>
            <tr>
                <td><?=date('d/m/Y', strtotime($gx['ngay']))?></td>
                <td class="text-right"><?=$gxMoney($gx['gia_xang'])?></td>
                <td class="text-right"><?=$gxMoney($gx['gia_dau'])?></td>
                <td><?=htmlspecialchars((string)$gx['nguoi_nhap'])?><?php if((int)$gx['ngaytao']): ?><div class="dt-sub"><?=date('d/m/Y H:i', (int)$gx['ngaytao'])?></div><?php endif; ?></td>
                <?php if($gxCanEdit): ?><td class="text-right"><form method="post" action="index.php?com=daotao&amp;act=deleteGiaXd" class="d-inline" onsubmit="return confirm('Xóa giá ngày <?=date('d/m/Y', strtotime($gx['ngay']))?>?');">
                    <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['dt_finance_csrf'] ?? '')?>"><input type="hidden" name="ngay" value="<?=htmlspecialchars($gx['ngay'])?>">
                    <button class="btn btn-xs btn-outline-danger" aria-label="Xóa giá ngày <?=date('d/m/Y', strtotime($gx['ngay']))?>"><i class="fas fa-trash-alt" aria-hidden="true"></i></button></form></td><?php endif; ?>
            </tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <small class="text-muted">Hiển thị 120 ngày gần nhất.</small>
    </div>
</div>
</section>
