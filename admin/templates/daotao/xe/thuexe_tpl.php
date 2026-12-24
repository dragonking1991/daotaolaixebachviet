<?php if(!defined('SOURCES')) die('Error');
    $xtFilters = $xe_thue_filters;
    $xtCanEdit = dt_can('thuexe', 'edit');
    $xtCanDel = dt_can('thuexe', 'delete');
    $xtStatus = array('dang_ky' => 'Đã đăng ký', 'huy' => 'Đã hủy');
    $xtBackQuery = http_build_query(array('tu' => $xtFilters['from'], 'den' => $xtFilters['to'], 'id_xe' => $xtFilters['id_xe'] ?: '', 'gv' => $xtFilters['gv'], 'trang_thai' => $xtFilters['trang_thai'], 'canh_bao' => $xtFilters['canh_bao'] ?: ''));
    $xtDatClass = array('ok' => 'badge-success', 'khac_xe' => 'badge-danger', 'khong_dat' => 'badge-danger', 'cho' => 'badge-light', 'khong_hv' => 'badge-secondary');
    $xtCsrf = htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8');
    $xtSelGan = $xe_gan_map[$xe_gan_sel] ?? array();
    $xtTotalHours = array_sum(array_map(function($item) { return $item['so_gio']; }, $xe_thue_summary));
    $xtHours = function($value) { return rtrim(rtrim(number_format((float)$value, 2, ',', '.'), '0'), ','); };
