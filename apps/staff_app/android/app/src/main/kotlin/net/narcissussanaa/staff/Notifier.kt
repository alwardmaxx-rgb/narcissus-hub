package net.narcissussanaa.staff

import android.app.Notification
import android.app.NotificationChannel
import android.app.NotificationManager
import android.app.PendingIntent
import android.content.ContentResolver
import android.content.Context
import android.content.Intent
import android.media.AudioAttributes
import android.net.Uri
import android.os.Build

/** One channel per kind of work, each with its own sound, so staff can tell them apart by ear. */
object Notifier {
    const val SERVICE = "service"
    const val ACCOUNT = "account"

    data class Kind(val channel: String, val label: String, val sound: Int)

    val KINDS = mapOf(
        "payment" to Kind("payment", "دفعات للمراجعة", R.raw.alert_payment),
        "order" to Kind("order", "طلبات المطعم", R.raw.alert_order),
        "request" to Kind("request", "طلبات الغرف", R.raw.alert_request),
        "task" to Kind("task", "مهام التنظيف والتجهيز", R.raw.alert_task),
        "booking" to Kind("booking", "حجوزات جديدة", R.raw.alert_booking),
    )

    fun createChannels(context: Context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) return
        val nm = context.getSystemService(NotificationManager::class.java)
        val attrs = AudioAttributes.Builder()
            .setUsage(AudioAttributes.USAGE_NOTIFICATION_EVENT)
            .setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION).build()
        KINDS.values.forEach { k ->
            nm.createNotificationChannel(NotificationChannel(k.channel, k.label, NotificationManager.IMPORTANCE_HIGH).apply {
                setSound(soundUri(context, k.sound), attrs)
                enableVibration(true)
                vibrationPattern = longArrayOf(0, 300, 150, 300)
                lockscreenVisibility = Notification.VISIBILITY_PUBLIC
            })
        }
        nm.createNotificationChannel(NotificationChannel(SERVICE, "التطبيق يعمل", NotificationManager.IMPORTANCE_MIN).apply {
            description = "إشعار ثابت يُبقي التنبيهات تعمل في الخلفية"
            setShowBadge(false)
        })
        nm.createNotificationChannel(NotificationChannel(ACCOUNT, "الحساب", NotificationManager.IMPORTANCE_DEFAULT))
    }

    private fun soundUri(context: Context, res: Int): Uri =
        Uri.parse(ContentResolver.SCHEME_ANDROID_RESOURCE + "://" + context.packageName + "/" + res)

    fun canPost(context: Context): Boolean =
        context.getSystemService(NotificationManager::class.java).areNotificationsEnabled()

    fun openIntent(context: Context, type: String?, requestCode: Int): PendingIntent {
        val i = Intent(context, MainActivity::class.java).apply {
            flags = Intent.FLAG_ACTIVITY_NEW_TASK or Intent.FLAG_ACTIVITY_SINGLE_TOP or Intent.FLAG_ACTIVITY_CLEAR_TOP
            if (type != null) putExtra(MainActivity.EXTRA_TYPE, type)
        }
        return PendingIntent.getActivity(context, requestCode, i, PendingIntent.FLAG_UPDATE_CURRENT or PendingIntent.FLAG_IMMUTABLE)
    }

    @Suppress("DEPRECATION")
    private fun builder(context: Context, channel: String): Notification.Builder =
        if (Build.VERSION.SDK_INT >= 26) Notification.Builder(context, channel) else Notification.Builder(context)

    /** A new order / request / payment. */
    fun item(context: Context, type: String, key: String, title: String, body: String) {
        if (!canPost(context)) return
        val kind = KINDS[type] ?: KINDS.getValue("request")
        val id = key.hashCode()
        @Suppress("DEPRECATION")
        val n = builder(context, kind.channel)
            .setSmallIcon(R.drawable.ic_stat)
            .setColor(0xFFB8924F.toInt())
            .setContentTitle(title)
            .setContentText(body)
            .setStyle(Notification.BigTextStyle().bigText(body))
            .setContentIntent(openIntent(context, type, id))
            .setAutoCancel(true)
            .setCategory(Notification.CATEGORY_MESSAGE)
            .setWhen(System.currentTimeMillis()).setShowWhen(true)
            .apply {
                if (Build.VERSION.SDK_INT < 26) {
                    setSound(soundUri(context, kind.sound))
                    setVibrate(longArrayOf(0, 300, 150, 300))
                    setPriority(Notification.PRIORITY_HIGH)
                }
            }
            .build()
        context.getSystemService(NotificationManager::class.java).notify(id, n)
    }

    /** Rings with the sound of the employee's own work. */
    fun test(context: Context, role: String?) {
        val type = when (role) {
            "المحاسب" -> "payment"
            "المطعم والكافيتريا" -> "order"
            "عامل نظافة", "مشرف التدبير" -> "task"
            "الاستقبال" -> "booking"
            else -> "request"
        }
        item(context, type, "test", "تجربة التنبيه", "هكذا يرن الجوال عند وصول جديد.")
    }

    /** After signing out, nothing about guests stays on the screen. */
    fun clear(context: Context) = context.getSystemService(NotificationManager::class.java).cancelAll()

    /** The quiet, permanent notification that keeps the checking alive. */
    fun service(context: Context, text: String): Notification =
        builder(context, SERVICE)
            .setSmallIcon(R.drawable.ic_stat)
            .setColor(0xFFB8924F.toInt())
            .setContentTitle("طاقم نارسس")
            .setContentText(text)
            .setContentIntent(openIntent(context, null, 1))
            .setOngoing(true)
            .setShowWhen(false)
            .build()

    fun signedOutNotice(context: Context) {
        if (!canPost(context)) return
        val n = builder(context, ACCOUNT)
            .setSmallIcon(R.drawable.ic_stat)
            .setContentTitle("طاقم نارسس: سجّل الدخول مرة أخرى")
            .setContentText("توقفت التنبيهات لأن حسابك خرج من هذا الجوال.")
            .setContentIntent(openIntent(context, null, 2))
            .setAutoCancel(true)
            .build()
        context.getSystemService(NotificationManager::class.java).notify(2, n)
    }
}
