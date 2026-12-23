<?php
//fetch.php
if (isset($_GET["id"])) {
    require_once 'session.php';
    require_once 'connection.php';
    require_once 'security.php';

    $descid = (int) $_GET['id'];

    $query = "SELECT Basic, NationalHoliday, PaidLeave, Bonus, Fooding, OverTime, NA FROM tbl_designation WHERE Designation_id = ?";
    $result = hrms_query($conn, $query, [$descid]);

    $row = $result instanceof mysqli_result ? $result->fetch_assoc() : [];

    if ($row) {
        $return_arr[] = array(
            "status" => 1,
            "Basic" => $row['Basic'],
            "NationalHoliday" => $row['NationalHoliday'],
            "PaidLeave" => $row['PaidLeave'],
            "Bonus" => $row['Bonus'],
            "Fooding" => $row['Fooding'],
            "OT" => $row['OverTime'],
            "NIA" => $row['NA'],
        );
        echo json_encode($return_arr);
    } else {
        $return_arr[] = array(
            "status" => 0,
            "Basic" => "",
            "NationalHoliday" => "",
            "PaidLeave" => "",
            "Bonus" => "",
            "Fooding" => "",
            "OT" => "",
            "NIA" => "",
        );
        echo json_encode($return_arr);
    }
}
