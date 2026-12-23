package com.hrms.app.repository

import android.content.Context
import android.util.Log
import androidx.work.Data
import androidx.work.OneTimeWorkRequest
import androidx.work.WorkManager
import com.google.gson.Gson
import com.google.gson.reflect.TypeToken
import com.hrms.app.db.AppDatabase
import com.hrms.app.db.dao.AdvanceDao
import com.hrms.app.db.dao.AttendanceDao
import com.hrms.app.db.dao.EmployeeDao
import com.hrms.app.db.dao.OvertimeDao
import com.hrms.app.db.entity.AdvanceEntity
import com.hrms.app.db.entity.AttendanceEntity
import com.hrms.app.db.entity.EmployeeEntity
import com.hrms.app.db.entity.OvertimeEntity
import com.hrms.app.network.ApiClient
import com.hrms.app.network.ApiService
import com.hrms.app.network.TokenResponse
import kotlinx.coroutines.flow.Flow
import kotlinx.coroutines.flow.flow
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext
import java.lang.reflect.Type
import java.util.concurrent.TimeUnit

object Repository {

    private const val TAG = "Repository"

    private lateinit var appDatabase: AppDatabase
    private lateinit var apiService: ApiService
    private val gson = Gson()

    val employeeDao: EmployeeDao
        get() = appDatabase.employeeDao()

    val attendanceDao: AttendanceDao
        get() = appDatabase.attendanceDao()

    val overtimeDao: OvertimeDao
        get() = appDatabase.overtimeDao()

    val advanceDao: AdvanceDao
        get() = appDatabase.advanceDao()

    fun init(context: Context) {
        appDatabase = AppDatabase.getInstance(context.applicationContext)
        apiService = ApiClient.create()
    }

    // ---------- Employees ----------

    fun getEmployees(): Flow<List<EmployeeEntity>> = flow {
        emit(employeeDao.getAllSortedByName())
    }

    suspend fun getEmployeeById(empid: Int): EmployeeEntity? = employeeDao.getById(empid)

    suspend fun saveEmployee(employee: EmployeeEntity) = employeeDao.insert(employee)

    suspend fun saveEmployees(employees: List<EmployeeEntity>) = employeeDao.insertAll(employees)

    suspend fun markEmployeeDirty(empid: Int) = employeeDao.markDirty(empid)

    suspend fun markEmployeeSynced(empid: Int, syncedAt: Long) = employeeDao.markSynced(empid, syncedAt)

    suspend fun deleteEmployee(empid: Int) = employeeDao.delete(empid)

    // ---------- Attendance ----------

    fun getAttendance(): Flow<List<AttendanceEntity>> = flow {
        emit(attendanceDao.getAll())
    }

    suspend fun getAttendanceByEmployee(empid: Int): List<AttendanceEntity> = attendanceDao.getByEmployee(empid)

    suspend fun saveAttendance(attendance: AttendanceEntity) = attendanceDao.insert(attendance)

    suspend fun saveAttendanceAll(attendances: List<AttendanceEntity>) = attendanceDao.insertAll(attendances)

    suspend fun markAttendanceDirty(attendanceId: Int) = attendanceDao.markDirty(attendanceId)

    suspend fun markAttendanceSynced(attendanceId: Int, syncedAt: Long) = attendanceDao.markSynced(attendanceId, syncedAt)

    suspend fun deleteAttendance(attendanceId: Int) = attendanceDao.delete(attendanceId)

    // ---------- Overtime ----------

    fun getOvertime(): Flow<List<OvertimeEntity>> = flow {
        emit(overtimeDao.getAll())
    }

    suspend fun getOvertimeByEmployee(empid: Int): List<OvertimeEntity> = overtimeDao.getByEmployee(empid)

    suspend fun saveOvertime(overtime: OvertimeEntity) = overtimeDao.insert(overtime)

    suspend fun saveOvertimeAll(overtimes: List<OvertimeEntity>) = overtimeDao.insertAll(overtimes)

    suspend fun markOvertimeDirty(overtimeId: Int) = overtimeDao.markDirty(overtimeId)

    suspend fun markOvertimeSynced(overtimeId: Int, syncedAt: Long) = overtimeDao.markSynced(overtimeId, syncedAt)

    suspend fun deleteOvertime(overtimeId: Int) = overtimeDao.delete(overtimeId)

    // ---------- Advances ----------

    fun getAdvances(): Flow<List<AdvanceEntity>> = flow {
        emit(advanceDao.getAll())
    }

    suspend fun getAdvancesByEmployee(empid: Int): List<AdvanceEntity> = advanceDao.getByEmployee(empid)

    suspend fun saveAdvance(advance: AdvanceEntity) = advanceDao.insert(advance)

    suspend fun saveAdvancesAll(advances: List<AdvanceEntity>) = advanceDao.insertAll(advances)

