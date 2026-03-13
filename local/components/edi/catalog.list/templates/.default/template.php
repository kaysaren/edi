<?php
if (!defined('B_PROLOG_INCLUDED') || B_PROLOG_INCLUDED !== true) {
    die();
}

/** @var array $arResult */
$items = $arResult['ITEMS'] ?? [];
$errorMessage = (string)($arResult['ERROR_MESSAGE'] ?? '');
$sortBy = (string)($arParams['SORT_BY'] ?? 'PRICE');
$sortOrder = (string)($arParams['SORT_ORDER'] ?? 'ASC');
?>

<section class="catalog-list">
    <header class="catalog-list__header">
        <h1 class="catalog-list__title">Каталог товаров</h1>
        <?php if (!empty($arResult['TOTAL_COUNT'])): ?>
            <p class="catalog-list__meta">Найдено: <?= (int)$arResult['TOTAL_COUNT'] ?></p>
        <?php endif; ?>
        <div class="catalog-list__sort">
            <span class="catalog-list__sort-label">Сортировка:</span>
            <a href="?SORT_BY=PRICE&SORT_ORDER=<?= $sortBy === 'PRICE' && $sortOrder === 'ASC' ? 'DESC' : 'ASC' ?>"
               class="catalog-list__sort-link<?= $sortBy === 'PRICE' ? ' catalog-list__sort-link--active' : '' ?>">
                По цене <?= $sortBy === 'PRICE' && $sortOrder === 'DESC' ? '↓' : '↑' ?>
            </a>
            <a href="?SORT_BY=NAME&SORT_ORDER=<?= $sortBy === 'NAME' && $sortOrder === 'ASC' ? 'DESC' : 'ASC' ?>"
               class="catalog-list__sort-link<?= $sortBy === 'NAME' ? ' catalog-list__sort-link--active' : '' ?>">
                По названию
            </a>
            <a href="?SORT_BY=QUANTITY&SORT_ORDER=<?= $sortBy === 'QUANTITY' && $sortOrder === 'ASC' ? 'DESC' : 'ASC' ?>"
               class="catalog-list__sort-link<?= $sortBy === 'QUANTITY' ? ' catalog-list__sort-link--active' : '' ?>">
                По остатку
            </a>
        </div>
    </header>

    <?php if (empty($items)): ?>
        <div class="catalog-list__empty">
            <?= $errorMessage !== '' ? htmlspecialchars($errorMessage) : 'Товары не найдены' ?>
        </div>
    <?php else: ?>
        <ul class="catalog-list__grid">
            <?php foreach ($items as $item): ?>
                <li class="catalog-card">
                    <?php if (!empty($item['PREVIEW_PICTURE_SRC'])): ?>
                        <a class="catalog-card__media" href="<?= htmlspecialchars($item['DETAIL_PAGE_URL']) ?>">
                            <img class="catalog-card__img" src="<?= htmlspecialchars($item['PREVIEW_PICTURE_SRC']) ?>"
                                 alt="<?= htmlspecialchars($item['NAME']) ?>">
                        </a>
                    <?php endif; ?>
                    <div class="catalog-card__body">
                        <h2 class="catalog-card__title">
                            <a class="catalog-card__link" href="<?= htmlspecialchars($item['DETAIL_PAGE_URL']) ?>">
                                <?= htmlspecialchars($item['NAME']) ?>
                            </a>
                        </h2>
                        <?php if ($item['PREVIEW_TEXT'] !== ''): ?>
                            <p class="catalog-card__preview"><?= htmlspecialchars($item['PREVIEW_TEXT']) ?></p>
                        <?php endif; ?>
                        <div class="catalog-card__price">
                            <?= $item['PRICE_FORMATTED'] ?>
                        </div>
                        <div class="catalog-card__quantity<?= !$item['AVAILABLE'] ? ' catalog-card__quantity--zero' : '' ?>">
                            Остаток: <?= (int)$item['QUANTITY'] ?>
                        </div>
                        <a class="catalog-card__btn" href="<?= htmlspecialchars($item['DETAIL_PAGE_URL']) ?>">Подробнее</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
</section>
