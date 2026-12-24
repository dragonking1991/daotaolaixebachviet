<?php
/*
 * Kiểm thử (không cần DB) lỗi runtime chỉ xuất hiện trên PHP 8.x mà lint không bắt được.
 * Chạy: php scripts/regression_php83_runtime.php
 */
if(PHP_SAPI !== 'cli') exit;
define('ROOT', dirname(__DIR__));
require ROOT.'/libraries/class/class.AltoRouter.php';

$failures = 0;
function rt_check($condition, $message) { global $failures; if(!$condition) { $failures++; echo "FAIL: $message\n"; } }

/* Bảng route giống libraries/router.php: 2 route admin khai báo path dạng mảng.
 * PHP 7.4 bỏ qua chúng (strpos(array) trả null); PHP 8 ném TypeError làm mọi trang public lỗi 500. */
function rt_router()
{
	$router = new AltoRouter();
	$router->setBasePath('/');
	$router->map('GET', array('admin/','admin'), function(){ return 'admin-redirect'; });
	$router->map('GET', array('admin','admin'), function(){ return 'admin-redirect'; });
	$router->map('GET|POST', '', 'index', 'home');
	$router->map('GET|POST', 'index.php', 'index', 'index');
	$router->map('GET|POST', 'sitemap.xml', 'sitemap', 'sitemap');
	$router->map('GET|POST', '[a:com]', 'allpage', 'show');
	$router->map('GET|POST', '[a:com]/[a:lang]/', 'allpagelang', 'lang');
	$router->map('GET|POST', '[a:com]/[a:action]', 'account', 'account');
	return $router;
}

function rt_match($url)
{
	try { return rt_router()->match($url, 'GET'); }
	catch(Throwable $e) { return get_class($e).': '.$e->getMessage(); }
}

$m = rt_match('/');
rt_check(is_array($m) && $m['name'] === 'home', 'home page matches "home" route: '.var_export($m, true));
$m = rt_match('/gioi-thieu');
rt_check(is_array($m) && $m['name'] === 'show' && $m['params']['com'] === 'gioi-thieu', 'friendly URL matches "show": '.var_export($m, true));
$m = rt_match('/tin-tuc/vi/');
rt_check(is_array($m) && $m['name'] === 'lang', 'language URL matches "lang": '.var_export($m, true));
$m = rt_match('/sitemap.xml');
rt_check(is_array($m) && $m['name'] === 'sitemap', 'sitemap matches: '.var_export($m, true));
foreach(array('/admin', '/admin/') as $url)
{
	$m = rt_match($url);
	rt_check(!is_string($m), "$url must not throw: ".var_export($m, true));
	rt_check(!is_array($m) || !is_callable($m['target']), "$url keeps PHP 7.4 behaviour (array routes never match)");
}

echo $failures ? "$failures failure(s)\n" : "OK: PHP 8 runtime regressions pass\n";
exit($failures ? 1 : 0);
