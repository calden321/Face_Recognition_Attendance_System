<?php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $attendanceData = json_decode(file_get_contents("php://input"), true);
    if ($attendanceData) {
        try {
            $sql = "INSERT INTO tblattendance (studentRegistrationNumber, course, unit, attendanceStatus, dateMarked)  
                VALUES (:studentID, :course, :unit, :attendanceStatus, :date)";

            $stmt = $pdo->prepare($sql);

            foreach ($attendanceData as $data) {
                $studentID = $data['studentID'];
                $attendanceStatus = $data['attendanceStatus'];
                $course = $data['course'];
                $unit = $data['unit'];
                
                // FIXED: Add this line to get the date from the form data
                $date = isset($data['attendanceDate']) ? $data['attendanceDate'] : date("Y-m-d");

                // Bind parameters and execute for each attendance record
                $stmt->execute([
                    ':studentID' => $studentID,
                    ':course' => $course,
                    ':unit' => $unit,
                    ':attendanceStatus' => $attendanceStatus,
                    ':date' => $date
                ]);
            }

            $_SESSION['message'] = "Attendance recorded successfully for all entries.";
        } catch (PDOException $e) {
            $_SESSION['message'] = "Error inserting attendance data: " . $e->getMessage();
        }
    } else {
        $_SESSION['message'] = "No attendance data received.";
    }
}
?>

<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <link href="resources/images/logo/attnlg.png" rel="icon">
    <title>lecture Dashboard</title>
    <link rel="stylesheet" href="resources/assets/css/styles.css">
    <script defer src="resources/assets/javascript/face_logics/face-api.min.js"></script>

    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.2.0/remixicon.css" rel="stylesheet">
</head>

