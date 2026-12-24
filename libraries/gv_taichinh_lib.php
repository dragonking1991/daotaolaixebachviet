<?php
/* Cổng GV – tra cứu tạm ứng / thanh toán đã được admin duyệt cho học viên của giáo viên. */

if(!function_exists('dt_portal_tc_group'))
{
	/* Giữ cùng quy tắc với dt_tc_group() bên admin (taichinh_calc.php). */
	function dt_portal_tc_group($student)
	{
		$hang = dt_norm_hang($student['hang'] ?? '');
		if(!in_array($hang, array('B1', 'B11', 'C1'), true)) return 'DAT';
		$system = trim((string)($student['he_daotao'] ?? ''));
		if($system === '') $system = (string)($student['he_khoa'] ?? '');
		$map = array('bt' => 'BT', 'botuc' => 'BT', 'ck' => 'CK', 'chinhkhoa' => 'CK');
		if($system === '') return 'CK';
		return $map[dt_norm_header($system)] ?? 'DAT';
	}

	function dt_portal_taichinh_rows($gvKey, $idKhoa = 0)
	{
		global $d;
		$gvKey = trim((string)$gvKey);
		if($gvKey === '') throw new InvalidArgumentException('Chưa có thông tin phân công giáo viên. Vui lòng liên hệ trung tâm.');
		$sql = "select f.id, f.loai, f.ngay, f.so_tien, f.duyet_luc, f.chi_luc, h.id_khoa, h.hoten, h.cccd, h.hang, h.he_daotao,
				k.ma_khoa, k.ten_khoa, k.he_daotao as he_khoa
			from #_dt_taichinh f
			inner join #_dt_hocvien h on h.id = f.id_hocvien
			inner join #_dt_khoa k on k.id = h.id_khoa
			where f.duyet_luc > 0 and (h.gv_key = ? or (h.gv_key = '' and exists (select 1 from #_xd_hocvien x where x.cccd = h.cccd and x.cccd <> '' and x.gv_key = ?)))";
		$params = array($gvKey, $gvKey);
		if((int)$idKhoa > 0) { $sql .= ' and h.id_khoa = ?'; $params[] = (int)$idKhoa; }
		$sql .= ' order by f.ngay desc, f.id desc limit 1000';
		$rows = $d->rawQuery($sql, $params);
		if(!is_array($rows) || $d->getLastErrorCode() !== '00000')
			throw new RuntimeException('Không thể tải tạm ứng / thanh toán (SQLSTATE '.$d->getLastErrorCode().').');
		foreach($rows as $i => $row)
		{
			$rows[$i]['nhom'] = dt_portal_tc_group($row);
			$rows[$i]['trang_thai'] = (int)$row['chi_luc'] > 0 ? 'da_chi' : 'cho_chi';
		}
		return $rows;
	}

	function dt_portal_taichinh_summary($rows)
	{
		$sum = array('so_gd' => 0, 'tam_ung' => 0, 'thanh_toan' => 0, 'da_chi' => 0, 'cho_chi' => 0);
		foreach($rows as $row)
		{
			$amount = (float)$row['so_tien'];
			$sum['so_gd']++;
			$sum[$row['loai'] === 'tam_ung' ? 'tam_ung' : 'thanh_toan'] += $amount;
			$sum[$row['trang_thai'] === 'da_chi' ? 'da_chi' : 'cho_chi'] += $amount;
		}
		return $sum;
	}
}
