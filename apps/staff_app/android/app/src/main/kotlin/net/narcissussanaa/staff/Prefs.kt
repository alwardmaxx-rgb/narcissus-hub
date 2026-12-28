package net.narcissussanaa.staff

import android.content.Context
import android.content.SharedPreferences

/** The phone's key for the notifications feed, and which items have already rung. */
class Prefs(context: Context) {
    private val p: SharedPreferences = context.applicationContext.getSharedPreferences("staff", Context.MODE_PRIVATE)

    var token: String?
        get() = p.getString("token", null)
        set(v) { p.edit().putString("token", v).apply() }

    var name: String?
        get() = p.getString("name", null)
        set(v) { p.edit().putString("name", v).apply() }

    var role: String?
        get() = p.getString("role", null)
        set(v) { p.edit().putString("role", v).apply() }

    /** False until the first check after signing in: what is already waiting then does not ring. */
    var baselined: Boolean
        get() = p.getBoolean("baselined", false)
        set(v) { p.edit().putBoolean("baselined", v).apply() }

    var batteryAsked: Boolean
        get() = p.getBoolean("battery_asked", false)
        set(v) { p.edit().putBoolean("battery_asked", v).apply() }

    var notificationsAsked: Boolean
        get() = p.getBoolean("notifications_asked", false)
        set(v) { p.edit().putBoolean("notifications_asked", v).apply() }

    var lastCheck: Long
        get() = p.getLong("last_check", 0)
        set(v) { p.edit().putLong("last_check", v).apply() }

    var lastError: String?
        get() = p.getString("last_error", null)
        set(v) { p.edit().putString("last_error", v).apply() }

    /** Keys like "order:12", newest last, capped so the list never grows without end. */
    var seen: List<String>
        get() = p.getString("seen", "")!!.split('\n').filter { it.isNotBlank() }
        set(v) { p.edit().putString("seen", v.takeLast(600).joinToString("\n")).apply() }

    fun signIn(token: String, name: String?, role: String?) {
        p.edit().putString("token", token).putString("name", name).putString("role", role)
            .putBoolean("baselined", false).putString("seen", "").remove("last_error").apply()
    }

    fun signOut() {
        p.edit().remove("token").remove("name").remove("role").remove("seen").remove("baselined").remove("last_error").apply()
    }
}
