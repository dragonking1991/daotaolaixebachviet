<?php
if(!defined('SOURCES')) die("Error");

require_once SOURCES.'xangdau/helpers.php';
require_once SOURCES.'xangdau/schema.php';
require_once SOURCES.'xangdau/hocvien_financial_import.php';
require_once LIBRARIES.'course_options.php';
require_once __DIR__.'/taichinh_calc.php';
require_once __DIR__.'/taichinh_export.php';
require_once __DIR__.'/gia_xd_ngay.php';

function dt_finance_source_data($course, $page = null)
{
	global $d;
	$where = $course === '' ? '1' : 'khoa=?';
	$params = $course === '' ? array() : array($course);
	$count = $d->rawQueryOne("select count(*) as total from #_xd_hocvien where $where", $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được tổng số hồ sơ tiền nguồn.');
	$fields = implode(',', array_keys(xd_student_financial_fields()));
	$limit = $page === null ? '' : ' limit '.((max(1,(int)$page)-1)*30).',30';
	$rows = $d->rawQuery("select id,ho_ten,cccd,khoa,nhom,gv_hoten,$fields from #_xd_hocvien
		where $where order by substring_index(trim(ho_ten),' ',-1),ho_ten,id$limit", $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được tiền nguồn import XD; kiểm tra cập nhật các cột tài chính XD.');
	return array('rows'=>$rows, 'total'=>(int)$count['total']);
}

function dt_finance_amount($value)
{
	$value = trim((string)$value);
	if(!preg_match('/^\d{1,13}$/', $value)) throw new InvalidArgumentException('Số tiền phải là số nguyên đồng không âm, tối đa 13 chữ số.');
	return (int)$value;
}

function dt_finance_net($salary, $fuel, $advance)
{
	$net = $salary + $fuel - $advance;
	if($net < 0) throw new InvalidArgumentException('Tổng lương và nhiên liệu nhỏ hơn số đã tạm ứng.');
	return $net;
}

function dt_finance_import_amount($value)
{
	$value = preg_replace('/[\s\x{00A0}]+/u', '', (string)$value);
	if($value === '') return 0;
	if(preg_match('/^\d{1,3}([.,]\d{3})+$/', $value)) $value = str_replace(array('.',','), '', $value);
	else $value = str_replace(',', '.', $value);
	if(!is_numeric($value) || !is_finite((float)$value) || (float)$value < 0 || (float)$value > 9999999999999 || floor((float)$value) !== (float)$value)
		throw new InvalidArgumentException('Học phí phải là số nguyên đồng không âm.');
	return (int)$value;
}


function dt_finance_ensure_schema()
{
	global $d;
	static $done = false;
	if($done) return;
	$columns = array(
		'gia_xang' => 'DECIMAL(12,0) NOT NULL DEFAULT 0',
		'gia_dau' => 'DECIMAL(12,0) NOT NULL DEFAULT 0',
		'chi_tiet' => 'TEXT NULL',
		'duyet_boi' => "VARCHAR(255) NOT NULL DEFAULT ''",
		'duyet_luc' => 'INT NOT NULL DEFAULT 0',
		'chi_boi' => "VARCHAR(255) NOT NULL DEFAULT ''",
		'chi_luc' => 'INT NOT NULL DEFAULT 0',
	);
	foreach($columns as $column => $definition)
	{
		$exists = $d->rawQueryOne("select column_name from information_schema.columns where table_schema=database() and table_name='table_dt_taichinh' and column_name=? limit 0,1", array($column));
		if(!$exists) $d->rawQuery("alter table table_dt_taichinh add column `$column` $definition");
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể cập nhật cấu trúc sổ tài chính.');
	}
	// Bảng tiền nguồn đọc cột tài chính xd_hocvien; DB mới chưa mở trang Xăng dầu thì chưa có các cột này.
	xd_ensure_student_financial_columns();
	$done = true;
}

/* Tạm ứng: mọi học viên chưa thanh toán. Thanh toán tốt nghiệp: phải đạt DAT (hoặc Đạt thủ công) và hạng có công thức. */
function dt_finance_eligible($student, $kind = 'thanh_toan')
{
	if((int)($student['id_khoa'] ?? 0) <= 0) return false;
	if($kind === 'tam_ung') return true;
	if(!isset(dt_tc_hang_list()[dt_norm_hang($student['hang'] ?? '')])) return false;
	list($passed) = dt_tc_dat_status($student);
	return (bool)$passed;
}

function dt_finance_ledger($studentId, $lock = false)
{
	global $d;
	$entries = $d->rawQuery('select loai,so_tien,gia_xang,gia_dau,ngay from #_dt_taichinh where id_hocvien=? order by ngay asc, id asc'.($lock ? ' for update' : ''), array((int)$studentId));
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể đọc lịch sử tạm ứng / thanh toán.');
	$sum = array('tam_ung' => 0, 'da_tt' => 0, 'gia_xang_tu' => 0, 'gia_dau_tu' => 0);
	foreach((array)$entries as $entry)
	{
		if($entry['loai'] === 'tam_ung')
		{
			$sum['tam_ung'] += (int)$entry['so_tien'];
			if((float)$entry['gia_xang'] > 0) $sum['gia_xang_tu'] = (float)$entry['gia_xang'];
			if((float)$entry['gia_dau'] > 0) $sum['gia_dau_tu'] = (float)$entry['gia_dau'];
		}
		if($entry['loai'] === 'thanh_toan') $sum['da_tt']++;
	}
	return $sum;
}

function dt_finance_optional_amount($value)
{
	$value = trim((string)$value);
	return $value === '' ? 0 : dt_finance_amount($value);
}

/* Đọc các trường nhập khi thanh toán tốt nghiệp (dùng chung cho xem trước và lưu). */
function dt_finance_payment_input($source)
{
	$input = array();
	foreach(array('gia_xang', 'gia_dau', 'luong_hinh', 'khau_hao', 'san_tho', 'chi_phi_khac', 'chieu_sinh') as $key)
		$input[$key] = dt_finance_optional_amount($source[$key] ?? '');
	$input['luong_bt'] = trim((string)($source['luong_bt'] ?? '')) === '' ? '' : dt_finance_amount($source['luong_bt']);
	$input['xe_gv'] = array();
	foreach((array)($source['xe_gv'] ?? array()) as $teacher => $seats) $input['xe_gv'][trim((string)$teacher)] = (int)$seats === 4 ? 4 : 7;
	$input['nhien_lieu'] = dt_tc_fuel_choice($source['nhien_lieu'] ?? '');
	$input['so_tien_tt_chung'] = dt_finance_optional_amount($source['so_tien_tt_chung'] ?? '');
	if(trim((string)($source['so_tien_tt_chung'] ?? '')) !== '' && $input['so_tien_tt_chung'] <= 0)
		throw new InvalidArgumentException('Mức thanh toán chung cho mỗi học viên phải lớn hơn 0 đồng.');
	return $input;
}

/* B lên C và CE khoán cho GV: không tính xăng dầu, không cần giá X/D; số nhập là thực chi cuối cùng. */
function dt_finance_is_khoan($student)
{
	return in_array(dt_norm_hang($student['hang'] ?? ''), array('C', 'CE'), true);
}

function dt_finance_khoan_label($student)
{
	return dt_norm_hang($student['hang'] ?? '') === 'C' ? 'B lên C' : 'CE';
}

function dt_finance_khoan_calc($student, $ledger, $amount)
{
	if($amount <= 0) throw new InvalidArgumentException(($student['hoten'] ?? '').': '.dt_finance_khoan_label($student).' khoán cho GV — nhập mức thanh toán chung hoặc số tiền của dòng.');
	return array('hang' => dt_norm_hang($student['hang'] ?? ''), 'nhom' => dt_tc_group($student), 'khoan' => 1, 'xe' => 0, 'gia_xang_bq' => 0, 'gia_dau_bq' => 0,
		'lines' => array(array('loai' => 'san', 'noi_dung' => 'Khoán '.dt_finance_khoan_label($student).' cho giáo viên', 'luong' => (int)$amount, 'gia' => 0, 'nhien_lieu' => 0, 'ghi_chu' => 'Không tính xăng dầu')),
		'tong_luong' => (int)$amount, 'tong_nhien_lieu' => 0, 'tam_ung' => (int)$ledger['tam_ung'], 'tam_ung_tru' => 0,
		'nhien_lieu_con_lai' => 0, 'thuc_chi' => (int)$amount);
}

function dt_finance_calc_student($student, $ledger, $config, $input)
{
	$hang = dt_norm_hang($student['hang']);
	$group = dt_tc_group($student);
	$daily = dt_gia_xd_course_avg($student['id_khoa'] ?? 0);
	$input = dt_gia_xd_apply($input, $ledger, $daily);
	$input['xe'] = $input['xe_gv'][trim((string)($student['gv_hoten'] ?? ''))] ?? 0;
	if($group !== 'BT')
	{
		$need = dt_tc_fuel_liters($student, $config, $input['xe'], $input['nhien_lieu'] ?? '');
		if($need['xang'] > 0 && $input['gia_xang'] <= 0) throw new InvalidArgumentException('Chưa có giá xăng theo ngày trong khoảng KG→MK — nhập giá xăng theo ngày hoặc X2 cho hạng '.$student['hang'].'.');
		if($need['dau'] > 0 && $input['gia_dau'] <= 0) throw new InvalidArgumentException('Chưa có giá dầu theo ngày trong khoảng KG→MK — nhập giá dầu theo ngày hoặc D2 cho hạng '.$student['hang'].'.');
	}
	list(, $aggregate) = dt_tc_dat_status($student);
	$calc = dt_tc_calc($student, $aggregate, $config, $input, $ledger['tam_ung']);
	$calc['gia_xang_tt'] = (int)round($input['gia_xang']);
	$calc['gia_dau_tt'] = (int)round($input['gia_dau']);
	if($daily['xang'] > 0 || $daily['dau'] > 0) $calc['gia_ngay'] = $daily;
	return $calc;
}

function dt_finance_lookup($input)
{
	global $d;
	$filters = array();
	foreach(array('entry_kind', 'entry_status', 'created_from', 'created_to') as $key)
	{
		if(isset($input[$key]) && !is_string($input[$key])) throw new InvalidArgumentException('Bộ lọc tra cứu lệnh không hợp lệ.');
		$filters[$key] = trim($input[$key] ?? '');
	}
	if($filters['entry_kind'] !== '' && !in_array($filters['entry_kind'], array('tam_ung', 'thanh_toan'), true))
		throw new InvalidArgumentException('Chọn loại lệnh tạm ứng hoặc thanh toán.');
	if($filters['entry_status'] !== '' && !in_array($filters['entry_status'], array('approved', 'pending'), true))
		throw new InvalidArgumentException('Trạng thái duyệt không hợp lệ.');
	$dates = array();
	foreach(array('created_from', 'created_to') as $key)
	{
		if($filters[$key] === '') continue;
		$parts = explode('-', $filters[$key]);
		if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $filters[$key]) || !checkdate((int)($parts[1] ?? 0), (int)($parts[2] ?? 0), (int)($parts[0] ?? 0)))
			throw new InvalidArgumentException('Ngày kế toán tạo lệnh không hợp lệ.');
		$date = DateTime::createFromFormat('!Y-m-d', $filters[$key]);
		if(!$date || $date->format('Y-m-d') !== $filters[$key])
			throw new InvalidArgumentException('Ngày kế toán tạo lệnh không hợp lệ.');
		$dates[$key] = $date;
	}
	if(isset($dates['created_from'], $dates['created_to']) && $dates['created_from'] > $dates['created_to'])
		throw new InvalidArgumentException('Từ ngày tạo lệnh phải nhỏ hơn hoặc bằng đến ngày.');
	$where = "f.loai in ('tam_ung','thanh_toan')";
	$params = array();
	$course = max(0, (int)($input['id_khoa'] ?? 0));
	if($course) { $where .= ' and h.id_khoa=?'; $params[] = $course; }
	if($filters['entry_kind'] !== '') { $where .= ' and f.loai=?'; $params[] = $filters['entry_kind']; }
	if($filters['entry_status'] !== '') $where .= $filters['entry_status'] === 'approved' ? ' and f.duyet_luc>0' : ' and f.duyet_luc=0';
	if(isset($dates['created_from'])) { $where .= ' and f.ngaytao>=?'; $params[] = $dates['created_from']->getTimestamp(); }
	if(isset($dates['created_to'])) { $where .= ' and f.ngaytao<?'; $params[] = $dates['created_to']->modify('+1 day')->getTimestamp(); }
	$totals = $d->rawQueryOne("select count(*) as total,coalesce(sum(f.so_tien),0) as amount
		from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where $where", $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được tổng số lệnh tạm ứng / thanh toán.');
	$pages = max(1, (int)ceil((int)$totals['total'] / 30));
	$page = min($pages, max(1, (int)($input['entry_page'] ?? 1)));
	$offset = ($page - 1) * 30;
	$rows = $d->rawQuery("select f.*,h.hoten,h.cccd,h.id_khoa,k.ma_khoa,k.ten_khoa,
		coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten
		from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien left join #_dt_khoa k on k.id=h.id_khoa
		where $where order by f.ngaytao desc,f.id desc limit $offset,30", $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được danh sách lệnh tạm ứng / thanh toán.');
	return array('rows'=>$rows, 'total'=>(int)$totals['total'], 'amount'=>(float)$totals['amount'], 'page'=>$page, 'pages'=>$pages);
}

/* Học viên còn lệnh tạm ứng/thanh toán đã duyệt trong phạm vi xóa ('hocvien' | 'khoa' theo id, 'all' toàn bộ). */
function dt_finance_approved_holders($scope, $ids = array())
{
	global $d;
	dt_finance_ensure_schema();
	$ids = array_values(array_unique(array_filter(array_map('intval', (array)$ids))));
	$where = 'f.duyet_luc>0'; $params = array();
	if($scope !== 'all')
	{
		if(!$ids) return array();
		$where .= ' and h.'.($scope === 'khoa' ? 'id_khoa' : 'id').' in ('.implode(',', array_fill(0, count($ids), '?')).')';
		$params = $ids;
	}
	$rows = $d->rawQuery("select h.hoten, count(*) as n from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where $where group by h.id, h.hoten order by h.hoten", $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không kiểm tra được giao dịch tài chính đã duyệt.');
	return (array)$rows;
}

/* Giống Xăng dầu: hồ sơ đã có tiền được duyệt thì không ai xóa được (kể cả xóa khóa / xóa toàn bộ). */
function dt_finance_block_delete($scope, $ids, $back)
{
	global $func;
	try { $rows = dt_finance_approved_holders($scope, $ids); }
	catch(RuntimeException $e) { $func->transfer($e->getMessage().' Chưa xóa dữ liệu.', $back, false); return; }
	if(!$rows) return;
	$names = array_slice(array_column($rows, 'hoten'), 0, 5);
	$more = count($rows) > 5 ? ' và '.(count($rows) - 5).' học viên khác' : '';
	$func->transfer('Không thể xóa: '.implode(', ', $names).$more.' đã có tạm ứng/thanh toán được admin duyệt. Hồ sơ đã duyệt tiền được giữ lại để bảo toàn lịch sử chi, giống Xăng dầu.', $back, false);
}

/* Tổng tiền đã duyệt theo khóa (tạm ứng / thanh toán) để kế toán chi theo khóa. */
function dt_finance_approved_courses($course = 0)
{
	global $d;
	$where = 'f.duyet_luc>0'; $params = array();
	if($course) { $where .= ' and h.id_khoa=?'; $params[] = (int)$course; }
	$rows = (array)$d->rawQuery("select h.id_khoa,max(k.ma_khoa) as ma_khoa,max(k.ten_khoa) as ten_khoa,
		sum(case when f.loai='tam_ung' then f.so_tien else 0 end) as tu_sum,sum(f.loai='tam_ung') as tu_n,
		sum(case when f.loai='thanh_toan' then f.so_tien else 0 end) as tt_sum,sum(f.loai='thanh_toan') as tt_n,
		sum(case when f.loai='tam_ung' and f.chi_luc=0 then f.so_tien else 0 end) as tu_cho,sum(f.loai='tam_ung' and f.chi_luc=0) as tu_cho_n,
		sum(case when f.loai='thanh_toan' and f.chi_luc=0 then f.so_tien else 0 end) as tt_cho,sum(f.loai='thanh_toan' and f.chi_luc=0) as tt_cho_n,
		max(case when f.loai='tam_ung' then f.chi_luc else 0 end) as tu_chi_luc,max(case when f.loai='thanh_toan' then f.chi_luc else 0 end) as tt_chi_luc,
		max(f.duyet_luc) as duyet_cuoi
		from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien left join #_dt_khoa k on k.id=h.id_khoa
		where $where and f.loai in ('tam_ung','thanh_toan') group by h.id_khoa order by (sum(f.loai='tam_ung' and f.chi_luc=0)+sum(f.loai='thanh_toan' and f.chi_luc=0)>0) desc,duyet_cuoi desc limit 200", $params);
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được tổng tiền đã duyệt theo khóa.');
	foreach($rows as $i => $row)
	{
		foreach(array('id_khoa','tu_n','tt_n','tu_cho_n','tt_cho_n','tu_chi_luc','tt_chi_luc','duyet_cuoi') as $k) $rows[$i][$k] = (int)$row[$k];
		foreach(array('tu_sum','tt_sum','tu_cho','tt_cho') as $k) $rows[$i][$k] = (float)$row[$k];
	}
	return $rows;
}

/* Tổng của 1 khóa tách theo giáo viên: chờ duyệt (xem trước khi duyệt) và đã duyệt / còn phải chuyển (trước khi chuyển khoản). */
function dt_finance_approved_by_teacher($course)
{
	global $d;
	$course = (int)$course;
	if($course <= 0) return array();
	$rows = (array)$d->rawQuery("select t.gv_hoten,count(distinct t.id_hocvien) as so_hv,
		sum(case when t.duyet_luc=0 then t.so_tien else 0 end) as cho_duyet,
		sum(case when t.duyet_luc>0 and t.loai='tam_ung' then t.so_tien else 0 end) as tu_sum,
		sum(case when t.duyet_luc>0 and t.loai='thanh_toan' then t.so_tien else 0 end) as tt_sum,
		sum(case when t.duyet_luc>0 and t.chi_luc=0 then t.so_tien else 0 end) as cho_chi
		from (select f.id_hocvien,f.loai,f.so_tien,f.duyet_luc,f.chi_luc,coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten
			from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien
			where h.id_khoa=? and f.loai in ('tam_ung','thanh_toan')) t
		group by t.gv_hoten", array($course));
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được tổng theo giáo viên.');
	foreach($rows as $i => $row)
	{
		$rows[$i]['gv_hoten'] = (string)$row['gv_hoten'];
		$rows[$i]['so_hv'] = (int)$row['so_hv'];
		foreach(array('cho_duyet','tu_sum','tt_sum','cho_chi') as $k) $rows[$i][$k] = (float)$row[$k];
		$rows[$i]['tong'] = $rows[$i]['tu_sum'] + $rows[$i]['tt_sum'];
	}
	usort($rows, function($a, $b) {
		if(($a['gv_hoten'] === '') !== ($b['gv_hoten'] === '')) return $a['gv_hoten'] === '' ? 1 : -1;
		return dt_vn_name_cmp($a['gv_hoten'], $b['gv_hoten']);
	});
	return $rows;
}

/* Kế toán bấm vào tổng đã duyệt của khóa = đã chi (thanh toán) đúng các lệnh đó. Chỉ khóa đúng tổng đang hiển thị. */
function dt_finance_mark_paid()
{
	global $d, $func;
	dt_finance_ensure_schema();
	$course = (int)($_POST['id_khoa'] ?? 0);
	$kind = ($_POST['loai'] ?? '') === 'thanh_toan' ? 'thanh_toan' : 'tam_ung';
	$label = $kind === 'tam_ung' ? 'tạm ứng' : 'thanh toán';
	$group = in_array($_POST['nhom'] ?? '', array('BT', 'CK', 'DAT'), true) ? $_POST['nhom'] : '';
	$back = 'index.php?com=daotao&act=taichinh'.((int)($_POST['tu_khoa'] ?? 0) ? '&id_khoa='.$course : '').($group !== '' ? '&nhom='.$group : '').'#tc-approved';
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	$expectN = (int)($_POST['so_lenh'] ?? -1); $expectSum = (string)($_POST['tong_tien'] ?? '');
	if(!$course || $expectN <= 0 || !preg_match('/^\d+$/', $expectSum)) $func->transfer('Chọn khóa có '.$label.' đã duyệt cần chi.', $back, false);
	$d->startTransaction();
	try
	{
		$rows = (array)$d->rawQuery("select f.id,f.so_tien from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien
			where h.id_khoa=? and f.loai=? and f.duyet_luc>0 and f.chi_luc=0 order by f.id for update", array($course, $kind));
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được lệnh đã duyệt.');
		$sum = 0; $ids = array();
		foreach($rows as $row) { $sum += (int)round((float)$row['so_tien']); $ids[] = (int)$row['id']; }
		if(count($ids) !== $expectN || (string)$sum !== $expectSum)
			throw new RuntimeException('Tổng '.$label.' đã duyệt của khóa vừa thay đổi (có lệnh mới được duyệt hoặc đã được chi). Tải lại trang và kiểm tra trước khi chi.');
		$in = implode(',', array_fill(0, count($ids), '?'));
		$d->rawQuery("update #_dt_taichinh set chi_boi=?,chi_luc=? where id in ($in) and chi_luc=0", array_merge(array(dt_username(), time()), $ids));
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể ghi nhận đã chi.');
		if($d->commit() === false) throw new RuntimeException('Không thể hoàn tất thao tác.');
	}
	catch(Exception $error)
	{
		$d->rollback();
		$func->transfer($error->getMessage(), $back, false);
	}
	dt_audit('payment', 'taichinh', count($ids), 'da_chi '.$kind.' id_khoa='.$course.' tong='.$sum.' entry='.implode(',', $ids));
	$func->transfer('Đã ghi nhận chi '.$label.' '.number_format($sum, 0, ',', '.').' đ cho '.count($ids).' lệnh của khóa.', $back);
}

function dt_finance_list()
{
	global $d, $func, $tcPaidIds, $finance_students, $finance_courses, $finance_history, $finance_course, $finance_group,
		$finance_source, $finance_source_courses, $finance_source_course, $finance_source_paging, $finance_config, $finance_due, $finance_waiting, $finance_search, $finance_search_rows, $finance_teachers,
		$finance_lookup, $finance_lookup_error, $finance_approved, $finance_course_approved, $finance_course_teachers, $finance_daily, $finance_daily_tu;
	dt_finance_ensure_schema();
	$finance_lookup = null;
	$finance_lookup_error = '';
	if((string)dt_req('entry_lookup') === '1')
	{
		try { $finance_lookup = dt_finance_lookup($_REQUEST); }
		catch(InvalidArgumentException $error) { $finance_lookup_error = $error->getMessage(); }
	}
	$finance_teachers = array();
	$finance_search = trim((string)dt_req('q'));
	$finance_search_rows = $finance_search === '' ? array() : dt_finance_search($finance_search);
	$finance_course = (int)dt_req('id_khoa', 0);
	$finance_group = in_array(dt_req('nhom'), array('BT', 'CK', 'DAT'), true) ? dt_req('nhom') : '';
	$finance_courses = dt_khoa_options();
	$finance_students = array(); $finance_history = array();
	$finance_config = dt_tc_config();
	$finance_due = dt_tc_due_courses($finance_config);
	$finance_waiting = dt_finance_waiting_list();
	$finance_approved = dt_finance_approved_courses();
	$finance_course_approved = null;
	foreach($finance_approved as $approved) if($approved['id_khoa'] === $finance_course) $finance_course_approved = $approved;
	$finance_course_teachers = $finance_course ? dt_finance_approved_by_teacher($finance_course) : array();
	$finance_daily = dt_gia_xd_course_avg($finance_course);
	$finance_daily_tu = dt_gia_xd_avg($finance_daily['from'], date('Y-m-d'));
	$finance_source_course = trim((string)dt_req('source_khoa'));
	$finance_source_courses = $d->rawQuery("select x.khoa,count(distinct x.id) as total,max(k.ten_khoa) as ten_khoa,
		sum(x.hoc_phi>0 or x.hoc_phi_da_dong>0 or x.hoc_phi_con_thieu>0 or x.tam_ung_nguon>0 or x.thanh_toan_luong_nguon>0 or x.mien_giam>0) as co_so_lieu
		from #_xd_hocvien x left join #_dt_khoa k on k.ma_khoa=x.khoa or k.ten_khoa=x.khoa
		group by x.khoa order by x.khoa");
	if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không đọc được danh sách khóa tiền nguồn.');
	$finance_source = dt_finance_source_data($finance_source_course, max(1,(int)dt_req('p',1)));
	$sourceUrl = 'index.php?'.http_build_query(array('com'=>'daotao','act'=>'taichinh','id_khoa'=>$finance_course,
		'nhom'=>$finance_group,'source_khoa'=>$finance_source_course));
	$finance_source_paging = $func->pagination($finance_source['total'],30,max(1,(int)dt_req('p',1)),$sourceUrl);
	if(empty($_SESSION['dt_finance_csrf'])) $_SESSION['dt_finance_csrf'] = bin2hex(random_bytes(24));
	if(!$finance_course) return;
	$rows = $d->rawQuery("select h.*, coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten, k.he_daotao as he_khoa, coalesce(f.tam_ung,0) as tam_ung, coalesce(f.thanh_toan,0) as thanh_toan, coalesce(f.da_tt,0) as da_tt
		from #_dt_hocvien h inner join #_dt_khoa k on k.id=h.id_khoa left join
		(select id_hocvien, sum(case when loai='tam_ung' then so_tien else 0 end) as tam_ung,
		sum(case when loai='thanh_toan' then so_tien else 0 end) as thanh_toan,
		sum(case when loai='thanh_toan' then 1 else 0 end) as da_tt from #_dt_taichinh group by id_hocvien) f on f.id_hocvien=h.id
		where h.id_khoa=?", array($finance_course));
	$rows = (array)$rows;
	dt_vn_sort_by($rows, 'hoten');
	foreach((array)$rows as $row)
	{
		$row['nhom'] = dt_tc_group($row);
		if($finance_group !== '' && $row['nhom'] !== $finance_group) continue;
		list($row['dat_dat'], $row['dat_gio']) = dt_tc_dat_status($row);
		$row['co_cong_thuc'] = isset(dt_tc_hang_list()[dt_norm_hang($row['hang'])]) ? 1 : 0;
		$row['khoan'] = dt_finance_is_khoan($row) ? 1 : 0;
		$row['lit'] = dt_tc_fuel_liters($row, $finance_config);
		$row['lit4'] = dt_tc_fuel_liters($row, $finance_config, 4);
		$row['lit7'] = dt_tc_fuel_liters($row, $finance_config, 7);
		$row['lit_tt'] = array();
		foreach(array('', 'X', 'D') as $fuelChoice) foreach(array(4, 7) as $fuelSeats)
		{
			$fuelLit = dt_tc_fuel_liters($row, $finance_config, $fuelSeats, $fuelChoice);
			$row['lit_tt'][$fuelChoice === '' ? 'auto' : $fuelChoice][$fuelSeats] = array(round($fuelLit['xang'], 3), round($fuelLit['dau'], 3));
		}
		$row['bt_tam_ung'] = $row['nhom'] === 'BT' ? dt_tc_bt_advance($row, $finance_config) : 0;
		$row['du_kien'] = null;
		if($row['dat_dat'] && $row['co_cong_thuc'] && !(int)$row['da_tt'])
		{
			$ledger = dt_finance_ledger($row['id']);
			$base = dt_tc_calc($row, $row['dat_gio'], $finance_config, array('gia_xang' => 0, 'gia_dau' => 0, 'gia_xang_tu' => 0, 'gia_dau_tu' => 0), $ledger['tam_ung']);
			$row['du_kien'] = array('luong' => $base['tong_luong'], 'hinh' => dt_tc_hinh_salary($row, $finance_config), 'tru' => $base['tam_ung_tru'], 'x1' => $ledger['gia_xang_tu'], 'd1' => $ledger['gia_dau_tu']);
		}
		$finance_students[] = $row;
	}
	$tcPaidIds = array();
	foreach((array)$d->rawQuery('select distinct f.id_hocvien from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where h.id_khoa=? and f.loai=\'thanh_toan\'', array($finance_course)) as $paid) $tcPaidIds[(int)$paid['id_hocvien']] = true;
	$finance_history = $d->rawQuery("select f.*,h.hoten,h.cccd,coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where h.id_khoa=? order by f.id desc limit 500", array($finance_course));
	$finance_teachers = array();
	foreach($finance_students as $student) { $teacher = trim((string)$student['gv_hoten']); if($teacher !== '') $finance_teachers[$teacher] = true; }
	$finance_teachers = array_keys($finance_teachers);
	usort($finance_teachers, 'dt_vn_name_cmp');
}

/* Học viên đã tạm ứng, đã đạt DAT nhưng chưa thanh toán (mọi khóa) để theo dõi thanh toán. */
function dt_finance_waiting_list()
{
	global $d;
	$rows = (array)$d->rawQuery("select h.*, k.he_daotao as he_khoa, k.ma_khoa, k.ten_khoa, coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten,
		f.tam_ung, f.ngay_tu from #_dt_hocvien h inner join #_dt_khoa k on k.id=h.id_khoa
		inner join (select id_hocvien, sum(case when loai='tam_ung' then so_tien else 0 end) as tam_ung, max(case when loai='tam_ung' then ngay end) as ngay_tu,
			sum(loai='thanh_toan') as da_tt from #_dt_taichinh group by id_hocvien) f on f.id_hocvien=h.id
		where f.tam_ung>0 and f.da_tt=0 order by k.id desc");
	$out = array();
	foreach($rows as $row)
	{
		if(!isset(dt_tc_hang_list()[dt_norm_hang($row['hang'])])) continue;
		list($passed) = dt_tc_dat_status($row);
		if(!$passed) continue;
		$row['nhom'] = dt_tc_group($row);
		$out[] = $row;
	}
	usort($out, function($a, $b) { $c = strcmp($a['ten_khoa'], $b['ten_khoa']); return $c !== 0 ? $c : dt_vn_name_cmp($a['hoten'], $b['hoten']); });
	return $out;
}

/* Tìm tổng trên mọi khóa: học viên (tên / CCCD) hoặc giáo viên. */
function dt_finance_search($keyword)
{
	global $d;
	$like = '%'.str_replace(array('\\', '%', '_'), array('\\\\', '\\%', '\\_'), mb_substr($keyword, 0, 80)).'%';
	$rows = (array)$d->rawQuery("select h.id,h.id_khoa,h.hoten,h.cccd,h.hang,coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten,k.ma_khoa,k.ten_khoa,
		coalesce(sum(case when f.loai='tam_ung' then f.so_tien end),0) as tam_ung,
		coalesce(sum(case when f.loai='thanh_toan' then f.so_tien end),0) as thanh_toan,
		coalesce(sum(f.loai='thanh_toan'),0) as da_tt
		from #_dt_hocvien h inner join #_dt_khoa k on k.id=h.id_khoa left join #_dt_taichinh f on f.id_hocvien=h.id
		where h.hoten like ? or h.cccd like ? or h.gv_hoten like ? or exists (select 1 from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten like ?)
		group by h.id order by k.id desc limit 300", array($like, $like, $like, $like));
	dt_vn_sort_by($rows, 'hoten');
	return $rows;
}

/* Xóa các dòng tạm ứng / thanh toán đã chọn (nhập sai). Thanh toán xóa trước thì mới xóa được tạm ứng của học viên đó. */
function dt_finance_entries_delete()
{
	global $d, $func;
	dt_finance_ensure_schema();
	$course = (int)($_POST['id_khoa'] ?? 0);
	$group = in_array($_POST['nhom'] ?? '', array('BT', 'CK', 'DAT'), true) ? $_POST['nhom'] : '';
	$back = 'index.php?com=daotao&act=taichinh&id_khoa='.$course.($group !== '' ? '&nhom='.$group : '');
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	if(!dt_can('taichinh', 'change')) $func->transfer('Bạn không có quyền sửa/xóa giao dịch.', $back, false);
	$ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['entry_ids'] ?? array())))));
	if(!$ids) $func->transfer('Chưa chọn dòng nào để xóa.', $back, false);
	sort($ids);
	$d->startTransaction();
	try
	{
		$in = implode(',', array_fill(0, count($ids), '?'));
		$entries = (array)$d->rawQuery("select f.id,f.id_hocvien,f.loai,f.so_tien,f.duyet_boi,f.duyet_luc,h.hoten,h.id_khoa from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where f.id in ($in) for update", $ids);
		if(count($entries) !== count($ids)) throw new RuntimeException('Có dòng giao dịch không còn tồn tại.');
		$deletingPay = array();
		foreach($entries as $entry)
		{
			if((int)$entry['id_khoa'] !== $course) throw new RuntimeException('Có dòng không thuộc khóa này.');
			if((int)$entry['duyet_luc'] > 0) throw new RuntimeException($entry['hoten'].' có giao dịch đã được admin duyệt, không thể xóa.');
			if($entry['loai'] === 'thanh_toan') $deletingPay[(int)$entry['id_hocvien']] = true;
		}
		foreach($entries as $entry)
		{
			if($entry['loai'] !== 'tam_ung') continue;
			$student = (int)$entry['id_hocvien'];
			if(!isset($deletingPay[$student]) && dt_finance_ledger($student, true)['da_tt'] > 0)
				throw new RuntimeException($entry['hoten'].' đã thanh toán tốt nghiệp: hãy xóa dòng thanh toán trước (hoặc chọn cả hai).');
		}
		$d->rawQuery("delete from #_dt_taichinh where id in ($in)", $ids);
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể xóa giao dịch.');
		if($d->commit() === false) throw new RuntimeException('Không thể hoàn tất thao tác.');
	}
	catch(Exception $error)
	{
		$d->rollback();
		$func->transfer($error->getMessage().' Chưa xóa dòng nào.', $back, false);
	}
	$log = array();
	foreach($entries as $entry) $log[] = $entry['id'].':'.$entry['loai'].':'.(int)$entry['so_tien'];
	dt_audit('payment', 'taichinh', count($ids), 'xoa id_khoa='.$course.' '.implode(',', $log));
	$func->transfer('Đã xóa '.count($ids).' dòng giao dịch.', $back);
}

/* Xem trước phiếu thanh toán cho các học viên đã chọn (không ghi dữ liệu). */
function dt_finance_preview()
{
	global $finance_students, $finance_preview, $finance_form, $finance_config;
	$finance_form = $_POST;
	$finance_preview = array();
	$ids = array_map('intval', (array)($_POST['ids'] ?? array()));
	try { $input = dt_finance_payment_input($_POST); }
	catch(InvalidArgumentException $error) { $finance_preview[] = array('student' => null, 'error' => $error->getMessage()); return; }
	foreach($finance_students as $student)
	{
		if(!in_array((int)$student['id'], $ids, true)) continue;
		$item = array('student' => $student, 'calc' => null, 'error' => '');
		try
		{
			if((int)$student['da_tt'] > 0) throw new InvalidArgumentException('Đã thanh toán.');
			if(!$student['dat_dat']) throw new InvalidArgumentException('Chưa đạt DAT.');
			$ledger = dt_finance_ledger($student['id']);
			$manual = $input['so_tien_tt_chung'] > 0 ? $input['so_tien_tt_chung'] : dt_finance_optional_amount($_POST['so_tien_tt'][$student['id']] ?? '');
			if(dt_finance_is_khoan($student)) $item['calc'] = dt_finance_khoan_calc($student, $ledger, $manual);
			else
			{
				$item['calc'] = dt_finance_calc_student($student, $ledger, $finance_config, $input);
				if($manual > 0) { $item['calc']['tinh_theo_cong_thuc'] = $item['calc']['thuc_chi']; $item['calc']['thuc_chi'] = $manual; $item['calc']['nhap_tay'] = 1; }
			}
		}
		catch(Exception $error) { $item['error'] = $error->getMessage(); }
		$finance_preview[] = $item;
	}
}

function dt_finance_save()
{
	global $d, $func;
	dt_finance_ensure_schema();
	$course = (int)($_POST['id_khoa'] ?? 0);
	$group = in_array($_POST['nhom'] ?? '', array('BT', 'CK', 'DAT'), true) ? $_POST['nhom'] : '';
	$back = 'index.php?com=daotao&act=taichinh&id_khoa='.$course.($group !== '' ? '&nhom='.$group : '');
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	$ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['ids'] ?? array())))));
	sort($ids);
	$kind = (string)($_POST['loai'] ?? '');
	$date = (string)($_POST['ngay'] ?? '');
	$key = (string)($_POST['request_key'] ?? '');
	if(!$course || !$ids || !in_array($kind, array('tam_ung','thanh_toan'), true) || !preg_match('/^[a-f0-9]{32}$/', $key))
		$func->transfer('Chọn khóa, học viên và loại giao dịch.', $back, false);
	$parts = explode('-', $date);
	if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int)($parts[1] ?? 0), (int)($parts[2] ?? 0), (int)($parts[0] ?? 0)))
		$func->transfer('Ngày giao dịch không hợp lệ.', $back, false);
	$config = dt_tc_config();
	try
	{
		if($kind === 'tam_ung')
		{
			$commonAdvance = dt_finance_optional_amount($_POST['so_tien_tu_chung'] ?? '');
			if(trim((string)($_POST['so_tien_tu_chung'] ?? '')) !== '' && $commonAdvance <= 0)
				throw new InvalidArgumentException('Mức tạm ứng chung cho mỗi học viên phải lớn hơn 0 đồng.');
			$advanceFuel = array(dt_finance_optional_amount($_POST['gia_xang_tu'] ?? ''), dt_finance_optional_amount($_POST['gia_dau_tu'] ?? ''));
			$courseDates = $d->rawQueryOne('select ngay_khaigiang from #_dt_khoa where id=?', array($course));
			$dailyAdvance = dt_gia_xd_avg($courseDates['ngay_khaigiang'] ?? '', $date);
		}
		else $input = dt_finance_payment_input($_POST);
	}
	catch(InvalidArgumentException $error) { $func->transfer($error->getMessage(), $back, false); }
	$d->startTransaction();
	try
	{
		foreach($ids as $id)
		{
			$student = $d->rawQueryOne("select h.*,coalesce(nullif(trim(h.gv_hoten),''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten,k.he_daotao as he_khoa from #_dt_hocvien h inner join #_dt_khoa k on k.id=h.id_khoa where h.id=? and h.id_khoa=? for update", array($id, $course));
			if(!$student) throw new RuntimeException('Học viên không thuộc khóa đã chọn.');
			$common = $kind === 'tam_ung' ? $commonAdvance : $input['so_tien_tt_chung'];
			$manual = $common > 0
				? $common
				: dt_finance_optional_amount($_POST[$kind === 'tam_ung' ? 'so_tien_tu' : 'so_tien_tt'][$id] ?? '');
			if($kind === 'thanh_toan' && !dt_finance_eligible($student, 'thanh_toan'))
				throw new RuntimeException($student['hoten'].' chưa đạt DAT (hoặc hạng chưa có công thức), chưa thanh toán được.');
			$ledger = dt_finance_ledger($id, true);
			if($ledger['da_tt'] > 0) throw new RuntimeException($student['hoten'].' đã thanh toán, không thể ghi nhận thêm.');
			if($kind === 'tam_ung')
			{
				$studentFuel = $advanceFuel;
				if($studentFuel[0] <= 0) $studentFuel[0] = $dailyAdvance['xang'];
				if($studentFuel[1] <= 0) $studentFuel[1] = $dailyAdvance['dau'];
				$amount = $manual > 0 ? $manual : (dt_finance_is_khoan($student) ? 0 : dt_tc_advance_formula($student, $config, $studentFuel[0], $studentFuel[1]));
				if($amount <= 0) throw new RuntimeException($student['hoten'].(dt_finance_is_khoan($student)
					? ': '.dt_finance_khoan_label($student).' khoán cho GV — nhập mức tạm ứng chung hoặc số tiền của dòng.'
					: ': chưa tính được tạm ứng — nhập giá xăng dầu theo ngày (hoặc X1 / D1; BT: cấu hình mức theo hạng) hoặc nhập tay số tiền.'));
				$values = array($id,$kind,$date,0,0,$amount,$studentFuel[0],$studentFuel[1],null,$key,dt_username(),time());
			}
			else
			{
				if(dt_finance_is_khoan($student)) $calc = dt_finance_khoan_calc($student, $ledger, $manual);
				else
				{
					try { $calc = dt_finance_calc_student($student, $ledger, $config, $input); }
					catch(InvalidArgumentException $error) { if($manual <= 0) throw $error; $calc = array('tong_luong' => 0, 'tong_nhien_lieu' => 0, 'thuc_chi' => $manual); }
					if($manual > 0) { $calc['tinh_theo_cong_thuc'] = $calc['thuc_chi']; $calc['thuc_chi'] = $manual; $calc['nhap_tay'] = 1; }
				}
				$values = array($id,$kind,$date,$calc['tong_luong'],$calc['tong_nhien_lieu'],$calc['thuc_chi'],$calc['gia_xang_tt'] ?? $input['gia_xang'],$calc['gia_dau_tt'] ?? $input['gia_dau'],
					json_encode($calc, JSON_UNESCAPED_UNICODE),$key,dt_username(),time());
			}
			$d->rawQuery('insert into #_dt_taichinh (id_hocvien,loai,ngay,tien_luong,tien_nhien_lieu,so_tien,gia_xang,gia_dau,chi_tiet,request_key,nguoi_nhap,ngaytao) values (?,?,?,?,?,?,?,?,?,?,?,?)', $values);
			if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể lưu hoặc giao dịch đã gửi trước đó.');
		}
		if($d->commit() === false) throw new RuntimeException('Không thể hoàn tất giao dịch.');
	}
	catch(Exception $error)
	{
		$d->rollback();
		$func->transfer($error->getMessage().' Chưa lưu giao dịch nào trong lần này.', $back, false);
	}
	dt_audit('payment', 'taichinh', count($ids), $kind.' id_khoa='.$course.' ids='.implode(',', $ids));
	$func->transfer('Đã lưu '.count($ids).' giao dịch '.($kind === 'tam_ung' ? 'tạm ứng' : 'thanh toán').'.', $back);
}

