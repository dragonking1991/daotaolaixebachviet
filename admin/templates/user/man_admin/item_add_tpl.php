<?php
    $linkMan = "index.php?com=user&act=man_admin&p=".$curPage;
    $linkSave = "index.php?com=user&act=save_admin&p=".$curPage;
?>
<!-- Content Header -->
<section class="content-header text-sm">
    <div class="container-fluid">
        <div class="row">
            <ol class="breadcrumb float-sm-left">
                <li class="breadcrumb-item"><a href="index.php" title="Bảng điều khiển">Bảng điều khiển</a></li>
                <li class="breadcrumb-item active">Chi tiết tài khoản admin</li>
            </ol>
        </div>
    </div>
</section>

<!-- Main content -->
<section class="content">
    <form class="validation-form" novalidate method="post" action="<?=$linkSave?>" enctype="multipart/form-data">
        <div class="card-footer text-sm sticky-top">
            <button type="submit" class="btn btn-sm bg-gradient-primary" disabled><i class="far fa-save mr-2"></i>Lưu</button>
            <button type="reset" class="btn btn-sm bg-gradient-secondary"><i class="fas fa-redo mr-2"></i>Làm lại</button>
            <a class="btn btn-sm bg-gradient-danger" href="<?=$linkMan?>" title="Thoát"><i class="fas fa-sign-out-alt mr-2"></i>Thoát</a>
        </div>
        <div class="card card-primary card-outline text-sm">
            <div class="card-header">
                <h3 class="card-title"><?=($act=="edit")?"Cập nhật":"Thêm mới";?> tài khoản</h3>
            </div>
            <div class="card-body">
                        	<div class="row">
					<div class="form-group col-md-4">
						<label for="username">Tài khoản: <span class="text-danger">*</span></label>
						<input type="text" class="form-control" name="data[username]" id="username" placeholder="Tài khoản" value="<?=@$item['username']?>" <?=($act=="edit")?'readonly':'';?> required>
					</div>
					<div class="form-group col-md-4">
						<label for="ten">Họ tên: <span class="text-danger">*</span></label>
						<input type="text" class="form-control" name="data[ten]" id="ten" placeholder="Họ tên" value="<?=@$item['ten']?>" required>
					</div>
					<div class="form-group col-md-4">
						<label for="password">Mật khẩu:</label>
						<input type="password" class="form-control" name="data[password]" id="password" placeholder="Mật khẩu" <?=($act=="add_admin")?'required':'';?>>
					</div>
					<div class="form-group col-md-4">
						<label for="confirm_password">Nhập lại mật khẩu:</label>
						<input type="password" class="form-control" name="confirm_password" id="confirm_password" placeholder="Nhập lại mật khẩu" <?=($act=="add_admin")?'required':'';?>>
					</div>
					<div class="form-group col-md-4">
						<label for="email">Email:</label>
						<input type="email" class="form-control" name="data[email]" id="email" placeholder="Email" value="<?=@$item['email']?>">
					</div>
					<div class="form-group col-md-4">
						<label for="dienthoai">Điện thoại:</label>
						<input type="text" class="form-control" name="data[dienthoai]" id="dienthoai" placeholder="Điện thoại" value="<?=@$item['dienthoai']?>">
					</div>
					<div class="form-group col-md-4">
						<label for="gioitinh">Giới tính:</label>
						<select class="form-control" name="data[gioitinh]" id="gioitinh">
							<option value="0">Chọn giới tính</option>
							<option <?=(@$item['gioitinh']==1)?"selected":""?> value="1">Nam</option>
							<option <?=(@$item['gioitinh']==2)?"selected":""?> value="2">Nữ</option>
						</select>
					</div>
					<div class="form-group col-md-4">
						<label for="ngaysinh">Ngày sinh:</label>
						<input type="text" class="form-control" name="data[ngaysinh]" id="ngaysinh" placeholder="Ngày sinh" value="<?=(@$item['ngaysinh'])?date('d/m/Y',@$item['ngaysinh']):"";?>" readonly>
					</div>
					<div class="form-group col-md-4">
						<label for="diachi">Địa chỉ:</label>
						<input type="text" class="form-control" name="data[diachi]" id="diachi" placeholder="Địa chỉ" value="<?=@$item['diachi']?>">
					</div>
				</div>
				<div class="form-group">
					<label for="hienthi" class="d-inline-block align-middle mb-0 mr-2">Kích hoạt:</label>
					<div class="custom-control custom-checkbox d-inline-block align-middle">
                        <input type="checkbox" class="custom-control-input hienthi-checkbox" name="data[hienthi]" id="hienthi-checkbox" <?=(!isset($item['hienthi']) || $item['hienthi']==1)?'checked':''?>>
                        <label for="hienthi-checkbox" class="custom-control-label"></label>
                    </div>
				</div>
				<div class="form-group">
					<label for="stt" class="d-inline-block align-middle mb-0 mr-2">Số thứ tự:</label>
					<input type="number" class="form-control form-control-mini d-inline-block align-middle" min="0" name="data[stt]" id="stt" placeholder="Số thứ tự" value="<?=isset($item['stt']) ? $item['stt'] : 1?>">
				</div>
            </div>
        </div>
        <?php if(isset($config['permission']) && $config['permission'] == true && !user_permission_denied('user_edit_permission_group')):
            $permPresets = array(); $permOptions = '';
            foreach((array)$d->rawQuery("select id,ten from #_permission_group order by ten") as $g)
            {
                $permPresets[(int)$g['id']] = array_column((array)$d->rawQuery("select quyen from #_permission where ma_nhom_quyen = ?", array((int)$g['id'])), 'quyen');
                $permOptions .= '<option value="'.(int)$g['id'].'">'.htmlspecialchars($g['ten']).'</option>';
            }
            $ds_quyen = isset($ds_quyen) ? $ds_quyen : array();
            $permCount = count(array_filter((array)$ds_quyen));
        ?>
        <div class="card card-primary card-outline text-sm">
            <div class="card-header d-flex align-items-center flex-wrap" style="gap:.5rem;">
                <h3 class="card-title mb-0"><i class="fas fa-user-shield mr-2" aria-hidden="true"></i>Phân quyền cho tài khoản này</h3>
                <span class="badge badge-info ml-2"><?=$permCount?> quyền đang bật</span>
                <div class="ml-auto form-inline">
                    <label for="perm-preset" class="mr-2 mb-0"><i class="far fa-copy mr-1" aria-hidden="true"></i>Sao chép quyền từ:</label>
                    <select id="perm-preset" class="form-control form-control-sm" style="max-width:240px"><option value="">— chọn mẫu / tài khoản khác —</option><?=$permOptions?></select>
                </div>
            </div>
            <div class="card-body pb-2">
                <p class="text-muted mb-1">Tick các quyền tài khoản được dùng. Mỗi tài khoản có bộ quyền riêng, không ảnh hưởng người khác. <span id="perm-preset-note" class="text-primary"></span></p>
                <input type="hidden" name="perm_form" value="1">
            </div>
        </div>
        <script>window.PERM_PRESETS=<?=json_encode($permPresets)?>;</script>
        <?php include dirname(__DIR__).'/admin/permission_cards_partial.php'; ?>
        <?php endif; ?>
        <div class="card-footer text-sm">
            <button type="submit" class="btn btn-sm bg-gradient-primary" disabled><i class="far fa-save mr-2"></i>Lưu</button>
            <button type="reset" class="btn btn-sm bg-gradient-secondary"><i class="fas fa-redo mr-2"></i>Làm lại</button>
            <a class="btn btn-sm bg-gradient-danger" href="<?=$linkMan?>" title="Thoát"><i class="fas fa-sign-out-alt mr-2"></i>Thoát</a>
            <input type="hidden" name="id" value="<?=(isset($item['id']) && $item['id'] > 0) ? $item['id'] : ''?>">
        </div>
    </form>
</section>

<!-- User js -->
<script type="text/javascript">
	$(document).ready(function(){
	    $('#perm-preset').on('change',function(){
	        var list=window.PERM_PRESETS[this.value];if(!list)return;
	        var $cb=$('input[name="dataQuyen[]"]');$cb.prop('checked',false);
	        $cb.each(function(){if(list.indexOf(this.value)>-1)this.checked=true;});
	        $cb.first().trigger('change');
	        $('#perm-preset-note').text('Đã áp dụng "'+$(this).find('option:selected').text()+'" — hãy chỉnh lại rồi bấm Lưu.');
	    });
	    $('#ngaysinh').datetimepicker({
	        timepicker: false,
	        format: 'd/m/Y',
	        formatDate: 'd/m/Y',
	        // minDate: '1950/01/01',
	        maxDate: '<?=date("Y/m/d",time())?>'
	    });
	});
</script>