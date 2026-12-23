<?php
require_once 'connection.php';
require_once 'security.php';

$years = hrms_query_all($conn, "SELECT Yearid, Year FROM tbl_year");
?>

<div id="myModal" class="modal fade" role="dialog">
  <div class="modal-dialog">

     <form class="was-validated" method="post" enctype="multipart/form-data">
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Search Month</h4>
      </div>
      <div class="modal-body">


   <div class="row" style="padding-bottom: 10px;">

            <div class="col-xs-4">
               Select Month
            </div>

            <div class="col-xs-4" style="padding-right:0px;">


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
                      </select>


            </div>
            <div class="col-xs-4" style="padding-left : 0px;">

                  <select name="year" class="form-control" required="">
                    <option value="">Year</option>
                    <?php foreach ($years as $row): ?>
                   <option value="<?php echo hrms_e($row["Year"]); ?>"><?php echo hrms_e($row["Year"]); ?></option>
                    <?php endforeach; ?>

                  </select>

            </div>

    </div>



      </div>
      <div class="modal-footer">
         <button type="submit" class="btn btn-primary" name="submit"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
</form>
  </div>
</div>
