<?php
$page_title = "My Courses - Planner";
$active_page = "courses";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Handle Delete (Admin Only)
if (isset($_GET['delete']) && $user_role == 'admin') {
    $cid = intval($_GET['delete']);
    $conn->query("DELETE FROM courses WHERE id='$cid' AND user_id='$uid'");
    header("Location: courses.php");
    exit;
}

// Handle unenrollment (Students only)
if (isset($_GET['unenroll']) && $user_role == 'student') {
    $cid = intval($_GET['unenroll']);
    $conn->query("DELETE FROM student_courses WHERE student_id='$uid' AND course_id='$cid'");
    header("Location: courses.php");
    exit;
}

// Fetch courses based on role
if ($user_role == 'admin') {
    // Admins see courses they created
    $result = $conn->query("SELECT * FROM courses WHERE user_id='$uid'");
} else {
    // Students see courses they're enrolled in
    $result = $conn->query("SELECT c.*, u.fullname as lecturer_name 
                           FROM courses c 
                           JOIN student_courses sc ON c.id = sc.course_id 
                           JOIN users u ON c.user_id = u.id 
                           WHERE sc.student_id = '$uid'");
}
?>

<main class="main-content">
    <div class="header-flex">
        <h1 class="page-title">My Courses</h1>
        <div>
            <?php if($user_role == 'admin'): ?>
                <a href="add_course.php" class="btn-primary"><i class="fas fa-plus"></i> Add Course</a>
            <?php else: ?>
                <a href="enroll_course.php" class="btn-primary"><i class="fas fa-plus"></i> Enroll in Course</a>
            <?php endif; ?>
        </div>
    </div>

    <?php if ($result->num_rows > 0): ?>
    <div class="grid-3">
        <?php while($row = $result->fetch_assoc()): ?>
            <div class="card">
                <div style="display:flex; justify-content:space-between; margin-bottom:10px;">
                    <span style="background:#e7f3ff; color:#1877f2; padding:4px 8px; border-radius:4px; font-size:0.8rem; font-weight:600;">
                        <?php echo htmlspecialchars($row['course_code']); ?>
                    </span>
                    <div>
                        <?php if($user_role == 'admin'): ?>
                            <a href="?delete=<?php echo $row['id']; ?>" class="btn-danger" 
                               onclick="return confirm('Delete this course?')" title="Delete">
                                <i class="fas fa-trash"></i>
                            </a>
                        <?php else: ?>
                            <a href="?unenroll=<?php echo $row['id']; ?>" class="btn-danger" 
                               onclick="return confirm('Unenroll from this course?')" title="Unenroll">
                                <i class="fas fa-times"></i>
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
                
                <h3 style="margin-bottom:5px;"><?php echo htmlspecialchars($row['course_name']); ?></h3>
                
                <p style="color:#666; font-size:0.9rem; margin-bottom:5px;">
                    <i class="fas fa-user-tie"></i> 
                    <?php echo htmlspecialchars($row['instructor'] ?? ($row['lecturer_name'] ?? 'Not specified')); ?>
                </p>
                
                <p style="color:#666; font-size:0.9rem; margin-bottom:5px;">
                    <i class="fas fa-map-marker-alt"></i> 
                    <?php echo htmlspecialchars($row['venue'] ?? 'No venue specified'); ?>
                </p>
                
                <?php if($row['schedule_day'] && $row['schedule_time']): ?>
                <p style="color:#666; font-size:0.9rem; margin-bottom:15px;">
                    <i class="fas fa-calendar-alt"></i> 
                    <?php echo htmlspecialchars($row['schedule_day'] . ' ' . $row['schedule_time']); ?>
                </p>
                <?php endif; ?>
                
                <div style="border-top:1px solid #eee; padding-top:15px; margin-top:10px; display: flex; justify-content: space-between;">
                    <a href="resources.php?course_id=<?php echo $row['id']; ?>" 
                       style="color:#1877f2; text-decoration:none; font-weight:500;">
                        <i class="fas fa-folder-open"></i> Resources
                    </a>
                    
                    <?php if($user_role == 'admin'): ?>
                    <a href="tasks.php?course=<?php echo $row['id']; ?>" 
                       style="color:#28a745; text-decoration:none; font-weight:500;">
                        <i class="fas fa-tasks"></i> Assignments
                    </a>
                    <?php endif; ?>
                </div>
            </div>
        <?php endwhile; ?>
    </div>
    <?php else: ?>
        <div style="text-align:center; padding:50px; background:white; border-radius:12px;">
            <i class="fas fa-book-open" style="font-size:3rem; color:#ddd; margin-bottom:20px;"></i>
            <h3>No Courses yet</h3>
            <p style="color:#666; margin-bottom:20px;">
                <?php echo ($user_role == 'admin') 
                    ? "Add your first course to get started." 
                    : "You haven't enrolled in any courses yet."; ?>
            </p>
            <?php if($user_role == 'admin'): ?>
                <a href="add_course.php" class="btn-primary">Add Course</a>
            <?php else: ?>
                <a href="enroll_course.php" class="btn-primary">Browse Available Courses</a>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>
</div>
</body>
</html>