/* Sửa / xóa một dòng tạm ứng (chỉ khi học viên chưa thanh toán tốt nghiệp). */
function dt_finance_entry_change($delete)
{
	global $d, $func;
	dt_finance_ensure_schema();
	$course = (int)($_POST['id_khoa'] ?? 0);
	$group = in_array($_POST['nhom'] ?? '', array('BT', 'CK', 'DAT'), true) ? $_POST['nhom'] : '';
	$back = 'index.php?com=daotao&act=taichinh&id_khoa='.$course.($group !== '' ? '&nhom='.$group : '');
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	if(!dt_can('taichinh', 'change')) $func->transfer('Bạn không có quyền sửa/xóa giao dịch.', $back, false);
	$id = (int)($_POST['entry_id'] ?? 0);
	$d->startTransaction();
	try
	{
		$entry = $d->rawQueryOne('select f.*,h.hoten,h.id_khoa from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where f.id=? for update', array($id));
		if(!$entry || (int)$entry['id_khoa'] !== $course) throw new RuntimeException('Không tìm thấy giao dịch trong khóa này.');
		if((int)$entry['duyet_luc'] > 0) throw new RuntimeException($entry['hoten'].' có giao dịch đã được admin duyệt, không thể sửa/xóa.');
		if($entry['loai'] !== 'tam_ung') throw new RuntimeException('Chỉ sửa / xóa được giao dịch tạm ứng.');
		if(dt_finance_ledger($entry['id_hocvien'], true)['da_tt'] > 0) throw new RuntimeException($entry['hoten'].' đã thanh toán tốt nghiệp, không thể sửa / xóa tạm ứng.');
		if($delete) $d->rawQuery('delete from #_dt_taichinh where id=?', array($id));
		else
		{
			$amount = dt_finance_amount($_POST['so_tien'] ?? '');
			$date = (string)($_POST['ngay'] ?? $entry['ngay']);
			$parts = explode('-', $date);
			if($amount <= 0) throw new RuntimeException('Số tiền tạm ứng phải lớn hơn 0.');
			if(!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !checkdate((int)$parts[1], (int)$parts[2], (int)$parts[0])) throw new RuntimeException('Ngày giao dịch không hợp lệ.');
			$d->rawQuery('update #_dt_taichinh set so_tien=?,ngay=? where id=?', array($amount, $date, $id));
		}
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể cập nhật giao dịch.');
		if($d->commit() === false) throw new RuntimeException('Không thể hoàn tất thao tác.');
	}
	catch(Exception $error)
	{
		$d->rollback();
		$func->transfer($error->getMessage(), $back, false);
	}
	dt_audit('payment', 'taichinh', 1, ($delete ? 'xoa' : 'sua').'_tam_ung entry='.$id.' old='.(int)$entry['so_tien']);
	$func->transfer($delete ? 'Đã xóa tạm ứng.' : 'Đã cập nhật tạm ứng.', $back);
}

