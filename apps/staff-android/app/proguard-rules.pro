# The page calls these methods by name (window.NarcissusApp.*).
-keepclassmembers class net.narcissussanaa.staff.WebBridge {
    @android.webkit.JavascriptInterface <methods>;
}
-keepattributes JavascriptInterface
