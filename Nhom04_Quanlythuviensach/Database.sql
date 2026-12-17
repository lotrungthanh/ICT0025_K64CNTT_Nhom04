-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Máy chủ: 127.0.0.1
-- Thời gian đã tạo: Th12 17, 2026 lúc 05:54 PM
-- Phiên bản máy phục vụ: 10.11.16-MariaDB
-- Phiên bản PHP: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Cơ sở dữ liệu: `thuvien1`
--

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `chi_tiet_muon`
--

CREATE TABLE `chi_tiet_muon` (
  `ma_phieu_muon` int(10) UNSIGNED NOT NULL,
  `ma_sach` int(10) UNSIGNED NOT NULL,
  `ngay_tra` date DEFAULT NULL,
  `tien_phat` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `trang_thai` enum('dang_muon','da_tra') NOT NULL DEFAULT 'dang_muon'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `chi_tiet_muon`
--

INSERT INTO `chi_tiet_muon` (`ma_phieu_muon`, `ma_sach`, `ngay_tra`, `tien_phat`, `trang_thai`) VALUES
(1, 1, '2026-11-08', 5000, 'da_tra'),
(2, 2, NULL, 0, 'dang_muon'),
(2, 5, NULL, 0, 'dang_muon'),
(3, 3, NULL, 0, 'dang_muon'),
(4, 17, '2026-09-04', 6000, 'da_tra'),
(5, 8, '2026-08-22', 0, 'da_tra'),
(5, 20, '2026-08-24', 0, 'da_tra'),
(6, 9, '2026-08-29', 0, 'da_tra'),
(7, 1, '2026-09-11', 7000, 'da_tra'),
(7, 14, '2026-08-24', 0, 'da_tra'),
(8, 18, '2026-09-11', 5000, 'da_tra'),
(8, 19, '2026-09-02', 0, 'da_tra'),
(9, 16, '2026-09-15', 7000, 'da_tra'),
(12, 12, '2026-09-15', 0, 'da_tra'),
(15, 5, '2026-09-26', 5000, 'da_tra'),
(20, 5, '2026-10-04', 2000, 'da_tra'),
(21, 14, '2026-10-03', 0, 'da_tra'),
(22, 10, '2026-09-28', 0, 'da_tra'),
(23, 8, '2026-10-15', 7000, 'da_tra'),
(23, 19, '2026-09-29', 0, 'da_tra'),
(24, 19, '2026-10-11', 1000, 'da_tra'),
(25, 17, '2026-10-14', 2000, 'da_tra'),
(26, 2, '2026-10-18', 4000, 'da_tra'),
(27, 5, '2026-10-09', 0, 'da_tra'),
(28, 2, '2026-10-18', 0, 'da_tra'),
(28, 8, '2026-10-15', 0, 'da_tra'),
(29, 13, '2026-10-20', 0, 'da_tra'),
(30, 13, '2026-10-27', 4000, 'da_tra'),
(30, 20, '2026-10-14', 0, 'da_tra'),
(31, 13, '2026-10-22', 0, 'da_tra'),
(32, 4, '2026-10-17', 0, 'da_tra'),
(32, 10, '2026-10-20', 0, 'da_tra'),
(33, 2, '2026-10-26', 0, 'da_tra'),
(34, 18, '2026-11-07', 7000, 'da_tra'),
(35, 9, '2026-11-04', 1000, 'da_tra'),
(36, 4, '2026-11-03', 0, 'da_tra'),
(36, 11, '2026-10-26', 0, 'da_tra'),
(37, 18, '2026-11-03', 0, 'da_tra'),
(38, 7, '2026-11-04', 0, 'da_tra'),
(39, 9, '2026-11-05', 0, 'da_tra'),
(40, 11, '2026-11-11', 0, 'da_tra'),
(41, 5, '2026-11-18', 3000, 'da_tra'),
(41, 6, '2026-11-10', 0, 'da_tra'),
(42, 4, '2026-11-17', 0, 'da_tra'),
(43, 4, '2026-11-23', 3000, 'da_tra'),
(44, 20, '2026-11-23', 1000, 'da_tra'),
(45, 11, '2026-11-23', 0, 'da_tra'),
(46, 19, NULL, 0, 'dang_muon'),
(46, 20, NULL, 0, 'dang_muon'),
(47, 5, NULL, 0, 'dang_muon'),
(48, 9, NULL, 0, 'dang_muon'),
(49, 8, NULL, 0, 'dang_muon'),
(50, 18, NULL, 0, 'dang_muon'),
(52, 6, '2026-12-13', 0, 'da_tra'),
(53, 5, '2026-12-17', 0, 'da_tra'),
(54, 28, '2026-12-13', 0, 'da_tra'),
(55, 8, '2026-12-17', 0, 'da_tra'),
(56, 7, '2026-12-17', 0, 'da_tra'),
(57, 27, '2026-12-17', 0, 'da_tra');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `doc_gia`
--

CREATE TABLE `doc_gia` (
  `ma_doc_gia` int(10) UNSIGNED NOT NULL,
  `ma_the` varchar(20) DEFAULT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `so_dien_thoai` varchar(15) DEFAULT NULL,
  `dia_chi` varchar(255) DEFAULT NULL,
  `ngay_het_han` date NOT NULL,
  `trang_thai` enum('hoat_dong','bi_khoa') NOT NULL DEFAULT 'hoat_dong',
  `ma_nguoi_dung` int(10) UNSIGNED DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `doc_gia`
--

INSERT INTO `doc_gia` (`ma_doc_gia`, `ma_the`, `ho_ten`, `so_dien_thoai`, `dia_chi`, `ngay_het_han`, `trang_thai`, `ma_nguoi_dung`) VALUES
(4, 'TV2026004', 'Trần Minh Đức', '0900000006', 'Hòa Bình', '2027-09-10', 'hoat_dong', NULL),
(5, 'TV2026005', 'Hoàng Thị Em', '0900000007', 'Yên Bái', '2027-09-11', 'hoat_dong', NULL),
(6, 'TV2026006', 'Vũ Thanh Hà', '0900000008', 'Lào Cai', '2027-09-12', 'hoat_dong', NULL),
(7, 'TV2026007', 'Đỗ Quang Huy', '0900000009', 'Mộc Châu, Sơn La', '2027-09-13', 'hoat_dong', NULL),
(8, 'TV2026008', 'Bùi Thị Lan', '0900000010', 'Mai Sơn, Sơn La', '2027-09-14', 'hoat_dong', NULL),
(9, 'TV2026009', 'Ngô Văn Long', '0900000011', 'Sơn La', '2027-09-15', 'hoat_dong', NULL),
(10, 'TV2026010', 'Đặng Thị Mai', '0900000012', 'Điện Biên', '2027-09-16', 'hoat_dong', NULL),
(11, 'TV2026011', 'Lý Văn Nam', '0900000013', 'Lai Châu', '2027-09-17', 'hoat_dong', NULL),
(12, 'TV2026012', 'Phan Thị Oanh', '0900000014', 'Hòa Bình', '2027-09-18', 'hoat_dong', NULL),
(14, 'TV2026014', 'Lò Thị Quyên', '0900000016', 'Lào Cai', '2027-09-20', 'hoat_dong', NULL),
(15, 'TV2026015', 'Cà Văn Sơn', '0900000017', 'Mộc Châu, Sơn La', '2027-09-21', 'hoat_dong', NULL),
(16, 'TV2026016', 'Hà Thị Thảo', '0900000018', 'Mai Sơn, Sơn La', '2027-09-22', 'hoat_dong', NULL),
(17, 'TV2026017', 'Lường Văn Tùng', '0900000019', 'Sơn La', '2027-09-23', 'hoat_dong', NULL),
(18, 'TV2026018', 'Quàng Thị Uyên', '0900000020', 'Điện Biên', '2027-09-24', 'hoat_dong', NULL),
(19, 'TV2026019', 'Mùa A Vàng', '0900000021', 'Lai Châu', '2027-09-25', 'hoat_dong', NULL),
(21, 'TV2026021', 'Vì Văn Yên', '0900000023', 'Yên Bái', '2027-09-07', 'hoat_dong', NULL),
(23, 'TV2026023', 'Sồng A Páo', '0900000025', 'Mộc Châu, Sơn La', '2027-09-09', 'hoat_dong', NULL),
(24, 'TV2026024', 'Điêu Thị Hương', '0900000026', 'Mai Sơn, Sơn La', '2027-09-10', 'hoat_dong', NULL),
(26, 'TV2026026', 'Nguyễn Thị Linh', '0900000028', 'Điện Biên', '2027-09-12', 'hoat_dong', NULL),
(42, 'TV20260157E45', 'thanh', '09876778768', 'db', '2027-12-13', 'hoat_dong', NULL),
(44, 'TV2026017ECBE', 'th', '09876778765', 'db', '2027-12-13', 'hoat_dong', NULL),
(49, 'TV20260246459', 't', '', '', '2027-12-17', 'hoat_dong', NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoi_dung`
--

CREATE TABLE `nguoi_dung` (
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ten_dang_nhap` varchar(50) NOT NULL,
  `mat_khau_ma_hoa` varchar(255) NOT NULL,
  `ho_ten` varchar(100) NOT NULL,
  `vai_tro` enum('quan_tri','thu_thu','doc_gia') NOT NULL DEFAULT 'thu_thu',
  `trang_thai` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoi_dung`
--

INSERT INTO `nguoi_dung` (`ma_nguoi_dung`, `ten_dang_nhap`, `mat_khau_ma_hoa`, `ho_ten`, `vai_tro`, `trang_thai`) VALUES
(1, 'admin', '$2y$12$g8NF4rqu1jjaarJ32.aD5ueQIEUzrwW8DOAp6kPzPhlNdj0zoD8rS', 'Quản trị hệ thống', 'quan_tri', 1),
(2, 'thuthu1', '$2y$12$Hb6.qAnjGTLBMEqRc2yU8e0MbKHbkrdcapLqGsrpCNrdFt/9V7g56', 'Trần Thị Thủ Thư', 'thu_thu', 1),
(16, 'thanhlo', '$2y$12$wV3nImWzlcY7tnTFXuPZxewDFdRG.3rg4V/zRB7fhdPl7v.Eea/d2', 'thanh', 'doc_gia', 1),
(17, '123qwe', '$2y$12$yxU34L83KGBr8/bJ56Acp.mhU2n1MmcgFcbQyzNtQ3xqt1TZ4Lv5O', 'th', 'doc_gia', 1),
(24, '123qweasd', '$2y$12$vBswTJP2dIBH6FxPEB3qp.47HtqBIpYjxKOK1JQJY.NuCTvTURsbq', 't', 'doc_gia', 1);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `nguoi_dung_doc_gia`
--

CREATE TABLE `nguoi_dung_doc_gia` (
  `ma_nguoi_dung` bigint(20) UNSIGNED NOT NULL,
  `ma_doc_gia` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `nguoi_dung_doc_gia`
--

INSERT INTO `nguoi_dung_doc_gia` (`ma_nguoi_dung`, `ma_doc_gia`) VALUES
(13, 40),
(15, 42),
(16, 43),
(17, 44),
(20, 45),
(21, 46),
(22, 47),
(23, 48),
(24, 49);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `phieu_muon`
--

CREATE TABLE `phieu_muon` (
  `ma_phieu_muon` int(10) UNSIGNED NOT NULL,
  `ma_the` varchar(20) DEFAULT NULL,
  `ma_doc_gia` int(10) UNSIGNED NOT NULL,
  `ma_nguoi_dung` int(10) UNSIGNED NOT NULL,
  `ngay_muon` date NOT NULL,
  `han_tra` date NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `phieu_muon`
--

INSERT INTO `phieu_muon` (`ma_phieu_muon`, `ma_the`, `ma_doc_gia`, `ma_nguoi_dung`, `ngay_muon`, `han_tra`) VALUES
(1, 'TV2026001', 1, 2, '2026-10-20', '2026-11-03'),
(2, 'TV2026002', 2, 2, '2026-11-05', '2026-11-19'),
(3, 'TV2026003', 3, 2, '2026-10-28', '2026-11-11'),
(4, 'TV2026018', 18, 1, '2026-08-15', '2026-08-29'),
(5, 'TV2026010', 10, 1, '2026-08-17', '2026-08-31'),
(6, 'TV2026011', 11, 2, '2026-08-19', '2026-09-02'),
(7, 'TV2026025', 25, 2, '2026-08-21', '2026-09-04'),
(8, 'TV2026008', 8, 1, '2026-08-23', '2026-09-06'),
(9, 'TV2026014', 14, 1, '2026-08-25', '2026-09-08'),
(10, 'TV2026007', 7, 2, '2026-08-27', '2026-09-10'),
(11, 'TV2026004', 4, 1, '2026-08-29', '2026-09-12'),
(12, 'TV2026010', 10, 2, '2026-09-01', '2026-09-15'),
(13, 'TV2026020', 20, 2, '2026-09-03', '2026-09-17'),
(14, 'TV2026009', 9, 2, '2026-09-05', '2026-09-19'),
(15, 'TV2026021', 21, 2, '2026-09-07', '2026-09-21'),
(16, 'TV2026027', 27, 2, '2026-09-09', '2026-09-23'),
(17, 'TV2026027', 27, 1, '2026-09-11', '2026-09-25'),
(18, 'TV2026005', 5, 1, '2026-09-13', '2026-09-27'),
(19, 'TV2026006', 6, 2, '2026-09-15', '2026-09-29'),
(20, 'TV2026009', 9, 2, '2026-09-18', '2026-10-02'),
(21, 'TV2026026', 26, 2, '2026-09-20', '2026-10-04'),
(22, 'TV2026018', 18, 1, '2026-09-22', '2026-10-06'),
(23, 'TV2026001', 1, 2, '2026-09-24', '2026-10-08'),
(24, 'TV2026009', 9, 1, '2026-09-26', '2026-10-10'),
(25, 'TV2026005', 5, 1, '2026-09-28', '2026-10-12'),
(26, 'TV2026027', 27, 2, '2026-09-30', '2026-10-14'),
(27, 'TV2026027', 27, 2, '2026-10-03', '2026-10-17'),
(28, 'TV2026007', 7, 1, '2026-10-05', '2026-10-19'),
(29, 'TV2026021', 21, 2, '2026-10-07', '2026-10-21'),
(30, 'TV2026024', 24, 2, '2026-10-09', '2026-10-23'),
(31, 'TV2026019', 19, 1, '2026-10-11', '2026-10-25'),
(32, 'TV2026015', 15, 2, '2026-10-13', '2026-10-27'),
(33, 'TV2026012', 12, 1, '2026-10-15', '2026-10-29'),
(34, 'TV2026008', 8, 1, '2026-10-17', '2026-10-31'),
(35, 'TV2026014', 14, 1, '2026-10-20', '2026-11-03'),
(36, 'TV2026005', 5, 1, '2026-10-22', '2026-11-05'),
(37, 'TV2026005', 5, 2, '2026-10-24', '2026-11-07'),
(38, 'TV2026015', 15, 1, '2026-10-26', '2026-11-09'),
(39, 'TV2026001', 1, 2, '2026-10-28', '2026-11-11'),
(40, 'TV2026020', 20, 2, '2026-10-30', '2026-11-13'),
(41, 'TV2026022', 22, 2, '2026-11-01', '2026-11-15'),
(42, 'TV2026014', 14, 2, '2026-11-03', '2026-11-17'),
(43, 'TV2026011', 11, 2, '2026-11-06', '2026-11-20'),
(44, 'TV2026024', 24, 1, '2026-11-08', '2026-11-22'),
(45, 'TV2026012', 12, 2, '2026-11-10', '2026-11-24'),
(46, 'TV2026022', 22, 2, '2026-11-12', '2026-11-26'),
(47, 'TV2026003', 3, 1, '2026-11-14', '2026-11-28'),
(48, 'TV2026002', 2, 2, '2026-11-16', '2026-11-30'),
(49, 'TV2026028', 28, 1, '2026-11-18', '2026-12-02'),
(50, 'TV2026020', 20, 2, '2026-11-21', '2026-12-05'),
(52, 'TV20260157E45', 42, 2, '2026-12-13', '2027-04-04'),
(53, 'TV2026017ECBE', 44, 2, '2026-12-13', '2026-12-27'),
(54, 'TV2026017ECBE', 44, 2, '2026-12-13', '2026-12-27'),
(55, 'TV2026017ECBE', 44, 2, '2026-12-13', '2027-01-10'),
(56, 'TV2026017ECBE', 44, 1, '2026-12-13', '2026-12-27'),
(57, 'TV2026017ECBE', 44, 2, '2026-12-17', '2026-12-31');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `sach`
--

CREATE TABLE `sach` (
  `ma_sach` int(10) UNSIGNED NOT NULL,
  `ten_sach` varchar(255) NOT NULL,
  `tac_gia` varchar(100) NOT NULL,
  `nam_xuat_ban` year(4) DEFAULT NULL,
  `ma_the_loai` smallint(5) UNSIGNED DEFAULT NULL,
  `tong_so_ban` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `so_ban_con` smallint(5) UNSIGNED NOT NULL DEFAULT 1,
  `vi_tri_ke` varchar(50) DEFAULT NULL,
  `anh_bia` varchar(255) DEFAULT NULL,
  `noi_dung` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `sach`
--

INSERT INTO `sach` (`ma_sach`, `ten_sach`, `tac_gia`, `nam_xuat_ban`, `ma_the_loai`, `tong_so_ban`, `so_ban_con`, `vi_tri_ke`, `anh_bia`, `noi_dung`) VALUES
(7, 'Số đỏ', 'Vũ Trọng Phụng', '1936', 1, 2, 2, 'A1-04', '/tvs/images/covers/sach-1797517283-6697df09d6.webp', 'Số đỏ là một tiểu thuyết văn học của nhà văn Vũ Trọng Phụng đăng trên Hà Nội báo từ số 40 ngày 7 tháng 10 năm 1936 và được in thành sách lần đầu vào năm 1938, với 20 chương. Tác phẩm xoay quanh nhân vật chính là Xuân - biệt danh là Xuân Tóc đỏ - từ chỗ là một kẻ bị coi là hạ lưu, bỗng chốc đã bước lên tầng lớp danh giá của xã hội nhờ trào lưu Âu hóa của giới tiểu tư sản Hà Nội khi đó. Tác phẩm Số đỏ, cũng như các tác phẩm khác của Vũ Trọng Phụng đã từng bị cấm lưu hành tại Việt Nam Dân chủ Cộng hòa trước năm 1975 cũng như tại Việt Nam sau ngày thống nhất từ năm 1975 cho đến năm 1986.[1] Cho đến nay, Số đỏ đã được tái xuất bản và được phê duyệt ở Việt Nam. Đồng thời một đoạn trích của tác phẩm này cũng được đưa vào chương trình Ngữ văn lớp 12 (sách giáo khoa Ngữ Văn 12, chương trình mới, tập 1) với tên gọi: Xuân Tóc Đỏ cứu quốc (Nhan đề văn bản là một phần tên của chương XX trong tiểu thuyết Số đỏ: Xuân Tóc Đỏ cứu quốc - Xuân Tóc Đỏ vĩ nhân - Nỗi buồn của ông bố vợ không bị đấm.)\r\n\r\nSố đỏ được xem là một tác phẩm có nhiều ảnh hưởng lớn đến đời sống xã hội Việt Nam, với nhiều nhân vật và câu nói trong tác phẩm đã đi vào cuộc sống đời thường. Số đỏ cũng đã được dựng thành kịch và phim.'),
(8, 'Tắt đèn', 'Ngô Tất Tố', '1939', 1, 2, 1, 'A1-05', '/tvs/images/covers/sach-1797517360-a305faac43.webp', 'Tắt đèn là một tiểu thuyết của nhà văn Ngô Tất Tố được in trên báo Việt nữ vào năm 1937.[1] Được đánh giá là một trong những tác phẩm văn học hiện thực phê phán tiêu biểu nhất của Ngô Tất Tố, Tắt đèn nói về cuộc sống khốn khổ của tầng lớp nông dân Việt Nam đầu thế kỉ XX dưới ách đô hộ của thực dân Pháp.\r\n\r\nTắt đèn gồm 27 chương, trong đó chương XVIII của tác phẩm là 1 trong những tác phẩm được học trong chương trình Ngữ văn 8 tập 1 do Nhà xuất bản giáo dục Việt Nam phát hành với tựa đề \"Tức nước vỡ bờ\". (chương trình giáo dục cũ)'),
(24, 'Nhưng tấm lòng cao cả', 'Nguyễn An Minh', '2026', 7, 5, 5, NULL, '/tvs/images/covers/sach-1797517467-f80d58a3fb.jpg', 'Những tấm lòng cao cả hay Tâm hồn cao thượng (tiếng Ý: Cuore; nghĩa là Trái tim) là một cuốn tiểu thuyết trẻ em của nhà văn người Ý Edmondo De Amicis.[1] Lấy bối cảnh trong lúc nước Ý đang thống nhất cũng như nói về đề tài yêu nước. Tiểu thuyết được xuất bản đầu tiên vào ngày 18 tháng 10, năm 1886, ngày khai trường ở Ý và trở thành một hiện tượng xuất bản ngay lập tức.\r\n\r\nXuyên suốt tiểu thuyết là những vấn đề xã hội như sự nghèo đói, Coure cho thấy ảnh hưởng của tư tưởng chính trị cánh tả trong những tác phẩm của Amicis (ngay sau khi viết tác phẩm này ông gia nhập Đảng xã hội Ý). Vì thế, cuốn sách đã có ảnh hưởng rất lớn ở các nước thuộc Khối Xô Viết. Mặt khác, sự cổ xúy chủ nghĩa dân tộc và lòng yêu nước cũng làm cuốn sách rất được hoan nghênh trong thời Phát xít Ý.\r\n\r\nBỏ qua những cái nhìn với nhãn quan chính trị, cuốn sách này được dịch ra rất nhiều ngôn ngữ (như tiếng Tây Ban Nha, tiếng Trung Hoa, tiếng Hebrew,...) và được ưa chuộng vì văn phong giản dị và ý nghĩa giáo dục về tình nhân ái.'),
(25, 'Đắc Nhân Tâm', 'Dale Carnegie', '1936', 7, 4, 4, NULL, '/tvs/images/covers/sach-1797519620-04dd2986e6.jpg', 'Đắc nhân tâm (Được lòng người), tên tiếng Anh là How to Win Friends and Influence People là một quyển sách nhằm tự giúp bản thân (self-help) bán chạy nhất từ trước đến nay. Quyển sách này do Dale Carnegie viết và đã được xuất bản lần đầu vào năm 1936, nó đã được bán 15 triệu bản trên khắp thế giới.[1][2] Nó cũng là quyển sách bán chạy nhất của New York Times trong 10 năm. Tác phẩm được đánh giá là cuốn sách đầu tiên và hay nhất trong thể loại này, có ảnh hưởng thay đổi cuộc đời đối với hàng triệu người trên thế giới.\r\n\r\nTóm tắt nội dung\r\nQuyển sách đưa ra các lời khuyên về cách thức cư xử, ứng xử và giao tiếp với mọi người để đạt được thành công trong cuộc sống (theo bản dịch của dịch giả Nguyễn Hiến Lê). Quyển sách gồm 6 phần, mỗi phần có nhiều chương,'),
(26, 'Nhật Ký Thiên Hà', 'Hà Nguyệt', '2024', 7, 6, 6, NULL, NULL, NULL),
(27, 'Kim Loại Thức Tỉnh', 'Lê Minh Khôi', '2026', 9, 3, 3, NULL, NULL, NULL),
(28, 'Cổng Kỷ Nguyên', 'Phạm Thiên Dương', '2023', 8, 4, 4, NULL, NULL, NULL),
(29, 'Đồng Hồ Tơ Sợi', 'Đỗ Hạ Vy', '2025', 8, 5, 5, NULL, NULL, NULL),
(30, 'Vợ Chồng A Phủ', 'Tô Hoài', '1952', 1, 10, 10, NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `the_loai`
--

CREATE TABLE `the_loai` (
  `ma_the_loai` smallint(5) UNSIGNED NOT NULL,
  `ten_the_loai` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Đang đổ dữ liệu cho bảng `the_loai`
--

INSERT INTO `the_loai` (`ma_the_loai`, `ten_the_loai`) VALUES
(3, 'Công nghệ thông tin'),
(8, 'Huyền bí'),
(4, 'Khoa học'),
(7, 'Khoa học viễn tưởng'),
(6, 'Kỹ năng sống'),
(5, 'Lịch sử'),
(2, 'Thiếu nhi'),
(1, 'Văn học'),
(9, 'Văn học nghệ thuật');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `yeu_cau_muon`
--

CREATE TABLE `yeu_cau_muon` (
  `ma_yc_muon` int(10) UNSIGNED NOT NULL,
  `ma_doc_gia` int(11) NOT NULL,
  `ma_sach` int(11) NOT NULL,
  `ngay_yc` datetime NOT NULL DEFAULT current_timestamp(),
  `han_tra_yc` date DEFAULT NULL,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'cho_duyet',
  `ma_phieu_muon` int(10) UNSIGNED DEFAULT NULL,
  `che_do_duyet` varchar(20) NOT NULL DEFAULT 'thu_cong'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `yeu_cau_muon`
--

INSERT INTO `yeu_cau_muon` (`ma_yc_muon`, `ma_doc_gia`, `ma_sach`, `ngay_yc`, `han_tra_yc`, `trang_thai`, `ma_phieu_muon`, `che_do_duyet`) VALUES
(1, 25, 23, '2026-12-12 15:27:17', '2026-12-26', 'da_duyet', 51, 'thu_cong'),
(2, 40, 23, '2026-12-12 23:56:44', '2026-12-26', 'tu_choi', NULL, 'thu_cong'),
(3, 40, 5, '2026-12-12 23:56:48', '2026-12-26', 'tu_choi', NULL, 'thu_cong'),
(5, 42, 6, '2026-12-13 10:42:24', '2026-12-27', 'da_duyet', 52, 'tu_dong'),
(6, 44, 5, '2026-12-13 14:47:46', '2026-12-27', 'da_duyet', 53, 'thu_cong'),
(7, 44, 28, '2026-12-13 14:48:21', '2026-12-27', 'da_duyet', 54, 'thu_cong'),
(8, 44, 8, '2026-12-13 14:51:08', '2026-12-27', 'da_duyet', 55, 'thu_cong'),
(9, 44, 7, '2026-12-13 14:57:14', '2026-12-27', 'da_duyet', 56, 'thu_cong'),
(10, 44, 27, '2026-12-17 17:32:21', '2026-12-31', 'da_duyet', 57, 'thu_cong');

-- --------------------------------------------------------

--
-- Cấu trúc bảng cho bảng `yeu_cau_tra`
--

CREATE TABLE `yeu_cau_tra` (
  `ma_yc_tra` int(10) UNSIGNED NOT NULL,
  `ma_doc_gia` int(11) NOT NULL,
  `ma_phieu_muon` int(11) NOT NULL,
  `ma_sach` int(11) NOT NULL,
  `ngay_yc` datetime NOT NULL DEFAULT current_timestamp(),
  `ngay_tra_yc` date DEFAULT NULL,
  `trang_thai` varchar(20) NOT NULL DEFAULT 'cho_duyet'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Đang đổ dữ liệu cho bảng `yeu_cau_tra`
--

INSERT INTO `yeu_cau_tra` (`ma_yc_tra`, `ma_doc_gia`, `ma_phieu_muon`, `ma_sach`, `ngay_yc`, `ngay_tra_yc`, `trang_thai`) VALUES
(1, 42, 52, 6, '2026-12-13 10:43:56', '2026-12-13', 'da_duyet'),
(2, 44, 54, 28, '2026-12-13 14:56:37', '2026-12-13', 'da_duyet'),
(3, 44, 57, 27, '2026-12-17 17:52:20', '2026-12-17', 'da_duyet'),
(4, 44, 56, 7, '2026-12-17 17:52:22', '2026-12-17', 'da_duyet'),
(5, 44, 55, 8, '2026-12-17 17:52:24', '2026-12-17', 'da_duyet'),
(6, 44, 53, 5, '2026-12-17 17:52:26', '2026-12-17', 'da_duyet');

--
-- Chỉ mục cho các bảng đã đổ
--

--
-- Chỉ mục cho bảng `chi_tiet_muon`
--
ALTER TABLE `chi_tiet_muon`
  ADD PRIMARY KEY (`ma_phieu_muon`,`ma_sach`),
  ADD KEY `idx_ctm_trang_thai` (`trang_thai`);

--
-- Chỉ mục cho bảng `doc_gia`
--
ALTER TABLE `doc_gia`
  ADD PRIMARY KEY (`ma_doc_gia`),
  ADD UNIQUE KEY `uq_doc_gia_ma_the` (`ma_the`),
  ADD UNIQUE KEY `ma_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `idx_doc_gia_ho_ten` (`ho_ten`);

--
-- Chỉ mục cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD UNIQUE KEY `uq_nguoi_dung_ten_dn` (`ten_dang_nhap`);

--
-- Chỉ mục cho bảng `nguoi_dung_doc_gia`
--
ALTER TABLE `nguoi_dung_doc_gia`
  ADD PRIMARY KEY (`ma_nguoi_dung`),
  ADD UNIQUE KEY `ma_doc_gia` (`ma_doc_gia`);

--
-- Chỉ mục cho bảng `phieu_muon`
--
ALTER TABLE `phieu_muon`
  ADD PRIMARY KEY (`ma_phieu_muon`),
  ADD UNIQUE KEY `ma_th` (`ma_phieu_muon`),
  ADD KEY `fk_pm_doc_gia` (`ma_doc_gia`),
  ADD KEY `fk_pm_nguoi_dung` (`ma_nguoi_dung`),
  ADD KEY `idx_pm_han_tra` (`han_tra`),
  ADD KEY `fk_pm_docgia_mathe_new` (`ma_the`);

--
-- Chỉ mục cho bảng `sach`
--
ALTER TABLE `sach`
  ADD PRIMARY KEY (`ma_sach`),
  ADD KEY `fk_sach_the_loai` (`ma_the_loai`),
  ADD KEY `idx_sach_ten` (`ten_sach`),
  ADD KEY `idx_sach_tac_gia` (`tac_gia`);

--
-- Chỉ mục cho bảng `the_loai`
--
ALTER TABLE `the_loai`
  ADD PRIMARY KEY (`ma_the_loai`),
  ADD UNIQUE KEY `uq_the_loai_ten` (`ten_the_loai`);

--
-- Chỉ mục cho bảng `yeu_cau_muon`
--
ALTER TABLE `yeu_cau_muon`
  ADD PRIMARY KEY (`ma_yc_muon`),
  ADD KEY `ma_doc_gia` (`ma_doc_gia`),
  ADD KEY `ma_sach` (`ma_sach`);

--
-- Chỉ mục cho bảng `yeu_cau_tra`
--
ALTER TABLE `yeu_cau_tra`
  ADD PRIMARY KEY (`ma_yc_tra`),
  ADD KEY `ma_doc_gia` (`ma_doc_gia`),
  ADD KEY `ma_phieu_muon` (`ma_phieu_muon`),
  ADD KEY `ma_sach` (`ma_sach`);

--
-- AUTO_INCREMENT cho các bảng đã đổ
--

--
-- AUTO_INCREMENT cho bảng `doc_gia`
--
ALTER TABLE `doc_gia`
  MODIFY `ma_doc_gia` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=50;

--
-- AUTO_INCREMENT cho bảng `nguoi_dung`
--
ALTER TABLE `nguoi_dung`
  MODIFY `ma_nguoi_dung` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT cho bảng `phieu_muon`
--
ALTER TABLE `phieu_muon`
  MODIFY `ma_phieu_muon` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=58;

--
-- AUTO_INCREMENT cho bảng `sach`
--
ALTER TABLE `sach`
  MODIFY `ma_sach` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT cho bảng `the_loai`
--
ALTER TABLE `the_loai`
  MODIFY `ma_the_loai` smallint(5) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT cho bảng `yeu_cau_muon`
--
ALTER TABLE `yeu_cau_muon`
  MODIFY `ma_yc_muon` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT cho bảng `yeu_cau_tra`
--
ALTER TABLE `yeu_cau_tra`
  MODIFY `ma_yc_tra` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Ràng buộc đối với các bảng kết xuất
--

--
-- Ràng buộc cho bảng `chi_tiet_muon`
--
ALTER TABLE `chi_tiet_muon`
  ADD CONSTRAINT `fk_ctm_phieu_muon` FOREIGN KEY (`ma_phieu_muon`) REFERENCES `phieu_muon` (`ma_phieu_muon`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
