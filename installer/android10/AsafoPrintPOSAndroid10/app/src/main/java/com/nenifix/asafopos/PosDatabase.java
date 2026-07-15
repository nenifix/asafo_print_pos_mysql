package com.nenifix.asafopos;

import android.content.ContentValues;
import android.content.Context;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.io.BufferedReader;
import java.io.InputStreamReader;
import java.nio.charset.StandardCharsets;
import java.security.MessageDigest;
import java.text.SimpleDateFormat;
import java.util.Date;
import java.util.Locale;

public final class PosDatabase extends SQLiteOpenHelper {
    private final Context context;

    public PosDatabase(Context context) {
        super(context, "asafo_pos_android10.sqlite", null, 1);
        this.context = context;
    }

    @Override public void onCreate(SQLiteDatabase db) {
        db.execSQL("CREATE TABLE users(id INTEGER PRIMARY KEY, username TEXT UNIQUE, display_name TEXT, password_hash TEXT, role TEXT, active INTEGER DEFAULT 1)");
        db.execSQL("CREATE TABLE materials(id INTEGER PRIMARY KEY, name TEXT, category TEXT, price REAL, unit TEXT, active INTEGER DEFAULT 1)");
        db.execSQL("CREATE TABLE products(id INTEGER PRIMARY KEY, name TEXT, price REAL, stock REAL DEFAULT 0, active INTEGER DEFAULT 1)");
        db.execSQL("CREATE TABLE clients(id INTEGER PRIMARY KEY AUTOINCREMENT, name TEXT, phone TEXT, email TEXT, birthday TEXT, created_at TEXT)");
        db.execSQL("CREATE TABLE sales(id INTEGER PRIMARY KEY AUTOINCREMENT, serial TEXT UNIQUE, client_id INTEGER, client_name TEXT, payment_method TEXT, payment_status TEXT, subtotal REAL, discount REAL, total REAL, lines_json TEXT, created_at TEXT, synced INTEGER DEFAULT 0)");
        db.execSQL("CREATE TABLE settings(key TEXT PRIMARY KEY, value TEXT)");
        addUser(db, "neni", "Neni (Developer/Owner)", "neni188", "developer");
        addUser(db, "asafo_admin", "Asafo Administrator", "AsafoAdmin@2026", "admin");
        addUser(db, "asafo_staff", "Asafo Sales Staff", "AsafoStaff@2026", "staff");
        importCatalog(db);
    }

    @Override public void onUpgrade(SQLiteDatabase db, int oldVersion, int newVersion) {}

    private void addUser(SQLiteDatabase db, String username, String name, String password, String role) {
        ContentValues v = new ContentValues();
        v.put("username", username); v.put("display_name", name); v.put("password_hash", sha256(password)); v.put("role", role);
        db.insertOrThrow("users", null, v);
    }

    private void importCatalog(SQLiteDatabase db) {
        try (BufferedReader reader = new BufferedReader(new InputStreamReader(context.getAssets().open("catalog.json"), StandardCharsets.UTF_8))) {
            StringBuilder text = new StringBuilder(); String line;
            while ((line = reader.readLine()) != null) text.append(line);
            JSONObject root = new JSONObject(text.toString());
            JSONArray materials = root.getJSONArray("materials");
            for (int i = 0; i < materials.length(); i++) {
                JSONObject item = materials.getJSONObject(i); ContentValues v = new ContentValues();
                v.put("id", item.getInt("id")); v.put("name", item.getString("name")); v.put("category", item.getString("category"));
                v.put("price", item.getDouble("price")); v.put("unit", item.optString("unit", "each")); v.put("active", item.optBoolean("is_active", true) ? 1 : 0);
                db.insertOrThrow("materials", null, v);
            }
            JSONArray products = root.getJSONArray("products");
            for (int i = 0; i < products.length(); i++) {
                JSONObject item = products.getJSONObject(i); ContentValues v = new ContentValues();
                v.put("id", item.getInt("id")); v.put("name", item.getString("name")); v.put("price", item.getDouble("price"));
                v.put("stock", item.optDouble("stock_quantity", 0)); v.put("active", item.optBoolean("is_active", true) ? 1 : 0);
                db.insertOrThrow("products", null, v);
            }
        } catch (Exception e) { throw new IllegalStateException("Could not import the Asafo catalog", e); }
    }

    public JSONObject login(String username, String password) throws JSONException {
        JSONObject out = new JSONObject();
        try (Cursor c = getReadableDatabase().rawQuery("SELECT id,username,display_name,role,password_hash FROM users WHERE username=? AND active=1", new String[]{username})) {
            if (!c.moveToFirst() || !sha256(password).equals(c.getString(4))) return out.put("ok", false).put("message", "Invalid username or password.");
            return out.put("ok", true).put("user", new JSONObject().put("id", c.getLong(0)).put("username", c.getString(1)).put("display_name", c.getString(2)).put("role", c.getString(3)));
        }
    }

