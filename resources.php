<?php
$page_title = "Course Resources - Planner";
$active_page = "courses";
include 'includes/header.php';
include 'includes/sidebar.php';
include 'config.php';

$uid = $_SESSION['user_id'];
$course_id = isset($_GET['course_id']) ? intval($_GET['course_id']) : 0;

// Fetch Course Info
$course_res = $conn->query("SELECT * FROM courses WHERE id='$course_id'");
$course = ($course_res->num_rows > 0) ? $course_res->fetch_assoc() : null;

// Check if user has access to this course
if ($course) {
    if ($_SESSION['role'] == 'admin') {
        // Admin must own the course
        if ($course['user_id'] != $uid) {
            $course = null;
        }
    } else {
        // Student must be enrolled
        $enrollment_check = $conn->query("SELECT id FROM student_courses WHERE student_id='$uid' AND course_id='$course_id'");
        if ($enrollment_check->num_rows == 0) {
            $course = null;
        }
    }
}

// Handle Add Resource (Admin only)
if ($_SERVER["REQUEST_METHOD"] == "POST" && $course && $_SESSION['role'] == 'admin') {
    $title = mysqli_real_escape_string($conn, $_POST['title']);
    $type = $_POST['type'];
    $content = "";

    if ($type == 'link') {
        $content = mysqli_real_escape_string($conn, $_POST['link_url']);
    } elseif ($type == 'file') {
        // File Upload Logic
        $target_dir = "uploads/";
        if (!file_exists($target_dir)) { mkdir($target_dir, 0777, true); }
        
        $file_name = basename($_FILES["file_upload"]["name"]);
        $target_file = $target_dir . time() . "_" . $file_name;
        
        if (move_uploaded_file($_FILES["file_upload"]["tmp_name"], $target_file)) {
            $content = $target_file;
        }
    } elseif ($type == 'note') {
        $content = mysqli_real_escape_string($conn, $_POST['note_content']);
    }

    if ($content) {
        $sql = "INSERT INTO resources (user_id, course_id, title, type, content) VALUES ('$uid', '$course_id', '$title', '$type', '$content')";
        $conn->query($sql);
        header("Location: resources.php?course_id=$course_id");
        exit;
    }
}

// Handle Delete (Admin only or resource owner)
if (isset($_GET['delete']) && $_SESSION['role'] == 'admin') {
    $rid = intval($_GET['delete']);
    $conn->query("DELETE FROM resources WHERE id='$rid' AND user_id='$uid'");
    header("Location: resources.php?course_id=$course_id");
    exit;
}

// Fetch resources for this course
if ($course) {
    $res_query = $conn->query("SELECT * FROM resources WHERE course_id='$course_id' ORDER BY id DESC");
}
?>

