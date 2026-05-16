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

    if ($action === "add") {
        $courseCode = trim($_POST["course_code"] ?? "");
        $title = trim($_POST["title"] ?? "");
        $description = trim($_POST["description"] ?? "");
        $capacity = trim($_POST["capacity"] ?? "");

        if ($courseCode === "" || $title === "" || $capacity === "") {
            $message = "Course code, title, and capacity are required.";
            $messageType = "error";
        } elseif (!is_numeric($capacity) || (int)$capacity < 1) {
            $message = "Capacity must be a positive number.";
            $messageType = "error";
        } else {
            $checkSql = "SELECT id FROM courses WHERE course_code = ? LIMIT 1";
            $checkStmt = $conn->prepare($checkSql);
            $checkStmt->bind_param("s", $courseCode);
            $checkStmt->execute();
            $existingCourse = $checkStmt->get_result();

            if ($existingCourse && $existingCourse->num_rows > 0) {
                $message = "Course code already exists.";
                $messageType = "error";
            } else {
                $capacityValue = (int)$capacity;
                $insertSql = "
                INSERT INTO courses (course_code, title, description, capacity, created_at)
                VALUES (?, ?, ?, ?, NOW())
                ";
                $insertStmt = $conn->prepare($insertSql);
                $insertStmt->bind_param("sssi", $courseCode, $title, $description, $capacityValue);
                $insertStmt->execute();

                header("Location: manage-courses.php?message=created");
                exit;
            }
        }
    }

    if ($action === "delete") {
        $courseId = (int)($_POST["course_id"] ?? 0);

        if ($courseId <= 0) {
            $message = "Invalid course selected.";
            $messageType = "error";
        } else {
            try {
                $deleteSql = "DELETE FROM courses WHERE id = ?";
                $deleteStmt = $conn->prepare($deleteSql);
                $deleteStmt->bind_param("i", $courseId);
                $deleteStmt->execute();

                header("Location: manage-courses.php?message=deleted");
                exit;
            } catch (mysqli_sql_exception $exception) {
                $message = "This course cannot be deleted because it has related records.";
                $messageType = "error";
            }
        }
    }
}

if (isset($_GET["message"])) {
    if ($_GET["message"] === "created") {
        $message = "Course added successfully.";
        $messageType = "success";
    }

    if ($_GET["message"] === "deleted") {
        $message = "Course deleted successfully.";
        $messageType = "success";
    }
}

$coursesSql = "
SELECT c.id, c.course_code, c.title, c.description, c.capacity, COUNT(r.id) AS enrolled
FROM courses c
LEFT JOIN registrations r ON r.course_id = c.id
GROUP BY c.id, c.course_code, c.title, c.description, c.capacity
ORDER BY c.course_code
";
$courses = $conn->query($coursesSql)->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Courses</title>
    <link rel="stylesheet" href="../css/manage-courses.css?v=<?php echo filemtime("../css/manage-courses.css"); ?>">
</head>
<body>

<section class="page">

    <div class="sidebar" id="#sidebar">
        <div class="logo">
            <h2>PPU Registration</h2>
            <p>Admin Panel</p>
        </div>

        <ul>
            <li><a href="dashboard.php">Dashboard</a></li>
            <li><a class="active" href="manage-courses.php">Manage Courses</a></li>
            <li><a href="manage-prerequisites.php">Manage Prerequisites</a></li>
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
            <h1>Manage Courses</h1>
            <p>Add or delete courses from the system.</p>
        </div>

        <?php if ($message !== ""): ?>
            <div class="notice <?php echo e($messageType); ?>">
                <?php echo e($message); ?>
            </div>
        <?php endif; ?>

        <div class="box course-create">
            <h2 class="section-title">Add New Course</h2>

            <form class="course-create-form" action="" method="post">
                <input type="hidden" name="action" value="add">
                <input class="course-create-input" type="text" name="course_code" id="courseCode" placeholder="Course Code">
                <input class="course-create-input" type="text" name="title" id="courseTitle" placeholder="Course Title">
                <input class="course-create-input" type="text" name="description" id="courseDescription" placeholder="Description">
                <input class="course-create-input" type="number" name="capacity" id="courseCapacity" placeholder="Capacity" min="1">

                <button class="course-create-submit" type="submit">Add Course</button>
            </form>
        </div>

        <div class="box search-box">
            <input class="course-search-input" type="text" id="manageCourseSearch" placeholder="Search course">
        </div>

        <div class="box">
            <div class="box-title">
                <h2>Courses List</h2>
            </div>

            <table class="courses-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Title</th>
                        <th>Description</th>
                        <th>Capacity</th>
                        <th>Enrolled</th>
                        <th>Action</th>
                    </tr>
                </thead>

                <tbody id="manageCoursesTable">
                    <?php if (empty($courses)): ?>
                        <tr>
                            <td colspan="6">No courses found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($courses as $course): ?>
                            <tr>
                                <td><?php echo e($course["course_code"]); ?></td>
                                <td><?php echo e($course["title"]); ?></td>
                                <td><?php echo e($course["description"]); ?></td>
                                <td><?php echo e($course["capacity"]); ?></td>
                                <td><?php echo e($course["enrolled"]); ?></td>
                                <td>
                                    <form class="course-delete-form" action="" method="post" onsubmit="return confirm('Are you sure you want to delete this course?');">
                                        <input type="hidden" name="action" value="delete">
                                        <input type="hidden" name="course_id" value="<?php echo e($course["id"]); ?>">
                                        <button class="course-delete-button" type="submit">Delete</button>
                                    </form>
                                </td>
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
