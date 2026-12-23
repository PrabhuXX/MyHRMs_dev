<?php
declare(strict_types=1);

/**
 * Editemployee — production-hardened.
 *
 * Security controls applied:
 *   * Authentication + session hardening via session.php (require_once).
 *   * CSRF protection on the update form (hrms_verify_csrf / hrms_csrf_field).
 *   * All SQL via prepared statements (hrms_query / hrms_query_all) — no string
 *     interpolation of user input; $_GET['eid'] is bound as a parameter.
 *   * All DB output escaped with hrms_e() (XSS prevention); stripslashes() removed.
 */

require_once 'session.php';
require_once 'connection.php';

$csrf = hrms_csrf_token();

$eid = isset($_GET['eid']) ? (int)$_GET['eid'] : 0;
$employee = [];
$loadError = '';

// ---------- Load employee for editing ----------
if ($eid > 0) {
    try {
        $employee = hrms_query_row($conn,
            "SELECT `empid`, d.Designation_id, `PrincipalEmployers_id`, `Employprifix`, `EmployeeNo`,
                    `Emp_Name`, `Gender`, `DOB`, `Contact1`, `Contact2`, `Email`, `Address`, `Photo`,
                    `Accountno`, `IFSC`, `BankName`, `EPFNO`, `ESINO`, `Advance`,
                    `Basic`, `NationalHoliday`, `PaidLeave`, `OverTime`, `Bonus`, `Fooding`, `NA`,
                    e.Status
             FROM tbl_employeemaster e
             INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
             WHERE empid = ? LIMIT 1",
            [$eid]);
        if ($employee === []) {
            $loadError = 'Employee not found.';
        }
    } catch (Throwable $e) {
        $loadError = 'Unable to load employee.';
        error_log('HRMS edit employee load failed: ' . $e->getMessage());
    }
} else {
    $loadError = 'No employee id provided.';
}

$designations = hrms_query_all($conn, "SELECT Designation_id, Designation FROM tbl_designation ORDER BY Designation ASC");
$principals   = hrms_query_all($conn, "SELECT PrincipalEmployers_id, Principal_Employers FROM tbl_principal_employers ORDER BY Principal_Employers ASC");

$updateSuccess = '';
$updateError   = '';

// ---------- Update employee ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit']) && $_POST['submit'] === 'Submit') {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $updateError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $editEid = (int)($_GET['eid'] ?? 0);
        if ($editEid <= 0) {
            $updateError = 'Invalid employee id.';
        } else {
            $name        = trim((string)($_POST['txt_name'] ?? ''));
            $gender      = trim((string)($_POST['selectgender'] ?? ''));
            $dob         = trim((string)($_POST['dob'] ?? ''));
            $contact1    = trim((string)($_POST['txt_contacnno1'] ?? ''));
            $contact2    = trim((string)($_POST['txt_contacnno2'] ?? ''));
            $email       = trim((string)($_POST['txt_email'] ?? ''));
            $address     = trim((string)($_POST['txtaddress'] ?? ''));
            $did         = trim((string)($_POST['selectdeg'] ?? ''));
            $principal   = trim((string)($_POST['selectPrincipal'] ?? ''));
            $acno        = trim((string)($_POST['txt_acno'] ?? ''));
            $ifsc        = trim((string)($_POST['txt_ifsc'] ?? ''));
            $bankname    = trim((string)($_POST['txt_bank'] ?? ''));
            $epfno       = trim((string)($_POST['txt_epfno'] ?? ''));
            $esino       = trim((string)($_POST['txt_esino'] ?? ''));
            $sts         = trim((string)($_POST['selectsts'] ?? ''));

            try {
                hrms_query($conn,
                    "UPDATE tbl_employeemaster
                     SET Designation_id = ?, PrincipalEmployers_id = ?, Emp_Name = ?, Gender = ?,
                         DOB = ?, Contact1 = ?, Contact2 = ?, Email = ?, Address = ?,
                         Accountno = ?, IFSC = ?, BankName = ?, EPFNO = ?, ESINO = ?, Status = ?
                     WHERE empid = ?",
                    [$did, $principal, $name, $gender, $dob, $contact1, $contact2, $email, $address,
                     $acno, $ifsc, $bankname, $epfno, $esino, $sts, $editEid]);
                $updateSuccess = 'Record updated successfully.';
                $employee = hrms_query_row($conn,
                    "SELECT `empid`, d.Designation_id, `PrincipalEmployers_id`, `Employprifix`, `EmployeeNo`,
                            `Emp_Name`, `Gender`, `DOB`, `Contact1`, `Contact2`, `Email`, `Address`, `Photo`,
                            `Accountno`, `IFSC`, `BankName`, `EPFNO`, `ESINO`, `Advance`,
                            `Basic`, `NationalHoliday`, `PaidLeave`, `OverTime`, `Bonus`, `Fooding`, `NA`,
                            e.Status
                     FROM tbl_employeemaster e
                     INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
                     WHERE empid = ? LIMIT 1",
                    [$editEid]);
            } catch (Throwable $e) {
                $updateError = 'Update failed.';
                error_log('HRMS edit employee update failed: ' . $e->getMessage());
            }
        }
    }
}

