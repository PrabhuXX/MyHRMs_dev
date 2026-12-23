<?php
declare(strict_types=1);

/**
 * useredit — production-hardened.
 *
 * Security controls applied:
 *   * Authentication + session hardening via session.php (require_once).
 *   * CSRF protection on the update form (hrms_verify_csrf / hrms_csrf_field).
 *   * All SQL via prepared statements (hrms_query / hrms_query_all) — no string
 *     interpolation of user input; $_GET['eid'] is bound as a parameter.
 *   * Passwords hashed with hrms_hash_password() on write; the stored hash is
 *     never echoed back into the form (XSS + credential leak prevention).
 *   * All DB output escaped with hrms_e(); stripslashes() removed.
 */

require_once 'session.php';
require_once 'connection.php';

$csrf = hrms_csrf_token();

$eid = isset($_GET['eid']) ? (int)$_GET['eid'] : 0;
$user = [];
$loadError = '';
$updateSuccess = '';
$updateError   = '';

// ---------- Load user for editing ----------
if ($eid > 0) {
    try {
        $user = hrms_query_row($conn,
            "SELECT `id`, `loginid`, `UserType`, `Status` FROM `tbl_login` WHERE `id` = ? LIMIT 1",
            [$eid]);
        if ($user === []) {
            $loadError = 'User not found.';
        }
    } catch (Throwable $e) {
        $loadError = 'Unable to load user.';
        error_log('HRMS user edit load failed: ' . $e->getMessage());
    }
} else {
    $loadError = 'No user id provided.';
}

// ---------- Update user ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $updateError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $editEid = (int)($_GET['eid'] ?? 0);
        if ($editEid <= 0) {
            $updateError = 'Invalid user id.';
        } else {
            $userid = trim((string)($_POST['txtuserid'] ?? ''));
            $pwd    = trim((string)($_POST['txtpassword'] ?? ''));

            if ($userid === '') {
                $updateError = 'User Id is required.';
            } else {
                try {
                    if ($pwd !== '') {
                        // New password supplied: hash it before storing.
                        hrms_query($conn,
                            "UPDATE `tbl_login` SET `loginid` = ?, `password` = ? WHERE `id` = ?",
                            [$userid, hrms_hash_password($pwd), $editEid]);
                    } else {
                        // Password left blank: only change the login id.
                        hrms_query($conn,
                            "UPDATE `tbl_login` SET `loginid` = ? WHERE `id` = ?",
                            [$userid, $editEid]);
                    }
                    $updateSuccess = 'User updated successfully.';
                    $user = hrms_query_row($conn,
                        "SELECT `id`, `loginid`, `UserType`, `Status` FROM `tbl_login` WHERE `id` = ? LIMIT 1",
                        [$editEid]);
                } catch (Throwable $e) {
                    $updateError = 'Update failed.';
                    error_log('HRMS user edit update failed: ' . $e->getMessage());
                }
            }
        }
    }
}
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
            <div class="col-md-12 pagetitle respading">Edit User</div>
        </div>



<?php if ($loadError !== ''): ?>
    <div style="color: red; margin: 8px 0;"><?php echo hrms_e($loadError); ?></div>
<?php endif; ?>

<?php if ($updateSuccess !== ''): ?>
    <div style="color: green; margin: 8px 0;"><?php echo hrms_e($updateSuccess); ?></div>
<?php endif; ?>
<?php if ($updateError !== ''): ?>
    <div style="color: red; margin: 8px 0;"><?php echo hrms_e($updateError); ?></div>
<?php endif; ?>

<div class="row">
  <div class="col-md-4">

    <form class="was-validated" method="post" enctype="multipart/form-data">
        <?php echo hrms_csrf_field(); ?>


  <div class="form-group">
    <label for="uname">User Id :</label>
    <input type="text" class="form-control"  placeholder="Enter User Id" name="txtuserid"
           value="<?php echo hrms_e($user['loginid'] ?? ''); ?>"    required>

  </div>





  <div class="form-group">
    <label for="uname">Password:</label>
    <input type="password"  class="form-control"  placeholder="Enter New Password" name="txtpassword">

  </div>























<div class="form-group">
     <input type="submit" class="btn btn-primary" name="submit" value="Submit">
  </div>



</form>

    </div>

    <div class="col-md-8 respading"  ">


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
