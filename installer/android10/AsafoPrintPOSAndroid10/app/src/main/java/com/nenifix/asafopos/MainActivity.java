package com.nenifix.asafopos;

import android.app.Activity;
import android.content.Context;
import android.os.Bundle;
import android.print.PrintAttributes;
import android.print.PrintManager;
import android.webkit.JavascriptInterface;
import android.webkit.WebChromeClient;
import android.webkit.WebSettings;
import android.webkit.WebView;
import android.webkit.WebViewClient;

import org.json.JSONArray;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.io.OutputStream;
import java.net.HttpURLConnection;
import java.net.URL;
import java.nio.charset.StandardCharsets;

public final class MainActivity extends Activity {
    private WebView webView;
    private PosDatabase database;
    private JSONObject signedInUser;

    @Override protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        database = new PosDatabase(this);
        database.getWritableDatabase();
        webView = new WebView(this);
        WebSettings settings = webView.getSettings();
        settings.setJavaScriptEnabled(true); settings.setDomStorageEnabled(true); settings.setDatabaseEnabled(true);
        settings.setAllowFileAccess(true); settings.setAllowContentAccess(true); settings.setBuiltInZoomControls(false);
        webView.setWebViewClient(new WebViewClient()); webView.setWebChromeClient(new WebChromeClient());
        webView.addJavascriptInterface(new Bridge(), "AsafoNative");
        setContentView(webView); webView.loadUrl("file:///android_asset/index.html");
    }

    @Override public void onBackPressed() {
        if (webView.canGoBack()) webView.goBack(); else super.onBackPressed();
    }

    private boolean canManage() { String role = role(); return "developer".equals(role) || "admin".equals(role); }
    private String role() { return signedInUser == null ? "" : signedInUser.optString("role"); }
    private String ok(Object value) { return value == null ? "{}" : value.toString(); }
    private String response(boolean success, String message) {
        try { return new JSONObject().put("ok", success).put("message", message).toString(); }
        catch (Exception ignored) { return success ? "{\"ok\":true}" : "{\"ok\":false,\"message\":\"Operation failed.\"}"; }
    }
    private String error(Exception e) { return response(false, e.getMessage() == null ? "Operation failed." : e.getMessage()); }

    public final class Bridge {
        @JavascriptInterface public String login(String username, String password) {
            try { JSONObject result = database.login(username, password); if (result.optBoolean("ok")) signedInUser = result.getJSONObject("user"); return result.toString(); } catch (Exception e) { return error(e); }
        }
        @JavascriptInterface public String catalog() { try { return database.catalog().toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String currentUser() { return signedInUser == null ? "null" : signedInUser.toString(); }
        @JavascriptInterface public void logout() { signedInUser = null; }
        @JavascriptInterface public String searchClients(String search) { try { return database.clients(search == null ? "" : search).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String createClient(String json) { try { return database.createClient(new JSONObject(json)).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String submitSale(String json) { try { if (signedInUser == null) return "{\"ok\":false,\"message\":\"Please sign in.\"}"; return database.submitSale(new JSONObject(json)).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String orders() { try { return database.orders().toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String analytics() { try { return database.analytics().toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String materials() { try { return database.allMaterials().toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String products() { try { return database.allProducts().toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String saveMaterial(String json) { try { return database.saveMaterial(new JSONObject(json), canManage()).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String deleteMaterial(long id) { try { return database.deleteMaterial(id, "developer".equals(role())).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String saveProduct(String json) { try { return database.saveProduct(new JSONObject(json), canManage()).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String deleteProduct(long id) { try { return database.deleteProduct(id, "developer".equals(role())).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String cloudSettings() { try { return new JSONObject().put("enabled", "1".equals(database.getSetting("cloud_enabled", "0"))).put("endpoint", database.getSetting("cloud_endpoint", "https://api.nenifix.com/api/v1/pos/sync")).toString(); } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String saveCloudSettings(boolean enabled, String endpoint) { try { if (!"developer".equals(role())) return "{\"ok\":false,\"message\":\"Only Developer can change cloud settings.\"}"; if (endpoint == null || !endpoint.startsWith("https://")) return "{\"ok\":false,\"message\":\"Use a secure HTTPS endpoint.\"}"; database.setSetting("cloud_enabled", enabled ? "1" : "0"); database.setSetting("cloud_endpoint", endpoint); return "{\"ok\":true}"; } catch (Exception e) { return error(e); } }
        @JavascriptInterface public String syncNow() {
            try {
                if (!"1".equals(database.getSetting("cloud_enabled", "0"))) return "{\"ok\":false,\"message\":\"Cloud sync is turned off. The POS remains fully offline.\"}";
                JSONArray sales = database.unsyncedSales(); if (sales.length() == 0) return "{\"ok\":true,\"message\":\"Everything is already synced.\"}";
                URL url = new URL(database.getSetting("cloud_endpoint", "https://api.nenifix.com/api/v1/pos/sync")); HttpURLConnection connection = (HttpURLConnection) url.openConnection();
                connection.setRequestMethod("POST"); connection.setConnectTimeout(15000); connection.setReadTimeout(20000); connection.setDoOutput(true); connection.setRequestProperty("Content-Type", "application/json");
                JSONObject payload = new JSONObject().put("source", "asafo-pos-android").put("sales", sales);
                try (OutputStream out = connection.getOutputStream()) { out.write(payload.toString().getBytes(StandardCharsets.UTF_8)); }
                int status = connection.getResponseCode();
                if (status < 200 || status >= 300) { String message = "Cloud returned HTTP " + status + ". Offline records are safe and remain queued."; return new JSONObject().put("ok", false).put("message", message).toString(); }
                database.markAllSynced(); return new JSONObject().put("ok", true).put("message", sales.length() + " sale(s) synced.").toString();
            } catch (Exception e) { return response(false, "Cloud unavailable. Offline records are safe and remain queued."); }
        }
        @JavascriptInterface public void printReceipt() {
            runOnUiThread(() -> { PrintManager manager = (PrintManager) getSystemService(Context.PRINT_SERVICE); manager.print("Asafo POS Receipt", webView.createPrintDocumentAdapter("Asafo POS Receipt"), new PrintAttributes.Builder().build()); });
        }
    }
}
