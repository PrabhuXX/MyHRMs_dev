<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$error = '';
$success = '';

if (isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $month = $_POST['month'];
        $year = $_POST['year'];
        $designation = $_POST['Degignation'];
        $searchkey = $_POST['searchkey'];
        $selectPrincipal = $_POST['selectPrincipal'];

        $conditions = ["e.Status='Active'"];
        $params = [];

        if ($designation != 0) {
            $conditions[] = "e.Designation_id = ?";
            $params[] = $designation;
        }
        if ($selectPrincipal != 0) {
            $conditions[] = "e.PrincipalEmployers_id = ?";
            $params[] = $selectPrincipal;
        }
        if ($month != '' && $month != '0') {
            $conditions[] = "s.SalaryMonth = ?";
            $params[] = $month;
        }
        if ($year != '' && $year != '0') {
            $conditions[] = "s.Salaryyear = ?";
            $params[] = $year;
        }
        if ($searchkey !== '' && $searchkey !== null) {
            $conditions[] = "(Emp_Name LIKE ? OR CONCAT(Employprifix,EmployeeNo) LIKE ?)";
            $like = '%' . $searchkey . '%';
            $params[] = $like;
            $params[] = $like;
        }

        $where = implode(' AND ', $conditions);
        $sql = "SELECT e.empid,Employprifix,EmployeeNo,Emp_Name,Contact1,e.Accountno,e.BankName,e.IFSC,((s.Basic+s.NationalHoliday+s.PaidLeave+s.OT+s.Bonos)-(s.EPF+s.ESI+s.Fooding+s.PersonalAdvance)) as NetSalary  FROM tbl_employeemaster e inner join tbl_salary s on s.empid=e.empid  inner join tbl_principal_employers p on p.PrincipalEmployers_id=e.PrincipalEmployers_id WHERE " . $where . " order by empid DESC";
        $result = hrms_query($conn, $sql, $params);
    }
} else {
    $sql = "SELECT e.empid,Employprifix,EmployeeNo,Emp_Name,Contact1,e.Accountno,e.BankName,e.IFSC,((s.Basic+s.NationalHoliday+s.PaidLeave+s.OT+s.Bonos)-(s.EPF+s.ESI+s.Fooding+s.PersonalAdvance)) as NetSalary  FROM tbl_employeemaster e inner join tbl_salary s on s.empid=e.empid  inner join tbl_principal_employers p on p.PrincipalEmployers_id=e.PrincipalEmployers_id WHERE e.Status='Active' and s.SalaryMonth=month(now()) and s.Salaryyear=year(now())  order by Emp_Name asc";
    $result = hrms_query($conn, $sql);
}

$principalEmployers = hrms_query_all($conn, "SELECT PrincipalEmployers_id,Principal_Employers FROM tbl_principal_employers");

?>

<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php';?>
 <script>
          function designexcel()
            {
                  $("#tableemprecord").table2excel({
                  filename: "Employeesfooding.xls"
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
              <div class="col-md-8 ">Bank Details</div>
              <div class="col-md-4 " style="text-align: right;">
                <button onclick="designexcel();return false;" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>
                 <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>

              </div>

        </div>

        <div class="row" id="displayarea">

            <div class="col-md-12" style="overflow: auto;">

              <form class="was-validated" method="post" enctype= "multipart/form-data">
    <?php echo hrms_csrf_field(); ?>

                <table id="tableemprecord" class="table stats-table "><tr><th>Sl No.</th><th>Employee Id</th><th>Employee Name</th><th>Mobile No.</th><th>Account No.</th><th>Bank Name</th><th>IFSC</th><th>Net Salary</th></tr>

<?php

$i = 0;
if ($result instanceof mysqli_result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $i++;
        echo "<tr><td>" . hrms_e($i) . "</td><td>" . hrms_e($row["Employprifix"] . $row["EmployeeNo"]) . "</td><td>" . hrms_e($row["Emp_Name"]) . "</td><td>" . hrms_e($row["Contact1"]) . "</td><td>" . hrms_e($row["Accountno"]) . "</td><td>" . hrms_e($row["BankName"]) . "</td><td>" . hrms_e($row["IFSC"]) . "</td><td>" . hrms_e($row["NetSalary"]) . "</td></tr>";
    }
} else {
    echo "0 results";
}


?>


                </table>

                <div style="text-align:center;padding-top: 10px;">

                </div>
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
