package net.narcissussanaa.staff

import android.Manifest
import android.annotation.SuppressLint
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.net.Uri
import android.os.Build
import android.os.PowerManager
import android.provider.Settings
import io.flutter.embedding.android.FlutterActivity
import io.flutter.embedding.engine.FlutterEngine
import io.flutter.plugin.common.MethodCall
import io.flutter.plugin.common.MethodChannel

/** Hosts the Flutter screens and answers lib/core/native.dart: the sign-in key and the phone's alerts. */
class MainActivity : FlutterActivity() {
    companion object {
        /** Kind of work the notification was about: payment, order, request, task, booking. */
        const val EXTRA_TYPE = "type"
        private const val REQ_NOTIFICATIONS = 11
    }

    private lateinit var prefs: Prefs
    private var channel: MethodChannel? = null

    private val newItems = object : BroadcastReceiver() {
        override fun onReceive(context: Context, intent: Intent) {
            channel?.invokeMethod("new", null)
        }
    }

    override fun configureFlutterEngine(flutterEngine: FlutterEngine) {
        super.configureFlutterEngine(flutterEngine)
        prefs = Prefs(this)
        channel = MethodChannel(flutterEngine.dartExecutor.binaryMessenger, "narcissus/staff").apply {
            setMethodCallHandler(::handle)
        }
    }

    private fun handle(call: MethodCall, result: MethodChannel.Result) {
        when (call.method) {
            "token" -> result.success(prefs.token)
            "signIn" -> {
                prefs.signIn(call.argument<String>("token")!!, call.argument("name"), call.argument("role"))
                FeedService.start(this)
                result.success(null)
            }
            "signOut" -> {
                prefs.signOut()
                FeedService.stop(this)
                Notifier.clear(this)
                result.success(null)
            }
            "device" -> result.success("${Build.MANUFACTURER} ${Build.MODEL} · Android ${Build.VERSION.RELEASE}".take(150))
            "openedFrom" -> {
                result.success(intent.getStringExtra(EXTRA_TYPE))
                intent.removeExtra(EXTRA_TYPE)
            }
            "status" -> result.success(
                mapOf(
                    "notifications" to Notifier.canPost(this),
                    "battery" to isBatteryExempt(),
                    "lastCheck" to prefs.lastCheck,
                    "lastError" to prefs.lastError,
                ),
            )
            "askNotifications" -> { askNotifications(); result.success(null) }
            "askBattery" -> { askBatteryExemption(); result.success(null) }
            "openSettings" -> { openNotificationSettings(); result.success(null) }
            "testSound" -> { Notifier.test(this, prefs.role); result.success(null) }
            else -> result.notImplemented()
        }
    }

    override fun onStart() {
        super.onStart()
        val filter = IntentFilter(FeedService.ACTION_NEW)
        if (Build.VERSION.SDK_INT >= 33) registerReceiver(newItems, filter, RECEIVER_NOT_EXPORTED)
        else @SuppressLint("UnspecifiedRegisterReceiverFlag") registerReceiver(newItems, filter)
        FeedService.start(this)
    }

    override fun onStop() {
        unregisterReceiver(newItems)
        super.onStop()
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        setIntent(intent)
        intent.getStringExtra(EXTRA_TYPE)?.let {
            channel?.invokeMethod("open", it)
            intent.removeExtra(EXTRA_TYPE)
        }
    }

    private fun askNotifications() {
        if (Notifier.canPost(this)) return askBatteryOnce()
        val permission = Manifest.permission.POST_NOTIFICATIONS
        // After two refusals, or when blocked in the settings, Android shows no question any more.
        if (Build.VERSION.SDK_INT < 33 || (prefs.notificationsAsked && !shouldShowRequestPermissionRationale(permission))) {
            return openNotificationSettings()
        }
        prefs.notificationsAsked = true
        requestPermissions(arrayOf(permission), REQ_NOTIFICATIONS)
    }

    override fun onRequestPermissionsResult(requestCode: Int, permissions: Array<out String>, grantResults: IntArray) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults)
        if (requestCode == REQ_NOTIFICATIONS && Notifier.canPost(this)) askBatteryOnce()
    }

    private fun askBatteryOnce() {
        if (prefs.batteryAsked) return
        prefs.batteryAsked = true
        askBatteryExemption()
    }

    private fun isBatteryExempt(): Boolean =
        (getSystemService(POWER_SERVICE) as PowerManager).isIgnoringBatteryOptimizations(packageName)

    @SuppressLint("BatteryLife")
    private fun askBatteryExemption() {
        if (isBatteryExempt()) return
        if (!open(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:$packageName")))) {
            open(Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS))
        }
    }

    private fun openNotificationSettings() {
        open(
            if (Build.VERSION.SDK_INT >= 26) Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, packageName)
            else Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:$packageName")),
        )
    }

    private fun open(intent: Intent): Boolean = try {
        startActivity(intent)
        true
    } catch (_: Exception) {
        false
    }
}
