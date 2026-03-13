<?php

declare(strict_types=1);

/**
 * Миграция: тип инфоблока «Контент», инфоблок «Контент» (список элементов) и тестовые элементы.
 * Для использования кастомным компонентом списка (аналог news.list на D7).
 */
return [
    'up' => function (): void {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            throw new \RuntimeException('Module iblock not installed');
        }

        $obType = new \CIBlockType();
        $rsType = $obType->GetByID('content');
        if (!$rsType->Fetch()) {
            $lang = [];
            $rsLang = \CLanguage::GetList();
            while ($arLang = $rsLang->Fetch()) {
                $lid = $arLang['LID'];
                $lang[$lid] = [
                    'NAME' => $lid === 'ru' ? 'Контент' : 'Content',
                    'SECTION_NAME' => $lid === 'ru' ? 'Раздел' : 'Section',
                    'ELEMENT_NAME' => $lid === 'ru' ? 'Элемент' : 'Element',
                ];
            }
            if ($lang === []) {
                $lang['ru'] = ['NAME' => 'Контент', 'SECTION_NAME' => 'Раздел', 'ELEMENT_NAME' => 'Элемент'];
            }
            $typeResult = $obType->Add([
                'ID' => 'content',
                'SECTIONS' => 'N',
                'LANG' => $lang,
            ]);
            if (!$typeResult) {
                throw new \RuntimeException('CIBlockType::Add failed: ' . ($obType->LAST_ERROR ?: 'unknown'));
            }
        }

        $siteId = 's1';
        $rsSite = \CSite::GetList('', '', ['ACTIVE' => 'Y'], ['LIMIT' => 1]);
        if ($arSite = $rsSite->Fetch()) {
            $siteId = $arSite['LID'];
        }

        $obBlock = new \CIBlock();
        $rsBlock = \CIBlock::GetList([], ['TYPE' => 'content', 'CODE' => 'content', 'SITE_ID' => $siteId]);
        if ($rsBlock->Fetch()) {
            return; // Инфоблок уже создан
        }

        $iblockId = $obBlock->Add([
            'LID' => $siteId,
            'NAME' => 'Контент (список элементов)',
            'IBLOCK_TYPE_ID' => 'content',
            'CODE' => 'content',
            'LIST_PAGE_URL' => '#SITE_DIR#/content/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#/content/#ELEMENT_CODE#/',
            'GROUP_ID' => \CIBlock::getDefaultRights(),
        ]);
        if (!$iblockId) {
            throw new \RuntimeException('CIBlock::Add failed: ' . ($obBlock->LAST_ERROR ?: 'unknown'));
        }

        $elements = [
            ['NAME' => 'Первый элемент', 'PREVIEW_TEXT' => 'Краткое описание первого элемента.', 'DETAIL_TEXT' => 'Полный текст первого элемента.'],
            ['NAME' => 'Второй элемент', 'PREVIEW_TEXT' => 'Краткое описание второго элемента.', 'DETAIL_TEXT' => 'Полный текст второго элемента.'],
            ['NAME' => 'Третий элемент', 'PREVIEW_TEXT' => 'Краткое описание третьего элемента.', 'DETAIL_TEXT' => 'Полный текст третьего элемента.'],
        ];

        $el = new \CIBlockElement();
        foreach ($elements as $fields) {
            $el->Add([
                'IBLOCK_ID' => $iblockId,
                'NAME' => $fields['NAME'],
                'PREVIEW_TEXT' => $fields['PREVIEW_TEXT'],
                'PREVIEW_TEXT_TYPE' => 'text',
                'DETAIL_TEXT' => $fields['DETAIL_TEXT'],
                'DETAIL_TEXT_TYPE' => 'text',
                'ACTIVE' => 'Y',
            ]);
        }
    },

    'down' => function (): void {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return;
        }
        $rs = \CIBlock::GetList([], ['TYPE' => 'content', 'CODE' => 'content']);
        while ($ar = $rs->Fetch()) {
            \CIBlock::Delete($ar['ID']);
        }
        $obType = new \CIBlockType();
        $obType->Delete('content');
    },
];
