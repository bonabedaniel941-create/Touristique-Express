<?php
session_start();
include 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Listes des villes du Cameroun
$villes_cameroun = [
    'Yaoundé',
    'Douala',
    'Bafoussam',
    'Maroua',
    'Garoua',
    'Buea',
    'Bamenda',
    'Kumba',
    'Limbe',
    'Dschang',
    'Ngaoundéré',
    'Edéa',
    'Kribi',
    'Bertoua'
];

$error = '';
$trajets = [];

// Récupérer les trajets disponibles
if ($_SERVER['REQUEST_METHOD'] == 'GET') {
    $ville_depart = isset($_GET['ville_depart']) ? trim($_GET['ville_depart']) : '';
    $ville_arrivee = isset($_GET['ville_arrivee']) ? trim($_GET['ville_arrivee']) : '';
    $date_depart = isset($_GET['date_depart']) ? $_GET['date_depart'] : '';

    if (!empty($ville_depart) && !empty($ville_arrivee) && !empty($date_depart)) {
        $sql = "SELECT * FROM trajets WHERE 
                ville_depart = ? AND 
                ville_arrivee = ? AND 
                DATE(heure_depart) = ? AND 
                places_disponibles > 0
                ORDER BY heure_depart ASC";
        
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("sss", $ville_depart, $ville_arrivee, $date_depart);
        $stmt->execute();
        $result = $stmt->get_result();
        $trajets = $result->fetch_all(MYSQLI_ASSOC);
        $stmt->close();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réservation - Touristique Express Cameroun</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <!-- HEADER -->
    <header>
        <div class="container">
            <h1>🚌 TOURISTIQUE EXPRESS</h1>
            <nav>
                <a href="index.php">Accueil</a>
                <a href="reservations.php">Réserver</a>
                <a href="mes_reservations.php">Mes Réservations</a>
                <div class="user-info">
                    <span><?php echo htmlspecialchars($_SESSION['prenom'] . ' ' . $_SESSION['nom']); ?></span>
                    <a href="logout.php" class="logout-btn">Déconnexion</a>
                </div>
            </nav>
        </div>
    </header>

    <!-- SECTION DE RECHERCHE -->
    <section class="search-section">
        <div class="container">
            <h2 style="text-align: center; margin-bottom: 30px; color: white; font-size: 24px;">🔍 Rechercher un trajet</h2>
            <form method="GET" class="search-form">
                <div class="form-group">
                    <label for="ville_depart">Ville de départ</label>
                    <select id="ville_depart" name="ville_depart" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($villes_cameroun as $ville): ?>
                            <option value="<?php echo $ville; ?>" <?php echo (isset($_GET['ville_depart']) && $_GET['ville_depart'] == $ville) ? 'selected' : ''; ?>>
                                <?php echo $ville; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ville_arrivee">Ville d'arrivée</label>
                    <select id="ville_arrivee" name="ville_arrivee" required>
                        <option value="">-- Sélectionner --</option>
                        <?php foreach ($villes_cameroun as $ville): ?>
                            <option value="<?php echo $ville; ?>" <?php echo (isset($_GET['ville_arrivee']) && $_GET['ville_arrivee'] == $ville) ? 'selected' : ''; ?>>
                                <?php echo $ville; ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="form-group">
                    <label for="date_depart">Date de départ</label>
                    <input type="date" id="date_depart" name="date_depart" value="<?php echo isset($_GET['date_depart']) ? $_GET['date_depart'] : ''; ?>" required>
                </div>

                <button type="submit" class="btn btn-primary">Rechercher</button>
            </form>
        </div>
    </section>

    <!-- SECTION DES TRAJETS -->
    <section>
        <div class="container">
            <?php if (!empty($trajets)): ?>
                <h2 style="color: #27AE60; margin-bottom: 30px; font-size: 20px;">✓ Trajets disponibles (<?php echo count($trajets); ?>)</h2>
                <div class="trips-container">
                    <?php foreach ($trajets as $trajet): ?>
                        <div class="trip-card">
                            <div class="trip-header">
                                <div class="trip-route">
                                    <?php echo htmlspecialchars($trajet['ville_depart']); ?> �� <?php echo htmlspecialchars($trajet['ville_arrivee']); ?>
                                </div>
                                <div class="trip-time">
                                    📅 <?php echo date('d/m/Y H:i', strtotime($trajet['heure_depart'])); ?>
                                </div>
                            </div>

                            <div class="trip-body">
                                <div class="trip-info">
                                    <span><strong>Bus:</strong> <?php echo htmlspecialchars($trajet['numero_bus']); ?></span>
                                    <span><strong>Durée:</strong> <?php echo htmlspecialchars($trajet['duree']); ?>h</span>
                                </div>

                                <div class="trip-info">
                                    <span><strong>Conducteur:</strong></span>
                                    <span><?php echo htmlspecialchars($trajet['conducteur']); ?></span>
                                </div>

                                <div class="trip-info">
                                    <span><strong>Places:</strong></span>
                                    <span><?php echo $trajet['places_disponibles']; ?>/<?php echo $trajet['places_totales']; ?></span>
                                </div>

                                <div class="trip-price">
                                    <?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA
                                </div>

                                <div class="seats-status">
                                    ⚠️ <?php echo round(($trajet['places_disponibles'] / $trajet['places_totales']) * 100); ?>% disponibles
                                </div>

                                <form method="POST" action="booking.php" style="display: flex; gap: 10px;">
                                    <input type="hidden" name="trajet_id" value="<?php echo $trajet['id']; ?>">
                                    <button type="submit" class="btn-book" style="flex: 1;">Réserver</button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php elseif ($_SERVER['REQUEST_METHOD'] == 'GET' && (isset($_GET['ville_depart']) || isset($_GET['ville_arrivee']) || isset($_GET['date_depart']))): ?>
                <div class="alert alert-warning">
                    ⚠️ Aucun trajet trouvé pour votre recherche. Veuillez modifier vos critères.
                </div>
            <?php else: ?>
                <div style="text-align: center; padding: 50px 0; color: #666;">
                    <h3>👆 Utilisez le formulaire ci-dessus pour rechercher un trajet au Cameroun</h3>
                    <p style="margin-top: 10px; font-size: 14px;">Nous couvrons les principales villes: Yaoundé, Douala, Bafoussam, Maroua, Garoua, et bien d'autres...</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <p>&copy; 2024 Touristique Express Cameroun - Tous les droits réservés</p>
            <p>Service de réservation de billets de bus en ligne | Cameroun 🇨🇲</p>
        </div>
    </footer>
</body>
</html>
