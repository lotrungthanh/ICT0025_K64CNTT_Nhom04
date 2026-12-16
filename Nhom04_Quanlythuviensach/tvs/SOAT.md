# BÁO CÁO SOÁT SẢN PHẨM TVS

**Ngày kiểm thử:** 14/12/2026  
**Phạm vi:** Đăng nhập, phân quyền và luồng nghiệp vụ chính cho 3 vai trò: Độc giả, Thủ thư, Quản trị viên  
**Môi trường:** Windows, XAMPP, Apache + PHP, MySQL database `thuvien1`  
**Trạng thái tổng thể:** Có thể sử dụng ở mức demo, nhưng còn nhiều điểm cần chỉnh sửa trước khi triển khai thực tế

## 1. Phương pháp kiểm thử

- Kiểm tra thống kê, phân luồng đăng nhập theo vai trò.
- Kiểm tra URL trực tiếp để xác nhận trang có chặn sai vai trò hay không.
- Kiểm tra luồng đăng ký tài khoản độc giả.
- Kiểm tra thêm/sửa/xóa sách của Thủ thư và Quản trị viên.
- Kiểm tra luồng mượn, duyệt mượn, trả và duyệt trả bằng đọc luồng mã nguồn và dữ liệu nghiệp vụ.
- Tạo tài khoản tạm thời cho Admin và Thủ thư, sau đó dọn dẹp khỏi cơ sở dữ liệu.

## 2. Kết quả tổng quan

| Khu vực | Độc giả | Thủ thư | Quản trị viên |
|---|---|---|---|
| Đăng nhập và chuyển trang mặc định | Đạt | Đạt | Đạt |
| Phân quyền truy cập trực tiếp URL | Đạt | Đạt | Đạt |
| Quản lý sách | Không truy cập | Đạt | Đạt |
| Quản lý độc giả | Không truy cập | Đạt | Có quyền truy cập khu vực tích hợp |
| Mượn/trả sách | Có chức năng | Có chức năng duyệt | Có thể truy cập khu vực tích hợp |
| Thống kê | Có | Có | Có |

## 3. Kết quả chi tiết theo vai trò

### 3.1 Độc giả

**Đạt:**
- Có thể tự đăng ký tài khoản; hệ thống dự kiến tạo tài khoản, thẻ độc giả và liên kết cả hai.
- Đăng nhập chuyển đến `/tvs/docgia/index.php`.
- Trang độc giả chặn truy cập khi chưa đăng nhập và chặn vai trò không thuộc độc giả/quản trị.
- Có các trang: hồ sơ, yêu cầu, lịch sử, xem danh mục và sách theo thể loại.
- Không cho phép tài khoản độc giả truy cập trực tiếp trang thủ thư.

**Không đạt hoặc chưa xác nhận:**
- Không thể hoàn tất kiểm thử đăng ký bằng trình duyệt trong phiên kiểm thử do thao tác tự động nhập form chưa thực hiện được bản ghi gửi đi.
- Luồng đăng ký đã được kiểm tra bằng phân tích mã nguồn: mã CSRF, validation, transaction và mã hóa mật khẩu đều được triển khai.
- Cần test lại trên trình duyệt bằng thao tác thủ công một lần để xác nhận dữ liệu được chèn vào cả `nguoi_dung`, `doc_gia` và `nguoi_dung_doc_gia`.

### 3.2 Thủ thư

**Đạt:**
- Đăng nhập chuyển đến `/tvs/thuthu/index.php`.
- Không thể truy cập trang độc giả bằng `docgia/index.php` (HTTP 403).
- Có thể truy cập quản lý sách, quản lý độc giả, lập phiếu mượn, duyệt yêu cầu mượn và duyệt yêu cầu trả.
- Trang quản lý sách kiểm tra CSRF, dữ liệu bắt buộc, thể loại, số lượng và tên/tác giả hợp lệ.
- Có chặn xóa sách đang được mượn.
- Có chặn trang bằng `require_thuthu_access()` cho cả truy cập GET và POST.

