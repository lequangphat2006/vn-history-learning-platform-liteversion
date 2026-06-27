<?php

require_once __DIR__ . '/backend/bootstrap.php';
require_login();

$history = QuizService::history((int) $_SESSION['user_id']);

require 'site.php';
load_top();
echo "<div class='segment-page grid grid-cols-[280px_1fr] p-4 gap-4 flex-1'>";
load_sitebar();

?>
<div class="content">
    <div class="header p-4 bg-[#1b523b] rounded-lg shadow-md font-bold">
        <h1 class="text-white font-bold text-[20px]"><b>Lịch Sử Thi & Làm Bài</b></h1>
        <p class="text-emerald-400 text-[13px]">Chúc bạn làm bài tốt</p>
    </div>
    <?php if ($msg = flash('success')): ?>
        <p class="my-4 mx-auto w-fit p-3 bg-emerald-100 text-emerald-800 rounded-lg text-sm"><?= e($msg) ?></p>
    <?php endif; ?>
    <div class="body my-7 w-fit mx-auto bg-white shadow-md">
        <table class=" border-gray-400 border w-full">
            <tr class="uppercase text-gray-400 text-[17px] bg-gray-200 ">
                <th class="px-3 py-1.5">Ngày làm bài</th>
                <th class="px-3 py-1.5">Tên đề thi</th>
                <th class="px-3 py-1.5">mã đề</th>
                <th class="px-3 py-1.5">Kết quả</th>
                <th class="px-3 py-1.5">Điểm số</th>
            </tr>
            <?php if (empty($history)): ?>
                <tr>
                    <td colspan="5" class="px-3 py-6 text-center text-slate-500 text-sm">Chưa có lịch sử. <a href="do_quiz.php" class="text-[#1b4332] underline">Làm bài thi thử</a></td>
                </tr>
            <?php else: ?>
                <?php foreach ($history as $row): ?>
                    <?php
                    $scoreClass = (float) $row['score'] >= 5 ? 'bg-emerald-500' : 'bg-amber-500';
                    $date = date('d/m/Y', strtotime($row['attempt_date']));
                    ?>
                    <tr>
                        <td class="px-3 py-1.5"><?= e($date) ?></td>
                        <td class="text-[#1b4332]"><b><?= e($row['title']) ?></b></td>
                        <td class="px-3 py-1.5"><?= e($row['exam_code']) ?></td>
                        <td><?= (int) $row['correct_count'] ?>/<?= (int) $row['total_questions'] ?> câu</td>
                        <td>
                            <span class="rounded-lg <?= $scoreClass ?> px-2 text-white">
                                <?= number_format((float) $row['score'], 1) ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </table>
    </div>
</div>
<?php
echo "</div>";
load_footer();
?>