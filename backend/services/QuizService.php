<?php

declare(strict_types=1);

final class QuizService
{
    /**
     * Tạo một lượt thi mới cho người dùng.
     *
     * @param int    $userId      ID người dùng (session)
     * @param int    $grade       Lớp (10 | 11 | 12)
     * @param string $difficulty  Mức độ ('Nhận biết' | 'Thông hiểu' | 'Vận dụng')
     * @param int    $count       Số câu yêu cầu
     * @param int    $timeMinutes Thời gian làm bài (phút)
     */
    public static function startAttempt(int $userId, int $grade, string $difficulty, int $count, int $timeMinutes): array
    {
        $pdo = Database::connection();

        // Lấy câu đúng lớp + đúng mức độ (cột level thay cho difficulty)
        $stmt = $pdo->prepare(
            'SELECT id FROM questions WHERE grade = ? AND level = ? ORDER BY RAND() LIMIT ?'
        );
        $stmt->execute([$grade, $difficulty, $count]);
        $questionIds = $stmt->fetchAll(PDO::FETCH_COLUMN);

        // Nếu không đủ câu → lấy bổ sung cùng lớp, khác mức độ
        if (count($questionIds) < $count) {
            $need = $count - count($questionIds);

            if ($questionIds === []) {
                $fallback = $pdo->prepare(
                    'SELECT id FROM questions WHERE grade = ? ORDER BY RAND() LIMIT ?'
                );
                $fallback->execute([$grade, $need]);
            } else {
                $placeholders = implode(',', array_fill(0, count($questionIds), '?'));
                $params       = array_merge([$grade], array_map('intval', $questionIds), [$need]);
                $fallback     = $pdo->prepare(
                    "SELECT id FROM questions WHERE grade = ? AND id NOT IN ({$placeholders}) ORDER BY RAND() LIMIT ?"
                );
                $fallback->execute($params);
            }
            $questionIds = array_merge($questionIds, $fallback->fetchAll(PDO::FETCH_COLUMN));
        }

        if (count($questionIds) < 1) {
            return ['ok' => false, 'message' => 'Chưa có câu hỏi trong ngân hàng đề. Chạy backend/init_db.php.'];
        }

        $count       = min($count, count($questionIds));
        $questionIds = array_slice($questionIds, 0, $count);

        $examCode = sprintf(
            'DE_LS_%d_%s_%s',
            $grade,
            strtoupper(substr(md5((string) microtime(true)), 0, 6)),
            date('ymd')
        );
        $title = "Đề ôn luyện Lớp {$grade} - {$difficulty}";

        // Cột level thay cho difficulty trong exam_attempts
        $pdo->prepare(
            'INSERT INTO exam_attempts (user_id, exam_code, title, grade, level, total_questions, time_limit_minutes)
             VALUES (?, ?, ?, ?, ?, ?, ?)'
        )->execute([$userId, $examCode, $title, $grade, $difficulty, $count, $timeMinutes]);

        $attemptId = (int) $pdo->lastInsertId();

        $insert = $pdo->prepare(
            'INSERT INTO attempt_questions (attempt_id, question_id, sort_order) VALUES (?, ?, ?)'
        );
        foreach ($questionIds as $i => $qid) {
            $insert->execute([$attemptId, (int) $qid, $i + 1]);
        }

        return ['ok' => true, 'attempt_id' => $attemptId];
    }

    /**
     * Lấy thông tin lượt thi (kèm danh sách câu hỏi) của một user.
     */
    public static function getAttemptForUser(int $attemptId, int $userId): ?array
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare('SELECT * FROM exam_attempts WHERE id = ? AND user_id = ?');
        $stmt->execute([$attemptId, $userId]);
        $attempt = $stmt->fetch();
        if (!$attempt) {
            return null;
        }

        // Cột question thay cho content, correct_option là generated column
        $q = $pdo->prepare(
            'SELECT aq.id AS aq_id, aq.sort_order,
                    q.id, q.grade, q.level AS difficulty,
                    q.question AS content,
                    q.option_a, q.option_b, q.option_c, q.option_d,
                    q.correct_option
             FROM attempt_questions aq
             JOIN questions q ON q.id = aq.question_id
             WHERE aq.attempt_id = ?
             ORDER BY aq.sort_order'
        );
        $q->execute([$attemptId]);
        $attempt['questions'] = $q->fetchAll();

