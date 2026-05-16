USE online_exam_db;

INSERT IGNORE INTO schedule (schid, schdate, slot) VALUES 
(1, '2024-06-15', 'Morning'), 
(2, '2024-07-20', 'Afternoon');

INSERT INTO exam (total_marks, edate, ename, type, schid) VALUES 
(100, '2024-06-15', 'Midterm Exam', 'Objective', 1), 
(150, '2024-07-20', 'Final Exam', 'Subjective', 2);
