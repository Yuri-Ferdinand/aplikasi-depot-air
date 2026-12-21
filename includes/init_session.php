<?php
    session_start();
    if(empty($_SESSION['email'])|| empty($_SESSION['role'])) {
        header('Location: /aplikasi-depot-air/auth/login.php');
        exit();
    }
    $username = $_SESSION['name'];
    $role = $_SESSION['role'];
    $user_id = $_SESSION['user_id'];

?>