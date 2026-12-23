package com.hrms.app.db.entity

import androidx.room.Entity
import androidx.room.PrimaryKey
import androidx.room.ColumnInfo

@Entity(tableName = "overtime")
data class OvertimeEntity(
    @PrimaryKey
    @ColumnInfo(name = "overtime_id")
    val overtimeId: Int? = null,

    @ColumnInfo(name = "empid")
    val empid: Int,

    @ColumnInfo(name = "hours")
    val hours: Int,

    @ColumnInfo(name = "minutes")
    val minutes: Int,

    @ColumnInfo(name = "date")
    val date: String,

    @ColumnInfo(name = "entry_date")
    val entryDate: String? = null,

    @ColumnInfo(name = "entry_by")
    val entryBy: Int? = null,

    @ColumnInfo(name = "dirty")
    val dirty: Int = 0,

    @ColumnInfo(name = "synced_at")
    val syncedAt: Long? = null,

    @ColumnInfo(name = "deleted")
    val deleted: Int = 0
)
