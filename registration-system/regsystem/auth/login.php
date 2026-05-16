<?php

session_start();

require_once "../config/database.php";

$error = "";
$selectedRole = "student";
$email = "";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $email = isset($_POST["email"]) ? trim($_POST["email"]) : "";
    $password = isset($_POST["password"]) ? trim($_POST["password"]) : "";
    $selectedRole = isset($_POST["role"]) && $_POST["role"] === "admin" ? "admin" : "student";

    if ($email === "" || $password === "") {
        $error = "Please fill all fields";
    } else {
        $table = $selectedRole === "admin" ? "admins" : "students";

        $sql = "SELECT * FROM $table WHERE email = ? LIMIT 1";
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("s", $email);
        $stmt->execute();

        $result = $stmt->get_result();
        $user = $result ? $result->fetch_assoc() : null;

        if (!$user) {
            $error = "User not found";
        } else {
            $storedPassword = $user["password"];
            $passwordMatches = password_verify($password, $storedPassword) || $password === $storedPassword;

            if (!$passwordMatches) {
                $error = "Wrong password";
            } else {
                $_SESSION["user_id"] = $user["id"];
                $_SESSION["user_role"] = $selectedRole;
                $_SESSION["user_name"] = $user["name"];

                if ($selectedRole === "admin") {
                    header("Location: ../registration-system/admin/dashboard.php");
                } else {
                    header("Location: ../registration-system/student/dashboard.php");
                }
                exit;
            }
        }
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Registration System</title>

    <link rel="stylesheet" href="../registration-system/css/login.css?v=<?php echo filemtime("../registration-system/css/login.css"); ?>">
</head>
<body>

    <section class="login-page">

        <div class="info-box">
            <img src="../registration-system/images/logo_ppu.jpg" alt="PPU Logo">

            <h1>PPU Registration System</h1>

            <p>Student Course Registration System</p>
        </div>

        <form class="login-form" id="loginForm" action="" method="post">

            <h2>Login</h2>

            <input class="role-input" type="hidden" name="role" id="role" value="<?php echo htmlspecialchars($selectedRole); ?>">

            <div class="role-box">
                <button type="button" class="role-btn <?php echo $selectedRole === "student" ? "active" : ""; ?>" id="studentBtn">
                    Student
                </button>

                <button type="button" class="role-btn <?php echo $selectedRole === "admin" ? "active" : ""; ?>" id="adminBtn">
                    Admin
                </button>
            </div>

            <label id="userLabel"><?php echo $selectedRole === "admin" ? "Admin Email" : "Student Email"; ?></label>

            <input
                class="form-input"
                type="text"
                id="email"
                name="email"
                value="<?php echo htmlspecialchars($email); ?>"
                placeholder="<?php echo $selectedRole === "admin" ? "Enter admin Email" : "Enter student Email"; ?>"
            >

            <label>Password</label>

            <input class="form-input" type="password" id="password" name="password" placeholder="Enter password">

            <p class="error" id="errorMsg" <?php echo $error !== "" ? 'style="display:block;"' : ""; ?>>
                <?php echo htmlspecialchars($error); ?>
            </p>

            <button type="submit" class="login-btn">
                Login
            </button>

        </form>

    </section>

    <script>
        const roleInput = document.querySelector("#role");
        const studentBtn = document.querySelector("#studentBtn");
        const adminBtn = document.querySelector("#adminBtn");
        const userLabel = document.querySelector("#userLabel");
        const emailInput = document.querySelector("#email");
        const errorMsg = document.querySelector("#errorMsg");

        studentBtn.addEventListener("click", function () {
            roleInput.value = "student";
            studentBtn.classList.add("active");
            adminBtn.classList.remove("active");
            userLabel.innerHTML = "Student Email";
            emailInput.placeholder = "Enter student Email";
            errorMsg.style.display = "none";
        });

        adminBtn.addEventListener("click", function () {
            roleInput.value = "admin";
            adminBtn.classList.add("active");
            studentBtn.classList.remove("active");
            userLabel.innerHTML = "Admin Email";
            emailInput.placeholder = "Enter admin Email";
            errorMsg.style.display = "none";
        });
    </script>

</body>
</html>