?>
<section class="content-header text-sm"><div class="container-fluid"><ol class="breadcrumb float-sm-left"><li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li><li class="breadcrumb-item"><a href="index.php?com=daotao&amp;act=xe">Xe tập lái</a></li><li class="breadcrumb-item active">Đăng ký xe GV</li></ol></div></section>
<section class="content">
<div class="card card-primary card-outline text-sm">
    <div class="card-header"><h3 class="card-title"><i class="fas fa-calendar-check mr-1" aria-hidden="true"></i><strong>Đăng ký xe của giáo viên</strong> <span class="dt-count"><?=count($xe_thue_rows)?></span></h3>
        <div class="card-tools"><a class="btn btn-sm btn-outline-secondary" href="index.php?com=daotao&amp;act=xe"><i class="fas fa-car mr-1" aria-hidden="true"></i>Danh sách xe</a></div></div>
    <div class="card-body">
        <div class="alert alert-info py-2"><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Giáo viên đăng ký trên <strong>Cổng giáo viên → Đăng ký xe</strong>: chỉ thấy các xe được phân ở mục <a href="#phan-xe">Phân xe cho giáo viên</a> bên dưới, bắt buộc chọn ngày, khóa và học viên. Hệ thống chặn trùng giờ trên cùng một xe. Cột <strong>Đối chiếu DAT</strong> so học viên với phiên DAT cùng ngày (tự cập nhật sau mỗi lần đồng bộ DAT).</div>
        <?php if($xe_thue_warning_count > 0 && !$xtFilters['canh_bao']): ?><div class="alert alert-danger py-2"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i><strong><?=(int)$xe_thue_warning_count?></strong> lượt đăng ký không khớp dữ liệu DAT trong khoảng lọc. <a class="alert-link" href="index.php?com=daotao&amp;act=thueXe&amp;<?=htmlspecialchars(http_build_query(array('tu' => $xtFilters['from'], 'den' => $xtFilters['to'], 'canh_bao' => 1)), ENT_QUOTES)?>">Xem các lượt cảnh báo</a></div><?php endif; ?>
        <form method="get" action="index.php" class="form-row align-items-end mb-3">
            <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="thueXe">
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="xt-tu"><i class="fas fa-calendar-day mr-1" aria-hidden="true"></i>Từ ngày</label><input id="xt-tu" type="date" name="tu" value="<?=htmlspecialchars($xtFilters['from'])?>" class="form-control form-control-sm"></div>
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="xt-den"><i class="fas fa-calendar-week mr-1" aria-hidden="true"></i>Đến ngày</label><input id="xt-den" type="date" name="den" value="<?=htmlspecialchars($xtFilters['to'])?>" class="form-control form-control-sm"></div>
            <div class="col-12 col-md-3 form-group mb-2"><label class="small mb-0" for="xt-xe"><i class="fas fa-car mr-1" aria-hidden="true"></i>Xe</label><select id="xt-xe" name="id_xe" class="form-control form-control-sm"><option value="">Tất cả xe</option><?php foreach($xe_thue_vehicles as $vehicle): ?><option value="<?=(int)$vehicle['id']?>"<?=(int)$xtFilters['id_xe'] === (int)$vehicle['id'] ? ' selected' : ''?>><?=htmlspecialchars(dt_xe_thue_vehicle_label($vehicle))?></option><?php endforeach; ?></select></div>
            <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0" for="xt-gv"><i class="fas fa-user mr-1" aria-hidden="true"></i>Giáo viên</label><input id="xt-gv" type="text" name="gv" value="<?=htmlspecialchars($xtFilters['gv'])?>" class="form-control form-control-sm" placeholder="Tên GV"></div>
            <div class="col-6 col-md-1 form-group mb-2"><label class="small mb-0" for="xt-tt">Trạng thái</label><select id="xt-tt" name="trang_thai" class="form-control form-control-sm"><option value="dang_ky">Đã đăng ký</option><option value="huy"<?=$xtFilters['trang_thai'] === 'huy' ? ' selected' : ''?>>Đã hủy</option><option value="all"<?=$xtFilters['trang_thai'] === 'all' ? ' selected' : ''?>>Tất cả</option></select></div>
            <div class="col-6 col-md-1 form-group mb-2"><div class="custom-control custom-checkbox"><input type="checkbox" class="custom-control-input" id="xt-cb" name="canh_bao" value="1"<?=$xtFilters['canh_bao'] ? ' checked' : ''?>><label class="custom-control-label small" for="xt-cb">Chỉ cảnh báo</label></div></div>
            <div class="col-6 col-md-1 form-group mb-2"><button class="btn btn-sm bg-gradient-primary btn-block"><i class="fas fa-filter mr-1" aria-hidden="true"></i>Lọc</button></div>
        </form>

        <h6 class="mb-2"><i class="fas fa-chart-bar mr-1" aria-hidden="true"></i><strong>Tổng hợp theo xe</strong> <span class="text-muted">(<?=count($xe_thue_summary)?> xe · <?=$xtHours($xtTotalHours)?> giờ)</span></h6>
        <div class="table-responsive mb-3"><table class="table table-sm table-bordered dt-list">
            <thead><tr><th>Xe</th><th>Hạng / loại</th><th class="text-right">Số lượt</th><th class="text-right">Tổng giờ</th><th class="text-right">Số GV</th></tr></thead>
            <tbody>
            <?php foreach($xe_thue_summary as $item): ?>
                <tr><td><strong><?=htmlspecialchars($item['bien_so'])?></strong></td><td><?=htmlspecialchars(dt_xe_thue_vehicle_label($item, false))?></td><td class="text-right"><?=(int)$item['so_lan']?></td><td class="text-right"><?=$xtHours($item['so_gio'])?></td><td class="text-right"><?=(int)$item['so_gv']?></td></tr>
            <?php endforeach; ?>
            <?php if(!$xe_thue_summary): ?><tr><td colspan="5" class="text-center text-muted">Chưa có lượt đăng ký xe đang hiệu lực trong khoảng lọc.</td></tr><?php endif; ?>
            </tbody>
        </table></div>

        <h6 class="mb-2"><i class="fas fa-list mr-1" aria-hidden="true"></i><strong>Chi tiết đăng ký</strong></h6>
        <div class="table-responsive"><table class="table table-sm table-hover dt-list">
            <thead><tr><th>Ngày</th><th>Khung giờ</th><th>Xe</th><th>Giáo viên</th><th>Học viên / khóa</th><th>Đối chiếu DAT</th><th>Ghi chú</th><th>Trạng thái</th><th>Đăng ký lúc</th><?php if($xtCanEdit): ?><th class="text-right">Thao tác</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach($xe_thue_rows as $row): ?>
                <tr>
                    <td><?=htmlspecialchars(date('d/m/Y', strtotime($row['ngay'])))?></td>
                    <td><?=dt_xe_thue_hm($row['gio_tu'])?>–<?=dt_xe_thue_hm($row['gio_den'])?> <span class="text-muted">(<?=$xtHours(dt_xe_thue_hours($row))?>h)</span></td>
                    <td><strong><?=htmlspecialchars($row['bien_so'] ?? '')?></strong><div class="text-muted small"><?=htmlspecialchars(dt_xe_thue_vehicle_label($row, false))?></div></td>
                    <td><?=htmlspecialchars($row['gv_hoten'])?></td>
                    <td><?=htmlspecialchars($row['hv_hoten'] ?? '')?><div class="text-muted small"><?=htmlspecialchars(trim(($row['hv_cccd'] ?? '').' · '.($row['ma_khoa'] ?? ''), ' ·'))?></div></td>
                    <td><?php if($row['trang_thai'] === 'dang_ky'): ?><span class="badge <?=$xtDatClass[$row['dat_tt']] ?? 'badge-light'?>"><?=htmlspecialchars(dt_xe_thue_dat_label($row['dat_tt']))?></span><?php if($row['dat_tt'] === 'khac_xe'): ?><div class="text-danger small">DAT: <?=htmlspecialchars($row['dat_bien_so'])?></div><?php endif; ?><?php endif; ?></td>
                    <td><?=htmlspecialchars($row['ghi_chu'])?></td>
                    <td><span class="badge <?=$row['trang_thai'] === 'dang_ky' ? 'badge-success' : 'badge-secondary'?>"><?=htmlspecialchars($xtStatus[$row['trang_thai']] ?? $row['trang_thai'])?></span><?php if($row['trang_thai'] === 'huy' && $row['nguoi_huy'] !== ''): ?><div class="text-muted small"><?=htmlspecialchars($row['nguoi_huy'])?></div><?php endif; ?></td>
                    <td class="text-muted small"><?=$row['ngaytao'] ? date('d/m/Y H:i', (int)$row['ngaytao']) : ''?></td>
                    <?php if($xtCanEdit): ?><td class="text-right"><?php if($row['trang_thai'] === 'dang_ky'): ?>
                        <form method="post" action="index.php?com=daotao&amp;act=thueXeHuy" class="d-inline" onsubmit="return confirm('Hủy lịch đăng ký xe <?=htmlspecialchars($row['bien_so'] ?? '', ENT_QUOTES)?> của <?=htmlspecialchars($row['gv_hoten'], ENT_QUOTES)?>?')">
                            <input type="hidden" name="_csrf" value="<?=htmlspecialchars(admin_csrf_token(), ENT_QUOTES, 'UTF-8')?>"><input type="hidden" name="id" value="<?=(int)$row['id']?>"><input type="hidden" name="back_query" value="<?=htmlspecialchars($xtBackQuery, ENT_QUOTES)?>">
                            <button class="btn btn-xs btn-outline-danger"><i class="fas fa-times mr-1" aria-hidden="true"></i>Hủy</button>
                        </form>
                    <?php endif; ?></td><?php endif; ?>
                </tr>
            <?php endforeach; ?>
            <?php if(!$xe_thue_rows): ?><tr><td colspan="<?=$xtCanEdit ? 10 : 9?>" class="text-center text-muted">Không có lịch đăng ký xe trong khoảng lọc.</td></tr><?php endif; ?>
            </tbody>
        </table></div>

        <h6 class="mt-4 mb-2" id="phan-xe"><i class="fas fa-user-tag mr-1" aria-hidden="true"></i><strong>Phân xe cho giáo viên</strong> <span class="text-muted">(<?=count($xe_gan_map)?> xe đã phân)</span></h6>
        <?php if($xtCanEdit): ?>
        <div class="border rounded p-2 bg-light mb-3">
        <form method="get" action="index.php#phan-xe" class="form-row align-items-end">
            <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="thueXe">
            <div class="col-12 col-md-4 form-group mb-2"><label class="small mb-0" for="xg-bs"><i class="fas fa-car mr-1" aria-hidden="true"></i>Bước 1 · Nhập biển số xe (đã có trong Xe tập lái)</label>
                <input id="xg-bs" type="search" name="gan_bs" list="xg-bs-list" class="form-control form-control-sm" placeholder="VD: 51C-747.52 hoặc 51C74752" autocomplete="off" required value="<?=htmlspecialchars($xe_gan_plate, ENT_QUOTES)?>">
                <datalist id="xg-bs-list"><?php foreach($xe_thue_vehicles as $vehicle): ?><option value="<?=htmlspecialchars($vehicle['bien_so'], ENT_QUOTES)?>"><?=htmlspecialchars(dt_xe_thue_vehicle_label($vehicle, false))?></option><?php endforeach; ?></datalist></div>
            <div class="col-auto form-group mb-2"><button class="btn btn-sm btn-primary"><i class="fas fa-search mr-1" aria-hidden="true"></i>Chọn xe</button></div>
            <?php if($xe_gan_sel): foreach($xe_thue_vehicles as $vehicle): if((int)$vehicle['id'] !== $xe_gan_sel) continue; ?>
            <div class="col form-group mb-2 small"><span class="badge badge-success p-2"><i class="fas fa-check mr-1" aria-hidden="true"></i><?=htmlspecialchars(dt_xe_thue_vehicle_label($vehicle))?></span> · đang có <?=count($xtSelGan)?> GV</div>
            <?php endforeach; endif; ?>
        </form>
        <?php if($xe_gan_err !== ''): ?><div class="alert alert-danger py-1 px-2 mb-2 small"><i class="fas fa-exclamation-circle mr-1" aria-hidden="true"></i><?=htmlspecialchars($xe_gan_err)?></div><?php endif; ?>
        <?php if($xe_gan_sel): ?>
        <form method="post" action="index.php?com=daotao&amp;act=thueXeGan">
            <input type="hidden" name="_csrf" value="<?=$xtCsrf?>"><input type="hidden" name="id_xe" value="<?=(int)$xe_gan_sel?>">
            <div class="form-row align-items-end">
                <div class="col-12 col-md-4 form-group mb-2"><label class="small mb-0" for="xg-gv-loc"><i class="fas fa-chalkboard-teacher mr-1" aria-hidden="true"></i>Bước 2 · Nhập tên hoặc CCCD giáo viên rồi tick chọn</label>
                    <input id="xg-gv-loc" type="search" class="form-control form-control-sm" placeholder="VD: Hoàng Danh Dũng hoặc 0380..." autocomplete="off"></div>
                <div class="col form-group mb-2 small text-muted">Đã chọn <strong id="xg-gv-count"><?=count($xtSelGan)?></strong> GV. Một xe gán được nhiều GV, một GV gán được nhiều xe. Bỏ tick hết rồi lưu = thu hồi xe.</div>
                <div class="col-auto form-group mb-2"><button class="btn btn-sm bg-gradient-success"><i class="fas fa-save mr-1" aria-hidden="true"></i>Bước 3 · Lưu phân công</button></div>
            </div>
            <div id="xg-gv-list" class="border rounded bg-white p-2" style="max-height:260px;overflow:auto;columns:3 260px">
                <?php foreach($xe_gan_teachers as $teacher): $on = isset($xtSelGan[$teacher['gv_key']]); $others = array_diff_key($xe_gan_by_gv[$teacher['gv_key']]['xe'] ?? array(), array($xe_gan_sel => 1)); ?>
                <label class="small mb-1" style="display:block;break-inside:avoid" data-q="<?=htmlspecialchars(mb_strtolower($teacher['hoten'].' '.($teacher['cccd'] ?? '')), ENT_QUOTES)?>"><input type="checkbox" name="gv_keys[]" value="<?=htmlspecialchars($teacher['gv_key'], ENT_QUOTES)?>"<?=$on ? ' checked' : ''?>> <?=$on ? '<strong>' : ''?><?=htmlspecialchars($teacher['hoten'])?><?=$on ? '</strong>' : ''?><?php if(($teacher['cccd'] ?? '') !== ''): ?> <span class="text-muted">· <?=htmlspecialchars($teacher['cccd'])?></span><?php endif; ?><?php if($others): ?> <span class="text-info" title="Xe khác đang giữ">(+<?=htmlspecialchars(implode(', ', $others))?>)</span><?php endif; ?></label>
                <?php endforeach; ?>
            </div>
        </form>
        <script>
        (function(){
            var q = document.getElementById('xg-gv-loc'), list = document.getElementById('xg-gv-list'), count = document.getElementById('xg-gv-count');
            if(!q || !list) return;
            function norm(s){ return (s || '').toLowerCase().normalize('NFD').replace(/[\u0300-\u036f]/g, '').replace(/đ/g, 'd'); }
            q.addEventListener('input', function(){ var v = norm(q.value.trim()); Array.prototype.forEach.call(list.querySelectorAll('label'), function(l){ var box = l.querySelector('input'); l.style.display = (!v || box.checked || norm(l.getAttribute('data-q')).indexOf(v) !== -1) ? '' : 'none'; }); });
            list.addEventListener('change', function(){ count.textContent = list.querySelectorAll('input:checked').length; });
        })();
        </script>
        <?php endif; ?>
        </div>
        <?php endif; ?>
        <?php $xtAct = $xtCanEdit || $xtCanDel; ?>
        <?php if($xtCanDel): ?>
        <form method="post" action="index.php?com=daotao&amp;act=thueXeGanXoa" id="xg-del-form" class="d-none"><input type="hidden" name="_csrf" value="<?=$xtCsrf?>"><input type="hidden" name="id_xe" value=""><input type="hidden" name="gv_key" value=""></form>
        <?php endif; ?>
        <div class="table-responsive"><table class="table table-sm table-bordered dt-list">
            <thead><tr><th>Xe</th><th>Hạng / loại</th><th>Giáo viên được dùng</th><?php if($xtAct): ?><th class="text-right">Thao tác</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach($xe_thue_vehicles as $vehicle): $gvs = $xe_gan_map[(int)$vehicle['id']] ?? array(); if(!$gvs) continue; $vid = (int)$vehicle['id']; $vbs = htmlspecialchars($vehicle['bien_so'], ENT_QUOTES); ?>
                <tr><td><strong><?=htmlspecialchars($vehicle['bien_so'])?></strong></td><td><?=htmlspecialchars(dt_xe_thue_vehicle_label($vehicle, false))?></td>
                    <td><?php foreach($gvs as $gk => $gname): ?><span class="badge badge-light border mr-1 mb-1 font-weight-normal" style="font-size:.85em"><?=htmlspecialchars($gname)?><?php if($xtCanDel): ?> <button type="button" class="btn btn-link btn-xs p-0 ml-1 text-danger xg-del" data-xe="<?=$vid?>" data-gv="<?=htmlspecialchars($gk, ENT_QUOTES)?>" data-msg="Bỏ giáo viên <?=htmlspecialchars($gname, ENT_QUOTES)?> khỏi xe <?=$vbs?>?" title="Bỏ GV khỏi xe này" aria-label="Bỏ <?=htmlspecialchars($gname, ENT_QUOTES)?> khỏi xe <?=$vbs?>"><i class="fas fa-times" aria-hidden="true"></i></button><?php endif; ?></span><?php endforeach; ?></td>
                    <?php if($xtAct): ?><td class="text-right text-nowrap"><?php if($xtCanEdit): ?><a class="btn btn-xs btn-outline-primary" href="index.php?com=daotao&amp;act=thueXe&amp;gan_xe=<?=$vid?>#phan-xe"><i class="fas fa-pen mr-1" aria-hidden="true"></i>Sửa</a><?php endif; ?>
                    <?php if($xtCanDel): ?><button type="button" class="btn btn-xs btn-outline-danger xg-del" data-xe="<?=$vid?>" data-gv="" data-msg="Xóa toàn bộ <?=count($gvs)?> giáo viên khỏi xe <?=$vbs?>? Các GV này sẽ không đăng ký được xe này nữa."><i class="fas fa-trash-alt mr-1" aria-hidden="true"></i>Xóa xe</button><?php endif; ?></td><?php endif; ?></tr>
            <?php endforeach; ?>
            <?php if(!$xe_gan_map): ?><tr><td colspan="<?=$xtAct ? 4 : 3?>" class="text-center text-muted">Chưa phân xe nào. Giáo viên sẽ không đăng ký được xe cho tới khi được phân.</td></tr><?php endif; ?>
            </tbody>
        </table></div>
        <?php if($xe_gan_by_gv): ?>
        <h6 class="mt-3 mb-2"><i class="fas fa-users mr-1" aria-hidden="true"></i><strong>Theo giáo viên</strong> <span class="text-muted">(<?=count($xe_gan_by_gv)?> GV)</span></h6>
        <div class="table-responsive"><table class="table table-sm table-bordered dt-list">
            <thead><tr><th>Giáo viên</th><th>Xe được dùng</th><?php if($xtCanDel): ?><th class="text-right">Thao tác</th><?php endif; ?></tr></thead>
            <tbody>
            <?php foreach($xe_gan_by_gv as $gk => $item): $gname = htmlspecialchars($item['hoten'], ENT_QUOTES); ?>
                <tr><td><?=htmlspecialchars($item['hoten'])?></td><td><?php foreach($item['xe'] as $idXe => $plate): ?><span class="badge badge-light border mr-1 mb-1"><?php if($xtCanEdit): ?><a href="index.php?com=daotao&amp;act=thueXe&amp;gan_xe=<?=(int)$idXe?>#phan-xe"><?=htmlspecialchars($plate)?></a><?php else: ?><?=htmlspecialchars($plate)?><?php endif; ?><?php if($xtCanDel): ?> <button type="button" class="btn btn-link btn-xs p-0 ml-1 text-danger xg-del" data-xe="<?=(int)$idXe?>" data-gv="<?=htmlspecialchars($gk, ENT_QUOTES)?>" data-msg="Bỏ xe <?=htmlspecialchars($plate, ENT_QUOTES)?> khỏi giáo viên <?=$gname?>?" title="Bỏ xe khỏi GV này" aria-label="Bỏ xe <?=htmlspecialchars($plate, ENT_QUOTES)?> khỏi <?=$gname?>"><i class="fas fa-times" aria-hidden="true"></i></button><?php endif; ?></span><?php endforeach; ?></td>
                    <?php if($xtCanDel): ?><td class="text-right text-nowrap"><button type="button" class="btn btn-xs btn-outline-danger xg-del" data-xe="0" data-gv="<?=htmlspecialchars($gk, ENT_QUOTES)?>" data-msg="Thu hồi toàn bộ <?=count($item['xe'])?> xe của giáo viên <?=$gname?>?"><i class="fas fa-trash-alt mr-1" aria-hidden="true"></i>Xóa GV</button></td><?php endif; ?></tr>
            <?php endforeach; ?>
            </tbody>
        </table></div>
        <?php endif; ?>
        <?php if($xtCanDel): ?>
        <script>
        (function(){
            var form = document.getElementById('xg-del-form');
            if(!form) return;
            document.addEventListener('click', function(e){
                var btn = e.target.closest ? e.target.closest('.xg-del') : null;
                if(!btn || !confirm(btn.getAttribute('data-msg'))) return;
                form.elements.id_xe.value = btn.getAttribute('data-xe') || '0';
                form.elements.gv_key.value = btn.getAttribute('data-gv') || '';
                form.submit();
            });
        })();
        </script>
        <?php endif; ?>
    </div>
</div>
</section>
