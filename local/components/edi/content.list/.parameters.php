<?php

declare(strict_types=1);

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;

if (!Loader::includeModule('iblock')) {
    return [];
}

$arIBlocks = [];
$rs = \CIBlock::GetList(['SORT' => 'ASC'], ['ACTIVE' => 'Y', 'SITE_ID' => SITE_ID]);
while ($row = $rs->Fetch()) {
    $arIBlocks[$row['ID']] = '[' . $row['ID'] . '] ' . $row['NAME'];
    if (!empty($row['CODE'])) {
        $arIBlocks[$row['CODE']] = '[' . $row['CODE'] . '] ' . $row['NAME'];
    }
}

$arComponentParameters = [
    'GROUPS' => [],
    'PARAMETERS' => [
        'IBLOCK_ID' => [
            'PARENT' => 'BASE',
            'NAME' => 'Инфоблок',
            'TYPE' => 'LIST',
            'VALUES' => $arIBlocks,
            'DEFAULT' => 'content',
            'ADDITIONAL_VALUES' => 'Y',
        ],
        'API_CODE' => [
            'PARENT' => 'BASE',
            'NAME' => 'API-код типа инфоблока (Element{ApiCode}Table)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'PROPERTIES' => [
            'PARENT' => 'BASE',
            'NAME' => 'Коды свойств (через запятую)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'ELEMENT_COUNT' => [
            'PARENT' => 'BASE',
            'NAME' => 'Количество элементов',
            'TYPE' => 'STRING',
            'DEFAULT' => '10',
        ],
        'SORT_BY' => [
            'PARENT' => 'DATA_SOURCE',
            'NAME' => 'Сортировка по полю',
            'TYPE' => 'LIST',
            'VALUES' => [
                'ID' => 'ID',
                'NAME' => 'Название',
                'ACTIVE_FROM' => 'Дата начала активности',
                'DATE_CREATE' => 'Дата создания',
                'SORT' => 'Сортировка',
                'TIMESTAMP_X' => 'Дата изменения',
            ],
            'DEFAULT' => 'SORT',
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
        'DETAIL_URL' => [
            'PARENT' => 'URL_TEMPLATES',
            'NAME' => 'URL детальной страницы',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'PAGE_TITLE' => [
            'PARENT' => 'ADDITIONAL_SETTINGS',
            'NAME' => 'Заголовок страницы (если пусто — не менять)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'PAGE_DESCRIPTION' => [
            'PARENT' => 'ADDITIONAL_SETTINGS',
            'NAME' => 'Description страницы (если пусто — не менять)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'BREADCRUMB_TITLE' => [
            'PARENT' => 'ADDITIONAL_SETTINGS',
            'NAME' => 'Хлебная крошка: название (если пусто — не добавлять)',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'BREADCRUMB_LINK' => [
            'PARENT' => 'ADDITIONAL_SETTINGS',
            'NAME' => 'Хлебная крошка: ссылка',
            'TYPE' => 'STRING',
            'DEFAULT' => '',
        ],
        'CACHE_TIME' => ['DEFAULT' => 3600],
    ],
];
