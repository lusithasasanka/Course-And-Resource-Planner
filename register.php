<?php
include 'config.php';
$message = "";

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $fullname = mysqli_real_escape_string($conn, $_POST['fullname']);
    $email = mysqli_real_escape_string($conn, $_POST['email']);
    $password = mysqli_real_escape_string($conn, $_POST['password']);
    $confirm_password = mysqli_real_escape_string($conn, $_POST['confirm_password']);
    $role = $_POST['role'];
    
    // Validate passwords match
    if ($password !== $confirm_password) {
        $message = "<div class='error'>Passwords do not match!</div>";
    } else {
        // Check if email exists
        $check_sql = "SELECT id FROM users WHERE email = '$email'";
        if ($conn->query($check_sql)->num_rows > 0) {
            $message = "<div class='error'>Email already registered. <a href='login.php'>Login here</a></div>";
        } else {
            // Hash password
            $hashed_password = password_hash($password, PASSWORD_DEFAULT);
            
            // Handle profile picture upload
            $profile_pic = "default.png";
            if (isset($_FILES["profile_pic"]) && $_FILES["profile_pic"]["error"] == 0) {
                $target_dir = "uploads/";
                if (!file_exists($target_dir)) {
                    mkdir($target_dir, 0777, true);
                }
                
                $file_extension = pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION);
                $profile_pic = time() . "_" . uniqid() . "." . $file_extension;
                $target_file = $target_dir . $profile_pic;
                
                // Check file size (max 2MB)
                if ($_FILES["profile_pic"]["size"] > 2000000) {
                    $message = "<div class='error'>File is too large. Maximum size is 2MB.</div>";
                } else {
                    move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file);
                }
            }
            
            // Insert user
            $sql = "INSERT INTO users (fullname, email, password, profile_pic, role) 
                    VALUES ('$fullname', '$email', '$hashed_password', '$profile_pic', '$role')";
            
            if ($conn->query($sql) === TRUE) {
                $message = "<div class='success'>Registration successful! <a href='login.php'>Login Now</a></div>";
            } else {
                $message = "<div class='error'>Error: " . $conn->error . "</div>";
            }
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <title>Register - University Planner</title>
    <link rel="stylesheet" href="style.css">
    <style>
        .register-container {
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            background: linear-gradient(135deg, #6e8efb 0%, #a777e3 100%);
            padding: 20px;
        }
        .register-box {
            background: white;
            padding: 40px;
            border-radius: 10px;
            box-shadow: 0 5px 20px rgba(0,0,0,0.2);
            width: 100%;
            max-width: 500px;
        }
        .register-box h2 {
            text-align: center;
            margin-bottom: 10px;
            color: #333;
        }
        .register-box p {
            text-align: center;
            color: #666;
            margin-bottom: 30px;
        }
        .form-group {
            margin-bottom: 20px;
        }
        .form-group label {
            display: block;
            margin-bottom: 5px;
            font-weight: 600;
            color: #333;
        }
        .form-group input, .form-group select {
            width: 100%;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font-size: 16px;
        }
        .role-selection {
            display: flex;
            gap: 10px;
            margin-bottom: 20px;
        }
        .role-option {
            flex: 1;
            padding: 15px;
            text-align: center;
            border: 2px solid #ddd;
            border-radius: 5px;
            cursor: pointer;
            transition: all 0.3s;
        }
        .role-option:hover {
            border-color: #1877f2;
        }
        .role-option.selected {
            border-color: #1877f2;
            background: #e7f3ff;
        }
        .role-option i {
            font-size: 24px;
            margin-bottom: 10px;
            display: block;
            color: #1877f2;
        }
        .btn-register {
            width: 100%;
            padding: 12px;
            background: #1877f2;
            color: white;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            font-weight: 600;
            margin-top: 10px;
        }
        .btn-register:hover {
            background: #166fe5;
        }
        .error {
            background: #ffeef1;
            color: #e41e3f;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
        }
        .success {
            background: #e6f7e9;
            color: #28a745;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 15px;
            text-align: center;
        }
        .login-link {
            text-align: center;
            margin-top: 20px;
            color: #666;
        }
        .login-link a {
            color: #1877f2;
            text-decoration: none;
        }
    </style>
</head>
<body>
    <div class="register-container">
        <div class="register-box">
            <h2>Create Account</h2>
            <p>Join as Student or Lecturer</p>
            
            <?php echo $message; ?>
            
            <form method="POST" enctype="multipart/form-data">
                <input type="hidden" name="role" id="roleInput" value="student">
                
                <div class="role-selection">
                    <div class="role-option selected" onclick="selectRole('student')">
                        <i class="fas fa-user-graduate"></i>
                        <h4>Student</h4>
                        <p style="font-size: 0.9em; color: #666;">View courses & assignments</p>
                    </div>
                    <div class="role-option" onclick="selectRole('admin')">
                        <i class="fas fa-chalkboard-teacher"></i>
                        <h4>Lecturer</h4>
                        <p style="font-size: 0.9em; color: #666;">Create courses & assignments</p>
                    </div>
                </div>
                
                <div class="form-group">
                    <label>Full Name</label>
                    <input type="text" name="fullname" placeholder="Enter your full name" required>
                </div>
                
                <div class="form-group">
                    <label>Email Address</label>
                    <input type="email" name="email" placeholder="Enter your email" required>
                </div>
                
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" placeholder="Create a password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label>Confirm Password</label>
                    <input type="password" name="confirm_password" placeholder="Confirm your password" required>
                </div>
                
                <div class="form-group">
                    <label>Profile Picture (Optional)</label>
                    <input type="file" name="profile_pic" accept="image/*">
                </div>
                
                <button type="submit" class="btn-register">Create Account</button>
            </form>
            
            <div class="login-link">
                Already have an account? <a href="login.php">Login here</a>
            </div>
        </div>
    </div>
    
    <script>
    function selectRole(role) {
        document.getElementById('roleInput').value = role;
        
        // Update UI
        document.querySelectorAll('.role-option').forEach(opt => {
            opt.classList.remove('selected');
        });
        document.querySelectorAll('.role-option')[role === 'student' ? 0 : 1].classList.add('selected');
        
        // Update title
        document.querySelector('h2').textContent = role === 'student' ? 'Student Registration' : 'Lecturer Registration';
    }
    </script>
    <script src="https://kit.fontawesome.com/a076d05399.js" crossorigin="anonymous"></script>
</body>
</html>