<?php
session_start();
include 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Récupérer les données de la session
$trajet_id = isset($_SESSION['selected_trajet_id']) ? intval($_SESSION['selected_trajet_id']) : 0;
$places = isset($_SESSION['selected_places']) ? $_SESSION['selected_places'] : [];

if ($trajet_id == 0 || empty($places)) {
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

$nombre_places = count($places);
$prix_total = $trajet['prix'] * $nombre_places;
$mode_paiement = isset($_POST['mode_paiement']) ? $_POST['mode_paiement'] : '';

// Traiter le paiement
if ($_SERVER['REQUEST_METHOD'] == 'POST' && !empty($mode_paiement)) {
    
    if ($mode_paiement == 'espece' || $mode_paiement == 'orange_money' || $mode_paiement == 'mobile_money') {
        // Créer une réservation
        $numero_reservation = 'TE' . date('YmdHis') . mt_rand(1000, 9999);
        $statut = ($mode_paiement == 'espece') ? 'en_attente' : 'confirme';
        
        $erreur_insertion = false;
        
        foreach ($places as $place) {
            $place = intval($place);
            $sql_insert = "INSERT INTO reservations (user_id, trajet_id, numero_place, prix, mode_paiement, statut, numero_reservation) 
                           VALUES (?, ?, ?, ?, ?, ?, ?)";
            $stmt = $conn->prepare($sql_insert);
            if (!$stmt) {
                $erreur_insertion = true;
                break;
            }
            $stmt->bind_param("iiissss", $_SESSION['user_id'], $trajet_id, $place, $trajet['prix'], $mode_paiement, $statut, $numero_reservation);
            if (!$stmt->execute()) {
                $erreur_insertion = true;
                $stmt->close();
                break;
            }
            $stmt->close();
        }
        
        if (!$erreur_insertion) {
            // Mettre à jour les places disponibles
            $sql_update = "UPDATE trajets SET places_disponibles = places_disponibles - ? WHERE id = ?";
            $stmt = $conn->prepare($sql_update);
            $stmt->bind_param("ii", $nombre_places, $trajet_id);
            $stmt->execute();
            $stmt->close();
            
            // Créer une transaction si paiement mobile
            if ($mode_paiement != 'espece') {
                $numero_transaction = 'TX' . date('YmdHis') . mt_rand(1000, 9999);
                $sql_transaction = "INSERT INTO transactions (user_id, numero_transaction, montant, mode_paiement, statut) 
                                    VALUES (?, ?, ?, ?, 'confirme')";
                $stmt = $conn->prepare($sql_transaction);
                $stmt->bind_param("isds", $_SESSION['user_id'], $numero_transaction, $prix_total, $mode_paiement);
                $stmt->execute();
                $stmt->close();
            }
            
            // Nettoyer la session
            unset($_SESSION['selected_trajet_id']);
            unset($_SESSION['selected_places']);
            
            // Rediriger vers le ticket
            header('Location: ticket.php?reservation=' . $numero_reservation);
            exit();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Paiement - Touristique Express</title>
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

    <!-- SECTION DE PAIEMENT -->
    <section>
        <div class="container">
            <h2 style="color: #27AE60; margin-bottom: 30px; font-size: 20px;">💳 Sélectionner le mode de paiement</h2>

            <div style="display: grid; grid-template-columns: 1fr 320px; gap: 30px;">
                <!-- MODES DE PAIEMENT -->
                <div>
                    <div class="payment-section">
                        <h3 style="color: #27AE60; margin-bottom: 30px; font-size: 16px;">Choisissez votre mode de paiement</h3>

                        <form method="POST">
                            <div class="payment-methods">
                                <!-- ESPÈCE -->
                                <label class="payment-method">
                                    <input type="radio" name="mode_paiement" value="espece" required onchange="updatePaymentInfo()">
                                    <div class="payment-icon">💵</div>
                                    <div style="font-weight: 600; font-size: 14px;">Espèce</div>
                                    <small style="color: #666; margin-top: 8px; display: block; font-size: 12px;">Payez à la gare</small>
                                </label>

                                <!-- ORANGE MONEY -->
                                <label class="payment-method">
                                    <input type="radio" name="mode_paiement" value="orange_money" required onchange="updatePaymentInfo()">
                                    <div class="payment-icon">🟠</div>
                                    <div style="font-weight: 600; font-size: 14px;">Orange Money</div>
                                    <small style="color: #666; margin-top: 8px; display: block; font-size: 12px;">Paiement mobile</small>
                                </label>

                                <!-- MOBILE MONEY -->
                                <label class="payment-method">
                                    <input type="radio" name="mode_paiement" value="mobile_money" required onchange="updatePaymentInfo()">
                                    <div class="payment-icon">📱</div>
                                    <div style="font-weight: 600; font-size: 14px;">Mobile Money</div>
                                    <small style="color: #666; margin-top: 8px; display: block; font-size: 12px;">Paiement par SMS</small>
                                </label>
                            </div>

                            <div id="payment-details-section" style="display: none; margin-top: 30px; padding: 20px; background: #f0f7f3; border-radius: 10px;">
                                <h4 style="color: #27AE60; margin-bottom: 15px; font-size: 14px;">ℹ️ Instructions</h4>
                                <div id="payment-instructions" style="font-size: 12px; line-height: 1.8;"></div>
                            </div>

                            <button type="submit" class="btn btn-primary" style="margin-top: 30px; width: 100%; display: none;" id="confirm-payment">
                                ✓ Confirmer et payer
                            </button>
                        </form>
                    </div>
                </div>

                <!-- RÉSUMÉ DE COMMANDE -->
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
                                <span>Places:</span>
                                <strong><?php echo implode(', ', array_map('intval', $places)); ?></strong>
                            </div>
                            <div class="payment-details-item">
                                <span>Quantité:</span>
                                <strong><?php echo $nombre_places; ?></strong>
                            </div>
                            <div class="payment-details-item">
                                <span>Prix/place:</span>
                                <strong><?php echo number_format($trajet['prix'], 0, ',', ' '); ?> FCFA</strong>
                            </div>
                        </div>

                        <div class="payment-details" style="background: white; border: 2px solid #27AE60; margin-top: 15px; font-size: 12px;">
                            <div class="payment-details-item">
                                <span style="font-weight: 700;">TOTAL:</span>
                                <strong style="font-size: 16px; color: #27AE60;"><?php echo number_format($prix_total, 0, ',', ' '); ?> FCFA</strong>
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
        const instructions = {
            espece: '<p>✓ Votre réservation sera mise en attente</p><p>✓ Recevez un code par SMS</p><p>✓ Payez à la gare dans les 2h</p>',
            orange_money: '<p>✓ Vous recevrez une demande de paiement</p><p>✓ Validez avec votre PIN Orange</p><p>✓ Billet confirmé immédiatement</p><p>⚠️ Frais: 2% du montant</p>',
            mobile_money: '<p>✓ Vous recevrez un SMS</p><p>✓ Répondez avec votre PIN</p><p>✓ Billet confirmé immédiatement</p><p>⚠️ Frais: 3% du montant</p>'
        };

        function updatePaymentInfo() {
            const selected = document.querySelector('input[name="mode_paiement"]:checked');
            const detailsSection = document.getElementById('payment-details-section');
            const instructionsDiv = document.getElementById('payment-instructions');
            const confirmButton = document.getElementById('confirm-payment');

            if (selected) {
                instructionsDiv.innerHTML = instructions[selected.value];
                detailsSection.style.display = 'block';
                confirmButton.style.display = 'block';
                
                document.querySelectorAll('.payment-method').forEach(method => {
                    method.classList.remove('selected');
                });
                selected.closest('.payment-method').classList.add('selected');
            }
        }
    </script>
</body>
</html>
