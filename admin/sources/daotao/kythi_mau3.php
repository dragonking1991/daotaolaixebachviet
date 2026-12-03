<?php
if(!defined('SOURCES')) die("Error");

/* Xuất Mẫu 03/BV (báo cáo quá trình thực hành trong hình + bản cam kết) cho từng học viên đủ điều kiện của kỳ kiểm tra. */

function dt_mau3_template()
{
	return dirname(__DIR__, 2).'/templates/daotao/kythi/mau03_hinh.docx';
}

function dt_mau3_esc($value)
{
	return htmlspecialchars((string)$value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
}

function dt_mau3_num($value)
{
	$value = round((float)$value, 2);
	return rtrim(rtrim(number_format($value, 2, ',', ''), '0'), ',');
}

function dt_mau3_ascii($text)
{
	$text = str_replace(array('đ', 'Đ'), array('d', 'D'), (string)$text);
	if(function_exists('transliterator_transliterate')) $text = transliterator_transliterate('Any-Latin; Latin-ASCII', $text);
	else $text = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $text);
	$text = preg_replace('/[^A-Za-z0-9]+/', '_', (string)$text);
	return trim($text, '_');
}

/* Học viên của kỳ đủ điều kiện xuất: đã có dữ liệu Hình (giờ/km) và đạt DAT. */
function dt_mau3_students($idKy)
{
	global $d;
	$rows = (array)$d->rawQuery("select * from #_dt_ky_thi_hv where id_ky = ?", array($idKy));
	$out = array(); $skipped = 0;
	foreach($rows as $r)
	{
		$hv = dt_find_hocvien_by_cccd($r['cccd'], (int)$r['id_khoa']);
		if(!$hv) { $skipped++; continue; }
		$s = dt_student_summary($hv);
		if(!($s['hinh']['gio'] > 0 && $s['hinh']['km'] > 0 && !empty($s['dat']['dat']))) { $skipped++; continue; }
		$out[] = array(
			'hoten' => trim($r['hoten']) !== '' ? $r['hoten'] : $hv['hoten'],
			'cccd' => $hv['cccd'],
			'ma_hv' => $hv['ma_hv'],
			'ngaysinh' => trim((string)$hv['ngaysinh']) !== '' ? $hv['ngaysinh'] : $r['nam_sinh'],
			'khoa' => trim($r['ten_khoa']) !== '' ? $r['ten_khoa'] : '',
			'hang' => trim($r['hang']) !== '' ? $r['hang'] : $hv['hang'],
			'gio' => $s['hinh']['gio'],
			'km' => $s['hinh']['km'],
		);
	}
	dt_vn_sort_by($out, 'hoten');
	return array($out, $skipped);
}

/* Chia tổng giờ/km thành tối đa 14 buổi để báo cáo luôn nằm gọn trang đầu; buổi cuối nhận phần dư. */
function dt_mau3_sessions($gio, $km)
{
	$per = max(1, (int)ceil($gio / 14 - 0.0001));
	$n = max(1, (int)ceil($gio / $per - 0.0001));
	$rows = array(); $gLeft = (float)$gio; $kLeft = (float)$km;
	for($i = 1; $i <= $n; $i++)
	{
		$g = $i < $n ? (float)$per : $gLeft;
		$k = $i < $n ? round($km * $g / $gio, 1) : round($kLeft, 1);
		$gLeft -= $g; $kLeft -= $k;
		$rows[] = array(dt_mau3_num($g).' giờ', dt_mau3_num($k).' km');
	}
	return $rows;
}

function dt_mau3_fill_cell($tc, $text, $bold = false)
{
	if($text === '') return $tc;
	$run = '<w:r><w:rPr>'.($bold ? '<w:b/>' : '').'<w:sz w:val="24"/></w:rPr><w:t xml:space="preserve">'.dt_mau3_esc($text).'</w:t></w:r>';
	$tc = preg_replace('/<w:r[ >].*?<\/w:r>/s', '', $tc);
	$tc = preg_replace('/(<w:pPr><w:pStyle w:val="TableParagraph"\/>)(?:<w:jc [^>]*\/>)?/', '$1<w:jc w:val="center"/>', $tc, 1);
	return preg_replace('/<\/w:pPr><\/w:p><\/w:tc>$/', '</w:pPr>'.$run.'</w:p></w:tc>', $tc, 1);
}

