<?php

require_once "../../middleware/admin_only.php";
require_once "../../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$adminName = $_SESSION["user_name"] ?? "Admin";
$studentNumberColumn = "id";
$studentColumnsResult = $conn->query("SHOW COLUMNS FROM students");
$studentColumns = $studentColumnsResult ? $studentColumnsResult->fetch_all(MYSQLI_ASSOC) : [];
$studentColumnNames = array_column($studentColumns, "Field");

if (in_array("student_number", $studentColumnNames, true)) {
    $studentNumberColumn = "student_number";
} elseif (in_array("number", $studentColumnNames, true)) {
    $studentNumberColumn = "number";
}

$studentsSql = "
SELECT
    s.id,
    s.name,
    s.email,
    s.`$studentNumberColumn` AS student_number,
    COUNT(DISTINCT r.course_id) AS registered_count,
    COUNT(DISTINCT cc.course_id) AS completed_count,
    GROUP_CONCAT(DISTINCT c.course_code ORDER BY c.course_code SEPARATOR ', ') AS registered_courses
FROM students s
LEFT JOIN registrations r ON r.student_id = s.id
LEFT JOIN courses c ON c.id = r.course_id
LEFT JOIN completed_courses cc
    ON cc.student_id = s.id
    AND cc.completion_status = 'passed'
GROUP BY s.id, s.name, s.email, s.`$studentNumberColumn`
ORDER BY s.name
";
$students = $conn->query($studentsSql)->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Students Overview</title>
    <link rel="stylesheet" href="../css/students-overview.css?v=<?php echo filemtime("../css/students-overview.css"); ?>">
</head>
<body>


<section class="page">

    <div class="sidebar">
        <div class="logo">
            <h2>PPU Registration</h2>
            <p>Admin Panel</p>
        </div>

        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="manage-courses.php">Manage Courses</a></li>
            <li><a href="manage-prerequisites.php">Manage Prerequisites</a></li>
            <li><a class="active" href="students-overview.php">Students Overview</a></li>
        </ul>

        <div class="admin-info">
            <h3><?php echo e($adminName); ?></h3>
            <p>System Administrator</p>
            <a href="../../auth/logout.php"><button type="button">Logout</button></a>
        </div>
    </div>

    <div class="content">

        <div class="header">
            <h1>Students Overview</h1>
            <p>View student accounts and registration details.</p>
        </div>

        <div class="box search-box">
            <input class="search-input" type="text" id="studentSearch" placeholder="Search by name, number or email">
        </div>

        <div class="box">
            <div class="box-title">
                <h2>Students List</h2>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Number</th>
                        <th>Email</th>
                        <th>Registered Courses</th>
                        <th>Completed</th>
                        <th>Total Credits</th>
                    </tr>
                </thead>

                <tbody id="studentsTable">
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="6">No students found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                            <?php
                                $registeredCount = (int)$student["registered_count"];
                                $totalCredits = $registeredCount * 3;
                                $registeredCourses = $student["registered_courses"] ?: "None";
                            ?>
                            <tr>
                                <td><?php echo e($student["name"]); ?></td>
                                <td><?php echo e($student["student_number"]); ?></td>
                                <td><?php echo e($student["email"]); ?></td>
                                <td><?php echo e($registeredCourses); ?></td>
                                <td><?php echo e($student["completed_count"]); ?></td>
                                <td><?php echo e($totalCredits); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

    </div>

</section>

<script src="../js/app.js"></script>
</body>
</html>
