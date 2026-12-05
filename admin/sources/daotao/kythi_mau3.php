<?php
if(!defined('SOURCES')) die("Error");

/* Xuất Mẫu 03/BV (báo cáo tổng thời gian + tổng quãng đường thực hành Hình ở trang 1, bản cam kết ở trang 2) cho các học viên đủ điều kiện của kỳ kiểm tra.
   Chỉ áp dụng khóa khai giảng từ 01/07/2026; xuất một file PDF gộp (2 trang/học viên) để in một lần. */

const DT_MAU3_FROM_DATE = '2026-07-01';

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

/* Học viên của kỳ đủ điều kiện xuất: khóa khai giảng từ 01/07/2026, đã có dữ liệu Hình (giờ/km) và đạt DAT. */
function dt_mau3_students($idKy)
{
	global $d;
	$rows = (array)$d->rawQuery("select * from #_dt_ky_thi_hv where id_ky = ?", array($idKy));
	$out = array(); $skipped = 0; $oldCourse = 0; $kg = array();
	foreach($rows as $r)
	{
		$idKhoa = (int)$r['id_khoa'];
		if(!isset($kg[$idKhoa])) { $k = $d->rawQueryOne("select ngay_khaigiang from #_dt_khoa where id = ? limit 0,1", array($idKhoa)); $kg[$idKhoa] = $k ? (string)$k['ngay_khaigiang'] : ''; }
		if($kg[$idKhoa] === '' || $kg[$idKhoa] < DT_MAU3_FROM_DATE) { $oldCourse++; continue; }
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
	return array($out, $skipped, $oldCourse);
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

function dt_mau3_info_paragraph($source, $segments)
{
	preg_match('/<w:pPr>.*?<\/w:pPr>/s', $source, $ppr);
	preg_match('/<w:rPr>.*?<\/w:rPr>/s', $source, $rpr);
	$properties = isset($ppr[0]) ? $ppr[0] : '<w:pPr/>';
	$properties = preg_replace('/<w:jc w:val="[^"]*"\/>/', '<w:jc w:val="left"/>', $properties);
	if(strpos($properties, '<w:jc') === false) $properties = str_replace('</w:pPr>', '<w:jc w:val="left"/></w:pPr>', $properties);
	$properties = preg_replace('/<w:spacing\b[^>]*\/>/', '<w:spacing w:line="300" w:lineRule="auto"/>', $properties, 1);
	$rpr = isset($rpr[0]) ? preg_replace('/<\/?w:rPr>/', '', $rpr[0]) : '<w:sz w:val="24"/><w:szCs w:val="24"/>';
	$xml = '<w:p>'.$properties;
	foreach($segments as $segment)
	{
		$xml .= '<w:r><w:rPr>'.$rpr.(!empty($segment[1]) ? '<w:b/><w:bCs/>' : '').'</w:rPr><w:t xml:space="preserve">'.dt_mau3_esc($segment[0]).'</w:t></w:r>';
	}
	return $xml.'</w:p>';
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
	$date = $ngayKt !== '' ? explode('-', $ngayKt) : null;
	$state = array('spacer' => false);

	$xml = preg_replace_callback('/<w:p[ >].*?<\/w:p>/s', function($m) use ($field, $st, $date, &$state) {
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
		if(strpos($text, 'Tôi tên là') === 0)
		{
			$name = dt_mau3_info_paragraph($p, array(array('Tôi tên là: ', false), array($st['hoten'], true)));
			$birthId = dt_mau3_info_paragraph($p, array(array('Ngày sinh: ', false), array($st['ngaysinh'], true), array('     Số CCCD: ', false), array($st['cccd'], true)));
			return $name.$birthId;
		}
		if(strpos($text, 'Khóa học :') === 0)
		{
			return dt_mau3_info_paragraph($p, array(array('Khóa học: ', false), array($st['khoa'], true), array('     Hạng: ', false), array($st['hang'], true)));
		}
		if($date && strpos($text, 'Hồ Chí Minh') !== false)
		{
			$p = preg_replace('/ngày {2,}/u', 'ngày '.(int)$date[2].' ', $p);
			$p = preg_replace('/ {2,}năm 2026/u', ' '.(int)$date[1].' năm '.(int)$date[0], $p);
			return $p;
		}
		if(strpos($text, 'Thông tin quá trình đào tạo') !== false)
			$p = preg_replace('/<w:tab\b(?=[^>]*w:leader="dot")[^>]*\/>/', '', $p);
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

	// Bảng quá trình đào tạo chỉ có dòng "Tổng": tổng thời gian và tổng quãng đường.
	foreach(preg_match_all('/<w:tr[ >].*?<\/w:tr>/s', $xml, $rm) ? $rm[0] : array() as $totalRow)
	{
		if(strpos(dt_mau3_paragraph_text($totalRow), 'Tổng') === false) continue;
		$total = dt_mau3_row($totalRow, array(null, null, dt_mau3_num($st['gio']).' giờ', dt_mau3_num($st['km']).' km'), true);
		$xml = str_replace($totalRow, $total, $xml);
		break;
	}
	return $xml;
}

/* Gộp mọi học viên vào một document.xml: thân từng học viên nối tiếp, mỗi học viên bắt đầu trang mới (trang 1 báo cáo, trang 2 cam kết). */
function dt_mau3_merge_xml($baseXml, $students, $ngayKt, &$numberingXml)
{
	$i = strpos($baseXml, '<w:body>') + 8;
	$j = strrpos($baseXml, '<w:sectPr');
	$head = substr($baseXml, 0, $i); $sect = substr($baseXml, $j);
	$body = '';
	preg_match_all('/<w:num\b[^>]*w:numId="(\d+)"/', $numberingXml, $numIds);
	$nextNumId = $numIds[1] ? max(array_map('intval', $numIds[1])) + 1 : 1;
	preg_match('/<w:num\b(?=[^>]*w:numId="1")[^>]*>.*?<\/w:num>/s', $numberingXml, $numberDefinition);
	$numberDefinitions = '';
	foreach($students as $n => $st)
	{
		$xml = dt_mau3_build_xml($baseXml, $st, $ngayKt);
		$part = substr($xml, $i, strrpos($xml, '<w:sectPr') - $i);
		if($n > 0) $part = preg_replace('/<w:pPr>/', '<w:pPr><w:pageBreakBefore/>', $part, 1);
		if(isset($numberDefinition[0]))
		{
			$numId = $nextNumId + $n;
			$part = preg_replace('/<w:numId w:val="1"\/>/', '<w:numId w:val="'.$numId.'"/>', $part);
			$definition = preg_replace('/w:numId="1"/', 'w:numId="'.$numId.'"', $numberDefinition[0], 1);
			$definition = preg_replace('/w16cid:durableId="\d+"/', 'w16cid:durableId="'.random_int(1, 2147483647).'"', $definition, 1);
			$definition = str_replace('</w:num>', '<w:lvlOverride w:ilvl="0"><w:startOverride w:val="1"/></w:lvlOverride><w:lvlOverride w:ilvl="1"><w:startOverride w:val="1"/></w:lvlOverride></w:num>', $definition);
			$numberDefinitions .= $definition;
		}
		$body .= $part;
	}
	if($numberDefinitions !== '') $numberingXml = str_replace('</w:numbering>', $numberDefinitions.'</w:numbering>', $numberingXml);
	return $head.$body.$sect;
}

/* LibreOffice không áp dụng hiệu ứng "washout" của Word cho logo mờ ở header nên làm nhạt ảnh trước khi chuyển PDF. */
function dt_mau3_lighten_logo($docx)
{
	if(!function_exists('imagecreatefromstring')) return;
	$zip = new ZipArchive();
	if($zip->open($docx) !== true) return;
	$png = $zip->getFromName('word/media/image1.png');
	$src = $png !== false ? @imagecreatefromstring($png) : false;
	if($src)
	{
		$w = imagesx($src); $h = imagesy($src);
		$dst = imagecreatetruecolor($w, $h);
		imagefill($dst, 0, 0, imagecolorallocate($dst, 255, 255, 255));
		imagecopy($dst, $src, 0, 0, 0, 0, $w, $h);
		imagefilledrectangle($dst, 0, 0, $w, $h, imagecolorallocatealpha($dst, 255, 255, 255, 14));
		ob_start(); imagepng($dst); $zip->addFromString('word/media/image1.png', ob_get_clean());
	}
	$zip->close();
}

/* Chuyển .docx sang PDF bằng LibreOffice (nếu máy chủ có); trả về đường dẫn PDF hoặc '' khi không chuyển được. */
function dt_mau3_docx_to_pdf($docx)
{
	$bin = '';
	foreach(array('soffice', 'libreoffice') as $b) { $w = trim((string)@shell_exec('command -v '.$b.' 2>/dev/null')); if($w !== '') { $bin = $w; break; } }
	if($bin === '' || !function_exists('proc_open')) return '';
	$dir = sys_get_temp_dir().'/m3pdf_'.bin2hex(random_bytes(6));
	if(!@mkdir($dir, 0700)) return '';
	$cmd = (trim((string)@shell_exec('command -v timeout 2>/dev/null')) !== '' ? 'timeout 240 ' : '').escapeshellarg($bin)
		.' --headless --norestore -env:UserInstallation='.escapeshellarg('file://'.$dir.'/profile').' --convert-to pdf --outdir '.escapeshellarg($dir).' '.escapeshellarg($docx);
	$p = @proc_open($cmd, array(1 => array('pipe', 'w'), 2 => array('pipe', 'w')), $pipes, null, array('HOME' => $dir));
	if(is_resource($p)) { stream_get_contents($pipes[1]); stream_get_contents($pipes[2]); proc_close($p); }
	$pdf = $dir.'/'.pathinfo($docx, PATHINFO_FILENAME).'.pdf';
	$ok = is_file($pdf) && filesize($pdf) > 0;
	$final = '';
	if($ok) { $final = tempnam(sys_get_temp_dir(), 'm3p'); copy($pdf, $final); }
	foreach(glob($dir.'/*') ?: array() as $f) { if(is_file($f)) @unlink($f); }
	foreach(array('/profile') as $sub) { if(is_dir($dir.$sub)) dt_mau3_rrmdir($dir.$sub); }
	@rmdir($dir);
	return $final;
}

function dt_mau3_rrmdir($dir)
{
	foreach(scandir($dir) as $f)
	{
		if($f === '.' || $f === '..') continue;
		$path = $dir.'/'.$f;
		is_dir($path) && !is_link($path) ? dt_mau3_rrmdir($path) : @unlink($path);
	}
	@rmdir($dir);
}

function dt_kythi_export_mau3()
{
	global $d, $func;
	$ky = dt_kythi_load($_REQUEST['id'] ?? 0);
	$back = "index.php?com=daotao&act=kythiDetail&id=".(int)$ky['id'];
	if(!class_exists('ZipArchive')) $func->transfer("Máy chủ thiếu ZipArchive", $back, false);
	list($students, $skipped, $oldCourse) = dt_mau3_students((int)$ky['id']);
	if(!$students) $func->transfer("Chưa có học viên nào đủ điều kiện xuất Mẫu 3 (khóa khai giảng từ 01/07/2026, có dữ liệu Hình và đạt DAT)", $back, false);

	$tpl = dt_mau3_template();
	$src = new ZipArchive();
	if(!is_file($tpl) || $src->open($tpl) !== true) $func->transfer("Không đọc được file mẫu 03/BV", $back, false);
	$baseXml = $src->getFromName('word/document.xml');
	$numberingXml = $src->getFromName('word/numbering.xml');
	$src->close();

	$docx = tempnam(sys_get_temp_dir(), 'm3d');
	copy($tpl, $docx);
	$doc = new ZipArchive();
	$doc->open($docx);
	$doc->addFromString('word/document.xml', dt_mau3_merge_xml($baseXml, $students, (string)$ky['ngay_kt'], $numberingXml));
	$doc->addFromString('word/numbering.xml', $numberingXml);
	$doc->close();

	$wantDocx = ($_REQUEST['fmt'] ?? '') === 'docx';
	$pdf = '';
	if(!$wantDocx)
	{
		$pdfSrc = tempnam(sys_get_temp_dir(), 'm3w');
		copy($docx, $pdfSrc);
		dt_mau3_lighten_logo($pdfSrc);
		$pdf = dt_mau3_docx_to_pdf($pdfSrc);
		@unlink($pdfSrc);
	}
	dt_audit('export', 'ky_thi_mau3', count($students), 'id_ky='.(int)$ky['id'].' bo_qua='.$skipped.' khoa_truoc_01_07_2026='.$oldCourse.' dinh_dang='.($pdf !== '' ? 'pdf' : 'docx'));

	$base = 'Mau03_hinh_'.dt_mau3_ascii($ky['ten']).'_'.($ky['ngay_kt'] ?: date('Y-m-d'));
	if($pdf !== '')
	{
		header('Content-Type: application/pdf');
		header('Content-Disposition: attachment; filename="'.$base.'.pdf"');
		header('Content-Length: '.filesize($pdf));
		readfile($pdf);
		@unlink($pdf);
	}
	else
	{
		header('Content-Type: application/vnd.openxmlformats-officedocument.wordprocessingml.document');
		header('Content-Disposition: attachment; filename="'.$base.'.docx"');
		header('Content-Length: '.filesize($docx));
		readfile($docx);
	}
	@unlink($docx);
	exit;
}
