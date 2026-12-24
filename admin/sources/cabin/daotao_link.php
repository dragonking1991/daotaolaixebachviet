<?php
/* Liên kết khóa cabin với khóa đào tạo (Hồ sơ & nguồn lực) và lấy học viên từ đó. */

function cabin_dt_link_ensure_column()
{
	global $d;

	$column = $d->rawQueryOne("select count(*) as total from information_schema.columns where table_schema = database() and table_name = 'table_cabin_khoahoc' and column_name = 'dt_khoa_ids'");
	if(!empty($column['total'])) return true;
	$d->rawQuery('alter table #_cabin_khoahoc add column dt_khoa_ids TEXT NULL');
	return $d->getLastErrorCode() === '00000';
}

function cabin_dt_parse_ids($values)
{
	$ids = array();
	foreach((array)$values as $value)
	{
		$id = (int)$value;
		if($id > 0 && !in_array($id, $ids, true)) $ids[] = $id;
	}
	return $ids;
}

function cabin_dt_decode_ids($json)
{
	$values = json_decode((string)$json, true);
	return is_array($values) ? cabin_dt_parse_ids($values) : array();
}

function cabin_dt_khoa_options()
{
	global $d;

	return (array)$d->rawQuery("select k.id, k.ma_khoa, k.ten_khoa, k.hang, k.ngay_khaigiang, (select count(*) from #_dt_hocvien h where h.id_khoa = k.id) as so_hv from #_dt_khoa k order by k.id desc");
}

/* Upsert học viên của các khóa đào tạo vào khóa cabin theo CCCD; học viên nhập tay vẫn giữ nguyên. */
function cabin_dt_sync($cabinId, $khoaIds)
{
	global $d, $func;

	$result = array('added' => 0, 'updated' => 0, 'skipped' => 0);
	$cabinId = (int)$cabinId;
	$khoaIds = cabin_dt_parse_ids($khoaIds);
	if($cabinId <= 0 || empty($khoaIds)) return $result;

	$placeholders = implode(',', array_fill(0, count($khoaIds), '?'));
	$students = $d->rawQuery("select hoten, ngaysinh, cccd, nguoi_gioithieu from #_dt_hocvien where id_khoa in ($placeholders) order by id_khoa, id", $khoaIds);

	$byCccd = array();
	foreach((array)$students as $student)
	{
		$cccd = preg_replace('/\D+/', '', (string)$student['cccd']);
		$hoTen = trim((string)$student['hoten']);
		if($hoTen === '' || strlen($cccd) < 9) { $result['skipped']++; continue; }
		if(!isset($byCccd[$cccd])) $byCccd[$cccd] = array('hoten' => $hoTen, 'ngaysinh' => trim((string)$student['ngaysinh']), 'nguoi_nop' => trim((string)$student['nguoi_gioithieu']));
	}

	$maxStt = $d->rawQueryOne("select max(stt) as m from #_product where type = 'cabin' and id_cabin_khoahoc = ?", array($cabinId));
	$stt = (int)($maxStt['m'] ?? 0);
	foreach($byCccd as $cccd => $student)
	{
		$cccd = (string)$cccd;
		$data = array(
			'tenvi' => $student['hoten'],
			'tenkhongdauvi' => $func->changeTitle($student['hoten']),
			'ngaysinh' => $student['ngaysinh'],
			'cccd' => $cccd,
			'hang' => $student['nguoi_nop'], // Cabin lưu người nộp hồ sơ trong cột hang cũ.
			'type' => 'cabin',
			'hienthi' => 1,
			'id_cabin_khoahoc' => $cabinId
		);
		$existing = $d->rawQueryOne("select id from #_product where cccd = ? and type = 'cabin' and id_cabin_khoahoc = ? limit 0,1", array($cccd, $cabinId));
		if(!empty($existing['id']))
		{
			$d->where('id', (int)$existing['id']);
			$d->update('product', $data);
			$result['updated']++;
		}
		else
		{
			$data['stt'] = ++$stt;
			$data['ngaytao'] = time();
			$d->insert('product', $data);
			$result['added']++;
		}
	}

	return $result;
}

function cabin_dt_sync_message($result)
{
	$message = 'Lấy từ khóa đào tạo: thêm '.(int)$result['added'].', cập nhật '.(int)$result['updated'].' học viên.';
	if(!empty($result['skipped'])) $message .= ' Bỏ qua '.(int)$result['skipped'].' học viên thiếu họ tên/CCCD.';
	return $message;
}
