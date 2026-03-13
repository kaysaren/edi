<?php
/**
 * Компонент каталога товаров (1С-Битрикс).
 * Получает список товаров из инфоблока с ценой и остатком (модуль catalog),
 * сортировка по цене, кеширование. D7 API.
 */

if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

use Bitrix\Main\Loader;
use Bitrix\Iblock\ElementTable;
use Bitrix\Catalog\PriceTable;
use Bitrix\Catalog\ProductTable;

class CatalogListComponent extends CBitrixComponent
{
    /** Тип цены по умолчанию (базовая) */
    private const DEFAULT_PRICE_TYPE_ID = 1;

    public function onPrepareComponentParams($params): array
    {
        $params['IBLOCK_ID'] = (int)($params['IBLOCK_ID'] ?? 0);
        $params['ELEMENT_COUNT'] = (int)($params['ELEMENT_COUNT'] ?? 20);
        $params['CACHE_TIME'] = (int)($params['CACHE_TIME'] ?? 3600);
        // Сортировка из запроса (ссылки в шаблоне) или из настроек
        $sortBy = (string)($_REQUEST['SORT_BY'] ?? $params['SORT_BY'] ?? 'PRICE');
        $params['SORT_BY'] = in_array($sortBy, ['PRICE', 'NAME', 'QUANTITY'], true) ? $sortBy : 'PRICE';
        $sortOrder = strtoupper((string)($_REQUEST['SORT_ORDER'] ?? $params['SORT_ORDER'] ?? 'ASC'));
        $params['SORT_ORDER'] = $sortOrder === 'DESC' ? 'DESC' : 'ASC';
        $params['PRICE_TYPE_ID'] = (int)($params['PRICE_TYPE_ID'] ?? self::DEFAULT_PRICE_TYPE_ID);
        $params['DETAIL_URL'] = (string)($params['DETAIL_URL'] ?? '');
        return $params;
    }

    protected function checkModules(): void
    {
        if (!Loader::includeModule('iblock')) {
            throw new \Bitrix\Main\SystemException('Модуль iblock не установлен');
        }
        if (!Loader::includeModule('catalog')) {
            throw new \Bitrix\Main\SystemException('Модуль catalog не установлен');
        }
    }

    public function executeComponent()
    {
        try {
            $this->checkModules();

            $cacheKey = [
                'IBLOCK_ID' => (int)$this->arParams['IBLOCK_ID'],
                'ELEMENT_COUNT' => (int)$this->arParams['ELEMENT_COUNT'],
                'SORT_BY' => (string)$this->arParams['SORT_BY'],
                'SORT_ORDER' => (string)$this->arParams['SORT_ORDER'],
                'PRICE_TYPE_ID' => (int)$this->arParams['PRICE_TYPE_ID'],
            ];

            if ($this->startResultCache($this->arParams['CACHE_TIME'], $cacheKey)) {
                $this->arResult['ITEMS'] = $this->loadCatalogItems();
                $this->arResult['TOTAL_COUNT'] = count($this->arResult['ITEMS']);
                $this->arResult['ERROR_MESSAGE'] = '';

                if (empty($this->arResult['ITEMS']) && $this->arParams['IBLOCK_ID'] > 0) {
                    $this->arResult['ERROR_MESSAGE'] = 'Товары не найдены';
                }

                $this->includeComponentTemplate();
            }
        } catch (\Exception $e) {
            $this->abortResultCache();
            $this->arResult['ERROR_MESSAGE'] = $e->getMessage();
            $this->arResult['ITEMS'] = [];
            $this->arResult['TOTAL_COUNT'] = 0;
            ShowError($e->getMessage());
        }

        return $this->arResult['ITEMS'] ?? [];
    }