function dt_finance_entry_approve()
{
	global $d, $func;
	dt_finance_ensure_schema();
	$course = (int)($_POST['id_khoa'] ?? 0);
	$group = in_array($_POST['nhom'] ?? '', array('BT', 'CK', 'DAT'), true) ? $_POST['nhom'] : '';
	$back = 'index.php?com=daotao&act=taichinh&id_khoa='.$course.($group !== '' ? '&nhom='.$group : '');
	if(!dt_is_admin()) $func->transfer('Chỉ admin mới được duyệt giao dịch.', $back, false);
	if(empty($_SESSION['dt_finance_csrf']) || !hash_equals($_SESSION['dt_finance_csrf'], (string)($_POST['csrf'] ?? '')))
		$func->transfer('Phiên thao tác không hợp lệ.', $back, false);
	$ids = array_values(array_unique(array_filter(array_map('intval', (array)($_POST['entry_ids'] ?? array($_POST['entry_id'] ?? 0))), function($id) { return $id > 0; })));
	if(!$course || !$ids) $func->transfer('Chọn khóa và giao dịch cần duyệt.', $back, false);
	sort($ids);
	$d->startTransaction();
	try
	{
		$in = implode(',', array_fill(0, count($ids), '?'));
		$entries = $d->rawQuery("select f.*,h.hoten,h.id_khoa from #_dt_taichinh f inner join #_dt_hocvien h on h.id=f.id_hocvien where f.id in ($in) order by f.id for update", $ids);
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể đọc giao dịch cần duyệt.');
		if(count($entries) !== count($ids)) throw new RuntimeException('Có giao dịch không còn tồn tại.');
		foreach($entries as $entry)
		{
			if((int)$entry['id_khoa'] !== $course) throw new RuntimeException('Không tìm thấy giao dịch trong khóa này.');
			if((int)$entry['duyet_luc'] > 0) throw new RuntimeException('Giao dịch này đã được duyệt trước đó.');
		}
		$d->rawQuery("update #_dt_taichinh set duyet_boi=?,duyet_luc=? where id in ($in) and duyet_luc=0", array_merge(array(dt_username(), time()), $ids));
		if($d->getLastErrorCode() !== '00000') throw new RuntimeException('Không thể duyệt giao dịch.');
		if($d->commit() === false) throw new RuntimeException('Không thể hoàn tất thao tác duyệt.');
	}
	catch(Exception $error)
	{
		$d->rollback();
		$func->transfer($error->getMessage().' Chưa duyệt giao dịch nào.', $back, false);
	}
	dt_audit('payment', 'taichinh', count($ids), 'duyet entry='.implode(',', $ids).' id_khoa='.$course.' nguoi_duyet='.dt_username());
	$money = function($value) { return number_format((float)$value, 0, ',', '.'); };
	$total = dt_finance_approved_courses($course);
	$note = $total ? ' Tổng đã duyệt của khóa: tạm ứng '.$money($total[0]['tu_sum']).' đ, thanh toán '.$money($total[0]['tt_sum']).' đ.' : '';
	$func->transfer((count($ids) === 1 ? 'Đã duyệt giao dịch của '.$entries[0]['hoten'].'. Giao dịch này không thể sửa hoặc xóa.' : 'Đã duyệt '.count($ids).' giao dịch. Các giao dịch này không thể sửa hoặc xóa.').$note, $back.'#tc-approved-note');
}

