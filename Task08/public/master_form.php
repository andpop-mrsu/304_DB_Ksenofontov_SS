<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'Мастер';
$errorMessage = null;
$successMessage = null;
$services = [];
$selectedServiceIds = [];
$master = [
    'id' => 0,
    'last_name' => '',
    'first_name' => '',
    'middle_name' => '',
    'phone' => '',
    'hire_date' => date('Y-m-d'),
    'dismissal_date' => '',
    'revenue_percent' => '0',
];

try {
    $database = createStoDatabase();
    $services = fetchServices($database);

    $id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $master['id'] = isset($_POST['id']) ? (int)$_POST['id'] : 0;
        $master['last_name'] = trim((string)($_POST['last_name'] ?? ''));
        $master['first_name'] = trim((string)($_POST['first_name'] ?? ''));
        $master['middle_name'] = trim((string)($_POST['middle_name'] ?? ''));
        $master['phone'] = trim((string)($_POST['phone'] ?? ''));
        $master['hire_date'] = (string)($_POST['hire_date'] ?? date('Y-m-d'));
        $master['dismissal_date'] = (string)($_POST['dismissal_date'] ?? '');
        $master['revenue_percent'] = (string)($_POST['revenue_percent'] ?? '0');
        $selectedServiceIds = array_map('intval', (array)($_POST['service_ids'] ?? []));

        if ($master['last_name'] === '' || $master['first_name'] === '') {
            $errorMessage = 'Фамилия и имя обязательны.';
        } elseif (!is_numeric($master['revenue_percent']) || (float)$master['revenue_percent'] < 0 || (float)$master['revenue_percent'] > 100) {
            $errorMessage = 'Процент выручки должен быть числом от 0 до 100.';
        } else {
            $savedId = saveMaster($database, $master, $selectedServiceIds);
            $successMessage = 'Данные мастера сохранены.';
            $master = fetchMasterById($database, $savedId) ?? $master;
            $selectedServiceIds = fetchMasterSpecializationIds($database, $savedId);
        }
    } elseif ($id > 0) {
        $loaded = fetchMasterById($database, $id);
        if ($loaded === null) {
            $errorMessage = "Мастер #{$id} не найден.";
        } else {
            $master = $loaded;
            $selectedServiceIds = fetchMasterSpecializationIds($database, $id);
        }
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка работы с БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1><?= $master['id'] > 0 ? 'Редактирование мастера' : 'Новый мастер' ?></h1>
<p><a class="top-link" href="index.php">К списку мастеров</a></p>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<?php if ($successMessage !== null): ?>
    <p class="success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form class="data" method="post" action="master_form.php">
    <input type="hidden" name="id" value="<?= (int)$master['id'] ?>">

    <label for="last_name">Фамилия</label>
    <input type="text" id="last_name" name="last_name" required
           value="<?= htmlspecialchars($master['last_name'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="first_name">Имя</label>
    <input type="text" id="first_name" name="first_name" required
           value="<?= htmlspecialchars($master['first_name'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="middle_name">Отчество</label>
    <input type="text" id="middle_name" name="middle_name"
           value="<?= htmlspecialchars($master['middle_name'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="phone">Телефон</label>
    <input type="text" id="phone" name="phone"
           value="<?= htmlspecialchars($master['phone'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="hire_date">Дата приема</label>
    <input type="date" id="hire_date" name="hire_date"
           value="<?= htmlspecialchars($master['hire_date'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="dismissal_date">Дата увольнения (пусто, если работает)</label>
    <input type="date" id="dismissal_date" name="dismissal_date"
           value="<?= htmlspecialchars($master['dismissal_date'], ENT_QUOTES, 'UTF-8') ?>">

    <label for="revenue_percent">Процент выручки</label>
    <input type="number" id="revenue_percent" name="revenue_percent" step="0.1" min="0" max="100"
           value="<?= htmlspecialchars($master['revenue_percent'], ENT_QUOTES, 'UTF-8') ?>">

    <label>Специализация</label>
    <div class="field-note">Отметьте услуги, которые мастер может выполнять.</div>
    <?php foreach ($services as $service): ?>
        <label style="font-weight:normal;">
            <input type="checkbox" name="service_ids[]" value="<?= $service['id'] ?>"
                <?= in_array($service['id'], $selectedServiceIds, true) ? 'checked' : '' ?>>
            <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>
            (<?= $service['duration_min'] ?> мин)
        </label>
    <?php endforeach; ?>

    <button type="submit">Сохранить</button>
</form>

<?php require __DIR__ . '/layout_footer.php'; ?>