    suspend fun markAdvanceDirty(advanceId: Int) = advanceDao.markDirty(advanceId)

    suspend fun markAdvanceSynced(advanceId: Int, syncedAt: Long) = advanceDao.markSynced(advanceId, syncedAt)

    suspend fun deleteAdvance(advanceId: Int) = advanceDao.delete(advanceId)

    // ---------- Sync ----------

    /** Push dirty local records to the server when online. */
    suspend fun pushDirtyRecords() {
        withContext(Dispatchers.Default) {
            val dirtyEmployees = employeeDao.getDirty()
            if (dirtyEmployees.isNotEmpty()) {
                Log.d(TAG, "Pushing ${dirtyEmployees.size} dirty employees")
                for (emp in dirtyEmployees) {
                    try {
                        val response = apiService.updateEmployee(emp.empid, emp).execute()
                        if (response.isSuccessful) {
                            employeeDao.markSynced(emp.empid, System.currentTimeMillis())
                        }
                    } catch (e: Exception) {
                        Log.e(TAG, "Failed to push employee ${emp.empid}", e)
                    }
                }
            }

            val dirtyAttendance = attendanceDao.getDirty()
            if (dirtyAttendance.isNotEmpty()) {
                Log.d(TAG, "Pushing ${dirtyAttendance.size} dirty attendance records")
                for (att in dirtyAttendance) {
                    try {
                        val response = apiService.createAttendance(att).execute()
                        if (response.isSuccessful) {
                            attendanceDao.markSynced(att.attendanceId ?: -1, System.currentTimeMillis())
                        }
                    } catch (e: Exception) {
                        Log.e(TAG, "Failed to push attendance ${att.attendanceId}", e)
                    }
                }
            }

            val dirtyOvertime = overtimeDao.getDirty()
            if (dirtyOvertime.isNotEmpty()) {
                Log.d(TAG, "Pushing ${dirtyOvertime.size} dirty overtime records")
                for (ot in dirtyOvertime) {
                    try {
                        val response = apiService.createOvertime(ot).execute()
                        if (response.isSuccessful) {
                            overtimeDao.markSynced(ot.overtimeId ?: -1, System.currentTimeMillis())
                        }
                    } catch (e: Exception) {
                        Log.e(TAG, "Failed to push overtime ${ot.overtimeId}", e)
                    }
                }
            }

            val dirtyAdvances = advanceDao.getDirty()
            if (dirtyAdvances.isNotEmpty()) {
                Log.d(TAG, "Pushing ${dirtyAdvances.size} dirty advance records")
                for (adv in dirtyAdvances) {
                    try {
                        val response = apiService.createAdvance(adv).execute()
                        if (response.isSuccessful) {
                            advanceDao.markSynced(adv.advanceId ?: -1, System.currentTimeMillis())
                        }
                    } catch (e: Exception) {
                        Log.e(TAG, "Failed to push advance ${adv.advanceId}", e)
                    }
                }
            }
        }
    }

    /** Pull latest records from server and merge into local DB. */
    suspend fun pullRemoteRecords() {
        withContext(Dispatchers.Default) {
            try {
                val empResponse = apiService.getEmployees().execute()
                if (empResponse.isSuccessful) {
                    empResponse.body()?.let { employees ->
                        saveEmployees(employees)
                        Log.d(TAG, "Pulled ${employees.size} employees")
                    }
                }

                val attResponse = apiService.getAttendance().execute()
                if (attResponse.isSuccessful) {
                    val list = parseJsonList(attResponse.body()?.toString() ?: "[]", AttendanceEntity::class.java)
                    saveAttendanceAll(list)
                    Log.d(TAG, "Pulled ${list.size} attendance records")
                }

                val otResponse = apiService.getOvertime().execute()
                if (otResponse.isSuccessful) {
                    val list = parseJsonList(otResponse.body()?.toString() ?: "[]", OvertimeEntity::class.java)
                    saveOvertimeAll(list)
                    Log.d(TAG, "Pulled ${list.size} overtime records")
                }

                val advResponse = apiService.getAdvances().execute()
                if (advResponse.isSuccessful) {
                    val list = parseJsonList(advResponse.body()?.toString() ?: "[]", AdvanceEntity::class.java)
                    saveAdvancesAll(list)
                    Log.d(TAG, "Pulled ${list.size} advance records")
                }
            } catch (e: Exception) {
                Log.e(TAG, "Failed to pull remote records", e)
            }
        }
    }

    private fun <T> parseJsonList(json: String, clazz: Class<T>): List<T> {
        val type: Type = object : TypeToken<List<T>>() {}.type
        return gson.fromJson(json, type) ?: emptyList()
    }

    fun scheduleSync(context: Context) {
        val request = OneTimeWorkRequest.Builder(SyncWorker::class.java)
            .setInitialDelay(2, TimeUnit.SECONDS)
            .build()
        WorkManager.getInstance(context).enqueue(request)
    }
}
