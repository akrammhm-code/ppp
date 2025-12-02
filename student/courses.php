<?php
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role'] != 'student') {
    header('Location: ../login.php');
    exit();
}

include '../includes/config.php';

$student_id = $_SESSION['user_id'];


$stmt = $pdo->prepare("
    SELECT c.*, u.name as professor_name 
    FROM courses c 
    JOIN users u ON c.professor_id = u.id 
    JOIN student_courses sc ON c.id = sc.course_id 
    WHERE sc.student_id = ?
");
$stmt->execute([$student_id]);
$courses = $stmt->fetchAll();


foreach ($courses as &$course) {
    $stmt = $pdo->prepare("
        SELECT 
            COUNT(*) as total_sessions,
            SUM(CASE WHEN a.status = 'present' THEN 1 ELSE 0 END) as present_sessions
        FROM sessions s 
        LEFT JOIN attendance a ON s.id = a.session_id AND a.student_id = ?
        WHERE s.course_id = ?
    ");
    $stmt->execute([$student_id, $course['id']]);
    $stats = $stmt->fetch();
    
    $course['total_sessions'] = $stats['total_sessions'];
    $course['present_sessions'] = $stats['present_sessions'];
    $course['attendance_rate'] = $stats['total_sessions'] > 0 ? 
        round(($stats['present_sessions'] / $stats['total_sessions']) * 100) : 0;
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Cours - Étudiant</title>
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

        .logout-btn {
            background: #ff4757;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
        }

        .logout-btn:hover {
            background: #ff3742;
        }

        .back-btn {
            background: #667eea;
            color: white;
            padding: 10px 20px;
            border-radius: 8px;
            text-decoration: none;
            display: inline-block;
        }

        
        .courses-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(350px, 1fr));
            gap: 25px;
            margin-bottom: 30px;
        }

        .course-card {
            background: rgba(255, 255, 255, 0.95);
            border-radius: 15px;
            padding: 25px;
            box-shadow: 0 4px 15px rgba(0,0,0,0.1);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            border-left: 5px solid #667eea;
        }

        .course-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 25px rgba(0,0,0,0.15);
        }

        .course-header {
            display: flex;
            justify-content: between;
            align-items: flex-start;
            margin-bottom: 20px;
        }

        .course-icon {
            background: #667eea;
            color: white;
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5em;
            margin-right: 15px;
        }

        .course-info {
            flex: 1;
        }

        .course-title {
            color: #333;
            font-size: 1.3em;
            font-weight: bold;
            margin-bottom: 5px;
        }

        .course-professor {
            color: #666;
            font-size: 0.9em;
        }

        
        .attendance-stats {
            background: #f8f9fa;
            padding: 15px;
            border-radius: 10px;
            margin: 15px 0;
        }

        .attendance-bar {
            height: 8px;
            background: #e9ecef;
            border-radius: 4px;
            margin: 10px 0;
            overflow: hidden;
        }

        .attendance-fill {
            height: 100%;
            border-radius: 4px;
            transition: width 0.5s ease;
        }

        .good { background: #28a745; }
        .warning { background: #ffc107; }
        .danger { background: #dc3545; }

        .stats-numbers {
            display: flex;
            justify-content: space-between;
            font-size: 0.9em;
            color: #666;
        }

        
        .course-actions {
            display: flex;
            gap: 10px;
            margin-top: 20px;
        }

        .btn {
            padding: 10px 15px;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            text-decoration: none;
            text-align: center;
            flex: 1;
            transition: background 0.3s ease;
            font-size: 0.9em;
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
            padding: 60px 20px;
            color: #666;
        }

        .empty-state i {
            font-size: 4em;
            margin-bottom: 20px;
            color: #ddd;
        }

        @media (max-width: 768px) {
            .courses-grid {
                grid-template-columns: 1fr;
            }
            
            .course-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <div class="container">
        <!-- Header -->
        <div class="header">
            <div class="welcome">
                <h1>Mes Cours</h1>
                <p>Consultez vos cours et votre taux de présence</p>
            </div>
            <div class="user-menu">
                <a href="index.php" class="back-btn">
                    <i class="fas fa-arrow-left"></i> Retour
                </a>
                <a href="../logout.php" class="logout-btn">
                    <i class="fas fa-sign-out-alt"></i> Déconnexion
                </a>
            </div>
        </div>

        <!-- Courses List -->
        <div class="courses-grid">
            <?php if (empty($courses)): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>Aucun cours assigné</h3>
                    <p>Vous n'êtes pas encore inscrit à aucun cours.</p>
                </div>
            <?php else: ?>
                <?php foreach ($courses as $course): ?>
                    <div class="course-card">
                        <div class="course-header">
                            <div class="course-icon">
                                <i class="fas fa-book"></i>
                            </div>
                            <div class="course-info">
                                <div class="coursetitle - courses.php:304"><?php echo htmlspecialchars($course['name']); ?></div>
                                <div class="course-professor">
                                    <i class="fas fa-user-tie"></i> 
                                    <?php echo htmlspecialchars($course['professor_name - courses.php:307']); ?>
                                </div>
                            </div>
                        </div>

                        <!-- Attendance Statistics -->
                        <div class="attendance-stats">
                            <div class="stats-numbers">
                                <span>Présence: <?php echo $course['present_sessions - courses.php:315']; ?>/<?php echo $course['total_sessions']; ?></span>
                                <span><?php echo $course['attendance_rate - courses.php:316']; ?>%</span>
                            </div>
                            <div class="attendance-bar">
                                <div class="attendance-fill 
                                    <?php 
                                    if ($course['attendance_rate - courses.php:321'] >= 80) echo 'good';
                                    elseif ($course['attendance_rate - courses.php:322'] >= 60) echo 'warning';
                                    else echo 'danger - courses.php:323';
                                    ?>" 
                                    style="width: <?php echo $course['attendance_rate']; ?>% - courses.php:325">
                                </div>
                            </div>
                        </div>

                        <!-- Course Actions -->
                        <div class="course-actions">
                            <a href="attendance.php?course_id=<?php echo $course['id']; ?> - courses.php:332" class="btn btn-primary">
                                <i class="fas fa-clipboard-list"></i> Détails Présence
                            </a>
                            <a href="justifications.php?course_id=<?php echo $course['id']; ?> - courses.php:335" class="btn btn-secondary">
                                <i class="fas fa-file-upload"></i> Justifier
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <script>
        $(document).ready(function() {
           
            $('.course-card').each(function(i) {
                $(this).css('opacity', 0)
                       .delay(i * 200)
                       .animate({opacity: 1}, 800);
            });

          
            $('.attendance-fill').each(function() {
                $(this).css('width', '0%')
                       .delay(500)
                       .animate({width: $(this).attr('style').split('width: ')[1]}, 1000);
            });
        });
    </script>
</body>
</html>