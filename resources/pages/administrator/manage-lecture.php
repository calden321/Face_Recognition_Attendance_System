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

    // Validate phone number (exactly 10 digits)
    $isValidPhone = preg_match('/^\d{10}$/', $phoneNumber);
    
    // Validate password (at least 8 characters)
    $isValidPassword = strlen($password) >= 8;

    if ($email && $firstName && $lastName && $phoneNumber && $faculty && $isValidDomain && $isValidPhone && $isValidPassword) {
        try {
            // Check if lecture already exists
            $query = $pdo->prepare("SELECT * FROM tbllecture WHERE emailAddress = :email");
            $query->bindParam(':email', $email);
            $query->execute();

            if ($query->rowCount() > 0) {
                $_SESSION['message'] = "Lecture Already Exists";
            } else {
                $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                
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
        } else if (!$isValidPhone) {
            $_SESSION['message'] = "Invalid phone number. Must be exactly 10 digits.";
        } else if (!$isValidPassword) {
            $_SESSION['message'] = "Invalid password. Must be at least 8 characters long.";
        } else {
            $_SESSION['message'] = "Invalid input. Please check your data.";
        }
    }
}

// Handle update lecture
if (isset($_POST["updateLecture"])) {
    $editId = $_POST["editId"];
    $firstName = htmlspecialchars(trim($_POST["firstName"]));
    $lastName = htmlspecialchars(trim($_POST["lastName"]));
    $email = filter_var(trim($_POST["email"]), FILTER_VALIDATE_EMAIL);
    $phoneNumber = htmlspecialchars(trim($_POST["phoneNumber"]));
    $faculty = htmlspecialchars(trim($_POST["faculty"]));
    $password = $_POST['password'];

    // Validate dut4life.ac.za email domain
    $isValidDomain = false;
    if ($email) {
        $domain = substr(strrchr($email, "@"), 1);
        $isValidDomain = (strtolower($domain) === 'dut4life.ac.za');
    }

    // Validate phone number (exactly 10 digits)
    $isValidPhone = preg_match('/^\d{10}$/', $phoneNumber);
    
    // Validate password (if provided, must be at least 8 characters)
    $isValidPassword = true;
    if (!empty($password)) {
        $isValidPassword = strlen($password) >= 8;
    }

    if ($email && $firstName && $lastName && $phoneNumber && $faculty && $isValidDomain && $isValidPhone && $isValidPassword) {
        try {
            // Check if email already exists for another lecture
            $query = $pdo->prepare("SELECT * FROM tbllecture WHERE emailAddress = :email AND Id != :id");
            $query->bindParam(':email', $email);
            $query->bindParam(':id', $editId);
            $query->execute();

            if ($query->rowCount() > 0) {
                $_SESSION['message'] = "Email address already exists for another lecturer";
            } else {
                if (!empty($password)) {
                    $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
                    $query = $pdo->prepare("UPDATE tbllecture SET firstName = :firstName, lastName = :lastName, emailAddress = :email, password = :password, phoneNo = :phoneNumber, facultyCode = :faculty WHERE Id = :id");
                    $query->bindParam(':password', $hashedPassword);
                } else {
                    $query = $pdo->prepare("UPDATE tbllecture SET firstName = :firstName, lastName = :lastName, emailAddress = :email, phoneNo = :phoneNumber, facultyCode = :faculty WHERE Id = :id");
                }
                
                $query->bindParam(':firstName', $firstName);
                $query->bindParam(':lastName', $lastName);
                $query->bindParam(':email', $email);
                $query->bindParam(':phoneNumber', $phoneNumber);
                $query->bindParam(':faculty', $faculty);
                $query->bindParam(':id', $editId);

                $query->execute();

                $_SESSION['message'] = "Lecture Updated Successfully";
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error: " . $e->getMessage();
        }
    } else {
        if (!$isValidDomain && $email) {
            $_SESSION['message'] = "Invalid email domain. Only dut4life.ac.za emails are allowed.";
        } else if (!$isValidPhone) {
            $_SESSION['message'] = "Invalid phone number. Must be exactly 10 digits.";
        } else if (!$isValidPassword) {
            $_SESSION['message'] = "Invalid password. Must be at least 8 characters long.";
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
    <style>
        .error-message {
            color: #ff0000 !important;
            font-size: 12px;
            margin-top: -10px;
            margin-bottom: 10px;
            display: none;
        }
        .info-message {
            color: #666;
            font-size: 12px;
            margin-top: -10px;
            margin-bottom: 10px;
        }
    </style>
</head>

<body>
    <?php include "Includes/topbar.php"; ?>

    <section class=main>
        <div class="main--content">
            <div id="overlay"></div>
            <?php showMessage() ?>
            <div class="table-container">
                <div class="title">
                    <h2 class="section--title">Lecturers</h2>
                    <button class="add" id="addLectureBtn"><i class="ri-add-line"></i>Add Lecturer</button>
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
                            <?php
                            $sql = "SELECT * FROM tbllecture";
                            $result = fetch($sql);
                            if ($result) {
                                foreach ($result as $row) {
                                    echo "<tr id='rowlecture{$row["Id"]}'>";
                                    echo "<td>" . $row["firstName"] . " " . $row["lastName"] . "</td>";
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
            
            <!-- ADD FORM -->
            <div class="formDiv--" id="addForm" style="display:none;">
                <form method="POST" action="" enctype="multipart/form-data" id="lectureAddForm">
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
                    <input type="email" name="email" placeholder="Email Address (must be @dut4life.ac.za)" required>
                    <div class="error-message" id="addEmailError" style="display: none; color: #ff0000;">Only @dut4life.ac.za emails are allowed</div>
                    <input type="text" name="phoneNumber" placeholder="Phone Number (10 digits)" required>
                    <div class="error-message" id="addPhoneError" style="display: none; color: #ff0000;">Phone number must be exactly 10 digits</div>
                    <input type="password" name="password" placeholder="Password (min 8 characters)" required>
                    <div class="error-message" id="addPasswordError" style="display: none; color: #ff0000;">Password must be at least 8 characters long</div>
                    <select required name="faculty">
                        <option value="">Select Faculty</option>
                        <option value="FICT">Faculty of Information & Communication Technology</option>
                    </select>
                    <input type="submit" class="submit" value="Save Lecturer" name="addLecture">
                </form>
            </div>

            <!-- EDIT FORM -->
            <div class="formDiv--" id="editForm" style="display:none;">
                <form method="POST" action="" enctype="multipart/form-data" id="lectureEditForm">
                    <div style="display:flex; justify-content:space-around;">
                        <div class="form-title">
                            <p>Edit Lecturer</p>
                        </div>
                        <div>
                            <span class="close">&times;</span>
                        </div>
                    </div>
                    <input type="hidden" name="editId" id="editIdField">
                    <input type="text" name="firstName" id="editFirstName" placeholder="First Name" required>
                    <input type="text" name="lastName" id="editLastName" placeholder="Last Name" required>
                    <input type="email" name="email" id="editEmail" placeholder="Email Address (must be @dut4life.ac.za)" required>
                    <div class="error-message" id="editEmailError" style="display: none; color: #ff0000;">Only @dut4life.ac.za emails are allowed</div>
                    <input type="text" name="phoneNumber" id="editPhoneNumber" placeholder="Phone Number (10 digits)" required>
                    <div class="error-message" id="editPhoneError" style="display: none; color: #ff0000;">Phone number must be exactly 10 digits</div>
                    <input type="password" name="password" id="editPassword" placeholder="Password (leave empty to keep current)">
                    <div class="error-message" id="editPasswordError" style="display: none; color: #ff0000;">Password must be at least 8 characters long if provided</div>
                    <div class="info-message" style="color: #666;">Note: Leave password field empty if you don't want to change it</div>
                    <select required name="faculty" id="editFaculty">
                        <option value="">Select Faculty</option>
                        <option value="FICT">Faculty of Information & Communication Technology</option>
                    </select>
                    <input type="submit" class="submit" value="Update Lecturer" name="updateLecture">
                </form>
            </div>
        </div>
    </section>

    <?php js_asset(["admin_functions", "active_link", "delete_request", "script"]) ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const addBtn = document.getElementById('addLectureBtn');
            const addForm = document.getElementById('addForm');
            const editForm = document.getElementById('editForm');
            const overlay = document.getElementById('overlay');
            const closeBtns = document.querySelectorAll('.close');
            
            // Show add form
            addBtn.addEventListener('click', function() {
                addForm.style.display = 'block';
                editForm.style.display = 'none';
                overlay.style.display = 'block';
                resetAddForm();
            });
            
            // Show edit form when edit icon is clicked
            document.body.addEventListener('click', function(e) {
                if (e.target.classList.contains('edit')) {
                    const id = e.target.getAttribute('data-id');
                    const name = e.target.getAttribute('data-name');
                    const entity = e.target.getAttribute('data-entity');
                    
                    // Show edit form, hide add form
                    editForm.style.display = 'block';
                    addForm.style.display = 'none';
                    overlay.style.display = 'block';
                    
                    // Set the edit ID
                    document.getElementById('editIdField').value = id;
                    
                    // Fetch and populate data
                    fetch('/FaceRecognitionAttendanceSystem/resources/pages/administrator/handle_fetch.php', {
                        method: 'POST',
                        headers: {'Content-Type': 'application/json'},
                        body: JSON.stringify({ id: id, name: name })
                    })
                    .then(response => response.json())
                    .then(data => {
                        if (data.success) {
                            document.getElementById('editFirstName').value = data.data.firstName || '';
                            document.getElementById('editLastName').value = data.data.lastName || '';
                            document.getElementById('editEmail').value = data.data.emailAddress || '';
                            document.getElementById('editPhoneNumber').value = data.data.phoneNo || '';
                            document.getElementById('editPassword').value = '';
                            document.getElementById('editFaculty').value = data.data.facultyCode || '';
                        }
                    });
                }
            });
            
            // Close forms
            closeBtns.forEach(function(closeBtn) {
                closeBtn.addEventListener('click', function() {
                    addForm.style.display = 'none';
                    editForm.style.display = 'none';
                    overlay.style.display = 'none';
                });
            });
            
            // Close when clicking overlay
            overlay.addEventListener('click', function() {
                addForm.style.display = 'none';
                editForm.style.display = 'none';
                overlay.style.display = 'none';
            });

            // Reset add form function
            function resetAddForm() {
                document.getElementById('lectureAddForm').reset();
                // Clear error messages
                document.querySelectorAll('#addForm .error-message').forEach(msg => {
                    msg.style.display = 'none';
                });
            }

            // Validation for add form
            const addEmail = document.querySelector('#addForm input[name="email"]');
            const addPhone = document.querySelector('#addForm input[name="phoneNumber"]');
            const addPassword = document.querySelector('#addForm input[name="password"]');
            
            if (addEmail) {
                addEmail.addEventListener('blur', function() {
                    validateAddEmail();
                });
            }
            
            if (addPhone) {
                addPhone.addEventListener('blur', function() {
                    validateAddPhone();
                });
            }
            
            if (addPassword) {
                addPassword.addEventListener('blur', function() {
                    validateAddPassword();
                });
            }

            // Validation for edit form
            const editEmail = document.getElementById('editEmail');
            const editPhone = document.getElementById('editPhoneNumber');
            const editPassword = document.getElementById('editPassword');
            
            if (editEmail) {
                editEmail.addEventListener('blur', function() {
                    validateEditEmail();
                });
            }
            
            if (editPhone) {
                editPhone.addEventListener('blur', function() {
                    validateEditPhone();
                });
            }
            
            if (editPassword) {
                editPassword.addEventListener('blur', function() {
                    validateEditPassword();
                });
            }

            function validateAddEmail() {
                const email = addEmail.value;
                const emailError = document.getElementById('addEmailError');
                
                if (email && !email.endsWith('@dut4life.ac.za')) {
                    emailError.style.display = 'block';
                    emailError.style.color = '#ff0000';
                    return false;
                } else {
                    emailError.style.display = 'none';
                    return true;
                }
            }

            function validateAddPhone() {
                const phone = addPhone.value;
                const phoneError = document.getElementById('addPhoneError');
                
                if (phone && !/^\d{10}$/.test(phone)) {
                    phoneError.style.display = 'block';
                    phoneError.style.color = '#ff0000';
                    return false;
                } else {
                    phoneError.style.display = 'none';
                    return true;
                }
            }

            function validateAddPassword() {
                const password = addPassword.value;
                const passwordError = document.getElementById('addPasswordError');
                
                if (password.length < 8) {
                    passwordError.style.display = 'block';
                    passwordError.style.color = '#ff0000';
                    return false;
                } else {
                    passwordError.style.display = 'none';
                    return true;
                }
            }

            function validateEditEmail() {
                const email = editEmail.value;
                const emailError = document.getElementById('editEmailError');
                
                if (email && !email.endsWith('@dut4life.ac.za')) {
                    emailError.style.display = 'block';
                    emailError.style.color = '#ff0000';
                    return false;
                } else {
                    emailError.style.display = 'none';
                    return true;
                }
            }

            function validateEditPhone() {
                const phone = editPhone.value;
                const phoneError = document.getElementById('editPhoneError');
                
                if (phone && !/^\d{10}$/.test(phone)) {
                    phoneError.style.display = 'block';
                    phoneError.style.color = '#ff0000';
                    return false;
                } else {
                    phoneError.style.display = 'none';
                    return true;
                }
            }

            function validateEditPassword() {
                const password = editPassword.value;
                const passwordError = document.getElementById('editPasswordError');
                
                if (password && password.length < 8) {
                    passwordError.style.display = 'block';
                    passwordError.style.color = '#ff0000';
                    return false;
                } else {
                    passwordError.style.display = 'none';
                    return true;
                }
            }

            // Form submission validation
            document.getElementById('lectureAddForm').addEventListener('submit', function(e) {
                const emailValid = validateAddEmail();
                const phoneValid = validateAddPhone();
                const passwordValid = validateAddPassword();
                
                if (!emailValid || !phoneValid || !passwordValid) {
                    e.preventDefault();
                    alert('Please fix the validation errors before submitting.');
                    return false;
                }
            });

            document.getElementById('lectureEditForm').addEventListener('submit', function(e) {
                const emailValid = validateEditEmail();
                const phoneValid = validateEditPhone();
                const passwordValid = validateEditPassword();
                
                if (!emailValid || !phoneValid || !passwordValid) {
                    e.preventDefault();
                    alert('Please fix the validation errors before submitting.');
                    return false;
                }
            });
        });
    </script>
</body>
</html>