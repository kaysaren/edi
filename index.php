<?php

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');
$APPLICATION->SetTitle('Главная');
?>

<div class="container">
    <?php
    $APPLICATION->IncludeComponent(
        'edi:content.list',
        '.default',
        [
            'API_CODE' => 'ContentApiKey',
            'ELEMENT_COUNT' => 10,
            'SORT_BY' => 'SORT',
            'SORT_ORDER' => 'ASC',
            'DETAIL_URL' => '',
            'CACHE_TIME' => 3,
            'PROPERTIES' => [
                'GALLARY',
                'DOP_TEXT',
                'SPISOK',
                'SPISOK2',
                'NUMBER',
                'STRING',
            ]
        ],
        false
    );
    ?>
</div>

<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php'); ?>
