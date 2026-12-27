<?php

session_start();

$is_auth = isset($_SESSION['user']);
$user_name = $_SESSION['user']['name'] ?? '';
