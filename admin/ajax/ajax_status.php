<?php
	include "ajax_config.php";

	if(isset($_POST['id']))
	{
		$table = (isset($_POST['table'])) ? htmlspecialchars($_POST['table']) : '';
		$id = (isset($_POST['id'])) ? htmlspecialchars($_POST['id']) : 0;
		$loai = (isset($_POST['loai'])) ? htmlspecialchars($_POST['loai']) : '';
		admin_ajax_table_allowed($table, admin_ajax_list_tables());
		if(!in_array($loai, array('hienthi', 'noibat'), true)) { http_response_code(400); exit('Invalid column'); }

		$tmp = $d->rawQueryOne("select $loai from #_$table where id = ? limit 0,1",array($id));

		if($tmp[$loai]>0) $data[$loai] = 0;
		else $data[$loai] = 1;

		$d->where('id',$id);
		$d->update($table,$data);
		$cache->DeleteCache();
	}
?>