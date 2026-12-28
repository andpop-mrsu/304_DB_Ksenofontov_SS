<?php

declare(strict_types=1);

const STO_DATABASE_FILE = __DIR__ . '/../data/car_service.db';

function createStoDatabase(string $databaseFile = STO_DATABASE_FILE): PDO
{
    if (!is_file($databaseFile)) {
        throw new RuntimeException("Файл базы данных не найден: {$databaseFile}");
    }

    $database = new PDO('sqlite:' . $databaseFile);
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $database->exec('PRAGMA foreign_keys = ON');

    return $database;
}

/* Мастера */

/**
 * @return list<array{
 *     id: int, full_name: string, phone: string, hire_date: string,
 *     dismissal_date: string, revenue_percent: string, specializations: string
 * }>
 */
function fetchMasters(PDO $database): array
{
    $statement = $database->prepare(
        'SELECT
             m.id, m.last_name, m.first_name, m.middle_name, m.phone,
             m.hire_date, m.dismissal_date, m.revenue_percent,
             GROUP_CONCAT(s.name, \', \') AS specializations
         FROM masters AS m
         LEFT JOIN master_specialization AS ms ON ms.master_id = m.id
         LEFT JOIN services AS s ON s.id = ms.service_id
         GROUP BY m.id
         ORDER BY m.last_name, m.first_name, m.middle_name'
    );
    $statement->execute();

    $masters = [];
    foreach ($statement->fetchAll() as $row) {
        $masters[] = [
            'id' => (int)$row['id'],
            'full_name' => formatMasterFullName($row),
            'phone' => (string)($row['phone'] ?? ''),
            'hire_date' => (string)$row['hire_date'],
            'dismissal_date' => (string)($row['dismissal_date'] ?? ''),
            'revenue_percent' => (string)$row['revenue_percent'],
            'specializations' => (string)($row['specializations'] ?? ''),
        ];
    }

    return $masters;
}

/**
 * @return array{id: int, last_name: string, first_name: string, middle_name: string,
 *     phone: string, hire_date: string, dismissal_date: string, revenue_percent: string}|null
 */
function fetchMasterById(PDO $database, int $id): ?array
{
    $statement = $database->prepare(
        'SELECT id, last_name, first_name, middle_name, phone, hire_date,
                dismissal_date, revenue_percent
         FROM masters WHERE id = :id'
    );
    $statement->bindValue(':id', $id, PDO::PARAM_INT);
    $statement->execute();

    $row = $statement->fetch();
    if ($row === false) {
        return null;
    }

    return [
        'id' => (int)$row['id'],
        'last_name' => (string)$row['last_name'],
        'first_name' => (string)$row['first_name'],
        'middle_name' => (string)($row['middle_name'] ?? ''),
        'phone' => (string)($row['phone'] ?? ''),
        'hire_date' => (string)$row['hire_date'],
        'dismissal_date' => (string)($row['dismissal_date'] ?? ''),
        'revenue_percent' => (string)$row['revenue_percent'],
    ];
}

/**
 * @param list<int> $serviceIds
 */
function saveMaster(PDO $database, array $data, array $serviceIds): int
{
    $database->beginTransaction();
    try {
        if (!empty($data['id'])) {
            $statement = $database->prepare(
                'UPDATE masters SET last_name = :last_name, first_name = :first_name,
                     middle_name = :middle_name, phone = :phone, hire_date = :hire_date,
                     dismissal_date = :dismissal_date, revenue_percent = :revenue_percent
                 WHERE id = :id'
            );
            $statement->bindValue(':id', (int)$data['id'], PDO::PARAM_INT);
        } else {
            $statement = $database->prepare(
                'INSERT INTO masters (last_name, first_name, middle_name, phone,
                     hire_date, dismissal_date, revenue_percent)
                 VALUES (:last_name, :first_name, :middle_name, :phone,
                     :hire_date, :dismissal_date, :revenue_percent)'
            );
        }

        $statement->bindValue(':last_name', $data['last_name']);
        $statement->bindValue(':first_name', $data['first_name']);
        $statement->bindValue(':middle_name', $data['middle_name'] ?: null);
        $statement->bindValue(':phone', $data['phone'] ?: null);
        $statement->bindValue(':hire_date', $data['hire_date']);
        $statement->bindValue(':dismissal_date', $data['dismissal_date'] ?: null);
        $statement->bindValue(':revenue_percent', (float)$data['revenue_percent']);
        $statement->execute();

        $masterId = !empty($data['id']) ? (int)$data['id'] : (int)$database->lastInsertId();

        $database->prepare('DELETE FROM master_specialization WHERE master_id = :id')
            ->execute([':id' => $masterId]);

        $insertSpec = $database->prepare(
            'INSERT INTO master_specialization (master_id, service_id)
             VALUES (:master_id, :service_id)'
        );
        foreach ($serviceIds as $serviceId) {
            $insertSpec->execute([
                ':master_id' => $masterId,
                ':service_id' => $serviceId,
            ]);
        }

        $database->commit();
        return $masterId;
    } catch (Throwable $exception) {
        $database->rollBack();
        throw $exception;
    }
}

