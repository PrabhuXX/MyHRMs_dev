<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$atcid = isset($_GET['atcid']) ? (int) $_GET['atcid'] : 0;
$result = [];
$service = [];

if (isset($_POST['submit'])) {
    hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '') or http_response_code(403) and exit('Invalid CSRF token.');

    $year = isset($_POST['year']) ? (int) $_POST['year'] : 0;
    $month = isset($_POST['month']) ? (int) $_POST['month'] : 0;
    $serchdate = sprintf('%04d-%02d-01', $year, $month);

    $sql = "SELECT a.Dailyotid, a.Othour, a.OT_Amount, a.Date, l.loginid, a.Entry_Date
            FROM tbl_dailyotmanagement a
            INNER JOIN tbl_login l ON l.id = a.Entry_by
            WHERE DATE_FORMAT(a.Date, '%m-%Y') = DATE_FORMAT(?, '%m-%Y')
              AND a.empid = ?
            ORDER BY a.Date DESC";
    $result = hrms_query_all($conn, $sql, [$serchdate, $atcid]);

    $service = hrms_query_row($conn,
        "SELECT e.empid, e.Employprifix, e.EmployeeNo, d.Designation, e.Emp_Name, e.Contact1, e.Contact2, e.Email, e.Photo, e.Gender
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status = 'Active' AND e.empid = ?",
        [$atcid]);
} else {
    $sql = "SELECT a.Dailyotid, a.Othour, a.OT_Amount, a.Date, l.loginid, a.Entry_Date
            FROM tbl_dailyotmanagement a
            INNER JOIN tbl_login l ON l.id = a.Entry_by
            WHERE DATE_FORMAT(a.Date, '%m-%Y') = DATE_FORMAT(NOW(), '%m-%Y')
              AND a.empid = ?
            ORDER BY a.Date DESC";
    $result = hrms_query_all($conn, $sql, [$atcid]);

    $service = hrms_query_row($conn,
        "SELECT e.empid, e.Employprifix, e.EmployeeNo, d.Designation, e.Emp_Name, e.Contact1, e.Contact2, e.Email, e.Photo, e.Gender
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status = 'Active' AND e.empid = ?",
        [$atcid]);
}

if ($service === []) {
    header("Location: AttendanceReport.php");
    exit;
}

$empid = $service['Employprifix'] . $service['EmployeeNo'];
$cname = $service['Emp_Name'];
$Desc = $service['Designation'];
$cimage = 'Files/' . $service['Photo'];
$contno = $service['Contact1'] . ', ' . $service['Contact2'];
$email = $service['Email'];
$gender = $service['Gender'];

?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

    <script>
        function designexcel()
        {
            $("#tableemprecord").table2excel({
                filename: "EmployeeOTDetails.xls"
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

<?php include 'searchmonth.php'; ?>

      <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-md-8 ">OT Report</div>
            <div class="col-md-4 " style="text-align: right;">

             <button onclick="designexcel();return false;" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>
             <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>


           </div>


        </div>


        <div class="row" id="displayarea">

 <div class="col-md-12" style="padding: 10px 30px;">

 <div class="row" style="border: solid 2px #808080;padding-top: 10px;padding-bottom: 10px;">




   <div class="col-md-3">
    <img class="img-thumbnail" style="width:100%;" src="<?php echo hrms_e($cimage); ?>" >
   </div>

      <div class="col-md-9">


<div class="row" style="padding-bottom: 10px;">
<div class="col-md-3"><label for="uname">Employee ID :</label></div>
<div class="col-md-9"><?php echo hrms_e($empid); ?></div>
</div>

<div class="row" style="padding-bottom: 10px;">
<div class="col-md-3"><label for="uname">Name :</label></div>
<div class="col-md-9"><?php echo hrms_e($cname); ?></div>
</div>


  <div class="row" style="padding-bottom: 10px;">
  <div class="col-md-3"><label for="uname">Designation :</label></div>
  <div class="col-md-9"><?php echo hrms_e($Desc); ?></div>
</div>


  <div class="row" style="padding-bottom: 10px;">
  <div class="col-md-3"><label for="uname">Gender :</label></div>
  <div class="col-md-9"><?php echo hrms_e($gender); ?></div>
</div>

<div class="row" style="padding-bottom: 10px;">
<div class="col-md-3"><label for="uname">Contact No :</label></div>
<div class="col-md-9"><?php echo hrms_e($contno); ?></div>
</div>


  <div class="row" style="padding-bottom: 10px;">
  <div class="col-md-3"><label for="uname">Email :</label></div>
  <div class="col-md-9"><?php echo hrms_e($email); ?></div>
</div>



    </div>


 </div>

 </div>




            <div class="col-md-12">

              <form class="was-validated" method="post" enctype="multipart/form-data">
                <?php echo hrms_csrf_field(); ?>

                <table id="tableemprecord" class="table stats-table "><tr><th>Sl No.</th><th>OT Hour</th><th>OT Cost</th><th>Date</th><th>Entry By</th><th>Entry Date</th></tr>

<?php

$i = 0;
foreach ($result as $row) {
    $i++;
    echo "<tr><td>" . hrms_e($i) . "</td><td>" . hrms_e($row["Othour"]) . " Hour</td><td>" . hrms_e($row["OT_Amount"]) . "</td><td>" . hrms_e($row["Date"]) . "</td><td>" . hrms_e($row["loginid"]) . "</td><td>" . hrms_e($row["Entry_Date"]) . "</td></tr>";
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
