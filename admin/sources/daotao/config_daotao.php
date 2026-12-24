<?php
if(!defined('SOURCES')) die("Error");

/* ================= Cấu hình ngưỡng đào tạo (tập trung để dễ chỉnh) ================= */

/* 7 môn lý thuyết, gồm mô phỏng: key nội bộ => nhãn hiển thị */
function dt_mon_lythuyet()
{
	return array(
		'cau_tao'   => 'Cấu tạo sửa chữa',
		'ky_thuat'  => 'Kỹ thuật lái xe',
		'phan_1'    => 'Pháp luật - Phần 1',
		'phan_2'    => 'Pháp luật - Phần 2',
		'phan_3'    => 'Pháp luật - Phần 3',
		'dao_duc'   => 'Đạo đức người lái xe',
		'mophong'   => 'Mô phỏng',
	);
}

/* Giờ thành phần [Xem giáo trình, Ôn luyện, Kiểm tra] mỗi môn theo hệ thống LT online (khóa B, đối chiếu 12/2026). */
function dt_lythuyet_parts_default()
{
	return array(
		'cau_tao'  => array(15, 2, 1),
		'ky_thuat' => array(13, 6, 1),
		'phan_1'   => array(10, 14, 1),
		'phan_2'   => array(12, 27, 1),
		'phan_3'   => array(2, 22, 1),
		'dao_duc'  => array(10, 9, 1),
		'mophong'  => array(0, 4, 0),
	);
}

/* Giờ thành phần của môn trong khóa: cấu hình riêng (setting lt_parts_<id_khoa>) hoặc mặc định. */
function dt_lythuyet_parts($mon, $idKhoa = 0)
{
	$defaults = dt_lythuyet_parts_default();
	if($idKhoa > 0)
	{
		$cache = &$GLOBALS['dt_lythuyet_parts_cache'];
		if(!isset($cache[$idKhoa])) $cache[$idKhoa] = json_decode(dt_setting_get('lt_parts_'.(int)$idKhoa, '{}'), true) ?: array();
		$parts = $cache[$idKhoa][$mon] ?? null;
		if(is_array($parts) && count($parts) === 3) return array_map('floatval', array_values($parts));
	}
	return $defaults[$mon] ?? array(0, 0, 0);
}

function dt_lythuyet_parts_reset_cache($idKhoa)
{
	unset($GLOBALS['dt_lythuyet_parts_cache'][$idKhoa]);
}

/* Mẫu số Cấu tạo / Đạo đức cố định theo hạng (B11: 8/14; B1, C1: 18/20). */
function dt_lythuyet_denom_hang()
{
	return array(
		'B11' => array('cau_tao' => 8, 'dao_duc' => 14),
		'B1'  => array('cau_tao' => 18, 'dao_duc' => 20),
		'C1'  => array('cau_tao' => 18, 'dao_duc' => 20),
	);
}

/*
 * Mẫu số tính tiến độ: tiến độ = (Xem giáo trình + Ôn luyện + Kiểm tra) / mẫu số * 100.
 * Cấu tạo, Đạo đức theo hạng (truyền $hang, hoặc lấy hạng của khóa); các môn khác cố định.
 */
function dt_lythuyet_denom($mon, $idKhoa = 0, $hang = '')
{
	$m = array('cau_tao' => 8, 'dao_duc' => 14, 'ky_thuat' => 20, 'phan_1' => 25, 'phan_2' => 40, 'phan_3' => 25, 'mophong' => 4);
	if($mon === 'cau_tao' || $mon === 'dao_duc')
	{
		if($hang === '' && $idKhoa > 0)
		{
			global $d;
			static $courseHang = array();
			if(!array_key_exists($idKhoa, $courseHang))
			{
				$row = $d->rawQueryOne('select hang from #_dt_khoa where id = ? limit 0,1', array((int)$idKhoa));
				$courseHang[$idKhoa] = $row ? (string)$row['hang'] : '';
			}
			$hang = $courseHang[$idKhoa];
		}
		$byHang = dt_lythuyet_denom_hang();
		$h = dt_norm_hang($hang);
		if(isset($byHang[$h][$mon])) return $byHang[$h][$mon];
	}
	return isset($m[$mon]) ? $m[$mon] : 0;
}

/* 4 môn lý thuyết cho khóa nâng hạng (C = B lên C, CE): học trực tiếp, chỉ check Đạt. */
function dt_mon_lythuyet_nang_hang()
{
	return array(
		'nh_phap_luat'    => 'Pháp luật',
		'nh_kien_thuc_xe' => 'Kiến thức xe nâng hạng',
		'nh_dao_duc'      => 'Đạo đức, văn hóa GT, PCCC',
		'mophong'         => 'Mô phỏng',
	);
}

/* Khóa/hạng nâng hạng (C, CE) dùng chế độ 4 ô check thay vì import 7 môn. */
function dt_is_nang_hang($hang)
{
	$h = dt_norm_hang($hang);
	return ($h === 'C' || $h === 'CE');
}

/* Bộ môn lý thuyết áp dụng theo hạng: nâng hạng => 4 môn check; còn lại => 7 môn. */
function dt_mon_lythuyet_for_hang($hang)
{
	return dt_is_nang_hang($hang) ? dt_mon_lythuyet_nang_hang() : dt_mon_lythuyet();
}

/* Ngưỡng đạt lý thuyết mỗi môn. */
function dt_nguong_lythuyet()
{
	return array('tien_do' => 70, 'diem_kt' => 5);
}

/**
 * Ngưỡng DAT theo hạng đã chuẩn hóa.
 * a: tổng giờ (A) tối thiểu; km: quãng đường tối thiểu; dem: giờ đêm tối thiểu.
 * c/d: điều kiện giờ tự động / số sàn tối thiểu (0 = không bắt buộc).
 */
function dt_nguong_dat()
{
	return array(
		'B11' => array('a' => 12, 'km' => 710, 'dem' => 1, 'c' => 0,  'd' => 0),
		'B1'  => array('a' => 20, 'km' => 810, 'dem' => 1, 'c' => 1,  'd' => 19),
		'C1'  => array('a' => 24, 'km' => 825, 'dem' => 1, 'c' => 1,  'd' => 23),
		'C'   => array('a' => 5,  'km' => 210, 'dem' => 1, 'c' => 0,  'd' => 0),
		'CE'  => array('a' => 5,  'km' => 210, 'dem' => 1, 'c' => 0,  'd' => 0),
	);
}

/**
 * Ngưỡng thực hành trong hình theo hạng đã chuẩn hóa.
 * km: quãng đường tối thiểu (>=); gio: thời gian tối thiểu (>). km_max/gio_max: trần tối đa được phép lưu.
 */
function dt_nguong_hinh()
{
	return array(
		'B11' => array('km' => 120, 'gio' => 34, 'km_max' => 130, 'gio_max' => 36),
		'B1'  => array('km' => 120, 'gio' => 34, 'km_max' => 130, 'gio_max' => 36),
		'C1'  => array('km' => 115, 'gio' => 35, 'km_max' => 120, 'gio_max' => 37),
		'C'   => array('km' => 15,  'gio' => 7,  'km_max' => 20,  'gio_max' => 8),
		'CE'  => array('km' => 15,  'gio' => 7,  'km_max' => 20,  'gio_max' => 8),
	);
}

function dt_hinh_thieu_du_lieu($gio, $km)
{
	return $gio === null || $km === null || trim((string)$gio) === '' || trim((string)$km) === ''
		|| (float)$gio <= 0 || (float)$km <= 0;
}
