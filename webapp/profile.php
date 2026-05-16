<?php
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

$email = $_SESSION['email'];
$success = '';
$error = '';

// Get student id and current details
$stmt = $conn->prepare("SELECT s.sid, sd.* FROM student s LEFT JOIN student_details sd ON s.sid = sd.sid WHERE s.email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$details = $stmt->get_result()->fetch_assoc();

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $pname = $_POST['pname'] ?? '';
    $pphone = $_POST['pphone'] ?? '';
    $pemail = $_POST['pemail'] ?? '';
    $tenth_percent = !empty($_POST['tenth_percent']) ? intval($_POST['tenth_percent']) : NULL;
    $twelfth_percent = !empty($_POST['twelfth_percent']) ? intval($_POST['twelfth_percent']) : NULL;
    $pref_city = $_POST['pref_city'] ?? '';
    $complications = $_POST['complications'] ?? '';
    $passing_year_10 = !empty($_POST['passing_year_10']) ? intval($_POST['passing_year_10']) : NULL;
    $passing_year_12 = !empty($_POST['passing_year_12']) ? intval($_POST['passing_year_12']) : NULL;
    $course = $_POST['course'] ?? '';
    $college_name = $_POST['college_name'] ?? '';
    $board = $_POST['board'] ?? '';
    $applied_for = $_POST['applied_for'] ?? '';

    $update_stmt = $conn->prepare("UPDATE student_details SET 
        pname=?, pphone=?, pemail=?, tenth_percent=?, twelfth_percent=?, pref_city=?, 
        complications=?, passing_year_10=?, passing_year_12=?, course=?, college_name=?, board=?, applied_for=? 
        WHERE sid=?");
        
    $update_stmt->bind_param("sssiissiissssi", $pname, $pphone, $pemail, $tenth_percent, $twelfth_percent, $pref_city, $complications, $passing_year_10, $passing_year_12, $course, $college_name, $board, $applied_for, $details['sid']);
    
    if ($update_stmt->execute()) {
        $success = "Profile details updated successfully!";
        // Refresh details
        $stmt->execute();
        $details = $stmt->get_result()->fetch_assoc();
    } else {
        $error = "Failed to update profile details.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Profile - Exam System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container" style="max-width: 800px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h2>Complete Your Academic Profile</h2>
            <a href="dashboard.php" class="btn" style="width: auto;">Back to Dashboard</a>
        </div>

        <div class="glass-card">
            <?php if($error): ?>
                <div style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div style="background: rgba(34, 197, 94, 0.2); border: 1px solid #22c55e; color: #86efac; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?= htmlspecialchars($success) ?>
                </div>
            <?php endif; ?>

            <form method="POST" action="profile.php">
                <h3>Parent/Guardian Details</h3>
                <div class="grid">
                    <div class="form-group">
                        <label>Parent Name</label>
                        <input type="text" name="pname" value="<?= htmlspecialchars($details['pname'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Parent Phone</label>
                        <input type="tel" name="pphone" value="<?= htmlspecialchars($details['pphone'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Parent Email</label>
                    <input type="email" name="pemail" value="<?= htmlspecialchars($details['pemail'] ?? '') ?>" required>
                </div>

                <h3 style="margin-top: 1.5rem;">Academic Details</h3>
                <div class="grid">
                    <div class="form-group">
                        <label>10th Percentage</label>
                        <input type="number" name="tenth_percent" value="<?= htmlspecialchars($details['tenth_percent'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>10th Passing Year</label>
                        <input type="number" name="passing_year_10" value="<?= htmlspecialchars($details['passing_year_10'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="grid">
                    <div class="form-group">
                        <label>12th Percentage</label>
                        <input type="number" name="twelfth_percent" value="<?= htmlspecialchars($details['twelfth_percent'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>12th Passing Year</label>
                        <input type="number" name="passing_year_12" value="<?= htmlspecialchars($details['passing_year_12'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="form-group">
                    <label>Education Board (e.g., CBSE, ICSE)</label>
                    <input type="text" name="board" value="<?= htmlspecialchars($details['board'] ?? '') ?>" required>
                </div>
                
                <h3 style="margin-top: 1.5rem;">Exam Preferences</h3>
                <div class="grid">
                    <div class="form-group">
                        <label>Applied For</label>
                        <input type="text" name="applied_for" value="<?= htmlspecialchars($details['applied_for'] ?? '') ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Preferred City for Exam</label>
                        <input type="text" name="pref_city" value="<?= htmlspecialchars($details['pref_city'] ?? '') ?>" required>
                    </div>
                </div>
                <div class="grid">
                    <div class="form-group">
                        <label>Course Intended</label>
                        <input type="text" name="course" value="<?= htmlspecialchars($details['course'] ?? '') ?>">
                    </div>
                    <div class="form-group">
                        <label>College Name</label>
                        <input type="text" name="college_name" value="<?= htmlspecialchars($details['college_name'] ?? '') ?>">
                    </div>
                </div>
                <div class="form-group">
                    <label>Medical Complications (if any)</label>
                    <input type="text" name="complications" value="<?= htmlspecialchars($details['complications'] ?? 'None') ?>">
                </div>

                <button type="submit" class="btn" style="margin-top: 1.5rem;">Save Profile Details</button>
            </form>
        </div>
    </div>
</body>
</html>
