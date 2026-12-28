<?php

declare(strict_types=1);

const STO_DATABASE_FILE = __DIR__ . '/car_service.db';

function createStoDatabase(string $databaseFile = STO_DATABASE_FILE): PDO
{
    if (!is_file($databaseFile)) {
        throw new RuntimeException("Файл базы данных не найден: {$databaseFile}");
    }

    $database = new PDO('sqlite:' . $databaseFile);
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

    return $database;
}

/**
 * @return array<int, array{id: int, full_name: string}>
 */
function fetchMasters(PDO $database): array
{
    $statement = $database->prepare(
        'SELECT id, last_name, first_name, middle_name
         FROM masters
         ORDER BY last_name, first_name, middle_name'
    );
    $statement->execute();

    $masters = [];
    foreach ($statement->fetchAll() as $row) {
        $fullName = trim(
            $row['last_name'] . ' ' . $row['first_name'] . ' ' . ($row['middle_name'] ?? '')
        );

        $masters[(int)$row['id']] = [
            'id' => (int)$row['id'],
            'full_name' => $fullName,
        ];
    }

    return $masters;
}

/**
 * @return list<array{
 *     master_id: int,
 *     master_full_name: string,
 *     work_date: string,
 *     service_name: string,
 *     amount: string
 * }>
 */
function fetchCompletedWorks(PDO $database, ?int $masterId = null): array
{
    $query = 'SELECT
                  m.id AS master_id,
                  m.last_name,
                  m.first_name,
                  m.middle_name,
                  cw.completed_at AS work_date,
                  s.name AS service_name,
                  cw.amount AS amount
              FROM completed_works AS cw
              INNER JOIN appointments AS a ON a.id = cw.appointment_id
              INNER JOIN masters AS m ON m.id = a.master_id
              INNER JOIN services AS s ON s.id = a.service_id';

    if ($masterId !== null) {
        $query .= ' WHERE m.id = :master_id';
    }

    $query .= ' ORDER BY m.last_name, m.first_name, cw.completed_at';

    $statement = $database->prepare($query);

    if ($masterId !== null) {
        $statement->bindValue(':master_id', $masterId, PDO::PARAM_INT);
    }

    $statement->execute();

    $works = [];
    foreach ($statement->fetchAll() as $row) {
        $fullName = trim(
            $row['last_name'] . ' ' . $row['first_name'] . ' ' . ($row['middle_name'] ?? '')
        );

        $works[] = [
            'master_id' => (int)$row['master_id'],
            'master_full_name' => $fullName,
            'work_date' => (string)$row['work_date'],
            'service_name' => (string)$row['service_name'],
            'amount' => number_format((float)$row['amount'], 2, '.', ' '),
        ];
    }

    return $works;
}