<?php

if (isset($_POST['addStudent'])) {
    $firstName = htmlspecialchars(trim($_POST['firstName']));
    $lastName = htmlspecialchars(trim($_POST['lastName']));
    $email = filter_var(trim($_POST['email']), FILTER_VALIDATE_EMAIL);
    $registrationNumber = htmlspecialchars(trim($_POST['registrationNumber']));
    $courseCode = htmlspecialchars(trim($_POST['course']));
    $faculty = htmlspecialchars(trim($_POST['faculty']));
    $dateRegistered = date("Y-m-d");

    // Validate dut4life.ac.za email domain
    $isValidDomain = false;
    if ($email) {
        $domain = substr(strrchr($email, "@"), 1);
        $isValidDomain = (strtolower($domain) === 'dut4life.ac.za');
    }

    if ($email && $firstName && $lastName && $registrationNumber && $courseCode && $faculty && $isValidDomain) {
        $imageFileNames = []; // Array to hold image file names

        // Process and save images
        $folderPath = "resources/labels/{$registrationNumber}/";
        if (!file_exists($folderPath)) {
            mkdir($folderPath, 0777, true);
        }

        for ($i = 1; $i <= 5; $i++) {
            if (isset($_POST["capturedImage$i"])) {
                $base64Data = explode(',', $_POST["capturedImage$i"])[1];
                $imageData = base64_decode($base64Data);
                $fileName = "{$registrationNumber}_image{$i}.png";
                $labelName = "{$i}.png";
                file_put_contents("{$folderPath}{$labelName}", $imageData);
                $imageFileNames[] = $fileName;
            }
        }

        // Convert image file names to JSON
        $imagesJson = json_encode($imageFileNames);

        // Check for duplicate registration number
        $checkQuery = $pdo->prepare("SELECT COUNT(*) FROM tblstudents WHERE registrationNumber = :registrationNumber");
        $checkQuery->execute([':registrationNumber' => $registrationNumber]);
        $count = $checkQuery->fetchColumn();

        if ($count > 0) {
            $_SESSION['message'] = "Student with the given Registration No: $registrationNumber already exists!";
        } else {
            // Insert new student with images stored as JSON
            $insertQuery = $pdo->prepare("
                INSERT INTO tblstudents 
                (firstName, lastName, email, registrationNumber, faculty, courseCode, studentImage, dateRegistered) 
                VALUES 
                (:firstName, :lastName, :email, :registrationNumber, :faculty, :courseCode, :studentImage, :dateRegistered)
            ");

            $insertQuery->execute([
                ':firstName' => $firstName,
                ':lastName' => $lastName,
                ':email' => $email,
                ':registrationNumber' => $registrationNumber,
                ':faculty' => $faculty,
                ':courseCode' => $courseCode,
                ':studentImage' => $imagesJson, // Store JSON array of image file names
                ':dateRegistered' => $dateRegistered
            ]);

            $_SESSION['message'] = "Student: $registrationNumber added successfully!";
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
    <?php include 'includes/topbar.php'; ?>

    <section class=main>

        <div class="main--content">
            <div id="overlay"></div>
            <?php showMessage(); ?>
            <div class="table-container">

                <div class="title" id="showButton">
                    <h2 class="section--title">Students</h2>
                    <button class="add"><i class="ri-add-line"></i>Add Student</button>
                </div>

                <div class="table">
                    <table>
                        <thead>
                            <tr>
                                <th>Registration No</th>
                                <th>Name</th>
                                <th>Faculty</th>
                                <th>Course</th>
                                <th>Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php
                            $sql = "SELECT * FROM tblstudents";
                            $result = fetch($sql);
                            if ($result) {
                                foreach ($result as $row) {
                                    echo "<tr id='rowstudents{$row["Id"]}'>";
                                    echo "<td>" . $row["registrationNumber"] . "</td>";
                                    echo "<td>" . $row["firstName"] . "</td>";
                                    echo "<td>" . $row["faculty"] . "</td>";
                                    echo "<td>" . $row["courseCode"] . "</td>";
                                    echo "<td>" . $row["email"] . "</td>";
                                    echo "</tr>";
                                }
                            } else {
                               echo "<tr><td colspan='5'>No records found</td></tr>"; // Changed from 6 to 5
                            }

                            ?>

                        </tbody>
                    </table>
                </div>

            </div>
            <div class="formDiv--" id="form" style="display:none;">

                <form method="post" id="studentForm">
                    <div style="display:flex; justify-content:space-around;">
                        <div class="form-title">
                            <p>Add Student</p>
                        </div>
                        <div>
                            <span class="close">&times;</span>
                        </div>
                    </div>
                    <div>
                        <div>
                            <input type="text" name="firstName" placeholder="First Name" required>
                            <input type="text" name="lastName" placeholder="Last Name" required>
                            <input type="email" name="email" id="email" placeholder="Email Address (must be @dut4life.ac.za)" required>
                            <div id="emailError" style="color: red; display: none; font-size: 12px; margin-top: -10px; margin-bottom: 10px;">
                                Only @dut4life.ac.za emails are allowed
                            </div>
                            <input type="text" required id="registrationNumber" name="registrationNumber"
                                placeholder="Registration Number"> <br>
                            <p id="error" style="color: red; display: none;">Invalid characters in registration number.
                            </p>

                            <select required name="faculty">
                                <option value="" selected>Select Faculty</option>
                                <option value="FICT">Faculty of Information & Communication Technology</option>
                            </select>

                            <select required name="course">
                                <option value="" selected>Select Course</option>
                                <option value="BINCT_Y1">BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 1)</option>
                                <option value="BINCT_Y2">BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 2)</option>
                                <option value="BINCT_Y3">BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 3)</option>
                                <option value="DICTAD_Y1">DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 1)</option>
                                <option value="DICTAD_Y2">DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 2)</option>
                                <option value="DICTAD_Y3">DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 3)</option>
                            </select>
                        </div>
                        <div>
                            <div class="form-title-image">
                                <p>Take Student Pictures
                                <p>
                            </div>
                            <div id="open_camera" class="image-box" onclick="takeMultipleImages()">
                                <img src="resources/images/default.png" alt="Default Image">
                            </div>
                            <div id="multiple-images">



                            </div>


                        </div>
                    </div>

                    <input type="submit" class="btn-submit" value="Save Student" name="addStudent" id="submitBtn" />


                </form>
            </div>

    </section>



    <?php js_asset(["admin_functions", "delete_request", "script", "active_link"]) ?>

    <script>
        const registrationNumberInput = document.getElementById('registrationNumber');
        const errorMessage = document.getElementById('error');

        const invalidCharacters = /[\\/:*?"<>|]/g;

        registrationNumberInput.addEventListener('input', () => {
            const originalValue = registrationNumberInput.value;

            const sanitizedValue = originalValue.replace(invalidCharacters, '');

            if (originalValue !== sanitizedValue) {
                errorMessage.style.display = 'inline';
                errorMessage.textContent = 'Invalid characters removed.';
            } else {
                errorMessage.style.display = 'none';
            }

            registrationNumberInput.value = sanitizedValue;
        });

        // Client-side email validation for students
        document.getElementById('email').addEventListener('blur', validateEmail);
        document.getElementById('studentForm').addEventListener('submit', validateForm);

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