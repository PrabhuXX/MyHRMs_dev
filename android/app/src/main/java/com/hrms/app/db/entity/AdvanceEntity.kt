package com.hrms.app.db.entity

import androidx.room.Entity
import androidx.room.PrimaryKey
import androidx.room.ColumnInfo

@Entity(tableName = "advances")
data class AdvanceEntity(
    @PrimaryKey
    @ColumnInfo(name = "advance_id")
    val advanceId: Int? = null,

    @ColumnInfo(name = "empid")
    val empid: Int,

    @ColumnInfo(name = "amount")
    val amount: Double,

    @ColumnInfo(name = "note")
    val note: String? = null,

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
