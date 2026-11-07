package com.ratco.checkin.Classes;

import android.util.Log;

import androidx.annotation.NonNull;

import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.ValueEventListener;

import java.util.Map;
import java.util.concurrent.ConcurrentHashMap;

/**
 * The commands that the apps give to the devices of a room (the reception, the guest...) are written in the database in Devices/<room>/<device>/<what>.
 * The app writes, just before the command, who it is in Devices/<room>/<device>/by = {src, at}; here that is read and the command is kept in the log with its source.
 * A command without a fresh "by" (an old app) is not written: it cannot be told from the answers of this device to the same value.
 */
public final class CommandLog {

    private static final long FRESH_MS = 20 * 1000L;
    private static final Map<String, Long> lastAt = new ConcurrentHashMap<>();

    private CommandLog() {
    }

    // called when a value of a command changes
    public static void seen(int unit, String deviceName, DataSnapshot snapshot) {
        try {
            Object v = snapshot.getValue();
            if (v == null) {
                return;
            }
            final String value = v.toString();
            // 3 and 4 are marks that the apps write before the real command
            if (value.equals("3") || value.equals("4")) {
                return;
            }
            DatabaseReference ref = snapshot.getRef();
            final String child = ref.getKey();
            final DatabaseReference node = ref.getParent();
            if (node == null || "by".equals(child)) {
                return;
            }
            node.child("by").addListenerForSingleValueEvent(new ValueEventListener() {
                @Override
                public void onDataChange(@NonNull DataSnapshot by) {
                    String src = by.child("src").getValue(String.class);
                    Long at = by.child("at").getValue(Long.class);
                    if (src == null || at == null) {
                        return;
                    }
                    if (Math.abs(RemoteMonitor.serverNow() - at) > FRESH_MS) {
                        return;
                    }
                    String key = node.toString();
                    Long before = lastAt.get(key);
                    if (before != null && before.equals(at)) {
                        return;
                    }
                    lastAt.put(key, at);
                    EventLog.command(unit, deviceName, kindOf(deviceName), describe(deviceName, child, value) + " — requested by " + src, "");
                }

                @Override
                public void onCancelled(@NonNull DatabaseError error) {
                    Log.d("commandLog", "by not readable " + error.getMessage());
                }
            });
        } catch (Exception e) {
            Log.d("commandLog", String.valueOf(e.getMessage()));
        }
    }

    static String kindOf(String deviceName) {
        String n = deviceName.toLowerCase();
        if (n.contains("lock")) {
            return "lock";
        }
        if (n.contains("power")) {
            return "power";
        }
        if (n.contains("curtain") || n.contains("shutter")) {
            return "curtain";
        }
        if (n.contains("service")) {
            return "service";
        }
        if (n.contains("switch")) {
            return "light";
        }
        if (n.contains("ac") || n.contains("thermostat") || n.contains("ir")) {
            return "ac";
        }
        return "other";
    }

    static String describe(String deviceName, String child, String value) {
        String n = deviceName.toLowerCase();
        if (n.contains("lock")) {
            return value.equals("1") ? "Unlock the door" : "Unlock the door for user " + value;
        }
        if (n.contains("power")) {
            switch (value) {
                case "0":
                    return "Power off";
                case "1":
                    return "Power by card";
                case "2":
                    return "Power on";
                default:
                    return "Power " + value;
            }
        }
        if (n.contains("curtain") || n.contains("shutter")) {
            return (n.contains("curtain") ? "Curtain " : "Shutter ") + (child.equals("1") || child.equals("2") ? "channel " + child + " = " : "") + value;
        }
        if (n.contains("switch")) {
            return "Switch " + child + (value.equals("1") ? " on" : (value.equals("2") ? " off" : " = " + value));
        }
        if (child.equals("power")) {
            return "AC " + (value.equals("1") ? "on" : (value.equals("2") ? "off" : value));
        }
        if (child.equals("temp")) {
            return "AC temperature " + value;
        }
        if (child.equals("fan")) {
            return "AC fan " + value;
        }
        return child + " = " + value;
    }
}
