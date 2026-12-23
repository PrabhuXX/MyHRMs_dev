<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

header("Content-type: application/json");

$srcdate = isset($_GET['attendancedate']) ? $_GET['attendancedate'] : '';
$sremp = isset($_GET['selectPrincipal']) ? (int) $_GET['selectPrincipal'] : 0;

// fetch records
$sql = "SELECT d.NA AS 'nightShift', d.OverTime, empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1,
               IFNULL((SELECT `Status` FROM `tbl_attendance` WHERE empid = e.empid AND Date = ?), 'Absent') AS Attendance,
               IFNULL((SELECT `NightShift` FROM `tbl_attendance` WHERE empid = e.empid AND Date = ?), 'No') AS NA,
               IFNULL((SELECT `OT_H` FROM `tbl_attendance` WHERE empid = e.empid AND Date = ?), '0') AS OT_H,
               IFNULL((SELECT `OT_M` FROM `tbl_attendance` WHERE empid = e.empid AND Date = ?), '0') AS OT_M,
               IFNULL((SELECT `fd` FROM `tbl_attendance` WHERE empid = e.empid AND Date = ?), '0') AS fd,
               IFNULL((SELECT `tiffin` FROM `tbl_attendance` WHERE empid = e.empid AND Date = ?), '0') AS tiffin,
               IFNULL((SELECT `tea` FROM `tbl_attendance` WHERE empid = e.empid AND Date = ?), '0') AS tea
        FROM tbl_employeemaster e
        INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
        INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
        WHERE e.Status = 'Active' AND e.PrincipalEmployers_id = ?
        ORDER BY empid DESC";

$params = [$srcdate, $srcdate, $srcdate, $srcdate, $srcdate, $srcdate, $srcdate, $sremp];
$result = hrms_query_all($conn, $sql, $params);

$dataset = [
    "echo" => 1,
    "totalrecords" => count($result),
    "totaldisplayrecords" => count($result),
    "data" => $result
];

echo json_encode($dataset);
$conn->close();
