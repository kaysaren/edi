<?php
/**
 * Кастомный компонент списка элементов инфоблока на D7 ORM.
 * Цель: заменить стандартный news.list универсальным D7-решением.
 */

if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

use Bitrix\Main\Loader;

class ContentListComponent extends CBitrixComponent
{
    /**
     * Валидация параметров - теперь в отдельном методе!
     * Вызывается автоматически ДО кэширования.
     */
    public function onPrepareComponentParams($params): array
    {
        $params["IBLOCK_ID"] = (int)($params["IBLOCK_ID"] ?? 0);
        $params["CACHE_TIME"] = (int)($params["CACHE_TIME"] ?? 3600);

        // Совместимость со старым именованием
        $params["NEWS_COUNT"] = (int)($params["NEWS_COUNT"] ?? 10);

        $params["API_CODE"] = trim((string)($params["API_CODE"] ?? ''));
        $params["DETAIL_URL"] = (string)($params["DETAIL_URL"] ?? '');

        $params["ELEMENT_COUNT"] = (int)($params["ELEMENT_COUNT"] ?? 0);
        if ($params["ELEMENT_COUNT"] <= 0) {
            $params["ELEMENT_COUNT"] = $params["NEWS_COUNT"] > 0 ? $params["NEWS_COUNT"] : 10;
        }

        $params["SORT_BY"] = (string)($params["SORT_BY"] ?? 'SORT');
        $params["SORT_ORDER"] = strtoupper((string)($params["SORT_ORDER"] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $props = $params["PROPERTIES"] ?? [];
        if (is_string($props)) {
            $props = array_filter(array_map('trim', explode(',', $props)));
        }
        if (!is_array($props)) {
            $props = [];
        }
        $params["PROPERTIES"] = array_values(array_filter(array_map('strval', $props)));

        $params["PAGE_TITLE"] = (string)($params["PAGE_TITLE"] ?? '');
        $params["PAGE_DESCRIPTION"] = (string)($params["PAGE_DESCRIPTION"] ?? '');
        $params["BREADCRUMB_TITLE"] = (string)($params["BREADCRUMB_TITLE"] ?? '');
        $params["BREADCRUMB_LINK"] = (string)($params["BREADCRUMB_LINK"] ?? '');

        return $params;
    }

    /**
     * Проверка подключения модулей
     */
    protected function checkModules(): void
    {
        if (!Loader::includeModule("iblock")) {
            throw new \Bitrix\Main\SystemException("Модуль iblock не установлен");
        }
    }

    /**
     * Точка входа
     * ПРОБЛЕМА: Метод всё ещё слишком большой!
     */
    public function executeComponent()
    {
        try {
            $this->checkModules();

            // Используем встроенное кэширование вместо CPHPCache.
            // Включаем в ключ кэша параметры выборки и признак админа (CAN_EDIT/EDIT_LINK).
            $cacheKey = [
                'API_CODE' => (string)($this->arParams['API_CODE'] ?? ''),
                'PROPERTIES' => (array)($this->arParams['PROPERTIES'] ?? []),
                'ELEMENT_COUNT' => (int)($this->arParams['ELEMENT_COUNT'] ?? 0),
                'SORT_BY' => (string)($this->arParams['SORT_BY'] ?? ''),
                'SORT_ORDER' => (string)($this->arParams['SORT_ORDER'] ?? ''),
                'DETAIL_URL' => (string)($this->arParams['DETAIL_URL'] ?? ''),
                'IBLOCK_ID' => (int)($this->arParams['IBLOCK_ID'] ?? 0),
                'is_admin' => (bool)$GLOBALS['USER']->IsAdmin(),
            ];
            if ($this->startResultCache($this->arParams['CACHE_TIME'] ?? null, $cacheKey)) {
                $rawItems = $this->getElements();
                $this->arResult["ITEMS"] = [];
                foreach ($rawItems as $item) {
                    $this->arResult["ITEMS"][] = $this->enrichItem($item);
                }
                $this->arResult["TOTAL_COUNT"] = count($this->arResult["ITEMS"]);

                if (empty($this->arResult["ITEMS"])) {
                    $this->arResult["ERROR_MESSAGE"] = "Элементы не найдены";
                    $this->abortResultCache();
                }

                $this->includeComponentTemplate();
            }


        } catch (\Exception $e) {
            $this->abortResultCache();
            ShowError($e->getMessage());
        }

        $this->setPageSeo();
    }

    private function setPageSeo(): void
    {
        $title = trim((string)($this->arParams["PAGE_TITLE"] ?? ''));
        if ($title !== '') {
            $GLOBALS["APPLICATION"]->SetTitle($title);
        }

        $description = trim((string)($this->arParams["PAGE_DESCRIPTION"] ?? ''));
        if ($description !== '') {
            $GLOBALS["APPLICATION"]->SetPageProperty("description", $description);
        }

        $crumbTitle = trim((string)($this->arParams["BREADCRUMB_TITLE"] ?? ''));
        if ($crumbTitle !== '') {
            $crumbLink = (string)($this->arParams["BREADCRUMB_LINK"] ?? '');
            $GLOBALS["APPLICATION"]->AddChainItem($crumbTitle, $crumbLink);
        }
    }

    /**
     * Дополняет элемент полями для шаблона: дата, автор, ссылки, картинки.
     * П.2 плана — детализация в следующем шаге.
     */
    private function enrichItem(array $item): array
    {
        if (!empty($item["PREVIEW_PICTURE"]) && is_numeric($item["PREVIEW_PICTURE"])) {
            $item["PREVIEW_PICTURE_SRC"] = \CFile::GetPath((int)$item["PREVIEW_PICTURE"]);
        } elseif (!empty($item["PREVIEW_PICTURE"]) && is_string($item["PREVIEW_PICTURE"])) {
            $item["PREVIEW_PICTURE_SRC"] = $item["PREVIEW_PICTURE"];
        }
        if (!empty($item["DETAIL_PICTURE"]) && is_numeric($item["DETAIL_PICTURE"])) {
            $item["DETAIL_PICTURE_SRC"] = \CFile::GetPath((int)$item["DETAIL_PICTURE"]);
        } elseif (!empty($item["DETAIL_PICTURE"]) && is_string($item["DETAIL_PICTURE"])) {
            $item["DETAIL_PICTURE_SRC"] = $item["DETAIL_PICTURE"];
        }
        if (!empty($item["ACTIVE_FROM"])) {
            $item["ACTIVE_FROM_FORMATTED"] = FormatDate("d F Y", MakeTimeStamp($item["ACTIVE_FROM"]));
        }
        if (!empty($item["CREATED_BY"])) {
            $rsUser = \CUser::GetByID($item["CREATED_BY"]);
            if ($rsUser && ($arUser = $rsUser->Fetch())) {
                $item["AUTHOR_NAME"] = trim(($arUser["NAME"] ?? '') . ' ' . ($arUser["LAST_NAME"] ?? ''));
            }
        }
        if ($GLOBALS["USER"]->IsAdmin() && (int)($this->arParams["IBLOCK_ID"] ?? 0) > 0) {
            $item["CAN_EDIT"] = true;
            $item["EDIT_LINK"] = "/bitrix/admin/iblock_element_edit.php?ID=" . ($item["ID"] ?? '') . "&IBLOCK_ID=" . $this->arParams["IBLOCK_ID"];
        }
        $detailUrl = trim((string)($this->arParams["DETAIL_URL"] ?? ''));
        if ($detailUrl !== '' && isset($item["ID"])) {
            $item["DETAIL_PAGE_URL"] = str_replace(['#ELEMENT_ID#', '#ID#'], [$item["ID"], $item["ID"]], $detailUrl);
        } elseif (empty($item["DETAIL_PAGE_URL"])) {
            $item["DETAIL_PAGE_URL"] = '#';
        }
        return $item;
    }

    /**
     * Универсальное получение элементов инфоблока через D7 ORM.
     * Выбираются стандартные поля + коды из arParams["PROPERTIES"].
     * Свойства и поля читаются через геттеры EO_* (FIELD_NAME → getFieldName).
     */
    private function getElements(): array
    {
        $apiCode = $this->arParams["API_CODE"] ?? '';
        if ($apiCode === '') {
            return [];
        }

        $baseSelect = ['ID', 'NAME', 'PREVIEW_TEXT', 'PREVIEW_PICTURE', 'DETAIL_TEXT', 'DETAIL_PICTURE', 'ACTIVE_FROM', 'CREATED_BY', 'SORT'];
        $propertyCodes = $this->arParams["PROPERTIES"] ?? [];
        $select = array_values(array_unique(array_merge($baseSelect, $propertyCodes)));

        $className = '\\Bitrix\\Iblock\\Elements\\Element' . $apiCode . 'Table';
        if (!class_exists($className)) {
            return [];
        }

        $limit = (int)($this->arParams["ELEMENT_COUNT"] ?? 10);
        $sortBy = (string)($this->arParams["SORT_BY"] ?? 'SORT');
        $sortOrder = strtoupper((string)($this->arParams["SORT_ORDER"] ?? 'ASC')) === 'DESC' ? 'DESC' : 'ASC';

        $elementsCollection = $className::getList([
            'select' => $select,
            'filter' => ['=ACTIVE' => 'Y'],
            'order' => [$sortBy => $sortOrder],
            'limit' => $limit > 0 ? $limit : 10,
        ])->fetchCollection();

        $elements = [];
        foreach ($elementsCollection as $obj) {
            $elements[] = $this->elementToArray($obj, $select);
        }

        return $elements;
    }

    /**
     * Преобразует EO_* объект в массив по списку полей/свойств.
     * Имя поля в геттер: FIELD_NAME → getFieldName (только D7 ORM, без PROPERTY_).
     */
    private function elementToArray(object $obj, array $select): array
    {
        $item = [];
        foreach ($select as $field) {
            $value = $this->getObjectFieldValue($obj, $field);
            $item[$field] = $value;
        }
        // Доп. ключи для шаблона (как в news.list)
        if (isset($item['PREVIEW_TEXT'])) {
            $item['PREVIEW_HTML'] = $item['PREVIEW_TEXT'];
        }
        return $item;
    }

    /**
     * Получает значение поля/свойства из EO_* через геттер (только D7, без PROPERTY_).
     * Для полей типа файл (одиночных и множественных) возвращаем путь/массив путей.
     */
    private function getObjectFieldValue(object $obj, string $field)
    {
        $getter = $this->fieldNameToGetter($field);

        // Для множественных свойств D7 может вернуть ленивую коллекцию (count=0 до fill).
        // Пытаемся подгрузить связь через fill<Field>() если такой метод сгенерирован.
        $filler = 'fill' . substr($getter, 3); // getGallary -> fillGallary
        if (method_exists($obj, $filler)) {
            try {
                $obj->$filler();
            } catch (\Throwable $e) {
                // оставляем дебаг пользователю
            }
        }

        $value = $obj->$getter();


        if ($value === null) {
            return null;
        }

        if (is_object($value)) {

            if ($value instanceof \Traversable && !$value instanceof \Bitrix\Main\File) {
                // Если коллекция ленивая — пробуем подгрузить значения
                if ($value instanceof \Countable && count($value) === 0 && method_exists($value, 'fill')) {
                    try {
                        $value->fill();
                    } catch (\Throwable $e) {
                    }
                }

                // Множественное свойство (коллекция) — файлы преобразуем в пути, остальное (список, текст) как есть
                $arr = [];
                if (method_exists($value, 'toArray')) {
                    foreach ($value->toArray() as $v) {
                        $arr[] = $this->normalizeCollectionItem($v);
                    }
                } else {
                    foreach ($value as $v) {
                        $arr[] = $this->normalizeCollectionItem($v);
                    }
                }
                return $arr;
            }
            $normalized = $this->normalizeValue($value);
            // В путь только если значение от объекта с getFileId() (файл), иначе — список/текст не трогаем
            if ($value !== null && method_exists($value, 'getFileId')) {
                return $this->fileIdToPath($normalized);
            }
            return $normalized;
        }
        if (is_array($value)) {
            $arr = array_map([$this, 'normalizeValue'], $value);
            return $arr;
        }
        // Стандартные поля-картинки элемента: геттер возвращает ID файла (число) — подставляем путь
        if (is_numeric($value) && (int)$value > 0 && $this->isElementFileField($field)) {
            return $this->fileIdToPath($value);
        }
        return $value;
    }

    /** Стандартные поля элемента типа «файл», которые хранят ID и нужно отдавать путь */
    private function isElementFileField(string $field): bool
    {
        $fileFields = ['PREVIEW_PICTURE', 'DETAIL_PICTURE'];
        return in_array(strtoupper($field), $fileFields, true);
    }

    /**
     * Элемент коллекции: файл (getFileId или число без getEnum) → путь, список (getEnum) / текст → как есть.
     */
    private function normalizeCollectionItem($v)
    {
        $normalized = $this->normalizeValue($v);
        if (is_object($v) && method_exists($v, 'getFileId')) {
            return $this->fileIdToPath($normalized);
        }
        // Число без getEnum() — скорее всего ID файла (у списка есть getEnum)
        if (is_object($v) && !method_exists($v, 'getEnum') && is_numeric($normalized) && (int)$normalized > 0) {
            return $this->fileIdToPath($normalized);
        }
        return $normalized;
    }

    /**
     * Числа (ID файлов) → пути через CFile::GetPath.
     * Строки (HTML/текст) и прочее возвращаются без изменений.
     */
    private function normalizeFileValues($value)
    {
        if (is_array($value)) {
            $paths = [];
            foreach ($value as $v) {
                $paths[] = $this->fileIdToPath($v);
            }
            return $paths;
        }
        return $this->fileIdToPath($value);
    }

    private function fileIdToPath($v)
    {
        if ($v === null || $v === '') {
            return $v;
        }
        if (is_numeric($v) && (int)$v > 0) {
            $path = \CFile::GetPath((int)$v);
            return $path !== false ? $path : $v;
        }
        return $v;
    }

    /**
     * Приведение значения к скаляру/массиву для вывода в шаблон.
     * Файл: getFileId() / getId(). HTML/текст: getValue() или get('VALUE'); сериализованный TEXT/TYPE разбирается.
     */
    private function normalizeValue($v)
    {
        if ($v === null || is_scalar($v)) {
            return $this->extractTextFromSerialized($v);
        }
        if (is_object($v)) {
            // Список — текст варианта через getEnum() или по ID из справочника перечислений
            if (method_exists($v, 'getEnum')) {
                $enum = $v->getEnum();
                if ($enum !== null && is_object($enum) && method_exists($enum, 'getValue')) {
                    return $enum->getValue();
                }
            }
            $listText = $this->resolveListEnumDisplayValue($v);
            if ($listText !== null) {
                return $listText;
            }
            // getValue() — HTML/текст, список (ID), прочее
            if (method_exists($v, 'getValue')) {
                $val = $v->getValue();
                if (is_scalar($val)) {
                    return $this->extractTextFromSerialized($val);
                }
                if (is_array($val) && isset($val['TEXT'])) {
                    return $val['TEXT'];
                }
                if (is_object($val) && method_exists($val, 'getValue')) {
                    return $val->getValue();
                }
                return $val !== null ? (string)$val : null;
            }
            // D7 Entity может отдавать поле через get('VALUE'), getData() или ArrayAccess — иначе возвращался getId() (ID записи) и подставлялся путь к файлу
            $rawValue = null;
            if (method_exists($v, 'get') && is_callable([$v, 'get'])) {
                $rawValue = $v->get('VALUE');
            }
            if ($rawValue === null && method_exists($v, 'getData')) {
                $data = $v->getData();
                if (is_array($data) && array_key_exists('VALUE', $data)) {
                    $rawValue = $data['VALUE'];
                }
            }
            if ($rawValue === null && $v instanceof \ArrayAccess && $v->offsetExists('VALUE')) {
                $rawValue = $v->offsetGet('VALUE');
            }
            if ($rawValue !== null && $rawValue !== '') {
                if (is_scalar($rawValue)) {
                    return $this->extractTextFromSerialized($rawValue);
                }
                if (is_array($rawValue) && isset($rawValue['TEXT'])) {
                    return $rawValue['TEXT'];
                }
                return (string)$rawValue;
            }
            // Файл — ID для последующего преобразования в путь (только если есть getFileId)
            if (method_exists($v, 'getFileId')) {
                $id = $v->getFileId();
                return $id !== null ? $id : (method_exists($v, 'getValue') ? $v->getValue() : null);
            }
            if (method_exists($v, 'getId')) {
                return $v->getId();
            }
            return (string)$v;
        }
        return $v;
    }

    /**
     * Если значение — сериализованная строка Битрикс (TEXT/TYPE), возвращает TEXT; иначе значение как есть.
     */
    private function extractTextFromSerialized($value)
    {
        if (!is_string($value) || $value === '') {
            return $value;
        }
        if (strpos($value, 'a:2:{') !== 0 && strpos($value, 'a:') !== 0) {
            return $value;
        }
        $decoded = @unserialize($value, ['allowed_classes' => false]);
        if (is_array($decoded) && array_key_exists('TEXT', $decoded)) {
            return $decoded['TEXT'];
        }
        return $value;
    }

    /**
     * Для свойства типа «Список»: по IBLOCK_PROPERTY_ID и VALUE (ID варианта) возвращает текст варианта.
     * Если объект не похож на значение списка или вариант не найден — null.
     */
    private function resolveListEnumDisplayValue(object $v): ?string
    {
        $propertyId = null;
        $enumId = null;
        if (method_exists($v, 'get')) {
            $propertyId = $v->get('IBLOCK_PROPERTY_ID') ?? $v->get('PROPERTY_ID');
            $enumId = $v->get('VALUE');
        }
        if (($propertyId === null || $enumId === null) && method_exists($v, 'getData')) {
            $data = $v->getData();
            $propertyId = $propertyId ?? $data['IBLOCK_PROPERTY_ID'] ?? $data['PROPERTY_ID'] ?? null;
            $enumId = $enumId ?? $data['VALUE'] ?? null;
        }
        if ($propertyId === null || $enumId === null || !is_numeric($enumId) || (int)$enumId <= 0) {
            return null;
        }
        $row = \Bitrix\Iblock\PropertyEnumerationTable::getList([
            'filter' => ['PROPERTY_ID' => (int)$propertyId, 'ID' => (int)$enumId],
            'select' => ['VALUE'],
            'limit' => 1,
        ])->fetch();
        return is_array($row) && isset($row['VALUE']) ? (string)$row['VALUE'] : null;
    }

    /** FIELD_NAME → getFieldName (только D7 ORM) */
    private function fieldNameToGetter(string $field): string
    {
        $camel = str_replace('_', '', ucwords(strtolower($field), '_'));
        return 'get' . $camel;
    }
}