<?php
	session_start();
	define('LIBRARIES','../libraries/');
	define('SOURCES','./sources/');
	define('TEMPLATE','./templates/');
	define('LAYOUT','layout/');
	define('THUMBS','../thumbs');
	define('WATERMARK','../watermark');

	require_once LIBRARIES."config.php";
    require_once LIBRARIES.'autoload.php';
    new AutoLoad();
    require_once LIBRARIES.'admin_csrf.php';
    require_once LIBRARIES.'import_kit.php';
    $d = new PDODb($config['database']);
    $seo = new Seo($d);
    $emailer = new Email($d);
	$func = new Functions($d);
	$cache = new FileCache($d);	
	

	/* Check HTTP */
	$func->checkHTTP($http,$config['arrayDomainSSL'],$config_base,$config_url);

	/* Config type */
	require_once LIBRARIES."config-type.php";

	/* Lang Init */
	// require_once LIBRARIES."lang/langinit.php";

	/* Setting */
	$setting = $d->rawQueryOne("select * from #_setting limit 0,1");
	$optsetting = (isset($setting['options']) && $setting['options'] != '') ? json_decode($setting['options'],true) : null;

	/* Requick */
	require_once LIBRARIES."requick.php";
	if(isset($_GET['elfinder'])){
		$elfinderCmd = isset($_REQUEST['cmd']) ? (string)$_REQUEST['cmd'] : '';
		$elfinderReadOnly = array('open', 'tree', 'parents', 'ls', 'tmb', 'size', 'dim', 'file', 'info', 'search', 'get', 'url');
		if(!$func->check_login() || (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' || !in_array($elfinderCmd, $elfinderReadOnly, true)) && !admin_csrf_valid())
		{
			http_response_code(403);
			exit;
		}
		require_once "elfinder/php/connector.minimal.php";
		exit;
	}
	
?>
<!DOCTYPE html>
<html lang="vi">
<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=edge">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<!--<link href="assets/images/nina.png" rel="shortcut icon" type="image/x-icon" />-->
	<title>Administrator - <?=$setting['tenvi']?></title>
	<!-- CSS -->
	<link href="../assets/fontawesome512/all-admin.css" rel="stylesheet">
	<link href="../assets/css/animate.min.css" rel="stylesheet">
	<link href="assets/sweetalert2/sweetalert2.css" rel="stylesheet">
	<link href="assets/select2/select2.css" rel="stylesheet">
	<link href="assets/sumoselect/sumoselect.css" rel="stylesheet">
	<link href="assets/datetimepicker/jquery.datetimepicker.css" rel="stylesheet">
	<link href="assets/daterangepicker/daterangepicker.css" rel="stylesheet">
	<link href="assets/rangeSlider/ion.rangeSlider.css" rel="stylesheet">
	<link href="assets/filer/jquery.filer.css" rel="stylesheet">
	<link href="assets/filer/jquery.filer-dragdropbox-theme.css" rel="stylesheet">
	<link href="assets/holdon/HoldOn.css" rel="stylesheet">
	<link href="assets/css/adminlte.css" rel="stylesheet">
	<link href="assets/css/adminlte-style.css" rel="stylesheet">
	<link href="assets/css/daotao-theme.css?v=<?=@filemtime(__DIR__.'/assets/css/daotao-theme.css')?>" rel="stylesheet">
	<link href="assets/css/import-kit.css?v=<?=@filemtime(__DIR__.'/assets/css/import-kit.css')?>" rel="stylesheet">
	<link href="assets/css/hoadon-theme.css" rel="stylesheet">
	<link href="assets/lucide/lucide-shim.css" rel="stylesheet">
	<link href="assets/css/admin-motion.css?v=<?=@filemtime(__DIR__.'/assets/css/admin-motion.css')?>" rel="stylesheet">
	<script src="assets/js/admin-motion.js?v=<?=@filemtime(__DIR__.'/assets/js/admin-motion.js')?>" defer></script>
	<?php require_once LIBRARIES."season_theme.php"; $seasonTheme = season_theme_active($optsetting); echo season_theme_head($seasonTheme, '../', 'admin'); ?>
	<link href="https://fonts.googleapis.com/css?family=Source+Sans+Pro:300,400,400i,700" rel="stylesheet">

	<!-- JS -->
	<script src="assets/js/jquery.min.js"></script>
	<?php if(!empty($_SESSION[$login_admin]['active'])): ?>
	<script>window.ADMIN_CSRF = <?=json_encode(array('token' => admin_csrf_token(), 'readOnly' => admin_csrf_modules()), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT)?>;</script>
	<script src="assets/js/admin-csrf.js?v=<?=@filemtime(__DIR__.'/assets/js/admin-csrf.js')?>"></script>
	<?php endif; ?>
	<script src="assets/js/moment.min.js"></script>
	<script src="assets/sweetalert2/sweetalert2.js"></script>
	<script src="assets/select2/select2.full.js"></script>
	<script src="assets/sumoselect/jquery.sumoselect.js"></script>
	<script src="assets/datetimepicker/php-date-formatter.min.js"></script>
	<script src="assets/datetimepicker/jquery.mousewheel.js"></script>
	<script src="assets/datetimepicker/jquery.datetimepicker.js"></script>
	<script src="assets/daterangepicker/daterangepicker.js"></script>
	<script src="assets/rangeSlider/ion.rangeSlider.js"></script>
	<script src="assets/js/priceFormat.js"></script>
	<script src="assets/jscolor/jscolor.js"></script>
	<script src="assets/filer/jquery.filer.js"></script>
	<script src="assets/holdon/HoldOn.js"></script>
	<script src="assets/sortable/Sortable.js"></script>
	<script src="assets/js/bootstrap.bundle.js"></script>
	<script src="assets/js/adminlte.js"></script>
	<script src="assets/js/daotao.js?v=<?=@filemtime(__DIR__.'/assets/js/daotao.js')?>"></script>
	<script src="assets/js/admin-bulk-bar.js?v=<?=@filemtime(__DIR__.'/assets/js/admin-bulk-bar.js')?>"></script>
	<script src="assets/js/course-select.js?v=<?=filemtime(__DIR__.'/assets/js/course-select.js')?>"></script>
	<script>window.IK_MAX_UPLOAD = <?=(int)ik_upload_limit_bytes()?>;</script>
	<script src="assets/js/daotao-import.js?v=<?=@filemtime(__DIR__.'/assets/js/daotao-import.js')?>"></script>
	<script src="assets/js/import-kit.js?v=<?=@filemtime(__DIR__.'/assets/js/import-kit.js')?>"></script>
	<script src="assets/lucide/lucide.min.js"></script>
	<script src="assets/lucide/lucide-shim.js"></script>
	<!-- Ckeditor - Elfinder -->
	<script src="ckeditor/ckeditor.js"></script>
	<script type="text/javascript">
		CKEDITOR.editorConfig = function( config ) {
			/* Config General */
			config.language = 'vi';
			config.skin = 'moono-lisa';
			config.width = 'auto';
			config.height = 620;

			/* Allow element */
			config.allowedContent = true;

			/* Entities */
			config.entities = false;
			config.entities_latin = false;
			config.entities_greek = false;
			config.basicEntities = false;

			/* Config CSS */
			config.contentsCss =
			[
				'<?=$config_base?>/admin/ckeditor/contents.css'
			];
			//config.font_names = 'LamarPen;' + 'KUNSTLER;' + 'INFROMAN;'+ config.font_names;

			/* All Plugins */
			config.extraPlugins = 'texttransform,copyformatting,html5video,html5audio,flash,youtube,wordcount,tableresize,widget,lineutils,clipboard,dialog,dialogui,widgetselection,lineheight,video,videodetector';

			/* Config Lineheight */
			config.line_height = '1;1.1;1.2;1.3;1.4;1.5;2;2.5;3;3.5;4;4.5;5';

			/* Config Word */
			config.pasteFromWordRemoveFontStyles = false;
			config.pasteFromWordRemoveStyles = false;

			/* Config ELFinder */
			config.filebrowserBrowseUrl = 'elfinder/index.php';

			/* Config ToolBar */
			config.toolbar = [
				{ name: 'document', items: [ 'Source', '-', 'NewPage', 'Preview', 'Print', '-', 'Templates' ] },
				{ name: 'clipboard', items: [ 'Cut', 'Copy', 'Paste', 'PasteText', 'PasteFromWord', 'PasteFromExcel', '-', 'Undo', 'Redo' ] },
				{ name: 'editing', items: [ 'Find', 'Replace', '-', 'SelectAll', '-', 'Scayt' ] },
				{ name: 'forms', items: [ 'Form', 'Checkbox', 'Radio', 'TextField', 'Textarea', 'Select', 'Button', 'ImageButton', 'HiddenField' ] },
				'/',
				{ name: 'basicstyles', items: [ 'Bold', 'Italic', 'Underline', 'Strike', 'Subscript', 'Superscript', '-', 'CopyFormatting', 'RemoveFormat' ] },
				{ name: 'texttransform', items: [ 'TransformTextToUppercase', 'TransformTextToLowercase', 'TransformTextCapitalize', 'TransformTextSwitcher' ] },
				{ name: 'paragraph', items: [ 'NumberedList', 'BulletedList', '-', 'Outdent', 'Indent', '-', 'Blockquote', 'CreateDiv', '-', 'JustifyLeft', 'JustifyCenter', 'JustifyRight', 'JustifyBlock', '-', 'BidiLtr', 'BidiRtl', 'Language' ] },
				{ name: 'links', items: [ 'Link', 'Unlink', 'Anchor' ] },
				{ name: 'insert', items: [ 'Image', 'Flash', 'Youtube', 'VideoDetector', 'Html5video', 'Video', 'Html5audio', 'Iframe', 'Table', 'HorizontalRule', 'Smiley', 'SpecialChar', 'PageBreak' ] },
				'/',
				{ name: 'styles', items: [ 'Styles', 'Format', 'Font', 'FontSize', 'lineheight' ] },
				{ name: 'colors', items: [ 'TextColor', 'BGColor' ] },
				{ name: 'tools', items: [ 'Maximize', 'ShowBlocks' ] },
				{ name: 'about', items: [ 'About' ] }
			];
			
			/* Config StylesSet */
			config.stylesSet = [
			    { name : 'Font Seguoe Regular', element : 'span', attributes : { 'class' : 'segui' } },
			    { name : 'Font Seguoe Semibold', element : 'span', attributes : { 'class' : 'seguisb' } },
			    { name:'Italic title', element:'span', styles:{'font-style':'italic'} },
			    { name:'Special Container', element:'div', styles:{'background' : '#eee', 'border' : '1px solid #ccc', 'padding' : '5px 10px'} },
			    { name:'Big', element:'big' },
			    { name:'Small', element:'small' },
			    { name:'Inline ', element:'q' },
			    { name : 'marker', element : 'span', attributes : { 'class' : 'marker' } }
			];
			
			/* Config Wordcount */
			config.wordcount = {
			    showParagraphs: true,
			    showWordCount: true,
			    showCharCount: true,
			    countSpacesAsChars: false,
			    countHTML: false,
			    filter: new CKEDITOR.htmlParser.filter({
			        elements: {
			            div: function( element ) {
			                if(element.attributes.class == 'mediaembed') {
			                    return false;
			                }
			            }
			        }
			    })
			};
		};
	</script>
</head>
<body class="sidebar-mini hold-transition text-sm com-<?=htmlspecialchars($com)?> <?=season_theme_body_class($seasonTheme)?> <?=(!isset($_SESSION[$login_admin]['active']) || $_SESSION[$login_admin]['active']==false)?'login-page':''?>">
	<?php /* if($template == 'index' || $template == 'user/login') include TEMPLATE.LAYOUT."loader.php"; */ ?>
    <!-- Wrapper -->
	<?php if(isset($_SESSION[$login_admin]['active']) && ($_SESSION[$login_admin]['active'] == true)) { ?>
		<div class="wrapper">
			<?php
				include TEMPLATE.LAYOUT."header.php";
				include TEMPLATE.LAYOUT."menu.php";
			?>
			<div class="content-wrapper">
				<?php if($alertlogin) { ?>
					<section class="content">
						<div class="container-fluid">
							<div class="alert my-alert alert-warning alert-dismissible text-sm bg-gradient-warning mt-3 mb-0">
								<button type="button" class="close" data-dismiss="alert" aria-hidden="true">×</button>
								<i class="icon fas fa-exclamation-triangle"></i> <?=$alertlogin?>
							</div>
						</div>
					</section>
				<?php } ?>
				<?php if(isset($_SESSION['dt_import_notice']) && is_array($_SESSION['dt_import_notice'])) { $ikNotice = $_SESSION['dt_import_notice']; unset($_SESSION['dt_import_notice']); include TEMPLATE.LAYOUT.'import_result.php'; } ?>
				<?php include TEMPLATE.$template."_tpl.php"; ?>
			</div>
			<?php include TEMPLATE.LAYOUT."footer.php"; ?>
			<?php include "assets/js/myscript.php"; ?>
		</div>
	<?php } else { include TEMPLATE."user/login_tpl.php" ; } ?>
</body>
</html>