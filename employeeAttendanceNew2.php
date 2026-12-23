<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$ids = '';
$today = date('Y-m-d');

$empprin = hrms_query_all($conn, "SELECT PrincipalEmployers_id, Principal_Employers FROM tbl_principal_employers");

if (isset($_POST['btnsubmit'])) {
    hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '') or http_response_code(403) and exit('Invalid CSRF token.');

    $adate = $_POST['attendancedate'];
    $sremp = isset($_POST['selectPrincipal']) ? (int) $_POST['selectPrincipal'] : 0;
    $entryby = $_SESSION['loginid'];

    $employees = hrms_query_all($conn,
        "SELECT empid, Designation, OverTime, NA, Emp_Name, Contact1
         FROM tbl_employeemaster e
         INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id
         WHERE e.Status = 'Active' AND PrincipalEmployers_id = ?
         ORDER BY empid DESC",
        [$sremp]);

    foreach ($employees as $r) {
        $attendance = $_POST['attendance' . $r['empid']] ?? '';
        $oth = $_POST['ot' . $r['empid']] ?? '';
        $otm = $_POST['otm' . $r['empid']] ?? '';
        $nightshift = $_POST['ns' . $r['empid']] ?? '';
        $nightshiftamt = '0';
        $fd = $_POST['fd' . $r['empid']] ?? '';
        $tiffin = $_POST['tiffin' . $r['empid']] ?? '';
        $tea = $_POST['tea' . $r['empid']] ?? '';

        if ($nightshift === 'Yes') {
            $nightshiftamt = $r['NA'];
        }

        $OTmincost = ($r['OverTime'] / 60) * $otm;
        $OThcost = $r['OverTime'] * $oth;
        $totalcost = $OTmincost + $OThcost;

        hrms_query($conn,
            "DELETE FROM tbl_attendance WHERE empid = ? AND Date = ?",
            [$r['empid'], $adate]);

        hrms_query($conn,
            "INSERT INTO tbl_attendance(empid, Status, OT_H, OT_M, OT_Amt, NightShift, NightShift_Amt, fd, tiffin, tea, Date, Entryby)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)",
            [$r['empid'], $attendance, $oth, $otm, $totalcost, $nightshift, $nightshiftamt, $fd, $tiffin, $tea, $adate, $entryby]);
    }

    echo "<script type=\"text/javascript\">
              alert(\"Attendance Updated successfully\");
              window.location = \"employeeAttendanceNew.php\"
            </script>";

    $conn->close();
    exit;
}
?>
<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>

    <link type="text/css" rel="stylesheet" href="css/dataTables.dataTables.min.css"/>
