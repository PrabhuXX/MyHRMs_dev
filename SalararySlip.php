<?php
declare(strict_types=1);

// Security: session guard + security helpers must be included before any output.
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$month = intval($_GET['month'] ?? date('m'));
$year = intval($_GET['year'] ?? date('Y'));
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php';?>
  <link rel="stylesheet" href="css/print_css.css">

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


        <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-xs-8 ">Salary Slip</div>
            <div class="col-xs-4 " style="text-align: right;">



             <button type="button" id="btnprint" class="btn btn-primary" onclick="PrintDiv()" ><i class="fa fa-print" aria-hidden="true"></i> Print</button>



           </div>


        </div>



        <div class="row"  style="min-height: 456px;padding: 10px 50px;">

<div class="col-md-2">

</div>

<div class="col-md-8" id="printarea">




<?php
echo "<h2>Salary Report for " . hrms_e($month) . "/" . hrms_e($year) . "</h2>";

$emp_sql = "SELECT empid, namex FROM tbl_login WHERE empid IS NOT NULL";
$employees = hrms_query_all($conn, $emp_sql);
?>

</div>

            </div>

<div>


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

<script>
function PrintDiv() {
    var divToPrint = document.querySelector('div');
    var newWin = window.open('', 'Print-Window');
    newWin.document.write('<html><body onload="window.print()">' + divToPrint.innerHTML + '</body></html>');
    newWin.document.close();
    setTimeout(function(){ newWin.close(); }, 10);
}
</script>

</body>
</html>
