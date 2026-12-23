<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$today = date('Y-m-d');

$cid = (int)($_GET['salid'] ?? 0);

$cimage = '';
$empid = '';
$cname = '';
$Desc = '';
$contno = '';
$email = '';
$gender = '';
$OT = '';
$msg = '';

if ($cid <= 0) {
    header('Location: OTManagement.php');
    exit;
}

// Fetch employee info
try {
    $service = hrms_query_row($conn,
        "SELECT empid, Employprifix, EmployeeNo, d.Designation, Emp_Name, Contact1, Contact2, Email, Photo, Gender, d.OverTime
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status = 'Active' AND e.empid = ?",
        [$cid]);
} catch (Throwable $e) {
    $service = [];
}

if (empty($service)) {
    header('Location: OTManagement.php');
    exit;
}

$empid = $service['Employprifix'] . $service['EmployeeNo'];
$cname = $service['Emp_Name'];
$Desc = $service['Designation'];
$cimage = 'Files/' . $service['Photo'];
$contno = $service['Contact1'] . ', ' . $service['Contact2'];
$email = $service['Email'];
$gender = $service['Gender'];
$OT = $service['OverTime'] ?? '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submitadvance'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $othoure = (int)($_POST['Othoure'] ?? 0);
    $otminute = (int)($_POST['Otminute'] ?? 0);
    $otdate = $_POST['date'] ?? '';
    $entryby = $_SESSION['loginid'] ?? '';

    $othoure = ($othoure < 0) ? 0 : $othoure;
    $otminute = ($otminute < 0) ? 0 : ($otminute > 59 ? 59 : $otminute);

    $othour_str = (string)$othoure . '.' . str_pad((string)$otminute, 2, '0', STR_PAD_LEFT);

    $OTmincost = (($otminute / 60) * $OT);
    $OThcost = $othoure * $OT;
    $totalcost = $OTmincost + $OThcost;

    $ottime = ($othoure * 60) + $otminute;

    try {
        // Delete existing OT record for this employee/date, then insert new one
        hrms_query($conn,
            'DELETE FROM tbl_dailyotmanagement WHERE empid = ? AND DATE(Date) = DATE(?)',
            [$cid, $otdate]);
        hrms_query($conn,
            "INSERT INTO tbl_dailyotmanagement (empid, Othour, OT_Amount, Date, Entry_Date, Entry_by)
             VALUES (?, ?, ?, ?, now(), ?)",
            [$cid, $othour_str, $totalcost, $otdate, $entryby]);

        echo "<script type=\"text/javascript\">
              alert(\"OT Time Added successfully\");
              window.location = \"OTManagement.php\"
            </script>";
    } catch (Throwable $e) {
        $msg = 'Sorry, there was an error uploading your record.';
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>
    <script type="text/javascript">

      function isNumberKey(evt)
      {
         var charCode = (evt.which) ? evt.which : evt.keyCode;
         if (charCode != 46 && charCode > 31
            && (charCode < 48 || charCode > 57))
             return false;

         return true;
      }

    </script>
</head>
<body>
<section id="container">

<?php  include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php';?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">
        <div class="row">
            <div class="col-md-12 pagetitle respading">Over Time Manage</div>
        </div>



<div class="row">



  <div class="col-md-8 row">

    <div class="col-md-3">
    <img class="img-thumbnail" style="width:100%;" src="<?php echo hrms_e($cimage); ?>" >
   </div>

    <div class="col-md-9">

<div class="row" style="padding-bottom: 10px;">
<div class="col-md-3"><label for="uname">Employee ID :</label></div>
<div class="col-md-9"><?php echo hrms_e($empid); ?>


</div>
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


   <div class="col-md-10">
    <form class="was-validated" method="post">
            <?php echo hrms_csrf_field(); ?>
            <input type="hidden" name="salid" value="<?php echo hrms_e($cid); ?>">
            <div  style="padding: 10px; padding-top: 10px;border: 1px solid #b1aeae;">

<div class="row" style="padding-top: 10px;">
 <div class="col-md-3 col-xs-4"><label for="uname">Date :</label></div>
 <div class="col-md-6 col-xs-8">
   <input type="Date" name="date" class="form-control" value="<?php echo hrms_e($today); ?>" required="">
 </div>
</div>
<div class="row" style="padding-top: 10px;">
 <div class="col-md-3 col-xs-4"><label for="uname">OT Time :</label></div>
 <div class="col-md-6 col-xs-8 row">
  <div class="col-xs-5" style="padding-right: 0px;">
    <input type="number" name="Othoure" class="form-control" placeholder="HH" required="" >
  </div>
  <div class="col-xs-5" style="padding-left: 0px;">
    <input id="inputTxt" type="number" name="Otminute" class="form-control" placeholder="MM" required="" >
  </div>

   <!--<input type="number" name="Ottime" class="form-control" required="" >-->
 </div>
</div>



<div class="row" style="padding-top: 10px;">
 <input type="hidden" name="HIDotamt" value="<?php echo hrms_e($OT); ?>">
<div class="col-md-3 col-xs-4"></div>
<div class="col-md-6 col-xs-8" >
  <input type="submit" class="btn btn-primary" name="submitadvance" value="Submit">
  <input type="submit" class="btn btn-danger" name="Cancel" value="Cancel">
</div>
</div>
</div>

      </form>

   </div>

    </div>



    <div class="col-md-4" style="padding: 0px;">

       <table class="table stats-table "><tr><th>Sl No.</th><th>OT Hour</th><th>OT Cost</th><th>Date</th></tr>



<?php
try {
    $result = hrms_query_all($conn,
        "SELECT `Dailyotid`, `empid`, `Othour`, `OT_Amount`, DATE_FORMAT(Date, '%d-%m-%Y') as Date
         FROM `tbl_dailyotmanagement`
         WHERE DATE_FORMAT(Date, '%Y-%m') = DATE_FORMAT(now(), '%Y-%m') AND empid = ?
         ORDER BY Date desc",
        [$cid]);

    $i = 0;
    if (count($result) > 0) {
        foreach ($result as $row) {
            $i++;
            echo "<tr><td>" . $i . "</td><td>" . hrms_e($row["Othour"]) . "</td><td>" . hrms_e($row["OT_Amount"]) . "</td><td>" . hrms_e($row["Date"]) . "</td></tr>";
        }
    } else {
        echo "<tr><td colspan=\"4\">0 results</td></tr>";
    }
} catch (Throwable $e) {
    echo "<tr><td colspan=\"4\">Error loading records.</td></tr>";
}
?>


                </table>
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
