package com.ratco.checkin.Classes;

import android.content.ContentValues;
import android.content.Context;
import android.content.SharedPreferences;
import android.database.Cursor;
import android.database.sqlite.SQLiteDatabase;
import android.database.sqlite.SQLiteOpenHelper;
import android.os.Handler;
import android.os.Looper;
import android.util.Log;

import com.ratco.checkin.CoreApp;

import java.util.ArrayList;
import java.util.List;
import java.util.concurrent.ExecutorService;
import java.util.concurrent.Executors;

/**
 * What happens in the rooms, kept on the control device (SQLite) so the work of the devices and the scenarios can be followed later:
 *  - device     : what a device did (a door opened, somebody came in, a device went offline...)
 *  - scenario   : the decisions of the scenarios (power, ac, presence) and their results
 *  - command    : what was sent to a device and what came back
 *  - system     : the app itself (start, errors, restarts, messages that were ignored)
 * The old rows are deleted after the days the user chose (7, 14 or 30) and the table never passes a maximum number of rows.
 */
public final class EventLog {

    public static final String DEVICE = "device";
    public static final String SCENARIO = "scenario";
    public static final String COMMAND = "command";
    public static final String SYSTEM = "system";

    private static final int MAX_ROWS = 2000000;
    private static final long CLEAN_EVERY_MS = 6L * 60 * 60 * 1000;

    public static final class Row {
        public long id;
        public long time;
        public int room;
        public String device = "";
        public String kind = "";
        public String category = "";
        public String scenario = "";
        public String message = "";
        public String result = "";
    }

    public static final class Filter {
        public int room = 0;
        public String kind = null;
        public String category = null;
        public String scenario = null;
        public boolean failedOnly = false;
        public long since = 0;
        public String text = null;
    }

    private static final ExecutorService io = Executors.newSingleThreadExecutor();
    private static final Handler main = new Handler(Looper.getMainLooper());
    private static Helper helper;
    private static Runnable listener;
    private static boolean notifyPending = false;
    private static String lastKey = "";
    private static long lastKeyTime = 0;

    private EventLog() {
    }

    private static final class Helper extends SQLiteOpenHelper {
        Helper(Context c) {
            super(c, "events.db", null, 1);
        }

        @Override
        public void onConfigure(SQLiteDatabase db) {
            db.enableWriteAheadLogging();
        }

        @Override
        public void onCreate(SQLiteDatabase db) {
            db.execSQL("CREATE TABLE events (id INTEGER PRIMARY KEY AUTOINCREMENT, time INTEGER NOT NULL, room INTEGER NOT NULL, device TEXT, kind TEXT, category TEXT, scenario TEXT, message TEXT, result TEXT)");
            db.execSQL("CREATE INDEX events_time ON events (time)");
            db.execSQL("CREATE INDEX events_room_time ON events (room, time)");
            db.execSQL("CREATE INDEX events_scenario_time ON events (scenario, time)");
            db.execSQL("CREATE INDEX events_kind_time ON events (kind, time)");
        }

        @Override
        public void onUpgrade(SQLiteDatabase db, int oldVersion, int newVersion) {
        }
    }

    private static synchronized Helper helper() {
        if (helper == null) {
            helper = new Helper(CoreApp.app);
        }
        return helper;
    }

    // ------------------------------------------------------------------ settings
    private static SharedPreferences prefs() {
        return CoreApp.app.getSharedPreferences("eventlog", Context.MODE_PRIVATE);
    }

    public static int keepDays() {
        return prefs().getInt("days", 14);
    }

    public static void setKeepDays(int days) {
        prefs().edit().putInt("days", days).apply();
        io.execute(EventLog::cleanup);
    }

    // the old rows are deleted at the start and every six hours
    public static void start() {
        io.execute(EventLog::cleanup);
        main.postDelayed(new Runnable() {
            @Override
            public void run() {
                io.execute(EventLog::cleanup);
                main.postDelayed(this, CLEAN_EVERY_MS);
            }
        }, CLEAN_EVERY_MS);
    }

