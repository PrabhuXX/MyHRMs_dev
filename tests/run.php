<?php

declare(strict_types=1);

require_once __DIR__ . '/../api/src/ApiKernel.php';

function check(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function apiCall(ApiKernel $api, string $method, string $path, array $body = [], ?string $token = null, string $ip = '127.0.0.1'): array
{
    $headers = ['Content-Type' => 'application/json'];
    if ($token !== null) {
        $headers['Authorization'] = 'Bearer ' . $token;
    }
    return $api->handle($method, $path, $headers, $body, $ip);
}

$pdo = new PDO('sqlite::memory:');
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec((string) file_get_contents(__DIR__ . '/fixtures/minimal_hrms.sql'));
$pdo->exec("INSERT INTO tbl_designation (Designation, Basic) VALUES ('Test Role', 100)");
$pdo->exec("INSERT INTO tbl_principal_employers (Principal_Employers) VALUES ('Test Employer')");
$pdo->exec("INSERT INTO tbl_employeemaster (Designation_id, PrincipalEmployers_id, Employprifix, EmployeeNo, Emp_Name, Accountno, IFSC, BankName) VALUES (1, 1, 'TEST', 1, 'Test Person', 'DUMMY-ACCOUNT', 'TEST00', 'Dummy Bank')");
$pdo->exec("INSERT INTO tbl_login (loginid, password, UserType, Status, employee_id) VALUES ('api-admin', 'test-admin-password', 'Admin', 'Active', 1)");
$pdo->exec("INSERT INTO tbl_login (loginid, password, UserType, Status) VALUES ('api-reader', '" . password_hash('test-reader-password', PASSWORD_DEFAULT) . "', 'User', 'Active')");

$api = new ApiKernel($pdo);
$passed = 0;

$response = apiCall($api, 'GET', '/api/v1/health');
check($response['status'] === 200 && ($response['body']['status'] ?? null) === 'ok', 'health route should be public and healthy');
$passed++;

$response = apiCall($api, 'POST', '/api/v1/auth/token', ['loginId' => 'api-admin', 'password' => 'wrong'], null, '192.0.2.10');
check($response['status'] === 401, 'invalid credentials should be rejected');
$passed++;

$response = apiCall($api, 'POST', '/api/v1/auth/token', ['loginId' => 'api-admin', 'password' => 'test-admin-password'], null, '192.0.2.11');
check($response['status'] === 200 && isset($response['body']['accessToken']), 'valid credentials should issue a token');
$adminToken = $response['body']['accessToken'];
check(strlen($adminToken) >= 48, 'bearer token should have sufficient entropy');
$storedPassword = $pdo->query("SELECT password FROM tbl_login WHERE loginid='api-admin'")->fetchColumn();
check(password_verify('test-admin-password', (string) $storedPassword), 'legacy plaintext password should be upgraded after successful login');
$storedToken = $pdo->query('SELECT token_hash FROM api_tokens LIMIT 1')->fetchColumn();
check(is_string($storedToken) && hash('sha256', $adminToken) === $storedToken, 'only a token hash should be stored');
$passed++;

$response = apiCall($api, 'GET', '/api/v1/employees');
check($response['status'] === 401, 'protected endpoints should reject missing tokens');
$passed++;

$response = apiCall($api, 'GET', '/api/v1/employees', [], $adminToken);
check($response['status'] === 200 && count($response['body']['data'] ?? []) === 1, 'admin should be able to list employees');
check(($response['body']['data'][0]['Accountno'] ?? null) === 'DUMMY-ACCOUNT', 'admin may see payroll-sensitive employee fields');
$passed++;

$response = apiCall($api, 'POST', '/api/v1/auth/token', ['loginId' => 'api-reader', 'password' => 'test-reader-password'], null, '192.0.2.12');
check($response['status'] === 200, 'active reader should be able to obtain a token');
$readerToken = $response['body']['accessToken'];
$response = apiCall($api, 'GET', '/api/v1/employees', [], $readerToken);
check($response['status'] === 200, 'reader should be able to list non-sensitive employee fields');
check(!array_key_exists('Accountno', $response['body']['data'][0]) && !array_key_exists('IFSC', $response['body']['data'][0]) && !array_key_exists('Contact1', $response['body']['data'][0]) && !array_key_exists('DOB', $response['body']['data'][0]), 'reader response must omit bank and personal fields');
$response = apiCall($api, 'GET', '/api/v1/payroll?month=1&year=2026', [], $readerToken);
check($response['status'] === 403, 'reader must not read payroll');
$response = apiCall($api, 'POST', '/api/v1/employees', ['Emp_Name' => 'Injected'], $readerToken);
check($response['status'] === 403, 'reader must not mutate employee records');
$passed++;

$response = apiCall($api, 'GET', '/api/v1/employees?q=%27%20OR%201%3D1--', [], $adminToken);
check($response['status'] === 200 && count($response['body']['data']) === 0, 'employee search must use bound parameters');
$response = apiCall($api, 'POST', '/api/v1/employees', ['Emp_Name' => ''], $adminToken);
check($response['status'] === 422, 'invalid employee input should be rejected');
$passed++;

$response = apiCall($api, 'PUT', '/api/v1/attendance', ['empid' => 1, 'Date' => '2026-12-10', 'Status' => 'Present', 'OT_H' => 1, 'OT_M' => 30], $adminToken);
check($response['status'] === 200, 'admin should save attendance');
$response = apiCall($api, 'GET', '/api/v1/attendance?empid=1&from=2026-12-10&to=2026-12-10', [], $adminToken);
check($response['status'] === 200 && count($response['body']['data']) === 1, 'attendance should be retrievable by date and employee');
$passed++;

$response = apiCall($api, 'POST', '/api/v1/advances', ['empid' => 1, 'amount' => 25.5, 'note' => 'test'], $adminToken);
check($response['status'] === 201, 'admin should record an advance');
$balance = (float) $pdo->query('SELECT Advance FROM tbl_employeemaster WHERE empid=1')->fetchColumn();
check(abs($balance - 25.5) < 0.001, 'advance ledger and employee balance should update atomically');
$passed++;

$response = apiCall($api, 'POST', '/api/v1/users', ['loginId' => 'new-reader', 'password' => 'test-new-user-password', 'userType' => 'User'], $adminToken);
check($response['status'] === 201, 'admin should create a user');
$response = apiCall($api, 'GET', '/api/v1/users', [], $adminToken);
check($response['status'] === 200 && count($response['body']['data']) === 3, 'admin should list users');
check(!array_key_exists('password', $response['body']['data'][0]), 'user responses must never contain password fields');
$newPassword = $pdo->query("SELECT password FROM tbl_login WHERE loginid='new-reader'")->fetchColumn();
check(password_verify('test-new-user-password', (string) $newPassword), 'new user passwords should be hashed');
$passed++;

$response = apiCall($api, 'POST', '/api/v1/auth/revoke', [], $adminToken);
check($response['status'] === 200, 'token should be revocable');
$response = apiCall($api, 'GET', '/api/v1/employees', [], $adminToken);
check($response['status'] === 401, 'revoked tokens must stop working immediately');
$passed++;

$fresh = apiCall($api, 'POST', '/api/v1/auth/token', ['loginId' => 'api-admin', 'password' => 'test-admin-password'], null, '192.0.2.99');
check($fresh['status'] === 200 && isset($fresh['body']['accessToken']), 'fresh admin token can be issued');
$meToken = $fresh['body']['accessToken'];
$response = apiCall($api, 'GET', '/api/v1/employees/me', [], $meToken);
check($response['status'] === 200, 'linked employee can fetch own profile via /employees/me');
check(($response['body']['data']['empid'] ?? null) == 1, 'own profile returns the linked employee');
check(($response['body']['data']['Accountno'] ?? null) === 'DUMMY-ACCOUNT', 'admin sees financial fields on own profile');
$passed++;

fwrite(STDOUT, "PASS: {$passed} API/security test groups\n");
