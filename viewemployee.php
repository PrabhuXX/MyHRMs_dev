<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$empid = (int)($_GET['empid'] ?? 0);
$service = [];

if ($empid > 0) {
    try {
        $service = hrms_query_row($conn,
            "SELECT e.empid, concat(e.Employprifix, e.EmployeeNo) as employcode, d.Designation,
                    p.Principal_Employers, e.Emp_Name, e.Gender, e.DOB, e.Contact1, e.Contact2,
                    e.Email, e.Address, e.Photo, e.Accountno, e.IFSC, e.BankName, e.EPFNO,
                    e.ESINO, e.Status, e.CreatedDate,
                    d.Basic, d.NationalHoliday, d.PaidLeave, d.OverTime, d.Bonus, d.Fooding
             FROM tbl_employeemaster e
             INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
             INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
             WHERE e.empid = ?",
            [$empid]);
    } catch (Throwable $e) {
        $service = [];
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
<!--header start-->
<?php  include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php';?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">

        <div class="row">
            <div class="col-md-12 pagetitle respading">Employee Details</div>
        </div>

        <?php
        if (!empty($service)) {
        ?>

<div class="row">
    <div class="col-md-12" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
        <h4>Employee Personal Details</h4>
    </div>

    <div class="col-md-4 respading" style="padding: 10px;">
        <img class="img-thumbnail" style="width:100%;" src="<?php echo hrms_e('Files/' . $service['Photo']); ?>" >
    </div>

 <div class="col-md-8 respading">

     <div class="row intputdiv">
          <div class="col-md-4">Employee ID : </div>
          <div class="col-md-8"><?php echo hrms_e($service['employcode']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">Employee Name : </div>
          <div class="col-md-8"><?php echo hrms_e($service['Emp_Name']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">Designation :</div>
          <div class="col-md-8"><?php echo hrms_e($service['Designation']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">Principal Employer : </div>
          <div class="col-md-8"><?php echo hrms_e($service['Principal_Employers']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">Gender : </div>
          <div class="col-md-8"><?php echo hrms_e($service['Gender']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">DOB : </div>
          <div class="col-md-8"><?php echo hrms_e($service['DOB']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">Contact No. : </div>
          <div class="col-md-8"><?php echo hrms_e($service['Contact1']); ?>,<?php echo hrms_e($service['Contact2']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">Email : </div>
          <div class="col-md-8"><?php echo hrms_e($service['Email']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">Address : </div>
          <div class="col-md-8"><?php echo hrms_e($service['Address']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">EPF No. : </div>
          <div class="col-md-8"><?php echo hrms_e($service['EPFNO']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-4">ESI NO. : </div>
          <div class="col-md-8"><?php echo hrms_e($service['ESINO']); ?> </div>
     </div>

 </div>

 <div class="col-md-12" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
     <h4>Bank Details</h4>
 </div>

<div class="col-md-12 respading">
    <div class="row intputdiv">
        <div class="col-md-3">Account No. : </div>
        <div class="col-md-8"><?php echo hrms_e($service['Accountno']); ?> </div>
    </div>

    <div class="row intputdiv">
        <div class="col-md-3">IFSC. : </div>
        <div class="col-md-8"><?php echo hrms_e($service['IFSC']); ?> </div>
    </div>
    <div class="row intputdiv">
        <div class="col-md-3"> Bank Name. : </div>
        <div class="col-md-8"><?php echo hrms_e($service['BankName']); ?> </div>
    </div>
</div>

 <div class="col-md-12" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
     <h4>Employee Salary Details</h4>
 </div>

<div class="col-md-12 respading">
    <div class="row intputdiv">
        <div class="col-md-3">Basic. : </div>
        <div class="col-md-8"><?php echo hrms_e($service['Basic']); ?> </div>
    </div>

    <div class="row intputdiv">
        <div class="col-md-3">National Holiday : </div>
        <div class="col-md-8"><?php echo hrms_e($service['NationalHoliday']); ?> </div>
    </div>
    <div class="row intputdiv">
        <div class="col-md-3"> Paid Leave : </div>
        <div class="col-md-8"><?php echo hrms_e($service['PaidLeave']); ?> </div>
    </div>

    <div class="row intputdiv">
        <div class="col-md-3"> Bonus : </div>
        <div class="col-md-8"><?php echo hrms_e($service['Bonus']); ?> </div>
    </div>
    <div class="row intputdiv">
        <div class="col-md-3"> Fooding : </div>
        <div class="col-md-8"><?php echo hrms_e($service['Fooding']); ?> </div>
    </div>

    <div class="row intputdiv">
        <div class="col-md-3"> OT : </div>
        <div class="col-md-8"><?php echo hrms_e($service['OverTime']); ?> </div>
    </div>
</div>

<div class="col-md-12" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
    <h4>Employee Status</h4>
 </div>

 <div class="col-md-12 respading">
     <div class="row intputdiv">
          <div class="col-md-3">Status. : </div>
          <div class="col-md-8"><?php echo hrms_e($service['Status']); ?> </div>
     </div>

     <div class="row intputdiv">
          <div class="col-md-3">Last Update : </div>
          <div class="col-md-8"><?php echo hrms_e($service['CreatedDate']); ?> </div>
     </div>

 </div>

</div>

        <?php
        }
        ?>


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
