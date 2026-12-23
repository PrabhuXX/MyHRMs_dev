package com.hrms.app.db

import android.content.Context
import androidx.room.Database
import androidx.room.Room
import androidx.room.RoomDatabase
import androidx.room.migration.Migration
import androidx.sqlite.db.SupportSQLiteDatabase
import com.hrms.app.db.dao.EmployeeDao
import com.hrms.app.db.dao.AttendanceDao
import com.hrms.app.db.dao.OvertimeDao
import com.hrms.app.db.dao.AdvanceDao
import com.hrms.app.db.entity.EmployeeEntity
import com.hrms.app.db.entity.AttendanceEntity
import com.hrms.app.db.entity.OvertimeEntity
import com.hrms.app.db.entity.AdvanceEntity

@Database(
    entities = [
        EmployeeEntity::class,
        AttendanceEntity::class,
        OvertimeEntity::class,
        AdvanceEntity::class
    ],
    version = 2,
    exportSchema = false
)
abstract class AppDatabase : RoomDatabase() {
    abstract fun employeeDao(): EmployeeDao
    abstract fun attendanceDao(): AttendanceDao
    abstract fun overtimeDao(): OvertimeDao
    abstract fun advanceDao(): AdvanceDao

    companion object {
        @Volatile
        private var INSTANCE: AppDatabase? = null

        fun getDatabase(context: Context): AppDatabase {
            return INSTANCE ?: synchronized(this) {
                val instance = Room.databaseBuilder(
                    context.applicationContext,
                    AppDatabase::class.java,
                    "hrms_offline_db"
                )
                    .addMigrations(MIGRATION_1_2)
                    .fallbackToDestructiveMigration()
                    .build()
                INSTANCE = instance
                instance
            }
        }
    }

    private val MIGRATION_1_2 = object : Migration(1, 2) {
        override fun migrate(database: SupportSQLiteDatabase) {
            // No schema changes needed for v2; kept for future migrations
        }
    }
}
