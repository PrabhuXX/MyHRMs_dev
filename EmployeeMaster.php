<?php
declare(strict_types=1);

/**
 * EmployeeMaster — production-hardened.
 *
 * Security controls applied:
 *   * Authentication + session hardening via session.php (require_once).
 *   * CSRF protection on every form submission (hrms_verify_csrf / hrms_csrf_field).
 *   * All SQL via prepared statements (hrms_query / hrms_query_all) — no string
 *     interpolation of user input.
 *   * All DB output escaped with hrms_e() (XSS prevention); stripslashes() removed.
 *   * File upload validated by MIME type + extension, not extension alone.
 */

require_once 'session.php';
require_once 'connection.php';

$csrf = hrms_csrf_token();

/**
 * Fetch the employee listing, optionally filtered by search key / designation /
 * principal employer. All parameters are bound — never interpolated.
 */
function fetchEmployees(mysqli $conn, string $searchKey = '', int $designation = 0, int $principal = 0): array
{
    $sql = "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1, Email
            FROM tbl_employeemaster e
            INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
            INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
            WHERE e.Status = 'Active'";
    $params = [];
    if ($searchKey !== '') {
        $sql .= " AND (Emp_Name LIKE ? OR CONCAT(Employprifix, EmployeeNo) LIKE ?)";
        $like = '%' . $searchKey . '%';
        $params[] = $like;
        $params[] = $like;
    }
    if ($designation !== 0) {
        $sql .= " AND e.Designation_id = ?";
        $params[] = $designation;
    }
    if ($principal !== 0) {
        $sql .= " AND e.PrincipalEmployers_id = ?";
        $params[] = $principal;
    }
    $sql .= " ORDER BY empid DESC";
    return hrms_query_all($conn, $sql, $params);
}

$employees   = fetchEmployees($conn);
$designations = hrms_query_all($conn, "SELECT Designation_id, Designation FROM tbl_designation ORDER BY Designation ASC");
$principals  = hrms_query_all($conn, "SELECT PrincipalEmployers_id, Principal_Employers FROM tbl_principal_employers ORDER BY Principal_Employers ASC");

$insertSuccess = '';
$insertError   = '';
$searchError   = '';
$deleteSuccess = '';
$deleteError   = '';

