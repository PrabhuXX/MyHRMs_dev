<?php
declare(strict_types=1);

/**
 * Search employee modal — included by EmployeeMaster.php.
 *
 * Hardened: dropdowns use prepared-statement helpers and output is escaped with
 * hrms_e(). The form carries a CSRF field so EmployeeMaster.php can validate it
 * via hrms_verify_csrf() on the serchsubmit path.
 */
require_once 'security.php';
require_once 'connection.php';

$designations = hrms_query_all($conn, "SELECT Designation_id, Designation FROM tbl_designation ORDER BY Designation ASC");
$principals   = hrms_query_all($conn, "SELECT PrincipalEmployers_id, Principal_Employers FROM tbl_principal_employers ORDER BY Principal_Employers ASC");
?>
<div id="myModal" class="modal fade" role="dialog">
  <div class="modal-dialog">

     <form class="was-validated" method="post" enctype="multipart/form-data">
    <?php echo hrms_csrf_field(); ?>
    <div class="modal-content">
      <div class="modal-header">
        <button type="button" class="close" data-dismiss="modal">&times;</button>
        <h4 class="modal-title">Searching Details</h4>
      </div>
      <div class="modal-body">


<div class="row" style="padding-bottom: 10px;">






            <div class="col-xs-4" >
               Select Degignation
            </div>

            <div class="col-xs-8" >


                   <select name="Degignation" class="form-control">
                    <option value="0">Select Designation</option>
                    <?php
                    foreach ($designations as $rowd):
                    ?>
                   <option value="<?php echo hrms_e($rowd["Designation_id"]); ?>"><?php echo hrms_e($rowd["Designation"]); ?></option>
                    <?php
                    endforeach;
                    ?>
                  </select>


            </div>

</div>






<div class="row" style="padding-bottom: 10px;">






            <div class="col-xs-4" >
               Select Principal Employers
            </div>

            <div class="col-xs-8" >

                   <select name="selectPrincipal" id="selectPrincipal" class="form-control">
                           <option value="0">Principal Employers </option>
                           <?php
                           foreach ($principals as $emprow):
                           ?>
                         <option value="<?php echo hrms_e($emprow["PrincipalEmployers_id"]); ?>"><?php echo hrms_e($emprow["Principal_Employers"]); ?></option>
                           <?php
                           endforeach;
                           ?>


                           </select>


            </div>

</div>






<div class="row" style="padding-bottom: 10px;">






            <div class="col-xs-4" >
             Search Emp Id/ Name
            </div>

            <div class="col-xs-8" >

                   <input type="text"  name="searchkey" class="form-control">

            </div>
          </div>




      </div>
      <div class="modal-footer">
         <button type="submit" class="btn btn-primary" name="serchsubmit"><i class="fa fa fa-search" aria-hidden="true"></i> Search</button>
        <button type="button" class="btn btn-default" data-dismiss="modal">Close</button>
      </div>
    </div>
  </form>
  </div>
</div>
