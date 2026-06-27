<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';

$pdo = Database::connection();

// ── Tạo bảng users (ánh xạ từ user_info trong ttnd.sql) ──────────
$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id          INT(11)      NOT NULL AUTO_INCREMENT,
    username    VARCHAR(50)  NOT NULL,
    password    VARCHAR(255) NOT NULL,
    fullname    VARCHAR(100) NOT NULL,
    birthday    DATE         DEFAULT NULL,
    gender      ENUM('Nam','Nữ') DEFAULT NULL,
    email       VARCHAR(100) NOT NULL,
    created_at  TIMESTAMP    NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY username (username),
    UNIQUE KEY email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

// ── Tạo bảng questions (ánh xạ tên cột sang schema ttnd.sql) ─────
// correct_answer lưu số nguyên 1-4 (1=A, 2=B, 3=C, 4=D) theo ttnd.sql,
// nhưng code PHP dùng ký tự A-D, nên thêm cột correct_option để tương thích.
$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS questions (
    id             INT(11)       NOT NULL AUTO_INCREMENT,
    grade          VARCHAR(20)   NOT NULL,
    level          VARCHAR(50)   NOT NULL,
    subject        VARCHAR(100)  DEFAULT 'Lịch Sử',
    question       TEXT          NOT NULL,
    option_a       VARCHAR(500)  NOT NULL,
    option_b       VARCHAR(500)  NOT NULL,
    option_c       VARCHAR(500)  NOT NULL,
    option_d       VARCHAR(500)  NOT NULL,
    correct_answer TINYINT(4)    NOT NULL COMMENT '1=A 2=B 3=C 4=D',
    correct_option CHAR(1)       AS (ELT(correct_answer,'A','B','C','D')) STORED,
    explanation    TEXT          DEFAULT NULL,
    created_at     DATETIME      DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_grade_level (grade, level)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_vietnamese_ci;
SQL);

