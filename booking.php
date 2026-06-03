<?php
session_start();
include 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$trajet_id = isset($_POST['trajet_id']) ? intval($_POST['trajet_id']) : 0;

if ($trajet_id == 0) {
    header('Location: reservations.php');
    exit();
}

// Récupérer les informations du trajet
$sql = "SELECT * FROM trajets WHERE id = ?";
$stmt = $conn->prepare($sql);
if (!$stmt) {
    die("Erreur SQL: " . $conn->error);
}
$stmt->bind_param("i", $trajet_id);
$stmt->execute();
$result = $stmt->get_result();
$trajet = $result->fetch_assoc();
$stmt->close();

if (!$trajet) {
    header('Location: reservations.php');
    exit();
}

// Récupérer les places occupées
$sql_places = "SELECT numero_place FROM reservations WHERE trajet_id = ? AND statut IN ('confirme', 'en_attente')";
$stmt = $conn->prepare($sql_places);
if (!$stmt) {
    die("Erreur SQL: " . $conn->error);
}
$stmt->bind_param("i", $trajet_id);
$stmt->execute();
$result = $stmt->get_result();
$places_occupees = [];
while ($row = $result->fetch_assoc()) {
    $places_occupees[] = $row['numero_place'];
}
$stmt->close();

$error = '';
$selected_seats = [];

// Traiter la soumission du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['action']) && $_POST['action'] == 'select_seats') {
    $selected_seats = isset($_POST['places']) ? $_POST['places'] : [];
    
    if (empty($selected_seats)) {
        $error = "Veuillez sélectionner au moins une place!";
    } else {
        // Rediriger vers la page de paiement
        $_SESSION['selected_trajet_id'] = $trajet_id;
        $_SESSION['selected_places'] = $selected_seats;
        header('Location: payment.php');
        exit();
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sélection des Places - Touristique Express</title>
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

    <!-- SECTION DE RÉSERVATION -->
    <section>
        <div class="container">
            <h2 style="color: #27AE60; margin-bottom: 30px; font-size: 20px;">🎯 Sélection des places</h2>

            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>

            <div style="display: grid; grid-template-columns: 1fr 320px; gap: 30px;">
                <!-- PLAN DES PLACES -->
                <div>
                    <div class="trip-card" style="margin-bottom: 30px;">
                        <div class="trip-header">
                            <div class="trip-route">
                                <?php echo htmlspecialchars($trajet['ville_depart']); ?> → <?php echo htmlspecialchars($trajet['ville_arrivee']); ?>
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
                            <div class="trip-price">
                                <?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA
                            </div>
                        </div>
                    </div>

                    <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);">
                        <h3 style="text-align: center; color: #27AE60; margin-bottom: 20px; font-size: 18px;">🚌 Plan du Bus</h3>
                        
                        <form method="POST" action="">
                            <input type="hidden" name="action" value="select_seats">
                            <input type="hidden" name="trajet_id" value="<?php echo $trajet_id; ?>">

                            <div class="seats-container">
                                <?php for ($i = 1; $i <= $trajet['places_totales']; $i++): ?>
                                    <label style="cursor: pointer; position: relative;">
                                        <input type="checkbox" name="places[]" value="<?php echo $i; ?>" style="display: none;" 
                                            <?php echo in_array($i, $places_occupees) ? 'disabled' : ''; ?>
                                            onchange="updateSelection()">
                                        <div class="seat <?php 
                                            echo in_array($i, $places_occupees) ? 'occupied' : 'available'; 
                                            echo in_array($i, $selected_seats) ? ' selected' : '';
                                        ?>">
                                            <?php echo $i; ?>
                                        </div>
                                    </label>
                                <?php endfor; ?>
                            </div>

                            <div style="margin-top: 30px; padding: 20px; background: #f0f7f3; border-radius: 10px;">
                                <p style="font-weight: 600; font-size: 13px; margin-bottom: 10px;">📌 Légende:</p>
                                <div style="display: flex; gap: 20px; margin-top: 10px; flex-wrap: wrap; font-size: 12px;">
                                    <div>
                                        <div class="seat available" style="width: 35px; height: 35px; font-size: 10px;">✓</div>
                                        <small style="display: block; text-align: center;">Disponible</small>
                                    </div>
                                    <div>
                                        <div class="seat occupied" style="width: 35px; height: 35px; font-size: 10px;">✗</div>
                                        <small style="display: block; text-align: center;">Occupée</small>
                                    </div>
                                    <div>
                                        <div class="seat selected" style="width: 35px; height: 35px; font-size: 10px;">✓</div>
                                        <small style="display: block; text-align: center;">Sélectionnée</small>
                                    </div>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary" style="margin-top: 30px; width: 100%;">
                                Continuer vers le paiement →
                            </button>
                        </form>
                    </div>
                </div>

                <!-- RÉSUMÉ -->
                <div style="position: sticky; top: 100px; height: fit-content;">
                    <div class="payment-section" style="padding: 20px;">
                        <h3 style="color: #27AE60; margin-bottom: 20px; font-size: 16px;">📋 Résumé</h3>
                        
                        <div class="payment-details" style="font-size: 12px;">
                            <div class="payment-details-item">
                                <span>Trajet:</span>
                                <strong style="font-size: 11px;"><?php echo htmlspecialchars($trajet['ville_depart']); ?></strong>
                            </div>
                            <div class="payment-details-item">
                                <span>Destination:</span>
                                <strong style="font-size: 11px;"><?php echo htmlspecialchars($trajet['ville_arrivee']); ?></strong>
                            </div>
                            <div class="payment-details-item">
                                <span>Date:</span>
                                <strong><?php echo date('d/m/Y', strtotime($trajet['heure_depart'])); ?></strong>
                            </div>
                            <div class="payment-details-item">
                                <span>Heure:</span>
                                <strong><?php echo date('H:i', strtotime($trajet['heure_depart'])); ?></strong>
                            </div>
                            <div class="payment-details-item">
                                <span>Places:</span>
                                <strong id="selected_count">0</strong>
                            </div>
                            <div class="payment-details-item">
                                <span>Prix unit.:</span>
                                <strong><?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA</strong>
                            </div>
                        </div>

                        <div class="payment-details" style="background: white; border: 2px solid #27AE60; margin-top: 15px; font-size: 12px;">
                            <div class="payment-details-item">
                                <span style="font-weight: 700;">TOTAL:</span>
                                <strong style="font-size: 16px; color: #27AE60;" id="total_price">0 FCFA</strong>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <p>&copy; 2024 Touristique Express - Tous les droits réservés</p>
        </div>
    </footer>

    <script>
        const prix_unitaire = <?php echo $trajet['prix']; ?>;
        
        function updateSelection() {
            const checkboxes = document.querySelectorAll('input[name="places[]"]:checked');
            const count = checkboxes.length;
            const total = count * prix_unitaire;
            
            document.getElementById('selected_count').textContent = count;
            document.getElementById('total_price').textContent = new Intl.NumberFormat('fr-FR').format(total) + ' FCFA';
        }

        // Initialiser au chargement
        updateSelection();
    </script>
</body>
</html>
