<?php if(!defined('SOURCES')) die('Error');
    $financeSourceCourseNames = array();
    foreach(($finance_source_courses ?? array()) as $course)
    {
        $code = trim((string)($course['khoa'] ?? ''));
        if($code === '') continue;
        $name = trim((string)($course['ten_khoa'] ?? ''));
        $financeSourceCourseNames[$code] = xd_course_display_name($code, $name !== '' ? array($code=>$name) : array());
    }
?>
<section class="content-header text-sm"><div class="container-fluid"><ol class="breadcrumb float-sm-left"><li class="breadcrumb-item"><a href="index.php">Bảng điều khiển</a></li><li class="breadcrumb-item active">Học phí, tạm ứng, thanh toán</li></ol></div></section>
<section class="content">
<div class="card card-primary card-outline text-sm">
    <div class="card-header"><h3 class="card-title"><strong>Học phí, tạm ứng, thanh toán</strong> <span class="dt-count"><?=count($finance_students)?></span></h3>
    <?php if(dt_can('taichinh','export')): ?><div class="card-tools"><a class="btn btn-sm bg-gradient-info" href="<?=dt_export_link('exportTaichinh',array('id_khoa','nhom'))?>"><i class="fas fa-file-excel mr-1"></i>Xuất Excel</a></div><?php endif; ?></div>
    <div class="card-body">
        <details class="tc-source mb-3" <?=($finance_source_course !== '' || (int)dt_req('p',1) > 1) ? 'open' : ''?>>
        <summary><i class="fas fa-file-invoice-dollar mr-1" aria-hidden="true"></i><strong>Tiền nguồn từ Excel</strong> <span class="dt-count"><?=(int)$finance_source['total']?></span> <small class="text-muted">(học phí &amp; số liệu import — tạm thời chỉ xem, bấm để mở)</small></summary>
        <div class="alert alert-info py-2">6 khoản tiền nguồn được đọc từ dữ liệu import XD (VNĐ), gồm tất cả nhóm BT/CK/DAT, không yêu cầu đạt DAT. Chỉ xem/đối chiếu; không cộng vào giao dịch tạm ứng, thanh toán hoặc học phí đã ghi nhận bên Đào tạo. Import và nơi lưu dữ liệu giữ nguyên.</div>
        <form method="get" class="form-inline mb-2">
            <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="taichinh">
            <input type="hidden" name="id_khoa" value="<?=(int)$finance_course?>"><input type="hidden" name="nhom" value="<?=htmlspecialchars($finance_group)?>">
            <select name="source_khoa" class="form-control form-control-sm mr-2" aria-label="Khóa XD của tiền nguồn"><option value="">Tất cả khóa XD (tiền nguồn)</option><?php foreach($finance_source_courses as $course): if($course['khoa']==='') continue; ?><option value="<?=htmlspecialchars($course['khoa'])?>" <?=$course['khoa']===$finance_source_course?'selected':''?>><?=htmlspecialchars(course_option_label($course))?><?=(int)($course['co_so_lieu'] ?? 0) > 0 ? ' ✓ có số liệu' : ' · chưa có số liệu'?></option><?php endforeach; ?></select>
            <button class="btn btn-sm bg-gradient-primary mr-2">Lọc tiền nguồn</button>
            <?php if(dt_can('taichinh','export')): ?><a class="btn btn-sm bg-gradient-info" href="<?=htmlspecialchars('index.php?'.http_build_query(array('com'=>'daotao','act'=>'exportTaichinh','source_export'=>'1','source_khoa'=>$finance_source_course)))?>"><i class="fas fa-file-excel mr-1"></i>Xuất tiền nguồn</a><?php endif; ?>
        </form>
        <?php $srcHas = false; foreach($finance_source['rows'] as $r) foreach(array_keys(xd_student_financial_fields()) as $k) if((float)$r[$k] > 0) $srcHas = true;
        if($finance_source['rows'] && !$srcHas): ?><div class="alert alert-warning py-2"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i>Các học viên này chưa có số liệu tiền nguồn (hiện “—”): file Excel đã import không có các cột <em>Số tiền học phí, Miễn giảm, Số tiền đã đóng, Số tiền còn thiếu, Số tiền tạm ứng, Thanh toán Lương</em>. Import lại file có đủ các cột này (mục Import) để hiển thị. Khóa có số liệu được đánh dấu “✓ có số liệu” trong danh sách chọn.</div><?php endif; ?>
        <div class="table-responsive"><table class="table dt-list table-hover"><thead><tr><th>Học viên</th><th>Tên khóa / Nhóm</th><th>Giáo viên</th><?php foreach(xd_student_financial_fields() as $label): ?><th class="text-right"><?=htmlspecialchars($label)?><small class="d-block text-muted">Nguồn · VNĐ</small></th><?php endforeach; ?></tr></thead><tbody>
        <?php foreach($finance_source['rows'] as $student): ?><tr>
            <td><div class="dt-title"><?=htmlspecialchars($student['ho_ten'])?></div><div class="dt-sub"><?=htmlspecialchars($student['cccd'])?></div></td>
            <?php $courseCode = trim((string)($student['khoa'] ?? '')); $courseName = $financeSourceCourseNames[$courseCode] ?? xd_course_display_name($courseCode); ?>
            <td><strong><?=htmlspecialchars($courseName)?></strong><?php if($courseCode !== '' && $courseName !== $courseCode): ?><small class="d-block text-muted"><?=htmlspecialchars($courseCode)?></small><?php endif; ?><span class="dt-tag is-muted"><?=htmlspecialchars($student['nhom'])?></span></td><td><?=htmlspecialchars($student['gv_hoten'])?></td>
            <?php foreach(xd_student_financial_fields() as $key => $label): ?><td class="text-right"><?=(float)$student[$key] > 0 ? number_format((float)$student[$key],0,',','.') : '<span class="text-muted">—</span>'?></td><?php endforeach; ?>
        </tr><?php endforeach; ?>
        <?php if(!$finance_source['rows']): ?><tr><td colspan="9" class="text-center text-muted">Chưa có dữ liệu tiền nguồn trong khóa đã chọn.</td></tr><?php endif; ?>
        </tbody></table></div>
        <div class="mb-3"><?=$finance_source_paging?></div>
        </details>
        <hr>
        <?php
            $tcCanAdvance = dt_can('taichinh','tamung'); $tcCanPay = dt_can('taichinh','thanhtoan'); $tcCanChange = dt_can('taichinh','change'); $tcCanApprove = dt_is_admin(); $tcCanConfig = dt_can('taichinh','cauhinh');
            $tcCanEdit = $tcCanAdvance || $tcCanPay;
            $tcForm = $finance_form ?? array();
            $tcVal = function($key, $default = '') use ($tcForm) { return htmlspecialchars((string)($tcForm[$key] ?? $default)); };
            $tcMoney = function($value) { return number_format((float)$value, 0, ',', '.'); };
            $tcMode = ((($tcForm['loai'] ?? '') === 'thanh_toan' && $tcCanPay) || !$tcCanAdvance) ? 'thanh_toan' : 'tam_ung';
            $tcSelected = array_map('intval', (array)($tcForm['ids'] ?? array()));
            $tcHours = function($value) { return rtrim(rtrim(number_format((float)$value, 2, ',', '.'), '0'), ','); };
            $tcCfg = $finance_config ?? dt_tc_config();
        ?>
        <form method="get" class="tc-search mb-3" role="search">
            <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="taichinh">
            <div class="input-group input-group-sm">
                <div class="input-group-prepend"><span class="input-group-text"><i class="fas fa-search" aria-hidden="true"></i></span></div>
                <input type="search" name="q" value="<?=htmlspecialchars($finance_search)?>" class="form-control" placeholder="Tìm trên tất cả khóa: tên học viên, CCCD hoặc giáo viên" aria-label="Tìm kiếm tổng" maxlength="80">
                <div class="input-group-append"><button class="btn bg-gradient-primary">Tìm</button><?php if($finance_search !== ''): ?><a class="btn btn-outline-secondary" href="index.php?com=daotao&amp;act=taichinh&amp;id_khoa=<?=(int)$finance_course?>">Xóa tìm</a><?php endif; ?></div>
            </div>
        </form>
        <?php if($finance_search !== ''): ?>
        <div class="card card-outline card-secondary mb-3"><div class="card-header py-2"><strong><i class="fas fa-search mr-1" aria-hidden="true"></i>Kết quả cho “<?=htmlspecialchars($finance_search)?>”</strong> <span class="dt-count"><?=count($finance_search_rows)?></span><?php if(count($finance_search_rows) >= 300): ?> <small class="text-muted">(hiển thị 300 kết quả đầu, hãy nhập từ khóa cụ thể hơn)</small><?php endif; ?></div>
        <div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><th>Học viên</th><th>Khóa</th><th>Giáo viên</th><th class="text-right">Tạm ứng</th><th class="text-right">Thanh toán</th><th></th></tr></thead><tbody>
        <?php foreach($finance_search_rows as $hit): ?><tr>
            <td><div class="dt-title"><?=htmlspecialchars($hit['hoten'])?></div><div class="dt-sub"><?=htmlspecialchars($hit['cccd'])?> · <?=htmlspecialchars($hit['hang'])?></div></td>
            <td><?=htmlspecialchars(trim((string)$hit['ten_khoa']) !== '' ? $hit['ten_khoa'] : $hit['ma_khoa'])?></td><td><?=htmlspecialchars($hit['gv_hoten'])?></td>
            <td class="text-right"><?=(float)$hit['tam_ung'] > 0 ? $tcMoney($hit['tam_ung']) : '<span class="text-muted">—</span>'?></td>
            <td class="text-right"><?=(int)$hit['da_tt'] > 0 ? $tcMoney($hit['thanh_toan']) : '<span class="text-muted">—</span>'?></td>
            <td class="text-right"><a class="btn btn-xs btn-outline-primary" href="<?=htmlspecialchars('index.php?'.http_build_query(array('com'=>'daotao','act'=>'taichinh','id_khoa'=>(int)$hit['id_khoa'],'hl'=>$hit['cccd'])))?>#tc-list">Mở khóa <i class="fas fa-chevron-right ml-1" aria-hidden="true"></i></a></td>
        </tr><?php endforeach; ?>
        <?php if(!$finance_search_rows): ?><tr><td colspan="6" class="text-center text-muted py-3">Không tìm thấy học viên hoặc giáo viên phù hợp.</td></tr><?php endif; ?>
        </tbody></table></div></div>
        <?php endif; ?>
        <?php
            $lookupValue = function($key) { $value = dt_req($key); return is_string($value) ? $value : ''; };
            $lookupKind = $lookupValue('entry_kind');
            $lookupStatus = $lookupValue('entry_status');
            $lookupFrom = $lookupValue('created_from');
            $lookupTo = $lookupValue('created_to');
        ?>
        <div id="tc-entry-lookup" class="card card-outline card-info mb-3">
            <div class="card-header py-2"><strong><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="mr-1" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6M10 6v8m2-7H9a1.5 1.5 0 0 0 0 3h2a1.5 1.5 0 0 1 0 3H8"/></svg>Tra cứu lệnh tạm ứng / thanh toán</strong></div>
            <div class="card-body p-2">
                <form method="get" class="form-inline" style="gap:.5rem">
                    <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="taichinh"><input type="hidden" name="entry_lookup" value="1">
                    <input type="hidden" name="source_khoa" value="<?=htmlspecialchars($finance_source_course)?>"><input type="hidden" name="nhom" value="<?=htmlspecialchars($finance_group)?>">
                    <label for="tc-lookup-course">Khóa</label>
                    <select id="tc-lookup-course" name="id_khoa" class="form-control form-control-sm">
                        <option value="0">Tất cả khóa</option>
                        <?php foreach($finance_courses as $course): ?><option value="<?=(int)$course['id']?>" <?=(int)$course['id']===(int)$finance_course?'selected':''?>><?=htmlspecialchars(course_option_label($course))?></option><?php endforeach; ?>
                    </select>
                    <label for="tc-lookup-kind">Loại lệnh</label>
                    <select id="tc-lookup-kind" name="entry_kind" class="form-control form-control-sm">
                        <option value="">Tạm ứng và thanh toán</option>
                        <option value="tam_ung" <?=$lookupKind==='tam_ung'?'selected':''?>>Tạm ứng</option>
                        <option value="thanh_toan" <?=$lookupKind==='thanh_toan'?'selected':''?>>Thanh toán</option>
                    </select>
                    <label for="tc-lookup-status">Trạng thái</label>
                    <select id="tc-lookup-status" name="entry_status" class="form-control form-control-sm">
                        <option value="">Tất cả</option>
                        <option value="approved" <?=$lookupStatus==='approved'?'selected':''?>>Đã duyệt</option>
                        <option value="pending" <?=$lookupStatus==='pending'?'selected':''?>>Chờ duyệt</option>
                    </select>
                    <label for="tc-created-from">Từ ngày tạo lệnh</label><input id="tc-created-from" name="created_from" type="date" value="<?=htmlspecialchars($lookupFrom)?>" class="form-control form-control-sm">
                    <label for="tc-created-to">Đến ngày tạo lệnh</label><input id="tc-created-to" name="created_to" type="date" value="<?=htmlspecialchars($lookupTo)?>" class="form-control form-control-sm">
                    <button type="submit" class="btn btn-sm bg-gradient-primary"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="mr-1" aria-hidden="true"><circle cx="10" cy="10" r="7"/><path d="m15 15 6 6"/></svg>Tra cứu</button>
                    <?php if($finance_lookup !== null || $finance_lookup_error !== ''): ?><a class="btn btn-sm btn-outline-secondary" href="<?=htmlspecialchars('index.php?'.http_build_query(array('com'=>'daotao','act'=>'taichinh','id_khoa'=>$finance_course,'nhom'=>$finance_group,'source_khoa'=>$finance_source_course)))?>">Xóa lọc lệnh</a><?php endif; ?>
                </form>
                <small class="text-muted d-block mt-1">Lọc theo thời điểm kế toán tạo lệnh trong hệ thống, không theo ngày giao dịch nhập tay. Để tra cứu một ngày, chọn cùng ngày ở cả hai ô.</small>
                <?php if($finance_lookup_error !== ''): ?><div class="alert alert-danger mt-2 mb-0" role="alert"><?=htmlspecialchars($finance_lookup_error)?></div><?php endif; ?>
            </div>
            <?php if($finance_lookup !== null): ?>
            <div class="px-2 pb-2"><strong><?=(int)$finance_lookup['total']?> lệnh · Tổng thực chi <?=$tcMoney($finance_lookup['amount'])?> đ</strong></div>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0">
                <thead><tr><th>Ngày kế toán tạo lệnh</th><th>Ngày giao dịch</th><th>Học viên / Giáo viên</th><th>Khóa</th><th>Loại lệnh</th><th class="text-right">Thực chi (đ)</th><th>Người tạo lệnh</th><th>Trạng thái</th></tr></thead>
                <tbody><?php foreach($finance_lookup['rows'] as $entry): ?><tr>
                    <td><?=(int)$entry['ngaytao'] > 0 ? date('d/m/Y H:i', (int)$entry['ngaytao']) : 'Chưa ghi nhận'?></td>
                    <td><?=htmlspecialchars(date('d/m/Y', strtotime($entry['ngay'])))?></td>
                    <td><strong><?=htmlspecialchars($entry['hoten'])?></strong><div class="dt-sub"><?=htmlspecialchars($entry['cccd'])?> · <?=htmlspecialchars($entry['gv_hoten'])?></div></td>
                    <td><?=htmlspecialchars(trim((string)$entry['ten_khoa']) !== '' ? $entry['ten_khoa'] : ($entry['ma_khoa'] ?? ''))?></td>
                    <td><span class="badge <?=$entry['loai']==='tam_ung'?'badge-info':'badge-success'?>"><?=$entry['loai']==='tam_ung'?'Tạm ứng':'Thanh toán'?></span></td>
                    <td class="text-right"><?=$tcMoney($entry['so_tien'])?></td><td><?=htmlspecialchars($entry['nguoi_nhap'])?></td>
                    <td><span class="badge <?=(int)$entry['duyet_luc'] > 0 ? 'badge-success' : 'badge-warning'?>"><?=(int)$entry['duyet_luc'] > 0 ? 'Đã duyệt' : 'Chờ duyệt'?></span><?php if((int)($entry['chi_luc'] ?? 0) > 0): ?> <span class="badge badge-primary" title="<?=htmlspecialchars($entry['chi_boi'] ?? '')?>">Đã chi <?=date('d/m/Y', (int)$entry['chi_luc'])?></span><?php elseif((int)$entry['duyet_luc'] > 0): ?> <span class="badge badge-light">Chờ chi</span><?php endif; ?></td>
                </tr><?php endforeach; ?>
                <?php if(!$finance_lookup['rows']): ?><tr><td colspan="8" class="text-center text-muted py-3">Không có lệnh tạm ứng / thanh toán phù hợp với bộ lọc.</td></tr><?php endif; ?>
                </tbody>
            </table></div>
            <?php if($finance_lookup['pages'] > 1):
                $lookupUrl = array('com'=>'daotao','act'=>'taichinh','entry_lookup'=>'1','id_khoa'=>$finance_course,'nhom'=>$finance_group,
                    'source_khoa'=>$finance_source_course,'entry_kind'=>$lookupKind,'entry_status'=>$lookupStatus,'created_from'=>$lookupFrom,'created_to'=>$lookupTo);
            ?>
            <div class="d-flex align-items-center justify-content-center p-2" style="gap:.5rem">
                <?php if($finance_lookup['page'] > 1): ?><a class="btn btn-sm btn-outline-primary" href="<?=htmlspecialchars('index.php?'.http_build_query(array_merge($lookupUrl,array('entry_page'=>$finance_lookup['page']-1))))?>#tc-entry-lookup">Trước</a><?php endif; ?>
                <span>Trang <?=(int)$finance_lookup['page']?> / <?=(int)$finance_lookup['pages']?></span>
                <?php if($finance_lookup['page'] < $finance_lookup['pages']): ?><a class="btn btn-sm btn-outline-primary" href="<?=htmlspecialchars('index.php?'.http_build_query(array_merge($lookupUrl,array('entry_page'=>$finance_lookup['page']+1))))?>#tc-entry-lookup">Sau</a><?php endif; ?>
            </div>
            <?php endif; ?>
            <?php endif; ?>
        </div>
        <h6><i class="fas fa-hand-holding-usd mr-1" aria-hidden="true"></i>Tạm ứng &amp; thanh toán tốt nghiệp cho giáo viên</h6>
        <div class="tc-flow">
        <div class="tc-steps mb-3">
            <span><i class="fas fa-hand-holding-usd" aria-hidden="true"></i><b>1. Tạm ứng</b> khi khóa tới hạn (ghi giá xăng/dầu lúc tạm ứng)</span>
            <i class="fas fa-chevron-right text-muted" aria-hidden="true"></i>
            <span><i class="fas fa-flag-checkered" aria-hidden="true"></i><b>2. Đạt DAT</b> (đủ điều kiện thanh toán)</span>
            <i class="fas fa-chevron-right text-muted" aria-hidden="true"></i>
            <span><i class="fas fa-calculator" aria-hidden="true"></i><b>3. Thanh toán</b> = Tổng lương + (Nhiên liệu − Đã tạm ứng)</span>
        </div>

        <?php
            $tcApprovedUrl = function($course, $kind) use ($finance_group) {
                return 'index.php?'.http_build_query(array('com'=>'daotao','act'=>'taichinh','entry_lookup'=>'1','id_khoa'=>(int)$course,'nhom'=>$finance_group,'entry_kind'=>$kind,'entry_status'=>'approved')).'#tc-entry-lookup';
            };
            $tcCanPayKind = function($kind) use ($tcCanAdvance, $tcCanPay) { return $kind === 'tam_ung' ? $tcCanAdvance : $tcCanPay; };
            // Tổng chờ chi = nút bấm "đã chi"; đã chi hết thì hiện nhãn Đã chi + link xem lệnh.
            $tcApprovedLink = function($ap, $kind, $inCourse = false) use ($tcApprovedUrl, $tcMoney, $tcCanPayKind, $finance_group) {
                $p = $kind === 'tam_ung' ? 'tu' : 'tt'; $label = $kind === 'tam_ung' ? 'tạm ứng' : 'thanh toán';
                if($ap[$p.'_n'] <= 0) return '<span class="text-muted">—</span>';
                $view = '<a class="dt-sub d-block" href="'.htmlspecialchars($tcApprovedUrl($ap['id_khoa'], $kind)).'">'.(int)$ap[$p.'_n'].' lệnh đã duyệt · xem</a>';
                if($ap[$p.'_cho_n'] <= 0)
                    return '<span class="badge badge-success" title="Đã chi lúc '.date('d/m/Y H:i', $ap[$p.'_chi_luc']).'">Đã chi '.$tcMoney($ap[$p.'_sum']).' đ</span>'.$view;
                $amount = $tcMoney($ap[$p.'_cho']).' đ';
                if(!$tcCanPayKind($kind)) return '<b>'.$amount.'</b><span class="dt-sub d-block">chờ chi '.(int)$ap[$p.'_cho_n'].' lệnh</span>'.$view;
                return '<form method="post" action="index.php?com=daotao&amp;act=payTaichinhApproved" class="d-inline tc-pay-form" data-confirm="Xác nhận đã chi '.$label.' '.$amount.' ('.(int)$ap[$p.'_cho_n'].' lệnh đã duyệt) cho khóa này?">'
                    .'<input type="hidden" name="id_khoa" value="'.(int)$ap['id_khoa'].'"><input type="hidden" name="loai" value="'.$kind.'"><input type="hidden" name="nhom" value="'.htmlspecialchars($finance_group).'">'
                    .'<input type="hidden" name="tu_khoa" value="'.($inCourse ? 1 : 0).'"><input type="hidden" name="so_lenh" value="'.(int)$ap[$p.'_cho_n'].'"><input type="hidden" name="tong_tien" value="'.(int)round($ap[$p.'_cho']).'">'
                    .'<input type="hidden" name="csrf" value="'.htmlspecialchars($_SESSION['dt_finance_csrf']).'">'
                    .'<button type="submit" class="btn btn-sm btn-outline-success tc-pay-btn" title="Bấm khi đã chi số tiền này"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><path d="M2 10h20"/></svg>'
                    .'<b>'.$amount.'</b><span class="d-block small">Chờ chi '.(int)$ap[$p.'_cho_n'].' lệnh · bấm khi đã chi</span></button></form>'.$view;
            };
        ?>
        <?php if(!empty($finance_approved)): $apTu = 0; $apTt = 0; foreach($finance_approved as $ap) { $apTu += $ap['tu_cho']; $apTt += $ap['tt_cho']; } ?>
        <details id="tc-approved" class="tc-due tc-approved mb-3" <?=$finance_course || ($apTu + $apTt) <= 0 ? '' : 'open'?>>
            <summary><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1 text-success" aria-hidden="true"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg><strong>Tổng tiền đã duyệt theo khóa</strong>
                <small class="text-muted ml-1">Chờ chi: tạm ứng <?=$tcMoney($apTu)?> đ · thanh toán <?=$tcMoney($apTt)?> đ. Chi xong thì bấm vào số tiền để ghi nhận đã thanh toán.</small></summary>
            <div class="table-responsive"><table class="table table-sm table-hover mb-0"><thead><tr><th>Khóa</th><th class="text-right">Tạm ứng đã duyệt</th><th class="text-right">Thanh toán đã duyệt</th><th class="text-right">Còn chờ chi</th><th>Duyệt gần nhất</th><th></th></tr></thead><tbody>
            <?php foreach($finance_approved as $ap): ?>
                <tr<?=(int)$ap['id_khoa'] === (int)$finance_course ? ' class="table-active"' : ''?>><td><strong><?=htmlspecialchars(trim((string)$ap['ten_khoa']) !== '' ? $ap['ten_khoa'] : (string)$ap['ma_khoa'])?></strong></td>
                    <td class="text-right"><?=$tcApprovedLink($ap, 'tam_ung')?></td>
                    <td class="text-right"><?=$tcApprovedLink($ap, 'thanh_toan')?></td>
                    <td class="text-right"><?=($ap['tu_cho'] + $ap['tt_cho']) > 0 ? '<b>'.$tcMoney($ap['tu_cho'] + $ap['tt_cho']).' đ</b>' : '<span class="badge badge-success">Đã chi hết</span>'?></td>
                    <td><?=$ap['duyet_cuoi'] ? date('d/m/Y H:i', $ap['duyet_cuoi']) : ''?></td>
                    <td class="text-right"><a class="btn btn-xs btn-outline-primary" href="<?=htmlspecialchars('index.php?'.http_build_query(array('com'=>'daotao','act'=>'taichinh','id_khoa'=>(int)$ap['id_khoa'],'nhom'=>$finance_group)))?>#tc-approved-note">Mở khóa <i class="fas fa-chevron-right" aria-hidden="true"></i></a></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </details>
        <?php endif; ?>

        <?php if(!empty($finance_waiting)): $waitSum = 0; foreach($finance_waiting as $w) $waitSum += (float)$w['tam_ung']; ?>
        <details class="tc-due mb-3" <?=$finance_course ? '' : 'open'?>>
            <summary><i class="fas fa-hourglass-half mr-1" aria-hidden="true"></i><strong><?=count($finance_waiting)?> học viên chờ thanh toán</strong>
                <small class="text-muted ml-1">Đã tạm ứng + đã đạt DAT, chưa thanh toán · tổng tạm ứng <?=$tcMoney($waitSum)?> đ. Bấm vào dòng để mở khóa.</small></summary>
            <div class="table-responsive"><table class="table table-sm mb-0"><thead><tr><th>Học viên</th><th>Khóa</th><th>Hạng · Nhóm</th><th>Giáo viên</th><th>Ngày tạm ứng</th><th class="text-right">Đã tạm ứng (đ)</th><th></th></tr></thead><tbody>
            <?php foreach($finance_waiting as $w): ?>
                <tr><td><strong><?=htmlspecialchars($w['hoten'])?></strong><div class="dt-sub"><?=htmlspecialchars($w['cccd'])?></div></td>
                    <td><?=htmlspecialchars(trim((string)$w['ten_khoa']) !== '' ? $w['ten_khoa'] : $w['ma_khoa'])?></td>
                    <td><?=htmlspecialchars($w['hang'])?> <span class="dt-tag <?=$w['nhom']==='BT'?'is-muted':''?>"><?=htmlspecialchars($w['nhom'])?></span></td>
                    <td><?=htmlspecialchars($w['gv_hoten'])?></td>
                    <td><?=$w['ngay_tu'] ? date('d/m/Y', strtotime($w['ngay_tu'])) : ''?></td>
                    <td class="text-right"><?=$tcMoney($w['tam_ung'])?></td>
                    <td class="text-right"><a class="btn btn-xs btn-outline-primary" href="<?=htmlspecialchars('index.php?'.http_build_query(array('com'=>'daotao','act'=>'taichinh','id_khoa'=>(int)$w['id_khoa'],'hl'=>$w['cccd'])))?>#tc-list">Thanh toán <i class="fas fa-chevron-right" aria-hidden="true"></i></a></td></tr>
            <?php endforeach; ?>
            </tbody></table></div>
        </details>
        <?php endif; ?>

        <?php if(!empty($finance_due)): $dueLate = count(array_filter($finance_due, function($x) { return $x['con_lai'] < 0; })); ?>
        <details class="tc-due mb-3" <?=$finance_course ? '' : 'open'?>>
            <summary><i class="fas fa-bell mr-1" aria-hidden="true"></i><strong><?=count($finance_due)?> khóa cần tạm ứng</strong>
                <?php if($dueLate): ?><span class="badge badge-danger"><?=$dueLate?> quá hạn</span><?php endif; ?>
                <small class="text-muted ml-1">B, C1: <?=(int)$tcCfg['nhac_b']?> ngày · B lên C, CE: <?=(int)$tcCfg['nhac_c']?> ngày sau khai giảng. Bấm vào khóa để mở.</small></summary>
            <div class="tc-due-list">
            <?php foreach($finance_due as $due): ?>
                <a class="tc-due-row <?=(int)$due['id']===(int)$finance_course?'is-current':''?>" href="index.php?com=daotao&amp;act=taichinh&amp;id_khoa=<?=(int)$due['id']?>">
                    <strong><?=htmlspecialchars($due['ten_khoa'] !== '' ? $due['ten_khoa'] : $due['ma_khoa'])?></strong>
                    <span class="text-muted">KG <?=date('d/m/Y', strtotime($due['ngay_khaigiang']))?> · hạn <?=date('d/m/Y', strtotime($due['han']))?></span>
                    <?php if($due['con_lai'] < 0): ?><span class="badge badge-danger">Quá hạn <?=abs((int)$due['con_lai'])?> ngày</span><?php elseif($due['con_lai'] === 0): ?><span class="badge badge-danger">Hôm nay</span><?php else: ?><span class="badge badge-warning">Còn <?=(int)$due['con_lai']?> ngày</span><?php endif; ?>
                    <span class="ml-auto small"><?=(int)$due['chua_tam_ung']?>/<?=(int)$due['tong']?> chưa tạm ứng <i class="fas fa-chevron-right text-muted ml-1" aria-hidden="true"></i></span>
                </a>
            <?php endforeach; ?>
            </div>
        </details>
        <?php endif; ?>

        <?php if($tcCanEdit || $tcCanConfig): ?>
        <details class="tc-config mb-3" style="order:10">
            <summary><i class="fas fa-sliders-h mr-1" aria-hidden="true"></i><strong>Cấu hình đơn giá, định mức km, nhóm BT</strong> <small class="text-muted">(lương/km A <?=$tcMoney($tcCfg['luong_A'])?> · B <?=$tcMoney($tcCfg['luong_B'])?> · C1 <?=$tcMoney($tcCfg['luong_C1'])?> · E <?=$tcMoney($tcCfg['luong_E'])?>)</small></summary>
            <form method="post" action="index.php?com=daotao&amp;act=saveTaichinhConfig" class="pt-2">
                <input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['dt_finance_csrf'])?>"><input type="hidden" name="id_khoa" value="<?=(int)$finance_course?>">
                <?php $tcIsAdmin = $tcCanConfig;
                $tcField = function($key, $label, $suffix = 'đ') use ($tcCfg, $tcIsAdmin) {
                    return '<div class="col-6 col-md-3 col-xl-2 form-group mb-2"><label class="small mb-0">'.$label.'</label><div class="input-group input-group-sm"><input type="number" min="0" step="any" required class="form-control" name="cfg['.$key.']" value="'.htmlspecialchars((string)(0 + $tcCfg[$key])).'"'.($tcIsAdmin ? '' : ' disabled').'><div class="input-group-append"><span class="input-group-text">'.$suffix.'</span></div></div></div>';
                }; ?>
                <div class="tc-config-title"><i class="fas fa-user-clock" aria-hidden="true"></i>Đơn giá lương học đường (nhân định mức km)</div>
                <div class="form-row"><?=$tcField('luong_A','A · B số sàn','đ/km')?><?=$tcField('luong_B','B · số tự động','đ/km')?><?=$tcField('luong_C1','C1 · số sàn','đ/km')?><?=$tcField('luong_E','E · B lên C, CE','đ/km')?></div>
                <div class="tc-config-title"><i class="fas fa-road" aria-hidden="true"></i>Định mức km tính nhiên liệu</div>
                <div class="form-row"><?=$tcField('km_b1_san','B số sàn · số sàn','km')?><?=$tcField('km_b1_td','B số sàn · tự động','km')?><?=$tcField('km_b11_td','B tự động','km')?><?=$tcField('km_c1_san','C1 · số sàn','km')?><?=$tcField('km_c1_td','C1 · tự động','km')?><?=$tcField('km_c_san','B lên C, CE','km')?></div>
                <div class="tc-config-title"><i class="fas fa-gas-pump" aria-hidden="true"></i>Tiêu hao &amp; học hình (CK; khóa chưa nhập hệ đào tạo tính như CK)</div>
                <div class="form-row"><?=$tcField('hao_xang_7','Xăng xe 7 chỗ','lít/100km')?><?=$tcField('hao_xang','Xăng xe 4 chỗ','lít/100km')?><?=$tcField('hao_dau','Dầu','lít/100km')?><?=$tcField('hinh_lit_gio','Học hình','lít/giờ')?><?=$tcField('hinh_gio','Học hình','giờ')?><?=$tcField('hinh_don_gia','Lương học hình / HV','đ')?>
                <div class="col-6 col-md-3 col-xl-2 form-group mb-2"><label class="small mb-0">Loại xe mặc định (GV chưa chọn)</label><select class="form-control form-control-sm" name="cfg[xe_mac_dinh]"<?=$tcIsAdmin ? '' : ' disabled'?>><option value="7" <?=(int)$tcCfg['xe_mac_dinh']!==4?'selected':''?>>Xe 7 chỗ</option><option value="4" <?=(int)$tcCfg['xe_mac_dinh']===4?'selected':''?>>Xe 4 chỗ</option></select></div></div>
                <div class="tc-config-title"><i class="fas fa-file-signature" aria-hidden="true"></i>Tiêu đề &amp; người ký trên Excel xuất theo mẫu</div>
                <div class="form-row"><?php foreach(array('don_vi'=>'Đơn vị (dòng 1)','cong_ty'=>'Công ty (dòng 2)','ky_giam_doc'=>'Giám đốc','ky_bp2'=>'BP tiếp nhận hồ sơ / Chiêu sinh','ky_nguoi_lap'=>'Người lập') as $key => $label): ?><div class="col-12 col-md-6 col-xl-4 form-group mb-2"><label class="small mb-0"><?=$label?></label><input type="text" maxlength="120" class="form-control form-control-sm" name="cfg[<?=$key?>]" value="<?=htmlspecialchars((string)$tcCfg[$key])?>"<?=$tcIsAdmin ? '' : ' disabled'?>></div><?php endforeach; ?></div>
                <div class="tc-config-title"><i class="fas fa-bell" aria-hidden="true"></i>Nhắc tạm ứng</div>
                <div class="form-row"><?=$tcField('nhac_b','B, C1 sau khai giảng','ngày')?><?=$tcField('nhac_c','B lên C, CE sau KG','ngày')?><?=$tcField('nhac_gan_day','Chỉ nhắc khóa KG trong','ngày')?></div>
                <div class="tc-config-title"><i class="fas fa-users" aria-hidden="true"></i>Nhóm BT theo hạng (mặc định, sửa tay được khi nhập)</div>
                <div class="table-responsive"><table class="table table-sm mb-2"><thead><tr><th>Hạng</th><th>Tạm ứng thuê xe</th><th>Tạm ứng nhiên liệu</th><th>Lương</th></tr></thead><tbody>
                <?php foreach(dt_tc_hang_list() as $hang => $hangLabel): ?><tr><td><?=htmlspecialchars($hangLabel)?></td>
                    <?php foreach(array('thue_xe','nhien_lieu','luong') as $field): ?><td><input type="number" min="0" step="1" required class="form-control form-control-sm" name="cfg[bt_<?=$hang?>_<?=$field?>]" value="<?=htmlspecialchars((string)(0 + $tcCfg['bt_'.$hang.'_'.$field]))?>"<?=$tcIsAdmin ? '' : ' disabled'?>></td><?php endforeach; ?></tr><?php endforeach; ?>
                </tbody></table></div>
                <?php if($tcIsAdmin): ?><button class="btn btn-sm bg-gradient-success"><i class="fas fa-save mr-1" aria-hidden="true"></i>Lưu cấu hình</button><?php else: ?><small class="text-muted"><i class="fas fa-lock mr-1" aria-hidden="true"></i>Cần quyền “Cấu hình đơn giá” để sửa.</small><?php endif; ?>
            </form>
        </details>
        <?php endif; ?>

        <form method="get" class="form-inline mb-3 tc-filter">
            <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="taichinh">
            <input type="hidden" name="source_khoa" value="<?=htmlspecialchars($finance_source_course)?>">
            <select name="id_khoa" class="form-control form-control-sm mr-2 tc-course-select" aria-label="Khóa" onchange="this.form.submit()"><option value="0">Chọn khóa</option><?php foreach($finance_courses as $course): ?><option value="<?=(int)$course['id']?>" <?=(int)$course['id']===$finance_course?'selected':''?>><?=htmlspecialchars(course_option_label($course))?></option><?php endforeach; ?></select>
            <select name="nhom" class="form-control form-control-sm mr-2" aria-label="Nhóm" onchange="this.form.submit()"><option value="">Tất cả nhóm</option><?php foreach(array('BT','CK','DAT') as $group): ?><option value="<?=$group?>" <?=$finance_group===$group?'selected':''?>>Nhóm <?=$group?></option><?php endforeach; ?></select>
            <button class="btn btn-sm bg-gradient-primary mr-2"><i class="fas fa-filter mr-1" aria-hidden="true"></i>Lọc</button>
        </form>
        <?php if($finance_course && dt_can('taichinh','export')): ?>
        <form method="get" class="form-inline mb-3 tc-export" action="index.php">
            <input type="hidden" name="com" value="daotao"><input type="hidden" name="act" value="exportTaichinhMau"><input type="hidden" name="id_khoa" value="<?=(int)$finance_course?>">
            <span class="mr-2 small font-weight-bold"><i class="fas fa-file-excel mr-1 text-success" aria-hidden="true"></i>Xuất Excel theo mẫu</span>
            <label class="small mr-1 mb-0" for="tc-from">Từ ngày</label><input id="tc-from" type="date" name="tu_ngay" class="form-control form-control-sm mr-2">
            <label class="small mr-1 mb-0" for="tc-to">đến</label><input id="tc-to" type="date" name="den_ngay" class="form-control form-control-sm mr-2">
            <button class="btn btn-sm bg-gradient-info mr-1" name="loai" value="tam_ung"><i class="fas fa-hand-holding-usd mr-1" aria-hidden="true"></i>Danh sách tạm ứng</button>
            <button class="btn btn-sm bg-gradient-success" name="loai" value="thanh_toan"><i class="fas fa-flag-checkered mr-1" aria-hidden="true"></i>Danh sách thanh toán</button>
            <small class="text-muted ml-2">Để trống ngày = cả khóa. Nhóm theo giáo viên, tên A–Z.</small>
        </form>
        <?php endif; ?>

        <?php if($finance_course && $tcCanEdit): ?>
        <?php $tcDaily = $finance_daily ?? array('xang' => 0, 'dau' => 0, 'n_xang' => 0, 'n_dau' => 0, 'from' => '', 'to' => ''); $tcDailyTu = $finance_daily_tu ?? $tcDaily; ?>
        <div class="tc-daily-price small mb-2" role="note">
            <i class="fas fa-gas-pump mr-1" aria-hidden="true"></i>
            <?php if($tcDaily['xang'] > 0 || $tcDaily['dau'] > 0): ?>
            Giá XD bình quân theo ngày <?=$tcDaily['from'] ? date('d/m/Y', strtotime($tcDaily['from'])) : ''?> → <?=$tcDaily['to'] ? date('d/m/Y', strtotime($tcDaily['to'])) : ''?>:
            <strong>xăng <?=$tcMoney($tcDaily['xang'])?> đ</strong> (<?=$tcDaily['n_xang']?> ngày) · <strong>dầu <?=$tcMoney($tcDaily['dau'])?> đ</strong> (<?=$tcDaily['n_dau']?> ngày) — tự áp khi thanh toán, không cần nhập X1/D1, X2/D2.
            <?php elseif($tcDaily['from'] === ''): ?>
            Khóa chưa có ngày khai giảng nên chưa tính được giá XD theo ngày — nhập X1/D1, X2/D2 như cũ.
            <?php else: ?>
            Chưa có giá XD theo ngày trong khoảng KG → MK — nhập X1/D1, X2/D2 như cũ hoặc bổ sung giá ngày.
            <?php endif; ?>
            <a class="ml-1" href="index.php?com=daotao&amp;act=giaXd"><i class="fas fa-calendar-day mr-1" aria-hidden="true"></i>Giá XD theo ngày</a>
        </div>
        <form id="dt-finance-form" method="post" action="index.php?com=daotao&amp;act=saveTaichinh" class="tc-action mb-3" data-xbq="<?=(int)$tcDaily['xang']?>" data-dbq="<?=(int)$tcDaily['dau']?>" data-xtu="<?=(int)$tcDailyTu['xang']?>" data-dtu="<?=(int)$tcDailyTu['dau']?>">
            <input type="hidden" name="id_khoa" value="<?=$finance_course?>"><input type="hidden" name="nhom" value="<?=htmlspecialchars($finance_group)?>"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['dt_finance_csrf'])?>"><input type="hidden" name="request_key" value="<?=bin2hex(random_bytes(16))?>">
            <div class="tc-mode mb-2" role="radiogroup" aria-label="Loại giao dịch">
                <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="tc-mode-advance" name="loai" value="tam_ung" class="custom-control-input" <?=$tcMode==='tam_ung'?'checked':''?><?=$tcCanAdvance?'':' disabled'?>><label class="custom-control-label" for="tc-mode-advance"><i class="fas fa-hand-holding-usd mr-1 text-primary" aria-hidden="true"></i>Tạm ứng</label></div>
                <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="tc-mode-payment" name="loai" value="thanh_toan" class="custom-control-input" <?=$tcMode==='thanh_toan'?'checked':''?><?=$tcCanPay?'':' disabled'?>><label class="custom-control-label" for="tc-mode-payment"><i class="fas fa-flag-checkered mr-1 text-success" aria-hidden="true"></i>Thanh toán tốt nghiệp</label></div>
            </div>
            <div class="form-row align-items-end">
                <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0">Ngày</label><input required type="date" name="ngay" value="<?=$tcVal('ngay', date('Y-m-d'))?>" class="form-control form-control-sm"></div>
                <div class="col-12 col-md-3 form-group mb-2" data-finance-advance><label class="small mb-0" for="tc-common-advance"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="mr-1" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="12" cy="12" r="3"/></svg>Mức tạm ứng chung / học viên (đ)</label><input id="tc-common-advance" type="number" min="1" max="9999999999999" step="1" name="so_tien_tu_chung" value="<?=$tcVal('so_tien_tu_chung')?>" class="form-control form-control-sm" placeholder="Để trống: dùng số tiền từng dòng" aria-describedby="tc-common-advance-help"></div>
                <div class="col-6 col-md-2 form-group mb-2" data-finance-advance><label class="small mb-0"><i class="fas fa-gas-pump mr-1" aria-hidden="true"></i>Giá xăng X1 (đ/lít)</label><input type="number" min="0" step="1" name="gia_xang_tu" value="<?=$tcVal('gia_xang_tu')?>" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-2 form-group mb-2" data-finance-advance><label class="small mb-0"><i class="fas fa-oil-can mr-1" aria-hidden="true"></i>Giá dầu D1 (đ/lít)</label><input type="number" min="0" step="1" name="gia_dau_tu" value="<?=$tcVal('gia_dau_tu')?>" class="form-control form-control-sm"></div>
                <div class="col-12 col-md-3 form-group mb-2" data-finance-settlement hidden><label class="small mb-0" for="tc-common-payment"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" class="mr-1" aria-hidden="true"><rect x="2" y="5" width="20" height="14" rx="2"/><circle cx="12" cy="12" r="3"/></svg>Mức thanh toán chung / học viên (đ)</label><input id="tc-common-payment" type="number" min="1" max="9999999999999" step="1" name="so_tien_tt_chung" value="<?=$tcVal('so_tien_tt_chung')?>" class="form-control form-control-sm" placeholder="Để trống: tự tính / số tiền từng dòng" aria-describedby="tc-common-payment-help"></div>
                <div class="col-6 col-md-2 form-group mb-2" data-finance-settlement hidden><label class="small mb-0"><i class="fas fa-gas-pump mr-1" aria-hidden="true"></i>Giá xăng X2 (đ/lít)</label><input type="number" min="0" step="1" name="gia_xang" value="<?=$tcVal('gia_xang')?>" class="form-control form-control-sm"></div>
                <div class="col-6 col-md-2 form-group mb-2" data-finance-settlement hidden><label class="small mb-0"><i class="fas fa-oil-can mr-1" aria-hidden="true"></i>Giá dầu D2 (đ/lít)</label><input type="number" min="0" step="1" name="gia_dau" value="<?=$tcVal('gia_dau')?>" class="form-control form-control-sm"></div>
            </div>
            <small id="tc-common-advance-help" class="text-muted d-block mb-2" data-finance-advance>Nhập một mức tiền → tick các học viên (hoặc chọn tất cả) → bấm Lưu tạm ứng một lần. Mức này áp dụng cho mỗi học viên đã chọn, thay cho số tiền từng dòng/công thức; không bắt buộc nhập giá xăng/dầu. B lên C, CE khoán cho GV: không cần giá xăng/dầu, chỉ cần mức chung hoặc số tiền từng dòng.</small>
            <small id="tc-common-payment-help" class="text-muted d-block mb-2" data-finance-settlement hidden>Nhập một mức thanh toán → tick các học viên → bấm Lưu thanh toán một lần. Mức này là số thực chi cho mỗi học viên đã chọn (không trừ tạm ứng), thay cho số tự tính. B lên C, CE khoán cho GV: nhập thẳng số tiền, không cần giá xăng/dầu.</small>
            <?php $tcFuel = dt_tc_fuel_choice($tcForm['nhien_lieu'] ?? ''); ?>
            <div class="tc-fuel mb-2" data-finance-settlement hidden role="radiogroup" aria-labelledby="tc-fuel-label">
                <span id="tc-fuel-label" class="small font-weight-bold mr-2"><svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1" aria-hidden="true"><line x1="3" x2="15" y1="22" y2="22"/><line x1="4" x2="14" y1="9" y2="9"/><path d="M14 22V4a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v18"/><path d="M14 13h2a2 2 0 0 1 2 2v2a2 2 0 0 0 2 2a2 2 0 0 0 2-2V9.83a2 2 0 0 0-.59-1.42L18 5"/></svg>Nhiên liệu thanh toán toàn khóa</span>
                <?php foreach(array('' => 'Theo hạng (B: X · C1: D)', 'X' => 'Xăng (X)', 'D' => 'Dầu (D) · '.$tcHours($tcCfg['hao_dau']).' l/100km') as $fuelValue => $fuelLabel): $fuelId = 'tc-fuel-'.($fuelValue === '' ? 'auto' : strtolower($fuelValue)); ?>
                <div class="custom-control custom-radio custom-control-inline"><input type="radio" id="<?=$fuelId?>" name="nhien_lieu" value="<?=$fuelValue?>" class="custom-control-input" data-bulk-skip <?=$tcFuel===$fuelValue?'checked':''?>><label class="custom-control-label" for="<?=$fuelId?>"><?=htmlspecialchars($fuelLabel)?></label></div>
                <?php endforeach; ?>
                <small class="text-muted d-block">Xăng theo định mức xe 7/4 chỗ của từng giáo viên; dầu theo định mức dầu. C1 bài số tự động luôn tính xăng theo số km cấu hình (<?=$tcHours($tcCfg['km_c1_td'])?> km). B lên C, CE khoán: không đổi.</small>
            </div>
            <?php if($finance_teachers): ?><div class="tc-xe mb-2" data-finance-settlement hidden>
                <span class="small font-weight-bold"><i class="fas fa-car mr-1" aria-hidden="true"></i>Loại xe từng giáo viên <span class="text-muted font-weight-normal">(tính nhiên liệu học đường)</span></span>
                <?php foreach($finance_teachers as $teacher): $teacherSeats = (int)(($tcForm['xe_gv'][$teacher] ?? 0)) ?: ((int)$tcCfg['xe_mac_dinh'] === 4 ? 4 : 7); ?>
                <label class="tc-xe-item"><span><?=htmlspecialchars($teacher)?></span><select class="form-control form-control-sm" name="xe_gv[<?=htmlspecialchars($teacher)?>]" data-bulk-skip data-gv="<?=htmlspecialchars($teacher)?>"><option value="7" <?=$teacherSeats===7?'selected':''?>>7 chỗ · <?=$tcHours($tcCfg['hao_xang_7'])?> l/100km</option><option value="4" <?=$teacherSeats===4?'selected':''?>>4 chỗ · <?=$tcHours($tcCfg['hao_xang'])?> l/100km</option></select></label>
                <?php endforeach; ?></div><?php endif; ?>
            <div class="form-row align-items-end" data-finance-settlement hidden>
                <?php foreach(array('luong_hinh'=>'Lương học hình','khau_hao'=>'Khấu hao xe tập lái','san_tho'=>'Tiền sân thô','chi_phi_khac'=>'Chi phí khác','chieu_sinh'=>'Chi phí chiêu sinh','luong_bt'=>'Lương BT (trống = cấu hình)') as $key => $label): ?>
                <div class="col-6 col-md-2 form-group mb-2"><label class="small mb-0"><?=$label?> / HV (đ)</label><input type="number" min="0" step="1" name="<?=$key?>" value="<?=$tcVal($key)?>" class="form-control form-control-sm"<?=$key==='luong_bt'?' placeholder="Theo hạng"':($key==='luong_hinh'?' placeholder="Tự tính '.$tcMoney($tcCfg['hinh_gio']*$tcCfg['hinh_don_gia']).'"':' placeholder="Nhập tay"')?>></div>
                <?php endforeach; ?>
            </div>
            <div class="d-flex flex-wrap align-items-center">
                <button type="submit" formaction="index.php?com=daotao&amp;act=previewTaichinh" class="btn btn-sm bg-gradient-info mr-2" data-finance-settlement hidden><i class="fas fa-eye mr-1" aria-hidden="true"></i>Xem trước phiếu</button>
                <button type="submit" class="btn btn-sm bg-gradient-success mr-2"><i class="fas fa-save mr-1" aria-hidden="true"></i><span data-finance-submit>Lưu tạm ứng</span> cho <b data-finance-count>0</b> học viên</button>
                <small class="text-muted" data-finance-settlement hidden><i class="fas fa-info-circle mr-1" aria-hidden="true"></i>Chỉ học viên đã đạt DAT mới thanh toán. Lương học đường = đơn giá × định mức km, lương học hình = giờ × đơn giá (tự tính, không cần nhập A/B/C1); KH xe và giờ sân thô nhập tay. Cột Thanh toán tự tính = Tổng lương + (Nhiên liệu − Đã tạm ứng); sửa tay thì lưu đúng số đã sửa. Giá bình quân = (giá lúc tạm ứng + giá lúc thanh toán) / 2.</small>
            </div>
        </form>
        <?php endif; ?>

        <?php if(!empty($finance_preview)): ?>
        <div class="card card-outline card-info mb-3"><div class="card-header py-2"><strong><i class="fas fa-eye mr-1" aria-hidden="true"></i>Xem trước phiếu thanh toán (chưa lưu)</strong></div><div class="card-body p-2">
        <?php foreach($finance_preview as $item): $calc = $item['calc']; $st = $item['student']; ?>
            <?php if(!$calc): ?><div class="alert alert-danger py-1 mb-2"><i class="fas fa-exclamation-triangle mr-1" aria-hidden="true"></i><?=htmlspecialchars(($st ? $st['hoten'].': ' : '').$item['error'])?></div><?php continue; endif; ?>
            <div class="tc-slip mb-3">
                <div class="tc-slip-head"><strong><?=htmlspecialchars($st['hoten'])?></strong> · <?=htmlspecialchars($st['cccd'])?> · <?=htmlspecialchars(dt_tc_hang_list()[$calc['hang']])?> · Nhóm <?=htmlspecialchars($calc['nhom'])?> · GV <?=htmlspecialchars($st['gv_hoten'])?>
                    <small class="text-muted d-block">Giá bình quân: xăng X = <?=$tcMoney($calc['gia_xang_bq'])?> đ · dầu D = <?=$tcMoney($calc['gia_dau_bq'])?> đ<?php if(empty($calc['khoan'])): ?> · Nhiên liệu: <b><?=['X' => 'Xăng (X)', 'D' => 'Dầu (D)'][$calc['nhien_lieu'] ?? ''] ?? 'Theo hạng'?></b><?php endif; ?></small></div>
                <div class="table-responsive"><table class="table table-sm table-bordered mb-0"><thead><tr><th>Nội dung</th><th class="text-right">Tiền lương</th><th class="text-right">Giá NL</th><th class="text-right">Tiền nhiên liệu</th><th>Ghi chú</th></tr></thead><tbody>
                <?php foreach($calc['lines'] as $line): ?><tr><td><?=htmlspecialchars($line['noi_dung'])?></td><td class="text-right"><?=$tcMoney($line['luong'])?></td><td class="text-right"><?=$line['gia'] ? $tcMoney($line['gia']) : ''?></td><td class="text-right"><?=$line['nhien_lieu'] ? $tcMoney($line['nhien_lieu']) : ''?></td><td class="small text-muted"><?=htmlspecialchars($line['ghi_chu'])?></td></tr><?php endforeach; ?>
                <tr class="font-weight-bold"><td>Tổng</td><td class="text-right"><?=$tcMoney($calc['tong_luong'])?></td><td></td><td class="text-right"><?=$tcMoney($calc['tong_nhien_lieu'])?></td><td></td></tr>
                <tr><td colspan="3">Đã tạm ứng <?=$calc['tam_ung_tru'] ? '(trừ vào nhiên liệu)' : '(BT: chỉ theo dõi, không trừ)'?></td><td class="text-right">− <?=$tcMoney($calc['tam_ung_tru'])?></td><td class="small text-muted"><?=$calc['tam_ung'] && !$calc['tam_ung_tru'] ? 'Đã tạm ứng '.$tcMoney($calc['tam_ung']) : ''?></td></tr>
                <tr class="font-weight-bold"><td colspan="3">Nhiên liệu còn lại</td><td class="text-right <?=$calc['nhien_lieu_con_lai'] < 0 ? 'text-danger' : ''?>"><?=$tcMoney($calc['nhien_lieu_con_lai'])?></td><td></td></tr>
                <tr class="font-weight-bold table-success"><td colspan="3">Thực chi = Tổng lương + Nhiên liệu còn lại</td><td class="text-right"><?=$tcMoney($calc['thuc_chi'])?></td><td></td></tr>
                </tbody></table></div>
            </div>
        <?php endforeach; ?>
        </div></div>
        <?php endif; ?>

        <?php if($finance_course): ?>
        <div id="tc-list" class="table-responsive"><table class="table dt-list table-hover"><thead><tr><th><?php if($tcCanEdit): ?><input type="checkbox" class="dt-bulk-all" data-form="dt-finance-form" title="Chọn tất cả" aria-label="Chọn tất cả"><?php endif; ?></th><th>Học viên</th><th>Hạng · Nhóm / Giáo viên</th><th>DAT (giờ sàn / tự động)</th><th class="tc-col-tu" style="min-width:140px">Tạm ứng (đ)<small class="d-block text-muted font-weight-normal">tự tính theo X1/D1 · sửa tay được</small></th><th class="tc-col-tt" style="min-width:140px">Thanh toán (đ)<small class="d-block text-muted font-weight-normal">mở khi đạt DAT · sửa tay được</small></th><th>Trạng thái</th></tr></thead><tbody>
        <?php $tcHl = trim((string)dt_req('hl')); foreach($finance_students as $student): ?><tr<?=$tcHl !== '' && $student['cccd'] === $tcHl ? ' class="tc-hit" id="tc-hit"' : ''?>>
            <td><?php if($tcCanEdit && !$student['da_tt']): ?><input type="checkbox" form="dt-finance-form" class="dt-bulk-item" name="ids[]" value="<?=(int)$student['id']?>" data-dat="<?=($student['dat_dat'] && $student['co_cong_thuc']) ? 1 : 0?>" <?=in_array((int)$student['id'], $tcSelected, true) ? 'checked' : ''?> aria-label="Chọn <?=htmlspecialchars($student['hoten'])?>"><?php endif; ?></td>
            <td><div class="dt-title"><?=htmlspecialchars($student['hoten'])?></div><div class="dt-sub"><?=htmlspecialchars($student['cccd'])?></div></td>
            <td><?=htmlspecialchars($student['hang'])?> <span class="dt-tag <?=$student['nhom']==='BT'?'is-muted':''?>"><?=htmlspecialchars($student['nhom'])?></span><div class="dt-sub"><?=htmlspecialchars($student['gv_hoten'])?></div></td>
            <td><?php if($student['dat_dat']): ?><span class="badge badge-success"><i class="fas fa-check mr-1" aria-hidden="true"></i>Đạt</span><?php else: ?><span class="badge badge-light">Chưa đạt</span><?php endif; ?>
                <div class="dt-sub"><?=$tcHours($student['dat_gio']['d'])?> / <?=$tcHours($student['dat_gio']['c'])?> giờ</div></td>
            <?php $sid = (int)$student['id']; $dk = $student['du_kien']; $canInput = $tcCanAdvance && !$student['da_tt']; $canPayInput = $tcCanPay && !$student['da_tt']; ?>
            <td class="tc-col-tu"><?php if($canInput): ?><input type="number" min="0" step="1" form="dt-finance-form" name="so_tien_tu[<?=$sid?>]" data-row="<?=$sid?>" data-kind="tu"
                    data-lx="<?=(float)$student['lit']['xang']?>" data-ld="<?=(float)$student['lit']['dau']?>" data-bt="<?=(int)$student['bt_tam_ung']?>" data-nhom="<?=htmlspecialchars($student['nhom'])?>" data-khoan="<?=!empty($student['khoan']) ? 1 : 0?>"
                    class="form-control form-control-sm text-right tc-manual" placeholder="<?=$student['nhom']==='BT' ? ($student['bt_tam_ung'] > 0 ? $tcMoney($student['bt_tam_ung']) : 'Nhập số tiền') : 'Nhập số tiền'?>" title="<?=$student['nhom']==='BT' && $student['bt_tam_ung'] <= 0 ? 'BT chưa cấu hình mức tạm ứng theo hạng — nhập tay hoặc cấu hình ở mục Cấu hình đơn giá' : 'Nhập số tiền tạm ứng'?>" aria-label="Tạm ứng cho <?=htmlspecialchars($student['hoten'])?>"><span class="d-block text-right" data-finance-common hidden></span><?php endif; ?>
                <?php if((float)$student['tam_ung'] > 0): ?><div class="dt-sub">Đã tạm ứng <b><?=$tcMoney($student['tam_ung'])?></b></div><?php endif; ?></td>
            <td class="tc-col-tt"><?php if($student['da_tt']): ?><b><?=$tcMoney($student['thanh_toan'])?></b>
                <?php elseif($canPayInput && $dk): ?><input type="number" min="0" step="1" form="dt-finance-form" name="so_tien_tt[<?=$sid?>]" data-row="<?=$sid?>" data-kind="tt"
                    data-fl="<?=htmlspecialchars(json_encode($student['lit_tt']))?>" data-lx4="<?=(float)$student['lit4']['xang']?>" data-lx7="<?=(float)$student['lit7']['xang']?>" data-gv="<?=htmlspecialchars((string)$student['gv_hoten'])?>" data-hinh="<?=(int)$dk['hinh']?>" data-ld="<?=(float)$student['lit']['dau']?>" data-luong="<?=(int)$dk['luong']?>" data-tru="<?=(int)$dk['tru']?>" data-x1="<?=(float)$dk['x1']?>" data-d1="<?=(float)$dk['d1']?>" data-ck="<?=$student['nhom']==='CK' ? 1 : 0?>" data-khoan="<?=!empty($student['khoan']) ? 1 : 0?>"
                    class="form-control form-control-sm text-right tc-manual" placeholder="<?=!empty($student['khoan']) ? 'Khoán: nhập số tiền' : 'nhập X2 / D2'?>" aria-label="Thanh toán cho <?=htmlspecialchars($student['hoten'])?>"><span class="d-block text-right" data-finance-common hidden></span><?php if(!empty($student['khoan'])): ?><div class="dt-sub">Khoán cho GV</div><?php endif; ?>
                <?php else: ?><span class="text-muted small"><i class="fas fa-lock mr-1" aria-hidden="true"></i><?=$student['co_cong_thuc'] ? 'Chờ đạt DAT' : 'Hạng chưa có công thức'?></span><?php endif; ?></td>
            <td><?php if($student['da_tt']): ?><span class="badge badge-success">Đã thanh toán</span><?php elseif((float)$student['tam_ung'] > 0): ?><span class="badge badge-info">Đã tạm ứng</span><?php else: ?><span class="badge badge-secondary">Chưa tạm ứng</span><?php endif; ?></td>
        </tr><?php endforeach; ?>
        <?php if(!$finance_students): ?><tr><td colspan="7" class="text-center text-muted">Khóa này chưa có học viên trong hệ thống Đào tạo (Học viên → Import)</td></tr><?php endif; ?>
        </tbody></table></div>
        <?php else: ?>
        <div class="text-muted text-center py-3"><i class="fas fa-hand-pointer mr-1" aria-hidden="true"></i>Chọn khóa để tạm ứng / thanh toán cho giáo viên.</div>
        <?php endif; ?>
        </div>
        <?php if($finance_course && !empty($finance_course_approved)): $ca = $finance_course_approved; ?>
        <div id="tc-approved-note" class="tc-approved-note d-flex flex-wrap align-items-center mt-3 mb-2" role="note">
            <span><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="mr-1" aria-hidden="true"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg><strong>Tổng đã duyệt trong khóa</strong> <span class="small">· chi xong thì bấm vào số tiền để ghi nhận đã thanh toán</span></span>
            <?php if($ca['tu_n'] > 0): ?><span class="tc-approved-item"><span class="small d-block">Tạm ứng</span><?=$tcApprovedLink($ca, 'tam_ung', true)?></span><?php endif; ?>
            <?php if($ca['tt_n'] > 0): ?><span class="tc-approved-item"><span class="small d-block">Thanh toán</span><?=$tcApprovedLink($ca, 'thanh_toan', true)?></span><?php endif; ?>
        </div>
        <?php endif; ?>
        <?php if($finance_course && !empty($finance_course_teachers)): $tcTeacherTotal = array('so_hv' => 0, 'cho_duyet' => 0, 'tu_sum' => 0, 'tt_sum' => 0, 'tong' => 0, 'cho_chi' => 0); ?>
        <details id="tc-teacher-totals" class="tc-teacher-totals mb-2" open>
            <summary><i class="fas fa-user-tie mr-1" aria-hidden="true"></i>Chi cho giáo viên trong khóa <span class="small text-muted">· xem trước khi duyệt và trước khi chuyển khoản</span></summary>
            <div class="table-responsive"><table class="table table-sm table-bordered mb-0 mt-2">
                <thead><tr><th>Giáo viên</th><th class="text-right">Số HV</th><th class="text-right">Chờ duyệt</th><th class="text-right">Tạm ứng đã duyệt</th><th class="text-right">Thanh toán đã duyệt</th><th class="text-right">Tổng đã duyệt</th><th class="text-right">Còn phải chuyển</th></tr></thead>
                <tbody><?php foreach($finance_course_teachers as $tcTeacher): foreach($tcTeacherTotal as $k => $v) $tcTeacherTotal[$k] += $tcTeacher[$k]; ?>
                <tr><td><?=$tcTeacher['gv_hoten'] !== '' ? htmlspecialchars($tcTeacher['gv_hoten']) : '<span class="text-muted">Chưa gán giáo viên</span>'?></td><td class="text-right"><?=$tcTeacher['so_hv']?></td><td class="text-right<?=$tcTeacher['cho_duyet'] > 0 ? ' text-warning font-weight-bold' : ' text-muted'?>"><?=$tcMoney($tcTeacher['cho_duyet'])?></td><td class="text-right"><?=$tcMoney($tcTeacher['tu_sum'])?></td><td class="text-right"><?=$tcMoney($tcTeacher['tt_sum'])?></td><td class="text-right font-weight-bold"><?=$tcMoney($tcTeacher['tong'])?></td><td class="text-right<?=$tcTeacher['cho_chi'] > 0 ? ' text-danger' : ' text-muted'?>"><?=$tcMoney($tcTeacher['cho_chi'])?></td></tr>
                <?php endforeach; ?></tbody>
                <tfoot><tr class="font-weight-bold"><td>Tổng khóa</td><td class="text-right"><?=$tcTeacherTotal['so_hv']?></td><td class="text-right"><?=$tcMoney($tcTeacherTotal['cho_duyet'])?></td><td class="text-right"><?=$tcMoney($tcTeacherTotal['tu_sum'])?></td><td class="text-right"><?=$tcMoney($tcTeacherTotal['tt_sum'])?></td><td class="text-right"><?=$tcMoney($tcTeacherTotal['tong'])?></td><td class="text-right text-danger"><?=$tcMoney($tcTeacherTotal['cho_chi'])?></td></tr></tfoot>
            </table></div>
        </details>
        <?php endif; ?>
        <?php if($finance_history): ?>
        <h6 class="mt-3"><i class="fas fa-history mr-1" aria-hidden="true"></i>Lịch sử giao dịch trong khóa</h6>
        <div class="table-responsive"><table class="table table-sm">
            <thead><tr><th>Ngày</th><th>Học viên / GV</th><th>Giao dịch</th><th>Trạng thái</th><th class="text-right">Giá xăng / dầu</th><th class="text-right">Lương</th><th class="text-right">Nhiên liệu</th><th class="text-right">Số tiền thực chi</th><th>Người nhập</th><?php if($tcCanChange || $tcCanApprove): ?><th class="text-nowrap"><input type="checkbox" id="tc-del-all" title="Chọn tất cả" aria-label="Chọn tất cả dòng lịch sử"></th><?php endif; ?></tr></thead>
            <tbody><?php foreach($finance_history as $entry): $entryApproved = (int)($entry['duyet_luc'] ?? 0) > 0; ?>
            <tr>
                <td><?=date('d/m/Y', strtotime($entry['ngay']))?></td>
                <td><?=htmlspecialchars($entry['hoten'].' / '.$entry['cccd'])?><div class="dt-sub"><?=htmlspecialchars($entry['gv_hoten'] ?? '')?></div></td>
                <td><?=$entry['loai']==='tam_ung'?'<span class="badge badge-info">Tạm ứng</span>':'<span class="badge badge-success">Thanh toán</span>'?></td>
                <td><?php if($entryApproved): ?><span class="badge badge-success">Đã duyệt</span><div class="dt-sub"><?=htmlspecialchars($entry['duyet_boi'])?> · <?=date('d/m/Y H:i', (int)$entry['duyet_luc'])?></div><?php if((int)($entry['chi_luc'] ?? 0) > 0): ?><div><span class="badge badge-primary">Đã chi</span></div><div class="dt-sub"><?=htmlspecialchars($entry['chi_boi'] ?? '')?> · <?=date('d/m/Y H:i', (int)$entry['chi_luc'])?></div><?php else: ?><div><span class="badge badge-light">Chờ chi</span></div><?php endif; ?><?php else: ?><span class="badge badge-warning">Chờ duyệt</span><?php endif; ?></td>
                <td class="text-right"><?=(float)($entry['gia_xang'] ?? 0) || (float)($entry['gia_dau'] ?? 0) ? $tcMoney($entry['gia_xang'] ?? 0).' / '.$tcMoney($entry['gia_dau'] ?? 0) : ''?></td>
                <?php foreach(array('tien_luong','tien_nhien_lieu','so_tien') as $field): ?><td class="text-right"><?=$tcMoney($entry[$field])?></td><?php endforeach; ?>
                <td><?=htmlspecialchars($entry['nguoi_nhap'])?></td>
                <?php if($tcCanChange || $tcCanApprove): ?><td class="text-nowrap">
                    <?php if(($tcCanChange || $tcCanApprove) && !$entryApproved): ?>
                        <input type="checkbox" class="tc-del-item" value="<?=(int)$entry['id']?>" data-student="<?=(int)$entry['id_hocvien']?>" data-loai="<?=htmlspecialchars($entry['loai'])?>" data-name="<?=htmlspecialchars($entry['hoten'])?>" data-gv="<?=htmlspecialchars((string)($entry['gv_hoten'] ?? ''))?>" data-amount="<?=(int)round((float)$entry['so_tien'])?>" data-date="<?=htmlspecialchars(date('d/m/Y', strtotime($entry['ngay'])))?>" aria-label="Chọn dòng của <?=htmlspecialchars($entry['hoten'])?>">
                    <?php endif; ?>
                    <?php if($tcCanChange && !$entryApproved): ?>
                        <?php if($entry['loai']==='tam_ung' && empty($tcPaidIds[$entry['id_hocvien']])): ?><button type="button" class="btn btn-sm btn-outline-primary tc-entry-edit" data-id="<?=(int)$entry['id']?>" data-amount="<?=(int)$entry['so_tien']?>" data-date="<?=htmlspecialchars($entry['ngay'])?>" title="Sửa tạm ứng"><i class="fas fa-pen" aria-hidden="true"></i></button><?php endif; ?>
                        <button type="button" class="btn btn-sm btn-outline-danger tc-entry-del" data-id="<?=(int)$entry['id']?>" data-name="<?=htmlspecialchars($entry['hoten'])?>" data-loai="<?=htmlspecialchars($entry['loai'])?>" title="Xóa <?=$entry['loai']==='tam_ung'?'tạm ứng':'thanh toán'?>"><i class="fas fa-trash" aria-hidden="true"></i></button>
                    <?php endif; ?>
                    <?php if($tcCanApprove && !$entryApproved): ?><form method="post" action="index.php?com=daotao&amp;act=approveTaichinhEntry" class="d-inline tc-approve-one" data-entry="<?=(int)$entry['id']?>"><input type="hidden" name="id_khoa" value="<?=$finance_course?>"><input type="hidden" name="entry_id" value="<?=(int)$entry['id']?>"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['dt_finance_csrf'])?>"><button type="submit" class="btn btn-sm btn-outline-success" title="Duyệt và khóa giao dịch"><i class="fas fa-check" aria-hidden="true"></i> Duyệt</button></form><?php endif; ?>
                </td><?php endif; ?>
            </tr><?php endforeach; ?></tbody>
        </table></div>
        <?php if($tcCanChange): ?><div class="tc-del-bar mb-2"><button type="button" id="tc-del-selected" class="btn btn-sm btn-outline-danger" disabled><i class="fas fa-trash mr-1" aria-hidden="true"></i>Xóa <b id="tc-del-count">0</b> dòng đã chọn</button> <small class="text-muted">Chỉ giao dịch chưa được admin duyệt mới sửa hoặc xóa được. Muốn xóa tạm ứng của người đã thanh toán, hãy xóa dòng thanh toán trước.</small></div><?php endif; ?>
        <?php if($tcCanApprove): ?>
        <form id="tc-approve-form" method="post" action="index.php?com=daotao&amp;act=approveTaichinhEntries" class="tc-del-bar mb-2">
            <input type="hidden" name="id_khoa" value="<?=(int)$finance_course?>"><input type="hidden" name="nhom" value="<?=htmlspecialchars($finance_group)?>"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['dt_finance_csrf'])?>">
            <button type="submit" id="tc-approve-selected" class="btn btn-sm btn-outline-success" disabled><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mr-1"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>Duyệt <b id="tc-approve-count">0</b> mục đã chọn</button>
            <small class="text-muted">Bấm duyệt sẽ hiện nội dung chi theo từng giáo viên để kiểm tra trước. Sau khi duyệt, các giao dịch bị khóa, không thể sửa hoặc xóa.</small>
        </form>
        <dialog id="tc-approve-preview" class="tc-approve-preview" aria-labelledby="tc-approve-preview-title">
            <div class="tc-ap-head"><h5 id="tc-approve-preview-title" class="mb-0"><svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mr-1"><path d="M2 12s3-7 10-7 10 7 10 7-3 7-10 7-10-7-10-7Z"/><circle cx="12" cy="12" r="3"/></svg>Xem nội dung chi trước khi duyệt</h5><button type="button" class="close tc-ap-cancel" aria-label="Đóng">&times;</button></div>
            <div class="tc-ap-summary" id="tc-ap-summary"></div>
            <div class="tc-ap-body" id="tc-ap-body"></div>
            <div class="tc-ap-foot"><small class="text-muted mr-auto">Sau khi duyệt không thể sửa hoặc xóa.</small><button type="button" class="btn btn-sm btn-outline-secondary tc-ap-cancel">Quay lại</button><button type="button" class="btn btn-sm btn-success" id="tc-ap-confirm"><svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" class="mr-1"><path d="m9 12 2 2 4-4"/><circle cx="12" cy="12" r="10"/></svg>Xác nhận duyệt</button></div>
        </dialog>
        <?php endif; ?>
        <?php endif; ?>
    </div>
