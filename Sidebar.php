<aside>
    <div id="sidebar" class="nav-collapse">
        <!-- sidebar menu start-->
        <div class="leftside-navigation">
            <ul class="sidebar-menu" id="nav-accordion">
                <li>
                    <a href="Home.php">
                        <i class="fa fa-dashboard"></i>
                        <span>Dashboard</span>
                    </a>
                </li>
                
                <li class="sub-menu">
                    <a href="javascript:;">
                        <i class="fa fa-book"></i>
                        <span>Masters</span>
                    </a>
                    <ul class="sub">
						<li><a href="DesignationMaster.php">Designation Master</a></li>
                        <li><a href="PrincipalEmployers.php">Principal Employers Masters</a></li>
						<li><a href="EmployeeMaster.php">Employee Masters</a></li>
						
                    </ul>
                </li>
               
                <li class="sub-menu">
                    <a  href="employeeAttendanceNew.php">
                        <i class="fa fa-th"></i>
                        <span>Employee Attendance</span>
                    </a>
                   
                </li>
                <li class="sub-menu">
                    <a href="javascript:;">
                       <i class="fa fa-money" aria-hidden="true"></i>
                        <span>Salary Management</span>
                    </a>
                    <ul class="sub">
                        <li><a href="AdvanceSalary.php">Advance Salary</a></li>
                        <!-- <li><a href="OTManagement.php">OT Management</a></li>
                       <li><a href="foodingmanagement.php">Fooding Management</a></li>-->
                        <li><a href="searchsalary.php">Salary Slip</a></li>

						
                    </ul>
                </li>
                <li class="sub-menu">
                    <a href="javascript:;">
                        <i class=" fa fa-bar-chart-o"></i>
                        <span>OT Management</span>
                    </a>
                    <ul class="sub">
                    <li><a href="searchotsummery.php">OT Details</a></li>
                    <li><a href="OTManagement.php">OT Management</a></li>
                    <li><a href="OTTime.php">OT Time</a></li>
                    </ul>
                </li>
                <li class="sub-menu">
                    <a href="javascript:;">
                        <i class=" fa fa-bar-chart-o"></i>
                        <span>Report</span>
                    </a>
                    <ul class="sub">
                        <li><a href="EmployeeDetails.php">Employee Details</a></li>
                        <li><a href="AttendanceReport.php">Attendance Details</a></li>
                        <li><a href="Monthlyattendance.php">Attendance Report</a></li>
                        <li><a href="FoodingReport.php">Fooding Details</a></li>
                        <li><a href="Bankdetails.php">Bank Details</a></li>
                        <li><a href="searchsalaryslip.php">Salary Slip</a></li>
                    </ul>
                </li>



<?php






if(isset($_SESSION['usertype']) && !empty($_SESSION['usertype'])) {

    if($_SESSION['usertype']=="Admin")
    {
        ?>
            <li class="sub-menu">
                    <a href="javascript:;">
                       <i class="fa fa-cog" aria-hidden="true"></i>
                        <span>Settings</span>
                    </a>
                    <ul class="sub">
                        <li><a href="Usercreation.php">User Creation</a></li>
                                                
                    </ul>
                </li>
<?php

    }
  
}


?>




               
               
              
                <li>
                    <a href="logout.php">
                        <i class="fa fa-user"></i>
                        <span>LogOut</span>
                    </a>
                </li>
            </ul>            </div>
        <!-- sidebar menu end-->
    </div>
</aside>