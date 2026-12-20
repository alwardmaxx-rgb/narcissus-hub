package net.narcissussanaa.staff

import android.Manifest
import android.annotation.SuppressLint
import android.app.Activity
import android.content.ActivityNotFoundException
import android.content.BroadcastReceiver
import android.content.Context
import android.content.Intent
import android.content.IntentFilter
import android.graphics.Color
import android.net.Uri
import android.os.Build
import android.os.Bundle
import android.os.PowerManager
import android.provider.Settings
import android.view.Gravity
import android.view.View
import android.view.ViewGroup
import android.webkit.CookieManager
import android.webkit.ValueCallback
import android.webkit.WebChromeClient
import android.webkit.WebResourceError
import android.webkit.WebResourceRequest
import android.webkit.WebSettings
import android.webkit.WebView
import android.webkit.WebViewClient
import android.widget.Button
import android.widget.FrameLayout
import android.widget.LinearLayout
import android.widget.TextView
import androidx.swiperefreshlayout.widget.SwipeRefreshLayout
import kotlin.concurrent.thread

/** The hotel's staff pages in a full-screen WebView, plus the phone-side alerts. */
class MainActivity : Activity() {
    companion object {
        const val EXTRA_URL = "url"
        private const val REQ_FILE = 10
        private const val REQ_NOTIF = 11
    }

    private lateinit var web: WebView
    private lateinit var swipe: SwipeRefreshLayout
    private lateinit var offline: View
    private lateinit var prefs: Prefs
    private var fileCallback: ValueCallback<Array<Uri>>? = null
    private var pausedAt = 0L
    @Volatile var currentHost: String? = null

    private val base: Uri = Uri.parse(BuildConfig.BASE_URL)

    private val newItems = object : BroadcastReceiver() {
        override fun onReceive(context: Context, intent: Intent) {
            // A new order/request arrived while the screen is open: refresh the list (not while typing).
            web.evaluateJavascript("(function(){var a=document.activeElement;if(!(a&&/INPUT|SELECT|TEXTAREA/.test(a.tagName))&&!document.querySelector('details[open]'))location.reload();})()", null)
        }
    }

    @SuppressLint("SetJavaScriptEnabled")
    override fun onCreate(savedInstanceState: Bundle?) {
        super.onCreate(savedInstanceState)
        prefs = Prefs(this)

        web = WebView(this)
        swipe = SwipeRefreshLayout(this).apply {
            addView(web, ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.MATCH_PARENT)
            setColorSchemeColors(0xFFB8924F.toInt())
            setOnRefreshListener { web.reload() }
            setOnChildScrollUpCallback { _, _ -> web.scrollY > 0 }
        }
        offline = buildOfflineView()
        setContentView(FrameLayout(this).apply {
            setBackgroundColor(0xFFF7F5F0.toInt())
            addView(swipe)
            addView(offline)
        })

        CookieManager.getInstance().setAcceptCookie(true)
        web.settings.apply {
            javaScriptEnabled = true
            domStorageEnabled = true
            textZoom = 100
            cacheMode = WebSettings.LOAD_DEFAULT
            mediaPlaybackRequiresUserGesture = true
            allowFileAccess = false
            allowContentAccess = false
            userAgentString = "$userAgentString NarcissusStaff/${BuildConfig.VERSION_NAME}"
        }
        web.addJavascriptInterface(WebBridge(this), "NarcissusApp")
        web.webViewClient = Client()
        web.webChromeClient = Chrome()

        val start = intent.getStringExtra(EXTRA_URL)?.takeIf { isOurs(Uri.parse(it)) } ?: (BuildConfig.BASE_URL + "/app")
        if (savedInstanceState != null) web.restoreState(savedInstanceState) else web.loadUrl(start)

        if (prefs.token != null) {
            FeedService.start(this)
            askNotificationPermission()
        }
    }

    override fun onNewIntent(intent: Intent) {
        super.onNewIntent(intent)
        intent.getStringExtra(EXTRA_URL)?.let { if (isOurs(Uri.parse(it))) web.loadUrl(it) }
    }

    override fun onResume() {
        super.onResume()
        val filter = IntentFilter(FeedService.ACTION_NEW)
        if (Build.VERSION.SDK_INT >= 33) registerReceiver(newItems, filter, RECEIVER_NOT_EXPORTED) else registerReceiver(newItems, filter)
        // Coming back after a while: show the latest.
        if (pausedAt > 0 && System.currentTimeMillis() - pausedAt > 30_000 && intent.getStringExtra(EXTRA_URL) == null) web.reload()
        if (prefs.token != null) FeedService.start(this)
    }

    override fun onPause() {
        super.onPause()
        pausedAt = System.currentTimeMillis()
        try { unregisterReceiver(newItems) } catch (_: Exception) {}
        CookieManager.getInstance().flush()
    }

    override fun onSaveInstanceState(outState: Bundle) {
        super.onSaveInstanceState(outState)
        web.saveState(outState)
    }

    @Deprecated("Back gesture on older Android versions")
    override fun onBackPressed() {
        if (web.canGoBack()) web.goBack() else @Suppress("DEPRECATION") super.onBackPressed()
    }

    private fun isOurs(uri: Uri): Boolean = uri.host == base.host && (uri.scheme == "https" || uri.scheme == base.scheme)

    // ---- sign in / out ------------------------------------------------------------------------

