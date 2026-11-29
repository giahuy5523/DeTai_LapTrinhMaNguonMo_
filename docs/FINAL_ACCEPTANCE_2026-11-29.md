# Nghiệm thu tích hợp SneakerShop — 29/11/2026

## Phạm vi và nguồn

Đối chiếu `Phan_cong_nang_cap_SneakerShop_27-11-2026.docx` do Gia Huy cung cấp.
Đây là kế hoạch phân công của nhóm, không phải bằng chứng yêu cầu gốc của giảng viên.
QR mô phỏng nằm trong phạm vi; thanh toán thật và chatbot chưa thuộc cam kết.
Nền code: develop `749a5721e89ca70821826522acc0580f874d1bb9` cùng bản sửa trong PR này.

## Bản sửa

- Profile dùng chung BcryptPassword: từ chối mật khẩu trên 72 byte hoặc chứa NUL.
- Test hồi quy ASCII/Unicode tại biên 72/73 byte, giữ nguyên tài khoản khi validation lỗi và đăng nhập sau đổi hợp lệ.
- CI xác định composer.lock gốc hợp lệ với Composer 2.11.3. Cảnh báo local do Composer 2.9 dùng cách tính hash khác; đã trả lock về hash gốc và xác minh bằng Composer 2.11.3, không đổi dependency.
- deep-mysql-audit chỉ dùng schema demo; bỏ kết nối đọc database ứng dụng thật.

## Bằng chứng đã chạy

| Hạng mục | Kết quả |
| --- | --- |
| PHPUnit SQLite memory | 197 tests / 4437 assertions, PASS |
| Composer 2.11.3 validate, platform requirements | PASS |
| Composer audit | Không có advisory hoặc abandoned package được báo |
| MySQL 8.4.3 checkout/hủy đồng thời | 3 vòng, mỗi vòng một chấp nhận + một từ chối, hoàn kho đúng một lần |
| Sáu ca biên MySQL | PASS; rollback fixture; không kết nối DB ứng dụng |
| Tranh chấp giữ hàng/voucher và khóa giao dịch | Đã chạy trên MySQL ở lượt QA liền trước, PASS |
| Chrome Customer | Đăng ký/login/profile, cart, voucher, COD, QR mô phỏng, hủy đơn |
| Chrome Admin | CRUD category/product/voucher; processing rồi cancelled; user list/detail/edit |
| Upload | Ảnh JPG hợp lệ trả HTTP 200; tệp văn bản bị từ chối; xóa sản phẩm QA |
| Bản sửa password trên Chrome | 73 byte bị từ chối, thông tin tài khoản giữ nguyên |
| Toàn vẹn schema demo | 0 vi phạm trong 9 nhóm: stock, tiền, voucher, quan hệ, trạng thái |
| Responsive Chrome mô phỏng | Public 320/390/768/1440px, Admin 390/1440px không phát hiện tràn ngang |

## Đối chiếu phân công

- Gia Huy: reservation migration/service, concurrency, expiry, banner và pause, ERD giữ hàng và tích hợp có code/test.
- Trọng: COD/QR/voucher, checkout/success và ảnh mẫu có code; nguồn ảnh tại public/images/CREDITS.md.
- Tuấn: profile/user management, voucher CRUD và tài khoản demo có code và bằng chứng kiểm thử.
- Vĩ: chi tiết sản phẩm, tìm/lọc/sắp xếp/phân trang có code/test. Slide và lời thuyết minh chưa được nghiệm thu lại trong phiên này.
- Không coi kiểm thử code là bằng chứng đã diễn tập trực tiếp cùng Tuấn/Vĩ.

## Môi trường local đang hoạt động

Windows; PHP 8.3.33 tại Laragon; Laravel 12.71.0; MySQL 8.4.3 tại 127.0.0.1:3306;
schema riêng sneakershop_gd3_test; HTTP 127.0.0.1:8000.
Không dùng cấu hình MariaDB 33430 trong hướng dẫn demo lịch sử nếu máy không có instance đó.

Tại thư mục dự án, sau khi bật MySQL và kiểm tra .env trỏ schema demo:

```powershell
$env:PHP_BIN = 'C:\laragon\bin\php\php-8.3.33-Win32-vs16-x64\php.exe'
.\scripts\php.ps1 artisan migrate:status
.\scripts\php.ps1 artisan serve --host=127.0.0.1 --port=8000
```

Không chạy thêm server nếu cổng 8000 đang được sử dụng. Không chạy migrate:fresh/db:wipe.
Tài khoản: admin@demo.test, customer1@demo.test, customer2@demo.test.
Mật khẩu chỉ lưu cục bộ trong storage/app/private/demo-password.txt, không đưa lên Git.
Gd3DemoSeeder yêu cầu mật khẩu tối thiểu 12 ký tự khi khởi tạo; không dùng lại mật khẩu demo ngắn cho lần seed mới.

## Cổng chưa nghiệm thu

- CI của commit PR này phải được xác nhận trên GitHub, không dùng CI cũ.
- PR phải được Gia Huy review/merge theo quy trình; không tự nhận develop/main đã chứa bản sửa.
- Responsive đã kiểm bằng Chrome mô phỏng. Điện thoại thật chỉ là kiểm tra bổ sung, không phải điều kiện bắt buộc trong bản phân công.
- Hosting chưa được yêu cầu trong bản phân công; demo localhost đáp ứng phạm vi môi trường đã cung cấp. Nếu giảng viên yêu cầu hosting, cần nghiệm thu riêng.
- Slide/Word và diễn tập nhóm cần đúng tài liệu phiên bản cuối. Chưa có rubric gốc của giảng viên trong phiên này.

Kết luận: các luồng phần mềm đã kiểm thử đạt trên local/demo; chưa xác nhận 100% bàn giao toàn bộ nhóm.
