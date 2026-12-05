<?php
if(PHP_SAPI !== 'cli') { http_response_code(403); exit('CLI only'); }
if(($argv[1] ?? '') !== '--local-db') exit("Usage: php scripts/regression_update8.php --local-db [samples-directory] [--payments-only]\n");
define('LIBRARIES', dirname(__DIR__).'/libraries/');
define('SOURCES', dirname(__DIR__).'/admin/sources/');
require LIBRARIES.'config.php';
require LIBRARIES.'autoload.php';
new AutoLoad();
$d = new PDODb($config['database']);
require SOURCES.'daotao/config_daotao.php';
require SOURCES.'daotao/helpers.php';
require SOURCES.'daotao/schema.php';
require SOURCES.'daotao/excel_open.php';
require SOURCES.'daotao/export.php';
require SOURCES.'daotao/khoa.php';
require SOURCES.'daotao/hocvien.php';
require SOURCES.'daotao/dat.php';
require SOURCES.'daotao/taichinh.php';
require SOURCES.'daotao/sathach.php';
require SOURCES.'xangdau/daotao_sync.php';

function dt_backup_tables($tables, $tag) { return 'test-no-backup'; }
function dt_audit($action, $entity, $affected, $detail) {}
function dt_can($section,$action='view') { return !empty($GLOBALS['u8_dat_edit']); }
class Update8Notice extends RuntimeException
{
    public $success;
    public function __construct($message, $success) { parent::__construct($message); $this->success=$success; }
}
class Update8Functions
{
    public function pagination($total,$perPage,$page,$url) { return ''; }
    public function transfer($message, $url, $success=true) { throw new Update8Notice($message,$success); }
    public function redirect($url) { throw new Update8Notice($url,true); }
}
function dt_import_notice($message,$url,$success=true) { throw new Update8Notice($message,$success); }
function u8_check($ok,$message) { if(!$ok) throw new RuntimeException($message); }
function u8_query($sql,$params=array())
{
    global $d;
    $result=$d->rawQuery($sql,$params);
    if($d->getLastErrorCode()!=='00000') throw new RuntimeException('SQL failure: '.json_encode($d->getLastError()));
    return $result;
}
function u8_action($callback,$expected=true)
{
    try { $callback(); throw new RuntimeException('Missing action outcome'); }
    catch(Update8Notice $notice) { u8_check($notice->success===$expected,$notice->getMessage()); }
}
set_exception_handler(function($error) { fwrite(STDERR, $error->getMessage()."\n".$error->getTraceAsString()."\n"); exit(1); });
$func=new Update8Functions();
$login_admin='update8_test';
$tag='U8-REG-'.bin2hex(random_bytes(4));
$_SESSION=array($login_admin=>array('username'=>$tag),'dt_finance_csrf'=>'test','xd_dat_csrf'=>'test');
$courseIds=array(); $studentIds=array(); $periodIds=array();
$samples=$argv[2] ?? '/tmp/update8';
dt_ensure_tables();
dt_ensure_update8_schema();
try
{
    foreach(array('B1','CE','A1') as $hang)
    {
        u8_query('insert into #_dt_khoa (ma_khoa,ten_khoa,hang,he_daotao) values (?,?,?,?)',array($tag.'-'.$hang,$tag,$hang,$hang==='CE'?'DAT':'CK'));
        $courseIds[$hang]=(int)$d->getLastInsertId();
        for($index=1;$index<=2;$index++)
        {
            $cccd=substr(hash('sha256',$tag.$hang.$index),0,11);
            $cccd='99'.substr(preg_replace('/\D/','', $cccd).'1234567890',0,10);
            u8_query('insert into #_dt_hocvien (id_khoa,ma_hv,cccd,hoten,hang,hoc_phi_da_dong,hoc_phi_con_thieu) values (?,?,?,?,?,?,?)',array($courseIds[$hang],$tag.'-'.$index,$cccd,$tag.' '.$hang.' '.$index,$hang,12000000,3000000));
            $studentIds[$hang][$index]=(int)$d->getLastInsertId();
        }
    }
    $bc=$courseIds['B1']; $ids=$studentIds['B1'];
    $_POST=array('id_khoa'=>$bc,'csrf'=>'test','loai'=>'tam_ung','ngay'=>'2026-10-24','request_key'=>bin2hex(random_bytes(16)),'ids'=>array_values($ids),'gia_xang_tu'=>'','gia_dau_tu'=>'');
    u8_action('dt_finance_save',false);
    $_POST['gia_xang_tu']='20000'; $_POST['gia_dau_tu']='18000';
    foreach(array('-1', 'abc', '1.5') as $invalidAdvance)
    {
        $_POST['so_tien_tu']=array_fill_keys(array_values($ids),$invalidAdvance);
        u8_action('dt_finance_save',false);
    }
    u8_check(count(u8_query('select id from #_dt_taichinh where id_hocvien in (?,?)',array_values($ids)))===0,'Invalid CK advance amounts / missing X1 must not be saved');
    $formulaStudent=$d->rawQueryOne('select h.*,k.he_daotao as he_khoa from #_dt_hocvien h inner join #_dt_khoa k on k.id=h.id_khoa where h.id=?',array($ids[1]));
    $expectAdvance=dt_tc_group($formulaStudent)==='CK' ? (int)round(20000*(2*10+770*0.14+40*0.14)) : (int)round(20000*(770*0.14+40*0.14));
    u8_check(dt_tc_advance_formula($formulaStudent,dt_tc_config(),20000,18000)===$expectAdvance,'Advance formula must be fixed-km fuel (+ CK yard) at X1/D1');
    $_POST['so_tien_tu']=array_fill_keys(array_values($ids),'500000');
    u8_action('dt_finance_save');
    $advances=u8_query('select so_tien,tien_luong,tien_nhien_lieu,gia_xang,gia_dau from #_dt_taichinh where id_hocvien in (?,?)',array_values($ids));
    u8_check(count($advances)===2 && (int)$advances[0]['so_tien']===500000 && (int)$advances[0]['tien_luong']===0 && (int)$advances[0]['gia_xang']===20000 && (int)$advances[0]['gia_dau']===18000,'Advance before DAT must store the amount and X1/D1 fuel prices');
    u8_action('dt_finance_save',false);
    u8_check(count(u8_query('select id from #_dt_taichinh where id_hocvien in (?,?)',array_values($ids)))===2,'Repeated advance must not duplicate');
    $_POST=array('id_khoa'=>$bc,'csrf'=>'test','loai'=>'thanh_toan','ngay'=>'2026-11-24','request_key'=>bin2hex(random_bytes(16)),'ids'=>array_values($ids),'gia_xang'=>'24000','luong_hinh'=>'100000','khau_hao'=>'50000');
    u8_action('dt_finance_save',false);
    u8_check(count(u8_query("select id from #_dt_taichinh where loai='thanh_toan' and id_hocvien in (?,?)",array_values($ids)))===0,'Graduation payment must wait for DAT');
    $firstStudent=$d->rawQueryOne('select * from #_dt_hocvien where id=?',array($ids[1]));
    foreach(array(array(1,40,1,0),array(19,800,0,2)) as $index=>$session)
        u8_query('insert into #_dt_dat_phien (id_khoa,cccd,ma_hv,ma_phien,gio_thuchanh,km,la_xe_tudong,gio_dem) values (?,?,?,?,?,?,?,?)',array($bc,$firstStudent['cccd'],$firstStudent['ma_hv'],$tag.'-DAT-'.$index,$session[0],$session[1],$session[2],$session[3]));
    $secondStudent=$d->rawQueryOne('select * from #_dt_hocvien where id=?',array($ids[2]));
    u8_query('insert into #_dt_dat_override (id_khoa,cccd,dat) values (?,?,1)',array($bc,$secondStudent['cccd']));
    $_POST['gia_xang']=''; u8_action('dt_finance_save',false);
    $_POST['gia_xang']='24000'; $_POST['request_key']=bin2hex(random_bytes(16));
    u8_action('dt_finance_save');
    $payments=u8_query("select id_hocvien,so_tien,tien_luong,tien_nhien_lieu,gia_xang,chi_tiet from #_dt_taichinh where id_hocvien in (?,?) and loai='thanh_toan' order by id_hocvien",array_values($ids));
    // X=(20000+24000)/2=22000; lương = hình 100000 (nhập tay) + A 2500×770 km + B 2300×40 km + khấu hao 50000; NL xe 7 chỗ = 22000×(2×10 + 770×0,14 + 40×0,14)
    u8_check(count($payments)===2 && (int)$payments[0]['tien_luong']===2167000 && (int)$payments[0]['tien_nhien_lieu']===2934800 && (int)$payments[0]['so_tien']===4601800,'B số sàn CK payment formula mismatch: '.json_encode($payments[0]));
    u8_check((int)$payments[1]['tien_luong']===2167000 && (int)$payments[1]['so_tien']===4601800 && (int)$payments[1]['gia_xang']===24000,'Second student (DAT override, no DAT hours) must still get fixed-km salary and fuel minus advance: '.json_encode($payments[1]));
    $detail=json_decode($payments[0]['chi_tiet'],true);
    u8_check($detail['gia_xang_bq']===22000 && $detail['tam_ung_tru']===500000 && $detail['nhien_lieu_con_lai']===2434800,'Stored payment detail must keep the average price and fuel after advance');
    $_POST['request_key']=bin2hex(random_bytes(16)); u8_action('dt_finance_save',false);
    $_POST['ids']=array($studentIds['CE'][1]); u8_action('dt_finance_save',false);
    echo "PASS finance: advance before DAT with fuel prices, DAT gate, fixed-km salary, fuel by average price minus advance, duplicates and cross-course rejection\n";
    $config=dt_tc_defaults(); $config['bt_B11_thue_xe']=700000; $config['bt_B11_nhien_lieu']=300000; $config['bt_B11_luong']=900000; $config['luong_E']=3300; $config['luong_C1']=3000;
    u8_check(dt_tc_bt_advance(array('hang'=>'B11'),$config)===1000000,'BT advance must default to rental + fuel per rank');
    $bt=dt_tc_calc(array('hang'=>'B11','he_daotao'=>'BT','hoten'=>'BT'),array('a'=>12,'c'=>12,'d'=>0),$config,array('gia_xang'=>24000),400000);
    u8_check($bt['nhom']==='BT' && $bt['tong_luong']===900000 && $bt['tong_nhien_lieu']===0 && $bt['thuc_chi']===900000,'BT payment must use fixed salary and not deduct the tracked advance');
    $c1=dt_tc_calc(array('hang'=>'C1','he_daotao'=>'GTT'),array('a'=>24,'c'=>1,'d'=>23),$config,array('gia_xang'=>20000,'gia_dau'=>20000,'gia_dau_tu'=>18000),0);
    u8_check($c1['nhom']==='DAT' && $c1['tong_luong']===3000*795+2300*30 && $c1['tong_nhien_lieu']===(int)round(19000*795*0.14)+(int)round(20000*30*0.14),'C1 DAT must use diesel for manual km, petrol for auto km and no yard fuel');
    $ceCalc=dt_tc_calc(array('hang'=>'CE','he_daotao'=>'CK'),array('a'=>6,'c'=>0,'d'=>6),$config,array('gia_dau'=>20000),0);
    u8_check($ceCalc['tong_luong']===3300*210 && $ceCalc['tong_nhien_lieu']===(int)round(20000*210*0.14) && count($ceCalc['lines'])===1,'CE must use E × 210 km and 210 km diesel only');
    echo "PASS finance formulas: BT fixed salary, C1 diesel/petrol split, CE rate E\n";
    $syncStudent=$d->rawQueryOne('select * from #_dt_hocvien where id=?',array($ids[2]));
    $syncTeacher=$tag.' BT teacher';
    u8_query('update #_dt_hocvien set he_daotao=?,gv_hoten=?,gv_key=? where id=?',array('BT',$syncTeacher,dt_gv_key($syncTeacher),$syncStudent['id']));
    $ce=$d->rawQueryOne('select * from #_dt_hocvien where id=?',array($studentIds['CE'][1]));
        $ceTeacher=$tag.' CE teacher';u8_query('update #_dt_hocvien set gv_hoten=?,gv_key=? where id=?',array($ceTeacher,dt_gv_key($ceTeacher),$ce['id']));$ce['gv_hoten']=$ceTeacher;
    u8_check(dt_finance_eligible($ce,'tam_ung') && !dt_finance_eligible($ce,'thanh_toan'),'CE without DAT may receive an advance but not the graduation payment');
    u8_query('insert into #_dt_dat_override (id_khoa,cccd,dat) values (?,?,1)',array($ce['id_khoa'],$ce['cccd']));
    u8_check(dt_finance_eligible($ce,'thanh_toan'),'CE manual DAT must be payable');
    $_POST=array('id_khoa'=>$courseIds['CE'],'csrf'=>'test','loai'=>'thanh_toan','ngay'=>'2026-10-24','request_key'=>bin2hex(random_bytes(16)),'ids'=>array_values($studentIds['CE']),'gia_dau'=>'20000');
    u8_action('dt_finance_save',false);
    u8_check(count(u8_query('select id from #_dt_taichinh where id_hocvien in (?,?)',array_values($studentIds['CE'])))===0,'Invalid selected CE must roll back earlier valid student');
    echo "PASS finance atomic rollback for mixed CE eligibility\n";
    $student=$d->rawQueryOne('select * from #_dt_hocvien where id=?',array($ids[1]));
    u8_query("insert into #_xd_hocvien (ho_ten,cccd,khoa,nhom,ngay_thanh_toan,so_tien_thanh_toan,id_bangke) values (?,?,'old','BT',null,0,0)",array($tag,$student['cccd']));
    $u8_dat_edit=true;$_REQUEST=array('id_khoa'=>$bc);dt_dat_list();$sync=$module_sync_result;
    u8_check($sync['ok'],'DAT sync failed '.json_encode($sync,JSON_UNESCAPED_UNICODE).' DB='.json_encode($d->getLastError(),JSON_UNESCAPED_UNICODE));
    $fuel=$d->rawQueryOne('select * from #_xd_hocvien where cccd=?',array($student['cccd']));
    u8_check($sync['xd_added']===1 && $sync['xd_course_updated']===1,'Sync should add a new student and correct the existing course code');
    u8_check($fuel['ho_ten']===$tag && $fuel['nhom']==='BT' && $fuel['khoa']===$tag.'-B1','Existing DAT student should receive the actual course code');
    $btFuel=$d->rawQueryOne('select * from #_xd_hocvien where cccd=?',array($syncStudent['cccd']));
    u8_check($sync['xd_added']===1 && $btFuel['khoa']===$tag.'-B1' && $btFuel['nhom']==='BT' && $btFuel['gv_hoten']===$syncTeacher && $btFuel['gv_key']===dt_gv_key($syncTeacher),'Opening the DAT course must sync passing students using the real course code and preserve BT/teacher data');
    u8_check($btFuel['ngay_thanh_toan']===null && (int)$btFuel['so_tien_thanh_toan']===0 && (int)$btFuel['id_bangke']===0,'New DAT sync must start unpaid and outside a payment batch');
    $u8_dat_edit=false;dt_dat_list();u8_check($module_sync_result===null,'View-only DAT user must not trigger synchronization');$u8_dat_edit=true;
    echo "PASS B1 BT sync uses course/teacher and starts unpaid\n";
    $newSyncIndex=0;
    foreach(array('B1','B11','C1') as $repairRank)
    {
        u8_query('update #_dt_hocvien set hang=? where id=?',array($repairRank,$syncStudent['id']));
        foreach(array('BT'=>'BT','Bổ túc'=>'BT','CK'=>'CK',' Chính khóa '=>'CK') as $repairSystem=>$expectedGroup)
        {
            u8_query('update #_dt_hocvien set he_daotao=? where id=?',array($repairSystem,$syncStudent['id']));
            foreach(array(false,true) as $paidRepair)
            {
                u8_query("update #_xd_hocvien set nhom='DAT',ngay_thanh_toan=?,so_tien_thanh_toan=?,id_bangke=?,quan_ly_duyet=?,ke_toan_kiem_tra=? where id=?",
                    array($paidRepair?'2026-10-24':null,$paidRepair?1234567:0,$paidRepair?42:0,$paidRepair?1:0,$paidRepair?1:0,$btFuel['id']));
                $beforeRepair=$d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']));
                $repair=xd_sync_training_students($bc);
                $afterRepair=$d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']));
                $expectedRepair=$beforeRepair;$expectedRepair['nhom']=$expectedGroup;
                u8_check($repair['ok'] && $repair['xd_group_updated']===1 &&
                    $repair['xd_group_updated_'.strtolower($expectedGroup)]===1 && $afterRepair===$expectedRepair,
                    'Legacy '.$repairRank.' '.$repairSystem.' repair changed history or failed');
                u8_check(strpos(xd_sync_training_notice($repair),'DAT → '.$expectedGroup.' cho 1')!==false,'Missing group-repair notice');
                $repeatRepair=xd_sync_training_students($bc);
                u8_check($repeatRepair['ok'] && $repeatRepair['xd_group_updated']===0 &&
                    $d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']))===$afterRepair,'Repeated legacy repair was not idempotent');
            }
            $newSyncIndex++;
            $newIdentity='98'.substr(preg_replace('/\D/','',hash('sha256',$tag.'-new-'.$newSyncIndex)).'1234567890',0,10);
            u8_check(!u8_query('select id from #_dt_hocvien where cccd=?',array($newIdentity)) &&
                !u8_query('select id from #_xd_hocvien where cccd=?',array($newIdentity)),'New fixture identity collides with existing data');
            u8_query('insert into #_dt_hocvien (id_khoa,ma_hv,cccd,hoten,hang,he_daotao) values (?,?,?,?,?,?)',
                array($bc,$tag.'-NEW-'.$newSyncIndex,$newIdentity,$tag.' new '.$newSyncIndex,$repairRank,$repairSystem));
            $newTrainingId=(int)$d->getLastInsertId();
            $newNotPassed=xd_sync_training_students($bc,$newIdentity);
            u8_check($newNotPassed['ok'] && $newNotPassed['not_passed']===1 && $newNotPassed['xd_added']===0 &&
                !u8_query('select id from #_xd_hocvien where cccd=?',array($newIdentity)),
                'New BT/CK student must not bypass DAT qualification');
            u8_query('insert into #_dt_dat_override (id_khoa,cccd,dat) values (?,?,1)',array($bc,$newIdentity));
            $newSync=xd_sync_training_students($bc,$newIdentity);
            $newFuel=$d->rawQueryOne('select * from #_xd_hocvien where cccd=?',array($newIdentity));
            u8_check($newSync['ok'] && $newSync['xd_added']===1 && $newFuel['nhom']===$expectedGroup &&
                (int)$newFuel['thu_tu_file']===$newTrainingId && $newFuel['ngay_thanh_toan']===null &&
                (float)$newFuel['so_tien_thanh_toan']===0.0 && (int)$newFuel['id_bangke']===0,
                'New '.$repairRank.' '.$repairSystem.' must retain system and start unpaid');
        }
    }
    u8_query("update #_dt_hocvien set hang='B1' where id=?",array($syncStudent['id']));
    foreach(array('BT','CK') as $excludedSystem)
    {
        u8_query('update #_dt_hocvien set he_daotao=? where id=?',array($excludedSystem,$syncStudent['id']));
        foreach(array(
            array('DAT','independent-import',(int)$syncStudent['id']),
            array('DAT','Đồng bộ DAT',(int)$syncStudent['id']+1000000),
            array('CK','Đồng bộ DAT',(int)$syncStudent['id']),
            array('BT','Đồng bộ DAT',(int)$syncStudent['id'])
        ) as $excludedRepair)
        {
            u8_query('update #_xd_hocvien set nhom=?,user_tao=?,thu_tu_file=? where id=?',array_merge($excludedRepair,array($btFuel['id'])));
            $excludedBefore=$d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']));
            $excludedResult=xd_sync_training_students($bc);
            u8_check($excludedResult['ok'] && $excludedResult['xd_group_updated']===0 &&
                $d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']))===$excludedBefore,'Legacy repair overwrote an independent/manual group or mismatched link');
        }
    }
    u8_query("update #_dt_hocvien set he_daotao='' where id=?",array($syncStudent['id']));
    foreach(array('BT'=>'BT','CK'=>'CK','chinh khoa'=>'CK') as $fallbackSystem=>$fallbackGroup)
    {
        u8_query('update #_dt_khoa set he_daotao=? where id=?',array($fallbackSystem,$bc));
        u8_query("update #_xd_hocvien set nhom='DAT' where id=?",array($btFuel['id']));
        $fallbackRepair=xd_sync_training_students($bc);
        u8_check($fallbackRepair['ok'] && $fallbackRepair['xd_group_updated']===1 &&
            $d->rawQueryOne('select nhom from #_xd_hocvien where id=?',array($btFuel['id']))['nhom']===$fallbackGroup,
            'Legacy repair did not use the course system fallback');
    }
    u8_query("update #_dt_khoa set he_daotao='' where id=?",array($bc));
    foreach(array('','GTT','DAT') as $unmappedSystem)
    {
        u8_query('update #_dt_hocvien set he_daotao=? where id=?',array($unmappedSystem,$syncStudent['id']));
        u8_query("update #_xd_hocvien set nhom='DAT' where id=?",array($btFuel['id']));
        $unmappedBefore=$d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']));
        $unmapped=xd_sync_training_students($bc,$syncStudent['cccd']);
        u8_check($unmapped['ok'] && $unmapped['xd_group_updated']===0 &&
            $d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']))===$unmappedBefore,
            'Blank/unknown/DAT system must retain the existing DAT mapping');
    }
    u8_query("update #_dt_hocvien set he_daotao='CK' where id=?",array($syncStudent['id']));
    u8_query('delete from #_dt_dat_override where id_khoa=? and cccd=?',array($bc,$syncStudent['cccd']));
    $notPassed=xd_sync_training_students($bc,$syncStudent['cccd']);
    u8_check($notPassed['ok'] && $notPassed['not_passed']===1 && $notPassed['xd_group_updated']===0 &&
        $d->rawQueryOne('select * from #_xd_hocvien where id=?',array($btFuel['id']))===$unmappedBefore,
        'CK legacy repair must not bypass DAT qualification');
    u8_query('insert into #_dt_dat_override (id_khoa,cccd,dat) values (?,?,1)',array($bc,$syncStudent['cccd']));
    u8_query("update #_dt_hocvien set he_daotao='BT' where id=?",array($syncStudent['id']));
    u8_query("update #_dt_khoa set he_daotao='CK' where id=?",array($bc));
    echo "PASS new and legacy BT/CK aliases for B1/B11/C1, paid/unpaid full-row history, student/course precedence, exclusions, missing DAT and repeat sync\n";
    u8_query("update #_xd_hocvien set ho_ten=?,ngay_thanh_toan='2026-10-24',so_tien_thanh_toan=100 where id=?",array($tag.' paid',$fuel['id']));
    xd_sync_training_students($bc);
    $fuel=$d->rawQueryOne('select * from #_xd_hocvien where id=?',array($fuel['id']));
    u8_check($fuel['ho_ten']===$tag.' paid' && $fuel['khoa']===$tag.'-B1' && $fuel['ngay_thanh_toan']==='2026-10-24' && (float)$fuel['so_tien_thanh_toan']==100,'Sync may correct the course code but must preserve paid history and amount');
    u8_query("update #_dt_hocvien set he_daotao='BT' where id=?",array($studentIds['CE'][1]));
    $ceSync=xd_sync_training_students($courseIds['CE']);
    u8_check($ceSync['ok'] && $ceSync['xd_added']===1 && $ceSync['ce_added']===0,'Passed CE must enter normal XD list, not CE-only storage');
    u8_check(count(u8_query('select id from #_xd_hocvien where cccd=?',array($ce['cccd'])))===1,'CE missing from regular XD students');
    u8_check(count(u8_query('select id from #_xd_ce_hocvien where id_khoa=?',array($courseIds['CE'])))===0,'CE-only storage must not receive new DAT students');
        $ceFuel=$d->rawQueryOne('select * from #_xd_hocvien where cccd=?',array($ce['cccd']));
        u8_check($ceFuel['khoa']===$tag.'-CE' && $ceFuel['nhom']==='DAT' && $ceFuel['gv_hoten']===$ceTeacher && $ceFuel['ngay_thanh_toan']===null,'CE sync must use the real course/teacher and remain unpaid in regular XD');
    u8_query("update #_dt_hocvien set he_daotao='CK' where id=?",array($studentIds['CE'][1]));
    $ceCkSync=xd_sync_training_students($courseIds['CE']);
    u8_check($ceCkSync['ok'] && $ceCkSync['xd_group_updated']===0 &&
        $d->rawQueryOne('select * from #_xd_hocvien where id=?',array($ceFuel['id']))===$ceFuel,
        'CK mapping for B1/B11/C1 must not change the existing CE DAT policy');
    u8_query("update #_dt_hocvien set he_daotao='BT' where id=?",array($studentIds['CE'][1]));
    $_REQUEST=array('id_khoa'=>$courseIds['CE']);
    dt_finance_list();
    u8_check(count($finance_students)===2 && $finance_students[0]['nhom']==='DAT' && $finance_students[1]['nhom']==='DAT','CE is always group DAT in finance regardless of the BT system label');
    $_REQUEST=array('id_khoa'=>$courseIds['CE'],'nhom'=>'BT');
    dt_finance_list();
    u8_check(count($finance_students)===0,'Group filter must hide non-BT students');
    echo "PASS separate pipelines: DAT-qualified BT enters XD; finance groups CE as DAT and filters by group\n";
    $other=$d->rawQueryOne('select * from #_dt_hocvien where id=?',array($studentIds['A1'][1]));
    u8_query('insert into #_dt_dat_override (id_khoa,cccd,dat) values (?,?,1)',array($other['id_khoa'],$other['cccd']));
    $otherSync=xd_sync_training_students($courseIds['A1']);
    u8_check($otherSync['ok'] && $otherSync['xd_added']===1 && $otherSync['not_passed']===1,'Every rank must sync only after DAT completion');
    $other['he_khoa']='CK';
    u8_check(dt_finance_eligible($other,'tam_ung') && !dt_finance_eligible($other,'thanh_toan'),'Ranks without a payment formula may only receive advances');
    $again=xd_sync_training_students($courseIds['CE']);
    u8_check($again['ok'] && $again['xd_added']===0,'Repeated sync must not duplicate CE students');
    echo "PASS DAT: all ranks, CE in regular XD, missing DAT blocked, existing course corrected without altering payment history, repeat sync idempotent\n";
    require_once LIBRARIES.'PHPExcel.php';
    $tuitionFile=sys_get_temp_dir().'/'.$tag.'.xlsx';
    foreach(array(true,false) as $withFees)
    {
        $book=new PHPExcel(); $sheet=$book->getActiveSheet();
        $headers=array('Mã đăng ký','CCCD','Họ và tên');
        $values=array($student['ma_hv'],$student['cccd'],$student['hoten']);
        if($withFees){$headers=array_merge($headers,array('Số tiền đã đóng','Số tiền còn thiếu'));$values=array_merge($values,array(15000000,2000000));}
        foreach($headers as $column=>$value) $sheet->setCellValueByColumnAndRow($column,1,$value);
        foreach($values as $column=>$value) $sheet->setCellValueExplicitByColumnAndRow($column,2,(string)$value,PHPExcel_Cell_DataType::TYPE_STRING);
        PHPExcel_IOFactory::createWriter($book,'Excel2007')->save($tuitionFile);
        $_REQUEST=array('id_khoa'=>$bc); $_POST=array();
        $_FILES=array('file-excel'=>array('name'=>'tuition.xlsx','tmp_name'=>$tuitionFile,'error'=>0));
        u8_action('dt_hocvien_upload_excel');
        $stored=$d->rawQueryOne('select hoc_phi_da_dong,hoc_phi_con_thieu from #_dt_hocvien where id=?',array($ids[1]));
        u8_check((int)$stored['hoc_phi_da_dong']===15000000 && (int)$stored['hoc_phi_con_thieu']===2000000,'Tuition import/preservation failed');
        $book->disconnectWorksheets();
    }
    unlink($tuitionFile);
    echo "PASS tuition import and absent-column preservation\n";
    if(!in_array('--payments-only',$argv,true))
    {
    foreach(array('moto','oto','oto') as $offset=>$kind)
    {
        u8_query('insert into #_dt_sh_ky (ten,ngay,loai,nguoi_nhap) values (?,?,?,?)',array($tag.'-'.$offset,'2026-10-'.(24+$offset),$kind,$tag));
        $periodIds[]=(int)$d->getLastInsertId();
        $files=glob($samples.($kind==='moto'?'/*.xls':'/*.xlsm'));
        u8_check(count($files)>0,'Missing real sample '.$kind);
        $_REQUEST=array(); $_POST=array('id_ky'=>end($periodIds));
        $_FILES=array('file-excel'=>array('name'=>basename($files[0]),'tmp_name'=>$files[0],'error'=>0));
        u8_action('dt_sathach_upload_excel');
        $rows=u8_query('select * from #_dt_sat_hach where id_ky=?',array(end($periodIds)));
        u8_check(count($rows)>100,'Real sample rows not imported');
        u8_check($rows[0]['noi_dung_sh']!=='' && $rows[0]['diem_lt']!=='','Highlighted fields missing');
        if($kind==='moto') u8_check($rows[0]['duong']==='' && $rows[0]['mp']==='','Motorcycle must not import car-only results');
        else u8_check($rows[0]['diem_mp']!=='' && $rows[0]['diem_duong']!=='','Car highlighted MP/road missing');
        echo 'PASS real '.$kind.' sample: '.count($rows)." rows, dated period and highlighted fields\n";
    }
    $first=u8_query('select cccd from #_dt_sat_hach where id_ky=? limit 1',array($periodIds[1]));
    $attempts=u8_query('select id from #_dt_sat_hach where cccd=? and id_ky in (?,?)',array($first[0]['cccd'],$periodIds[1],$periodIds[2]));
    u8_check(count($attempts)===2,'Separate exam attempts must both survive');
    $_REQUEST=array('ngay_sh'=>'2026-10-25'); dt_sathach_list();
    u8_check(count($items)>100,'Date filter failed');
    u8_check(!dt_sathach_pass_label('Rớt sát hạch (Đạt LT, Rớt MP)'),'Failed label wrongly passed');
    echo "PASS attempts, date lookup and failed-result labels\n";
    }
}
finally
{
    if(isset($tuitionFile) && is_file($tuitionFile)) unlink($tuitionFile);
    foreach($periodIds as $id){u8_query('delete from #_dt_sat_hach where id_ky=?',array($id));u8_query('delete from #_dt_sh_ky where id=?',array($id));}
    foreach($studentIds as $group) foreach($group as $id) u8_query('delete from #_dt_taichinh where id_hocvien=?',array($id));
    foreach($courseIds as $id)
    {
        $students=u8_query('select cccd from #_dt_hocvien where id_khoa=?',array($id));
        foreach($students as $student){u8_query('delete from #_xd_hocvien where cccd=?',array($student['cccd']));u8_query('delete from #_xd_ce_hocvien where cccd=? and id_khoa=?',array($student['cccd'],$id));}
        u8_query('delete from #_dt_dat_override where id_khoa=?',array($id));
        u8_query('delete from #_dt_dat_phien where id_khoa=?',array($id));
        u8_query('delete from #_dt_hocvien where id_khoa=?',array($id));
        u8_query('delete from #_dt_khoa where id=?',array($id));
    }
    u8_query('delete from #_dt_import_log where user=?',array($tag));
    echo "Test data cleaned\n";
}