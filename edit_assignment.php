<?php

include 'config.php';

// Check authentication
if(!isset($_SESSION['user_id']) || $_SESSION['role'] != 'admin') {
    header("Location: login.php");
    exit;
}

$uid = $_SESSION['user_id'];
$message = "";
$assignment = null;

// Get assignment ID
$assignment_id = isset($_GET['id']) ? intval($_GET['id']) : 0;

// Fetch assignment details
if ($assignment_id > 0) {
    $sql = "SELECT t.*, c.course_name, c.course_code 
            FROM tasks t 
            LEFT JOIN courses c ON t.course_id = c.id 
            WHERE t.id = '$assignment_id' AND t.user_id = '$uid'";
    $result = $conn->query($sql);
    if ($result->num_rows > 0) {
        $assignment = $result->fetch_assoc();
    } else {
        $message = "Assignment not found or you don't have permission.";
    }
}

// Handle form submission
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_assignment'])) {
    $task_name = mysqli_real_escape_string($conn, $_POST['task_name']);
    $description = mysqli_real_escape_string($conn, $_POST['description']);
    $due_date = mysqli_real_escape_string($conn, $_POST['due_date']);
    $status = mysqli_real_escape_string($conn, $_POST['status']);
    $grade = mysqli_real_escape_string($conn, $_POST['grade']);
    $feedback = mysqli_real_escape_string($conn, $_POST['feedback']);
    $course_id = !empty($_POST['course_id']) ? mysqli_real_escape_string($conn, $_POST['course_id']) : NULL;
    
    // Update assignment
    $sql = "UPDATE tasks SET 
            task_name = '$task_name',
            description = '$description',
            due_date = '$due_date',
            status = '$status',
            grade = '$grade',
            feedback = '$feedback',
            course_id = " . ($course_id ? "'$course_id'" : "NULL") . "
            WHERE id = '$assignment_id' AND user_id = '$uid'";
    
    if ($conn->query($sql)) {
        $message = "<div style='color:green; padding:10px; background:#d4edda; border-radius:5px;'>Assignment updated successfully!</div>";
        // Refresh data
        $result = $conn->query("SELECT t.*, c.course_name, c.course_code 
                               FROM tasks t 
                               LEFT JOIN courses c ON t.course_id = c.id 
                               WHERE t.id = '$assignment_id'");
        $assignment = $result->fetch_assoc();
    } else {
        $message = "<div style='color:red; padding:10px; background:#f8d7da; border-radius:5px;'>Error: " . $conn->error . "</div>";
    }
}

// Fetch all courses for dropdown
$courses_result = $conn->query("SELECT id, course_name, course_code FROM courses WHERE user_id='$uid' ORDER BY course_name");
?>

<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title>Edit Assignment - University Planner</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<?php include 'includes/header.php'; ?>
<?php include 'includes/sidebar.php'; ?>

<main class="main-content">
    <div class="header-flex">
        <h1 class="page-title">Edit Assignment</h1>
        <a href="tasks.php" class="btn-primary">← Back to Assignments</a>
    </div>

    <?php if ($message): ?>
        <?php echo $message; ?>
    <?php endif; ?>
    
    <?php if ($assignment): ?>
        <div class="card" style="max-width: 600px; margin: 0 auto;">
            <form method="POST">
                <label class="form-label">Course</label>
                <select name="course_id" class="form-input">
                    <option value="">No Course</option>
                    <?php while($course = $courses_result->fetch_assoc()): ?>
                        <option value="<?php echo $course['id']; ?>" 
                            <?php echo ($assignment['course_id'] == $course['id']) ? 'selected' : ''; ?>>
                            <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                        </option>
                    <?php endwhile; ?>
                </select>
                
                <label class="form-label">Assignment Title</label>
                <input type="text" name="task_name" class="form-input" 
                       value="<?php echo htmlspecialchars($assignment['task_name']); ?>" required>
                
                <label class="form-label">Description</label>
                <textarea name="description" class="form-input" style="height:100px;"><?php echo htmlspecialchars($assignment['description'] ?? ''); ?></textarea>
                
                <label class="form-label">Due Date</label>
                <input type="date" name="due_date" class="form-input" 
                       value="<?php echo htmlspecialchars($assignment['due_date']); ?>" required>
                
                <label class="form-label">Status</label>
                <select name="status" class="form-input">
                    <option value="pending" <?php echo ($assignment['status'] == 'pending') ? 'selected' : ''; ?>>Pending</option>
                    <option value="completed" <?php echo ($assignment['status'] == 'completed') ? 'selected' : ''; ?>>Completed</option>
                    <option value="graded" <?php echo ($assignment['status'] == 'graded') ? 'selected' : ''; ?>>Graded</option>
                </select>
                
                <label class="form-label">Grade (Optional)</label>
                <input type="text" name="grade" class="form-input" 
                       value="<?php echo htmlspecialchars($assignment['grade'] ?? ''); ?>" 
                       placeholder="e.g., A, 95/100">
                
                <label class="form-label">Feedback (Optional)</label>
                <textarea name="feedback" class="form-input" style="height:100px;"><?php echo htmlspecialchars($assignment['feedback'] ?? ''); ?></textarea>
                
                <div style="display:flex; justify-content:space-between; margin-top:20px;">
                    <a href="tasks.php" class="btn-primary" style="background:#f0f2f5; color:#333;">Cancel</a>
                    <button type="submit" name="update_assignment" class="btn-primary">Update Assignment</button>
                </div>
            </form>
        </div>
    <?php else: ?>
        <div class="card" style="text-align:center; padding:40px;">
            <h3>Assignment Not Found</h3>
            <p>This assignment doesn't exist or you don't have permission to edit it.</p>
            <a href="tasks.php" class="btn-primary">Back to Assignments</a>
        </div>
    <?php endif; ?>
</main>
</div>
</body>
</html>