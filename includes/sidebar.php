<?php
// includes/sidebar.php
// Note: This file should be included AFTER header.php
?>
<div class="sidebar">
    <div class="profile-section">
        <?php
        // Use gravatar or default avatar if no profile picture
        $avatar_url = "https://ui-avatars.com/api/?name=" . urlencode($user_name) . "&background=1877f2&color=fff&size=150";
        if (isset($profile_pic) && $profile_pic != 'default.png' && file_exists("uploads/" . $profile_pic)) {
            $avatar_url = "uploads/" . $profile_pic;
        }
        ?>
        <img src="<?php echo $avatar_url; ?>" 
             alt="Profile Picture" 
             style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid #e7f3ff; margin-bottom: 15px;">
        
        <h3><?php echo htmlspecialchars($user_name); ?></h3>
        <p style="color: #65676b; font-size: 0.9rem; margin-top: 5px;">
            <i class="fas fa-user-tag"></i> 
            <?php echo $user_role == 'admin' ? 'Lecturer' : 'Student'; ?>
        </p>
    </div>
    
    <ul class="nav-links">
        <li><a href="dashboard.php" class="<?php echo $active_page == 'dashboard' ? 'active' : ''; ?>">
            <i class="fas fa-home"></i> Dashboard
        </a></li>
        
        <li><a href="courses.php" class="<?php echo $active_page == 'courses' ? 'active' : ''; ?>">
            <i class="fas fa-book"></i> My Courses
        </a></li>
        
        <li><a href="tasks.php" class="<?php echo $active_page == 'tasks' ? 'active' : ''; ?>">
            <i class="fas fa-tasks"></i> Assignments
        </a></li>
        
        <?php if($user_role == 'admin'): ?>
            <li><a href="add_course.php">
                <i class="fas fa-plus-circle"></i> Add Course
            </a></li>
            <li><a href="venues.php" class="<?php echo $active_page == 'venues' ? 'active' : ''; ?>">
                <i class="fas fa-calendar-alt"></i> Venue Schedule
            </a></li>
        <?php else: ?>
            <li><a href="enroll_course.php">
                <i class="fas fa-user-plus"></i> Enroll in Courses
            </a></li>
        <?php endif; ?>
        
        <li><a href="calendar.php" class="<?php echo $active_page == 'calendar' ? 'active' : ''; ?>">
            <i class="fas fa-calendar"></i> Calendar
        </a></li>
        
        <li><a href="profile.php" class="<?php echo $active_page == 'profile' ? 'active' : ''; ?>">
            <i class="fas fa-user"></i> Profile
        </a></li>
        
        <li><a href="logout.php" class="logout-link">
            <i class="fas fa-sign-out-alt"></i> Logout
        </a></li>
    </ul>
</div>