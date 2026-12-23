<?php
declare(strict_types=1);

// Security: session guard + security helpers must be included before any output.
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

// Dashboard aggregate stats (no user input).
$sql = "SELECT
    (SELECT count(*) FROM tbl_employeemaster WHERE Status='Active') AS Totalemployee,
    (SELECT count(*) FROM tbl_attendance a WHERE Status='Present' AND DATE_FORMAT(Date,'%Y/%m/%d')=DATE_FORMAT(now(),'%Y/%m/%d')) AS Present,
    (SELECT CONCAT(FLOOR(((IFNULL(sum(SUBSTRING_INDEX(o.Othour,'.',1)),0)*60)+IFNULL(sum(SUBSTRING_INDEX(o.Othour,'.',-1)),0))/60),'.',MOD(IFNULL(sum(SUBSTRING_INDEX(o.Othour,'.',-1)),0),60)) AS TOTALOT FROM tbl_dailyotmanagement o WHERE DATE_FORMAT(Date,'%Y/%m/%d')=DATE_FORMAT(now(),'%Y/%m/%d')) AS OTtime,
    (SELECT IFNULL(sum(Foodingamount),0) FROM tbl_dailyfooding WHERE DATE_FORMAT(Date,'%Y/%m/%d')=DATE_FORMAT(now(),'%Y/%m/%d')) AS Fooding,
    (SELECT IFNULL(sum(Advance),0) FROM tbl_employeemaster) AS Personaladvance";

$service = hrms_query_row($conn, $sql);
$Totalemployee = $service['Totalemployee'] ?? 0;
$TotalPresent = $service['Present'] ?? 0;
$TodayOTTime = $service['OTtime'] ?? 0;
$Birthdaydate = $service['Fooding'] ?? 0;
$Totalpersonaladvance = $service['Personaladvance'] ?? 0;
?>
<!DOCTYPE html>
<head>
<?php include 'headerlink.php';?>
</head>
<body>
<section id="container">
<!--header start-->
<?php  include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php';?>
<!--main content start-->
<section id="main-content">
    <section class="wrapper">
        <!-- //market-->
        <div class="market-updates">

            <div class="col-md-3 market-update-gd">
                <div class="market-update-block clr-block-1">
                    <div class="col-md-4 market-update-right">
                        <i class="fa fa-users" ></i>
                    </div>
                    <div class="col-md-8 market-update-left">
                    <h4>Employee</h4>
                        <h3><?= hrms_e($Totalemployee) ?></h3>
                        <p>Total No Of Active Employee</p>
                    </div>
                    <div class="clearfix"> </div>
                </div>
            </div>


            <div class="col-md-3 market-update-gd">
                <div class="market-update-block clr-block-2">
                    <div class="col-md-4 market-update-right">
                        <i class="fa fa-eye"> </i>
                    </div>
                     <div class="col-md-8 market-update-left">
                    <h4>Attendance</h4>
                    <h3><?= hrms_e($TotalPresent) ?></h3>
                    <p>No Of Employee Present In Today</p>
                  </div>
                  <div class="clearfix"> </div>
                </div>
            </div>

            <div class="col-md-3 market-update-gd">
                <div class="market-update-block clr-block-3">
                    <div class="col-md-4 market-update-right">
                        <i class="fa fa-clock-o"></i>
                    </div>
                    <div class="col-md-8 market-update-left">
                        <h4>Overt Time</h4>
                        <h3><?= hrms_e($TodayOTTime) ?></h3>
                        <p>Total OT Hour In Today</p>
                    </div>
                  <div class="clearfix"> </div>
                </div>
            </div>
            <div class="col-md-3 market-update-gd">
                <div class="market-update-block clr-block-4">
                    <div class="col-md-4 market-update-right">
                        <i class="fa fa-cutlery" aria-hidden="true"></i>
                    </div>
                    <div class="col-md-8 market-update-left">
                        <h4>Fooding</h4>
                        <h3><?= hrms_e($Birthdaydate) ?></h3>
                        <p>Totl Fooding Amount In Today</p>
                    </div>
                  <div class="clearfix"> </div>
                </div>
            </div>
           <div class="clearfix"> </div>
        </div>
        <!-- //market-->


            <!-- tasks -->

            <!-- //tasks -->
            <div class="agileits-w3layouts-stats">
                    <div class="col-md-4 stats-info widget">
                        <div class="stats-info-agileits">
                        <div class="stats-title">
                            <h4 class="title" style="margin-bottom: 0">Total Personal Advance</h4>
                            <h3 style="color: #fc3158;text-align: center;margin-bottom: 15px">RS. <?= hrms_e($Totalpersonaladvance) ?></h3>
                            </div>
                            <div class="stats-body">
                                <ul class="list-unstyled">

 <?php
$i = 0;
$rows = hrms_query_all($conn, "SELECT e.empid, concat(e.Employprifix,e.EmployeeNo) as employeecode, e.Emp_Name, e.Advance FROM tbl_employeemaster e WHERE e.Advance>0 ORDER BY e.Advance DESC LIMIT 6");