    public JSONObject catalog() throws JSONException {
        JSONObject out = new JSONObject();
        String[] categories = {"paper","finish","foil","foil_extra","large_format","dtf","service"};
        for (String category : categories) out.put(category, queryRows("SELECT id,name,category,price,unit FROM materials WHERE active=1 AND category=? ORDER BY name", new String[]{category}));
        out.put("products", queryRows("SELECT id,name,price,stock FROM products WHERE active=1 ORDER BY name", null));
        return out;
    }

    public JSONArray allMaterials() throws JSONException {
        return queryRows("SELECT id,name,category,price,unit,active FROM materials ORDER BY category,name", null);
    }

    public JSONArray allProducts() throws JSONException {
        return queryRows("SELECT id,name,price,stock,active FROM products ORDER BY name", null);
    }

    public JSONObject saveMaterial(JSONObject item, boolean canManage) throws JSONException {
        if (!canManage) return new JSONObject().put("ok", false).put("message", "Only Developer or Admin can change prices.");
        String category = item.optString("category");
        if (!("paper,finish,foil,foil_extra,large_format,dtf,service").contains(category)) return new JSONObject().put("ok", false).put("message", "Invalid category.");
        ContentValues v = new ContentValues(); v.put("name", item.optString("name").trim()); v.put("category", category); v.put("price", Math.max(0, item.optDouble("price", 0))); v.put("unit", item.optString("unit", "each")); v.put("active", 1);
        SQLiteDatabase db = getWritableDatabase(); long id = item.optLong("id", 0);
        if (id > 0) db.update("materials", v, "id=?", new String[]{String.valueOf(id)}); else id = db.insertOrThrow("materials", null, v);
        return new JSONObject().put("ok", true).put("id", id);
    }

    public JSONObject deleteMaterial(long id, boolean isDeveloper) throws JSONException {
        if (!isDeveloper) return new JSONObject().put("ok", false).put("message", "Only Developer can delete materials.");
        getWritableDatabase().delete("materials", "id=?", new String[]{String.valueOf(id)});
        return new JSONObject().put("ok", true);
    }

    public JSONObject saveProduct(JSONObject item, boolean canManage) throws JSONException {
        if (!canManage) return new JSONObject().put("ok", false).put("message", "Only Developer or Admin can manage retail items.");
        ContentValues v = new ContentValues(); v.put("name", item.optString("name").trim()); v.put("price", Math.max(0, item.optDouble("price", 0))); v.put("stock", Math.max(0, item.optDouble("stock", 0))); v.put("active", 1);
        SQLiteDatabase db = getWritableDatabase(); long id = item.optLong("id", 0);
        if (id > 0) db.update("products", v, "id=?", new String[]{String.valueOf(id)}); else id = db.insertOrThrow("products", null, v);
        return new JSONObject().put("ok", true).put("id", id);
    }

    public JSONObject deleteProduct(long id, boolean isDeveloper) throws JSONException {
        if (!isDeveloper) return new JSONObject().put("ok", false).put("message", "Only Developer can delete retail items.");
        getWritableDatabase().delete("products", "id=?", new String[]{String.valueOf(id)});
        return new JSONObject().put("ok", true);
    }

    public JSONArray clients(String search) throws JSONException {
        String q = "%" + search + "%";
        return queryRows("SELECT id,name,phone,email,birthday,created_at FROM clients WHERE name LIKE ? OR phone LIKE ? ORDER BY name LIMIT 50", new String[]{q,q});
    }

    public JSONObject createClient(JSONObject client) throws JSONException {
        ContentValues v = new ContentValues(); v.put("name", client.optString("name").trim()); v.put("phone", client.optString("phone").trim()); v.put("email", client.optString("email").trim()); v.put("birthday", client.optString("birthday").trim()); v.put("created_at", now());
        long id = getWritableDatabase().insertOrThrow("clients", null, v);
        return new JSONObject().put("ok", true).put("id", id);
    }

    public JSONObject submitSale(JSONObject sale) throws JSONException {
        JSONArray lines = sale.optJSONArray("lines"); if (lines == null || lines.length() == 0) return new JSONObject().put("ok", false).put("message", "Add at least one priced item.");
        double subtotal = 0;
        for (int i = 0; i < lines.length(); i++) subtotal += lines.getJSONObject(i).optDouble("total", 0);
        if (subtotal <= 0) return new JSONObject().put("ok", false).put("message", "Sale total must be greater than zero.");
        double discount = Math.max(0, Math.min(subtotal, sale.optDouble("discount", 0))); String created = now();
        String serial = "AP-" + new SimpleDateFormat("yyyyMMdd-HHmmss", Locale.US).format(new Date()) + "-" + String.format(Locale.US, "%03d", (System.currentTimeMillis() % 1000));
        ContentValues v = new ContentValues(); v.put("serial", serial); if (sale.optLong("client_id", 0) > 0) v.put("client_id", sale.optLong("client_id"));
        v.put("client_name", sale.optString("client_name", "Walk-in client")); v.put("payment_method", sale.optString("payment_method", "cash")); v.put("payment_status", sale.optString("payment_status", "paid"));
        v.put("subtotal", round(subtotal)); v.put("discount", round(discount)); v.put("total", round(subtotal - discount)); v.put("lines_json", lines.toString()); v.put("created_at", created);
        long id = getWritableDatabase().insertOrThrow("sales", null, v);
        return new JSONObject().put("ok", true).put("sale", saleById(id));
    }

