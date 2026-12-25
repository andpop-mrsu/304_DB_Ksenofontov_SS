<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'Выполненные работы';
$errorMessage = null;
$master = null;
$works = [];
$masterId = isset($_GET['master_id']) ? (int)$_GET['master_id'] : 0;

try {
    $database = createStoDatabase();
    $master = fetchMasterById($database, $masterId);
    if ($master === null) {
        $errorMessage = "Мастер #{$masterId} не найден.";
    } else {
        $works = fetchCompletedWorksByMaster($database, $masterId);
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка работы с БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1>Выполненные работы: <?= $master !== null ? htmlspecialchars(formatMasterFullName($master), ENT_QUOTES, 'UTF-8') : '' ?></h1>
<p><a class="top-link" href="index.php">К списку мастеров</a></p>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($master !== null): ?>
    <?php if ($works === []): ?>
        <p>Выполненных работ нет.</p>
    <?php else: ?>
        <table>
            <thead>
                <tr>
                    <th>Дата</th>
                    <th>Услуга</th>
                    <th>Стоимость</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($works as $work): ?>
                    <tr>
                        <td><?= htmlspecialchars($work['work_date'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($work['service_name'], ENT_QUOTES, 'UTF-8') ?></td>
                        <td><?= htmlspecialchars($work['amount'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
<?php endif; ?>

<?php require __DIR__ . '/layout_footer.php'; ?>