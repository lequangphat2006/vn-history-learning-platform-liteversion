<?php

require_once __DIR__ . '/backend/bootstrap.php';
require_login();

$attemptId = (int) ($_GET['id'] ?? 0);
$user = current_user();
$attempt = QuizService::getAttemptForUser($attemptId, $user['id']);

if (!$attempt) {
    flash('error', 'Không tìm thấy bài thi.');
    redirect('do_quiz.php');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $result = QuizService::submitAttempt($attemptId, $user['id'], $_POST['answers'] ?? []);
    if ($result['ok']) {
        flash('success', "Hoàn thành! Bạn đúng {$result['correct']}/{$result['total']} câu — Điểm: {$result['score']}");
        redirect('historyPage.php');
    }
    flash('error', $result['message']);
    redirect('take_quiz.php?id=' . $attemptId);
}

require 'site.php';
load_top();
echo "<div class='segment-page grid grid-cols-[280px_1fr] p-4 gap-4 flex-1'>";
load_sitebar();
?>
<div class="column_2 rounded-xl h-full mb-16">
    <div class="header p-4 rounded-lg shadow-md bg-[#1b523b] font-bold">
        <h1 class="text-white text-[20px]"><b><?= e($attempt['title']) ?></b></h1>
        <p class="text-emerald-400 text-[13px]">Mã đề: <?= e($attempt['exam_code']) ?> — Thời gian: <?= (int) $attempt['time_limit_minutes'] ?> phút</p>
    </div>

    <?php if ($msg = flash('error')): ?>
        <p class="mx-4 mt-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm"><?= e($msg) ?></p>
    <?php endif; ?>

    <form method="post" class="p-4 space-y-6 max-w-4xl">
        <?php foreach ($attempt['questions'] as $i => $q): ?>
            <div class="bg-white rounded-lg shadow-md p-4">
                <p class="font-bold text-[#1b4332] mb-3">Câu <?= $i + 1 ?>: <?= e($q['content']) ?></p>
                <div class="grid gap-2 text-sm text-slate-700">
                    <?php foreach (['A' => 'option_a', 'B' => 'option_b', 'C' => 'option_c', 'D' => 'option_d'] as $opt => $col): ?>
                        <label class="flex items-center gap-2 p-2 border border-gray-200 rounded-lg hover:bg-emerald-50 cursor-pointer">
                            <input type="radio" name="answers[<?= (int) $q['aq_id'] ?>]" value="<?= $opt ?>" required>
                            <span><b><?= $opt ?>.</b> <?= e($q[$col]) ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endforeach; ?>

        <div class="flex justify-center pb-8">
            <button type="submit" class="bg-[#1b4332] text-white font-bold px-8 py-3 rounded-lg hover:bg-emerald-700">
                NỘP BÀI
            </button>
        </div>
    </form>
</div>
<?php
echo "</div>";
load_footer(); ?>