<?php
/*
 * Kiểm thử (không cần DB) các bản vá bảo mật khi nâng cấp PHP 8.3:
 * CSRF cho mọi module admin, mật khẩu admin password_hash + nâng cấp hash md5 cũ,
 * IP không tin header giả, kiểm tra đuôi file upload chính xác, giới hạn tra cứu công khai.
 * Chạy: php scripts/regression_security_hardening.php
 */
if(PHP_SAPI !== 'cli') exit;
define('ROOT', dirname(__DIR__));
require ROOT.'/libraries/admin_csrf.php';
require ROOT.'/libraries/rate_limit.php';
require ROOT.'/libraries/class/class.Functions.php';

$failures = 0;
function sh_check($condition, $message) { global $failures; if(!$condition) { $failures++; echo "FAIL: $message\n"; } }

/* CSRF: module cũ cần token cho hành động ghi qua GET và mọi POST, trừ đăng nhập */
sh_check(admin_csrf_required('news', 'delete', 'GET'), 'news/delete GET needs token');
sh_check(admin_csrf_required('product', 'save_list', 'POST'), 'product/save_list POST needs token');
sh_check(admin_csrf_required('import', 'uploadExcel', 'GET'), 'import/uploadExcel needs token');
sh_check(admin_csrf_required('news', 'man', 'POST'), 'any legacy POST needs token');
sh_check(!admin_csrf_required('news', 'man', 'GET'), 'news/man GET is read-only');
sh_check(!admin_csrf_required('news', 'edit', 'GET'), 'news/edit GET is read-only');
sh_check(!admin_csrf_required('user', 'login', 'POST'), 'login must not need token');

/* Mật khẩu admin */
$config = array('website' => array('secret' => 'S3cr3t', 'salt' => 'NaCl'));
$func = new Functions(null);
$legacy = md5('S3cr3t'.'matkhau'.'NaCl');
sh_check($func->verify_admin_password('matkhau', $legacy, $rehash) && $rehash === true, 'legacy md5 accepted and flagged for rehash');
sh_check(!$func->verify_admin_password('sai', $legacy, $rehash) && $rehash === false, 'legacy md5 wrong password rejected');
$modern = $func->hash_admin_password('matkhau');
sh_check(strpos($modern, '$2y$') === 0 || strpos($modern, '$argon') === 0, 'new hash uses password_hash');
sh_check($func->verify_admin_password('matkhau', $modern, $rehash) && $rehash === false, 'modern hash accepted without rehash');
sh_check(!$func->verify_admin_password('sai', $modern, $rehash), 'modern hash wrong password rejected');
sh_check(!$func->verify_admin_password('', '', $rehash), 'empty stored hash rejected');

