-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 29, 2026 at 11:31 AM
-- Server version: 10.11.16-MariaDB
-- PHP Version: 8.5.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `shop_vpp`
--

-- --------------------------------------------------------

--
-- Table structure for table `app_meta`
--

CREATE TABLE `app_meta` (
  `meta_key` varchar(60) NOT NULL,
  `meta_value` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `app_meta`
--

INSERT INTO `app_meta` (`meta_key`, `meta_value`) VALUES
('seeded', '1'),
('seeded_v2', '1');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(10, 'Băng dính & Trang trí'),
(1, 'Bút viết'),
(4, 'Dụng cụ văn phòng'),
(3, 'Giấy in'),
(9, 'Giấy note & Sticker'),
(11, 'Phụ kiện học tập'),
(2, 'Sổ tay');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `customer_name` varchar(120) NOT NULL,
  `phone` varchar(30) NOT NULL,
  `address` varchar(255) NOT NULL,
  `note` varchar(255) DEFAULT NULL,
  `total_amount` int(11) NOT NULL DEFAULT 0,
  `status` enum('PENDING','CONFIRMED','SHIPPING','COMPLETED','CANCELLED') NOT NULL DEFAULT 'PENDING',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) DEFAULT NULL,
  `variant` varchar(255) DEFAULT NULL,
  `product_name` varchar(200) NOT NULL,
  `unit_price` int(11) NOT NULL DEFAULT 0,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `line_total` int(11) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(200) NOT NULL,
  `description` text DEFAULT NULL,
  `variants` text DEFAULT NULL,
  `price` int(11) NOT NULL DEFAULT 0,
  `stock` int(11) NOT NULL DEFAULT 0,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT current_timestamp(),
  `image2` varchar(255) DEFAULT NULL,
  `image3` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `description`, `variants`, `price`, `stock`, `image`, `created_at`, `image2`, `image3`) VALUES
