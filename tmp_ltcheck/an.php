<?php
define('SOURCES',1); define('LIBRARIES', __DIR__.'/../libraries/');
require LIBRARIES.'PHPExcel.php';
$out=[];
foreach(glob(__DIR__.'/*.xlsx') as $f){
  $r=PHPExcel_IOFactory::createReader('Excel2007'); $r->setReadDataOnly(true);
  $s=$r->load($f)->getSheet(0); $hr=$s->getHighestDataRow(); $hc=PHPExcel_Cell::columnIndexFromString($s->getHighestColumn());
  $rows=[];
  for($i=3;$i<=$hr;$i++){ $v=[]; for($c=0;$c<$hc;$c++) $v[]=$s->getCellByColumnAndRow($c,$i)->getValue(); if(trim((string)$v[1])==='') { $rows[]=['blank'=>$i,'v'=>$v]; continue;} $rows[]=$v; }
  $out[basename($f,'.xlsx')]=['hc'=>$hc,'rows'=>$rows];
}
echo json_encode($out, JSON_UNESCAPED_UNICODE);
