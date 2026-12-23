<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$result = [];
try {
    $result = hrms_query_all($conn,
        "SELECT empid, Employprifix, EmployeeNo, d.Designation, Emp_Name, Contact1, Advance
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status = 'Active'
         ORDER BY empid DESC");
} catch (Throwable $e) {
    $result = [];
}

?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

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

        <div class="row">
            <div class="col-md-12 pagetitle respading">Advance Salary Pay</div>
        </div>

        <div class="row" id="displayarea">

            <div class="col-md-12">

              <form class="was-validated" method="post" enctype="multipart/form-data">

                <table class="table stats-table "><tr><th>Sl No.</th><th>Employee Id</th><th>Designation</th><th>Employee Name</th><th>Advance</th><th>Payment</th></tr>

<?php

$i = 0;
if (is_array($result) && count($result) > 0) {
    foreach ($result as $row) {
        $i++;
        echo "<tr><td>" . $i . "</td><td>" . hrms_e($row["Employprifix"] . $row["EmployeeNo"]) . "</td>"
            . "<td>" . hrms_e($row["Designation"]) . "</td>"
            . "<td>" . hrms_e($row["Emp_Name"]) . "</td>"
            . "<td>" . hrms_e($row["Advance"]) . "</td><td>"
            . "<a href=\"AdvancePay.php?salid=" . hrms_e($row["empid"]) . "\">"
            . "<input type=\"button\" class=\"btn btn-primary\" value=\"Pay Advance\">"
            . "</a>"
            . "</td></tr>";
    }
} else {
    echo "<tr><td colspan=\"6\">0 results</td></tr>";
}

?>


                </table>
                <div style="text-align:center;padding-top: 10px;"></div>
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
