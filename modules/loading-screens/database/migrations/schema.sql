CREATE TABLE IF NOT EXISTS `loading_screens` (
    `id` INT(10) NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(50) DEFAULT NULL,
    `background` VARCHAR(350) DEFAULT NULL,
    `profile_cover` VARCHAR(350) DEFAULT NULL,
    `about_us` VARCHAR(500) DEFAULT NULL,
    `rules` VARCHAR(500) DEFAULT NULL,
    `db_host` VARCHAR(30) DEFAULT NULL,
    `db_port` VARCHAR(10) DEFAULT NULL,
    `db_username` VARCHAR(20) DEFAULT NULL,
    `db_password` VARCHAR(50) DEFAULT NULL,
    `db_darkrp_database` VARCHAR(20) DEFAULT NULL,
    `db_pointshop_database` VARCHAR(20) DEFAULT NULL,
    `db_pointshop2_database` VARCHAR(20) DEFAULT NULL,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB ROW_FORMAT=DYNAMIC DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_general_ci;
