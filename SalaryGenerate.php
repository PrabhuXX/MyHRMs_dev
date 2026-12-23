<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$smonth = $_GET['month'] ?? null;
$syear = $_GET['year'] ?? null;

$sql = "SELECT empid,Employprifix,EmployeeNo,d.Designation,Emp_Name,Contact1,Emp_Name,Advance,EPFNO,ESINO,Advance,Basic,TA,DA,Other_allowance,pf,esi,empwork(empid,?,?) as workingdays, emppresent(empid,?,?) as Present,empabsent(empid,?,?) as Absent,(Basic/empwork(empid,?,?))*empabsent(empid,?,?) as oterdeduction  FROM tbl_employeemaster e inner join tbl_designation d on d.Designation_id=e.Designation_id WHERE Status='Active' order by empid desc";

$params = [];
if ($smonth !== null && $syear !== null) {
    $params = [$smonth, $syear, $smonth, $syear, $smonth, $syear, $smonth, $syear, $smonth, $syear];
}
$result = hrms_query($conn, $sql, $params);

?>

<!DOCTYPE html>
<html>
<head>
    <?php     include 'headerlink.php';
    ?>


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
            <div class="col-md-12 pagetitle respading">Salary Management</div>
        </div>



        <div class="row" id="displayarea">

            <div class="col-md-12" style="overflow: auto;">

              <form class="was-validated" method="post" enctype= "multipart/form-data">
    <?php echo hrms_csrf_field(); ?>


<?php
$i = 0;
if ($result instanceof mysqli_result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $i++;


        echo "<div class=\"col-md-6\">
        <div class=\"row\" >
        <div class=\"col-xs-4 col-md-4 sallaryp\">Employee Id  </div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">". hrms_e($row["Employprifix"] . $row["EmployeeNo"]) ."</div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">Employee Name </div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">". hrms_e($row["Emp_Name"]) ."</div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">Designation</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">". hrms_e($row["Designation"]) ."</div>

         <div class=\"col-xs-4 col-md-4 sallaryp\">EPF No.</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">". hrms_e($row["EPFNO"]) ."</div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">ESI No.</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">". hrms_e($row["ESINO"]) ."</div>

        <div class=\"col-xs-4 col-md-4 sallaryp\">No Of Working Days </div>
        <div class=\"col-xs-8 col-md-8 sallaryp\"><input type=\"text\" class=\"form-control\" placeholder=\"Working Days\" name=\"txtworkingdays\" style=\"width:30%;display: initial;\" required value=\"". hrms_e($row["workingdays"]) ."\"> Days</div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">Present</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">". hrms_e($row["Present"]) ." Days</div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">Absent</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\"><input type=\"text\" class=\"form-control\" placeholder=\"Absent\" name=\"txtabsent\" style=\"width:30%;display: initial;\" required value=\"". hrms_e($row["Absent"]) ."\"> Days</div>

         <div class=\"col-xs-4 col-md-4 sallaryp\">Advance</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">". hrms_e($row["Advance"]) ."</div>

        </div>
            </div>

        <div class=\"col-md-6\">
        <div class=\"row\" >
        <div class=\"col-xs-4 col-md-4 sallaryp\">Basic</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">
        <input type=\"text\" class=\"form-control\" placeholder=\"Enter Basic\" required name=\"txtbasic\" value=\"". hrms_e($row["Basic"]) ."\">
        </div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">TA</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\"> <input type=\"text\" class=\"form-control\" placeholder=\"Enter TA\" name=\"txtTA\" required value=\"". hrms_e($row["TA"]) ."\"></div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">DA</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">
        <input type=\"text\" class=\"form-control\" placeholder=\"Enter DA\" required name=\"txtDA\" value=\"". hrms_e($row["DA"]) ."\"></div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">Other allowance</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\"> <input type=\"text\" class=\"form-control\" placeholder=\"Enter Other Allowance\" name=\"txtotherall\" required value=\"". hrms_e($row["Other_allowance"]) ."\"></div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">EPF.</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\"> <input type=\"text\" class=\"form-control\" placeholder=\"Enter EPF\" name=\"txtEPF\" required value=\"". hrms_e($row["pf"]) ."\"></div>
        <div class=\"col-xs-4 col-md-4 sallaryp\">ESI</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\"> <input type=\"text\" class=\"form-control\" placeholder=\"Enter ESI\" name=\"txtESI\" required value=\"". hrms_e($row["esi"]) ."\"></div>

         <div class=\"col-xs-4 col-md-4 sallaryp\">Personal Advance</div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">
        <input type=\"text\" class=\"form-control\" placeholder=\"Personal Advance\" name=\"txtpadvance\" required   ></div>

        <div class=\"col-xs-4 col-md-4 sallaryp\">Other Deduction </div>
        <div class=\"col-xs-8 col-md-8 sallaryp\">
        <input type=\"text\" class=\"form-control\" placeholder=\"Enter Other Deduction\" name=\"txtotherdeduc\" required value=\"". hrms_e($row["oterdeduction"]) ."\"></div>
       </div>
          </div><div class=\"col-md-12\" style=\"height: 2px;background-color: #808080\"></div> ";

    }
} else {
    echo "0 results";
}

?>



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
