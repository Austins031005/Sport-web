-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
<<<<<<< HEAD
-- Generation Time: May 16, 2025 at 08:03 AM
=======
-- Generation Time: May 14, 2025 at 01:17 PM
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `sport`
--

-- --------------------------------------------------------

--
-- Table structure for table `chinhsach`
--

CREATE TABLE `chinhsach` (
  `maChinhSach` int(11) NOT NULL,
  `ten` varchar(100) NOT NULL,
  `noiDung` varchar(10000) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chinhsach`
--

INSERT INTO `chinhsach` (`maChinhSach`, `ten`, `noiDung`) VALUES
(1, 'Chính sách bảo vệ thông tin cá nhân ', 'Chính sách bảo vệ thông tin cá nhân <br /><br />\n1. Mục đích thu thập thông tin cá nhân:<br />\nThông tin cá nhân thu thập được sẽ chỉ được sử dụng trong nội bộ công ty. “Thông tin cá nhân” có nghĩa là thông tin về khách hàng mà dựa vào đó có thể xác định danh tính của khách hàng, bao gồm, nhưng không giới hạn, tên, địa chỉ, số điện thoại, địa chỉ thư điện tử, bất kỳ thông tin gì về khách hàng mà khách hàng đã cung cấp cho trong các mẫu đơn đăng ký, đơn xin hoặc bất kỳ mẫu đơn tương tự nào và/hoặc bất kỳ thông tin gì về khách hàng mà đã được hoặc có thể thu thập, lưu trữ, sử dụng và xử lý.<br />\nKhi đăng ký tài khoản trên nền tảng đặt sân trực tuyến AcePlus, có thể sử dụng và xử lý Thông tin Cá nhân của khách hàng cho việc kinh doanh và các hoạt động, bao gồm, nhưng không giới hạn, các mục đích sau đây:<br />\n–      Chuyển tiếp đơn hàng từ Thành viên đến các cơ sở thể thao đối tác nơi mà Thành viên đặt lịch chơi thể thao;<br />\n–      Thông báo về việc đặt lịch và hỗ trợ khách hàng;<br />\n–      Xác minh sự tin cậy của Thành viên;<br />\n–      Cung cấp cổng thanh toán với các thông tin cần thiết để thực hiện các giao dịch nếu khách hàng lựa chọn hình thức thanh toán trực tuyến;<br />\n–      Để xác nhận và/hoặc xử lý các khoản thanh toán theo Thỏa thuận;<br />\n–      Để thực hiện các nghĩa vụ của Công ty đối với bất kỳ hợp đồng nào đã ký kết với khách hàng;<br />\n–      Để cung cấp cho khách hàng các dịch vụ theo Thỏa thuận<br />\n–      Để xử lý việc tham gia của khách hàng trong bất kỳ sự kiện, chương trình khuyến mãi, hoạt động, các nghiên cứu, cuộc thi, chương trình khuyến mãi, các cuộc điều tra thăm dò, khảo sát hoặc các hoạt động khác và để liên lạc với khách hàng về sự tham gia của khách hàng tại đây;<br />\n–      Để xử lý, quản lý, hoặc kiểm chứng yêu cầu sử dụng Dịch vụ của khách hàng theo Thỏa thuận;<br />\n–      Để phát triển, tăng cường và cung cấp những Dịch vụ được yêu cầu theo Thỏa thuận nhằm đáp ứng nhu cầu của khách hàng;<br />\n–      Để Công ty thực hiện các nghĩa vụ theo pháp luật;<br />\nChi tiết đơn hàng của Thành viên sẽ được chúng tôi lưu trữ nhưng vì lý do bảo mật, Thành viên không thể yêu cầu thông tin đó trực tiếp từ nền tảng đặt sân trực tuyến. Tuy nhiên, Thành viên có thể kiểm tra thông tin bằng cách đăng nhập vào tài khoản riêng của mình trên website AcePlus Tại đó, Thành viên có thể theo dõi đầy đủ chi tiết nhật ký của mình.<br />\nKhách hàng cần bảo đảm là thông tin được đăng nhập được giữ bí mật và không tiết lộ cho bên thứ ba.<br />\nNếu khách hàng không đồng ý cho Công ty sử dụng Thông tin cá nhân của khách hàng cho bất kỳ Mục đích nào nói trên, xin vui lòng thông báo trước cho Công ty qua các thông tin liên hệ hỗ trợ.<br />\nTrong trường hợp có bất kỳ thay đổi nào về Thông tin cá nhân mà khách hàng đã cung cấp cho công ty, ví dụ, nếu khách hàng thay đổi địa chỉ thư điện tử, số điện thoại, chi tiết thanh toán hoặc nếu khách hàng muốn hủy bỏ tài khoản của khách hàng, xin vui lòng cập nhật thông tin của khách hàng bằng cách gửi yêu cầu tới thông tin liên hệ hỗ trợ được cung cấp trong Website.<br />\nBằng việc gửi thông tin, khách hàng cho phép việc sử dụng các thông tin đó như quy định trong đơn điền thông tin và trong Điều khoản sử dụng.<br /><br />\n2. Phạm vi sử dụng thông tin<br />\nAcePlus không mua bán, chia sẻ hay trao đổi thông tin cá nhân của Thành viên thu thập trên trang web cho một bên thứ ba nào khác.<br />\n–      Sau khi đơn hàng được đặt thành công, chỉ nhân viên của Công Ty Cổ và chính thành viên mới có thể đăng nhập vào phần thông tin cá nhân.<br />\n–      Thông tin sẽ được lưu trữ trên hệ thống của nền tảng đặt sân trực tuyến AcePlus và đươc điều hành ngay tại văn phòng Công Ty.<br />\n–      Thành viên có thể thay đổi, xem hoặc xoá thông tin của họ bằng cách đăng nhập vào phần “Trang cá nhân” .<br /><br />\n3. Thời gian lưu trữ thông tin<br />\n–      Nền tảng đặt sân trực tuyến AcePlus sẽ lưu trữ các Thông tin cá nhân do Thành viên cung cấp trên các hệ thống nội bộ của chúng tôi trong quá trình cung cấp dịch vụ cho Thành viên hoặc cho đến khi hoàn thành mục đích thu thập hoặc khi Khách hàng có yêu cầu hủy các thông tin đã cung cấp<br /><br />\n4. Phương tiện và công cụ để người dùng tiếp cận và chỉnh sửa dữ liệu cá nhân của mình<br />\n–      Thành viên có thể thay đổi, xem hoặc xoá thông tin bằng cách đăng nhập vào phần “Trang cá nhân” trên nền tảng đặt sân trực tuyến AcePlus.<br />\n<br />\n'),
(2, 'Chính sách thanh toán', '1. Phương thức thanh toán:<br />\nChúng tôi chấp nhận các phương thức thanh toán sau:<br />\n- Ví điện tử (ZaloPay, MoMo)<br />\n- Chuyển khoản ngân hàng<br />\n<br />\n2. Bảo mật giao dịch:\nTất cả giao dịch được mã hóa và bảo vệ bằng công nghệ SSL để đảm bảo an toàn cho thông tin thanh toán của khách hàng.<br />\nKhông lưu trữ thông tin thẻ tín dụng trên hệ thống của chúng tôi.<br />\n<br />\n3. Xác nhận giao dịch:\nSau khi thực hiện thanh toán, khách hàng sẽ nhận được email xác nhận đơn hàng và thông tin thanh toán.<br />\n');

-- --------------------------------------------------------

--
-- Table structure for table `chitiethoadon`
--

CREATE TABLE `chitiethoadon` (
  `maSan` int(11) NOT NULL,
  `maDon` int(11) NOT NULL,
  `gioChoi` varchar(50) NOT NULL,
  `giaSan` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `chitiethoadon`
--

INSERT INTO `chitiethoadon` (`maSan`, `maDon`, `gioChoi`, `giaSan`) VALUES
(1, 1, '16:00 - 16:30', 0),
(2, 1, '7:30 - 8:00, 8:00 - 8:30', 0),
(2, 3, '16:00 - 16:30', 0),
(1, 7, '12:00 - 12:30', 60000),
(1, 8, '09:00 - 09:30', 60000),
(1, 14, '09:00 - 09:30', 60000),
(1, 14, '09:30 - 10:00', 60000),
(1, 15, '10:00 - 10:30', 60000),
(1, 15, '10:30 - 11:00', 60000),
(2, 15, '09:00 - 09:30', 60000),
(2, 15, '09:30 - 10:00', 60000),
(1, 16, '10:00 - 10:30', 60000),
(1, 17, '10:30 - 11:00', 60000),
(1, 18, '11:00 - 11:30', 60000),
(2, 18, '10:00 - 10:30', 60000),
(1, 19, '11:30 - 12:00', 60000),
(2, 20, '14:30 - 15:00', 60000),
(2, 20, '15:00 - 15:30', 60000),
(2, 20, '15:30 - 16:00', 60000),
(2, 21, '14:30 - 15:00', 60000),
(2, 21, '15:00 - 15:30', 60000),
(2, 21, '15:30 - 16:00', 60000),
(2, 22, '14:30 - 15:00', 60000),
(2, 22, '15:00 - 15:30', 60000),
(2, 22, '15:30 - 16:00', 60000),
(5, 24, '15:00 - 15:30', 70000),
(5, 24, '15:30 - 16:00', 70000),
(5, 24, '16:00 - 16:30', 70000),
(5, 25, '15:00 - 15:30', 70000),
(5, 25, '15:30 - 16:00', 70000),
(5, 25, '16:00 - 16:30', 70000),
(2, 26, '16:30 - 17:00', 90000),
(2, 27, '17:30 - 18:00', 90000),
(2, 28, '18:30 - 19:00', 90000),
(2, 29, '19:30 - 20:00', 90000),
(5, 30, '16:30 - 17:00', 70000),
(5, 31, '17:00 - 17:30', 70000),
(1, 32, '18:30 - 19:00', 90000),
(2, 33, '18:00 - 18:30', 90000),
(5, 34, '17:30 - 18:00', 70000),
(2, 35, '19:00 - 19:30', 90000),
(5, 36, '18:00 - 18:30', 70000),
(2, 37, '17:00 - 17:30', 90000),
(2, 38, '16:00 - 16:30', 90000),
(2, 39, '16:00 - 16:30', 90000),
(2, 40, '16:00 - 16:30', 90000),
(1, 41, '17:30 - 18:00', 90000),
(1, 42, '15:30 - 16:00', 60000),
(1, 43, '15:30 - 16:00', 60000),
(1, 44, '15:30 - 16:00', 60000),
(1, 45, '15:30 - 16:00', 60000),
(1, 47, '19:00 - 19:30', 90000),
<<<<<<< HEAD
(1, 48, '19:00 - 19:30', 90000),
(1, 49, '19:30 - 20:00', 90000),
(2, 50, '19:30 - 20:00', 90000),
(2, 51, '12:30 - 13:00', 60000),
(1, 52, '18:30 - 19:00', 90000),
(5, 53, '20:00 - 20:30', 70000);
=======
(1, 48, '19:00 - 19:30', 90000);
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

-- --------------------------------------------------------

--
-- Table structure for table `dondatsan`
--

CREATE TABLE `dondatsan` (
  `maDon` int(11) NOT NULL,
  `ngayDat` date NOT NULL,
  `ngayChoi` date NOT NULL,
  `tongTien` double NOT NULL,
  `tinhTrang` varchar(100) NOT NULL,
  `phuongThucThanhToan` varchar(20) NOT NULL,
  `tongThanhToan` double NOT NULL,
  `hinhAnh` varchar(100) NOT NULL,
  `maKM` int(11) DEFAULT NULL,
  `maKH` int(11) NOT NULL,
  `maNV` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dondatsan`
--

INSERT INTO `dondatsan` (`maDon`, `ngayDat`, `ngayChoi`, `tongTien`, `tinhTrang`, `phuongThucThanhToan`, `tongThanhToan`, `hinhAnh`, `maKM`, `maKH`, `maNV`) VALUES
(1, '2025-02-08', '2025-02-12', 120000, 'Hoàn thành', 'Ví Momo', 90000, 'QR-momo.png', 2, 1, 2),
(3, '2025-02-09', '2025-02-09', 180000, 'Chờ xác nhận', 'Momo', 180000, '', NULL, 1, NULL),
(7, '2025-04-23', '2025-04-24', 60000, 'Hoàn thành', 'momo', 60000, 'trung lê.jpg', NULL, 1, NULL),
(8, '2025-04-23', '2025-04-24', 120000, 'Hoàn thành', 'Momo', 90000, 'trung lê.jpg', 2, 1, NULL),
(14, '2025-04-19', '2025-04-23', 120000, 'Đã thanh toán', 'Banking', 120000, '12.png', NULL, 1, NULL),
(15, '2025-04-23', '2025-04-25', 240000, 'Hoàn thành', 'Momo', 210000, 'banner op2.png', 2, 1, NULL),
(16, '2025-04-24', '2025-04-24', 60000, 'Hoàn thành', 'Momo', 30000, 'background.jpg', 2, 1, NULL),
(17, '2025-04-24', '2025-04-24', 60000, 'Hoàn thành', 'Banking', 60000, 'loi-bi-che-chu.png', NULL, 1, NULL),
(18, '2025-04-24', '2025-04-24', 120000, 'Chờ xác nhận', 'Banking', 120000, 'background.jpg', NULL, 1, NULL),
(19, '2025-04-24', '2025-05-12', 60000, 'Chờ xác nhận', 'Zalopay', 60000, 'background.jpg', NULL, 1, NULL),
(20, '2025-05-12', '2025-05-12', 180000, 'Chờ xác nhận', 'Banking', 180000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(21, '2025-05-12', '2025-05-12', 180000, 'Chờ xác nhận', 'Banking', 180000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(22, '2025-05-12', '2025-05-12', 180000, 'Chờ xác nhận', 'Banking', 180000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(24, '2025-05-12', '2025-05-12', 210000, 'Chờ xác nhận', 'Banking', 210000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(25, '2025-05-12', '2025-05-12', 210000, 'Chờ xác nhận', 'Banking', 210000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(26, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(27, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 132533.png', 2, 3, NULL),
(28, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(29, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(30, '2025-05-12', '2025-05-12', 70000, 'Chờ xác nhận', 'Banking', 70000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(31, '2025-05-12', '2025-05-12', 70000, 'Chờ xác nhận', 'Banking', 70000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(32, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(33, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 132533.png', 2, 4, NULL),
(34, '2025-05-12', '2025-05-12', 70000, 'Chờ xác nhận', 'Banking', 70000, 'Screenshot 2025-05-12 132533.png', NULL, 4, NULL),
(35, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 4, NULL),
(36, '2025-05-12', '2025-05-12', 70000, 'Chờ xác nhận', 'Banking', 70000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(37, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(38, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(39, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(40, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(41, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(42, '2025-05-12', '2025-05-12', 60000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(43, '2025-05-12', '2025-05-12', 60000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(44, '2025-05-12', '2025-05-12', 60000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(45, '2025-05-12', '2025-05-12', 60000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(46, '2025-05-12', '2025-05-12', 60000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(47, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
<<<<<<< HEAD
(48, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL),
(49, '2025-05-14', '2025-05-14', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(50, '2025-05-14', '2025-05-14', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(51, '2025-05-15', '2025-05-15', 60000, 'Chờ xác nhận', 'Banking', 60000, 'Screenshot 2025-05-12 152052.png', NULL, 1, NULL),
(52, '2025-05-15', '2025-05-15', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL),
(53, '2025-05-15', '2025-05-15', 70000, 'Chờ xác nhận', 'Banking', 70000, 'Screenshot 2025-05-12 152052.png', NULL, 3, NULL);
=======
(48, '2025-05-12', '2025-05-12', 90000, 'Chờ xác nhận', 'Banking', 90000, 'Screenshot 2025-05-12 132533.png', NULL, 3, NULL);
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

-- --------------------------------------------------------

--
-- Table structure for table `giasan`
--

CREATE TABLE `giasan` (
  `id` int(11) NOT NULL,
  `maSan` int(11) DEFAULT NULL,
  `khoangCachGio` int(11) DEFAULT NULL,
  `giaKhoangCach` int(11) DEFAULT NULL,
  `khungGioStart` time DEFAULT NULL,
  `khungGioEnd` time DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `giasan`
--

INSERT INTO `giasan` (`id`, `maSan`, `khoangCachGio`, `giaKhoangCach`, `khungGioStart`, `khungGioEnd`) VALUES
(3, 2, 30, 60000, '09:00:00', '16:00:00'),
(4, 2, 30, 90000, '16:00:00', '20:00:00'),
(7, 5, 30, 50000, '06:00:00', '12:00:00'),
(8, 5, 30, 70000, '12:00:00', '22:00:00'),
(9, 1, 30, 60000, '09:00:00', '16:00:00'),
(10, 1, 30, 90000, '16:00:00', '20:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `khachhang`
--

CREATE TABLE `khachhang` (
  `maKH` int(11) NOT NULL,
  `maNguoiDung` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `khachhang`
--

INSERT INTO `khachhang` (`maKH`, `maNguoiDung`) VALUES
(1, 3),
<<<<<<< HEAD
=======
(2, 4),
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7
(3, 9),
(4, 11);

-- --------------------------------------------------------

--
-- Table structure for table `khuyenmai`
--

CREATE TABLE `khuyenmai` (
  `maKM` int(11) NOT NULL,
  `tenKM` varchar(100) NOT NULL,
  `noiDungChuongTrinh` varchar(500) NOT NULL,
  `loaiGiamGia` varchar(10) NOT NULL,
  `giaGiam` double NOT NULL,
  `trangThai` tinyint(1) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `khuyenmai`
--

INSERT INTO `khuyenmai` (`maKM`, `tenKM`, `noiDungChuongTrinh`, `loaiGiamGia`, `giaGiam`, `trangThai`) VALUES
(1, 'Ưu đãi Khai Trương - 20K', 'Giảm 20.000đ cho mọi đặt sân trong tháng đầu tiên khai trương.', 'Tiền', 20000, 1),
(2, 'Khuyến Mãi Khách Hàng Mới - 30K', 'Giảm 30.000đ cho khách hàng lần đầu đặt sân', 'Tiền', 30000, 1),
(3, 'Ưu đãi Khai Trương - 20K', 'hgjghjghjghj', 'Tiền', 20000, 1),
(5, 'Ưu đãi Khai Trương - 20K', '12', 'Tiền', 121212, 1);

-- --------------------------------------------------------

--
-- Table structure for table `messages`
--

CREATE TABLE `messages` (
  `msg_id` int(11) NOT NULL,
<<<<<<< HEAD
  `incoming_msg_id` varchar(255) NOT NULL COMMENT 'ID người nhận tin nhắn',
  `outgoing_msg_id` varchar(255) NOT NULL COMMENT 'ID người gửi tin nhắn',
  `msg` text NOT NULL COMMENT 'Nội dung tin nhắn',
  `status` enum('read','unread') DEFAULT 'read' COMMENT 'Trạng thái đọc tin nhắn',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp() COMMENT 'Thời gian tạo tin nhắn',
  `is_private` tinyint(1) DEFAULT 0 COMMENT 'Là tin nhắn riêng tư hay không',
  `attachment` varchar(255) DEFAULT NULL COMMENT 'Đường dẫn tệp đính kèm (nếu có)'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;


ALTER TABLE messages ADD COLUMN admin_message TINYINT(1) DEFAULT 0 COMMENT 'Đánh dấu tin nhắn từ nhân viên hỗ trợ';
=======
  `incoming_msg_id` int(11) NOT NULL,
  `outgoing_msg_id` int(11) NOT NULL,
  `msg` text NOT NULL,
  `admin_message` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7
--
-- Dumping data for table `messages`
--

<<<<<<< HEAD
INSERT INTO `messages` (`msg_id`, `incoming_msg_id`, `outgoing_msg_id`, `msg`, `status`, `created_at`, `is_private`, `attachment`) VALUES
(1, '2', '9', 'asas', 'read', '2025-05-16 05:58:55', 0, NULL),
(2, '1', '9', 'asas', 'read', '2025-05-16 05:58:55', 0, NULL),
(3, '5', '9', 'asas', 'read', '2025-05-16 05:58:55', 0, NULL),
(4, '-1', '9', 'asas', 'read', '2025-05-16 05:58:55', 0, NULL),
(5, '9', '2', 'aâsas', 'read', '2025-05-16 06:00:27', 1, NULL);
=======
INSERT INTO `messages` (`msg_id`, `incoming_msg_id`, `outgoing_msg_id`, `msg`, `admin_message`, `created_at`) VALUES
(1, -1, 9, 'tôi nghe ', 1, '2025-05-08 14:20:26'),
(2, 9, 1, 'Tôi muốn hỏi cậu vài câu hỏi ', 0, '2025-05-08 14:20:37'),
(3, 9, 2, 'alo', 0, '2025-05-08 14:22:04'),
(4, 9, 2, 'Đơn hàng của Bạn đã được cập nhật ', 0, '2025-05-08 14:26:10'),
(5, -1, 9, 'tôi nghe ', 1, '2025-05-08 14:26:57'),
(6, -1, 9, 'rồi ạ', 1, '2025-05-08 14:26:59'),
(7, -1, 9, 'cảm ơn shop', 1, '2025-05-08 14:27:06'),
(8, 9, 1, 'Đơn hàng của tôi đã được cập nhật chưa', 0, '2025-05-08 14:32:22'),
(9, 9, 10, 'Đơn hàng của tôi đã được cập nhật chưa', 0, '2025-05-08 14:34:49'),
(10, -1, 9, 'rồi nha ', 1, '2025-05-08 14:35:04'),
(11, -1, 3, 'alo', 1, '2025-05-08 14:36:20'),
(12, 3, 10, 'tôi nghe ', 0, '2025-05-08 14:36:34'),
(13, -1, 9, 'lll', 1, '2025-05-12 07:15:10'),
(14, -1, 9, 'alo sốp ơi ', 1, '2025-05-12 09:10:30'),
(15, 9, 2, 'Dạ mình nghe ', 0, '2025-05-12 09:11:01'),
(16, -1, 3, 'MÌnh giúp mình xác nhận đơn giúp mình với ạ mã đơn là XX', 1, '2025-05-12 09:12:28'),
(17, 3, 2, 'Oke ', 0, '2025-05-12 09:12:50'),
(18, -1, 3, 'TKS', 1, '2025-05-12 09:13:02');
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

-- --------------------------------------------------------

--
-- Table structure for table `nguoidung`
--

CREATE TABLE `nguoidung` (
  `maNguoiDung` int(11) NOT NULL,
  `ten` varchar(100) NOT NULL,
  `sdt` varchar(11) NOT NULL,
<<<<<<< HEAD
  `maTK` int(11) NOT NULL,
  `trang_thai_online` tinyint(1) DEFAULT 0 COMMENT 'Trạng thái online của người dùng',
  `last_activity` datetime DEFAULT NULL COMMENT 'Thời gian hoạt động cuối cùng'
=======
  `maTK` int(11) NOT NULL
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nguoidung`
--

<<<<<<< HEAD
INSERT INTO `nguoidung` (`maNguoiDung`, `ten`, `sdt`, `maTK`, `trang_thai_online`, `last_activity`) VALUES
(1, 'Phạm Văn Quân', '0987654321', 1, 0, '2025-05-16 12:47:04'),
(2, 'Trần Lê Phương Trân', '0897654321', 2, 1, '2025-05-16 12:48:56'),
(3, 'Huỳnh Hồ Hoài Nam', '0789654321', 3, 0, '2025-05-16 12:11:00'),
(5, 'Phạm Quang Trường', '0909543600', 5, 0, NULL),
(7, 'Đức', '0987654321', 7, 0, NULL),
(9, 'Aus', '0898541234', 9, 1, '2025-05-16 13:00:31'),
(11, 'Quân Phạm', '0898543099', 11, 0, NULL);
=======
INSERT INTO `nguoidung` (`maNguoiDung`, `ten`, `sdt`, `maTK`) VALUES
(1, 'Phạm Văn Quân', '0987654321', 1),
(2, 'Trần Lê Phương Trân', '0897654321', 2),
(3, 'Huỳnh Hồ Hoài Nam', '0789654321', 3),
(4, 'Gia Hi', '0768954321', 4),
(5, 'Phạm Quang Trường', '0909543600', 5),
(6, 'Hi lê', '0909543641', 6),
(7, 'Đức', '0987654321', 7),
(8, 'Hi Lê', '0987654321', 8),
(9, 'Quân Phạm', '0898541234', 9),
(10, 'Nhân viên hỗ trợ Khách hàng', '0897654321', 10),
(11, 'Quân Phạm', '0898543099', 11);
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

-- --------------------------------------------------------

--
-- Table structure for table `nhanvien`
--

CREATE TABLE `nhanvien` (
  `maNV` int(11) NOT NULL,
  `chucVu` varchar(100) NOT NULL,
  `ngayVaoLam` date NOT NULL,
  `maNguoiDung` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `nhanvien`
--

INSERT INTO `nhanvien` (`maNV`, `chucVu`, `ngayVaoLam`, `maNguoiDung`) VALUES
(1, 'Nhân Viên', '2025-02-08', 1),
(2, 'Admin', '2025-02-01', 2),
<<<<<<< HEAD
(3, '', '2025-02-22', 5);
=======
(3, '', '2025-02-22', 5),
(4, '', '2025-04-12', 6),
(5, '', '2025-03-12', 7),
(6, '', '2025-04-12', 8),
(7, '', '2024-12-12', 10);
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

-- --------------------------------------------------------

--
-- Table structure for table `role`
--

CREATE TABLE `role` (
  `maRole` int(11) NOT NULL,
  `roleName` varchar(100) NOT NULL,
  `quyen` varchar(500) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `role`
--

INSERT INTO `role` (`maRole`, `roleName`, `quyen`) VALUES
(1, 'Admin', 'Xem vai trò,Thêm vai trò,Chỉnh sửa vai trò,Xóa vai trò,Gán vai trò,Thu hồi vai trò,Xem hóa đơn,Xem chính sách,Thêm chính sách,Chỉnh sửa chính sách,Xem khuyến mãi,Thêm khuyến mãi,Chỉnh sửa khuyến mãi,Xem báo cáo đơn đặt,Xem báo cáo doanh thu,Xem báo cáo cuối ngày,Xem nhân viên,Thêm nhân viên,Chỉnh sửa nhân viên,Xóa nhân viên'),
<<<<<<< HEAD
(2, 'Nhân Viên', 'Xem vai trò,Xem hóa đơn,Xem chính sách,Thêm chính sách,Chỉnh sửa chính sách,Xem khuyến mãi,Thêm khuyến mãi,Xem báo cáo đơn đặt,Xem báo cáo doanh thu,Xem báo cáo cuối ngày,Xem nhân viên,Thêm nhân viên,Chỉnh sửa nhân viên,Xóa nhân viên,Xem chat,Quản lý chat'),
=======
(2, 'Nhân Viên', 'Xem vai trò,Xem hóa đơn,Xem chính sách,Thêm chính sách,Chỉnh sửa chính sách,Xem khuyến mãi,Thêm khuyến mãi,Xem báo cáo đơn đặt,Xem báo cáo doanh thu,Xem báo cáo cuối ngày,Xem nhân viên,Thêm nhân viên,Chỉnh sửa nhân viên,Xóa nhân viên'),
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7
(3, 'Khách Hàng', ''),
(8, 'Nhân viên ca 3', 'Xem chính sách');

-- --------------------------------------------------------

--
-- Table structure for table `san`
--

CREATE TABLE `san` (
  `maSan` int(11) NOT NULL,
  `tenSan` varchar(100) NOT NULL,
  `gioMoCua` time NOT NULL,
  `gioDongCua` time NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `san`
--

INSERT INTO `san` (`maSan`, `tenSan`, `gioMoCua`, `gioDongCua`) VALUES
(1, 'Sân 01', '09:00:00', '22:00:00'),
(2, 'Sân 02', '00:00:00', '00:00:00'),
(5, 'Sân 03', '06:00:00', '22:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `taikhoan`
--

CREATE TABLE `taikhoan` (
  `maTK` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(50) NOT NULL,
  `maRole` int(11) DEFAULT NULL,
  `verification_code` varchar(6) NOT NULL,
  `status` tinyint(4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `taikhoan`
--

INSERT INTO `taikhoan` (`maTK`, `email`, `password`, `maRole`, `verification_code`, `status`) VALUES
(1, 'phamquan@gmail.com', '123', 2, '', 0),
(2, 'phuongtran@gmail.com', '123', 1, '', 0),
(3, 'namhuynh@gmail.com', 'Admin@123654#', 3, '', 1),
<<<<<<< HEAD
(5, 'truongpham@gmail.com', '123', 8, '', 0),
(6, 'abc@gmail.com', '123', 3, '', 0),
(7, 'quanly@gmail.com', '123', NULL, '', 0),
(9, 'austins1523@gmail.com', '@Phamquan1005', 3, '547554', 1),
(10, 'nvsupport@gmail.com', '123', NULL, '', 0),
=======
(4, 'hile@gmail.com', '123', 3, '', 0),
(5, 'truongpham@gmail.com', '123', 8, '', 0),
(6, 'abc@gmail.com', '123', 3, '', 0),
(7, 'quanly@gmail.com', '123', 8, '', 0),
(8, 'abc@gmail.com', '123', NULL, '', 0),
(9, 'austins1523@gmail.com', '@Phamquan1005', 3, '547554', 1),
(10, 'nvsupport@gmail.com', '123', 8, '', 0),
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7
(11, 'phamquan100503@gmail.com', '@Phamquan1005', 3, '685858', 1);

-- --------------------------------------------------------

--
-- Table structure for table `tinhtrangsan`
--

CREATE TABLE `tinhtrangsan` (
  `maSan` int(11) NOT NULL,
  `khungGio` varchar(1000) NOT NULL,
  `tinhTrang` tinyint(1) NOT NULL,
  `ngayDat` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `tinhtrangsan`
--

INSERT INTO `tinhtrangsan` (`maSan`, `khungGio`, `tinhTrang`, `ngayDat`) VALUES
(1, '16:00 - 16:30, 16:30 - 17:00', 1, '2025-02-13'),
(2, '16:00 - 16:30', 1, '2025-02-13'),
(1, '09:00 - 09:30', 1, '2025-02-25'),
(1, '09:30 - 10:00', 1, '2025-02-25'),
(1, '10:00 - 10:30', 1, '2025-02-25'),
(1, '10:30 - 11:00', 1, '2025-02-25'),
(2, '09:00 - 09:30', 1, '2025-02-25'),
(2, '09:30 - 10:00', 1, '2025-02-25'),
(1, '13:30 - 14:00', 1, '2025-02-25'),
(1, '14:00 - 14:30', 1, '2025-02-25'),
(1, '14:30 - 15:00', 1, '2025-02-25'),
(1, '10:00 - 10:30', 1, '2025-04-24'),
(1, '10:30 - 11:00', 1, '2025-04-24'),
(1, '11:00 - 11:30', 1, '2025-04-24'),
(2, '10:00 - 10:30', 1, '2025-04-24'),
(1, '11:30 - 12:00', 1, '2025-04-24'),
(2, '15:30 - 16:00', 1, '2025-05-12'),
(2, '14:30 - 15:00', 1, '2025-05-12'),
(2, '15:00 - 15:30', 1, '2025-05-12'),
(2, '15:30 - 16:00', 1, '2025-05-12'),
(2, '14:30 - 15:00', 1, '2025-05-12'),
(2, '15:00 - 15:30', 1, '2025-05-12'),
(2, '15:30 - 16:00', 1, '2025-05-12'),
(2, '14:30 - 15:00', 1, '2025-05-12'),
(2, '15:00 - 15:30', 1, '2025-05-12'),
(5, '15:00 - 15:30', 1, '2025-05-12'),
(5, '16:00 - 16:30', 1, '2025-05-12'),
(5, '15:30 - 16:00', 1, '2025-05-12'),
(5, '15:00 - 15:30', 1, '2025-05-12'),
(5, '16:00 - 16:30', 1, '2025-05-12'),
(5, '15:30 - 16:00', 1, '2025-05-12'),
(5, '15:00 - 15:30', 1, '2025-05-12'),
(5, '16:00 - 16:30', 1, '2025-05-12'),
(5, '15:30 - 16:00', 1, '2025-05-12'),
(2, '16:30 - 17:00', 1, '2025-05-12'),
(2, '17:30 - 18:00', 1, '2025-05-12'),
(2, '18:30 - 19:00', 1, '2025-05-12'),
(2, '19:30 - 20:00', 1, '2025-05-12'),
(5, '16:30 - 17:00', 1, '2025-05-12'),
(5, '17:00 - 17:30', 1, '2025-05-12'),
(1, '18:30 - 19:00', 1, '2025-05-12'),
(2, '18:00 - 18:30', 1, '2025-05-12'),
(5, '17:30 - 18:00', 1, '2025-05-12'),
(2, '19:00 - 19:30', 1, '2025-05-12'),
(5, '18:00 - 18:30', 1, '2025-05-12'),
(2, '17:00 - 17:30', 1, '2025-05-12'),
(2, '16:00 - 16:30', 1, '2025-05-12'),
(2, '16:00 - 16:30', 1, '2025-05-12'),
(2, '16:00 - 16:30', 1, '2025-05-12'),
(1, '17:30 - 18:00', 1, '2025-05-12'),
(1, '15:30 - 16:00', 1, '2025-05-12'),
(1, '15:30 - 16:00', 1, '2025-05-12'),
(1, '15:30 - 16:00', 1, '2025-05-12'),
(1, '15:30 - 16:00', 1, '2025-05-12'),
(1, '19:00 - 19:30', 1, '2025-05-12'),
<<<<<<< HEAD
(1, '19:00 - 19:30', 1, '2025-05-12'),
(1, '19:30 - 20:00', 1, '2025-05-14'),
(2, '19:30 - 20:00', 1, '2025-05-14'),
(2, '12:30 - 13:00', 1, '2025-05-15'),
(1, '18:30 - 19:00', 1, '2025-05-15'),
(5, '20:00 - 20:30', 1, '2025-05-15');
=======
(1, '19:00 - 19:30', 1, '2025-05-12');
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

--
-- Indexes for dumped tables
--

--
-- Indexes for table `chinhsach`
--
ALTER TABLE `chinhsach`
  ADD PRIMARY KEY (`maChinhSach`);

--
-- Indexes for table `chitiethoadon`
--
ALTER TABLE `chitiethoadon`
  ADD PRIMARY KEY (`maDon`,`maSan`,`gioChoi`),
  ADD KEY `fk_cthd1` (`maDon`),
  ADD KEY `maSan` (`maSan`);

--
-- Indexes for table `dondatsan`
--
ALTER TABLE `dondatsan`
  ADD PRIMARY KEY (`maDon`),
  ADD KEY `maKH` (`maKH`),
  ADD KEY `fk_dondat_makm` (`maKM`),
  ADD KEY `fk_dondat_manv` (`maNV`);

--
-- Indexes for table `giasan`
--
ALTER TABLE `giasan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `maSan` (`maSan`);

--
-- Indexes for table `khachhang`
--
ALTER TABLE `khachhang`
  ADD PRIMARY KEY (`maKH`),
  ADD KEY `maNguoiDung` (`maNguoiDung`);

--
-- Indexes for table `khuyenmai`
--
ALTER TABLE `khuyenmai`
  ADD PRIMARY KEY (`maKM`);

--
-- Indexes for table `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`msg_id`);

--
-- Indexes for table `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD PRIMARY KEY (`maNguoiDung`),
  ADD KEY `maTK` (`maTK`);

--
-- Indexes for table `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD PRIMARY KEY (`maNV`),
  ADD KEY `maNguoiDung` (`maNguoiDung`);

--
-- Indexes for table `role`
--
ALTER TABLE `role`
  ADD PRIMARY KEY (`maRole`);

--
-- Indexes for table `san`
--
ALTER TABLE `san`
  ADD PRIMARY KEY (`maSan`);

--
-- Indexes for table `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD PRIMARY KEY (`maTK`),
  ADD KEY `maRole` (`maRole`);

--
-- Indexes for table `tinhtrangsan`
--
ALTER TABLE `tinhtrangsan`
  ADD KEY `maSan` (`maSan`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `chinhsach`
--
ALTER TABLE `chinhsach`
  MODIFY `maChinhSach` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `dondatsan`
--
ALTER TABLE `dondatsan`
<<<<<<< HEAD
  MODIFY `maDon` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=54;
=======
  MODIFY `maDon` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=49;
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

--
-- AUTO_INCREMENT for table `giasan`
--
ALTER TABLE `giasan`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `khachhang`
--
ALTER TABLE `khachhang`
  MODIFY `maKH` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `khuyenmai`
--
ALTER TABLE `khuyenmai`
  MODIFY `maKM` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `messages`
--
ALTER TABLE `messages`
<<<<<<< HEAD
  MODIFY `msg_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;
=======
  MODIFY `msg_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;
>>>>>>> 271206aedbf2d4c9c4f1117f1cfc8697989d2ff7

--
-- AUTO_INCREMENT for table `nguoidung`
--
ALTER TABLE `nguoidung`
  MODIFY `maNguoiDung` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `nhanvien`
--
ALTER TABLE `nhanvien`
  MODIFY `maNV` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `role`
--
ALTER TABLE `role`
  MODIFY `maRole` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `san`
--
ALTER TABLE `san`
  MODIFY `maSan` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `taikhoan`
--
ALTER TABLE `taikhoan`
  MODIFY `maTK` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `chitiethoadon`
--
ALTER TABLE `chitiethoadon`
  ADD CONSTRAINT `fk_cthd1` FOREIGN KEY (`maDon`) REFERENCES `dondatsan` (`maDon`),
  ADD CONSTRAINT `fk_cthd2` FOREIGN KEY (`maSan`) REFERENCES `san` (`maSan`);

--
-- Constraints for table `dondatsan`
--
ALTER TABLE `dondatsan`
  ADD CONSTRAINT `fk_dondat_makm` FOREIGN KEY (`maKM`) REFERENCES `khuyenmai` (`maKM`),
  ADD CONSTRAINT `fk_dondat_manv` FOREIGN KEY (`maNV`) REFERENCES `nhanvien` (`maNV`);

--
-- Constraints for table `giasan`
--
ALTER TABLE `giasan`
  ADD CONSTRAINT `giasan_ibfk_1` FOREIGN KEY (`maSan`) REFERENCES `san` (`maSan`);

--
-- Constraints for table `khachhang`
--
ALTER TABLE `khachhang`
  ADD CONSTRAINT `fk_khachhang` FOREIGN KEY (`maNguoiDung`) REFERENCES `nguoidung` (`maNguoiDung`);

--
-- Constraints for table `nguoidung`
--
ALTER TABLE `nguoidung`
  ADD CONSTRAINT `fk_nguoidung` FOREIGN KEY (`maTK`) REFERENCES `taikhoan` (`maTK`);

--
-- Constraints for table `nhanvien`
--
ALTER TABLE `nhanvien`
  ADD CONSTRAINT `fk_nhanvien` FOREIGN KEY (`maNguoiDung`) REFERENCES `nguoidung` (`maNguoiDung`);

--
-- Constraints for table `taikhoan`
--
ALTER TABLE `taikhoan`
  ADD CONSTRAINT `fk_tk` FOREIGN KEY (`maRole`) REFERENCES `role` (`maRole`);

--
-- Constraints for table `tinhtrangsan`
--
ALTER TABLE `tinhtrangsan`
  ADD CONSTRAINT `fk_tinhtrangsan` FOREIGN KEY (`maSan`) REFERENCES `san` (`maSan`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
