package com.hrms.app.db.entity

import androidx.room.Entity
import androidx.room.PrimaryKey
import androidx.room.ColumnInfo

@Entity(tableName = "employees")
data class EmployeeEntity(
    @PrimaryKey
    @ColumnInfo(name = "empid")
    val empid: Int,

    @ColumnInfo(name = "prefix")
    val prefix: String? = null,

    @ColumnInfo(name = "employee_no")
    val employeeNo: Int? = null,

    @ColumnInfo(name = "emp_name")
    val empName: String? = null,

    @ColumnInfo(name = "designation_id")
    val designationId: Int? = null,

    @ColumnInfo(name = "principal_employers_id")
    val principalEmployersId: Int? = null,

    @ColumnInfo(name = "gender")
    val gender: String? = null,

    @ColumnInfo(name = "dob")
    val dob: String? = null,

    @ColumnInfo(name = "contact1")
    val contact1: String? = null,

    @ColumnInfo(name = "contact2")
    val contact2: String? = null,

    @ColumnInfo(name = "email")
    val email: String? = null,

    @ColumnInfo(name = "address")
    val address: String? = null,

    @ColumnInfo(name = "photo")
    val photo: String? = null,

    @ColumnInfo(name = "accountno")
    val accountno: String? = null,

    @ColumnInfo(name = "ifsc")
    val ifsc: String? = null,

    @ColumnInfo(name = "bankname")
    val bankname: String? = null,

    @ColumnInfo(name = "epfno")
    val epfno: String? = null,

    @ColumnInfo(name = "esino")
    val esino: String? = null,

    @ColumnInfo(name = "status")
    val status: String? = null,

    @ColumnInfo(name = "dirty")
    val dirty: Int = 0,

    @ColumnInfo(name = "synced_at")
    val syncedAt: Long? = null,

    @ColumnInfo(name = "deleted")
    val deleted: Int = 0
)
