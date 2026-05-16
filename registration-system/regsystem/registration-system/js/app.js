// LOGIN PAGE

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

// LOGOUT BUTTON IN DASHBOARD STUDENT

function logout(){
    window.location.href = "../../auth/logout.php";
}


// COURSES PAGE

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

// MY COURSES PAGE

function dropCourse(btn){
    let answer=confirm("Are you sure you want to drop this course?");

    if(answer){
        let row=btn.parentElement.parentElement;
        row.remove();

        alert("Course dropped successfully");
    }
}

// ADMIN DASHBOARD

function adminLogout(){
    window.location.href="../../auth/logout.php";
}

// MANAGE COURSES PAGE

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


// MANAGE PREREQUISITES PAGE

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

// STUDENTS OVERVIEW PAGE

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
