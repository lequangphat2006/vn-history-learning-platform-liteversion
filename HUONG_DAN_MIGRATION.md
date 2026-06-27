# SW_CK — Hướng dẫn cập nhật (SQLite → MySQL)

## Danh sách file thay thế

Thay thế các file sau trong dự án bằng phiên bản mới trong thư mục này:

| File | Thay đổi |
|---|---|
| `backend/config.php` | Xóa DB_PATH, thêm hằng số MySQL (DB_HOST, DB_NAME, DB_USER, DB_PASS) |
| `backend/Database.php` | Đổi driver từ `sqlite:` sang `mysql:`, bỏ PRAGMA foreign_keys |
| `backend/init_db.php` | Tạo lại tất cả bảng theo schema MySQL; seed tài khoản demo |
| `backend/import_questions.php` | Đổi tên cột (`difficulty→level`, `content→question`, `correct_option→correct_answer` số nguyên); thêm cảnh báo lớp 10/11 thiếu câu |
| `backend/services/AuthService.php` | Đổi tên cột `password_hash→password`, `full_name→fullname`, `birth_date→birthday` |
| `backend/services/QuizService.php` | Đổi `RANDOM()→RAND()`, `difficulty→level`, `content→question`, `datetime('now')→NOW()`. Fix bug điểm 0 (dùng `attempt_count` thay `best_score > 0`) |
| `widget/content.php` | Fix hiển thị điểm 0: kiểm tra `attempt_count > 0` thay `best_score > 0` |
| `login.php` | Đổi nhãn "Quên mật khẩu?" → "Đổi mật khẩu" (đúng chức năng thực tế) |

Các file **không thay đổi** (giữ nguyên): `backend/bootstrap.php`, `backend/helpers.php`, `backend/middleware/Auth.php`, `backend/api/index.php`, toàn bộ HTML/CSS (`widget/*.php` khác, `take_quiz.php`, `resetPassword.php`, `signUp.php`, `historyPage.php`, `src/output.css`).

---

## Bước 1 — Cấu hình MySQL

Mở `backend/config.php` và điền thông tin kết nối:

```php
define('DB_HOST', '127.0.0.1');   // hoặc 'localhost'
define('DB_PORT', '3306');
define('DB_NAME', 'ttnd');         // tên database trong phpMyAdmin
define('DB_USER', 'root');
define('DB_PASS', '');             // mật khẩu MySQL của bạn
```

---

## Bước 2 — Tạo database

Trong phpMyAdmin: tạo database `ttnd` với charset `utf8mb4_unicode_ci`.

---

## Bước 3 — Khởi tạo bảng

```bash
php backend/init_db.php
```

Lệnh này tạo tất cả bảng và thêm tài khoản demo `admin / 123456`.

---

## Bước 4 — Import câu hỏi

```bash
php backend/import_questions.php
```

Hoặc để xóa dữ liệu cũ rồi import lại:

```bash
php backend/import_questions.php --replace
```

> **Lưu ý:** Hiện tại cả 3 file JSON (`nhan_biet.json`, `thong_hieu.json`, `van_dung.json`) chỉ chứa câu hỏi lớp 12. Script sẽ cảnh báo nếu không có câu lớp 10 hoặc 11. Cần bổ sung dữ liệu lớp 10/11 để tính năng chọn lớp hoạt động đầy đủ.

---

## Tóm tắt 4 fix đã thực hiện

### Fix 1 — Hiển thị sai khi điểm cao nhất = 0
**File:** `backend/services/QuizService.php` + `widget/content.php`  
Thay điều kiện `$stats['best_score'] > 0` bằng `$stats['attempt_count'] > 0` để phân biệt "chưa thi" với "đã thi nhưng 0 điểm".

### Fix 2 — Số câu hiển thị ít hơn yêu cầu
**Nguyên nhân:** File JSON chỉ có câu lớp 12, câu lớp 10/11 trong DB chỉ có vài câu từ seed.  
**Giải pháp ngắn hạn:** Cơ chế fallback trong `startAttempt()` đã sẵn có — giữ nguyên.  
**Giải pháp dài hạn:** Bổ sung file JSON câu hỏi lớp 10/11 vào `backend/data/`.

### Fix 3 — Nhãn "Quên mật khẩu?" sai chức năng
**File:** `login.php`  
Đổi thành "Đổi mật khẩu" vì trang `resetPassword.php` yêu cầu biết mật khẩu cũ — đây là tính năng đổi mật khẩu thông thường, không phải quên mật khẩu.

### Fix 4 — Chuyển từ SQLite sang MySQL
**Files:** `config.php`, `Database.php`, `init_db.php`, `import_questions.php`, `AuthService.php`, `QuizService.php`  
Toàn bộ SQL được viết lại cho MySQL: đổi tên cột, hàm ngày tháng, cú pháp INSERT, kiểu dữ liệu. Bảng `attempt_questions` được giữ lại để tính năng xem lại đáp án từng câu vẫn hoạt động.
