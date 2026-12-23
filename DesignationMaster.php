<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$error = '';
$success = '';

if (isset($_POST['submit']) && $_POST['submit'] === 'Submit') {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $Designation = $_POST['txtdesignation'];
        $Basic = $_POST['txtbesic'];
        $NationalHoliday = $_POST['txtNationalHoliday'];
        $PaidLeave = $_POST['txtPaidLeave'];
        $fooding = $_POST['txtfooding'];
        $tiffin = $_POST['txttiffin'];
        $tea = $_POST['txttea'];
        $Bonus = $_POST['txtBonus'];
        $OT = ($Basic / 8) * 2;
        $NA = $_POST['txtNightAllowance'];

        try {
            hrms_query($conn,
                "INSERT INTO `tbl_designation`(`Designation`, `Basic`, `NationalHoliday`, `PaidLeave`,`Bonus`,`Fooding`,`tiffin`,`tea`,`OverTime`,`NA`,`Status`) VALUES (?,?,?,?,?,?,?,?,?,?,'Active')",
                [$Designation, $Basic, $NationalHoliday, $PaidLeave, $Bonus, $fooding, $tiffin, $tea, $OT, $NA]);
            $success = 'New record created successfully';
        } catch (RuntimeException $e) {
            if (stripos($e->getMessage(), 'Duplicate entry') === 0) {
                $error = 'Sorry, Designation already Exist';
            } else {
                $error = 'Sorry, there was an error uploading your record.';
            }
        }
    }
}

if (isset($_POST['desedit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $cid = $_POST['desedit'];
        try {
            hrms_query($conn, "DELETE FROM tbl_designation WHERE Designation_id = ?", [$cid]);
            $success = 'Successfully Deleted';
        } catch (RuntimeException $e) {
            $error = 'Transaction Failed';
        }
    }
}

$designations = hrms_query_all($conn, "SELECT * FROM tbl_designation order by Designation_id desc");

?>

<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php';
    ?>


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
            <div class="col-md-12 pagetitle respading">New Category</div>
        </div>



<div class="row">
  <div class="col-md-4">

    <form class="was-validated" method="post" enctype= "multipart/form-data">
    <?php echo hrms_csrf_field(); ?>

  <div class="form-group">
    <label for="uname">Category Name:</label>
    <input type="text" class="form-control"  placeholder="Enter Designation" name="txtdesignation"    required>

  </div>



  <div class="form-group">
    <label for="uname">Basic:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="Enter Basic" name="txtbesic"  required>

  </div>

  <div class="form-group">
    <label for="uname">National Holiday:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="National Holiday Amount" name="txtNationalHoliday"  required>

  </div>

  <div class="form-group">
    <label for="uname">Paid Leave:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="Paid Leave Amount"
     name="txtPaidLeave"    required>
  </div>



  <div class="form-group">
    <label for="number">Bonus:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="Bonus Amount" name="txtBonus"    required>

  </div>



  <div class="form-group">
    <label for="number">Lunch & Dinner:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="Lunch & Dinner Amount" name="txtfooding"    required>

  </div>

  <div class="form-group">
    <label for="number">Tiffin:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="Tiffin Amount" name="txttiffin"    required>

  </div>

  <div class="form-group">
    <label for="number">Tea:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="Tea Amount" name="txttea"    required>

  </div>

  <div class="form-group">
    <label for="number">Night Allowance:</label>
    <input type="text" onkeypress="return isNumberKey(event)" class="form-control"  placeholder="Night Allowance" name="txtNightAllowance"    required>

  </div>

<div class="form-group">
     <input type="submit" class="btn btn-primary" name="submit" value="Submit">
  </div>


</form>

    </div>

    <div class="col-md-8 respading"  >

      <form method="post">
    <?php echo hrms_csrf_field(); ?>


<?php
$i = 0;
foreach ($designations as $row) {
    $i++;
?>

<div class="row itemlist">
  <div class="col-xs-2"> <strong> <?php echo hrms_e($i) ?></strong></div>

  <div class="col-xs-10">
  <div class="row">
    <div class="col-md-12"><strong><?php echo hrms_e($row["Designation"]) ?></strong></div>
  </div>

 <div class="row">
    <div class="col-xs-6">Basic :<?php echo hrms_e($row["Basic"]) ?></div>
    <div class="col-xs-6">National Holiday :<?php echo hrms_e($row["NationalHoliday"]) ?></div>
    <div class="col-xs-6">Paid Leave :<?php echo hrms_e($row["PaidLeave"]) ?></div>
    <div class="col-xs-6">Bonus :<?php echo hrms_e($row["Bonus"]) ?></div>
    <div class="col-xs-6">Lunch & Dinner :<?php echo hrms_e($row["Fooding"]) ?></div>
    <div class="col-xs-6">OT :<?php echo hrms_e($row["OverTime"]) ?></div>
    <div class="col-xs-6">Tea :<?php echo hrms_e($row["tea"]) ?></div>
    <div class="col-xs-6">Night Allowance: :<?php echo hrms_e($row["NA"]) ?></div>
    <div class="col-xs-6">Tiffin :<?php echo hrms_e($row["tiffin"]) ?></div>


  </div>

<div class="row">
    <div class="col-md-12" style="text-align:right;">
      <span style="padding:5px;">


         <a  href="EditDesignation.php?eid=<?php echo hrms_e($row["Designation_id"]) ?>"><i class="fa fa-pencil-square-o"></i></a></span>


        </span>
        <span style="padding:5px;">
           <button style="background-color:#fff;border: none;color: red;" value="<?php echo hrms_e($row["Designation_id"]) ?>" name="desedit"><i class="fa fa-trash" ></i></button>

       </div>
  </div>








      <?php

}
if (empty($designations)) {
    echo "<tr><td colspan=\"3\">0 results</td></tr>";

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
