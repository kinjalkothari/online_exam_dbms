# 🔐 PART 4 — PHP Security, Web App Q&A & Rapid Fire Questions

---

## 🛡️ Security — Most Likely to Be Asked

### Q: How did you prevent SQL Injection?

> "I used **MySQLi Prepared Statements** throughout the application. Prepared statements separate SQL code from user data — the query structure is sent to MySQL first, then user input is bound as parameters. The database treats the input purely as data, never as executable SQL."

```php
// VULNERABLE (never do this):
$query = "SELECT * FROM users WHERE email = '$email'"; // SQL injection possible

// SECURE (what I did):
$stmt = $conn->prepare("SELECT id, password, role FROM users WHERE email = ?");
$stmt->bind_param("s", $email);  // "s" = string type
$stmt->execute();
```

**Q: What is the `bind_param` format string?**
> "The format string maps PHP variable types to SQL types:
> - `s` = string
> - `i` = integer
> - `d` = double (float)
> - `b` = blob
> 
> `bind_param("sssiis", ...)` means first two params are strings, third is string, fourth is int, fifth is int, sixth is string."

### Q: How are passwords stored? Is plain text ever stored?

> "No plain text ever touches the database. I use PHP's `password_hash($password, PASSWORD_DEFAULT)` which applies **bcrypt** hashing with a random salt. The hash is stored in the `users.password` column (VARCHAR 255). On login, `password_verify($input, $stored_hash)` compares securely without ever decrypting."

**Q: Why VARCHAR(255) for password?**
> "bcrypt hashes are exactly 60 characters. I use 255 as a safe buffer — if the hashing algorithm changes (e.g., Argon2), the column won't need alteration."

### Q: How did you prevent XSS (Cross-Site Scripting)?

> "I used `htmlspecialchars()` on every variable output in HTML. This converts characters like `<`, `>`, `"`, `&` into HTML entities, preventing injected scripts from executing in the browser."

```php
// Without protection: could render <script>alert('hack')</script>
echo $student['fname'];

