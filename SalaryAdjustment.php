<?php
declare(strict_types=1);

// Security: session guard + security helpers must be included before any output.
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$smonth = intval($_GET['month'] ?? 0);
$syear = intval($_GET['year'] ?? 0);

// Handle salary adjustment submission (CSRF-protected).
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        http_response_code(403);
        die('Invalid CSRF token.');
    }

    // Delete existing salary records for this month/year.
    hrms_query($conn,
        "DELETE FROM tbl_salary WHERE SalaryMonth = ? AND Salaryyear = ?",
        [$smonth, $syear]);

    // Fetch active employees with computed attendance fields.
    $employees = hrms_query_all($conn,
        "SELECT e.empid, e.Employprifix, e.EmployeeNo, d.Designation, e.Emp_Name, e.Contact1, e.Advance, e.EPFNO, e.ESINO, e.Basic, e.TA, e.DA, e.Other_allowance, e.pf, e.esi,
                empwork(e.empid, ?, ?) AS workingdays,
                emppresent(e.empid, ?, ?) AS Present,
                empabsent(e.empid, ?, ?) AS Absent,
                (e.Basic / empwork(e.empid, ?, ?)) * empabsent(e.empid, ?, ?) AS oterdeduction
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status = 'Active'
         ORDER BY e.empid DESC",
        [$smonth, $syear, $smonth, $syear, $smonth, $syear, $smonth, $syear, $smonth, $syear]);

    $i = 0;
    foreach ($employees as $row) {
        $i++;
        $OtherDeductionvalue = $_POST['hidod' . $i] ?? 0;
        $padv = $_POST['txtpa' . $i] ?? 0;
        $wkd = $_POST['txtwd' . $i] ?? 0;
        $absent = $_POST['txtabsent' . $i] ?? 0;

        hrms_query($conn,
            "INSERT INTO tbl_salary (empid, Date, SalaryMonth, Salaryyear, Basic, TA, DA, Otherallowance, EPF, ESI, OtherDeduction, PersonalAdvance, Workingdays, Present, Absent)
             VALUES (?, NOW(), ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$row['empid'], $smonth, $syear, $row['Basic'], $row['TA'], $row['DA'], $row['Other_allowance'],
             $row['pf'], $row['esi'], $OtherDeductionvalue, $padv, $wkd, $row['Present'], $absent]);
    }

    echo '<script>alert("Salary Slip created successfully"); window.location="SalaryAdjustment.php?month=' . hrms_e($smonth) . '&year=' . hrms_e($syear) . '";</script>';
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
<!--header start-->
<?php include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php';?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">

        <div class="row">
            <div class="col-md-12 pagetitle respading">Salary Management</div>
        </div>

        <div class="row" id="displayarea">

            <form class="was-validated" method="post" enctype="multipart/form-data">
                <?= hrms_csrf_field() ?>

        <CENTER>
<table>

<?php
$smonth = intval($_GET['month'] ?? 0);
$syear = intval($_GET['year'] ?? 0);

$employees = hrms_query_all($conn,
    "SELECT e.empid, e.Employprifix, e.EmployeeNo, d.Designation, e.Emp_Name, e.Contact1, e.Advance, e.EPFNO, e.ESINO, e.Basic, e.TA, e.DA, e.Other_allowance, e.pf, e.esi,
            empwork(e.empid, ?, ?) AS workingdays,
            emppresent(e.empid, ?, ?) AS Present,
            empabsent(e.empid, ?, ?) AS Absent,
            (e.Basic / empwork(e.empid, ?, ?)) * empabsent(e.empid, ?, ?) AS oterdeduction
     FROM tbl_employeemaster e
     INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
     WHERE e.Status = 'Active'
     ORDER BY e.empid DESC",
    [$smonth, $syear, $smonth, $syear, $smonth, $syear, $smonth, $syear, $smonth, $syear]);

if ($employees):
    $i = 0;
    foreach ($employees as $row):
        $i++;
?>
       <tr><td colspan="3" style="text-align: center; padding: 2px;"><strong><?= hrms_e($row["Emp_Name"]) ?> (<?= hrms_e($row["Employprifix"] . $row["EmployeeNo"]) ?>)</strong></td></tr>
       <tr><td colspan="3" style="text-align: center; padding: 2px;">Designation : <?= hrms_e($row["Designation"]) ?></td></tr>
       <tr><td colspan="3" style="text-align: center; padding: 2px;">Total Advance : <?= hrms_e($row["Advance"]) ?></td></tr>
        <tr><td style="padding: 2px 10px">Basic : <?= hrms_e($row["Basic"]) ?></td><td style="width:50px;"></td><td style="padding: 2px 10px">EPF : <?= hrms_e($row["pf"]) ?></td></tr>

        <tr><td style="padding: 2px 10px">TA : <?= hrms_e($row["TA"]) ?></td><td></td><td style="padding: 2px 10px">ESI : <?= hrms_e($row["esi"]) ?></td></tr>

        <tr><td style="padding: 2px 10px">DA : <?= hrms_e($row["DA"]) ?></td><td></td><td style="padding: 2px 10px">Other Deduction : <span id="spnod<?= hrms_e($i) ?>"><?= hrms_e($row["oterdeduction"]) ?></span>
        <input type="hidden" id="hidod<?= hrms_e($i) ?>" name="hidod<?= hrms_e($i) ?>" value="<?= hrms_e($row["oterdeduction"]) ?>">
        </td></tr>

        <tr><td style="padding: 2px 10px">Other allowance : <?= hrms_e($row["Other_allowance"]) ?></td><td></td><td style="padding: 2px 10px">Personal Advance :
         <input type="text" class="form-control" style="width:30%;display: initial;height: 26px; padding:0;" name="txtpa<?= hrms_e($i) ?>" required value="0">
        </td></tr>

        <tr><td style="padding: 2px 10px">Total Working Days : <input type="number" class="form-control" id="txtwd<?= hrms_e($i) ?>" name="txtwd<?= hrms_e($i) ?>" style="width:30%;display: initial;height: 26px; padding:0;" onkeyup="otherdeduction(<?= hrms_e($i) ?>,<?= hrms_e($row["Basic"]) ?>)" required value="<?= hrms_e($row["workingdays"]) ?>"> Days</td>
        <td></td>
        <td style="padding: 2px 10px">Absent : <input type="number" class="form-control" id="txtabsent<?= hrms_e($i) ?>" name="txtabsent<?= hrms_e($i) ?>" style="width:30%;display: initial; height: 26px; padding:0;" onkeyup="otherdeduction(<?= hrms_e($i) ?>,<?= hrms_e($row["Basic"]) ?>)" required value="<?= hrms_e($row["Absent"]) ?>"> Days</td></tr>

        <tr><td colspan="3" style="border-top-style: solid; border-top-width: 2px; border-top-color: #808080;height:25px;"></td></tr>

<?php
    endforeach;
else:
    echo "0 results";
endif;
?>


<tr><td colspan="3" style="text-align: center; padding: 2px;"> <input type="submit" class="btn btn-primary" name="submit" value="Submit">

</td></tr>
 </table>
      </CENTER>

 </form>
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

<script type="text/javascript">
function otherdeduction(value1, value2)
{
    var workingday = $('#txtwd' + value1).val();
    var abs = $('#txtabsent' + value1).val();
    var Otherded = (value2 / workingday) * abs;
    $('#spnod' + value1).html(Otherded)
    $('#hidod' + value1).val(Otherded)
}
</script>
</body>
</html>
