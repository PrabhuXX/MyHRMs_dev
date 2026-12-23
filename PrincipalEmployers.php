<?php
declare(strict_types=1);

// Security: session guard + security helpers must be included before any output.
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

// Handle insert (CSRF-protected).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit']) && $_POST['submit'] === 'Submit') {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }

    $employer = $_POST['txtdEmployers'] ?? '';
    $desc = $_POST['description'] ?? '';

    hrms_query($conn,
        "INSERT INTO `tbl_principal_employers` (`Principal_Employers`, `Description`, `Status`) VALUES (?, ?, 'Active')",
        [$employer, $desc]);

    echo '<script>alert("New record created successfully"); window.location="PrincipalEmployers.php";</script>';
    exit;
}

// Handle delete (CSRF-protected).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['desedit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }

    $cid = intval($_POST['desedit']);

    hrms_query($conn,
        "DELETE FROM tbl_principal_employers WHERE PrincipalEmployers_id = ?",
        [$cid]);

    echo "<script type=\"text/javascript\">
              alert(\"Successfully Deleted\");
              window.location = \"PrincipalEmployers.php\"
            </script>";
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
            <div class="col-md-12 pagetitle respading">New Principal Employers</div>
        </div>

        <div class="row">
          <div class="col-md-4">

            <form class="was-validated" method="post" enctype="multipart/form-data">
                <?= hrms_csrf_field() ?>

          <div class="form-group">
            <label for="uname">Principal Employers Name:</label>
            <input type="text" class="form-control"  placeholder="Principal Employers Name" name="txtdEmployers" required>
          </div>

          <div class="form-group">
            <label for="uname">Description:</label>
            <textarea name="description" rows="4" class="form-control" placeholder="Enter Description"></textarea>
          </div>

<div class="form-group">
     <input type="submit" class="btn btn-primary" name="submit" value="Submit">
</div>


</form>

</div>

    <div class="col-md-8 respading">

      <form method="post">
        <?= hrms_csrf_field() ?>


<?php
$i = 0;
$rows = hrms_query_all($conn, "SELECT * FROM tbl_principal_employers ORDER BY PrincipalEmployers_id DESC");

if ($rows):
    foreach ($rows as $row):
        $i++;
?>

<div class="row itemlist">
  <div class="col-xs-2"> <strong><?= hrms_e($i) ?></strong></div>

  <div class="col-xs-10">
  <div class="row">
    <div class="col-md-12"><strong><?= hrms_e($row["Principal_Employers"]) ?></strong></div>
    <div class="col-md-12"><?= hrms_e($row["Description"]) ?></div>
  </div>


<div class="row">
    <div class="col-md-12" style="text-align:right;">
      <span style="padding:5px;">
         <a href="PrincipalEmployersupdate.php?eid=<?= hrms_e($row["PrincipalEmployers_id"]) ?>"><i class="fa fa-pencil-square-o"></i></a></span>

      </span>
      <span style="padding:5px;">
         <button style="background-color:#fff;border: none;color: red;" value="<?= hrms_e($row["PrincipalEmployers_id"]) ?>" name="desedit" type="submit"><i class="fa fa-trash"></i></button>
      </div>
  </div>
 </div>

</div>

<?php
    endforeach;
else:
    echo "0 results";
endif;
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