// ---------- Cancel ----------
if (isset($_POST['cancel'])) {
    header("location: EmployeeMaster.php");
    exit;
}

function sel($value, $current): string
{
    return $value == $current ? ' selected' : '';
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php     include 'headerlink.php';
    ?>

    <script>
        function selectdesignation()
        {
            var descid = $("#seldesc").val();
            $.ajax({
                type: 'GET',
                contentType: "application/json; charset=utf-8",
                url: "selectdesignation.php",
                data: 'id=' + descid,
                async: false,
                success: function (response) {
                    var dataResult = JSON.parse(response);

                    if (dataResult[0].status == 1) {
                        $("#txt_basic").val(dataResult[0].Basic);
                        $("#txt_NationalHoliday").val(dataResult[0].NationalHoliday);
                        $("#txt_PaidLeave").val(dataResult[0].PaidLeave);
                        $("#txt_Bonus").val(dataResult[0].Bonus);
                        $("#txt_Fooding").val(dataResult[0].Fooding);
                        $("#txt_OT").val(dataResult[0].OT);
                        $("#txt_NightAllowance").val(dataResult[0].NIA);
                    } else if (dataResult.statusCode == 0) {
                        $("#txt_basic").val("");
                        $("#txt_NationalHoliday").val("");
                        $("#txt_PaidLeave").val("");
                        $("#txt_Bonus").val("");
                        $("#txt_Fooding").val("");
                        $("#txt_OT").val("");
                        $("#txt_NightAllowance").val("");
                    }
                },
                error: function (response) {
                    $("#txt_basic").val("");
                    $("#txt_NationalHoliday").val("");
                    $("#txt_PaidLeave").val("");
                    $("#txt_Bonus").val("");
                    $("#txt_Fooding").val("");
                    $("#txt_OT").val("");
                    $("#txt_NightAllowance").val("");
                }
            });
            return false;
        }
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


<?php include 'searchemployee.php';?>

        <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
            <div class="col-md-8 ">Edit Employee</div>
            <div class="col-md-4 " style="text-align: right;">


           </div>


        </div>



<?php if ($loadError !== ''): ?>
    <div style="color: red; margin: 8px 0;"><?php echo hrms_e($loadError); ?></div>
<?php endif; ?>

<form class="was-validated" method="post" enctype="multipart/form-data">
    <?php echo hrms_csrf_field(); ?>

    <?php if ($updateSuccess !== ''): ?>
        <div style="color: green; margin: 8px 0;"><?php echo hrms_e($updateSuccess); ?></div>
    <?php endif; ?>
    <?php if ($updateError !== ''): ?>
        <div style="color: red; margin: 8px 0;"><?php echo hrms_e($updateError); ?></div>
    <?php endif; ?>


        <div class="row" id="inputarea">
            <div class="col-md-8" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
                <h4>Employee Personal Details</h4>
            </div>

            <div class="col-md-8 respading">
              <div class="row">
                  <div class="col-md-12 intputdiv">
                      Employee Name
                      <input name="txt_name" type="text" class="form-control" placeholder="Employee Name" required=""
                             value="<?php echo hrms_e($employee['Emp_Name'] ?? ''); ?>"/>
                   </div>

              </div>

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                      Gender
                       <select name="selectgender" class="form-control" required="">

                           <option value="">Select Gender</option>
                      <?php
                      $gender = $employee['Gender'] ?? '';
                      echo "<option value=\"Male\"" . sel('Male', $gender) . ">Male</option>";
                      echo "<option value=\"Female\"" . sel('Female', $gender) . ">Female</option>";
                      echo "<option value=\"Other\"" . sel('Other', $gender) . ">Other</option>";
                      ?>

                           </select>
                   </div>

                  <div class="col-md-6 intputdiv">
                       D.O.B
                      <input name="dob" type="date" class="form-control" required=""
                             value="<?php echo hrms_e($employee['DOB'] ?? ''); ?>"/>

                   </div>


              </div>

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                      Contact No(1)
                      <input name="txt_contacnno1" type="text" class="form-control" placeholder="Contact No(1)" required=""
                             value="<?php echo hrms_e($employee['Contact1'] ?? ''); ?>"/>
                   </div>
                  <div class="col-md-6 intputdiv">
                       Contact No(2)
                      <input name="txt_contacnno2" type="text" class="form-control" placeholder="Contact No(2)"
                             value="<?php echo hrms_e($employee['Contact2'] ?? ''); ?>"/>

                   </div>


              </div>

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                     Email
                      <input name="txt_email" type="text" class="form-control" placeholder="Email" required=""
                             value="<?php echo hrms_e($employee['Email'] ?? ''); ?>"/>
                   </div>

                   <!-- Photo field removed in this hardened version; photo can be managed separately -->

              </div>

                 <div class="row">
                  <div class="col-md-12  intputdiv">
                     Address
                      <textarea id="TextArea1" name="txtaddress" class="form-control" cols="20" rows="3"><?php echo hrms_e($employee['Address'] ?? ''); ?>
                      </textarea>

                   </div>

              </div>



<div class="row">
                  <div class="col-md-6  intputdiv">
                     EPF No.
                      <input name="txt_epfno" type="text" class="form-control" placeholder="EPF No" required=""
                             value="<?php echo hrms_e($employee['EPFNO'] ?? ''); ?>"/>
                   </div>

                      <div class="col-md-6  intputdiv">
                     ESI No.
                     <input name="txt_esino" type="text" class="form-control" placeholder="ESI No" required=""
                            value="<?php echo hrms_e($employee['ESINO'] ?? ''); ?>"/>
                   </div>

              </div>


                  <div class="row">
                  <div class="col-md-6  intputdiv">
                      Select Degignation
                       <select name="selectdeg" id="seldesc" onchange="selectdesignation();return false;"
                               class="form-control" required="">

                       <option value="">Select Degignation</option>
<?php
foreach ($designations as $row):
?>
                       <option value="<?php echo hrms_e($row["Designation_id"]); ?>"
                               <?php echo sel($row["Designation_id"], $employee['Designation_id'] ?? ''); ?>>
                           <?php echo hrms_e($row["Designation"]); ?>
                       </option>
<?php
endforeach;
?>


                           </select>
                   </div>

 <div class="col-md-6  intputdiv">
                      Select Principal Employers
                       <select name="selectPrincipal" class="form-control" required="">

<option value="">Select Principal Employers </option>
<?php
foreach ($principals as $row):
?>
      <option value="<?php echo hrms_e($row["PrincipalEmployers_id"]); ?>"
                <?php echo sel($row["PrincipalEmployers_id"], $employee['PrincipalEmployers_id'] ?? ''); ?>>
          <?php echo hrms_e($row["Principal_Employers"]); ?>
      </option>
<?php
endforeach;
?>


                           </select>
                   </div>
              </div>

            </div>

<div class="col-md-8" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
                <h4>Bank Details</h4>
            </div>


          <div class="col-md-8 respading">

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                     Account No.
                      <input name="txt_acno" type="text" class="form-control" placeholder="Account No." required=""
                             value="<?php echo hrms_e($employee['Accountno'] ?? ''); ?>"/>
                   </div>
                  <div class="col-md-6 intputdiv">
                     IFSC
                      <input name="txt_ifsc" type="text" class="form-control" placeholder="IFSC" required=""
                             value="<?php echo hrms_e($employee['IFSC'] ?? ''); ?>"/>

                   </div>



              </div>

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                    Bank Name.
                      <input name="txt_bank" type="text" class="form-control" placeholder="Bank Name." required=""
                             value="<?php echo hrms_e($employee['BankName'] ?? ''); ?>"/>
                   </div>

               </div>

 </div>



             <div class="col-md-8" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
                <h4>Employee Salary Details</h4>
            </div>
             <div class="col-md-8 respading">

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                     Basic
                      <input id="txt_basic" disabled name="txt_basic" type="number" class="form-control"
                             placeholder="Basic" required="" value="<?php echo hrms_e($employee['Basic'] ?? ''); ?>"/>
                   </div>
                  <div class="col-md-6 intputdiv">
                     National Holiday
                      <input id="txt_NationalHoliday" disabled type="number" class="form-control"
                             placeholder="National Holiday" required=""
                             value="<?php echo hrms_e($employee['NationalHoliday'] ?? ''); ?>"/>

                   </div>



              </div>


                 <div class="row">
                  <div class="col-md-6  intputdiv">
                    Paid Leave
                      <input id="txt_PaidLeave" disabled type="number" class="form-control" placeholder="Paid Leave" required=""
                             value="<?php echo hrms_e($employee['PaidLeave'] ?? ''); ?>"/>
                   </div>

                     <div class="col-md-6  intputdiv">
                    Bonus
                      <input id="txt_Bonus" disabled type="number" class="form-control" placeholder="Bonus" required=""
                             value="<?php echo hrms_e($employee['Bonus'] ?? ''); ?>"/>
                   </div>

              </div>

               <div class="row">
                  <div class="col-md-6  intputdiv">
                    Fooding
                      <input id="txt_Fooding" disabled type="number" class="form-control" placeholder="Fooding" required=""
                             value="<?php echo hrms_e($employee['Fooding'] ?? ''); ?>"/>
                   </div>

                     <div class="col-md-6  intputdiv">
                    OT
                      <input id="txt_OT" disabled type="number" class="form-control" placeholder="OT" required=""
                             value="<?php echo hrms_e($employee['OverTime'] ?? ''); ?>"/>
                   </div>

              </div>

              <div class="row">
                  <div class="col-md-6  intputdiv">
                    Night Allowance:
                      <input id="txt_NightAllowance" disabled type="number" class="form-control"
                             placeholder="Night Allowance" value="<?php echo hrms_e($employee['NA'] ?? ''); ?>" required=""/>

                   </div>

                     <div class="col-md-6  intputdiv">


              </div>


              <div class="row">
                  <div class="col-md-12 intputdiv" style="text-align:right;">
                     <input type="submit" class="btn btn-primary" name="submit" value="Submit"/>
                      <input type="submit" class="btn btn-danger" name="cancel" value="Cancel"/>

                   </div>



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
