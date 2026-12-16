# BÁO CÁO HOÀN THIỆN SẢN PHẨM QUẢN LÝ THƯ VIỆN TVS

**Ngày:** 16/12/2026  
**Phạm vi:** Rà soát và cải thiện mã nguồn PHP hiện có; không thay thế hoặc xóa các chức năng cũ.  
**CSDL cấu hình trong mã:** `thuvien1` (không truy cập/đọc dữ liệu CSDL trong quá trình này).

## 1. Kết luận tóm tắt

Dự án đã có các luồng nền tảng cho quản lý sách, thể loại, độc giả, mượn/trả, đăng nhập và ba vai trò Độc giả, Thủ thư, Quản trị viên. Trong đợt hoàn thiện này đã bổ sung luồng CSV UTF-8 cho sách, tìm/lọc danh mục, và gia cố CSRF/session ở các thao tác được rà soát.

**Không thể xác nhận sản phẩm đã sẵn sàng triển khai thực tế chỉ bằng lint mã.** Đã tìm thấy PHP CLI trong XAMPP và lint được các tệp PHP đã sửa, nhưng không chạy ứng dụng, không thao tác CSDL và không thực hiện kiểm thử browser/tích hợp. Các kết quả bên dưới phân biệt rõ thay đổi đã có trong mã với kiểm thử runtime còn cần chạy trên CSDL giả.

## 2. Các thay đổi đã thực hiện

### Quản lý sách và CSV

- Bổ sung tìm theo tên/tác giả và lọc theo thể loại bằng prepared statement.
- Thêm xuất CSV UTF-8 có BOM, tệp mẫu tải xuống và nhập CSV có giới hạn 2 MB/1.000 dòng.
- Nhập theo kiểu **chỉ thêm mới**; trường dữ liệu: `ten_sach`, `tac_gia`, `nam_xuat_ban`, `the_loai`, `tong_so_ban`. Mã sách tự sinh; số bản còn ban đầu bằng tổng số bản.
- Kiểm tra tiêu đề cột, UTF-8, số cột, trường bắt buộc, độ dài, năm, số lượng, thể loại không tồn tại, trùng trong file và trùng sách đã có (tên + tác giả). Lỗi có số dòng và dữ liệu hợp lệ được lưu theo transaction; lỗi CSDL rollback cả lô.
- CSV xuất dùng BOM để thuận tiện mở bằng phần mềm bảng tính và xử lý tiền tố công thức để giảm CSV formula injection.
- Giao diện quản trị có nhãn, trạng thái kết quả và liên kết tải mẫu/xuất/nhập.

Tệp chính: [admin/csv.php](admin/csv.php), [admin/books.php](admin/books.php).

### Bảo mật và dữ liệu

- Thiết lập session strict mode, cookie HttpOnly, SameSite=Lax, Secure khi HTTPS; cấu hình timezone `Asia/Ho_Chi_Minh`.
- Thêm helper yêu cầu POST + CSRF; áp dụng cho tạo/sửa/xóa sách, tạo/sửa/xóa thể loại, xóa độc giả và đăng xuất.
- Chuyển xóa thể loại và độc giả sang POST; giữ hộp xác nhận ở giao diện.
- Thêm CSRF cho form đăng nhập, thêm/sửa độc giả; kiểm tra ngày hết hạn và trạng thái độc giả ở server.
- Loại bỏ thông báo lỗi SQL chi tiết khỏi giao diện một số luồng độc giả; ghi chi tiết vào error log.
- Luồng đăng nhập tiếp tục dùng `password_verify()` và đổi session ID sau đăng nhập; không còn đoạn nâng cấp mật khẩu dạng chữ cũ không thể chạy với logic xác minh hiện tại.

Tệp chính: [auth.php](auth.php), [login.php](login.php), [logout.php](logout.php), [admin/insert.php](admin/insert.php), [admin/update.php](admin/update.php), [admin/delete.php](admin/delete.php), [admin/the_loai/them.php](admin/the_loai/them.php), [thuthu/docgia1/them.php](thuthu/docgia1/them.php).

### Tài liệu CSDL/UML

- Bổ sung sơ đồ ERD logic và luồng nghiệp vụ trong [SCHEMA_UML.md](SCHEMA_UML.md).
- Sơ đồ được ghi rõ là suy luận từ truy vấn/DDL trong mã, chưa xác minh với schema vật lý. Dự án hiện tạo/bổ sung một số bảng/cột lúc request chạy và chưa có migration SQL có phiên bản.

## 3. Đối chiếu yêu cầu đề tài

