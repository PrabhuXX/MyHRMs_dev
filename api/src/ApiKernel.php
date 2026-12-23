<?php

declare(strict_types=1);

final class ApiKernel
{
    private PDO $db;
    private const TOKEN_TTL_SECONDS = 3600;
    private const LOGIN_WINDOW_SECONDS = 900;
    private const LOGIN_MAX_ATTEMPTS = 5;
    private const MAX_PAGE_SIZE = 100;

    public function __construct(PDO $db)
    {
        $this->db = $db;
        $this->db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $this->db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        if ($this->db->getAttribute(PDO::ATTR_DRIVER_NAME) === 'mysql') {
            $this->db->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        }
    }

    public function handle(string $method, string $path, array $headers = [], array $body = [], string $clientIp = '0.0.0.0'): array
    {
        $method = strtoupper($method);
        $url = parse_url($path);
        $routePath = $url['path'] ?? '/';
        $routePath = preg_replace('#/index\.php/?$#', '', $routePath) ?: '/';
        $routePath = '/' . trim($routePath, '/');
        if ($routePath === '/') {
            $routePath = '/';
        }
        $query = [];
        parse_str($url['query'] ?? '', $query);

        if ($routePath === '/api/v1/health' || $routePath === '/health') {
            return $this->response(200, ['status' => 'ok']);
        }
        if ($routePath === '/api/v1/auth/token' || $routePath === '/auth/token') {
            return $method === 'POST'
                ? $this->issueToken($body, $clientIp)
                : $this->methodNotAllowed();
        }

        $identity = $this->authenticate($headers);
        if ($identity === null) {
            return $this->error(401, 'unauthorized', 'A valid bearer token is required.');
        }

        if ($routePath === '/api/v1/auth/revoke' || $routePath === '/auth/revoke') {
            return $method === 'POST'
                ? $this->revokeToken($headers)
                : $this->methodNotAllowed();
        }

        if (($routePath === '/api/v1/employees/me' || $routePath === '/employees/me')) {
            return $method === 'GET'
                ? $this->employeesMe($identity)
                : $this->methodNotAllowed();
        }

        $prefix = '/api/v1';
        if (strpos($routePath, $prefix . '/') === 0) {
            $routePath = substr($routePath, strlen($prefix));
        }
        $routePath = '/' . trim($routePath, '/');
        $parts = array_values(array_filter(explode('/', trim($routePath, '/')), 'strlen'));
        $resource = $parts[0] ?? '';
        $id = isset($parts[1]) && ctype_digit($parts[1]) ? (int) $parts[1] : null;

        try {
            switch ($resource) {
                case 'employees':
                    return $this->employees($method, $id, $query, $body, $identity);
                case 'designations':
                    return $this->designations($method, $id, $body, $identity);
                case 'principal-employers':
                    return $this->principalEmployers($method, $identity);
                case 'attendance':
                    return $this->attendance($method, $query, $body, $identity);
                case 'overtime':
                    return $this->overtime($method, $query, $body, $identity);
                case 'advances':
                    return $this->advances($method, $query, $body, $identity);
                case 'payroll':
                    return $this->payroll($method, $query, $identity);
                case 'users':
                    return $this->users($method, $id, $body, $identity);
                default:
                    return $this->error(404, 'not_found', 'Route not found.');
            }
        } catch (Throwable $e) {
            error_log('HRMS API request failed: ' . get_class($e));
            return $this->error(500, 'internal_error', 'The request could not be completed.');
        }
    }

    private function issueToken(array $input, string $clientIp): array
    {
        $loginId = isset($input['loginId']) && is_string($input['loginId']) ? trim($input['loginId']) : '';
        $password = isset($input['password']) && is_string($input['password']) ? $input['password'] : '';
        if ($loginId === '' || $password === '' || strlen($loginId) > 100 || strlen($password) > 256) {
            return $this->error(400, 'invalid_request', 'loginId and password are required.');
        }

        $loginKey = hash('sha256', strtolower($loginId));
        $ipKey = hash('sha256', $clientIp);
        $now = time();
        $nowSql = gmdate('Y-m-d H:i:s', $now);
        $rate = $this->db->prepare('SELECT attempts, window_started_at, blocked_until FROM api_login_attempts WHERE login_key = :login_key AND ip_key = :ip_key');
        $rate->execute([':login_key' => $loginKey, ':ip_key' => $ipKey]);
        $rateRow = $rate->fetch();
        if ($rateRow === false) {
            $rateRow = null;
        }
        if ($rateRow && !empty($rateRow['blocked_until']) && strtotime((string) $rateRow['blocked_until']) > $now) {
            return $this->error(429, 'rate_limited', 'Too many login attempts. Try again later.');
        }

        $lookup = $this->db->prepare('SELECT id, loginid, password, UserType, Status FROM tbl_login WHERE loginid = :login_id LIMIT 1');
        $lookup->execute([':login_id' => $loginId]);
        $user = $lookup->fetch();
        $valid = $user && strcasecmp((string) $user['Status'], 'Active') === 0 && $this->verifyPassword($password, (string) $user['password']);
        if (!$valid) {
            $this->recordLoginFailure($loginKey, $ipKey, $rateRow, $now);
            return $this->error(401, 'unauthorized', 'Invalid credentials.');
        }

        if (!password_get_info((string) $user['password'])['algo']) {
            $rehash = $this->db->prepare('UPDATE tbl_login SET password = :password WHERE id = :id');
            $rehash->execute([':password' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int) $user['id']]);
        } elseif (password_needs_rehash((string) $user['password'], PASSWORD_DEFAULT)) {
            $rehash = $this->db->prepare('UPDATE tbl_login SET password = :password WHERE id = :id');
            $rehash->execute([':password' => password_hash($password, PASSWORD_DEFAULT), ':id' => (int) $user['id']]);
        }

