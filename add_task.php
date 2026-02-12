<?php
session_start();
include 'config.php';

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_SESSION['user_id'])) {
    if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') { 
        die("Access Denied - Only lecturers can add assignments"); 
    }
    
    $user_id = $_SESSION['user_id'];
    $task_name = mysqli_real_escape_string($conn, $_POST['task_name']);
    $description = mysqli_real_escape_string($conn, $_POST['description'] ?? '');
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
    $course_id = isset($_POST['course_id']) && !empty($_POST['course_id']) ? 
                 mysqli_real_escape_string($conn, $_POST['course_id']) : NULL;
    $status = 'pending';

    $sql = "INSERT INTO tasks (user_id, task_name, description, due_date, course_id, status) 
            VALUES ('$user_id', '$task_name', '$description', '$due_date', " . 
            ($course_id ? "'$course_id'" : "NULL") . ", '$status')";
    
    if ($conn->query($sql) === TRUE) {
        header("Location: tasks.php");
    } else {
        echo "Error: " . $conn->error;
    }
} else {
    header("Location: dashboard.php");
}
?>