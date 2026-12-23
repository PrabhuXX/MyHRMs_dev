<?php
declare(strict_types=1);

/**
 * Usercreation — production-hardened.
 *
 * Security controls applied:
 *   * Authentication + session hardening via session.php; Admin-only gate kept.
 *   * CSRF protection on both forms (insert user + status toggle).
 *   * All SQL via prepared statements (hrms_query / hrms_query_all) — no string
 *     interpolation of user input.
 *   * Passwords hashed with hrms_hash_password() on write; never echoed back.
 *   * All DB output escaped with hrms_e() (XSS prevention); stripslashes() removed.
 */

require_once 'session.php';
require_once 'connection.php';

if ($_SESSION['usertype'] ?? '' !== 'Admin') {
    header("location: Home.php");
    exit;
}

$csrf = hrms_csrf_token();
$insertSuccess = '';
$insertError   = '';
$statusSuccess = '';
$statusError   = '';

// ---------- Insert new user ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $insertError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $txtuserid  = trim((string)($_POST['txtuserid'] ?? ''));
        $txtpassword = trim((string)($_POST['txtpassword'] ?? ''));

        if ($txtuserid === '' || $txtpassword === '') {
            $insertError = 'User Id and Password are required.';
        } else {
            try {
                hrms_query($conn,
                    "INSERT INTO `tbl_login` (`loginid`, `password`, `UserType`, `Status`)
                     VALUES (?, ?, 'User', 'Active')",
                    [$txtuserid, hrms_hash_password($txtpassword)]);
                $insertSuccess = 'New record created successfully.';
            } catch (Throwable $e) {
                if (strpos($conn->error ?? '', 'Duplicate entry') === 0) {
                    $insertError = 'Sorry, User Id already exists.';
                } else {
                    $insertError = 'Sorry, there was an error saving the record.';
                    error_log('HRMS user creation failed: ' . $e->getMessage());
                }
            }
        }
    }
}

// ---------- Toggle user status ----------
if (isset($_POST['chngsts'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $statusError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $cid = (int)($_POST['chngsts']);
        try {
            $service = hrms_query_row($conn,
                "SELECT `id`, `loginid`, `Status`, `UserType` FROM `tbl_login` WHERE `id` = ? LIMIT 1",
                [$cid]);
            if ($service) {
                if ($service['UserType'] !== 'Admin') {
                    $newStatus = ($service['Status'] === 'Active') ? 'De-Active' : 'Active';
                    hrms_query($conn,
                        "UPDATE `tbl_login` SET `Status` = ? WHERE `id` = ?",
                        [$newStatus, $cid]);
                    $statusSuccess = 'User ' . ($newStatus === 'Active' ? 'Active' : 'De-Active') . ' successfully.';
                } else {
                    $statusError = 'You cannot de-activate this user.';
                }
            } else {
                $statusError = 'User not found.';
            }
        } catch (Throwable $e) {
            $statusError = 'Status change failed.';
            error_log('HRMS user status change failed: ' . $e->getMessage());
        }
    }
}

// ---------- User listing ----------
$users = hrms_query_all($conn,
    "SELECT `id`, `loginid`, `Status`, `UserType` FROM `tbl_login` ORDER BY `id`");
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
            <div class="col-md-12 pagetitle respading">New User</div>
        </div>



<div class="row">
  <div class="col-md-4">

    <form class="was-validated" method="post" enctype="multipart/form-data">
        <?php echo hrms_csrf_field(); ?>

        <?php if ($insertSuccess !== ''): ?>
            <div style="color: green; margin: 8px 0;"><?php echo hrms_e($insertSuccess); ?></div>
        <?php endif; ?>
        <?php if ($insertError !== ''): ?>
            <div style="color: red; margin: 8px 0;"><?php echo hrms_e($insertError); ?></div>
        <?php endif; ?>


  <div class="form-group">
    <label for="uname">User Id :</label>
    <input type="text" class="form-control"  placeholder="Enter User Id" name="txtuserid"    required>

  </div>





  <div class="form-group">
    <label for="uname">Password:</label>
    <input type="password"  class="form-control"  placeholder="Enter Password" name="txtpassword"  required>

  </div>























<div class="form-group">
     <input type="submit" class="btn btn-primary" name="submit" value="Submit">
  </div>





</form>

    </div>

    <div class="col-md-8 respading"  >

      <form method="post">
        <?php echo hrms_csrf_field(); ?>

        <?php if ($statusSuccess !== ''): ?>
            <div style="color: green; margin: 8px 0;"><?php echo hrms_e($statusSuccess); ?></div>
        <?php endif; ?>
        <?php if ($statusError !== ''): ?>
            <div style="color: red; margin: 8px 0;"><?php echo hrms_e($statusError); ?></div>
        <?php endif; ?>


<table class="table stats-table ">

  <tr><th>Sl No</th>
  <th>User Name</th>
  <th>User Type</th>
  <th>Edit</th>
  <th>Status</th></tr>



<?php
$i = 0;
foreach ($users as $row):
    $i++;
?>


 <tr>
  <td><?php echo hrms_e($i); ?></td>
  <td><?php echo hrms_e($row["loginid"]); ?></td>
  <td><?php echo hrms_e($row["UserType"]); ?></td>
  <td><a href="useredit.php?eid=<?php echo hrms_e($row["id"]); ?>"><i class="fa fa-pencil-square-o"></i></a></td>
  <td> <button class="btn btn-primary" value="<?php echo hrms_e($row["id"]); ?>" name="chngsts"> <?php echo hrms_e($row["Status"]); ?> </button></td>
 </tr>



<?php
endforeach;

if (count($users) === 0):
?>
<tr><td colspan="5">0 results</td></tr>
<?php endif; ?>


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
<script src="jquery.nicescroll.js"></script>
<!--[if lte IE 8]><script language="javascript" type="text/javascript" src="js/flot-chart/excanvas.min.js"></script><![endif]-->
<script src="js/jquery.scrollTo.js"></script>
</body>
</html>
