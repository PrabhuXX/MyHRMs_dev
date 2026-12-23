package com.hrms.app.db.entity

import androidx.room.Entity
import androidx.room.PrimaryKey
import androidx.room.ColumnInfo

@Entity(tableName = "attendance")
data class AttendanceEntity(
    @PrimaryKey
    @ColumnInfo(name = "attendance_id")
    val attendanceId: Int? = null,

    @ColumnInfo(name = "empid")
    val empid: Int,

    @ColumnInfo(name = "status")
    val status: String,

    @ColumnInfo(name = "ot_h")
    val otH: Int = 0,

    @ColumnInfo(name = "ot_m")
    val otM: Int = 0,

    @ColumnInfo(name = "date")
    val date: String,

    @ColumnInfo(name = "entry_by")
    val entryBy: Int? = null,

    @ColumnInfo(name = "dirty")
    val dirty: Int = 0,

    @ColumnInfo(name = "synced_at")
    val syncedAt: Long? = null,

    @ColumnInfo(name = "deleted")
    val deleted: Int = 0
)
