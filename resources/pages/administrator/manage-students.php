<?php

if (isset($_POST['addStudent'])) {

    $firstName = $_POST['firstName'];
    $lastName = $_POST['lastName'];
    $email = $_POST['email'];
    $registrationNumber = $_POST['registrationNumber'];
    $courseCode = $_POST['course'];
    $faculty = $_POST['faculty'];
    $dateRegistered = date("Y-m-d");

    // Validate dut4life.ac.za email domain
    $isValidDomain = false;
    if ($email) {
        $domain = substr(strrchr($email, "@"), 1);
        $isValidDomain = (strtolower($domain) === 'dut4life.ac.za');
    }

    // Validate registration number (exactly 8 digits)
    $isValidRegistration = preg_match('/^\d{8}$/', $registrationNumber);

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
    } else if (!$isValidDomain) {
        $_SESSION['message'] = "Invalid email domain. Only dut4life.ac.za emails are allowed.";
    } else if (!$isValidRegistration) {
        $_SESSION['message'] = "Invalid registration number. Must be exactly 8 digits.";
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
}

// Handle update student
if (isset($_POST["updateStudent"])) {
    $editId = $_POST["editId"];
    $firstName = $_POST['firstName'];
    $lastName = $_POST['lastName'];
    $email = $_POST['email'];
    $registrationNumber = $_POST['registrationNumber'];
    $courseCode = $_POST['course'];
    $faculty = $_POST['faculty'];

    // Validate dut4life.ac.za email domain
    $isValidDomain = false;
    if ($email) {
        $domain = substr(strrchr($email, "@"), 1);
        $isValidDomain = (strtolower($domain) === 'dut4life.ac.za');
    }

    // Validate registration number (exactly 8 digits)
    $isValidRegistration = preg_match('/^\d{8}$/', $registrationNumber);

    if ($isValidDomain && $isValidRegistration) {
        try {
            // Check if registration number already exists for another student
            $query = $pdo->prepare("SELECT * FROM tblstudents WHERE registrationNumber = :registrationNumber AND Id != :id");
            $query->bindParam(':registrationNumber', $registrationNumber);
            $query->bindParam(':id', $editId);
            $query->execute();

            if ($query->rowCount() > 0) {
                $_SESSION['message'] = "Registration number already exists for another student";
            } else {
                // Get the old registration number to handle image folder renaming
                $oldDataQuery = $pdo->prepare("SELECT registrationNumber, studentImage FROM tblstudents WHERE Id = :id");
                $oldDataQuery->bindParam(':id', $editId);
                $oldDataQuery->execute();
                $oldData = $oldDataQuery->fetch(PDO::FETCH_ASSOC);
                $oldRegistrationNumber = $oldData['registrationNumber'];
                
                $imageFileNames = []; // Array to hold updated image file names
                $folderPath = "resources/labels/{$registrationNumber}/";
                
                // If registration number changed, handle folder renaming carefully
                if ($oldRegistrationNumber != $registrationNumber) {
                    $oldFolderPath = "resources/labels/{$oldRegistrationNumber}/";
                    if (file_exists($oldFolderPath)) {
                        // Copy files instead of renaming folder to avoid permission issues
                        if (!file_exists($folderPath)) {
                            mkdir($folderPath, 0777, true);
                        }
                        
                        // Copy all existing images to new folder
                        for ($i = 1; $i <= 5; $i++) {
                            $oldImage = "{$oldFolderPath}{$i}.png";
                            $newImage = "{$folderPath}{$i}.png";
                            if (file_exists($oldImage)) {
                                copy($oldImage, $newImage);
                            }
                        }
                    }
                } else {
                    // Same registration number, use existing folder
                    if (!file_exists($folderPath)) {
                        mkdir($folderPath, 0777, true);
                    }
                }
                
                // Process updated images
                for ($i = 1; $i <= 5; $i++) {
                    if (isset($_POST["editCapturedImage$i"]) && !empty($_POST["editCapturedImage$i"])) {
                        $base64Data = explode(',', $_POST["editCapturedImage$i"])[1];
                        $imageData = base64_decode($base64Data);
                        $fileName = "{$registrationNumber}_image{$i}.png";
                        $labelName = "{$i}.png";
                        file_put_contents("{$folderPath}{$labelName}", $imageData);
                        $imageFileNames[] = $fileName;
                    } else {
                        // Keep existing image if no new image provided
                        $existingImage = "{$i}.png";
                        if (file_exists("{$folderPath}{$existingImage}")) {
                            $imageFileNames[] = "{$registrationNumber}_image{$i}.png";
                        }
                    }
                }
                
                // Convert image file names to JSON
                $imagesJson = json_encode($imageFileNames);
                
                $query = $pdo->prepare("UPDATE tblstudents SET firstName = :firstName, lastName = :lastName, email = :email, registrationNumber = :registrationNumber, faculty = :faculty, courseCode = :courseCode, studentImage = :studentImage WHERE Id = :id");
                
                $query->bindParam(':firstName', $firstName);
                $query->bindParam(':lastName', $lastName);
                $query->bindParam(':email', $email);
                $query->bindParam(':registrationNumber', $registrationNumber);
                $query->bindParam(':faculty', $faculty);
                $query->bindParam(':courseCode', $courseCode);
                $query->bindParam(':studentImage', $imagesJson);
                $query->bindParam(':id', $editId);

                $query->execute();

                $_SESSION['message'] = "Student Updated Successfully";
            }
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error: " . $e->getMessage();
        }
    } else {
        if (!$isValidDomain) {
            $_SESSION['message'] = "Invalid email domain. Only dut4life.ac.za emails are allowed.";
        } else if (!$isValidRegistration) {
            $_SESSION['message'] = "Invalid registration number. Must be exactly 8 digits.";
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
        .image-box {
            position: relative;
            display: inline-block;
            margin: 10px;
        }
        .edit-icon {
            position: absolute;
            bottom: 5px;
            right: 5px;
            background: rgba(0,0,0,0.5);
            color: white;
            padding: 5px;
            border-radius: 50%;
            cursor: pointer;
        }
        .existing-images {
            display: flex;
            flex-wrap: wrap;
            gap: 10px;
            margin-top: 10px;
        }
        .delete {
            cursor: pointer;
        }
    </style>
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
                    <button class="add" id="addStudentBtn"><i class="ri-add-line"></i>Add Student</button>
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
                                <th>Settings</th>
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
                                    echo "<td>" . $row["firstName"] . " " . $row["lastName"] . "</td>";
                                    echo "<td>" . $row["faculty"] . "</td>";
                                    echo "<td>" . $row["courseCode"] . "</td>";
                                    echo "<td>" . $row["email"] . "</td>";
                                    echo "<td>
        <span><i class='ri-edit-line edit' data-id='{$row["Id"]}' data-name='students' data-entity='student' style='margin-right: 10px; cursor: pointer;'></i></span>
        <span><i class='ri-delete-bin-line delete' data-id='{$row["Id"]}' data-name='students' style='cursor: pointer;'></i></span>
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
                <form method="post" id="studentAddForm">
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
                            <input type="email" name="email" id="addEmail" placeholder="Email Address (must be @dut4life.ac.za)" required>
                            <div class="error-message" id="addEmailError" style="display: none; color: #ff0000;">Only @dut4life.ac.za emails are allowed</div>
                            <input type="text" required id="addRegistrationNumber" name="registrationNumber" placeholder="Registration Number (8 digits)">
                            <div class="error-message" id="addRegError" style="display: none; color: #ff0000;">Registration number must be exactly 8 digits</div>
                            <p id="charError" style="color: red; display: none;">Invalid characters in registration number.</p>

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
                                <p>Take Student Pictures</p>
                            </div>
                            <div id="open_camera" class="image-box" onclick="takeMultipleImages()">
                                <img src="resources/images/default.png" alt="Default Image">
                            </div>
                            <div id="multiple-images"></div>
                        </div>
                    </div>
                    <input type="submit" class="btn-submit" value="Save Student" name="addStudent" />
                </form>
            </div>

            <!-- EDIT FORM -->
            <div class="formDiv--" id="editForm" style="display:none;">
                <form method="post" id="studentEditForm">
                    <div style="display:flex; justify-content:space-around;">
                        <div class="form-title">
                            <p>Edit Student</p>
                        </div>
                        <div>
                            <span class="close">&times;</span>
                        </div>
                    </div>
                    <input type="hidden" name="editId" id="editIdField">
                    <div>
                        <div>
                            <input type="text" name="firstName" id="editFirstName" placeholder="First Name" required>
                            <input type="text" name="lastName" id="editLastName" placeholder="Last Name" required>
                            <input type="email" name="email" id="editEmail" placeholder="Email Address (must be @dut4life.ac.za)" required>
                            <div class="error-message" id="editEmailError" style="display: none; color: #ff0000;">Only @dut4life.ac.za emails are allowed</div>
                            <input type="text" required id="editRegistrationNumber" name="registrationNumber" placeholder="Registration Number (8 digits)">
                            <div class="error-message" id="editRegError" style="display: none; color: #ff0000;">Registration number must be exactly 8 digits</div>
                            <p id="editCharError" style="color: red; display: none;">Invalid characters in registration number.</p>

                            <select required name="faculty" id="editFaculty">
                                <option value="">Select Faculty</option>
                                <option value="FICT">Faculty of Information & Communication Technology</option>
                            </select>

                            <select required name="course" id="editCourse">
                                <option value="">Select Course</option>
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
                                <p>Update Student Pictures</p>
                            </div>
                            <div class="info-message">Click on camera icons to update individual pictures</div>
                            <div id="editMultipleImages" class="existing-images"></div>
                        </div>
                    </div>
                    <input type="submit" class="btn-submit" value="Update Student" name="updateStudent" />
                </form>
            </div>

    </section>

    <?php js_asset(["admin_functions", "delete_request", "script", "active_link"]) ?>

    <script>
        // Function to load existing images for editing
        function loadExistingImages(registrationNumber) {
            const editMultipleImages = document.getElementById('editMultipleImages');
            editMultipleImages.innerHTML = '';
            
            for (let i = 1; i <= 5; i++) {
                const imageBox = document.createElement('div');
                imageBox.classList.add('image-box');
                
                const imgElement = document.createElement('img');
                // Add timestamp to prevent caching
                imgElement.src = `resources/labels/${registrationNumber}/${i}.png?t=${new Date().getTime()}`;
                imgElement.alt = `Student Image ${i}`;
                imgElement.style.width = '100px';
                imgElement.style.height = '100px';
                imgElement.id = `editExistingImage${i}`;
                // Set a default image if the actual image doesn't exist
                imgElement.onerror = function() {
                    this.src = 'resources/images/default.png';
                };
                
                const editIcon = document.createElement('div');
                editIcon.classList.add('edit-icon');
                editIcon.innerHTML = '<i class="fas fa-camera"></i>';
                editIcon.onclick = function() { editExistingImage(i); };
                
                const hiddenInput = document.createElement('input');
                hiddenInput.type = 'hidden';
                hiddenInput.id = `editCapturedImage${i}-input`;
                hiddenInput.name = `editCapturedImage${i}`;
                
                imageBox.appendChild(imgElement);
                imageBox.appendChild(editIcon);
                imageBox.appendChild(hiddenInput);
                editMultipleImages.appendChild(imageBox);
            }
        }
        
        // Function to edit existing image
        function editExistingImage(imageNumber) {
            navigator.mediaDevices.getUserMedia({ video: true })
                .then((stream) => {
                    const video = document.createElement('video');
                    video.srcObject = stream;
                    document.body.appendChild(video);
                    video.play();

                    setTimeout(() => {
                        const capturedImage = captureImage(video);
                        stream.getTracks().forEach((track) => track.stop());
                        document.body.removeChild(video);

                        const imgElement = document.getElementById(`editExistingImage${imageNumber}`);
                        imgElement.src = capturedImage;
                        
                        const hiddenInput = document.getElementById(`editCapturedImage${imageNumber}-input`);
                        hiddenInput.value = capturedImage;
                    }, 500);
                })
                .catch((error) => {
                    console.error("Error accessing webcam:", error);
                    alert('Error accessing camera. Please make sure you have a webcam connected and have granted camera permissions.');
                });
        }
        
        // Function to capture image from video
        function captureImage(video) {
            const canvas = document.createElement('canvas');
            canvas.width = video.videoWidth;
            canvas.height = video.videoHeight;
            const context = canvas.getContext('2d');
            context.drawImage(video, 0, 0, canvas.width, canvas.height);
            return canvas.toDataURL('image/png');
        }

        document.addEventListener('DOMContentLoaded', function() {
            const addBtn = document.getElementById('addStudentBtn');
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
                            document.getElementById('editEmail').value = data.data.email || '';
                            document.getElementById('editRegistrationNumber').value = data.data.registrationNumber || '';
                            document.getElementById('editFaculty').value = data.data.faculty || '';
                            document.getElementById('editCourse').value = data.data.courseCode || '';
                            
                            // Load existing images for editing
                            loadExistingImages(data.data.registrationNumber);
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
                document.getElementById('studentAddForm').reset();
                // Clear error messages
                document.querySelectorAll('#addForm .error-message').forEach(msg => {
                    msg.style.display = 'none';
                });
                document.getElementById('charError').style.display = 'none';
            }

            // Character validation for registration number
            const invalidCharacters = /[\\/:*?"<>|]/g;
            
            // Add form validation
            const addEmail = document.getElementById('addEmail');
            const addRegNumber = document.getElementById('addRegistrationNumber');
            const addCharError = document.getElementById('charError');
            
            // Edit form validation
            const editEmail = document.getElementById('editEmail');
            const editRegNumber = document.getElementById('editRegistrationNumber');
            const editCharError = document.getElementById('editCharError');
            
            // Add form event listeners
            if (addEmail) {
                addEmail.addEventListener('blur', validateAddEmail);
            }
            if (addRegNumber) {
                addRegNumber.addEventListener('blur', validateAddRegNumber);
                addRegNumber.addEventListener('input', function() {
                    const originalValue = addRegNumber.value;
                    const sanitizedValue = originalValue.replace(invalidCharacters, '');
                    
                    if (originalValue !== sanitizedValue) {
                        addCharError.style.display = 'inline';
                        addCharError.textContent = 'Invalid characters removed.';
                    } else {
                        addCharError.style.display = 'none';
                    }
                    addRegNumber.value = sanitizedValue;
                });
            }
            
            // Edit form event listeners
            if (editEmail) {
                editEmail.addEventListener('blur', validateEditEmail);
            }
            if (editRegNumber) {
                editRegNumber.addEventListener('blur', validateEditRegNumber);
                editRegNumber.addEventListener('input', function() {
                    const originalValue = editRegNumber.value;
                    const sanitizedValue = originalValue.replace(invalidCharacters, '');
                    
                    if (originalValue !== sanitizedValue) {
                        editCharError.style.display = 'inline';
                        editCharError.textContent = 'Invalid characters removed.';
                    } else {
                        editCharError.style.display = 'none';
                    }
                    editRegNumber.value = sanitizedValue;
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

            function validateAddRegNumber() {
                const regNumber = addRegNumber.value;
                const regError = document.getElementById('addRegError');
                
                if (regNumber && !/^\d{8}$/.test(regNumber)) {
                    regError.style.display = 'block';
                    regError.style.color = '#ff0000';
                    return false;
                } else {
                    regError.style.display = 'none';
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

            function validateEditRegNumber() {
                const regNumber = editRegNumber.value;
                const regError = document.getElementById('editRegError');
                
                if (regNumber && !/^\d{8}$/.test(regNumber)) {
                    regError.style.display = 'block';
                    regError.style.color = '#ff0000';
                    return false;
                } else {
                    regError.style.display = 'none';
                    return true;
                }
            }

            // Form submission validation
            document.getElementById('studentAddForm').addEventListener('submit', function(e) {
                const emailValid = validateAddEmail();
                const regValid = validateAddRegNumber();
                
                if (!emailValid || !regValid) {
                    e.preventDefault();
                    alert('Please fix the validation errors before submitting.');
                    return false;
                }
            });

            document.getElementById('studentEditForm').addEventListener('submit', function(e) {
                const emailValid = validateEditEmail();
                const regValid = validateEditRegNumber();
                
                if (!emailValid || !regValid) {
                    e.preventDefault();
                    alert('Please fix the validation errors before submitting.');
                    return false;
                }
            });

            // REMOVED the custom delete functionality - let delete_request.js handle it
            // The delete functionality is now handled by delete_request.js which will work correctly
            // since we fixed the row ID to 'rowstudents{ID}' and data-name to 'students'
        });
    </script>
</body>
</html>