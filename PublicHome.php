<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link rel="stylesheet" href="./src/output.css">
    <!-- <script src="https://cdn.jsdelivr.net/npm/@tailwindcss/browser@4"></script> -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <title>Giao diện đăng nhập</title>
</head>

<body class="min-h-screen bg-[#f3f6f4] flex flex-col">
    <div class=" header flex justify-between bg-white p-4 shadow-md">
        <div class="header-con  text-[#1b4332]">
            <i class="text-[20px] fa fa-graduation-cap" aria-hidden="true"></i>
            <span class="uppercase font-bold text-[20px]"><a href="PublicHome.php"><b>Cổng luyện thi lịch sử</b></a></span>
            <p class="text-gray-500 text-[12px] font-semibold">Trường ĐH Quy Nhơn - TTNT K47</p>
        </div>
        <div class="flex gap-4">
            <button class="rounded-2xl text-[#1b4332] text-[14px] p-2 hover:bg-[#f3f6f4]"><a href="login.php"><b>Đăng nhập</b></a></button>
            <button class="bg-[#1b4332] rounded-2xl text-white text-[14px] hover:bg-emerald-700 p-2 "><b><a href="signUp.php">Đăng ký ngay</a></b></button>
        </div>
    </div>
    <div class="body-p py-5 mt-5 text-center flex-1">
        <div class="font-semibold text-[#1b4332] text-[13px] uppercase my-7"><b><span class="bg-emerald-100">ứng dụng học tập thông minh 100% miễn phí</span></b></div>
        <div class="w-max mx-auto">
            <p class="text-[#1b4332] text-[50px] font-bold "><b>Chinh phục Điểm cao</b></p>
            <p class="text-emerald-700 text-[50px] font-bold "><b>Môn Lịch sử THPT</b></p>
            <div class="p-px font-bold bg-[#e9c46a]"></div>
        </div>
        <div class="text-gray-700 max-w-2xl mx-auto p-4">
            <p>Hệ thống ngân hàng đề thị trắc nghiệm được quản lý tự động, kết hợp JSON, bám sát cấu trúc đề minh họa bộ GD&DT. Giúp học sinh học cuốn chiếu lý thuyết và thực chiến phòng thi.</p>
        </div>
        <div>
            <button class="uppercase text-white bg-[#1b4332] rounded-lg shadow-md px-4 py-4 m-4 hover:bg-emerald-700">
                <i class="fa-solid fa-square-pen"></i>
                <a href="login.php"><b>Làm bài thi thử</b></a>
            </button>
            <div class="font-bold p-px max-w-2xl mx-auto my-4 bg-gray-300"></div>

        </div>
        <div class="p-4 flex justify-between w-max mx-auto gap-4">
            <div class=" font-semibold">
                <p class="text-[#1b4332] text-[25px]"><b>1,000+</b></p>
                <p class="text-[11px] uppercase text-gray-700"><b>câu hỏi trắc nghiệm</b></p>
            </div>
            <div class=" font-semibold">
                <p class="text-[#1b4332] text-[25px]"><b>100%</b></p>
                <p class="text-gray-700 uppercase text-[11px]"><b>Bám sát chương trình bộ</b></p>
            </div>

        </div>
    </div>
    <div class="footer bg-white mt-4 p-4 text-[12px] flex flex-col justify-center items-center">
        <p class="text-gray-700"><b>Chúc các bạn thi tốt - TTNT K47 Quy Nhơn</b></p>
        <p class="text-gray-500"><b>2026 Cổng Luyện Thi Lịch Sử THPT. Thiết kế hoàn hảo cho học sinh</b></p>
    </div>
</body>

</html>