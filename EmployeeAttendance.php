<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$today = date('Y-m-d');
$error = '';
$success = '';

if (isset($_POST['btnsubmit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $adate = $_POST['attendancedate'];
        $sremp = $_POST['selectPrincipal'];
        $entryby = $_SESSION['loginid'];

        $sql = "SELECT empid, d.Designation, d.OverTime, d.NA, Emp_Name, Contact1 FROM tbl_employeemaster e INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id WHERE e.Status='Active' AND e.PrincipalEmployers_id = ? ORDER BY empid DESC";
        $result = hrms_query($conn, $sql, [$sremp]);

        $updated = 0;
        if ($result instanceof mysqli_result) {
            while ($r = $result->fetch_assoc()) {
                $attendance = $_POST['attendance' . $r['empid']] ?? '';
                $oth = $_POST['ot' . $r['empid']] ?? '';
                $otm = $_POST['otm' . $r['empid']] ?? '';
                $nightshift = $_POST['ns' . $r['empid']] ?? '';
                $nightshiftamt = '0';
                $fd = $_POST['fd' . $r['empid']] ?? '';
                $tiffin = $_POST['tiffin' . $r['empid']] ?? '';
                $tea = $_POST['tea' . $r['empid']] ?? '';

                if ($nightshift === 'Yes') {
                    $nightshiftamt = $r['NA'];
                }

                $OTmincost = ($r['OverTime'] / 60) * $otm;
                $OThcost = $r['OverTime'] * $oth;
                $totalcost = $OTmincost + $OThcost;

                try {
                    hrms_query($conn, "DELETE FROM tbl_attendance WHERE empid = ? AND Date = ?", [$r['empid'], $adate]);
                    hrms_query($conn,
                        "INSERT INTO tbl_attendance(empid, Status, OT_H, OT_M, OT_Amt, NightShift, NightShift_Amt, fd, tiffin, tea, Date, Entryby) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                        [$r['empid'], $attendance, $oth, $otm, $totalcost, $nightshift, $nightshiftamt, $fd, $tiffin, $tea, $adate, $entryby]);
                    $updated++;
                } catch (RuntimeException $e) {
                    $error = 'Failed to update attendance for employee ' . hrms_e($r['empid']);
                }
            }
        }

        if ($error === '') {
            $success = 'Attendance Updated successfully';
        }
    }
}

$principalEmployers = hrms_query_all($conn, "SELECT PrincipalEmployers_id, Principal_Employers FROM tbl_principal_employers");

?>

<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

    <script type="text/javascript">

        function selectattlist() {

            $("#tblemplist").html("");
            var descid = $("#selectPrincipal").val();
            var Attdate = $("#attendancedate").val();
            if (descid != "") {
                var xmlhttp = new XMLHttpRequest();
                xmlhttp.onreadystatechange = function () {
                    if (this.readyState == 4 && this.status == 200) {
                        document.getElementById("loading").innerHTML = '';
                        $("#tblemplist").html(this.responseText);
                    }
                };
                document.getElementById("loading").innerHTML = '<i class="fa fa-solid fa-spinner" style="background:#cccccca6;position: absolute;left: 0;right: 0;float: left;width: 100%;height: 100%;z-index: 9999;text-align: center;padding-top: 20%;font-size: 52px;color: red;"></i>';
                xmlhttp.open("GET", "attendancelist.php?selectPrincipal=" + descid + "&attendancedate=" + Attdate, true);
                xmlhttp.send();

                return false;
            } else {
                alert("Select Principal Employers")
            }


        }

        function cleartbl() {
            $("#tblemplist").html("");
        }


    </script>

</head>
<body>
<span id="loading"></span>
<section id="container">
<!--header start-->
<?php include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php'; ?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">


        <form class="was-validated" method="post" enctype="multipart/form-data">
            <?php echo hrms_csrf_field(); ?>

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?php echo hrms_e($error); ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?php echo hrms_e($success); ?></div>
            <?php endif; ?>

            <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
                <div class="col-md-5 ">Attendance</div>
                 <div class="col-md-7 row">
                            <div class="col-xs-5" style="padding-right: 0px">
                               <select name="selectPrincipal" id="selectPrincipal" onchange="cleartbl();return false"   class="form-control" required="">
                               <option value="">Select Principal Employers </option>
                               <?php foreach ($principalEmployers as $row): ?>
                               <option value="<?php echo hrms_e($row["PrincipalEmployers_id"]); ?>"><?php echo hrms_e($row["Principal_Employers"]); ?></option>
                               <?php endforeach; ?>


                               </select>
                             </div>
                             <div class="col-xs-3" style="padding-left:0px;padding-right: 0px">
                               <input type="date" id="attendancedate" name="attendancedate" onchange="cleartbl();return false" class="form-control" value="<?php echo hrms_e($today) ?>" required="" >
                             </div>
                               <div class="col-xs-2" style="padding-left:0px">
                                <button type="submit" name="btnsearch" onclick="selectattlist();return false;"  class="btn btn-info"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
                               </div>

                               <div class="col-xs-2" style="padding-left:0px">
                                <button type="submit" name="btnsubmit" class="btn btn-primary"><i class="fa fa-calendar-check-o" aria-hidden="true"></i> Submit</button>
                               </div>


                               </div>
                        </div>

            </div>


            <div class="row" id="displayarea" >


                <div class="col-md-12">



                    <table class="table stats-table " id="tblemplist">

                    </table>



                </div>
            </div>

        </form>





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
