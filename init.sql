-- 1. Create Database
CREATE DATABASE IF NOT EXISTS online_exam_db;
USE online_exam_db;

-- 2. Create Tables
CREATE TABLE student (
    sid INT AUTO_INCREMENT PRIMARY KEY,
    fname VARCHAR(100),
    lname VARCHAR(100),
    gender CHAR(1),
    dob DATE,
    house VARCHAR(20),
    street VARCHAR(20),
    city VARCHAR(20),
    aadhar VARCHAR(15),
    email VARCHAR(30),
    phone VARCHAR(15),
    year INT,
    category VARCHAR(10),
    age INT,
    admit_card_id INT UNIQUE
);

CREATE TABLE student_details (
    pname VARCHAR(20),
    pphone VARCHAR(15),
    pemail VARCHAR(30),
    tenth_percent INT,
    twelfth_percent INT,
    pref_city VARCHAR(20),
    complications VARCHAR(15),
    passing_year_10 INT,
    passing_year_12 INT,
    course VARCHAR(15),
    college_name VARCHAR(20),
    board VARCHAR(20),
    sid INT,
    applied_for VARCHAR(20),
    FOREIGN KEY (sid) REFERENCES student(sid)
);

CREATE TABLE schedule (
    schid INT PRIMARY KEY,
    schdate DATE,
    slot VARCHAR(15)
);

CREATE TABLE registration (
    regid INT AUTO_INCREMENT PRIMARY KEY,
    status VARCHAR(10),
    rdate DATE,
    sid INT,
    sched INT,
    FOREIGN KEY (sid) REFERENCES student(sid),
    FOREIGN KEY (sched) REFERENCES schedule(schid)
);

CREATE TABLE exam (
    eid INT AUTO_INCREMENT PRIMARY KEY,
    total_marks INT,
    edate DATE,
    ename VARCHAR(20),
    type VARCHAR(10),
    schid INT,
    FOREIGN KEY (schid) REFERENCES schedule(schid)
);

CREATE TABLE question_paper (
    qid INT,
    sets CHAR(1),
    subject VARCHAR(10),
    total_questions INT,
    medium VARCHAR(15),
    PRIMARY KEY (qid, sets)
);

CREATE TABLE centre (
    cid INT PRIMARY KEY,
    ccity VARCHAR(20),
    invig INT,
    cpincode INT,
    cname VARCHAR(20)
);

CREATE TABLE result (
    resid INT AUTO_INCREMENT PRIMARY KEY,
    marks INT,
    admitcardid INT,
    ranks INT,
    sid INT,
    percentile FLOAT,
    FOREIGN KEY (sid) REFERENCES student(sid)
);

CREATE TABLE honours_list (
    hid int auto_increment primary key,
    fullname varchar(50),
    dob date,
    eyear int,
    marks int,
    ranks int,
    percentile float
);

-- Missing Table Added for Auth
CREATE TABLE users (
    id INT AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(50) UNIQUE,
    password VARCHAR(255),
    role VARCHAR(10) DEFAULT 'student'
);

-- 3. Triggers and Procedures from pl sql used during insertion.txt
DELIMITER //

CREATE TRIGGER set_age_before_insert
BEFORE INSERT ON student
FOR EACH ROW
BEGIN
    SET NEW.age = TIMESTAMPDIFF(YEAR, NEW.dob, CURDATE());
END; //

CREATE TRIGGER insert_admitcardid
BEFORE INSERT ON student
FOR EACH ROW
BEGIN
    DECLARE next_id INT;
    SELECT coalesce(MAX(admit_card_id), 999) + 1 INTO next_id FROM student;
    SET new.admit_card_id = next_id;
END; //

CREATE TRIGGER add_sid
AFTER INSERT ON student
FOR EACH ROW
BEGIN
    INSERT INTO student_details (sid, pname, pphone, pemail, tenth_percent, twelfth_percent, pref_city, complications, passing_year_10, passing_year_12, course, college_name, board)
    VALUES (NEW.sid, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);
END; //

CREATE TRIGGER after_student_insert
AFTER INSERT ON student
FOR EACH ROW
BEGIN
    DECLARE registration_status VARCHAR(10);
    DECLARE rdate DATE;
    SET rdate = STR_TO_DATE(CONCAT(NEW.year, '-01-01'), '%Y-%m-%d');
    IF NEW.fname IS NOT NULL AND NEW.lname IS NOT NULL AND NEW.gender IS NOT NULL AND NEW.dob IS NOT NULL AND NEW.house IS NOT NULL AND NEW.street IS NOT NULL AND NEW.city IS NOT NULL AND NEW.aadhar IS NOT NULL AND NEW.email IS NOT NULL AND NEW.phone IS NOT NULL AND NEW.year IS NOT NULL THEN
        SET registration_status = 'complete';
    ELSE
        SET registration_status = 'incomplete';
    END IF;
    INSERT INTO registration (rdate, status, sid)
    VALUES (rdate, registration_status, NEW.sid);