<main class="main-content">
    <?php if (!$course): ?>
        <div class="card" style="text-align:center;">
            <h3>Course Not Found</h3>
            <p>You don't have access to this course or it doesn't exist.</p>
            <a href="courses.php" class="btn-primary">Back to Courses</a>
        </div>
    <?php else: ?>
        <div class="header-flex">
            <div>
                <a href="courses.php" style="color:#666; text-decoration:none; font-size:0.9rem;">
                    <i class="fas fa-arrow-left"></i> Back to Courses
                </a>
                <h1 class="page-title" style="margin-top:5px;">
                    <?php echo htmlspecialchars($course['course_name']); ?> 
                    <span style="font-weight:400; color:#888;">Resources</span>
                </h1>
            </div>
            
            <?php if($_SESSION['role'] == 'admin'): ?>
            <button onclick="document.getElementById('resModal').style.display='block'" class="btn-primary">
                <i class="fas fa-plus"></i> Add Resource
            </button>
            <?php endif; ?>
        </div>

        <div class="card">
            <?php if(isset($res_query) && $res_query->num_rows > 0): ?>
                <div class="grid-2">
                    <?php while($r = $res_query->fetch_assoc()): 
                        $icon = ($r['type']=='link') ? 'fa-link' : (($r['type']=='file') ? 'fa-file-alt' : 'fa-sticky-note');
                        $color = ($r['type']=='link') ? '#1877f2' : (($r['type']=='file') ? '#e41e3f' : '#42b72a');
                    ?>
                    <div class="card" style="padding:20px;">
                        <div style="display:flex; align-items:center; margin-bottom:15px;">
                            <div style="width:50px; height:50px; background:<?php echo $color; ?>15; color:<?php echo $color; ?>; 
                                 display:flex; align-items:center; justify-content:center; border-radius:10px; margin-right:15px;">
                                <i class="fas <?php echo $icon; ?>" style="font-size:1.2rem;"></i>
                            </div>
                            <div style="flex:1;">
                                <h4 style="margin:0; font-weight:600;"><?php echo htmlspecialchars($r['title']); ?></h4>
                                <p style="color:#666; font-size:0.9rem; margin-top:5px;">
                                    Added: <?php echo date('M d, Y', strtotime($r['created_at'])); ?>
                                </p>
                            </div>
                            
                            <?php if($_SESSION['role'] == 'admin'): ?>
                            <a href="?course_id=<?php echo $course_id; ?>&delete=<?php echo $r['id']; ?>" 
                               style="color:#ccc; padding:5px;" 
                               onclick="return confirm('Delete this resource?')">
                                <i class="fas fa-trash"></i>
                            </a>
                            <?php endif; ?>
                        </div>
                        
                        <?php if($r['type'] == 'link'): ?>
                            <a href="<?php echo htmlspecialchars($r['content']); ?>" target="_blank" 
                               class="btn-primary" style="display:block; text-align:center;">
                                <i class="fas fa-external-link-alt"></i> Visit Link
                            </a>
                        <?php elseif($r['type'] == 'file'): ?>
                            <a href="<?php echo htmlspecialchars($r['content']); ?>" target="_blank" 
                               class="btn-primary" style="display:block; text-align:center;">
                                <i class="fas fa-download"></i> Download File
                            </a>
                        <?php else: ?>
                            <div style="background:#f8f9fa; padding:15px; border-radius:5px; margin-top:10px;">
                                <?php echo nl2br(htmlspecialchars($r['content'])); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                    <?php endwhile; ?>
                </div>
            <?php else: ?>
                <p style="text-align:center; color:#888; padding:30px;">
                    No resources available for this course yet.
                    <?php if($_SESSION['role'] == 'admin'): ?>
                        Add your first resource!
                    <?php endif; ?>
                </p>
            <?php endif; ?>
        </div>
    <?php endif; ?>
</main>

<!-- Add Resource Modal -->
<div id="resModal" class="modal" style="display:none;">
    <div class="modal-content">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:20px;">
            <h3 style="margin:0;">Add Resource</h3>
            <span onclick="document.getElementById('resModal').style.display='none'" 
                  style="cursor:pointer; font-size:1.5rem;">&times;</span>
        </div>
        
        <form method="POST" enctype="multipart/form-data">
            <label class="form-label">Resource Title</label>
            <input type="text" name="title" class="form-input" placeholder="e.g. Lecture 1 Slides" required>
            
            <label class="form-label">Type</label>
            <select name="type" class="form-input" onchange="toggleType(this.value)" required>
                <option value="link">Website Link</option>
                <option value="file">File Upload</option>
                <option value="note">Text Note</option>
            </select>
            
            <div id="link-input">
                <label class="form-label">URL</label>
                <input type="url" name="link_url" class="form-input" placeholder="https://...">
            </div>
            
            <div id="file-input" style="display:none;">
                <label class="form-label">Select File</label>
                <input type="file" name="file_upload" class="form-input" style="padding:10px;">
            </div>
            
            <div id="note-input" style="display:none;">
                <label class="form-label">Note Content</label>
                <textarea name="note_content" class="form-input" style="height:150px;" placeholder="Enter your notes here..."></textarea>
            </div>
            
            <div style="display:flex; justify-content:space-between; margin-top:20px;">
                <button type="button" onclick="document.getElementById('resModal').style.display='none'" 
                        class="btn-primary" style="background:#f0f2f5; color:#333;">
                    Cancel
                </button>
                <button type="submit" class="btn-primary">Add Resource</button>
            </div>
        </form>
    </div>
</div>

<script>
function toggleType(val) {
    document.getElementById('link-input').style.display = 'none';
    document.getElementById('file-input').style.display = 'none';
    document.getElementById('note-input').style.display = 'none';
    
    if(val === 'link') {
        document.getElementById('link-input').style.display = 'block';
    } else if(val === 'file') {
        document.getElementById('file-input').style.display = 'block';
    } else if(val === 'note') {
        document.getElementById('note-input').style.display = 'block';
    }
}

// Show link input by default
toggleType('link');

// Close modal when clicking outside
window.onclick = function(event) {
    var modal = document.getElementById('resModal');
    if (event.target == modal) {
        modal.style.display = 'none';
    }
}
</script>
</div>
</body>
</html>