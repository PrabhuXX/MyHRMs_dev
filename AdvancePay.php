<?php
declare(strict_types=1);

// Security: session guard + security helpers must be included before any output.
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$cid = intval($_GET['salid'] ?? 0);

$empid = '';
$cname = '';
$Desc = '';
$cimage = '';
$contno = '';
$email = '';
$gender = '';

if ($cid > 0) {
    $service = hrms_query_row($conn,
        "SELECT e.empid, e.Employprifix, e.EmployeeNo, d.Designation, e.Emp_Name, e.Contact1, e.Contact2, e.Email, e.Photo, e.Gender
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status='Active' AND e.empid = ?",
        [$cid]);

    if ($service) {
        $empid = $service['Employprifix'] . $service['EmployeeNo'];
        $cname = $service['Emp_Name'];
        $Desc = $service['Designation'];
        $cimage = "Files/" . $service['Photo'];
        $contno = $service['Contact1'] . ', ' . $service['Contact2'];
        $email = $service['Email'];
        $gender = $service['Gender'];
    } else {
        header("location: AdvanceSalary.php");
        exit;
    }
} else {
    header("location: AdvanceSalary.php");
    exit;
}

// Handle advance submission (CSRF-protected).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submitadvance'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }

    $advanceamt = floatval($_POST['txt_advance'] ?? 0);
    $DescNote = $_POST['txt_NOTE'] ?? '';
    $entryby = $_SESSION['loginid'] ?? '';

    hrms_query($conn,
        "UPDATE tbl_employeemaster SET Advance = Advance + ? WHERE empid = ?",
        [$advanceamt, $cid]);

    hrms_query($conn,
        "INSERT INTO tbl_advance (empid, Amount, Note, Date, Entry_by) VALUES (?, ?, ?, NOW(), ?)",
        [$cid, $advanceamt, $DescNote, $entryby]);

    echo '<script>alert("Record Updated successfully"); window.location="AdvanceSalary.php";</script>';
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>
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
            <div class="col-md-12 pagetitle respading">Advance Salary Pay</div>
        </div>

        <div class="row">

            <div class="col-md-4">
                <img class="img-thumbnail" style="width:100%;" src="<?= hrms_e($cimage) ?>">
            </div>

            <div class="col-md-8">
                <form class="was-validated" method="post">
                    <?= hrms_csrf_field() ?>
                    <div class="row" style="padding-bottom: 10px;">
                        <div class="col-md-3"><label for="uname">Employee ID :</label></div>
                        <div class="col-md-9"><?= hrms_e($empid) ?></div>
                    </div>

                    <div class="row" style="padding-bottom: 10px;">
                        <div class="col-md-3"><label for="uname">Employee Name :</label></div>
                        <div class="col-md-9"><?= hrms_e($cname) ?></div>
                    </div>

                    <div class="row" style="padding-bottom: 10px;">
                        <div class="col-md-3"><label for="uname">Designation :</label></div>
                        <div class="col-md-9"><?= hrms_e($Desc) ?></div>
                    </div>

                    <div class="row" style="padding-bottom: 10px;">
                        <div class="col-md-3"><label for="uname">Gender :</label></div>
                        <div class="col-md-9"><?= hrms_e($gender) ?></div>
                    </div>

                    <div class="row" style="padding-bottom: 10px;">
                        <div class="col-md-3"><label for="uname">Contact No :</label></div>
                        <div class="col-md-9"><?= hrms_e($contno) ?></div>
                    </div>

                    <div class="row" style="padding-bottom: 10px;">
                        <div class="col-md-3"><label for="uname">Email :</label></div>
                        <div class="col-md-9"><?= hrms_e($email) ?></div>
                    </div>

                    <div class="row" style="padding-bottom: 10px; padding-top: 10px;border: 1px solid #b1aeae;">
                        <div class="col-md-3"><label for="uname">Advance Amount :</label></div>
                        <div class="col-md-9"> <input name="txt_advance" type="number" class="form-control" placeholder="Advance" required="" /> </div>

                        <div class="col-md-3"  style="padding-bottom: 10px; padding-top: 10px"><label for="uname">Note :</label></div>
                        <div class="col-md-9"  style="padding-bottom: 10px; padding-top: 10px"> <input name="txt_NOTE" type="text" class="form-control" placeholder="Advance Note" /> </div>

                        <div class="col-md-3"></div>
                        <div class="col-md-9">
                          <input type="submit" class="btn btn-primary" name="submitadvance" value="Submit">
                          <input type="submit" class="btn btn-danger" name="Cancel" value="Cancel">
                        </div>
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
