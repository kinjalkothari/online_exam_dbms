<?php
require 'db.php';

if (isset($_SESSION['user_id'])) {
    header("Location: dashboard.php");
    exit();
}

$error = '';
$success = '';

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Collect all data
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $fname = $_POST['fname'] ?? '';
    $lname = $_POST['lname'] ?? '';
    $dob = $_POST['dob'] ?? '';
    $gender = $_POST['gender'] ?? '';
    $phone = $_POST['phone'] ?? '';
    $aadhar = $_POST['aadhar'] ?? '';
    $house = $_POST['house'] ?? '';
    $street = $_POST['street'] ?? '';
    $city = $_POST['city'] ?? '';
    $year = date('Y');
    
    // Check if email already exists
    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) {
        $error = "Email is already registered.";
    } else {
        $conn->begin_transaction();
        try {
            // 1. Insert into users
            $hash = password_hash($password, PASSWORD_DEFAULT);
            $stmt = $conn->prepare("INSERT INTO users (email, password, role) VALUES (?, ?, 'student')");
            $stmt->bind_param("ss", $email, $hash);
            $stmt->execute();
            $user_id = $conn->insert_id;

            // 2. Insert into student (this triggers insert into registration and student_details)
            $stmt = $conn->prepare("INSERT INTO student (fname, lname, gender, dob, email, phone, aadhar, house, street, city, year) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
            $stmt->bind_param("ssssssssssi", $fname, $lname, $gender, $dob, $email, $phone, $aadhar, $house, $street, $city, $year);
            $stmt->execute();
            
            $conn->commit();
            $success = "Registration successful! You can now log in.";
        } catch(Exception $e) {
            $conn->rollback();
            $error = "Registration failed. Please try again.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Registration - Exam System</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container" style="max-width: 800px;">
        <div class="glass-card">
            <h2 class="text-center">Student Registration Form</h2>
            
            <?php if($error): ?>
                <div style="background: rgba(239, 68, 68, 0.2); border: 1px solid #ef4444; color: #fca5a5; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?= htmlspecialchars($error) ?>
                </div>
            <?php endif; ?>
            
            <?php if($success): ?>
                <div style="background: rgba(34, 197, 94, 0.2); border: 1px solid #22c55e; color: #86efac; padding: 0.75rem; border-radius: 8px; margin-bottom: 1rem;">
                    <?= htmlspecialchars($success) ?> <a href="index.php" style="color: #fff; text-decoration: underline;">Login</a>
                </div>
            <?php endif; ?>

            <form method="POST" action="register.php">
                <div class="grid">
                    <div class="form-group">
                        <label>First Name</label>
                        <input type="text" name="fname" required>
                    </div>
                    <div class="form-group">
                        <label>Last Name</label>
                        <input type="text" name="lname" required>
                    </div>
                </div>
                
                <div class="grid">
                    <div class="form-group">
                        <label>Email Address</label>
                        <input type="email" name="email" required>
                    </div>
                    <div class="form-group">
                        <label>Password</label>
                        <input type="password" name="password" required>
                    </div>
                </div>

                <div class="grid">
                    <div class="form-group">
                        <label>Date of Birth</label>
                        <input type="date" name="dob" required>
                    </div>
                    <div class="form-group">
                        <label>Gender</label>
                        <select name="gender" required>
                            <option value="">Select...</option>
                            <option value="M">Male</option>
                            <option value="F">Female</option>
                            <option value="O">Other</option>
                        </select>
                    </div>
                </div>
                
                <div class="grid">
                    <div class="form-group">
                        <label>Phone Number</label>
                        <input type="tel" name="phone" required>
                    </div>
                    <div class="form-group">
                        <label>Aadhar Number</label>
                        <input type="text" name="aadhar" required>
                    </div>
                </div>

                <div class="grid">
                    <div class="form-group">
                        <label>House No/Name</label>
                        <input type="text" name="house" required>
                    </div>
                    <div class="form-group">
                        <label>Street Name</label>
                        <input type="text" name="street" required>
                    </div>
                </div>

                <div class="form-group">
                    <label>City</label>
                    <input type="text" name="city" required>
                </div>

                <button type="submit" class="btn" style="margin-top: 1rem;">Complete Registration</button>
            </form>
            <div class="links">
                <p>Already have an account? <a href="index.php">Log in</a></p>
            </div>
        </div>
    </div>
</body>
</html>
