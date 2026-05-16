# ⚙️ PART 3 — Triggers, Procedures, Functions & Cursors (Deep Dive)

---

## 🔫 TRIGGERS — All 4 Explained

### TRIGGER 1: `set_age_before_insert`

```sql
CREATE TRIGGER set_age_before_insert
BEFORE INSERT ON student
FOR EACH ROW
BEGIN
    SET NEW.age = TIMESTAMPDIFF(YEAR, NEW.dob, CURDATE());
END;
```

**Q: Why BEFORE INSERT and not AFTER?**
> "Age must be set BEFORE the row is written to disk. If I used AFTER INSERT, the row would already be saved with a NULL age, and then updating it would require a separate UPDATE. BEFORE INSERT lets me modify `NEW.age` before it's committed."

**Q: What does `NEW` mean in a trigger?**
> "`NEW` is a special row reference in MySQL triggers. In INSERT triggers, `NEW` refers to the row being inserted — you can read and modify its column values before they're saved. In DELETE triggers, `OLD` refers to the row being deleted. In UPDATE triggers, both `OLD` (original) and `NEW` (updated) are available."

**Q: What does TIMESTAMPDIFF do?**
> "It calculates the difference between two dates in the specified unit. `TIMESTAMPDIFF(YEAR, dob, CURDATE())` returns the number of complete years between date of birth and today — which is the person's age."

---

### TRIGGER 2: `insert_admitcardid`

```sql
CREATE TRIGGER insert_admitcardid
BEFORE INSERT ON student
FOR EACH ROW
BEGIN
    DECLARE next_id INT;
    SELECT COALESCE(MAX(admit_card_id), 999) + 1 INTO next_id FROM student;
    SET NEW.admit_card_id = next_id;
END;
```

**Q: Why not use AUTO_INCREMENT for admit_card_id?**
> "Auto increment starts from 1 by default. Admit card IDs conventionally start from 1000 in exam systems. Using this trigger gives us control over the starting value and format. Also, if we needed to embed the year (e.g., 2024001), a trigger-based approach allows that logic."

**Q: What if two students register simultaneously?**
> "This is a **race condition** risk. Both triggers would read the same MAX value and generate the same ID. The `UNIQUE` constraint on `admit_card_id` would cause one INSERT to fail. A safer solution in production would be a dedicated sequence table with row-level locking, or using AUTO_INCREMENT with an offset."

**Q: What does COALESCE do here?**
> "`COALESCE(value1, value2)` returns the first non-NULL value. When the table is empty, `MAX(admit_card_id)` is NULL. `COALESCE(NULL, 999)` returns 999, so the first ID becomes 1000."

---

### TRIGGER 3: `add_sid` (AFTER INSERT on student)

```sql
CREATE TRIGGER add_sid
AFTER INSERT ON student
FOR EACH ROW
BEGIN
    INSERT INTO student_details (sid, pname, ...) 
    VALUES (NEW.sid, NULL, NULL, ...);
END;
```

**Q: Why AFTER INSERT here, not BEFORE?**
> "Because I need `NEW.sid` — the auto-incremented primary key value. The `sid` is only generated AFTER the row is committed to `student`. A BEFORE INSERT trigger on student cannot access the final `sid` value since it hasn't been assigned yet."

**Q: Why insert NULLs into student_details?**
> "This is a placeholder row created as a side effect of the student insert. The student can later fill in their academic and parent details through the `profile.php` page, which runs an UPDATE on this pre-existing row. Without this trigger, `profile.php` would need to first check if a row exists, then INSERT or UPDATE — the trigger simplifies application logic."

---

### TRIGGER 4: `after_student_insert` (AFTER INSERT on student)

