-- =============================================================================
-- ExamPro database schema
-- Import this file into your MySQL database (phpMyAdmin -> Import) after
-- creating the database on InfinityFree.
-- =============================================================================

SET FOREIGN_KEY_CHECKS = 0;

-- -----------------------------------------------------------------------------
-- Users (admins and students share this table, separated by `role`)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id            INT AUTO_INCREMENT PRIMARY KEY,
    full_name     VARCHAR(120)        NOT NULL,
    phone         VARCHAR(30)         NOT NULL UNIQUE,
    email         VARCHAR(150)        DEFAULT NULL,
    grade         VARCHAR(40)         DEFAULT NULL,
    sex           ENUM('male','female','other') DEFAULT NULL,
    password_hash VARCHAR(255)        NOT NULL,
    role          ENUM('admin','student') NOT NULL DEFAULT 'student',
    is_active     TINYINT(1)          NOT NULL DEFAULT 1,
    created_at    TIMESTAMP           NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Exams
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS exams (
    id               INT AUTO_INCREMENT PRIMARY KEY,
    title            VARCHAR(200)   NOT NULL,
    description      TEXT,
    grade            VARCHAR(40)    DEFAULT NULL,
    duration_minutes INT            NOT NULL DEFAULT 30,
    pass_percent     INT            NOT NULL DEFAULT 50,
    price            DECIMAL(10,2)  NOT NULL DEFAULT 0.00,
    shuffle_questions TINYINT(1)    NOT NULL DEFAULT 1,
    shuffle_options   TINYINT(1)    NOT NULL DEFAULT 1,
    max_attempts     INT            NOT NULL DEFAULT 1,
    is_published     TINYINT(1)     NOT NULL DEFAULT 0,
    created_by       INT            DEFAULT NULL,
    created_at       TIMESTAMP      NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_exam_creator FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Questions (multiple choice, 4 options)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS questions (
    id             INT AUTO_INCREMENT PRIMARY KEY,
    exam_id        INT          NOT NULL,
    question_text  TEXT         NOT NULL,
    option_a       VARCHAR(500) NOT NULL,
    option_b       VARCHAR(500) NOT NULL,
    option_c       VARCHAR(500) DEFAULT NULL,
    option_d       VARCHAR(500) DEFAULT NULL,
    correct_option ENUM('a','b','c','d') NOT NULL,
    marks          INT          NOT NULL DEFAULT 1,
    sort_order     INT          NOT NULL DEFAULT 0,
    CONSTRAINT fk_question_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Enrollments (access control to an exam + its notes)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS enrollments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    exam_id     INT NOT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    created_at  TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uniq_enroll (user_id, exam_id),
    CONSTRAINT fk_enroll_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_enroll_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Payments (manual / offline approval flow)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS payments (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT NOT NULL,
    exam_id     INT NOT NULL,
    amount      DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    method      VARCHAR(60)   DEFAULT NULL,
    reference   VARCHAR(120)  DEFAULT NULL,
    proof_path  VARCHAR(255)  DEFAULT NULL,
    status      ENUM('pending','approved','rejected') NOT NULL DEFAULT 'pending',
    reviewed_by INT           DEFAULT NULL,
    created_at  TIMESTAMP     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_pay_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_pay_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Notes / learning materials
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS notes (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    exam_id     INT          DEFAULT NULL,
    title       VARCHAR(200) NOT NULL,
    description TEXT,
    file_path   VARCHAR(255) NOT NULL,
    file_name   VARCHAR(200) NOT NULL,
    uploaded_by INT          DEFAULT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_note_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Exam attempts
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS attempts (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    user_id         INT NOT NULL,
    exam_id         INT NOT NULL,
    status          ENUM('in_progress','submitted','auto_submitted') NOT NULL DEFAULT 'in_progress',
    score           INT          NOT NULL DEFAULT 0,
    total_marks     INT          NOT NULL DEFAULT 0,
    total_questions INT          NOT NULL DEFAULT 0,
    percent         DECIMAL(5,2) NOT NULL DEFAULT 0.00,
    passed          TINYINT(1)   NOT NULL DEFAULT 0,
    cheat_warnings  INT          NOT NULL DEFAULT 0,
    started_at      TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    expires_at      DATETIME     DEFAULT NULL,
    submitted_at    DATETIME     DEFAULT NULL,
    CONSTRAINT fk_attempt_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_attempt_exam FOREIGN KEY (exam_id) REFERENCES exams(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Individual answers within an attempt
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS answers (
    id              INT AUTO_INCREMENT PRIMARY KEY,
    attempt_id      INT NOT NULL,
    question_id     INT NOT NULL,
    selected_option ENUM('a','b','c','d') DEFAULT NULL,
    is_correct      TINYINT(1) NOT NULL DEFAULT 0,
    UNIQUE KEY uniq_answer (attempt_id, question_id),
    CONSTRAINT fk_answer_attempt  FOREIGN KEY (attempt_id)  REFERENCES attempts(id)  ON DELETE CASCADE,
    CONSTRAINT fk_answer_question FOREIGN KEY (question_id) REFERENCES questions(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- -----------------------------------------------------------------------------
-- Security / anti-cheat event log
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS security_log (
    id          INT AUTO_INCREMENT PRIMARY KEY,
    user_id     INT          DEFAULT NULL,
    attempt_id  INT          DEFAULT NULL,
    event_type  VARCHAR(60)  NOT NULL,
    detail      VARCHAR(255) DEFAULT NULL,
    ip_address  VARCHAR(45)  DEFAULT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

SET FOREIGN_KEY_CHECKS = 1;

-- -----------------------------------------------------------------------------
-- NOTE: The administrator account is NOT seeded here (passwords must be hashed
-- by PHP). After importing this schema, open setup.php in your browser once to
-- create the first admin account, then delete setup.php.
-- -----------------------------------------------------------------------------
