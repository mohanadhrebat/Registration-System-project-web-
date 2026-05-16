<?php

require_once "../../middleware/admin_only.php";
require_once "../../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$adminName = $_SESSION["user_name"] ?? "Admin";
$message = "";
$messageType = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $action = $_POST["action"] ?? "";
    $courseId = (int)($_POST["course_id"] ?? 0);
    $prerequisiteCourseId = (int)($_POST["prerequisite_course_id"] ?? 0);

    if ($action === "add") {
        if ($courseId <= 0 || $prerequisiteCourseId <= 0) {
            $message = "Please select both course and prerequisite course.";
            $messageType = "error";
        } elseif ($courseId === $prerequisiteCourseId) {
            $message = "Course cannot be a prerequisite for itself.";
            $messageType = "error";
        } else {
            $checkSql = "
            SELECT *
            FROM course_prerequisites
            WHERE course_id = ?
            AND prerequisite_course_id = ?
            ";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("ii", $courseId, $prerequisiteCourseId);
            $checkStmt->execute();
            $existingPrerequisite = $checkStmt->get_result();

            if ($existingPrerequisite && $existingPrerequisite->num_rows > 0) {
                $message = "Prerequisite already exists.";
                $messageType = "error";
            } else {
                $insertSql = "
                INSERT INTO course_prerequisites (course_id, prerequisite_course_id)
                VALUES (?, ?)
                ";
                $insertStmt = $conn->prepare($insertSql);
                $insertStmt->bind_param("ii", $courseId, $prerequisiteCourseId);
                $insertStmt->execute();

                header("Location: manage-prerequisites.php?message=created");
                exit;
            }
        }
    }

    if ($action === "delete") {
        if ($courseId <= 0 || $prerequisiteCourseId <= 0) {
            $message = "Invalid prerequisite selected.";
            $messageType = "error";
        } else {
            $deleteSql = "
            DELETE FROM course_prerequisites
            WHERE course_id = ?
            AND prerequisite_course_id = ?
            ";
            $deleteStmt = $conn->prepare($deleteSql);
            $deleteStmt->bind_param("ii", $courseId, $prerequisiteCourseId);
            $deleteStmt->execute();

            header("Location: manage-prerequisites.php?message=deleted");
            exit;
        }
    }
}

if (isset($_GET["message"])) {
    if ($_GET["message"] === "created") {
        $message = "Prerequisite added successfully.";
        $messageType = "success";
    }

    if ($_GET["message"] === "deleted") {
        $message = "Prerequisite deleted successfully.";
        $messageType = "success";
    }
}

$coursesSql = "
SELECT id, course_code, title
FROM courses
ORDER BY course_code
";
$courses = $conn->query($coursesSql)->fetch_all(MYSQLI_ASSOC);

$prerequisitesSql = "
SELECT
    cp.course_id,
    cp.prerequisite_course_id,
    c.course_code AS course_code,
    c.title AS course_title,
    p.course_code AS prerequisite_code,
    p.title AS prerequisite_title
FROM course_prerequisites cp
INNER JOIN courses c ON c.id = cp.course_id
INNER JOIN courses p ON p.id = cp.prerequisite_course_id
ORDER BY c.course_code, p.course_code
";
$prerequisites = $conn->query($prerequisitesSql)->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Prerequisites</title>
    <link rel="stylesheet" href="../css/manage-prerequisites.css?v=<?php echo filemtime("../css/manage-prerequisites.css"); ?>">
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
            <li><a class="active" href="manage-prerequisites.php">Manage Prerequisites</a></li>
            <li><a href="students-overview.php">Students Overview</a></li>
        </ul>

        <div class="admin-info">
            <h3><?php echo e($adminName); ?></h3>
            <p>System Administrator</p>
            <a href="../../auth/logout.php"><button type="button">Logout</button></a>
        </div>
    </div>

    <div class="content">

        <div class="header">
            <h1>Manage Prerequisites</h1>
            <p>Choose a course and set the required courses before registration.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="notice <?php echo e($messageType); ?>">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <div class="note">
            Select a course, then choose its prerequisite course and add it to the table.
        </div>

        <div class="boxes">

            <div class="box prerequisite-create">
                <h2 class="section-title">Add Prerequisite</h2>

                <form class="prerequisite-create-form" action="" method="post">
                    <input type="hidden" name="action" value="add">

                    <label class="prerequisite-create-label">Course</label>
                    <select class="prerequisite-create-select" name="course_id" id="mainCourse">
                        <option value="">Select Course</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo e($course["id"]); ?>">
                                <?php echo e($course["course_code"]); ?> - <?php echo e($course["title"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <label class="prerequisite-create-label">Prerequisite Course</label>
                    <select class="prerequisite-create-select" name="prerequisite_course_id" id="preCourse">
                        <option value="">Select Prerequisite</option>
                        <?php foreach ($courses as $course): ?>
                            <option value="<?php echo e($course["id"]); ?>">
                                <?php echo e($course["course_code"]); ?> - <?php echo e($course["title"]); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>

                    <button class="prerequisite-create-submit" type="submit">Add Prerequisite</button>
                </form>
            </div>

            <div class="box">
                <h2 class="section-title">Current Relationships</h2>

                <table class="prerequisites-table">
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Requires</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody id="prereqTable">
                        <?php if (empty($prerequisites)): ?>
                            <tr>
                                <td colspan="3">No prerequisites found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($prerequisites as $prerequisite): ?>
                                <tr>
                                    <td>
                                        <?php echo e($prerequisite["course_code"]); ?> -
                                        <?php echo e($prerequisite["course_title"]); ?>
                                    </td>
                                    <td>
                                        <?php echo e($prerequisite["prerequisite_code"]); ?> -
                                        <?php echo e($prerequisite["prerequisite_title"]); ?>
                                    </td>
                                    <td>
                                        <form class="prerequisite-delete-form" action="" method="post" onsubmit="return confirm('Are you sure you want to delete this prerequisite?');">
                                            <input type="hidden" name="action" value="delete">
                                            <input type="hidden" name="course_id" value="<?php echo e($prerequisite["course_id"]); ?>">
                                            <input type="hidden" name="prerequisite_course_id" value="<?php echo e($prerequisite["prerequisite_course_id"]); ?>">
                                            <button class="prerequisite-delete-button" type="submit">Delete</button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

    </div>

</section>

<script src="../js/app.js"></script>
</body>
</html>
