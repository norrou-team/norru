-- Structure de la table pour les dons via MaxiCash → Mobile Money
CREATE TABLE IF NOT EXISTS `donations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transaction_id` varchar(50) NOT NULL,
  `cause` varchar(100) NOT NULL,
  `amount` decimal(10,2) NOT NULL,
  `donation_type` enum('unique','mensuel') NOT NULL DEFAULT 'unique',
  `prenom` varchar(100) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `code_postal` varchar(20) DEFAULT NULL,
  `payment_method` varchar(50) NOT NULL DEFAULT 'maxicash-mobilemoney',
  `mobile_operator` enum('vodacom','airtel','orange','africell') NOT NULL DEFAULT 'vodacom',
  `mobile_number` varchar(20) NOT NULL,
  `newsletter` tinyint(1) DEFAULT 0,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `confirmed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_id` (`transaction_id`),
  KEY `email` (`email`),
  KEY `mobile_operator` (`mobile_operator`),
  KEY `mobile_number` (`mobile_number`),
  KEY `status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Index pour améliorer les performances
CREATE INDEX idx_donation_date ON donations(created_at);
CREATE INDEX idx_donation_amount ON donations(amount);
CREATE INDEX idx_confirmed_date ON donations(confirmed_at);
