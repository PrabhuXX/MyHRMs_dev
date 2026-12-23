<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$result = [];
$conditions = [];
$params = [];

if (isset($_POST["btnSearch"])) {
    hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '') or http_response_code(403) and exit('Invalid CSRF token.');

    $searchkey = isset($_POST['search']) ? $_POST['search'] : '';
    $selectPrincipal = isset($_POST['selectPrincipal']) ? $_POST['selectPrincipal'] : '';

    if ($selectPrincipal !== '') {
        $conditions[] = "e.PrincipalEmployers_id = ?";
        $params[] = $selectPrincipal;
    }
    if ($searchkey !== '') {
        $conditions[] = "(CONCAT(Employprifix, EmployeeNo) LIKE ? OR d.Designation LIKE ?)";
        $params[] = '%' . $searchkey . '%';
        $params[] = '%' . $searchkey . '%';
    }

    $where = $conditions !== [] ? ' AND ' . implode(' AND ', $conditions) : '';

    $sql = "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1, Emp_Name, Advance
            FROM tbl_employeemaster e
            INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
            INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
            WHERE e.Status = 'Active' " . $where . " ORDER BY empid DESC";
    $result = hrms_query_all($conn, $sql, $params);
    $conn->close();
} else {
    $sql = "SELECT empid, Employprifix, EmployeeNo, d.Designation, p.Principal_Employers, Emp_Name, Contact1, Emp_Name, Advance
            FROM tbl_employeemaster e
            INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
            INNER JOIN tbl_principal_employers p ON p.PrincipalEmployers_id = e.PrincipalEmployers_id
            WHERE e.Status = 'Active' ORDER BY empid DESC";
    $result = hrms_query_all($conn, $sql);
    $conn->close();
}

$empprin = hrms_query_all($conn, "SELECT PrincipalEmployers_id, Principal_Employers FROM tbl_principal_employers");
$conn->close();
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
<?php include 'Sidebar.php'; ?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">

        <form class="was-validated" method="post" enctype="multipart/form-data">
            <?php echo hrms_csrf_field(); ?>

            <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
                <div class="col-md-6 ">Over Time Manage</div>
                <div class="col-md-6 row">

                    <div class="col-xs-6" style="padding-right: 0px">
                        <select name="selectPrincipal" id="selectPrincipal" class="form-control">
                            <option value="">Principal Employers </option>
                            <?php
                            foreach ($empprin as $emprow) {
                                echo ' <option value="' . hrms_e($emprow["PrincipalEmployers_id"]) . '">' . hrms_e($emprow["Principal_Employers"]) . '</option>';
                            }
                            ?>
                        </select>
                    </div>

                    <div class="col-xs-4" style="padding-left:0px;padding-right: 0px">
                        <input type="text" name="search" class="form-control">
                    </div>
                    <div class="col-xs-2" style="padding-left:0px">
                        <button type="submit" name="btnSearch" class="btn btn-info"><i class="fa fa-search" aria-hidden="true"></i> Search</button>
                    </div>
                </div>

            </div>

            <div class="row" id="displayarea">

                <div class="col-md-12">

                    <table class="table stats-table "><tr><th>Sl No.</th><th>Employee Id</th><th>Designation</th><th>Principal Employers</th><th>Employee Name</th><th>OT Manage</th></tr>

<?php

$i = 0;
foreach ($result as $row) {
    $i++;
    echo "<tr><td>" . hrms_e($i) . "</td><td>" . hrms_e($row["Employprifix"] . $row["EmployeeNo"]) . "</td><td>" . hrms_e($row["Designation"]) . "</td><td>" . hrms_e($row["Principal_Employers"]) . "</td><td>" . hrms_e($row["Emp_Name"]) . "</td><td> <a href=OTTime.php?salid=" . hrms_e($row["empid"]) . ">
        <input type=\"button\" class=\"btn btn-primary\" value=\"OTTime\">
      </a>

      </td></tr>";
}

?>


                    </table>

                    <div style="text-align:center;padding-top: 10px;"></div>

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
