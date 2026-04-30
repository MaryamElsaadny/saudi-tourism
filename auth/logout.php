<?php
require_once __DIR__ . '/../includes/functions.php';

session_destroy();
session_start();

setFlash('success', 'Logged out successfully.');
header("Location: ../index.php");
exit();
