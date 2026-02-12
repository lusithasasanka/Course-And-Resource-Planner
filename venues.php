<?php
$page_title = "Venue Availability - Planner";
$active_page = "venues";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

// Only admins can access
if($_SESSION['role'] != 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Fetch all scheduled courses
$result = $conn->query("SELECT * FROM courses");
$schedule = [];

while ($row = $result->fetch_assoc()) {
    if ($row['venue'] && $row['schedule_day'] && $row['schedule_time']) {
        $schedule[$row['venue']][$row['schedule_day']][$row['schedule_time']] = $row;
    }
}

$venues = ["Lecture Hall 1", "Lecture Hall 2", "Computer Lab 1", "Computer Lab 2", "Seminar Room 1", "Seminar Room 2"];
$days = ["Monday", "Tuesday", "Wednesday", "Thursday", "Friday", "Saturday", "Sunday"];
$times = ["08:00 AM - 10:00 AM", "10:00 AM - 12:00 PM", "01:00 PM - 03:00 PM", "03:00 PM - 05:00 PM", "05:00 PM - 07:00 PM"];
?>

<main class="main-content">
    <h1 class="page-title">Venue Availability</h1>
    <p style="color: #666; margin-bottom: 20px;">Check venue bookings and schedule new courses.</p>

    <!-- Venue Tabs -->
    <div style="display:flex; gap:10px; margin-bottom:20px; flex-wrap: wrap;">
        <?php foreach($venues as $index => $v): ?>
            <button onclick="showVenue('<?php echo md5($v); ?>')" 
                    class="btn-primary" 
                    style="background:<?php echo $index==0?'#1877f2':'white'; ?>; 
                           color:<?php echo $index==0?'white':'#333'; ?>; 
                           border:1px solid #ddd;"
                    id="btn-<?php echo md5($v); ?>">
                <?php echo $v; ?>
            </button>
        <?php endforeach; ?>
    </div>

    <!-- Venue Schedules -->
    <?php foreach($venues as $index => $v): ?>
        <div id="view-<?php echo md5($v); ?>" class="card venue-view" style="display:<?php echo $index==0?'block':'none'; ?>;">
            <h2 style="margin-bottom:20px; color:#1877f2;"><?php echo $v; ?> Schedule</h2>
            
            <?php if(isset($schedule[$v])): ?>
                <div class="table-container">
                <table>
                    <thead>
                        <tr>
                            <th width="150">Time Slot</th>
                            <?php foreach($days as $d): echo "<th>$d</th>"; endforeach; ?>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($times as $t): ?>
                        <tr>
                            <td style="font-weight:600; color:#555; background:#f8f9fa;"><?php echo $t; ?></td>
                            <?php foreach($days as $d): ?>
                                <td>
                                    <?php 
                                    if (isset($schedule[$v][$d][$t])) {
                                        $c = $schedule[$v][$d][$t];
                                        echo "<div style='background:#ffeef1; color:#e41e3f; padding:8px; border-radius:5px;'>";
                                        echo "<strong>" . htmlspecialchars($c['course_code']) . "</strong><br>";
                                        echo "<small>" . htmlspecialchars($c['course_name']) . "</small>";
                                        echo "</div>";
                                    } else {
                                        echo "<span style='color:#42b72a;'><i class='fas fa-check'></i> Available</span>";
                                    }
                                    ?>
                                </td>
                            <?php endforeach; ?>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                </div>
            <?php else: ?>
                <p style="text-align:center; padding:20px; color:#666;">
                    No bookings for <?php echo $v; ?> yet. 
                    <a href="add_course.php">Schedule a course</a>
                </p>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</main>

<script>
function showVenue(id) {
    // Hide all venue views
    document.querySelectorAll('.venue-view').forEach(el => {
        el.style.display = 'none';
    });
    
    // Reset all buttons
    document.querySelectorAll('button[id^="btn-"]').forEach(el => {
        el.style.background = 'white';
        el.style.color = '#333';
    });
    
    // Show selected venue
    document.getElementById('view-' + id).style.display = 'block';
    
    // Highlight selected button
    var btn = document.getElementById('btn-' + id);
    btn.style.background = '#1877f2';
    btn.style.color = 'white';
}
</script>
</div>
</body>
</html>