**Cần cải thiện:**
- Khu vực thủ thư còn hai bản quản lý độc giả hoặc sách trong dự án, có thể gây nhầm lẫn khi bảo trì.
- Các file thủ thư và admin đôi khi chồng lặp logic giống nhau.
- Cần thống nhất thông báo lỗi và dạng dữ liệu ngày tháng trên toàn bộ giao diện.

### 3.3 Quản trị viên

**Đạt:**
- Đăng nhập chuyển đến `/tvs/admin/index.php`.
- Trang tổng quan cho phép chuyển sang khu vực Độc giả, Thủ thư, Quản lý sách và thể loại.
- Có thể truy cập trang quản lý sách và thấy đúng dữ liệu trong bảng.
- Hệ thống phân quyền cho quản trị truy cập nhiều khu vực hơn thủ thư và độc giả.
- Có thể truy cập khu vực Thủ thư và khu vực tích hợp yêu cầu mượn/trả.

**Cần cải thiện:**
- Mỗi vai trò được thiết kế như một khu vực riêng, nhưng quản trị lại truy cập được trang độc giả và trang thủ thư; luồng này có thể làm người dùng nhầm vai trò nhưng hiện tại là behavior có chủ ý trong mã nguồn.
- Chưa có trang quản lý tài khoản người dùng hoặc phân quyền động trong khu vực quản trị.
- `admin/books.php` và `thuthu/sach.php` là hai giao diện/sản phẩm khác nhau quản lý cùng bảng `sach`; nên thống nhất một luồng duy nhất.

## 4. Các lỗi và điểm bất hợp lý

### LỖI CAO — Hỗ trợ mật khẩu dạng chữ thường còn tồn tại

**Vị trí:** `login.php`

```php
$passwordOk = $user && (password_verify($password, $stored) || hash_equals($stored, $password));
```

**Vấn đề:**
- Nếu cơ sở dữ liệu từng lưu mật khẩu thuần, hệ thống vẫn chấp nhận mật khẩu gốc.
- Đây là rủi ro an toàn nếu dữ liệu bị lộ.

**Đề xuất:**
- Xóa nhánh `hash_equals($stored, $password)` sau khi migration mật khẩu hoàn tất.
- Chỉ cho đăng nhập bằng `password_verify()`.
- Viết script migration tìm các chuỗi không phải băm bcrypt/Argon2 và buộc đổi mật khẩu.
- Không cho tạo tài khoản mới bằng mật khẩu chữ thường.

### LỖI CAO — Một số dữ liệu có thể bị xóa từ GET

**Vị trí:**
- `thuthu/docgia1/xoa.php`
- Các luồng cũ có thể xóa bằng truy cập URL khi chưa có xác nhận CSRF.

**Vấn đề:**
- Phương thức GET thay đổi dữ liệu, dễ bị xóa ngoài ý muốn khi người dùng truy cập link hoặc crawler.
- Không có token CSRF trong `xoa.php`.

**Đề xuất:**
- Chỉ cho thao tác thay đổi dữ liệu bằng POST.
- Bắt buộc kiểm tra CSRF trước khi xóa.
- Hiển thị hộp xác nhận rồi gửi POST tới action xử lý.

### LỖI TRUNG BÌNH — Hai luồng quản lý sách bị trùng logic

**Vị trí:**
- `admin/books.php`, `admin/insert.php`, `admin/update.php`, `admin/delete.php`
- `thuthu/sach.php`

**Vấn đề:**
- Có hai giao diện và hai bộ xử lý cùng thao tác trên bảng `sach`.
- Dễ xảy ra sai khác về validation, CSRF và thông báo.
- Đã thấy quy trình chỉnh sửa/số lượng có thể khác nhau giữa các trang.

**Đề xuất:**
- Tách một service/controller dùng chung cho sách.
- Dùng một route hoặc hai giao diện gọi chung service.
- Viết test để đảm bảo Admin và Thủ thư nhận cùng quy tắc nghiệp vụ.

### LỖI TRUNG BÌNH — Hai nhóm file quản lý độc giả

