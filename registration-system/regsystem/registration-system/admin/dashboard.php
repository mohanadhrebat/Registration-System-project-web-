<?php

require_once "../../middleware/admin_only.php";
require_once "../../config/database.php";

function e($value) {
    return htmlspecialchars((string)$value, ENT_QUOTES, "UTF-8");
}

$adminName = $_SESSION["user_name"] ?? "Admin";

$totalCourses = (int)$conn->query("SELECT COUNT(*) AS total FROM courses")->fetch_assoc()["total"];
$totalStudents = (int)$conn->query("SELECT COUNT(*) AS total FROM students")->fetch_assoc()["total"];
$totalRegistrations = (int)$conn->query("SELECT COUNT(*) AS total FROM registrations")->fetch_assoc()["total"];

$fullCoursesSql = "
SELECT COUNT(*) AS total
FROM courses c
LEFT JOIN registrations r ON r.course_id = c.id
GROUP BY c.id, c.capacity
HAVING COUNT(r.id) >= c.capacity
";
$fullCoursesResult = $conn->query($fullCoursesSql);
$fullCourses = $fullCoursesResult ? $fullCoursesResult->num_rows : 0;

$coursesCapacitySql = "
SELECT c.course_code, c.title, c.capacity, COUNT(r.id) AS enrolled
FROM courses c
LEFT JOIN registrations r ON r.course_id = c.id
GROUP BY c.id, c.course_code, c.title, c.capacity
ORDER BY c.course_code
LIMIT 5
";
$coursesCapacity = $conn->query($coursesCapacitySql)->fetch_all(MYSQLI_ASSOC);

$studentsSql = "
SELECT s.id, s.name, s.email,
COUNT(DISTINCT r.course_id) AS registered_count,
COUNT(DISTINCT cc.course_id) AS completed_count
FROM students s
LEFT JOIN registrations r ON r.student_id = s.id
LEFT JOIN completed_courses cc
    ON cc.student_id = s.id
    AND cc.completion_status = 'passed'
GROUP BY s.id, s.name, s.email
ORDER BY s.id DESC
LIMIT 5
";
$students = $conn->query($studentsSql)->fetch_all(MYSQLI_ASSOC);

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>
    <link rel="stylesheet" href="../css/dashboard_admin.css?v=<?php echo filemtime("../css/dashboard_admin.css"); ?>">
</head>
<body>

<section class="page">

    <div class="sidebar" id="sidebar">
        <div class="logo">
            <h2>PPU Registration</h2>
            <p>Admin Panel</p>
        </div>

        <ul>
            <li><a class="active" href="dashboard.php">Dashboard</a></li>
            <li><a href="manage-courses.php">Manage Courses</a></li>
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
            <h1>Admin Dashboard</h1>
            <p>System overview for courses, students and registrations.</p>
        </div>

        <div class="cards">
            <div class="card">
                <h3>Total Courses</h3>
                <p id="adminCourses"><?php echo e($totalCourses); ?></p>
            </div>

            <div class="card">
                <h3>Total Students</h3>
                <p id="adminStudents"><?php echo e($totalStudents); ?></p>
            </div>

            <div class="card">
                <h3>Total Registrations</h3>
                <p id="adminRegistrations"><?php echo e($totalRegistrations); ?></p>
            </div>

            <div class="card">
                <h3>Full Courses</h3>
                <p id="adminFullCourses"><?php echo e($fullCourses); ?></p>
            </div>
        </div>

        <div class="tables">

            <div class="box">
                <div class="box-title">
                    <h2>Courses Capacity</h2>
                    <a href="manage-courses.php">Manage</a>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Enrolled</th>
                            <th>Status</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($coursesCapacity)): ?>
                            <tr>
                                <td colspan="3">No courses found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($coursesCapacity as $course): ?>
                                <?php
                                    $capacity = (int)$course["capacity"];
                                    $enrolled = (int)$course["enrolled"];
                                    $statusClass = "available";
                                    $statusText = "Available";

                                    if ($capacity > 0 && $enrolled >= $capacity) {
                                        $statusClass = "full";
                                        $statusText = "Full";
                                    } elseif ($capacity > 0 && $enrolled >= ($capacity * 0.8)) {
                                        $statusClass = "near";
                                        $statusText = "Nearly Full";
                                    }
                                ?>
                                <tr>
                                    <td><?php echo e($course["course_code"]); ?> - <?php echo e($course["title"]); ?></td>
                                    <td><?php echo e($enrolled); ?> / <?php echo e($capacity); ?></td>
                                    <td><span class="<?php echo e($statusClass); ?>"><?php echo e($statusText); ?></span></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <div class="box">
                <div class="box-title">
                    <h2>Registrations Per Course</h2>
                </div>

                <table>
                    <thead>
                        <tr>
                            <th>Course</th>
                            <th>Students</th>
                            <th>Fill Rate</th>
                        </tr>
                    </thead>

                    <tbody>
                        <?php if (empty($coursesCapacity)): ?>
                            <tr>
                                <td colspan="3">No registration data found.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($coursesCapacity as $course): ?>
                                <?php
                                    $capacity = (int)$course["capacity"];
                                    $enrolled = (int)$course["enrolled"];
                                    $fillRate = $capacity > 0 ? round(($enrolled / $capacity) * 100) : 0;
                                ?>
                                <tr>
                                    <td><?php echo e($course["course_code"]); ?></td>
                                    <td><?php echo e($enrolled); ?></td>
                                    <td><?php echo e($fillRate); ?>%</td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

        </div>

        <div class="box students-box">
            <div class="box-title">
                <h2>Recent Student Activity</h2>
                <a href="students-overview.php">View All</a>
            </div>

            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Number</th>
                        <th>Email</th>
                        <th>Registered</th>
                        <th>Completed</th>
                    </tr>
                </thead>

                <tbody>
                    <?php if (empty($students)): ?>
                        <tr>
                            <td colspan="5">No students found.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($students as $student): ?>
                            <tr>
                                <td><?php echo e($student["name"]); ?></td>
                                <td><?php echo e($student["id"]); ?></td>
                                <td><?php echo e($student["email"]); ?></td>
                                <td><?php echo e($student["registered_count"]); ?> Courses</td>
                                <td><?php echo e($student["completed_count"]); ?> Done</td>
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