// With protection:
echo htmlspecialchars($student['fname']);
```

---

## 🔑 Authentication & Session Flow

### Q: How does login work?

```
1. User submits email + password via POST form
2. PHP queries: SELECT id, password, role FROM users WHERE email = ?
3. If row found → password_verify($input, $stored_hash)
4. If verified → $_SESSION['user_id'], $_SESSION['role'], $_SESSION['email'] set
5. header("Location: dashboard.php") → redirect
```

### Q: How is session protection implemented?

> "Every protected page starts with:
> ```php
> if (!isset($_SESSION['user_id'])) {
>     header("Location: index.php");
>     exit();
> }
> ```
> The `session_start()` is called in `db.php` which every page includes. Without an active session, the user is redirected to login."

**Q: What is `session_start()`? Why must it be before any output?**
> "`session_start()` reads or creates the session cookie and loads session data from the server's session file. It sends an HTTP Set-Cookie header, which must come before any HTML output (headers must precede body in HTTP). If any HTML is output before `session_start()`, PHP throws a 'headers already sent' error."

### Q: How does logout work?

```php
// logout.php
session_start();
session_destroy();  // destroys all session data on server
header("Location: index.php");
exit();
```

---

## 📊 SQL Queries Used in Web App

### Dashboard Query (Most Complex in the App)

```sql
SELECT s.*, r.status, res.marks, res.percentile 
FROM student s 
LEFT JOIN registration r ON s.sid = r.sid 
LEFT JOIN result res ON s.sid = res.sid 
WHERE s.email = ?
```

**Q: Why LEFT JOIN and not INNER JOIN?**
> "LEFT JOIN returns all rows from the left table (`student`) even if no matching row exists in the right tables. If a student has no result yet (e.g., result calculation hasn't run), an INNER JOIN would return zero rows and the dashboard would show an error. LEFT JOIN returns the student data with NULL for marks/percentile, which I handle gracefully: `$student['marks'] ?? 'N/A'`."

### Profile Page Query

```sql
SELECT s.sid, sd.* FROM student s 
LEFT JOIN student_details sd ON s.sid = sd.sid 
WHERE s.email = ?
```

**Q: What does `sd.*` select?**
> "All columns from `student_details`. Combined with `s.sid`, this gives the profile page both the student ID (to UPDATE the right row) and all current academic/parent details to pre-populate the form fields."

### Exam Schedule Query

```sql
SELECT e.ename, e.edate, e.type, s.slot 
FROM exam e 
JOIN schedule s ON e.schid = s.schid 
ORDER BY e.edate ASC
```

**Q: What type of join is this?**
> "An INNER JOIN (written as just `JOIN`). This returns only exams that have a corresponding schedule. If an exam has no schedule, it won't appear. Ordering by `edate ASC` shows nearest upcoming exams first."

---

## 🧩 Tricky Grilling Questions

### Q: The `calculate_ranks` procedure is called inside a trigger. What happens when 100 students register simultaneously?

> "Each registration insert fires the trigger, which calls `calculate_ranks()`. This means the cursor runs 100 times — once per registration. This is inefficient for bulk operations. The ranks would be re-sorted 100 times. A better architecture would be to call `calculate_ranks()` once after all registrations using a scheduled job or manual CALL, rather than inside a trigger."

### Q: What is the problem with your percentile formula?

> "The current formula counts students who scored STRICTLY LESS. This means two students with the same marks get the same percentile. Also, the top scorer gets `percentile = (N-1)/N * 100`, not 100. The formula `(students_with_lower_marks / total) * 100` is the **percentile rank formula**, not the standard percentile that most exams use. Most competitive exams use NTA's formula which normalizes across shifts."

### Q: Can your `generate_exam_score` return a negative number?

> "Yes. If `incorrect_answers` is large and `correct_answers` is small, the score can be negative. Example: 0 correct, 10 incorrect → score = -10. The `result.marks` column is INT which allows negatives, so this is handled correctly."

### Q: What if a student's email is the same in `users` and `student` but you change it in one table?

> "This is a data integrity risk I acknowledged. Since there's no FK linking `users.email` to `student.email`, an UPDATE to one won't cascade to the other. The dashboard query uses `$_SESSION['email']` to fetch student data — if the email in `student` doesn't match the session email, no data is returned. This is a known limitation; a production system would enforce this via a proper FK or single source of truth."

### Q: Why does `student_details` have no primary key?

> "Looking at the schema, `student_details` uses `sid` as both its FK and its de-facto identifier. It doesn't have a standalone PK column. Technically this means there's no explicit primary key — MySQL would treat it as a heap table. This is a design flaw: ideally `sid` should be marked as the PRIMARY KEY in `student_details`, not just a FK, since the relationship is 1:1."

### Q: What is the difference between `CALL procedure()` and `SELECT function()`?

> "Procedures are called with `CALL` and don't return values directly — they perform actions (INSERTs, UPDATEs, multiple SELECTs). Functions are called with `SELECT fn()` in a query context and return a single scalar value. You cannot use a procedure in a WHERE clause, but you can use a function."

---

## ⚡ RAPID FIRE — 15 Questions, Answer in One Line

| # | Question | Answer |
|---|---|---|
| 1 | What port is your MySQL running on? | Port **3307** (custom, not default 3306) |
| 2 | What does `mysqli_report(MYSQLI_REPORT_ERROR)` do? | Makes MySQLi throw exceptions instead of silent failures |
| 3 | What is AUTO_INCREMENT? | MySQL auto-generates the next integer value for a column on insert |
| 4 | What does `LEAVE read_loop` do? | Exits the named loop — equivalent to `break` in PHP/Python |
| 5 | What is a derived attribute? | An attribute whose value is computed from other attributes (e.g., age from DOB) |
| 6 | What is `STR_TO_DATE(CONCAT(year,'-01-01'), '%Y-%m-%d')`? | Converts a year integer to a DATE like 2024-01-01 |
| 7 | What is the difference between CHAR and VARCHAR? | CHAR is fixed-length, VARCHAR is variable-length |
| 8 | Why is `gender CHAR(1)` not VARCHAR(1)? | CHAR(1) is more space-efficient for single fixed-character values |
| 9 | What does `password_hash` use internally? | bcrypt with random salt, using `PASSWORD_DEFAULT` algorithm |
| 10 | What is `htmlspecialchars` protecting against? | XSS (Cross-Site Scripting) attacks |
| 11 | What happens if you don't `CLOSE` a cursor? | Resources stay allocated for the session duration; can cause memory issues |
| 12 | What is `FLOAT` used for in result table? | Storing percentile which is a decimal percentage value |
| 13 | What is the purpose of `db.php`? | Centralized DB connection file included by all pages (DRY principle) |
| 14 | What does `get_result()->fetch_assoc()` return? | An associative array of one row (column_name => value) |
| 15 | What is the role of `BEGIN_TRANSACTION` in PHP? | Starts a database transaction block for atomic multi-table operations |

---

## 💬 Behavioural / "Why" Questions

### Q: Why did you choose MySQL and PHP over other stacks?

> "This is a DBMS course project focused on demonstrating SQL features like triggers, cursors, and stored procedures. MySQL natively supports all of these with excellent documentation. PHP's MySQLi extension provides tight, low-level control over MySQL connections which helped me understand the interaction at a fundamental level. The XAMPP environment also made local development and demo setup straightforward."

### Q: What would you improve if given more time?

> "First, I'd add **indexes** on `result.marks` for the rank and percentile procedures. Second, I'd replace the trigger-based rank calculation with a **window function** (`RANK() OVER (ORDER BY marks DESC)`) for efficiency. Third, I'd add **admin functionality** — currently only the student view exists, but an admin should be able to view all results, manage schedules, and run the honours list procedure from the UI. Fourth, I'd move to **PDO** from MySQLi for database-agnostic code."

### Q: Did you test your triggers?

> "Yes. I used the `test.sql` file to insert a student and verified through the database that: the age was auto-set, the admit card ID started at 1000, a `student_details` row was created, a `registration` record was created with status 'complete', and a `result` row with marks was auto-inserted. I confirmed all 5 tables populated from a single INSERT."
