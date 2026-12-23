<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$atcid = (int)($_GET['atcid'] ?? 0);

if ($atcid <= 0) {
    header('Location: AttendanceReport.php');
    exit;
}

$cimage = '';
$empid = '';
$cname = '';
$Desc = '';
$contno = '';
$email = '';
$gender = '';
$result = [];
$msg = '';

// Fetch employee info
try {
    $service = hrms_query_row($conn,
        "SELECT empid, Employprifix, EmployeeNo, d.Designation, Emp_Name, Contact1, Contact2, Email, Photo, Gender
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status = 'Active' AND e.empid = ?",
        [$atcid]);
} catch (Throwable $e) {
    $service = [];
}

if (empty($service)) {
    header('Location: AttendanceReport.php');
    exit;
}

$empid = $service['Employprifix'] . $service['EmployeeNo'];
$cname = $service['Emp_Name'];
$Desc = $service['Designation'];
$cimage = 'Files/' . $service['Photo'];
$contno = $service['Contact1'] . ', ' . $service['Contact2'];
$email = $service['Email'];
$gender = $service['Gender'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $year = (int)($_POST['year'] ?? 0);
    $month = (int)($_POST['month'] ?? 0);

    if ($year < 2000 || $year > 2100 || $month < 1 || $month > 12) {
        $msg = 'Invalid month or year selected.';
    } else {
        $serchdate = $year . '-' . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . '-01';

        try {
            $result = hrms_query_all($conn,
                "SELECT a.Attendance_id, a.Status, a.Date, l.loginid
                 FROM tbl_attendance a
                 INNER JOIN tbl_login l ON l.id = a.Entryby
                 WHERE DATE_FORMAT(a.Date, '%m-%Y') = DATE_FORMAT(?, '%m-%Y')
                   AND a.empid = ?
                 ORDER BY a.Date DESC",
                [$serchdate, $atcid]);
        } catch (Throwable $e) {
            $msg = 'Error loading attendance records.';
        }
    }
} else {
    // Default: current month/year
    $year = (int)date('Y');
    $month = (int)date('m');
    $serchdate = $year . '-' . str_pad((string)$month, 2, '0', STR_PAD_LEFT) . '-01';

    try {
        $result = hrms_query_all($conn,
            "SELECT a.Attendance_id, a.Status, a.Date, l.loginid
             FROM tbl_attendance a
             INNER JOIN tbl_login l ON l.id = a.Entryby
             WHERE DATE_FORMAT(a.Date, '%m-%Y') = DATE_FORMAT(?, '%m-%Y')
               AND a.empid = ?
             ORDER BY a.Date DESC",
            [$serchdate, $atcid]);
    } catch (Throwable $e) {
        $msg = 'Error loading attendance records.';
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
                  filename: "EmployeeAttendance.xls"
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

<?php include 'searchmonth.php';?>

      <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-md-8 ">Attendance Report</div>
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
                <input type="hidden" name="atcid" value="<?php echo hrms_e($atcid); ?>">

                  <table id="tableemprecord" class="table stats-table "><tr><th>Sl No.</th><th>Status</th><th>Entry By</th><th>Date</th></tr>

<?php

if ($msg !== '') {
    echo '<tr><td colspan="4" style="color: red;">' . hrms_e($msg) . '</td></tr>';
}

if (is_array($result) && count($result) > 0) {
    $i = 0;
    foreach ($result as $row) {
        $i++;
        echo "<tr><td>" . $i . "</td><td>" . hrms_e($row["Status"]) . "</td><td>" . hrms_e($row["loginid"]) . "</td><td>" . hrms_e($row["Date"]) . "</td></tr>";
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
