<?php
include 'config.php';

echo "<!DOCTYPE html>
<html>
<head>
    <title>Database Setup</title>
    <style>
        body { font-family: Arial; padding: 20px; background: #f5f5f5; }
        .container { max-width: 800px; margin: 0 auto; background: white; padding: 30px; border-radius: 10px; box-shadow: 0 0 10px rgba(0,0,0,0.1); }
        h2 { color: #333; border-bottom: 2px solid #1877f2; padding-bottom: 10px; }
        .success { color: green; background: #e6f7e9; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .error { color: red; background: #ffeef1; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .info { color: blue; background: #e7f3ff; padding: 10px; border-radius: 5px; margin: 10px 0; }
        .btn { display: inline-block; padding: 10px 20px; background: #1877f2; color: white; text-decoration: none; border-radius: 5px; margin-top: 20px; }
    </style>
</head>
<body>
<div class='container'>
<h2>Database Setup Tool</h2>";

// Create tables
$tables = [
    "users" => "CREATE TABLE IF NOT EXISTS users (
        id INT AUTO_INCREMENT PRIMARY KEY,
        fullname VARCHAR(100) NOT NULL,
        email VARCHAR(100) UNIQUE NOT NULL,
        password VARCHAR(255) NOT NULL,
        profile_pic VARCHAR(255) DEFAULT 'default.png',
        role ENUM('student', 'admin') DEFAULT 'student',
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    )",
    
    "courses" => "CREATE TABLE IF NOT EXISTS courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        course_name VARCHAR(100) NOT NULL,
        course_code VARCHAR(20) NOT NULL,
        instructor VARCHAR(100),
        venue VARCHAR(100),
        schedule_day ENUM('Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday', 'Sunday'),
        schedule_time VARCHAR(50),
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    )",
    
    "student_courses" => "CREATE TABLE IF NOT EXISTS student_courses (
        id INT AUTO_INCREMENT PRIMARY KEY,
        student_id INT NOT NULL,
        course_id INT NOT NULL,
        enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (student_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE,
        UNIQUE KEY unique_enrollment (student_id, course_id)
    )",
    
    "tasks" => "CREATE TABLE IF NOT EXISTS tasks (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        course_id INT,
        task_name VARCHAR(255) NOT NULL,
        description TEXT,
        due_date DATE NOT NULL,
        status ENUM('pending', 'completed', 'graded') DEFAULT 'pending',
        grade VARCHAR(10),
        feedback TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE SET NULL
    )",
    
    "resources" => "CREATE TABLE IF NOT EXISTS resources (
        id INT AUTO_INCREMENT PRIMARY KEY,
        user_id INT NOT NULL,
        course_id INT NOT NULL,
        title VARCHAR(255) NOT NULL,
        type ENUM('link', 'file', 'note') NOT NULL,
        content TEXT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        FOREIGN KEY (course_id) REFERENCES courses(id) ON DELETE CASCADE
    )"
];

foreach ($tables as $table_name => $sql) {
    if ($conn->query($sql) === TRUE) {
        echo "<div class='success'>✓ Table '$table_name' created successfully</div>";
    } else {
        echo "<div class='error'>✗ Error creating table '$table_name': " . $conn->error . "</div>";
    }
}

// Insert sample data
echo "<h3>Inserting Sample Data...</h3>";

// Check if data already exists
$check = $conn->query("SELECT COUNT(*) as count FROM users");
$row = $check->fetch_assoc();

if ($row['count'] == 0) {
    // Insert admin (password: Admin123!)
    $admin_pass = password_hash('Admin123!', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (fullname, email, password, role) VALUES 
        ('System Administrator', 'admin@university.edu', '$admin_pass', 'admin')");
    
    // Insert lecturer
    $conn->query("INSERT INTO users (fullname, email, password, role) VALUES 
        ('Dr. Sarah Johnson', 'lecturer@university.edu', '$admin_pass', 'admin')");
    
    // Insert students
    $student_pass = password_hash('password', PASSWORD_DEFAULT);
    $conn->query("INSERT INTO users (fullname, email, password, role) VALUES 
        ('John Smith', 'john@student.edu', '$student_pass', 'student'),
        ('Emma Wilson', 'emma@student.edu', '$student_pass', 'student'),
        ('Michael Brown', 'michael@student.edu', '$student_pass', 'student')");
    
    echo "<div class='success'>✓ Sample users inserted</div>";
    
    // Insert courses
    $conn->query("INSERT INTO courses (user_id, course_name, course_code, instructor, venue, schedule_day, schedule_time) VALUES 
        (2, 'Data Structures', 'CS201', 'Dr. Sarah Johnson', 'Lecture Hall 1', 'Monday', '08:00 AM - 10:00 AM'),
        (2, 'Database Systems', 'CS202', 'Dr. Sarah Johnson', 'Computer Lab 1', 'Wednesday', '10:00 AM - 12:00 PM'),
        (1, 'Web Development', 'CS301', 'System Admin', 'Computer Lab 2', 'Tuesday', '01:00 PM - 03:00 PM')");
    
    echo "<div class='success'>✓ Sample courses inserted</div>";
    
    // Insert enrollments
    $conn->query("INSERT INTO student_courses (student_id, course_id) VALUES 
        (3, 1), (3, 2), (4, 1), (5, 3)");
    
    echo "<div class='success'>✓ Sample enrollments inserted</div>";
    
    // Insert tasks
    $conn->query("INSERT INTO tasks (user_id, course_id, task_name, description, due_date, status) VALUES 
        (2, 1, 'Linked List Implementation', 'Implement all linked list operations', '2024-04-20', 'pending'),
        (2, 1, 'Sorting Algorithms', 'Compare bubble, merge, and quick sort', '2024-04-25', 'pending'),
        (2, 2, 'ER Diagram Design', 'Design database for library system', '2024-04-18', 'completed'),
        (1, 3, 'HTML/CSS Website', 'Create responsive portfolio website', '2024-04-30', 'pending')");
    
    echo "<div class='success'>✓ Sample tasks inserted</div>";
} else {
    echo "<div class='info'>⚠ Database already has data. Skipping sample data insertion.</div>";
}

echo "<h3>Setup Complete!</h3>";
echo "<p>Database setup completed successfully.</p>";
echo "<p><strong>Test Login Credentials:</strong></p>";
echo "<p>Admin: admin@university.edu / Admin123!</p>";
echo "<p>Student: john@student.edu / password</p>";
echo "<a href='login.php' class='btn'>Go to Login</a>";
echo "</div></body></html>";
?>