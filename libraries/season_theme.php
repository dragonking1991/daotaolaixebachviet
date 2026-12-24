<?php
/* Theme theo mùa (Noel / Tết) dùng chung cho trang ngoài và admin.
   Chế độ lưu ở #_setting.options['theme_mua']: default | noel | tet | auto. */

if(!function_exists('season_theme_modes'))
{
	function season_theme_modes()
	{
		return array(
			'default' => 'Mặc định',
			'noel' => 'Giáng sinh (Noel)',
			'tet' => 'Tết Nguyên Đán',
			'auto' => 'Tự động theo ngày',
		);
	}

	/* Âm lịch Việt Nam (thuật toán Hồ Ngọc Đức, múi giờ +7): tính mùng 1 Tết cho mọi năm. */
	function season_theme_jd($day, $month, $year)
	{
		$a = intdiv(14 - $month, 12); $y = $year + 4800 - $a; $m = $month + 12 * $a - 3;
		return $day + intdiv(153 * $m + 2, 5) + 365 * $y + intdiv($y, 4) - intdiv($y, 100) + intdiv($y, 400) - 32045;
	}

	function season_theme_jd_to_date($jd)
	{
		$a = $jd + 32044; $b = intdiv(4 * $a + 3, 146097); $c = $a - intdiv($b * 146097, 4);
		$d = intdiv(4 * $c + 3, 1461); $e = $c - intdiv(1461 * $d, 4); $m = intdiv(5 * $e + 2, 153);
		return sprintf('%04d-%02d-%02d', $b * 100 + $d - 4800 + intdiv($m, 10), $m + 3 - 12 * intdiv($m, 10), $e - intdiv(153 * $m + 2, 5) + 1);
	}

	function season_theme_new_moon_day($k, $tz = 7)
	{
		$T = $k / 1236.85; $T2 = $T * $T; $T3 = $T2 * $T; $dr = M_PI / 180;
		$jd1 = 2415020.75933 + 29.53058868 * $k + 0.0001178 * $T2 - 0.000000155 * $T3;
		$jd1 += 0.00033 * sin((166.56 + 132.87 * $T - 0.009173 * $T2) * $dr);
		$M = 359.2242 + 29.10535608 * $k - 0.0000333 * $T2 - 0.00000347 * $T3;
		$Mpr = 306.0253 + 385.81691806 * $k + 0.0107306 * $T2 + 0.00001236 * $T3;
		$F = 21.2964 + 390.67050646 * $k - 0.0016528 * $T2 - 0.00000239 * $T3;
		$C1 = (0.1734 - 0.000393 * $T) * sin($M * $dr) + 0.0021 * sin(2 * $dr * $M) - 0.4068 * sin($Mpr * $dr) + 0.0161 * sin($dr * 2 * $Mpr)
			- 0.0004 * sin($dr * 3 * $Mpr) + 0.0104 * sin($dr * 2 * $F) - 0.0051 * sin($dr * ($M + $Mpr)) - 0.0074 * sin($dr * ($M - $Mpr))
			+ 0.0004 * sin($dr * (2 * $F + $M)) - 0.0004 * sin($dr * (2 * $F - $M)) - 0.0006 * sin($dr * (2 * $F + $Mpr))
			+ 0.0010 * sin($dr * (2 * $F - $Mpr)) + 0.0005 * sin($dr * (2 * $Mpr + $M));
		$deltat = ($T < -11) ? 0.001 + 0.000839 * $T + 0.0002261 * $T2 - 0.00000845 * $T3 - 0.000000081 * $T * $T3 : -0.000278 + 0.000265 * $T + 0.000262 * $T2;
		return (int)floor($jd1 + $C1 - $deltat + 0.5 + $tz / 24);
	}

	function season_theme_sun_longitude($jdn, $tz = 7)
	{
		$T = ($jdn - 0.5 - $tz / 24 - 2451545.0) / 36525; $T2 = $T * $T; $dr = M_PI / 180;
		$M = 357.52910 + 35999.05030 * $T - 0.0001559 * $T2 - 0.00000048 * $T * $T2;
		$L0 = 280.46645 + 36000.76983 * $T + 0.0003032 * $T2;
		$DL = (1.914600 - 0.004817 * $T - 0.000014 * $T2) * sin($dr * $M) + (0.019993 - 0.000101 * $T) * sin($dr * 2 * $M) + 0.000290 * sin($dr * 3 * $M);
		$L = ($L0 + $DL) * $dr;
		$L -= M_PI * 2 * floor($L / (M_PI * 2));
		return (int)floor($L / M_PI * 6);
	}

	function season_theme_lunar_month11($year, $tz = 7)
	{
		$k = (int)floor((season_theme_jd(31, 12, $year) - 2415021) / 29.530588853);
		$nm = season_theme_new_moon_day($k, $tz);
		return season_theme_sun_longitude($nm, $tz) >= 9 ? season_theme_new_moon_day($k - 1, $tz) : $nm;
	}

	function season_theme_leap_month_offset($a11, $tz = 7)
	{
		$k = (int)floor(($a11 - 2415021.076998695) / 29.530588853 + 0.5);
		$i = 1; $arc = season_theme_sun_longitude(season_theme_new_moon_day($k + $i, $tz), $tz);
		do { $last = $arc; $i++; $arc = season_theme_sun_longitude(season_theme_new_moon_day($k + $i, $tz), $tz); }
		while($arc != $last && $i < 14);
		return $i - 1;
	}

	/* Mùng 1 Tết Nguyên Đán (dương lịch, Y-m-d) của năm $year. */
	function season_theme_tet_date($year)
	{
		$year = (int)$year;
		if($year < 1900 || $year > 2199) return null;
		$a11 = season_theme_lunar_month11($year - 1);
		$b11 = season_theme_lunar_month11($year);
		$k = (int)floor(0.5 + ($a11 - 2415021.076998695) / 29.530588853);
		$off = 2;
		if($b11 - $a11 > 365 && $off >= season_theme_leap_month_offset($a11)) $off++;
		return season_theme_jd_to_date(season_theme_new_moon_day($k + $off));
	}

	function season_theme_normalize_mode($mode)
	{
		$mode = is_string($mode) ? strtolower(trim($mode)) : '';
		return array_key_exists($mode, season_theme_modes()) ? $mode : 'default';
	}

	function season_theme_date($date = null)
	{
		if($date instanceof DateTimeInterface) return $date->format('Y-m-d');
		if(is_string($date) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return $date;
		return date('Y-m-d');
	}

	/* Khoảng Tết của năm: từ 15/01 đến Rằm tháng Giêng (mùng 1 + 14 ngày). */
	function season_theme_tet_window($year)
	{
		$year = (int)$year;
		$tet = season_theme_tet_date($year);
		if($tet === null) return null;
		$end = date('Y-m-d', strtotime($tet.' +14 days'));
		return array('start' => sprintf('%04d-01-15', $year), 'tet' => $tet, 'end' => $end);
	}

	function season_theme_auto($date = null)
	{
		$date = season_theme_date($date);
		$md = substr($date, 5);
		if($md >= '12-01' && $md <= '12-31') return 'noel';
		$window = season_theme_tet_window(substr($date, 0, 4));
		if($window && $date >= $window['start'] && $date <= $window['end']) return 'tet';
		return 'default';
	}

	function season_theme_resolve($mode, $date = null)
	{
		$mode = season_theme_normalize_mode($mode);
		return ($mode === 'auto') ? season_theme_auto($date) : $mode;
	}

	/* Theme đang áp dụng. Admin đã đăng nhập có thể xem trước bằng ?season=noel|tet|default. */
	function season_theme_active($optsetting, $date = null)
	{
		global $login_admin;
		$mode = (is_array($optsetting) && isset($optsetting['theme_mua'])) ? $optsetting['theme_mua'] : 'default';
		$active = season_theme_resolve($mode, $date);
		$isAdmin = !empty($login_admin) && !empty($_SESSION[$login_admin]['active']);
		if($isAdmin && isset($_GET['season']) && is_string($_GET['season']))
		{
			$preview = season_theme_normalize_mode($_GET['season']);
			if($preview !== 'auto') $active = $preview;
		}
		return $active;
	}

	function season_theme_body_class($active)
	{
		return ($active === 'noel' || $active === 'tet') ? 'season-on season-'.$active : 'season-off';
	}

	/* $prefix: đường dẫn tới thư mục gốc site ('' cho trang ngoài, '../' cho admin). */
	function season_theme_head($active, $prefix = '', $context = 'site')
	{
		if($active !== 'noel' && $active !== 'tet') return '';
		$root = dirname(__DIR__).'/assets/season/';
		$v = @filemtime($root.'season.css').'-'.@filemtime($root.'season.js');
		$cfg = array('theme' => $active, 'context' => ($context === 'admin') ? 'admin' : 'site');
		return '<link href="'.$prefix.'assets/season/season.css?v='.$v.'" rel="stylesheet">'."\n"
			.'<script>window.SEASON_THEME='.json_encode($cfg).';</script>'."\n"
			.'<script src="'.$prefix.'assets/season/season.js?v='.$v.'" defer></script>'."\n";
	}
}
