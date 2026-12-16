# Báo cáo thảo luận về AJAX

## 1. Thông tin nhóm

- Tên nhóm: Nhóm 4


## 2. Danh sách thành viên

- Lò Trung Thành
- Tòng Đức Hiệu 
- Tamon Viseth
- Thinnaly Bounchan
## 3. Tổng quan về AJAX

AJAX (**Asynchronous JavaScript and XML**) là kỹ thuật cho phép trình duyệt gửi và nhận dữ liệu từ máy chủ mà không cần tải lại toàn bộ trang web. Trong project này, AJAX được dùng để:

- Lọc danh sách sách theo thể loại.
- Gửi thông tin tạo phiếu mượn.
- Cập nhật danh sách sách và thông báo ngay trên giao diện.

## 4. Luồng hoạt động của AJAX

1. Người dùng chọn thể loại hoặc nhấn nút xác nhận mượn sách.
2. JavaScript tạo dữ liệu bằng `FormData`.
3. JavaScript gửi dữ liệu đến `phieu_muon_sach/ajax.php` bằng `fetch()`.
4. Server PHP xử lý dữ liệu và trả kết quả JSON.
5. JavaScript nhận JSON và cập nhật giao diện.

## 5. Ưu điểm của AJAX trong project

- Giảm thời gian tải lại trang.
- Giao diện phản hồi nhanh hơn.
- Chỉ truyền dữ liệu cần thiết.
- Trải nghiệm người dùng tốt hơn.
- Có thể xử lý lỗi trực tiếp trên form.


