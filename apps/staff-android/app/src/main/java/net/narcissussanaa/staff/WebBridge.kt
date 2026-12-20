package net.narcissussanaa.staff

import android.net.Uri
import android.os.Build
import android.webkit.JavascriptInterface

/**
 * window.NarcissusApp in the hotel pages. Works only while the WebView shows the hotel's own site
 * (MainActivity refuses to load any other host), so no other page can reach these methods.
 */
class WebBridge(private val activity: MainActivity) {
    private val prefs = Prefs(activity)

    private fun trusted(): Boolean = activity.currentHost == Uri.parse(BuildConfig.BASE_URL).host

    @JavascriptInterface
    fun hasToken(): Boolean = prefs.token != null

    @JavascriptInterface
    fun deviceName(): String = "${Build.MANUFACTURER} ${Build.MODEL}".take(90)

    @JavascriptInterface
    fun setToken(token: String, name: String?, role: String?) {
        if (!trusted() || token.length < 20) return
        prefs.signIn(token, name, role)
        activity.runOnUiThread { activity.afterSignIn() }
    }

    @JavascriptInterface
    fun signedOut() {
        if (!trusted()) return
        activity.signOut()
    }

    @JavascriptInterface
    fun statusText(): String {
        if (prefs.token == null) return "التنبيهات متوقفة: سجّل الدخول ليعمل التطبيق."
        if (!Notifier.canPost(activity)) return "⚠️ الإشعارات مرفوضة على هذا الجوال. اضغط «إعدادات الإشعارات» واسمح بها."
        prefs.lastError?.let { return "⚠️ $it" }
        val ago = (System.currentTimeMillis() - prefs.lastCheck) / 1000
        return if (prefs.lastCheck == 0L) "✓ التنبيهات تعمل، يفحص التطبيق كل 30 ثانية."
        else "✓ التنبيهات تعمل، آخر فحص قبل ${ago.coerceAtLeast(1)} ثانية. يرن الجوال عند وصول جديد يخص قسمك."
    }

    @JavascriptInterface
    fun testNotification() {
        val type = when {
            prefs.role?.contains("المحاسب") == true -> "payment"
            prefs.role?.contains("المطعم") == true -> "order"
            else -> "request"
        }
        Notifier.item(activity, type, "test:" + System.currentTimeMillis(), "تجربة التنبيه", "هكذا يصلك التنبيه عند وصول جديد.", null)
    }

    @JavascriptInterface
    fun openNotificationSettings() = activity.runOnUiThread { activity.openNotificationSettings() }

    @JavascriptInterface
    fun batteryExempt(): Boolean = activity.isBatteryExempt()

    @JavascriptInterface
    fun askBatteryExemption() = activity.runOnUiThread { activity.askBatteryExemption() }

    @JavascriptInterface
    fun openInBrowser(url: String) = activity.runOnUiThread { activity.openExternal(url) }
}