function dt_mau3_row($totalRow, $cells, $bold = false)
{
	$row = preg_replace('/ w14:(?:paraId|textId)="[^"]*"/', '', $totalRow);
	$i = 0;
	return preg_replace_callback('/<w:tc>.*?<\/w:tc>/s', function($m) use (&$i, $cells, $bold) {
		$text = isset($cells[$i]) ? $cells[$i] : null; $i++;
		return $text === null ? $m[0] : dt_mau3_fill_cell($m[0], $text, $bold);
	}, $row);
}

function dt_mau3_paragraph_text($p)
{
	preg_match_all('/<w:t[^>]*>([^<]*)<\/w:t>/', $p, $m);
	return html_entity_decode(implode('', $m[1]), ENT_QUOTES, 'UTF-8');
}

/* Tạo document.xml cho một học viên từ document.xml của mẫu. */
function dt_mau3_build_xml($xml, $st, $ngayKt)
{
	$field = array(
		'Họ và tên:' => $st['hoten'],
		'Mã học viên - CCCD:' => trim($st['ma_hv'].' - '.$st['cccd'], ' -'),
		'Ngày sinh:' => $st['ngaysinh'],
		'Khóa học:' => $st['khoa'],
		'Hạng đào tạo:' => $st['hang'],
	);
	$dots = array('Tôi tên là' => array($st['hoten'], $st['ngaysinh'], $st['cccd']), 'Khóa học :' => array($st['khoa'], $st['hang'], ''));
	$date = $ngayKt !== '' ? explode('-', $ngayKt) : null;
	$state = array('spacer' => false);

	$xml = preg_replace_callback('/<w:p[ >].*?<\/w:p>/s', function($m) use ($field, $dots, $date, &$state) {
		$p = $m[0]; $text = dt_mau3_paragraph_text($p);
		foreach($field as $label => $value)
		{
			if(strpos($text, $label) !== 0) continue;
			$done = false;
			return preg_replace_callback('/<w:r(?: [^>]*)?><w:rPr>(?:(?!<\/w:rPr>).)*<\/w:rPr><w:tab\/><\/w:r>/s', function($t) use ($value, &$done) {
				if($done) return '';
				$done = true;
				return '<w:r><w:rPr><w:b/><w:sz w:val="28"/></w:rPr><w:t xml:space="preserve">'.dt_mau3_esc($value).'</w:t></w:r>';
			}, $p);
		}
		foreach($dots as $label => $values)
		{
			if(strpos($text, $label) !== 0) continue;
			$i = 0;
			return preg_replace_callback('/\.{3,}/', function() use (&$i, $values) {
				$v = isset($values[$i]) ? $values[$i] : ''; $i++;
				return dt_mau3_esc($v);
			}, $p);
		}
		if($date && strpos($text, 'Hồ Chí Minh') !== false)
		{
			$p = preg_replace('/ngày {2,}/u', 'ngày '.(int)$date[2].' ', $p);
			$p = preg_replace('/ {2,}năm 2026/u', ' '.(int)$date[1].' năm '.(int)$date[0], $p);
			return $p;
		}
		if(strpos($text, 'CỘNG HOÀ XÃ HỘI') === 0) return str_replace('<w:pPr>', '<w:pPr><w:pageBreakBefore/>', $p);
		return $p;
	}, $xml);

	// Đoạn trống đệm giữa hai trang bị bỏ; trang cam kết tự xuống trang bằng pageBreakBefore.
	$head = strpos($xml, 'Học viên xác nhận');
	$tail = strpos($xml, 'pageBreakBefore');
	if($head !== false && $tail !== false && $head < $tail)
	{
		$start = strpos($xml, '</w:tbl>', $head);
		$end = strrpos(substr($xml, 0, $tail), '<w:p ');
		if($start !== false && $end !== false && $start < $end)
		{
			$mid = substr($xml, $start + 8, $end - $start - 8);
			$mid = preg_replace('/<w:p[ >](?:(?!<w:t[ >]|<w:drawing|<w:sectPr|<w:pict).)*?<\/w:p>/s', '', $mid);
			$xml = substr($xml, 0, $start + 8).$mid.substr($xml, $end);
		}
	}

	// Bảng quá trình đào tạo: thêm các dòng buổi học trước dòng "Tổng".
	$rows = array(); preg_match_all('/<w:tr[ >].*?<\/w:tr>/s', $xml, $rm);
	foreach($rm[0] as $tr) if(strpos(dt_mau3_paragraph_text($tr), 'Tổng') !== false) { $rows[] = $tr; break; }
	if($rows)
	{
		$totalRow = $rows[0];
		$cleanTotal = preg_replace('/<w:r[ >](?:(?!<\/w:r>).)*Tổng<\/w:t><\/w:r>/s', '', $totalRow);
		$sessions = '';
		foreach(dt_mau3_sessions($st['gio'], $st['km']) as $n => $s) $sessions .= dt_mau3_row($cleanTotal, array((string)($n + 1), '', $s[0], $s[1]));
		$total = dt_mau3_row($totalRow, array(null, null, dt_mau3_num($st['gio']).' giờ', dt_mau3_num($st['km']).' km'), true);
		$xml = str_replace($totalRow, $sessions.$total, $xml);
	}
	return $xml;
}

