<?php
	session_start();
	define('LIBRARIES','../../libraries/');
	define('SOURCES','../sources/');
	define('THUMBS','thumbs');

    require_once LIBRARIES."config.php";
    require_once LIBRARIES.'autoload.php';
    new AutoLoad();
    require_once LIBRARIES.'admin_csrf.php';
    $d = new PDODb($config['database']);
    $func = new Functions($d);
    $cache = new FileCache($d);

    if($func->check_login()==false) { die(); }
    admin_csrf_ajax_guard();

    /* Bảng được phép thao tác qua ajax_status/ajax_stt/ajax_copy */
    function admin_ajax_table_allowed($table, $allowed)
    {
        if(!in_array($table, $allowed, true))
        {
            http_response_code(400);
            exit('Invalid table');
        }
        return $table;
    }
    function admin_ajax_list_tables()
    {
        return array('product', 'product_list', 'product_cat', 'product_item', 'product_sub', 'product_brand', 'product_size', 'product_mau',
            'news', 'news_list', 'news_cat', 'news_item', 'news_sub', 'tags', 'photo', 'gallery',
            'city', 'district', 'wards', 'street', 'user', 'permission_group', 'member', 'contact', 'pushonesignal', 'order', 'newsletter', 'excel');
    }
?>