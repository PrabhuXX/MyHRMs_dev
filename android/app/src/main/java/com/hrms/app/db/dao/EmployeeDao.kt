package com.hrms.app.db.dao

import androidx.room.*
import com.hrms.app.db.entity.EmployeeEntity

@Dao
interface EmployeeDao {

    @Query("SELECT * FROM employees WHERE deleted = 0")
    fun getAll(): List<EmployeeEntity>

    @Query("SELECT * FROM employees WHERE empid = :empid AND deleted = 0")
    suspend fun getById(empid: Int): EmployeeEntity?

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insert(employee: EmployeeEntity)

    @Insert(onConflict = OnConflictStrategy.REPLACE)
    suspend fun insertAll(employees: List<EmployeeEntity>)

    @Query("UPDATE employees SET dirty = 1 WHERE empid = :empid")
    suspend fun markDirty(empid: Int)

    @Query("UPDATE employees SET dirty = 0, synced_at = :syncedAt WHERE empid = :empid")
    suspend fun markSynced(empid: Int, syncedAt: Long)

    @Query("UPDATE employees SET deleted = 1 WHERE empid = :empid")
    suspend fun delete(empid: Int)

    @Query("SELECT * FROM employees WHERE dirty = 1 AND deleted = 0")
    fun getDirty(): List<EmployeeEntity>

    @Query("SELECT * FROM employees WHERE deleted = 0 ORDER BY emp_name")
    fun getAllSortedByName(): List<EmployeeEntity>
}
