
let form = document.querySelector(".login-form");

if(form){

    let role = "student";
    let studentBtn = document.querySelector("#studentBtn");
    let adminBtn = document.querySelector("#adminBtn");
    let userLabel = document.querySelector("#userLabel");
    let username = document.querySelector("#username");
    let password = document.querySelector("#password");
    let errorMsg = document.querySelector("#errorMsg");

    studentBtn.addEventListener("click", function(){
        role = "student";
        studentBtn.classList.add("active");
        adminBtn.classList.remove("active");
        userLabel.innerHTML = "Student Number";
        username.placeholder = "Enter student number";
        errorMsg.style.display = "none";
    });
    adminBtn.addEventListener("click", function(){
        role = "admin";
        adminBtn.classList.add("active");
        studentBtn.classList.remove("active");
        userLabel.innerHTML = "Admin Username";
        username.placeholder = "Enter admin username";
        errorMsg.style.display = "none";
    });
    form.addEventListener("submit", function(e){
        e.preventDefault();
        let userValue = username.value;
        let passValue = password.value;
        if(userValue === "" || passValue === ""){
            errorMsg.innerHTML = "Please fill all fields";
            errorMsg.style.display = "block";
            return;
        }
        if(role === "student"
        && userValue === "2023001"
        && passValue === "pass123"){
            window.location.href = "student/dashboard.php";
        }
        else if(role === "admin"
        && userValue === "admin"
        && passValue === "admin123"){
            window.location.href = "admin/dashboard.php";
        }
        else{
            errorMsg.innerHTML = "Invalid username or password";
            errorMsg.style.display = "block";
        }
    });
}


function logout(){
    window.location.href = "../../auth/logout.php";
}



let courseSearch=document.querySelector("#courseSearch");

if(courseSearch){
    courseSearch.addEventListener("keyup",function(){
        let value=courseSearch.value.toLowerCase();
        let cards=document.querySelectorAll(".course-card");

        cards.forEach(function(card){
            let text=card.innerText.toLowerCase();

            if(text.includes(value)){
                card.style.display="block";
            }
            else{
                card.style.display="none";
            }
        });
    });
}

function registerCourse(btn){
    btn.innerHTML="Registered";
    btn.classList.add("registered");
    btn.disabled=true;
    alert("Course registered successfully");
}


function dropCourse(btn){
    let answer=confirm("Are you sure you want to drop this course?");

    if(answer){
        let row=btn.parentElement.parentElement;
        row.remove();

        alert("Course dropped successfully");
    }
}


function adminLogout(){
    window.location.href="../../auth/logout.php";
}


let courseForm=document.querySelector(".course-form");

if(courseForm){
    courseForm.addEventListener("submit",function(e){
        e.preventDefault();

        let code=document.querySelector("#courseCode").value;
        let title=document.querySelector("#courseTitle").value;
        let description=document.querySelector("#courseDescription").value;
        let capacity=document.querySelector("#courseCapacity").value;

        if(code==="" || title==="" || description==="" || capacity===""){
            alert("Please fill all fields");
            return;
        }

        let table=document.querySelector("#manageCoursesTable");

        table.innerHTML+=`
            <tr>
                <td>${code}</td>
                <td>${title}</td>
                <td>${description}</td>
                <td>${capacity}</td>
                <td>0</td>
                <td><button onclick="deleteCourseRow(this)">Delete</button></td>
            </tr>
        `;

        courseForm.reset();
        alert("Course added successfully");
    });
}

function deleteCourseRow(btn){
    let answer=confirm("Are you sure you want to delete this course?");

    if(answer){
        btn.parentElement.parentElement.remove();
        alert("Course deleted successfully");
    }
}

let manageCourseSearch=document.querySelector("#manageCourseSearch");

if(manageCourseSearch){
    manageCourseSearch.addEventListener("keyup",function(){
        let value=manageCourseSearch.value.toLowerCase();
        let rows=document.querySelectorAll("#manageCoursesTable tr");

        rows.forEach(function(row){
            let text=row.innerText.toLowerCase();

            if(text.includes(value)){
                row.style.display="";
            }
            else{
                row.style.display="none";
            }
        });
    });
}



let prereqForm=document.querySelector(".prereq-form");

if(prereqForm){
    prereqForm.addEventListener("submit",function(e){
        e.preventDefault();

        let mainCourse=document.querySelector("#mainCourse").value;
        let preCourse=document.querySelector("#preCourse").value;

        if(mainCourse==="" || preCourse===""){
            alert("Please select course and prerequisite");
            return;
        }

        if(mainCourse===preCourse){
            alert("Course cannot be prerequisite for itself");
            return;
        }

        let table=document.querySelector("#prereqTable");

        table.innerHTML+=`
            <tr>
                <td>${mainCourse}</td>
                <td>${preCourse}</td>
                <td><button onclick="deletePrereq(this)">Delete</button></td>
            </tr>
        `;

        prereqForm.reset();
        alert("Prerequisite added successfully");
    });
}

