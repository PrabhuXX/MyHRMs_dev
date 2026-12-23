-- TEST-ONLY, EMPTY HRMS schema inferred from PHP source.
-- Production compatibility is unverified; never run this against the live database.
PRAGMA foreign_keys = ON;

CREATE TABLE tbl_login (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    loginid TEXT NOT NULL UNIQUE,
    password TEXT NOT NULL,
    UserType TEXT NOT NULL,
    Status TEXT NOT NULL DEFAULT 'Active',
    employee_id INTEGER NULL REFERENCES tbl_employeemaster(empid)
);

CREATE TABLE api_tokens (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL,
    token_hash TEXT NOT NULL UNIQUE,
    created_at TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    revoked_at TEXT NULL,
    last_used_at TEXT NULL,
    FOREIGN KEY (user_id) REFERENCES tbl_login(id)
);

CREATE TABLE api_login_attempts (
    login_key TEXT NOT NULL,
    ip_key TEXT NOT NULL,
    attempts INTEGER NOT NULL DEFAULT 0,
    window_started_at TEXT NOT NULL,
    blocked_until TEXT NULL,
    PRIMARY KEY (login_key, ip_key)
);

CREATE TABLE tbl_designation (
    Designation_id INTEGER PRIMARY KEY AUTOINCREMENT,
    Designation TEXT NOT NULL UNIQUE,
    Basic REAL NOT NULL DEFAULT 0,
    NationalHoliday REAL NOT NULL DEFAULT 0,
    PaidLeave REAL NOT NULL DEFAULT 0,
    Bonus REAL NOT NULL DEFAULT 0,
    Fooding REAL NOT NULL DEFAULT 0,
    tiffin REAL NOT NULL DEFAULT 0,
    tea REAL NOT NULL DEFAULT 0,
    OverTime REAL NOT NULL DEFAULT 0,
    NA REAL NOT NULL DEFAULT 0,
    Status TEXT NOT NULL DEFAULT 'Active'
);

CREATE TABLE tbl_principal_employers (
    PrincipalEmployers_id INTEGER PRIMARY KEY AUTOINCREMENT,
    Principal_Employers TEXT NOT NULL,
    Description TEXT NULL,
    Status TEXT NOT NULL DEFAULT 'Active'
);

CREATE TABLE tbl_employeemaster (
    empid INTEGER PRIMARY KEY AUTOINCREMENT,
    Designation_id INTEGER NULL,
    PrincipalEmployers_id INTEGER NULL,
    Employprifix TEXT NOT NULL,
    EmployeeNo INTEGER NOT NULL,
    Emp_Name TEXT NOT NULL,
    Gender TEXT NULL,
    DOB TEXT NULL,
    Contact1 TEXT NULL,
    Contact2 TEXT NULL,
    Email TEXT NULL,
    Address TEXT NULL,
    Photo TEXT NULL,
    Accountno TEXT NULL,
    IFSC TEXT NULL,
    BankName TEXT NULL,
    EPFNO TEXT NULL,
    ESINO TEXT NULL,
    Advance REAL NOT NULL DEFAULT 0,
    Status TEXT NOT NULL DEFAULT 'Active',
    CreatedDate TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Basic REAL NOT NULL DEFAULT 0,
    NationalHoliday REAL NOT NULL DEFAULT 0,
    PaidLeave REAL NOT NULL DEFAULT 0,
    OverTime REAL NOT NULL DEFAULT 0,
    Bonus REAL NOT NULL DEFAULT 0,
    Fooding REAL NOT NULL DEFAULT 0,
    NA REAL NOT NULL DEFAULT 0,
    TA REAL NOT NULL DEFAULT 0,
    DA REAL NOT NULL DEFAULT 0,
    Other_allowance REAL NOT NULL DEFAULT 0,
    pf REAL NOT NULL DEFAULT 0,
    esi REAL NOT NULL DEFAULT 0,
    UNIQUE (Employprifix, EmployeeNo),
    FOREIGN KEY (Designation_id) REFERENCES tbl_designation(Designation_id),
    FOREIGN KEY (PrincipalEmployers_id) REFERENCES tbl_principal_employers(PrincipalEmployers_id)
);

CREATE TABLE tbl_attendance (
    Attendance_id INTEGER PRIMARY KEY AUTOINCREMENT,
    empid INTEGER NOT NULL,
    Status TEXT NOT NULL,
    OT_H INTEGER NOT NULL DEFAULT 0,
    OT_M INTEGER NOT NULL DEFAULT 0,
    OT_Amt REAL NOT NULL DEFAULT 0,
    NightShift TEXT NOT NULL DEFAULT 'No',
    NightShift_Amt REAL NOT NULL DEFAULT 0,
    fd REAL NOT NULL DEFAULT 0,
    tiffin REAL NOT NULL DEFAULT 0,
    tea REAL NOT NULL DEFAULT 0,
    Date TEXT NOT NULL,
    Entryby INTEGER NULL,
    UNIQUE (empid, Date),
    FOREIGN KEY (empid) REFERENCES tbl_employeemaster(empid),
    FOREIGN KEY (Entryby) REFERENCES tbl_login(id)
);

CREATE TABLE tbl_dailyotmanagement (
    Dailyotid INTEGER PRIMARY KEY AUTOINCREMENT,
    empid INTEGER NOT NULL,
    Othour TEXT NOT NULL,
    OT_Amount REAL NOT NULL DEFAULT 0,
    Date TEXT NOT NULL,
    Entry_Date TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP,
    Entry_by INTEGER NULL,
    UNIQUE (empid, Date),
    FOREIGN KEY (empid) REFERENCES tbl_employeemaster(empid),
    FOREIGN KEY (Entry_by) REFERENCES tbl_login(id)
);

CREATE TABLE tbl_advance (
    Advance_id INTEGER PRIMARY KEY AUTOINCREMENT,
    empid INTEGER NOT NULL,
    Amount REAL NOT NULL,
    Note TEXT NULL,
    Date TEXT NOT NULL,
    Entry_by INTEGER NULL,
    FOREIGN KEY (empid) REFERENCES tbl_employeemaster(empid),
    FOREIGN KEY (Entry_by) REFERENCES tbl_login(id)
);

CREATE TABLE tbl_salary (
    Salary_id INTEGER PRIMARY KEY AUTOINCREMENT,
    empid INTEGER NOT NULL,
    Date TEXT NOT NULL,
    SalaryMonth INTEGER NOT NULL,
    Salaryyear INTEGER NOT NULL,
    OTTime TEXT NULL,
    Basic REAL NOT NULL DEFAULT 0,
    NationalHoliday REAL NOT NULL DEFAULT 0,
    PaidLeave REAL NOT NULL DEFAULT 0,
    OT REAL NOT NULL DEFAULT 0,
    Bonos REAL NOT NULL DEFAULT 0,
    EPF REAL NOT NULL DEFAULT 0,
    ESI REAL NOT NULL DEFAULT 0,
    PersonalAdvance REAL NOT NULL DEFAULT 0,
    Fooding REAL NOT NULL DEFAULT 0,
    NA REAL NOT NULL DEFAULT 0,
    Present REAL NOT NULL DEFAULT 0,
    Absent REAL NOT NULL DEFAULT 0,
    TA REAL NOT NULL DEFAULT 0,
    DA REAL NOT NULL DEFAULT 0,
    Otherallowance REAL NOT NULL DEFAULT 0,
    OtherDeduction REAL NOT NULL DEFAULT 0,
    Workingdays REAL NOT NULL DEFAULT 0,
    FOREIGN KEY (empid) REFERENCES tbl_employeemaster(empid)
);
