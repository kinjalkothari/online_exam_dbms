# 📚 PART 2 — Schema Design, Normalization & DBMS Theory Q&A

---

## 🔗 Relationships Between Tables

```
student ──────────────── student_details  (1:1, FK: sid)
student ──────────────── registration     (1:1, FK: sid)
student ──────────────── result           (1:1, FK: sid)
schedule ─────────────── registration     (1:N, FK: sched → schid)
schedule ─────────────── exam             (1:N, FK: schid)
student ──────────────── users            (logical link via email, not FK)
```

---

## 🧠 Normalization Q&A

### Q: Is your database normalized? Up to which normal form?

> "Yes. The database is in **Third Normal Form (3NF)**."

- **1NF**: All attributes are atomic. No multi-valued or composite columns. ✅
- **2NF**: No partial dependencies. All non-key attributes depend on the whole primary key. The `question_paper` composite key `(qid, sets)` is the only composite PK — `subject`, `medium` depend on the full composite key, not just `qid`. ✅
- **3NF**: No transitive dependencies. `student_details` was deliberately separated from `student` to remove transitive dependency of parent/academic data on `sid` through non-key fields. ✅

### Q: What is a transitive dependency?

> "A transitive dependency occurs when a non-key attribute depends on another non-key attribute rather than the primary key. For example, if `college_name` determined `board`, that would be a transitive dependency. I avoided this by keeping each attribute directly dependent only on the primary key `sid`."

### Q: Did you consider BCNF?

> "BCNF requires that for every functional dependency X→Y, X must be a superkey. In our case, the `registration` table has a potential concern — `sched` (FK) determines `schdate` and `slot`, which are in the `schedule` table. I resolved this by NOT keeping `schdate` in `registration`, only the FK `sched`. So the design respects BCNF by referencing, not duplicating, schedule data."

---

## 🗝️ Keys & Constraints Q&A

### Q: What types of keys did you use?

| Key Type | Where Used | Example |
|---|---|---|
| Primary Key (simple) | Most tables | `student.sid`, `result.resid` |
| Composite Primary Key | `question_paper` | `(qid, sets)` |
| Foreign Key | `registration`, `result`, `exam` | `sid REFERENCES student(sid)` |
| Unique Key | `student.admit_card_id` | Each card # must be unique |
| Auto Increment | `sid`, `regid`, `resid` | DB auto-generates IDs |

### Q: What is the difference between PRIMARY KEY and UNIQUE KEY?

> "A **PRIMARY KEY** uniquely identifies each row AND cannot be NULL. A table can have only one primary key. A **UNIQUE KEY** also ensures uniqueness but CAN be NULL (one NULL allowed per column in MySQL). I used `UNIQUE` on `admit_card_id` because it's not the row identifier — `sid` is — but each card ID must still be distinct."

### Q: Why didn't you put a FOREIGN KEY from `users` to `student`?

> "I intentionally linked them via `email` as a logical link rather than a hard FK constraint. This allows the `users` table to manage authentication independently. If I had used an FK, deleting a user from `users` would cascade to `student` and could cause data loss. The soft link via email gives flexibility. In a production system, I would add proper referential integrity with ON DELETE controls."

### Q: What are the ON DELETE options for Foreign Keys?

> "MySQL supports:
> - `CASCADE` — deletes child rows when parent is deleted
> - `SET NULL` — sets FK to NULL when parent is deleted
> - `RESTRICT` — prevents deletion of parent if children exist (default)
> - `NO ACTION` — same as RESTRICT in MySQL
> - `SET DEFAULT` — sets to default value (not commonly supported)
> 
> In my project the default RESTRICT is used — you cannot delete a student if they have registration or result records."

---

## 🏗️ ER Diagram Concepts Q&A

### Q: What entities did you identify?

> "Seven core entities: **Student, Registration, Exam, Schedule, Centre, QuestionPaper, Result**. Plus two supporting entities: **StudentDetails** (weak entity dependent on Student) and **HonoursList** (derived/output entity). The `users` table is an application-layer entity for authentication."

### Q: Is StudentDetails a weak entity?

