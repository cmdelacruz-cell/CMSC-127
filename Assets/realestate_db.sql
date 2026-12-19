-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 19, 2026 at 02:33 PM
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
-- Database: `realestate_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `agent`
--

CREATE TABLE `agent` (
  `agent_id` bigint(20) NOT NULL,
  `a_first_name` varchar(100) NOT NULL,
  `a_last_name` varchar(100) NOT NULL,
  `a_email` varchar(100) NOT NULL,
  `a_contact_num` varchar(20) NOT NULL,
  `license_num` varchar(50) DEFAULT NULL,
  `area` varchar(100) DEFAULT NULL,
  `m_properties` varchar(100) DEFAULT NULL,
  `commission_rate` decimal(5,2) DEFAULT NULL,
  `a_password` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `agent`
--

INSERT INTO `agent` (`agent_id`, `a_first_name`, `a_last_name`, `a_email`, `a_contact_num`, `license_num`, `area`, `m_properties`, `commission_rate`, `a_password`) VALUES
(1645, 'Prince', 'Charming', 'glassslipperfinder@gmail.com', '8137878698', '803420', 'CALABARZON', '1', 999.99, '$2y$10$3F4nwpm2cjIbE8J7zg2VO.05oiopyt0AI..0wVv6LHGO3/WFi6hp6'),
(1987, 'Giome', 'Tridas', 'robtopgamesGD@gmail.com', '9080834737', '608164', 'NCR', '2', 999.99, '$2y$10$3F4nwpm2cjIbE8J7zg2VO.05oiopyt0AI..0wVv6LHGO3/WFi6hp6'),
(5203, 'Kristeena San', 'Chago', 'kristinasantiage@gmail.com', '9339262344', '481750', 'NCR', '1', 999.99, '$2y$10$3F4nwpm2cjIbE8J7zg2VO.05oiopyt0AI..0wVv6LHGO3/WFi6hp6'),
(6791, 'Sauch Sai', 'Ouanoan', 'socsci101masaya@gmail.com', '8987099922', '711010', 'Yukei Province', '2', 999.99, '$2y$10$3F4nwpm2cjIbE8J7zg2VO.05oiopyt0AI..0wVv6LHGO3/WFi6hp6'),
(12702, 'Whitney', 'D\'Pou', 'winniedpou@yahoo.com', '8970621697', '262627', 'NCR', '2', 999.99, '$2y$10$3F4nwpm2cjIbE8J7zg2VO.05oiopyt0AI..0wVv6LHGO3/WFi6hp6'),
(13148, 'Valerina', 'Kapuchina', 'cappucino.brainrot043@gmail.com', '9921217260', '841599', 'CAR', '2', 999.99, '$2y$10$3F4nwpm2cjIbE8J7zg2VO.05oiopyt0AI..0wVv6LHGO3/WFi6hp6'),
(13150, 'agent', '1', 'agentnew@gmail.com', '123', '12345', 'CAR', '5', NULL, '$2y$10$mPJAlEhxgTI54Ox7i/TrEOxBnYzlzz/nHNeIv11IGEm5EJJYoctoa'),
(13151, 'test', '1', 'test1@gmail.com', '123', NULL, NULL, NULL, NULL, '$2y$10$BwMw3qDEaty6z1rUHnge6ur9HBFx1Y3n9fgCwWFwp2mxPdS06YPHW'),
(13152, 'test', 'test', 'test1@gmail.com', '123', NULL, NULL, NULL, NULL, '$2y$10$NJPdX7pKqg/0ghHh5Mly7e.GNybLxPxatKVVJAebXihYszLIIndoS'),
(13153, 'newagent', 'a', 'newagent@gmail.com', '12345678', '12345', 'CAR', '5', NULL, '$2y$10$3F4nwpm2cjIbE8J7zg2VO.05oiopyt0AI..0wVv6LHGO3/WFi6hp6');

-- --------------------------------------------------------

--
-- Table structure for table `client`
--

CREATE TABLE `client` (
  `client_id` bigint(20) NOT NULL,
  `c_first_name` varchar(100) NOT NULL,
  `c_last_name` varchar(100) NOT NULL,
  `c_contact_num` varchar(20) NOT NULL,
  `c_email` varchar(100) NOT NULL,
  `client_type` varchar(30) NOT NULL,
  `agent_id` bigint(20) NOT NULL,
  `c_password` varchar(200) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `client`
--

INSERT INTO `client` (`client_id`, `c_first_name`, `c_last_name`, `c_contact_num`, `c_email`, `client_type`, `agent_id`, `c_password`) VALUES
(200132, 'Anja Nasi', 'McDollibee', '9071998268', 'bidaang.lovekotoh@gmail.com', 'Non-Exclusive', 13148, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200133, 'Criscut May', 'Cruella', '8965606331', 'cmdelacruz@yahoo.com', 'Exclusive', 12702, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200134, 'Daeso So So So', 'Zyllirini', '8966193799', 'dzsososo@gmail.com', 'Exclusive', 5203, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200135, 'Emeccini', 'Daphini', '8979336735', 'abimarquezlumpiaking@gmail.com', 'Non-Exclusive', 1987, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200136, 'Alodo', 'Disgai', '9197922792', 'getaloadofth1sguy@gmail.com', 'Non-Exclusive', 5203, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200137, 'Holllini Maximus', 'Bautistini', '8953339472', 'tothemaxtalaga@gmail.com', 'Non-Exclusive', 13148, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200138, 'Annan Dawn C.', 'Marco', '8977867102', 'acmarco14@yahoo.com', 'Exclusive', 12702, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200139, 'Whyrish Glee', 'Banjo', '8951856146', 'yjbanjo.yjbanjo@gmail.com', 'Non-Exclusive', 6791, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200140, 'Diaryni Marie', 'Ledaa', '9467227354', 'dialeddasomuch@gmail.com', 'Non-Exclusive', 13148, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200141, 'Whehabyu Ben', 'Olmalayp', '9432239387', 'rihanna16@gmail.com', 'Non-Exclusive', 1987, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200142, 'Ysang Tourun', 'Ngapo', '9179224751', 'sandysfoodsacaf@gmail.com', 'Non-Exclusive', 6791, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200143, 'Pretty Litol', 'Baby', '9057003586', 'kinantani.conniefrancis@yahoo.com', 'Non-Exclusive', 12702, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200144, 'Vagio Neight', 'Marquet', '9592819781', 'opensat9pmuntil3am@gmail.com', 'Exclusive', 1645, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200149, 'client', '1', '123', 'clientnew@gmail.com', 'exclusive', 1987, '$2y$10$8RcsC5gqxUgfEv15ylV7XOIm8RiSZE08o6H52RUAbwhBlRGwn7WkK'),
(200150, 'client', '1', '123', 'client1@gmail.com', 'exclusive', 1987, '$2y$10$vxA4SnPeJzRzC5fqKEUHruozW1tFcjBvias3sPOocps7QmzTfaKOa'),
(200151, 'client', 'client', '123', 'client1@gmail.com', 'exclusive', 5203, '$2y$10$yO8fKAMFUVuKaRQj7HlJA.be3D0/HhlmVG1jDrTSxjLN.8upnjICq'),
(200152, 'client', 'client', '123', 'clienttest@gmail.com', 'exclusive', 1645, '$2y$10$BSqj8gHvD8sUIRgnYDRXL.UQSv8JMZ74PrqbHLQSW4bgx6V6fuLAu'),
(200153, 'new', 'new', '123456', 'new@gmail.com', 'exclusive', 1645, '$2y$10$71xYyqxkKLDnubnvV6okT.pXvVQ7484p0cjinW.mceJENoQrOQ8IS'),
(200154, 'joy', 'joy', '123', 'joy@gmail.com', 'Non-Exclusive', 12702, '$2y$10$71xYyqxkKLDnubnvV6okT.pXvVQ7484p0cjinW.mceJENoQrOQ8IS');

-- --------------------------------------------------------

--
-- Table structure for table `listings`
--

CREATE TABLE `listings` (
  `listing_id` bigint(20) NOT NULL,
  `agent_id` bigint(20) NOT NULL,
  `property_id` bigint(20) NOT NULL,
  `listing_type` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `listings`
--

INSERT INTO `listings` (`listing_id`, `agent_id`, `property_id`, `listing_type`) VALUES
(12691, 12702, 502638, 'For Lease'),
(12692, 5203, 985897, 'For Rent'),
(12693, 13148, 713058, 'For Lease'),
(12694, 13153, 985898, 'For Sale'),
(12695, 13153, 985899, 'For Rent'),
(12696, 1987, 985900, 'For Sale');

-- --------------------------------------------------------

--
-- Table structure for table `property_info`
--

CREATE TABLE `property_info` (
  `property_id` bigint(20) NOT NULL,
  `property_type` varchar(100) NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `agent_id` bigint(20) NOT NULL,
  `size` decimal(10,2) NOT NULL,
  `postal_code` varchar(10) NOT NULL,
  `city` varchar(100) NOT NULL,
  `street_number` varchar(20) NOT NULL,
  `availability` varchar(30) NOT NULL,
  `year_built` smallint(6) NOT NULL,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `property_info`
--

INSERT INTO `property_info` (`property_id`, `property_type`, `price`, `agent_id`, `size`, `postal_code`, `city`, `street_number`, `availability`, `year_built`, `image_path`) VALUES
(123293, 'Residential', 900000.00, 6791, 2250.00, '1110', 'Kuizon City', '98', 'Non-Occupied', 2017, 'Assets/uploads/property_1797604456_ab91c42e19cd.png'),
(334310, 'Commercial', 5000000.00, 13148, 7500.00, '2600', 'Bagyew City', '222', 'Occupied', 2002, 'Assets/uploads/property_1797604456_ab91c42e19cd.png'),
(502638, 'Commercial', 2750000.00, 12702, 5000.00, '1235', 'Nangangati City', '20', 'Non-Occupied', 2015, 'Assets/uploads/property_1797613529_b2042c323425.jpg'),
(529453, 'Residential', 2000000.00, 1645, 5000.00, '2404', 'Alaminos', '105', 'Non-Occupied', 2021, 'Assets/uploads/property_1797604456_ab91c42e19cd.png'),
(713058, 'Residential', 1500000.00, 13148, 625.00, '2600', 'Bagyew City', '69', 'Non-Occupied', 2000, 'Assets/uploads/property_1797613417_07edbdabc45a.jpg'),
(726597, 'Commercial', 1500000.00, 1987, 400.00, '1235', 'Nangangati City', '314', 'Occupied', 2015, 'Assets/uploads/property_1797604456_ab91c42e19cd.png'),
(839504, 'Residential', 2000000.00, 1987, 400.00, '1235', 'Nangangati City', '21', 'Non-Occupied', 2015, 'Assets/uploads/property_1797604456_ab91c42e19cd.png'),
(985897, 'Industrial', 5000000.00, 5203, 10000.00, '1110', 'Kuizon City', '4', 'Occupied', 1999, 'Assets/uploads/property_1797613490_add0c427aec6.png'),
(985898, 'Land / Agricultural', 500200.00, 13153, 56.00, '2600', 'Baguio City', 'Loakan', 'Occupied', 2023, 'Assets/uploads/property_1797612739_36fb58c5cefa.jpg'),
(985899, 'Commercial', 1000.00, 13153, 97.00, '2600', 'Baguio City', 'Loakan', 'Occupied', 2055, 'Assets/uploads/property_1797612393_2366856fd3c6.jpg'),
(985900, 'Residential', 5200.00, 1987, 97.00, '2600', 'Baguio City', 'Loakan', 'Occupied', 2023, 'Assets/uploads/property_1797614162_73c2c74310ea.png');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `transaction_id` bigint(20) NOT NULL,
  `listing_id` bigint(20) NOT NULL,
  `client_id` bigint(20) NOT NULL,
  `agent_id` bigint(20) NOT NULL,
  `final_price` decimal(12,2) NOT NULL,
  `commission_rate` decimal(5,2) NOT NULL,
  `contract_date` date NOT NULL,
  `closing_date` date DEFAULT NULL,
  `deal_status` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`transaction_id`, `listing_id`, `client_id`, `agent_id`, `final_price`, `commission_rate`, `contract_date`, `closing_date`, `deal_status`) VALUES
(202616, 12691, 200133, 12702, 2750000.00, 999.99, '2026-10-15', '2031-09-10', 'Paid'),
(202617, 12691, 200145, 5203, 100.00, 0.05, '2026-12-03', '2026-12-04', 'Paid'),
(202618, 12692, 200146, 13148, 99.58, 100.00, '2026-12-22', '2026-12-17', 'Paid'),
(202620, 12691, 200154, 12702, 100.00, 0.00, '2026-12-25', '2026-12-19', 'Paid');

-- --------------------------------------------------------

--
-- Table structure for table `viewings`
--

CREATE TABLE `viewings` (
  `viewing_id` bigint(20) NOT NULL,
  `listing_id` bigint(20) NOT NULL,
  `agent_id` bigint(20) NOT NULL,
  `client_id` bigint(20) NOT NULL,
  `scheduled_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` varchar(30) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `viewings`
--

INSERT INTO `viewings` (`viewing_id`, `listing_id`, `agent_id`, `client_id`, `scheduled_at`, `status`) VALUES
(1018, 12691, 12702, 200133, '2026-09-14 16:00:00', 'Sold'),
(1019, 12692, 5203, 200144, '2027-08-05 16:00:00', 'Deciding'),
(1020, 12692, 5203, 200134, '2027-03-23 16:00:00', 'Sold'),
(1021, 12693, 13148, 200137, '2026-12-01 16:00:00', 'Sold'),
(1023, 12693, 13148, 200153, '2027-01-22 07:25:00', 'Pending'),
(1024, 12693, 13148, 200153, '2027-01-01 01:00:00', 'Pending');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `agent`
--
ALTER TABLE `agent`
  ADD PRIMARY KEY (`agent_id`);

--
-- Indexes for table `client`
--
ALTER TABLE `client`
  ADD PRIMARY KEY (`client_id`),
  ADD KEY `agent_id` (`agent_id`);

--
-- Indexes for table `listings`
--
ALTER TABLE `listings`
  ADD PRIMARY KEY (`listing_id`),
  ADD KEY `agent_id` (`agent_id`),
  ADD KEY `property_id` (`property_id`);

--
-- Indexes for table `property_info`
--
ALTER TABLE `property_info`
  ADD PRIMARY KEY (`property_id`),
  ADD KEY `agent_id` (`agent_id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`transaction_id`),
  ADD KEY `listing_id` (`listing_id`),
  ADD KEY `client_id` (`client_id`),
  ADD KEY `agent_id` (`agent_id`);

