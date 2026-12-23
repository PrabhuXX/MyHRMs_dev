package com.hrms.app

import android.content.Intent
import android.os.Bundle
import android.view.MenuItem
import android.widget.Button
import android.widget.ProgressBar
import android.widget.TextView
import android.widget.Toast
import androidx.appcompat.app.AppCompatActivity
import androidx.lifecycle.lifecycleScope
import androidx.recyclerview.widget.LinearLayoutManager
import com.hrms.app.db.entity.EmployeeEntity
import com.hrms.app.repository.Repository
import kotlinx.coroutines.launch

class MainActivity : AppCompatActivity() {
    private lateinit var tvGreeting: TextView
    private lateinit var pbLoading: ProgressBar
    private lateinit var btnRefresh: Button
    private lateinit var btnLogout: Button
    private lateinit var adapter: EmployeeAdapter
    private lateinit var recyclerView: androidx.recyclerview.widget.RecyclerView

    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        setContentView(R.layout.activity_main)

        tvGreeting = findViewById(R.id.tv_greeting)
        pbLoading = findViewById(R.id.pb_loading)
        btnRefresh = findViewById(R.id.btn_refresh)
        btnLogout = findViewById(R.id.btn_logout)
        recyclerView = findViewById(R.id.rv_employees)

        val role = AuthStore.getRole() ?: "user"
        tvGreeting.text = getString(R.string.welcome_role, role.capitalize())

        recyclerView.layoutManager = LinearLayoutManager(this)
        adapter = EmployeeAdapter(emptyList()) { emp ->
            Toast.makeText(this, "Selected: ${emp.empName}", Toast.LENGTH_SHORT).show()
        }
        recyclerView.adapter = adapter

        btnRefresh.setOnClickListener { loadEmployees() }
        btnLogout.setOnClickListener {
            AuthStore.clear()
            startActivity(Intent(this, LoginActivity::class.java))
            finish()
        }

        loadEmployees()
    }

    private fun loadEmployees() {
        pbLoading.visibility = android.view.View.VISIBLE
        lifecycleScope.launch {
            // Read from local Room DB first (offline-first)
            val employees = Repository.employeeDao.getAllSortedByName()
            adapter.submitList(employees.map { it.toNetworkEmployee() })
            pbLoading.visibility = android.view.View.GONE

            // Trigger background sync with server when online
            Repository.scheduleSync(applicationContext)
        }
    }

    override fun onOptionsItemSelected(item: MenuItem): Boolean {
        if (item.itemId == R.id.action_settings) {
            startActivity(Intent(this, SettingsActivity::class.java))
            return true
        }
        return super.onOptionsItemSelected(item)
    }

    override fun onCreateOptionsMenu(menu: android.view.Menu): Boolean {
        menuInflater.inflate(R.menu.main_menu, menu)
        return true
    }
}

private fun EmployeeEntity.toNetworkEmployee(): com.hrms.app.network.Employee {
    return com.hrms.app.network.Employee(
        empid = empid,
        Employprifix = prefix,
        EmployeeNo = employeeNo,
        Emp_Name = empName,
        Designation_id = designationId,
        PrincipalEmployers_id = principalEmployersId,
        Gender = gender,
        DOB = dob,
        Contact1 = contact1,
        Contact2 = contact2,
        Email = email,
        Address = address,
        Status = status
    )
}
