package com.hrms.app

import android.content.Intent
import android.os.Bundle
import android.widget.Button
import android.widget.EditText
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import com.hrms.app.network.ApiClient
import com.hrms.app.network.TokenRequest
import com.hrms.app.network.TokenResponse
import com.hrms.app.repository.Repository
import kotlinx.coroutines.launch
import retrofit2.Response

class LoginActivity : AppCompatActivity() {
    private lateinit var etLoginId: EditText
    private lateinit var etPassword: EditText
    private lateinit var btnLogin: Button
    private lateinit var pbLoading: ProgressBar
    private lateinit var tvError: TextView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_login)

        Repository.init(applicationContext)
        ApiClient.create()

        etLoginId = findViewById(R.id.et_login_id)
        etPassword = findViewById(R.id.et_password)
        btnLogin = findViewById(R.id.btn_login)
        pbLoading = findViewById(R.id.pb_loading)
        tvError = findViewById(R.id.tv_error)

        if (AuthStore.isLoggedIn()) {
            goToMain()
        }

        btnLogin.setOnClickListener {
            tvError.visibility = android.view.View.GONE
            val loginId = etLoginId.text.toString().trim()
            val password = etPassword.text.toString()
            if (loginId.isEmpty() || password.isEmpty()) {
                tvError.text = getString(R.string.err_enter_credentials)
                tvError.visibility = android.view.View.VISIBLE
                return@setOnClickListener
            }
            setLoading(true)
            ApiClient.service.login(TokenRequest(loginId, password)).enqueue(object : retrofit2.Callback<TokenResponse> {
                override fun onResponse(call: retrofit2.Call<TokenResponse>, response: Response<TokenResponse>) {
                    setLoading(false)
                    if (response.isSuccessful && response.body() != null) {
                        val body = response.body!!
                        AuthStore.saveToken(body.accessToken, body.role, body.expiresAt)
                        ApiClient.recreateWithNewBaseUrl()
                        // Schedule initial sync of local DB with server
                        Repository.scheduleSync(applicationContext)
                        goToMain()
                    } else {
                        tvError.text = getString(R.string.err_invalid_credentials)
                        tvError.visibility = android.view.View.VISIBLE
                    }
                }

                override fun onFailure(call: retrofit2.Call<TokenResponse>, t: Throwable) {
                    setLoading(false)
                    tvError.text = getString(R.string.err_network, t.message ?: "unknown")
                    tvError.visibility = android.view.View.VISIBLE
                }
            })
        }
    }

    private fun setLoading(loading: Boolean) {
        pbLoading.visibility = if (loading) android.view.View.VISIBLE else android.view.View.GONE
        btnLogin.isEnabled = !loading
    }

    private fun goToMain() {
        startActivity(Intent(this, MainActivity::class.java))
        finish()
    }
}
