<?php

require_once __DIR__. '/db-connection.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST'){

    $username = filter_input(INPUT_POST, 'username', FILTER_SANITIZE_FULL_SPECIAL_CHARS);
    $contact = $_POST['contact'];
    $email = filter_input(INPUT_POST, 'email', FILTER_SANITIZE_EMAIL);
    $password = $_POST['password'] ?? '';

    $errors = [];

    if (empty($username)){
        $errors[] = 'Username required'; 
    }

    if (empty($password)){
        $errors[] = 'Password required';
    } elseif (strlen($password) < 6) {
        $errors[] = 'Password must be 6 or more characters.';
    }
    
}

