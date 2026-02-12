<?php
// Common helper functions

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] == 'admin';
}

function redirect($url, $delay = 0) {
    if ($delay > 0) {
        header("Refresh: $delay; URL=$url");
    } else {
        header("Location: $url");
    }
    exit();
}

function escape($string) {
    global $conn;
    return mysqli_real_escape_string($conn, $string);
}

function displayError($message) {
    echo '<div class="alert-error">' . htmlspecialchars($message) . '</div>';
}

function displaySuccess($message) {
    echo '<div class="alert-success">' . htmlspecialchars($message) . '</div>';
}

function formatDate($date, $format = 'F d, Y') {
    return date($format, strtotime($date));
}

function getGreeting() {
    $hour = date('H');
    if ($hour < 12) return "Good Morning";
    if ($hour < 17) return "Good Afternoon";
    return "Good Evening";
}
?>