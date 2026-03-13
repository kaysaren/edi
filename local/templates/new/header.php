<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Page\Asset;

$asset = Asset::getInstance();
?>
<!doctype html>
<html lang="<?= LANGUAGE_ID ?>">
<head>
    <meta charset="<?= LANG_CHARSET ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?php $APPLICATION->ShowTitle(); ?></title>
    <?php $APPLICATION->ShowHead(); ?>
    <?php
    // Подключайте свои стили/скрипты через Asset, когда появятся файлы:
    // $asset->addCss(SITE_TEMPLATE_PATH . '/assets/css/style.css');
    // $asset->addJs(SITE_TEMPLATE_PATH . '/assets/js/app.js');
    ?>
</head>
<body>
<?php $APPLICATION->ShowPanel(); ?>

<div class="page">
    <header class="site-header">
        <div class="container">
            <a class="site-logo" href="/">EDI</a>
        </div>
    </header>

    <main class="site-content">