function deletePrereq(btn){
    let answer=confirm("Are you sure you want to delete this prerequisite?");

    if(answer){
        btn.parentElement.parentElement.remove();
        alert("Prerequisite deleted successfully");
    }
}


let studentSearch=document.querySelector("#studentSearch");

if(studentSearch){
    studentSearch.addEventListener("keyup",function(){
        let value=studentSearch.value.toLowerCase();
        let rows=document.querySelectorAll("#studentsTable tr");

        rows.forEach(function(row){
            let text=row.innerText.toLowerCase();

            if(text.includes(value)){
                row.style.display="";
            }
            else{
                row.style.display="none";
            }
        });
    });
}


window.registerCourseAjax = function(courseId, btn){
    var xmlhttp;

    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }

    xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
            var response = JSON.parse(xmlhttp.responseText);

            alert(response.message);

            if (response.success == true) {
                btn.innerHTML = "Registered";
                btn.classList.add("registered");
                btn.disabled = true;
            }
        }
    };

    xmlhttp.open("POST", "../../registration/register_course.php", true);
    xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xmlhttp.send("course_id=" + encodeURIComponent(courseId));
};


window.dropCourseAjax = function(courseId, btn){
    var answer = confirm("Are you sure you want to drop this course?");

    if (!answer) {
        return;
    }

    var xmlhttp;

    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }

    xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
            var response = JSON.parse(xmlhttp.responseText);

            alert(response.message);

            if (response.success == true) {
                var row = btn.closest("tr");
                row.remove();

                var totalCourses = document.querySelector("#totalCourses");

                if (totalCourses) {
                    totalCourses.innerHTML = parseInt(totalCourses.innerHTML, 10) - 1;
                }
            }
        }
    };

    xmlhttp.open("POST", "../../registration/drop_course.php", true);
    xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xmlhttp.send("course_id=" + encodeURIComponent(courseId));
};


window.deleteCourseAjax = function(courseId, btn){
    var answer = confirm("Are you sure you want to delete this course?");

    if (!answer) {
        return;
    }

    var xmlhttp;

    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }

    xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
            var response = JSON.parse(xmlhttp.responseText);

            alert(response.message);

            if (response.success == true) {
                var row = btn.closest("tr");
                row.remove();
            }
        }
    };

    xmlhttp.open("POST", "../../courses/delete_courses.php", true);
    xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xmlhttp.send("course_id=" + encodeURIComponent(courseId));
};


window.addCourseAjax = function(form){
    var courseCode = document.querySelector("#courseCode").value;
    var title = document.querySelector("#courseTitle").value;
    var description = document.querySelector("#courseDescription").value;
    var capacity = document.querySelector("#courseCapacity").value;

    var xmlhttp;

    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }

    xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
            var response = JSON.parse(xmlhttp.responseText);

            alert(response.message);

            if (response.success == true) {
                form.reset();
                location.reload();
            }
        }
    };

    xmlhttp.open("POST", "../../courses/add_courses.php", true);
    xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xmlhttp.send(
        "course_code=" + encodeURIComponent(courseCode) +
        "&title=" + encodeURIComponent(title) +
        "&description=" + encodeURIComponent(description) +
        "&capacity=" + encodeURIComponent(capacity)
    );

    return false;
};


window.addPrerequisiteAjax = function(form){
    var courseId = document.querySelector("#mainCourse").value;
    var prerequisiteCourseId = document.querySelector("#preCourse").value;

    var xmlhttp;

    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }

    xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
            var response = JSON.parse(xmlhttp.responseText);

            alert(response.message);

            if (response.success == true) {
                form.reset();
                location.reload();
            }
        }
    };

    xmlhttp.open("POST", "../../courses/add_prerequisties.php", true);
    xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xmlhttp.send(
        "course_id=" + encodeURIComponent(courseId) +
        "&prerequisite_course_id=" + encodeURIComponent(prerequisiteCourseId)
    );

    return false;
};


window.deletePrerequisiteAjax = function(id, btn){
    var answer = confirm("Are you sure you want to delete this prerequisite?");

    if (!answer) {
        return;
    }

    var xmlhttp;

    if (window.XMLHttpRequest) {
        xmlhttp = new XMLHttpRequest();
    } else {
        xmlhttp = new ActiveXObject("Microsoft.XMLHTTP");
    }

    xmlhttp.onreadystatechange = function() {
        if (xmlhttp.readyState == 4 && xmlhttp.status == 200) {
            var response = JSON.parse(xmlhttp.responseText);

            alert(response.message);

            if (response.success == true) {
                var row = btn.closest("tr");
                row.remove();
            }
        }
    };

    xmlhttp.open("POST", "../../courses/delete_prerequisites.php", true);
    xmlhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
    xmlhttp.send("id=" + encodeURIComponent(id));
};