```sql
CREATE TRIGGER after_student_insert
AFTER INSERT ON student
FOR EACH ROW
BEGIN
    DECLARE registration_status VARCHAR(10);
    DECLARE rdate DATE;
    SET rdate = STR_TO_DATE(CONCAT(NEW.year, '-01-01'), '%Y-%m-%d');
    IF NEW.fname IS NOT NULL AND ... THEN
        SET registration_status = 'complete';
    ELSE
        SET registration_status = 'incomplete';
    END IF;
    INSERT INTO registration (rdate, status, sid) VALUES (rdate, registration_status, NEW.sid);
END;
```

**Q: How does registration status get determined?**
> "The trigger checks if all mandatory fields (fname, lname, gender, dob, address, aadhar, email, phone, year) are non-NULL. If all are present, status is 'complete', else 'incomplete'. Since our registration form makes all fields required, status will always be 'complete' in practice."

**Q: Can you have multiple AFTER INSERT triggers on the same table?**
> "MySQL 5.7+ supports multiple triggers of the same type on the same table. However, their execution order is determined by creation order. In this project, `add_sid` and `after_student_insert` are both AFTER INSERT on `student` — they fire in the order they were created."

---

### TRIGGER 5: `student_result` (AFTER INSERT on registration)

```sql
CREATE TRIGGER student_result
AFTER INSERT ON registration
FOR EACH ROW
BEGIN
    DECLARE exam_score INT DEFAULT 0;
    DECLARE student_admit_card_id INT;
    IF NEW.status = 'complete' THEN
        SET exam_score = generate_exam_score();
        SELECT admit_card_id INTO student_admit_card_id FROM student WHERE sid = NEW.sid;
        IF student_admit_card_id IS NOT NULL THEN
            INSERT INTO result (marks, admitcardid, sid)
            VALUES (exam_score, student_admit_card_id, NEW.sid);
            CALL calculate_ranks();
        END IF;
    END IF;
END;
```

**Q: What is the chain of triggers here?**
> "This is **trigger chaining** — a trigger on `student` fires and inserts into `registration`, which fires a second trigger on `registration`. MySQL allows this. The chain is: student INSERT → `after_student_insert` → registration INSERT → `student_result` → result INSERT + calculate_ranks CALL."

**Q: Can triggers call stored procedures?**
> "Yes. The `student_result` trigger calls `CALL calculate_ranks()` which is a stored procedure. This is valid in MySQL."

---

## 🏭 STORED PROCEDURES

### `calculate_ranks()` — Cursor-Based Ranking

```sql
CREATE PROCEDURE calculate_ranks()
BEGIN
    DECLARE done INT DEFAULT FALSE;
    DECLARE student_id INT;
    DECLARE student_marks INT;
    DECLARE ranks INT DEFAULT 0;
    DECLARE cur CURSOR FOR SELECT sid, marks FROM result ORDER BY marks DESC;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE;
    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO student_id, student_marks;
        IF done THEN LEAVE read_loop; END IF;
        SET ranks = ranks + 1;
        UPDATE result SET ranks = ranks WHERE sid = student_id;
    END LOOP;
    CLOSE cur;
END;
```

**Q: Walk me through this procedure line by line.**
> 1. `DECLARE cur CURSOR FOR ...` — defines what the cursor will iterate over (all students ordered by marks descending)
> 2. `DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = TRUE` — when FETCH runs out of rows, done becomes TRUE (this is the standard exit pattern)
> 3. `OPEN cur` — executes the query and positions pointer before first row
> 4. `FETCH cur INTO ...` — reads one row, advances the pointer
> 5. `IF done THEN LEAVE` — exits loop when no more rows
> 6. `SET ranks = ranks + 1` — increments rank counter
> 7. `UPDATE result SET ranks = ranks` — writes rank to that student's result row
> 8. `CLOSE cur` — releases cursor resources

**Q: Why call this inside a trigger instead of running it separately?**
> "To ensure ranks are always up-to-date the moment a new result is inserted. If ranks were calculated separately, there would be a window where result data exists without valid ranks."

---

### `calculate_percentile()` — Nested Cursor Logic

