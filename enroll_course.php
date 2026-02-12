<?php
$page_title = "Enroll in Courses - Planner";
$active_page = "courses";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];

// Only students can access
if($_SESSION['role'] != 'student') {
    header("Location: dashboard.php");
    exit;
}

$message = '';

// Handle enrollment
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['enroll'])) {
    $course_id = intval($_POST['course_id']);
    
    // Check if already enrolled
    $check = $conn->query("SELECT id FROM student_courses WHERE student_id = '$uid' AND course_id = '$course_id'");
    if ($check->num_rows > 0) {
        $message = "<div class='alert-warning'>You are already enrolled in this course!</div>";
    } else {
        $sql = "INSERT INTO student_courses (student_id, course_id) VALUES ('$uid', '$course_id')";
        if ($conn->query($sql)) {
            $message = "<div class='alert-success'>Successfully enrolled in the course!</div>";
        } else {
            $message = "<div class='alert-error'>Error: " . $conn->error . "</div>";
        }
    }
}

// Get available courses (not already enrolled)
$available_courses = $conn->query("
    SELECT c.*, u.fullname as lecturer_name 
    FROM courses c 
    JOIN users u ON c.user_id = u.id 
    WHERE c.id NOT IN (
        SELECT course_id FROM student_courses WHERE student_id = '$uid'
    )
    ORDER BY c.course_name
");

// Get enrolled courses
$enrolled_courses = $conn->query("
    SELECT c.*, u.fullname as lecturer_name 
    FROM courses c 
    JOIN student_courses sc ON c.id = sc.course_id 
    JOIN users u ON c.user_id = u.id 
    WHERE sc.student_id = '$uid'
    ORDER BY c.course_name
");
?>

<main class="main-content">
    <div class="header-flex">
        <h1 class="page-title">Course Enrollment</h1>
        <a href="courses.php" class="btn-primary">My Courses</a>
    </div>

    <?php if($message): ?>
        <div class="alert"><?php echo $message; ?></div>
    <?php endif; ?>

    <!-- Available Courses -->
    <div class="card" style="margin-bottom: 30px;">
        <h2 style="margin-bottom: 20px;">Available Courses</h2>
        
        <?php if($available_courses->num_rows > 0): ?>
            <div class="grid-3">
                <?php while($course = $available_courses->fetch_assoc()): ?>
                <div class="card" style="padding: 20px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <span style="background:#e7f3ff; color:#1877f2; padding:4px 8px; border-radius:4px; font-size:0.8rem; font-weight:600;">
                            <?php echo htmlspecialchars($course['course_code']); ?>
                        </span>
                    </div>
                    
                    <h3 style="margin-bottom:10px;"><?php echo htmlspecialchars($course['course_name']); ?></h3>
                    
                    <p style="color:#666; font-size:0.9rem; margin-bottom:5px;">
                        <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($course['lecturer_name']); ?>
                    </p>
                    
                    <p style="color:#666; font-size:0.9rem; margin-bottom:15px;">
                        <i class="fas fa-map-marker-alt"></i> <?php echo htmlspecialchars($course['venue']); ?>
                    </p>
                    
                    <?php if($course['schedule_day'] && $course['schedule_time']): ?>
                    <p style="color:#666; font-size:0.9rem; margin-bottom:15px;">
                        <i class="fas fa-calendar-alt"></i> 
                        <?php echo htmlspecialchars($course['schedule_day'] . ' ' . $course['schedule_time']); ?>
                    </p>
                    <?php endif; ?>
                    
                    <form method="POST">
                        <input type="hidden" name="course_id" value="<?php echo $course['id']; ?>">
                        <button type="submit" name="enroll" class="btn-primary" style="width:100%;">
                            <i class="fas fa-plus-circle"></i> Enroll Now
                        </button>
                    </form>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center; padding:20px; color:#888;">No available courses to enroll.</p>
        <?php endif; ?>
    </div>

    <!-- Enrolled Courses -->
    <div class="card">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h2 style="margin:0;">My Enrolled Courses</h2>
            <span style="background:#28a745; color:white; padding:5px 10px; border-radius:5px;">
                <?php echo $enrolled_courses->num_rows; ?> courses
            </span>
        </div>
        
        <?php if($enrolled_courses->num_rows > 0): ?>
            <div class="grid-3">
                <?php while($course = $enrolled_courses->fetch_assoc()): ?>
                <div class="card" style="padding: 20px;">
                    <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:10px;">
                        <span style="background:#e7f3ff; color:#1877f2; padding:4px 8px; border-radius:4px; font-size:0.8rem; font-weight:600;">
                            <?php echo htmlspecialchars($course['course_code']); ?>
                        </span>
                        <span style="color:#28a745; font-weight:bold;">✓ Enrolled</span>
                    </div>
                    
                    <h3 style="margin-bottom:10px;"><?php echo htmlspecialchars($course['course_name']); ?></h3>
                    
                    <p style="color:#666; font-size:0.9rem; margin-bottom:5px;">
                        <i class="fas fa-user-tie"></i> <?php echo htmlspecialchars($course['lecturer_name']); ?>
                    </p>
                    
                    <div style="border-top:1px solid #eee; padding-top:15px; margin-top:10px;">
                        <a href="resources.php?course_id=<?php echo $course['id']; ?>" 
                           class="btn-primary" style="display:block; text-align:center;">
                            <i class="fas fa-folder-open"></i> View Resources
                        </a>
                    </div>
                </div>
                <?php endwhile; ?>
            </div>
        <?php else: ?>
            <p style="text-align:center; padding:20px; color:#888;">
                You haven't enrolled in any courses yet. Browse available courses above.
            </p>
        <?php endif; ?>
    </div>
</main>
</div>
</body>
</html>