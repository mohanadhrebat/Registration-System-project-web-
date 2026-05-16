<?php

require_once "../../middleware/auth.php";
require_once "../../config/database.php";

if ($_SESSION["user_role"] !== "student") {
    header("Location: ../admin/dashboard.php");
    exit;
}

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$studentId = (int)$_SESSION["user_id"];
$studentName = $_SESSION["user_name"] ?? "Student";

$studentStmt = $conn->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$studentStmt->bind_param("i", $studentId);
$studentStmt->execute();
$studentResult = $studentStmt->get_result();
$student = $studentResult ? $studentResult->fetch_assoc() : [];
$studentNumber = $student["student_number"] ?? $student["number"] ?? $student["id"] ?? $studentId;

$registeredSql = "
SELECT c.id, c.course_code, c.title, c.capacity, COUNT(all_r.id) AS enrolled
FROM registrations r
INNER JOIN courses c ON c.id = r.course_id
LEFT JOIN registrations all_r ON all_r.course_id = c.id
WHERE r.student_id = ?
GROUP BY c.id, c.course_code, c.title, c.capacity
ORDER BY c.course_code
";
$registeredStmt = $conn->prepare($registeredSql);
$registeredStmt->bind_param("i", $studentId);
$registeredStmt->execute();
$registeredCourses = $registeredStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$completedSql = "
SELECT c.course_code, c.title
FROM completed_courses cc
INNER JOIN courses c ON c.id = cc.course_id
WHERE cc.student_id = ?
AND cc.completion_status = 'passed'
ORDER BY c.course_code
";
$completedStmt = $conn->prepare($completedSql);
$completedStmt->bind_param("i", $studentId);
$completedStmt->execute();
$completedCourses = $completedStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$availableSql = "
SELECT c.id, c.course_code, c.title, c.capacity, COUNT(r.id) AS enrolled
FROM courses c
LEFT JOIN registrations r ON r.course_id = c.id
WHERE c.id NOT IN (
    SELECT course_id FROM registrations WHERE student_id = ?
)
AND c.id NOT IN (
    SELECT course_id FROM completed_courses
    WHERE student_id = ? AND completion_status = 'passed'
)
GROUP BY c.id, c.course_code, c.title, c.capacity
HAVING enrolled < c.capacity
ORDER BY c.course_code
";
$availableStmt = $conn->prepare($availableSql);
$availableStmt->bind_param("ii", $studentId, $studentId);
$availableStmt->execute();
$availableCourses = $availableStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$registeredCount = count($registeredCourses);
$completedCount = count($completedCourses);
$availableCount = count($availableCourses);
$today = date("l, F j, Y");

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Student Dashboard</title>

    <link rel="stylesheet" href="../css/dashboard_student.css?v=<?php echo filemtime("../css/dashboard_student.css"); ?>">
</head>
<body>

    <section class="page">

        <div class="sidebar">
            <div class="logo">
                <h2>PPU Registration</h2>
                <p>Student Portal</p>
            </div>

            <ul>
                <li><a class="active" href="dashboard.php">Dashboard</a></li>
                <li><a href="courses.php">Browse Courses</a></li>
                <li><a href="my-courses.php">My Courses</a></li>
            </ul>

            <div class="student-info">
                <h3><?php echo e($studentName); ?></h3>
                <p><?php echo e($studentNumber); ?> - Student</p>
                <a href="../../auth/logout.php"><button type="button">Logout</button></a>
            </div>
        </div>

        <div class="content">

            <div class="header">
                <p><?php echo e($today); ?></p>
                <h1>Good morning, <?php echo e($studentName); ?></h1>
                <span>Here is your academic registration overview.</span>
            </div>

            <div class="cards">

                <div class="card">
                    <h3>Registered Courses</h3>
                    <p id="registeredCount"><?php echo e($registeredCount); ?></p>
                </div>

                <div class="card">
                    <h3>Completed Courses</h3>
                    <p id="completedCount"><?php echo e($completedCount); ?></p>
                </div>

                <div class="card">
                    <h3>Available Courses</h3>
                    <p id="availableCount"><?php echo e($availableCount); ?></p>
                </div>

            </div>

            <div class="tables">

                <div class="box">
                    <div class="box-title">
                        <h2>My Current Courses</h2>
                        <a href="my-courses.php">View All</a>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Course</th>
                                <th>Capacity</th>
                            </tr>
                        </thead>

                        <tbody id="myCoursesTable">
                            <?php if (empty($registeredCourses)): ?>
                                <tr>
                                    <td colspan="3">No registered courses yet.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($registeredCourses, 0, 3) as $course): ?>
                                    <tr>
                                        <td><?php echo e($course["course_code"]); ?></td>
                                        <td><?php echo e($course["title"]); ?></td>
                                        <td><?php echo e($course["enrolled"]); ?> / <?php echo e($course["capacity"]); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

                <div class="box">
                    <div class="box-title">
                        <h2>Available to Register</h2>
                        <a href="courses.php">Browse</a>
                    </div>

                    <table>
                        <thead>
                            <tr>
                                <th>Code</th>
                                <th>Course</th>
                                <th>Seats</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody id="availableTable">
                            <?php if (empty($availableCourses)): ?>
                                <tr>
                                    <td colspan="4">No open courses are available right now.</td>
                                </tr>
                            <?php else: ?>
                                <?php foreach (array_slice($availableCourses, 0, 3) as $course): ?>
                                    <?php $seats = (int)$course["capacity"] - (int)$course["enrolled"]; ?>
                                    <tr>
                                        <td><?php echo e($course["course_code"]); ?></td>
                                        <td><?php echo e($course["title"]); ?></td>
                                        <td><?php echo e($seats); ?></td>
                                        <td><span class="open">Open</span></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>

            </div>

            <div class="box completed-box">
                <div class="box-title">
                    <h2>Completed Courses</h2>
                    <span class="count"><?php echo e($completedCount); ?> Courses</span>
                </div>

                <div class="completed-list">
                    <?php if (empty($completedCourses)): ?>
                        <span>No completed courses yet.</span>
                    <?php else: ?>
                        <?php foreach ($completedCourses as $course): ?>
                            <span><?php echo e($course["title"]); ?></span>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>

        </div>

    </section>

    <script src="../js/app.js"></script>
</body>
</html>
