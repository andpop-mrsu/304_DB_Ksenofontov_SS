<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'Удаление мастера';
$errorMessage = null;
$master = null;
$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

try {
    $database = createStoDatabase();

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        deleteMaster($database, $id);
        header('Location: index.php');
        exit;
    }

    $master = fetchMasterById($database, $id);
    if ($master === null) {
        $errorMessage = "Мастер #{$id} не найден.";
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка работы с БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1>Удаление мастера</h1>
<p><a class="top-link" href="index.php">К списку мастеров</a></p>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<?php if ($master !== null): ?>
    <p>Вы действительно хотите удалить мастера
        <strong><?= htmlspecialchars(formatMasterFullName($master), ENT_QUOTES, 'UTF-8') ?></strong>?</p>
    <form method="post" action="master_delete.php?id=<?= (int)$master['id'] ?>">
        <button type="submit">Удалить</button>
        <a href="index.php">Отмена</a>
    </form>
<?php endif; ?>

<?php require __DIR__ . '/layout_footer.php'; ?>