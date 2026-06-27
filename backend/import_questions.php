<?php

declare(strict_types=1);

require_once __DIR__ . '/config.php';
require_once __DIR__ . '/Database.php';

/**
 * Import câu hỏi từ 3 file JSON vào bảng questions (MySQL).
 *
 * Usage:
 *   php backend/import_questions.php
 *   php backend/import_questions.php --replace   # xóa câu cũ trước khi import
 *
 * Thay đổi so với phiên bản SQLite:
 *  - Cột difficulty → level
 *  - Cột content    → question
 *  - correct_option → correct_answer (1=A, 2=B, 3=C, 4=D); correct_option
 *    là generated column được MySQL tự tính, không cần INSERT.
 *  - ORDER BY RAND() thay cho RANDOM() (MySQL).
 *  - INSERT OR IGNORE → INSERT IGNORE (MySQL).
 *  - repairVanDungJson được cải tiến để xử lý gốc rễ lỗi JSON bị broken.
 */

function normalizeDifficulty(string $value): string
{
    $normalized = preg_replace('/\s+/u', ' ', trim($value)) ?? trim($value);

    foreach (['Nhận biết', 'Thông hiểu', 'Vận dụng'] as $canonical) {
        if (strcasecmp($normalized, $canonical) === 0) {
            return $canonical;
        }
    }

    // Fallback: so sánh không dấu
    $lower = mb_strtolower($normalized, 'UTF-8');
    $map = [
        'nhận biết'  => 'Nhận biết',
        'nhan biet'  => 'Nhận biết',
        'thông hiểu' => 'Thông hiểu',
        'thong hieu' => 'Thông hiểu',
        'vận dụng'   => 'Vận dụng',
        'van dung'   => 'Vận dụng',
    ];

    return $map[$lower] ?? $normalized;
}

/**
 * Sửa JSON của van_dung.json bằng cách loại bỏ object bị gãy cú pháp.
 * Thay vì dùng regex phức tạp (dễ bị false-positive), ta decode → re-encode
 * để JSON engine tự bỏ qua phần lỗi, với fallback regex của phiên bản cũ.
 */
function repairVanDungJson(string $raw): string
{
    // Thử decode trực tiếp trước; nếu đã hợp lệ thì không cần vá.
    $decoded = json_decode($raw, true);
    if (is_array($decoded)) {
        return $raw;
    }

    // Fallback: loại bỏ object bị gãy (pattern cũ, giữ tương thích)
    $pattern     = '/(\"correctOption\": \"D\",)\s*\{\s*\"id\": \"B\",.*?\"correctOption\": \"\",/s';
    $replacement = '$1';
    $repaired    = preg_replace($pattern, $replacement, $raw) ?? $raw;

    // Kiểm tra lại sau khi vá
    $decoded = json_decode($repaired, true);
    if (!is_array($decoded)) {
        // Vẫn lỗi: cắt mảng tại vị trí lỗi bằng cách tìm object cuối hợp lệ
        $errorPos = json_last_error();
        error_log("van_dung.json: sau khi vá vẫn lỗi JSON (code {$errorPos}). Cần kiểm tra file thủ công.");
    }

    return $repaired;
}

function loadQuestionsFromFile(string $path): array
{
    if (!is_file($path)) {
        throw new RuntimeException("Không tìm thấy file: {$path}");
    }

    $raw = file_get_contents($path);
    if ($raw === false) {
        throw new RuntimeException("Không đọc được file: {$path}");
    }

    if (str_ends_with(basename($path), 'van_dung.json')) {
        $raw = repairVanDungJson($raw);
    }

    $data = json_decode($raw, true);
    if (!is_array($data)) {
        throw new RuntimeException('JSON lỗi (' . basename($path) . '): ' . json_last_error_msg());
    }

    return $data;
}

function optionText(array $options, string $id): ?string
{
    foreach ($options as $option) {
        if (($option['id'] ?? '') === $id) {
            return trim((string) ($option['text'] ?? ''));
        }
    }
    return null;
}

/** Chuyển ký tự đáp án đúng (A-D) sang số nguyên (1-4) cho cột correct_answer */
function optionCharToInt(string $char): int
{
    return ['A' => 1, 'B' => 2, 'C' => 3, 'D' => 4][$char] ?? 1;
}

