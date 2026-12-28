PRAGMA foreign_keys = ON;
PRAGMA synchronous = OFF;
PRAGMA journal_mode = MEMORY;

BEGIN TRANSACTION;


DROP TABLE IF EXISTS completed_works;
DROP TABLE IF EXISTS appointments;
DROP TABLE IF EXISTS master_specialization;
DROP TABLE IF EXISTS master_schedule;
DROP TABLE IF EXISTS service_prices;
DROP TABLE IF EXISTS services;
DROP TABLE IF EXISTS masters;
DROP TABLE IF EXISTS clients;
DROP TABLE IF EXISTS car_categories;


CREATE TABLE car_categories (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL UNIQUE
);


CREATE TABLE services (
    id INTEGER PRIMARY KEY,
    name TEXT NOT NULL,
    duration_min INTEGER NOT NULL CHECK(duration_min > 0)
);


CREATE TABLE service_prices (
    id INTEGER PRIMARY KEY,
    service_id INTEGER NOT NULL,
    category_id INTEGER NOT NULL,
    price REAL NOT NULL CHECK(price >= 0),
    UNIQUE (service_id, category_id),
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE,
    FOREIGN KEY (category_id) REFERENCES car_categories(id) ON DELETE RESTRICT
);


CREATE TABLE masters (
    id INTEGER PRIMARY KEY,
    last_name TEXT NOT NULL,
    first_name TEXT NOT NULL,
    middle_name TEXT,
    phone TEXT,
    hire_date TEXT NOT NULL DEFAULT (date('now')),
    dismissal_date TEXT,
    revenue_percent REAL NOT NULL DEFAULT 0
        CHECK(revenue_percent >= 0 AND revenue_percent <= 100)
);


CREATE TABLE master_schedule (
    id INTEGER PRIMARY KEY,
    master_id INTEGER NOT NULL,
    weekday INTEGER NOT NULL CHECK(weekday BETWEEN 1 AND 7),
    start_time TEXT NOT NULL,
    end_time TEXT NOT NULL,
    UNIQUE (master_id, weekday),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE
);


CREATE TABLE master_specialization (
    id INTEGER PRIMARY KEY,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    UNIQUE (master_id, service_id),
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE CASCADE,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE CASCADE
);


CREATE TABLE clients (
    id INTEGER PRIMARY KEY,
    last_name TEXT NOT NULL,
    first_name TEXT NOT NULL,
    phone TEXT UNIQUE
);


CREATE TABLE appointments (
    id INTEGER PRIMARY KEY,
    client_id INTEGER NOT NULL,
    master_id INTEGER NOT NULL,
    service_id INTEGER NOT NULL,
    scheduled_at TEXT NOT NULL,
    status TEXT NOT NULL DEFAULT 'planned'
        CHECK(status IN ('planned', 'completed', 'cancelled')),
    FOREIGN KEY (client_id) REFERENCES clients(id) ON DELETE RESTRICT,
    FOREIGN KEY (master_id) REFERENCES masters(id) ON DELETE RESTRICT,
    FOREIGN KEY (service_id) REFERENCES services(id) ON DELETE RESTRICT
);

CREATE TABLE completed_works (
    id INTEGER PRIMARY KEY,
    appointment_id INTEGER NOT NULL UNIQUE,
    completed_at TEXT NOT NULL DEFAULT (datetime('now')),
    amount REAL NOT NULL CHECK(amount >= 0),
    FOREIGN KEY (appointment_id) REFERENCES appointments(id) ON DELETE RESTRICT
);

CREATE INDEX idx_masters_last_name ON masters(last_name);
CREATE INDEX idx_services_name ON services(name);
CREATE INDEX idx_appointments_master ON appointments(master_id);
CREATE INDEX idx_appointments_scheduled ON appointments(scheduled_at);
CREATE INDEX idx_completed_works_date ON completed_works(completed_at);


-- Категории автомобилей
INSERT INTO car_categories (id, name) VALUES
(1, 'Легковой'),
(2, 'Грузовой'),
(3, 'Внедорожник');

