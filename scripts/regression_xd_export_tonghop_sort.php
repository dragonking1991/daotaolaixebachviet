<?php
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require SOURCES.'xangdau/helpers.php';
require SOURCES.'xangdau/export_tonghop.php';

$names = array(
	'Bùi Anh Tuấn', 'Bùi Ngọc Sương', 'Cao Đình Bắc', 'Hoàng Danh Dũng',
	'Hoàng Quang Cường', 'Huỳnh Văn Nguyên', 'Lê Hoài Nam', 'Lê Hữu Hạnh',
	'Lê Minh Tú', 'Lê Ngọc Nhân', 'Lê Trung Cường', 'Lê Văn Lộc',
	'Lưu Phúc Kính', 'Nghiêm Hải Ngọc', 'Nguyễn Cao Dũng', 'Nguyễn Công Thành',
	'Đoàn Quang Đỉnh', 'Nguyễn Phương Đông',
);
$rows = array();
foreach($names as $name) $rows[] = array('gv_hoten' => $name, 'gv_key' => $name);

$actual = array_column(xd_sort_gv_export_rows($rows), 'gv_hoten');
$expected = array(
	'Cao Đình Bắc', 'Hoàng Quang Cường', 'Lê Trung Cường', 'Đoàn Quang Đỉnh',
	'Nguyễn Phương Đông', 'Hoàng Danh Dũng', 'Nguyễn Cao Dũng', 'Lê Hữu Hạnh',
	'Lưu Phúc Kính', 'Lê Văn Lộc', 'Lê Hoài Nam', 'Nghiêm Hải Ngọc',
	'Huỳnh Văn Nguyên', 'Lê Ngọc Nhân', 'Bùi Ngọc Sương', 'Nguyễn Công Thành',
	'Lê Minh Tú', 'Bùi Anh Tuấn',
);

if($actual !== $expected)
	throw new RuntimeException('Tổng hợp GV must use the same Vietnamese given-name ordering as the filter list.');

echo "PASS total-by-teacher Excel uses the filter list Vietnamese name order\n";
