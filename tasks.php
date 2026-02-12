<?php
$page_title = "Assignments - Planner";
$active_page = "tasks";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];
$user_role = $_SESSION['role'];

// Handle Completion Toggle
if (isset($_GET['toggle'])) {
    $tid = intval($_GET['toggle']);
    $check = $conn->query("SELECT status FROM tasks WHERE id='$tid' AND user_id='$uid'");
    if($check->num_rows > 0) {
        $curr = $check->fetch_assoc()['status'];
        $new = ($curr == 'completed') ? 'pending' : 'completed';
        $conn->query("UPDATE tasks SET status='$new' WHERE id='$tid'");
    }
    header("Location: tasks.php");
    exit;
}

// Handle Delete
if (isset($_GET['delete'])) {
    $tid = intval($_GET['delete']);
    $conn->query("DELETE FROM tasks WHERE id='$tid' AND user_id='$uid'");
    header("Location: tasks.php");
    exit;
}

// Fetch tasks
$sql = "SELECT t.*, c.course_code, c.course_name 
        FROM tasks t 
        LEFT JOIN courses c ON t.course_id = c.id 
        WHERE t.user_id='$uid' 
        ORDER BY t.due_date ASC";
$result = $conn->query($sql);
?>

<main class="main-content">
    <div class="header-flex">
        <h1 class="page-title">My Assignments</h1>
        <?php if($user_role == 'admin'): ?>
        <button onclick="openTaskModal()" class="btn-primary">
            <i class="fas fa-plus"></i> Add Assignment
        </button>
        <?php endif; ?>
    </div>

    <div class="card">
        <h3>All Assignments</h3>
        <?php if($result->num_rows > 0): ?>
        <div class="table-container">
            <table>
                <thead>
                    <tr>
                        <th width="50">Status</th>
                        <th>Assignment</th>
                        <th>Course</th>
                        <th>Due Date</th>
                        <th width="100">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php while($row = $result->fetch_assoc()): 
                        $due_date = strtotime($row['due_date']);
                        $is_overdue = ($row['status'] != 'completed' && $due_date < time());
                    ?>
                    <tr style="<?php echo ($row['status'] == 'completed') ? 'opacity:0.7;' : ''; ?>">
                        <td>
                            <a href="?toggle=<?php echo $row['id']; ?>" 
                               style="color:<?php echo ($row['status'] == 'completed') ? '#42b72a' : '#ddd'; ?>; 
                                      font-size:1.5rem;"
                               title="Toggle Complete">
                                <i class="fas fa-check-circle"></i>
                            </a>
                        </td>
                        <td>
                            <strong><?php echo htmlspecialchars($row['task_name']); ?></strong>
                            <?php if(!empty($row['description'])): ?>
                                <br><small style="color:#666;"><?php echo substr(htmlspecialchars($row['description']), 0, 50); ?>...</small>
                            <?php endif; ?>
                            <?php if($is_overdue): ?>
                                <br><span style="color:red; font-size:0.8rem;">OVERDUE</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if($row['course_code']): ?>
                                <?php echo htmlspecialchars($row['course_code']); ?>
                            <?php else: ?>
                                <span style="color:#999;">No course</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php echo date('M d, Y', $due_date); ?>
                        </td>
                        <td>
                            <?php if($user_role == 'admin'): ?>
                                <a href="edit_assignment.php?id=<?php echo $row['id']; ?>" 
                                   style="color:#17a2b8; margin-right:10px;" 
                                   title="Edit">
                                    <i class="fas fa-edit"></i>
                                </a>
                                <a href="?delete=<?php echo $row['id']; ?>" 
                                   style="color:#e41e3f;" 
                                   onclick="return confirm('Delete this assignment?')"
                                   title="Delete">
                                    <i class="fas fa-trash"></i>
                                </a>
                            <?php else: ?>
                                <?php if($row['grade']): ?>
                                    <span style="color:#17a2b8;" title="Grade: <?php echo htmlspecialchars($row['grade']); ?>">
                                        <i class="fas fa-star"></i> <?php echo htmlspecialchars($row['grade']); ?>
                                    </span>
                                <?php endif; ?>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
        <?php else: ?>
            <p style="text-align:center; padding:20px; color:#888;">No assignments found.</p>
        <?php endif; ?>
    </div>
</main>

<!-- Add Task Modal -->
<div id="taskModal" class="modal" style="display:none;">
    <div class="modal-content">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 style="margin:0;">Add New Assignment</h3>
            <span onclick="closeTaskModal()" style="cursor:pointer; font-size:1.5rem;">&times;</span>
        </div>
        <form action="add_task.php" method="POST">
            <label class="form-label">Course (Optional)</label>
            <select name="course_id" class="form-input">
                <option value="">Select Course</option>
                <?php 
                $courses = $conn->query("SELECT id, course_code, course_name FROM courses WHERE user_id='$uid'");
                while($course = $courses->fetch_assoc()): ?>
                    <option value="<?php echo $course['id']; ?>">
                        <?php echo htmlspecialchars($course['course_code'] . ' - ' . $course['course_name']); ?>
                    </option>
                <?php endwhile; ?>
            </select>
            
            <label class="form-label">Assignment Title</label>
            <input type="text" name="task_name" class="form-input" required>
            
            <label class="form-label">Description (Optional)</label>
            <textarea name="description" class="form-input" style="height:100px;"></textarea>
            
            <label class="form-label">Due Date</label>
            <input type="date" name="due_date" class="form-input" required>
            
            <button type="submit" class="btn-primary" style="width:100%;">Create Assignment</button>
        </form>
    </div>
</div>

<script>
function openTaskModal() {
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