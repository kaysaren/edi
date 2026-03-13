<?php

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

$arComponentDescription = [
    'NAME' => 'Список элементов (D7 ORM)',
    'DESCRIPTION' => 'Универсальный список элементов инфоблока на D7 ORM (замена news.list)',
    'ICON' => '/images/icon.gif',
    'SORT' => 100,
    'CACHE_PATH' => 'Y',
    'PATH' => [
        'ID' => 'edi',
        'NAME' => 'EDI',
        'CHILD' => [
            'ID' => 'content',
            'NAME' => 'Контент',
        ],
    ],
];