**Vị trí:**
- `thuthu/docgia1/*`
- `docgia/*`

**Vấn đề:**
- `thuthu/docgia1` là khu vực quản lý của thủ thư, trong khi `docgia` là khu vực của chính độc giả.
- Tên `docgia1` không mô tả rõ vai trò, nên khó đọc và dễ nhầm với `docgia`.

**Đề xuất:**
- Đổi tên nhóm thủ thư thành `thuthu/docgia` nếu không trùng với thư mục độc giả cấp cao.
- Hoặc đặt tên thống nhất như `thuthu/quan-ly-doc-gia`.
- Cập nhật toàn bộ link trong navbar sau khi đổi tên.

### LỖI TRUNG BÌNH — Tạo schema bảng trong nhiều request runtime

**Vị trí:** nhiều file trong `docgia/`, `register.php`, `partials/*helpers.php`

**Vấn đề:**
- Ứng dụng chạy `CREATE TABLE IF NOT EXISTS` trong request của người dùng.
- Khi vừa cập nhật code/deploy, request có thể làm thay đổi schema ngoài luồng migration.
- Khó kiểm soát quyền tài khoản database khi chạy production.

**Đề xuất:**
- Chuyển cấu trúc database sang file migration/versioned SQL.
- Không cho ứng dụng web tự tạo bảng trong lúc người dùng dùng hệ thống.
- Chỉ cho tài khoản database có quyền SELECT/INSERT/UPDATE/DELETE, không cấp DDL nếu không cần.

### LỖI TRUNG BÌNH — Còn dùng các file kết nối cấu hình riêng

**Vị trí:**
- `db_connect.php`
- `config.php`
- `docgia/config.php`
- `docgia/db_connect.php`
- `thuthu/docgia1/config.php`
- `thuthu/phieu_muon_sach/config.php`

**Vấn đề:**
- Cấu hình database trùng lặp dễ bị lệch thông tin.
- Không có chế độ environment tách development, test và production.

**Đề xuất:**
- Dùng một file cấu hình trung tâm.
- Đưa thông tin nhạy cảm vào biến môi trường hoặc file ngoại phạm vi web root.
- Commit mẫu cấu hình nhưng không commit mật khẩu thật.

### LỖI THẤP — Một số tài nguyên CDN có thể khiến trang phụ thuộc mạng

**Vị trí:** nhiều giao diện sử dụng Bootstrap CDN

**Vấn đề:**
- Khi không có Internet, CSS/Bootstrap có thể không tải.
- Có rủi ro thay đổi nội dung bởi bên thứ ba.

**Đề xuất:**
- Vendor Bootstrap vào thư mục `assests/vendor/`.
- Sử dụng bản tĩnh đã kiểm tra hash/copy trong dự án.

### LỖI THẤP — Dữ liệu có thể hiển thị không nhất quán

**Vị trí:** một số trang độc giả và thủ thư

**Vấn đề:**
- Giá trị null hiển thị bằng dấu gạch, chuỗi rỗng hoặc "Không xác định" ở nhiều nơi khác nhau.
- Ngày hết hạn, ngày hết hạn thẻ và hạn trả chưa được format thống nhất.

**Đề xuất:**
- Tạo helper hiển thị chung cho ngày tháng, trạng thái và giá trị trống.
- Viết component/template dùng chung nếu chuyển sang framework mới.

### Điểm hợp lý cần giữ lại

- Dùng prepared statements trong phần lớn luồng chính.
- Dùng kiểm tra session và vai trò trước khi truy cập khu vực.
- Dùng CSRF cho các form chính như đăng ký, mượn, trả và quản lý sách.
- Dùng transaction cho đăng ký và các luồng thay đổi nhiều bảng.
- Chặn xóa sách đang ở trạng thái đang mượn.
- Chặn xóa độc giả nếu vi phạm khóa ngoại còn lịch sử mượn.
- Dùng `password_hash()/password_verify()` cho tài khoản mới.
- Kiểm tra vai trò là chuỗi cố định để tránh truy cập tùy ý.

