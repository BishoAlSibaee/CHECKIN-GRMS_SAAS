package com.ratco.checkin.Classes;

import android.os.Handler;
import android.os.Looper;
import android.util.Log;

import androidx.annotation.NonNull;

import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.MyApp;

import java.util.HashMap;
import java.util.HashSet;
import java.util.Map;
import java.util.Set;

/**
 * The monitoring that the reception asks for (Monitoring in the database: the kinds of devices, the scenarios, the rooms and the minutes).
 * The events are always kept on the device; while the monitoring is on, the events it asks for are copied to EventLog in the database too, where the reception reads them.
 * When the minutes pass (counted on the time of the database server, so the clocks do not matter) the copy stops alone; the copies older than a day are deleted.
 */
public final class RemoteMonitor {

    private static final long KEEP_MS = 24L * 60 * 60 * 1000;
    private static final Handler main = new Handler(Looper.getMainLooper());
    private static boolean started = false;

    private static volatile boolean enabled = false;
    private static volatile long until = 0;
    private static volatile long offset = 0;
    private static volatile Set<String> kinds = new HashSet<>();
    private static volatile Set<String> scenarios = new HashSet<>();
    private static volatile Set<Integer> rooms = null;
    private static volatile boolean system = false;
    private static volatile Set<String> related = new HashSet<>();
    private static String node = "";
    private static boolean lastLogged = false;

    private RemoteMonitor() {
    }

    // the devices that take part in each scenario: asking for a scenario means asking for all of them
    private static Set<String> devicesOf(String scenario) {
        Set<String> k = new HashSet<>();
        switch (scenario) {
            case "power":
                k.add("door");
                k.add("motion");
                k.add("power");
                break;
            case "ac":
                k.add("door");
                k.add("motion");
                k.add("ac");
                break;
            case "presence":
                k.add("door");
                k.add("motion");
                break;
            default:
        }
        return k;
    }

    public static void start(String hotelNode) {
        if (started || hotelNode == null || hotelNode.isEmpty()) {
            return;
        }
        started = true;
        node = hotelNode;
        FirebaseDatabase db = FirebaseDatabase.getInstance();
        db.getReference(".info/serverTimeOffset").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                Long o = snapshot.getValue(Long.class);
                offset = o == null ? 0 : o;
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
            }
        });
        db.getReference(node + "/Monitoring").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot s) {
                apply(s);
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                Log.d("remoteMonitor", "config not readable " + error.getMessage());
            }
        });
        cleanup();
        main.postDelayed(new Runnable() {
            @Override
            public void run() {
                cleanup();
                main.postDelayed(this, 6L * 60 * 60 * 1000);
            }
        }, 6L * 60 * 60 * 1000);
    }

    private static void apply(DataSnapshot s) {
        boolean on = Boolean.TRUE.equals(s.child("enabled").getValue(Boolean.class));
        Long startedAt = s.child("startedAt").getValue(Long.class);
        Long minutes = s.child("minutes").getValue(Long.class);
        Set<String> k = new HashSet<>();
        for (DataSnapshot c : s.child("kinds").getChildren()) {
            if (Boolean.TRUE.equals(c.getValue(Boolean.class)) && c.getKey() != null) {
                k.add(c.getKey());
            }
        }
        Set<String> sc = new HashSet<>();
        for (DataSnapshot c : s.child("scenarios").getChildren()) {
            if (Boolean.TRUE.equals(c.getValue(Boolean.class)) && c.getKey() != null) {
                sc.add(c.getKey());
            }
        }
        Set<String> rel = new HashSet<>(k);
        for (String x : sc) {
            rel.addAll(devicesOf(x));
        }
        Set<Integer> r = null;
        String roomsText = s.child("rooms").getValue(String.class);
        if (roomsText != null && !roomsText.trim().isEmpty() && !roomsText.trim().equalsIgnoreCase("all")) {
            r = new HashSet<>();
            for (String part : roomsText.split("[,\\s]+")) {
                try {
                    r.add(Integer.parseInt(part.trim()));
                } catch (NumberFormatException ignored) {
                }
            }
        }
        kinds = k;
        scenarios = sc;
        related = rel;
        rooms = r;
        system = Boolean.TRUE.equals(s.child("system").getValue(Boolean.class));
        until = (startedAt == null || minutes == null) ? 0 : startedAt + minutes * 60L * 1000L;
        enabled = on && until > 0;
        Log.d("remoteMonitor", "monitoring " + (isOn() ? "on" : "off") + " kinds " + k + " scenarios " + sc + " rooms " + r);
        if (isOn() != lastLogged) {
            lastLogged = isOn();
            EventLog.system(isOn() ? "Monitoring is on (copying to the reception): " + k + " " + sc : "Monitoring is off");
        }
    }

    // now on the clock of the database server
    public static long serverNow() {
        return System.currentTimeMillis() + offset;
    }

    private static boolean isOn() {
        return enabled && System.currentTimeMillis() + offset < until;
    }

    private static boolean matches(EventLog.Row r) {
        if (r.category.equals(EventLog.SYSTEM)) {
            return system;
        }
        Set<Integer> wanted = rooms;
        if (wanted != null && !wanted.contains(r.room)) {
            return false;
        }
        if (r.category.equals(EventLog.SCENARIO)) {
            return scenarios.contains(r.scenario);
        }
        if (related.contains(r.kind)) {
            return true;
        }
        if (r.kind.equals("connection")) {
            // a device that went offline: it counts when its name says that it is one of the devices asked for
            String name = r.device.toLowerCase();
            for (String k : related) {
                if (name.contains(k.equals("light") ? "switch" : k)) {
                    return true;
                }
            }
        }
        return false;
    }

    // called for every event that is written to the log
    public static void offer(EventLog.Row r) {
        try {
            if (!started || !isOn() || !matches(r)) {
                return;
            }
            Map<String, Object> row = new HashMap<>();
            row.put("time", r.time + offset);
            row.put("room", r.room);
            row.put("device", r.device);
            row.put("kind", r.kind);
            row.put("category", r.category);
            row.put("scenario", r.scenario);
            row.put("message", r.message);
            row.put("result", r.result);
            FirebaseDatabase.getInstance().getReference(node + "/EventLog").push().setValue(row);
        } catch (Exception e) {
            Log.d("remoteMonitor", "copy failed " + e.getMessage());
        }
    }

    // the copies older than a day are deleted (a hundred at a time)
    private static void cleanup() {
        try {
            long cutoff = System.currentTimeMillis() + offset - KEEP_MS;
            DatabaseReference ref = FirebaseDatabase.getInstance().getReference(node + "/EventLog");
            ref.orderByChild("time").endAt(cutoff).limitToFirst(200).addListenerForSingleValueEvent(new ValueEventListener() {
                @Override
                public void onDataChange(@NonNull DataSnapshot snapshot) {
                    for (DataSnapshot c : snapshot.getChildren()) {
                        c.getRef().removeValue();
                    }
                }

                @Override
                public void onCancelled(@NonNull DatabaseError error) {
                }
            });
        } catch (Exception e) {
            Log.d("remoteMonitor", "cleanup failed " + e.getMessage());
        }
    }
}
