<?php
session_start();
include 'config/database.php';

// Vérifier si l'utilisateur est connecté
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

// Récupérer les statistiques
$sql_stats = "SELECT 
    COUNT(*) as total_reservations,
    SUM(CASE WHEN statut = 'confirme' THEN 1 ELSE 0 END) as reservations_confirmees,
    SUM(CASE WHEN statut = 'annulee' THEN 1 ELSE 0 END) as reservations_annulees
FROM reservations 
WHERE user_id = ?";

$stmt = $conn->prepare($sql_stats);
$stmt->bind_param("i", $_SESSION['user_id']);
$stmt->execute();
$result = $stmt->get_result();
$stats = $result->fetch_assoc();
$stmt->close();

// Récupérer les prochains trajets
$sql_trajets = "SELECT * FROM trajets ORDER BY heure_depart ASC LIMIT 5";
$result = $conn->query($sql_trajets);
$trajets_populaires = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Accueil - Touristique Express Cameroun</title>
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

    <!-- HERO SECTION -->
    <section class="hero-section">
        <div class="container">
            <h2>Bienvenue sur Touristique Express</h2>
            <p>La plateforme de réservation de billets de bus au Cameroun</p>
            <a href="reservations.php" class="btn btn-primary" style="display: inline-block; width: auto; padding: 14px 36px; font-size: 16px;">
                🎫 Réserver un billet
            </a>
        </div>
    </section>

    <!-- STATISTIQUES -->
    <section>
        <div class="container">
            <h2 style="color: #27AE60; text-align: center; margin-bottom: 40px; font-size: 20px;">📊 Vos Statistiques</h2>
            
            <div class="stats-container">
                <!-- TOTAL RÉSERVATIONS -->
                <div style="background: linear-gradient(135deg, #27AE60 0%, #1E8449 100%); color: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <div style="font-size: 12px; opacity: 0.9; margin-bottom: 10px; font-weight: 600;">TOTAL RÉSERVATIONS</div>
                    <div class="stat-number"><?php echo $stats['total_reservations']; ?></div>
                    <div style="font-size: 12px; opacity: 0.8;">billets réservés</div>
                </div>

                <!-- RÉSERVATIONS CONFIRMÉES -->
                <div style="background: linear-gradient(135deg, #3498DB 0%, #2980B9 100%); color: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <div style="font-size: 12px; opacity: 0.9; margin-bottom: 10px; font-weight: 600;">CONFIRMÉES</div>
                    <div class="stat-number"><?php echo $stats['reservations_confirmees']; ?></div>
                    <div style="font-size: 12px; opacity: 0.8;">réservations actives</div>
                </div>

                <!-- RÉSERVATIONS ANNULÉES -->
                <div style="background: linear-gradient(135deg, #E74C3C 0%, #C0392B 100%); color: white; padding: 30px; border-radius: 10px; box-shadow: 0 5px 15px rgba(0,0,0,0.1);">
                    <div style="font-size: 12px; opacity: 0.9; margin-bottom: 10px; font-weight: 600;">ANNULÉES</div>
                    <div class="stat-number"><?php echo $stats['reservations_annulees']; ?></div>
                    <div style="font-size: 12px; opacity: 0.8;">réservations annulées</div>
                </div>
            </div>
        </div>
    </section>

    <!-- SERVICES -->
    <section style="background: #f8f9f9; padding: 60px 0;">
        <div class="container">
            <h2 style="color: #27AE60; text-align: center; margin-bottom: 40px; font-size: 20px;">✨ Nos Services</h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 25px;">
                <!-- SERVICE 1 -->
                <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                    <div style="font-size: 42px; margin-bottom: 15px;">🔍</div>
                    <h3 style="color: #27AE60; margin-bottom: 15px; font-size: 16px;">Recherche Facile</h3>
                    <p style="color: #666; line-height: 1.6; font-size: 13px;">
                        Recherchez des trajets en quelques clics entre les villes du Cameroun.
                    </p>
                </div>

                <!-- SERVICE 2 -->
                <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                    <div style="font-size: 42px; margin-bottom: 15px;">💳</div>
                    <h3 style="color: #27AE60; margin-bottom: 15px; font-size: 16px;">Paiements Flexibles</h3>
                    <p style="color: #666; line-height: 1.6; font-size: 13px;">
                        Payez en espèce, Orange Money ou Mobile Money. Sécurisé et instantané.
                    </p>
                </div>

                <!-- SERVICE 3 -->
                <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                    <div style="font-size: 42px; margin-bottom: 15px;">🎫</div>
                    <h3 style="color: #27AE60; margin-bottom: 15px; font-size: 16px;">Billets Numériques</h3>
                    <p style="color: #666; line-height: 1.6; font-size: 13px;">
                        Recevez vos billets par email. Imprimez-les ou présentez-les sur votre téléphone.
                    </p>
                </div>

                <!-- SERVICE 4 -->
                <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                    <div style="font-size: 42px; margin-bottom: 15px;">🔄</div>
                    <h3 style="color: #27AE60; margin-bottom: 15px; font-size: 16px;">Annulation Facile</h3>
                    <p style="color: #666; line-height: 1.6; font-size: 13px;">
                        Annulez jusqu'à 24h avant le départ. Remboursement garanti.
                    </p>
                </div>

                <!-- SERVICE 5 -->
                <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                    <div style="font-size: 42px; margin-bottom: 15px;">📱</div>
                    <h3 style="color: #27AE60; margin-bottom: 15px; font-size: 16px;">Disponible 24/7</h3>
                    <p style="color: #666; line-height: 1.6; font-size: 13px;">
                        Réservez n'importe quand, n'importe où. Sur ordinateur ou mobile.
                    </p>
                </div>

                <!-- SERVICE 6 -->
                <div style="background: white; padding: 30px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center;">
                    <div style="font-size: 42px; margin-bottom: 15px;">🛡️</div>
                    <h3 style="color: #27AE60; margin-bottom: 15px; font-size: 16px;">Sécurisé</h3>
                    <p style="color: #666; line-height: 1.6; font-size: 13px;">
                        Vos données sont protégées. Transactions sécurisées et chiffrées.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- VILLES DESSERVIES -->
    <section>
        <div class="container">
            <h2 style="color: #27AE60; text-align: center; margin-bottom: 40px; font-size: 20px;">🇨🇲 Villes Desservies au Cameroun</h2>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(180px, 1fr)); gap: 20px;">
                <?php
                $villes = ['Yaoundé', 'Douala', 'Bafoussam', 'Maroua', 'Garoua', 'Buea', 'Bamenda', 'Kumba', 'Limbe', 'Dschang', 'Ngaoundéré', 'Edéa', 'Kribi', 'Bertoua'];
                foreach ($villes as $ville):
                ?>
                    <div style="background: white; padding: 20px; border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.05); text-align: center; cursor: pointer; transition: all 0.3s;" onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 25px rgba(0,0,0,0.15)';" onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.05)';">
                        <div style="font-size: 28px; margin-bottom: 10px;">📍</div>
                        <div style="font-weight: 600; color: #27AE60; font-size: 14px;">
                            <?php echo $ville; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- CTA SECTION -->
    <section style="background: linear-gradient(135deg, #27AE60 0%, #1E8449 100%); color: white; padding: 60px 0; text-align: center;">
        <div class="container">
            <h2 style="font-size: 32px; margin-bottom: 20px;">Prêt à réserver votre billet?</h2>
            <p style="font-size: 16px; margin-bottom: 30px; opacity: 0.9;">
                Réservez en moins de 5 minutes et voyagez confortablement
            </p>
            <a href="reservations.php" class="btn btn-primary" style="display: inline-block; width: auto; padding: 14px 36px; font-size: 16px; background-color: white; color: #27AE60; font-weight: 700;">
                Commencer →
            </a>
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