## 5. Danh sách test nên thực hiện tiếp

| STT | Test case | Vai trò | Trạng thái mong muốn |
|---|---|---|---|
| 1 | Đăng ký tài khoản hợp lệ | Công khai | Tạo đủ tài khoản, thẻ và liên kết |
| 2 | Đăng ký tên đăng nhập trùng | Công khai | Báo đã tồn tại, không tạo bản ghi |
| 3 | Hai mật khẩu không khớp | Công khai | Không tạo tài khoản |
| 4 | Xóa sách không đang mượn | Thủ thư/Admin | Xóa thành công |
| 5 | Xóa sách đang mượn | Thủ thư/Admin | Từ chối xóa |
| 6 | Độc giả gửi yêu cầu mượn sách tồn kho | Độc giả | Tạo yêu cầu chờ duyệt |
| 7 | Thủ thư duyệt yêu cầu | Thủ thư/Admin | Tạo phiếu và giảm tồn kho đúng 1 |
| 8 | Duyệt 2 yêu cầu cùng lúc cho 1 bản sách | Thủ thư/Admin | Chỉ một yêu cầu thành công |
| 9 | Độc giả gửi yêu cầu trả | Độc giả | Tạo yêu cầu trả chờ duyệt |
| 10 | Thủ thư xác nhận trả | Thủ thư/Admin | Cập nhật trạng thái và tăng tồn kho |
| 11 | Độc giả truy cập admin | Độc giả | HTTP 403 |
| 12 | Thủ thư truy cập admin | Thủ thư | HTTP 403 |
| 13 | Độc giả truy cập trang thủ thư | Độc giả | HTTP 403 |
| 14 | Admin truy cập toàn bộ khu vực | Quản trị | Cho phép theo yêu cầu hệ thống |
| 15 | Gửi POST không có CSRF | Tất cả | Từ chối thao tác thay đổi dữ liệu |

## 6. Kế hoạch ưu tiên sửa lỗi

### Ưu tiên P0 — trước khi triển khai

1. Loại bỏ đăng nhập bằng mật khẩu dạng chữ thường.
2. Thay mọi thao tác xóa GET bằng POST + CSRF.
3. Kiểm tra lại transaction đăng ký độc giả bằng test tự động/manual.
4. Kiểm tra mọi endpoint POST/GET có kiểm tra quyền và không chỉ kiểm tra ở giao diện.
5. Thêm test chống duplicate mượn và race condition tồn kho.

### Ưu tiên P1 — trong sprint kế tiếp

1. Hợp nhất hai luồng quản lý sách.
2. Hợp nhất cấu hình database.
3. Chuyển schema runtime sang migration.
4. Chuẩn hóa thông báo, validate và format ngày tháng.
5. Thêm trang/quy trình quản lý tài khoản và đổi vai trò trong Admin.

### Ưu tiên P2 — cải tiến dài hạn

1. Đưa logic vào service hoặc MVC controller.
2. Tách môi trường development/test/production.
3. Vendor CSS/JS thay vì CDN.
4. Viết automated test bằng PHPUnit và Playwright.
5. Thêm log audit cho các thao tác duyệt mượn, duyệt trả, xóa độc giả và xóa sách.

## 7. Kết luận

Sản phẩm có luồng chính khá đầy đủ và phân quyền cơ bản đã hoạt động. Độc giả, Thủ thư và Quản trị viên đã được điều hướng đúng sau đăng nhập; các trang khu vực không thuộc vai trò đều được chặn bằng session và kiểm tra role.

Tuy nhiên, hệ thống chưa nên triển khai production ngay nếu chưa sửa các vấn đề:

- Hỗ trợ mật khẩu chữ thường còn tồn tại.
- Hành vi xóa dùng GET trong một số luồng cũ.
- Logic quản lý sách và cấu hình database bị trùng lặp.
- Chưa có kiểm thử tự động đầy đủ cho transaction và race condition mượn/trả.

Sau khi sửa P0, nên chạy lại test case và xác nhận trước khi bàn giao sản phẩm.
