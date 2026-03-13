<?php
/**
 * Страница каталога товаров.
 * Компонент edi:catalog.list — список товаров с ценой, остатком и сортировкой.
 * Инфоблок создаётся миграцией local/migrations/versions/20250312000001_create_catalog_iblock.php
 */

require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/header.php');

$APPLICATION->SetTitle('Каталог товаров');

$catalogIblockId = 0;
if (\Bitrix\Main\Loader::includeModule('iblock')) {
    $rs = \CIBlock::GetList([], ['TYPE' => 'catalog', 'CODE' => 'products']);
    if ($ar = $rs->Fetch()) {
        $catalogIblockId = (int)$ar['ID'];
    }
}
?>

<div class="catalog-page">
    <?php
    $APPLICATION->IncludeComponent(
        'edi:catalog.list',
        '.default',
        [
            'IBLOCK_ID' => $catalogIblockId,
            'ELEMENT_COUNT' => 20,
            'SORT_BY' => 'PRICE',
            'SORT_ORDER' => 'ASC',
            'PRICE_TYPE_ID' => 1,
            'DETAIL_URL' => '/catalog/detail.php?ID=#ELEMENT_ID#',
            'CACHE_TIME' => 3600,
        ],
        false
    );
    ?>
</div>

<?php require($_SERVER['DOCUMENT_ROOT'] . '/bitrix/footer.php'); ?>