// ---------- Insert new employee ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit']) && $_POST['submit'] === 'Submit') {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $insertError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $name      = trim((string)($_POST['txt_name'] ?? ''));
        $gender    = trim((string)($_POST['selectgender'] ?? ''));
        $dob       = trim((string)($_POST['dob'] ?? ''));
        $contact1  = trim((string)($_POST['txt_contacnno1'] ?? ''));
        $contact2  = trim((string)($_POST['txt_contacnno2'] ?? ''));
        $email     = trim((string)($_POST['txt_email'] ?? ''));
        $address   = trim((string)($_POST['txtaddress'] ?? ''));
        $did       = trim((string)($_POST['selectdeg'] ?? ''));
        $principal = trim((string)($_POST['selectPrincipal'] ?? ''));
        $acno      = trim((string)($_POST['txt_acno'] ?? ''));
        $ifsc      = trim((string)($_POST['txt_ifsc'] ?? ''));
        $bankname  = trim((string)($_POST['txt_bank'] ?? ''));
        $epfno     = trim((string)($_POST['txt_epfno'] ?? ''));
        $esino     = trim((string)($_POST['txt_esino'] ?? ''));
        $emppre    = 'ST' . date('Y');

        $photo = 'noimage.png';
        $uploadOk   = true;
        $uploadError = '';

        if (isset($_FILES['fileToUpload']) && $_FILES['fileToUpload']['error'] === UPLOAD_ERR_OK) {
            if ($_FILES['fileToUpload']['size'] >= 5000000) {
                $uploadOk   = false;
                $uploadError = 'File size is too large.';
            } else {
                $finfo = new finfo(FILEINFO_MIME_TYPE);
                $mime  = $finfo->file($_FILES['fileToUpload']['tmp_name']);
                $ext   = strtolower(pathinfo($_FILES['fileToUpload']['name'], PATHINFO_EXTENSION));
                $allowed = ['image/jpeg' => 'jpg', 'image/png' => 'png'];
                if (!isset($allowed[$mime]) || !in_array($ext, ['jpg', 'png', 'jpeg'], true)) {
                    $uploadOk   = false;
                    $uploadError = 'Invalid file type. Only JPG/PNG are allowed.';
                } else {
                    $newfilename = date('dmYHis');
                    $extension  = $allowed[$mime];
                    $basename   = $newfilename . '.' . $extension;
                    $destination = 'Files/' . $basename;
                    if (!move_uploaded_file($_FILES['fileToUpload']['tmp_name'], $destination)) {
                        $uploadOk   = false;
                        $uploadError = 'Failed to store uploaded file.';
                    } else {
                        $photo = $basename;
                    }
                }
            }
        } elseif (isset($_FILES['fileToUpload']) && $_FILES['fileToUpload']['error'] !== UPLOAD_ERR_NO_FILE) {
            $uploadOk   = false;
            $uploadError = 'File upload error.';
        }

        if ($uploadOk) {
            try {
                hrms_query($conn,
                    "INSERT INTO tbl_employeemaster
                        (Designation_id, PrincipalEmployers_id, Employprifix, EmployeeNo,
                         Emp_Name, Gender, DOB, Contact1, Contact2, Email, Address, Photo,
                         Accountno, IFSC, BankName, EPFNO, ESINO, Advance, Status, CreatedDate)
                     SELECT ?, ?, ?,
                            (COALESCE((SELECT EmployeeNo FROM tbl_employeemaster WHERE Employprifix = ? ORDER BY empid DESC LIMIT 1), 0) + 1),
                         ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 'Active', NOW()",
                    [$did, $principal, $emppre, $emppre, $name, $gender, $dob, $contact1, $contact2,
                     $email, $address, $photo, $acno, $ifsc, $bankname, $epfno, $esino]);
                $insertSuccess = 'New record created successfully.';
                $employees = fetchEmployees($conn);
            } catch (Throwable $e) {
                $insertError = 'Database error while saving the record.';
                error_log('HRMS insert employee failed: ' . $e->getMessage());
            }
        } else {
            $insertError = $uploadError;
        }
    }
}

