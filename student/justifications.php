<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header('Location: ../login.php');
    exit();
}

include '../includes/config.php';

$student_id = $_SESSION['user_id'];
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_POST['submit_justification'])) {
    $attendance_id = $_POST['attendance_id'];
    $reason = trim($_POST['reason']);
    
    $file_path = '';
    if (isset($_FILES['justification_file']) && $_FILES['justification_file']['error'] == 0) {
        $upload_dir = '../uploads/justifications/';
        if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
        }
        
        $file_name = time() . '_' . basename($_FILES['justification_file']['name']);
        $file_path = $upload_dir . $file_name;
        
        if (move_uploaded_file($_FILES['justification_file']['tmp_name'], $file_path)) {
            $file_path = 'uploads/justifications/' . $file_name;
        } else {
            $error = "Erreur lors de l'upload du fichier";
        }
    }
    
    if (empty($error)) {
        $stmt = $pdo->prepare("INSERT INTO justifications (attendance_id, reason, file_path) VALUES (?, ?, ?)");
        if ($stmt->execute([$attendance_id, $reason, $file_path])) {
            $success = "Justification soumise avec succès !";
        } else {
            $error = "Erreur lors de la soumission de la justification";
        }
    }
}

$stmt = $pdo->prepare("
    SELECT a.id, s.session_date, c.name as course_name, u.name as professor_name
    FROM attendance a
    JOIN sessions s ON a.session_id = s.id
    JOIN courses c ON s.course_id = c.id
    JOIN users u ON c.professor_id = u.id
    WHERE a.student_id = ? 
    AND a.status = 'absent'
    AND NOT EXISTS (
        SELECT 1 FROM justifications j WHERE j.attendance_id = a.id
    )
    ORDER BY s.session_date DESC
");
$stmt->execute([$student_id]);
$unjustified_absences = $stmt->fetchAll();

$stmt = $pdo->prepare("
    SELECT j.*, s.session_date, c.name as course_name, j.status
    FROM justifications j
    JOIN attendance a ON j.attendance_id = a.id
    JOIN sessions s ON a.session_id = s.id
    JOIN courses c ON s.course_id = c.id
    WHERE a.student_id = ?
    ORDER BY j.created_at DESC
");
$stmt->execute([$student_id]);
$justifications = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Justifications - Étudiant</title>
    <script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            max-width: 1200px;
            margin: 0 auto;
        }

        .header {
            background: rgba(255, 255, 255, 0.95);
            padding: 25px;
            border-radius: 15px;
            margin-bottom: 30px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .welcome h1 {
            color: #333;
            margin-bottom: 5px;
        }

        .welcome p {
            color: #666;
        }

        .user-menu {
            display: flex;
            align-items: center;
            gap: 15px;
        }

        .logout-btn, .back-btn {
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .back-btn { background: #667eea; }
        .logout-btn { background: #ff4757; }

        .back-btn:hover { background: #5a6fd8; }
        .logout-btn:hover { background: #ff3742; }

        
        .tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px 15px 0 0;
            overflow: hidden;
            margin-bottom: 0;
        }

        .tab {
            padding: 15px 30px;
            cursor: pointer;
            background: #f8f9fa;
            border: none;
            flex: 1;
            text-align: center;
            transition: background 0.3s ease;
            font-size: 1em;
        }

        .tab.active {
            background: white;
            font-weight: bold;
            color: #667eea;
            border-bottom: 3px solid #667eea;
        }

        .tab-content {
            display: none;
            background: white;
            padding: 30px;
            border-radius: 0 0 15px 15px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
        }

        .tab-content.active {
            display: block;
        }

        
        .absence-card, .justification-card {
            background: #f8f9fa;
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
            border-left: 4px solid #dc3545;
        }

        .justification-card {
            border-left-color: #ffc107;
        }

        .justification-card.approved {
            border-left-color: #28a745;
        }

        .justification-card.rejected {
            border-left-color: #dc3545;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 10px;
        }

        .course-name {
            font-weight: bold;
            color: #333;
        }

        .session-date {
            color: #666;
        }

        .status {
            padding: 5px 10px;
            border-radius: 15px;
            font-size: 0.8em;
            font-weight: bold;
        }

        .status-pending { background: #fff3cd; color: #856404; }
        .status-approved { background: #d4edda; color: #155724; }
        .status-rejected { background: #f8d7da; color: #721c24; }

        
        .justification-form {
            background: #f8f9fa;
            padding: 20px;
            border-radius: 10px;
            margin-top: 15px;
        }

        .form-group {
            margin-bottom: 15px;
        }

        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: bold;
            color: #333;
        }

        .form-group select, .form-group textarea, .form-group input[type="file"] {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 1em;
        }

        .form-group textarea {
            height: 100px;
            resize: vertical;
        }

        .btn {
            padding: 12px 25px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-size: 1em;
            transition: background 0.3s ease;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a6fd8;
        }

        .btn-secondary {
            background: #6c757d;
            color: white;
        }

        .btn-secondary:hover {
            background: #5a6268;
        }

        .empty-state {
            text-align: center;
            padding: 40px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 3em;
            margin-bottom: 15px;
            color: #ddd;
        }

        .file-info {
            font-size: 0.9em;
            color: #666;
            margin-top: 5px;
        }

        .alert {
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }

        .alert-success { background: #d4edda; color: #155724; border: 1px solid #c3e6cb; }
        .alert-error { background: #f8d7da; color: #721c24; border: 1px solid #f5c6cb; }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="welcome">
                <h1>Justification des Absences</h1>
                <p>Soumettez vos justifications pour vos absences</p>
            </div>
            <div class="user-menu">
                <a href="courses.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Mes Cours
                </a>
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>

        <!-- Tabs -->
        <div class="tabs">
            <button class="tab active" onclick="openTab('new-justification')">
                <i class="fas fa-plus-circle"></i> Nouvelle Justification
            </button>
            <button class="tab" onclick="openTab('my-justifications')">
                <i class="fas fa-history"></i> Mes Justifications
            </button>
        </div>

        <!-- New Justification Tab -->
        <div id="new-justification" class="tab-content active">
            <h2><i class="fas fa-file-upload"></i> Justifier une Absence</h2>
            
            <?php if ($success): ?>
                <div class="alert alertsuccess - justifications.php:349"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alerterror - justifications.php:353"><?php echo $error; ?></div>
            <?php endif; ?>

            <?php if (empty($unjustified_absences)): ?>
                <div class="empty-state">
                    <i class="fas fa-check-circle"></i>
                    <h3>Aucune absence à justifier</h3>
                    <p>Vous n'avez aucune absence non justifiée pour le moment.</p>
                </div>
            <?php else: ?>
                <?php foreach ($unjustified_absences as $absence): ?>
                    <div class="absence-card">
                        <div class="card-header">
                            <div class="coursename - justifications.php:366"><?php echo htmlspecialchars($absence['course_name']); ?></div>
                            <div class="session-date">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('d/m/Y - justifications.php:369', strtotime($absence['session_date'])); ?>
                            </div>
                        </div>
                        <p><i class="fas fausertie - justifications.php:372"></i> Professeur: <?php echo htmlspecialchars($absence['professor_name']); ?></p>
                        
                        <form method="POST" enctype="multipart/form-data" class="justification-form">
                            <input type="hidden - justifications.php:375" name="attendance_id" value="<?php echo $absence['id']; ?>">
                            
                            <div class="form-group">
                                <label for="reason_<?php echo $absence['id']; ?> - justifications.php:378">Motif de l'absence :</label>
                                <textarea name="reason - justifications.php:379" id="reason_<?php echo $absence['id']; ?>" 
                                          placeholder="Expliquez les raisons de votre absence..." required></textarea>
                            </div>
                            
                            <div class="form-group">
                                <label for="file_<?php echo $absence['id']; ?> - justifications.php:384">Pièce justificative (optionnel) :</label>
                                <input type="file - justifications.php:385" name="justification_file" id="file_<?php echo $absence['id']; ?>" 
                                       accept=".pdf,.jpg,.jpeg,.png,.doc,.docx">
                                <div class="file-info">Formats acceptés: PDF, JPG, PNG, DOC (Max: 5MB)</div>
                            </div>
                            
                            <button type="submit" name="submit_justification" class="btn btn-primary">
                                <i class="fas fa-paper-plane"></i> Soumettre la Justification
                            </button>
                        </form>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

        <!-- My Justifications Tab -->
        <div id="my-justifications" class="tab-content">
            <h2><i class="fas fa-history"></i> Historique des Justifications</h2>
            
            <?php if (empty($justifications)): ?>
                <div class="empty-state">
                    <i class="fas fa-file-alt"></i>
                    <h3>Aucune justification soumise</h3>
                    <p>Vous n'avez pas encore soumis de justifications.</p>
                </div>
            <?php else: ?>
                <?php foreach ($justifications as $justification): ?>
                    <div class="justificationcard <?php echo $justification['status']; ?> - justifications.php:411">
                        <div class="card-header">
                            <div class="coursename - justifications.php:413"><?php echo htmlspecialchars($justification['course_name']); ?></div>
                            <div class="session-date">
                                <i class="fas fa-calendar"></i>
                                <?php echo date('d/m/Y - justifications.php:416', strtotime($justification['session_date'])); ?>
                            </div>
                            <div class="status status<?php echo $justification['status']; ?> - justifications.php:418">
                                <?php 
                                $status_text = [
                                    'pending' => 'En attente',
                                    'approved' => 'Approuvée', 
                                    'rejected' => 'Rejetée'
                                ];
                                echo $status_text[$justification['status - justifications.php:425']];
                                ?>
                            </div>
                        </div>
                        
                        <p><strong>Motif :</strong> <?php echo nl2br(htmlspecialchars($justification['reason - justifications.php:430'])); ?></p>
                        
                        <?php if (!empty($justification['file_path'])): ?>
                            <p class="file-info">
                                <i class="fas fa-paperclip"></i>
                                <strong>Fichier joint :</strong> 
                                <a href="../<?php echo $justification['file_path']; ?> - justifications.php:436" target="_blank">
                                    Voir le document
                                </a>
                            </p>
                        <?php endif; ?>
                        
                        <p class="file-info">
                            <i class="fas fa-clock"></i>
                            Soumis le : <?php echo date('d/m/Y à H:i - justifications.php:444', strtotime($justification['created_at'])); ?>
                        </p>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        function openTab(tabName) {
           
            $('.tab-content').removeClass('active');
            $('.tab').removeClass('active');
            
           
            $('#' + tabName).addClass('active');
            event.currentTarget.classList.add('active');
        }

        $(document).ready(function() {
            
            $('.absence-card, .justification-card').each(function(i) {
                $(this).css('opacity', 0)
                       .delay(i * 100)
                       .animate({opacity: 1}, 600);
            });
        });
    </script>
</body>
</html>