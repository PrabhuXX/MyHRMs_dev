<?php
/**
 * HRMS — Login page (production-hardened).
 *
 * Replaces the original insecure flow:
 *   * SELECT * FROM tbl_login (no WHERE)  -> prepared statement WHERE loginid = ?
 *   * No password verification             -> password_verify + migration-on-login (plaintext/sha256 -> bcrypt)
 *   * No CSRF protection                   -> double-submit CSRF token
 *   * No rate limiting                     -> per-login-id + IP attempt counter
 *   * Session fixation / no regeneration   -> session_regenerate_id(true) on login
 *   * No secure cookie flags               -> session hardening via security.php
 *   * Infinite redirect loop               -> logged-in users go to Home.php; others see the form
 */

declare(strict_types=1);

session_start();
require_once 'security.php';
hrms_harden_session(idleSeconds: 1800, absoluteSeconds: 28800);

// Already authenticated? Send to the dashboard instead of showing the login form again.
if (!empty($_SESSION['loginid']) && !empty($_SESSION['user_id'])) {
    header("Location: Home.php");
    exit;
}

$error = '';
$csrf = hrms_csrf_token();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- CSRF protection -------------------------------------------------
    if (!hrms_verify_csrf($_POST['hrms_csrf_token'] ?? '')) {
        $error = 'Invalid request. Please refresh the page and try again.';
    } else {
        $userid = trim((string)($_POST['userid'] ?? ''));
        $password = (string)($_POST['Password'] ?? '');
        $ip = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

        require_once 'connection.php';

        // ---- Rate limiting (graceful: skipped if table is absent) --------
        $rateLimited = false;
        $blockedUntil = null;
        try {
            $key = hrms_rate_limit_key($userid, $ip);
            $row = hrms_query_row($conn,
                "SELECT attempts, window_started_at, blocked_until FROM api_login_attempts WHERE login_key = ? AND ip_key = ?",
                [$key, $key]);
            if ($row) {
                $now = new DateTimeImmutable();
                $windowStart = $row['window_started_at'] ? new DateTimeImmutable($row['window_started_at']) : null;
                $blocked = $row['blocked_until'] ? new DateTimeImmutable($row['blocked_until']) : null;

                if ($blocked && $now < $blocked) {
                    $rateLimited = true;
                    $blockedUntil = $blocked;
                } elseif (!$windowStart || $now >= $windowStart->modify('+15 minutes')) {
                    // Reset or start a new 15-minute window.
                    hrms_query($conn,
                        "INSERT INTO api_login_attempts (login_key, ip_key, attempts, window_started_at, blocked_until)
                         VALUES (?, ?, 1, NOW(), NULL)
                         ON DUPLICATE KEY UPDATE attempts = 1, window_started_at = NOW(), blocked_until = NULL",
                        [$key, $key]);
                } elseif (($row['attempts'] ?? 0) >= 5) {
                    // 5 failed attempts in the window -> block for 15 minutes.
                    hrms_query($conn,
                        "UPDATE api_login_attempts SET blocked_until = DATE_ADD(NOW(), INTERVAL 15 MINUTE) WHERE login_key = ? AND ip_key = ?",
                        [$key, $key]);
                    $rateLimited = true;
                    $blockedUntil = (new DateTimeImmutable())->modify('+15 minutes');
                }
            }
        } catch (Throwable $e) {
            // Table may not exist in older legacy installs — degrade gracefully.
            error_log('HRMS rate limit unavailable: ' . $e->getMessage());
        }

        if ($rateLimited) {
            $error = 'Too many failed attempts. Please try again after ' .
                ($blockedUntil ? $blockedUntil->format('H:i') : '15 minutes') . '.';
        } elseif ($userid === '' || $password === '') {
            $error = 'Please enter both User ID and Password.';
        } else {
            // ---- Safe lookup: prepared statement, no string interpolation --
            $account = hrms_query_row($conn,
                "SELECT id, loginid, password, UserType, Status FROM tbl_login WHERE loginid = ? LIMIT 1",
                [$userid]);

            $valid = false;
            if ($account && $account['Status'] === 'Active') {
                $valid = hrms_verify_password($password, $account['password'] ?? '');
            }

            if ($valid) {
                // ---- Migration-on-login: rehash legacy plaintext/sha256 ----
                $stored = $account['password'] ?? '';
                if (!str_starts_with($stored, '$2y$') && !str_starts_with($stored, '$2a$') && !str_starts_with($stored, '$2b$')) {
                    try {
                        hrms_query($conn,
                            "UPDATE tbl_login SET password = ? WHERE id = ?",
                            [hrms_hash_password($password), (int)$account['id']]);
                    } catch (Throwable $e) {
                        error_log('HRMS password migration failed: ' . $e->getMessage());
                    }
                }

                // ---- Establish session + regenerate id (fixation protection) --
                $_SESSION['loginid'] = $account['loginid'];
                $_SESSION['usertype'] = $account['UserType'] ?? '';
                $_SESSION['user_id'] = (int)$account['id'];
                $_SESSION['hrms_authenticated_at'] = time();
                hrms_regenerate_session();

                // Clear any rate-limit record on successful login.
                try {
                    $key = hrms_rate_limit_key($userid, $ip);
                    hrms_query($conn, "DELETE FROM api_login_attempts WHERE login_key = ? AND ip_key = ?", [$key, $key]);
                } catch (Throwable $e) {
                    // ignore
                }

                $conn->close();
                header("Location: Home.php");
                exit;
            }

            // ---- Record failed attempt -----------------------------------
            try {
                $key = hrms_rate_limit_key($userid, $ip);
                $existing = hrms_query_row($conn,
                    "SELECT attempts, window_started_at FROM api_login_attempts WHERE login_key = ? AND ip_key = ?",
                    [$key, $key]);
                if ($existing) {
                    hrms_query($conn,
                        "UPDATE api_login_attempts SET attempts = attempts + 1 WHERE login_key = ? AND ip_key = ?",
                        [$key, $key]);
                } else {
                    hrms_query($conn,
                        "INSERT INTO api_login_attempts (login_key, ip_key, attempts, window_started_at, blocked_until)
                         VALUES (?, ?, 1, NOW(), NULL)",
                        [$key, $key]);
                }
            } catch (Throwable $e) {
                // ignore
            }

            $error = 'Enter Correct User Id and Password';
        }

        $conn->close();
    }
}
?>
<!DOCTYPE html>
<html>
<head runat="server">
    <title>Login</title>
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <meta name="keywords" content="SayVirtual Design, Migration & Development" />
    <script type="application/x-javascript"> addEventListener("load", function() { setTimeout(hideURLbar, 0); }, false); function hideURLbar(){ window.scrollTo(0,1); } </script>
    <!-- bootstrap-css -->
    <link rel="stylesheet" href="css/bootstrap.min.css" >
    <!-- //bootstrap-css -->
    <!-- Custom CSS -->
    <link href="css/style.css" rel='stylesheet' type='text/css' />
    <link href="css/style-responsive.css" rel="stylesheet"/>
    <!-- font CSS -->
    <link href='//fonts.googleapis.com/css?family=Roboto:400,100,100italic,300,300italic,400italic,500,500italic,700,700italic,900,900italic' rel='stylesheet' type='text/css'>
    <!-- font-awesome icons -->
    <link rel="stylesheet" href="css/font.css" type="text/css"/>
    <link href="css/font-awesome.css" rel="stylesheet">
    <!-- //font-awesome icons -->
    <script src="js/jquery2.0.3.min.js"></script>
    <script src="EcomJquery/Validation.js"></script>
    <script src="EcomJquery/session.js"></script>

    <style>
        .submitlogin
        {
            padding: 12px 38px;
    font-size: 18px;
    text-transform: uppercase;
    letter-spacing: 2px;
    background: #f0bcb4;
    color: white;
    border: none;
    outline: none;
    display: table;
    cursor: pointer;
    margin: 45px auto 31px;
    transition: 0.5s all;
    -webkit-transition: 0.5s all;
    -o-transition: 0.5s all;
    -moz-transition: 0.5s all;
    -ms-transition: 0.5s all;
    width:100%;
        }
        .login-error { color: #d9534f; background: #f2dede; border: 1px solid #ebccd1; padding: 8px 12px; border-radius: 4px; margin-bottom: 12px; font-size: 13px; text-align: center; }
    </style>
</head>
<body class="login-page">
    <form id="form1" class="was-validated" method="post" enctype="multipart/form-data">
    <?php if ($error !== ''): ?>
        <div class="login-error"><?php echo hrms_e($error); ?></div>
    <?php endif; ?>
    <?php echo hrms_csrf_field(); ?>
    <div class="log-w3" >
        <div class="splitscreen">
            <div class="left" style="background:url('images/newbg.jpg') center no-repeat;background-size:cover">
                <div class="sayvirtual-main">
                    <div class="login-logo"><img src="images/logo.png" alt="Logo"></div>
                    <h2 style="color: #595959">Welcome</h2>
                        <div action="#" method="post">
                            <input type="text" id="txt_userid" runat="server" class="ggg" name="userid" placeholder="Employee ID" required="">
                            <input type="password" id="txt_password" runat="server" class="ggg" name="Password" placeholder="Password" required="">
                                <div class="clearfix">
                                </div>
                            <input  type="submit" class="submitlogin" name="submit" value="Sign In" />
                        </div>
                </div>
            </div>
            <div class="right">
                <img src="images/login-bg.png" alt="Background">
            </div>
        </div>
    </div>

     <div class="modal fade" id="validationModal" tabindex="-1"  role="dialog" aria-labelledby="exampleModalLabel" aria-hidden="true">
    </div>



<script src="js/bootstrap.js"></script>
<script src="js/jquery.dcjqaccordion.2.7.js"></script>
<script src="js/scripts.js"></script>
<script src="js/jquery.slimscroll.js"></script>
<script src="js/jquery.nicescroll.js"></script>
<!--[if lte IE 8]><script language="javascript" type="text/javascript" src="js/flot-chart/excanvas.min.js"></script><![endif]-->
<script src="js/jquery.scrollTo.js"></script>


    </form>
</body>
</html>