    /**
     * Загрузка товаров: элементы инфоблока + цены + остатки, сортировка по цене.
     */
    private function loadCatalogItems(): array
    {
        $iblockId = (int)$this->arParams['IBLOCK_ID'];
        if ($iblockId <= 0) {
            return [];
        }

        $limit = (int)$this->arParams['ELEMENT_COUNT'];
        $sortBy = $this->arParams['SORT_BY'];
        $sortOrder = $this->arParams['SORT_ORDER'];
        $priceTypeId = (int)$this->arParams['PRICE_TYPE_ID'];

        // 1. Элементы инфоблока (активные). DETAIL_PAGE_URL в D7 нет — формируем в buildItem из параметра
        $elements = ElementTable::getList([
            'select' => ['ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'CODE'],
            'filter' => [
                '=IBLOCK_ID' => $iblockId,
                '=ACTIVE' => 'Y',
            ],
            'order' => ['SORT' => 'ASC', 'ID' => 'ASC'],
            'limit' => $limit * 2, // берём с запасом для фильтрации по наличию цены
        ])->fetchAll();

        if (empty($elements)) {
            return [];
        }

        $elementIds = array_column($elements, 'ID');
        $elementsById = array_column($elements, null, 'ID');

        // 2. Цены (одна запись на товар по типу цены)
        $prices = $this->getPricesForProducts($elementIds, $priceTypeId);

        // 3. Остатки
        $quantities = $this->getQuantitiesForProducts($elementIds);

        // 4. Собираем и фильтруем только те, у кого есть цена
        $items = [];
        foreach ($elements as $row) {
            $id = (int)$row['ID'];
            $priceData = $prices[$id] ?? null;
            if ($priceData === null) {
                continue;
            }
            $items[] = $this->buildItem($row, $priceData, $quantities[$id] ?? 0);
        }

        // 5. Сортировка по цене
        $items = $this->sortItems($items, $sortBy, $sortOrder);

        // 6. Ограничиваем количество после сортировки
        return array_slice($items, 0, $limit);
    }

    private function getPricesForProducts(array $productIds, int $priceTypeId): array
    {
        if (empty($productIds)) {
            return [];
        }

        $result = [];
        $res = PriceTable::getList([
            'select' => ['PRODUCT_ID', 'PRICE', 'CURRENCY', 'CATALOG_GROUP_ID'],
            'filter' => [
                '@PRODUCT_ID' => $productIds,
                '=CATALOG_GROUP_ID' => $priceTypeId,
            ],
        ]);

        while ($row = $res->fetch()) {
            $result[(int)$row['PRODUCT_ID']] = [
                'PRICE' => (float)$row['PRICE'],
                'CURRENCY' => (string)$row['CURRENCY'],
                'CATALOG_GROUP_ID' => (int)$row['CATALOG_GROUP_ID'],
            ];
        }

        return $result;
    }

    private function getQuantitiesForProducts(array $productIds): array
    {
        if (empty($productIds)) {
            return [];
        }

        $result = [];
        $res = ProductTable::getList([
            'select' => ['ID', 'QUANTITY'],
            'filter' => ['@ID' => $productIds],
        ]);

        while ($row = $res->fetch()) {
            $result[(int)$row['ID']] = (float)$row['QUANTITY'];
        }

        return $result;
    }

    private function buildItem(array $element, array $priceData, float $quantity): array
    {
        $item = [
            'ID' => (int)$element['ID'],
            'NAME' => (string)$element['NAME'],
            'PREVIEW_TEXT' => (string)($element['PREVIEW_TEXT'] ?? ''),
            'PREVIEW_PICTURE' => (int)($element['PREVIEW_PICTURE'] ?? 0),
            'DETAIL_PAGE_URL' => (string)($element['DETAIL_PAGE_URL'] ?? ''),
            'CODE' => (string)($element['CODE'] ?? ''),
            'PRICE' => $priceData['PRICE'],
            'CURRENCY' => $priceData['CURRENCY'],
            'PRICE_FORMATTED' => $this->formatPrice($priceData['PRICE'], $priceData['CURRENCY']),
            'QUANTITY' => $quantity,
            'AVAILABLE' => $quantity > 0,
        ];

        if ($item['PREVIEW_PICTURE'] > 0) {
            $item['PREVIEW_PICTURE_SRC'] = \CFile::GetPath($item['PREVIEW_PICTURE']);
        } else {
            $item['PREVIEW_PICTURE_SRC'] = '';
        }

        $detailUrl = trim((string)$this->arParams['DETAIL_URL']);
        if ($detailUrl !== '' && $item['DETAIL_PAGE_URL'] === '') {
            $item['DETAIL_PAGE_URL'] = str_replace(
                ['#ELEMENT_ID#', '#ID#', '#CODE#'],
                [$item['ID'], $item['ID'], $item['CODE']],
                $detailUrl
            );
        }
        if ($item['DETAIL_PAGE_URL'] === '') {
            $item['DETAIL_PAGE_URL'] = '#';
        }

        return $item;
    }

    private function formatPrice(float $price, string $currency): string
    {
        return number_format((float)$price, 0, '.', ' ') . ' ' . htmlspecialchars($currency);
    }

    private function sortItems(array $items, string $sortBy, string $sortOrder): array
    {
        $asc = $sortOrder === 'ASC';

        if ($sortBy === 'PRICE') {
            usort($items, static function ($a, $b) use ($asc) {
                $cmp = $a['PRICE'] <=> $b['PRICE'];
                return $asc ? $cmp : -$cmp;
            });
        } elseif ($sortBy === 'NAME') {
            usort($items, static function ($a, $b) use ($asc) {
                $cmp = strcasecmp($a['NAME'], $b['NAME']);
                return $asc ? $cmp : -$cmp;
            });
        } elseif ($sortBy === 'QUANTITY') {
            usort($items, static function ($a, $b) use ($asc) {
                $cmp = $a['QUANTITY'] <=> $b['QUANTITY'];
                return $asc ? $cmp : -$cmp;
            });
        }

        return $items;
    }
}