--
-- Indexes for table `viewings`
--
ALTER TABLE `viewings`
  ADD PRIMARY KEY (`viewing_id`),
  ADD KEY `listing_id` (`listing_id`),
  ADD KEY `agent_id` (`agent_id`),
  ADD KEY `client_id` (`client_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `agent`
--
ALTER TABLE `agent`
  MODIFY `agent_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13154;

--
-- AUTO_INCREMENT for table `client`
--
ALTER TABLE `client`
  MODIFY `client_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=200155;

--
-- AUTO_INCREMENT for table `listings`
--
ALTER TABLE `listings`
  MODIFY `listing_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12697;

--
-- AUTO_INCREMENT for table `property_info`
--
ALTER TABLE `property_info`
  MODIFY `property_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=985901;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `transaction_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=202624;

--
-- AUTO_INCREMENT for table `viewings`
--
ALTER TABLE `viewings`
  MODIFY `viewing_id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=1027;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `client`
--
ALTER TABLE `client`
  ADD CONSTRAINT `client_ibfk_1` FOREIGN KEY (`agent_id`) REFERENCES `agent` (`agent_id`) ON UPDATE CASCADE;

--
-- Constraints for table `listings`
--
ALTER TABLE `listings`
  ADD CONSTRAINT `listings_ibfk_1` FOREIGN KEY (`agent_id`) REFERENCES `agent` (`agent_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `listings_ibfk_2` FOREIGN KEY (`property_id`) REFERENCES `property_info` (`property_id`) ON UPDATE CASCADE;

--
-- Constraints for table `property_info`
--
ALTER TABLE `property_info`
  ADD CONSTRAINT `property_info_ibfk_1` FOREIGN KEY (`agent_id`) REFERENCES `agent` (`agent_id`) ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_1` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`listing_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_2` FOREIGN KEY (`client_id`) REFERENCES `client` (`client_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_3` FOREIGN KEY (`agent_id`) REFERENCES `agent` (`agent_id`) ON UPDATE CASCADE;

--
-- Constraints for table `viewings`
--
ALTER TABLE `viewings`
  ADD CONSTRAINT `viewings_ibfk_1` FOREIGN KEY (`listing_id`) REFERENCES `listings` (`listing_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `viewings_ibfk_2` FOREIGN KEY (`agent_id`) REFERENCES `agent` (`agent_id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `viewings_ibfk_3` FOREIGN KEY (`client_id`) REFERENCES `client` (`client_id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