function deleteMaster(PDO $database, int $id): void
{
    $database->prepare('DELETE FROM masters WHERE id = :id')
        ->execute([':id' => $id]);
}

/** @return list<int> */
function fetchMasterSpecializationIds(PDO $database, int $masterId): array
{
    $statement = $database->prepare(
        'SELECT service_id FROM master_specialization WHERE master_id = :id'
    );
    $statement->bindValue(':id', $masterId, PDO::PARAM_INT);
    $statement->execute();

    return array_map('intval', array_column($statement->fetchAll(), 'service_id'));
}

/* Услуги */

/** @return array<int, array{id: int, name: string, duration_min: int}> */
function fetchServices(PDO $database): array
{
    $statement = $database->prepare('SELECT id, name, duration_min FROM services ORDER BY name');
    $statement->execute();

    $services = [];
    foreach ($statement->fetchAll() as $row) {
        $services[(int)$row['id']] = [
            'id' => (int)$row['id'],
            'name' => (string)$row['name'],
            'duration_min' => (int)$row['duration_min'],
        ];
    }
    return $services;
}

/* График */

/** @return list<array{id: int, weekday: int, weekday_name: string, start_time: string, end_time: string}> */
function fetchSchedule(PDO $database, int $masterId): array
{
    $statement = $database->prepare(
        'SELECT id, weekday, start_time, end_time
         FROM master_schedule
         WHERE master_id = :id
         ORDER BY weekday, start_time'
    );
    $statement->bindValue(':id', $masterId, PDO::PARAM_INT);
    $statement->execute();

    $schedule = [];
    foreach ($statement->fetchAll() as $row) {
        $schedule[] = [
            'id' => (int)$row['id'],
            'weekday' => (int)$row['weekday'],
            'weekday_name' => formatWeekday((int)$row['weekday']),
            'start_time' => (string)$row['start_time'],
            'end_time' => (string)$row['end_time'],
        ];
    }
    return $schedule;
}

/** @return array{id: int, master_id: int, weekday: int, start_time: string, end_time: string}|null */
function fetchScheduleById(PDO $database, int $id): ?array
{
    $statement = $database->prepare(
        'SELECT id, master_id, weekday, start_time, end_time FROM master_schedule WHERE id = :id'
    );
    $statement->bindValue(':id', $id, PDO::PARAM_INT);
    $statement->execute();
    $row = $statement->fetch();
    if ($row === false) {
        return null;
    }

    return [
        'id' => (int)$row['id'],
        'master_id' => (int)$row['master_id'],
        'weekday' => (int)$row['weekday'],
        'start_time' => (string)$row['start_time'],
        'end_time' => (string)$row['end_time'],
    ];
}

function saveSchedule(PDO $database, array $data): int
{
    if (!empty($data['id'])) {
        $statement = $database->prepare(
            'UPDATE master_schedule SET weekday = :weekday, start_time = :start_time, end_time = :end_time
             WHERE id = :id'
        );
        $statement->bindValue(':id', (int)$data['id'], PDO::PARAM_INT);
    } else {
        $statement = $database->prepare(
            'INSERT INTO master_schedule (master_id, weekday, start_time, end_time)
             VALUES (:master_id, :weekday, :start_time, :end_time)'
        );
        $statement->bindValue(':master_id', (int)$data['master_id'], PDO::PARAM_INT);
    }

    $statement->bindValue(':weekday', (int)$data['weekday'], PDO::PARAM_INT);
    $statement->bindValue(':start_time', $data['start_time']);
    $statement->bindValue(':end_time', $data['end_time']);
    $statement->execute();

    return !empty($data['id']) ? (int)$data['id'] : (int)$database->lastInsertId();
}

function deleteSchedule(PDO $database, int $id): void
{
    $database->prepare('DELETE FROM master_schedule WHERE id = :id')
        ->execute([':id' => $id]);
}

/* Выполненные работы */

/** @return list<array{work_date: string, service_name: string, amount: string}> */
function fetchCompletedWorksByMaster(PDO $database, int $masterId): array
{
    $statement = $database->prepare(
        'SELECT cw.completed_at AS work_date, s.name AS service_name, cw.amount
         FROM completed_works AS cw
         INNER JOIN appointments AS a ON a.id = cw.appointment_id
         INNER JOIN services AS s ON s.id = a.service_id
         WHERE a.master_id = :id
         ORDER BY cw.completed_at'
    );
    $statement->bindValue(':id', $masterId, PDO::PARAM_INT);
    $statement->execute();

    $works = [];
    foreach ($statement->fetchAll() as $row) {
        $works[] = [
            'work_date' => (string)$row['work_date'],
            'service_name' => (string)$row['service_name'],
            'amount' => number_format((float)$row['amount'], 2, '.', ' '),
        ];
    }
    return $works;
}

