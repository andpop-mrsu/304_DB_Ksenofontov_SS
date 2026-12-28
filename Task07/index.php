<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$availableMasters = [];
$selectedMasterId = null;
$completedWorks = [];
$errorMessage = null;

try {
    $database = createStoDatabase();
    $availableMasters = fetchMasters($database);

    $requestedMasterId = $_GET['master'] ?? '';
    if (is_string($requestedMasterId) && $requestedMasterId !== '') {
        if (ctype_digit($requestedMasterId) && isset($availableMasters[(int)$requestedMasterId])) {
            $selectedMasterId = (int)$requestedMasterId;
        } else {
            $errorMessage = "Некорректный номер мастера: {$requestedMasterId}";
        }
    }

    $completedWorks = fetchCompletedWorks($database, $selectedMasterId);
} catch (Throwable $exception) {
    $errorMessage = 'Не удалось получить данные из базы данных: ' . $exception->getMessage();
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Услуги, оказанные мастерами СТО</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 2rem;
            color: #222;
        }
        h1 {
            font-size: 1.5rem;
        }
        .error {
            color: #b00020;
            border: 1px solid #b00020;
            background: #fdecea;
            padding: 0.5rem 0.75rem;
        }
        .filter {
            margin: 1rem 0;
        }
        .filter select,
        .filter button {
            font-size: 1rem;
            padding: 0.25rem 0.5rem;
        }
        table {
            border-collapse: collapse;
            width: 100%;
        }
        th, td {
            border: 1px solid #444;
            padding: 0.4rem 0.75rem;
            text-align: left;
        }
        th {
            background: #eeeeee;
        }
        td.num, th.num {
            text-align: right;
        }
        tbody tr:nth-child(even) {
            background: #f7f7f7;
        }
    </style>
</head>
<body>
    <h1>Услуги, оказанные мастерами СТО</h1>

    <?php if ($errorMessage !== null): ?>
        <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="filter" method="get" action="index.php">
        <label for="master">Мастер:</label>
        <select name="master" id="master" onchange="this.form.submit()">
            <option value="">Все мастера</option>
            <?php foreach ($availableMasters as $master): ?>
                <option value="<?= $master['id'] ?>"
                    <?= $master['id'] === $selectedMasterId ? 'selected' : '' ?>>
                    <?= htmlspecialchars($master['full_name'], ENT_QUOTES, 'UTF-8') ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit">Показать</button>
    </form>

    <?php if ($completedWorks === []): ?>
        <p>Выполненные работы не найдены.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th class="num">№ мастера</th>
                    <th>ФИО</th>
                    <th>Дата работы</th>
                    <th>Услуга</th>
                    <th class="num">Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($completedWorks as $work): ?>
                    <tr>
                        <td class="num"><?= $work['master_id'] ?></td>
                        <td><?= htmlspecialchars($work['master_full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($work['work_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($work['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="num"><?= htmlspecialchars($work['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</body>
</html>