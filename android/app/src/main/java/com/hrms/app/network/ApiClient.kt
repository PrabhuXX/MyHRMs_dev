package com.hrms.app.network

import android.util.Log
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey
import okhttp3.Interceptor
import okhttp3.OkHttpClient
import okhttp3.Request
import okhttp3.Response
import retrofit2.Retrofit
import retrofit2.converter.gson.GsonConverterFactory
import java.util.concurrent.TimeUnit

object ApiClient {

    private const val TAG = "ApiClient"
    private const val DEFAULT_BASE_URL = "https://your-server.com/hrms/api/v1/"

    private val prefs: EncryptedSharedPreferences by lazy {
        val masterKey = MasterKey.Builder(com.hrms.app.App.instance)
            .setKeyScheme(MasterKey.KeyScheme.AES256-GCM)
            .build()
        EncryptedSharedPreferences.create(
            "hrms_secure_prefs",
            masterKey,
            com.hrms.app.App.instance,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES-GCM,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES-GCM
        )
    }

    private val authInterceptor = Interceptor { chain ->
        val original = chain.request()
        val token = prefs.getString("access_token", null)
        val builder = original.newBuilder()
        if (token != null && token.isNotEmpty()) {
            builder.addHeader("Authorization", "Bearer $token")
        }
        builder.addHeader("Accept", "application/json")
        builder.addHeader("Content-Type", "application/json")
        chain.proceed(builder.build())
    }

    private val okHttpClient = OkHttpClient.Builder()
        .addInterceptor(authInterceptor)
        .connectTimeout(30, TimeUnit.SECONDS)
        .readTimeout(30, TimeUnit.SECONDS)
        .build()

    private var retrofit: Retrofit? = null

    private fun baseUrl(): String {
        val url = prefs.getString("server_url", DEFAULT_BASE_URL) ?: DEFAULT_BASE_URL
        return if (url.endsWith("/")) url else url + "/"
    }

    private fun buildRetrofit(): Retrofit {
        return Retrofit.Builder()
            .baseUrl(baseUrl())
            .client(okHttpClient)
            .addConverterFactory(GsonConverterFactory.create())
            .build()
    }

    fun create(): ApiService {
        retrofit ?: buildRetrofit().also { retrofit = it }
        return retrofit!!.create(ApiService::class.java)
    }

    fun recreateWithNewBaseUrl() {
        val url = baseUrl()
        Log.d(TAG, "Recreating Retrofit with base URL: $url")
        retrofit = buildRetrofit()
    }
}
