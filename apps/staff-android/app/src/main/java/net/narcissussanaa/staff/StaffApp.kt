package net.narcissussanaa.staff

import android.app.Application

class StaffApp : Application() {
    override fun onCreate() {
        super.onCreate()
        Notifier.createChannels(this)
    }
}
