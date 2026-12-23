<?php if(!defined('SOURCES')) die('Error');
    $xtFilters = $xe_thue_filters;
    $xtCanEdit = dt_can('xe', 'edit');
    $xtStatus = array('dang_ky' => 'Đã đăng ký', 'huy' => 'Đã hủy');
    $xtBackQuery = http_build_query(array('tu' => $xtFilters['from'], 'den' => $xtFilters['to'], 'id_xe' => $xtFilters['id_xe'] ?: '', 'gv' => $xtFilters['gv'], 'trang_thai' => $xtFilters['trang_thai']));
    $xtTotalHours = array_sum(array_map(function($item) { return $item['so_gio']; }, $xe_thue_summary));
    $xtHours = function($value) { return rtrim(rtrim(number_format((float)$value, 2, ',', '.'), '0'), ','); };
?>
<section class="content-header text-sm"><div class="container-fluid"><ol class="breadcrumb float-sm-left"><li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li><li class="breadcrumb-item"><a href="index.php?com=daotao&amp;act=xe">Xe tập lái</a></li><li class="breadcrumb-item active">Lịch thuê xe GV</li></ol></div></section>
<section class="content">
<div class="card card-primary card-outline text-sm">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-calendar-check mr-1" aria-hidden="true"></i><strong>Lịch thuê xe của giáo viên</strong> <span class="dt-count"><?=count($xe_thue_rows)?></span></h3>
        <div class="card-tools"><a class="btn btn-sm btn-outline-secondary" href="index.php?com=daotao&amp;act=xe"><i class="fas fa-car mr-1" aria-hidden="true"></i>Danh sách xe</a></div></div>
    <div class="card-body">
        <div class="alert alert-info py-2"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Giáo viên đăng ký trên <strong>Cổng giáo viên → Thuê xe</strong> (chọn xe, ngày, khung giờ, ghi chú). Hệ thống chặn đăng ký trùng giờ trên cùng một xe. Danh sách xe lấy từ <a href="index.php?com=daotao&amp;act=xe">Xe tập lái</a> (biển số, hạng, loại; trừ xe đã thanh lý).</div>
        <form method="get" action="index.php" class="form-row align-items-end mb-3">
            <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="thueXe">
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="xt-tu"><i class="fas fa-calendar-day mr-1" aria-hidden="true"></i>Từ ngày</label><input id="xt-tu" type="date" name="tu" value="<?=htmlspecialchars($xtFilters['from'])?>" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="xt-den"><i class="fas fa-calendar-week mr-1" aria-hidden="true"></i>Đến ngày</label><input id="xt-den" type="date" name="den" value="<?=htmlspecialchars($xtFilters['to'])?>" class="form-control form-control-sm"></div>
            <div class="col-12 col-md-3 form-group mb-2"><label class="small mb-0" for="xt-xe"><i class="fas fa-car mr-1" aria-hidden="true"></i>Xe</label><select id="xt-xe" name="id_xe" class="form-control form-control-sm"><option value="">Tất cả xe</option><?php foreach($xe_thue_vehicles as $vehicle): ?><option value="<?=(int)$vehicle['id']?>"<?=(int)$xtFilters['id_xe'] === (int)$vehicle['id'] ? ' selected' : ''?>><?=htmlspecialchars(dt_xe_thue_vehicle_label($vehicle))?></option><?php endforeach; ?></select></div>
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="xt-gv"><i class="fas fa-user mr-1" aria-hidden="true"></i>Giáo viên</label><input id="xt-gv" type="text" name="gv" value="<?=htmlspecialchars($xtFilters['gv'])?>" class="form-control form-control-sm" placeholder="Tên GV"></div>
            <div class="col-6 col-md-1 form-group mb-2"><label class="small mb-0" for="xt-tt">Trạng thái</label><select id="xt-tt" name="trang_thai" class="form-control form-control-sm"><option value="dang_ky">Đã đăng ký</option><option value="huy"<?=$xtFilters['trang_thai'] === 'huy' ? ' selected' : ''?>>Đã hủy</option><option value="all"<?=$xtFilters['trang_thai'] === 'all' ? ' selected' : ''?>>Tất cả</option></select></div>
            <div class="col-12 col-md-2 form-group mb-2"><button class="btn btn-sm bg-gradient-primary btn-block"><i class="fas fa-filter mr-1" aria-hidden="true"></i>Lọc</button></div>
        </form>

        <h6 class="mb-2"><i class="fas fa-chart-bar mr-1" aria-hidden="true"></i><strong>Tổng hợp theo xe</strong> <span class="text-muted">(<?=count($xe_thue_summary)?> xe · <?=$xtHours($xtTotalHours)?> giờ)</span></h6>
        <div class="table-responsive mb-3"><table class="table table-sm table-bordered dt-list">
            <thead><tr><th>Xe</th><th>Hạng / loại</th><th class="text-right">Số lượt</th><th class="text-right">Tổng giờ</th><th class="text-right">Số GV</th></tr></thead>
            <tbody>
            <?php foreach($xe_thue_summary as $item): ?>
                <tr><td><strong><?=htmlspecialchars($item['bien_so'])?></strong></td><td><?=htmlspecialchars(dt_xe_thue_vehicle_label($item, false))?></td><td class="text-right"><?=(int)$item['so_lan']?></td><td class="text-right"><?=$xtHours($item['so_gio'])?></td><td class="text-right"><?=(int)$item['so_gv']?></td></tr>
            <?php endforeach; ?>
            <?php if(!$xe_thue_summary): ?><tr><td colspan="5" class="text-center text-muted">Chưa có lượt thuê xe đang hiệu lực trong khoảng lọc.</td></tr><?php endif; ?>
            </tbody>
        </table></div>

        <h6 class="mb-2"><i class="fas fa-list mr-1" aria-hidden="true"></i><strong>Chi tiết đăng ký</strong></h6>
        <div class="table-responsive"><table class="table table-sm table-hover dt-list">
            <thead><tr><th>Ngày</th><th>Khung giờ</th><th>Xe</th><th>Giáo viên</th><th>Ghi chú</th><th>Trạng thái</th><th>Đăng ký lúc</th><?php if($xtCanEdit): ?><th class="text-right">Thao tác</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach($xe_thue_rows as $row): ?>
                <tr>
                    <td><?=htmlspecialchars(date('d/m/Y', strtotime($row['ngay'])))?></td>
                    <td><?=dt_xe_thue_hm($row['gio_tu'])?>–<?=dt_xe_thue_hm($row['gio_den'])?> <span class="text-muted">(<?=$xtHours(dt_xe_thue_hours($row))?>h)</span></td>
                    <td><strong><?=htmlspecialchars($row['bien_so'] ?? '')?></strong><div class="text-muted small"><?=htmlspecialchars(dt_xe_thue_vehicle_label($row, false))?></div></td>
                    <td><?=htmlspecialchars($row['gv_hoten'])?></td>
                    <td><?=htmlspecialchars($row['ghi_chu'])?></td>
                    <td><span class="badge <?=$row['trang_thai'] === 'dang_ky' ? 'badge-success' : 'badge-secondary'?>"><?=htmlspecialchars($xtStatus[$row['trang_thai']] ?? $row['trang_thai'])?></span><?php if($row['trang_thai'] === 'huy' && $row['nguoi_huy'] !== ''): ?><div class="text-muted small"><?=htmlspecialchars($row['nguoi_huy'])?></div><?php endif; ?></td>
                    <td class="text-muted small"><?=$row['ngaytao'] ? date('d/m/Y H:i', (int)$row['ngaytao']) : ''?></td>
                    <?php if($xtCanEdit): ?><td class="text-right"><?php if($row['trang_thai'] === 'dang_ky'): ?>
                        <form method="post" action="index.php?com=daotao&amp;act=thueXeHuy" class="d-inline" onsubmit="return confirm('Hủy lịch thuê xe <?=htmlspecialchars($row['bien_so'] ?? '', ENT_QUOTES)?> của <?=htmlspecialchars($row['gv_hoten'], ENT_QUOTES)?>?')">
                            <input type="hidden" name="_csrf" value="<?=htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8')?>"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><input type="hidden" name="back_query" value="<?=htmlspecialchars($xtBackQuery, ENT_QUOTES)?>">
                            <button class="btn btn-xs btn-outline-danger"><i class="fas fa-times mr-1" aria-hidden="true"></i>Hủy</button>
                        </form>
                    <?php endif; ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if(!$xe_thue_rows): ?><tr><td colspan="<?=$xtCanEdit ? 8 : 7?>" class="text-center text-muted">Không có lịch thuê xe trong khoảng lọc.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
    </div>
</div>
</section>
