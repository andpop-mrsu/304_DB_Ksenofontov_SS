<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'График мастера';
$errorMessage = null;
$master = null;
$schedule = [];
$masterId = isset($_GET['master_id']) ? (int)$_GET['master_id'] : 0;

try {
    $database = createStoDatabase();
    $master = fetchMasterById($database, $masterId);
    if ($master === null) {
        $errorMessage = "Мастер #{$masterId} не найден.";
    } else {
        $schedule = fetchSchedule($database, $masterId);
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка работы с БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1>График: <?= $master !== null ? htmlspecialchars(formatMasterFullName($master), ENT_QUOTES, 'UTF-8') : '' ?></h1>
<p><a class="top-link" href="index.php">К списку мастеров</a></p>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($master !== null): ?>
    <?php if ($schedule === []): ?>
        <p>Записей о графике нет.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>День недели</th>
                    <th>Начало</th>
                    <th>Конец</th>
                    <th>Действия</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($schedule as $row): ?>
                    <tr>
                        <td><?= htmlspecialchars($row['weekday_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['start_time'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($row['end_time'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td class="actions">
                            <a href="schedule_form.php?id=<?= $row['id'] ?>">Редактировать</a>
                            <a href="schedule_delete.php?id=<?= $row['id'] ?>">Удалить</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>

    <p><a href="schedule_form.php?master_id=<?= (int)$master['id'] ?>">Добавить запись в график</a></p>
<?php endif; ?>

<?php require __DIR__ . '/layout_footer.php'; ?>