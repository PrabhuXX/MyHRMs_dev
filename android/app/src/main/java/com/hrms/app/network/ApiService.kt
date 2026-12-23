package com.hrms.app.network

import retrofit2.Call
import retrofit2.http.Body
import retrofit2.http.DELETE
import retrofit2.http.GET
import retrofit2.http.Header
import retrofit2.http.POST
import retrofit2.http.PUT
import retrofit2.http.Path
import retrofit2.http.Query

data class TokenRequest(val loginId: String, val password: String)
data class TokenResponse(val accessToken: String, val tokenType: String, val expiresAt: String, val role: String)
data class ApiError(val code: String, val message: String)

interface ApiService {
    @POST("auth/token")
    fun login(@Body request: TokenRequest): retrofit2.Response<TokenResponse>

    @GET("employees/me")
    fun me(@Header("Authorization") authHeader: String): retrofit2.Response<EmployeeMeResponse>

    @GET("employees")
    fun employees(
        @Header("Authorization") authHeader: String,
        @Query("q") q: String?,
        @Query("limit") limit: Int?
    ): retrofit2.Response<EmployeeListResponse>

    @PUT("employees/{empid}")
    fun updateEmployee(
        @Header("Authorization") authHeader: String,
        @Path("empid") empid: Int,
        @Body employee: Employee
    ): retrofit2.Response<Employee>

    @POST("attendance")
    fun createAttendance(
        @Header("Authorization") authHeader: String,
        @Body attendance: AttendanceRow
    ): retrofit2.Response<AttendanceRow>

    @GET("attendance")
    fun attendance(
        @Header("Authorization") authHeader: String,
        @Query("empid") empid: Int?,
        @Query("from") from: String?,
        @Query("to") to: String?
    ): retrofit2.Response<AttendanceListResponse>

    @POST("overtime")
    fun createOvertime(
        @Header("Authorization") authHeader: String,
        @Body overtime: OvertimeRow
    ): retrofit2.Response<OvertimeRow>

    @GET("overtime")
    fun getOvertime(
        @Header("Authorization") authHeader: String,
        @Query("empid") empid: Int?
    ): retrofit2.Response<OvertimeListResponse>

    @POST("advances")
    fun createAdvance(
        @Header("Authorization") authHeader: String,
        @Body advance: AdvanceRow
    ): retrofit2.Response<AdvanceRow>

    @GET("advances")
    fun getAdvances(
        @Header("Authorization") authHeader: String,
        @Query("empid") empid: Int?
    ): retrofit2.Response<AdvanceListResponse>

    @DELETE("employees/{empid}")
    fun deleteEmployee(
        @Header("Authorization") authHeader: String,
        @Path("empid") empid: Int
    ): retrofit2.Response<Void>

    @DELETE("attendance/{id}")
    fun deleteAttendance(
        @Header("Authorization") authHeader: String,
        @Path("id") id: Int
    ): retrofit2.Response<Void>

    @DELETE("overtime/{id}")
    fun deleteOvertime(
        @Header("Authorization") authHeader: String,
        @Path("id") id: Int
    ): retrofit2.Response<Void>

    @DELETE("advances/{id}")
    fun deleteAdvance(
        @Header("Authorization") authHeader: String,
        @Path("id") id: Int
    ): retrofit2.Response<Void>
}

data class EmployeeMeResponse(val data: Employee?)
data class EmployeeListResponse(val data: List<Employee>, val page: PageInfo?)
data class Employee(
    val empid: Int?,
    val Employprifix: String?,
    val EmployeeNo: Int?,
    val Emp_Name: String?,
    val Designation_id: Int?,
    val PrincipalEmployers_id: Int?,
    val Gender: String?,
    val DOB: String?,
    val Contact1: String?,
    val Contact2: String?,
    val Email: String?,
    val Address: String?,
    val Status: String?
)
data class PageInfo(val limit: Int?, val offset: Int?)
data class AttendanceListResponse(val data: List<AttendanceRow>?)
data class AttendanceRow(
    val Attendance_id: Int?,
    val empid: Int?,
    val Status: String?,
    val OT_H: Int?,
    val OT_M: Int?,
    val Date: String?
)
data class OvertimeListResponse(val data: List<OvertimeRow>?)
data class OvertimeRow(
    val overtime_id: Int?,
    val empid: Int?,
    val hours: Int?,
    val minutes: Int?,
    val date: String?,
    val entry_date: String?,
    val entry_by: Int?
)
data class AdvanceListResponse(val data: List<AdvanceRow>?)
data class AdvanceRow(
    val advance_id: Int?,
    val empid: Int?,
    val amount: Double?,
    val note: String?,
    val date: String?,
    val entry_by: Int?
)
