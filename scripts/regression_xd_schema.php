<?php
if(PHP_SAPI!=='cli'||($argv[1]??'')!=='--local-db')exit("Usage: php scripts/regression_xd_schema.php --local-db\n");
define('LIBRARIES',dirname(__DIR__).'/libraries/');define('SOURCES',dirname(__DIR__).'/admin/sources/');
$_SERVER['SERVER_NAME']='localhost';require LIBRARIES.'config.php';require LIBRARIES.'autoload.php';new AutoLoad();$d=new PDODb($config['database']);
require SOURCES.'xangdau/schema.php';
function xd_schema_test($condition,$message){if(!$condition){fwrite(STDERR,"FAIL: $message\n");exit(1);}}
function xd_schema_invoice_index(){global $d;return $d->rawQuery("select column_name as col from information_schema.statistics where table_schema=database() and table_name='table_xd_hoadon' and index_name='uniq_xd_hoadon_ma_ngay_gv' order by seq_in_index");}

// Uppercase information_schema labels (MySQL 8) must not make the guard re-run a MariaDB-only ALTER on every page load.
try{xd_ensure_invoice_unique_key();}catch(Throwable $e){xd_schema_test(false,'Invoice unique key guard crashed: '.$e->getMessage());}
xd_schema_test(array_column(xd_schema_invoice_index(),'col')===array('ma_hoa_don','ngay_hoa_don','gv_key'),'Invoice unique key missing after guard');
try{xd_ensure_invoice_unique_key();}catch(Throwable $e){xd_schema_test(false,'Second guard run crashed: '.$e->getMessage());}
echo "PASS xd_schema\n";
