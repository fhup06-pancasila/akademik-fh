CREATE TABLE IF NOT EXISTS `khs_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `khs_id` bigint unsigned NOT NULL,
  `aksi` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sebelum` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sesudah` varchar(2) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_lama` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `jenis_baru` varchar(1) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `petugas` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL,
  PRIMARY KEY (`id`),
  KEY `khs_log_khs_id_index` (`khs_id`),
  KEY `khs_log_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
