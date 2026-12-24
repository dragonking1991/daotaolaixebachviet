<?php
/*
 * Giới hạn số lần thử theo IP cho các trang tra cứu công khai (chống dò CCCD / mã tra cứu).
 * Lưu bộ đếm dạng file trong thư mục tạm, không cần bảng DB.
 */

function rate_limit_client_ip()
{
	if(!empty($_SERVER['HTTP_FLY_CLIENT_IP']) && filter_var($_SERVER['HTTP_FLY_CLIENT_IP'], FILTER_VALIDATE_IP)) return $_SERVER['HTTP_FLY_CLIENT_IP'];
	if(!empty($_SERVER['HTTP_X_FORWARDED_FOR']))
	{
		$forwarded = array_map('trim', explode(',', $_SERVER['HTTP_X_FORWARDED_FOR']));
		$last = end($forwarded);
		if(filter_var($last, FILTER_VALIDATE_IP)) return $last;
	}
	return isset($_SERVER['REMOTE_ADDR']) ? (string)$_SERVER['REMOTE_ADDR'] : '';
}

function rate_limit_file($bucket, $key)
{
	$dir = sys_get_temp_dir().DIRECTORY_SEPARATOR.'bv_rate_limit';
	if(!is_dir($dir)) @mkdir($dir, 0700, true);
	return $dir.DIRECTORY_SEPARATOR.preg_replace('/[^a-z0-9_]/i', '', $bucket).'_'.sha1((string)$key).'.json';
}

function rate_limit_hits($bucket, $key, $window)
{
	$file = rate_limit_file($bucket, $key);
	$hits = is_file($file) ? json_decode((string)@file_get_contents($file), true) : array();
	if(!is_array($hits)) $hits = array();
	$since = time() - (int)$window;
	return array_values(array_filter($hits, function($t) use ($since) { return is_int($t) && $t > $since; }));
}

function rate_limit_exceeded($bucket, $max, $window, $key = null)
{
	if($key === null) $key = rate_limit_client_ip();
	return count(rate_limit_hits($bucket, $key, $window)) >= (int)$max;
}

function rate_limit_hit($bucket, $window, $key = null)
{
	if($key === null) $key = rate_limit_client_ip();
	$hits = rate_limit_hits($bucket, $key, $window);
	$hits[] = time();
	@file_put_contents(rate_limit_file($bucket, $key), json_encode($hits), LOCK_EX);
}
