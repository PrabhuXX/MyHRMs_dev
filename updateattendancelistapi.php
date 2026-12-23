<?php
ini_set('max_execution_time', 50000);
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

header("Content-type: application/json");

if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
    http_response_code(403);
    echo json_encode(['error' => 'Invalid CSRF token.']);
    exit;
}

$multipledata = json_decode($_POST['ids'] ?? '[]', true);
$select_date = $_POST['sel_date'] ?? '';
$comp_id = $_POST['remp'] ?? '';
$entryby = $_SESSION['loginid'];

foreach ($multipledata as $id) {
    $nightshiftamt = "0";
    if ($id[4] === "Yes") {
        $nightshiftamt = $id[8];
    }
    $OTmincost = ($id[9] / 60) * $id[3];
    $OThcost = $id[9] * $id[3];
    $totalcost = $OTmincost + $OThcost;

    try {
        hrms_query($conn,
            "DELETE FROM tbl_attendance WHERE empid = ? AND Date = ?",
            [$id[0], $select_date]);
        hrms_query($conn,
            "INSERT INTO tbl_attendance(empid, Status, OT_H, OT_M, OT_Amt, NightShift, NightShift_Amt, fd, tiffin, tea, Date, Entryby) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)",
            [$id[0], $id[1], $id[2], $id[3], $totalcost, $id[4], $nightshiftamt, $id[5], $id[6], $id[7], $select_date, $entryby]);
    } catch (RuntimeException $e) {
        http_response_code(500);
        echo json_encode(['error' => 'Failed to update attendance record.']);
        exit;
    }
}

$res = 'ok';
echo json_encode($res);