| Nhóm yêu cầu | Trạng thái sau cập nhật | Ghi chú |
|---|---|---|
| CRUD dữ liệu lõi | Có trong mã | Sách, thể loại, độc giả, phiếu và luồng yêu cầu mượn/trả; cần chạy lại regression test. |
| Tìm kiếm/lọc và validation | Có, chưa đồng nhất hoàn toàn | Đã thêm lọc sách; các màn hình khác có validation riêng, cần test biên. |
| Đăng nhập/đăng xuất, vai trò và phân quyền server | Có trong mã | Ba vai trò được kiểm tra ở các khu vực; đăng xuất yêu cầu xác nhận và POST+CSRF. |
| Ngày giờ | Cải thiện | Đặt timezone tập trung và kiểm tra ngày ở form độc giả; cần rà soát mọi luồng ngày mượn/trả. |
| AJAX | Có sẵn | AJAX luồng phiếu mượn đã có từ trước; cần xác nhận trên trình duyệt. |
| CSV UTF-8, mẫu, lỗi/trùng, phân quyền | Đã bổ sung trong mã | Dành cho sách; endpoint nằm trong khu vực Admin và yêu cầu CSRF cho nhập. Chưa chạy thử trên MySQL. |
| Responsive, nhãn, thông báo, xác nhận xóa | Một phần | Có Bootstrap/CSS và các nhãn; cần kiểm tra trực quan toàn bộ trang trên điện thoại. |
| Schema và ERD/UML | Một phần | Đã có sơ đồ logic; chưa có DDL vật lý đã đối chiếu hoặc migration chính thức. |
| Prepared statements, escape, CSRF, session, password hash | Cải thiện đáng kể | Các luồng vừa rà soát có prepared statement/CSRF; cần tiếp tục audit mọi endpoint và deploy qua HTTPS. |
| Kiểm thử dữ liệu đúng/sai/rỗng/quyền/CSV | Chưa đủ bằng chứng runtime | Có checklist ở phần 4; chưa thực hiện được test tích hợp trong môi trường này. |
| Đóng góp thành viên, nguồn, AI, kiểm chứng | Cần nhóm bổ sung dữ liệu thực | Không tự bịa tên hoặc đóng góp. Mẫu khai báo ở phần 6. |
| Dữ liệu giả | Chưa xác minh nội dung CSDL | Không mở/đọc DB. Chỉ nạp dữ liệu giả khi nhóm chạy demo; cần xác nhận không dùng dữ liệu cá nhân thật. |

## 4. Kiểm tra đã thực hiện và kiểm thử cần chạy

### Đã thực hiện trong phiên hoàn thiện

- Rà soát các tệp PHP liên quan đến auth, sách, CSV, thể loại, độc giả và logout.
- Chạy kiểm tra lỗi/diagnostics của VS Code trên các tệp đã sửa: **không phát hiện lỗi**.
- Chạy `php -l` bằng PHP CLI tại XAMPP cho toàn bộ dự án: **73/73 tệp PHP không có lỗi cú pháp** (bao gồm toàn bộ tệp vừa sửa).
- Xác nhận PHP có extension `mbstring` và `mysqli` cần thiết cho validation UTF-8 và truy cập CSDL.
- Không kết nối MySQL, không thay đổi dữ liệu, không tạo tài khoản và không chạy ứng dụng.

### Checklist kiểm thử trên môi trường demo với dữ liệu giả

| Ca kiểm thử | Kết quả mong đợi |
|---|---|
| Admin đăng nhập hợp lệ / mật khẩu sai | Vào trang đúng vai trò / báo lỗi chung, không lộ mật khẩu hay SQL. |
| Độc giả truy cập trực tiếp trang Admin | Server trả 403 hoặc chuyển luồng theo chính sách hiện tại. |
| POST thêm/sửa/xóa không có CSRF hoặc token sai | Bị từ chối, không thay đổi CSDL. |
| GET gọi endpoint xóa | Không xóa dữ liệu; endpoint yêu cầu POST. |
| Thêm sách dữ liệu hợp lệ / trường rỗng / năm sai / thể loại sai | Hợp lệ được lưu; dữ liệu sai bị từ chối. |
| Lọc theo từ khóa và thể loại | Kết quả đúng; chuỗi có ký tự SQL không làm thay đổi câu truy vấn. |
| Tải CSV mẫu và xuất CSV | UTF-8 có BOM, tiêu đề đúng, mở đúng dấu tiếng Việt. |
| Nhập CSV đúng, có BOM, có dấu tiếng Việt | Thêm sách đúng, tồn kho ban đầu hợp lệ. |
| CSV rỗng, sai tiêu đề, sai UTF-8, thiếu cột, năm/số lượng sai | Không ghi dữ liệu sai; hiển thị thông báo/lỗi theo dòng. |
| CSV có trùng trong file hoặc trùng CSDL | Không nhập dòng trùng; chỉ ra dòng lỗi. |
| CSV >2 MB hoặc >1.000 dòng | Bị chặn theo giới hạn. |
| Người không phải Admin mở endpoint CSV | Bị từ chối ở server. |
| Import có dòng hợp lệ và lỗi xen kẽ | Chỉ dòng hợp lệ được nhập; báo rõ lỗi; transaction bảo đảm rollback nếu lỗi CSDL. |
| Đăng xuất qua liên kết và form | Yêu cầu xác nhận; chỉ POST có CSRF mới kết thúc session. |
| Điện thoại: sách, thể loại, độc giả, form CSV | Không tràn khung; bảng cuộn được; nhãn/nút dễ thao tác. |