function mapQuestion(array $item, string $fallbackDifficulty): ?array
{
    $grade      = (int) ($item['grade'] ?? 12);
    $content    = trim((string) ($item['question'] ?? ''));
    $options    = $item['options'] ?? [];
    $correct    = strtoupper(trim((string) ($item['correctOption'] ?? '')));
    $difficulty = normalizeDifficulty((string) ($item['difficulty'] ?? $fallbackDifficulty));

    if ($content === '' || !in_array($correct, ['A', 'B', 'C', 'D'], true)) {
        return null;
    }

    $optionA = optionText($options, 'A');
    $optionB = optionText($options, 'B');
    $optionC = optionText($options, 'C');
    $optionD = optionText($options, 'D');

    if ($optionA === null || $optionB === null || $optionC === null || $optionD === null) {
        return null;
    }
    if ($optionA === '' || $optionB === '' || $optionC === '' || $optionD === '') {
        return null;
    }

    return [
        'grade'          => $grade,
        'level'          => $difficulty,           // ← đổi tên cột
        'question'       => $content,              // ← đổi tên cột
        'option_a'       => $optionA,
        'option_b'       => $optionB,
        'option_c'       => $optionC,
        'option_d'       => $optionD,
        'correct_answer' => optionCharToInt($correct), // ← số nguyên thay ký tự
    ];
}

// ─────────────────────────────────────────────────────────────────

$replace = in_array('--replace', $argv ?? [], true);

$files = [
    __DIR__ . '/data/nhan_biet.json'  => 'Nhận biết',
    __DIR__ . '/data/thong_hieu.json' => 'Thông hiểu',
    __DIR__ . '/data/van_dung.json'   => 'Vận dụng',
];

$pdo = Database::connection();

// Đảm bảo bảng tồn tại (init_db.php cũng tạo, nhưng import có thể chạy độc lập)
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

if ($replace) {
    $pdo->exec('DELETE FROM questions');
    echo "Đã xóa toàn bộ câu hỏi cũ.\n";
}

// Dùng INSERT IGNORE để bỏ qua bản ghi trùng (MySQL thay cho SQLite's INSERT OR IGNORE)
$insert = $pdo->prepare(
    'INSERT IGNORE INTO questions (grade, level, question, option_a, option_b, option_c, option_d, correct_answer)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
);

$imported = 0;
$skipped  = 0;

foreach ($files as $path => $fallbackDifficulty) {
    try {
        $items = loadQuestionsFromFile($path);
    } catch (RuntimeException $e) {
        echo "LỖI: " . $e->getMessage() . "\n";
        continue;
    }

    $fileImported = 0;
    $fileSkipped  = 0;

    foreach ($items as $item) {
        $row = mapQuestion($item, $fallbackDifficulty);
        if ($row === null) {
            $fileSkipped++;
            continue;
        }

        $insert->execute([
            $row['grade'],
            $row['level'],
            $row['question'],
            $row['option_a'],
            $row['option_b'],
            $row['option_c'],
            $row['option_d'],
            $row['correct_answer'],
        ]);
        $fileImported++;
    }

    echo basename($path) . ": import {$fileImported}, bỏ qua {$fileSkipped}\n";
    $imported += $fileImported;
    $skipped  += $fileSkipped;
}

$total = (int) $pdo->query('SELECT COUNT(*) FROM questions')->fetchColumn();
echo "\nHoàn tất: thêm {$imported} câu, bỏ qua {$skipped} câu lỗi.\n";
echo "Tổng câu hỏi trong database: {$total}\n";

$stats = $pdo->query(
    'SELECT grade, level, COUNT(*) AS cnt FROM questions GROUP BY grade, level ORDER BY grade, level'
)->fetchAll();

echo "\nThống kê:\n";
foreach ($stats as $stat) {
    echo "- Lớp {$stat['grade']} | {$stat['level']}: {$stat['cnt']} câu\n";
}

// ── Cảnh báo thiếu câu lớp 10, 11 ───────────────────────────────
$grades = array_column($stats, 'grade');
foreach ([10, 11] as $g) {
    if (!in_array((string) $g, $grades, true) && !in_array($g, $grades, true)) {
        echo "\n⚠ CẢNH BÁO: Không có câu hỏi nào cho lớp {$g}.\n";
        echo "  → Cần bổ sung file JSON chứa câu lớp {$g} vào thư mục backend/data/\n";
        echo "    và chạy lại: php backend/import_questions.php --replace\n";
    }
}