</div>
</section>
<style>
.tc-pay-btn{text-align:right;line-height:1.25}
.tc-pay-btn .small{font-weight:400;opacity:.85}
.tc-approve-preview{width:min(760px,94vw);max-height:86vh;padding:0;border:0;border-radius:.6rem;box-shadow:0 18px 48px rgba(15,23,42,.28)}
.tc-approve-preview::backdrop{background:rgba(15,23,42,.45)}
.tc-approve-preview[open]{display:flex;flex-direction:column}
.tc-ap-head,.tc-ap-foot{display:flex;align-items:center;gap:.5rem;padding:.75rem 1rem;border-bottom:1px solid #e5e7eb}
.tc-ap-head{justify-content:space-between}
.tc-ap-foot{border-top:1px solid #e5e7eb;border-bottom:0}
.tc-ap-summary{display:flex;flex-wrap:wrap;gap:.35rem 1.25rem;padding:.6rem 1rem;background:#f8fafc;border-bottom:1px solid #e5e7eb;font-size:.875rem}
.tc-ap-grand{margin-left:auto;color:#14532d}
.tc-ap-body{overflow:auto;padding:.75rem 1rem;font-size:.875rem}
.tc-ap-gv{border:1px solid #e5e7eb;border-radius:.45rem;margin-bottom:.6rem;overflow:hidden}
.tc-ap-gv header{display:flex;justify-content:space-between;gap:.5rem;padding:.45rem .75rem;background:#f1f5f9;font-weight:600}
.tc-ap-gv td{padding:.3rem .75rem}
#tc-approved-note{gap:.5rem 1.25rem;padding:.6rem .9rem;border:1px solid #b7e1c7;border-left:4px solid #1e9e5a;border-radius:.5rem;background:#f1faf4;color:#14532d}
#tc-approved-note a{color:#0b5d33}
#tc-approved-note .tc-approved-item{text-align:right}
.tc-teacher-totals summary{cursor:pointer;font-weight:600}
.tc-daily-price{padding:.45rem .75rem;border-radius:.4rem;background:#f4f8fd;border:1px solid #d6e4f5;color:#1f3a5f}
.tc-manual{-moz-appearance:textfield;appearance:textfield}
.tc-manual::-webkit-outer-spin-button,.tc-manual::-webkit-inner-spin-button{-webkit-appearance:none;margin:0}
.tc-steps{display:flex;flex-wrap:wrap;gap:.5rem;align-items:center;font-size:.85rem}
.tc-steps span{background:#f4f6f9;border-radius:6px;padding:.3rem .6rem}
.tc-steps span .fas{color:#007bff;margin-right:.35rem}
.tc-col-off{opacity:.35}
.tc-source{border:1px solid #dee2e6;border-radius:6px;padding:.5rem .75rem}
.tc-source summary{cursor:pointer}
.tc-flow{display:flex;flex-direction:column}
.tc-due{border:1px solid #f0ad4e;background:#fff8e6;border-radius:6px;padding:.5rem .75rem}
.tc-due summary{cursor:pointer}
.tc-due-list{max-height:240px;overflow:auto;margin-top:.5rem;background:#fff;border:1px solid #f3e2b8;border-radius:6px}
.tc-due-row{display:flex;flex-wrap:wrap;align-items:center;gap:.5rem;padding:.35rem .6rem;border-bottom:1px solid #f3efe2;color:#212529}
.tc-due-row:last-child{border-bottom:0}
.tc-due-row:hover{background:#fff3cd;text-decoration:none}
.tc-due-row.is-current{background:#e7f1ff;border-left:3px solid #007bff}
.tc-course-select{min-width:320px;max-width:100%}
.tc-config{border:1px solid #dee2e6;border-radius:6px;padding:.5rem .75rem}
.tc-config summary{cursor:pointer}
.tc-config-title{font-weight:600;font-size:.85rem;margin:.5rem 0 .25rem}
.tc-config-title .fas{color:#6c757d;margin-right:.35rem}
.tc-action{background:#f8f9fa;border:1px solid #e3e6ea;border-radius:6px;padding:.75rem}
.tc-mode{font-weight:600}
.tc-slip{border:1px solid #dee2e6;border-radius:6px;padding:.5rem}
.tc-slip-head{margin-bottom:.35rem}
.tc-hit{background:#fff3cd!important;box-shadow:inset 3px 0 0 #f0ad4e}
.tc-export{background:#f4faf6;border:1px solid #cfe8d6;border-radius:6px;padding:.4rem .6rem;row-gap:.35rem}
.tc-xe{display:flex;flex-wrap:wrap;gap:.5rem .75rem;align-items:center}
.tc-xe-item{display:flex;align-items:center;gap:.4rem;margin:0;background:#fff;border:1px solid #dee2e6;border-radius:6px;padding:.15rem .4rem;font-weight:400;font-size:.85rem}
.tc-xe-item select{width:auto}
.tc-del-bar{display:flex;gap:.5rem;align-items:center;flex-wrap:wrap}
</style>
<?php if($finance_course && ($tcCanChange || $tcCanApprove)): ?>
<form id="tc-entry-form" method="post" action="" class="d-none"><input type="hidden" name="id_khoa" value="<?=(int)$finance_course?>"><input type="hidden" name="nhom" value="<?=htmlspecialchars($finance_group)?>"><input type="hidden" name="csrf" value="<?=htmlspecialchars($_SESSION['dt_finance_csrf'])?>"><input type="hidden" name="entry_id"><input type="hidden" name="so_tien"><input type="hidden" name="ngay"></form>
<script>
(function(){var f=document.getElementById('tc-entry-form');if(!f)return;
document.addEventListener('click',function(e){var b=e.target.closest('.tc-entry-edit,.tc-entry-del');if(!b)return;
f.entry_id.value=b.dataset.id;
if(b.classList.contains('tc-entry-del')){if(!confirm('Xóa '+(b.dataset.loai==='thanh_toan'?'thanh toán':'tạm ứng')+' của '+b.dataset.name+'? Thao tác không hoàn tác được.'))return;f.entry_id.name='entry_ids[]';f.action='index.php?com=daotao&act=deleteTaichinhEntries';f.submit();return;}
var v=prompt('Số tiền tạm ứng mới (đ):',b.dataset.amount);if(v===null)return;v=v.replace(/[^0-9]/g,'');if(!v||+v<=0){alert('Số tiền không hợp lệ.');return;}
var d=prompt('Ngày (YYYY-MM-DD):',b.dataset.date);if(d===null)return;
f.so_tien.value=v;f.ngay.value=d;f.action='index.php?com=daotao&act=editTaichinhEntry';f.submit();});
var items=function(){return Array.prototype.slice.call(document.querySelectorAll('.tc-del-item'));};
var btn=document.getElementById('tc-del-selected'),cnt=document.getElementById('tc-del-count'),all=document.getElementById('tc-del-all');
var approveForm=document.getElementById('tc-approve-form'),approveBtn=document.getElementById('tc-approve-selected'),approveCount=document.getElementById('tc-approve-count');
function sync(){var list=items(),n=list.filter(function(i){return i.checked;}).length;if(cnt)cnt.textContent=n;if(btn)btn.disabled=!n;if(approveCount)approveCount.textContent=n;if(approveBtn)approveBtn.disabled=!n;if(all){all.checked=list.length>0&&n===list.length;all.indeterminate=n>0&&n<list.length;}}
if(all)all.addEventListener('change',function(){items().forEach(function(i){i.checked=all.checked;});sync();});
document.addEventListener('change',function(e){if(e.target.classList&&e.target.classList.contains('tc-del-item'))sync();});
var apDlg=document.getElementById('tc-approve-preview'),apGo=null;
function apEsc(t){var d=document.createElement('div');d.textContent=t;return d.innerHTML;}
function apMoney(n){return Math.round(n).toLocaleString('vi-VN')+' đ';}
function apPreview(sel,go){
 if(!apDlg||typeof apDlg.showModal!=='function'){if(confirm('Duyệt '+sel.length+' giao dịch? Sau khi duyệt sẽ không thể sửa hoặc xóa.'))go();return;}
 var groups={},order=[],tu=0,tt=0;
 sel.forEach(function(i){var gv=i.dataset.gv||'',a=+i.dataset.amount||0;if(!groups[gv]){groups[gv]={rows:[],sum:0};order.push(gv);}groups[gv].rows.push(i);groups[gv].sum+=a;if(i.dataset.loai==='tam_ung')tu+=a;else tt+=a;});
 order.sort(function(a,b){if(!a!==!b)return a?-1:1;return a.localeCompare(b,'vi');});
 document.getElementById('tc-ap-summary').innerHTML='<span><b>'+sel.length+'</b> giao dịch · <b>'+order.length+'</b> giáo viên</span><span>Tạm ứng <b>'+apMoney(tu)+'</b></span><span>Thanh toán <b>'+apMoney(tt)+'</b></span><span class="tc-ap-grand">Tổng chi <b>'+apMoney(tu+tt)+'</b></span>';
 document.getElementById('tc-ap-body').innerHTML=order.map(function(gv){var g=groups[gv];
  return '<section class="tc-ap-gv"><header><span>'+(gv?apEsc(gv):'<i class="text-muted">Chưa gán giáo viên</i>')+' <small class="text-muted">· '+g.rows.length+' giao dịch</small></span><b>'+apMoney(g.sum)+'</b></header><table class="table table-sm mb-0"><tbody>'+g.rows.map(function(i){return '<tr><td>'+apEsc(i.dataset.name)+'</td><td>'+(i.dataset.loai==='tam_ung'?'<span class="badge badge-info">Tạm ứng</span>':'<span class="badge badge-success">Thanh toán</span>')+'</td><td class="text-muted">'+apEsc(i.dataset.date||'')+'</td><td class="text-right">'+apMoney(+i.dataset.amount||0)+'</td></tr>';}).join('')+'</tbody></table></section>';}).join('');
 document.getElementById('tc-ap-confirm').lastChild.textContent='Xác nhận duyệt '+sel.length+' giao dịch';
 apGo=go;apDlg.showModal();}
if(apDlg){Array.prototype.forEach.call(apDlg.querySelectorAll('.tc-ap-cancel'),function(b){b.addEventListener('click',function(){apGo=null;apDlg.close();});});
 document.getElementById('tc-ap-confirm').addEventListener('click',function(){var go=apGo;apGo=null;apDlg.close();if(go)go();});}
if(approveForm)approveForm.addEventListener('submit',function(e){
 e.preventDefault();var sel=items().filter(function(i){return i.checked;});if(!sel.length)return;
 apPreview(sel,function(){
 Array.prototype.forEach.call(approveForm.querySelectorAll('[name="entry_ids[]"]'),function(i){i.remove();});
 sel.forEach(function(i){var h=document.createElement('input');h.type='hidden';h.name='entry_ids[]';h.value=i.value;approveForm.appendChild(h);});
 approveForm.submit();});});
Array.prototype.forEach.call(document.querySelectorAll('.tc-approve-one'),function(f){f.addEventListener('submit',function(e){
 e.preventDefault();var box=document.querySelector('.tc-del-item[value="'+f.dataset.entry+'"]');
 if(!box){if(confirm('Admin duyệt giao dịch này? Sau khi duyệt sẽ không thể sửa hoặc xóa.'))f.submit();return;}
 apPreview([box],function(){f.submit();});});});
if(btn)btn.addEventListener('click',function(){
 var sel=items().filter(function(i){return i.checked;});if(!sel.length)return;
 var payStudents={};sel.forEach(function(i){if(i.dataset.loai==='thanh_toan')payStudents[i.dataset.student]=1;});
 var paid=<?=json_encode(array_map('strval',array_keys($tcPaidIds ?? array())))?>,bad=[];
 sel.forEach(function(i){if(i.dataset.loai==='tam_ung'&&paid.indexOf(i.dataset.student)>=0&&!payStudents[i.dataset.student])bad.push(i.dataset.name);});
 if(bad.length){alert('Đã thanh toán tốt nghiệp: '+bad.join(', ')+'.\nHãy chọn cả dòng thanh toán của học viên này (xóa thanh toán trước) rồi xóa lại.');return;}
 var names=sel.slice(0,8).map(function(i){return '• '+i.dataset.name+' ('+(i.dataset.loai==='thanh_toan'?'thanh toán':'tạm ứng')+')';}).join('\n');
 if(!confirm('Xóa '+sel.length+' dòng giao dịch?\n'+names+(sel.length>8?'\n… và '+(sel.length-8)+' dòng khác':'')+'\n\nThao tác không hoàn tác được.'))return;
 f.entry_id.remove();sel.forEach(function(i){var h=document.createElement('input');h.type='hidden';h.name='entry_ids[]';h.value=i.value;f.appendChild(h);});
 f.action='index.php?com=daotao&act=deleteTaichinhEntries';f.submit();});
sync();
var hit=document.getElementById('tc-hit');if(hit)hit.scrollIntoView({block:'center'});
})();
</script>
<?php endif; ?>
<?php if($finance_course && $tcCanEdit): ?>
<script>
(function(){
    var form=document.getElementById('dt-finance-form');
    if(!form) return;
    var radios=form.querySelectorAll('[name="loai"]');
    var items=document.querySelectorAll('.dt-bulk-item[form="dt-finance-form"]');
    function mode(){var c=form.querySelector('[name="loai"]:checked');return c?c.value:'tam_ung';}
    function updateCount(){
        var n=0,available=0;Array.prototype.forEach.call(items,function(i){if(i.disabled)i.checked=false;else available++;if(i.checked)n++;});
        form.querySelector('[data-finance-count]').textContent=n;
        var all=document.querySelector('.dt-bulk-all[data-form="dt-finance-form"]');
        if(all){all.checked=available>0&&n===available;all.indeterminate=n>0&&n<available;}
    }
    function updateMode(){
        var isAdvance=mode()==='tam_ung';
        Array.prototype.forEach.call(form.querySelectorAll('[data-finance-advance]'),function(el){el.hidden=!isAdvance;el.querySelectorAll('input,select').forEach(function(i){i.disabled=!isAdvance;});});
        Array.prototype.forEach.call(form.querySelectorAll('[data-finance-settlement]'),function(el){el.hidden=isAdvance;el.querySelectorAll('input,select').forEach(function(i){i.disabled=isAdvance;});});
        form.querySelector('[data-finance-submit]').textContent=isAdvance?'Lưu tạm ứng':'Lưu thanh toán';
        Array.prototype.forEach.call(items,function(i){
            var blocked=!isAdvance&&i.getAttribute('data-dat')!=='1';
            i.disabled=blocked; if(blocked) i.checked=false;
            i.title=blocked?'Chưa đạt DAT, chưa thanh toán được':'';
        });
        document.querySelectorAll('.tc-col-tu').forEach(function(c){c.classList.toggle('tc-col-off',!isAdvance);});
        document.querySelectorAll('.tc-col-tt').forEach(function(c){c.classList.toggle('tc-col-off',isAdvance);});
        document.querySelectorAll('.tc-manual').forEach(function(i){i.disabled=(i.getAttribute('data-kind')==='tu')!==isAdvance;});
        recalc();
        updateCount();
    }
    function num(name){var el=form.querySelector('[name="'+name+'"]');return el?Number(el.value)||0:0;}
    function avg(a,b){return a>0?(a+b)/2:b;}
    function fmt(n){return Math.round(n).toLocaleString('vi-VN');}
    function recalc(){
        var xbq=Number(form.dataset.xbq)||0,dbq=Number(form.dataset.dbq)||0;
        var x1=num('gia_xang_tu')||Number(form.dataset.xtu)||0,d1=num('gia_dau_tu')||Number(form.dataset.dtu)||0,x2=xbq||num('gia_xang'),d2=dbq||num('gia_dau');
        var isAdvance=mode()==='tam_ung',common=num('so_tien_tu_chung'),commonPay=num('so_tien_tt_chung');
        var lh=num('luong_hinh');
        var xe={};form.querySelectorAll('select[data-gv]').forEach(function(sel){xe[sel.getAttribute('data-gv')]=sel.value;});
        var fuelEl=form.querySelector('input[name="nhien_lieu"]:checked'),fuel=fuelEl&&fuelEl.value?fuelEl.value:'auto';
        document.querySelectorAll('.tc-manual').forEach(function(i){
            var isTu=i.dataset.kind==='tu',amount=isTu?common:commonPay,active=isTu===isAdvance;
            var useCommon=active&&amount>0,display=i.parentNode.querySelector('[data-finance-common]');
            i.hidden=useCommon;i.disabled=!active||useCommon;
            if(display){display.hidden=!useCommon;display.textContent=useCommon?fmt(amount):'';}
            if(useCommon)return;
            if(i.dataset.khoan==='1'){i.placeholder='Khoán: nhập số tiền';if(i.dataset.touched!=='1')i.value='';return;}
            var ld=Number(i.dataset.ld)||0,v,lx;
            if(i.dataset.kind==='tt'){var fl={};try{fl=JSON.parse(i.dataset.fl||'{}');}catch(err){}var fp=(fl[fuel]||{})[xe[i.dataset.gv]==='4'?'4':'7'];if(fp){lx=Number(fp[0])||0;ld=Number(fp[1])||0;}else{lx=Number((xe[i.dataset.gv]==='4'?i.dataset.lx4:i.dataset.lx7))||0;}}else{lx=Number(i.dataset.lx)||0;}
            var extra=num('khau_hao')+num('san_tho')+num('chi_phi_khac')+num('chieu_sinh')+(lh>0?lh-(Number(i.dataset.hinh)||0):0);
            if(i.dataset.kind==='tu'){
                v=i.dataset.nhom==='BT'?Number(i.dataset.bt)||0:lx*x1+ld*d1;
            }else{
                if((lx>0&&!x2)||(ld>0&&!d2)){v=0;}
                else{
                    var luong=Number(i.dataset.luong)||0;
                    v=luong+extra+lx*(xbq||avg(Number(i.dataset.x1)||0,x2))+ld*(dbq||avg(Number(i.dataset.d1)||0,d2))-(Number(i.dataset.tru)||0);
                }
            }
            i.placeholder=v>0?fmt(v):(i.dataset.kind==='tu'?(i.dataset.nhom==='BT'?'Nhập số tiền':'Nhập số tiền'):'nhập X2 / D2');
            if(i.dataset.touched!=='1')i.value=v>0?Math.round(v):'';
        });
    }
    form.addEventListener('change',function(e){if(e.target.matches&&(e.target.matches('select[data-gv]')||e.target.matches('input[name="nhien_lieu"]')))recalc();});
    form.addEventListener('input',function(e){if(['so_tien_tu_chung','so_tien_tt_chung','gia_xang_tu','gia_dau_tu','gia_xang','gia_dau','luong_hinh','khau_hao','san_tho','chi_phi_khac','chieu_sinh'].indexOf(e.target.name)>=0)recalc();});
    Array.prototype.forEach.call(radios,function(r){r.addEventListener('change',updateMode);});
    document.addEventListener('change',function(e){if(e.target.classList&&(e.target.classList.contains('dt-bulk-item')||e.target.classList.contains('dt-bulk-all')))setTimeout(updateCount,0);});
    form.addEventListener('submit',function(e){
        var n=Number(form.querySelector('[data-finance-count]').textContent);
        if(!n){e.preventDefault();alert('Chọn ít nhất 1 học viên.');return;}
        // Ô tự điền: không gửi, để máy chủ tính lại chính xác; chỉ gửi ô đã sửa tay.
        document.querySelectorAll('.tc-manual').forEach(function(i){if(i.dataset.touched!=='1')i.value='';});
    });
    document.addEventListener('input',function(e){
        if(!e.target.classList||!e.target.classList.contains('tc-manual'))return;
        e.target.dataset.touched=e.target.value===''?'0':'1';
        var cb=document.querySelector('.dt-bulk-item[value="'+e.target.getAttribute('data-row')+'"]');
        if(cb&&!cb.disabled&&e.target.value!==''){cb.checked=true;updateCount();}
        if(e.target.value==='')recalc();
    });
    updateMode();
})();
</script>
<?php endif; ?>
<script>
document.querySelectorAll('.tc-pay-form').forEach(function(f){f.addEventListener('submit',function(e){if(!confirm(f.getAttribute('data-confirm'))){e.preventDefault();return;}var b=f.querySelector('button');if(b)b.disabled=true;});});
</script>
