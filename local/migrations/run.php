<?php

/**
 * Запуск миграций. Вызвать из браузера (под авторизованным админом) или из CLI:
 * php run.php
 */

$_SERVER['DOCUMENT_ROOT'] = dirname(__DIR__, 2);
require $_SERVER['DOCUMENT_ROOT'] . '/bitrix/modules/main/include/prolog_before.php';

require __DIR__ . '/MigrationRunner.php';

if (!\Bitrix\Main\Loader::includeModule('main')) {
    die('Module main not found');
}

$isCli = (php_sapi_name() === 'cli');
if (!$isCli) {
    global $USER;
    if (!$USER->IsAdmin()) {
        die('Access denied');
    }
}

$runner = new MigrationRunner();
$result = $runner->run();

if ($result['errors'] !== []) {
    foreach ($result['errors'] as $msg) {
        echo 'Error: ' . $msg . "\n";
    }
}
if ($result['ran'] !== []) {
    foreach ($result['ran'] as $name) {
        echo 'Applied: ' . $name . "\n";
    }
} elseif ($result['errors'] === []) {
    echo "Nothing to migrate.\n";
}