/* Предварительная запись */

/**
 * @return array<int, array{id: int, full_name: string}>
 */
function fetchMastersByService(PDO $database, int $serviceId): array
{
    $statement = $database->prepare(
        'SELECT m.id, m.last_name, m.first_name, m.middle_name
         FROM masters AS m
         INNER JOIN master_specialization AS ms ON ms.master_id = m.id
         WHERE ms.service_id = :service_id
           AND m.dismissal_date IS NULL
         ORDER BY m.last_name, m.first_name'
    );
    $statement->bindValue(':service_id', $serviceId, PDO::PARAM_INT);
    $statement->execute();

    $masters = [];
    foreach ($statement->fetchAll() as $row) {
        $masters[(int)$row['id']] = [
            'id' => (int)$row['id'],
            'full_name' => formatMasterFullName($row),
        ];
    }
    return $masters;
}

/**
 * @return list<string>
 */
function fetchAvailableTimeSlots(PDO $database, int $masterId, string $date, int $durationMin): array
{
    if ($date === '') {
        return [];
    }

    $weekday = (int)date('N', strtotime($date));

    $statement = $database->prepare(
        'SELECT start_time, end_time FROM master_schedule
         WHERE master_id = :master_id AND weekday = :weekday
         ORDER BY start_time'
    );
    $statement->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $statement->bindValue(':weekday', $weekday, PDO::PARAM_INT);
    $statement->execute();
    $scheduleRows = $statement->fetchAll();

    if ($scheduleRows === []) {
        return [];
    }

    $busyStmt = $database->prepare(
        'SELECT scheduled_at FROM appointments
         WHERE master_id = :master_id
           AND date(scheduled_at) = :date
           AND status IN (\'planned\', \'completed\')'
    );
    $busyStmt->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    $busyStmt->bindValue(':date', $date);
    $busyStmt->execute();
    $busyTimes = array_map(
        static fn(array $r): string => substr((string)$r['scheduled_at'], 11, 5),
        $busyStmt->fetchAll()
    );

    $slots = [];
    foreach ($scheduleRows as $scheduleRow) {
        $start = strtotime($date . ' ' . $scheduleRow['start_time']);
        $end = strtotime($date . ' ' . $scheduleRow['end_time']);
        $step = max($durationMin, 30) * 60;

        for ($time = $start; $time + $durationMin * 60 <= $end; $time += $step) {
            $slot = date('H:i', $time);
            if (!in_array($slot, $busyTimes, true)) {
                $slots[] = $slot;
            }
        }
    }

    return $slots;
}

function saveAppointment(PDO $database, array $data): int
{
    $statement = $database->prepare(
        'INSERT INTO appointments (client_id, master_id, service_id, scheduled_at, status)
         VALUES (:client_id, :master_id, :service_id, :scheduled_at, \'planned\')'
    );
    $statement->bindValue(':client_id', (int)$data['client_id'], PDO::PARAM_INT);
    $statement->bindValue(':master_id', (int)$data['master_id'], PDO::PARAM_INT);
    $statement->bindValue(':service_id', (int)$data['service_id'], PDO::PARAM_INT);
    $statement->bindValue(':scheduled_at', $data['scheduled_at']);
    $statement->execute();

    return (int)$database->lastInsertId();
}

/** @return array<int, array{id: int, full_name: string}> */
function fetchClients(PDO $database): array
{
    $statement = $database->prepare('SELECT id, last_name, first_name FROM clients ORDER BY last_name');
    $statement->execute();

    $clients = [];
    foreach ($statement->fetchAll() as $row) {
        $clients[(int)$row['id']] = [
            'id' => (int)$row['id'],
            'full_name' => trim($row['last_name'] . ' ' . $row['first_name']),
        ];
    }
    return $clients;
}

/* Вспомогательные */

function formatMasterFullName(array $row): string
{
    return trim(
        $row['last_name'] . ' ' . $row['first_name'] . ' ' . ($row['middle_name'] ?? '')
    );
}

function formatWeekday(int $weekday): string
{
    return match ($weekday) {
        1 => 'Понедельник',
        2 => 'Вторник',
        3 => 'Среда',
        4 => 'Четверг',
        5 => 'Пятница',
        6 => 'Суббота',
        7 => 'Воскресенье',
        default => (string)$weekday,
    };
}