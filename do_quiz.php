<?php

require_once __DIR__ . '/backend/bootstrap.php';
require_login();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $grade = parse_grade($_POST['sclass'] ?? 'Lớp 12');
    $difficulty = $_POST['sdifficulty'] ?? 'Nhận biết';
    $numQuestions = parse_question_count($_POST['snumquestion'] ?? '40 câu');
    $timeMinutes = parse_time_minutes($_POST['stime'] ?? '50 phút');

    $result = QuizService::startAttempt(
        (int) $_SESSION['user_id'],
        $grade,
        $difficulty,
        $numQuestions,
        $timeMinutes
    );

    if ($result['ok']) {
        redirect('take_quiz.php?id=' . $result['attempt_id']);
    }
    flash('error', $result['message']);
}

require 'site.php';
load_top();
echo "<div class='segment-page grid grid-cols-[280px_1fr] p-4 gap-4 flex-1'>";
load_sitebar();
?>
<div class="column_2 rounded-xl h-full mb-16">
    <div class="header p-4 rounded-lg shadow-md bg-[#1b523b]  font-bold">
        <h1 class="text-shadow-sm text-white text-[20px]"><b>Kho Đề Luyện Thi</b></h1>
        <p class="text-emerald-400 text-[13px] text-shadow-sm">Hệ thống đề thi thử bám sát ma trận của Bộ giáo </p>

    </div>
    <?php if ($msg = flash('error')): ?>
        <p class="mx-4 mt-4 p-3 bg-red-100 text-red-700 rounded-lg text-sm"><?= e($msg) ?></p>
    <?php endif; ?>
    <form action="" method="post">
        <div class=" body max-w-4xl px-4 py-14 grid grid-cols-3 mx-auto text-center mb-7 ">
            <div class="o1 rounded-lg font-semibold">
                <p class="uppercase "><b>Lớp</b></p>
                <div class="bg-white w-full md:w-2/3 mx-auto rounded-sm shadow-md border-t-3 border-t-indigo-800">
                    <select class="text-gray-700 w-full text-center" name="sclass">
                        <option>Lớp 10</option>
                        <option>Lớp 11</option>
                        <option>Lớp 12</option>
                    </select>
                </div>
            </div>

            <div class="o3 rounded-lg font-semibold">
                <p class="uppercase"><b>Số câu hỏi</b></p>
                <div class="bg-white rounded-sm w-full md:w-2/3 mx-auto border-t-3 border-red-400 shadow-md">
                    <select class="text-gray-700 w-full text-center" name="snumquestion">
                        <option>5 câu</option>
                        <option>10 câu</option>
                        <option>20 câu</option>
                        <option>40 câu</option>
                    </select>
                </div>

            </div>
            <div class="o4 rounded-lg  font-semibold">

                <p class="uppercase"><b>Thời gian (Phút)</b></p>
                <div class="bg-white rounded-sm mx-auto w-full md:w-2/3 shadow-md border-t-3 border-amber-300">
                    <select class="text-gray-700 w-full text-center" name="stime">
                        <option>50 phút</option>
                        <option>60 phút</option>
                        <option>90 phút</option>
                    </select>
                </div>
            </div>
        </div>

        <div class="p-4 bg-[#1b4332] rounded-lg flex justify-center items-center shadow-md w-fit mx-auto mt-20 hover:bg-emerald-700">
            <button class="uppercase font-semibold  text-white" type="submit"><b>bắt đầu làm bài</b></button>
        </div>
    </form>

</div>
<?php
echo "</div>";
load_footer();
?>