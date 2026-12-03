<?php

/**
 * Blog posts for /blog and /blog/{slug}.
 *
 * - Posts with 'published' => true are rendered, exported and added to the sitemap.
 * - Posts with 'published' => false are planned topics. They are only listed as "Coming next"
 *   on /blog (no link, not in the sitemap). Flip the flag and fill in 'sections' to publish one.
 * - One primary keyword per post. Dates are ISO (YYYY-MM-DD).
 * - After editing: npm run build, php artisan site:export --base=https://madhusudantimalsina.com.np
 */
return [
    'posts' => [
        [
            'slug' => 'how-to-design-a-database-for-a-school-management-system',
            'title' => 'How to design a database for a school management system',
            'description' => 'A practical MySQL schema walkthrough for a school management system: students, enrollments, attendance and marks, with constraints and indexes that keep it fast.',
            'primary_keyword' => 'how to design a database for a school management system',
            'date' => '2026-12-03',
            'read_time' => '7 min read',
            'published' => true,
            'related_stack' => ['mysql', 'postgresql', 'laravel', 'sql'],
            'intro' => [
                'A school management system looks simple on a whiteboard: students, teachers, classes, marks. In practice most of the pain comes from the database. If the data model is wrong, every report is slow, every promotion at the end of the year is a manual fix and every new requirement needs a migration nobody wants to write.',
                'This is the approach I use when I design the database for a school management system. The examples are MySQL, and the same ideas carry over to PostgreSQL and to Laravel migrations.',
            ],
            'sections' => [
                [
                    'heading' => '1. Start with the real-world entities',
                    'paragraphs' => [
                        'Before writing any SQL, list the things the school actually tracks and how they relate. For most schools the core list is short:',
                    ],
                    'bullets' => [
                        'People: students, guardians and staff (teachers, accountants, administrators)',
                        'Structure: academic years, classes, sections and subjects',
                        'Activity: enrollments, attendance, exams and marks',
                        'Money: fee structures, invoices and payments',
                    ],
                    'after' => [
                        'Draw one box per entity and one line per relationship (one-to-many or many-to-many). If you cannot explain a line in one sentence, the model is not ready.',
                    ],
                ],
                [
                    'heading' => '2. Separate accounts from people',
                    'paragraphs' => [
                        'A login account is not the same thing as a student or a teacher. Keep a single users table for authentication and role, and keep profile data in its own tables. That lets a teacher also be a guardian without duplicating accounts, and it keeps password and token handling in one place.',
                    ],
                    'code' => <<<'SQL'
CREATE TABLE users (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    email VARCHAR(190) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('admin','teacher','student','guardian') NOT NULL,
    created_at TIMESTAMP NULL
);

CREATE TABLE students (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NULL,
    admission_no VARCHAR(30) NOT NULL UNIQUE,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    date_of_birth DATE NOT NULL,
    FOREIGN KEY (user_id) REFERENCES users(id)
);
SQL,
                ],
                [
                    'heading' => '3. Model enrollment as its own table',
                    'paragraphs' => [
                        'The most common mistake is storing the current class directly on the student row. The moment the academic year ends, you either overwrite history or you add messy "previous class" columns.',
                        'Instead, create an enrollments table that links a student to a section for one academic year. History stays intact, promotion becomes an insert, and reports for any past year keep working.',
                    ],
                    'code' => <<<'SQL'
CREATE TABLE academic_years (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(20) NOT NULL UNIQUE,
    starts_on DATE NOT NULL,
    ends_on DATE NOT NULL
);

CREATE TABLE sections (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    class_name VARCHAR(40) NOT NULL,
    section_name VARCHAR(10) NOT NULL,
    UNIQUE KEY uq_class_section (class_name, section_name)
);

CREATE TABLE enrollments (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    student_id BIGINT UNSIGNED NOT NULL,
    section_id INT UNSIGNED NOT NULL,
    academic_year_id INT UNSIGNED NOT NULL,
    roll_no INT UNSIGNED NULL,
    UNIQUE KEY uq_student_year (student_id, academic_year_id),
    FOREIGN KEY (student_id) REFERENCES students(id),
    FOREIGN KEY (section_id) REFERENCES sections(id),
    FOREIGN KEY (academic_year_id) REFERENCES academic_years(id)
);
SQL,
                ],
                [
                    'heading' => '4. Design attendance and marks for volume',
                    'paragraphs' => [
                        'Attendance and marks are the largest tables in the system. A school with 1,000 students generates well over 200,000 attendance rows a year. Reference the enrollment, not the student, and add a unique key so the same day or exam cannot be recorded twice.',
                    ],
                    'code' => <<<'SQL'
CREATE TABLE attendance (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id BIGINT UNSIGNED NOT NULL,
    attended_on DATE NOT NULL,
    status ENUM('present','absent','late','leave') NOT NULL,
    UNIQUE KEY uq_enrollment_day (enrollment_id, attended_on),
    FOREIGN KEY (enrollment_id) REFERENCES enrollments(id)
);

CREATE TABLE marks (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    enrollment_id BIGINT UNSIGNED NOT NULL,
    exam_id INT UNSIGNED NOT NULL,
    subject_id INT UNSIGNED NOT NULL,
    score DECIMAL(5,2) NOT NULL,
    UNIQUE KEY uq_mark (enrollment_id, exam_id, subject_id)
);
SQL,
                ],
                [
                    'heading' => '5. Let the database enforce the rules',
                    'paragraphs' => [
                        'Application code gets bypassed by scripts, imports and future developers. Put the rules that must never be broken in the schema:',
                    ],
                    'bullets' => [
                        'Foreign keys so a mark can never point at a deleted enrollment',
                        'Unique keys for natural duplicates (admission number, one attendance row per day)',
                        'NOT NULL on columns the business cannot live without',
                        'ENUM or lookup tables for fixed sets such as attendance status',
                        'A deleted_at column (soft delete) for records that must stay auditable',
                    ],
                ],
                [
                    'heading' => '6. Index for the queries the school really runs',
                    'paragraphs' => [
                        'Do not add indexes everywhere. List the queries people run daily, such as "attendance for section 8A this month" or "all marks for one student this year", then check each with EXPLAIN.',
                        'A composite index that matches the filter and sort order usually turns a full table scan into a short range lookup. The unique keys above already cover the lookups by enrollment. For month views, an index on the date helps:',
                    ],
                    'code' => <<<'SQL'
CREATE INDEX idx_attendance_day ON attendance (attended_on, status);

EXPLAIN SELECT status, COUNT(*)
FROM attendance
WHERE attended_on BETWEEN '2026-04-01' AND '2026-04-30'
GROUP BY status;
SQL,
                    'after' => [
                        'If EXPLAIN shows type = ALL on a big table, the query is reading every row and needs an index or a rewrite.',
                    ],
                ],
                [
                    'heading' => '7. Put it in migrations',
                    'paragraphs' => [
                        'In Laravel, write each table as a migration so every developer and every environment gets the same schema. Foreign keys and unique constraints are one line each, and rolling back is safe because every migration has a down method.',
                    ],
                    'code' => <<<'PHP'
Schema::create('enrollments', function (Blueprint $table) {
    $table->id();
    $table->foreignId('student_id')->constrained();
    $table->foreignId('section_id')->constrained();
    $table->foreignId('academic_year_id')->constrained();
    $table->unsignedInteger('roll_no')->nullable();
    $table->unique(['student_id', 'academic_year_id']);
});
PHP,
                ],
                [
                    'heading' => 'Checklist before you build the screens',
                    'bullets' => [
                        'Every entity has a primary key and every relationship has a foreign key',
                        'Enrollment, not the student row, holds the class for a given year',
                        'Duplicates are blocked by unique keys, not just validation',
                        'The five most common queries have been checked with EXPLAIN',
                        'Schema changes live in migrations, never in manual SQL on the server',
                    ],
                    'after' => [
                        'If you are planning a school management system and want help with the database design or the API on top of it, see my database design services or get in touch through the contact page.',
                    ],
                ],
            ],
        ],

        // Planned topics (not published). Flip 'published' to true after adding 'intro' and 'sections'.
        [
            'slug' => 'laravel-rest-api-tutorial',
            'title' => 'Laravel REST API tutorial',
            'description' => 'Build a REST API in Laravel step by step: routes, resources, validation, authentication and tests.',
            'primary_keyword' => 'Laravel REST API tutorial',
            'published' => false,
        ],
        [
            'slug' => 'mysql-indexing-best-practices',
            'title' => 'MySQL indexing best practices',
            'description' => 'How to choose indexes in MySQL, read EXPLAIN output and avoid the common indexing mistakes.',
            'primary_keyword' => 'MySQL indexing best practices',
            'published' => false,
        ],
        [
            'slug' => 'php-security-best-practices',
            'title' => 'PHP security best practices',
            'description' => 'Practical PHP security: input validation, prepared statements, password hashing, CSRF and session handling.',
            'primary_keyword' => 'PHP security best practices',
            'published' => false,
        ],
        [
            'slug' => 'how-to-optimize-slow-mysql-queries',
            'title' => 'How to optimize slow MySQL queries',
            'description' => 'Find slow MySQL queries, read the execution plan and fix them with indexes and query rewrites.',
            'primary_keyword' => 'how to optimize slow MySQL queries',
            'published' => false,
        ],
        [
            'slug' => 'php-vs-nodejs-for-backend-development',
            'title' => 'PHP vs Node.js for backend development',
            'description' => 'When PHP with Laravel is the better backend choice and when Node.js fits the product better.',
            'primary_keyword' => 'PHP vs Node.js for backend development',
            'published' => false,
        ],
        [
            'slug' => 'how-much-does-a-website-cost-in-nepal',
            'title' => 'How much does a website cost in Nepal',
            'description' => 'What drives the cost of a website or web application in Nepal and how to budget for it.',
            'primary_keyword' => 'how much does a website cost in Nepal',
            'published' => false,
        ],
        [
            'slug' => 'how-to-hire-a-php-developer-in-nepal',
            'title' => 'How to hire a PHP developer in Nepal',
            'description' => 'What to look for, what to ask and how to scope the work when hiring a PHP developer in Nepal.',
            'primary_keyword' => 'how to hire a PHP developer in Nepal',
            'published' => false,
        ],
    ],
];
