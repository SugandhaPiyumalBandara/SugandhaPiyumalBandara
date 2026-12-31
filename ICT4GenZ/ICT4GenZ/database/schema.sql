-- ICT4GenZ O/L ICT Tuition LMS Database Schema
-- Compatible with MySQL 5.7+ / MariaDB 10.4+ (XAMPP)

CREATE DATABASE IF NOT EXISTS `ict4genz` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `ict4genz`;

-- Admin users
CREATE TABLE IF NOT EXISTS `admins` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `username` VARCHAR(60) NOT NULL UNIQUE,
    `display_name` VARCHAR(100) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Key/Value site settings
CREATE TABLE IF NOT EXISTS `settings` (
    `key` VARCHAR(64) PRIMARY KEY,
    `value` TEXT NOT NULL,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Grade 10 & 11 Curriculum Lessons
CREATE TABLE IF NOT EXISTS `lessons` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `grade` ENUM('6','7','8','9','10','11') NOT NULL,
    `unit_no` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `title` VARCHAR(150) NOT NULL,
    `summary` VARCHAR(255) NOT NULL,
    `content` TEXT NOT NULL,
    `note_file` VARCHAR(255) DEFAULT NULL,
    `note_label` VARCHAR(150) DEFAULT NULL,
    `downloads` INT UNSIGNED NOT NULL DEFAULT 0,
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Past Papers & Model Papers
CREATE TABLE IF NOT EXISTS `papers` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `title` VARCHAR(180) NOT NULL,
    `grade` ENUM('6','7','8','9','10','11','O/L') NOT NULL DEFAULT 'O/L',
    `paper_type` ENUM('Past Paper','Model Paper','Term Test','Revision Sheet') NOT NULL DEFAULT 'Past Paper',
    `year` SMALLINT UNSIGNED NOT NULL,
    `paper_file` VARCHAR(255) DEFAULT NULL,
    `marking_file` VARCHAR(255) DEFAULT NULL,
    `external_url` VARCHAR(500) DEFAULT NULL,
    `downloads` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- MCQ Questions
CREATE TABLE IF NOT EXISTS `quiz_questions` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `grade` ENUM('6','7','8','9','10','11') NOT NULL,
    `lesson_id` INT UNSIGNED DEFAULT NULL,
    `question` TEXT NOT NULL,
    `option_a` VARCHAR(255) NOT NULL,
    `option_b` VARCHAR(255) NOT NULL,
    `option_c` VARCHAR(255) NOT NULL,
    `option_d` VARCHAR(255) NOT NULL,
    `correct_option` TINYINT UNSIGNED NOT NULL COMMENT '0=A, 1=B, 2=C, 3=D',
    `explanation` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT `fk_quiz_lesson` FOREIGN KEY (`lesson_id`) REFERENCES `lessons`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Quiz Attempts & Leaderboard
CREATE TABLE IF NOT EXISTS `quiz_attempts` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `registration_id` INT UNSIGNED DEFAULT NULL,
    `student_name` VARCHAR(100) NOT NULL,
    `grade` ENUM('6','7','8','9','10','11') NOT NULL,
    `scope_label` VARCHAR(120) NOT NULL,
    `score` SMALLINT UNSIGNED NOT NULL,
    `total_questions` SMALLINT UNSIGNED NOT NULL,
    `percentage` DECIMAL(5,2) NOT NULL,
    `time_taken_sec` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Class Schedule & Fees
CREATE TABLE IF NOT EXISTS `classes` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `grade` ENUM('6','7','8','9','10','11','Revision') NOT NULL,
    `title` VARCHAR(120) NOT NULL,
    `day_time` VARCHAR(120) NOT NULL,
    `mode` VARCHAR(80) NOT NULL DEFAULT 'Physical / Online',
    `location` VARCHAR(150) NOT NULL DEFAULT 'Main Hall / Zoom',
    `monthly_fee` VARCHAR(60) NOT NULL DEFAULT 'Rs. 2,000 / month',
    `status` ENUM('Open','Limited Seats','Full') NOT NULL DEFAULT 'Open',
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB;

-- Atomic Sequence Counters for Student ID & Class Index Numbers
CREATE TABLE IF NOT EXISTS `id_counters` (
    `scope` VARCHAR(32) PRIMARY KEY,
    `last_num` INT UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB;

-- Student Registrations
CREATE TABLE IF NOT EXISTS `registrations` (
    `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    `student_id` VARCHAR(24) NOT NULL UNIQUE,
    `index_number` VARCHAR(24) NOT NULL UNIQUE,
    `card_token` VARCHAR(32) NOT NULL,
    `username` VARCHAR(40) NOT NULL UNIQUE,
    `password_hash` VARCHAR(255) NOT NULL,
    `student_name` VARCHAR(150) NOT NULL,
    `phone` VARCHAR(20) NOT NULL,
    `grade` ENUM('6','7','8','9','10','11') NOT NULL,
    `class_mode` ENUM('Physical','Online','Both') NOT NULL DEFAULT 'Online',
    `school` VARCHAR(150) DEFAULT '',
    `notes` VARCHAR(500) DEFAULT '',
    `status` ENUM('Pending','Contacted','Enrolled') NOT NULL DEFAULT 'Pending',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ============================================================
-- Seed Data
-- ============================================================

-- Default Admin: username = admin | password = ICT4GenZ@2026
INSERT IGNORE INTO `admins` (`id`, `username`, `display_name`, `password_hash`) VALUES
(1, 'admin', 'Sugandha Piyumal Bandara', '$2y$10$TOxBwcB1U.kk2UITvVA8QewwIJDnZ6V5AWmLJH0EOoOczrJm7qwFy');

-- Default Settings
INSERT IGNORE INTO `settings` (`key`, `value`) VALUES
('site_name', 'ICT4GenZ'),
('teacher_name', 'Sugandha Piyumal Bandara'),
('tagline', 'Understand O/L ICT, one bit at a time.'),
('whatsapp_number', '94725455338'),
('contact_phone', '072 545 5338'),
('contact_email', 'ict4genz@gmail.com'),
('location_text', 'Colombo & Island-wide Online via Zoom'),
('announcement', 'New 2027 O/L Grade 10 & 11 Batches Now Open! Register below to join the free intro seminar.'),
('show_announcement', '1');

-- Grade 10 & 11 Lessons (Sri Lankan GCE O/L ICT Syllabus)
INSERT INTO `lessons` (`id`, `grade`, `unit_no`, `title`, `summary`, `content`) VALUES
(1, '10', 1, 'Information and Communication Technology', 'Data vs. information, the system cycle, and ICT applications across society.', 'Explore the fundamental difference between raw data and meaningful information. Learn the Input-Process-Output-Storage (IPOS) model, characteristics of quality information (accuracy, timeliness, completeness, relevance), and how ICT transforms education, healthcare, banking, agriculture, and e-government.'),
(2, '10', 2, 'Introduction to Computer Systems', 'Computer generations, hardware classification, CPU architecture, and ports.', 'Understand how computers evolved from vacuum tubes to modern AI-era processors. Dive into CPU components (ALU, CU, Registers), primary vs. secondary storage, input/output peripherals, and motherboard interfaces including USB, HDMI, VGA, and Ethernet.'),
(3, '10', 3, 'Data Representation & Number Systems', 'Binary, octal, decimal, hexadecimal conversions, ASCII, and Unicode.', 'Master base-2, base-8, base-10, and base-16 number systems with step-by-step conversion methods. Learn how text is represented in memory using BCD, ASCII, and Unicode, plus data storage units from Bits and Bytes to Terabytes.'),
(4, '10', 4, 'Boolean Algebra & Logic Gates', 'AND, OR, NOT, NAND, NOR gates, logic circuits, and truth tables.', 'Build and analyze combinational logic circuits using fundamental and universal gates. Learn how to construct truth tables, derive Boolean expressions from circuit diagrams, and solve O/L exam logic problems with speed and accuracy.'),
(5, '10', 5, 'Operating Systems', 'OS functions, process & file management, GUIs, CLIs, and utility tools.', 'Learn why an Operating System is the vital bridge between hardware and users. Covers Windows, Linux, Android, and iOS; multitasking, memory management, file extensions, disk defragmentation, and system backup strategies.'),
(6, '10', 6, 'Word Processing & Presentations', 'Formatting, mail merge, tables, slide design, and professional documents.', 'Hands-on mastery of Word Processing features including styles, headers/footers, section breaks, tables, and mail merge. Also covers designing clean, high-impact presentations with balanced typography, transitions, and speaker notes.'),
(7, '10', 7, 'Electronic Spreadsheets', 'Cell referencing, formulas, built-in functions, IF logic, and charting.', 'Go from basic cell addressing to relative vs. absolute references ($A$1). Practice SUM, AVERAGE, MAX, MIN, COUNT, COUNTA, RANK, and IF functions alongside effective Bar, Column, Line, and Pie chart visualizations.'),
(8, '10', 8, 'Database Management Systems', 'Relational tables, primary & foreign keys, data types, forms, and queries.', 'Learn how to eliminate data redundancy using relational databases. Practice designing tables with appropriate field types, setting Primary and Foreign keys, building ER relationships, creating forms, running queries, and generating clean reports.'),
(9, '11', 9, 'Programming & Algorithms', 'Flowcharts, pseudocode, control structures, arrays, and Pascal/Python basics.', 'Develop strong algorithmic thinking using flowcharts and structured pseudocode. Master sequence, selection (IF-THEN-ELSE, CASE), iteration (FOR, WHILE, REPEAT-UNTIL), arrays, and writing clean programs without syntax or logic errors.'),
(10, '11', 10, 'System Development Life Cycle (SDLC)', 'Waterfall, Iterative, Prototyping models, testing, and deployment.', 'Walk through every stage of building a real software system: problem identification, feasibility study, analysis, design, coding, testing (alpha, beta, black-box, white-box), implementation strategies (parallel, pilot, phased, direct), and maintenance.'),
(11, '11', 11, 'Internet & Electronic Mail', 'IP addresses, DNS, HTTP/HTTPS, search strategies, and safe email usage.', 'Understand how the global internet routes data using TCP/IP, URLs, domains, and client-server requests. Learn advanced search operators, email protocols (SMTP, IMAP, POP3), CC/BCC etiquette, and cloud collaboration tools.'),
(12, '11', 12, 'Web Design with HTML & CSS', 'Semantic HTML5 tags, links, tables, forms, lists, and CSS styling.', 'Build real web pages from scratch! Covers headings, paragraphs, images, hyperlinks, ordered/unordered lists, complex tables (rowspan/colspan), input forms, and styling layouts cleanly with internal and external CSS.'),
(13, '11', 13, 'Digital Multimedia', 'Raster vs. vector graphics, color models (RGB/CMYK), audio, and video basics.', 'Compare raster (JPEG, PNG) and vector (SVG) graphics, resolution/DPI, and compression types (lossy vs. lossless). Covers digital audio sampling, video frame rates, and creating balanced educational media assets.'),
(14, '11', 14, 'ICT & Society, Ethics & Security', 'Cybersecurity threats, malware, plagiarism, ergonomics, and e-waste.', 'Protect yourself and your data online. Learn about phishing, ransomware, firewalls, encryption, digital footprints, intellectual property, Creative Commons licenses, software piracy, ergonomic health, and sustainable green computing.')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Sample Past & Model Papers (placeholders ready for PDF uploads in Admin Panel)
INSERT INTO `papers` (`id`, `title`, `grade`, `paper_type`, `year`, `external_url`) VALUES
(1, 'GCE O/L ICT Past Paper (English Medium) - 2024', 'O/L', 'Past Paper', 2024, ''),
(2, 'GCE O/L ICT Past Paper (English Medium) - 2023', 'O/L', 'Past Paper', 2023, ''),
(3, 'GCE O/L ICT Past Paper (English Medium) - 2022', 'O/L', 'Past Paper', 2022, ''),
(4, 'ICT4GenZ Grade 10 First Term Model Paper', '10', 'Model Paper', 2026, ''),
(5, 'ICT4GenZ Logic Gates & Number Systems Revision Sheet', '10', 'Revision Sheet', 2026, ''),
(6, 'ICT4GenZ Grade 11 Final Revision Model Paper', '11', 'Model Paper', 2026, '')
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Sample Class Schedule & Fees
INSERT INTO `classes` (`id`, `grade`, `title`, `day_time`, `mode`, `location`, `monthly_fee`, `status`, `sort_order`) VALUES
(1, '10', 'Grade 10 Theory & Practical', 'Saturday · 8:30 AM – 10:30 AM', 'Physical & Live Online', 'Main Center + Zoom Live', 'Rs. 2,000 / month', 'Open', 1),
(2, '11', 'Grade 11 Theory + Paper Discussion', 'Saturday · 11:00 AM – 1:30 PM', 'Physical & Live Online', 'Main Center + Zoom Live', 'Rs. 2,200 / month', 'Open', 2),
(3, 'Revision', 'O/L Speed Revision & Past Papers', 'Sunday · 2:00 PM – 4:30 PM', 'Online Live (Recordings Included)', 'Zoom + LMS Portal', 'Rs. 2,500 / month', 'Limited Seats', 3)
ON DUPLICATE KEY UPDATE `title` = VALUES(`title`);

-- Rich MCQ Question Bank (Grade 10 & 11)
INSERT INTO `quiz_questions` (`id`, `grade`, `lesson_id`, `question`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_option`, `explanation`) VALUES
(1, '10', 3, 'What is the decimal equivalent of the binary number 1010?', '8', '10', '12', '14', 1, '1010₂ = (1×8) + (0×4) + (1×2) + (0×1) = 8 + 2 = 10₁₀.'),
(2, '10', 4, 'Which logic gate outputs 1 ONLY when all of its inputs are 1?', 'OR gate', 'NOT gate', 'AND gate', 'XOR gate', 2, 'An AND gate requires every input to be HIGH (1) to produce a HIGH (1) output.'),
(3, '10', 3, 'How many bits make up 1 Byte?', '4 bits', '8 bits', '16 bits', '32 bits', 1, '1 Byte equals 8 bits (4 bits is called a nibble).'),
(4, '10', 1, 'Which of the following is an example of processed information rather than raw data?', 'A list of unlabelled temperatures', 'Student index numbers only', 'Average marks report for Term 1', 'Individual barcode digits', 2, 'Information is processed, meaningful data that supports decisions — such as an average marks report.'),
(5, '10', 2, 'Which CPU component performs arithmetic calculations and logical comparisons?', 'Control Unit (CU)', 'Arithmetic Logic Unit (ALU)', 'Registers', 'Cache Memory', 1, 'The ALU handles all arithmetic (+, -, ×, ÷) and logic (<, >, =) operations.'),
(6, '10', 3, 'What is the hexadecimal equivalent of decimal 26?', '18', '1A', '1B', '2A', 1, '26 ÷ 16 = 1 remainder 10. In hexadecimal, 10 is represented by A, giving 1A₁₆.'),
(7, '10', 4, 'If A = 1 and B = 0, what is the output of A NOR B?', '1', '0', 'Undefined', 'Both 0 and 1', 1, 'OR gives 1 OR 0 = 1. NOR inverts the OR output, so NOT(1) = 0.'),
(8, '10', 5, 'Which of the following is NOT an example of an Operating System?', 'Ubuntu Linux', 'Microsoft Windows 11', 'Adobe Photoshop', 'macOS', 2, 'Adobe Photoshop is application software, whereas Ubuntu, Windows, and macOS are operating systems.'),
(9, '10', 7, 'Which symbol locks a cell reference to make it absolute in spreadsheets (e.g., $A$1)?', '#', '@', '$', '&', 2, 'Placing a dollar sign ($) before the column letter and row number creates an absolute reference.'),
(10, '10', 8, 'What is the key role of a Primary Key in a relational database table?', 'To speed up font rendering', 'To uniquely identify each record in the table', 'To allow duplicate records', 'To encrypt the database file', 1, 'A Primary Key uniquely identifies every single row/record and cannot contain NULL or duplicate values.'),
(11, '11', 9, 'In a flowchart, which shape represents a decision (condition check)?', 'Rectangle', 'Oval / Terminus', 'Diamond', 'Parallelogram', 2, 'A diamond (rhombus) is used for decisions with True/False or Yes/No branching paths.'),
(12, '11', 12, 'Which HTML tag is used to create a hyperlink to another web page?', '<link>', '<a>', '<href>', '<url>', 1, 'The anchor tag <a> with its href attribute creates clickable hyperlinks in HTML.'),
(13, '11', 12, 'Which HTML table attribute merges a cell across multiple columns?', 'rowspan', 'colspan', 'cellmerge', 'span', 1, 'colspan merges cells horizontally across columns, while rowspan merges vertically across rows.'),
(14, '11', 11, 'Which protocol securely encrypts communication between a web browser and a web server?', 'HTTP', 'FTP', 'HTTPS', 'SMTP', 2, 'HTTPS adds TLS/SSL encryption over HTTP to protect sensitive data such as passwords and payments.'),
(15, '11', 10, 'Which system implementation strategy runs BOTH the old and new systems together for a period?', 'Direct cutover', 'Parallel implementation', 'Pilot implementation', 'Immediate migration', 1, 'Parallel implementation reduces risk by keeping the old system active until the new one is proven reliable.'),
(16, '11', 14, 'What type of cyberattack tricks users into revealing passwords through fake emails or websites?', 'Defragmentation', 'Phishing', 'Compression', 'Overclocking', 1, 'Phishing uses deceptive messages pretending to be trusted organizations to steal credentials or money.')
ON DUPLICATE KEY UPDATE `question` = VALUES(`question`);

-- Sample Quiz Attempts for Leaderboard
INSERT INTO `quiz_attempts` (`id`, `student_name`, `grade`, `scope_label`, `score`, `total_questions`, `percentage`, `time_taken_sec`) VALUES
(1, 'Kavindu Perera', '11', 'All Topics', 15, 16, 93.75, 210),
(2, 'Nethmi Silva', '10', 'Grade 10 Mix', 10, 10, 100.00, 145),
(3, 'Tharindu Jayasinghe', '10', 'Grade 10 Mix', 8, 10, 80.00, 188),
(4, 'Dilini Fernando', '11', 'Grade 11 Mix', 5, 6, 83.33, 95)
ON DUPLICATE KEY UPDATE `student_name` = VALUES(`student_name`);

-- Sample ID Counters & Registrations
INSERT IGNORE INTO `id_counters` (`scope`, `last_num`) VALUES
('student_2026', 2),
('index_G10_2026', 1),
('index_G11_2026', 1);

INSERT INTO `registrations` (`id`, `student_id`, `index_number`, `card_token`, `username`, `password_hash`, `student_name`, `phone`, `grade`, `class_mode`, `school`, `status`) VALUES
(1, 'I4G-2026-0001', 'G10-2026-001', 'sampletoken000000000001', 'sahan', '$2y$10$TOxBwcB1U.kk2UITvVA8QewwIJDnZ6V5AWmLJH0EOoOczrJm7qwFy', 'Sahan Bandara', '0771122334', '10', 'Online', 'Ananda College', 'Enrolled'),
(2, 'I4G-2026-0002', 'G11-2026-001', 'sampletoken000000000002', 'hiruni', '$2y$10$TOxBwcB1U.kk2UITvVA8QewwIJDnZ6V5AWmLJH0EOoOczrJm7qwFy', 'Hiruni Wijesekara', '0719988776', '11', 'Physical', 'Visakha Vidyalaya', 'Pending')
ON DUPLICATE KEY UPDATE `student_name` = VALUES(`student_name`);