/* Phiếu thanh toán tốt nghiệp chi tiết theo GV (các học viên đã thanh toán trong khóa). */
function dt_finance_export_payments($course)
{
	global $d;
	$rows = $d->rawQuery("select f.*,h.hoten,h.cccd,h.hang,coalesce(nullif(h.gv_hoten,''),(select x.gv_hoten from #_xd_hocvien x where x.cccd=h.cccd and x.gv_hoten<>'' limit 1),'') as gv_hoten,k.ma_khoa,k.ten_khoa from #_dt_taichinh f
		inner join #_dt_hocvien h on h.id=f.id_hocvien inner join #_dt_khoa k on k.id=h.id_khoa
		where f.loai='thanh_toan' and h.id_khoa=? order by h.gv_hoten asc, h.hoten asc", array($course));
	$out = array();
	foreach((array)$rows as $row)
	{
		$calc = json_decode((string)$row['chi_tiet'], true) ?: array();
		$detail = array();
		foreach((array)($calc['lines'] ?? array()) as $line)
			$detail[] = $line['noi_dung'].': lương '.number_format($line['luong'],0,',','.').($line['nhien_lieu'] ? ' / NL '.number_format($line['nhien_lieu'],0,',','.') : '');
		$out[] = array($row['gv_hoten'], $row['hoten'], $row['cccd'], $row['hang'], $calc['nhom'] ?? '', date('d/m/Y', strtotime($row['ngay'])),
			$calc['gia_xang_bq'] ?? 0, $calc['gia_dau_bq'] ?? 0, implode("\n", $detail),
			(float)$row['tien_luong'], (float)$row['tien_nhien_lieu'], (float)($calc['tam_ung'] ?? 0), (float)($calc['nhien_lieu_con_lai'] ?? $row['tien_nhien_lieu']), (float)$row['so_tien']);
	}
	dt_xlsx_simple('Thanh toan GV', 'thanh-toan-tot-nghiep-gv-'.date('Ymd_His').'.xlsx',
		array('Giáo viên','Học viên','CCCD','Hạng','Nhóm','Ngày thanh toán','Giá xăng BQ','Giá dầu BQ','Chi tiết','Tổng lương','Tổng nhiên liệu','Đã tạm ứng','Nhiên liệu còn lại','Thực chi'),
		$out, array(2));
}

function dt_finance_export()
{
	global $finance_students;
	if(dt_req('source_export') === '1')
	{
		$data = dt_finance_source_data(trim((string)dt_req('source_khoa')));
		$rows = array();
		foreach($data['rows'] as $student)
		{
			$row = array($student['ho_ten'],$student['cccd'],$student['khoa'],$student['nhom'],$student['gv_hoten']);
			foreach(xd_student_financial_fields() as $key => $label) $row[] = (float)$student[$key];
			$rows[] = $row;
		}
		dt_xlsx_simple('Tien nguon Excel','tien-nguon-excel-'.date('Ymd_His').'.xlsx',
			array_merge(array('Họ tên','CCCD','Khóa XD','Nhóm XD','Giáo viên'),array_values(xd_student_financial_fields())),
			$rows,array(0,1,2,3,4));
		return;
	}
	if(dt_req('phieu') === '1') { dt_finance_ensure_schema(); dt_finance_export_payments((int)dt_req('id_khoa', 0)); return; }
	dt_finance_list();
	$rows = array();
	foreach($finance_students as $student) $rows[] = array($student['hoten'],$student['cccd'],$student['hang'],$student['nhom'],$student['gv_hoten'],$student['dat_dat'] ? 'Đạt' : 'Chưa đạt',$student['hoc_phi_da_dong'],$student['hoc_phi_con_thieu'],$student['tam_ung'],$student['thanh_toan'],$student['da_tt'] ? 'Đã thanh toán' : ((float)$student['tam_ung'] > 0 ? 'Đã tạm ứng' : 'Chưa tạm ứng'));
	dt_xlsx_simple('Tai chinh', 'hoc-phi-tam-ung-thanh-toan-'.date('Ymd_His').'.xlsx', array('Họ tên','CCCD','Hạng','Nhóm','Giáo viên','DAT','Học phí đã đóng','Học phí còn thiếu','Đã tạm ứng','Thanh toán','Trạng thái'), $rows, array(1));
}
