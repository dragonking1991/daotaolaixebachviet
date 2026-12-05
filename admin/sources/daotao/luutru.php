<?php
if(!defined('SOURCES')) die("Error");

function dt_luutru_categories()
{
	return array(
		'bao_cao_1' => 'Báo cáo 1 mô tô và ô tô',
		'thong_bao' => 'Thông báo',
		'phong_dao_tao' => 'Phòng đào tạo',
		'cong_van' => 'Công văn',
		'hop_dong_thu_viec' => 'Hợp đồng thử việc',
		'hop_dong_lao_dong' => 'Hợp đồng lao động',
		'hop_dong_thue_xe' => 'Hợp đồng thuê xe',
		'rut_hoc_phi' => 'Rút học phí',
		'quyet_dinh' => 'Quyết định',
	);
}

function dt_luutru_text($value, $max, $multiline = false)
{
	if(!is_scalar($value)) return '';
	$value = trim(strip_tags((string)$value));
	$clean = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $value);
	if(!is_string($clean)) throw new InvalidArgumentException('Văn bản có ký tự hoặc bảng mã không hợp lệ.');
	$value = $clean;
	$value = $multiline ? preg_replace('/[ \t]+/u', ' ', $value) : preg_replace('/\s+/u', ' ', $value);
	if(mb_strlen($value, 'UTF-8') > $max) throw new InvalidArgumentException('Một trường thông tin vượt quá độ dài cho phép.');
	return $value;
}

function dt_luutru_back_url($query = '')
{
	$params = array('com' => 'daotao', 'act' => 'luutru');
	if($query !== '') $params['q'] = $query;
	return 'index.php?'.http_build_query($params);
}

function dt_luutru_upload_error($message, $values = array())
{
	global $func;
	$_SESSION['dt_luutru_form'] = $values;
	$func->transfer($message, dt_luutru_back_url($values['q'] ?? ''), false);
}