        $this->clearLoginFailures($loginKey, $ipKey);
        $token = bin2hex(random_bytes(32));
        $expires = gmdate('Y-m-d H:i:s', $now + self::TOKEN_TTL_SECONDS);
        $insert = $this->db->prepare('INSERT INTO api_tokens (user_id, token_hash, created_at, expires_at) VALUES (:user_id, :token_hash, :created_at, :expires_at)');
        $insert->execute([
            ':user_id' => (int) $user['id'],
            ':token_hash' => hash('sha256', $token),
            ':created_at' => $nowSql,
            ':expires_at' => $expires,
        ]);

        return $this->response(200, [
            'accessToken' => $token,
            'tokenType' => 'Bearer',
            'expiresAt' => $expires,
            'role' => $this->roleForUserType((string) $user['UserType']),
        ]);
    }

    private function verifyPassword(string $candidate, string $stored): bool
    {
        if (password_get_info($stored)['algo']) {
            return password_verify($candidate, $stored);
        }
        return hash_equals($stored, $candidate);
    }

    private function recordLoginFailure(string $loginKey, string $ipKey, ?array $row, int $now): void
    {
        $start = $row ? strtotime((string) $row['window_started_at']) : false;
        if (!$row || !$start || ($now - $start) > self::LOGIN_WINDOW_SECONDS) {
            $startedAt = gmdate('Y-m-d H:i:s', $now);
            if ($row) {
                $statement = $this->db->prepare('UPDATE api_login_attempts SET attempts = 1, window_started_at = :window_started, blocked_until = NULL WHERE login_key = :login_key AND ip_key = :ip_key');
                $statement->execute([':window_started' => $startedAt, ':login_key' => $loginKey, ':ip_key' => $ipKey]);
            } else {
                try {
                    $statement = $this->db->prepare('INSERT INTO api_login_attempts (login_key, ip_key, attempts, window_started_at, blocked_until) VALUES (:login_key, :ip_key, 1, :window_started, NULL)');
                    $statement->execute([':login_key' => $loginKey, ':ip_key' => $ipKey, ':window_started' => $startedAt]);
                } catch (PDOException $e) {
                    $statement = $this->db->prepare('UPDATE api_login_attempts SET attempts = 1, window_started_at = :window_started, blocked_until = NULL WHERE login_key = :login_key AND ip_key = :ip_key');
                    $statement->execute([':window_started' => $startedAt, ':login_key' => $loginKey, ':ip_key' => $ipKey]);
                    if ($statement->rowCount() === 0) {
                        throw $e;
                    }
                }
            }
            return;
        }

        $attempts = (int) $row['attempts'] + 1;
        $blocked = $attempts >= self::LOGIN_MAX_ATTEMPTS ? gmdate('Y-m-d H:i:s', $now + self::LOGIN_WINDOW_SECONDS) : null;
        $statement = $this->db->prepare('UPDATE api_login_attempts SET attempts = :attempts, blocked_until = :blocked_until WHERE login_key = :login_key AND ip_key = :ip_key');
        $statement->execute([
            ':attempts' => $attempts,
            ':blocked_until' => $blocked,
            ':login_key' => $loginKey,
            ':ip_key' => $ipKey,
        ]);
    }

    private function clearLoginFailures(string $loginKey, string $ipKey): void
    {
        $statement = $this->db->prepare('DELETE FROM api_login_attempts WHERE login_key = :login_key AND ip_key = :ip_key');
        $statement->execute([':login_key' => $loginKey, ':ip_key' => $ipKey]);
    }

    private function authenticate(array $headers): ?array
    {
        $authorization = '';
        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0 && is_string($value)) {
                $authorization = trim($value);
                break;
            }
        }
        if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $authorization, $matches)) {
            return null;
        }

        $tokenHash = hash('sha256', $matches[1]);
        $now = gmdate('Y-m-d H:i:s');
        $statement = $this->db->prepare('SELECT t.id AS token_id, t.user_id, l.loginid, l.UserType, l.Status, l.employee_id FROM api_tokens t INNER JOIN tbl_login l ON l.id = t.user_id WHERE t.token_hash = :token_hash AND t.revoked_at IS NULL AND t.expires_at > :now LIMIT 1');
        $statement->execute([':token_hash' => $tokenHash, ':now' => $now]);
        $identity = $statement->fetch();
        if (!$identity || strcasecmp((string) $identity['Status'], 'Active') !== 0) {
            return null;
        }

        $update = $this->db->prepare('UPDATE api_tokens SET last_used_at = :used_at WHERE id = :id');
        $update->execute([':used_at' => $now, ':id' => (int) $identity['token_id']]);
        $identity['role'] = $this->roleForUserType((string) $identity['UserType']);
        return $identity;
    }

    private function roleForUserType(string $userType): string
    {
        $role = strtolower(preg_replace('/[^a-z]/i', '', trim($userType)) ?? '');
        $known = ['admin', 'hr', 'attendance', 'payroll'];
        if (in_array($role, $known, true)) {
            return $role;
        }
        return 'reader';
    }

    private function revokeToken(array $headers): array
    {
        $authorization = '';
        foreach ($headers as $name => $value) {
            if (strcasecmp((string) $name, 'Authorization') === 0 && is_string($value)) {
                $authorization = trim($value);
                break;
            }
        }
        if (!preg_match('/^Bearer\s+([a-f0-9]{64})$/i', $authorization, $matches)) {
            return $this->error(401, 'unauthorized', 'A valid bearer token is required.');
        }
        $statement = $this->db->prepare('UPDATE api_tokens SET revoked_at = :revoked_at WHERE token_hash = :token_hash AND revoked_at IS NULL');
        $statement->execute([':revoked_at' => gmdate('Y-m-d H:i:s'), ':token_hash' => hash('sha256', $matches[1])]);
        return $this->response(200, ['revoked' => true]);
    }

    private function employees(string $method, ?int $id, array $query, array $input, array $identity): array
    {
        $role = $identity['role'];
        if ($method === 'GET') {
            if (!$this->allowed($role, ['admin', 'hr', 'attendance', 'payroll', 'reader'])) {
                return $this->forbidden();
            }
            if ($id !== null) {
                $statement = $this->db->prepare('SELECT * FROM tbl_employeemaster WHERE empid = :id');
                $statement->execute([':id' => $id]);
                $employee = $statement->fetch();
                if (!$employee) {
                    return $this->notFound();
                }
                return $this->response(200, ['data' => $this->filterEmployee($employee, $role)]);
            }
            $limit = $this->pageSize($query['limit'] ?? 50);
            $offset = $this->pageOffset($query['offset'] ?? 0);
            $sql = 'SELECT * FROM tbl_employeemaster WHERE Status = :status';
            $params = [':status' => 'Active'];
            if (isset($query['q']) && is_string($query['q']) && trim($query['q']) !== '') {
                $sql .= ' AND (Emp_Name LIKE :q OR Employprifix LIKE :q OR CAST(EmployeeNo AS CHAR) LIKE :q)';
                $params[':q'] = '%' . trim($query['q']) . '%';
            }
            $sql .= ' ORDER BY empid DESC LIMIT :limit OFFSET :offset';
            $statement = $this->db->prepare($sql);
            foreach ($params as $key => $value) {
                $statement->bindValue($key, $value, PDO::PARAM_STR);
            }
            $statement->bindValue(':limit', $limit, PDO::PARAM_INT);
            $statement->bindValue(':offset', $offset, PDO::PARAM_INT);
            $statement->execute();
            $records = array_map(fn($row) => $this->filterEmployee($row, $role), $statement->fetchAll());
            return $this->response(200, ['data' => $records, 'page' => ['limit' => $limit, 'offset' => $offset]]);
        }

        if (!$this->allowed($role, ['admin', 'hr'])) {
            return $this->forbidden();
        }
        if ($method === 'POST' && $id === null) {
            $validation = $this->validateEmployeeInput($input, true);
            if ($validation !== null) {
                return $validation;
            }
            $prefix = 'ST' . gmdate('Y');
            $next = $this->db->prepare('SELECT COALESCE(MAX(EmployeeNo), 0) + 1 FROM tbl_employeemaster WHERE Employprifix = :prefix');
            $next->execute([':prefix' => $prefix]);
            $employeeNo = (int) $next->fetchColumn();
            $fields = $this->employeeFields($input);
            $fields['Employprifix'] = $prefix;
            $fields['EmployeeNo'] = $employeeNo;
            $fields['Advance'] = 0;
            $fields['Status'] = 'Active';
            $fields['CreatedDate'] = gmdate('Y-m-d H:i:s');
            $createdId = $this->insertRow('tbl_employeemaster', $fields);
            return $this->response(201, ['id' => $createdId, 'employeeCode' => $prefix . $employeeNo]);
        }
        if ($method === 'PATCH' && $id !== null) {
            $validation = $this->validateEmployeeInput($input, false);
            if ($validation !== null) {
                return $validation;
            }
            $fields = $this->employeeFields($input);
            if (!$fields) {
                return $this->error(422, 'invalid_request', 'No editable employee fields were supplied.');
            }
            $fields['empid'] = $id;
            $updated = $this->updateRow('tbl_employeemaster', 'empid', $id, $fields);
            return $updated ? $this->response(200, ['id' => $id, 'updated' => true]) : $this->notFound();
        }
        if ($method === 'DELETE' && $id !== null) {
            $statement = $this->db->prepare("UPDATE tbl_employeemaster SET Status = 'Inactive' WHERE empid = :id AND Status <> 'Inactive'");
            $statement->execute([':id' => $id]);
            return $statement->rowCount() > 0 ? $this->response(200, ['id' => $id, 'deactivated' => true]) : $this->notFound();
        }
        return $this->methodNotAllowed();
    }

    private function employeesMe(array $identity): array
    {
        $employeeId = $identity['employee_id'] ?? null;
        if ($employeeId === null || !ctype_digit((string) $employeeId)) {
            return $this->error(404, 'not_found', 'No employee record is linked to this user account.');
        }
        $statement = $this->db->prepare('SELECT * FROM tbl_employeemaster WHERE empid = :id');
        $statement->execute([':id' => (int) $employeeId]);
        $employee = $statement->fetch();
        if (!$employee) {
            return $this->notFound();
        }
        return $this->response(200, ['data' => $this->filterEmployee($employee, $identity['role'])]);
    }

    private function validateEmployeeInput(array $input, bool $creating): ?array
    {
        $allowed = ['Emp_Name', 'Designation_id', 'PrincipalEmployers_id', 'Gender', 'DOB', 'Contact1', 'Contact2', 'Email', 'Address', 'Photo', 'Accountno', 'IFSC', 'BankName', 'EPFNO', 'ESINO'];
        if ($this->hasUnknownFields($input, $allowed)) {
            return $this->error(422, 'invalid_request', 'The request contains unsupported employee fields.');
        }
        if ($creating && (!isset($input['Emp_Name']) || !is_string($input['Emp_Name']) || trim($input['Emp_Name']) === '')) {
            return $this->error(422, 'invalid_request', 'Emp_Name is required.');
        }
        foreach (['Designation_id', 'PrincipalEmployers_id'] as $field) {
            if (array_key_exists($field, $input) && filter_var($input[$field], FILTER_VALIDATE_INT) === false) {
                return $this->error(422, 'invalid_request', $field . ' must be an integer.');
            }
        }
        $limits = ['Emp_Name' => 200, 'Gender' => 30, 'Contact1' => 40, 'Contact2' => 40, 'Email' => 200, 'Address' => 1000, 'Photo' => 255, 'Accountno' => 100, 'IFSC' => 30, 'BankName' => 200, 'EPFNO' => 100, 'ESINO' => 100];
        foreach ($limits as $field => $limit) {
            if (isset($input[$field]) && (!is_string($input[$field]) || mb_strlen($input[$field]) > $limit)) {
                return $this->error(422, 'invalid_request', $field . ' has an invalid length.');
            }
        }
        if (isset($input['Email']) && $input['Email'] !== '' && filter_var($input['Email'], FILTER_VALIDATE_EMAIL) === false) {
            return $this->error(422, 'invalid_request', 'Email must be valid.');
        }
        if (isset($input['DOB']) && !$this->isDate((string) $input['DOB'])) {
            return $this->error(422, 'invalid_request', 'DOB must use YYYY-MM-DD format.');
        }
        return null;
    }

    private function employeeFields(array $input): array
    {
        $allowed = ['Emp_Name', 'Designation_id', 'PrincipalEmployers_id', 'Gender', 'DOB', 'Contact1', 'Contact2', 'Email', 'Address', 'Photo', 'Accountno', 'IFSC', 'BankName', 'EPFNO', 'ESINO'];
        return array_intersect_key($input, array_flip($allowed));
    }

    private function filterEmployee(array $employee, string $role): array
    {
        if (in_array($role, ['reader', 'attendance'], true)) {
            $visible = ['empid', 'Employprifix', 'EmployeeNo', 'Emp_Name', 'Designation_id', 'PrincipalEmployers_id', 'Status'];
            return array_intersect_key($employee, array_flip($visible));
        }
        if ($role === 'hr') {
            foreach (['Accountno', 'IFSC', 'BankName', 'EPFNO', 'ESINO', 'Advance', 'Basic', 'NationalHoliday', 'PaidLeave', 'OverTime', 'Bonus', 'Fooding', 'NA', 'TA', 'DA', 'Other_allowance', 'pf', 'esi'] as $field) {
                unset($employee[$field]);
            }
        }
        return $employee;
    }

    private function designations(string $method, ?int $id, array $input, array $identity): array
    {
        $role = $identity['role'];
        if ($method === 'GET') {
            if (!$this->allowed($role, ['admin', 'hr', 'attendance', 'payroll', 'reader'])) {
                return $this->forbidden();
            }
            if ($id !== null) {
                $statement = $this->db->prepare('SELECT * FROM tbl_designation WHERE Designation_id = :id');
                $statement->execute([':id' => $id]);
                $row = $statement->fetch();
                return $row ? $this->response(200, ['data' => $this->filterDesignation($row, $role)]) : $this->notFound();
            }
            $statement = $this->db->query("SELECT * FROM tbl_designation WHERE Status = 'Active' ORDER BY Designation_id");
            $rows = array_map(fn($row) => $this->filterDesignation($row, $role), $statement->fetchAll());
            return $this->response(200, ['data' => $rows]);
        }
        if (!$this->allowed($role, ['admin', 'hr'])) {
            return $this->forbidden();
        }
        $allowed = ['Designation', 'Basic', 'NationalHoliday', 'PaidLeave', 'Bonus', 'Fooding', 'tiffin', 'tea', 'OverTime', 'NA'];
        if ($this->hasUnknownFields($input, $allowed)) {
            return $this->error(422, 'invalid_request', 'The request contains unsupported designation fields.');
        }
        if (isset($input['Designation']) && (!is_string($input['Designation']) || trim($input['Designation']) === '' || mb_strlen($input['Designation']) > 200)) {
            return $this->error(422, 'invalid_request', 'Designation must be a non-empty string of at most 200 characters.');
        }
        foreach (array_diff($allowed, ['Designation']) as $field) {
            if (isset($input[$field]) && (!is_numeric($input[$field]) || !is_finite((float) $input[$field]) || (float) $input[$field] < 0)) {
                return $this->error(422, 'invalid_request', $field . ' must be a non-negative number.');
            }
        }
        if ($method === 'POST' && $id === null) {
            if (!isset($input['Designation'])) {
                return $this->error(422, 'invalid_request', 'Designation is required.');
            }
            $fields = array_intersect_key($input, array_flip($allowed));
            $fields['Status'] = 'Active';
            $newId = $this->insertRow('tbl_designation', $fields);
            return $this->response(201, ['id' => $newId]);
        }
        if ($method === 'PATCH' && $id !== null) {
            $fields = array_intersect_key($input, array_flip($allowed));
            if (!$fields) {
                return $this->error(422, 'invalid_request', 'No editable designation fields were supplied.');
            }
            return $this->updateRow('tbl_designation', 'Designation_id', $id, $fields)
                ? $this->response(200, ['id' => $id, 'updated' => true])
                : $this->notFound();
        }
        if ($method === 'DELETE' && $id !== null) {
            $statement = $this->db->prepare("UPDATE tbl_designation SET Status = 'Inactive' WHERE Designation_id = :id AND Status <> 'Inactive'");
            $statement->execute([':id' => $id]);
            return $statement->rowCount() ? $this->response(200, ['id' => $id, 'deactivated' => true]) : $this->notFound();
        }
        return $this->methodNotAllowed();
    }

    private function filterDesignation(array $designation, string $role): array
    {
        if (in_array($role, ['reader', 'attendance'], true)) {
            $visible = ['Designation_id', 'Designation', 'Status'];
            return array_intersect_key($designation, array_flip($visible));
        }
        return $designation;
    }

    private function principalEmployers(string $method, array $identity): array
    {
        if ($method !== 'GET') {
            return $this->methodNotAllowed();
        }
        if (!$this->allowed($identity['role'], ['admin', 'hr', 'attendance', 'payroll', 'reader'])) {
            return $this->forbidden();
        }
        $statement = $this->db->query("SELECT PrincipalEmployers_id, Principal_Employers, Description, Status FROM tbl_principal_employers WHERE Status = 'Active' ORDER BY Principal_Employers");
        return $this->response(200, ['data' => $statement->fetchAll()]);
    }

    private function attendance(string $method, array $query, array $input, array $identity): array
    {
        if ($method === 'GET') {
            if (!$this->allowed($identity['role'], ['admin', 'hr', 'attendance', 'payroll', 'reader'])) {
                return $this->forbidden();
            }
            $sql = 'SELECT Attendance_id, empid, Status, OT_H, OT_M, OT_Amt, NightShift, NightShift_Amt, fd, tiffin, tea, `Date`, Entryby FROM tbl_attendance WHERE 1=1';
            $params = [];
            if (isset($query['empid'])) {
                if (filter_var($query['empid'], FILTER_VALIDATE_INT) === false) {
                    return $this->error(422, 'invalid_request', 'empid must be an integer.');
                }
                $sql .= ' AND empid = :empid';
                $params[':empid'] = (int) $query['empid'];
            }
            foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
                if (isset($query[$key])) {
                    if (!is_string($query[$key]) || !$this->isDate($query[$key])) {
                        return $this->error(422, 'invalid_request', $key . ' must use YYYY-MM-DD format.');
                    }
                    $sql .= ' AND `Date` ' . $operator . ' :' . $key;
                    $params[':' . $key] = $query[$key];
                }
            }
            $sql .= ' ORDER BY `Date` DESC, empid LIMIT 1000';
            $statement = $this->db->prepare($sql);
            $statement->execute($params);
            return $this->response(200, ['data' => $statement->fetchAll()]);
        }
        if ($method !== 'PUT') {
            return $this->methodNotAllowed();
        }
        if (!$this->allowed($identity['role'], ['admin', 'attendance'])) {
            return $this->forbidden();
        }
        $allowed = ['empid', 'Date', 'Status', 'OT_H', 'OT_M', 'NightShift', 'fd', 'tiffin', 'tea'];
        if ($this->hasUnknownFields($input, $allowed) || !isset($input['empid'], $input['Date'], $input['Status'])) {
            return $this->error(422, 'invalid_request', 'empid, Date, and Status are required; unsupported fields are not accepted.');
        }
        if (filter_var($input['empid'], FILTER_VALIDATE_INT) === false || (int) $input['empid'] < 1 || !$this->isDate((string) $input['Date'])) {
            return $this->error(422, 'invalid_request', 'empid or Date is invalid.');
        }
        if (!in_array($input['Status'], ['Present', 'Absent', 'Half Day', 'Leave'], true)) {
            return $this->error(422, 'invalid_request', 'Status is not supported.');
        }
        $otHours = $this->boundedInt($input['OT_H'] ?? 0, 0, 24);
        $otMinutes = $this->boundedInt($input['OT_M'] ?? 0, 0, 59);
        if ($otHours === null || $otMinutes === null) {
            return $this->error(422, 'invalid_request', 'OT_H or OT_M is invalid.');
        }
        $nightShift = $input['NightShift'] ?? 'No';
        if (!in_array($nightShift, ['Yes', 'No'], true)) {
            return $this->error(422, 'invalid_request', 'NightShift must be Yes or No.');
        }
        $extras = [];
        foreach (['fd', 'tiffin', 'tea'] as $field) {
            $value = $input[$field] ?? 0;
            if (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 0) {
                return $this->error(422, 'invalid_request', $field . ' must be a non-negative number.');
            }
            $extras[$field] = (float) $value;
        }
        $rateQuery = $this->db->prepare('SELECT d.OverTime, d.NA FROM tbl_employeemaster e LEFT JOIN tbl_designation d ON d.Designation_id = e.Designation_id WHERE e.empid = :empid AND e.Status = :status');
        $rateQuery->execute([':empid' => (int) $input['empid'], ':status' => 'Active']);
        $rate = $rateQuery->fetch();
        if (!$rate) {
            return $this->notFound();
        }
        $otAmount = ((float) $rate['OverTime'] / 60.0) * $otMinutes + (float) $rate['OverTime'] * $otHours;
        $nightAmount = $nightShift === 'Yes' ? (float) $rate['NA'] : 0.0;
        $params = [
            ':empid' => (int) $input['empid'], ':date' => $input['Date'], ':status' => $input['Status'],
            ':ot_h' => $otHours, ':ot_m' => $otMinutes, ':ot_amt' => $otAmount,
            ':night' => $nightShift, ':night_amt' => $nightAmount, ':fd' => $extras['fd'],
            ':tiffin' => $extras['tiffin'], ':tea' => $extras['tea'], ':entryby' => (int) $identity['user_id'],
        ];
        $exists = $this->db->prepare('SELECT Attendance_id FROM tbl_attendance WHERE empid = :empid AND `Date` = :date');
        $exists->execute([':empid' => $params[':empid'], ':date' => $params[':date']]);
        if ($exists->fetchColumn()) {
            $statement = $this->db->prepare('UPDATE tbl_attendance SET Status=:status, OT_H=:ot_h, OT_M=:ot_m, OT_Amt=:ot_amt, NightShift=:night, NightShift_Amt=:night_amt, fd=:fd, tiffin=:tiffin, tea=:tea, Entryby=:entryby WHERE empid=:empid AND `Date`=:date');
        } else {
            $statement = $this->db->prepare('INSERT INTO tbl_attendance (empid, `Date`, Status, OT_H, OT_M, OT_Amt, NightShift, NightShift_Amt, fd, tiffin, tea, Entryby) VALUES (:empid, :date, :status, :ot_h, :ot_m, :ot_amt, :night, :night_amt, :fd, :tiffin, :tea, :entryby)');
        }
        $statement->execute($params);
        return $this->response(200, ['empid' => (int) $input['empid'], 'Date' => $input['Date'], 'saved' => true]);
    }

    private function overtime(string $method, array $query, array $input, array $identity): array
    {
        if ($method === 'GET') {
            if (!$this->allowed($identity['role'], ['admin', 'attendance', 'payroll'])) {
                return $this->forbidden();
            }
            $sql = 'SELECT Dailyotid, empid, Othour, OT_Amount, `Date`, Entry_Date, Entry_by FROM tbl_dailyotmanagement WHERE 1=1';
            $params = [];
            if (isset($query['empid'])) {
                if (filter_var($query['empid'], FILTER_VALIDATE_INT) === false) {
                    return $this->error(422, 'invalid_request', 'empid must be an integer.');
                }
                $sql .= ' AND empid = :empid';
                $params[':empid'] = (int) $query['empid'];
            }
            foreach (['from' => '>=', 'to' => '<='] as $key => $operator) {
                if (isset($query[$key])) {
                    if (!is_string($query[$key]) || !$this->isDate($query[$key])) {
                        return $this->error(422, 'invalid_request', $key . ' must use YYYY-MM-DD format.');
                    }
                    $sql .= ' AND `Date` ' . $operator . ' :' . $key;
                    $params[':' . $key] = $query[$key];
                }
            }
            $sql .= ' ORDER BY `Date` DESC, empid LIMIT 1000';
            $statement = $this->db->prepare($sql);
            $statement->execute($params);
            return $this->response(200, ['data' => $statement->fetchAll()]);
        }
        if ($method !== 'PUT') {
            return $this->methodNotAllowed();
        }
        if (!$this->allowed($identity['role'], ['admin', 'attendance', 'payroll'])) {
            return $this->forbidden();
        }
        if ($this->hasUnknownFields($input, ['empid', 'Date', 'hours', 'minutes']) || !isset($input['empid'], $input['Date'], $input['hours'], $input['minutes'])) {
            return $this->error(422, 'invalid_request', 'empid, Date, hours, and minutes are required.');
        }
        if (filter_var($input['empid'], FILTER_VALIDATE_INT) === false || (int) $input['empid'] < 1 || !$this->isDate((string) $input['Date'])) {
            return $this->error(422, 'invalid_request', 'empid or Date is invalid.');
        }
        $hours = $this->boundedInt($input['hours'], 0, 24);
        $minutes = $this->boundedInt($input['minutes'], 0, 59);
        if ($hours === null || $minutes === null || ($hours === 0 && $minutes === 0)) {
            return $this->error(422, 'invalid_request', 'Overtime duration must be greater than zero and within limits.');
        }
        $rateQuery = $this->db->prepare('SELECT d.OverTime FROM tbl_employeemaster e INNER JOIN tbl_designation d ON d.Designation_id = e.Designation_id WHERE e.empid = :empid AND e.Status = :status');
        $rateQuery->execute([':empid' => (int) $input['empid'], ':status' => 'Active']);
        $rate = $rateQuery->fetchColumn();
        if ($rate === false) {
            return $this->notFound();
        }
        $amount = ((float) $rate * $hours) + (((float) $rate / 60.0) * $minutes);
        $duration = sprintf('%d.%02d', $hours, $minutes);
        $exists = $this->db->prepare('SELECT Dailyotid FROM tbl_dailyotmanagement WHERE empid = :empid AND `Date` = :date');
        $exists->execute([':empid' => (int) $input['empid'], ':date' => $input['Date']]);
        if ($exists->fetchColumn()) {
            $statement = $this->db->prepare('UPDATE tbl_dailyotmanagement SET Othour=:hours, OT_Amount=:amount, Entry_Date=:entry_date, Entry_by=:entry_by WHERE empid=:empid AND `Date`=:date');
        } else {
            $statement = $this->db->prepare('INSERT INTO tbl_dailyotmanagement (empid, Othour, OT_Amount, `Date`, Entry_Date, Entry_by) VALUES (:empid, :hours, :amount, :date, :entry_date, :entry_by)');
        }
        $statement->execute([
            ':empid' => (int) $input['empid'], ':hours' => $duration, ':amount' => $amount,
            ':date' => $input['Date'], ':entry_date' => gmdate('Y-m-d H:i:s'), ':entry_by' => (int) $identity['user_id'],
        ]);
        return $this->response(200, ['empid' => (int) $input['empid'], 'Date' => $input['Date'], 'hours' => $hours, 'minutes' => $minutes, 'amount' => $amount, 'saved' => true]);
    }

    private function advances(string $method, array $query, array $input, array $identity): array
    {
        if ($method === 'GET') {
            if (!$this->allowed($identity['role'], ['admin', 'payroll'])) {
                return $this->forbidden();
            }
            $sql = 'SELECT Advance_id, empid, Amount, Note, `Date`, Entry_by FROM tbl_advance WHERE 1=1';
            $params = [];
            if (isset($query['empid'])) {
                if (filter_var($query['empid'], FILTER_VALIDATE_INT) === false) {
                    return $this->error(422, 'invalid_request', 'empid must be an integer.');
                }
                $sql .= ' AND empid = :empid';
                $params[':empid'] = (int) $query['empid'];
            }
            $sql .= ' ORDER BY `Date` DESC LIMIT 1000';
            $statement = $this->db->prepare($sql);
            $statement->execute($params);
            return $this->response(200, ['data' => $statement->fetchAll()]);
        }
        if ($method !== 'POST') {
            return $this->methodNotAllowed();
        }
        if (!$this->allowed($identity['role'], ['admin', 'payroll'])) {
            return $this->forbidden();
        }
        if ($this->hasUnknownFields($input, ['empid', 'amount', 'note']) || !isset($input['empid'], $input['amount'])) {
            return $this->error(422, 'invalid_request', 'empid and amount are required.');
        }
        $amount = filter_var($input['amount'], FILTER_VALIDATE_FLOAT);
        if (filter_var($input['empid'], FILTER_VALIDATE_INT) === false || (int) $input['empid'] < 1 || $amount === false || !is_finite((float) $amount) || (float) $amount <= 0) {
            return $this->error(422, 'invalid_request', 'empid or amount is invalid.');
        }
        $note = $input['note'] ?? '';
        if (!is_string($note) || mb_strlen($note) > 500) {
            return $this->error(422, 'invalid_request', 'note must be at most 500 characters.');
        }
        try {
            $this->db->beginTransaction();
            $update = $this->db->prepare("UPDATE tbl_employeemaster SET Advance = Advance + :amount WHERE empid = :empid AND Status = 'Active'");
            $update->execute([':amount' => (float) $amount, ':empid' => (int) $input['empid']]);
            if ($update->rowCount() !== 1) {
                $this->db->rollBack();
                return $this->notFound();
            }
            $insert = $this->db->prepare('INSERT INTO tbl_advance (empid, Amount, Note, `Date`, Entry_by) VALUES (:empid, :amount, :note, :date, :entry_by)');
            $insert->execute([
                ':empid' => (int) $input['empid'], ':amount' => (float) $amount,
                ':note' => $note, ':date' => gmdate('Y-m-d'), ':entry_by' => (int) $identity['user_id'],
            ]);
            $this->db->commit();
            return $this->response(201, ['id' => (int) $this->db->lastInsertId(), 'empid' => (int) $input['empid'], 'amount' => (float) $amount]);
        } catch (Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    private function payroll(string $method, array $query, array $identity): array
    {
        if ($method !== 'GET') {
            return $this->methodNotAllowed();
        }
        if (!$this->allowed($identity['role'], ['admin', 'payroll'])) {
            return $this->forbidden();
        }
        $month = isset($query['month']) ? filter_var($query['month'], FILTER_VALIDATE_INT) : false;
        $year = isset($query['year']) ? filter_var($query['year'], FILTER_VALIDATE_INT) : false;
        if ($month === false || $month < 1 || $month > 12 || $year === false || $year < 2000 || $year > 2100) {
            return $this->error(422, 'invalid_request', 'month (1-12) and year (2000-2100) are required.');
        }
        $statement = $this->db->prepare('SELECT * FROM tbl_salary WHERE SalaryMonth = :month AND Salaryyear = :year ORDER BY empid LIMIT 1000');
        $statement->execute([':month' => $month, ':year' => $year]);
        return $this->response(200, ['data' => $statement->fetchAll(), 'month' => $month, 'year' => $year]);
    }

    private function users(string $method, ?int $id, array $input, array $identity): array
    {
        if ($identity['role'] !== 'admin') {
            return $this->forbidden();
        }
        if ($method === 'GET' && $id === null) {
            $statement = $this->db->query('SELECT id, loginid, UserType, Status FROM tbl_login ORDER BY loginid');
            return $this->response(200, ['data' => $statement->fetchAll()]);
        }
        if ($method === 'POST' && $id === null) {
            if ($this->hasUnknownFields($input, ['loginId', 'password', 'userType']) || !isset($input['loginId'], $input['password'], $input['userType'])) {
                return $this->error(422, 'invalid_request', 'loginId, password, and userType are required.');
            }
            if (!is_string($input['loginId']) || trim($input['loginId']) === '' || mb_strlen($input['loginId']) > 100) {
                return $this->error(422, 'invalid_request', 'loginId must be a non-empty string of at most 100 characters.');
            }
            if (!is_string($input['password']) || strlen($input['password']) < 12 || strlen($input['password']) > 256) {
                return $this->error(422, 'invalid_request', 'password must be between 12 and 256 characters.');
            }
            $allowedTypes = ['User', 'HR', 'Attendance', 'Payroll', 'Admin'];
            if (!in_array($input['userType'], $allowedTypes, true)) {
                return $this->error(422, 'invalid_request', 'userType is not supported.');
            }
            $statement = $this->db->prepare('INSERT INTO tbl_login (loginid, password, UserType, Status) VALUES (:loginid, :password, :user_type, :status)');
            $statement->execute([
                ':loginid' => trim($input['loginId']), ':password' => password_hash($input['password'], PASSWORD_DEFAULT),
                ':user_type' => $input['userType'], ':status' => 'Active',
            ]);
            return $this->response(201, ['id' => (int) $this->db->lastInsertId(), 'loginId' => trim($input['loginId']), 'userType' => $input['userType'], 'status' => 'Active']);
        }
        if ($method === 'PATCH' && $id !== null) {
            if ($this->hasUnknownFields($input, ['status', 'password']) || !$input) {
                return $this->error(422, 'invalid_request', 'Provide status or password only.');
            }
            $select = $this->db->prepare('SELECT id, UserType FROM tbl_login WHERE id = :id');
            $select->execute([':id' => $id]);
            $target = $select->fetch();
            if (!$target) {
                return $this->notFound();
            }
            if ($id === (int) $identity['user_id'] && isset($input['status']) && strcasecmp((string) $input['status'], 'Active') !== 0) {
                return $this->error(409, 'conflict', 'You cannot deactivate your own account.');
            }
            $fields = [];
            if (isset($input['status'])) {
                if (!in_array($input['status'], ['Active', 'De-Active'], true)) {
                    return $this->error(422, 'invalid_request', 'status must be Active or De-Active.');
                }
                $fields['Status'] = $input['status'];
            }
            if (isset($input['password'])) {
                if (!is_string($input['password']) || strlen($input['password']) < 12 || strlen($input['password']) > 256) {
                    return $this->error(422, 'invalid_request', 'password must be between 12 and 256 characters.');
                }
                $fields['password'] = password_hash($input['password'], PASSWORD_DEFAULT);
            }
            $updated = $this->updateRow('tbl_login', 'id', $id, $fields);
            if (isset($fields['Status']) && $fields['Status'] !== 'Active') {
                $revoke = $this->db->prepare('UPDATE api_tokens SET revoked_at = :now WHERE user_id = :id AND revoked_at IS NULL');
                $revoke->execute([':now' => gmdate('Y-m-d H:i:s'), ':id' => $id]);
            }
            if (isset($fields['password'])) {
                $revoke = $this->db->prepare('UPDATE api_tokens SET revoked_at = :now WHERE user_id = :id AND revoked_at IS NULL');
                $revoke->execute([':now' => gmdate('Y-m-d H:i:s'), ':id' => $id]);
            }
            return $updated ? $this->response(200, ['id' => $id, 'updated' => true]) : $this->notFound();
        }
        return $this->methodNotAllowed();
    }

    private function insertRow(string $table, array $fields): int
    {
        if (!$fields) {
            throw new RuntimeException('Empty insert.');
        }
        $columns = array_keys($fields);
        $quoted = array_map(fn($column) => '`' . $column . '`', $columns);
        $placeholders = array_map(fn($column) => ':' . $column, $columns);
        $statement = $this->db->prepare('INSERT INTO `' . $table . '` (' . implode(', ', $quoted) . ') VALUES (' . implode(', ', $placeholders) . ')');
        $params = [];
        foreach ($fields as $column => $value) {
            $params[':' . $column] = $value;
        }
        $statement->execute($params);
        return (int) $this->db->lastInsertId();
    }

    private function updateRow(string $table, string $key, int $id, array $fields): bool
    {
        if (!$fields) {
            return false;
        }
        $sets = [];
        $params = [':_id' => $id];
        foreach ($fields as $column => $value) {
            if ($column === $key) {
                continue;
            }
            $sets[] = '`' . $column . '` = :' . $column;
            $params[':' . $column] = $value;
        }
        if (!$sets) {
            return false;
        }
        $statement = $this->db->prepare('UPDATE `' . $table . '` SET ' . implode(', ', $sets) . ' WHERE `' . $key . '` = :_id');
        $statement->execute($params);
        if ($statement->rowCount() > 0) {
            return true;
        }
        $exists = $this->db->prepare('SELECT 1 FROM `' . $table . '` WHERE `' . $key . '` = :id');
        $exists->execute([':id' => $id]);
        return (bool) $exists->fetchColumn();
    }

    private function hasUnknownFields(array $input, array $allowed): bool
    {
        return count(array_diff(array_keys($input), $allowed)) > 0;
    }

    private function boundedInt($value, int $min, int $max): ?int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        return $number !== false && $number >= $min && $number <= $max ? $number : null;
    }

    private function isDate(string $value): bool
    {
        $date = DateTime::createFromFormat('!Y-m-d', $value);
        return $date !== false && $date->format('Y-m-d') === $value;
    }

    private function pageSize($value): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        return $number === false ? 50 : max(1, min(self::MAX_PAGE_SIZE, $number));
    }

    private function pageOffset($value): int
    {
        $number = filter_var($value, FILTER_VALIDATE_INT);
        return $number === false ? 0 : max(0, min(1000000, $number));
    }

    private function allowed(string $role, array $roles): bool
    {
        return in_array($role, $roles, true);
    }

    private function response(int $status, array $body): array
    {
        return [
            'status' => $status,
            'headers' => [
                'Content-Type' => 'application/json; charset=utf-8',
                'Cache-Control' => 'no-store',
                'X-Content-Type-Options' => 'nosniff',
                'Referrer-Policy' => 'no-referrer',
            ],
            'body' => $body,
        ];
    }

    private function error(int $status, string $code, string $message): array
    {
        return $this->response($status, ['error' => ['code' => $code, 'message' => $message]]);
    }

    private function forbidden(): array
    {
        return $this->error(403, 'forbidden', 'Your role is not permitted to perform this action.');
    }

    private function notFound(): array
    {
        return $this->error(404, 'not_found', 'The requested resource was not found.');
    }

    private function methodNotAllowed(): array
    {
        return $this->error(405, 'method_not_allowed', 'The method is not supported for this route.');
    }
}