foreach ($rows as $row) {
    $i++;
    ?>
                                    <li><?= hrms_e($row['employeecode']) ?> <span class="pull-right"><?= hrms_e($row['Advance']) ?></span>
                                    </li>
                                    <?php
}
                                  ?>

                                </ul>
                            </div>
                        </div>
                    </div>



                    <div class="col-md-8 stats-info stats-last widget-shadow">
                        <div class="stats-last-agile">
                          <h4 class="title" style="margin-bottom: 0">Salary Dr Last 6 Month</h4>

                            <table class="table stats-table ">
                                <thead>
                                    <tr>
                                        <th>S.NO</th>
                                        <th>Month</th>
                                        <th>Salary Amount</th>

                                    </tr>
                                </thead>
                                <tbody>

<?php
$end = date('Y-m', time())."-25";
$time = strtotime($end);
$begin = date("Y-m-d", strtotime("-6 month", $time));
$startDate = new \DateTime($begin);
$endDate = new \DateTime($end);
$i = 1;
for ($date = $startDate; $date < $endDate; $date->modify('+1 month')) {
    $monthYear = $date->format('m-Y');
    $Getsal = hrms_query_row($conn,
        "SELECT ifnull(sum((e.Basic+e.NationalHoliday+e.PaidLeave+e.OT+e.Bonos)-(e.EPF+e.ESI+e.Fooding+e.PersonalAdvance)),0) AS NS
         FROM tbl_salary e
         WHERE DATE_FORMAT(concat(e.Salaryyear,'-',e.SalaryMonth,'-25'), '%m-%Y') = ?",
        [$monthYear]);
    ?>
             <tr>
                <td><?= hrms_e($i) ?></td>
                <td><?= hrms_e($monthYear) ?></td>
                <td><?= hrms_e($Getsal['NS'] ?? 0) ?></td>
            </tr>
            <?php
    $i = $i + 1;
}
?>


                                </tbody>
                            </table>
                        </div>
                    </div>
                    <div class="clearfix"> </div>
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
<!-- morris JavaScript -->
<script>
    $(document).ready(function() {
        //BOX BUTTON SHOW AND CLOSE
       jQuery('.small-graph-box').hover(function() {
          jQuery(this).find('.box-button').fadeIn('fast');
       }, function() {
          jQuery(this).find('.box-button').fadeOut('fast');
       });
       jQuery('.small-graph-box .box-close').click(function() {
          jQuery(this).closest('.small-graph-box').fadeOut(200);
          return false;
       });

        //CHARTS
        function gd(year, day, month) {
            return new Date(year, month - 1, day).getTime();
        }

        graphArea2 = Morris.Area({
            element: 'hero-area',
            padding: 10,
            behaveLikeLine: true,
            gridEnabled: false,
            gridLineColor: '#dddddd',
            axes: true,
            resize: true,
            smooth:true,
            pointSize: 0,
            lineWidth: 0,
            fillOpacity:0.85,
            data: [
                {period: '2015 Q1', iphone: 2668, ipad: null, itouch: 2649},
                {period: '2015 Q2', iphone: 15780, ipad: 13799, itouch: 12051},
                {period: '2015 Q3', iphone: 12920, ipad: 10975, itouch: 9910},
                {period: '2015 Q4', iphone: 8770, ipad: 6600, itouch: 6695},
                {period: '2016 Q1', iphone: 10820, ipad: 10924, itouch: 12300},
                {period: '2016 Q2', iphone: 9680, ipad: 9010, itouch: 7891},
                {period: '2016 Q3', iphone: 4830, ipad: 3805, itouch: 1598},
                {period: '2016 Q4', iphone: 15083, ipad: 8977, itouch: 5185},
                {period: '2017 Q1', iphone: 10697, ipad: 4470, itouch: 2038},

            ],
            lineColors:['#eb6f6f','#926383','#eb6f6f'],
            xkey: 'period',
            redraw: true,
            ykeys: ['iphone', 'ipad', 'itouch'],
            labels: ['All Visitors', 'Returning Visitors', 'Unique Visitors'],
            pointSize: 2,
            hideHover: 'auto',
            resize: true
        });

    });
</script>
<!-- calendar -->
    <script type="text/javascript" src="js/monthly.js"></script>
    <script type="text/javascript">
        $(window).load( function() {

            $('#mycalendar').monthly({
                mode: 'event',

            });

            $('#mycalendar2').monthly({
                mode: 'picker',
                target: '#mytarget',
                setWidth: '250px',
                startHidden: true,
                showTrigger: '#mytarget',
                stylePast: true,
                disablePast: true
            });

        switch(window.location.protocol) {
        case 'http:':
        case 'https:':
        // running on a server, should be good.
        break;
        case 'file:':
        alert('Just a heads-up, events will not work when run locally.');
        }

        });
    </script>
    <!-- //calendar -->
</body>
</html>