// ---------- Search ----------
if (isset($_POST['serchsubmit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $searchError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $designation = (int)($_POST['Degignation'] ?? 0);
        $searchkey   = trim((string)($_POST['searchkey'] ?? ''));
        $principal   = (int)($_POST['selectPrincipal'] ?? 0);
        $employees = fetchEmployees($conn, $searchkey, $designation, $principal);
    }
}

// ---------- Delete ----------
if (isset($_POST['cid'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $deleteError = 'Invalid request. Please refresh the page and try again.';
    } else {
        $cid = (int)($_POST['cid']);
        try {
            hrms_query($conn, "DELETE FROM tbl_employeemaster WHERE empid = ?", [$cid]);
            $deleteSuccess = 'Successfully deleted.';
            $employees = fetchEmployees($conn);
        } catch (Throwable $e) {
            $deleteError = 'Delete failed.';
            error_log('HRMS delete employee failed: ' . $e->getMessage());
        }
    }
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php     include 'headerlink.php';
    ?>

    <script>
        function inputshow() {
            $("#inputarea").show();
            $("#displayarea").hide();
        }
        function stockshow() {
            $("#inputarea").hide();
            $("#displayarea").show();
        }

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
            <div class="col-md-8 ">New Employee</div>
            <div class="col-md-4 " style="text-align: right;">


             <button type="button" class="btn btn-info" data-toggle="modal" data-target="#myModal"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
              <input type="submit" class="btn btn-primary" name="Newemp" onclick="inputshow();" value="New Employee">

           </div>


        </div>






        <div class="row" id="displayarea">


            <div class="col-md-12" style="overflow: auto;">

              <form method="post">
                <?php echo hrms_csrf_field(); ?>

                <table class="table stats-table "><tr><th>Sl No.</th><th>Employee Id</th><th>Designation</th><th>Principal Employers</th><th>Employee Name</th><th>Contact No</th><th>Email</th><th>Edit</th><th>Delete</th></tr>

<?php

$i = 0;
foreach ($employees as $row):
    $i++;
?>

<tr>
    <td><?php echo hrms_e($i); ?></td>
    <td><?php echo hrms_e($row["Employprifix"] . $row["EmployeeNo"]); ?></td>
    <td><?php echo hrms_e($row["Designation"]); ?></td>
    <td><?php echo hrms_e($row["Principal_Employers"]); ?></td>
    <td><?php echo hrms_e($row["Emp_Name"]); ?></td>
    <td><?php echo hrms_e($row["Contact1"]); ?></td>
    <td><?php echo hrms_e($row["Email"]); ?></td>
    <td> <span style="padding:5px;"><a href="Editemployee.php?eid=<?php echo hrms_e($row["empid"]); ?>"><i class="fa fa-pencil-square-o"></i></a>

                     </td><td>  <span style="padding:5px;">
<button style="background-color:#fff;border: none;color: red;" value="<?php echo hrms_e($row["empid"]); ?>" name="cid"><i class="fa fa-trash" ></i></button>
                     </span></td></tr>

<?php
endforeach;

if (count($employees) === 0):
?>
<tr><td colspan="9">0 results</td></tr>
<?php endif; ?>


                </table>
                </form>

            </div>
        </div>



<form class="was-validated" method="post" enctype= "multipart/form-data">
    <?php echo hrms_csrf_field(); ?>

    <?php if ($insertSuccess !== ''): ?>
        <div style="color: green; margin: 8px 0;"><?php echo hrms_e($insertSuccess); ?></div>
    <?php endif; ?>
    <?php if ($insertError !== ''): ?>
        <div style="color: red; margin: 8px 0;"><?php echo hrms_e($insertError); ?></div>
    <?php endif; ?>
    <?php if ($deleteSuccess !== ''): ?>
        <div style="color: green; margin: 8px 0;"><?php echo hrms_e($deleteSuccess); ?></div>
    <?php endif; ?>
    <?php if ($deleteError !== ''): ?>
        <div style="color: red; margin: 8px 0;"><?php echo hrms_e($deleteError); ?></div>
    <?php endif; ?>
    <?php if ($searchError !== ''): ?>
        <div style="color: red; margin: 8px 0;"><?php echo hrms_e($searchError); ?></div>
    <?php endif; ?>


        <div class="row" id="inputarea" style="display:none;" >
            <div class="col-md-8" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
                <h4>Employee Personal Details</h4>
            </div>

            <div  class="col-md-8 respading">
              <div class="row">
                  <div class="col-md-12 intputdiv">
                      Employee Name
                      <input name="txt_name" type="text" class="form-control" placeholder="Employee Name" required="" />
                   </div>

              </div>


                 <div class="row">
                  <div class="col-md-6  intputdiv">
                      Gender
                       <select  name="selectgender" class="form-control" required="">
                           <option value="">Select Gender</option>
                           <option value="Male">Male</option>
                           <option value="Female">Female</option>
                           <option value="Other">Other</option>
                           </select>
                   </div>
                  <div class="col-md-6 intputdiv">
                       D.O.B
                      <input name="dob" type="date" class="form-control"  required="" />

                   </div>


              </div>

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                      Contact No(1)
                      <input name="txt_contacnno1" type="text" class="form-control" placeholder="Contact No(1)" required="" />
                   </div>
                  <div class="col-md-6 intputdiv">
                       Contact No(2)
                      <input name="txt_contacnno2" type="text" class="form-control" placeholder="Contact No(2)" />

                   </div>


              </div>


                 <div class="row">
                  <div class="col-md-6  intputdiv">
                     Email
                      <input name="txt_email" type="text" class="form-control" placeholder="Email" required="" />
                   </div>

                      <div class="col-md-6  intputdiv">
                     Employee Photo
                      <input name="fileToUpload" type="file" />
                   </div>

              </div>


                 <div class="row">
                  <div class="col-md-12  intputdiv">
                     Address
                      <textarea id="TextArea1" name="txtaddress" class="form-control" cols="20" rows="3"></textarea>

                   </div>

              </div>






<div class="row">
                  <div class="col-md-6  intputdiv">
                      EPF No.
                      <input name="txt_epfno" type="text" class="form-control" placeholder="EPF No" required="" />
                   </div>

                      <div class="col-md-6  intputdiv">
                     ESI No.
                     <input name="txt_esino" type="text" class="form-control" placeholder="ESI No" required="" />
                   </div>

              </div>



                  <div class="row">
                  <div class="col-md-6  intputdiv">
                      Select Degignation
                       <select name="selectdeg" id="seldesc" onchange="selectdesignation();return false;"   class="form-control" required="">

                       <option value="">Select Degignation</option>
<?php
foreach ($designations as $row):
?>
                       <option value="<?php echo hrms_e($row["Designation_id"]); ?>"><?php echo hrms_e($row["Designation"]); ?></option>
<?php
endforeach;
?>

                           </select>
                   </div>

 <div class="col-md-6  intputdiv">
                      Select Principal Employers
                       <select name="selectPrincipal"   class="form-control" required="">

<option value="">Select Principal Employers </option>
<?php
foreach ($principals as $row):
?>
      <option value="<?php echo hrms_e($row["PrincipalEmployers_id"]); ?>"><?php echo hrms_e($row["Principal_Employers"]); ?></option>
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


          <div  class="col-md-8 respading">

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                     Account No.
                      <input name="txt_acno" type="text" class="form-control" placeholder="Account No." required="" />
                   </div>
                  <div class="col-md-6 intputdiv">
                     IFSC
                      <input name="txt_ifsc" type="text" class="form-control" placeholder="IFSC" required="" />

                   </div>



              </div>



                 <div class="row">
                  <div class="col-md-6  intputdiv">
                    Bank Name.
                      <input name="txt_bank" type="text" class="form-control" placeholder="Bank Name." required="" />
                   </div>



               </div>

 </div>



             <div class="col-md-8" style="padding-top:10px;padding-bottom:10px; background-color: #CCCCCC;">
                <h4>Employee Salary Details</h4>
            </div>
             <div  class="col-md-8 respading">

                 <div class="row">
                  <div class="col-md-6  intputdiv">
                     Basic
                      <input id="txt_basic" disabled  name="txt_basic" type="number" class="form-control" placeholder="Basic" required="" />
                   </div>
                  <div class="col-md-6 intputdiv">
                     National Holiday
                      <input id="txt_NationalHoliday" disabled  type="number" class="form-control" placeholder="National Holiday" required="" />

                   </div>



              </div>


                 <div class="row">
                  <div class="col-md-6  intputdiv">
                    Paid Leave
                      <input id="txt_PaidLeave" disabled  type="number" class="form-control" placeholder="Paid Leave" required="" />
                   </div>

                     <div class="col-md-6  intputdiv">
                    Bonus
                      <input id="txt_Bonus" disabled  type="number" class="form-control" placeholder="Bonus" required="" />
                   </div>

              </div>



               <div class="row">
                  <div class="col-md-6  intputdiv">
                    Fooding
                      <input id="txt_Fooding" disabled  type="number" class="form-control" placeholder="Fooding" required="" />
                   </div>

                     <div class="col-md-6  intputdiv">
                    OT
                      <input id="txt_OT" disabled  type="number" class="form-control" placeholder="OT" required="" />
                   </div>

              </div>

              <div class="row">
                  <div class="col-md-6  intputdiv">
                    Night Allowance:
                      <input id="txt_NightAllowance" disabled  type="number" class="form-control" placeholder="Night Allowance" required="" />
                   </div>

                     <div class="col-md-6  intputdiv">


              </div>



              <div class="row">
                  <div class="col-md-12  intputdiv" style="text-align:right;">
                     <input  type="submit" class="btn btn-primary" name="submit" value="Submit" />
                      <input  type="submit" class="btn btn-danger" onclick="stockshow();" name="cancel" value="Cancel" />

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