    private static void cleanup() {
        try {
            SQLiteDatabase db = helper().getWritableDatabase();
            long cutoff = System.currentTimeMillis() - keepDays() * 24L * 60 * 60 * 1000;
            int old = db.delete("events", "time < ?", new String[]{String.valueOf(cutoff)});
            db.execSQL("DELETE FROM events WHERE id <= (SELECT MAX(id) FROM events) - " + MAX_ROWS);
            Log.d("eventLog", "cleanup: " + old + " old rows deleted");
        } catch (Exception e) {
            Log.d("eventLog", "cleanup failed " + e.getMessage());
        }
    }

    // ------------------------------------------------------------------ writing
    public static void device(int room, String device, String kind, String message) {
        add(room, device, kind, DEVICE, "", message, "");
    }

    // a device went offline or came back
    public static void connection(int room, String device, boolean online) {
        add(room, device, "connection", DEVICE, "", online ? "Online" : "Offline", online ? "ok" : "failed");
    }

    public static void scenario(String scenario, int room, String text) {
        Log.d(scenario + "Scenario" + room, text);
        // the separators of the old logs carry no information
        if (text == null || text.replaceAll("[^A-Za-z]", "").isEmpty()) {
            return;
        }
        String prefix = room + " ";
        String message = text.startsWith(prefix) ? text.substring(prefix.length()) : text;
        String l = message.toLowerCase();
        String result = "";
        if (l.contains("fail") || l.contains("error") || l.contains("giving up") || l.contains("still on")) {
            result = "failed";
        } else if (l.contains("sent") || l.contains("done") || l.contains("power is off")) {
            result = "ok";
        }
        add(room, "", "scenario", SCENARIO, scenario, message, result);
    }

    // a command that an app gave to a device (the kind is the kind of the device: power, lock, ac...)
    public static void command(int room, String device, String kind, String message, String result) {
        add(room, device, kind, COMMAND, "", message, result);
    }

    // a crash: written at once on this thread (the process ends right after), with the first lines of the stack
    public static void crash(Throwable e) {
        try {
            StringBuilder m = new StringBuilder("Crash: ").append(e.getClass().getSimpleName()).append(": ").append(e.getMessage());
            StackTraceElement[] st = e.getStackTrace();
            for (int i = 0; i < Math.min(3, st.length); i++) {
                m.append(" | at ").append(st[i].getClassName().replaceFirst("^.*\\.", "")).append('.').append(st[i].getMethodName()).append(':').append(st[i].getLineNumber());
            }
            ContentValues v = new ContentValues();
            v.put("time", System.currentTimeMillis());
            v.put("room", 0);
            v.put("device", "");
            v.put("kind", "system");
            v.put("category", SYSTEM);
            v.put("scenario", "");
            v.put("message", m.toString());
            v.put("result", "failed");
            helper().getWritableDatabase().insert("events", null, v);
        } catch (Throwable ignored) {
        }
    }

    public static void system(String message) {
        add(0, "", "system", SYSTEM, "", message, "");
    }

    private static void add(int room, String device, String kind, String category, String scenario, String message, String result) {
        long now = System.currentTimeMillis();
        String key = room + "|" + device + "|" + kind + "|" + category + "|" + scenario + "|" + message;
        synchronized (EventLog.class) {
            // the same thing twice in two seconds is written once (a device that repeats itself)
            if (key.equals(lastKey) && now - lastKeyTime < 2000) {
                return;
            }
            lastKey = key;
            lastKeyTime = now;
        }
        final ContentValues v = new ContentValues();
        v.put("time", now);
        v.put("room", room);
        v.put("device", device);
        v.put("kind", kind);
        v.put("category", category);
        v.put("scenario", scenario);
        v.put("message", message);
        v.put("result", result);
        final Row copy = new Row();
        copy.time = now;
        copy.room = room;
        copy.device = device;
        copy.kind = kind;
        copy.category = category;
        copy.scenario = scenario;
        copy.message = message;
        copy.result = result;
        io.execute(() -> {
            try {
                helper().getWritableDatabase().insert("events", null, v);
                RemoteMonitor.offer(copy);
                changed();
            } catch (Exception e) {
                Log.d("eventLog", "insert failed " + e.getMessage());
            }
        });
    }

