<?php
require_once '../config/db_connect.php';
unset($_SESSION['customer_id'], $_SESSION['customer_name'], $_SESSION['cart']);
header('Location: login.php');
exit;
