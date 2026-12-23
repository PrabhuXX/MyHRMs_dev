package com.hrms.app

import android.app.Application
import com.hrms.app.repository.Repository

class App : Application() {
    companion object {
        lateinit var instance: App
            private set
    }

    override fun onCreate() {
        super.onCreate()
        instance = this
        AuthStore.init(this)
        Repository.init(applicationContext)
    }
}