## 5. Rủi ro và việc còn tồn tại

1. **Schema vật lý chưa được xác minh.** Hãy backup DB demo, xuất `SHOW CREATE TABLE` các bảng chính và đối chiếu [SCHEMA_UML.md](SCHEMA_UML.md). Không chạy migration trên DB thật trước khi có backup.
2. **DDL chạy trong request** còn tồn tại trong một số helper/trang. Nên chuyển sang migration được quản trị viên chạy có kiểm soát; thay đổi này cần biết chính xác schema hiện tại.
3. **Kiểm thử cần runtime.** Chạy linter PHP và checklist bằng tài khoản/dữ liệu giả trên XAMPP, sau đó cập nhật trạng thái từng test; không ghi “đạt” nếu chưa thực hiện.
4. **Responsive chưa được xác nhận toàn bộ.** Rà soát stylesheet có `overflow: hidden` và các trang con còn thiếu viewport.
5. **Session path** hiện đặt `/tvs/` theo đường dẫn dự án XAMPP; nếu triển khai ở đường dẫn khác phải cấu hình theo base path.
6. **Upload CSV:** giới hạn ứng dụng là 2 MB; cần bảo đảm `upload_max_filesize` và `post_max_size` của PHP cho phép ít nhất mức này. File không được lưu lâu dài, chỉ đọc từ thư mục upload tạm.
7. **Dữ liệu giả:** nội dung DB không được kiểm chứng trong phiên này. Không đưa tên, số điện thoại, địa chỉ hoặc mật khẩu thật vào ảnh chụp/bản demo.

## 6. Thành viên, nguồn tham khảo và hỗ trợ AI

### Đóng góp thành viên

Không suy đoán danh tính hay đóng góp thay nhóm. Mỗi thành viên cần tự ghi phần mình đã trực tiếp làm và có thể giải thích/bảo vệ:

| Thành viên | Phần việc thực chất | Tệp/chức năng minh chứng | Cách kiểm chứng |
|---|---|---|---|
| [Điền tên] | [Mô tả việc đã tự làm] | [Đường dẫn hoặc module] | [Demo/test/code review] |
| [Điền tên] | [Mô tả việc đã tự làm] | [Đường dẫn hoặc module] | [Demo/test/code review] |

### Nguồn tham khảo kỹ thuật

- PHP Manual — Sessions: https://www.php.net/manual/en/book.session.php
- PHP Manual — Password Hashing: https://www.php.net/manual/en/book.password.php
- PHP Manual — `fgetcsv()` / `fputcsv()`: https://www.php.net/manual/en/function.fgetcsv.php và https://www.php.net/manual/en/function.fputcsv.php
- OWASP Cheat Sheet Series — Cross-Site Request Forgery Prevention: https://cheatsheetseries.owasp.org/cheatsheets/Cross-Site_Request_Forgery_Prevention_Cheat_Sheet.html
- OWASP Cheat Sheet Series — Session Management: https://cheatsheetseries.owasp.org/cheatsheets/Session_Management_Cheat_Sheet.html
- Bootstrap 5 documentation: https://getbootstrap.com/docs/5.3/

### Khai báo hỗ trợ AI và kiểm chứng

Có sử dụng trợ lý AI để rà soát yêu cầu, đề xuất và áp dụng một số chỉnh sửa bảo mật/CSV, cũng như soạn tài liệu sơ đồ và báo cáo. Kết quả AI không thay cho xác nhận của nhóm. Nhóm cần đọc/giải thích từng phần, chạy test thủ công và đối chiếu schema thật trước khi nộp/triển khai. Các chỉnh sửa phiên này đã được rà bằng diagnostics VS Code; do thiếu PHP CLI và MySQL runtime nên chưa được xác minh thực thi.

## 7. Tệp được bổ sung hoặc cập nhật

- Bổ sung [admin/csv.php](admin/csv.php) — xử lý mẫu, xuất, nhập và báo lỗi CSV.
- Bổ sung [SCHEMA_UML.md](SCHEMA_UML.md) — ERD/UML logic và lưu ý schema.
- Cập nhật [bao-cao.md](bao-cao.md) — báo cáo này.
- Cập nhật `auth.php`, `login.php`, `logout.php`, `admin/books.php`, luồng CRUD sách/thể loại, và luồng CRUD/xóa độc giả để cải thiện CSRF, tìm/lọc và kiểm tra dữ liệu.
