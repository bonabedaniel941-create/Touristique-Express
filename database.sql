-- ============================================
-- BASE DE DONNÉES TOURISTIQUE EXPRESS CAMEROUN
-- ============================================

-- Créer la base de données
CREATE DATABASE IF NOT EXISTS express_cm;
USE express_cm;

-- ============================================
-- TABLE: utilisateurs
-- ============================================
CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_email (email)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: trajets
-- ============================================
CREATE TABLE IF NOT EXISTS trajets (
    id INT PRIMARY KEY AUTO_INCREMENT,
    numero_bus VARCHAR(50) UNIQUE NOT NULL,
    ville_depart VARCHAR(100) NOT NULL,
    ville_arrivee VARCHAR(100) NOT NULL,
    heure_depart DATETIME NOT NULL,
    prix DECIMAL(10, 2) NOT NULL,
    duree INT NOT NULL,
    places_totales INT NOT NULL,
    places_disponibles INT NOT NULL,
    conducteur VARCHAR(100),
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_trajet_date (heure_depart),
    INDEX idx_trajet_route (ville_depart, ville_arrivee)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: reservations
-- ============================================
CREATE TABLE IF NOT EXISTS reservations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    trajet_id INT NOT NULL,
    numero_place INT NOT NULL,
    prix DECIMAL(10, 2) NOT NULL,
    mode_paiement VARCHAR(50) NOT NULL,
    statut VARCHAR(50) DEFAULT 'en_attente',
    numero_reservation VARCHAR(50) UNIQUE NOT NULL,
    date_reservation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    FOREIGN KEY (trajet_id) REFERENCES trajets(id) ON DELETE CASCADE,
    UNIQUE KEY unique_trajet_place (trajet_id, numero_place),
    INDEX idx_user_id (user_id),
    INDEX idx_trajet_id (trajet_id),
    INDEX idx_numero_reservation (numero_reservation),
    INDEX idx_statut (statut)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- TABLE: transactions
-- ============================================
CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    numero_transaction VARCHAR(50) UNIQUE NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    mode_paiement VARCHAR(50) NOT NULL,
    statut VARCHAR(50) DEFAULT 'en_cours',
    date_transaction DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id) ON DELETE CASCADE,
    INDEX idx_user_id (user_id),
    INDEX idx_numero_transaction (numero_transaction)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================
-- INSERTION DE DONNÉES DE TEST
-- ============================================

-- Insérer les trajets de test (Cameroun)
INSERT INTO trajets (numero_bus, ville_depart, ville_arrivee, heure_depart, prix, duree, places_totales, places_disponibles, conducteur) VALUES
('TE-CM-001', 'Yaoundé', 'Douala', '2024-06-01 08:00:00', 5500, 4, 50, 45, 'Yves Nkollo'),
('TE-CM-002', 'Yaoundé', 'Bafoussam', '2024-06-01 10:30:00', 4500, 3, 40, 38, 'Pierre Fotso'),
('TE-CM-003', 'Yaoundé', 'Maroua', '2024-06-01 06:00:00', 8000, 8, 50, 42, 'Amidou Hassan'),
('TE-CM-004', 'Douala', 'Yaoundé', '2024-06-01 14:00:00', 5500, 4, 50, 50, 'Jean Baptiste'),
('TE-CM-005', 'Bafoussam', 'Yaoundé', '2024-06-01 18:30:00', 4500, 3, 40, 40, 'Armand Ekono'),
('TE-CM-006', 'Yaoundé', 'Garoua', '2024-06-02 22:00:00', 9000, 10, 50, 45, 'Achille Nguimebing'),
('TE-CM-007', 'Douala', 'Maroua', '2024-06-02 11:00:00', 7500, 7, 45, 40, 'Samuel Mbock'),
('TE-CM-008', 'Buea', 'Yaoundé', '2024-06-02 09:00:00', 6000, 5, 50, 48, 'Alassane Bah'),
('TE-CM-009', 'Garoua', 'Douala', '2024-06-02 07:00:00', 8500, 9, 45, 43, 'Moussa Dalai'),
('TE-CM-010', 'Bamenda', 'Yaoundé', '2024-06-02 13:00:00', 6500, 6, 48, 46, 'Bertrand Fokam');

-- ============================================
-- VÉRIFICATION
-- ============================================
-- Vérifier les tables créées
SELECT COUNT(*) as 'Total Trajets' FROM trajets;
SELECT COUNT(*) as 'Total Utilisateurs' FROM utilisateurs;
SELECT COUNT(*) as 'Total Réservations' FROM reservations;
SELECT COUNT(*) as 'Total Transactions' FROM transactions;

-- Afficher les trajets disponibles
SELECT * FROM trajets ORDER BY heure_depart;

-- ============================================
-- FIN DU SCRIPT SQL
-- ============================================
