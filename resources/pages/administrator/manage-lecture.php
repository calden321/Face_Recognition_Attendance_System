<?php

if (isset($_POST["addLecture"])) {
    // Securely handle input
    $firstName = htmlspecialchars(trim($_POST["firstName"]));
    $lastName = htmlspecialchars(trim($_POST["lastName"]));
    $email = filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL);
    $phoneNumber = htmlspecialchars(trim($_POST["phoneNumber"]));
    $faculty = htmlspecialchars(trim($_POST["faculty"]));
    $dateRegistered = date("Y-m-d");
    $password = $_POST['password'];

    // Validate dut4life.ac.za email domain
    $isValidDomain = false;
    if ($email) {
        $domain = substr(strrchr($email, "@"), 1);
        $isValidDomain = (strtolower($domain) === 'dut4life.ac.za');
    }

    if ($email && $firstName && $lastName && $phoneNumber && $faculty && $isValidDomain) {
        try {
            // Check if lecture already exists
            $query = $pdo->prepare("SELECT * FROM tbllecture WHERE emailAddress = :email");
            $query->bindParam(':email', $email);
            $query->execute();

            if ($query->rowCount() > 0) {
                $_SESSION['message'] = "Lecture Already Exists";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT); // Secure password hashing
                
                // Insert new lecture
                $query = $pdo->prepare("INSERT INTO tbllecture 
                    (firstName, lastName, emailAddress, password, phoneNo, facultyCode, dateCreated) 
                    VALUES (:firstName, :lastName, :email, :password, :phoneNumber, :faculty, :dateCreated)");
                $query->bindParam(':firstName', $firstName);
                $query->bindParam(':lastName', $lastName);
                $query->bindParam(':email', $email);
                $query->bindParam(':password', $hashedPassword);
                $query->bindParam(':phoneNumber', $phoneNumber);
                $query->bindParam(':faculty', $faculty);
                $query->bindParam(':dateCreated', $dateRegistered);

                $query->execute();

                $_SESSION['message'] = "Lecture Added Successfully";
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error: " . $e->getMessage();
        }
    } else {
        if (!$isValidDomain && $email) {
            $_SESSION['message'] = "Invalid email domain. Only dut4life.ac.za emails are allowed.";
        } else {
            $_SESSION['message'] = "Invalid input. Please check your data.";
        }
    }
}

?>



<!DOCTYPE html>
<html lang="en">

<head>
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="resources/images/logo/attnlg.png" rel="icon">

    <title>AMS - Dashboard</title>
    <link rel="stylesheet" href="resources/assets/css/admin_styles.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.2.0/remixicon.css" rel="stylesheet">

</head>

<body>
    <?php include "Includes/topbar.php"; ?>

    <section class=main>


        <div class="main--content">
            <div id="overlay"></div>
            <?php showMessage() ?>
            <div class="table-container">
                <div class="title" id="showButton">
                    <h2 class="section--title">Lecturers</h2>
                    <button class="add"><i class="ri-add-line"></i>Add lecture</button>
                </div>
                <div class="table">
                    <table>
                        <thead>
                            <tr>
                                <th>Name</th>
                                <th>Email Address</th>
                                <th>Phone No</th>
                                <th>Faculty</th>
                                <th>Date Registered</th>
                                <th>Settings</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <?php
                                $sql = "SELECT * FROM tbllecture";
                                $result = fetch($sql);
                                if ($result) {
                                    foreach ($result as $row) {
                                        echo "<tr id='rowlecture{$row["Id"]}'>";
                                        echo "<td>" . $row["firstName"] . "</td>";
                                        echo "<td>" . $row["emailAddress"] . "</td>";
                                        echo "<td>" . $row["phoneNo"] . "</td>";
                                        echo "<td>" . $row["facultyCode"] . "</td>";
                                        echo "<td>" . $row["dateCreated"] . "</td>";
                                       echo "<td>
        <span><i class='ri-edit-line edit' data-id='{$row["Id"]}' data-name='lecture' data-entity='lecture' style='margin-right: 10px; cursor: pointer;'></i></span>
        <span><i class='ri-delete-bin-line delete' data-id='{$row["Id"]}' data-name='lecture'></i></span>
      </td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='6'>No records found</td></tr>";
                                }

                                ?>

                        </tbody>
                    </table>
                </div>
            </div>
            <div class="formDiv--" id="form" style="display:none; ">
                <form method="POST" action="" name="addLecture" enctype="multipart/form-data" id="lectureForm">
                    <div style="display:flex; justify-content:space-around;">
                        <div class="form-title">
                            <p>Add Lecturer</p>
                        </div>
                        <div>
                            <span class="close">&times;</span>
                        </div>
                    </div>
                    <input type="text" name="firstName" placeholder="First Name" required>
                    <input type="text" name="lastName" placeholder="Last Name" required>
                    <input type="email" name="email" id="email" placeholder="Email Address (must be @dut4life.ac.za)" required>
                    <div id="emailError" style="color: red; display: none; font-size: 12px; margin-top: -10px; margin-bottom: 10px;">
                        Only @dut4life.ac.za emails are allowed
                    </div>
                    <input type="text" name="phoneNumber" placeholder="Phone Number" required>
                    <input type="password" name="password" placeholder="**********" required>

                  <select required name="faculty">
                                <option value="" selected>Select Faculty</option>
                                <option value="FICT">Faculty of Information & Communication Technology</option>
                            </select>
                    <input type="submit" class="submit" value="Save Lecture" name="addLecture" id="submitBtn">
                </form>
            </div>



    </section>

    <?php js_asset(["admin_functions", "active_link", "delete_request", "script"]) ?>

    <script>
        // Client-side email validation
        document.getElementById('email').addEventListener('blur', validateEmail);
        document.getElementById('lectureForm').addEventListener('submit', validateForm);

        function validateEmail() {
            const email = document.getElementById('email').value;
            const emailError = document.getElementById('emailError');
            const submitBtn = document.getElementById('submitBtn');
            
            if (email) {
                const domain = email.substring(email.lastIndexOf('@') + 1);
                if (domain.toLowerCase() !== 'dut4life.ac.za') {
                    emailError.style.display = 'block';
                    submitBtn.disabled = true;
                    return false;
                } else {
                    emailError.style.display = 'none';
                    submitBtn.disabled = false;
                    return true;
                }
            }
            emailError.style.display = 'none';
            submitBtn.disabled = false;
            return true;
        }

        function validateForm(event) {
            if (!validateEmail()) {
                event.preventDefault();
                alert('Please use a valid @dut4life.ac.za email address');
                return false;
            }
            return true;
        }
    </script>

</body>

</html>