<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$result = [];
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $month = (int)($_POST['month'] ?? 0);
    $year = (int)($_POST['year'] ?? 0);
    $designation = (int)($_POST['Degignation'] ?? 0);
    $searchkey = $_POST['searchkey'] ?? '';
    $selectPrincipal = (int)($_POST['selectPrincipal'] ?? 0);

    if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
        $msg = 'Invalid month or year selected.';
    } else {
        $end = $year . '-' . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . '-25';
        $time = strtotime($end);
        $begin = date('Y-m-d', strtotime('-1 month', $time));

        $conditions = ['e.Status = ?'];
        $params = ['Active'];

        if ($designation != 0) {
            $conditions[] = 'e.Designation_id = ?';
            $params[] = $designation;
        }
        if ($selectPrincipal != 0) {
            $conditions[] = 'e.PrincipalEmployers_id = ?';
            $params[] = $selectPrincipal;
        }
        if ($searchkey !== '') {
            $conditions[] = '(Emp_Name LIKE ? OR CONCAT(Employprifix, EmployeeNo) LIKE ?)';
            $params[] = '%' . $searchkey . '%';
            $params[] = '%' . $searchkey . '%';
        }

        $where = implode(' ', $conditions);

        try {
            $result = hrms_query_all($conn,
                "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1,
                        ifnull((select concat((SUM(OT_H) + FLOOR(IFNULL(SUM(OT_M), 0) / 60)), ':', MOD(IFNULL(SUM(OT_M), 0), 60))
                               from tbl_attendance
                               where empid = e.empid and (Date >= ? and Date < ?)), '0:0') as OTTime,
                        ifnull((select SUM(OT_Amt) from tbl_attendance
                               where empid = e.empid and (Date >= ? and Date < ?)), '0') as OTCost
                 FROM tbl_employeemaster e
                 INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
                 INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
                 WHERE $where
                 ORDER BY empid DESC",
                array_merge($params, [$begin, $end, $begin, $end]));
        } catch (Throwable $e) {
            $msg = 'Error loading OT report.';
        }
    }
} else {
    // Default: current month range
    $end = date('Y-m', time()) . '-25';
    $time = strtotime($end);
    $begin = date('Y-m-d', strtotime('-1 month', $time));

    try {
        $result = hrms_query_all($conn,
            "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1,
                    ifnull((select concat((SUM(OT_H) + FLOOR(IFNULL(SUM(OT_M), 0) / 60)), ':', MOD(IFNULL(SUM(OT_M), 0), 60))
                           from tbl_attendance
                           where empid = e.empid and (Date >= ? and Date < ?)), '0:0') as OTTime,
                    ifnull((select SUM(OT_Amt) from tbl_attendance
                           where empid = e.empid and (Date >= ? and Date < ?)), '0') as OTCost
                 FROM tbl_employeemaster e
                 INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
                 INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
                 WHERE e.Status = 'Active'
                 ORDER BY empid DESC",
            [$begin, $end, $begin, $end]);
    } catch (Throwable $e) {
        $msg = 'Error loading OT report.';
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

<?php include 'search.php';?>

      <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-md-8 ">OT Report</div>
            <div class="col-md-4 " style="text-align: right;">
             <button onclick="designexcel();return false;" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>
             <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
           </div>
      </div>


        <div class="row" id="displayarea">

            <div class="col-md-12" style="overflow: auto;">

              <form class="was-validated" method="post" enctype="multipart/form-data">
                <?php echo hrms_csrf_field(); ?>

                <table id="tableemprecord" class="table stats-table "><tr><th>Sl No.</th><th>Employee Id</th><th>Designation</th><th>Principal Employers</th><th>Employee Name</th><th>OT Hour</th><th>OT Cost</th></tr>

<?php

if ($msg !== '') {
    echo '<tr><td colspan="7" style="color: red;">' . hrms_e($msg) . '</td></tr>';
}

if (is_array($result) && count($result) > 0) {
    $i = 0;
    foreach ($result as $row) {
        $i++;
        echo "<tr><td>" . $i . "</td><td><a href=\"employeeotdetails.php?atcid=" . hrms_e($row["empid"]) . "\">"
            . hrms_e($row["Employprifix"] . $row["EmployeeNo"]) . "</a>"
            . "</td><td>" . hrms_e($row["Designation"]) . "</td>"
            . "<td>" . hrms_e($row["Principal_Employers"]) . "</td>"
            . "<td>" . hrms_e($row["Emp_Name"]) . "</td>"
            . "<td>" . hrms_e($row["OTTime"]) . "</td>"
            . "<td>" . hrms_e($row["OTCost"]) . "</td></tr>";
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
			 <p>© 2025 All rights reserved | Design by <a href="http://sayvirtual.com">SayVirtual</a></p>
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
