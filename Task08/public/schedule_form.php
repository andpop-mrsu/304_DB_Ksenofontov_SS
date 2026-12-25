<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'Запись графика';
$errorMessage = null;
$successMessage = null;
$row = [
    'id' => 0,
    'master_id' => isset($_GET['master_id']) ? (int)$_GET['master_id'] : 0,
    'weekday' => 1,
    'start_time' => '09:00',
    'end_time' => '18:00',
];

try {
    $database = createStoDatabase();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $row['id'] = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $row['master_id'] = isset($_POST['master_id']) ? (int)$_POST['master_id'] : 0;
        $row['weekday'] = (int)($_POST['weekday'] ?? 1);
        $row['start_time'] = (string)($_POST['start_time'] ?? '09:00');
        $row['end_time'] = (string)($_POST['end_time'] ?? '18:00');

        if ($row['weekday'] < 1 || $row['weekday'] > 7) {
            $errorMessage = 'День недели должен быть от 1 до 7.';
        } elseif ($row['start_time'] >= $row['end_time']) {
            $errorMessage = 'Время начала должно быть меньше времени окончания.';
        } else {
            saveSchedule($database, $row);
            $successMessage = 'Запись графика сохранена.';
        }
    } elseif (isset($_GET['id']) && (int)$_GET['id'] > 0) {
        $loaded = fetchScheduleById($database, (int)$_GET['id']);
        if ($loaded === null) {
            $errorMessage = 'Запись графика не найдена.';
        } else {
            $row = $loaded;
        }
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка работы с БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1><?= $row['id'] > 0 ? 'Редактирование записи графика' : 'Новая запись графика' ?></h1>
<p><a class="top-link" href="schedule.php?master_id=<?= (int)$row['master_id'] ?>">К графику мастера</a></p>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<?php if ($successMessage !== null): ?>
    <p class="success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form class="data" method="post" action="schedule_form.php">
    <input type="hidden" name="id" value="<?= (int)$row['id'] ?>">
    <input type="hidden" name="master_id" value="<?= (int)$row['master_id'] ?>">

    <label for="weekday">День недели</label>
    <select id="weekday" name="weekday">
        <?php for ($d = 1; $d <= 7; $d++): ?>
            <option value="<?= $d ?>" <?= $row['weekday'] === $d ? 'selected' : '' ?>>
                <?= htmlspecialchars(formatWeekday($d), ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endfor; ?>
    </select>

    <label for="start_time">Начало</label>
    <input type="time" id="start_time" name="start_time"
           value="<?= htmlspecialchars($row['start_time'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="end_time">Конец</label>
    <input type="time" id="end_time" name="end_time"
           value="<?= htmlspecialchars($row['end_time'], ENT_QUOTES, 'UTF-8') ?>">

    <button type="submit">Сохранить</button>
</form>

<?php require __DIR__ . '/layout_footer.php'; ?>