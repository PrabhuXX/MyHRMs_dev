<?php
declare(strict_types=1);

// Security: session guard + security helpers must be included before any output.
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$eid = intval($_GET['eid'] ?? 0);

$cname = '';
$Basic = '';
$NationalHoliday = '';
$PaidLeave = '';
$Bonus = '';
$Fooding = '';
$tiffin = '';
$tea = '';
$NA = '';

if ($eid > 0) {
    $service = hrms_query_row($conn,
        "SELECT * FROM tbl_designation WHERE Designation_id = ?",
        [$eid]);

    if ($service) {
        $cname = $service['Designation'];
        $Basic = $service['Basic'];
        $NationalHoliday = $service['NationalHoliday'];
        $PaidLeave = $service['PaidLeave'];
        $Bonus = $service['Bonus'];
        $Fooding = $service['Fooding'];
        $tiffin = $service['tiffin'];
        $tea = $service['tea'];
        $NA = $service['NA'];
    } else {
        header("location: DesignationMaster.php");
        exit;
    }
} else {
    header("location: DesignationMaster.php");
    exit;
}

// Handle update submission (CSRF-protected).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['Update']) && $_POST['Update'] === 'Update') {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }

    $eid = intval($_GET['eid'] ?? 0);
    $cname = $_POST['txtdesignation'] ?? '';
    $Basic = $_POST['txtbesic'] ?? '';
    $NationalHoliday = $_POST['txtNationalHoliday'] ?? '';
    $PaidLeave = $_POST['txtPaidLeave'] ?? '';
    $Bonus = $_POST['txtBonus'] ?? '';
    $Fooding = $_POST['txtFooding'] ?? '';
    $tiffin = $_POST['txttiffin'] ?? '';
    $tea = $_POST['txttea'] ?? '';
    $NA = $_POST['txtNightAllowance'] ?? '';
    $OT = ($Basic / 8) * 2;

    hrms_query($conn,
        "UPDATE `tbl_designation` SET `Designation`=?, `Basic`=?, `NationalHoliday`=?, `PaidLeave`=?, `OverTime`=?, `Bonus`=?, `Fooding`=?, `tiffin`=?, `tea`=?, `NA`=? WHERE Designation_id = ?",
        [$cname, $Basic, $NationalHoliday, $PaidLeave, $OT, $Bonus, $Fooding, $tiffin, $tea, $NA, $eid]);

    echo "<script type=\"text/javascript\">
              alert(\"Record Updated successfully\");
              window.location = \"DesignationMaster.php\"
            </script>";
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['Cancel'])) {
    header("location: DesignationMaster.php");
    exit;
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

<?php include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php';?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">
        <div class="row">
            <div class="col-md-12 pagetitle respading">Edit Category</div>
        </div>

        <div class="row">
          <div class="col-md-4">

            <form class="was-validated" method="post">
                <?= hrms_csrf_field() ?>

   <div class="form-group">
    <label for="uname">Category Name:</label>
    <input type="text" class="form-control" value="<?= hrms_e($cname) ?>" placeholder="Enter Designation" name="txtdesignation" required>
   </div>

   <div class="form-group">
    <label for="uname">Basic:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" value="<?= hrms_e($Basic) ?>" placeholder="Enter Basic" name="txtbesic" required>
   </div>

   <div class="form-group">
    <label for="uname">National Holiday:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" value="<?= hrms_e($NationalHoliday) ?>" placeholder="Enter National Holiday" name="txtNationalHoliday" required>
   </div>

   <div class="form-group">
    <label for="uname">Paid Leave:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" value="<?= hrms_e($PaidLeave) ?>" placeholder="Enter Paid Leave" name="txtPaidLeave" required>
   </div>

   <div class="form-group">
    <label for="uname">Bonus:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" value="<?= hrms_e($Bonus) ?>" placeholder="Enter Bonus" name="txtBonus" required>
   </div>

   <div class="form-group">
    <label for="uname">Lunch & Dinner:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" value="<?= hrms_e($Fooding) ?>" placeholder="Enter Lunch & Dinner" name="txtFooding" required>
   </div>

   <div class="form-group">
    <label for="uname">Tiffin:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" value="<?= hrms_e($tiffin) ?>" placeholder="Enter Tiffin" name="txttiffin" required>
   </div>

   <div class="form-group">
    <label for="uname">Tea:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" value="<?= hrms_e($tea) ?>" placeholder="Enter Tea" name="txttea" required>
   </div>

<div class="form-group">
    <label for="number">Night Allowance:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control" placeholder="Night Allowance" name="txtNightAllowance" value="<?= hrms_e($NA) ?>" required>
  </div>

  <div class="form-group">
   <input type="submit" class="btn btn-primary" name="Update" value="Update">
  <input type="submit" class="btn btn-danger" name="Cancel" value="Cancel">
  </div>

</form>

</div>

    <div class="col-md-8">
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
