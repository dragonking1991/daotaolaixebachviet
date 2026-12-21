<?php
	include "ajax_config.php";
	require_once __DIR__.'/../libraries/rate_limit.php';
	
	$cccd = (isset($_POST['cccd']) && $_POST['cccd'] !='') ? htmlspecialchars($_POST['cccd']) : '';
	$type = (isset($_POST['type']) && $_POST['type'] !='') ? htmlspecialchars($_POST['type']) : '';
	$id_kysathach = (isset($_POST['id_kysathach']) && $_POST['id_kysathach'] !='') ? (int)$_POST['id_kysathach'] : 0;
	$cccd = trim($cccd);
	$cccd2 = '';
	$e = function($v) { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8', false); };

	if (strlen($cccd) == 11) {
	    $cccd2 = '0' . $cccd;
	}
	else if (strlen($cccd) == 12 && substr($cccd, 0, 1) === '0') {
	    $cccd2 = substr($cccd, 1);
	}

	$kysathach_filter = '';
	if($type == 'qr' && $id_kysathach > 0) {
		$kysathach_filter = ' and id_kysathach = '.(int)$id_kysathach;
	}

	$tracuuLimited = rate_limit_exceeded('tracuu_cccd', 30, 600);
	$tracuu = ($cccd === '' || $tracuuLimited) ? null : $d->rawQueryOne("select p.id, p.type, p.ten$lang as ten, p.ngaysinh, p.gplx, p.hang, p.khoa, p.gxn, p.cccd, p.photo, p.id_kysathach from #_product p where p.type = ? and (p.cccd = ? or p.cccd = ? ) and p.hienthi=1 $kysathach_filter limit 0,1",array($type,$cccd,$cccd2));
	if($cccd !== '' && !$tracuuLimited && empty($tracuu)) rate_limit_hit('tracuu_cccd', 600);

	// Get kỳ sát hạch info and company name for QR display
	$ky_info = null;
	$company_name = '';
	$company_logo = '';
	if(!empty($tracuu) && $type == 'qr') {
		if($tracuu['id_kysathach'] > 0) {
			$ky_info = $d->rawQueryOne("select * from #_kysathach where id = ? limit 0,1", array($tracuu['id_kysathach']));
		}
		$setting = $d->rawQueryOne("select tenvi from #_setting limit 0,1");
		$company_name = isset($setting['tenvi']) ? $setting['tenvi'] : '';
		$logo = $d->rawQueryOne("select photo from #_photo where type = ? and act = ? and hienthi > 0 limit 0,1", array('logo', 'photo_static'));
		$company_logo = (!empty($logo['photo'])) ? 'upload/photo/'.$logo['photo'] : '';
	}
?>

<?php if(!empty($tracuu)) { ?>
	<?php if($type=='qr') { ?>
			<div style="max-width:420px; margin:0 auto; font-family:Arial,sans-serif; border:1px solid #108824; border-radius:16px; padding:5px;">
			<div style="background:linear-gradient(135deg,#f0f4ff 0%,#e8eeff 100%); border-radius:12px; padding:12px; margin-bottom:8px;">
				<?php if($company_logo != '') { ?>
					<div style="text-align:center; margin:0 auto; width: 60px;">
						<img src="<?=$e($company_logo)?>" alt="<?=$e($company_name)?>">
					</div>
				<?php } ?>
				<h2 style="margin:0 0 3px 0; font-size:16px; color:#1a1a2e; text-align:center;">Kết quả tra cứu thí sinh</h2>

				<div style="background:#fff; border-radius:12px; padding:10px; margin-top:8px; display:flex; flex-wrap:wrap; gap:2px;">
					<div style="flex:1; min-width:40%;">
						<p style="margin:0 0 2px 0; font-size:11px; color:#888;">Họ và tên</p>
						<p style="margin:0; font-size:14px; font-weight:700; color:#1a1a2e;"><?=$e(strtoupper($tracuu['ten']))?></p>
					</div>
					<div style="flex:1; min-width:40%;">
						<p style="margin:0 0 2px 0; font-size:11px; color:#888;">Ngày sinh</p>
						<p style="margin:0; font-size:14px; font-weight:700; color:#1a1a2e;"><?=$e($tracuu['ngaysinh'])?></p>
					</div>
					<div style="flex:1; min-width:40%; margin-top:8px;">
						<p style="margin:0 0 2px 0; font-size:11px; color:#888;">Kỳ sát hạch</p>
						<p style="margin:0; font-size:14px; font-weight:700; color:#1a1a2e;"><?=($ky_info ? date('d-m-Y', strtotime($ky_info['ngay_sathach'])) : '---')?></p>
					</div>
					<div style="flex:1; min-width:40%; margin-top:8px;">
						<p style="margin:0 0 2px 0; font-size:11px; color:#888;">Hạng GPLX</p>
						<p style="margin:0; font-size:14px; font-weight:700; color:#1a1a2e;"><?=$e($tracuu['hang'])?></p>
					</div>
				</div>
			</div>

			<div style="text-align:center; padding:5px 0;">
				<p style="margin:0 0 2px 0; font-size:14px; font-weight:700; color:#1a1a2e;"><?=($ky_info && !empty($ky_info['ten_viettat'])) ? $e($ky_info['ten_viettat']) : 'Thanh toán qua mã QR'?></p>
				<p style="margin:0 0 6px 0; font-size:11px; color:#888;">Kiểm tra kỹ thông tin trước khi chuyển khoản</p>
				<div style="">
					<div style="max-width:140px; width:100%; margin:0 auto; display:block;">
						<img src="ajax/qr_image.php?id=<?=(int)$tracuu['id']?>&v=<?=time()?>" alt="<?=$e($tracuu['ten'])?>"  loading="lazy" style="border:1px solid #108824; border-radius:8px;">
					</div>
				</div>
			</div>

			<div style="background:#fff8e1; border:1px solid #ffe082; border-radius:10px; padding:8px 10px; margin-top:8px; font-size:12px; color:#333; line-height:1.4;">
				<span style="color:#e65100;">⚠</span> Học viên sử dụng <b><i>ứng dụng ngân hàng (Mobile Banking)</i></b> để thanh toán. <b>Không sử dụng</b> ví điện tử (Momo, Viettel Money, ZaloPay...) để tránh lỗi xử lý giao dịch.
			</div>
		</div>
	<?php } else { ?>
		<ul>
			<li><b>Họ tên: </b><span class="ktt"><?=$e($tracuu['ten'])?></span></li>
			<li><b>Ngày sinh: </b><?=$e($tracuu['ngaysinh'])?></li>
			<li><b>CCCD: </b><?=$e($tracuu['cccd'])?></li>
			<?php if($type=='gplx') { ?>
				<li><b>Số GPLX: </b><?=$e($tracuu['gplx'])?></li>
			<?php } else { ?>
				<li><b>Hạng đào tạo: </b><?=$e($tracuu['hang'])?></li>
				<li><b>Khóa học: </b><?=$e($tracuu['khoa'])?></li>
				<li><b>Số giấy xác nhận: </b><?=$e($tracuu['gxn'])?></li>
			<?php } ?>
		</ul>
	<?php } ?>
<?php } else { ?>
	<p class="ktt"><?=$tracuuLimited ? 'Bạn đã tra cứu sai quá nhiều lần. Vui lòng thử lại sau ít phút.' : 'Không tìm thấy từ dữ liệu hệ thống!'?></p>
<?php } ?>