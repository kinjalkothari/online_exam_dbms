# 🎯 PART 1 — Project Overview & Presentation Script

## What Is This Project?

**Name:** Online Examination Management System  
**Database:** MySQL (`online_exam_db`)  
**Backend:** PHP (MySQLi, Sessions)  
**Frontend:** HTML + CSS (Glassmorphism UI)  
**Server:** XAMPP (Apache + MySQL on port 3307)  
**Type:** Full-Stack DBMS Mini Project

---

## 🗣️ Presentation Script (Say This Word-for-Word)

> "I built an **Online Examination Management System** — a full-stack web application that manages the complete lifecycle of a competitive exam, from student registration to result declaration."

> "The backend database is **MySQL**, and I've written a rich set of **PL/SQL components** — 4 triggers, 2 stored procedures, 2 scalar functions, and 3 cursor-based procedures — all of which fire **automatically** when data is inserted."

> "The web interface is built using **PHP** with **MySQLi prepared statements** to prevent SQL injection. I used PHP sessions for authentication, and the UI uses a dark glassmorphism design."

> "The flow works like this: A student registers on the website → that single INSERT into the `student` table fires **3 triggers automatically** — one sets their age from date of birth, one generates their admit card ID starting from 1000, one creates a blank `student_details` row, and one creates a `registration` record. If that registration is 'complete', another trigger fires on the `registration` table and automatically inserts an exam result using a scoring function, then calls a stored procedure to recalculate all ranks."

> "For analytics, I implemented cursor-based procedures to calculate **percentile** for every student, populate an **honours list** for top performers above a threshold, and compute **center-wise average marks**. I also built scalar functions to get average marks by gender and category."

---

## 📐 System Architecture (Say This When Asked "How Does It Work?")

```
User Browser
    │
    ▼
PHP Web App (XAMPP Apache)
    │  ├── index.php     → Login page
    │  ├── register.php  → Registration form
    │  ├── dashboard.php → Student dashboard
    │  ├── profile.php   → Academic profile form
    │  ├── logout.php    → Session destroy
    │  └── db.php        → DB connection (singleton)
    │
    ▼
MySQL Database: online_exam_db
    │
    ├── Tables: student, student_details, registration,
    │           result, exam, schedule, centre,
    │           question_paper, honours_list, users
    │
    └── PL/SQL: 4 Triggers + 2 Procedures + 2 Functions
                + 3 Cursor Procedures
```

---

## 📋 The 10 Tables — What Each Does

| Table | Purpose | How Populated |
|---|---|---|
| `student` | Core student info (name, DOB, address) | User fills registration form |
| `student_details` | Academic + parent info | Trigger `add_sid` auto-creates row; user fills via profile page |
| `registration` | Exam registration status | Trigger `after_student_insert` auto-creates row |
| `result` | Marks, rank, percentile | Trigger `student_result` auto-inserts |
| `exam` | Exam metadata (name, date, type) | Admin inserts manually |
| `schedule` | Date and slot of exam | Admin inserts manually |
| `centre` | Exam centre details | Admin inserts manually |
| `question_paper` | Question set info | Admin inserts manually |
| `honours_list` | Top performers | `CALL CreateHonorsList(90)` |
| `users` | Login credentials (hashed passwords) | `register.php` inserts |

---

## 🔑 Key Design Decisions (Be Ready to Justify These)

### Q: Why did you split student into two tables?
> "I applied **vertical partitioning / decomposition** to separate frequently-accessed core data (name, email, phone) in `student` from rarely-accessed supplementary data (parent details, academic history) in `student_details`. This reduces row width for common queries and keeps the design normalized. It also maps directly to our two-step form — first the registration form, then the profile completion form."

### Q: Why is `age` stored if you have `DOB`?
> "Age is a **derived attribute** in ER modeling — it can be computed from DOB. We store it for query performance since recalculating age in every SELECT would be inefficient. The `set_age_before_insert` BEFORE INSERT trigger ensures it is always calculated correctly and consistently on insert using `TIMESTAMPDIFF(YEAR, dob, CURDATE())`."

### Q: Why does `question_paper` have a composite primary key?
> "Because a question paper is uniquely identified by its **combination of `qid` and `sets`** (e.g., Set A, Set B of the same paper). Neither alone is sufficient — the same `qid` can have multiple sets. This is a classic example of a **composite primary key** where no single attribute alone can uniquely identify the entity."

### Q: Why use `COALESCE` in the admit card trigger?
> "If no students exist yet (empty table), `MAX(admit_card_id)` returns NULL. `COALESCE(MAX(admit_card_id), 999)` substitutes 999 as default, so the first admit card ID becomes `999 + 1 = 1000`. Without COALESCE, `NULL + 1` would be NULL and the insert would fail."

---

## 📊 Data Flow on Registration (Most Important — Know This Cold)

```
User submits register.php form
         │
         ▼
INSERT INTO users (email, hashed_password)
         │
         ▼
INSERT INTO student (fname, lname, dob, email...)
         │
         ├──► TRIGGER: set_age_before_insert (BEFORE INSERT)
         │     └── SET age = TIMESTAMPDIFF(YEAR, dob, CURDATE())
         │
         ├──► TRIGGER: insert_admitcardid (BEFORE INSERT)
         │     └── SET admit_card_id = COALESCE(MAX,999) + 1
         │
         ├──► TRIGGER: add_sid (AFTER INSERT)
         │     └── INSERT blank row into student_details
         │
         └──► TRIGGER: after_student_insert (AFTER INSERT)
               └── INSERT into registration with status='complete'/'incomplete'
                         │
                         ▼
               TRIGGER: student_result (AFTER INSERT on registration)
                         │  IF status = 'complete'
                         ├──► CALL generate_exam_score() → random marks
                         ├──► INSERT into result (marks, admitcardid, sid)
                         └──► CALL calculate_ranks() → cursor updates all ranks
```

**All of this happens from ONE insert into the `student` table.**