        return $attempt;
    }

    /**
     * Nộp bài và tính điểm.
     */
    public static function submitAttempt(int $attemptId, int $userId, array $answers): array
    {
        $attempt = self::getAttemptForUser($attemptId, $userId);
        if (!$attempt) {
            return ['ok' => false, 'message' => 'Bài thi không tồn tại.'];
        }

        if ($attempt['status'] === 'completed') {
            return ['ok' => false, 'message' => 'Bài thi đã nộp trước đó.'];
        }

        $pdo     = Database::connection();
        $correct = 0;
        $total   = count($attempt['questions']);

        $update = $pdo->prepare(
            'UPDATE attempt_questions SET selected_option = ?, is_correct = ? WHERE id = ?'
        );

        foreach ($attempt['questions'] as $row) {
            $selected  = strtoupper(trim($answers[$row['aq_id']] ?? ''));
            if (!in_array($selected, ['A', 'B', 'C', 'D'], true)) {
                $selected = '';
            }
            $isCorrect = ($selected !== '' && $selected === $row['correct_option']) ? 1 : 0;
            if ($isCorrect) {
                $correct++;
            }
            $update->execute([$selected ?: null, $isCorrect, $row['aq_id']]);
        }

        $score = $total > 0 ? round(($correct / $total) * 10, 1) : 0;

        $pdo->prepare(
            'UPDATE exam_attempts
             SET correct_count = ?, score = ?, status = ?, completed_at = NOW()
             WHERE id = ?'
        )->execute([$correct, $score, 'completed', $attemptId]);

        return [
            'ok'      => true,
            'correct' => $correct,
            'total'   => $total,
            'score'   => $score,
        ];
    }

    /**
     * Lịch sử các bài thi đã hoàn thành của người dùng.
     */
    public static function history(int $userId): array
    {
        $pdo  = Database::connection();
        $stmt = $pdo->prepare(
            'SELECT id, title, exam_code, correct_count, total_questions, score, status,
                    COALESCE(completed_at, started_at) AS attempt_date
             FROM exam_attempts
             WHERE user_id = ? AND status = ?
             ORDER BY completed_at DESC, started_at DESC'
        );
        $stmt->execute([$userId, 'completed']);
        return $stmt->fetchAll();
    }

    /**
     * Thống kê tổng quan cho dashboard.
     *
     * FIX: dùng attempt_count thay vì best_score > 0 để kiểm tra
     *      "người dùng đã từng thi hay chưa", tránh ẩn điểm 0 hợp lệ.
     */
    public static function dashboardStats(int $userId): array
    {
        $pdo = Database::connection();

        // Số ngày học (phân biệt theo ngày)
        $stmt = $pdo->prepare(
            'SELECT COUNT(DISTINCT DATE(COALESCE(completed_at, started_at))) AS study_days
             FROM exam_attempts WHERE user_id = ?'
        );
        $stmt->execute([$userId]);
        $studyDays = (int) ($stmt->fetch()['study_days'] ?? 0);

        // Số lượt thi + điểm cao nhất
        $stmt = $pdo->prepare(
            'SELECT COUNT(*) AS attempt_count, MAX(score) AS best_score
             FROM exam_attempts WHERE user_id = ? AND status = ?'
        );
        $stmt->execute([$userId, 'completed']);
        $row = $stmt->fetch() ?: ['attempt_count' => 0, 'best_score' => null];

        // Bài thi gần nhất
        $stmt = $pdo->prepare(
            'SELECT title, exam_code, correct_count, total_questions, score, completed_at
             FROM exam_attempts WHERE user_id = ? AND status = ?
             ORDER BY completed_at DESC LIMIT 1'
        );
        $stmt->execute([$userId, 'completed']);
        $last = $stmt->fetch() ?: null;

        return [
            'study_days'    => max((int) $studyDays, 1),
            'attempt_count' => (int) $row['attempt_count'],
            // best_score = NULL khi chưa thi lần nào; 0 khi đã thi nhưng đạt 0 điểm
            'best_score'    => $row['best_score'] !== null ? (float) $row['best_score'] : null,
            'last_attempt'  => $last,
        ];
    }
}
