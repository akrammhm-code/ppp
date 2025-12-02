<?php
session_start();
if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

include 'includes/config.php';

$error = '';
$success = '';

if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $name = trim($_POST['name']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $confirm_password = $_POST['confirm_password'];
    $role = $_POST['role'];
    
    
    if (empty($name) || empty($email) || empty($password)) {
        $error = "Tous les champs sont obligatoires";
    } elseif ($password !== $confirm_password) {
        $error = "Les mots de passe ne correspondent pas";
    } elseif (strlen($password) < 6) {
        $error = "Le mot de passe doit avoir au moins 6 caractères";
    } else {
        $stmt = $pdo->prepare("SELECT id FROM users WHERE email = ?");
        $stmt->execute([$email]);
        
        if ($stmt->fetch()) {
            $error = "Cet email est déjà utilisé";
        } else {
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            $stmt = $pdo->prepare("INSERT INTO users (name, email, password, role) VALUES (?, ?, ?, ?)");
            if ($stmt->execute([$name, $email, $hashed_password, $role])) {
                $success = "Compte créé avec succès! <a href='login.php'>Se connecter</a>";
            } else {
                $error = "Erreur lors de la création du compte";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Inscription</title>
    <link rel="stylesheet" href="assets/style.css">
</head>
<body>
    <div class="register-container">
        <h2>Créer un compte</h2>
        
        <?php if ($error): ?>
            <div class="error - register.php:57"><?php echo $error; ?></div>
        <?php endif; ?>
        
        <?php if ($success): ?>
            <div class="success - register.php:61"><?php echo $success; ?></div>
        <?php endif; ?>
        
        <form method="POST">
            <input type="text - register.php:65" name="name" placeholder="Nom complet" value="<?php echo isset($_POST['name']) ? $_POST['name'] : ''; ?>" required>
            
            <input type="email - register.php:67" name="email" placeholder="Email" value="<?php echo isset($_POST['email']) ? $_POST['email'] : ''; ?>" required>
            
            <select name="role" required>
                <option value="">Choisir un rôle</option>
                <option value="student - register.php:71" <?php echo (isset($_POST['role']) && $_POST['role'] == 'student') ? 'selected' : ''; ?>>Étudiant</option>
                <option value="professor - register.php:72" <?php echo (isset($_POST['role']) && $_POST['role'] == 'professor') ? 'selected' : ''; ?>>Professeur</option>
            </select>
            
            <input type="password" name="password" placeholder="Mot de passe" required>
            
            <input type="password" name="confirm_password" placeholder="Confirmer le mot de passe" required>
            
            <button type="submit">S'inscrire</button>
        </form>
        
        <p style="text-align: center; margin-top: 20px;">
            Déjà un compte? <a href="login.php">Se connecter</a>
        </p>
    </div>
</body>
</html>