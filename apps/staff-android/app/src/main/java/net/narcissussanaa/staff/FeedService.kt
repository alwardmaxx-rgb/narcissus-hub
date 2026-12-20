package net.narcissussanaa.staff

import android.app.NotificationManager
import android.app.Service
import android.content.Context
import android.content.Intent
import android.content.pm.ServiceInfo
import android.os.Build
import android.os.Handler
import android.os.HandlerThread
import android.os.IBinder
import android.os.PowerManager
import org.json.JSONObject
import java.net.HttpURLConnection
import java.net.URL
import java.text.SimpleDateFormat
import java.util.Date
import java.util.Locale

/**
 * Checks the hotel system every 30 seconds while the employee is signed in, and rings for anything
 * new in their section. Runs as a foreground service (a quiet permanent notification) so Android
 * does not stop it, and keeps the CPU awake only for these short checks.
 */
class FeedService : Service() {
    companion object {
        const val INTERVAL_MS = 30_000L
        /** Broadcast to the open screen so it can refresh its list. */
        const val ACTION_NEW = "net.narcissussanaa.staff.NEW_ITEMS"
        private const val FG_ID = 1

        fun start(context: Context) {
            if (Prefs(context).token == null) return
            val i = Intent(context, FeedService::class.java)
            try {
                if (Build.VERSION.SDK_INT >= 26) context.startForegroundService(i) else context.startService(i)
            } catch (_: Exception) {
                // Android may refuse a start from the background; the app starts it again when opened.
            }
        }

        fun stop(context: Context) {
            context.stopService(Intent(context, FeedService::class.java))
        }
    }

    private lateinit var thread: HandlerThread
    private lateinit var handler: Handler
    private lateinit var prefs: Prefs
    private var wakeLock: PowerManager.WakeLock? = null
    @Volatile private var running = false

    override fun onBind(intent: Intent?): IBinder? = null

    override fun onCreate() {
        super.onCreate()
        prefs = Prefs(this)
        thread = HandlerThread("feed").apply { start() }
        handler = Handler(thread.looper)
        wakeLock = (getSystemService(POWER_SERVICE) as PowerManager)
            .newWakeLock(PowerManager.PARTIAL_WAKE_LOCK, "narcissus:feed").apply { setReferenceCounted(false) }
    }

    override fun onStartCommand(intent: Intent?, flags: Int, startId: Int): Int {
        val n = Notifier.service(this, "يستقبل التنبيهات…")
        if (Build.VERSION.SDK_INT >= 34) {
            startForeground(FG_ID, n, ServiceInfo.FOREGROUND_SERVICE_TYPE_SPECIAL_USE)
        } else {
            startForeground(FG_ID, n)
        }
        if (prefs.token == null) {
            stopSelf()
            return START_NOT_STICKY
        }
        if (!running) {
            running = true
            handler.post(loop)
        } else {
            // Asked to check now (e.g. the app was opened).
            handler.removeCallbacks(loop)
            handler.post(loop)
        }
        return START_STICKY
    }

    private val loop = object : Runnable {
        override fun run() {
            if (!running) return
            // Keep the CPU awake until the next check: without this the phone sleeps through the timer.
            wakeLock?.acquire(INTERVAL_MS + 15_000)
            check()
            if (running) handler.postDelayed(this, INTERVAL_MS)
        }
    }

    private fun check() {
        val token = prefs.token ?: run { stopSelf(); return }
        var conn: HttpURLConnection? = null
        try {
            conn = (URL(BuildConfig.BASE_URL + "/api/staff-app/feed").openConnection() as HttpURLConnection).apply {
                connectTimeout = 15_000
                readTimeout = 15_000
                setRequestProperty("Authorization", "Bearer $token")
                setRequestProperty("Accept", "application/json")
                setRequestProperty("User-Agent", "NarcissusStaff/${BuildConfig.VERSION_NAME} (feed)")
            }
            when (conn.responseCode) {
                200 -> handle(JSONObject(conn.inputStream.bufferedReader().use { it.readText() }))
                401 -> {
                    prefs.signOut()
                    Notifier.signedOutNotice(this)
                    running = false
                    stopSelf()
                }
                else -> offline("الخادم لا يستجيب (${conn.responseCode})")
            }
        } catch (_: Exception) {
            offline("لا يوجد اتصال بالإنترنت، نحاول مجدداً")
        } finally {
            conn?.disconnect()
        }
    }

    private fun handle(feed: JSONObject) {
        val items = feed.optJSONArray("items")
        val seen = prefs.seen.toMutableList()
        val seenSet = seen.toHashSet()
        val fresh = mutableListOf<JSONObject>()
        if (items != null) {
            for (i in 0 until items.length()) {
                val it = items.getJSONObject(i)
                val key = it.optString("key")
                if (key.isNotEmpty() && key !in seenSet) {
                    fresh.add(it)
                    seen.add(key)
                }
            }
        }
        if (prefs.baselined) {
            // Oldest first, at most 5 separate alerts per check.
            fresh.reversed().takeLast(5).forEach {
                Notifier.item(this, it.optString("type"), it.optString("key"), it.optString("title"), it.optString("body"), it.optString("url").ifBlank { null })
            }
            if (fresh.isNotEmpty()) sendBroadcast(Intent(ACTION_NEW).setPackage(packageName))
        }
        prefs.seen = seen
        prefs.baselined = true
        prefs.lastCheck = System.currentTimeMillis()
        prefs.lastError = null

        val waiting = items?.length() ?: 0
        val time = SimpleDateFormat("HH:mm", Locale.US).format(Date())
        updateOngoing(if (waiting > 0) "بانتظارك: $waiting · آخر فحص $time" else "لا جديد · آخر فحص $time")
    }

    private fun offline(message: String) {
        prefs.lastError = message
        updateOngoing(message)
    }

    private fun updateOngoing(text: String) {
        getSystemService(NotificationManager::class.java).notify(FG_ID, Notifier.service(this, text))
    }

    override fun onDestroy() {
        running = false
        handler.removeCallbacksAndMessages(null)
        thread.quitSafely()
        if (wakeLock?.isHeld == true) wakeLock?.release()
        super.onDestroy()
    }
}
