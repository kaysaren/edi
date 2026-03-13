<?php

declare(strict_types=1);

/**
 * Запуск миграций из /local/migrations/versions/
 * Выполненные миграции сохраняются в опции «edi_migrations_applied».
 */
final class MigrationRunner
{
    private const OPTION_MODULE = 'main';
    private const OPTION_NAME = 'edi_migrations_applied';
    private string $versionsPath;

    public function __construct()
    {
        $this->versionsPath = $_SERVER['DOCUMENT_ROOT'] . '/local/migrations/versions';
    }

    /**
     * @return list<string> Имена файлов миграций (отсортированы)
     */
    public function getPendingMigrations(): array
    {
        $applied = $this->getAppliedMigrations();
        $all = [];
        if (!is_dir($this->versionsPath)) {
            return [];
        }
        foreach (scandir($this->versionsPath) as $file) {
            if ($file === '.' || $file === '..' || substr($file, -4) !== '.php') {
                continue;
            }
            $all[] = $file;
        }
        sort($all);
        return array_values(array_diff($all, $applied));
    }

    /**
     * @return list<string>
     */
    private function getAppliedMigrations(): array
    {
        $raw = \COption::GetOptionString(self::OPTION_MODULE, self::OPTION_NAME, '');
        if ($raw === '') {
            return [];
        }
        $decoded = @unserialize($raw, ['allowed_classes' => false]);
        return is_array($decoded) ? array_values($decoded) : [];
    }

    private function markApplied(string $migrationName): void
    {
        $applied = $this->getAppliedMigrations();
        $applied[] = $migrationName;
        \COption::SetOptionString(self::OPTION_MODULE, self::OPTION_NAME, serialize($applied));
    }

    /**
     * Запускает все неприменённые миграции.
     *
     * @return array{ran: list<string>, errors: list<string>}
     */
    public function run(): array
    {
        $ran = [];
        $errors = [];
        foreach ($this->getPendingMigrations() as $file) {
            $path = $this->versionsPath . '/' . $file;
            if (!is_file($path)) {
                continue;
            }
            try {
                $migration = require $path;
                if (!is_callable($migration['up'] ?? null)) {
                    $errors[] = $file . ': отсутствует callable up';
                    continue;
                }
                ($migration['up'])();
                $this->markApplied($file);
                $ran[] = $file;
            } catch (\Throwable $e) {
                $errors[] = $file . ': ' . $e->getMessage();
            }
        }
        return ['ran' => $ran, 'errors' => $errors];
    }
}
