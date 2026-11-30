CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    email VARCHAR(254) COLLATE utf8mb4_unicode_ci NOT NULL,
    password_hash VARCHAR(255) NOT NULL,
    perfil ENUM('funcionario', 'administrador') NOT NULL DEFAULT 'funcionario',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT users_email_unique UNIQUE (email),
    CONSTRAINT users_perfil_valid CHECK (perfil IN ('funcionario', 'administrador'))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS tickets (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id INT UNSIGNED NOT NULL,
    titulo VARCHAR(120) NOT NULL,
    descricao TEXT NOT NULL,
    categoria ENUM('hardware', 'software', 'rede', 'outros') NOT NULL,
    prioridade ENUM('baixa', 'media', 'alta') NOT NULL,
    status ENUM('pendente', 'em_atendimento', 'resolvido') NOT NULL DEFAULT 'pendente',
    resposta TEXT NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    seed_key VARCHAR(40) COLLATE utf8mb4_bin NULL,
    CONSTRAINT tickets_seed_key_unique UNIQUE (seed_key),
    CONSTRAINT tickets_user_fk FOREIGN KEY (user_id) REFERENCES users (id)
        ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT tickets_categoria_valid CHECK (categoria IN ('hardware', 'software', 'rede', 'outros')),
    CONSTRAINT tickets_prioridade_valid CHECK (prioridade IN ('baixa', 'media', 'alta')),
    CONSTRAINT tickets_status_valid CHECK (status IN ('pendente', 'em_atendimento', 'resolvido')),
    INDEX tickets_user_status (user_id, status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
