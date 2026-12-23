<?php
define('SOURCES',1); define('LIBRARIES', __DIR__.'/../libraries/');
require LIBRARIES.'PHPExcel.php';
foreach(glob(__DIR__.'/*.xlsx') as $f){
  $r=PHPExcel_IOFactory::createReader('Excel2007'); $r->setReadDataOnly(true);
  $x=$r->load($f); echo "===== ".basename($f)." sheets=".implode('|',$x->getSheetNames())."\n";
  $s=$x->getSheet(0); $hr=$s->getHighestDataRow(); $hc=PHPExcel_Cell::columnIndexFromString($s->getHighestColumn());
  echo "rows=$hr cols=$hc\n";
  for($row=1;$row<=min(5,$hr);$row++){ $v=[]; for($c=0;$c<$hc;$c++){ $v[]=str_replace("\n",' ',(string)$s->getCellByColumnAndRow($c,$row)->getValue()); } echo "R$row: ".implode(' ¦ ',$v)."\n"; }
}
