<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

/**
 * @param array<int, array{id: int, full_name: string}> $availableMasters
 */
function readSelectedMasterId(array $availableMasters): ?int
{
    echo 'Доступные мастера:' . PHP_EOL;
    foreach ($availableMasters as $master) {
        echo '  ' . $master['id'] . ' - ' . $master['full_name'] . PHP_EOL;
    }

    while (true) {
        echo 'Введите номер мастера (Enter - все мастера): ';

        $input = fgets(STDIN);
        if ($input === false) {
            return null;
        }

        $input = trim($input);
        if ($input === '') {
            return null;
        }

        if (ctype_digit($input) && isset($availableMasters[(int)$input])) {
            return (int)$input;
        }

        echo "Некорректный номер мастера «{$input}». Повторите ввод." . PHP_EOL;
    }
}

/**
 * @param list<array{
 *     master_id: int,
 *     master_full_name: string,
 *     work_date: string,
 *     service_name: string,
 *     amount: string
 * }> $completedWorks
 */
function renderCompletedWorksTable(array $completedWorks): void
{
    if ($completedWorks === []) {
        echo 'Выполненные работы не найдены.' . PHP_EOL;
        return;
    }

    $headers = ['№ мастера', 'ФИО', 'Дата работы', 'Услуга', 'Стоимость'];

    $rows = [];
    foreach ($completedWorks as $work) {
        $rows[] = [
            (string)$work['master_id'],
            $work['master_full_name'],
            $work['work_date'],
            $work['service_name'],
            $work['amount'],
        ];
    }

    $columnWidths = [];
    foreach ($headers as $index => $header) {
        $columnWidths[$index] = mb_strlen($header);
    }
    foreach ($rows as $row) {
        foreach ($row as $index => $cell) {
            $columnWidths[$index] = max($columnWidths[$index], mb_strlen($cell));
        }
    }

    $renderSeparator = static function (string $left, string $middle, string $right) use ($columnWidths): string {
        $segments = array_map(
            static fn (int $width): string => str_repeat('─', $width + 2),
            $columnWidths
        );

        return $left . implode($middle, $segments) . $right;
    };

    $renderRow = static function (array $cells) use ($columnWidths): string {
        $paddedCells = [];
        foreach ($cells as $index => $cell) {
            $paddedCells[] = ' ' . $cell . str_repeat(' ', $columnWidths[$index] - mb_strlen($cell)) . ' ';
        }

        return '│' . implode('│', $paddedCells) . '│';
    };

    echo $renderSeparator('┌', '┬', '┐') . PHP_EOL;
    echo $renderRow($headers) . PHP_EOL;
    echo $renderSeparator('├', '┼', '┤') . PHP_EOL;
    foreach ($rows as $row) {
        echo $renderRow($row) . PHP_EOL;
    }
    echo $renderSeparator('└', '┴', '┘') . PHP_EOL;
}

function main(): void
{
    try {
        $database = createStoDatabase();
    } catch (RuntimeException $exception) {
        fwrite(STDERR, $exception->getMessage() . PHP_EOL);
        exit(1);
    }

    $availableMasters = fetchMasters($database);
    $selectedMasterId = readSelectedMasterId($availableMasters);
    $completedWorks = fetchCompletedWorks($database, $selectedMasterId);

    renderCompletedWorksTable($completedWorks);
}

main();