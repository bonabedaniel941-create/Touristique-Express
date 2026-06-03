<?php
session_start();
include 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$error = '';
$reservation_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Traiter l'annulation
if ($_SERVER['REQUEST_METHOD'] == 'POST' && $reservation_id > 0) {
    // Vérifier que la réservation appartient à l'utilisateur
    $sql_check = "SELECT r.id, r.trajet_id, r.numero_place, t.heure_depart 
                  FROM reservations r 
                  JOIN trajets t ON r.trajet_id = t.id
                  WHERE r.id = ? AND r.user_id = ? AND r.statut IN ('confirme', 'en_attente')";
    
    $stmt = $conn->prepare($sql_check);
    $stmt->bind_param("ii", $reservation_id, $_SESSION['user_id']);
    $stmt->execute();
    $result = $stmt->get_result();
    $reservation = $result->fetch_assoc();
    $stmt->close();

    if ($reservation) {
        // Vérifier si on peut annuler (24h avant)
        $date_depart = strtotime($reservation['heure_depart']);
        $maintenant = time();
        $diff = $date_depart - $maintenant;

        if ($diff > 86400) { // Plus de 24h
            // Mettre à jour le statut de la réservation
            $sql_cancel = "UPDATE reservations SET statut = 'annulee' WHERE id = ?";
            $stmt = $conn->prepare($sql_cancel);
            $stmt->bind_param("i", $reservation_id);
            $stmt->execute();
            $stmt->close();

            // Augmenter les places disponibles
            $sql_update = "UPDATE trajets SET places_disponibles = places_disponibles + 1 WHERE id = ?";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("i", $reservation['trajet_id']);
            $stmt->execute();
            $stmt->close();

            $error = "success:Réservation annulée avec succès! La place a été libérée.";
        } else {
            $error = "Erreur: L'annulation est possible jusqu'à 24h avant le départ.";
        }
    } else {
        $error = "Erreur: Impossible d'annuler cette réservation.";
    }
}

// Récupérer les réservations de l'utilisateur
$sql = "SELECT r.*, t.ville_depart, t.ville_arrivee, t.heure_depart, t.numero_bus, t.prix
        FROM reservations r
        JOIN trajets t ON r.trajet_id = t.id
        WHERE r.user_id = ?
        ORDER BY t.heure_depart DESC";

$stmt = $conn->prepare($sql);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$reservations = $result->fetch_all(MYSQLI_ASSOC);
$stmt->close();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Réservations - Touristique Express</title>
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

    <!-- SECTION RÉSERVATIONS -->
    <section>
        <div class="container">
            <h2 style="color: #27AE60; margin-bottom: 30px; font-size: 20px;">📋 Mes Réservations</h2>

            <?php if (strpos($error, 'success:') === 0): ?>
                <div class="alert alert-success"><?php echo str_replace('success:', '', $error); ?></div>
            <?php elseif (!empty($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if (empty($reservations)): ?>
                <div style="text-align: center; padding: 50px 0; background: white; border-radius: 10px;">
                    <h3 style="color: #666; margin-bottom: 20px; font-size: 18px;">Aucune réservation trouvée</h3>
                    <p style="color: #999; margin-bottom: 20px; font-size: 14px;">Vous n'avez pas encore réservé de billet.</p>
                    <a href="reservations.php" class="btn btn-primary" style="display: inline-block; width: auto; padding: 12px 24px;">
                        Réserver un billet
                    </a>
                </div>
            <?php else: ?>
                <div style="overflow-x: auto;">
                    <table class="reservations-table">
                        <thead>
                            <tr>
                                <th>N° Réservation</th>
                                <th>Trajet</th>
                                <th>Date & Heure</th>
                                <th>Place</th>
                                <th>Prix</th>
                                <th>Paiement</th>
                                <th>Statut</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reservations as $res): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars(substr($res['numero_reservation'], 0, 12)); ?>...</strong></td>
                                    <td><?php echo htmlspecialchars($res['ville_depart']); ?> → <?php echo htmlspecialchars($res['ville_arrivee']); ?></td>
                                    <td><?php echo date('d/m/Y H:i', strtotime($res['heure_depart'])); ?></td>
                                    <td><strong><?php echo $res['numero_place']; ?></strong></td>
                                    <td><?php echo number_format($res['prix'], 0, ',', ' '); ?> FCFA</td>
                                    <td>
                                        <?php 
                                        $modes = [
                                            'espece' => '💵 Espèce',
                                            'orange_money' => '🟠 Orange Money',
                                            'mobile_money' => '📱 Mobile Money'
                                        ];
                                        echo isset($modes[$res['mode_paiement']]) ? $modes[$res['mode_paiement']] : $res['mode_paiement'];
                                        ?>
                                    </td>
                                    <td>
                                        <span class="status-badge status-<?php echo str_replace('_', '-', $res['statut']); ?>">
                                            <?php 
                                            $statuts = [
                                                'confirme' => '✓ Confirmée',
                                                'en_attente' => '⏳ En attente',
                                                'annulee' => '✕ Annulée'
                                            ];
                                            echo isset($statuts[$res['statut']]) ? $statuts[$res['statut']] : $res['statut'];
                                            ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 12px;">
                                        <a href="ticket.php?reservation=<?php echo htmlspecialchars($res['numero_reservation']); ?>" class="btn btn-small btn-primary" style="display: inline-block; text-decoration: none; margin-bottom: 5px; padding: 6px 12px;">
                                            🎫
                                        </a>

                                        <?php 
                                        $date_depart = strtotime($res['heure_depart']);
                                        $maintenant = time();
                                        $diff = $date_depart - $maintenant;
                                        $peut_annuler = ($diff > 86400) && ($res['statut'] != 'annulee'); 
                                        ?>

                                        <?php if ($peut_annuler): ?>
                                            <form method="POST" style="display: inline;" onsubmit="return confirm('Êtes-vous sûr de vouloir annuler?');">
                                                <button type="submit" class="btn btn-small btn-danger" style="display: inline-block; padding: 6px 12px;">
                                                    ✕
                                                </button>
                                                <input type="hidden" name="id" value="<?php echo $res['id']; ?>">
                                            </form>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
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
