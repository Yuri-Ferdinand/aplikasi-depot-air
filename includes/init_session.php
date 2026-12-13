<?php
    session_start();

    $username = $_SESSION['username'];
    $role = $_SESSION['role'];
    $id = $_SESSION['id'];
    
    if (empty($_SESSION['username']) || empty($_SESSION['role'])) {
        header('Location: ./auth/login.php');
        exit();
    }
    
?>