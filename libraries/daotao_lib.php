<?php
/* Thư viện logic phân hệ đào tạo — dùng chung cho admin (admin/sources/daotao/*)
 * và cổng công khai (ajax/*). Không phụ thuộc hằng số SOURCES. Cần global $d khi truy vấn. */

if(!function_exists('dt_mb_lower'))
{
	function dt_mb_lower($s)
	{
		return function_exists('mb_strtolower') ? mb_strtolower((string)$s, 'UTF-8') : strtolower((string)$s);
	}

	function dt_strip_diacritics($s)
	{
		$s = dt_mb_lower(trim((string)$s));
		$search  = array('à','á','ả','ã','ạ','ă','ằ','ắ','ẳ','ẵ','ặ','â','ầ','ấ','ẩ','ẫ','ậ','đ','è','é','ẻ','ẽ','ẹ','ê','ề','ế','ể','ễ','ệ','ì','í','ỉ','ĩ','ị','ò','ó','ỏ','õ','ọ','ô','ồ','ố','ổ','ỗ','ộ','ơ','ờ','ớ','ở','ỡ','ợ','ù','ú','ủ','ũ','ụ','ư','ừ','ứ','ử','ữ','ự','ỳ','ý','ỷ','ỹ','ỵ');
		$replace = array('a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','a','d','e','e','e','e','e','e','e','e','e','e','e','i','i','i','i','i','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','o','u','u','u','u','u','u','u','u','u','u','u','y','y','y','y','y');
		return str_replace($search, $replace, $s);
	}

	function dt_norm_header($label)
	{
		return preg_replace('/[^a-z0-9]+/', '', dt_strip_diacritics($label));
	}

	function dt_normalize_cccd($value)
	{
		return preg_replace('/\D+/', '', (string)$value);
	}

	function dt_cccd_variants($cccd)
	{
		$cccd = dt_normalize_cccd($cccd);
		$variants = array($cccd);
		if(strlen($cccd) == 11) $variants[] = '0'.$cccd;
		elseif(strlen($cccd) == 12 && substr($cccd, 0, 1) === '0') $variants[] = substr($cccd, 1);
		return array_values(array_unique(array_filter($variants, function($v){ return $v !== ''; })));
	}

	function dt_gv_key($name)
	{
		$name = dt_strip_diacritics($name);
		if($name === '') return '';
		$name = preg_replace('/[^a-z0-9\s]+/', ' ', $name);
		$name = preg_replace('/\s+/', ' ', trim($name));
		$name = preg_replace('/^(thay|co)\s+/', '', $name);
		return trim($name);
	}

	function dt_norm_hang($raw)
	{
		$h = dt_strip_diacritics($raw);
		$h = preg_replace('/\s+/', ' ', trim($h));
		if($h === '') return '';
		// "X len Y" (nâng hạng) -> lấy hạng đích Y
		if(strpos($h, 'len') !== false)
		{
			$parts = explode('len', $h);
			$tail = trim(end($parts));
			if($tail !== '') $h = $tail;
		}
		$compact = preg_replace('/[^a-z0-9]+/', '', $h);
		if($compact === 'b11') return 'B11';
		if($compact === 'b1') return 'B1';
		if($compact === 'c1') return 'C1';
		if($compact === 'ce') return 'CE';
		if(strpos($h, 'tu dong') !== false && strpos($h, 'b') !== false) return 'B11';
		if((strpos($h, 'co khi') !== false || strpos($h, 'so san') !== false) && strpos($h, 'b') !== false) return 'B1';
		if(strpos($compact, 'ce') !== false) return 'CE';
		if(strpos($compact, 'c1') !== false) return 'C1';
		if($compact === 'b') return 'B1';
		if($compact === 'c') return 'C';
		if($compact === 'e') return 'CE';
		if(strpos($h, 'b') === 0) return 'B1';
		if(strpos($h, 'c') === 0) return 'C';
		return strtoupper($compact);
	}

	/* -------- Cấu hình ngưỡng -------- */
	function dt_mon_lythuyet()
	{
		return array(
			'cau_tao'  => 'Cấu tạo sửa chữa',
			'ky_thuat' => 'Kỹ thuật lái xe',
			'phan_1'   => 'Pháp luật - Phần 1',
			'phan_2'   => 'Pháp luật - Phần 2',
			'phan_3'   => 'Pháp luật - Phần 3',
			'dao_duc'  => 'Đạo đức người lái xe',
			'mophong'  => 'Mô phỏng',
		);
	}
	function dt_nguong_lythuyet() { return array('tien_do' => 70, 'diem_kt' => 5); }
	function dt_nguong_dat()
	{
		return array(
			'B11' => array('a' => 12, 'km' => 710, 'dem' => 1, 'c' => 0, 'd' => 0),
			'B1'  => array('a' => 20, 'km' => 810, 'dem' => 1, 'c' => 1, 'd' => 19),
			'C1'  => array('a' => 24, 'km' => 825, 'dem' => 1, 'c' => 1, 'd' => 23),
			'C'   => array('a' => 5,  'km' => 210, 'dem' => 1, 'c' => 0, 'd' => 0),
			'CE'  => array('a' => 5,  'km' => 210, 'dem' => 1, 'c' => 0, 'd' => 0),
		);
	}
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

	/* -------- Đánh giá -------- */
	function dt_lythuyet_dat($tienDo, $diemKt, $mon = '', $xetDiemKt = 0)
	{
		return dt_lythuyet_trang_thai($tienDo, $diemKt, $mon, $xetDiemKt) === 'dat' ? 1 : 0;
	}
	/* Giống admin/sources/daotao/helpers.php: dòng import luật mới (xet_diem_kt = 1) của 6 môn LT cần điểm KT >= 5. */
	function dt_lythuyet_trang_thai($tienDo, $diemKt, $mon = '', $xetDiemKt = 0)
	{
		$ng = dt_nguong_lythuyet();
		if((float)$tienDo < $ng['tien_do']) return 'chua_dat';
		if((int)$xetDiemKt === 1 && $mon !== 'mophong' && isset(dt_mon_lythuyet()[$mon]) && (float)$diemKt < $ng['diem_kt']) return 'chua_dat_kt';
		return 'dat';
	}
	function dt_hinh_dat($hang, $gio, $km, $override = null)
	{
		if((int)$override === 1) return 1;
		$hang = dt_norm_hang($hang);
		$ng = dt_nguong_hinh();
		if(!isset($ng[$hang])) return 0;
		return ((float)$km >= $ng[$hang]['km'] && (float)$gio >= $ng[$hang]['gio']) ? 1 : 0;
	}
	function dt_dat_danhgia($hang, $agg)
	{
		$hang = dt_norm_hang($hang);
		$ng = dt_nguong_dat();
		if(!isset($ng[$hang])) return array(0, array('Hạng không xác định'));
		$r = $ng[$hang]; $thieu = array();
		$f = function($v) { return rtrim(rtrim(number_format((float)$v, 2, '.', ''), '0'), '.'); };
		if($agg['a'] < $r['a']) $thieu[] = 'Thiếu '.$f($r['a'] - $agg['a']).' giờ tổng (A)';
		if($r['dem'] > 0 && $agg['b'] < $r['dem']) $thieu[] = 'Thiếu '.$f($r['dem'] - $agg['b']).' giờ đêm (B)';
		if($r['c'] > 0 && $agg['c'] < $r['c']) $thieu[] = 'Thiếu '.$f($r['c'] - $agg['c']).' giờ tự động (C)';
		if($r['d'] > 0 && $agg['d'] < $r['d']) $thieu[] = 'Thiếu '.$f($r['d'] - $agg['d']).' giờ số sàn (D)';
		if($agg['e'] < $r['km']) $thieu[] = 'Thiếu '.$f($r['km'] - $agg['e']).' km (E)';
		return array(empty($thieu) ? 1 : 0, $thieu);
	}

	function dt_night_hours($startDt, $endDt)
	{
		$s = $startDt ? strtotime($startDt) : false;
		$e = $endDt ? strtotime($endDt) : false;
		if($s === false || $e === false || $e <= $s) return 0.0;
		$minutes = 0; $iter = 0;
		for($t = $s; $t < $e && $iter < 2000; $t += 60, $iter++)
		{
			$h = (int)date('G', $t);
			if($h >= 18 || $h < 5) $minutes++;
		}
		return round($minutes / 60, 4);
	}

	function dt_dat_aggregate($cccd, $idKhoa)
	{
		global $d;
		$rows = $d->rawQuery("select gio_thuchanh, la_xe_tudong, gio_dem, km from #_dt_dat_phien where id_khoa = ? and cccd = ?", array($idKhoa, $cccd));
		$agg = array('a' => 0, 'b' => 0, 'c' => 0, 'd' => 0, 'e' => 0);
		foreach($rows as $rw)
		{
			$gt = (float)$rw['gio_thuchanh'];
			if((int)$rw['la_xe_tudong'] === 1) $agg['c'] += $gt; else $agg['d'] += $gt;
			$agg['b'] += (float)$rw['gio_dem'];
			$agg['e'] += (float)$rw['km'];
		}
		$agg['a'] = $agg['c'] + $agg['d'];
		foreach($agg as $k => $v) $agg[$k] = round($v, 4);
		return $agg;
	}

	function dt_find_hocvien_by_cccd($cccd, $idKhoa = 0)
	{
		global $d;
		$variants = dt_cccd_variants($cccd);
		if(empty($variants)) return null;
		$in = implode(',', array_fill(0, count($variants), '?'));
		$params = $variants;
		$sql = "select * from #_dt_hocvien where cccd in ($in)";
		if($idKhoa) { $sql .= " and id_khoa = ?"; $params[] = (int)$idKhoa; }
		$sql .= " order by id desc limit 0,1";
		return $d->rawQueryOne($sql, $params);
	}

	function dt_find_hocvien_by_mahv($maHv, $idKhoa = 0)
	{
		global $d;
		$maHv = trim((string)$maHv);
		if($maHv === '') return null;
		$sql = "select * from #_dt_hocvien where ma_hv = ?";
		$params = array($maHv);
		if($idKhoa) { $sql .= " and id_khoa = ?"; $params[] = (int)$idKhoa; }
		$sql .= " limit 0,1";
		return $d->rawQueryOne($sql, $params);
	}

	function dt_student_summary($hv)
	{
		global $d;
		$idKhoa = (int)$hv['id_khoa'];
		$cccd = $hv['cccd'];
		$maHv = $hv['ma_hv'];
		if($idKhoa<=0)return array(
			'ly_thuyet'=>array('dat'=>0,'so_dat'=>0,'so_co'=>0,'tong'=>0),
			'cabin'=>array('dat'=>0,'co'=>0,'yeu_cau'=>1),
			'hinh'=>array('dat'=>0,'gio'=>0,'km'=>0),
			'dat'=>array('dat'=>0,'agg'=>array('a'=>0,'b'=>0,'c'=>0,'d'=>0,'e'=>0),'thieu'=>array('Chưa gán khóa')),
			'du_dieu_kien'=>0
		);

		$monSet = dt_mon_lythuyet();
		$tongMon = count($monSet);
		$by = array();
		$rows = $d->rawQuery("select * from #_dt_lythuyet where id_khoa = ? and cccd = ?", array($idKhoa, $cccd));
		foreach($rows as $row) $by[$row['mon']] = dt_lythuyet_dat($row['tien_do'], $row['diem_kt'], $row['mon'], $row['xet_diem_kt'] ?? 0);
		$mophong = $d->rawQueryOne("select tien_do from #_dt_mophong where id_khoa = ? and cccd = ? limit 0,1", array($idKhoa, $cccd));
		if($mophong) $by['mophong'] = dt_lythuyet_dat($mophong['tien_do'], 0, 'mophong');
		$soDat = 0; $soCo = 0;
		foreach($monSet as $mon => $label)
			if(isset($by[$mon])) { $soCo++; $soDat += $by[$mon]; }
		$lyThuyetDat = ($soDat >= $tongMon) ? 1 : 0;

		$cabin = $d->rawQueryOne("select dat from #_dt_cabin_kq where id_khoa = ? and ma_hv = ? limit 0,1", array($idKhoa, $maHv));
		$cabinDat = ($cabin && (int)$cabin['dat'] === 1) ? 1 : 0;
		$cabinYeuCau = !in_array(dt_norm_hang($hv['hang']), array('C', 'CE'), true);

		$hinh = $d->rawQueryOne("select gio, km, dat_override from #_dt_thuchanh_hinh where id_khoa = ? and cccd = ? limit 0,1", array($idKhoa, $cccd));
		$hinhDat = $hinh ? dt_hinh_dat($hv['hang'], $hinh['gio'], $hinh['km'], $hinh['dat_override']) : 0;

		$agg = dt_dat_aggregate($cccd, $idKhoa);
		list($datDat, $datThieu) = dt_dat_danhgia($hv['hang'], $agg);

		$duDieuKien = ($lyThuyetDat && ($cabinDat || !$cabinYeuCau) && $hinhDat && $datDat) ? 1 : 0;

		return array(
			'ly_thuyet' => array('dat' => $lyThuyetDat, 'so_dat' => $soDat, 'so_co' => $soCo, 'tong' => $tongMon),
			'cabin' => array('dat' => $cabinDat, 'co' => $cabin ? 1 : 0, 'yeu_cau' => $cabinYeuCau ? 1 : 0),
			'hinh' => array('dat' => $hinhDat, 'gio' => $hinh ? (float)$hinh['gio'] : 0, 'km' => $hinh ? (float)$hinh['km'] : 0),
			'dat' => array('dat' => $datDat, 'agg' => $agg, 'thieu' => $datThieu),
			'du_dieu_kien' => $duDieuKien,
		);
	}


	/* Cấu hình hiển thị cổng giáo viên (đọc table_dt_setting key 'cong_gv', hợp nhất mặc định). */
	function dt_portal_conggv()
	{
		global $d;
		$cfg = array(
			'show_lythuyet' => 1, 'show_cabin' => 1, 'show_hinh' => 1, 'show_dat' => 1, 'show_ketluan' => 1,
			'show_sathach' => 0, 'show_detail' => 1, 'allow_hinh_input' => 1,
		);
		$row = null;
		try { $row = $d->rawQueryOne("select sval from #_dt_setting where skey = 'cong_gv' limit 0,1"); }
		catch(Exception $e) { $row = null; }
		if($row && isset($row['sval']) && $row['sval'] !== '')
		{
			$saved = json_decode($row['sval'], true);
			if(is_array($saved)) foreach($cfg as $k => $v) if(isset($saved[$k])) $cfg[$k] = (int)$saved[$k];
		}
		return $cfg;
	}

	function dt_portal_sathach_cccd_key($value)
	{
		$cccd = dt_normalize_cccd($value);
		if(strlen($cccd) === 11) return '0'.$cccd;
		return $cccd;
	}

	function dt_portal_sathach_date_key($value)
	{
		$value = trim((string)$value);
		if(is_numeric($value))
		{
			$serial = (float)$value;
			if(!is_finite($serial) || $serial < 1 || $serial > 2958465) return '';
			require_once LIBRARIES.'PHPExcel.php';
			$calendar = PHPExcel_Shared_Date::getExcelCalendar();
			PHPExcel_Shared_Date::setExcelCalendar(PHPExcel_Shared_Date::CALENDAR_WINDOWS_1900);
			$date = gmdate('Y-m-d', PHPExcel_Shared_Date::ExcelToPHP(floor($serial)));
			PHPExcel_Shared_Date::setExcelCalendar($calendar);
			return $date;
		}
		if(preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $value, $match))
			return checkdate((int)$match[2], (int)$match[3], (int)$match[1]) ? sprintf('%04d-%02d-%02d', $match[1], $match[2], $match[3]) : '';
		if(preg_match('/^(\d{1,2})[\/.\-](\d{1,2})[\/.\-](\d{4})$/', $value, $match))
			return checkdate((int)$match[2], (int)$match[1], (int)$match[3]) ? sprintf('%04d-%02d-%02d', $match[3], $match[2], $match[1]) : '';
		return '';
	}

	function dt_portal_sathach_display_date($value)
	{
		$date = dt_portal_sathach_date_key($value);
		return $date !== '' ? date('d/m/Y', strtotime($date)) : '—';
	}

	function dt_portal_sathach_pass($value)
	{
		$value = dt_strip_diacritics(trim((string)$value));
		if(preg_match('/rot|truot|vang|khong/', $value)) return false;
		return $value === 'd' || strpos($value, 'dat') !== false;
	}

	/* Tra theo ngày, theo họ tên/CCCD ($keyword), hoặc cả hai; luôn giới hạn trong học viên GV phụ trách. */
	function dt_portal_sathach_lookup($gvKey, $date, $keyword = '')
	{
		global $d;
		$gvKey = trim((string)$gvKey);
		$keyword = trim(preg_replace('/\s+/u', ' ', (string)$keyword));
		if($gvKey === '') throw new InvalidArgumentException('Chưa có thông tin phân công giáo viên. Vui lòng liên hệ trung tâm.');
		if($date === '' && $keyword === '') throw new InvalidArgumentException('Chọn ngày sát hạch hoặc nhập họ tên / CCCD để tra cứu.');
		if($keyword !== '' && mb_strlen($keyword) < 2) throw new InvalidArgumentException('Nhập ít nhất 2 ký tự họ tên hoặc CCCD.');
		if($date !== '' && dt_portal_sathach_date_key($date) !== $date)
			throw new InvalidArgumentException('Ngày sát hạch không hợp lệ. Vui lòng chọn lại ngày.');
		$where = array(); $params = array($gvKey);
		if($date !== '')
		{
			$serial = (string)(int)floor((strtotime($date.' 00:00:00 UTC') - strtotime('1899-12-30 00:00:00 UTC')) / 86400);
			$where[] = 's.ngay_sh in (?, ?, ?)';
			array_push($params, $date, date('d/m/Y', strtotime($date)), $serial);
		}
		if($keyword !== '')
		{
			$like = '%'.addcslashes($keyword, '%_\\').'%';
			$cond = 's.hoten like ? or s.cccd like ?';
			array_push($params, $like, $like);
			$digits = ltrim(preg_replace('/\D/', '', $keyword), '0');
			if($digits !== '' && strlen($digits) >= 6) { $cond .= ' or trim(leading \'0\' from s.cccd) = ?'; $params[] = $digits; }
			$where[] = '('.$cond.')';
		}
		// Ưu tiên hồ sơ cùng khóa, rồi hồ sơ mới nhất; không lấy quyền xem từ tên GV trong file kết quả.
		$sql = "select s.* from #_dt_sat_hach s
			where (select h.gv_key from #_dt_hocvien h where h.cccd = s.cccd
					or (length(s.cccd) = 11 and h.cccd = concat('0', s.cccd))
					or (length(s.cccd) = 12 and left(s.cccd, 1) = '0' and h.cccd = substring(s.cccd, 2))
				order by (h.id_khoa = s.id_khoa) desc, h.id desc limit 0,1
			) = ? and ".implode(' and ', $where)."
			order by substring_index(s.hoten, ' ', -1) asc, s.hoten asc, s.id asc limit 500";
		$rows = $d->rawQuery($sql, $params);
		if(!is_array($rows) || $d->getLastErrorCode() !== '00000')
			throw new RuntimeException('Không thể tải kết quả sát hạch (SQLSTATE '.$d->getLastErrorCode().').');
		return $rows;
	}

	/* Đợt thanh toán XD = một ngày thanh toán của GV, giống trang admin "Danh sách đã thanh toán".
	   GV chỉ thấy các đợt admin đã mở kiểm tra (bảng #_xd_dot_mo). */
	function dt_portal_xd_dot_mo_ensure()
	{
		global $d;
		static $done = false;
		if($done) return;
		try { $d->rawQuery("CREATE TABLE IF NOT EXISTS #_xd_dot_mo (ngay_thanh_toan DATE NOT NULL, user_mo VARCHAR(100) NOT NULL DEFAULT '', ngaymo INT(11) UNSIGNED NOT NULL DEFAULT 0, PRIMARY KEY (ngay_thanh_toan)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); }
		catch(Exception $e) {}
		$done = true;
	}

	function dt_portal_xd_paid_batches($gvKey)
	{
		global $d;
		$gvKey = trim((string)$gvKey);
		if($gvKey === '') throw new InvalidArgumentException('Chưa có thông tin phân công giáo viên. Vui lòng liên hệ trung tâm.');
		dt_portal_xd_dot_mo_ensure();
		$rows = $d->rawQuery("select h.ngay_thanh_toan, count(*) as so_hv, coalesce(sum(h.so_tien_thanh_toan), 0) as tong_tien
			from #_xd_hocvien h inner join #_xd_dot_mo m on m.ngay_thanh_toan = h.ngay_thanh_toan
			where h.gv_key = ? and h.ngay_thanh_toan is not null
			group by h.ngay_thanh_toan order by h.ngay_thanh_toan desc", array($gvKey));
		if(!is_array($rows) || $d->getLastErrorCode() !== '00000')
			throw new RuntimeException('Không thể tải đợt thanh toán XD (SQLSTATE '.$d->getLastErrorCode().').');
		return $rows;
	}

	function dt_portal_xd_paid_students($gvKey, $date)
	{
		global $d;
		$gvKey = trim((string)$gvKey);
		if($gvKey === '') throw new InvalidArgumentException('Chưa có thông tin phân công giáo viên. Vui lòng liên hệ trung tâm.');
		if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', (string)$date) || dt_portal_sathach_date_key($date) !== $date)
			throw new InvalidArgumentException('Đợt thanh toán không hợp lệ. Vui lòng chọn lại.');
		dt_portal_xd_dot_mo_ensure();
		$rows = $d->rawQuery("select h.id, h.ho_ten, h.cccd, h.ngaysinh, h.khoa, h.nhom, h.dinh_muc, h.so_tien_thanh_toan, h.ngay_thanh_toan
			from #_xd_hocvien h inner join #_xd_dot_mo m on m.ngay_thanh_toan = h.ngay_thanh_toan
			where h.gv_key = ? and h.ngay_thanh_toan = ?
			order by h.khoa asc, substring_index(h.ho_ten, ' ', -1) asc, h.ho_ten asc, h.id asc", array($gvKey, $date));
		if(!is_array($rows) || $d->getLastErrorCode() !== '00000')
			throw new RuntimeException('Không thể tải học viên đã thanh toán XD (SQLSTATE '.$d->getLastErrorCode().').');
		return $rows;
	}

	function dt_portal_sathach_latest_map($students)
	{
		global $d;
		$variants = array();
		foreach($students as $student)
			foreach(dt_cccd_variants($student['hv']['cccd'] ?? '') as $variant) $variants[] = $variant;
		$variants = array_values(array_unique($variants));
		if(!$variants) return array();
		$marks = implode(',', array_fill(0, count($variants), '?'));
		try { $rows = $d->rawQuery("select id,cccd,hang,ngay_sh,so_gplx,lt,mp,hinh,duong,ket_qua,ket_luan from #_dt_sat_hach where cccd in ($marks) order by id desc", $variants); }
		catch(Exception $error) { return array(); }
		if(!is_array($rows) || $d->getLastErrorCode() !== '00000') return array();
		$latest = array();
		foreach($rows as $row)
		{
			$key = dt_portal_sathach_cccd_key($row['cccd'] ?? '');
			if($key === '') continue;
			$rowDate = dt_portal_sathach_date_key($row['ngay_sh'] ?? '');
			$row['_date_key'] = $rowDate;
			if(!isset($latest[$key]) || $rowDate > $latest[$key]['_date_key'] || ($rowDate === $latest[$key]['_date_key'] && (int)$row['id'] > (int)$latest[$key]['id']))
				$latest[$key] = $row;
		}
		return $latest;
	}

	/* Trạng thái từng môn lý thuyết (gồm mô phỏng) của học viên: dat|chua_dat|chua_kiem_tra|chua_du_lieu. */
	function dt_portal_lythuyet_mon_status($hv)
	{
		global $d;
		$idKhoa = (int)$hv['id_khoa']; $cccd = $hv['cccd'];
		$rows = $d->rawQuery("select * from #_dt_lythuyet where id_khoa = ? and cccd = ?", array($idKhoa, $cccd));
		$by = array();
		foreach($rows as $rw) $by[$rw['mon']] = $rw;
		$mophong = $d->rawQueryOne("select tien_do from #_dt_mophong where id_khoa = ? and cccd = ? limit 0,1", array($idKhoa, $cccd));
		if($mophong) $by['mophong'] = array('tien_do' => $mophong['tien_do'], 'diem_kt' => 0);
		$out = array();
		foreach(dt_mon_lythuyet() as $mk => $lbl)
		{
			if(!isset($by[$mk])) { $out[$mk] = array('label' => $lbl, 'trang_thai' => 'chua_du_lieu'); continue; }
			$rw = $by[$mk];
			$tt = dt_lythuyet_trang_thai($rw['tien_do'], $rw['diem_kt'], $mk, $rw['xet_diem_kt'] ?? 0);
			if($tt !== 'chua_dat') { $out[$mk] = array('label' => $lbl, 'trang_thai' => $tt); continue; }
			if($mk !== 'mophong' && (float)$rw['diem_kt'] <= 0) $out[$mk] = array('label' => $lbl, 'trang_thai' => 'chua_kiem_tra');
			else $out[$mk] = array('label' => $lbl, 'trang_thai' => 'chua_dat');
		}
		return $out;
	}

	/* Nội dung ô "Lý thuyết": "Đạt" hoặc liệt kê môn còn thiếu để GV biết cần dạy gì thêm. */
	function dt_portal_lythuyet_cell($hv, $lyThuyetDat)
	{
		if($lyThuyetDat) return array();
		$parts = array();
		foreach(dt_portal_lythuyet_mon_status($hv) as $m)
		{
			if($m['trang_thai'] === 'dat') continue;
			if($m['trang_thai'] === 'chua_kiem_tra') $tag = 'chưa kiểm tra';
			elseif($m['trang_thai'] === 'chua_dat_kt') $tag = 'chưa đạt kiểm tra';
			elseif($m['trang_thai'] === 'chua_du_lieu') $tag = 'chưa có dữ liệu';
			else $tag = 'chưa đạt';
			$parts[] = $m['label'].': '.$tag;
		}
		return $parts;
	}

	/* Nội dung còn thiếu của Thực hành trong hình theo hạng (để GV biết cần nhập đủ bao nhiêu). */
	function dt_portal_hinh_missing($hang, $gio, $km)
	{
		$ng = dt_nguong_hinh();
		$h = dt_norm_hang($hang);
		if(!isset($ng[$h])) return array();
		$miss = array();
		if((float)$gio < $ng[$h]['gio']) $miss[] = 'Cần ≥ '.$ng[$h]['gio'].' giờ';
		if((float)$km < $ng[$h]['km']) $miss[] = 'Cần ≥ '.$ng[$h]['km'].' km';
		return $miss;
	}

	/* Lý do vượt trần theo hạng, dùng để chặn lưu thực hành hình. */
	function dt_hinh_cap_warn($hang, $gio, $km)
	{
		$ng = dt_nguong_hinh();
		$h = dt_norm_hang($hang);
		if(!isset($ng[$h])) return array();
		if((float)$gio == 0 && (float)$km == 0) return array();
		$r = $ng[$h];
		$w = array();
		foreach(array(array('Giờ', (float)$gio, $r['gio'], $r['gio_max'], 'h'), array('Km', (float)$km, $r['km'], $r['km_max'], 'km')) as $c)
		{
			list($label, $v, $min, $max, $unit) = $c;
			if($v != floor($v)) $w[] = $label.' phải là số nguyên (không nhập số lẻ)';
			elseif($v > $max) $w[] = $label.' ('.(int)$v.') vượt trần '.$max.$unit;
			elseif($v < $min) $w[] = $label.' ('.(int)$v.') thấp hơn mức tối thiểu '.$min.$unit;
		}
		return $w;
	}

	/* Bảo đảm bảng nhật ký cập nhật của giáo viên tồn tại (cổng chạy độc lập với admin). */
	function dt_portal_ensure_gv_log()
	{
		global $d;
		static $done = false;
		if($done) return;
		try { $d->rawQuery("CREATE TABLE IF NOT EXISTS table_dt_gv_log (id INT AUTO_INCREMENT PRIMARY KEY, gv_key VARCHAR(255) DEFAULT '', gv_cccd VARCHAR(20) DEFAULT '', hv_cccd VARCHAR(20) DEFAULT '', hv_hoten VARCHAR(255) DEFAULT '', noi_dung VARCHAR(500) DEFAULT '', ngaytao INT DEFAULT 0, KEY idx_dt_gvlog_key (gv_key), KEY idx_dt_gvlog_ngay (ngaytao)) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4"); }
		catch(Exception $e) {}
		$done = true;
	}

	/* Ghi một dòng nhật ký cập nhật của giáo viên. */
	function dt_portal_gv_log($gvKey, $gvCccd, $hvCccd, $hvHoten, $noiDung)
	{
		global $d;
		dt_portal_ensure_gv_log();
		try {
			$d->insert('dt_gv_log', array(
				'gv_key' => (string)$gvKey, 'gv_cccd' => (string)$gvCccd,
				'hv_cccd' => (string)$hvCccd, 'hv_hoten' => (string)$hvHoten,
				'noi_dung' => mb_substr((string)$noiDung, 0, 490), 'ngaytao' => time(),
			));
		} catch(Exception $e) {}
	}

	/* Lấy nhật ký cập nhật của giáo viên trong $days ngày gần đây. */
	function dt_portal_gv_history($gvKey, $days = 30, $limit = 50)
	{
		global $d;
		dt_portal_ensure_gv_log();
		$since = time() - $days * 86400;
		$rows = array();
		try { $rows = $d->rawQuery("select hv_hoten, hv_cccd, noi_dung, ngaytao from #_dt_gv_log where gv_key = ? and ngaytao >= ? order by ngaytao desc limit ".(int)$limit, array($gvKey, $since)); }
		catch(Exception $e) { $rows = array(); }
		return is_array($rows) ? $rows : array();
	}
}

/* Học viên của giáo viên ở cổng GV (kèm ngày khai giảng / mãn khóa của khóa). */
if(!function_exists('dt_portal_student_rows'))
{
	function dt_portal_student_rows($gvKey, $idKhoa = 0, $kw = '')
	{
		global $d;
		$where = "h.gv_key = ?"; $params = array($gvKey);
		if($idKhoa) { $where .= " and h.id_khoa = ?"; $params[] = (int)$idKhoa; }
		$kw = trim((string)$kw);
		if($kw !== '')
		{
			$hasPhone = $d->rawQueryOne("select column_name from information_schema.columns where table_schema = database() and table_name = 'table_dt_hocvien' and column_name = 'sdt' limit 0,1");
			$like = '%'.$kw.'%';
			$where .= " and (h.hoten like ? or h.cccd like ? or h.ma_hv like ?".($hasPhone ? " or h.sdt like ?" : "").")";
			$params = array_merge($params, array_fill(0, $hasPhone ? 4 : 3, $like));
		}
		$rows = $d->rawQuery("select h.*, k.ma_khoa, k.ten_khoa, k.ngay_khaigiang, k.ngay_manhoa from #_dt_hocvien h left join #_dt_khoa k on k.id = h.id_khoa where $where order by k.ma_khoa asc, substring_index(h.hoten, ' ', -1) asc, h.hoten asc", $params);
		return is_array($rows) ? $rows : array();
	}
}

require_once __DIR__.'/xe_suachua_lib.php';
