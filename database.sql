DROP TABLE IF EXISTS subscriptions CASCADE;
DROP TABLE IF EXISTS tier_durations CASCADE;
DROP TABLE IF EXISTS tier_features CASCADE;
DROP TABLE IF EXISTS subscription_tiers CASCADE;
DROP TABLE IF EXISTS game_services CASCADE;
DROP TABLE IF EXISTS users CASCADE;

CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE game_services (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL
);

CREATE TABLE subscription_tiers (
    id SERIAL PRIMARY KEY,
    service_id INT NOT NULL REFERENCES game_services(id) ON DELETE CASCADE,
    title VARCHAR(100) NOT NULL,
    tier_rank INT NOT NULL CHECK (tier_rank >= 1),
    description TEXT NOT NULL,
    UNIQUE (service_id, tier_rank)
);

CREATE TABLE tier_features (
    id SERIAL PRIMARY KEY,
    tier_id INT NOT NULL REFERENCES subscription_tiers(id) ON DELETE CASCADE,
    feature_text VARCHAR(200) NOT NULL,
    sort_order INT NOT NULL DEFAULT 1
);

CREATE TABLE tier_durations (
    id SERIAL PRIMARY KEY,
    tier_id INT NOT NULL REFERENCES subscription_tiers(id) ON DELETE CASCADE,
    label VARCHAR(30) NOT NULL,
    duration_days INT NOT NULL CHECK (duration_days > 0),
    monthly_price NUMERIC(10, 2) NOT NULL CHECK (monthly_price >= 0),
    discount_percent INT NOT NULL DEFAULT 0 CHECK (discount_percent BETWEEN 0 AND 90),
    UNIQUE (tier_id, duration_days)
);

CREATE TABLE subscriptions (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    tier_id INT NOT NULL REFERENCES subscription_tiers(id) ON DELETE RESTRICT,
    duration_id INT NOT NULL REFERENCES tier_durations(id) ON DELETE RESTRICT,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'cancelled', 'expired')),
    auto_renew BOOLEAN NOT NULL DEFAULT TRUE,
    paid_price NUMERIC(10, 2) NOT NULL,
    starts_at TIMESTAMP NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

INSERT INTO users (username, email) VALUES
('alex_gamer', 'alex@example.com'),
('kira_pro', 'kira@example.com');

-- Сервис 1: 3 уровня (Plus, Pro, Ultra)
INSERT INTO game_services (code, name, description) VALUES
('rift_pass', 'Rift Chronicles', 'Многопользовательская RPG с сезонами, рейдами и косметикой.'),
('dota_plus_clone', 'Dota Plus', 'Единая подписка с помощником драфта, аналитикой и шардами.'),
('star_fleet', 'StarFleet Tactics', 'Тактический космосим с турнирным режимом и флотами.');

-- Уровни Rift Chronicles
INSERT INTO subscription_tiers (service_id, title, tier_rank, description) VALUES
(1, 'Plus', 1, 'Базовый набор бонусов для комфортной игры.'),
(1, 'Pro', 2, 'Расширенный доступ к сезонным событиям и ускоренному прогрессу.'),
(1, 'Ultra', 3, 'Максимум привилегий, эксклюзивный контент и приоритеты.');

-- Уровень Dota Plus (один уровень)
INSERT INTO subscription_tiers (service_id, title, tier_rank, description) VALUES
(2, 'Standart', 1, 'Полный набор функций подписки на выбранный срок.');

-- Уровни StarFleet Tactics
INSERT INTO subscription_tiers (service_id, title, tier_rank, description) VALUES
(3, 'Plus', 1, 'Базовые чертежи кораблей и расширенный лог боёв.'),
(3, 'Ultra', 2, 'Все чертежи, закрытые сектора и турнирный доступ.');

-- Фичи уровней (id 1..6 в порядке вставки выше)
INSERT INTO tier_features (tier_id, feature_text, sort_order) VALUES
-- Rift Plus (1)
(1, 'Еженедельные сундуки с ресурсами', 1),
(1, 'Доступ к базовому боевому пропуску', 2),
-- Rift Pro (2)
(2, 'Еженедельные сундуки с ресурсами', 1),
(2, 'Доступ к базовому боевому пропуску', 2),
(2, '+35% к опыту и репутации гильдии', 3),
(2, 'Доступ к еженедельным рейдовым ротациям', 4),
-- Rift Ultra (3)
(3, 'Еженедельные сундуки с ресурсами', 1),
(3, 'Доступ к базовому боевому пропуску', 2),
(3, '+35% к опыту и репутации гильдии', 3),
(3, 'Доступ к еженедельным рейдовым ротациям', 4),
(3, 'Эксклюзивные облики и анимации добиваний', 5),
(3, 'Приоритетный вход на перегруженные серверы', 6),
-- Dota Plus (4)
(4, 'Подсказки по сборкам и героям в реальном времени', 1),
(4, 'Еженедельная награда в осколках и квесты героев', 2),
(4, 'Доступ к эксклюзивному магазину наград', 3),
-- StarFleet Plus (5)
(5, 'Базовые чертежи и расширенный лог боёв', 1),
-- StarFleet Ultra (6)
(6, 'Базовые чертежи и расширенный лог боёв', 1),
(6, 'Все чертежи флота и закрытые сектора', 2),
(6, 'Участие в рейтинговых эскадрах', 3);

-- Сроки и скидки: 1 мес (0%), 3 мес (10%), 6 мес (20%), 1 год (30%)
INSERT INTO tier_durations (tier_id, label, duration_days, monthly_price, discount_percent) VALUES
-- Rift Plus (1)
(1, '1 мес', 30, 399.00, 0),
(1, '3 мес', 90, 399.00, 10),
(1, '6 мес', 180, 399.00, 20),
(1, '1 год', 365, 399.00, 30),
-- Rift Pro (2)
(2, '1 мес', 30, 699.00, 0),
(2, '3 мес', 90, 699.00, 10),
(2, '6 мес', 180, 699.00, 20),
(2, '1 год', 365, 699.00, 30),
-- Rift Ultra (3)
(3, '1 мес', 30, 1099.00, 0),
(3, '3 мес', 90, 1099.00, 10),
(3, '6 мес', 180, 1099.00, 20),
(3, '1 год', 365, 1099.00, 30),
-- Dota Plus (4)
(4, '1 мес', 30, 299.00, 0),
(4, '3 мес', 90, 299.00, 10),
(4, '6 мес', 180, 299.00, 20),
(4, '1 год', 365, 299.00, 30),
-- StarFleet Plus (5)
(5, '1 мес', 30, 349.00, 0),
(5, '3 мес', 90, 349.00, 10),
(5, '6 мес', 180, 349.00, 20),
(5, '1 год', 365, 349.00, 30),
-- StarFleet Ultra (6)
(6, '1 мес', 30, 749.00, 0),
(6, '3 мес', 90, 749.00, 10),
(6, '6 мес', 180, 749.00, 20),
(6, '1 год', 365, 749.00, 30);