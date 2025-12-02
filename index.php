<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$role = $_SESSION['role'];
if ($role == 'admin') {
    header('Location: admin/index.php');
} elseif ($role == 'professor') {
    header('Location: professor/index.php');
} else {
    header('Location: student/index.php');
}
?>