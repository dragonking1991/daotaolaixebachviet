<!DOCTYPE html>
<html lang="<?=$config['website']['lang-doc']?>">
<head>
    <?php include TEMPLATE.LAYOUT."head.php"; ?>
    <?php include TEMPLATE.LAYOUT."css.php"; ?>
    <?php
        require_once LIBRARIES."season_theme.php";
        $seasonTheme = season_theme_active($optsetting);
        $uxVer = @filemtime(__DIR__.'/../assets/css/ux-motion.css').'-'.@filemtime(__DIR__.'/../assets/js/ux-motion.js');
    ?>
    <link href="assets/css/ux-motion.css?v=<?=$uxVer?>" rel="stylesheet">
    <script src="assets/js/ux-motion.js?v=<?=$uxVer?>" defer></script>
    <?=season_theme_head($seasonTheme, '', 'site')?>
</head>
<body class="<?=season_theme_body_class($seasonTheme)?> src-<?=htmlspecialchars($source)?>">
    <div class="wapper">
    <?php
        include TEMPLATE.LAYOUT."seo.php";
        include TEMPLATE.LAYOUT."header.php";
        if($source=='index') include TEMPLATE.LAYOUT."slider_slick.php";
        elseif($source!='lythuyet_online') include TEMPLATE.LAYOUT."breadcrumb.php";
    ?>
    <div class="<?php if($source!='index' && $source!='lythuyet_online')echo 'main_content main_fix';?> clear">
        <?php include TEMPLATE.$template."_tpl.php"; ?>
    </div>
    <?php
        include TEMPLATE.LAYOUT."footer.php";
        include TEMPLATE.LAYOUT."copy.php";
        include TEMPLATE.LAYOUT."addon.php";
        include TEMPLATE.LAYOUT."modal.php";        
        include TEMPLATE.LAYOUT."js.php";
    ?>
    </div>
</body>
</html>