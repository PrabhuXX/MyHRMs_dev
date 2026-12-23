package com.hrms.app

import android.view.LayoutInflater
import android.view.ViewGroup
import android.widget.TextView
import androidx.recyclerview.widget.DiffUtil
import androidx.recyclerview.widget.ListAdapter
import androidx.recyclerview.widget.RecyclerView
import com.hrms.app.network.Employee

class EmployeeAdapter(
    private val onEmployeeClick: (Employee) -> Unit
) : ListAdapter<Employee, EmployeeAdapter.ViewHolder>(DIFF_CALLBACK) {

    companion object {
        private val DIFF_CALLBACK = object : DiffUtil.ItemCallback<Employee>() {
            override fun areItemsTheSame(oldItem: Employee, newItem: Employee): Boolean =
                oldItem.empid == newItem.empid

            override fun areContentsTheSame(oldItem: Employee, newItem: Employee): Boolean =
                oldItem == newItem
        }
    }

    inner class ViewHolder(itemView: android.view.View) : RecyclerView.ViewHolder(itemView) {
        val tvName: TextView = itemView.findViewById(R.id.tv_employee_name)
        val tvCode: TextView = itemView.findViewById(R.id.tv_employee_code)
        val tvStatus: TextView = itemView.findViewById(R.id.tv_employee_status)
    }

    override fun onCreateViewHolder(parent: ViewGroup, viewType: Int): ViewHolder {
        val view = LayoutInflater.from(parent.context)
            .inflate(R.layout.item_employee, parent, false)
        return ViewHolder(view)
    }

    override fun onBindViewHolder(holder: ViewHolder, position: Int) {
        val employee = getItem(position)
        holder.tvName.text = employee.Emp_Name ?: "--"
        holder.tvCode.text = (employee.Employprifix ?: "") + (employee.EmployeeNo?.toString() ?: "")
        holder.tvStatus.text = employee.Status ?: "Unknown"
        holder.itemView.setOnClickListener { onEmployeeClick(employee) }
    }
}
