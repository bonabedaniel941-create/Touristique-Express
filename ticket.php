<?php
session_start();
include 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$numero_reservation = isset($_GET['reservation']) ? trim($_GET['reservation']) : '';

if (empty($numero_reservation)) {
    header('Location: index.php');
    exit();
}

// Récupérer les détails de la réservation
$sql = "SELECT r.*, t.ville_depart, t.ville_arrivee, t.heure_depart, t.numero_bus, t.duree, u.nom, u.prenom, u.email, u.telephone
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.id
        JOIN utilisateurs u ON r.user_id = u.id
        WHERE r.user_id = ? AND r.numero_reservation = ?
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("is", $_SESSION['user_id'], $numero_reservation);
$stmt->execute();
$result = $stmt->get_result();
$reservation = $result->fetch_assoc();
$stmt->close();

if (!$reservation) {
    header('Location: index.php');
    exit();
}

// Récupérer toutes les places pour cette réservation
$sql_places = "SELECT numero_place FROM reservations WHERE numero_reservation = ? ORDER BY numero_place";
$stmt = $conn->prepare($sql_places);
$stmt->bind_param("s", $numero_reservation);
$stmt->execute();
$result = $stmt->get_result();
$places = [];
$total_prix = 0;
while ($row = $result->fetch_assoc()) {
    $places[] = $row['numero_place'];
    $total_prix += $reservation['prix'];
}
$stmt->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Billet - Touristique Express</title>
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

    <!-- SECTION BILLET -->
    <section>
        <div class="container">
            <h2 style="color: #27AE60; text-align: center; margin-bottom: 30px; font-size: 22px;">✓ Votre Billet de Réservation</h2>

            <div class="ticket-container">
                <div class="ticket">
                    <!-- EN-TÊTE -->
                    <div class="ticket-header">
                        <h3>🚌 TOURISTIQUE EXPRESS</h3>
                        <p class="ticket-number">BILLET N° <?php echo htmlspecialchars($numero_reservation); ?></p>
                    </div>

                    <!-- INFORMATIONS TRAJET -->
                    <div class="ticket-info">
                        <div class="ticket-row">
                            <div class="ticket-item">
                                <div class="ticket-label">DÉPART</div>
                                <div class="ticket-value"><?php echo htmlspecialchars($reservation['ville_depart']); ?></div>
                            </div>
                            <div class="ticket-item">
                                <div class="ticket-label">ARRIVÉE</div>
                                <div class="ticket-value"><?php echo htmlspecialchars($reservation['ville_arrivee']); ?></div>
                            </div>
                        </div>

                        <div class="ticket-row">
                            <div class="ticket-item">
                                <div class="ticket-label">DATE</div>
                                <div class="ticket-value"><?php echo date('d/m/Y', strtotime($reservation['heure_depart'])); ?></div>
                            </div>
                            <div class="ticket-item">
                                <div class="ticket-label">HEURE</div>
                                <div class="ticket-value"><?php echo date('H:i', strtotime($reservation['heure_depart'])); ?></div>
                            </div>
                        </div>

                        <div class="ticket-row">
                            <div class="ticket-item">
                                <div class="ticket-label">BUS</div>
                                <div class="ticket-value"><?php echo htmlspecialchars($reservation['numero_bus']); ?></div>
                            </div>
                            <div class="ticket-item">
                                <div class="ticket-label">DURÉE</div>
                                <div class="ticket-value"><?php echo htmlspecialchars($reservation['duree']); ?>h</div>
                            </div>
                        </div>

                        <div class="ticket-row">
                            <div class="ticket-item">
                                <div class="ticket-label">PLACES</div>
                                <div class="ticket-value"><?php echo implode(', ', $places); ?></div>
                            </div>
                            <div class="ticket-item">
                                <div class="ticket-label">PAIEMENT</div>
                                <div class="ticket-value" style="font-size: 12px; text-transform: uppercase;">
                                    <?php 
                                    $modes = [
                                        'espece' => 'Espèce',
                                        'orange_money' => '🟠 Orange Money',
                                        'mobile_money' => '📱 Mobile Money'
                                    ];
                                    echo isset($modes[$reservation['mode_paiement']]) ? $modes[$reservation['mode_paiement']] : $reservation['mode_paiement'];
                                    ?>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- INFORMATIONS PASSAGER -->
                    <div style="margin: 20px 0; padding: 20px; background: var(--color-light-gray); border-radius: 5px;">
                        <div class="ticket-label">👤 PASSAGER</div>
                        <div style="font-size: 16px; font-weight: 700; color: var(--color-primary);">
                            <?php echo htmlspecialchars($reservation['prenom'] . ' ' . strtoupper($reservation['nom'])); ?>
                        </div>
                        <div style="font-size: 12px; color: var(--color-dark-gray); margin-top: 5px;">
                            <?php echo htmlspecialchars($reservation['telephone']); ?> | <?php echo htmlspecialchars($reservation['email']); ?>
                        </div>
                    </div>

                    <!-- TARIF -->
                    <div class="ticket-row">
                        <div class="ticket-item">
                            <div class="ticket-label">PRIX UNITAIRE</div>
                            <div class="ticket-value"><?php echo number_format($reservation['prix'], 0, ',', ' '); ?> FCFA</div>
                        </div>
                        <div class="ticket-item">
                            <div class="ticket-label">TOTAL</div>
                            <div class="ticket-value"><?php echo number_format($total_prix, 0, ',', ' '); ?> FCFA</div>
                        </div>
                    </div>

                    <!-- STATUT -->
                    <div style="margin: 20px 0; padding: 15px; background: #D5F4E6; border-left: 4px solid #27AE60; border-radius: 5px;">
                        <div style="font-weight: 700; color: #27AE60; text-transform: uppercase;">
                            ✓ STATUT: <?php echo $reservation['statut']; ?>
                        </div>
                        <?php if ($reservation['statut'] == 'en_attente'): ?>
                            <small style="color: #1E8449; display: block; margin-top: 5px;">Paiement en attente à la gare</small>
                        <?php elseif ($reservation['statut'] == 'confirme'): ?>
                            <small style="color: #1E8449; display: block; margin-top: 5px;">Réservation confirmée et payée</small>
                        <?php endif; ?>
                    </div>

                    <!-- CODE QR SIMULÉ -->
                    <div class="ticket-footer">
                        <div style="text-align: center; padding: 15px; background: white; border-radius: 5px; margin-bottom: 10px;">
                            <div style="width: 120px; height: 120px; margin: 0 auto; background: #f0f0f0; border: 2px solid #ccc; display: flex; align-items: center; justify-content: center; border-radius: 5px; font-size: 10px; color: #999;">
                                [QR CODE]
                            </div>
                        </div>
                        <p style="font-weight: 600;">Présentez ce billet à la gare</p>
                        <p style="font-size: 11px; color: #666;">Édité le: <?php echo date('d/m/Y H:i'); ?></p>
                    </div>

                    <!-- CONDITIONS -->
                    <div style="margin-top: 20px; padding-top: 15px; border-top: 1px solid var(--color-light-gray); font-size: 11px; color: #666; line-height: 1.6;">
                        <p>✓ Conservez ce billet jusqu'au départ</p>
                        <p>✓ Présentez-vous 30 minutes avant le départ</p>
                        <p>✓ Annulation possible jusqu'à 24h avant</p>
                    </div>
                </div>

                <!-- BOUTONS D'ACTIONS -->
                <div style="display: flex; gap: 15px; margin-top: 30px; justify-content: center; flex-wrap: wrap;">
                    <button onclick="window.print();" class="btn btn-primary print-btn" style="width: auto; padding: 12px 24px;">
                        🖨️ Imprimer
                    </button>
                    <a href="download_ticket.php?reservation=<?php echo htmlspecialchars($numero_reservation); ?>" class="btn btn-secondary" style="width: auto; text-decoration: none; padding: 12px 24px;">
                        ⬇️ Télécharger PDF
                    </a>
                    <a href="mes_reservations.php" class="btn btn-secondary" style="width: auto; text-decoration: none; padding: 12px 24px;">
                        📋 Mes réservations
                    </a>
                </div>
            </div>
        </div>
    </section>

    <!-- FOOTER -->
    <footer>
        <div class="container">
            <p>&copy; 2024 Touristique Express Cameroun - Tous les droits réservés</p>
        </div>
    </footer>
</body>
</html>
