<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$today = date('Y-m-d');
$error = '';
$success = '';

$empid = '';
$cname = '';
$Desc = '';
$cimage = '';
$contno = '';
$email = '';
$gender = '';

$salid = $_GET['salid'] ?? '';

if ($salid !== '') {
    $salid = (int) $salid;

    $sql = "SELECT empid, Employprifix, EmployeeNo, d.Designation, Emp_Name, Contact1, Contact2, Email, Photo, Gender FROM tbl_employeemaster e INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id WHERE e.Status='Active' AND empid = ?";
    $service = hrms_query_row($conn, $sql, [$salid]);

    if ($service) {
        $empid = $service['Employprifix'] . $service['EmployeeNo'];
        $cname = $service['Emp_Name'];
        $Desc = $service['Designation'];
        $cimage = "Files/" . $service['Photo'];
        $contno = $service['Contact1'] . ', ' . $service['Contact2'];
        $email = $service['Email'];
        $gender = $service['Gender'];
    } else {
        header("location: OTManagement.php");
        exit;
    }
}

if (isset($_POST['submitadvance'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $cid = (int) ($_GET['salid'] ?? 0);
        $fdate = $_POST['date'];
        $entryby = $_SESSION['loginid'];

        try {
            hrms_query($conn, "DELETE FROM tbl_dailyfooding WHERE empid = ? AND Date(Date) = Date(?)", [$cid, $fdate]);
            hrms_query($conn,
                "INSERT INTO tbl_dailyfooding (empid, Foodingamount, Date, Entry_date, entry_by) VALUES (?, getfooding(?), ?, now(), ?)",
                [$cid, $cid, $fdate, $entryby]);
            $success = 'Fooding Cost Added successfully';
        } catch (RuntimeException $e) {
            $error = 'Sorry, there was an error uploading your record.';
        }
    }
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
<?php include 'Sidebar.php'; ?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">
        <div class="row">
            <div class="col-md-12 pagetitle respading">Fooding Manage</div>
        </div>



        <div class="row">

            <div class="col-md-8 row">

                <div class="col-md-3">
                    <img class="img-thumbnail" style="width:100%;" src="<?php echo hrms_e($cimage); ?>">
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

                <div class="col-md-10">
                    <form class="was-validated" method="post">
                        <?php echo hrms_csrf_field(); ?>

                        <?php if ($error !== ''): ?>
                            <div class="alert alert-danger"><?php echo hrms_e($error); ?></div>
                        <?php endif; ?>
                        <?php if ($success !== ''): ?>
                            <div class="alert alert-success"><?php echo hrms_e($success); ?></div>
                        <?php endif; ?>

                        <div style="padding: 10px; padding-top: 10px;border: 1px solid #b1aeae;">

                            <div class="row" style="padding-top: 10px;">
                                <div class="col-md-3 col-xs-4"><label for="uname">Date :</label></div>
                                <div class="col-md-6 col-xs-8">
                                    <input type="Date" name="date" class="form-control" value="<?php echo hrms_e($today) ?>" required="">
                                </div>
                            </div>




                            <div class="row" style="padding-top: 10px;">

                                <div class="col-md-3 col-xs-4"></div>
                                <div class="col-md-6 col-xs-8">
                                    <input type="submit" class="btn btn-primary" name="submitadvance" value="Submit">
                                    <input type="submit" class="btn btn-danger" name="Cancel" value="Cancel">
                                </div>
                            </div>
                        </div>

                    </form>
                </div>
            </div>

            <div class="col-md-4" style="padding: 0px;">

                <table class="table stats-table"><tr><th>Sl No.</th><th>Fooding Cost</th><th>Date</th></tr>



<?php
if ($salid !== '') {
    $sql = "SELECT `Dailyfooding_id`, `empid`, `Foodingamount`, DATE_FORMAT(Date, '%d-%m-%Y') as Date FROM `tbl_dailyfooding` WHERE DATE_FORMAT(Date, '%Y-%m') = DATE_FORMAT(now(), '%Y-%m') AND empid = ? ORDER BY Date desc";
    $result = hrms_query($conn, $sql, [$salid]);

    $i = 0;
    if ($result instanceof mysqli_result && $result->num_rows > 0) {
        while ($row = $result->fetch_assoc()) {
            $i++;


            echo "<tr><td>" . hrms_e($i) . "</td><td>" . hrms_e($row["Foodingamount"]) . "</td><td>" . hrms_e($row["Date"]) . "</td></tr>";

        }
    } else {
        echo "<tr><td colspan=\"3\">0 results</td></tr>";
    }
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
