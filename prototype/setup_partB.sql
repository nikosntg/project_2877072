-- setup_partB.sql
-- Προσθέτει tables για Part B: Courses / Enrollments / Assignments / Submissions / Grades
-- Στόχος: συγχρονισμός δεδομένων (lecturer δημιουργεί/βαθμολογεί, student βλέπει/υποβάλλει)

USE university_portal; -- Χρησιμοποιούμε τη βάση που ήδη υπάρχει από Part A

-- 1) COURSES
-- Κάθε course δημιουργείται από έναν lecturer (lecturer_id -> users.id)
CREATE TABLE IF NOT EXISTS courses (
  id INT AUTO_INCREMENT PRIMARY KEY,         -- μοναδικό ID μαθήματος
  title VARCHAR(120) NOT NULL,               -- τίτλος μαθήματος
  description TEXT NULL,                     -- περιγραφή (προαιρετική)
  lecturer_id INT NOT NULL,                  -- ποιος lecturer το δημιούργησε
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- ημερομηνία δημιουργίας

  CONSTRAINT fk_courses_lecturer
    FOREIGN KEY (lecturer_id) REFERENCES users(id)
      ON UPDATE CASCADE
      ON DELETE RESTRICT                      -- δεν σβήνουμε lecturer αν έχει courses
);

-- 2) ENROLLMENTS
-- Σχέση πολλών-προς-πολλά: student -> courses
-- UNIQUE(course_id, student_id) ώστε να μην εγγραφεί διπλά ο ίδιος student στο ίδιο course
CREATE TABLE IF NOT EXISTS enrollments (
  id INT AUTO_INCREMENT PRIMARY KEY,          -- μοναδικό ID εγγραφής
  course_id INT NOT NULL,                     -- μάθημα
  student_id INT NOT NULL,                    -- φοιτητής
  enrolled_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- πότε γράφτηκε

  UNIQUE KEY uq_course_student (course_id, student_id), -- αποτρέπει διπλές εγγραφές

  CONSTRAINT fk_enroll_course
    FOREIGN KEY (course_id) REFERENCES courses(id)
      ON UPDATE CASCADE
      ON DELETE CASCADE,                      -- αν σβηστεί course, σβήνονται οι enrollments

  CONSTRAINT fk_enroll_student
    FOREIGN KEY (student_id) REFERENCES users(id)
      ON UPDATE CASCADE
      ON DELETE CASCADE                       -- αν σβηστεί student, σβήνονται οι enrollments
);

-- 3) ASSIGNMENTS
-- Εργασίες που ανήκουν σε ένα course
CREATE TABLE IF NOT EXISTS assignments (
  id INT AUTO_INCREMENT PRIMARY KEY,          -- μοναδικό ID εργασίας
  course_id INT NOT NULL,                     -- σε ποιο μάθημα ανήκει
  title VARCHAR(160) NOT NULL,                -- τίτλος εργασίας
  description TEXT NULL,                      -- περιγραφή (προαιρετική)
  due_date DATETIME NULL,                     -- προθεσμία (προαιρετική)
  created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- πότε δημιουργήθηκε

  CONSTRAINT fk_assign_course
    FOREIGN KEY (course_id) REFERENCES courses(id)
      ON UPDATE CASCADE
      ON DELETE CASCADE                       -- αν σβηστεί course, σβήνονται assignments
);

-- 4) SUBMISSIONS
-- Υποβολές φοιτητών ανά assignment (1 submission ανά student/assignment)
CREATE TABLE IF NOT EXISTS submissions (
  id INT AUTO_INCREMENT PRIMARY KEY,          -- μοναδικό ID υποβολής
  assignment_id INT NOT NULL,                 -- σε ποια εργασία
  student_id INT NOT NULL,                    -- ποιος φοιτητής
  submission_text TEXT NULL,                  -- κείμενο υποβολής (προαιρετικό)
  file_path VARCHAR(255) NULL,                -- path αρχείου (αν βάλουμε upload αργότερα)
  submitted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- πότε υποβλήθηκε

  UNIQUE KEY uq_assignment_student (assignment_id, student_id), -- 1 υποβολή ανά student/assignment

  CONSTRAINT fk_sub_assignment
    FOREIGN KEY (assignment_id) REFERENCES assignments(id)
      ON UPDATE CASCADE
      ON DELETE CASCADE,                      -- αν σβηστεί assignment, σβήνονται submissions

  CONSTRAINT fk_sub_student
    FOREIGN KEY (student_id) REFERENCES users(id)
      ON UPDATE CASCADE
      ON DELETE CASCADE                       -- αν σβηστεί student, σβήνονται submissions
);

-- 5) GRADES
-- Βαθμολογία ανά submission (1 grade ανά submission)
CREATE TABLE IF NOT EXISTS grades (
  id INT AUTO_INCREMENT PRIMARY KEY,          -- μοναδικό ID βαθμολογίας
  submission_id INT NOT NULL,                 -- ποια υποβολή βαθμολογείται
  lecturer_id INT NOT NULL,                   -- ποιος lecturer βαθμολόγησε
  grade_value DECIMAL(5,2) NOT NULL,          -- βαθμός π.χ. 8.50
  feedback TEXT NULL,                         -- σχόλια/feedback (προαιρετικό)
  graded_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, -- πότε μπήκε ο βαθμός

  UNIQUE KEY uq_grade_submission (submission_id), -- 1 grade ανά submission

  CONSTRAINT fk_grade_submission
    FOREIGN KEY (submission_id) REFERENCES submissions(id)
      ON UPDATE CASCADE
      ON DELETE CASCADE,                      -- αν σβηστεί submission, σβήνεται grade

  CONSTRAINT fk_grade_lecturer
    FOREIGN KEY (lecturer_id) REFERENCES users(id)
      ON UPDATE CASCADE
      ON DELETE RESTRICT                      -- δεν σβήνουμε lecturer αν έχει grades
);