function dt_luutru_page()
{
	global $d, $func, $dt_luutru_rows, $dt_luutru_categories, $dt_luutru_names, $dt_luutru_paging,
		$dt_luutru_page, $dt_luutru_total, $dt_luutru_query, $dt_luutru_category, $dt_luutru_form, $dt_luutru_khoa, $dt_luutru_summary;
	$dt_luutru_categories = dt_luutru_categories();
	try { $dt_luutru_query = dt_luutru_text($_GET['q'] ?? '', 120); }
	catch(InvalidArgumentException $error) { $func->transfer($error->getMessage(), dt_luutru_back_url(), false); }
	try { $dt_luutru_khoa = dt_luutru_text($_GET['khoa'] ?? '', 255); }
	catch(InvalidArgumentException $error) { $func->transfer($error->getMessage(), dt_luutru_back_url(), false); }
	$requestedCategory = is_scalar($_GET['loai'] ?? null) ? (string)$_GET['loai'] : '';
	$dt_luutru_category = isset($dt_luutru_categories[$requestedCategory]) ? $requestedCategory : '';
	$dt_luutru_form = isset($_SESSION['dt_luutru_form']) && is_array($_SESSION['dt_luutru_form'])
		? $_SESSION['dt_luutru_form'] : array();
	unset($_SESSION['dt_luutru_form']);

	$where = array();
	$params = array();
	if($dt_luutru_query !== '')
	{
		$where[] = '(ten_khoa like ? or so_cong_van like ? or noi_dung like ? or noi_nhan like ? or ghi_chu like ? or ten_file like ?)';
		$like = '%'.$dt_luutru_query.'%';
		$params = array_fill(0, 6, $like);
	}
	if($dt_luutru_khoa !== '')
	{
		$where[] = 'ten_khoa=?';
		$params[] = $dt_luutru_khoa;
	}
	if($dt_luutru_category !== '')
	{
		$where[] = 'loai_tai_lieu=?';
		$params[] = $dt_luutru_category;
	}
	$sqlWhere = $where ? 'where '.implode(' and ', $where) : '';
	$count = $d->rawQueryOne("select count(*) as total from #_dt_luutru_giaovu $sqlWhere", $params);
	if($d->getLastErrorCode() !== '00000') $func->transfer('Không đọc được danh sách lưu trữ giáo vụ.', dt_luutru_back_url(), false);
	$dt_luutru_total = (int)($count['total'] ?? 0);
	$perPage = 25;
	$pages = max(1, (int)ceil($dt_luutru_total / $perPage));
	$requestedPage = is_scalar($_GET['p'] ?? null) ? (int)$_GET['p'] : 1;
	$dt_luutru_page = min(max(1, $requestedPage), $pages);
	$offset = ($dt_luutru_page - 1) * $perPage;
	$dt_luutru_rows = $d->rawQuery("select id,ten_khoa,loai_tai_lieu,so_cong_van,ngay_cong_van,noi_dung,noi_nhan,ghi_chu,ten_file,duoi_file,file_size,nguoi_tao,ngaytao
		from #_dt_luutru_giaovu $sqlWhere order by id desc limit $offset,$perPage", $params);
	if($d->getLastErrorCode() !== '00000') $func->transfer('Không tải được hồ sơ lưu trữ giáo vụ.', dt_luutru_back_url(), false);
	$dt_luutru_names = $d->rawQuery("select ten_khoa as ten from #_dt_khoa where ten_khoa<>'' union
		select ma_khoa as ten from #_dt_khoa where ma_khoa<>'' union
		select distinct ten_khoa as ten from #_dt_luutru_giaovu where ten_khoa<>'' order by ten limit 500");
	if($d->getLastErrorCode() !== '00000') $func->transfer('Không tải được danh sách gợi ý khóa.', dt_luutru_back_url(), false);
	$dt_luutru_summary = $d->rawQuery('select ten_khoa,count(*) as so_file,max(ngaytao) as moi_nhat from #_dt_luutru_giaovu group by ten_khoa order by moi_nhat desc limit 200');
	if($d->getLastErrorCode() !== '00000') $func->transfer('Không tải được tổng hợp hồ sơ theo khóa.', dt_luutru_back_url(), false);
	$url = 'index.php?'.http_build_query(array('com'=>'daotao','act'=>'luutru','q'=>$dt_luutru_query,'khoa'=>$dt_luutru_khoa,'loai'=>$dt_luutru_category));
	$dt_luutru_paging = $func->pagination($dt_luutru_total, $perPage, $dt_luutru_page, $url);
}

function dt_luutru_mime_types()
{
	return array('pdf'=>'application/pdf', 'jpg'=>'image/jpeg', 'jpeg'=>'image/jpeg', 'png'=>'image/png', 'tif'=>'image/tiff', 'tiff'=>'image/tiff');
}

function dt_luutru_file_type($extension, $contents)
{
	$types = dt_luutru_mime_types();
	if(!isset($types[$extension])) throw new InvalidArgumentException('Chỉ nhận file scan PDF, JPG, PNG hoặc TIFF.');
	$finfo = new finfo(FILEINFO_MIME_TYPE);
	$mime = $finfo->buffer($contents);
	if($mime !== $types[$extension]) throw new InvalidArgumentException('Định dạng file không khớp với nội dung thực tế.');
	$validSignature = ($extension === 'pdf' && strpos(substr($contents, 0, 1024), '%PDF-') !== false)
		|| (in_array($extension, array('jpg', 'jpeg'), true) && substr($contents, 0, 3) === "\xFF\xD8\xFF")
		|| ($extension === 'png' && substr($contents, 0, 8) === "\x89PNG\r\n\x1A\n")
		|| (in_array($extension, array('tif', 'tiff'), true) && in_array(substr($contents, 0, 4), array("II*\0", "MM\0*"), true));
	if(!$validSignature) throw new InvalidArgumentException('File scan không hợp lệ hoặc bị hỏng.');
	return $mime;
}

function dt_luutru_upload()
{
	global $d, $func;
	if(strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !dt_can('luutru', 'import'))
		$func->transfer('Bạn không có quyền nhập hồ sơ lưu trữ.', dt_luutru_back_url(), false);
	$values = array();
	try
	{
		$values['q'] = dt_luutru_text($_POST['q'] ?? '', 120);
		$values['ten_khoa'] = dt_luutru_text($_POST['ten_khoa'] ?? '', 255);
		$values['loai_tai_lieu'] = is_scalar($_POST['loai_tai_lieu'] ?? null) ? (string)$_POST['loai_tai_lieu'] : '';
		$values['so_cong_van'] = dt_luutru_text($_POST['so_cong_van'] ?? '', 120);
		$values['ngay_cong_van'] = dt_luutru_text($_POST['ngay_cong_van'] ?? '', 10);
		$values['noi_dung'] = dt_luutru_text($_POST['noi_dung'] ?? '', 5000, true);
		$values['noi_nhan'] = dt_luutru_text($_POST['noi_nhan'] ?? '', 500);
		$values['ghi_chu'] = dt_luutru_text($_POST['ghi_chu'] ?? '', 5000, true);
		if($values['ten_khoa'] === '') throw new InvalidArgumentException('Vui lòng nhập tên khóa hoặc tên hồ sơ lưu trữ.');
		if(!isset(dt_luutru_categories()[$values['loai_tai_lieu']])) throw new InvalidArgumentException('Vui lòng chọn loại tài liệu.');
		if($values['noi_dung'] === '') throw new InvalidArgumentException('Vui lòng nhập nội dung hoặc tên tài liệu để dễ tìm kiếm.');
		if($values['ngay_cong_van'] !== '')
		{
			$date = DateTime::createFromFormat('!Y-m-d', $values['ngay_cong_van']);
			if(!$date || $date->format('Y-m-d') !== $values['ngay_cong_van']) throw new InvalidArgumentException('Ngày công văn không hợp lệ.');
		}
	}
	catch(InvalidArgumentException $error)
	{
		dt_luutru_upload_error($error->getMessage(), $values);
	}

	$files = array();
	$upload = $_FILES['file_scan'] ?? array();
	if(is_array($upload) && isset($upload['error']) && is_array($upload['error']))
	{
		foreach(array_keys($upload['error']) as $i)
			$files[] = array('error'=>$upload['error'][$i] ?? UPLOAD_ERR_NO_FILE, 'size'=>$upload['size'][$i] ?? 0,
				'tmp_name'=>$upload['tmp_name'][$i] ?? '', 'name'=>$upload['name'][$i] ?? '');
	}
	$files = array_values(array_filter($files, function($f) { return (int)$f['error'] !== UPLOAD_ERR_NO_FILE; }));
	if(!$files) dt_luutru_upload_error('Chọn ít nhất một file scan để lưu trữ (PDF, JPG, PNG hoặc TIFF).', $values);
	if(count($files) > 20) dt_luutru_upload_error('Mỗi lần chỉ tải tối đa 20 file.', $values);

	$maxSize = 30 * 1024 * 1024;
	$prepared = array();
	foreach($files as $file)
	{
		$incomingName = is_scalar($file['name']) ? (string)$file['name'] : '';
		$label = ($incomingName !== '' ? basename(str_replace('\\', '/', $incomingName)) : 'file scan').': ';
		if((int)$file['error'] !== UPLOAD_ERR_OK) dt_luutru_upload_error($label.'tải lên không thành công.', $values);
		$size = (int)$file['size'];
		$tmp = is_scalar($file['tmp_name']) ? (string)$file['tmp_name'] : '';
		if(!$size || $size > $maxSize || !is_uploaded_file($tmp))
			dt_luutru_upload_error($label.'file phải từ 1 byte đến 30 MB.', $values);
		$extension = strtolower(pathinfo(str_replace('\\', '/', $incomingName), PATHINFO_EXTENSION));
		$contents = file_get_contents($tmp);
		if($contents === false || strlen($contents) !== $size)
			dt_luutru_upload_error($label.'không thể đọc đầy đủ file đã tải lên.', $values);
		try { $mime = dt_luutru_file_type($extension, $contents); }
		catch(InvalidArgumentException $error) { dt_luutru_upload_error($label.$error->getMessage(), $values); }
		try { $originalName = dt_luutru_text(basename(str_replace('\\', '/', $incomingName)), 255); }
		catch(InvalidArgumentException $error) { dt_luutru_upload_error($label.'tên file không hợp lệ hoặc quá dài.', $values); }
		if($originalName === '') $originalName = 'scan.'.$extension;
		$prepared[] = array($originalName, $extension, $mime, $size, $contents);
	}

	$date = $values['ngay_cong_van'] !== '' ? $values['ngay_cong_van'] : null;
	$ids = array();
	foreach($prepared as $f)
	{
		$d->rawQuery('insert into #_dt_luutru_giaovu
			(ten_khoa,loai_tai_lieu,so_cong_van,ngay_cong_van,noi_dung,noi_nhan,ghi_chu,ten_file,duoi_file,file_mime,file_size,file_data,nguoi_tao,ngaytao)
			values (?,?,?,?,?,?,?,?,?,?,?,?,?,?)', array(
				$values['ten_khoa'], $values['loai_tai_lieu'], $values['so_cong_van'], $date, $values['noi_dung'],
				$values['noi_nhan'], $values['ghi_chu'], $f[0], $f[1], $f[2], $f[3], $f[4], dt_username(), time()
			));
		if($d->getLastErrorCode() !== '00000')
		{
			foreach($ids as $done) $d->rawQuery('delete from #_dt_luutru_giaovu where id=?', array($done));
			dt_luutru_upload_error('Không thể lưu hồ sơ và file scan. Vui lòng thử lại.', $values);
		}
		$ids[] = (int)$d->getLastInsertId();
	}
	unset($_SESSION['dt_luutru_form']);
	dt_audit('import', 'luutru', count($ids), 'them id='.implode(',', $ids).' loai='.$values['loai_tai_lieu'].' ten_khoa='.$values['ten_khoa']);
	$func->transfer('Đã lưu '.count($ids).' file scan vào hồ sơ '.$values['ten_khoa'].'.', dt_luutru_back_url($values['ten_khoa']));
}

function dt_luutru_file()
{
	global $d;
	$id = is_scalar($_GET['id'] ?? null) ? (int)$_GET['id'] : 0;
	$row = $d->rawQueryOne('select loai_tai_lieu,ten_file,duoi_file,file_mime,file_size,file_data from #_dt_luutru_giaovu where id=?', array($id));
	if($d->getLastErrorCode() !== '00000')
	{
		http_response_code(500);
		exit('Không thể tải file lưu trữ.');
	}
	if(!$row || !isset(dt_luutru_categories()[$row['loai_tai_lieu'] ?? '']))
	{
		http_response_code(404);
		exit('Không tìm thấy file lưu trữ.');
	}
	$allowed = dt_luutru_mime_types();
	$extension = strtolower((string)$row['duoi_file']);
	if(!isset($allowed[$extension]) || $row['file_mime'] !== $allowed[$extension] || strlen((string)$row['file_data']) !== (int)$row['file_size'])
	{
		http_response_code(404);
		exit('File lưu trữ không hợp lệ.');
	}
	$filename = rawurlencode((string)$row['ten_file']);
	while(ob_get_level() > 0) ob_end_clean();
	header('Content-Type: '.$row['file_mime']);
	header('Content-Length: '.(int)$row['file_size']);
	header('Content-Disposition: inline; filename="archive-'.$id.'.'.$extension.'"; filename*=UTF-8\'\''.$filename);
	header('Cache-Control: private, no-store, max-age=0');
	header('X-Content-Type-Options: nosniff');
	echo $row['file_data'];
	exit;
}

function dt_luutru_delete()
{
	global $d, $func;
	if(strtoupper($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST' || !dt_can('luutru', 'delete'))
		$func->transfer('Bạn không có quyền xóa hồ sơ lưu trữ.', dt_luutru_back_url(), false);
	$id = is_scalar($_POST['id'] ?? null) ? (int)$_POST['id'] : 0;
	$row = $d->rawQueryOne('select id,ten_khoa,loai_tai_lieu,ten_file from #_dt_luutru_giaovu where id=?', array($id));
	if($d->getLastErrorCode() !== '00000' || !$row) $func->transfer('Không tìm thấy hồ sơ cần xóa.', dt_luutru_back_url(), false);
	$d->rawQuery('delete from #_dt_luutru_giaovu where id=?', array($id));
	if($d->getLastErrorCode() !== '00000') $func->transfer('Không thể xóa hồ sơ lưu trữ.', dt_luutru_back_url(), false);
	dt_audit('delete', 'luutru', 1, 'xoa id='.$id.' loai='.$row['loai_tai_lieu'].' ten_khoa='.$row['ten_khoa'].' file='.$row['ten_file']);
	$func->transfer('Đã xóa file scan và thông tin văn bản.', dt_luutru_back_url());
}
