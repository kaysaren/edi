<?php
if (!defined("B_PROLOG_INCLUDED") || B_PROLOG_INCLUDED !== true) die();

$items = $arResult["ITEMS"] ?? [];
$errorMessage = (string)($arResult["ERROR_MESSAGE"] ?? '');
?>

<section class="content-list">
    <header class="content-list__header">
        <div class="content-list__title">Список</div>
        <?php if (!empty($arResult["TOTAL_COUNT"])): ?>
            <div class="content-list__meta">Всего: <?= (int)$arResult["TOTAL_COUNT"] ?></div>
        <?php endif; ?>
    </header>

    <?php if (empty($items)): ?>
        <div class="content-list__empty">
            <?= htmlspecialchars($errorMessage !== '' ? $errorMessage : 'Элементы не найдены') ?>
        </div>
    <?php else: ?>
        <div class="content-list__grid">
            <?php foreach ($items as $arItem): ?>
                <?php
                $name = (string)($arItem["NAME"] ?? '');
                $url = (string)($arItem["DETAIL_PAGE_URL"] ?? '#');
                $previewSrc = (string)($arItem["PREVIEW_PICTURE_SRC"] ?? '');
                $date = (string)($arItem["ACTIVE_FROM_FORMATTED"] ?? '');
                $author = (string)($arItem["AUTHOR_NAME"] ?? '');
                $gallery = $arItem["GALLARY"] ?? [];
                ?>
                <article class="content-card">
                    <?php if ($previewSrc !== ''): ?>
                        <a class="content-card__media" href="<?= htmlspecialchars($url) ?>">
                            <img class="content-card__img" src="<?= htmlspecialchars($previewSrc) ?>" alt="<?= htmlspecialchars($name) ?>">
                        </a>
                    <?php endif; ?>

                    <div class="content-card__body">
                        <div class="content-card__top">
                            <h3 class="content-card__title">
                                <a class="content-card__link" href="<?= htmlspecialchars($url) ?>">
                                    <?= htmlspecialchars($name) ?>
                                </a>
                            </h3>

                            <?php if ($date !== '' || $author !== ''): ?>
                                <div class="content-card__sub">
                                    <?php if ($date !== ''): ?>
                                        <span class="content-card__date"><?= htmlspecialchars($date) ?></span>
                                    <?php endif; ?>
                                    <?php if ($author !== ''): ?>
                                        <span class="content-card__author"><?= htmlspecialchars($author) ?></span>
                                    <?php endif; ?>
                                </div>
                            <?php endif; ?>
                        </div>

                        <?php if (!empty($arItem["PREVIEW_TEXT"])): ?>
                            <div class="content-card__preview">
                                <?= $arItem["PREVIEW_TEXT"] ?>
                            </div>
                        <?php endif; ?>

                        <?php if (!empty($arItem["DOP_TEXT"])): ?>
                            <div class="content-card__html">
                                <?= $arItem["DOP_TEXT"] ?>
                            </div>
                        <?php endif; ?>

                        <dl class="content-card__props">
                            <?php if (!empty($arItem["SPISOK"])): ?>
                                <div class="content-card__prop">
                                    <dt>Список</dt>
                                    <dd><?= htmlspecialchars((string)$arItem["SPISOK"]) ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($arItem["NUMBER"])): ?>
                                <div class="content-card__prop">
                                    <dt>Число</dt>
                                    <dd><?= htmlspecialchars((string)$arItem["NUMBER"]) ?></dd>
                                </div>
                            <?php endif; ?>
                            <?php if (!empty($arItem["STRING"])): ?>
                                <div class="content-card__prop">
                                    <dt>Строка</dt>
                                    <dd><?= htmlspecialchars((string)$arItem["STRING"]) ?></dd>
                                </div>
                            <?php endif; ?>
                        </dl>

                        <?php if (is_array($gallery) && !empty($gallery)): ?>
                            <div class="content-card__gallery">
                                <?php foreach ($gallery as $img): ?>
                                    <?php if (!is_string($img) || $img === '') continue; ?>
                                    <a class="content-card__thumb" href="<?= htmlspecialchars($img) ?>" target="_blank" rel="noopener">
                                        <img src="<?= htmlspecialchars($img) ?>" alt="">
                                    </a>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>

                        <div class="content-card__actions">
                            <a class="content-card__btn" href="<?= htmlspecialchars($url) ?>">Подробнее</a>
                            <?php if (!empty($arItem["CAN_EDIT"]) && !empty($arItem["EDIT_LINK"])): ?>
                                <a class="content-card__btn content-card__btn--ghost" href="<?= htmlspecialchars((string)$arItem["EDIT_LINK"]) ?>" target="_blank" rel="noopener">
                                    Редактировать
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>