<?php
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require SOURCES.'xangdau/loc.php';

function xd_loc_date_filter_check($condition, $message)
{
	if(!$condition) throw new RuntimeException($message);
}

list($where, $params) = xd_loc_invoice_detail_scope('teacher-1', '', '2026-10-01', '2026-10-30');
xd_loc_date_filter_check(
	$where === 'gv_key = ? and da_quyettoan = 0 and ngay_hoa_don >= ? and ngay_hoa_don <= ?',
	'Detail invoice query must constrain both ends of the selected date range.'
);
xd_loc_date_filter_check(
	$params === array('teacher-1', '2026-10-01', '2026-10-30'),
	'Detail invoice query parameters must preserve the selected teacher and dates.'
);

list($where, $params) = xd_loc_invoice_detail_scope('teacher-2', 'K10', '2026-10-01', '');
xd_loc_date_filter_check(
	$where === 'gv_key = ? and da_quyettoan = 0 and ky = ? and ngay_hoa_don >= ?'
		&& $params === array('teacher-2', 'K10', '2026-10-01'),
	'Detail invoice query must combine course-cycle and partial date filters.'
);

echo "PASS XD payment detail respects selected invoice date filters\n";
