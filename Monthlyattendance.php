<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$result = [];
$resultsum = [];
$begin = '';
$end = '';

if (isset($_POST['submit'])) {
    hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '') or http_response_code(403) and exit('Invalid CSRF token.');

    $month = isset($_POST['month']) ? (int) $_POST['month'] : 0;
    $year = isset($_POST['year']) ? (int) $_POST['year'] : 0;
    $designation = isset($_POST['Degignation']) ? (int) $_POST['Degignation'] : 0;
    $searchkey = isset($_POST['searchkey']) ? $_POST['searchkey'] : '';
    $selectPrincipal = isset($_POST['selectPrincipal']) ? (int) $_POST['selectPrincipal'] : 0;

    $conditions = [];
    $params = [];

    if ($designation !== 0) {
        $conditions[] = "e.Designation_id = ?";
        $params[] = $designation;
    }
    if ($selectPrincipal !== 0) {
        $conditions[] = "e.PrincipalEmployers_id = ?";
        $params[] = $selectPrincipal;
    }
    if ($searchkey !== '') {
        $conditions[] = "(Emp_Name LIKE ? OR CONCAT(Employprifix, EmployeeNo) LIKE ?)";
        $params[] = '%' . $searchkey . '%';
        $params[] = '%' . $searchkey . '%';
    }
    $where = $conditions !== [] ? ' AND ' . implode(' AND ', $conditions) : '';

    if ($year === 2024 && $month === 3) {
        $end = $year . '-' . $month . '-31';
        $begin = date('Y-m-d', strtotime('-35 day', strtotime($end)));
    } else {
        $query_date = sprintf('%04d-%02d-01', $year, $month);
        $begin = date('Y-m-01', strtotime($query_date));
        $end = date('Y-m-t', strtotime($query_date));
    }

    $dateParams = [$begin, $end, $begin, $end, $begin, $end, $begin, $end, $begin, $end];

    $sql = "SELECT empid, Employprifix, EmployeeNo, Emp_Name, e.ESINO, e.EPFNO, e.Gender, d.Designation,
               ((SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Present' AND (Date >= ? AND Date <= ?))
                + (SELECT ifnull(sum(0.5), 0) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Half Day' AND (Date >= ? AND Date <= ?))) as Present,
               (SELECT CONCAT(FLOOR(((IFNULL(sum(OT_H), 0) * 60) + IFNULL(sum(OT_M), 0)) / 60), ':', MOD(((IFNULL(sum(OT_H), 0) * 60) + IFNULL(sum(OT_M), 0)), 60))
                FROM tbl_attendance WHERE empid = e.empid AND (Date >= ? AND Date <= ?)) AS Totalot,
               (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND NightShift = 'Yes' AND (Date >= ? AND Date <= ?)) as totma
            FROM tbl_employeemaster e
            INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
            INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
            WHERE e.Status = 'Active' " . $where . " AND ((SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND (Date >= ? AND Date <= ?))) > 0 ORDER BY empid DESC";

    $allParams = array_merge($params, $dateParams);
    $result = hrms_query_all($conn, $sql, $allParams);

    $sqlsum = "SELECT Designation_id, Designation,
        ((SELECT count(*) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND a.Status = 'Present' AND (a.Date >= ? AND a.Date <= ?))
         + (SELECT ifnull(sum(0.5), 0) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND a.Status = 'Half Day' AND (a.Date >= ? AND a.Date <= ?))) as present,
        (SELECT concat((SUM(OT_H) + FLOOR(IFNULL(SUM(OT_M), 0) / 60)), ':', MOD(IFNULL(SUM(OT_M), 0), 60))
         FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND (a.Date >= ? AND a.Date <= ?)) as ot,
        (SELECT count(*) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND a.NightShift = 'Yes' AND (a.Date >= ? AND a.Date <= ?)) as dtna
        FROM tbl_designation d " . ($designation !== 0 ? 'WHERE d.Designation_id = ?' : '') . " ORDER BY Designation ASC";

    $sumParams = array_merge([$begin, $end, $begin, $end, $begin, $end, $begin, $end], $designation !== 0 ? [$designation] : []);
    $resultsum = hrms_query_all($conn, $sqlsum, $sumParams);

    $conn->close();
} else {
    $query_date = date('Y-m', time()) . '-01';
    $begin = date('Y-m-01', strtotime($query_date));
    $end = date('Y-m-t', strtotime($query_date));

    $dateParams = [$begin, $end, $begin, $end, $begin, $end, $begin, $end, $begin, $end];

    $sql = "SELECT empid, Employprifix, EmployeeNo, Emp_Name, e.ESINO, e.EPFNO, e.Gender, d.Designation,
               ((SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Present' AND (Date >= ? AND Date <= ?))
                + (SELECT ifnull(sum(0.5), 0) FROM tbl_attendance WHERE empid = e.empid AND Status = 'Half Day' AND (Date >= ? AND Date <= ?))) as Present,
               (SELECT CONCAT(FLOOR(((IFNULL(sum(OT_H), 0) * 60) + IFNULL(sum(OT_M), 0)) / 60), ':', MOD(((IFNULL(sum(OT_H), 0) * 60) + IFNULL(sum(OT_M), 0)), 60))
                FROM tbl_attendance WHERE empid = e.empid AND (Date >= ? AND Date <= ?)) AS Totalot,
               (SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND NightShift = 'Yes' AND (Date >= ? AND Date <= ?)) as totma
            FROM tbl_employeemaster e
            INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
            INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
            WHERE e.Status = 'Active' AND ((SELECT count(*) FROM tbl_attendance WHERE empid = e.empid AND (Date >= ? AND Date <= ?))) > 0 ORDER BY empid DESC";

    $result = hrms_query_all($conn, $sql, $dateParams);

    $sqlsum = "SELECT Designation_id, Designation,
        ((SELECT count(*) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND a.Status = 'Present' AND (a.Date >= ? AND a.Date <= ?))
         + (SELECT ifnull(sum(0.5), 0) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND a.Status = 'Half Day' AND (a.Date >= ? AND a.Date <= ?))) as present,
        (SELECT concat((SUM(OT_H) + FLOOR(IFNULL(SUM(OT_M), 0) / 60)), ':', MOD(IFNULL(SUM(OT_M), 0), 60))
         FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND (a.Date >= ? AND a.Date <= ?)) as ot,
        (SELECT count(*) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = d.Designation_id AND a.NightShift = 'Yes' AND (a.Date >= ? AND a.Date <= ?)) as dtna
        FROM tbl_designation d ORDER BY Designation ASC";

    $sumParams = [$begin, $end, $begin, $end, $begin, $end, $begin, $end];
    $resultsum = hrms_query_all($conn, $sqlsum, $sumParams);

    $conn->close();
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

    <link rel="stylesheet" href="css/print_css.css">

    <script>
    $(document).ready(function(){
        $('#create_excel').click(function(){

            var tbl = $("#tblAttendance").html().replace(/\r?\n|\r/g, "");
            $('#attcontain').val(tbl);
            $('#exportmodal').modal('show');

            return false;
        });
    });
    </script>

</head>
<body>
<section id="container">
<!--header start-->
<?php include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php'; ?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">

        <?php include 'search.php'; ?>

        <div id="exportmodal" class="modal fade" role="dialog">
          <div class="modal-dialog">

            <form class="was-validated" method="post" enctype="multipart/form-data">
            <?php echo hrms_csrf_field(); ?>
            <div class="modal-content">
              <div class="modal-header">
                <button type="button" class="close" data-dismiss="modal">&times;</button>
                <h4 class="modal-title">Export Record To Excel</h4>
              </div>

              <div class="modal-body" style="text-align: center;">

                <textarea id="attcontain" name="attcontain" rows="4" cols="50" style="display: none;"></textarea>

                <button name="excelimp" class="btn btn-success">
                  <i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel
                </button>

                <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>

              </div>

            </div>
            </form>
          </div>
        </div>

        <form class="was-validated" method="post" enctype="multipart/form-data">
        <?php echo hrms_csrf_field(); ?>

        <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-md-8 ">Attendance Report</div>
            <div class="col-md-4 " style="text-align: right;">
                <button name="create_excel" id="create_excel" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>
                <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
            </div>
        </div>

        <div id="displayarea" class="row" style="padding-top: 10px;">

            <div style="overflow: auto; height: 450px;">

                <div id="tblAttendance">

                <table style=" border-spacing: 0!important;
                      border-collapse: collapse!important;
                      width: 100%;font-size: 12px;" >
                      <tr>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">SL NO</th>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">NAME</th>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">ESIC</th>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">EPF</th>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">Gender</th>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">Designation</th>

                    <?php
                    $startDate = new \DateTime($begin);
                    $endDate = new \DateTime($end);
                    for ($date = $startDate; $date <= $endDate; $date->modify('+1 day')) {
                    ?>
                        <th colspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;"><?php echo hrms_e($date->format('d-m-Y')); ?></th>
                    <?php
                    }
                    ?>

                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">TOTAL M. DAYS</th>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">TOTAL OT</th>
                    <th rowspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">NIGHT SHIFT MANDAYS</th>
                    </tr>

                    <tr>
                    <?php
                    $startDate = new \DateTime($begin);
                    $endDate = new \DateTime($end);
                    for ($date = $startDate; $date <= $endDate; $date->modify('+1 day')) {
                    ?>
                         <th colspan="3" style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;"><?php echo hrms_e(date('l', strtotime($date->format('d-m-Y')))); ?></th>
                    <?php
                    }
                    ?>
                    </tr>

                    <tr>
                    <?php
                    $startDate = new \DateTime($begin);
                    $endDate = new \DateTime($end);
                    for ($date = $startDate; $date <= $endDate; $date->modify('+1 day')) {
                    ?>
                        <th style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">Mandays</th>
                        <th style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">OT(HR)</th>
                        <th style="padding: 3px 10px; border: thin solid #000000; text-align: center; font-weight: bold;">NA</th>
                    <?php
                    }
                    ?>
                    </tr>

                    <?php
                    $i = 0;
                    foreach ($result as $row) {
                    $i++;
                    ?>

                     <tr>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($i); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["Emp_Name"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["ESINO"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["EPFNO"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["Gender"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["Designation"]); ?></td>

                        <?php
                        $startDate = new \DateTime($begin);
                        $endDate = new \DateTime($end);
                        for ($date = $startDate; $date <= $endDate; $date->modify('+1 day')) {

                            $dateStr = $date->format('Y-m-d');
                            $empid = $row["empid"];

                            $Getatt = hrms_query_row($conn,
                                "SELECT IFNULL(LEFT(Status, 1), '') AS Attendance, CONCAT(OT_H, ':', OT_M) AS OT, NightShift
                                 FROM tbl_attendance WHERE empid = ? AND Date = ?",
                                [$empid, $dateStr]);

                            if ($Getatt !== []) {
                        ?>
                             <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($Getatt['Attendance']); ?></td>
                             <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($Getatt['OT']); ?></td>
                             <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($Getatt['NightShift']); ?></td>
                        <?php
                            } else {
                        ?>
                             <td style="padding: 3px 10px; border: thin solid #000000;">A</td>
                             <td style="padding: 3px 10px; border: thin solid #000000;">0.0</td>
                             <td style="padding: 3px 10px; border: thin solid #000000;">No</td>
                        <?php
                            }
                        }
                        ?>

                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["Present"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["Totalot"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($row["totma"]); ?></td>
                    </tr>

                    <?php
                    }
                    ?>

                    <tr>
                        <td colspan="6" class="auto-style1" style="padding: 10px"></td>

                        <?php
                        $startDate = new \DateTime($begin);
                        $endDate = new \DateTime($end);
                        for ($date = $startDate; $date <= $endDate; $date->modify('+1 day')) {
                        ?>
                             <td class="auto-style1" style="padding: 10px"></td>
                             <td class="auto-style1" style="padding: 10px"></td>
                        <?php
                        }
                        ?>

                        <td class="auto-style1" style="padding: 10px"></td>
                        <td class="auto-style1" style="padding: 10px"></td>
                        <td class="auto-style1" style="padding: 10px"></td>
                    </tr>

                    <tr>
                        <td colspan="6" class="auto-style1" style="padding: 10px"></td>

                        <?php
                        $startDate = new \DateTime($begin);
                        $endDate = new \DateTime($end);
                        for ($date = $startDate; $date <= $endDate; $date->modify('+1 day')) {
                        ?>
                             <td class="auto-style1" style="padding: 10px"></td>
                             <td class="auto-style1" style="padding: 10px"></td>
                        <?php
                        }
                        ?>

                        <td class="auto-style1" style="padding: 10px"></td>
                        <td class="auto-style1" style="padding: 10px"></td>
                        <td class="auto-style1" style="padding: 10px"></td>
                    </tr>

                    <?php
                    foreach ($resultsum as $rowft) {
                    ?>

                        <tr>
                        <td colspan="6" style="padding: 3px 10px; border: thin solid #000000;">
                            <?php echo hrms_e($rowft["Designation"]); ?>
                        </td>

                        <?php
                        $startDate = new \DateTime($begin);
                        $endDate = new \DateTime($end);
                        for ($date = $startDate; $date <= $endDate; $date->modify('+1 day')) {

                            $dateStr = $date->format('Y-m-d');
                            $designation_id = $rowft["Designation_id"];

                            $Getatt = hrms_query_row($conn,
                                "SELECT
                                    ((SELECT COUNT(*) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = ? AND a.Date = ? AND a.Status = 'Present')
                                     + (SELECT IFNULL(SUM(0.5), 0) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = ? AND a.Date = ? AND a.Status = 'Half Day')) AS Attendance,
                                    (SELECT CONCAT((IFNULL(SUM(OT_H), 0) + FLOOR(IFNULL(SUM(OT_M), 0) / 60)), ':', MOD(IFNULL(SUM(OT_M), 0), 60))
                                     FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = ? AND a.Date = ?) AS OT,
                                    (SELECT COUNT(*) FROM tbl_attendance a INNER JOIN tbl_employeemaster e ON e.empid = a.empid WHERE e.Designation_id = ? AND a.Date = ? AND a.NightShift = 'Yes') AS TNa",
                                [$designation_id, $dateStr, $designation_id, $dateStr, $designation_id, $dateStr, $designation_id, $dateStr]);
                        ?>
                             <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($Getatt['Attendance'] ?? ''); ?></td>
                             <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($Getatt['OT'] ?? ''); ?></td>
                             <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($Getatt['TNa'] ?? ''); ?></td>
                        <?php
                        }
                        ?>

                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($rowft["present"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($rowft["ot"]); ?></td>
                        <td style="padding: 3px 10px; border: thin solid #000000;"><?php echo hrms_e($rowft["dtna"]); ?></td>
                        </tr>

                    <?php
                    }
                    ?>

                </table>
                </div>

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
