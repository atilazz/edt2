-- AzmoonNegar Standalone SDK MySQL Schema (v0.2.10)
CREATE TABLE IF NOT EXISTS azmoon_questions (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    exam_id BIGINT UNSIGNED NULL,
    title VARCHAR(255) NOT NULL DEFAULT '',
    score VARCHAR(32) NOT NULL DEFAULT '1',
    body_html LONGTEXT NOT NULL COMMENT 'خروجی خام rawHtml از ویرایشگر آزمون‌نگار',
    answer_html LONGTEXT NULL COMMENT 'پاسخ تشریحی اختیاری (rawHtml)',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    INDEX idx_exam_id (exam_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
