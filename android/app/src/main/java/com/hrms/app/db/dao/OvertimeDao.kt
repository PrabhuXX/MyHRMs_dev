package com.hrms.app.db.dao

import androidx.room.*
import com.hrms.app.db.entity.OvertimeEntity

@Dao
interface OvertimeDao {

    @Query("SELECT * FROM overtime WHERE deleted = 0")
    fun getAll(): List<OvertimeEntity>

    @Query("SELECT * FROM overtime WHERE overtime_id = :overtimeId AND deleted = 0")
    suspend fun getById(overtimeId: Int): OvertimeEntity?

    @Query("SELECT * FROM overtime WHERE empid = :empid AND deleted = 0 ORDER BY date DESC")
    suspend fun getByEmployee(empid: Int): List<OvertimeEntity>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(overtime: OvertimeEntity)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertAll(overtimes: List<OvertimeEntity>)

    @Query("UPDATE overtime SET dirty = 1 WHERE overtime_id = :overtimeId")
    suspend fun markDirty(overtimeId: Int)

    @Query("UPDATE overtime SET dirty = 0, synced_at = :syncedAt WHERE overtime_id = :overtimeId")
    suspend fun markSynced(overtimeId: Int, syncedAt: Long)

    @Query("UPDATE overtime SET deleted = 1 WHERE overtime_id = :overtimeId")
    suspend fun delete(overtimeId: Int)

    @Query("SELECT * FROM overtime WHERE dirty = 1 AND deleted = 0")
    fun getDirty(): List<OvertimeEntity>
}
