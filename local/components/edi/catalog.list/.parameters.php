<?php
declare(strict_types=1);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;

$arIBlocks = [];
if (Loader::includeModule('iblock')) {
    $rs = \CIBlock::GetList(['SORT' => 'ASC'], ['ACTIVE' => 'Y', 'SITE_ID' => SITE_ID]);
    while ($row = $rs->Fetch()) {
        $arIBlocks[$row['ID']] = '[' . $row['ID'] . '] ' . $row['NAME'];
        if (!empty($row['CODE'])) {
            $arIBlocks[$row['CODE']] = '[' . $row['CODE'] . '] ' . $row['NAME'];
        }
    }
}

$arPriceTypes = [1 => 'Базовая (1)'];
if (Loader::includeModule('catalog')) {
    $res = \Bitrix\Catalog\GroupTable::getList([
        'select' => ['ID', 'NAME', 'BASE'],
        'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
    ]);
    while ($row = $res->fetch()) {
        $arPriceTypes[$row['ID']] = $row['NAME'] . ($row['BASE'] === 'Y' ? ' (базовая)' : '') . ' [' . $row['ID'] . ']';
    }
}

$arComponentParameters = [
    'GROUPS' => [],
    'PARAMETERS' => [
        'IBLOCK_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'Инфоблок каталога',
            'TYPE' => 'LIST',
            'VALUES' => $arIBlocks,
            'DEFAULT' => '',
            'ADDITIONAL_VALUES' => 'Y',
        ],
        'ELEMENT_COUNT' => [
            'PARENT' => 'BASE',
            'NAME' => 'Количество элементов на странице',
            'TYPE' => 'STRING',
            'DEFAULT' => '20',
        ],
        'SORT_BY' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Сортировка по полю',
            'TYPE' => 'LIST',
            'VALUES' => [
                'PRICE' => 'Цена',
                'NAME' => 'Название',
                'QUANTITY' => 'Остаток',
            ],
            'DEFAULT' => 'PRICE',
        ],
        'SORT_ORDER' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Направление сортировки',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ASC' => 'По возрастанию',
                'DESC' => 'По убыванию',
            ],
            'DEFAULT' => 'ASC',
        ],
        'PRICE_TYPE_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'Тип цены',
            'TYPE' => 'LIST',
            'VALUES' => $arPriceTypes,
            'DEFAULT' => '1',
        ],
        'DETAIL_URL' => [
            'PARENT' => 'URL_TEMPLATES',
            'NAME' => 'URL детальной страницы (шаблон: #ELEMENT_ID#, #ID#, #CODE#)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'CACHE_TIME' => [
            'DEFAULT' => 3600,
        ],
    ],
];
