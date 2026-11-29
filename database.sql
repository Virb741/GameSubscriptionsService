CREATE TABLE users (
    id SERIAL PRIMARY KEY,
    username VARCHAR(60) NOT NULL UNIQUE,
    email VARCHAR(120) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

CREATE TABLE game_services (
    id SERIAL PRIMARY KEY,
    code VARCHAR(50) NOT NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    description TEXT NOT NULL
);

CREATE TABLE subscription_plans (
    id SERIAL PRIMARY KEY,
    service_id INT NOT NULL REFERENCES game_services(id) ON DELETE CASCADE,
    title VARCHAR(100) NOT NULL,
    price NUMERIC(10, 2) NOT NULL,
    duration_days INT NOT NULL CHECK (duration_days > 0)
);

CREATE TABLE subscriptions (
    id SERIAL PRIMARY KEY,
    user_id INT NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    plan_id INT NOT NULL REFERENCES subscription_plans(id) ON DELETE RESTRICT,
    status VARCHAR(20) NOT NULL DEFAULT 'active' CHECK (status IN ('active', 'cancelled', 'expired')),
    auto_renew BOOLEAN NOT NULL DEFAULT TRUE,
    starts_at TIMESTAMP NOT NULL,
    expires_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT NOW()
);

-- Тестовый пользователь (пароль: 123456)
INSERT INTO users (username, email, password_hash) VALUES
('alex_gamer', 'alex@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'),
('kira_pro', 'kira@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi');

-- Твой игровой сервис и тарифы
INSERT INTO game_services (code, name, description) VALUES
('dungeon_pass', 'DungeonPass Cloud', 'Доступ к облачным сессиям, закрытым рейдам и сезонному луту.'),
('arena_plus', 'ArenaPlus Ranked', 'Расширенная статистика матчей, приоритетный подбор и косметика.');

INSERT INTO subscription_plans (service_id, title, price, duration_days) VALUES
(1, 'Месяц', 499.00, 30),
(1, 'Квартал', 1290.00, 90),
(1, 'Год', 4490.00, 365),
(2, 'Месяц', 299.00, 30),
(2, 'Полгода', 1490.00, 180);