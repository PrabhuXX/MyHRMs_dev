<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';
require_once('getmonth.php');

$salarymonth = GetsalaryMonth(date('m', time())) . ' - ' . date('Y', time());
$result = null;
$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $month = (int)($_POST['month'] ?? 0);
    $year = (int)($_POST['year'] ?? 0);
    $designation = (int)($_POST['Degignation'] ?? 0);
    $searchkey = $_POST['searchkey'] ?? '';
    $selectPrincipal = (int)($_POST['selectPrincipal'] ?? 0);

    if ($month < 1 || $month > 12 || $year < 2000 || $year > 2100) {
        $msg = 'Invalid month or year selected.';
    } else {
        if ($year == 2024 && $month == 3) {
            $end = $year . '-' . $month . '-31';
            $time = strtotime($end);
            $begin = date('Y-m-d', strtotime('-35 day', $time));
        } else {
            $query_date = $year . '-' . $month . '-01';
            $begin = date('Y-m-01', strtotime($query_date));
            $end = date('Y-m-t', strtotime($query_date));
        }

        $salarymonth = GetsalaryMonth((string)$month) . ' - ' . (string)$year;

        $conditions = ['s.SalaryMonth = ?', 's.Salaryyear = ?', 'e.Status = ?'];
        $params = [$month, $year, 'Active'];

        if ($designation != 0) {
            $conditions[] = 'e.Designation_id = ?';
            $params[] = $designation;
        }
        if ($selectPrincipal != 0) {
            $conditions[] = 'e.PrincipalEmployers_id = ?';
            $params[] = $selectPrincipal;
        }
        if ($searchkey !== '') {
            $conditions[] = '(Emp_Name LIKE ? OR CONCAT(Employprifix, EmployeeNo) LIKE ?)';
            $params[] = '%' . $searchkey . '%';
            $params[] = '%' . $searchkey . '%';
        }

        $where = implode(' AND ', $conditions);
        $sql = "SELECT e.empid, Employprifix, EmployeeNo, Emp_Name, d.Designation, e.EPFNO, e.ESINO,
                s.Present, s.OTTime, s.Basic, s.NationalHoliday, s.PaidLeave, s.OT,
                s.NA as Night_Allowance,
                (s.Basic + s.NationalHoliday + s.PaidLeave + s.OT + s.NA) as GrossAmount,
                s.Bonos,
                (s.Basic + s.NationalHoliday + s.PaidLeave + s.OT + s.Bonos + s.NA) as Total_Earning,
                s.EPF, s.ESI, s.Fooding, s.PersonalAdvance,
                (s.EPF + s.ESI + s.Fooding + s.PersonalAdvance) as Totaldeduction,
                ((s.Basic + s.NationalHoliday + s.PaidLeave + s.OT + s.Bonos + s.NA) -
                 (s.EPF + s.ESI + s.Fooding + s.PersonalAdvance)) as Netpay
        FROM tbl_employeemaster e
        INNER JOIN tbl_salary s ON s.empid = e.empid
        INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
        WHERE $where
        ORDER BY Emp_Name ASC";

        try {
            $rows = hrms_query_all($conn, $sql, $params);
            $result = $rows;
        } catch (Throwable $e) {
            $msg = 'Error loading salary slips.';
        }
    }
} else {
    // Default load: current month/year
    $month = (int)date('m');
    $year = (int)date('Y');
    $salarymonth = GetsalaryMonth(date('m', time())) . ' - ' . date('Y', time());

    $sql = "SELECT e.empid, Employprifix, EmployeeNo, Emp_Name, d.Designation, e.EPFNO, e.ESINO,
            s.Present, s.OTTime, s.Basic, s.NationalHoliday, s.PaidLeave, s.OT,
            s.NA as Night_Allowance,
            (s.Basic + s.NationalHoliday + s.PaidLeave + s.OT + s.NA) as GrossAmount,
            s.Bonos,
            (s.Basic + s.NationalHoliday + s.PaidLeave + s.OT + s.Bonos + s.NA) as Total_Earning,
            s.EPF, s.ESI, s.Fooding, s.PersonalAdvance,
            (s.EPF + s.ESI + s.Fooding + s.PersonalAdvance) as Totaldeduction,
            ((s.Basic + s.NationalHoliday + s.PaidLeave + s.OT + s.Bonos + s.NA) -
             (s.EPF + s.ESI + s.Fooding + s.PersonalAdvance)) as Netpay
    FROM tbl_employeemaster e
    INNER JOIN tbl_salary s ON s.empid = e.empid
    INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
    WHERE e.Status = 'Active' AND s.SalaryMonth = ? AND s.Salaryyear = ?
    ORDER BY Emp_Name ASC";

    try {
        $result = hrms_query_all($conn, $sql, [$month, $year]);
    } catch (Throwable $e) {
        $msg = 'Error loading salary slips.';
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php';?>
    <link rel="stylesheet" href="css/print_css.css">
     <script>
 $(document).ready(function(){
      $('#create_excel').click(function(){

        var tbl=$("#printarea").html().replace(/\r?\n|\r/g, "").trim();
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
<?php  include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php';?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
  <section class="wrapper respading">

        <?php include 'search.php';?>



<div id="exportmodal" class="modal fade" role="dialog">
  <div class="modal-dialog">

     <form class="was-validated" method="post" enctype="multipart/form-data">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Export Recort To Excel</h4>
      </div>

      <div class="modal-body" style="text-align: center;">

                <textarea id="attcontain" name="attcontain" rows="4" cols="50" style="display: none;"></textarea>



         <button name="excelimp" class="btn btn-success">
          <i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel1
        </button>

        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>




       </div>



      </div>
      </form>
    </div>

  </div>
      <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-md-8 ">Salary Slip</div>
            <div class="col-md-4 " style="text-align: right;">

             <button name="create_excel" id="create_excel" class="btn btn-success"><i class="fa fa-file-excel-o" aria-hidden="true"></i> Export To Excel </button>

            <button type="button" id="btnprint" class="btn btn-primary" onclick="PrintDiv()" ><i class="fa fa-print" aria-hidden="true"></i> Print</button>

             <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa  fa-search" aria-hidden="true"></i> Search</button>


           </div>


        </div>


        <div class="row" style="min-height: 456px;padding: 10px 50px; overflow: auto;" >

<div class="col-md-2">

</div>

<div class="col-md-8" id="printarea">

<?php

if ($msg !== '') {
    echo '<div style="color: red; padding: 10px;">' . hrms_e($msg) . '</div>';
}

if (is_array($result)) {
    $i = 0;
    foreach ($result as $row) {
        $i++;

        if ($i % 3 == 0) {

          echo "<div style=\"page-break-before:always\"></div><div style=\"padding: 10px;\"></div>";

        }
?>

     <table class="tblsalarislip" style="border-spacing: 0!important;border-collapse: collapse!important;width: 100%;" border='1'>
        <tr><td colspan="4" style="text-align: center"><strong>M/S. ZedKing Services</strong></td></tr>
        <tr><td colspan="4" style="text-align: center"><strong>Wages for Month (ମାସ ପାଇଁ ବେତନ) :   <?php echo hrms_e($salarymonth); ?> </strong></td></tr>
        <tr><td>Employee Name(କର୍ମଚାରୀଙ୍କ ନାମ):</td><td class="amtdtls" colspan="3"><?php echo hrms_e($row["Emp_Name"]); ?></td></tr>
        <tr><td>Degsignation (ପଦବୀ) :</td><td class="amtdtls"><?php echo hrms_e($row["Designation"]); ?></td><td>Attendance (ଉପସ୍ଥାନ) :</td><td class="amtdtls"><?php echo hrms_e($row["Present"]); ?></td></tr>
        <tr><td>UAN NO :</td><td class="amtdtls"><?php echo hrms_e($row["EPFNO"]); ?></td><td>OT (ସମୟ ବାହାରେ) :</td><td class="amtdtls"><?php echo hrms_e($row["OTTime"]); ?></td></tr>
        <tr><td>ESIC NO :</td><td class="amtdtls"><?php echo hrms_e($row["ESINO"]); ?></td><td>&nbsp;</td><td class="amtdtls">&nbsp;</td></tr>
        <tr><td>&nbsp;</td><td class="amtdtls">&nbsp;</td><td>&nbsp;</td><td class="amtdtls">&nbsp;</td></tr>
        <tr><td colspan="2" style="text-align: center"><strong>Earning (ରୋଜଗାର</strong>)</td><td colspan="2" style="text-align: center"><strong>Deduction (ରିହାତି)</strong></td></tr>
        <tr><td>Basic (ମଜୁରୀ)</td><td class="amtdtls"><?php echo hrms_e($row["Basic"]); ?></td><td>EPFO </td><td class="amtdtls"><?php echo hrms_e($row["EPF"]); ?></td></tr>
        <tr><td>NH (ଜାତୀୟ ଛୁଟିଦିନ)</td><td class="amtdtls"><?php echo hrms_e($row["NationalHoliday"]); ?></td><td>ESIC</td><td class="amtdtls"><?php echo hrms_e($row["ESI"]); ?></td></tr>
        <tr><td>Paid Leave (ଦେୟ ଛୁଟି)</td><td class="amtdtls"><?php echo hrms_e($row["PaidLeave"]); ?></td><td>Fooding (ଖାଦ୍ୟ ଦେୟ)</td><td class="amtdtls"><?php echo hrms_e($row["Fooding"]); ?></td></tr>
        <tr><td>Over Time (ସମୟ ବାହାରେ)</td><td class="amtdtls"><?php echo hrms_e($row["OT"]); ?></td><td>Advance (ଅଗ୍ରୀମ)</td><td class="amtdtls"><?php echo hrms_e($row["PersonalAdvance"]); ?></td></tr>
        <tr><td>Night Allowance (ରାତି ଭତା)</td><td class="amtdtls"><?php echo hrms_e($row["Night_Allowance"]); ?></td><td>&nbsp;</td><td class="amtdtls">&nbsp;</td></tr>
        <tr><td><strong>Gross Amount (ମୋଟ ପରିମାଣ)</strong></td><td class="amtdtls"><strong><?php echo hrms_e($row["GrossAmount"]); ?></strong></td><td><strong>Total Deduction (ମୋଟ ରିହାତି)</strong></td><td class="amtdtls"><strong><?php echo hrms_e($row["Totaldeduction"]); ?></strong></td></tr>
        <tr><td>Towards Bonus (ବୋନୋସ ଆଡକୁ)</td><td class="amtdtls"><?php echo hrms_e($row["Bonos"]); ?></td><td>&nbsp;</td><td class="amtdtls">&nbsp;</td></tr>
        <tr><td>Total Earning (ମୋଟ ରୋଜଗାର)</td><td class="amtdtls"><?php echo hrms_e($row["Total_Earning"]); ?></td><td colspan="2">&nbsp;</td></tr>
        <tr><td colspan="2"><strong>Net Payable (ନେଟ ଦେୟ ରାଶି)</strong></td><td colspan="2"><strong><?php echo hrms_e($row["Netpay"]); ?></strong></td></tr>
    </table>

       <div style="padding: 5px; text-align: right;">Slip- <?php echo $i; ?> </div>

<?php
    }
}
?>


</div>

            </div>

<div>   </div>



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

          function PrintDiv() {
              var panel = document.getElementById("printarea");
              var printWindow = window.open('', '', '');
              printWindow.document.write('<html><head><title></title>');

              // Make sure the relative URL to the stylesheet works:
              printWindow.document.write('<base href="' + location.origin + location.pathname + '">');

              // Add the stylesheet link and inline styles to the new document:
              printWindow.document.write('<link rel="stylesheet" href="css/print_css.css">');
              printWindow.document.write('<style type="text/css">.style1{width: 100%;}</style>');

              printWindow.document.write('</head><body >');
              printWindow.document.write(panel.innerHTML);
              printWindow.document.write('</body></html>');
              printWindow.document.close();
              setTimeout(function () {
                  printWindow.print();
              }, 500);
              return false;








  </script>


</body>
</html>
