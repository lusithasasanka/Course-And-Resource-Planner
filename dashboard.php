<?php
$page_title = "Dashboard - Planner";
$active_page = "dashboard";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get statistics
$total_tasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE user_id = '$uid'")->fetch_assoc()['count'];
$completed_tasks = $conn->query("SELECT COUNT(*) as count FROM tasks WHERE user_id = '$uid' AND status = 'completed'")->fetch_assoc()['count'];
$pending_tasks = $total_tasks - $completed_tasks;

if ($user_role == 'admin') {
    $course_count = $conn->query("SELECT COUNT(*) as count FROM courses WHERE user_id = '$uid'")->fetch_assoc()['count'];
} else {
    $course_count = $conn->query("SELECT COUNT(*) as count FROM student_courses WHERE student_id = '$uid'")->fetch_assoc()['count'];
}

// Get upcoming tasks
$upcoming_sql = "SELECT * FROM tasks WHERE user_id = '$uid' AND due_date >= CURDATE() 
                 ORDER BY due_date ASC LIMIT 5";
$upcoming_tasks = $conn->query($upcoming_sql);
?>

<main class="main-content">
    <div class="header-flex">
        <div>
            <h1 class="page-title">Dashboard</h1>
            <p style="color: #65676b;">Welcome back, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</p>
        </div>
        <div>
            <?php if($user_role == 'admin'): ?>
                <a href="add_course.php" class="btn-primary"><i class="fas fa-plus"></i> Add Course</a>
            <?php else: ?>
                <a href="enroll_course.php" class="btn-primary"><i class="fas fa-book"></i> Enroll in Course</a>
            <?php endif; ?>
        </div>
    </div>

    <!-- Stats Grid -->
    <div class="grid-3">
        <div class="card">
            <i class="fas fa-book stat-icon"></i>
            <h3>My Courses</h3>
            <p style="font-size: 2rem; font-weight: 700; color: #333;"><?php echo $course_count; ?></p>
            <a href="courses.php" style="color: #1877f2; text-decoration: none; font-size: 0.9rem;">View Courses →</a>
        </div>
        
        <div class="card">
            <i class="fas fa-tasks stat-icon"></i>
            <h3>Assignments</h3>
            <p style="font-size: 2rem; font-weight: 700; color: #333;"><?php echo $total_tasks; ?></p>
            <p style="color: #65676b; font-size: 0.9rem;">
                <?php echo $completed_tasks; ?> completed, <?php echo $pending_tasks; ?> pending
            </p>
        </div>
        
        <div class="card">
            <i class="fas fa-user stat-icon"></i>
            <h3>Profile</h3>
            <p style="font-size: 1rem; color: #333;"><?php echo htmlspecialchars($_SESSION['email']); ?></p>
            <p style="color: #65676b; font-size: 0.9rem;">Role: <?php echo $user_role == 'admin' ? 'Lecturer' : 'Student'; ?></p>
        </div>
    </div>

    <!-- Upcoming Tasks -->
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
            <h3 style="font-size: 1.2rem;">Upcoming Assignments</h3>
            <a href="tasks.php" style="color: #1877f2; text-decoration: none; font-weight: 500;">View All</a>
        </div>
        
        <?php if($upcoming_tasks->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <?php while($task = $upcoming_tasks->fetch_assoc()): ?>
                    <tr>
                        <td width="5%">
                            <i class="fas fa-circle" style="font-size: 0.5rem; 
                                color: <?php echo $task['status'] == 'completed' ? '#42b72a' : '#f7b928'; ?>">
                            </i>
                        </td>
                        <td><?php echo htmlspecialchars($task['task_name']); ?></td>
                        <td style="text-align: right; color: #666;">
                            <?php echo date('M d', strtotime($task['due_date'])); ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </table>
            </div>
        <?php else: ?>
            <p style="color: #888; text-align: center; padding: 20px;">
                No upcoming assignments. 
                <?php if($user_role == 'admin'): ?>
                    <a href="add_task.php">Create an assignment</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Quick Links -->
    <div class="grid-3" style="margin-top: 20px;">
        <a href="courses.php" class="card" style="text-decoration: none; color: inherit;">
            <i class="fas fa-book" style="font-size: 2rem; color: #1877f2; margin-bottom: 10px;"></i>
            <h3>My Courses</h3>
            <p>View all your courses</p>
        </a>
        
        <a href="tasks.php" class="card" style="text-decoration: none; color: inherit;">
            <i class="fas fa-tasks" style="font-size: 2rem; color: #1877f2; margin-bottom: 10px;"></i>
            <h3>Assignments</h3>
            <p>Manage your tasks</p>
        </a>
        
        <a href="calendar.php" class="card" style="text-decoration: none; color: inherit;">
            <i class="fas fa-calendar" style="font-size: 2rem; color: #1877f2; margin-bottom: 10px;"></i>
            <h3>Calendar</h3>
            <p>View schedule</p>
        </a>
    </div>
</main>
</div>
</body>
</html>