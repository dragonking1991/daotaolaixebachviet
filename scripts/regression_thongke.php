<?php
if(PHP_SAPI !== 'cli') exit("CLI only\n");
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
foreach(array('helpers','kythi','htkh','sathach','thongke') as $file) require_once SOURCES.'daotao/'.$file.'.php';

function tk_check($ok, $msg) { if(!$ok) { fwrite(STDERR, "FAIL $msg\n"); exit(1); } }
function tk_exam($cccd, $date, $kl) { return array('cccd'=>$cccd,'id_khoa'=>1,'hoten'=>"HV $cccd",'hang'=>'B','ma_khoa'=>'K1','ten_khoa'=>'','giaovien'=>'GV','ket_qua_tong'=>$kl,'ket_luan'=>$kl,'lt'=>'','co_ket_qua'=>1,'ngay_kt'=>$date); }
function tk_sh($cccd, $date, $kl) { return array('cccd'=>$cccd,'id_khoa'=>1,'hoten'=>"HV $cccd",'hang'=>'B','ma_khoa'=>'K1','ten_khoa'=>'','giaovien'=>'GV','ngay_sh'=>$date,'ket_luan'=>$kl,'ket_qua'=>''); }

$today = '2026-12-08';
tk_check(dt_thongke_warning('2026-05-01', $today) === 'warn', '6-12 month warning');
tk_check(dt_thongke_warning('2026-09-01', $today) === '', 'under 6 months has no warning');
tk_check(dt_thongke_warning('2025-12-08', $today) === 'over', 'one year is over');

$exams = array(
	tk_exam('001', '2026-11-01', 'Đạt'),
	tk_exam('002', '2026-11-01', 'Đạt'),
	tk_exam('003', '2026-11-01', 'Đạt'),
	tk_exam('004', '2026-05-01', 'Không đạt'),
	tk_exam('005', '2026-02-01', 'Không đạt'),
	tk_exam('005', '2026-11-20', 'Đạt'),
	tk_exam('006', '2026-11-01', 'Vắng'),
);
$sh = array(
	tk_sh('002', '15/11/2026', 'Đạt'),
	tk_sh('003', '2026-11-15', 'Trượt'),
	tk_sh('007', '2026-11-15', ''),
);
$g = dt_thongke_build($exams, $sh, $today);
$ids = function($k) use ($g) { return array_column($g[$k], 'cccd'); };
tk_check($ids('sh_dat') === array('002'), 'sh_dat');
tk_check($ids('sh_chua_dat') === array('003'), 'sh_chua_dat');
tk_check($ids('kt_chua_dat') === array('004'), 'kt_chua_dat excludes later pass and absent');
tk_check($g['kt_chua_dat'][0]['warning'] === 'warn', 'kt_chua_dat warning');
tk_check($ids('kt_chua_sh') === array('005', '001'), 'kt_chua_sh: passed exam without sat hach result; empty result ignored');
echo "PASS thongke\n";
