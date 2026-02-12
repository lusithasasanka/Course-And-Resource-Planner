<?php
// profile.php
$page_title = "My Profile - Planner";
$active_page = "profile";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];
$message = '';

// Handle profile update
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_profile'])) {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    
    // Check if email already exists (excluding current user)
    $check_email = $conn->query("SELECT id FROM users WHERE email = '$email' AND id != '$uid'");
    if ($check_email->num_rows > 0) {
        $message = "<div class='alert-error' style='margin-bottom:20px;'>Email already exists!</div>";
    } else {
        $sql = "UPDATE users SET fullname = '$fullname', email = '$email' WHERE id = '$uid'";
        if ($conn->query($sql)) {
            $_SESSION['user_name'] = $fullname;
            $_SESSION['email'] = $email;
            $message = "<div class='alert-success' style='margin-bottom:20px;'>Profile updated successfully!</div>";
        } else {
            $message = "<div class='alert-error' style='margin-bottom:20px;'>Error updating profile: " . $conn->error . "</div>";
        }
    }
}

// Handle password change
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['change_password'])) {
    $current_password = $_POST['current_password'];
    $new_password = $_POST['new_password'];
    $confirm_password = $_POST['confirm_password'];
    
    // Get current password hash
    $user_query = $conn->query("SELECT password FROM users WHERE id = '$uid'");
    $user = $user_query->fetch_assoc();
    
    if (password_verify($current_password, $user['password'])) {
        if ($new_password === $confirm_password) {
            if (strlen($new_password) >= 6) {
                $hashed_password = password_hash($new_password, PASSWORD_DEFAULT);
                $conn->query("UPDATE users SET password = '$hashed_password' WHERE id = '$uid'");
                $message = "<div class='alert-success' style='margin-bottom:20px;'>Password changed successfully!</div>";
            } else {
                $message = "<div class='alert-error' style='margin-bottom:20px;'>Password must be at least 6 characters!</div>";
            }
        } else {
            $message = "<div class='alert-error' style='margin-bottom:20px;'>New passwords do not match!</div>";
        }
    } else {
        $message = "<div class='alert-error' style='margin-bottom:20px;'>Current password is incorrect!</div>";
    }
}

// Handle profile picture upload
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_picture'])) {
    if (isset($_FILES["profile_pic"]) && $_FILES["profile_pic"]["error"] == 0) {
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) {
            mkdir($target_dir, 0777, true);
        }
        
        // Generate unique filename
        $file_extension = pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION);
        $new_filename = "profile_" . $uid . "_" . time() . "." . $file_extension;
        $target_file = $target_dir . $new_filename;
        
        // Check file size (max 2MB)
        if ($_FILES["profile_pic"]["size"] > 2000000) {
            $message = "<div class='alert-error' style='margin-bottom:20px;'>File is too large. Maximum size is 2MB.</div>";
        } else {
            // Allow only image files
            $allowed_types = ['jpg', 'jpeg', 'png', 'gif'];
            if (in_array(strtolower($file_extension), $allowed_types)) {
                if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
                    // Update database
                    $conn->query("UPDATE users SET profile_pic = '$new_filename' WHERE id = '$uid'");
                    $_SESSION['profile_pic'] = $new_filename;
                    $message = "<div class='alert-success' style='margin-bottom:20px;'>Profile picture updated successfully!</div>";
                } else {
                    $message = "<div class='alert-error' style='margin-bottom:20px;'>Error uploading file.</div>";
                }
            } else {
                $message = "<div class='alert-error' style='margin-bottom:20px;'>Only JPG, JPEG, PNG & GIF files are allowed.</div>";
            }
        }
    }
}

// Get user data
$user_query = $conn->query("SELECT * FROM users WHERE id = '$uid'");
$user = $user_query->fetch_assoc();

