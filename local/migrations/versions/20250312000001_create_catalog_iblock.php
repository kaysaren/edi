<?php

declare(strict_types=1);

/**
 * Миграция: тип инфоблока «Каталог», инфоблок товаров, регистрация в модуле catalog,
 * тестовые товары с ценой и остатком. Для компонента edi:catalog.list.
 */
return [
    'up' => function (): void {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            throw new \RuntimeException('Module iblock not installed');
        }
        if (!\Bitrix\Main\Loader::includeModule('catalog')) {
            throw new \RuntimeException('Module catalog not installed');
        }

        $obType = new \CIBlockType();
        $rsType = $obType->GetByID('catalog');
        if (!$rsType->Fetch()) {
            $lang = [];
            $rsLang = \CLanguage::GetList();
            while ($arLang = $rsLang->Fetch()) {
                $lid = $arLang['LID'];
                $lang[$lid] = [
                    'NAME' => $lid === 'ru' ? 'Каталог' : 'Catalog',
                    'SECTION_NAME' => $lid === 'ru' ? 'Раздел' : 'Section',
                    'ELEMENT_NAME' => $lid === 'ru' ? 'Товар' : 'Product',
                ];
            }
            if ($lang === []) {
                $lang['ru'] = ['NAME' => 'Каталог', 'SECTION_NAME' => 'Раздел', 'ELEMENT_NAME' => 'Товар'];
            }
            $typeResult = $obType->Add([
                'ID' => 'catalog',
                'SECTIONS' => 'Y',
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
        $rsBlock = \CIBlock::GetList([], ['TYPE' => 'catalog', 'CODE' => 'products', 'SITE_ID' => $siteId]);
        if ($rsBlock->Fetch()) {
            return;
        }

        $iblockId = $obBlock->Add([
            'LID' => $siteId,
            'NAME' => 'Каталог товаров',
            'IBLOCK_TYPE_ID' => 'catalog',
            'CODE' => 'products',
            'LIST_PAGE_URL' => '#SITE_DIR#/catalog/',
            'DETAIL_PAGE_URL' => '#SITE_DIR#/catalog/#ELEMENT_CODE#/',
            'GROUP_ID' => \CIBlock::getDefaultRights(),
        ]);
        if (!$iblockId) {
            throw new \RuntimeException('CIBlock::Add failed: ' . ($obBlock->LAST_ERROR ?: 'unknown'));
        }

        // Регистрация инфоблока в модуле каталога (цены, остатки)
        $catalog = new \CCatalog();
        if (!$catalog->Add(['IBLOCK_ID' => $iblockId])) {
            $ex = $GLOBALS['APPLICATION']->GetException();
            throw new \RuntimeException('CCatalog::Add failed: ' . ($ex ? $ex->GetString() : 'unknown'));
        }

        $products = [
            ['NAME' => 'Товар 1', 'PREVIEW_TEXT' => 'Описание товара 1', 'PRICE' => 1500.00, 'QTY' => 10],
            ['NAME' => 'Товар 2', 'PREVIEW_TEXT' => 'Описание товара 2', 'PRICE' => 3200.50, 'QTY' => 5],
            ['NAME' => 'Товар 3', 'PREVIEW_TEXT' => 'Описание товара 3', 'PRICE' => 890.00, 'QTY' => 0],
            ['NAME' => 'Товар 4', 'PREVIEW_TEXT' => 'Описание товара 4', 'PRICE' => 4500.00, 'QTY' => 25],
            ['NAME' => 'Товар 5', 'PREVIEW_TEXT' => 'Описание товара 5', 'PRICE' => 1200.00, 'QTY' => 100],
        ];

        $el = new \CIBlockElement();
        $basePriceTypeId = 1;
        $currency = 'RUB';

        foreach ($products as $p) {
            $elId = $el->Add([
                'IBLOCK_ID' => $iblockId,
                'NAME' => $p['NAME'],
                'PREVIEW_TEXT' => $p['PREVIEW_TEXT'],
                'PREVIEW_TEXT_TYPE' => 'text',
                'ACTIVE' => 'Y',
            ]);
            if (!$elId) {
                continue;
            }

            \CCatalogProduct::Add([
                'ID' => $elId,
                'QUANTITY' => $p['QTY'],
                'QUANTITY_TRACE' => 'Y',
                'CAN_BUY_ZERO' => 'Y',
            ]);

            \CPrice::Add([
                'PRODUCT_ID' => $elId,
                'CATALOG_GROUP_ID' => $basePriceTypeId,
                'PRICE' => $p['PRICE'],
                'CURRENCY' => $currency,
            ]);
        }
    },

    'down' => function (): void {
        if (!\Bitrix\Main\Loader::includeModule('iblock')) {
            return;
        }

        $rs = \CIBlock::GetList([], ['TYPE' => 'catalog', 'CODE' => 'products']);
        $iblock = $rs->Fetch();
        if (!$iblock) {
            $obType = new \CIBlockType();
            $obType->Delete('catalog');
            return;
        }

        $iblockId = (int)$iblock['ID'];

        if (\Bitrix\Main\Loader::includeModule('catalog')) {
            $elementIds = [];
            $res = \CIBlockElement::GetList(
                [],
                ['IBLOCK_ID' => $iblockId],
                false,
                false,
                ['ID']
            );
            while ($row = $res->Fetch()) {
                $elementIds[] = (int)$row['ID'];
            }

            if ($elementIds !== []) {
                $conn = \Bitrix\Main\Application::getConnection();
                $helper = $conn->getSqlHelper();
                $idsList = implode(',', array_map('intval', $elementIds));

                $conn->queryExecute(
                    'DELETE FROM b_catalog_price WHERE PRODUCT_ID IN (' . $idsList . ')'
                );
                $conn->queryExecute(
                    'DELETE FROM b_catalog_product WHERE ID IN (' . $idsList . ')'
                );
            }

            $res = \Bitrix\Catalog\CatalogIblockTable::getList([
                'filter' => ['=IBLOCK_ID' => $iblockId],
                'select' => ['IBLOCK_ID'],
            ]);
            if ($row = $res->fetch()) {
                \Bitrix\Catalog\CatalogIblockTable::delete($iblockId);
            }
        }

        \CIBlock::Delete($iblockId);

        $obType = new \CIBlockType();
        $obType->Delete('catalog');
    },
];
