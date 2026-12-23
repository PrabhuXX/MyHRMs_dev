<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$msg = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        die('Invalid CSRF token');
    }

    $syear = (int)($_POST['year'] ?? 0);
    $smonth = (int)($_POST['month'] ?? 0);

    if ($smonth < 1 || $smonth > 12 || $syear < 2000 || $syear > 2100) {
        $msg = 'Invalid month or year selected.';
    } else {
        if ($syear == 2024 && $smonth == 3) {
            $end = $syear . '-' . $smonth . '-31';
            $time = strtotime($end);
            $begin = date('Y-m-d', strtotime('-35 day', $time));
        } else {
            $query_date = $syear . '-' . $smonth . '-01';
            $begin = date('Y-m-01', strtotime($query_date));
            $end = date('Y-m-t', strtotime($query_date));
        }

        try {
            // Delete existing salary records for this month/year
            hrms_query($conn, 'DELETE FROM tbl_salary WHERE SalaryMonth = ? AND Salaryyear = ?', [$smonth, $syear]);

            // Insert generated salary records (all user input bound via ? placeholders)
            $sql = "INSERT INTO `tbl_salary`(`empid`, `Date`, `SalaryMonth`, `Salaryyear`, `OTTime`, `Basic`, `NationalHoliday`, `PaidLeave`, `OT`, `Bonos`, `EPF`, `ESI`,  `PersonalAdvance`,`Fooding`,`NA`, `Present`, `Absent`)
            SELECT empid,now() as Date,? as Month,? as Year,
            (SELECT CONCAT(FLOOR(((IFNULL(sum(OT_H),0)*60)+IFNULL(sum(OT_M),0))/60),':',MOD(((IFNULL(sum(OT_H),0)*60)+IFNULL(sum(OT_M),0)),60))FROM tbl_attendance  where empid=e.empid and  (Date>=? AND Date<=?)) AS OT,
            ((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?)))*Basic as Basic,
            ((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?)))*d.NationalHoliday as NH,
            ((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?)))*d.PaidLeave as PaidLeave,
            (select ifnull(sum(OT_Amt),0)  from   tbl_attendance  where empid=e.empid  and  (Date>=? AND Date<=?)) as Overtime,
            ((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?)))*d.Bonus as Bonous,
            Round((((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?)))*Basic)*0.12,0) as EPF,
            round((((((SELECT count(*) FROM tbl_attendance where empid=e.empid and Status='Present' and (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0) FROM tbl_attendance where empid=e.empid and Status='Half Day' and (Date>=? AND Date<=?)))*Basic) +
            (((SELECT count(*) FROM tbl_attendance where empid=e.empid and Status='Present' and (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0) FROM tbl_attendance where empid=e.empid and Status='Half Day' and (Date>=? AND Date<=?)))*d.NationalHoliday) +
            (((SELECT count(*) FROM tbl_attendance where empid=e.empid and Status='Present' and (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0) FROM tbl_attendance where empid=e.empid and Status='Half Day' and (Date>=? AND Date<=?)))*d.PaidLeave)+
            ((select ifnull(sum(OT_Amt),0) from tbl_attendance where empid=e.empid and (Date>=? AND Date<=?)))+
            (select ifnull(sum(NightShift_Amt),0) from tbl_attendance where empid=e.empid and (Date>=? AND Date<=?)))*0.0075),2) as ESI,
            IF((((((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?)))*Basic)*10)/100)>e.Advance,e.Advance,(((((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?)))*Basic)*10)/100)) as emppa,
            ((SELECT ifnull(sum(fd),0) * d.Fooding + ifnull(sum(tiffin),0) * d.tiffin + ifnull(sum(tea),0) * d.tea FROM tbl_attendance where empid=e.empid  and (Date>=? AND Date<=?))) as Fooding,
            (select ifnull(sum(NightShift_Amt),0) from tbl_attendance where empid=e.empid and (Date>=? AND Date<=?)) as NightShift_Amt,
            ((SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Present' and  (Date>=? AND Date<=?))+(SELECT ifnull(sum(0.5),0)  FROM tbl_attendance where empid=e.empid and Status='Half Day' and  (Date>=? AND Date<=?))) as Present,
            (SELECT count(*)  FROM tbl_attendance where empid=e.empid and Status='Absent' and  (Date>=? AND Date<=?)) as Empabsent
            FROM tbl_employeemaster e inner join tbl_designation d on d.Designation_id=e.Designation_id WHERE  e.Status='Active' order by empid ASC";

            // Month/Year columns, then 29 ($begin, $end) bound pairs
            $params = [$smonth, $syear];
            for ($i = 0; $i < 27; $i++) {
                $params[] = $begin;
                $params[] = $end;
            }

            hrms_query($conn, $sql, $params);

            echo "<script type=\"text/javascript\">
              alert(\"New record Updated successfully\");
              window.location = \"SalararySlip.php?month=" . $smonth . "&year=" . $syear . "\"
           </script>";
        } catch (Throwable $e) {
            $msg = 'Error generating salary records.';
        }
    }
}

?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php';?>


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


        <div class="row">
            <div class="col-md-12 pagetitle respading">Salary Management</div>
        </div>


        <div class="row" id="displayarea" style="min-height: 456px">




        <form class="was-validated" method="post" enctype= "multipart/form-data">
            <?php echo hrms_csrf_field(); ?>


        <div class="col-md-4"></div>
        <div class="col-md-4">

          <div class="row">
            <div class="col-md-5" style="padding: 0px;">

                  Select Salary Month

            </div>
            <div class="col-md-7">

                <div class="row">
                    <div class="col-xs-6" style="padding: 0px;">
                        <select  name="month" class="form-control" required="">
                           <option value="">Month</option>
                           <option value="1">January</option>
                           <option value="2">February</option>
                           <option value="3">March</option>
                           <option value="4">April</option>
                           <option value="5">May</option>
                           <option value="6">June</option>
                           <option value="7">July</option>
                           <option value="8">August</option>
                           <option value="9">September</option>
                           <option value="10">October</option>
                           <option value="11">November</option>
                           <option value="12">December</option>
                      </select>  </div>
                     <div class="col-xs-6" style="padding: 0px;">
                           <select name="year" class="form-control" required="">
                             <option value="">Year</option>
                             <?php
                             $years = hrms_query_all($conn, 'SELECT Yearid, Year FROM tbl_year ORDER BY Year');
                             foreach ($years as $row) {
                                 echo ' <option value="' . hrms_e($row['Year']) . '">' . hrms_e($row['Year']) . '</option>';
                             }
                             ?>
                           </select>
                     </div>

                </div>




            </div>
           </div>


          <div class="row">
            <div class="col-xs-12" style="padding: 10px 0PX; text-align: right;">
               <input type="submit" class="btn btn-primary" name="submit" value="Submit">
            </div>
          </div>

        </div>
        <div class="col-md-4"></div>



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
<!--[if lte IE 8]><script language="javascript" type="text/javascript" src="js/flot-chart/excanvas.min.js"></script><![endif]-->
<script src="js/jquery.scrollTo.js"></script>
</body>
</html>