-- Услуги
INSERT INTO services (id, name, duration_min) VALUES
(1, 'Замена масла', 30),
(2, 'Замена тормозных колодок', 60),
(3, 'Диагностика двигателя', 90),
(4, 'Шиномонтаж', 40),
(5, 'Развал-схождение', 60);

-- Цены по категориям
INSERT INTO service_prices (id, service_id, category_id, price) VALUES
(1, 1, 1, 1500.0),   -- Замена масла, легковой
(2, 1, 2, 2500.0),   -- Замена масла, грузовой
(3, 1, 3, 2000.0),   -- Замена масла, внедорожник
(4, 2, 1, 3000.0),
(5, 2, 2, 5000.0),
(6, 2, 3, 4000.0),
(7, 3, 1, 2000.0),
(8, 3, 2, 3500.0),
(9, 3, 3, 3000.0),
(10, 4, 1, 1200.0),
(11, 4, 2, 2000.0),
(12, 4, 3, 1600.0),
(13, 5, 1, 2500.0),
(14, 5, 3, 3000.0);

-- Мастера (1 уволен, чтобы проверить требование)
INSERT INTO masters (id, last_name, first_name, middle_name, phone, hire_date, dismissal_date, revenue_percent) VALUES
(1, 'Иванов', 'Иван', 'Иванович', '+7-900-111-11-11', '2020-03-01', NULL, 30.0),
(2, 'Петров', 'Пётр', 'Петрович', '+7-900-222-22-22', '2021-06-15', NULL, 25.0),
(3, 'Сидоров', 'Сидор', 'Сидорович', '+7-900-333-33-33', '2019-01-10', '2024-12-31', 20.0),
(4, 'Кузнецов', 'Алексей', 'Николаевич', '+7-900-444-44-44', '2022-09-01', NULL, 35.0);

-- График мастеров
INSERT INTO master_schedule (id, master_id, weekday, start_time, end_time) VALUES
(1, 1, 1, '09:00', '18:00'),
(2, 1, 3, '09:00', '18:00'),
(3, 1, 5, '09:00', '18:00'),
(4, 2, 2, '10:00', '19:00'),
(5, 2, 4, '10:00', '19:00'),
(6, 2, 6, '10:00', '15:00'),
(7, 3, 1, '08:00', '17:00'),
(8, 3, 2, '08:00', '17:00'),
(9, 4, 3, '12:00', '21:00'),
(10, 4, 5, '12:00', '21:00'),
(11, 4, 7, '10:00', '16:00');

-- Специализация мастеров
INSERT INTO master_specialization (id, master_id, service_id) VALUES
(1, 1, 1),  -- Иванов: замена масла
(2, 1, 2),  -- Иванов: тормозные колодки
(3, 2, 3),  -- Петров: диагностика
(4, 2, 5),  -- Петров: развал-схождение
(5, 3, 1),  -- Сидоров: замена масла
(6, 4, 4),  -- Кузнецов: шиномонтаж
(7, 4, 2);  -- Кузнецов: тормозные колодки

-- Клиенты
INSERT INTO clients (id, last_name, first_name, phone) VALUES
(1, 'Смирнов', 'Олег', '+7-900-555-55-55'),
(2, 'Волкова', 'Мария', '+7-900-666-66-66'),
(3, 'Морозов', 'Дмитрий', '+7-900-777-77-77');

-- Предварительные записи
INSERT INTO appointments (id, client_id, master_id, service_id, scheduled_at, status) VALUES
(1, 1, 1, 1, '2026-12-15 10:00', 'completed'),
(2, 2, 1, 2, '2026-12-16 11:00', 'completed'),
(3, 3, 2, 3, '2026-12-17 09:00', 'completed'),
(4, 1, 4, 4, '2026-12-18 14:00', 'planned'),
(5, 2, 2, 5, '2026-12-19 16:00', 'planned'),
(6, 3, 3, 1, '2024-11-01 10:00', 'completed');

-- Выполненные работы
INSERT INTO completed_works (id, appointment_id, completed_at, amount) VALUES
(1, 1, '2026-12-15 10:35', 1500.0),
(2, 2, '2026-12-16 12:10', 3000.0),
(3, 3, '2026-12-17 10:40', 2000.0),
(4, 6, '2024-11-01 10:45', 1500.0);

COMMIT;