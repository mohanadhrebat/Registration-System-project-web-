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
$message = "";
$messageType = "";

$studentStmt = $conn->prepare("SELECT * FROM students WHERE id = ? LIMIT 1");
$studentStmt->bind_param("i", $studentId);
$studentStmt->execute();
$student = $studentStmt->get_result()->fetch_assoc() ?: [];
$studentNumber = $student["student_number"] ?? $student["number"] ?? $student["id"] ?? $studentId;

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $courseId = (int)($_POST["course_id"] ?? 0);

    if ($courseId <= 0) {
        $message = "Invalid course selected.";
        $messageType = "error";
    } else {
        $deleteStmt = $conn->prepare("
            DELETE FROM registrations
            WHERE student_id = ?
            AND course_id = ?
        ");
        $deleteStmt->bind_param("ii", $studentId, $courseId);
        $deleteStmt->execute();

        header("Location: my-courses.php?message=dropped");
        exit;
    }
}

if (isset($_GET["message"]) && $_GET["message"] === "dropped") {
    $message = "Course dropped successfully.";
    $messageType = "success";
}

$registeredSql = "
SELECT c.id, c.course_code, c.title, c.description, c.capacity, COUNT(all_r.student_id) AS enrolled
FROM registrations r
INNER JOIN courses c ON c.id = r.course_id
LEFT JOIN registrations all_r ON all_r.course_id = c.id
WHERE r.student_id = ?
GROUP BY c.id, c.course_code, c.title, c.description, c.capacity
ORDER BY c.course_code
";
$registeredStmt = $conn->prepare($registeredSql);
$registeredStmt->bind_param("i", $studentId);
$registeredStmt->execute();
$registeredCourses = $registeredStmt->get_result()->fetch_all(MYSQLI_ASSOC);

$completedSql = "
SELECT c.course_code, c.title, cc.completion_status
FROM completed_courses cc
INNER JOIN courses c ON c.id = cc.course_id
WHERE cc.student_id = ?
ORDER BY c.course_code
";
$completedStmt = $conn->prepare($completedSql);
$completedStmt->bind_param("i", $studentId);
$completedStmt->execute();
$completedCourses = $completedStmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Courses</title>
    <link rel="stylesheet" href="../css/my-courses.css?v=<?php echo filemtime("../css/my-courses.css"); ?>">
</head>
<body>

<section class="page">

    <div class="sidebar">
        <div class="logo">
            <h2>PPU Registration</h2>
            <p>Student Portal</p>
        </div>

        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a href="courses.php">Browse Courses</a></li>
            <li><a class="active" href="my-courses.php">My Courses</a></li>
        </ul>

        <div class="student-info">
            <h3><?php echo e($studentName); ?></h3>
            <p><?php echo e($studentNumber); ?> - Student</p>
            <a href="../../auth/logout.php"><button type="button">Logout</button></a>
        </div>
    </div>

    <div class="content">

        <div class="header">
            <h1>My Registered Courses</h1>
            <p>Here you can view and drop your registered courses.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="notice <?php echo e($messageType); ?>">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <div class="cards">
            <div class="card">
                <h3>Total Courses</h3>
                <p id="totalCourses"><?php echo e(count($registeredCourses)); ?></p>
            </div>

            <div class="card">
                <h3>Completed</h3>
                <p id="totalCompleted"><?php echo e(count($completedCourses)); ?></p>
            </div>
        </div>

        <div class="box">
            <div class="box-title">
                <h2>Current Registrations</h2>
                <a href="courses.php">Add Course</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Title</th>
                        <th>Description</th>
                        <th>Seats</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody id="registeredTable">
                    <?php if (empty($registeredCourses)): ?>
                        <tr>
                            <td colspan="5">No registered courses yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($registeredCourses as $course): ?>
                            <?php $seats = (int)$course["capacity"] - (int)$course["enrolled"]; ?>
                            <tr>
                                <td><?php echo e($course["course_code"]); ?></td>
                                <td><?php echo e($course["title"]); ?></td>
                                <td><?php echo e($course["description"]); ?></td>
                                <td><?php echo e(max(0, $seats)); ?></td>
                                <td>
                                    <form action="" method="post" onsubmit="return confirm('Are you sure you want to drop this course?');">
                                        <input type="hidden" name="course_id" value="<?php echo e($course["id"]); ?>">
                                        <button type="submit">Drop</button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="box completed-box">
            <div class="box-title">
                <h2>Completed Courses</h2>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Course Title</th>
                        <th>Status</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($completedCourses)): ?>
                        <tr>
                            <td colspan="3">No completed courses yet.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($completedCourses as $course): ?>
                            <tr>
                                <td><?php echo e($course["course_code"]); ?></td>
                                <td><?php echo e($course["title"]); ?></td>
                                <td><span class="passed"><?php echo e(ucfirst($course["completion_status"])); ?></span></td>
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
