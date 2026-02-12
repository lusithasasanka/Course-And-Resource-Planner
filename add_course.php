<?php
$page_title = "Add Course - Planner";
$active_page = "courses";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];

// Access Control
if(!isset($_SESSION['role']) || $_SESSION['role'] != 'admin') {
    die("<div style='text-align:center; padding:50px;'><h2>Access Denied</h2><p>Only Lecturers can add courses.</p><a href='dashboard.php'>Go Home</a></div>");
}

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $c_name = mysqli_real_escape_string($conn, $_POST['course_name']);
    $c_code = mysqli_real_escape_string($conn, $_POST['course_code']);
    $instr  = mysqli_real_escape_string($conn, $_POST['instructor']);
    $venue  = mysqli_real_escape_string($conn, $_POST['venue']);
    $day    = mysqli_real_escape_string($conn, $_POST['day']);
    $time   = mysqli_real_escape_string($conn, $_POST['time']);

    // Check for Conflict
    $check_sql = "SELECT id FROM courses WHERE venue = '$venue' AND schedule_day = '$day' AND schedule_time = '$time'";
    $conflict = $conn->query($check_sql);

    if ($conflict->num_rows > 0) {
        $error = "Values could not be saved: <b>$venue</b> is already booked on <b>$day</b> at <b>$time</b>.";
    } else {
        $sql = "INSERT INTO courses (user_id, course_name, course_code, instructor, venue, schedule_day, schedule_time) 
                VALUES ('$uid', '$c_name', '$c_code', '$instr', '$venue', '$day', '$time')";
        
        if ($conn->query($sql)) {
            header("Location: courses.php");
            exit;
        } else {
            $error = "Values could not be saved: " . $conn->error;
        }
    }
}
?>

<main class="main-content">
    <div class="header-flex">
        <h1 class="page-title">Add New Course</h1>
    </div>

    <div class="card" style="max-width: 600px; margin: 0 auto;">
        <?php if(isset($error)): ?>
            <div style="background:#ffeef1; color:#e41e3f; padding:15px; border-radius:8px; margin-bottom:20px;">
                <?php echo $error; ?>
            </div>
        <?php endif; ?>

        <form method="POST">
            <label class="form-label">Course Name</label>
            <input type="text" name="course_name" class="form-input" placeholder="e.g. Data Structures" required>

            <label class="form-label">Course Code</label>
            <input type="text" name="course_code" class="form-input" placeholder="e.g. CS101" required>

            <label class="form-label">Instructor Name</label>
            <input type="text" name="instructor" class="form-input" placeholder="e.g. Dr. Smith">

            <label class="form-label">Select Venue</label>
            <select name="venue" class="form-input" required>
                <option value="">Select Venue</option>
                <option value="Lecture Hall 1">Lecture Hall 1</option>
                <option value="Lecture Hall 2">Lecture Hall 2</option>
                <option value="Computer Lab 1">Computer Lab 1</option>
                <option value="Computer Lab 2">Computer Lab 2</option>
                <option value="Seminar Room 1">Seminar Room 1</option>
                <option value="Seminar Room 2">Seminar Room 2</option>
            </select>

            <div style="display:flex; gap:10px; margin-top: 10px;">
                <div style="flex:1;">
                    <label class="form-label">Day</label>
                    <select name="day" class="form-input" required>
                        <option value="">Select Day</option>
                        <option value="Monday">Monday</option>
                        <option value="Tuesday">Tuesday</option>
                        <option value="Wednesday">Wednesday</option>
                        <option value="Thursday">Thursday</option>
                        <option value="Friday">Friday</option>
                        <option value="Saturday">Saturday</option>
                        <option value="Sunday">Sunday</option>
                    </select>
                </div>
                <div style="flex:1;">
                    <label class="form-label">Time Slot</label>
                    <select name="time" class="form-input" required>
                        <option value="">Select Time</option>
                        <option value="08:00 AM - 10:00 AM">08:00 AM - 10:00 AM</option>
                        <option value="10:00 AM - 12:00 PM">10:00 AM - 12:00 PM</option>
                        <option value="01:00 PM - 03:00 PM">01:00 PM - 03:00 PM</option>
                        <option value="03:00 PM - 05:00 PM">03:00 PM - 05:00 PM</option>
                        <option value="05:00 PM - 07:00 PM">05:00 PM - 07:00 PM</option>
                    </select>
                </div>
            </div>

            <div style="display:flex; justify-content:space-between; margin-top:20px;">
                <a href="courses.php" class="btn-primary" style="background:#f0f2f5; color:#333;">Cancel</a>
                <button type="submit" class="btn-primary" style="padding:10px 40px;">Save Course</button>
            </div>
        </form>
    </div>
</main>
</div>
</body>
</html>