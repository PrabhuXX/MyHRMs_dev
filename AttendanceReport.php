<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$result = [];
$conditions = [];
$params = [];

if (isset($_POST['submit'])) {
    hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '') or http_response_code(403) and exit('Invalid CSRF token.');

    $month = isset($_POST['month']) ? (int) $_POST['month'] : 0;
    $year = isset($_POST['year']) ? (int) $_POST['year'] : 0;
    $designation = isset($_POST['Degignation']) ? (int) $_POST['Degignation'] : 0;
    $searchkey = isset($_POST['searchkey']) ? $_POST['searchkey'] : '';
    $selectPrincipal = isset($_POST['selectPrincipal']) ? (int) $_POST['selectPrincipal'] : 0;

    if ($designation !== 0) {
        $conditions[] = "e.Designation_id = ?";
        $params[] = $designation;
    }
    if ($selectPrincipal !== 0) {
        $conditions[] = "e.PrincipalEmployers_id = ?";
        $params[] = $selectPrincipal;
    }
    if ($searchkey !== '') {
        $conditions[] = "(Emp_Name LIKE ? OR CONCAT(Employprifix, EmployeeNo) LIKE ?)";
        $params[] = '%' . $searchkey . '%';
        $params[] = '%' . $searchkey . '%';
    }

    $where = $conditions !== [] ? ' AND ' . implode(' AND ', $conditions) : '';

    if ($month !== 0 && $year !== 0) {
        $sql = "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid
                        AND Date >= DATE_ADD(CONCAT(?, '-', ?, '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(?, '-', ?, '-25')) AS Workingdays,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Present'
                        AND Date >= DATE_ADD(CONCAT(?, '-', ?, '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(?, '-', ?, '-25')) AS Present,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Half Day'
                        AND Date >= DATE_ADD(CONCAT(?, '-', ?, '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(?, '-', ?, '-25')) AS HalfDay,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Absent'
                        AND Date >= DATE_ADD(CONCAT(?, '-', ?, '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(?, '-', ?, '-25')) AS absent
                FROM tbl_employeemaster e
                INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
                INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
                WHERE e.Status = 'Active' " . $where . " ORDER BY empid DESC";
        $dateParams = [$month, $year, $month, $year,
                       $month, $year, $month, $year,
                       $month, $year, $month, $year,
                       $month, $year, $month, $year];
        $params = array_merge($params, $dateParams);
    } else {
        $sql = "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid
                        AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS Workingdays,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Present'
                        AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS Present,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Half Day'
                        AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS HalfDay,
                       (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Absent'
                        AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                        AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS absent
                FROM tbl_employeemaster e
                INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
                INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
                WHERE e.Status = 'Active' " . $where . " ORDER BY empid DESC";
    }

    $result = hrms_query_all($conn, $sql, $params);
    $conn->close();
} else {
    $sql = "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1,
                   (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid
                    AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                    AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS Workingdays,
                   (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Present'
                    AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                    AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS Present,
                   (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Half Day'
                    AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                    AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS HalfDay,
                   (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Absent'
                    AND Date >= DATE_ADD(CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25'), INTERVAL -1 month)
                    AND Date < CONCAT(YEAR(NOW()), '-', MONTH(NOW()), '-25')) AS absent
            FROM tbl_employeemaster e
            INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
            INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
            WHERE e.Status = 'Active' ORDER BY empid DESC";

    $result = hrms_query_all($conn, $sql);
    $conn->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

    <script>
        function designexcel()
        {
            $("#dataTable").table2excel({
                filename: "EmployeesAttendance.xls"
            });
        }
    </script>

</head>
<body>
<section id="container">
<!--header start-->
<?php include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php'; ?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">

        <?php include 'search.php'; ?>

        <form class="was-validated" method="post" enctype="multipart/form-data">
            <?php echo hrms_csrf_field(); ?>

            <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
                <div class="col-md-8 ">Attendance Report</div>
                <div class="col-md-4 " style="text-align: right;">

                    <button onclick="designexcel();return false;" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>

                    <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>

                </div>

            </div>

            <div class="row" id="displayarea">

                <div class="col-md-12" style="overflow: auto;">

                    <div id="tblAttendance">

                        <table id="dataTable" class="table stats-table "><tr><th>Sl No.</th><th>Employee Id</th><th>Designation</th><th>Principal Employers</th><th>Employee Name</th><th>Working Days</th><th>Present</th><th>Half Day</th><th>Absent</th></tr>

<?php

$i = 0;
foreach ($result as $row) {
    $i++;
    echo "<tr><td>" . hrms_e($i) . "</td><td>
        <a href=AttendanceDetails.php?atcid=" . hrms_e($row["empid"]) . ">
        " . hrms_e($row["Employprifix"] . $row["EmployeeNo"]) . "
        </a>

     </td><td>" . hrms_e($row["Designation"]) . "</td><td>" . hrms_e($row["Principal_Employers"]) . "</td><td>" . hrms_e($row["Emp_Name"]) . "</td><td>" . hrms_e($row["Workingdays"]) . "</td><td>" . hrms_e($row["Present"]) . "</td><td>" . hrms_e($row["HalfDay"]) . "</td><td>" . hrms_e($row["absent"]) . "</td></tr>";
}

?>


                        </table>

                    </div>

                </div>
            </div>

        </form>

    </section>
     <!-- footer -->
          <div class="footer">
            <div class="wthree-copyright">
              <p>© 2021 All rights reserved | Design by <a href="http://pixelsp.in">Pixelsp</a></p>
            </div>
          </div>
    <!-- / footer -->
</section>

<!--main content end-->
</section>
<script src="js/bootstrap.js"></script>
<script src="js/jquery.dcjqaccordion.2.7.js"></script>
<script src="js/scripts.js"></script>
<script src="js/jquery.slimscroll.js"></script>
<script src="js/jquery.nicescroll.js"></script>
<!--[if lte IE 8]><script language="javascript" type="text/javascript" src="js/flot-chart/excanvas.min.js"></script><![endif]-->
<script src="js/jquery.scrollTo.js"></script>
</body>
</html>
