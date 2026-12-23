package com.hrms.app.db.dao

import androidx.room.*
import com.hrms.app.db.entity.AdvanceEntity

@Dao
interface AdvanceDao {

    @Query("SELECT * FROM advances WHERE deleted = 0")
    fun getAll(): List<AdvanceEntity>

    @Query("SELECT * FROM advances WHERE advance_id = :advanceId AND deleted = 0")
    suspend fun getById(advanceId: Int): AdvanceEntity?

    @Query("SELECT * FROM advances WHERE empid = :empid AND deleted = 0 ORDER BY date DESC")
    suspend fun getByEmployee(empid: Int): List<AdvanceEntity>

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(advance: AdvanceEntity)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertAll(advances: List<AdvanceEntity>)

    @Query("UPDATE advances SET dirty = 1 WHERE advance_id = :advanceId")
    suspend fun markDirty(advanceId: Int)

    @Query("UPDATE advances SET dirty = 0, synced_at = :syncedAt WHERE advance_id = :advanceId")
    suspend fun markSynced(advanceId: Int, syncedAt: Long)

    @Query("UPDATE advances SET deleted = 1 WHERE advance_id = :advanceId")
    suspend fun delete(advanceId: Int)

    @Query("SELECT * FROM advances WHERE dirty = 1 AND deleted = 0")
    fun getDirty(): List<AdvanceEntity>
}
