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

// Générer le PDF
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Télécharger Billet - Touristique Express</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            padding: 20px;
        }
        .pdf-preview {
            background: white;
            max-width: 600px;
            margin: 0 auto;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 0 20px rgba(0,0,0,0.1);
        }
        .ticket {
            border: 3px dashed #27AE60;
            padding: 30px;
            border-radius: 10px;
        }
        .header {
            text-align: center;
            border-bottom: 2px solid #27AE60;
            padding-bottom: 20px;
            margin-bottom: 20px;
        }
        .header h2 {
            color: #27AE60;
            margin: 0;
        }
        .number {
            font-size: 12px;
            color: #666;
            letter-spacing: 2px;
        }
        .row {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 15px;
        }
        .item {
            padding: 10px;
            background: #f0f7f3;
            border-radius: 5px;
        }
        .label {
            font-size: 11px;
            font-weight: bold;
            color: #666;
            margin-bottom: 5px;
        }
        .value {
            font-size: 16px;
            font-weight: bold;
            color: #27AE60;
        }
        .total {
            border: 2px solid #27AE60;
            padding: 20px;
            text-align: center;
            border-radius: 5px;
            margin: 20px 0;
        }
        .total-value {
            font-size: 24px;
            font-weight: bold;
            color: #27AE60;
        }
        .button-group {
            text-align: center;
            margin-top: 30px;
        }
        button {
            padding: 12px 24px;
            margin: 5px;
            background: #27AE60;
            color: white;
            border: none;
            border-radius: 5px;
            cursor: pointer;
            font-weight: bold;
        }
        button:hover {
            background: #1E8449;
        }
        @media print {
            body {
                background: white;
            }
            .button-group {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="pdf-preview">
        <div class="ticket">
            <div class="header">
                <h2>🚌 TOURISTIQUE EXPRESS</h2>
                <div class="number">BILLET N° <?php echo htmlspecialchars($numero_reservation); ?></div>
            </div>

            <div class="row">
                <div class="item">
                    <div class="label">DÉPART</div>
                    <div class="value"><?php echo htmlspecialchars($reservation['ville_depart']); ?></div>
                </div>
                <div class="item">
                    <div class="label">ARRIVÉE</div>
                    <div class="value"><?php echo htmlspecialchars($reservation['ville_arrivee']); ?></div>
                </div>
            </div>

            <div class="row">
                <div class="item">
                    <div class="label">DATE</div>
                    <div class="value"><?php echo date('d/m/Y', strtotime($reservation['heure_depart'])); ?></div>
                </div>
                <div class="item">
                    <div class="label">HEURE</div>
                    <div class="value"><?php echo date('H:i', strtotime($reservation['heure_depart'])); ?></div>
                </div>
            </div>

            <div class="row">
                <div class="item">
                    <div class="label">BUS</div>
                    <div class="value"><?php echo htmlspecialchars($reservation['numero_bus']); ?></div>
                </div>
                <div class="item">
                    <div class="label">PLACES</div>
                    <div class="value"><?php echo implode(', ', $places); ?></div>
                </div>
            </div>

            <div style="padding: 20px; background: #f0f7f3; border-radius: 5px; margin: 20px 0;">
                <div class="label">PASSAGER</div>
                <div style="font-size: 16px; font-weight: bold; color: #27AE60;">
                    <?php echo htmlspecialchars($reservation['prenom'] . ' ' . strtoupper($reservation['nom'])); ?>
                </div>
                <div style="font-size: 12px; color: #666; margin-top: 5px;">
                    <?php echo htmlspecialchars($reservation['telephone']); ?>
                </div>
            </div>

            <div class="total">
                <div class="label">MONTANT TOTAL</div>
                <div class="total-value"><?php echo number_format($total_prix, 0, ',', ' '); ?> FCFA</div>
            </div>

            <div style="text-align: center; font-size: 12px; color: #666; padding-top: 20px; border-top: 1px solid #ddd;">
                <p>✓ Conservez ce billet jusqu'au départ</p>
                <p>✓ Présentez-vous 30 minutes avant</p>
                <p>Édité le: <?php echo date('d/m/Y H:i'); ?></p>
            </div>
        </div>

        <div class="button-group">
            <button onclick="window.print()">🖨️ Imprimer</button>
            <button onclick="window.history.back()">← Retour</button>
        </div>
    </div>

    <?php
    // Auto-print si demandé
    if (isset($_GET['print'])) {
        echo '<script>window.print();</script>';
    }
    ?>
</body>
</html>
