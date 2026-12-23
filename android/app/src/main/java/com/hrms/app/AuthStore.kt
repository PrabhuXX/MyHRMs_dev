package com.hrms.app

import android.content.Context
import android.content.SharedPreferences
import androidx.security.crypto.EncryptedSharedPreferences
import androidx.security.crypto.MasterKey

object AuthStore {
    private const val PREFS_NAME = "hrms_secure_prefs"
    private const val KEY_TOKEN = "access_token"
    private const val KEY_ROLE = "user_role"
    private const val KEY_EXPIRES = "expires_at"
    private const val KEY_SERVER_URL = "server_url"

    private val prefs: SharedPreferences by lazy {
        val masterKey = MasterKey.Builder(context)
            .setKeyScheme(MasterKey.KeyScheme.AES256-GCM)
            .build()
        EncryptedSharedPreferences.create(
            PREFS_NAME,
            masterKey,
            context,
            EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES-GCM,
            EncryptedSharedPreferences.PrefValueEncryptionScheme.AES-GCM
        )
    }

    private var context: Context = App.instance

    fun init(ctx: Context) { context = ctx.applicationContext }

    fun saveToken(token: String, role: String, expiresAt: String) {
        prefs.edit().putString(KEY_TOKEN, token).putString(KEY_ROLE, role).putString(KEY_EXPIRES, expiresAt).apply()
    }

    fun getToken(): String? = prefs.getString(KEY_TOKEN, null)
    fun getRole(): String? = prefs.getString(KEY_ROLE, null)
    fun clear() { prefs.edit().clear().apply() }

    fun isLoggedIn(): Boolean = getToken() != null

    fun saveServerUrl(url: String) {
        prefs.edit().putString(KEY_SERVER_URL, url).apply()
    }

    fun getServerUrl(): String? = prefs.getString(KEY_SERVER_URL, null)
}
