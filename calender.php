<?php
$page_title = "Calendar - Planner";
$active_page = "calendar";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Get current month and year or from URL
$month = isset($_GET['m']) ? intval($_GET['m']) : date('n');
$year = isset($_GET['y']) ? intval($_GET['y']) : date('Y');

// Validate month and year
if ($month < 1 || $month > 12) $month = date('n');
if ($year < 2000 || $year > 2100) $year = date('Y');

// Date calculations
$first_day_of_month = mktime(0, 0, 0, $month, 1, $year);
$number_of_days = date('t', $first_day_of_month);
$date_info = getdate($first_day_of_month);
$month_name = $date_info['month'];
$day_of_week = $date_info['wday']; // 0 (Sun) to 6 (Sat)

// Prev/Next month
$prev_month = $month - 1;
$prev_year = $year;
if ($prev_month < 1) {
    $prev_month = 12;
    $prev_year--;
}

$next_month = $month + 1;
$next_year = $year;
if ($next_month > 12) {
    $next_month = 1;
    $next_year++;
}

// Fetch tasks for this month
$start_date = "$year-$month-01";
$end_date = "$year-$month-$number_of_days";
$sql = "SELECT * FROM tasks WHERE user_id = '$uid' AND due_date BETWEEN '$start_date' AND '$end_date'";
$result = $conn->query($sql);

$tasks_by_date = [];
while($row = $result->fetch_assoc()) {
    $day = (int)date('j', strtotime($row['due_date']));
    $tasks_by_date[$day][] = $row;
}
?>

<main class="main-content">
    <div class="header-flex" style="justify-content: center; gap: 20px;">
        <a href="?m=<?php echo $prev_month; ?>&y=<?php echo $prev_year; ?>" class="btn-primary" style="background: white; color: #333; border: 1px solid #ddd;">
            <i class="fas fa-chevron-left"></i> Prev
        </a>
        <h2 style="margin: 0; min-width: 200px; text-align: center;"><?php echo $month_name . " " . $year; ?></h2>
        <a href="?m=<?php echo $next_month; ?>&y=<?php echo $next_year; ?>" class="btn-primary" style="background: white; color: #333; border: 1px solid #ddd;">
            Next <i class="fas fa-chevron-right"></i>
        </a>
    </div>

    <div class="calendar-grid">
        <div class="day-name">Sun</div>
        <div class="day-name">Mon</div>
        <div class="day-name">Tue</div>
        <div class="day-name">Wed</div>
        <div class="day-name">Thu</div>
        <div class="day-name">Fri</div>
        <div class="day-name">Sat</div>

        <?php
        // Fill empty slots before the first day
        for ($i = 0; $i < $day_of_week; $i++) {
            echo '<div class="day-cell" style="background: #f9f9f9; cursor: default;"></div>';
        }

        // Fill the days of the month
        for ($current_day = 1; $current_day <= $number_of_days; $current_day++) {
            $is_today = ($current_day == date('j') && $month == date('n') && $year == date('Y')) ? 'today' : '';
            $date_str = sprintf("%04d-%02d-%02d", $year, $month, $current_day);
            
            echo '<div class="day-cell ' . $is_today . '">';
            echo '<div class="day-number">' . $current_day . '</div>';
            
            if (isset($tasks_by_date[$current_day])) {
                foreach($tasks_by_date[$current_day] as $task) {
                    $status_color = ($task['status'] == 'completed') ? '#42b72a' : 
                                   (($task['status'] == 'graded') ? '#17a2b8' : '#1877f2');
                    $bg_color = ($task['status'] == 'completed') ? '#e6f7e9' : 
                               (($task['status'] == 'graded') ? '#e7f3ff' : '#f0f2f5');
                    
                    echo '<div class="task-badge" style="background:'.$bg_color.'; border-left-color:'.$status_color.'; color:'.$status_color.'">';
                    echo '<i class="fas fa-circle" style="font-size:0.6rem;"></i> ';
                    echo htmlspecialchars($task['task_name']);
                    echo '</div>';
                }
            }
            
            // Add task button for admins
            if ($user_role == 'admin') {
                echo '<button onclick="openTaskModal(\'' . $date_str . '\')" 
                      style="background: #f0f2f5; border: none; border-radius: 3px; padding: 2px 5px; 
                             font-size: 0.8rem; color: #666; cursor: pointer; width: 100%; margin-top: 5px;">
                      <i class="fas fa-plus"></i> Add Task
                      </button>';
            }

            echo '</div>';
        }
        ?>
    </div>
</main>

<!-- Task Modal -->
<div id="taskModal" class="modal" style="display:none;">
    <div class="modal-content">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 style="margin:0;">Add Task</h3>
            <span onclick="closeTaskModal()" style="cursor:pointer; font-size:1.5rem;">&times;</span>
        </div>
        
        <form action="add_task.php" method="POST">
            <input type="hidden" name="due_date" id="modal-date-input">
            
            <label class="form-label">Task Name</label>
            <input type="text" name="task_name" class="form-input" placeholder="e.g. Study for Math" required>
            
            <label class="form-label">Description (Optional)</label>
            <textarea name="description" class="form-input" style="height:100px;"></textarea>
            
            <button type="submit" class="btn-primary" style="width:100%;">Save Task</button>
        </form>
    </div>
</div>

<script>
function openTaskModal(date) {
    document.getElementById('modal-date-input').value = date;
    document.getElementById('taskModal').style.display = 'block';
}

function closeTaskModal() {
    document.getElementById('taskModal').style.display = 'none';
}

// Close modal when clicking outside
window.onclick = function(event) {
    var modal = document.getElementById('taskModal');
    if (event.target == modal) {
        closeTaskModal();
    }
}
</script>
</div>
</body>
</html>