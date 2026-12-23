<?php
require __DIR__.'/../libraries/PHPExcel.php';
foreach(glob(__DIR__.'/*.xlsx') as $f){
  $r=PHPExcel_IOFactory::createReader('Excel2007'); $r->setReadDataOnly(true);
  $s=$r->load($f)->getSheetByName('Thông tin'); echo "== ".basename($f)."\n";
  foreach($s->toArray(null,false,false,false) as $row){ $row=array_filter($row,function($x){return $x!==null&&$x!=='';}); if($row) echo '  '.implode(' | ',$row)."\n"; }
}
