<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$today = date('Y-m-d');
$error = '';
$success = '';

if (isset($_POST['btnsubmit'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $adate = $_POST['attendancedate'];
        $sremp = $_POST['selectPrincipal'];
        $entryby = $_SESSION['loginid'];

        $sql = "SELECT empid, d.Designation, d.OverTime, d.NA, Emp_Name, Contact1 FROM tbl_employeemaster e INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id WHERE e.Status='Active' AND e.PrincipalEmployers_id = ? ORDER BY empid DESC";
        $result = hrms_query($conn, $sql, [$sremp]);

        $updated = 0;
        if ($result instanceof mysqli_result) {
            while ($r = $result->fetch_assoc()) {
                $attendance = $_POST['attendance' . $r['empid']] ?? '';
                $oth = $_POST['oth' . $r['empid']] ?? '';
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

                try {
                    hrms_query($conn, "DELETE FROM tbl_attendance WHERE empid = ? AND Date = ?", [$r['empid'], $adate]);
                    hrms_query($conn,
                        "INSERT INTO tbl_attendance(empid, Status, OT_H, OT_M, OT_Amt, NightShift, NightShift_Amt, fd, tiffin, tea, Date, Entryby) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
                        [$r['empid'], $attendance, $oth, $otm, $totalcost, $nightshift, $nightshiftamt, $fd, $tiffin, $tea, $adate, $entryby]);
                    $updated++;
                } catch (RuntimeException $e) {
                    $error = 'Failed to update attendance for employee ' . hrms_e($r['empid']);
                }
            }
        }

        if ($error === '') {
            $success = 'Attendance Updated successfully';
        }
    }
}

$principalEmployers = hrms_query_all($conn, "SELECT PrincipalEmployers_id, Principal_Employers FROM tbl_principal_employers");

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

            <?php if ($error !== ''): ?>
                <div class="alert alert-danger"><?php echo hrms_e($error); ?></div>
            <?php endif; ?>
            <?php if ($success !== ''): ?>
                <div class="alert alert-success"><?php echo hrms_e($success); ?></div>
            <?php endif; ?>

            <div class="row pagetitle" style="padding: 5px 0px;margin: 0px -15px;">
                <div class="col-md-5 ">Attendance</div>
                 <div class="col-md-7 row">
                            <div class="col-xs-5" style="padding-right: 0px">
                               <select name="selectPrincipal" id="selectPrincipal" onchange="cleartbl();return false"   class="form-control" required="">
                               <option value="">Select Principal Employers </option>
                               <?php foreach ($principalEmployers as $row): ?>
                               <option value="<?php echo hrms_e($row["PrincipalEmployers_id"]); ?>"><?php echo hrms_e($row["Principal_Employers"]); ?></option>
                               <?php endforeach; ?>


                               </select>
                             </div>
                             <div class="col-xs-3" style="padding-left:0px;padding-right: 0px">
                               <input type="date" id="attendancedate" name="attendancedate" onchange="cleartbl();return false" class="form-control" value="<?php echo hrms_e($today) ?>" required="" >
                             </div>
                               <div class="col-xs-2" style="padding-left:0px">
                                <button type="submit" name="btnsearch" onclick="selectattlist();return false;"  class="btn btn-info"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
                               </div>

                               <div class="col-xs-2" style="padding-left:0px">
                                <!--<button type="submit" name="btnsubmit" class="btn btn-primary"><i class="fa fa-calendar-check-o" aria-hidden="true"></i> Submit</button>-->
                                <button type="button" id="activity_submit_btn" class="btn btn-md" style="background-color: #F37022; color: #fff; font-size: 15px; width: 100%;">SUBMIT
                                </button>
                               </div>


                               </div>
                        </div>

            </div>


            <div class="row" id="displayarea" >


                <div class="col-md-12">

            <div style="overflow-x:auto;">
            <table id="example23" class="table stats-table"  cellspacing="0" width="100%">
              <thead>
                <tr>
                  <th></th>
                  <th>Sl No.</th>
                  <th>Employee Id</th>
                  <th>Designation</th>
                  <th>Principal Employers</th>
                  <th>Employee Name</th>
                  <th>Attendance</th>
                  <th>OT(Hour)</th>
                  <th>N.S</th>
                  <th>Lunch & Dinner</th>
                  <th>Tiffin</th>
                  <th>Tea</th>
                </tr>
              </thead>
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
<script src="js/dataTables.min.js"></script>
<script type="text/javascript">

  function selectattlist() {

  const attendanceDropdown = [{id: 'A', value: 'Absent'},{id: 'P', value: 'Present'},{id: 'H', value: 'Half Day'}];
  const nsDropdown = [{id: 'No', value: 'No'},{id: 'Yes', value: 'Yes'}];
  const foodDropdownData = [];
  for(let i = 0; i <= 50; i++){
        let obj = {};
        obj.id=i;
        obj.number = i;
        foodDropdownData.push(obj)
    }
  var descid=$("#selectPrincipal").val();
  var Attdate=$("#attendancedate").val();
   if(descid!="")
   {
    var table = $('#example23').DataTable({
            'processing': true,
            'serverSide': true,
            'serverMethod': 'POST',
            "ordering": false,
            "paging": false,
            stateSave: true,
            "bDestroy": true,

            "ajax": {
                "url": "attendancelistNew.php?selectPrincipal="+descid+"&attendancedate="+Attdate,
                "data": { action : 'Show Employee Table' }
            },
            'order': [1, 'desc'],//order for first column of table
            "columnDefs": [
              {"className": "dt-center", "targets": "_all"}
            ],
            "columns": [
                { data: null,"render": function(data,type,row,meta) {
                  // render event defines the markup of the cell text
                      var a = '<div class="checkbox"> <input type="checkbox" id="checkbox'+row.empid+'" class="newcheck" value="'+row.empid+'" name="ids[]" data-na="'+row.nightShift+'" data-overtime="'+row.OverTime+'"> <label for="checkbox'+row.empid+'"></label> </div>';
                      // row object contains the row data
                      return a;
                  }
               },
                { "data": "empid" },
                { "data": "Employprifix" },
                { "data": "Designation" },
                { "data": "Principal_Employers"},
                { "data": "Emp_Name"},
                { "data": "Attendance","render": function(d,t,r){
                    var $select = $("<select></select>", {
                        "name": "attendance"+r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(attendanceDropdown, function(k,v){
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
                { "data": "OT_H","render": function (data, type, row, meta) {
                        return `<div style="display: flex;"><input type="text" style="width: 40px!important" value=${row.OT_H} placeholder="HH" name="otm${row.empid}" /><input type="text" style="width: 40px!important" value=${row.OT_M} placeholder="MM" name="otm${row.empid}"/></div>`;
                } },
                { "data": "NA","render": function(d,t,r){
                    var $select = $("<select></select>", {
                        "name": "ns"+r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(nsDropdown, function(k,v){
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
                { "data": "fd","render": function(d,t,r){
                    var $select = $("<select></select>", {
                        "name": "fd"+r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(foodDropdownData, function(k,v){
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

                { "data": "tiffin","render": function(d,t,r){
                    var $select = $("<select></select>", {
                        "name": "tiffin"+r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(foodDropdownData, function(k,v){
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
                { "data": "tea","render": function(d,t,r){
                    var $select = $("<select></select>", {
                        "name": "tea"+r.empid,
                        "value": d,
                        "style": "width: 50px!important;padding: 6px 4px!important;"
                    });

                    $.each(foodDropdownData, function(k,v){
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
// selectattlist();

function cleartbl() {
$("#tblemplist").html("");
}


/* ASSIGN MULTIPLE TASKS LOGIC START */


  $("#activity_submit_btn").click(function ()
  {

    let adate=$('#attendancedate').val();
    let sremp=$('#selectPrincipal').val();

    var multipleassign = [];

    $('.newcheck:checked').each(function()
    {
      //alert(1);
        let selRowVal = [];

        let multipleassignid = $(this).val();
        let attendanceVal = $(`[name="attendance${multipleassignid}"]`).val();
        let otVal = $(`[name="ot${multipleassignid}"]`).val();
        let otmVal = $(`[name="otm${multipleassignid}"]`).val();
        let nsVal = $(`[name="ns${multipleassignid}"]`).val();
        let fdVal = $(`[name="fd${multipleassignid}"]`).val();
        let tiffinVal = $(`[name="tiffin${multipleassignid}"]`).val();
        let teaVal = $(`[name="tea${multipleassignid}"]`).val();
        let naVal = $(this).data("na");
        let overTimeVal = $(this).data("overtime");

        selRowVal.push(multipleassignid);
        selRowVal.push(attendanceVal);
        selRowVal.push(othVal);
        selRowVal.push(otmVal);
        selRowVal.push(nsVal);
        selRowVal.push(fdVal);
        selRowVal.push(tiffinVal);
        selRowVal.push(teaVal);
        selRowVal.push(naVal);
        selRowVal.push(overTimeVal);
        //alert(multipleassignid);
        multipleassign.push(selRowVal);

    });
    console.log('multipleassign -->',multipleassign)
    if(multipleassign.length == 0){
        alert('Please checked checkbox to update')
        return false;
    }else{
          $.ajax({
          url: "updateattendancelistapi.php",
          type: 'POST',
          data: {ids:JSON.stringify(multipleassign),sel_date:adate,remp:sremp,hrms_csrf_token:$("input[name='hrms_csrf_token']").val()},
          success: function(res)
          {
          console.log(res);
          //alert(res);

            if ($.trim(res) == 'ok')
            {
              alert("Updated Successfully");
              window.location.href = window.location.href;

            }
            else{
              alert("Error!  Please mail us your Enquiry to contact@sayvirtual.com");
              return false;
            }

          }
        });//Ajax Ends Here
    }
    return false;

  });//Click Function Ends

/* ASSIGN MULTIPLE TASKS LOGIC END */


</script>
</body>
</html>