END; //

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
        IF done THEN
            LEAVE read_loop;
        END IF;
        SET ranks = ranks + 1;
        UPDATE result SET ranks = ranks WHERE sid = student_id;
    END LOOP;
    CLOSE cur;
END; //

CREATE FUNCTION generate_exam_score() RETURNS INT
DETERMINISTIC NO SQL
BEGIN
    DECLARE total_questions INT DEFAULT 90;
    DECLARE correct_answers INT DEFAULT 0;
    DECLARE incorrect_answers INT DEFAULT 0;
    DECLARE unanswered_questions INT DEFAULT 0;
    SET correct_answers = FLOOR(RAND() * total_questions * 0.6);
    SET incorrect_answers = FLOOR(RAND() * (total_questions - correct_answers));
    SET unanswered_questions = total_questions - (correct_answers + incorrect_answers);
    RETURN (correct_answers * 4) + (incorrect_answers * -1);
END; //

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
END; //

-- Procedures from review 2 queries.txt
CREATE PROCEDURE calculate_percentile()
BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE v_sid INT;
    DECLARE v_marks INT;
    DECLARE v_students_with_higher_marks INT;
    DECLARE v_total_students INT;
    DECLARE v_percentile FLOAT;
    DECLARE student_cursor CURSOR FOR SELECT sid, marks FROM result WHERE marks IS NOT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    SELECT COUNT(*) INTO v_total_students FROM result WHERE marks IS NOT NULL;
    OPEN student_cursor;
    read_loop: LOOP
        FETCH student_cursor INTO v_sid, v_marks;
        IF done THEN
            LEAVE read_loop;
        END IF;
        SELECT COUNT(*) INTO v_students_with_higher_marks FROM result WHERE marks < v_marks;
        SET v_percentile = (v_students_with_higher_marks / v_total_students) * 100;
        UPDATE result SET percentile = v_percentile WHERE sid = v_sid;
    END LOOP;
    CLOSE student_cursor;
END; //

CREATE FUNCTION avg_marks_gender(in_gender CHAR(1)) RETURNS FLOAT
DETERMINISTIC
BEGIN
    DECLARE avg_marks FLOAT;
    SELECT AVG(r.marks) INTO avg_marks FROM student s JOIN result r ON s.sid = r.sid WHERE s.gender = in_gender;
    RETURN avg_marks;
END; //

CREATE FUNCTION avg_marks_category(in_category VARCHAR(10)) RETURNS FLOAT
DETERMINISTIC
BEGIN
    DECLARE avg_marks FLOAT;
    SELECT AVG(r.marks) INTO avg_marks FROM student s JOIN result r ON s.sid = r.sid WHERE s.category = in_category;
    RETURN avg_marks;
END; //

CREATE PROCEDURE CreateHonorsList(IN threshold FLOAT)
BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE student_full_name VARCHAR(200);
    DECLARE student_dob DATE;
    DECLARE exam_year INT;
    DECLARE student_marks INT;
    DECLARE student_rank INT;
    DECLARE student_percentile FLOAT;
    DECLARE cur CURSOR FOR
        SELECT CONCAT(s.fname, ' ', s.lname) AS fullname, s.dob, s.year AS eyear, r.marks, r.ranks, r.percentile
        FROM student s JOIN result r ON s.sid = r.sid WHERE r.percentile IS NOT NULL;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO student_full_name, student_dob, exam_year, student_marks, student_rank, student_percentile;
        IF done THEN
            LEAVE read_loop;
        END IF;
        IF student_percentile >= threshold THEN
            INSERT INTO honours_list (fullname, dob, eyear, marks, ranks, percentile)
            VALUES (student_full_name, student_dob, exam_year, student_marks, student_rank, student_percentile);
        END IF;
    END LOOP;
    CLOSE cur;
END; //

CREATE PROCEDURE GetCenterAverages()
BEGIN
    DECLARE done INT DEFAULT 0;
    DECLARE current_center_id INT;
    DECLARE current_center_city VARCHAR(20);
    DECLARE avg_marks FLOAT;
    DECLARE cur CURSOR FOR SELECT DISTINCT c.cid, c.ccity FROM student_details sd JOIN centre c ON sd.pref_city = c.ccity;
    DECLARE CONTINUE HANDLER FOR NOT FOUND SET done = 1;
    OPEN cur;
    read_loop: LOOP
        FETCH cur INTO current_center_id, current_center_city;
        IF done THEN
            LEAVE read_loop;
        END IF;
        SELECT AVG(r.marks) INTO avg_marks FROM result r JOIN student s ON r.sid = s.sid JOIN student_details sd ON s.sid = sd.sid WHERE sd.pref_city = current_center_city;
        SELECT current_center_id AS center_id, current_center_city AS center_city, avg_marks AS average_marks;
    END LOOP;
    CLOSE cur;
END; //

DELIMITER ;
