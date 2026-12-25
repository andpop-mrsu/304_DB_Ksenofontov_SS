<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'Мастера СТО';
$masters = [];
$errorMessage = null;

try {
    $database = createStoDatabase();
    $masters = fetchMasters($database);
} catch (Throwable $exception) {
    $errorMessage = 'Не удалось получить данные из БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1>Мастера СТО</h1>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($masters === []): ?>
    <p>Мастера не найдены.</p>
<?php else: ?>
    <table>
        <thead>
            <tr>
                <th>ФИО</th>
                <th>Телефон</th>
                <th>Дата приема</th>
                <th>Специализация</th>
                <th>Действия</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($masters as $master): ?>
                <tr>
                    <td><?= htmlspecialchars($master['full_name'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($master['phone'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($master['hire_date'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td><?= htmlspecialchars($master['specializations'], ENT_QUOTES, 'UTF-8') ?></td>
                    <td class="actions">
                        <a href="master_form.php?id=<?= $master['id'] ?>">Редактировать</a>
                        <a href="master_delete.php?id=<?= $master['id'] ?>">Удалить</a>
                        <a href="schedule.php?master_id=<?= $master['id'] ?>">График</a>
                        <a href="completed_works.php?master_id=<?= $master['id'] ?>">Выполненные работы</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
<?php endif; ?>

<p><a href="master_form.php">Добавить мастера</a></p>
<p><a href="appointment_form.php">Записать клиента к мастеру</a></p>

<?php require __DIR__ . '/layout_footer.php'; ?>