/* IP: không tin Client-IP và phần đầu X-Forwarded-For */
$_SERVER = array('REMOTE_ADDR' => '10.0.0.1', 'HTTP_CLIENT_IP' => '1.2.3.4');
sh_check($func->getRealIPAddress() === '10.0.0.1', 'spoofed Client-IP ignored');
$_SERVER = array('REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4, 203.0.113.9');
sh_check($func->getRealIPAddress() === '203.0.113.9', 'last X-Forwarded-For hop used');
$_SERVER = array('REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => '1.2.3.4', 'HTTP_FLY_CLIENT_IP' => '198.51.100.7');
sh_check($func->getRealIPAddress() === '198.51.100.7', 'Fly-Client-IP preferred');
$_SERVER = array('REMOTE_ADDR' => '10.0.0.1', 'HTTP_X_FORWARDED_FOR' => 'evil');
sh_check($func->getRealIPAddress() === '10.0.0.1', 'invalid X-Forwarded-For falls back');

/* Upload: đuôi phải khớp chính xác danh sách cho phép */
foreach(array('shell.php' => false, 'a.pn' => false, 'a.jp' => false, 'a.PNG' => true, 'a.jpg' => true) as $name => $allowed)
{
	$_FILES = array('file' => array('name' => $name, 'error' => 0, 'size' => 10, 'tmp_name' => '/nonexistent'));
	ob_start(); $result = $func->uploadImage('file', '.jpg|.png', sys_get_temp_dir().'/', 'x'); $out = ob_get_clean();
	$rejected = ($result === false && strpos($out, 'Chỉ hỗ trợ upload') !== false);
	sh_check($allowed ? !$rejected : $rejected, "upload extension check for $name");
}

/* Giới hạn tra cứu công khai */
$bucket = 'test_'.bin2hex(random_bytes(4));
for($i = 0; $i < 10; $i++) { sh_check(!rate_limit_exceeded($bucket, 10, 900, 'ip-a'), "attempt $i allowed"); rate_limit_hit($bucket, 900, 'ip-a'); }
sh_check(rate_limit_exceeded($bucket, 10, 900, 'ip-a'), 'limit reached after 10 failures');
sh_check(!rate_limit_exceeded($bucket, 3, 60, 'ip-b'), 'other IP not affected');
@unlink(rate_limit_file($bucket, 'ip-a'));

$expiredBucket = 'test_expired_'.bin2hex(random_bytes(4));
file_put_contents(rate_limit_file($expiredBucket, 'ip-a'), json_encode(array(time() - 901)));
sh_check(!rate_limit_exceeded($expiredBucket, 10, 900, 'ip-a'), 'failures older than 15 minutes expire');
@unlink(rate_limit_file($expiredBucket, 'ip-a'));

/* Public lookup endpoints: policy wiring and response contracts */
$trainingSource = file_get_contents(ROOT.'/ajax/tracuu_daotao.php');
$trainingGate = strpos($trainingSource, "rate_limit_exceeded('tracuu_daotao', 10, 900)");
$trainingQuery = strpos($trainingSource, 'select h.*, k.ma_khoa, k.ten_khoa');
$trainingValidation = strpos($trainingSource, 'strlen($cccd) > 12');
sh_check($trainingGate !== false && $trainingQuery !== false && $trainingGate < $trainingQuery, 'training lookup is rate-limited before identity query');
sh_check($trainingValidation !== false && $trainingGate !== false && $trainingValidation < $trainingGate, 'oversized training CCCDs are rejected before consuming the IP limit');
sh_check(strpos($trainingSource, "rate_limit_hit('tracuu_daotao', 900)") !== false, 'training lookup counts failed identity matches');
sh_check(strpos($trainingSource, 'Bạn đã tra cứu sai quá nhiều lần') !== false, 'training limit response remains HTML');

$fuelSource = file_get_contents(ROOT.'/ajax/tracuu_xangdau.php');
$fuelGate = strpos($fuelSource, "rate_limit_exceeded('tracuu_xangdau', 10, 900)");
$fuelQuery = strpos($fuelSource, 'select ten$lang as ten');
sh_check($fuelGate !== false && $fuelQuery !== false && $fuelGate < $fuelQuery, 'fuel lookup is rate-limited before identity query');
sh_check(strpos($fuelSource, "rate_limit_hit('tracuu_xangdau', 900)") !== false, 'fuel lookup counts failed identity matches');
sh_check(strpos($fuelSource, 'Bạn đã tra cứu sai quá nhiều lần') !== false, 'fuel limit response remains HTML');

$cabinSource = file_get_contents(ROOT.'/ajax/cabin_dangky.php');
$cabinGate = strpos($cabinSource, "rate_limit_exceeded('cabin_identity', 10, 900)");
$cabinQuery = strpos($cabinSource, "select * from #_product where type = 'cabin'");
sh_check($cabinGate !== false && $cabinQuery !== false && $cabinGate < $cabinQuery, 'cabin identity is rate-limited before student query');
sh_check(substr_count($cabinSource, 'cabin_enforce_identity_rate_limit();') === 3, 'cabin shared limit is checked in lookup, registration, and cancellation');
sh_check(substr_count($cabinSource, "rate_limit_hit('cabin_identity', 900)") === 3, 'cabin lookup, registration, and cancellation share failure bucket');
sh_check(strpos($cabinSource, "cabin_json(false, 'Bạn đã tra cứu sai quá nhiều lần") !== false, 'cabin limit response remains JSON');

echo $failures ? "FAILED ($failures)\n" : "OK security hardening\n";
exit($failures ? 1 : 0);
