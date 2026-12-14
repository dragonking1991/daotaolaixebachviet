<?php
	$linkSave = "index.php?com=setting&act=save";
	$options = (isset($item['options']) && $item['options'] != '') ? json_decode($item['options'],true) : null;
?>
<!-- Content Header -->
<section class="content-header text-sm">
	<div class="container-fluid">
		<div class="row">
			<ol class="breadcrumb float-sm-left">
				<li class="breadcrumb-item"><a href="index.php" title="Bảng điều khiển">Bảng điều khiển</a></li>
				<li class="breadcrumb-item active">Thông tin công ty</li>
			</ol>
		</div>
	</div>
</section>

<!-- Main content -->
<section class="content">
	<form class="validation-form" novalidate method="post" action="<?=$linkSave?>" enctype="multipart/form-data">
		<div class="card-footer text-sm sticky-top">
			<button type="submit" class="btn btn-sm bg-gradient-primary submit-check"><i class="far fa-save mr-2"></i>Lưu</button>
			<button type="reset" class="btn btn-sm bg-gradient-secondary"><i class="fas fa-redo mr-2"></i>Làm lại</button>
		</div>
		<?php if(isset($config['website']['debug-developer']) && $config['website']['debug-developer'] == true) { ?>
			<div class="card card-primary card-outline text-sm">
				<div class="card-header">
					<h3 class="card-title">Cấu hình mailer</h3>
				</div>
				<div class="card-body">
					<div class="form-group">
						<div class="custom-control custom-radio d-inline-block mr-3 text-md">
							<input class="custom-control-input mailertype" type="radio" id="mailertype-host" name="data[options][mailertype]" <?=($options['mailertype']==1 || $options['mailertype']==0)?"checked":""?> value="1">
							<label for="mailertype-host" class="custom-control-label font-weight-normal">Host email</label>
						</div>
						<div class="custom-control custom-radio d-inline-block mr-3 text-md">
							<input class="custom-control-input mailertype" type="radio" id="mailertype-gmail" name="data[options][mailertype]" <?=($options['mailertype']==2)?"checked":""?> value="2">
							<label for="mailertype-gmail" class="custom-control-label font-weight-normal">Gmail email</label>
						</div>
					</div>
					<div class="host-email <?=($options['mailertype']==1 || $options['mailertype']==0)?'d-block':'d-none'?>">
						<div class="row">
							<div class="form-group col-md-4 col-sm-6">
								<label for="ip_host">Host:</label>
								<input type="text" class="form-control" name="data[options][ip_host]" id="ip_host" placeholder="Host" value="<?=$options['ip_host']?>">
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="port_host">Port:</label>
								<input type="text" class="form-control" name="data[options][port_host]" id="port_host" placeholder="Port" value="<?=$options['port_host']?>">
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="secure_host">Secure:</label>
								<select class="form-control" name="data[options][secure_host]" id="secure_host">
									<option <?=($options['secure_host']=='tls')?'selected':''?> value="tls">TLS</option>
									<option <?=($options['secure_host']=='ssl')?'selected':''?> value="ssl">SSL</option>
								</select>
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="email_host">Email host:</label>
								<input type="text" class="form-control" name="data[options][email_host]" id="email_host" placeholder="Email host" value="<?=$options['email_host']?>">
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="password_host">Password host:</label>
								<input type="text" class="form-control" name="data[options][password_host]" id="password_host" placeholder="Password host" value="<?=$options['password_host']?>">
							</div>
						</div>
					</div>
					<div class="gmail-email <?=($options['mailertype']==2)?'d-block':'d-none'?>">
						<div class="row">
							<div class="form-group col-md-4 col-sm-6">
								<label for="host_gmail">Host:</label>
								<input type="text" class="form-control" name="data[options][host_gmail]" id="host_gmail" placeholder="Host" value="<?=$options['host_gmail']?>">
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="port_gmail">Port:</label>
								<input type="text" class="form-control" name="data[options][port_gmail]" id="port_gmail" placeholder="Port" value="<?=$options['port_gmail']?>">
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="secure_gmail">Secure:</label>
								<select class="form-control" name="data[options][secure_gmail]" id="secure_gmail">
									<option <?=($options['secure_gmail']=='tls')?'selected':''?> value="tls">TLS</option>
									<option <?=($options['secure_gmail']=='ssl')?'selected':''?> value="ssl">SSL</option>
								</select>
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="email_gmail">Email:</label>
								<input type="text" class="form-control" name="data[options][email_gmail]" id="email_gmail" placeholder="Email" value="<?=$options['email_gmail']?>">
							</div>
							<div class="form-group col-md-4 col-sm-6">
								<label for="password_gmail">Password:</label>
								<input type="text" class="form-control" name="data[options][password_gmail]" id="password_gmail" placeholder="Password" value="<?=$options['password_gmail']?>">
							</div>
						</div>
					</div>
				</div>
			</div>
		<?php } ?>
		<?php
			require_once LIBRARIES."season_theme.php";
			$stMode = season_theme_normalize_mode(isset($options['theme_mua']) ? $options['theme_mua'] : 'default');
			$stToday = season_theme_auto();
			$stYear = (int)date('Y');
			$stTet = season_theme_tet_window(date('m') === '12' ? $stYear + 1 : $stYear);
			$stIcons = array(
				'default' => '<path d="M9.937 15.5A2 2 0 0 0 8.5 14.063l-6.135-1.582a.5.5 0 0 1 0-.962L8.5 9.936A2 2 0 0 0 9.937 8.5l1.582-6.135a.5.5 0 0 1 .963 0L14.063 8.5A2 2 0 0 0 15.5 9.937l6.135 1.581a.5.5 0 0 1 0 .964L15.5 14.063a2 2 0 0 0-1.437 1.437l-1.582 6.135a.5.5 0 0 1-.963 0z"/>',
				'noel' => '<path d="M2 12h20"/><path d="M12 2v20"/><path d="m20 16-4-4 4-4"/><path d="m4 8 4 4-4 4"/><path d="m16 4-4 4-4-4"/><path d="m8 20 4-4 4 4"/>',
				'tet' => '<circle cx="12" cy="12" r="3"/><path d="M12 16.5A4.5 4.5 0 1 1 7.5 12 4.5 4.5 0 1 1 12 7.5a4.5 4.5 0 1 1 4.5 4.5 4.5 4.5 0 1 1-4.5 4.5"/><path d="M12 7.5V9"/><path d="M7.5 12H9"/><path d="M16.5 12H15"/><path d="M12 16.5V15"/><path d="m8 8 1.88 1.88"/><path d="M14.12 9.88 16 8"/><path d="m8 16 1.88-1.88"/><path d="M14.12 14.12 16 16"/>',
				'auto' => '<path d="M21 7.5V6a2 2 0 0 0-2-2H5a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h3.5"/><path d="M16 2v4"/><path d="M8 2v4"/><path d="M3 10h5"/><path d="M17.5 17.5 16 16.3V14"/><circle cx="16" cy="16" r="6"/>',
			);
			$stDesc = array(
				'default' => 'Giao diện thường ngày, giữ hiệu ứng chuyển động chuyên nghiệp.',
				'noel' => 'Tuyết rơi, dây đèn nhấp nháy, mũ Noel, hộp quà và lời chúc Giáng sinh.',
				'tet' => 'Hoa mai, hoa đào rơi, lồng đèn đỏ, pháo hoa và lì xì lời chúc đầu năm.',
				'auto' => 'Noel 01/12–31/12; Tết từ 15/01 đến Rằm tháng Giêng (theo âm lịch).',
			);
			$stNames = array('default' => 'Mặc định', 'noel' => 'Noel', 'tet' => 'Tết');
		?>
		<div class="card card-primary card-outline text-sm season-setting-card">
			<div class="card-header">
				<h3 class="card-title"><svg class="season-ico" viewBox="0 0 24 24" aria-hidden="true"><circle cx="13.5" cy="6.5" r=".5"/><circle cx="17.5" cy="10.5" r=".5"/><circle cx="8.5" cy="7.5" r=".5"/><circle cx="6.5" cy="12.5" r=".5"/><path d="M12 2C6.5 2 2 6.5 2 12s4.5 10 10 10c.926 0 1.648-.746 1.648-1.688 0-.437-.18-.835-.437-1.125-.29-.289-.438-.652-.438-1.125a1.64 1.64 0 0 1 1.668-1.668h1.996c3.051 0 5.555-2.503 5.555-5.554C21.965 6.012 17.461 2 12 2z"/></svg> Giao diện theo mùa (toàn bộ trang ngoài &amp; admin)</h3>
			</div>
			<div class="card-body">
				<div class="season-choices" role="radiogroup" aria-label="Giao diện theo mùa">
					<?php foreach(season_theme_modes() as $stKey => $stLabel) { ?>
						<label class="season-choice season-choice-<?=$stKey?>">
							<input type="radio" name="data[options][theme_mua]" value="<?=$stKey?>" <?=($stMode === $stKey) ? 'checked' : ''?>>
							<span class="season-choice-body">
								<span class="season-choice-icon"><svg viewBox="0 0 24 24" aria-hidden="true"><?=$stIcons[$stKey]?></svg></span>
								<strong><?=$stLabel?></strong>
								<small><?=$stDesc[$stKey]?></small>
							</span>
						</label>
					<?php } ?>
				</div>
				<div class="season-setting-foot">
					<span>Hôm nay theo lịch tự động: <b><?=$stNames[$stToday]?></b><?php if($stTet) { ?> · Tết <?=substr($stTet['start'], 0, 4)?>: <?=date('d/m', strtotime($stTet['start']))?> → <?=date('d/m', strtotime($stTet['end']))?> (mùng 1: <?=date('d/m', strtotime($stTet['tet']))?>)<?php } ?></span>
					<span class="season-preview-links">Xem trước:
						<?php foreach(array('noel' => 'Noel', 'tet' => 'Tết', 'default' => 'Mặc định') as $pvKey => $pvLabel) { ?>
							<a href="../?season=<?=$pvKey?>" target="_blank" rel="noopener">Trang ngoài – <?=$pvLabel?></a>
							<a href="index.php?com=setting&act=capnhat&season=<?=$pvKey?>">Admin – <?=$pvLabel?></a>
						<?php } ?>
					</span>
				</div>
			</div>
		</div>
		<div class="card card-primary card-outline text-sm">
			<div class="card-header">
				<h3 class="card-title">Thông tin chung</h3>
			</div>
			<div class="card-body">
				<?php if(count($config['website']['lang']) > 1) { ?>
					<div class="form-group">
						<label>Ngôn ngữ mặc định:</label>
						<div class="form-group">
							<?php foreach($config['website']['lang'] as $k => $v) { ?>
								<div class="custom-control custom-radio d-inline-block mr-3 text-md">
									<input class="custom-control-input" type="radio" id="lang_default-<?=$k?>" name="data[options][lang_default]" <?=($k=='vi' ? "checked" : ($k==$options['lang_default'])) ? "checked" : ""?> value="<?=$k?>">
									<label for="lang_default-<?=$k?>" class="custom-control-label font-weight-normal"><?=$v?></label>
								</div>
							<?php } ?>
						</div>
					</div>
				<?php } ?>
				<div class="row">
					<?php if(isset($config['setting']['diachi']) && $config['setting']['diachi'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="diachi">Địa chỉ:</label>
							<input type="text" class="form-control" name="data[options][diachi]" id="diachi" placeholder="Địa chỉ" value="<?=$options['diachi']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['email']) && $config['setting']['email'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="email">Email:</label>
							<input type="email" class="form-control" name="data[options][email]" id="email" placeholder="Email" value="<?=$options['email']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['hotline']) && $config['setting']['hotline'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="hotline">Hotline:</label>
							<input type="text" class="form-control" name="data[options][hotline]" id="hotline" placeholder="Hotline" value="<?=$options['hotline']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['dienthoai']) && $config['setting']['dienthoai'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="dienthoai">Điện thoại:</label>
							<input type="text" class="form-control" name="data[options][dienthoai]" id="dienthoai" placeholder="Điện thoại" value="<?=$options['dienthoai']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['zalo']) && $config['setting']['zalo'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="zalo">Zalo:</label>
							<input type="text" class="form-control" name="data[options][zalo]" id="zalo" placeholder="Zalo" value="<?=$options['zalo']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['oaidzalo']) && $config['setting']['oaidzalo'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="oaidzalo">OAID Zalo:</label>
							<input type="text" class="form-control" name="data[options][oaidzalo]" id="oaidzalo" placeholder="OAID Zalo" value="<?=$options['oaidzalo']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['website']) && $config['setting']['website'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="website">Website:</label>
							<input type="text" class="form-control" name="data[options][website]" id="website" placeholder="Website" value="<?=$options['website']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['fanpage']) && $config['setting']['fanpage'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="fanpage">Fanpage:</label>
							<input type="text" class="form-control" name="data[options][fanpage]" id="fanpage" placeholder="Fanpage" value="<?=$options['fanpage']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['toado']) && $config['setting']['toado'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="toado">Tọa độ google map:</label>
							<input type="text" class="form-control" name="data[options][toado]" id="toado" placeholder="Tọa độ google map" value="<?=$options['toado']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['slogan']) && $config['setting']['slogan'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="slogan">Slogan:</label>
							<input type="text" class="form-control" name="data[options][slogan]" id="slogan" placeholder="Slogan top" value="<?=$options['slogan']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['copyright']) && $config['setting']['copyright'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="slogan">Copyright:</label>
							<input type="text" class="form-control" name="data[options][copyright]" id="copyright" placeholder="copyright top" value="<?=$options['copyright']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['chiduong']) && $config['setting']['chiduong'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="chiduong">Chỉ đường:</label>
							<input type="text" class="form-control" name="data[options][chiduong]" id="chiduong" placeholder="Link chỉ đường" value="<?=$options['chiduong']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['giohoatdong']) && $config['setting']['giohoatdong'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="giohoatdong">Giờ hoạt động:</label>
							<input type="text" class="form-control" name="data[options][giohoatdong]" id="giohoatdong" placeholder="Giờ hoạt động" value="<?=$options['giohoatdong']?>">
						</div>
					<?php } ?>

					<?php if(isset($config['setting']['soluong_sp']) && $config['setting']['soluong_sp'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="soluong_sp">Số S.phẩm phân trang:</label>
							<input type="text" class="form-control" name="data[options][soluong_sp]" id="soluong_sp" placeholder="Số lượng phân trang" value="<?=$options['soluong_sp']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['soluong_spk']) && $config['setting']['soluong_spk'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="soluong_spk">Số S.phẩm liên quan phân trang:</label>
							<input type="text" class="form-control" name="data[options][soluong_spk]" id="soluong_spk" placeholder="Số lượng phân trang" value="<?=$options['soluong_spk']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['soluong_tin']) && $config['setting']['soluong_tin'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="soluong_tin">Số Tin phân trang:</label>
							<input type="text" class="form-control" name="data[options][soluong_tin]" id="soluong_tin" placeholder="Số lượng phân trang" value="<?=$options['soluong_tin']?>">
						</div>
					<?php } ?>
					<?php if(isset($config['setting']['soluong_tink']) && $config['setting']['soluong_tink'] == true) { ?>
						<div class="form-group col-md-4 col-sm-6">
							<label for="soluong_tink">Số tin liên quan phân trang:</label>
							<input type="text" class="form-control" name="data[options][soluong_tink]" id="soluong_tink" placeholder="Số lượng phân trang" value="<?=$options['soluong_tink']?>">
						</div>
					<?php } ?>

				</div>
				<?php if(isset($config['setting']['toado_iframe']) && $config['setting']['toado_iframe'] == true) { ?>
					<div class="form-group">
						<label for="toado_iframe">
							<span>Tọa độ google map iframe 1:</span>
							<a class="text-sm font-weight-normal ml-1" href="https://www.google.com/maps" target="_blank" title="Lấy mã nhúng google map">(Lấy mã nhúng)</a>
						</label>
						<textarea class="form-control" name="data[options][toado_iframe]" id="toado_iframe" rows="5" placeholder="Tọa độ google map iframe"><?=htmlspecialchars_decode($options['toado_iframe'])?></textarea>
					</div>

					<div class="form-group">
						<label for="toado_iframe">
							<span>Tọa độ google map iframe 2:</span>
						</label>
						<textarea class="form-control" name="data[options][toado_iframe2]" id="toado_iframe2" rows="5" placeholder="Tọa độ google map iframe"><?=htmlspecialchars_decode($options['toado_iframe2'])?></textarea>
					</div>
				<?php } ?>
				<div class="form-group">
					<label for="analytics">Google analytics:</label>
					<textarea class="form-control" name="data[analytics]" id="analytics" rows="5" placeholder="Google analytics"><?=htmlspecialchars_decode(@$item['analytics'])?></textarea>
				</div>
				<div class="form-group">
					<label for="mastertool">Google Webmaster Tool:</label>
					<textarea class="form-control" name="data[mastertool]" id="mastertool" rows="5" placeholder="Google Webmaster Tool"><?=htmlspecialchars_decode(@$item['mastertool'])?></textarea>
				</div>
				<div class="form-group">
					<label for="headjs">Head JS:</label>
					<textarea class="form-control" name="data[headjs]" id="headjs" rows="5" placeholder="Head JS"><?=htmlspecialchars_decode(@$item['headjs'])?></textarea>
				</div>
				<div class="form-group">
					<label for="bodyjs">Body JS:</label>
					<textarea class="form-control" name="data[bodyjs]" id="bodyjs" rows="5" placeholder="Body JS"><?=htmlspecialchars_decode(@$item['bodyjs'])?></textarea>
				</div>
				<div class="card card-primary card-outline card-outline-tabs">
					<div class="card-header p-0 border-bottom-0">
						<ul class="nav nav-tabs" id="custom-tabs-three-tab-lang" role="tablist">
							<?php foreach($config['website']['lang'] as $k => $v) { ?>
                                <li class="nav-item">
									<a class="nav-link <?=($k=='vi')?'active':''?>" id="tabs-lang" data-toggle="pill" href="#tabs-lang-<?=$k?>" role="tab" aria-controls="tabs-lang-<?=$k?>" aria-selected="true"><?=$v?></a>
								</li>
                            <?php } ?>
						</ul>
					</div>
					<div class="card-body card-article">
						<div class="tab-content" id="custom-tabs-three-tabContent-lang">
							<?php foreach($config['website']['lang'] as $k => $v) { ?>
								<div class="tab-pane fade show <?=($k=='vi')?'active':''?>" id="tabs-lang-<?=$k?>" role="tabpanel" aria-labelledby="tabs-lang">
									<div class="form-group">
										<label for="ten<?=$k?>">Tiêu đề (<?=$k?>):</label>
										<input type="text" class="form-control for-seo" name="data[ten<?=$k?>]" id="ten<?=$k?>" placeholder="Tiêu đề (<?=$k?>)" value="<?=@$item['ten'.$k]?>" <?=($k=='vi')?'required':''?>>
									</div>
								</div>
                            <?php } ?>
						</div>
					</div>
				</div>
			</div>
		</div>
	    <div class="card card-primary card-outline text-sm">
	        <div class="card-header">
	            <h3 class="card-title">Nội dung SEO</h3>
	            <a class="btn btn-sm bg-gradient-success d-inline-block text-white float-right create-seo" title="Tạo SEO">Tạo SEO</a>
	        </div>
	        <div class="card-body">
	            <?php
	                $seoDB = $seo->getSeoDB(0,$com,'capnhat',$com);
	                include TEMPLATE.LAYOUT."seo.php";
	            ?>
	        </div>
	    </div>
		<div class="card-footer text-sm">
			<button type="submit" class="btn btn-sm bg-gradient-primary submit-check"><i class="far fa-save mr-2"></i>Lưu</button>
			<button type="reset" class="btn btn-sm bg-gradient-secondary"><i class="fas fa-redo mr-2"></i>Làm lại</button>
			<input type="hidden" name="id" value="<?=(isset($item['id']) && $item['id'] > 0) ? $item['id'] : ''?>">
		</div>
	</form>
</section>

<!-- Setting js -->
<script type="text/javascript">
	$(document).ready(function(){
		$(".mailertype").click(function(){
			var value = parseInt($(this).val());

			if(value == 1)
			{
				$(".host-email").removeClass("d-none");
				$(".host-email").addClass("d-block");
				$(".gmail-email").removeClass("d-block");
				$(".gmail-email").addClass("d-none");
			}
			if(value == 2)
			{
				$(".gmail-email").removeClass("d-none");
				$(".gmail-email").addClass("d-block");
				$(".host-email").removeClass("d-block");
				$(".host-email").addClass("d-none");
			}
		})
	})
</script>