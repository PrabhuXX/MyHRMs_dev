# Add project specific ProGuard rules here.
# By default, the flags in this file are appended to rules specified
# in the Android Gradle plugin configuration.

-keep class com.hrms.app.network.** { *; }
-keep class com.hrms.app.network.Employee { *; }
-keep class com.hrms.app.network.TokenResponse { *; }
-keep class com.hrms.app.network.EmployeeListResponse { *; }
-keep class com.hrms.app.network.EmployeeMeResponse { *; }
-keep class com.hrms.app.network.AttendanceListResponse { *; }
-keep class com.hrms.app.network.AttendanceRow { *; }
-keepnames class com.google.gson.** { *; }