**Q: How is percentile calculated?**
> "For each student, percentile = (number of students who scored LESS than them / total students) × 100. This is the standard percentile formula used in competitive exams."

```sql
SELECT COUNT(*) INTO v_students_with_higher_marks 
FROM result WHERE marks < v_marks;  -- students who scored LESS

SET v_percentile = (v_students_with_higher_marks / v_total_students) * 100;
```

**Q: Is this efficient? What's the time complexity?**
> "No, it's O(N²) — for each of N students, we run a COUNT query over all N results. For 10 students it's fine, but for 100,000 students it would be very slow. A more efficient approach would be to use MySQL's window function: `PERCENT_RANK() OVER (ORDER BY marks ASC) * 100`."

---

## 🔧 SCALAR FUNCTIONS

### `generate_exam_score()`

```sql
CREATE FUNCTION generate_exam_score() RETURNS INT
DETERMINISTIC NO SQL
BEGIN
    DECLARE correct_answers INT DEFAULT 0;
    SET correct_answers = FLOOR(RAND() * 90 * 0.6);
    SET incorrect_answers = FLOOR(RAND() * (90 - correct_answers));
    RETURN (correct_answers * 4) + (incorrect_answers * -1);
END;
```

**Q: What does DETERMINISTIC mean? Is this function actually deterministic?**
> "Technically NO — a truly deterministic function returns the same output for the same input every time. This function uses `RAND()` which is non-deterministic. I declared it DETERMINISTIC as a workaround because MySQL requires functions called inside triggers to be DETERMINISTIC or have `NO SQL`/`READS SQL DATA`. I also added `NO SQL` to satisfy this constraint."

**Q: What is the scoring formula?**
> "It simulates JEE/competitive exam marking: **+4 for correct, -1 for incorrect, 0 for unanswered**. Total questions = 90. Correct answers are capped at 60% of 90 (max 54). The score formula is `(correct × 4) + (incorrect × -1)`."

### `avg_marks_gender(in_gender)` and `avg_marks_category(in_category)`

**Q: What is the difference between a Function and a Procedure?**

| Feature | Function | Stored Procedure |
|---|---|---|
| Returns value | Yes (RETURNS clause) | No (uses OUT params or SELECT) |
| Called in SQL | Yes (`SELECT fn()`) | No (must use `CALL`) |
| Can use in WHERE | Yes | No |
| Can have transactions | No | Yes |
| Can call from trigger | Yes | Yes (via CALL) |

---

## 🔍 CURSORS — Key Concepts

### `CreateHonorsList(IN threshold FLOAT)`

**Q: What does this cursor do?**
> "It iterates over all students who have a non-NULL percentile, checks if their percentile is above the threshold (e.g., 90), and if yes, inserts them into the `honours_list` table. This populates the honours list for top performers."

**Q: What are the 4 steps of using a cursor in MySQL?**
> 1. **DECLARE** — define the cursor with a SELECT
> 2. **OPEN** — execute the query
> 3. **FETCH** — read row by row in a loop
> 4. **CLOSE** — release resources

**Q: What is a CONTINUE HANDLER?**
> "It's an exception handler for cursors. `DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1` means: when the cursor has no more rows to fetch (NOT FOUND condition), set `done = 1` and CONTINUE execution (rather than crashing). Without this handler, a FETCH on an empty result would throw an error."

---

## 🔧 DELIMITER — Why It's Used

**Q: Why do we use `DELIMITER //` before creating triggers and procedures?**

> "SQL uses semicolons `;` to end statements. When writing multi-statement blocks (triggers, procedures), the code inside also contains semicolons. The MySQL client would interpret the first internal `;` as the end of the entire CREATE statement — causing a syntax error. `DELIMITER //` changes the statement terminator to `//`, so the client waits until it sees `//` to end the whole CREATE block. After creation, we reset with `DELIMITER ;`."
