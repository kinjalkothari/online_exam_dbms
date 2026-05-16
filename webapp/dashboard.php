<?php
require 'db.php';

if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit();
}

// Fetch student details
$email = $_SESSION['email'];
$stmt = $conn->prepare("SELECT s.*, r.status, res.marks, res.percentile FROM student s 
                        LEFT JOIN registration r ON s.sid = r.sid 
                        LEFT JOIN result res ON s.sid = res.sid 
                        WHERE s.email = ?");
$stmt->bind_param("s", $email);
$stmt->execute();
$student = $stmt->get_result()->fetch_assoc();

if (!$student) {
    echo "Error fetching profile.";
    exit();
}

// Fetch upcoming exams
$exams = [];
$exam_stmt = $conn->query("SELECT e.ename, e.edate, e.type, s.slot FROM exam e JOIN schedule s ON e.schid = s.schid ORDER BY e.edate ASC");
if ($exam_stmt) {
    while($row = $exam_stmt->fetch_assoc()) {
        $exams[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard - Exam System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 2rem;">
            <h2>Student Dashboard</h2>
            <div>
                <a href="profile.php" class="btn" style="width: auto; margin-right: 1rem; background: rgba(255,255,255,0.1); border: 1px solid #cbd5e1;">Complete Profile</a>
                <a href="logout.php" class="btn" style="width: auto;">Log Out</a>
            </div>
        </div>

        <div class="dashboard-stats">
            <div class="stat-card">
                <div class="stat-value"><?= htmlspecialchars($student['admit_card_id'] ?? 'Pending') ?></div>
                <div style="color: #94a3b8; font-size: 0.9rem;">Admit Card ID</div>
            </div>
            <div class="stat-card">
                <div class="stat-value">
                    <?php 
                    $status = htmlspecialchars($student['status'] ?? 'Not Started');
                    echo "<span style='color: " . ($status === 'complete' ? '#4ade80' : '#facc15') . "'>$status</span>";
                    ?>
                </div>
                <div style="color: #94a3b8; font-size: 0.9rem;">Registration Status</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= htmlspecialchars($student['marks'] ?? 'N/A') ?></div>
                <div style="color: #94a3b8; font-size: 0.9rem;">Exam Score</div>
            </div>
            <div class="stat-card">
                <div class="stat-value"><?= $student['percentile'] ? number_format($student['percentile'], 2) . '%' : 'N/A' ?></div>
                <div style="color: #94a3b8; font-size: 0.9rem;">Percentile</div>
            </div>
        </div>

        <div class="glass-card">
            <h3>Profile Information</h3>
            <div class="grid">
                <div>
                    <p><strong style="color:#94a3b8">Name:</strong> <?= htmlspecialchars($student['fname'] . ' ' . $student['lname']) ?></p>
                    <p><strong style="color:#94a3b8">Email:</strong> <?= htmlspecialchars($student['email']) ?></p>
                    <p><strong style="color:#94a3b8">Phone:</strong> <?= htmlspecialchars($student['phone']) ?></p>
                </div>
                <div>
                    <p><strong style="color:#94a3b8">Date of Birth:</strong> <?= htmlspecialchars($student['dob']) ?></p>
                    <p><strong style="color:#94a3b8">Gender:</strong> <?= htmlspecialchars($student['gender']) ?></p>
                    <p><strong style="color:#94a3b8">Aadhar:</strong> <?= htmlspecialchars($student['aadhar']) ?></p>
                </div>
            </div>
            
            <h3 style="margin-top: 2rem;">Upcoming Exams</h3>
            <table>
                <tr>
                    <th>Exam Name</th>
                    <th>Date</th>
                    <th>Type</th>
                    <th>Slot</th>
                </tr>
                <?php if (empty($exams)): ?>
                <tr>
                    <td colspan="4" class="text-center">No upcoming exams scheduled yet.</td>
                </tr>
                <?php else: ?>
                    <?php foreach ($exams as $exam): ?>
                    <tr>
                        <td><?= htmlspecialchars($exam['ename']) ?></td>
                        <td><?= htmlspecialchars($exam['edate']) ?></td>
                        <td><?= htmlspecialchars($exam['type']) ?></td>
                        <td><?= htmlspecialchars($exam['slot']) ?></td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </table>
        </div>
    </div>
</body>
</html>