    public JSONArray orders() throws JSONException {
        return queryRows("SELECT id,serial,client_name,payment_method,payment_status,subtotal,discount,total,lines_json,created_at,synced FROM sales ORDER BY id DESC LIMIT 200", null);
    }

    public JSONObject saleById(long id) throws JSONException {
        JSONArray rows = queryRows("SELECT id,serial,client_name,payment_method,payment_status,subtotal,discount,total,lines_json,created_at,synced FROM sales WHERE id=?", new String[]{String.valueOf(id)});
        return rows.length() == 0 ? new JSONObject() : rows.getJSONObject(0);
    }

    public JSONObject analytics() throws JSONException {
        String today = new SimpleDateFormat("yyyy-MM-dd", Locale.US).format(new Date());
        JSONObject out = scalarStats("SELECT COUNT(*),COALESCE(SUM(total),0),COALESCE(AVG(total),0) FROM sales", null);
        JSONObject daily = scalarStats("SELECT COUNT(*),COALESCE(SUM(total),0),COALESCE(AVG(total),0) FROM sales WHERE substr(created_at,1,10)=?", new String[]{today});
        out.put("today_orders", daily.getInt("orders")).put("today_revenue", daily.getDouble("revenue"));
        try (Cursor c = getReadableDatabase().rawQuery("SELECT COUNT(*) FROM clients", null)) { c.moveToFirst(); out.put("clients", c.getInt(0)); }
        return out;
    }

    private JSONObject scalarStats(String sql, String[] args) throws JSONException {
        try (Cursor c = getReadableDatabase().rawQuery(sql, args)) { c.moveToFirst(); return new JSONObject().put("orders", c.getInt(0)).put("revenue", c.getDouble(1)).put("average", c.getDouble(2)); }
    }

    public String getSetting(String key, String fallback) {
        try (Cursor c = getReadableDatabase().rawQuery("SELECT value FROM settings WHERE key=?", new String[]{key})) { return c.moveToFirst() ? c.getString(0) : fallback; }
    }

    public void setSetting(String key, String value) {
        ContentValues v = new ContentValues(); v.put("key", key); v.put("value", value); getWritableDatabase().insertWithOnConflict("settings", null, v, SQLiteDatabase.CONFLICT_REPLACE);
    }

    public JSONArray unsyncedSales() throws JSONException { return queryRows("SELECT id,serial,client_name,payment_method,payment_status,subtotal,discount,total,lines_json,created_at FROM sales WHERE synced=0 ORDER BY id", null); }
    public void markAllSynced() { getWritableDatabase().execSQL("UPDATE sales SET synced=1 WHERE synced=0"); }

    private JSONArray queryRows(String sql, String[] args) throws JSONException {
        JSONArray rows = new JSONArray();
        try (Cursor c = getReadableDatabase().rawQuery(sql, args)) {
            while (c.moveToNext()) {
                JSONObject row = new JSONObject();
                for (int i = 0; i < c.getColumnCount(); i++) {
                    int type = c.getType(i); String key = c.getColumnName(i);
                    if (type == Cursor.FIELD_TYPE_NULL) row.put(key, JSONObject.NULL); else if (type == Cursor.FIELD_TYPE_INTEGER) row.put(key, c.getLong(i)); else if (type == Cursor.FIELD_TYPE_FLOAT) row.put(key, c.getDouble(i)); else row.put(key, c.getString(i));
                }
                rows.put(row);
            }
        }
        return rows;
    }

    private static String now() { return new SimpleDateFormat("yyyy-MM-dd HH:mm:ss", Locale.US).format(new Date()); }
    private static double round(double value) { return Math.round(value * 100.0) / 100.0; }
    private static String sha256(String value) {
        try { byte[] bytes = MessageDigest.getInstance("SHA-256").digest(value.getBytes(StandardCharsets.UTF_8)); StringBuilder out = new StringBuilder(); for (byte b : bytes) out.append(String.format(Locale.US, "%02x", b)); return out.toString(); }
        catch (Exception e) { throw new IllegalStateException(e); }
    }
}
