<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentDescription = [
    'NAME' => 'Каталог товаров (список)',
    'DESCRIPTION' => 'Список товаров из инфоблока с ценой и остатком, сортировка по цене, кеширование. D7.',
    'ICON' => '/images/icon.gif',
    'SORT' => 110,
    'CACHE_PATH' => 'Y',
    'PATH' => [
        'ID' => 'edi',
        'NAME' => 'EDI',
        'CHILD' => [
            'ID' => 'catalog',
            'NAME' => 'Каталог',
        ],
    ],
];