    // ------------------------------------------------------------------ reading
    public static List<Row> query(Filter f, int limit) {
        List<Row> rows = new ArrayList<>();
        StringBuilder where = new StringBuilder("1=1");
        List<String> args = new ArrayList<>();
        if (f.room > 0) {
            where.append(" AND room = ?");
            args.add(String.valueOf(f.room));
        }
        if (f.kind != null) {
            where.append(" AND kind = ?");
            args.add(f.kind);
        }
        if (f.category != null) {
            where.append(" AND category = ?");
            args.add(f.category);
        }
        if (f.scenario != null) {
            where.append(" AND scenario = ?");
            args.add(f.scenario);
        }
        if (f.failedOnly) {
            where.append(" AND result = 'failed'");
        }
        if (f.since > 0) {
            where.append(" AND time >= ?");
            args.add(String.valueOf(f.since));
        }
        if (f.text != null && !f.text.isEmpty()) {
            where.append(" AND (message LIKE ? OR device LIKE ?)");
            args.add("%" + f.text + "%");
            args.add("%" + f.text + "%");
        }
        try (Cursor c = helper().getReadableDatabase().rawQuery("SELECT id,time,room,device,kind,category,scenario,message,result FROM events WHERE " + where + " ORDER BY time DESC, id DESC LIMIT " + limit, args.toArray(new String[0]))) {
            while (c.moveToNext()) {
                Row r = new Row();
                r.id = c.getLong(0);
                r.time = c.getLong(1);
                r.room = c.getInt(2);
                r.device = c.getString(3) == null ? "" : c.getString(3);
                r.kind = c.getString(4) == null ? "" : c.getString(4);
                r.category = c.getString(5) == null ? "" : c.getString(5);
                r.scenario = c.getString(6) == null ? "" : c.getString(6);
                r.message = c.getString(7) == null ? "" : c.getString(7);
                r.result = c.getString(8) == null ? "" : c.getString(8);
                rows.add(r);
            }
        } catch (Exception e) {
            Log.d("eventLog", "query failed " + e.getMessage());
        }
        return rows;
    }

    // the last time each device went offline
    public static java.util.Map<String, Long> lastOffline() {
        java.util.Map<String, Long> times = new java.util.HashMap<>();
        try (Cursor c = helper().getReadableDatabase().rawQuery("SELECT device, MAX(time) FROM events WHERE kind='connection' AND message='Offline' GROUP BY device", null)) {
            while (c.moveToNext()) {
                times.put(c.getString(0), c.getLong(1));
            }
        } catch (Exception e) {
            Log.d("eventLog", "lastOffline failed " + e.getMessage());
        }
        return times;
    }

    // the last low battery of every device that said one since the time
    public static List<Row> lowBatteries(long since) {
        List<Row> rows = new ArrayList<>();
        try (Cursor c = helper().getReadableDatabase().rawQuery("SELECT room, kind, message, MAX(time) FROM events WHERE category='device' AND message LIKE '%attery%' AND time >= ? GROUP BY room, kind ORDER BY MAX(time) DESC LIMIT 100", new String[]{String.valueOf(since)})) {
            while (c.moveToNext()) {
                Row r = new Row();
                r.room = c.getInt(0);
                r.kind = c.getString(1) == null ? "" : c.getString(1);
                r.message = c.getString(2) == null ? "" : c.getString(2);
                r.time = c.getLong(3);
                rows.add(r);
            }
        } catch (Exception e) {
            Log.d("eventLog", "lowBatteries failed " + e.getMessage());
        }
        return rows;
    }

    public static List<String> scenarios() {
        List<String> names = new ArrayList<>();
        try (Cursor c = helper().getReadableDatabase().rawQuery("SELECT DISTINCT scenario FROM events WHERE scenario <> '' ORDER BY scenario", null)) {
            while (c.moveToNext()) {
                names.add(c.getString(0));
            }
        } catch (Exception e) {
            Log.d("eventLog", "scenarios failed " + e.getMessage());
        }
        return names;
    }

    public static void clear() {
        io.execute(() -> {
            try {
                helper().getWritableDatabase().delete("events", null, null);
            } catch (Exception e) {
                Log.d("eventLog", "clear failed " + e.getMessage());
            }
            changed();
        });
    }

    // the screen is told that something was written (at most twice a second)
    public static void setListener(Runnable r) {
        listener = r;
    }

    private static void changed() {
        synchronized (EventLog.class) {
            if (notifyPending) {
                return;
            }
            notifyPending = true;
        }
        main.postDelayed(() -> {
            synchronized (EventLog.class) {
                notifyPending = false;
            }
            Runnable l = listener;
            if (l != null) {
                l.run();
            }
        }, 500);
    }
}
