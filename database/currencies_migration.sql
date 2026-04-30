CREATE TABLE IF NOT EXISTS `currencies` (
    `id`     INT AUTO_INCREMENT PRIMARY KEY,
    `code`   VARCHAR(10)   NOT NULL,
    `symbol` VARCHAR(10)   NOT NULL,
    `rate`   DECIMAL(10,4) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `currencies` (`code`, `symbol`, `rate`) VALUES ('SAR', 'SAR',   1.0000);
INSERT IGNORE INTO `currencies` (`code`, `symbol`, `rate`) VALUES ('USD', '$',     0.2667);
INSERT IGNORE INTO `currencies` (`code`, `symbol`, `rate`) VALUES ('EUR', '€',     0.2453);
INSERT IGNORE INTO `currencies` (`code`, `symbol`, `rate`) VALUES ('EGP', 'EGP',   8.2200);

SELECT id, code, symbol, rate FROM `currencies`;
