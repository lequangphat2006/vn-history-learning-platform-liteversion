<?php
$stats = QuizService::dashboardStats((int) $_SESSION['user_id']);
$last  = $stats['last_attempt'];

/*
 * FIX: trước đây dùng $stats['best_score'] > 0 để suy ra "đã từng thi",
 * nhưng 0 điểm là kết quả hợp lệ và sẽ bị ẩn sai.
 * Nay dùng attempt_count: nếu > 0 thì người dùng đã thi, hiển thị điểm thực;
 * nếu = 0 thì chưa thi, hiển thị "—".
 */
$bestScore = $stats['attempt_count'] > 0
    ? number_format((float) $stats['best_score'], 1)
    : '—';
?>
<div class="column_2 rounded-xl h-full">
    <div class="text-white header_cl2 bg-[#1b523b] font-bold rounded-xl p-4 shadow-md">
        <h1 class="text-[20px]"><b>Học sử hôm nay - Rạng danh ngày mai!</b></h1>
        <p class="text-[13px] text-emerald-400">Cổng luyện thi trực tuyến bám sát cấu trúc đề tốt nghiệp THPT.</p>
    </div>
    <div class=" mt-4 p-3 gap-8 flex justify-center">
        <div class="o1 rounded-lg bg-white ml-4 text-center shadow-md font-semibold text-[18px] text-shadow-sm w-50  border-t-emerald-900 border-t-4">
            <p class=" text-gray-500"><b>Số ngày học</b></p>
            <span class="text-[30px] text-[#1b4332]"><b><?= (int) $stats['study_days'] ?> ngày</b></span>
        </div>
        <div class="o2 rounded-lg bg-white shadow-md font-semibold text-center text-[18px] text-shadow-sm w-50  border-t-yellow-500 border-t-4">
            <p class=" text-gray-500 flex justify-center"><b>Lượt thi thử</b></p>
            <span class="text-[30px] text-yellow-500 mb-3"><b><?= (int) $stats['attempt_count'] ?> đề</b></span>
        </div>
        <div class="o3 rounded-lg bg-white text-center mr-4 shadow-md font-semibold text-[18px] text-shadow-sm w-50 border-t-pink-400 border-t-4">
            <p class=" text-gray-500 "><b>Điểm cao nhất</b></p>
            <span class="text-[30px] text-pink-400"><b><?= e($bestScore) ?></b></span>
        </div>
    </div>
    <div class="rounded-lg bg-white font-semibold p-4 m-4 shadow-md text-shadow-sm">
        <div class="header">
            <i class="fa fa-history text-emerald-500" aria-hidden="true"></i>
            <span class="uppercase text-gray-700"><b>Lần làm bài gần nhất</b></span>
        </div>
        <?php if ($last): ?>
            <p class="mt-3 text-sm text-slate-600">
                <b><?= e($last['title']) ?></b> — Mã <?= e($last['exam_code']) ?> —
                Kết quả <?= (int) $last['correct_count'] ?>/<?= (int) $last['total_questions'] ?> —
                Điểm <span class="text-emerald-600"><?= number_format((float) $last['score'], 1) ?></span>
                (<?php
                    $datetime = new DateTime($last['completed_at'], new DateTimeZone('UTC'));
                    $datetime->setTimezone(new DateTimeZone('Asia/Ho_Chi_Minh'));
                    echo e($datetime->format('d/m/Y H:i'));
                    ?>)
            </p>
        <?php else: ?>
            <p class="mt-3 text-sm text-slate-500">Chưa có bài thi hoàn thành. Hãy thử <a class="text-[#1b4332] underline" href="do_quiz.php">Luyện thi thử</a>.</p>
        <?php endif; ?>
    </div>
</div>
