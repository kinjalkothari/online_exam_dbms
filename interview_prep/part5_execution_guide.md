# 🚀 PART 5 — Execution Guide: How to Run the Project & Queries

During the interview, they might ask you to demonstrate the project or show how specific queries work. Here is exactly what you need to do.

---

## 💻 1. How to Start the Web Project

### Step 1: Start XAMPP
1. Open the **XAMPP Control Panel**.
2. Click **Start** next to **Apache** (Web Server).
3. Click **Start** next to **MySQL** (Database Server).
   > **Note:** Make sure MySQL is running on **Port 3307** as configured in your `db.php` file. If it's running on 3306, you might need to change the port in `db.php` back to 3306 for the demo, or ensure your XAMPP MySQL is configured for 3307.

### Step 2: Place Files in the Right Directory
1. Your web application files (the contents of the `webapp` folder: `index.php`, `register.php`, `style.css`, etc.) must be placed inside the XAMPP web root directory.
2. Copy the `webapp` folder into `C:\xampp\htdocs\`.
3. So, your path should look like: `C:\xampp\htdocs\webapp\index.php`.

### Step 3: Access the Application
1. Open any web browser (Chrome, Edge).
2. Type in the URL: `http://localhost/webapp/index.php` (or whatever you named the folder inside `htdocs`).
3. You should see the login screen!

---

## 🗄️ 2. How to Setup the Database (First Time Only)

If you need to set up the database from scratch on a new machine, use the `init.sql` file.

### Option A: Using phpMyAdmin (Visual Interface)
1. In your browser, go to `http://localhost/phpmyadmin/`.
2. Go to the **Import** tab.
3. Click **Choose File** and select your `c:\dbms\init.sql` file.
4. Click **Go** or **Import** at the bottom.
5. This will automatically create the `online_exam_db` database, all 10 tables, and all the triggers, procedures, and functions.

### Option B: Using MySQL Command Line (Looks More Professional)
1. Open Command Prompt or PowerShell.
2. Log into MySQL:
   ```bash
   cd C:\xampp\mysql\bin
   mysql -u root -p -P 3307
   ```
   *(Press Enter when asked for password if it's empty).*
3. Run the init script:
   ```sql
   source c:/dbms/init.sql;
   ```

---

## 🏃 3. How to Run Specific Queries During the Interview

If the interviewer says: *"Show me the honours list working"* or *"Calculate the center averages"*, you will need to run the stored procedures you created.

### Using MySQL Command Line or phpMyAdmin SQL Tab:

First, make sure you are using the correct database:
```sql
USE online_exam_db;
```

#### 1. To trigger the whole registration flow manually (Without the Web App):
*This will fire all 4 triggers automatically!*
```sql
INSERT INTO users (email, password, role) VALUES ('test@demo.com', 'hashed_pass', 'student');

INSERT INTO student (fname, lname, gender, dob, house, street, city, aadhar, email, phone, year) 
VALUES ('John', 'Doe', 'M', '2000-01-01', '123', 'Main', 'Mumbai', '123456789012', 'test@demo.com', '9876543210', 2024);
```
*After running this, show them the resulting records:*
```sql
SELECT * FROM student WHERE email = 'test@demo.com';
SELECT * FROM student_details;
SELECT * FROM registration;
SELECT * FROM result;
```

#### 2. To calculate and view the Percentiles:
```sql
-- Call the procedure to update all percentiles in the result table
CALL calculate_percentile();

-- View the updated results
SELECT s.fname, r.marks, r.ranks, r.percentile 
FROM result r JOIN student s ON r.sid = s.sid;
```

#### 3. To generate and view the Honours List (e.g., threshold 90 percentile):
```sql
-- Generate the list for anyone with >= 90 percentile
CALL CreateHonorsList(90);

-- View the newly populated honours list table
SELECT * FROM honours_list;
```

#### 4. To calculate Center-wise Averages:
```sql
-- Run the procedure
CALL GetCenterAverages();
```

#### 5. To use your Scalar Functions (Gender / Category Averages):
```sql
-- Average marks for Female students
SELECT avg_marks_gender('F');

-- Average marks for Male students
SELECT avg_marks_gender('M');

-- Average marks for a specific category (e.g., General, OBC, SC/ST)
SELECT avg_marks_category('General');
```

---

## 💡 Quick Tips for the Live Demo

1. **Keep phpMyAdmin Open:** Have `http://localhost/phpmyadmin/` open in a tab. It's the easiest way to prove to the interviewer that when you fill out the web form, the data actually lands in the database.
2. **Clear Data Before Demo:** If your database is full of test junk, you might want to TRUNCATE tables or drop and re-import `init.sql` right before the interview so it looks clean.
3. **Be Ready to Explain the Errors:** If something crashes during the demo (e.g., duplicate email), stay calm! Explain *why* it crashed ("Ah, the UNIQUE constraint on the email column caught that duplicate entry, which is exactly what we want for data integrity.")
