<?php

$courseCode = isset($_GET['course']) ? $_GET['course'] : '';
$unitCode = isset($_GET['unit']) ? $_GET['unit'] : '';

$studentRows = fetchStudentRecordsFromDatabase($courseCode, $unitCode);

$coursename = "";
if (!empty($courseCode)) {
    $coursename_query = "SELECT name FROM tblcourse WHERE courseCode = '$courseCode'";
    $result = fetch($coursename_query);
    foreach ($result as $row) {

        $coursename = $row['name'];
    }
}
$unitname = "";
if (!empty($unitCode)) {
    $unitname_query = "SELECT name FROM tblunit WHERE unitCode = '$unitCode'";
    $result = fetch($unitname_query);
    foreach ($result as $row) {

        $unitname = $row['name'];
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
    <link href="https://cdnjs.cloudflare.com/ajax/libs/remixicon/4.2.0/remixicon.css" rel="stylesheet">
</head>

<body>
    <?php include 'includes/topbar.php'; ?>
    <section class="main">
        <div class="main--content">
            <form class="lecture-options" id="selectForm">
                <!-- Changed the course dropdown onChange to updateUnits() -->
                <select required name="course" id="courseSelect" onChange="updateUnits()">
                    <option value="" selected>Select Course</option>
                    <option value="BINCT_Y1" <?php echo ($courseCode == 'BINCT_Y1') ? 'selected' : ''; ?>>BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 1)</option>
                    <option value="BINCT_Y2" <?php echo ($courseCode == 'BINCT_Y2') ? 'selected' : ''; ?>>BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 2)</option>
                    <option value="BINCT_Y3" <?php echo ($courseCode == 'BINCT_Y3') ? 'selected' : ''; ?>>BACHELOR OF INFORMATION AND COMMUNICATIONS TECHNOLOGY (YEAR 3)</option>
                    <option value="DICTAD_Y1" <?php echo ($courseCode == 'DICTAD_Y1') ? 'selected' : ''; ?>>DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 1)</option>
                    <option value="DICTAD_Y2" <?php echo ($courseCode == 'DICTAD_Y2') ? 'selected' : ''; ?>>DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 2)</option>
                    <option value="DICTAD_Y3" <?php echo ($courseCode == 'DICTAD_Y3') ? 'selected' : ''; ?>>DIPLOMA IN INFORMATION AND COMMUNICATION TECHNOLOGY IN APPLICATION DEVELOPMENT (Year 3)</option>
                </select>

                <!-- Changed the unit dropdown to have no initial options. They will be populated dynamically -->
                <select required name="unit" id="unitSelect" onChange="updateTable()">
                    <option value="" selected disabled>Select Module</option>
                    <?php
                    // PHP code to populate units based on selected course
                    $courseToUnits = [
                        "BINCT_Y1" => ["INCP101", "DSTR101", "MCMA101", "SWDF101", "MCMB101", "SYSF101"],
                        "BINCT_Y2" => ["LWLF101", "NOPS201", "PRLN201", "ALDS201", "INFM201", "ENSP101"],
                        "BINCT_Y3" => ["PBDV301", "IPRT301", "RESK301", "PRJT302", "SFEN301", "BSIT301"],
                        "DICTAD_Y1" => ["FCSC101", "APDA101", "OSYS101", "CSTN101", "APDP101", "APDB101"],
                        "DICTAD_Y2" => ["MCMP201", "ITPM101", "INMA201", "CMEP101", "ISYB201", "APDP201"],
                        "DICTAD_Y3" => ["HCIN101", "TIPP301", "ISYA301", "ENSP1", "ISYB301", "APDB301"]
                    ];
                    
                    $unitNames = [
                        "INCP101" => "Introduction to Computing",
                        "DSTR101" => "Discrete Structures",
                        "MCMA101" => "Mathematics for Computing IA",
                        "SWDF101" => "Software Development Fundamentals",
                        "MCMB101" => "Mathematics for Computing IB",
                        "SYSF101" => "Systems Fundamentals",
                        "LWLF101" => "Law for Life",
                        "NOPS201" => "Networks and Operating Systems II",
                        "PRLN201" => "Programming Languages II",
                        "ALDS201" => "Algorithms and Data Structures II",
                        "INFM201" => "Information Management II",
                        "ENSP101" => "Entrepreneurial Spirit",
                        "PBDV301" => "Platform Based Development III",
                        "IPRT301" => "Integrative Programming & Technology III",
                        "RESK301" => "Research Skills",
                        "PRJT302" => "Project III",
                        "SFEN301" => "Software Engineering III",
                        "BSIT301" => "Business Intelligence III",
                        "FCSC101" => "Fundamentals of Computer Security",
                        "APDA101" => "Applications Development IA",
                        "OSYS101" => "Operating Systems",
                        "CSTN101" => "Cornerstone 101",
                        "APDP101" => "Applications Development Project I",
                        "APDB101" => "Applications Development IB",
                        "MCMP201" => "Mobile Computing IIA",
                        "ITPM101" => "IT Project Management",
                        "INMA201" => "Information Management",
                        "CMEP101" => "Community Engagement Project",
                        "ISYB201" => "Information Systems IIB",
                        "APDP201" => "Applications Development Project II",
                        "HCIN101" => "Human Computer Interaction",
                        "TIPP301" => "Theory of ICT Professional Practice III",
                        "ISYA301" => "Information Systems IIIA",
                        "ENSP1" => "Entrepreneurial Spirit",
                        "ISYB301" => "Information Systems IIIB",
                        "APDB301" => "Applications Development IIIB"
                    ];
                    
                    if (!empty($courseCode) && isset($courseToUnits[$courseCode])) {
                        foreach ($courseToUnits[$courseCode] as $unit) {
                            $isSelected = ($unit == $unitCode) ? 'selected' : '';
                            $displayText = $unit . " - " . $unitNames[$unit];
                            echo "<option value='$unit' $isSelected>$displayText</option>";
                        }
                    }
                    ?>
                </select>
            </form>

            <div class="table-container">
                <div class="title">
                    <h2 class="section--title">Students List</h2>
                </div>
                <div class="table attendance-table" id="attendaceTable">
                    <table>
                        <thead>
                            <tr>
                                <th>Registration No</th>
                                <th>First Name</th>
                                <th>Last Name</th>
                                <th>Email</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php 
                            // Only display data if course is selected
                            if (!empty($courseCode)) {
                                $query = "SELECT * FROM tblstudents WHERE courseCode = '$courseCode'";
                                $result = fetch($query);
                                if ($result) {
                                    foreach ($result as $row) {
                                        echo "<tr>";
                                        echo "<td>" . $row['registrationNumber'] . "</td>";
                                        echo "<td>" . $row['firstName'] . "</td>";
                                        echo "<td>" . $row['lastName'] . "</td>";
                                        echo "<td>" . $row['email'] . "</td>";
                                        echo "</tr>";
                                    }
                                } else {
                                    echo "<tr><td colspan='4'>No students found for the selected course</td></tr>";
                                }
                            } else {
                                echo "<tr><td colspan='4'>Please select a course to view students</td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </section>

    <script>
        // Add the JavaScript for the dynamic unit dropdown here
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

            // Reset unit dropdown
            unitSelect.innerHTML = '<option value="" selected disabled>Select Module</option>';

            if (!selectedCourse) return;

            const unitsForCourse = courseToUnits[selectedCourse];

            unitsForCourse.forEach(unitCode => {
                const option = document.createElement('option');
                option.value = unitCode;
                option.textContent = `${unitCode} - ${unitNames[unitCode]}`;
                unitSelect.appendChild(option);
            });
        }

        function updateTable() {
            console.log("update noted");
            var courseSelect = document.getElementById("courseSelect");
            var unitSelect = document.getElementById("unitSelect");

            var selectedCourse = courseSelect.value;
            var selectedUnit = unitSelect.value;

            var url = "view-students";
            if (selectedCourse && selectedUnit) {
                url += "?course=" + encodeURIComponent(selectedCourse) + "&unit=" + encodeURIComponent(selectedUnit);
                window.location.href = url;
                console.log(url)
            }
        }
    </script>

    <?php js_asset(["active_link", "min/js/filesaver", "min/js/xlsx"]) ?>
</body>
</html>