> "Yes. `student_details` is a **weak entity** — it has no meaningful primary key of its own. Its existence completely depends on the `student` entity via `sid`. In the ER diagram, it would be shown with a **double rectangle** and connected with a **double diamond** identifying relationship. The discriminator (partial key) would be `sid` itself."

### Q: What are the cardinalities in your schema?

| Relationship | Cardinality | Reason |
|---|---|---|
| Student — Registration | 1:1 | One student gets one registration per exam cycle |
| Student — Result | 1:1 | One result per student |
| Student — StudentDetails | 1:1 | One supplementary record per student |
| Schedule — Registration | 1:N | One schedule slot can have many registrations |
| Schedule — Exam | 1:N | One schedule can have multiple exams |
| Centre — Student | 1:N (via pref_city) | Multiple students can prefer the same centre city |

---

## 📖 Core DBMS Theory Questions

### Q: What is a DBMS? How is it different from a file system?

> "A DBMS (Database Management System) is software that manages structured data storage, retrieval, and manipulation. Unlike a file system:
> - DBMS eliminates **data redundancy** via normalization
> - Supports **concurrent access** with locking and transactions
> - Enforces **data integrity** via constraints and triggers
> - Provides **data independence** — schema changes don't break application
> - Supports **query languages** like SQL for complex retrieval"

### Q: What are the ACID properties? How does your project use them?

> "ACID stands for:
> - **Atomicity**: Either ALL operations succeed or NONE. In `register.php`, I wrap both `INSERT INTO users` and `INSERT INTO student` in a **transaction** using `$conn->begin_transaction()` and `$conn->commit()`. If either fails, `$conn->rollback()` reverses both.
> - **Consistency**: Data moves from one valid state to another. Constraints (FKs, UNIQUE, NOT NULL) enforce this.
> - **Isolation**: Concurrent transactions don't interfere. MySQL's default isolation level is REPEATABLE READ.
> - **Durability**: Committed transactions survive crashes. InnoDB engine writes to disk with WAL (Write-Ahead Logging)."

### Q: What storage engine does MySQL use? Why does it matter?

> "I use **InnoDB** (MySQL default). InnoDB supports:
> - **Transactions** (COMMIT/ROLLBACK)
> - **Foreign Key constraints**
> - **Row-level locking** (better concurrency than table-level)
> - **ACID compliance**
> 
> MyISAM (older engine) does NOT support FKs or transactions — it would break my entire trigger and constraint design."

### Q: What is a view? Did you use one?

> "A **view** is a virtual table based on a SELECT query. It doesn't store data physically. I didn't implement views in this project, but a useful one would be:
> ```sql
> CREATE VIEW student_result_view AS
> SELECT s.fname, s.lname, r.marks, r.ranks, r.percentile
> FROM student s JOIN result r ON s.sid = r.sid;
> ```
> This would simplify the dashboard query in `dashboard.php`."

### Q: What is an index? Should you add one to this schema?

> "An index is a data structure that speeds up SELECT queries at the cost of slower writes. MySQL auto-creates indexes on PRIMARY KEY and UNIQUE columns. In my schema:
> - `student.sid` — indexed (PK)
> - `student.admit_card_id` — indexed (UNIQUE)
> - `result.sid` — not explicitly indexed (FK, MySQL may auto-index)
> 
> A useful index to add would be `CREATE INDEX idx_result_marks ON result(marks DESC)` since `calculate_ranks()` orders by marks, and `calculate_percentile()` queries marks repeatedly in a cursor loop."

---

## 🔄 Transaction Q&A (register.php)

### Q: Why did you use a transaction in registration?

> "Because registration involves two tables — `users` and `student`. If the `users` insert succeeds but the `student` insert fails (e.g., duplicate email), we'd have an orphan user with no student record. The transaction ensures **atomicity** — both succeed together or both are rolled back."

### Q: Write the transaction logic from memory.

```php
$conn->begin_transaction();
try {
    // Insert into users first
    $hash = password_hash($password, PASSWORD_DEFAULT);
    // ... INSERT INTO users
    
    // Insert into student (fires 4 triggers automatically)
    // ... INSERT INTO student
    
    $conn->commit();  // Both succeeded
} catch(Exception $e) {
    $conn->rollback(); // Either failed — undo both
    $error = "Registration failed.";
}
```
