<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$result = [];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['serchsubmit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $designation = (int)($_POST['Degignation'] ?? 0);
    $searchkey = $_POST['searchkey'] ?? '';
    $selectPrincipal = (int)($_POST['selectPrincipal'] ?? 0);

    $conditions = [];
    $params = [];

    if ($searchkey !== '') {
        $conditions[] = '(Emp_Name LIKE ? OR CONCAT(Employprifix, EmployeeNo) LIKE ?)';
        $params[] = '%' . $searchkey . '%';
        $params[] = '%' . $searchkey . '%';
    }
    if ($designation != 0) {
        $conditions[] = 'e.Designation_id = ?';
        $params[] = $designation;
    }
    if ($selectPrincipal != 0) {
        $conditions[] = 'e.PrincipalEmployers_id = ?';
        $params[] = $selectPrincipal;
    }

    $where = '';
    if ($conditions !== []) {
        $where = 'WHERE ' . implode(' AND ', $conditions);
    }

    try {
        $result = hrms_query_all($conn,
            "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1, Email
             FROM tbl_employeemaster e
             INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
             INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
             $where
             ORDER BY empid DESC",
            $params);
    } catch (Throwable $e) {
        $msg = 'Error loading employee details.';
    }
} else {
    try {
        $result = hrms_query_all($conn,
            "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1, Email
             FROM tbl_employeemaster e
             INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
             INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
             ORDER BY empid DESC");
    } catch (Throwable $e) {
        $msg = 'Error loading employee details.';
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

    <script>
          function designexcel()
            {
                  $("#tableemprecord").table2excel({
                  filename: "EmployeesOT.xls"
           });
         }
    </script>

</head>
<body>
<section id="container">
<!--header start-->
<?php  include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php';?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">

        <?php include 'searchemployee.php';?>

        <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-md-8 ">Employee Details</div>
            <div class="col-md-4 " style="text-align: right;">
             <button onclick="designexcel();return false;" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>
             <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
           </div>
        </div>

        <div class="row" id="displayarea">

            <div class="col-md-12" style="overflow: auto;">


              <form method="post">
                <?php echo hrms_csrf_field(); ?>

                <table id="tableemprecord" class="table stats-table "><tr><th>Sl No.</th><th>Employee Id</th><th>Designation</th><th>Principal Employers</th><th>Employee Name</th><th>Contact No</th><th>Email</th></tr>

<?php

if ($msg !== '') {
    echo '<tr><td colspan="7" style="color: red;">' . hrms_e($msg) . '</td></tr>';
}

$i = 0;
if (is_array($result) && count($result) > 0) {
    foreach ($result as $row) {
        $i++;
        echo "<tr><td>" . $i . "</td><td>"
            . "<a href=\"viewemployee.php?empid=" . hrms_e($row["empid"]) . "\">"
            . hrms_e($row["Employprifix"] . $row["EmployeeNo"]) . "</a>"
            . "</td>"
            . "<td>" . hrms_e($row["Designation"]) . "</td>"
            . "<td>" . hrms_e($row["Principal_Employers"]) . "</td>"
            . "<td>" . hrms_e($row["Emp_Name"]) . "</td>"
            . "<td>" . hrms_e($row["Contact1"]) . "</td>"
            . "<td>" . hrms_e($row["Email"]) . "</td></tr>";
    }
}

?>


                </table>
                </form>

            </div>
        </div>

</section>
 <!-- footer -->
		  <div class="footer">
			<div class="wthree-copyright">
			 <p>© 2025 All rights reserved | Design by <a href="http://pixelsp.in">Pixelsp</a></p>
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