    fun afterSignIn() {
        FeedService.start(this)
        askNotificationPermission()
        if (!prefs.batteryAsked && !isBatteryExempt()) {
            prefs.batteryAsked = true
            askBatteryExemption()
        }
    }

    fun signOut() {
        val token = prefs.token
        prefs.signOut()
        FeedService.stop(this)
        if (token != null) thread {
            try {
                (java.net.URL(BuildConfig.BASE_URL + "/api/staff-app/logout").openConnection() as java.net.HttpURLConnection).run {
                    requestMethod = "POST"
                    connectTimeout = 10_000
                    readTimeout = 10_000
                    setRequestProperty("Authorization", "Bearer $token")
                    setRequestProperty("Accept", "application/json")
                    responseCode
                    disconnect()
                }
            } catch (_: Exception) {}
        }
    }

    private fun askNotificationPermission() {
        if (Build.VERSION.SDK_INT >= 33 && checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != android.content.pm.PackageManager.PERMISSION_GRANTED) {
            requestPermissions(arrayOf(Manifest.permission.POST_NOTIFICATIONS), REQ_NOTIF)
        }
    }

    fun isBatteryExempt(): Boolean =
        Build.VERSION.SDK_INT < 23 || (getSystemService(POWER_SERVICE) as PowerManager).isIgnoringBatteryOptimizations(packageName)

    @SuppressLint("BatteryLife")
    fun askBatteryExemption() {
        if (Build.VERSION.SDK_INT < 23 || isBatteryExempt()) return
        try {
            startActivity(Intent(Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS, Uri.parse("package:$packageName")))
        } catch (_: ActivityNotFoundException) {
            try { startActivity(Intent(Settings.ACTION_IGNORE_BATTERY_OPTIMIZATION_SETTINGS)) } catch (_: Exception) {}
        }
    }

    fun openNotificationSettings() {
        val i = if (Build.VERSION.SDK_INT >= 26) Intent(Settings.ACTION_APP_NOTIFICATION_SETTINGS).putExtra(Settings.EXTRA_APP_PACKAGE, packageName)
        else Intent(Settings.ACTION_APPLICATION_DETAILS_SETTINGS, Uri.parse("package:$packageName"))
        try { startActivity(i) } catch (_: Exception) {}
    }

    fun openExternal(url: String) {
        try { startActivity(Intent(Intent.ACTION_VIEW, Uri.parse(url))) } catch (_: Exception) {}
    }

    // ---- web view -----------------------------------------------------------------------------

    private inner class Client : WebViewClient() {
        override fun shouldOverrideUrlLoading(view: WebView, request: WebResourceRequest): Boolean {
            val uri = request.url
            if (isOurs(uri)) return false
            // Phone numbers, WhatsApp, maps and other sites open outside the app.
            openExternal(uri.toString())
            return true
        }

        override fun onPageStarted(view: WebView, url: String, favicon: android.graphics.Bitmap?) {
            currentHost = Uri.parse(url).host
            offline.visibility = View.GONE
        }

        override fun onPageFinished(view: WebView, url: String) {
            currentHost = Uri.parse(url).host
            swipe.isRefreshing = false
            CookieManager.getInstance().flush()
        }

        override fun onReceivedError(view: WebView, request: WebResourceRequest, error: WebResourceError) {
            if (request.isForMainFrame) {
                swipe.isRefreshing = false
                offline.visibility = View.VISIBLE
            }
        }
    }

    private inner class Chrome : WebChromeClient() {
        override fun onShowFileChooser(view: WebView, callback: ValueCallback<Array<Uri>>, params: FileChooserParams): Boolean {
            fileCallback?.onReceiveValue(null)
            fileCallback = callback
            return try {
                @Suppress("DEPRECATION")
                startActivityForResult(params.createIntent(), REQ_FILE)
                true
            } catch (_: ActivityNotFoundException) {
                fileCallback = null
                false
            }
        }
    }

    @Deprecated("File chooser result")
    override fun onActivityResult(requestCode: Int, resultCode: Int, data: Intent?) {
        @Suppress("DEPRECATION")
        super.onActivityResult(requestCode, resultCode, data)
        if (requestCode == REQ_FILE) {
            fileCallback?.onReceiveValue(WebChromeClient.FileChooserParams.parseResult(resultCode, data))
            fileCallback = null
        }
    }

    private fun buildOfflineView(): View = LinearLayout(this).apply {
        orientation = LinearLayout.VERTICAL
        gravity = Gravity.CENTER
        setBackgroundColor(0xFFF7F5F0.toInt())
        visibility = View.GONE
        setPadding(60, 60, 60, 60)
        isClickable = true
        addView(TextView(context).apply {
            text = "📶\nلا يوجد اتصال بالإنترنت"
            textSize = 20f
            gravity = Gravity.CENTER
            setTextColor(0xFF1D1F1F.toInt())
        })
        addView(TextView(context).apply {
            text = "تأكد من الشبكة ثم أعد المحاولة. التنبيهات تعود تلقائياً عند رجوع الاتصال."
            textSize = 14f
            gravity = Gravity.CENTER
            setTextColor(0xFF6B6F70.toInt())
            setPadding(0, 20, 0, 40)
        })
        addView(Button(context).apply {
            text = "إعادة المحاولة"
            setTextColor(Color.WHITE)
            setBackgroundColor(0xFFB8924F.toInt())
            setOnClickListener {
                offline.visibility = View.GONE
                web.reload()
            }
        })
    }
}
