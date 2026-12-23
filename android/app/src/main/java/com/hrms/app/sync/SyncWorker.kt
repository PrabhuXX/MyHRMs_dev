package com.hrms.app.sync

import android.content.Context
import android.util.Log
import androidx.work.CoroutineWorker
import androidx.work.WorkerParameters
import com.hrms.app.repository.Repository
import com.hrms.app.network.ApiClient
import kotlinx.coroutines.CoroutineScope
import kotlinx.coroutines.Dispatchers
import kotlinx.coroutines.launch
import kotlinx.coroutines.withContext

class SyncWorker(context: Context, params: WorkerParameters) : CoroutineWorker(context, params) {

    private const val TAG = "SyncWorker"

    override suspend fun doWork(): Result {
        Log.d(TAG, "SyncWorker started")

        val serverUrl = com.hrms.app.AuthStore.getServerUrl()
        if (serverUrl == null || serverUrl.isBlank()) {
            Log.w(TAG, "No server URL configured — skipping sync")
            return Result.failure()
        }

        // Ensure Retrofit points at the saved server URL
        ApiClient.recreateWithNewBaseUrl()

        val token = com.hrms.app.AuthStore.getToken()
        if (token == null || token.isBlank()) {
            Log.w(TAG, "No auth token — skipping sync")
            return Result.failure()
        }

        return try {
            withContext(Dispatchers.Default) {
                Repository.pushDirtyRecords()
                Repository.pullRemoteRecords()
                Log.d(TAG, "Sync completed successfully")
                Result.success()
            }
        } catch (e: Exception) {
            Log.e(TAG, "Sync failed", e)
            Result.failure()
        }
    }
}
