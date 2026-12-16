# Sơ đồ dữ liệu và UML — TVS

**Ngày cập nhật:** 16/12/2026  
**Trạng thái:** Sơ đồ logic suy luận từ truy vấn/DDL trong mã nguồn; chưa được đối chiếu với bản dump CSDL thật.

## Phạm vi và lưu ý

Dự án hiện chưa có migration/schema SQL có phiên bản. Một số bảng/cột được tạo hoặc bổ sung khi người dùng mở trang (`CREATE TABLE`/`ALTER TABLE` trong các helper PHP). Vì vậy sơ đồ dưới đây phản ánh **quan hệ nghiệp vụ được mã ứng dụng sử dụng**, không khẳng định mọi khóa ngoại, kiểu dữ liệu hay ràng buộc đã tồn tại trong MySQL. Trước khi dùng như tài liệu triển khai, cần xuất `SHOW CREATE TABLE` từ CSDL `thuvien1`, đối chiếu và cập nhật sơ đồ.

## ERD logic

```mermaid
erDiagram
    NGUOI_DUNG {
        BIGINT ma_nguoi_dung PK
        string ten_dang_nhap
        string mat_khau_ma_hoa
        string ho_ten
        string vai_tro
        int trang_thai
    }
    DOC_GIA {
        INT ma_doc_gia PK
        string ma_the
        string ho_ten
        string so_dien_thoai
        date ngay_het_han
        string trang_thai
    }
    NGUOI_DUNG_DOC_GIA {
        BIGINT ma_nguoi_dung PK
        INT ma_doc_gia UK
    }
    THE_LOAI {
        INT ma_the_loai PK
        string ten_the_loai
    }
    SACH {
        INT ma_sach PK
        string ten_sach
        string tac_gia
        int nam_xuat_ban
        INT ma_the_loai
        int tong_so_ban
        int so_ban_con
    }
    PHIEU_MUON {
        INT ma_phieu_muon PK
        string ma_the
        INT ma_doc_gia
        BIGINT ma_nguoi_dung
        date ngay_muon
        date han_tra
    }
    CHI_TIET_MUON {
        INT ma_phieu_muon PK
        INT ma_sach PK
        date ngay_tra
        decimal tien_phat
        string trang_thai
    }
    YEU_CAU_MUON {
        INT ma_yc_muon PK
        INT ma_doc_gia
        INT ma_sach
        datetime ngay_yc
        date han_tra_yc
        string trang_thai
        INT ma_phieu_muon
    }
    YEU_CAU_TRA {
        INT ma_yc_tra PK
        INT ma_doc_gia
        INT ma_phieu_muon
        INT ma_sach
        datetime ngay_yc
        date ngay_tra_yc
        string trang_thai
    }

    NGUOI_DUNG ||--o| NGUOI_DUNG_DOC_GIA : lien_ket
    DOC_GIA ||--o| NGUOI_DUNG_DOC_GIA : tai_khoan_doc_gia
    THE_LOAI ||--o{ SACH : phan_loai
    DOC_GIA ||--o{ PHIEU_MUON : muon
    NGUOI_DUNG ||--o{ PHIEU_MUON : lap_phieu
    PHIEU_MUON ||--o{ CHI_TIET_MUON : gom
    SACH ||--o{ CHI_TIET_MUON : duoc_muon
    DOC_GIA ||--o{ YEU_CAU_MUON : gui
    SACH ||--o{ YEU_CAU_MUON : duoc_yeu_cau
    PHIEU_MUON o|--o{ YEU_CAU_MUON : duyet_thanh
    DOC_GIA ||--o{ YEU_CAU_TRA : gui
    PHIEU_MUON ||--o{ YEU_CAU_TRA : yeu_cau_tra
    SACH ||--o{ YEU_CAU_TRA : sach_tra
```

> `PK`/`UK` được thể hiện theo cách ứng dụng dùng/DDL đã thấy; các quan hệ nét logic không thay thế ràng buộc khóa ngoại thực tế. Bảng chi tiết mượn có thể dùng khóa chính ghép, cần xác nhận bằng schema đang chạy.

## Luồng nghiệp vụ chính

```mermaid
flowchart LR
    R[Độc giả] -->|gửi yêu cầu| BM[YEU_CAU_MUON]
    BM -->|thủ thư duyệt| L[PHIEU_MUON]
    L --> D[CHI_TIET_MUON]
    D -->|độc giả gửi yêu cầu trả| BR[YEU_CAU_TRA]
    BR -->|thủ thư duyệt| D
    D -->|cập nhật tồn kho| B[SACH]
    A[Quản trị viên] -->|quản lý| B
    A -->|quản lý| G[THE_LOAI]
    T[Thủ thư] -->|quản lý độc giả và phiếu| R
```

## Ràng buộc nghiệp vụ cần duy trì

- Mật khẩu tài khoản lưu bằng `password_hash()`; xác minh bằng `password_verify()`.
- `SACH.so_ban_con` không âm và không vượt `tong_so_ban`; duyệt mượn/trả cần cập nhật trong transaction.
- Không xóa sách đang có bản mượn; không xóa thể loại đang được sách sử dụng.
- Yêu cầu mượn chỉ được duyệt một lần; yêu cầu trả phải khớp độc giả, phiếu và sách.
- Liên kết tài khoản độc giả (`NGUOI_DUNG_DOC_GIA`) phải duy nhất theo `ma_doc_gia`.
- Dữ liệu nhập CSV chỉ thêm mới; trùng tên sách + tác giả bị báo lỗi, không ghi đè tồn kho.

## Nguồn xác minh trong repository

- Các cột sách bổ sung runtime: `partials/book_helpers.php`.
- Bảng yêu cầu mượn/trả và thao tác duyệt: `partials/borrow_request_helpers.php`.
- Bảng liên kết tài khoản độc giả: `register.php`.
- Các truy vấn lập phiếu và chi tiết mượn: `thuthu/phieu_muon_sach/index.php`.

## Bước cần làm để chốt schema vật lý

1. Xuất DDL từ đúng CSDL demo bằng `SHOW CREATE TABLE` cho các bảng trong sơ đồ.
2. Đối chiếu tên, kiểu dữ liệu, PK/UK/FK, chỉ mục, charset và engine; cập nhật sơ đồ này.
3. Chuyển DDL runtime thành migration có số phiên bản sau khi kiểm thử trên bản sao dữ liệu giả.
4. Kiểm tra backup/restore và chạy lại toàn bộ test nghiệp vụ trên schema mới.