function dt_kythi_export_mau3()
{
	global $d, $func;
	$ky = dt_kythi_load($_REQUEST['id'] ?? 0);
	$back = "index.php?com=daotao&act=kythiDetail&id=".(int)$ky['id'];
	if(!class_exists('ZipArchive')) $func->transfer("Máy chủ thiếu ZipArchive", $back, false);
	list($students, $skipped) = dt_mau3_students((int)$ky['id']);
	if(!$students) $func->transfer("Chưa có học viên nào trong kỳ có dữ liệu Hình và đạt DAT để xuất Mẫu", $back, false);

	$tpl = dt_mau3_template();
	$src = new ZipArchive();
	if(!is_file($tpl) || $src->open($tpl) !== true) $func->transfer("Không đọc được file mẫu 03/BV", $back, false);
	$baseXml = $src->getFromName('word/document.xml');
	$src->close();

	$tmpZip = tempnam(sys_get_temp_dir(), 'm3z');
	$out = new ZipArchive();
	$out->open($tmpZip, ZipArchive::OVERWRITE);
	$tmpFiles = array();
	foreach($students as $i => $st)
	{
		$tmp = tempnam(sys_get_temp_dir(), 'm3d'); $tmpFiles[] = $tmp;
		copy($tpl, $tmp);
		$doc = new ZipArchive();
		$doc->open($tmp);
		$doc->addFromString('word/document.xml', dt_mau3_build_xml($baseXml, $st, (string)$ky['ngay_kt']));
		$doc->close();
		$out->addFile($tmp, sprintf('%03d_%s_%s.docx', $i + 1, dt_mau3_ascii($st['hoten']), $st['cccd']));
	}
	$out->close();
	dt_audit('export', 'ky_thi_mau3', count($students), 'id_ky='.(int)$ky['id'].' bo_qua='.$skipped);

	$name = 'Mau03_hinh_'.dt_mau3_ascii($ky['ten']).'_'.($ky['ngay_kt'] ?: date('Y-m-d')).'.zip';
	header('Content-Type: application/zip');
	header('Content-Disposition: attachment; filename="'.$name.'"');
	header('Content-Length: '.filesize($tmpZip));
	readfile($tmpZip);
	foreach($tmpFiles as $f) @unlink($f);
	@unlink($tmpZip);
	exit;
}