// Get statistics
$task_stats = $conn->query("SELECT 
    COUNT(*) as total,
    SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed
    FROM tasks WHERE user_id = '$uid'")->fetch_assoc();

if ($_SESSION['role'] == 'admin') {
    $course_count = $conn->query("SELECT COUNT(*) as count FROM courses WHERE user_id = '$uid'")->fetch_assoc()['count'];
    $student_count = $conn->query("SELECT COUNT(DISTINCT sc.student_id) as count 
                                  FROM courses c 
                                  JOIN student_courses sc ON c.id = sc.course_id 
                                  WHERE c.user_id = '$uid'")->fetch_assoc()['count'];
} else {
    $course_count = $conn->query("SELECT COUNT(*) as count FROM student_courses WHERE student_id = '$uid'")->fetch_assoc()['count'];
    $student_count = 0;
}
?>

<main class="main-content">
    <div class="header-flex">
        <h1 class="page-title">My Profile</h1>
    </div>

    <?php echo $message; ?>

    <div class="grid-2">
        <!-- Profile Information -->
        <div class="card">
            <h3 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px;">
                <i class="fas fa-user-circle"></i> Profile Information
            </h3>
            
            <div style="text-align: center; margin-bottom: 25px;">
                <img src="uploads/<?php echo htmlspecialchars($user['profile_pic']); ?>" 
                     alt="Profile Picture" 
                     style="width: 150px; height: 150px; border-radius: 50%; object-fit: cover; border: 4px solid #e7f3ff;"
                     onerror="this.src='https://ui-avatars.com/api/?name=<?php echo urlencode($user['fullname']); ?>&background=1877f2&color=fff&size=150'">
                
                <p style="margin-top: 10px; font-size: 1.1rem; font-weight: 600;"><?php echo htmlspecialchars($user['fullname']); ?></p>
                <p style="color: #666; margin-bottom: 15px;"><?php echo htmlspecialchars($user['email']); ?></p>
                
                <!-- Profile Picture Upload Form -->
                <form method="POST" enctype="multipart/form-data" style="max-width: 300px; margin: 0 auto;">
                    <div style="display: flex; gap: 10px; margin-top: 10px;">
                        <input type="file" name="profile_pic" accept="image/*" style="flex: 1; padding: 8px; border: 1px solid #ddd; border-radius: 5px;">
                        <button type="submit" name="update_picture" class="btn-primary" style="padding: 8px 15px;">
                            <i class="fas fa-upload"></i>
                        </button>
                    </div>
                </form>
            </div>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Full Name</label>
                    <input type="text" name="fullname" class="form-input" 
                           value="<?php echo htmlspecialchars($user['fullname']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Email Address</label>
                    <input type="email" name="email" class="form-input" 
                           value="<?php echo htmlspecialchars($user['email']); ?>" required>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Role</label>
                    <input type="text" class="form-input" 
                           value="<?php echo $user['role'] == 'admin' ? 'Lecturer' : 'Student'; ?>" disabled
                           style="background-color: #f8f9fa;">
                </div>
                
                <div class="form-group">
                    <label class="form-label">Member Since</label>
                    <input type="text" class="form-input" 
                           value="<?php echo date('F d, Y', strtotime($user['created_at'])); ?>" disabled
                           style="background-color: #f8f9fa;">
                </div>
                
                <button type="submit" name="update_profile" class="btn-primary" style="width: 100%;">
                    <i class="fas fa-save"></i> Update Profile
                </button>
            </form>
        </div>

        <!-- Change Password -->
        <div class="card">
            <h3 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px;">
                <i class="fas fa-key"></i> Change Password
            </h3>
            
            <form method="POST">
                <div class="form-group">
                    <label class="form-label">Current Password</label>
                    <input type="password" name="current_password" class="form-input" required
                           placeholder="Enter current password">
                </div>
                
                <div class="form-group">
                    <label class="form-label">New Password</label>
                    <input type="password" name="new_password" class="form-input" required
                           placeholder="Enter new password (min 6 characters)">
                    <small style="color: #666; font-size: 0.85rem;">Must be at least 6 characters long</small>
                </div>
                
                <div class="form-group">
                    <label class="form-label">Confirm New Password</label>
                    <input type="password" name="confirm_password" class="form-input" required
                           placeholder="Confirm new password">
                </div>
                
                <button type="submit" name="change_password" class="btn-primary" style="width: 100%;">
                    <i class="fas fa-key"></i> Change Password
                </button>
            </form>
        </div>
    </div>

    <!-- User Statistics -->
    <div class="card" style="margin-top: 20px;">
        <h3 style="margin-bottom: 20px; color: #333; border-bottom: 2px solid #f0f2f5; padding-bottom: 10px;">
            <i class="fas fa-chart-bar"></i> Your Statistics
        </h3>
        
        <div class="grid-3" style="margin-top: 15px;">
            <div class="card" style="text-align: center; padding: 20px; background: #f8f9fa;">
                <div style="font-size: 2.5rem; color: #1877f2; margin-bottom: 10px;">
                    <i class="fas fa-book"></i>
                </div>
                <h4 style="color: #666; margin-bottom: 5px;">Courses</h4>
                <p style="font-size: 2rem; font-weight: 700; color: #333;"><?php echo $course_count; ?></p>
                <a href="courses.php" style="color: #1877f2; text-decoration: none; font-size: 0.9rem;">
                    View Courses <i class="fas fa-arrow-right"></i>
                </a>
            </div>
            
            <div class="card" style="text-align: center; padding: 20px; background: #f8f9fa;">
                <div style="font-size: 2.5rem; color: #1877f2; margin-bottom: 10px;">
                    <i class="fas fa-tasks"></i>
                </div>
                <h4 style="color: #666; margin-bottom: 5px;">Assignments</h4>
                <p style="font-size: 2rem; font-weight: 700; color: #333;"><?php echo $task_stats['total']; ?></p>
                <p style="color: #65676b; font-size: 0.9rem;">
                    <?php echo $task_stats['completed']; ?> completed, 
                    <?php echo $task_stats['total'] - $task_stats['completed']; ?> pending
                </p>
            </div>
            
            <?php if($_SESSION['role'] == 'admin'): ?>
            <div class="card" style="text-align: center; padding: 20px; background: #f8f9fa;">
                <div style="font-size: 2.5rem; color: #1877f2; margin-bottom: 10px;">
                    <i class="fas fa-users"></i>
                </div>
                <h4 style="color: #666; margin-bottom: 5px;">Students</h4>
                <p style="font-size: 2rem; font-weight: 700; color: #333;"><?php echo $student_count; ?></p>
                <p style="color: #65676b; font-size: 0.9rem;">Enrolled in your courses</p>
            </div>
            <?php else: ?>
            <div class="card" style="text-align: center; padding: 20px; background: #f8f9fa;">
                <div style="font-size: 2.5rem; color: #1877f2; margin-bottom: 10px;">
                    <i class="fas fa-calendar-check"></i>
                </div>
                <h4 style="color: #666; margin-bottom: 5px;">Activity</h4>
                <p style="font-size: 2rem; font-weight: 700; color: #333;">
                    <?php echo round(($task_stats['completed'] / max($task_stats['total'], 1)) * 100); ?>%
                </p>
                <p style="color: #65676b; font-size: 0.9rem;">Completion Rate</p>
            </div>
            <?php endif; ?>
        </div>
    </div>

    <!-- Recent Activity -->
    <div class="card" style="margin-top: 20px;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom: 20px;">
            <h3 style="color: #333;">
                <i class="fas fa-history"></i> Recent Activity
            </h3>
            <a href="tasks.php" style="color: #1877f2; text-decoration: none; font-weight: 500;">
                View All <i class="fas fa-arrow-right"></i>
            </a>
        </div>
        
        <?php
        // Get recent tasks
        $recent_tasks = $conn->query("SELECT t.*, c.course_code 
                                     FROM tasks t 
                                     LEFT JOIN courses c ON t.course_id = c.id 
                                     WHERE t.user_id = '$uid' 
                                     ORDER BY t.created_at DESC LIMIT 5");
        
        if ($recent_tasks->num_rows > 0): ?>
            <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th>Assignment</th>
                            <th>Course</th>
                            <th>Status</th>
                            <th>Due Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php while($task = $recent_tasks->fetch_assoc()): 
                            $due_date = strtotime($task['due_date']);
                            $is_overdue = ($task['status'] != 'completed' && $due_date < time());
                        ?>
                        <tr>
                            <td>
                                <div style="display: flex; align-items: center; gap: 10px;">
                                    <i class="fas fa-circle" style="color: 
                                        <?php echo $task['status'] == 'completed' ? '#42b72a' : 
                                               (($task['status'] == 'graded') ? '#17a2b8' : 
                                               ($is_overdue ? '#e41e3f' : '#f7b928')); ?>; 
                                               font-size: 0.8rem;">
                                    </i>
                                    <?php echo htmlspecialchars($task['task_name']); ?>
                                </div>
                            </td>
                            <td>
                                <?php if($task['course_code']): ?>
                                    <?php echo htmlspecialchars($task['course_code']); ?>
                                <?php else: ?>
                                    <span style="color: #999;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <span style="padding: 4px 8px; border-radius: 4px; font-size: 0.85rem; 
                                      background: <?php echo $task['status'] == 'completed' ? '#e6f7e9' : 
                                                 (($task['status'] == 'graded') ? '#e7f3ff' : '#fff3cd'); ?>; 
                                      color: <?php echo $task['status'] == 'completed' ? '#155724' : 
                                             (($task['status'] == 'graded') ? '#0c5460' : '#856404'); ?>;">
                                    <?php echo ucfirst($task['status']); ?>
                                    <?php if($is_overdue): ?> (Overdue)<?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <?php echo date('M d, Y', $due_date); ?>
                            </td>
                        </tr>
                        <?php endwhile; ?>
                    </tbody>
                </table>
            </div>
        <?php else: ?>
            <p style="text-align: center; color: #888; padding: 20px;">
                No recent activity found. 
                <?php if($_SESSION['role'] == 'admin'): ?>
                    <a href="add_task.php">Create your first assignment</a>
                <?php endif; ?>
            </p>
        <?php endif; ?>
    </div>

    <!-- Danger Zone -->
    <?php if($_SESSION['role'] == 'admin'): ?>
    <div class="card" style="margin-top: 20px; border: 2px solid #ffeef1;">
        <h3 style="margin-bottom: 20px; color: #e41e3f; border-bottom: 2px solid #ffeef1; padding-bottom: 10px;">
            <i class="fas fa-exclamation-triangle"></i> Lecturer Controls
        </h3>
        
        <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 15px;">
            <a href="add_course.php" class="btn-primary" style="background: #1877f2;">
                <i class="fas fa-plus-circle"></i> Add New Course
            </a>
            
            <a href="venues.php" class="btn-primary" style="background: #17a2b8;">
                <i class="fas fa-calendar-alt"></i> View Venue Schedule
            </a>
            
            <a href="tasks.php" class="btn-primary" style="background: #28a745;">
                <i class="fas fa-tasks"></i> Manage Assignments
            </a>
            
            <button onclick="showAllUsers()" class="btn-primary" style="background: #6f42c1;">
                <i class="fas fa-users"></i> View All Students
            </button>
        </div>
    </div>
    <?php endif; ?>
</main>

<script>
function showAllUsers() {
    // This could be expanded to show a modal with all students
    alert('This feature would show all students enrolled in your courses.\nTo be implemented in future updates.');
}

// Password strength check
document.querySelector('input[name="new_password"]')?.addEventListener('input', function(e) {
    const password = e.target.value;
    const strength = document.getElementById('password-strength');
    
    if (!strength) {
        const div = document.createElement('div');
        div.id = 'password-strength';
        div.style.marginTop = '5px';
        div.style.fontSize = '0.85rem';
        e.target.parentNode.appendChild(div);
    }
    
    let strengthText = '';
    let strengthColor = '#e41e3f';
    
    if (password.length === 0) {
        strengthText = '';
    } else if (password.length < 6) {
        strengthText = 'Weak - Must be at least 6 characters';
        strengthColor = '#e41e3f';
    } else if (password.length < 8) {
        strengthText = 'Fair';
        strengthColor = '#f7b928';
    } else if (/[A-Z]/.test(password) && /[0-9]/.test(password) && /[^A-Za-z0-9]/.test(password)) {
        strengthText = 'Strong';
        strengthColor = '#42b72a';
    } else if (password.length >= 8) {
        strengthText = 'Good';
        strengthColor = '#17a2b8';
    }
    
    if (strength) {
        strength.textContent = strengthText;
        strength.style.color = strengthColor;
        strength.style.fontWeight = '600';
    }
});
</script>
</div>
</body>
</html>