</head>
<body>
<span id="loading"></span>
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
                <div class="col-md-5 ">Attendance</div>
                <div class="col-md-7 row">
                    <div class="col-xs-5" style="padding-right: 0px">
                        <select name="selectPrincipal" id="selectPrincipal" onchange="cleartbl();return false" class="form-control" required>
                            <option value="">Select Principal Employers </option>
                            <?php
                            foreach ($empprin as $emprow) {
                                echo ' <option value="' . hrms_e($emprow["PrincipalEmployers_id"]) . '">' . hrms_e($emprow["Principal_Employers"]) . '</option>';
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-xs-3" style="padding-left:0px;padding-right: 0px">
                        <input type="date" id="attendancedate" name="attendancedate" onchange="cleartbl();return false" class="form-control" value="<?php echo hrms_e($today); ?>" required>
                    </div>
                    <div class="col-xs-2" style="padding-left:0px">
                        <button type="submit" name="btnsearch" onclick="selectattlist();return false;" class="btn btn-info"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
                    </div>
                    <div class="col-xs-2" style="padding-left:0px">
                        <button type="submit" name="btnsubmit" class="btn btn-primary"><i class="fa fa-calendar-check-o" aria-hidden="true"></i> Submit</button>
                    </div>
                </div>
            </div>

            <div class="row" id="displayarea">

                <div class="col-md-12">

                    <table class="table stats-table " id="tblemplist"></table>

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
<script src="js/dataTables.min.js"></script>
<script type="text/javascript">

function selectattlist() {

    $("#tblemplist").html("");
    const attendanceDropdown = [{id: 'A', value: 'Absent'},{id: 'P', value: 'Present'},{id: 'H', value: 'Half Day'}];
    const nsDropdown = [{id: 'Yes', value: 'Yes'},{id: 'No', value: 'No'}];
    const foodDropdownData = [];
    for(let i = 0; i <= 50; i++){
        let obj = {};
        obj.id = i;
        obj.number = i;
        foodDropdownData.push(obj);
    }
    var descid = $("#selectPrincipal").val();
    var Attdate = $("#attendancedate").val();
    if(descid != "")
    {
        $('#tblemplist').DataTable( {
            "processing": true,
            "serverSide": false,
            "paging": false,
            stateSave: true,
            "bDestroy": true,

            "ajax": {
                "url": "attendancelistNew.php?selectPrincipal=" + descid + "&attendancedate=" + Attdate,
                "type": "GET",
                "data": { action : 'Show Employee Table' }
            },

            "columns": [
                { "data": "empid", title: "Sl No." },
                { "data": "Employprifix", title: "Employee Id" },
                { "data": "Designation", title: "Designation" },
                { "data": "Principal_Employers", title: "Principal Employers" },
                { "data": "Emp_Name", title: "Employee Name" },

                { "data": "Attendance", title: "Attendance", "render": function(d, t, r) {
                    var $select = $("<select></select>", {
                        "name": "attendance" + r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(attendanceDropdown, function(k, v){
                        var $option = $("<option></option>", {
                            "text": v.id,
                            "value": v.value
                        });
                        if(d == v.value){
                            $option.attr("selected", "selected")
                        }
                        $select.append($option);
                    });
                    return $select.prop("outerHTML");
                } },

                { "data": "OT_H", title: "OT(Hour)", "render": function (data, type, row, meta) {
                    return `<div style="display: flex;"><input type="text" style="width: 40px!important" value=${data} placeholder="HH" name="ot${row.empid}" /><input type="text" style="width: 40px!important" value=${row.OT_M} placeholder="MM" name="otm${row.empid}"/></div>`;
                } },

                { "data": "NA", title: "N.S", "render": function(d, t, r) {
                    var $select = $("<select></select>", {
                        "name": "ns" + r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(nsDropdown, function(k, v){
                        var $option = $("<option></option>", {
                            "text": v.id,
                            "value": v.value
                        });
                        if(d == v.value){
                            $option.attr("selected", "selected")
                        }
                        $select.append($option);
                    });
                    return $select.prop("outerHTML");
                } },

                { "data": "fd", title: "Lunch & Dinner", "render": function(d, t, r) {
                    var $select = $("<select></select>", {
                        "name": "fd" + r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(foodDropdownData, function(k, v){
                        var $option = $("<option></option>", {
                            "text": v.id,
                            "value": v.number
                        });
                        if(d == v.number){
                            $option.attr("selected", "selected")
                        }
                        $select.append($option);
                    });
                    return $select.prop("outerHTML");
                } },

                { "data": "tiffin", title: "Tiffin", "render": function(d, t, r) {
                    var $select = $("<select></select>", {
                        "name": "tiffin" + r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(foodDropdownData, function(k, v){
                        var $option = $("<option></option>", {
                            "text": v.id,
                            "value": v.number
                        });
                        if(d == v.number){
                            $option.attr("selected", "selected")
                        }
                        $select.append($option);
                    });
                    return $select.prop("outerHTML");
                } },
                { "data": "tea", title: "Tea", "render": function(d, t, r) {
                    var $select = $("<select></select>", {
                        "name": "tea" + r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(foodDropdownData, function(k, v){
                        var $option = $("<option></option>", {
                            "text": v.id,
                            "value": v.number
                        });
                        if(d == v.number){
                            $option.attr("selected", "selected")
                        }
                        $select.append($option);
                    });
                    return $select.prop("outerHTML");
                } },
            ]

        } );
    }
    else
    {
        alert("Select Principal Employers")
    }

}

function cleartbl() {
    $("#tblemplist").html("");
}

</script>
</body>
</html>