(1, 1, 'Bút bi xanh nét mảnh 0.5mm', 'Viết trơn đều mực, không lem, phù hợp học sinh và nhân viên văn phòng.', 'Màu thân bút: Xanh dương, Hồng pastel, Tím pastel, Xanh mint\r\nCỡ ngòi: 0.5mm, 0.7mm', 5000, 120, 'but_bi_xanh_1.webp', '2026-12-24 14:02:44', 'but_bi_xanh_2.webp', 'but_bi_xanh_3.jpg'),
(2, 1, 'Bút gel mực đen nhanh khô', 'Ngòi 0.5mm sắc nét, thân nhựa nhám cầm êm tay khi ghi chép lâu.', 'Màu mực: Đen, Xanh dương, Đỏ\r\nCỡ ngòi: 0.5mm, 0.38mm', 12000, 80, 'but_gel_den_1.jpg', '2026-12-24 14:02:44', 'but_gel_den_2.jpg', 'but_gel_den_3.webp'),
(3, 1, 'Bộ bút dạ quang pastel 6 màu', 'Tông màu dịu mắt, không làm nhòe mực in hay chữ viết tay.', 'Phân loại: Bộ 6 màu Pastel, Bộ 6 màu Vintage', 45000, 40, 'but_da_quang_1.webp', '2026-12-24 14:02:44', 'but_da_quang_2.png', 'but_da_quang_3.webp'),
(4, 2, 'Sổ tay lò xo A5 200 trang', 'Giấy định lượng dày, chống thấm mực, tiện mang theo đi học và họp.', 'Loại giấy: Kẻ ngang, Kẻ caro, Chấm dot, Trơn\r\nMàu bìa: Xanh mint, Hồng pastel, Kem, Xám', 35000, 60, 'so_lo_xo_1.webp', '2026-12-24 14:02:44', 'so_lo_xo_2.jpg', 'so_lo_xo_3.jpg'),
(5, 2, 'Sổ kế hoạch bìa cứng kẻ caro', 'Thiết kế tối giản gọn gàng, hỗ trợ ghi chú lịch làm việc theo tuần.', 'Loại giấy: Kẻ caro, Kẻ ngang\r\nMàu bìa: Kem, Xanh dương nhạt, Nâu kraft', 58000, 35, 'so_ke_hoach_1.jpg', '2026-12-24 14:02:44', 'so_ke_hoach_2.jpg', 'so_ke_hoach_3.jpg'),
(6, 3, 'Giấy in A4 70gsm (tập 500 tờ)', 'Độ trắng tiêu chuẩn, ít bụi giấy, phù hợp máy in laser và in phun.', 'Định lượng giấy: 70gsm, 80gsm\r\nKhổ giấy: A4 (500 tờ), A5 (500 tờ)', 78000, 50, 'giay_a4_1.jpg', '2026-12-24 14:02:44', 'giay_a4_2.jpg', 'giay_a4_3.jpg'),
(7, 4, 'Kẹp bướm pastel hộp 12 cái', 'Kẹp tài liệu chắc chắn, lớp sơn mịn tông xanh bạc hà thanh lịch.', 'Cỡ kẹp: 19mm, 25mm, 32mm\r\nTông màu: Pastel trộn, Xanh bạc hà', 22000, 75, 'kep_buom_1.jpg', '2026-12-24 14:02:44', 'kep_buom_2.jpg', 'kep_buom_3.webp'),
(8, 10, 'Bộ băng dính washi 4 cuộn', 'Dễ xé bằng tay, dùng trang trí sổ tay và đánh dấu hồ sơ tiện lợi.', 'Tông màu: Pastel xanh, Pastel hồng, Caro vintage', 29000, 45, 'washi_tape_1.jpg', '2026-12-24 14:02:44', 'washi_tape_2.jpg', 'washi_tape_3.jpg'),
(9, 1, 'Bút máy luyện chữ ngòi kim tinh', 'Cán ngòi cầm gọn tay, kèm lọ mực xanh đậm bền màu.', 'Màu thân bút: Trắng kem, Xanh mint, Hồng phấn\r\nLoại ngòi: Kim tinh 0.38mm, Nét thanh đậm', 65000, 28, 'but_may_1.webp', '2026-12-24 14:27:24', 'but_may_2.jpg', 'but_may_3.webp'),
(10, 1, 'Bộ bút lông màu 12 cây 2 đầu', 'Một đầu brush mềm tô màu, một đầu mảnh vẽ nét viết tiêu đề đẹp.', 'Phân loại: Bộ 12 màu, Bộ 24 màu', 89000, 42, 'but_long_mau_1.jpg', '2026-12-24 14:27:24', 'but_long_mau_2.jpg', 'but_long_mau_3.jpg'),
(11, 2, 'Sổ còng bìa nhựa trong A5', 'Tháo lắp thêm giấy dễ dàng, kèm 60 tờ ruột kẻ ngang dày dặn.', 'Màu còng: Trắng trong, Xanh khói, Hồng trong\r\nLoại giấy ruột: Kẻ ngang, Kẻ caro, Chấm dot', 55000, 36, 'so_cong_1.jpg', '2026-12-24 14:27:24', 'so_cong_2.jpg', 'so_cong_3.jpg'),
(12, 3, 'Bìa trình ký kẹp hồ sơ A4 pastel', 'Kẹp kim loại chắc tay, bề mặt mịn chống thấm nhẹ.', 'Màu sắc: Xanh mint, Hồng pastel, Tím nhạt, Kem', 32000, 54, 'bia_trinh_ky_1.jpg', '2026-12-24 14:27:24', 'bia_trinh_ky_2.jpg', 'bia_trinh_ky_3.jpg'),
(13, 3, 'Túi đựng tài liệu 12 ngăn kéo gọn', 'Phân loại hóa đơn và bài tập gọn gàng theo từng ngăn có nhãn.', 'Màu sắc: Trắng sữa, Xanh biển nhạt, Hồng phấn', 68000, 30, 'tui_ho_so_1.jpg', '2026-12-24 14:27:24', 'tui_ho_so_2.jpg', 'tui_ho_so_3.jpg'),
(14, 4, 'Dập ghim mini kèm hộp ghim số 10', 'Kích thước bỏ túi, dập nhẹ tay được khoảng 15 tờ giấy A4.', 'Màu sắc: Trắng, Hồng pastel, Xanh mint', 38000, 48, 'dap_ghim_1.jpg', '2026-12-24 14:27:24', 'dap_ghim_2.jpg', 'dap_ghim_3.jpg'),
(15, 4, 'Kéo văn phòng tay cầm êm màu bạc hà', 'Lưỡi thép không gỉ cắt giấy sắc gọn, tay cầm bo tròn thoải mái.', 'Màu tay cầm: Bạc hà, Hồng phấn, Kem', 27000, 62, 'keo_vp_1.jpg', '2026-12-24 14:27:24', 'keo_vp_2.webp', 'keo_vp_3.jpg'),
(16, 9, 'Giấy note dán ghi chú pastel (5 màu)', 'Keo dính tốt không rách giấy, tiện nhắc việc và đánh dấu trang.', 'Loại giấy: Trơn, Kẻ ngang\r\nTông màu: Pastel lạnh, Pastel ấm', 18000, 110, 'giay_note_1.jpg', '2026-12-24 14:27:24', 'giay_note_2.jpg', 'giay_note_3.jpg'),
(17, 9, 'Bộ sticker dán sổ tay dễ thương (4 tờ)', 'Chất liệu decal mờ viết đè được, trang trí planner và vở học.', 'Chủ đề: Mèo dễ thương, Hoa lá pastel, Gấu học bài', 24000, 95, 'sticker_set_1.jpg', '2026-12-24 14:27:24', 'sticker_set_2.jpg', 'sticker_set_3.jpg'),
(18, 10, 'Băng dính trong & dao rọc giấy mini', 'Bộ đôi cắt dán gọn gàng để gói quà và xử lý bưu kiện nhỏ.', 'Màu dao: Xanh mint, Hồng phấn, Trắng', 21000, 66, 'dao_roc_giay_1.jpg', '2026-12-24 14:27:24', 'dao_roc_giay_2.webp', 'dao_roc_giay_3.jpg'),
(19, 11, 'Hộp bút vải canvas tối giản', 'Đựng gọn 20–25 cây bút, khóa kéo mượt và dễ giặt sạch.', 'Màu sắc: Kem, Xanh rêu nhạt, Xám tro, Hồng đất', 52000, 40, 'hop_but_1.jpg', '2026-12-24 14:27:24', 'hop_but_2.jpg', 'hop_but_3.jpg'),
(20, 11, 'Bộ thước kẻ tam giác & đo độ pastel', 'Vạch chia rõ nét khó phai, thiết kế bo góc an toàn khi mang theo.', 'Màu sắc: Xanh mint, Hồng pastel, Xanh dương nhạt', 25000, 70, 'thuoc_ke_1.jpg', '2026-12-24 14:27:24', 'thuoc_ke_2.jpg', 'thuoc_ke_3.jpg');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(160) NOT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','admin') NOT NULL DEFAULT 'user',
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `phone`, `address`, `password_hash`, `role`, `created_at`) VALUES
(1, 'Quản trị viên', 'admin@vpp.vn', NULL, NULL, '$2y$12$3b9GzYV3GO7j69lrmDv.g.9URORS8Bn5O9/ux6ZYiq.NF7VwOqX7O', 'admin', '2026-12-24 14:02:44');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `app_meta`
--
ALTER TABLE `app_meta`
  ADD PRIMARY KEY (`meta_key`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_orders_user` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_order_items_order` (`order_id`),
  ADD KEY `fk_order_items_product` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_products_category` (`category_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=21;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
