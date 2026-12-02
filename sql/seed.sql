USE gyangrid;
INSERT INTO departments (name, code) VALUES
 ('Computer Science and Engineering','CSE'),('Electrical and Electronic Engineering','EEE'),
 ('Business Administration','BBA'),('English','ENG'),('Mathematics','MAT');
INSERT INTO courses (department_id, course_code, title, semester) VALUES
 (1,'CSE-101','Introduction to Programming',1),(1,'CSE-201','Data Structures',3),
 (1,'CSE-301','Database Systems',5),(1,'CSE-305','Web Application Development',5),
 (2,'EEE-101','Basic Electrical Circuits',1),(2,'EEE-201','Digital Electronics',3),
 (3,'BBA-101','Principles of Management',1),(4,'ENG-101','English Composition',1),
 (5,'MAT-101','Calculus I',1);
-- Default admin: admin@gyangrid.test / Admin@12345  (CHANGE THIS PASSWORD after first login)
INSERT INTO users (full_name, email, password_hash, role, department_id)
 VALUES ('Site Admin','admin@gyangrid.test','$2y$10$ZPn.43Dd3PgohIz0eHZSZeMwKX9/PPzQ2r00NHTTBBAZyBPyOhN.a','admin',1);
