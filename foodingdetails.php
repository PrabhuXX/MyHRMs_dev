<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$error = '';
$success = '';

$empid = $_GET['atcid'] ?? '';
$cname = '';
$Desc = '';
$cimage = '';
$contno = '';
$email = '';
$gender = '';
$result = null;

if ($empid !== '') {
    if (isset($_POST['submit'])) {
        if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
            $error = 'Invalid CSRF token.';
        } else {
            $month = $_POST['month'] ?? '';
            $year = $_POST['year'] ?? '';
            $serchdate = ($year !== '' && $month !== '') ? $year . '-' . $month . '-01' : '';

            $sql = "SELECT a.Dailyfooding_id, a.Foodingamount, a.Date, l.loginid, a.Entry_Date FROM tbl_dailyfooding a INNER JOIN tbl_login l ON l.id = a.Entry_by WHERE empid = ?";
            $params = [$empid];

            if ($serchdate !== '') {
                $sql .= " AND DATE_FORMAT(a.Date, '%m-%Y') = DATE_FORMAT(?, '%m-%Y')";
                $params[] = $serchdate;
            }

            $sql .= " ORDER BY Date DESC";
            $result = hrms_query($conn, $sql, $params);
        }
    } else {
        $sql = "SELECT a.Dailyfooding_id, a.Foodingamount, a.Date, l.loginid, a.Entry_Date FROM tbl_dailyfooding a INNER JOIN tbl_login l ON l.id = a.Entry_by WHERE empid = ? AND DATE_FORMAT(a.Date, '%m-%Y') = DATE_FORMAT(now(), '%m-%Y') ORDER BY Date DESC";
        $result = hrms_query($conn, $sql, [$empid]);
    }

    $sqlemp = "SELECT empid, Employprifix, EmployeeNo, d.Designation, Emp_Name, Contact1, Contact2, Email, Photo, Gender FROM tbl_employeemaster e INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id WHERE e.Status='Active' AND empid = ?";
    $service = hrms_query_row($conn, $sqlemp, [$empid]);

    if ($service) {
        $empid = $service['Employprifix'] . $service['EmployeeNo'];
        $cname = $service['Emp_Name'];
        $Desc = $service['Designation'];
        $cimage = "Files/" . $service['Photo'];
        $contno = $service['Contact1'] . ', ' . $service['Contact2'];
        $email = $service['Email'];
        $gender = $service['Gender'];
    } else {
        header("location: AttendanceReport.php");
        exit;
    }
}

?>

<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

    <script>
        function designexcel() {
            $("#tableemprecord").table2excel({
                filename: "EmployeeFoodingDetails.xls"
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
            <div class="col-md-8 ">Fooding Report</div>
            <div class="col-md-4 " style="text-align: right;">

             <button onclick="designexcel();return false;" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>
             <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>


           </div>


        </div>


        <div class="row" id="displayarea">

 <div class="col-md-12" style="padding: 10px 30px:">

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

                <table id="tableemprecord" class="table stats-table "><tr><th>Sl No.</th><th>Fooding Cost</th><th>Date</th><th>Entry By</th><th>Entry Date</th></tr>



<?php

$i = 0;
if ($result instanceof mysqli_result && $result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $i++;


        echo "<tr><td>" . hrms_e($i) . "</td><td>" . hrms_e($row["Foodingamount"]) . "</td><td>" . hrms_e($row["Date"]) . "</td><td>" . hrms_e($row["loginid"]) . "</td><td>" . hrms_e($row["Entry_Date"]) . "</td></tr>";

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
