<?php
session_start();
require_once 'config/database.php';

// Handle attendance recording via AJAX
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['employee_code'])) {
    $employeeCode = $_POST['employee_code'];
    $method = $_POST['method'] ?? 'Manual Input';
    
    // Get employee
   