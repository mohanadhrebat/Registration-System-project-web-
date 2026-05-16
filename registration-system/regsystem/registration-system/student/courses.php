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
        $completedStmt = $conn->prepare("
            SELECT 1
            FROM completed_courses
            WHERE student_id = ?
            AND course_id = ?
            AND completion_status = 'passed'
            LIMIT 1
        ");
        $completedStmt->bind_param("ii", $studentId, $courseId);
        $completedStmt->execute();
        $completedResult = $completedStmt->get_result();
        $alreadyCompleted = $completedResult && $completedResult->num_rows > 0;
        $completedStmt->close();

        $registeredStmt = $conn->prepare("
            SELECT 1
            FROM registrations
            WHERE student_id = ?
            AND course_id = ?
            LIMIT 1
        ");
        $registeredStmt->bind_param("ii", $studentId, $courseId);
        $registeredStmt->execute();
        $registeredResult = $registeredStmt->get_result();
        $alreadyRegistered = $registeredResult && $registeredResult->num_rows > 0;
        $registeredStmt->close();

        $capacityStmt = $conn->prepare("
            SELECT c.capacity, COUNT(r.course_id) AS enrolled
            FROM courses c
            LEFT JOIN registrations r ON r.course_id = c.id
            WHERE c.id = ?
            GROUP BY c.id, c.capacity
        ");
        $capacityStmt->bind_param("i", $courseId);
        $capacityStmt->execute();
        $courseCapacity = $capacityStmt->get_result()->fetch_assoc();
        $capacityStmt->close();

        $missingPrereqStmt = $conn->prepare("
            SELECT cp.prerequisite_course_id
            FROM course_prerequisites cp
            LEFT JOIN completed_courses cc
                ON cc.course_id = cp.prerequisite_course_id
                AND cc.student_id = ?
                AND cc.completion_status = 'passed'
            WHERE cp.course_id = ?
            AND cc.course_id IS NULL
            LIMIT 1
        ");
        $missingPrereqStmt->bind_param("ii", $studentId, $courseId);
        $missingPrereqStmt->execute();
        $missingPrereqResult = $missingPrereqStmt->get_result();
        $hasMissingPrerequisite = $missingPrereqResult && $missingPrereqResult->num_rows > 0;
        $missingPrereqStmt->close();

        if ($alreadyCompleted) {
            $message = "You already completed this course successfully.";
            $messageType = "error";
        } elseif ($alreadyRegistered) {
            $message = "You are already registered in this course.";
            $messageType = "error";
        } elseif (!$courseCapacity) {
            $message = "Course not found.";
            $messageType = "error";
        } elseif ((int)$courseCapacity["enrolled"] >= (int)$courseCapacity["capacity"]) {
            $message = "Course is full.";
            $messageType = "error";
        } elseif ($hasMissingPrerequisite) {
            $message = "You must complete all prerequisites first.";
            $messageType = "error";
        } else {
            $insertStmt = $conn->prepare("INSERT INTO registrations (student_id, course_id) VALUES (?, ?)");
            $insertStmt->bind_param("ii", $studentId, $courseId);
            $insertStmt->execute();

            header("Location: courses.php?message=registered");
            exit;
        }
    }
}

if (isset($_GET["message"]) && $_GET["message"] === "registered") {
    $message = "Course registered successfully.";
    $messageType = "success";
}

$coursesSql = "
SELECT
    c.id,
    c.course_code,
    c.title,
    c.description,
    c.capacity,
    COUNT(DISTINCT r.student_id) AS enrolled,
    MAX(CASE WHEN sr.course_id IS NULL THEN 0 ELSE 1 END) AS is_registered,
    MAX(CASE WHEN cc.course_id IS NULL THEN 0 ELSE 1 END) AS is_completed,
    GROUP_CONCAT(DISTINCT CONCAT(p.course_code, ' - ', p.title) ORDER BY p.course_code SEPARATOR ', ') AS prerequisites
FROM courses c
LEFT JOIN registrations r ON r.course_id = c.id
LEFT JOIN registrations sr
    ON sr.course_id = c.id
    AND sr.student_id = ?
LEFT JOIN completed_courses cc
    ON cc.course_id = c.id
    AND cc.student_id = ?
    AND cc.completion_status = 'passed'
LEFT JOIN course_prerequisites cp ON cp.course_id = c.id
LEFT JOIN courses p ON p.id = cp.prerequisite_course_id
GROUP BY c.id, c.course_code, c.title, c.description, c.capacity
ORDER BY c.course_code
";
$coursesStmt = $conn->prepare($coursesSql);
$coursesStmt->bind_param("ii", $studentId, $studentId);
$coursesStmt->execute();
$courses = $coursesStmt->get_result()->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Browse Courses</title>
    <link rel="stylesheet" href="../css/courses.css?v=<?php echo filemtime("../css/courses.css"); ?>">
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
            <li><a class="active" href="courses.php">Browse Courses</a></li>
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
            <h1>Browse Courses</h1>
            <p>Search courses and register for available courses.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="notice <?php echo e($messageType); ?>">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <div class="search-box">
            <input type="text" id="courseSearch" placeholder="Search by course code or title">
        </div>

        <div class="courses">
            <?php if (empty($courses)): ?>
                <div class="course-card">
                    <h3>No courses found.</h3>
                </div>
            <?php else: ?>
                <?php foreach ($courses as $course): ?>
                    <?php
                        $seats = (int)$course["capacity"] - (int)$course["enrolled"];
                        $isRegistered = (int)$course["is_registered"] === 1;
                        $isCompleted = (int)$course["is_completed"] === 1;
                    ?>
                    <div class="course-card">
                        <h2><?php echo e($course["course_code"]); ?></h2>
                        <h3><?php echo e($course["title"]); ?></h3>
                        <p><?php echo e($course["description"]); ?></p>
                        <p><b>Seats:</b> <?php echo e(max(0, $seats)); ?> available</p>
                        <p><b>Prerequisite:</b> <?php echo e($course["prerequisites"] ?: "None"); ?></p>

                        <?php if ($isCompleted): ?>
                            <button class="registered" type="button" disabled>Completed</button>
                        <?php elseif ($isRegistered): ?>
                            <button class="registered" type="button" disabled>Registered</button>
                        <?php elseif ($seats <= 0): ?>
                            <button class="full" type="button" disabled>Full</button>
                        <?php else: ?>
                            <form action="" method="post">
                                <input type="hidden" name="course_id" value="<?php echo e($course["id"]); ?>">
                                <button type="submit">Register</button>
                            </form>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>

    </div>

</section>

<script src="../js/app.js"></script>
<?php if ($message !== ""): ?>
    <script>
        alert("<?php echo e($message); ?>");
    </script>
<?php endif; ?>
</body>
</html>
