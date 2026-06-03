<?php
// Configuration de la base de données
$servername = "localhost";
$username = "root";
$password = "";
$database = "express_cm";

// Créer la connexion
$conn = new mysqli($servername, $username, $password);

// Vérifier la connexion
if ($conn->connect_error) {
    die("Erreur de connexion: " . $conn->connect_error);
}

// Créer la base de données si elle n'existe pas
$sql_create_db = "CREATE DATABASE IF NOT EXISTS express_cm";
if (!$conn->query($sql_create_db)) {
    die("Erreur lors de la création de la base de données: " . $conn->error);
}

// Sélectionner la base de données
$conn->select_db($database);

// Créer les tables si elles n'existent pas
$sql_create_users = "CREATE TABLE IF NOT EXISTS utilisateurs (
    id INT PRIMARY KEY AUTO_INCREMENT,
    nom VARCHAR(100) NOT NULL,
    prenom VARCHAR(100) NOT NULL,
    email VARCHAR(120) UNIQUE NOT NULL,
    telephone VARCHAR(20) NOT NULL,
    mot_de_passe VARCHAR(255) NOT NULL,
    date_inscription DATETIME DEFAULT CURRENT_TIMESTAMP
)";

$sql_create_trajets = "CREATE TABLE IF NOT EXISTS trajets (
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
    date_creation TIMESTAMP DEFAULT CURRENT_TIMESTAMP
)";

$sql_create_reservations = "CREATE TABLE IF NOT EXISTS reservations (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    trajet_id INT NOT NULL,
    numero_place INT NOT NULL,
    prix DECIMAL(10, 2) NOT NULL,
    mode_paiement VARCHAR(50) NOT NULL,
    statut VARCHAR(50) DEFAULT 'en_attente',
    numero_reservation VARCHAR(50) UNIQUE NOT NULL,
    date_reservation DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id),
    FOREIGN KEY (trajet_id) REFERENCES trajets(id),
    UNIQUE KEY unique_trajet_place (trajet_id, numero_place)
)";

$sql_create_transactions = "CREATE TABLE IF NOT EXISTS transactions (
    id INT PRIMARY KEY AUTO_INCREMENT,
    user_id INT NOT NULL,
    numero_transaction VARCHAR(50) UNIQUE NOT NULL,
    montant DECIMAL(10, 2) NOT NULL,
    mode_paiement VARCHAR(50) NOT NULL,
    statut VARCHAR(50) DEFAULT 'en_cours',
    date_transaction DATETIME DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (user_id) REFERENCES utilisateurs(id)
)";

// Exécuter les créations de tables
$conn->query($sql_create_users);
$conn->query($sql_create_trajets);
$conn->query($sql_create_reservations);
$conn->query($sql_create_transactions);

// Insérer les trajets de test (Cameroun)
$sql_check_trajets = "SELECT COUNT(*) as count FROM trajets";
$result = $conn->query($sql_check_trajets);
$row = $result->fetch_assoc();

if ($row['count'] == 0) {
    $sql_insert_trajets = "INSERT INTO trajets (numero_bus, ville_depart, ville_arrivee, heure_depart, prix, duree, places_totales, places_disponibles, conducteur) VALUES
    ('TE-CM-001', 'Yaoundé', 'Douala', '2024-06-01 08:00:00', 5500, 4, 50, 45, 'Yves Nkollo'),
    ('TE-CM-002', 'Yaoundé', 'Bafoussam', '2024-06-01 10:30:00', 4500, 3, 40, 38, 'Pierre Fotso'),
    ('TE-CM-003', 'Yaoundé', 'Maroua', '2024-06-01 06:00:00', 8000, 8, 50, 42, 'Amidou Hassan'),
    ('TE-CM-004', 'Douala', 'Yaoundé', '2024-06-01 14:00:00', 5500, 4, 50, 50, 'Jean Baptiste'),
    ('TE-CM-005', 'Bafoussam', 'Yaoundé', '2024-06-01 18:30:00', 4500, 3, 40, 40, 'Armand Ekono'),
    ('TE-CM-006', 'Yaoundé', 'Garoua', '2024-06-02 22:00:00', 9000, 10, 50, 45, 'Achille Nguimebing'),
    ('TE-CM-007', 'Douala', 'Maroua', '2024-06-02 11:00:00', 7500, 7, 45, 40, 'Samuel Mbock'),
    ('TE-CM-008', 'Buea', 'Yaoundé', '2024-06-02 09:00:00', 6000, 5, 50, 48, 'Alassane Bah'),
    ('TE-CM-009', 'Garoua', 'Douala', '2024-06-02 07:00:00', 8500, 9, 45, 43, 'Moussa Dalai'),
    ('TE-CM-010', 'Bamenda', 'Yaoundé', '2024-06-02 13:00:00', 6500, 6, 48, 46, 'Bertrand Fokam')";
    $conn->query($sql_insert_trajets);
}


// Définir le charset UTF-8
$conn->set_charset("utf8");
?>
