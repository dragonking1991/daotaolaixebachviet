<?php
if(!defined('SOURCES')) die("Error");
require_once LIBRARIES.'xe_suachua_lib.php';

/* Tạo bảng phân hệ đào tạo nếu chưa có (idempotent). Gọi trước mọi thao tác đọc/ghi. */
function dt_ensure_tables()
{
	global $d;
	static $done = false;
	if($done) return;

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_khoa (
		id INT AUTO_INCREMENT PRIMARY KEY,
		ma_khoa VARCHAR(100) NOT NULL,
		ten_khoa VARCHAR(255) DEFAULT '',
		hang VARCHAR(20) DEFAULT '',
		ngay_khaigiang DATE NULL DEFAULT NULL,
		ngay_manhoa DATE NULL DEFAULT NULL,
		thoi_gian_hoc VARCHAR(255) DEFAULT '',
		he_daotao VARCHAR(100) DEFAULT '',
		ngaytao INT DEFAULT 0,
		user_tao VARCHAR(255) DEFAULT '',
		stt INT DEFAULT 0,
		hienthi TINYINT DEFAULT 1,
		UNIQUE KEY uq_dt_khoa_ma (ma_khoa)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_hocvien (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		ma_hv VARCHAR(100) DEFAULT '',
		cccd VARCHAR(20) DEFAULT '',
		hoten VARCHAR(255) DEFAULT '',
		ngaysinh VARCHAR(20) DEFAULT '',
		hang VARCHAR(20) DEFAULT '',
		gv_key VARCHAR(255) DEFAULT '',
		gv_hoten VARCHAR(255) DEFAULT '',
		nguoi_gioithieu VARCHAR(255) DEFAULT '',
		he_daotao VARCHAR(100) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_hocvien_cccd_khoa (id_khoa, cccd),
		KEY idx_dt_hocvien_mahv (ma_hv),
		KEY idx_dt_hocvien_cccd (cccd),
		KEY idx_dt_hocvien_gvkey (gv_key)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_xe (
		id INT AUTO_INCREMENT PRIMARY KEY,
		bien_so VARCHAR(50) NOT NULL,
		hang_xe VARCHAR(20) DEFAULT '',
		hang_dt VARCHAR(50) DEFAULT '',
		so_dangky VARCHAR(100) DEFAULT '',
		so_khung VARCHAR(100) DEFAULT '',
		so_may VARCHAR(100) DEFAULT '',
		loai_xe VARCHAR(50) DEFAULT '',
		nhan_hieu VARCHAR(100) DEFAULT '',
		gv_key VARCHAR(255) DEFAULT '',
		gv_hoten VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_xe_bienso (bien_so),
		KEY idx_dt_xe_hang (hang_xe)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	dt_xe_suachua_ensure_table();

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_giaovien (
		id INT AUTO_INCREMENT PRIMARY KEY,
		cccd VARCHAR(20) NOT NULL,
		hoten VARCHAR(255) DEFAULT '',
		gv_key VARCHAR(255) DEFAULT '',
		ngaysinh VARCHAR(20) DEFAULT '',
		gioitinh VARCHAR(10) DEFAULT '',
		hang_gplx VARCHAR(50) DEFAULT '',
		hang_daotao_phep VARCHAR(50) DEFAULT '',
		sdt VARCHAR(50) DEFAULT '',
		dia_chi VARCHAR(500) DEFAULT '',
		ma_csdt VARCHAR(50) DEFAULT '',
		so_gplx VARCHAR(50) DEFAULT '',
		ngay_cap_gplx VARCHAR(20) DEFAULT '',
		ngay_hh_gplx VARCHAR(20) DEFAULT '',
		noi_ct VARCHAR(255) DEFAULT '',
		hinh_thuc_td VARCHAR(50) DEFAULT '',
		loai_hinh_dt VARCHAR(50) DEFAULT '',
		so_qd_gcn VARCHAR(100) DEFAULT '',
		ngay_qd_gcn VARCHAR(20) DEFAULT '',
		noi_cap_gcn VARCHAR(255) DEFAULT '',
		trinh_do VARCHAR(100) DEFAULT '',
		chuyen_mon VARCHAR(255) DEFAULT '',
		su_pham VARCHAR(100) DEFAULT '',
		tuyen_dung VARCHAR(50) DEFAULT '',
		ghi_chu VARCHAR(500) DEFAULT '',
		matkhau VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_gv_cccd (cccd),
		KEY idx_dt_gv_gvkey (gv_key)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_lythuyet (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		cccd VARCHAR(20) DEFAULT '',
		mon VARCHAR(30) NOT NULL,
		tien_do DECIMAL(6,2) DEFAULT 0,
		diem_kt DECIMAL(6,2) DEFAULT 0,
		dat TINYINT DEFAULT 0,
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_lythuyet (id_khoa, cccd, mon),
		KEY idx_dt_lythuyet_cccd (cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_mophong (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		cccd VARCHAR(20) DEFAULT '',
		tien_do DECIMAL(6,2) DEFAULT 0,
		dat TINYINT DEFAULT 0,
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_mophong (id_khoa, cccd),
		KEY idx_dt_mophong_cccd (cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_cabin_kq (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		ma_hv VARCHAR(100) DEFAULT '',
		cccd VARCHAR(20) DEFAULT '',
		tong_thoigian VARCHAR(50) DEFAULT '',
		so_noidung INT DEFAULT 0,
		dat TINYINT DEFAULT 0,
		ghi_chu VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_cabin_kq (id_khoa, ma_hv),
		KEY idx_dt_cabin_kq_cccd (cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_dat_phien (
		id INT AUTO_INCREMENT PRIMARY KEY,
		ma_phien VARCHAR(100) NOT NULL,
		ma_hv VARCHAR(100) DEFAULT '',
		cccd VARCHAR(20) DEFAULT '',
		id_khoa INT NOT NULL DEFAULT 0,
		hang VARCHAR(20) DEFAULT '',
		tg_batdau DATETIME NULL DEFAULT NULL,
		tg_ketthuc DATETIME NULL DEFAULT NULL,
		gio_thuchanh DECIMAL(8,4) DEFAULT 0,
		km DECIMAL(10,3) DEFAULT 0,
		la_xe_tudong TINYINT DEFAULT 0,
		gio_dem DECIMAL(8,4) DEFAULT 0,
		bien_so VARCHAR(50) DEFAULT '',
		gv_hoten VARCHAR(255) DEFAULT '',
		trang_thai VARCHAR(50) DEFAULT '',
		ngay_hoc DATE NULL DEFAULT NULL,
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_dat_phien (ma_phien),
		KEY idx_dt_dat_mahv (ma_hv),
		KEY idx_dt_dat_khoa (id_khoa),
		KEY idx_dt_dat_ngay (ngay_hoc)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_dat_override (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		cccd VARCHAR(20) DEFAULT '',
		dat TINYINT NOT NULL DEFAULT 1,
		nguoi_nhap VARCHAR(100) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_dat_override (id_khoa, cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_thuchanh_hinh (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		cccd VARCHAR(20) DEFAULT '',
		gio DECIMAL(8,2) DEFAULT 0,
		km DECIMAL(10,2) DEFAULT 0,
		dat_override TINYINT NULL DEFAULT NULL,
		nguoi_nhap VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_hinh (id_khoa, cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_import_log (
		id INT AUTO_INCREMENT PRIMARY KEY,
		module VARCHAR(50) DEFAULT '',
		filename VARCHAR(500) DEFAULT '',
		so_dong INT DEFAULT 0,
		so_loi INT DEFAULT 0,
		user VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_luutru_giaovu (
		id INT AUTO_INCREMENT PRIMARY KEY,
		ten_khoa VARCHAR(255) NOT NULL,
		loai_tai_lieu VARCHAR(50) NOT NULL,
		so_cong_van VARCHAR(120) DEFAULT '',
		ngay_cong_van DATE NULL DEFAULT NULL,
		noi_dung TEXT NOT NULL,
		noi_nhan VARCHAR(500) DEFAULT '',
		ghi_chu TEXT NULL,
		ten_file VARCHAR(255) NOT NULL,
		duoi_file VARCHAR(10) NOT NULL,
		file_mime VARCHAR(100) NOT NULL,
		file_size BIGINT UNSIGNED NOT NULL DEFAULT 0,
		file_data LONGBLOB NOT NULL,
		nguoi_tao VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		KEY idx_dt_luutru_khoa (ten_khoa(100)),
		KEY idx_dt_luutru_loai (loai_tai_lieu),
		KEY idx_dt_luutru_ngay (ngay_cong_van)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_ky_thi (
		id INT AUTO_INCREMENT PRIMARY KEY,
		ten VARCHAR(255) DEFAULT '',
		ngay_kt DATE NULL DEFAULT NULL,
		ghi_chu VARCHAR(500) DEFAULT '',
		user_tao VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		KEY idx_dt_kythi_ngay (ngay_kt)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_ky_thi_hv (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_ky INT NOT NULL DEFAULT 0,
		id_khoa INT NOT NULL DEFAULT 0,
		cccd VARCHAR(20) DEFAULT '',
		ma_hv VARCHAR(100) DEFAULT '',
		hoten VARCHAR(255) DEFAULT '',
		nam_sinh VARCHAR(20) DEFAULT '',
		hang VARCHAR(20) DEFAULT '',
		ma_khoa VARCHAR(100) DEFAULT '',
		ten_khoa VARCHAR(255) DEFAULT '',
		giaovien VARCHAR(255) DEFAULT '',
		diem_lt VARCHAR(20) DEFAULT '',
		lt VARCHAR(20) DEFAULT '',
		diem_mp VARCHAR(20) DEFAULT '',
		mp VARCHAR(20) DEFAULT '',
		ket_qua_tong VARCHAR(30) DEFAULT '',
		diem_hinh VARCHAR(20) DEFAULT '',
		hinh VARCHAR(20) DEFAULT '',
		diem_duong VARCHAR(20) DEFAULT '',
		duong VARCHAR(20) DEFAULT '',
		chu_chi VARCHAR(20) DEFAULT '',
		diem_chu_chi VARCHAR(20) DEFAULT '',
		ket_luan VARCHAR(30) DEFAULT '',
		ngay_dat_lt VARCHAR(20) DEFAULT '',
		ngay_dat_mp VARCHAR(20) DEFAULT '',
		ngay_dat_hinh VARCHAR(20) DEFAULT '',
		ngay_dat_duong VARCHAR(20) DEFAULT '',
		ngay_dat_chu_chi VARCHAR(20) DEFAULT '',
		tg_bat_dau VARCHAR(30) DEFAULT '',
		tg_ket_thuc VARCHAR(30) DEFAULT '',
		ghi_chu VARCHAR(255) DEFAULT '',
		dl_daotao TEXT NULL,
		co_ket_qua TINYINT DEFAULT 0,
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_kythi_hv (id_ky, cccd),
		KEY idx_dt_kythi_hv_cccd (cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_htkh (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		cccd VARCHAR(20) DEFAULT '',
		ma_hv VARCHAR(100) DEFAULT '',
		so_giay VARCHAR(100) DEFAULT '',
		so_quyet_dinh VARCHAR(100) DEFAULT '',
		ngay_cap VARCHAR(20) DEFAULT '',
		hang_giay VARCHAR(20) DEFAULT '',
		hang_ce VARCHAR(10) DEFAULT '',
		nguoi_ky VARCHAR(255) DEFAULT '',
		ngay_ky VARCHAR(20) DEFAULT '',
		chuc_danh VARCHAR(100) DEFAULT '',
		ghi_chu VARCHAR(255) DEFAULT '',
		nguoi_nhap VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_htkh (id_khoa, cccd),
		KEY idx_dt_htkh_cccd (cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_sat_hach (
		id INT AUTO_INCREMENT PRIMARY KEY,
		id_khoa INT NOT NULL DEFAULT 0,
		cccd VARCHAR(20) DEFAULT '',
		ma_hv VARCHAR(100) DEFAULT '',
		hoten VARCHAR(255) DEFAULT '',
		nam_sinh VARCHAR(20) DEFAULT '',
		hang VARCHAR(20) DEFAULT '',
		ma_khoa VARCHAR(100) DEFAULT '',
		ten_khoa VARCHAR(255) DEFAULT '',
		giaovien VARCHAR(255) DEFAULT '',
		ngay_sh VARCHAR(20) DEFAULT '',
		so_gplx VARCHAR(50) DEFAULT '',
		diem_lt VARCHAR(30) DEFAULT '',
		lt VARCHAR(30) DEFAULT '',
		diem_mp VARCHAR(30) DEFAULT '',
		mp VARCHAR(30) DEFAULT '',
		ket_qua_tong VARCHAR(30) DEFAULT '',
		diem_hinh VARCHAR(30) DEFAULT '',
		hinh VARCHAR(30) DEFAULT '',
		diem_duong VARCHAR(30) DEFAULT '',
		duong VARCHAR(30) DEFAULT '',
		chu_chi VARCHAR(30) DEFAULT '',
		diem_chu_chi VARCHAR(30) DEFAULT '',
		ket_luan VARCHAR(30) DEFAULT '',
		ket_qua VARCHAR(30) DEFAULT '',
		ghi_chu VARCHAR(255) DEFAULT '',
		nguoi_nhap VARCHAR(255) DEFAULT '',
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_sat_hach (id_khoa, cccd),
		KEY idx_dt_sat_hach_cccd (cccd)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_audit (
		id INT AUTO_INCREMENT PRIMARY KEY,
		action VARCHAR(50) DEFAULT '',
		entity VARCHAR(50) DEFAULT '',
		affected INT DEFAULT 0,
		detail VARCHAR(1000) DEFAULT '',
		user VARCHAR(255) DEFAULT '',
		ip VARCHAR(50) DEFAULT '',
		ngaytao INT DEFAULT 0,
		KEY idx_dt_audit_ngay (ngaytao)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_migration (
		id INT AUTO_INCREMENT PRIMARY KEY,
		mkey VARCHAR(100) NOT NULL,
		ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_dt_migration_key (mkey)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_setting (
		id INT AUTO_INCREMENT PRIMARY KEY,
		skey VARCHAR(100) NOT NULL,
		sval MEDIUMTEXT,
		UNIQUE KEY uq_dt_setting_key (skey)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	$d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_gv_log (
		id INT AUTO_INCREMENT PRIMARY KEY,
		gv_key VARCHAR(255) DEFAULT '',
		gv_cccd VARCHAR(20) DEFAULT '',
		hv_cccd VARCHAR(20) DEFAULT '',
		hv_hoten VARCHAR(255) DEFAULT '',
		noi_dung VARCHAR(500) DEFAULT '',
		ngaytao INT DEFAULT 0,
		KEY idx_dt_gvlog_key (gv_key),
		KEY idx_dt_gvlog_ngay (ngaytao)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

	if(function_exists('dt_migration_applied') && !dt_migration_applied('gv_ext_cols_v1')) { dt_ensure_gv_columns(); dt_migration_mark('gv_ext_cols_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('hinh_override_v1')) { dt_ensure_hinh_override(); dt_migration_mark('hinh_override_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('xe_gv_lifecycle_v1')) { dt_ensure_lifecycle_cols(); dt_migration_mark('xe_gv_lifecycle_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('gv_commitment_v1')) { dt_ensure_gv_commitment_cols(); dt_migration_mark('gv_commitment_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('xe_ghichu_v1')) { dt_ensure_xe_ghichu(); dt_migration_mark('xe_ghichu_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('sathach_gv_v1')) { dt_ensure_sathach_gv(); dt_migration_mark('sathach_gv_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('xe_bosung_v1')) { dt_ensure_xe_bosung_cols(); dt_migration_mark('xe_bosung_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('htkh_capgiay_v1')) { dt_ensure_htkh_capgiay_cols(); dt_migration_mark('htkh_capgiay_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('sathach_noidung_v1')) { dt_ensure_sathach_noidung_cols(); dt_migration_mark('sathach_noidung_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('htkh_chucdanh_v1')) { dt_ensure_htkh_chucdanh(); dt_migration_mark('htkh_chucdanh_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('htkh_hangce_v1')) { dt_ensure_htkh_hangce(); dt_migration_mark('htkh_hangce_v1'); }
	if(function_exists('dt_migration_applied') && !dt_migration_applied('htkh_soquyetdinh_v1')) { dt_ensure_htkh_soquyetdinh(); dt_migration_mark('htkh_soquyetdinh_v1'); }

	if(function_exists('dt_migration_applied') && !dt_migration_applied('lythuyet_capnhat_v1')) { dt_ensure_lythuyet_capnhat(); dt_migration_mark('lythuyet_capnhat_v1'); }

	if(function_exists('dt_migration_applied') && !dt_migration_applied('update8_v1'))
	{
		dt_ensure_update8_schema();
		dt_migration_mark('update8_v1');
	}
	if(function_exists('dt_migration_applied') && !dt_migration_applied('sh_import_stamp_v1'))
	{
		dt_ensure_sathach_import_stamp();
		dt_migration_mark('sh_import_stamp_v1');
	}
	if(function_exists('dt_migration_applied') && !dt_migration_applied('sh_roster_link_v1'))
	{
		dt_ensure_sh_link_schema();
		dt_migration_mark('sh_roster_link_v1');
	}
	if(function_exists('dt_migration_applied') && !dt_migration_applied('kythi_ttsh_v1'))
	{
		dt_ensure_kythi_ttsh_cols();
		dt_migration_mark('kythi_ttsh_v1');
	}
	if(function_exists('dt_migration_applied') && !dt_migration_applied('hocvien_contact_v1'))
	{
		dt_ensure_hocvien_contact_cols();
		dt_migration_mark('hocvien_contact_v1');
	}
	if(function_exists('dt_migration_applied') && !dt_migration_applied('taichinh_hao_xang7_13_v1'))
	{
		if(!function_exists('dt_tc_migrate_hao_xang7')) require_once __DIR__.'/taichinh_calc.php';
		dt_tc_migrate_hao_xang7();
		dt_migration_mark('taichinh_hao_xang7_13_v1');
	}
	if(function_exists('dt_migration_applied') && !dt_migration_applied('taichinh_hao_dau_13_v1'))
	{
		if(!function_exists('dt_tc_migrate_hao_dau13')) require_once __DIR__.'/taichinh_calc.php';
		dt_tc_migrate_hao_dau13();
		dt_migration_mark('taichinh_hao_dau_13_v1');
	}
	if(function_exists('dt_migration_applied') && !dt_migration_applied('lythuyet_xet_diem_v1'))
	{
		dt_ensure_lythuyet_xet_diem_col();
		dt_migration_mark('lythuyet_xet_diem_v1');
	}
	$done = true;
}

/* Cờ xet_diem_kt = 1: dòng import theo luật mới (cần điểm KT >= 5); dữ liệu cũ = 0 giữ luật chỉ xét tiến độ. */
function dt_ensure_lythuyet_xet_diem_col()
{
	global $d;
	$exists = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_lythuyet' and column_name = 'xet_diem_kt' limit 0,1");
	if(!$exists) $d->rawQuery("ALTER TABLE table_dt_lythuyet ADD COLUMN `xet_diem_kt` TINYINT(1) NOT NULL DEFAULT 0");
}

/* SĐT và biển số xe tập của học viên (cột "Số điện thoại", "Xe" trong file BC1). */
function dt_ensure_hocvien_contact_cols()
{
	global $d;
	foreach(array('sdt' => "VARCHAR(50) NOT NULL DEFAULT ''", 'bien_so' => "VARCHAR(50) NOT NULL DEFAULT ''") as $column => $definition)
	{
		$exists = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_hocvien' and column_name = ? limit 0,1", array($column));
		if(!$exists) $d->rawQuery("ALTER TABLE table_dt_hocvien ADD COLUMN `$column` $definition");
	}
}

/* Cột theo mẫu TTSH (ngày đạt từng nội dung, thời gian, ghi chú, dữ liệu đào tạo trong file) cho kỳ kiểm tra. */
function dt_ensure_kythi_ttsh_cols()
{
	global $d;
	$cols = array(
		'ngay_dat_lt' => "VARCHAR(20) DEFAULT ''", 'ngay_dat_mp' => "VARCHAR(20) DEFAULT ''", 'ngay_dat_hinh' => "VARCHAR(20) DEFAULT ''",
		'ngay_dat_duong' => "VARCHAR(20) DEFAULT ''", 'ngay_dat_chu_chi' => "VARCHAR(20) DEFAULT ''",
		'tg_bat_dau' => "VARCHAR(30) DEFAULT ''", 'tg_ket_thuc' => "VARCHAR(30) DEFAULT ''", 'ghi_chu' => "VARCHAR(255) DEFAULT ''", 'dl_daotao' => 'TEXT NULL',
	);
	foreach($cols as $col => $def)
	{
		$ex = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_ky_thi_hv' and column_name = ? limit 0,1", array($col));
		if(!$ex) $d->rawQuery("ALTER TABLE table_dt_ky_thi_hv ADD COLUMN `$col` $def AFTER ket_luan");
	}
}

function dt_ensure_sh_link_schema()
{
	global $d;
	$d->rawQuery("create table if not exists table_dt_sh_import_row (
		id INT AUTO_INCREMENT PRIMARY KEY, file_hash CHAR(64) NOT NULL, filename VARCHAR(500) NOT NULL,
		so_dong INT NOT NULL, raw_json MEDIUMTEXT NOT NULL, data_json MEDIUMTEXT NOT NULL,
		ly_do TEXT NOT NULL, trang_thai VARCHAR(20) NOT NULL DEFAULT 'pending',
		id_hocvien INT NOT NULL DEFAULT 0, id_ketqua INT NOT NULL DEFAULT 0,
		nguoi_nhap VARCHAR(255) DEFAULT '', ngaytao INT DEFAULT 0, ngay_sua INT DEFAULT 0,
		UNIQUE KEY uq_sh_source_row(file_hash,so_dong), KEY idx_sh_pending(trang_thai,id),
		KEY idx_sh_source_hv(id_hocvien), KEY idx_sh_source_result(id_ketqua)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể tạo danh sách dòng import chờ bổ sung.');
}

function dt_ensure_lythuyet_capnhat()
{
	global $d;
	$ex = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_lythuyet' and column_name = 'ngay_capnhat' limit 0,1");
	if(!$ex) $d->rawQuery("ALTER TABLE table_dt_lythuyet ADD COLUMN ngay_capnhat TIMESTAMP NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP");
}

function dt_ensure_update8_schema()
{
	global $d;
	$columns = array(
		'dt_hocvien' => array('hoc_phi_da_dong' => 'DECIMAL(18,0) NOT NULL DEFAULT 0', 'hoc_phi_con_thieu' => 'DECIMAL(18,0) NOT NULL DEFAULT 0'),
		'dt_sat_hach' => array('id_ky' => 'INT NOT NULL DEFAULT 0', 'noi_dung_sh' => "VARCHAR(255) DEFAULT ''"),
	);
	foreach($columns as $table => $fields)
	foreach($fields as $column => $definition)
	{
		$exists = $d->rawQueryOne('select column_name from information_schema.columns where table_schema=database() and table_name=? and column_name=?', array('table_'.$table, $column));
		if(!$exists) $d->rawQuery("alter table table_$table add column `$column` $definition");
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể cập nhật cấu trúc Update 8.');
	}
	$index = $d->rawQueryOne("select index_name from information_schema.statistics where table_schema=database() and table_name='table_dt_sat_hach' and index_name='uq_dt_sat_hach' and column_name='id_ky'");
	if(!$index) $d->rawQuery('alter table table_dt_sat_hach drop index uq_dt_sat_hach, add unique key uq_dt_sat_hach (id_khoa,cccd,id_ky)');
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể cập nhật khóa kết quả sát hạch.');
	$d->rawQuery("alter table table_dt_sat_hach modify ket_luan VARCHAR(255) DEFAULT '', modify ket_qua VARCHAR(255) DEFAULT '', modify lt VARCHAR(100) DEFAULT '', modify mp VARCHAR(100) DEFAULT '', modify hinh VARCHAR(100) DEFAULT '', modify duong VARCHAR(100) DEFAULT ''");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể cập nhật trường kết quả.');
	$d->rawQuery("create table if not exists table_dt_sh_ky (
		id INT AUTO_INCREMENT PRIMARY KEY, ten VARCHAR(255) NOT NULL, ngay DATE NOT NULL,
		loai VARCHAR(10) NOT NULL, nguoi_nhap VARCHAR(255) DEFAULT '', ngaytao INT DEFAULT 0,
		KEY idx_sh_ngay(ngay)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể tạo kỳ sát hạch.');
	$d->rawQuery("create table if not exists table_dt_taichinh (
		id INT AUTO_INCREMENT PRIMARY KEY, id_hocvien INT NOT NULL, loai VARCHAR(20) NOT NULL,
		ngay DATE NOT NULL, tien_luong DECIMAL(18,0) NOT NULL DEFAULT 0,
		tien_nhien_lieu DECIMAL(18,0) NOT NULL DEFAULT 0, so_tien DECIMAL(18,0) NOT NULL DEFAULT 0,
		request_key VARCHAR(64) NOT NULL, nguoi_nhap VARCHAR(255) DEFAULT '', ngaytao INT DEFAULT 0,
		UNIQUE KEY uq_fin_request(id_hocvien,request_key), KEY idx_fin_hv(id_hocvien,loai)
	) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể tạo sổ tài chính.');
}

/* Ngày giờ của lượt import sát hạch gần nhất trong kỳ. */
function dt_ensure_sathach_import_stamp()
{
	global $d;
	$exists = $d->rawQueryOne("select column_name from information_schema.columns where table_schema=database() and table_name='table_dt_sh_ky' and column_name='ngay_import' limit 0,1");
	if(!$exists) $d->rawQuery('alter table table_dt_sh_ky add column ngay_import INT NOT NULL DEFAULT 0 AFTER ngaytao');
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể thêm thời điểm import kỳ sát hạch.');
	$d->rawQuery('update table_dt_sh_ky k set k.ngay_import=coalesce((select max(r.ngaytao) from table_dt_sat_hach r where r.id_ky=k.id),0) where k.ngay_import=0');
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể khôi phục thời điểm import kỳ sát hạch cũ.');
}

/* Cột kiểu nâng hạng CE (c/d/d2) trên giấy HTKH. */
function dt_ensure_htkh_hangce()
{
	global $d;
	$ex = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_htkh' and column_name = 'hang_ce' limit 0,1");
	if(!$ex) $d->rawQuery("ALTER TABLE table_dt_htkh ADD COLUMN hang_ce VARCHAR(10) DEFAULT ''");
}

/* Số quyết định hiển thị/in trên giấy HTKH. */
function dt_ensure_htkh_soquyetdinh()
{
	global $d;
	$ex=$d->rawQueryOne("select column_name from information_schema.columns where table_schema=database() and table_name='table_dt_htkh' and column_name='so_quyet_dinh' limit 0,1");
	if(!$ex)$d->rawQuery("ALTER TABLE table_dt_htkh ADD COLUMN so_quyet_dinh VARCHAR(100) DEFAULT '' AFTER so_giay");
}

/* Cột chức danh người ký trên giấy HTKH (KT. GIÁM ĐỐC / GIÁM ĐỐC). */
function dt_ensure_htkh_chucdanh()
{
	global $d;
	$ex = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_htkh' and column_name = 'chuc_danh' limit 0,1");
	if(!$ex) $d->rawQuery("ALTER TABLE table_dt_htkh ADD COLUMN chuc_danh VARCHAR(100) DEFAULT ''");
}

/* Cột bổ sung cho khóa (thời gian học) và giấy HTKH (người ký, ngày ký, hạng giấy) — Update 6. */
function dt_ensure_htkh_capgiay_cols()
{
	global $d;
	$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_khoa' and column_name = 'thoi_gian_hoc' limit 0,1");
	if(!$exist) $d->rawQuery("ALTER TABLE table_dt_khoa ADD COLUMN thoi_gian_hoc VARCHAR(255) DEFAULT '' AFTER ngay_manhoa");
	$cols = array('hang_giay' => "VARCHAR(20) DEFAULT ''", 'nguoi_ky' => "VARCHAR(255) DEFAULT ''", 'ngay_ky' => "VARCHAR(20) DEFAULT ''");
	foreach($cols as $col => $def)
	{
		$ex = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_htkh' and column_name = ? limit 0,1", array($col));
		if(!$ex) $d->rawQuery("ALTER TABLE table_dt_htkh ADD COLUMN `$col` $def");
	}
}

/* Cột giáo viên cho kết quả sát hạch (bảng cũ chưa có). */
function dt_ensure_sathach_gv()
{
	global $d;
	$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_sat_hach' and column_name = 'giaovien' limit 0,1");
	if(!$exist) $d->rawQuery("ALTER TABLE table_dt_sat_hach ADD COLUMN giaovien VARCHAR(255) DEFAULT '' AFTER ten_khoa");
}

/* Cột nội dung sát hạch (điểm + kết quả từng nội dung) — Update 6. */
function dt_ensure_sathach_noidung_cols()
{
	global $d;
	$cols = array('diem_lt','lt','diem_mp','mp','ket_qua_tong','diem_hinh','hinh','diem_duong','duong','chu_chi','diem_chu_chi','ket_luan');
	foreach($cols as $col)
	{
		$ex = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_sat_hach' and column_name = ? limit 0,1", array($col));
		if(!$ex) $d->rawQuery("ALTER TABLE table_dt_sat_hach ADD COLUMN `$col` VARCHAR(30) DEFAULT ''");
	}
}

/* Cột ghi chú cho xe tập lái (nhập tay trong mục chỉnh sửa). */
function dt_ensure_xe_ghichu()
{
	global $d;
	$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_xe' and column_name = 'ghi_chu' limit 0,1");
	if(!$exist) $d->rawQuery("ALTER TABLE table_dt_xe ADD COLUMN ghi_chu VARCHAR(500) DEFAULT ''");
}

/* Cột bổ sung cho xe tập lái theo mẫu import mới (Update 5): GPXTL, GCNKĐ, IMEI... */
function dt_ensure_xe_bosung_cols()
{
	global $d;
	$cols = array(
		'ma_csdt' => "VARCHAR(50) DEFAULT ''",
		'nam_sx' => "VARCHAR(10) DEFAULT ''",
		'so_gpxtl' => "VARCHAR(100) DEFAULT ''",
		'ngay_cap_gpxtl' => "VARCHAR(20) DEFAULT ''",
		'ngay_cap_gcnkd' => "VARCHAR(20) DEFAULT ''",
		'ngay_hethan_gcnkd' => "VARCHAR(20) DEFAULT ''",
		'so_huu' => "VARCHAR(10) DEFAULT ''",
		'so_imei' => "VARCHAR(50) DEFAULT ''",
		'so_seri' => "VARCHAR(50) DEFAULT ''",
	);
	foreach($cols as $col => $def)
	{
		$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_xe' and column_name = ? limit 0,1", array($col));
		if(!$exist) $d->rawQuery("ALTER TABLE table_dt_xe ADD COLUMN `$col` $def");
	}
}

/* Cam kết gắn bó của giáo viên: số năm + ngày bắt đầu (để tính thời hạn còn lại). */
function dt_ensure_gv_commitment_cols()
{
	global $d;
	$cols = array(
		'cam_ket_nam' => "INT DEFAULT 0",
		'cam_ket_tu_ngay' => "VARCHAR(20) DEFAULT ''",
	);
	foreach($cols as $col => $def)
	{
		$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_giaovien' and column_name = ? limit 0,1", array($col));
		if(!$exist) $d->rawQuery("ALTER TABLE table_dt_giaovien ADD COLUMN `$col` $def");
	}
}

/* Thêm cột vòng đời (thanh lý) + cam kết cho xe và giáo viên nếu bảng cũ chưa có. */
function dt_ensure_lifecycle_cols()
{
	global $d;
	$xe = array(
		'ngay_hethan' => "VARCHAR(20) DEFAULT ''",
		'cam_ket' => "VARCHAR(500) DEFAULT ''",
		'thanh_ly' => "TINYINT DEFAULT 0",
		'ngay_thanh_ly' => "VARCHAR(20) DEFAULT ''",
	);
	foreach($xe as $col => $def)
	{
		$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_xe' and column_name = ? limit 0,1", array($col));
		if(!$exist) $d->rawQuery("ALTER TABLE table_dt_xe ADD COLUMN `$col` $def");
	}
	$gv = array(
		'thanh_ly' => "TINYINT DEFAULT 0",
		'ngay_thanh_ly' => "VARCHAR(20) DEFAULT ''",
	);
	foreach($gv as $col => $def)
	{
		$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_giaovien' and column_name = ? limit 0,1", array($col));
		if(!$exist) $d->rawQuery("ALTER TABLE table_dt_giaovien ADD COLUMN `$col` $def");
	}
}

/* Thêm cột mở rộng cho bảng giáo viên nếu bảng cũ chưa có (an toàn, idempotent). */
function dt_ensure_hinh_override()
{
	global $d;
	$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_thuchanh_hinh' and column_name = 'dat_override' limit 0,1");
	if(!$exist) $d->rawQuery("ALTER TABLE table_dt_thuchanh_hinh ADD COLUMN dat_override TINYINT NULL DEFAULT NULL AFTER km");
}

function dt_ensure_gv_columns()
{
	global $d;
	$cols = array(
		'ma_csdt' => "VARCHAR(50) DEFAULT ''",
		'so_gplx' => "VARCHAR(50) DEFAULT ''",
		'ngay_cap_gplx' => "VARCHAR(20) DEFAULT ''",
		'ngay_hh_gplx' => "VARCHAR(20) DEFAULT ''",
		'noi_ct' => "VARCHAR(255) DEFAULT ''",
		'hinh_thuc_td' => "VARCHAR(50) DEFAULT ''",
		'loai_hinh_dt' => "VARCHAR(50) DEFAULT ''",
		'so_qd_gcn' => "VARCHAR(100) DEFAULT ''",
		'ngay_qd_gcn' => "VARCHAR(20) DEFAULT ''",
		'noi_cap_gcn' => "VARCHAR(255) DEFAULT ''",
		'trinh_do' => "VARCHAR(100) DEFAULT ''",
		'chuyen_mon' => "VARCHAR(255) DEFAULT ''",
		'su_pham' => "VARCHAR(100) DEFAULT ''",
		'tuyen_dung' => "VARCHAR(50) DEFAULT ''",
		'ghi_chu' => "VARCHAR(500) DEFAULT ''",
	);
	foreach($cols as $col => $def)
	{
		$exist = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_giaovien' and column_name = ? limit 0,1", array($col));
		if(!$exist) $d->rawQuery("ALTER TABLE table_dt_giaovien ADD COLUMN `$col` $def");
	}
}

/* Tên khóa gắn với lượt import: khóa chọn trên form hoặc kỳ thi; để trống thì đọc từ cột Khóa trong file. */
function dt_import_khoa_label($module)
{
	global $d;
	$idKhoa = (int)($_REQUEST['id_khoa'] ?? 0);
	if($idKhoa > 0)
	{
		$k = $d->rawQueryOne('select ma_khoa, ten_khoa from #_dt_khoa where id = ? limit 0,1', array($idKhoa));
		if($k) return trim($k['ma_khoa'].' '.$k['ten_khoa']);
	}
	if(strpos((string)$module, 'ky_thi') === 0 && (int)($_REQUEST['id'] ?? 0) > 0)
	{
		$ky = $d->rawQueryOne('select ten from #_dt_ky_thi where id = ? limit 0,1', array((int)$_REQUEST['id']));
		if($ky) return 'Kỳ thi: '.$ky['ten'];
	}
	return '';
}

/* Ghi một dòng nhật ký import. */
function dt_log_import($module, $filename, $soDong, $soLoi)
{
	global $d;
	$d->insert('dt_import_log', array(
		'module' => (string)$module,
		'filename' => (string)$filename,
		'so_dong' => (int)$soDong,
		'so_loi' => (int)$soLoi,
		'user' => dt_username(),
		'ngaytao' => time(),
	));
	if(function_exists('ik_history_add'))
	{
		$spec = ik_spec(dt_import_spec_key($module));
		$link = $spec['list'] ?? '';
		$idKhoa = (int)($_REQUEST['id_khoa'] ?? 0);
		if($link !== '' && $idKhoa > 0) $link .= '&id_khoa='.$idKhoa;
		ik_history_add('daotao', (string)$module, array('filename' => (string)$filename, 'so_them' => (int)$soDong, 'so_loi' => (int)$soLoi,
			'backup' => (string)($GLOBALS['dt_import_backup'] ?? ''), 'link' => $link));
		ik_history_archive($GLOBALS['ik_history_id'] ?? 0, dt_import_khoa_label($module));
		ik_clear_staged();
	}
}
