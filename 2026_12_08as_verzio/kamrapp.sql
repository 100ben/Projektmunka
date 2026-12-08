-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Gép: 127.0.0.1
-- Létrehozás ideje: 2026. Dec 08. 13:57
-- Kiszolgáló verziója: 10.4.32-MariaDB
-- PHP verzió: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Adatbázis: `kamrapp`
--

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `felhasznalok`
--

CREATE TABLE `felhasznalok` (
  `user_id` int(11) NOT NULL,
  `felhasznalo_tipus` enum('v','f') NOT NULL,
  `nev` varchar(100) NOT NULL,
  `szuletesi_datum` date NOT NULL,
  `kiszallitasi_hely` varchar(255) NOT NULL,
  `jelszo` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

--
-- A tábla adatainak kiíratása `felhasznalok`
--

INSERT INTO `felhasznalok` (`user_id`, `felhasznalo_tipus`, `nev`, `szuletesi_datum`, `kiszallitasi_hely`, `jelszo`) VALUES
(1, 'f', 'Kelemen Járó', '2001-09-11', 'Kiskunfélegyháza, Köztársaság út 67.', '$2b$12$CXmbOyegZoBsQybGIAzd1eOwegQHImBSa60zntojBd5dA9yybs8A2'),
(2, 'f', 'Lukács Bicskey', '1961-03-11', 'Kiskunfélegyháza, Köztársaság út 67.', 'actuallyenvagyokjarjar123'),
(3, 'v', 'Tóth Emília', '1879-02-28', 'Kisujjbánya, Bánya utca 69.', '$2b$12$oVDNugfHpL4AtTYQdckE3.2Ti3NPocd5ERM052Il.QmNIXaL4DF0a'),
(4, 'v', 'Kovács János', '1988-04-12', 'Budapest, Váci út 14.', 'titkosjelszo2024'),
(5, 'f', 'Szabó Péter', '1995-11-23', 'Szeged, Tisza Lajos körút 45.', 'speedy_delivery95'),
(6, 'v', 'Nagy Anita', '1992-07-02', 'Debrecen, Piac utca 8.', 'anita_pass_92'),
(7, 'v', 'Kiss Gábor', '2003-01-15', 'Győr, Baross Gábor út 12.', 'jelszavam123'),
(8, 'f', 'Molnár Dávid', '1999-09-09', 'Pécs, Király utca 31.', 'futarkod_99'),
(9, 'v', 'Farkas Eszter', '1985-05-20', 'Miskolc, Széchenyi István utca 54.', 'eszti_miskolc'),
(10, 'v', 'Horváth Balázs', '1990-12-30', 'Székesfehérvár, Fő utca 3.', 'balazs_szfv_90'),
(11, 'f', 'Németh Zoltán', '1994-03-17', 'Kecskemét, Petőfi Sándor utca 22.', 'zolika_bringan'),
(12, 'v', 'Kósa Patrik', '2007-01-20', 'Thingamabob utca 8, Ulaanbaatar', '$2b$12$IvDHEuDX8ppydvAK9mqm6uj3whpM4iFgjIMOuJYlyXnfKECFTZEqq'),
(13, 'f', 'Sándorffy Sándor', '2001-08-18', 'Sándorváros, sándor utca 2', '$2b$12$ztc.r50z5YfKp2GTFz9qJ.SeITy6jlA.5EtWwcYihjZxeXnP7GZnO');

-- --------------------------------------------------------

--
-- Tábla szerkezet ehhez a táblához `termekek`
--

CREATE TABLE `termekek` (
  `user_id` int(11) DEFAULT NULL,
  `termek_nev` varchar(255) NOT NULL,
  `lejarat` date DEFAULT NULL,
  `allergenek` varchar(500) DEFAULT NULL,
  `vegan_e` tinyint(1) NOT NULL DEFAULT 0,
  `mennyiseg` decimal(10,2) DEFAULT NULL,
  `mertekegyseg` enum('db','liter','gramm','kg','dkg') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_hungarian_ci;

--
-- A tábla adatainak kiíratása `termekek`
--

INSERT INTO `termekek` (`user_id`, `termek_nev`, `lejarat`, `allergenek`, `vegan_e`, `mennyiseg`, `mertekegyseg`) VALUES
(6, 'Tej', '2026-10-05', 'tej', 0, 1.00, 'liter'),
(7, 'Kenyér', '2026-09-28', 'glutén', 0, 500.00, 'gramm'),
(7, 'Alma', '2026-10-15', NULL, 1, 1.00, 'kg'),
(3, 'Tofu', '2026-10-10', 'szója', 1, 400.00, 'gramm'),
(10, 'Sajt', '2026-10-20', 'tej', 0, 250.00, 'gramm'),
(9, 'Zabtej', '2026-11-12', 'glutén', 1, 1.00, 'liter'),
(6, 'Tojás (10db)', '2026-10-18', 'tojás', 0, 10.00, 'db'),
(9, 'Mogyorókrém', '2027-03-01', 'mogyoró, tej, szója', 0, 400.00, 'gramm'),
(9, 'Burgonya', '2026-11-30', NULL, 1, 2.50, 'kg'),
(9, 'Görög natúr joghurt', '2026-10-09', 'tej', 0, 500.00, 'gramm'),
(3, 'Paradicsom', '2026-10-02', NULL, 1, 1.00, 'kg'),
(10, 'Mandula', '2027-05-15', 'diófélék', 1, 150.00, 'gramm');

--
-- Indexek a kiírt táblákhoz
--

--
-- A tábla indexei `felhasznalok`
--
ALTER TABLE `felhasznalok`
  ADD PRIMARY KEY (`user_id`);

--
-- A tábla indexei `termekek`
--
ALTER TABLE `termekek`
  ADD KEY `user_id` (`user_id`);

--
-- Megkötések a kiírt táblákhoz
--

--
-- Megkötések a táblához `termekek`
--
ALTER TABLE `termekek`
  ADD CONSTRAINT `termekek_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `felhasznalok` (`user_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
