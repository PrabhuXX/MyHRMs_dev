<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$cid = isset($_GET['eid']) ? (int) $_GET['eid'] : 0;
$service = [];
$cname = '';
$description = '';

if ($cid !== 0) {
    $service = hrms_query_row($conn,
        "SELECT `PrincipalEmployers_id`, `Principal_Employers`, `Description`, `Status`
         FROM `tbl_principal_employers` WHERE PrincipalEmployers_id = ?",
        [$cid]);

    if ($service === []) {
        header("Location: PrincipalEmployers.php");
        exit;
    }

    $cname = $service['Principal_Employers'];
    $description = $service['Description'];
}

if (isset($_POST['Update']) && $_POST['Update'] === 'Update') {
    hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '') or http_response_code(403) and exit('Invalid CSRF token.');

    $cid = isset($_GET['eid']) ? (int) $_GET['eid'] : 0;
    $cname = $_POST['txtdesignation'];
    $description = $_POST['description'];

    if ($cid !== 0) {
        $result = hrms_query($conn,
            "UPDATE `tbl_principal_employers` SET `Principal_Employers` = ?, `Description` = ? WHERE PrincipalEmployers_id = ?",
            [$cname, $description, $cid]);

        if ($result !== false) {
            echo "<script type=\"text/javascript\">
                  alert(\"Record Updated successfully\");
                  window.location = \"PrincipalEmployers.php\"
                </script>";
        } else {
            if (substr($conn->error, 0, 15) === "Duplicate entry") {
                echo '<script>alert("Sorry, Designation already Exist")</script>';
            } else {
                echo '<script>alert("Sorry, there was an error uploading your recode.")</script>';
            }
        }
    }
}

if (isset($_POST['Cancel'])) {
    header("Location: PrincipalEmployers.php");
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
<?php include 'Sidebar.php'; ?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">
        <div class="row">
            <div class="col-md-12 pagetitle respading">Edit Principal Employers</div>
        </div>

        <div class="row">
            <div class="col-md-4">

                <form class="was-validated" method="post">
                    <?php echo hrms_csrf_field(); ?>

                    <div class="form-group">
                        <label for="uname"> Principal Employers Name:</label>
                        <input type="text" class="form-control" value="<?php echo hrms_e($cname); ?>" placeholder="Enter Designation" name="txtdesignation" required>
                    </div>

                    <div class="form-group">
                        <label for="uname">Description:</label>
                        <textarea name="description" rows="4" class="form-control" placeholder="Enter Description"><?php echo hrms_e($description); ?></textarea>
                    </div>

                    <div class="form-group">
                        <input type="submit" class="btn btn-primary" name="Update" value="Update">
                        <input type="submit" class="btn btn-danger" name="Cancel" value="Cancel">
                    </div>

                </form>

            </div>

            <div class="col-md-8"></div>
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
