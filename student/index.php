<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$user_name = $_SESSION['user_name'];
$role = $_SESSION['role'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tableau de Bord - Système pour student</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome-6.0.0/css/all.min.css">
    <link rel="stylesheet" href="../assets/style.css">
</head>
<body>
    <div class="dashboard">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="logo">
                <h1>UNIVERSITÉ</h1>
                <div class="role - index.php:27"><?php echo ucfirst($role); ?></div>
            </div>
            
            <ul class="nav-links">
                <li><a href="#" class="active"><i class="fas fa-home"></i> Tableau de Bord</a></li>
                <li><a href="courses.php"><i class="fas fa-book"></i> Mes Cours</a></li>
                <li><a href="justifications.php"><i class="fas fa-file-upload"></i> Justifications</a></li>
            </ul>
        </div>

        <!-- Main Content -->
        <div class="main-content">
            <!-- Header -->
            <div class="header">
                <div class="welcome">
                    <h2>Bonjour, <?php echo $user_name; ?> !</h2>
                    <p>Bienvenue dans votre tableau de bord</p>
                </div>
                <div class="user-menu">
                    <a href="../logout.php" class="logout-btn">
                        <i class="fas fa-sign-out-alt"></i> Déconnexion
                    </a>
                </div>
            </div>

            <!-- Statistics -->
            <div class="stats-grid">
                <div class="stat-card">
                    <i class="fas fa-users"></i>
                    <h3>Étudiants</h3>
                    <div class="number" id="students-count">0</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-book"></i>
                    <h3>Cours</h3>
                    <div class="number" id="courses-count">0</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-calendar-check"></i>
                    <h3>Sessions</h3>
                    <div class="number" id="sessions-count">0</div>
                </div>
                <div class="stat-card">
                    <i class="fas fa-chart-line"></i>
                    <h3>Présence</h3>
                    <div class="number" id="attendance-rate">0%</div>
                </div>
            </div>

            <!-- Quick Actions -->
            <div class="quick-actions">
                <h3>Actions Rapides</h3>
                <div class="action-buttons">
                    <a href="courses.php" class="action-btn">Voir Mes Cours</a>
                    <a href="justifications.php" class="action-btn">Justifier Absence</a>
                </div>
            </div>
        </div>
    </div>

    <script>
        $(document).ready(function() {
            $('.stat-card').each(function(i) {
                $(this).delay(i * 200).animate({opacity: 1}, 800);
            });

           
            setTimeout(() => {
                $('#students-count').text('150').addClass('animated');
                $('#courses-count').text('12').addClass('animated');
                $('#sessions-count').text('45').addClass('animated');
                $('#attendance-rate').text('85%').addClass('animated');
            }, 1000);
        });
    </script>
</body>
</html>