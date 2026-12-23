package com.hrms.app.db.dao

import androidx.room.*
import com.hrms.app.db.entity.AttendanceEntity

@Dao
interface AttendanceDao {

    @Query("SELECT * FROM attendance WHERE deleted = 0")
    fun getAll(): List<AttendanceEntity>

    @Query("SELECT * FROM attendance WHERE attendance_id = :attendanceId AND deleted = 0")
    suspend fun getById(attendanceId: Int): AttendanceEntity?

    @Query("SELECT * FROM attendance WHERE empid = :empid AND deleted = 0 ORDER BY date DESC")
    suspend fun getByEmployee(empid: Int): List<AttendanceEntity>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(attendance: AttendanceEntity)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertAll(attendances: List<AttendanceEntity>)

    @Query("UPDATE attendance SET dirty = 1 WHERE attendance_id = :attendanceId")
    suspend fun markDirty(attendanceId: Int)

    @Query("UPDATE attendance SET dirty = 0, synced_at = :syncedAt WHERE attendance_id = :attendanceId")
    suspend fun markSynced(attendanceId: Int, syncedAt: Long)

    @Query("UPDATE attendance SET deleted = 1 WHERE attendance_id = :attendanceId")
    suspend fun delete(attendanceId: Int)

    @Query("SELECT * FROM attendance WHERE dirty = 1 AND deleted = 0")
    fun getDirty(): List<AttendanceEntity>
}
