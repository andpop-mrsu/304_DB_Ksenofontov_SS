<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'Удаление записи графика';
$errorMessage = null;
$row = null;
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $database = createStoDatabase();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        deleteSchedule($database, $id);
        header('Location: index.php');
        exit;
    }

    $row = fetchScheduleById($database, $id);
    if ($row === null) {
        $errorMessage = 'Запись графика не найдена.';
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка работы с БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1>Удаление записи графика</h1>
<p><a class="top-link" href="index.php">К списку мастеров</a></p>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($row !== null): ?>
    <p>Удалить запись графика на
        <strong><?= htmlspecialchars(formatWeekday($row['weekday']), ENT_QUOTES, 'UTF-8') ?></strong>
        (<?= htmlspecialchars($row['start_time'], ENT_QUOTES, 'UTF-8') ?> - <?= htmlspecialchars($row['end_time'], ENT_QUOTES, 'UTF-8') ?>)?</p>
    <form method="post" action="schedule_delete.php?id=<?= (int)$row['id'] ?>">
        <button type="submit">Удалить</button>
        <a href="schedule.php?master_id=<?= (int)$row['master_id'] ?>">Отмена</a>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/layout_footer.php'; ?>