<?php
require_once 'session.php';
require_once 'connection.php';
require_once 'security.php';

$error = '';
$success = '';

if (isset($_POST['submit']) && $_POST['submit'] === 'Submit') {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $category = $_POST['selectcat'];
        $cname = $_POST['Services'];
        $desc = $_POST['Description'];
        $serviceFee = $_POST['fees'];

        $target_dir = "../Files/";
        $uploadError = '';

        if (!isset($_FILES['fileToUpload']) || $_FILES['fileToUpload']['error'] !== UPLOAD_ERR_OK) {
            $uploadError = 'Please select a file to upload.';
        } else {
            $fileName = basename($_FILES['fileToUpload']['name']);
            $fileTmp = $_FILES['fileToUpload']['tmp_name'];
            $fileSize = $_FILES['fileToUpload']['size'];
            $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));
            $fileMime = mime_content_type($fileTmp);

            $allowedExtensions = ['jpg', 'jpeg', 'png'];
            $allowedMimes = ['image/jpeg', 'image/png'];

            if ($fileSize >= 5000000) {
                $uploadError = 'File size is too large (max 5 MB).';
            } elseif (!in_array($fileExt, $allowedExtensions, true)) {
                $uploadError = 'Upload JPG, PNG, or JPEG file only.';
            } elseif (!in_array($fileMime, $allowedMimes, true)) {
                $uploadError = 'Invalid file type. Only JPG, PNG, or JPEG images are allowed.';
            } else {
                $newFileName = 'services' . date('dmYHis') . '.' . $fileExt;
                $destination = $target_dir . $newFileName;

                if (move_uploaded_file($fileTmp, $destination)) {
                    try {
                        hrms_query($conn,
                            "INSERT INTO tbl_servicess(CategoryID, Services, Description, ServiceCharge, ServicesImage) VALUES (?,?,?,?,?)",
                            [$category, $cname, $desc, $serviceFee, $newFileName]);
                        $success = 'New record created successfully';
                    } catch (RuntimeException $e) {
                        $error = 'Sorry, there was an error uploading your record.';
                    }
                } else {
                    $uploadError = 'Sorry, there was an error uploading your file.';
                }
            }
        }

        if ($uploadError !== '') {
            $error = $uploadError;
        }
    }
}

if (isset($_POST['delete_service'])) {
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid CSRF token.';
    } else {
        $cid = $_POST['delete_service'];
        try {
            hrms_query($conn, "DELETE FROM tbl_servicess WHERE Services_Id = ?", [$cid]);
            $success = 'Successfully Deleted';
        } catch (RuntimeException $e) {
            $error = 'Transaction Failed';
        }
    }
}

$categories = hrms_query_all($conn, "SELECT CategoryID, CategoryName FROM tbl_course");
$services = hrms_query_all($conn, "SELECT s.Services_Id, Services, c.CategoryName, s.Description, s.ServiceCharge, s.ServicesImage FROM tbl_servicess s INNER JOIN tbl_course c ON c.CategoryID = s.CategoryID ORDER BY s.Services_Id DESC");

?>

<!DOCTYPE html>
<html>
<head>
    <?php include 'headerlink.php'; ?>
</head>
<body>
<section id="container">

<?php include 'topheader.php'; ?>
<!--sidebar start-->
<?php include 'Sidebar.php'; ?>
<!--sidebar end-->
<!--main content start-->
<section id="main-content">
    <section class="wrapper respading">
        <div class="row">
            <div class="col-md-12 pagetitle respading">New Services</div>
        </div>

        <div class="row">
            <div class="col-md-4">

                <form class="was-validated" method="post" enctype="multipart/form-data">
                    <?php echo hrms_csrf_field(); ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?php echo hrms_e($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success"><?php echo hrms_e($success); ?></div>
                    <?php endif; ?>

                    <div class="form-group">
                        <label for="uname">Select Category:</label>
                        <select id="Category" class="form-control" name="selectcat" required="">
                            <option value="0">Select Category</option>
                            <?php foreach ($categories as $row): ?>
                                <option value="<?php echo hrms_e($row["CategoryID"]); ?>"><?php echo hrms_e($row["CategoryName"]); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="uname">Service Name:</label>
                        <input type="text" class="form-control" id="uname" placeholder="Enter Category" name="Services" required>
                    </div>
                    <div class="form-group">
                        <label for="pwd">Description:</label>
                        <input type="text" class="form-control" id="pwd" placeholder="Enter Description" name="Description">
                    </div>
                    <div class="form-group">
                        <label for="pwd">Fees</label>
                        <input type="number" class="form-control" id="pwd" placeholder="Enter Fees" name="fees" required>
                    </div>
                    <div class="form-group">
                        <label for="pwd">Upload Image</label>
                        <input type="file" name="fileToUpload" id="fileToUpload">
                    </div>

                    <input type="submit" class="btn btn-primary" name="submit" value="Submit">
                </form>

            </div>

            <div class="col-md-8">

                <form method="post">
                    <?php echo hrms_csrf_field(); ?>

                    <?php if ($error !== ''): ?>
                        <div class="alert alert-danger"><?php echo hrms_e($error); ?></div>
                    <?php endif; ?>
                    <?php if ($success !== ''): ?>
                        <div class="alert alert-success"><?php echo hrms_e($success); ?></div>
                    <?php endif; ?>

                    <?php if (!empty($services)): ?>
                        <?php $slno = 0; foreach ($services as $row): $slno++; ?>
                            <div class="row itemlist">
                                <div class="col-xs-1">
                                    <strong><?php echo hrms_e($slno); ?></strong>
                                </div>
                                <div class="col-xs-2">
                                    <img class="adminitemimage" src="../Files/<?php echo hrms_e($row["ServicesImage"]); ?>">
                                </div>
                                <div class="col-xs-9">
                                    <strong><?php echo hrms_e($row["Services"]); ?></strong><br />
                                    <p style="font-size: 12px;"><?php echo hrms_e($row["CategoryName"]); ?></p>
                                    <p style="font-size: 12px;"><?php echo hrms_e($row["ServiceCharge"]); ?></p>
                                    <p class="itemobj"><?php echo hrms_e($row["Description"]); ?></p>
                                    <div style="text-align:right;">
                                        <span style="padding:5px;"><a href="EditServices.php?eid=<?php echo hrms_e($row["Services_Id"]); ?>"><i class="fa fa-pencil-square-o"></i></a></span>
                                        <span style="padding:5px;">
                                            <button type="submit" name="delete_service" value="<?php echo hrms_e($row["Services_Id"]); ?>" style="background-color:#fff;border:none;color:red;" onclick="return confirm('Are you sure you want to delete this service?');"><i class="fa fa-trash"></i></button>
                                        </span>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <p>0 results</p>
                    <?php endif; ?>

                </form>
            </div>

        </div>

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
