package com.hrms.app

import android.content.Intent
import android.os.Bundle
import android.text.TextUtils
import android.util.Patterns
import android.widget.Button
import android.widget.EditText
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import retrofit2.Response

class SettingsActivity : AppCompatActivity() {
    private lateinit var etServerUrl: EditText
    private lateinit var tvStatus: TextView
    private lateinit var btnSave: Button
    private lateinit var btnTest: Button

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_settings)

        etServerUrl = findViewById(R.id.et_server_url)
        tvStatus = findViewById(R.id.tv_status)
        btnSave = findViewById(R.id.btn_save)
        btnTest = findViewById(R.id.btn_test)

        // Set up toolbar
        val toolbar = findViewById<androidx.appcompat.widget.Toolbar>(R.id.toolbar)
        setSupportActionBar(toolbar)
        supportActionBar?.setDisplayHomeAsUpEnabled(true)
        supportActionBar?.setTitle(getString(R.string.settings))

        // Load existing server URL
        val savedUrl = AuthStore.getServerUrl()
        if (savedUrl != null) {
            etServerUrl.setText(savedUrl)
        }

        btnSave.setOnClickListener {
            val url = etServerUrl.text.toString().trim()
            if (url.isEmpty()) {
                tvStatus.text = getString(R.string.err_server_url_required)
                tvStatus.visibility = android.view.View.VISIBLE
                return@setOnClickListener
            }
            if (!Patterns.WEB_URL.matcher(url).matches()) {
                tvStatus.text = getString(R.string.err_invalid_url)
                tvStatus.visibility = android.view.View.VISIBLE
                return@setOnClickListener
            }
            AuthStore.saveServerUrl(url)
            ApiClient.recreateWithNewBaseUrl()
            tvStatus.text = getString(R.string.msg_server_saved)
            tvStatus.setTextColor(android.graphics.Color.parseColor("#2E7D32"))
            tvStatus.visibility = android.view.View.VISIBLE
            Toast.makeText(this, R.string.msg_server_saved, Toast.LENGTH_SHORT).show()
        }

        btnTest.setOnClickListener {
            val url = etServerUrl.text.toString().trim()
            if (url.isEmpty()) {
                tvStatus.text = getString(R.string.err_server_url_required)
                tvStatus.visibility = android.view.View.VISIBLE
                return@setOnClickListener
            }
            tvStatus.text = getString(R.string.msg_testing)
            tvStatus.visibility = android.view.View.VISIBLE

            // Simple reachability check by calling the employees endpoint
            ApiClient.recreateWithNewBaseUrl()
            val token = AuthStore.getToken() ?: ""
            ApiClient.service.employees("Bearer $token", null, 1).enqueue(object : retrofit2.Callback<com.hrms.app.network.EmployeeListResponse> {
                override fun onResponse(call: retrofit2.Call<com.hrms.app.network.EmployeeListResponse>, response: Response<com.hrms.app.network.EmployeeListResponse>) {
                    if (response.isSuccessful) {
                        tvStatus.text = getString(R.string.msg_server_reachable)
                        tvStatus.setTextColor(android.graphics.Color.parseColor("#2E7D32"))
                    } else {
                        tvStatus.text = getString(R.string.msg_server_error, response.code())
                        tvStatus.setTextColor(android.graphics.Color.parseColor("#C62828"))
                    }
                    tvStatus.visibility = android.view.View.VISIBLE
                }

                override fun onFailure(call: retrofit2.Call<com.hrms.app.network.EmployeeListResponse>, t: Throwable) {
                    tvStatus.text = getString(R.string.msg_server_unreachable, t.message ?: "unknown")
                    tvStatus.setTextColor(android.graphics.Color.parseColor("#C62828"))
                    tvStatus.visibility = android.view.View.VISIBLE
                }
            })
        }
    }

    override fun onSupportNavigateUp(): Boolean {
        onBackPressed()
        return true
    }
}