<body>

    <?php include 'includes/topbar.php'; ?>
    <section class="main">
        <div class="main--content">
            <div id="messageDiv" class="messageDiv" style="display:none;"> </div>
            <p style="font:80px; font-weight:400; color:black; text-align:center; padding-top:2px;">Please select course,
                module, and venue first. Before Launching Facial Recognition</p>
            <form class="lecture-options" id="selectForm" method="POST">
                <!-- Add date input field -->
                <input type="date" name="attendanceDate" id="attendanceDate" required value="<?php echo date('Y-m-d'); ?>">
                
                <select required name="course" id="courseSelect" onChange="updateUnits()">
                    <option value="" selected>Select Course</option>
                    <option value="BINCT_Y1">BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 1)</option>
                    <option value="BINCT_Y2">BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 2)</option>
                    <option value="BINCT_Y3">BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 3)</option>
                    <option value="DICTAD_Y1">DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 1)</option>
                    <option value="DICTAD_Y2">DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 2)</option>
                    <option value="DICTAD_Y3">DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 3)</option>
                </select>

                <select required name="unit" id="unitSelect">
                    <option value="" selected disabled>Select Module</option>
                </select>

                <select required name="venue" id="venueSelect" onChange="updateTable()">
                    <option value="" selected disabled>Select Venue</option>
                    
                    <optgroup label="Ritson Campus">
                        <option value="DC1010">DC1010</option>
                        <option value="DC1011">DC1011</option>
                        <option value="DC1012">DC1012</option>
                        <option value="DB1010">DB1010</option>
                        <option value="DB1011">DB1011</option>
                        <option value="DB1012">DB1012</option>
                        <option value="LAB1">LAB 1</option>
                        <option value="LAB2">LAB 2</option>
                        <option value="LAB3">LAB 3</option>
                    </optgroup>
                    
                    <optgroup label="Steve Biko Campus">
                        <option value="BS2204">BS2204</option>
                        <option value="BS2203">BS2203</option>
                        <option value="BS2104">BS2104</option>
                        <option value="BS2103">BS2103</option>
                    </optgroup>
                </select>
            </form>
            <div class="attendance-button">
                <button id="startButton" class="add">Launch Facial Recognition</button>
                <button id="endButton" class="add" style="display:none">End Attendance Process</button>
                <button id="endAttendance" class="add">END Attendance Taking</button>
            </div>

            <div class="video-container" style="display:none;">
                <video id="video" width="600" height="450" autoplay></video>
                <canvas id="overlay"></canvas>
            </div>

            <div class="table-container">
                <div id="studentTableContainer"></div>
            </div>
        </div>
    </section>

    <script>
        const courseToUnits = {
            "BINCT_Y1": ["INCP101", "DSTR101", "MCMA101", "SWDF101", "MCMB101", "SYSF101"],
            "BINCT_Y2": ["LWLF101", "NOPS201", "PRLN201", "ALDS201", "INFM201", "ENSP101"],
            "BINCT_Y3": ["PBDV301", "IPRT301", "RESK301", "PRJT302", "SFEN301", "BSIT301"],
            "DICTAD_Y1": ["FCSC101", "APDA101", "OSYS101", "CSTN101", "APDP101", "APDB101"],
            "DICTAD_Y2": ["MCMP201", "ITPM101", "INMA201", "CMEP101", "ISYB201", "APDP201"],
            "DICTAD_Y3": ["HCIN101", "TIPP301", "ISYA301", "ENSP1", "ISYB301", "APDB301"]
        };

        const unitNames = {
            "INCP101": "Introduction to Computing",
            "DSTR101": "Discrete Structures",
            "MCMA101": "Mathematics for Computing IA",
            "SWDF101": "Software Development Fundamentals",
            "MCMB101": "Mathematics for Computing IB",
            "SYSF101": "Systems Fundamentals",
            "LWLF101": "Law for Life",
            "NOPS201": "Networks and Operating Systems II",
            "PRLN201": "Programming Languages II",
            "ALDS201": "Algorithms and Data Structures II",
            "INFM201": "Information Management II",
            "ENSP101": "Entrepreneurial Spirit",
            "PBDV301": "Platform Based Development III",
            "IPRT301": "Integrative Programming & Technology III",
            "RESK301": "Research Skills",
            "PRJT302": "Project III",
            "SFEN301": "Software Engineering III",
            "BSIT301": "Business Intelligence III",
            "FCSC101": "Fundamentals of Computer Security",
            "APDA101": "Applications Development IA",
            "OSYS101": "Operating Systems",
            "CSTN101": "Cornerstone 101",
            "APDP101": "Applications Development Project I",
            "APDB101": "Applications Development IB",
            "MCMP201": "Mobile Computing IIA",
            "ITPM101": "IT Project Management",
            "INMA201": "Information Management",
            "CMEP101": "Community Engagement Project",
            "ISYB201": "Information Systems IIB",
            "APDP201": "Applications Development Project II",
            "HCIN101": "Human Computer Interaction",
            "TIPP301": "Theory of ICT Professional Practice III",
            "ISYA301": "Information Systems IIIA",
            "ENSP1": "Entrepreneurial Spirit",
            "ISYB301": "Information Systems IIIB",
            "APDB301": "Applications Development IIIB"
        };

        function updateUnits() {
            const courseSelect = document.getElementById('courseSelect');
            const selectedCourse = courseSelect.value;
            const unitSelect = document.getElementById('unitSelect');

            unitSelect.innerHTML = '<option value="" selected disabled>Select Module</option>';

            if (!selectedCourse) return;

            const unitsForCourse = courseToUnits[selectedCourse];
            unitsForCourse.forEach(unitCode => {
                const option = document.createElement('option');
                option.value = unitCode;
                option.textContent = `${unitCode} - ${unitNames[unitCode]}`;
                unitSelect.appendChild(option);
            });
            
            updateTable();
        }

        // You'll need to modify your JavaScript that sends attendance data to include the date
        // Look for where the attendance data is being sent via AJAX and add:
        // data.attendanceDate = document.getElementById('attendanceDate').value;
    </script>

<script src="resources/assets/javascript/face_logics/script.js"></script>
    <script src="resources/assets/javascript/active_link.js"></script>

</body>
</html>