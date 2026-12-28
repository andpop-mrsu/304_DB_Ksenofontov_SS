<?php

declare(strict_types=1);

require __DIR__ . '/repository.php';

$pageTitle = 'Предварительная запись';
$errorMessage = null;
$successMessage = null;
$services = [];
$clients = [];
$masters = [];
$slots = [];
$selectedServiceId = 0;
$selectedMasterId = 0;
$selectedClientId = 0;
$selectedDate = date('Y-m-d');
$selectedTime = '';

try {
    $database = createStoDatabase();
    $services = fetchServices($database);
    $clients = fetchClients($database);

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $selectedServiceId = (int)($_POST['service_id'] ?? 0);
        $selectedMasterId = (int)($_POST['master_id'] ?? 0);
        $selectedClientId = (int)($_POST['client_id'] ?? 0);
        $selectedDate = (string)($_POST['date'] ?? '');
        $selectedTime = (string)($_POST['time'] ?? '');

        if ($selectedServiceId > 0) {
            $masters = fetchMastersByService($database, $selectedServiceId);
        }
        if ($selectedMasterId > 0 && $selectedServiceId > 0) {
            $duration = $services[$selectedServiceId]['duration_min'] ?? 30;
            $slots = fetchAvailableTimeSlots($database, $selectedMasterId, $selectedDate, $duration);
        }

        if (isset($_POST['save'])) {
            if ($selectedServiceId <= 0 || $selectedMasterId <= 0 || $selectedClientId <= 0
                || $selectedDate === '' || $selectedTime === '') {
                $errorMessage = 'Заполните все поля формы.';
            } else {
                saveAppointment($database, [
                    'client_id' => $selectedClientId,
                    'master_id' => $selectedMasterId,
                    'service_id' => $selectedServiceId,
                    'scheduled_at' => $selectedDate . ' ' . $selectedTime,
                ]);
                $successMessage = 'Запись сохранена.';
            }
        }
    } else {
        $selectedServiceId = isset($_GET['service_id']) ? (int)$_GET['service_id'] : 0;
        $selectedMasterId = isset($_GET['master_id']) ? (int)$_GET['master_id'] : 0;
        $selectedDate = (string)($_GET['date'] ?? date('Y-m-d'));

        if ($selectedServiceId > 0) {
            $masters = fetchMastersByService($database, $selectedServiceId);
        }
        if ($selectedMasterId > 0 && $selectedServiceId > 0) {
            $duration = $services[$selectedServiceId]['duration_min'] ?? 30;
            $slots = fetchAvailableTimeSlots($database, $selectedMasterId, $selectedDate, $duration);
        }
    }
} catch (Throwable $exception) {
    $errorMessage = 'Ошибка работы с БД: ' . $exception->getMessage();
}

require __DIR__ . '/layout_header.php';
?>
<h1>Предварительная запись</h1>
<p><a class="top-link" href="index.php">К списку мастеров</a></p>

<?php if ($errorMessage !== null): ?>
    <p class="error"><?= htmlspecialchars($errorMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>
<?php if ($successMessage !== null): ?>
    <p class="success"><?= htmlspecialchars($successMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<form class="data" method="post" action="appointment_form.php">
    <label for="service_id">Услуга</label>
    <select id="service_id" name="service_id">
        <option value="0">Выберите услугу</option>
        <?php foreach ($services as $service): ?>
            <option value="<?= $service['id'] ?>"
                <?= $service['id'] === $selectedServiceId ? 'selected' : '' ?>>
                <?= htmlspecialchars($service['name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="master_id">Мастер</label>
    <select id="master_id" name="master_id">
        <option value="0">Выберите мастера</option>
        <?php foreach ($masters as $master): ?>
            <option value="<?= $master['id'] ?>"
                <?= $master['id'] === $selectedMasterId ? 'selected' : '' ?>>
                <?= htmlspecialchars($master['full_name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>
    <div class="field-note">Показываются только мастера, оказывающие выбранную услугу.</div>

    <label for="date">Дата</label>
    <input type="date" id="date" name="date"
           value="<?= htmlspecialchars($selectedDate, ENT_QUOTES, 'UTF-8') ?>">

    <label for="time">Время</label>
    <select id="time" name="time">
        <option value="">Выберите время</option>
        <?php foreach ($slots as $slot): ?>
            <option value="<?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?>"
                <?= $slot === $selectedTime ? 'selected' : '' ?>>
                <?= htmlspecialchars($slot, ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>

    <label for="client_id">Клиент</label>
    <select id="client_id" name="client_id">
        <option value="0">Выберите клиента</option>
        <?php foreach ($clients as $client): ?>
            <option value="<?= $client['id'] ?>"
                <?= $client['id'] === $selectedClientId ? 'selected' : '' ?>>
                <?= htmlspecialchars($client['full_name'], ENT_QUOTES, 'UTF-8') ?>
            </option>
        <?php endforeach; ?>
    </select>

    <button type="submit" name="save" value="1">Записать</button>
</form>

<?php require __DIR__ . '/layout_footer.php'; ?>