<?php
declare(strict_types=1);

// Security: session guard + security helpers (AJAX endpoint, no HTML output before this).
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$attendancedate = $_GET['attendancedate'] ?? '';
$selectPrincipal = intval($_GET['selectPrincipal'] ?? 0);

if ($attendancedate === '' || $selectPrincipal <= 0) {
    http_response_code(400);
    die('Invalid parameters.');
}

$attendancelist = "<tr><th>Sl No.</th><th>Employee Id</th><th>Designation</th><th>Principal Employers</th><th>Employee Name</th><th>Attendance</th><th>OT(Hour)</th><th>N.S</th><th>Lunch & Dinner</th><th>Tiffin</th><th>Tea</th></tr>";

$sql = "SELECT e.empid, e.Employprifix, e.EmployeeNo, d.Designation, p.Principal_Employers, e.Emp_Name, e.Contact1,
               IFNULL((SELECT `Status` FROM `tbl_attendance` WHERE empid = e.empid AND `Date` = ?), 'Absent') AS Attendance,
               IFNULL((SELECT `NightShift` FROM `tbl_attendance` WHERE empid = e.empid AND `Date` = ?), 'No') AS NA,
               IFNULL((SELECT `OT_H` FROM `tbl_attendance` WHERE empid = e.empid AND `Date` = ?), '0') AS OT_H,
               IFNULL((SELECT `OT_M` FROM `tbl_attendance` WHERE empid = e.empid AND `Date` = ?), '0') AS OT_M,
               IFNULL((SELECT `fd` FROM `tbl_attendance` WHERE empid = e.empid AND `Date` = ?), '0') AS fd,
               IFNULL((SELECT `tiffin` FROM `tbl_attendance` WHERE empid = e.empid AND `Date` = ?), '0') AS tiffin,
               IFNULL((SELECT `tea` FROM `tbl_attendance` WHERE empid = e.empid AND `Date` = ?), '0') AS tea
        FROM tbl_employeemaster e
        INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
        INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
        WHERE e.Status = 'Active' AND e.PrincipalEmployers_id = ?
        ORDER BY e.empid DESC";

$params = [$attendancedate, $attendancedate, $attendancedate, $attendancedate,
           $attendancedate, $attendancedate, $attendancedate, $selectPrincipal];

$result = hrms_query($conn, $sql, $params);

if ($result->num_rows > 0) {
    $i = 0;
    while ($row = $result->fetch_assoc()) {
        $i++;

        if ($row["Attendance"] === 'Present') {
            $att = "<option selected value=\"Present\">P</option><option value=\"Absent\">A</option><option value=\"Half Day\">H</option>";
        } elseif ($row["Attendance"] === 'Absent') {
            $att = "<option value=\"Present\">P</option><option selected value=\"Absent\">A</option><option value=\"Half Day\">H</option>";
        } elseif ($row["Attendance"] === 'Half Day') {
            $att = "<option value=\"Present\">P</option><option value=\"Absent\">A</option><option selected value=\"Half Day\">H</option>";
        } else {
            $att = "<option value=\"Present\">P</option><option selected value=\"Absent\">A</option><option value=\"Half Day\">H</option>";
        }

        if ($row["NA"] === 'Yes') {
            $nta = "<option value=\"No\">No</option><option selected value=\"Yes\">Yes</option>";
        } else {
            $nta = "<option selected value=\"No\">No</option><option value=\"Yes\">Yes</option>";
        }

        $fd = '';
        $tiffin = '';
        $tea = '';
        for ($j = 0; $j <= 50; $j++) {
            $selectedFd = ($row["fd"] == $j) ? 'selected="selected"' : '';
            $fd .= '<option value="' . hrms_e($j) . '" ' . $selectedFd . '>' . hrms_e($j) . '</option>';

            $selectedTiffin = ($row["tiffin"] == $j) ? 'selected="selected"' : '';
            $tiffin .= '<option value="' . hrms_e($j) . '" ' . $selectedTiffin . '>' . hrms_e($j) . '</option>';

            $selectedTea = ($row["tea"] == $j) ? 'selected="selected"' : '';
            $tea .= '<option value="' . hrms_e($j) . '" ' . $selectedTea . '>' . hrms_e($j) . '</option>';
        }

        $attendancelist .= "<tr><td>" . hrms_e($i) . "</td><td>" . hrms_e($row["Employprifix"] . $row["EmployeeNo"]) . "</td><td>" . hrms_e($row["Designation"]) . "</td><td>" . hrms_e($row["Principal_Employers"]) . "</td><td>" . hrms_e($row["Emp_Name"]) . "</td><td><select style=\"width: 50px!important;padding: 6px 4px!important\" name=\"attendance" . hrms_e($row["empid"]) . "\" class=\"form-control\">" . $att . " </select></td><td><table><tr><td style=\"padding: 0px!important;\"> <input type=\"text\" placeholder=\"HH\" style=\"width: 50px!important\" name=\"ot" . hrms_e($row["empid"]) . "\" value=\"" . hrms_e($row["OT_H"]) . "\" class=\"form-control\"></td><td style=\"padding: 0px!important;\"><input type=\"text\" placeholder=\"MM\" style=\"width: 50px!important\" name=\"otm" . hrms_e($row["empid"]) . "\" value=\"" . hrms_e($row["OT_M"]) . "\" class=\"form-control\"></td></tr></table></td><td><select name=\"ns" . hrms_e($row["empid"]) . "\" style=\"width: 70px!important;padding: 6px 4px!important\" class=\"form-control\"> " . $nta . "</select></td><td><select name=\"fd" . hrms_e($row["empid"]) . "\" style=\"width: 70px!important;padding: 6px 4px!important\" class=\"form-control\"> " . $fd . "</select></td><td><select name=\"tiffin" . hrms_e($row["empid"]) . "\" style=\"width: 70px!important;padding: 6px 4px!important\" class=\"form-control\"> " . $tiffin . "</select></td><td><select name=\"tea" . hrms_e($row["empid"]) . "\" style=\"width: 70px!important;padding: 6px 4px!important\" class=\"form-control\"> " . $tea . "</select></td></tr>";
    }
}

echo $attendancelist;