// ── Tạo bảng exam_attempts ────────────────────────────────────────
$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS exam_attempts (
    id                  INT(11)      NOT NULL AUTO_INCREMENT,
    user_id             INT(11)      NOT NULL,
    exam_code           VARCHAR(50)  NOT NULL,
    title               VARCHAR(200) NOT NULL,
    grade               VARCHAR(20)  NOT NULL,
    level               VARCHAR(50)  NOT NULL,
    total_questions     INT(11)      NOT NULL,
    time_limit_minutes  INT(11)      NOT NULL,
    correct_count       INT(11)      DEFAULT 0,
    score               DECIMAL(4,2) DEFAULT 0.00,
    status              ENUM('in_progress','completed') NOT NULL DEFAULT 'in_progress',
    started_at          DATETIME     NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at        DATETIME     DEFAULT NULL,
    PRIMARY KEY (id),
    KEY idx_user_status (user_id, status),
    CONSTRAINT fk_attempts_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

// ── Tạo bảng attempt_questions (giữ chi tiết từng câu) ───────────
// Bảng này bổ sung so với ttnd.sql gốc để giữ lại tính năng xem lại đáp án.
$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS attempt_questions (
    id              INT(11)  NOT NULL AUTO_INCREMENT,
    attempt_id      INT(11)  NOT NULL,
    question_id     INT(11)  NOT NULL,
    sort_order      INT(11)  NOT NULL,
    selected_option CHAR(1)  DEFAULT NULL,
    is_correct      TINYINT(1) DEFAULT 0,
    PRIMARY KEY (id),
    UNIQUE KEY uq_attempt_question (attempt_id, question_id),
    KEY idx_attempt (attempt_id),
    CONSTRAINT fk_aq_attempt  FOREIGN KEY (attempt_id)  REFERENCES exam_attempts(id) ON DELETE CASCADE,
    CONSTRAINT fk_aq_question FOREIGN KEY (question_id) REFERENCES questions(id)     ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL);

// ── Tạo bảng login_logs ───────────────────────────────────────────
$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS login_logs (
    id          INT(11)      NOT NULL AUTO_INCREMENT,
    user_id     INT(11)      NOT NULL,
    login_time  DATETIME     DEFAULT CURRENT_TIMESTAMP,
    ip_address  VARCHAR(45)  DEFAULT NULL,
    user_agent  VARCHAR(500) DEFAULT NULL,
    status      ENUM('success','failed') DEFAULT 'success',
    PRIMARY KEY (id),
    KEY idx_user_login (user_id, login_time),
    CONSTRAINT fk_logs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_vietnamese_ci;
SQL);

// ── Tạo bảng user_statistics ─────────────────────────────────────
$pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS user_statistics (
    id            INT(11)      NOT NULL AUTO_INCREMENT,
    user_id       INT(11)      NOT NULL,
    total_exams   INT(11)      DEFAULT 0,
    avg_score     DECIMAL(5,2) DEFAULT 0.00,
    highest_score INT(11)      DEFAULT 0,
    lowest_score  INT(11)      DEFAULT 0,
    rank_level    ENUM('yếu','trung bình','khá','tốt') DEFAULT 'yếu',
    last_exam_date DATETIME    DEFAULT NULL,
    updated_at    DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    UNIQUE KEY uq_user (user_id),
    CONSTRAINT fk_stats_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_vietnamese_ci;
SQL);

// ── Seed: câu hỏi mẫu (chỉ khi bảng còn rỗng) ───────────────────
$count = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
if ($count > 0) {
    echo "Database đã có dữ liệu ({$count} câu hỏi). Bỏ qua seed.\n";
} else {
    // correct_answer: 1=A, 2=B, 3=C, 4=D
    $questions = [
        [12, 'Nhận biết', 'Ai là vị vua đầu tiên của nhà Nguyễn?',            'Gia Long',                'Minh Mạng',                     'Tự Đức',                     'Khải Định',            1],
        [12, 'Nhận biết', 'Chiến thắng Điện Biên Phủ diễn ra năm nào?',       '1945',                    '1954',                          '1975',                       '1930',                 2],
        [12, 'Thông hiểu','Cách mạng tháng Tám năm 1945 có ý nghĩa gì?',      'Giành độc lập',           'Thống nhất đất nước',           'Xóa bỏ chế độ phong kiến',   'Lật đổ ách đô hộ Pháp',4],
        [12, 'Thông hiểu','Hội nghị TW Đảng lần 2 (2/1930) quyết định gì?',   'Thành lập Đảng',          'Đấu tranh giành độc lập',       'Khởi nghĩa giành chính quyền','Xây dựng chính quyền Xô viết',2],
        [12, 'Vận dụng',  'Đường lối đổi mới (1986) nhấn mạnh yếu tố nào?',   'Kinh tế thị trường XHCN','Công nghiệp hóa nhanh',         'Tập trung nông nghiệp',       'Bao cấp toàn diện',   1],
        [12, 'Vận dụng',  'Chiến dịch Hồ Chí Minh kết thúc ngày nào?',        '30/4/1975',               '2/9/1945',                      '19/5/1959',                  '27/1/1973',            1],
        [11, 'Nhận biết', 'Nước Đại Việt được thành lập năm nào?',             '938',                     '1010',                          '1428',                       '1802',                 1],
        [11, 'Nhận biết', 'Lý Thái Tổ dời đô về đâu?',                        'Hoa Lư',                  'Thăng Long',                    'Phú Xuân',                   'Gia Định',             2],
        [11, 'Thông hiểu','Phong trào Đông Du do ai khởi xướng?',              'Phan Bội Châu',           'Phan Châu Trinh',               'Nguyễn Ái Quốc',             'Hoàng Hoa Thám',       1],
        [11, 'Thông hiểu','Khởi nghĩa Yên Bái (1930) thuộc tổ chức nào?',     'Việt Nam Quốc dân đảng', 'Đảng Cộng sản',                 'Cần Vương',                  'Thanh niên Cách mạng', 1],
        [11, 'Vận dụng',  'Tại sao nhà Trần đánh thắng quân Nguyên?',         'Nhân dân đồng lòng',     'Vũ khí vượt trội',              'Đồng minh mạnh',             'Địa hình thuận lợi',   1],
        [10, 'Nhận biết', 'Văn hóa Đông Sơn nổi tiếng với hiện vật nào?',     'Trống đồng',              'Đồ gốm',                        'Ruộng bậc thang',            'Chùa tháp',            1],
        [10, 'Nhận biết', 'Bác Hồ đọc Tuyên ngôn độc lập ở đâu?',            'Quảng trường Ba Đình',   'Dinh Độc Lập',                  'Nhà hát lớn',                'Hồ Gươm',              1],
        [10, 'Thông hiểu','Chế độ phong kiến phương Bắc kết thúc khi nào?',   '938',                     '1010',                          '1858',                       '1945',                 1],
        [10, 'Thông hiểu','Kháng chiến chống Tống lần 3 dưới triều ai?',       'Lý',                      'Trần',                          'Lê',                         'Nguyễn',               2],
        [10, 'Vận dụng',  'Ý nghĩa thành lập Đảng Cộng sản VN (1930)?',       'Có đảng lãnh đạo CM',    'Giải phóng giai cấp',           'Xây dựng nhà nước',          'Đổi mới kinh tế',      1],
        [12, 'Nhận biết', 'Hiệp định Geneva (1954) chia VN tại vĩ tuyến?',     '14',                      '17',                            '19',                         '20',                   2],
        [12, 'Thông hiểu','Chính sách "khoán 100" gắn với giai đoạn nào?',     'Đổi mới',                 'Kháng chiến',                   'Xây dựng CNXH',              'Thời kỳ bao cấp',      1],
        [12, 'Vận dụng',  'Vai trò nhân dân trong kháng chiến chống Mỹ?',      'Là lực lượng chính',     'Hỗ trợ phụ',                    'Chỉ cung ứng lương thực',    'Không tham gia',       1],
        [11, 'Nhận biết', 'Trận Bạch Đằng (938) do ai chỉ huy?',              'Ngô Quyền',               'Lê Hoàn',                       'Lý Thái Tổ',                 'Trần Hưng Đạo',        1],
        [10, 'Vận dụng',  'Tại sao cần bảo tồn di sản văn hóa?',             'Giữ bản sắc dân tộc',    'Phục vụ du lịch',               'Tăng thuế',                  'Thay thế giáo dục',    1],
    ];

    $stmt = $pdo->prepare(
        'INSERT INTO questions (grade, level, question, option_a, option_b, option_c, option_d, correct_answer)
         VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
    );

    foreach ($questions as $q) {
        $stmt->execute($q);
    }

    echo 'Khởi tạo database thành công: ' . count($questions) . " câu hỏi mẫu.\n";
}

// ── Seed: tài khoản demo ─────────────────────────────────────────
$exists = $pdo->prepare('SELECT id FROM users WHERE username = ?');
$exists->execute(['admin']);
if (!$exists->fetch()) {
    $pdo->prepare(
        'INSERT INTO users (username, password, fullname, email, birthday, gender)
         VALUES (?, ?, ?, ?, ?, ?)'
    )->execute(['admin', password_hash('123456', PASSWORD_DEFAULT), 'Nguyễn Văn A', 'admin@example.com', '2000-01-01', 'Nam']);
    echo "Tài khoản demo: username=admin, password=123456\n";
}

echo "Hoàn tất init_db.\n";
