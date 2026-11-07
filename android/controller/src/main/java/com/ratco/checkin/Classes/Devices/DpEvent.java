package com.ratco.checkin.Classes.Devices;

import android.util.Log;

import com.google.firebase.database.FirebaseDatabase;
import com.ratco.checkin.MyApp;

import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

/**
 * A device sometimes sends a report with every data point it has, without anybody touching it. A real event (a press, a door, a movement) carries only the
 * data point that changed. So a message is an event only when it holds exactly one data point; the others are ignored and the last ones are kept in the
 * database (ServerDevices/<this device>/ignoredDp) so they can be looked at.
 */
public final class DpEvent {
    private static final int RING = 50;
    private static int ringIndex = 0;
    private static long lastWrite = 0;

    private DpEvent() {
    }

    public static JSONObject parse(String dpStr) {
        try {
            return new JSONObject(dpStr);
        } catch (Exception e) {
            return null;
        }
    }

    // true when the message is one data point only
    public static boolean isSingleDp(String deviceName, String dpStr) {
        JSONObject msg = parse(dpStr);
        if (msg != null && msg.length() == 1) {
            return true;
        }
        ignored(deviceName, dpStr);
        return false;
    }

    public static void ignored(String deviceName, String dpStr) {
        Log.d("ignoredDp", deviceName + " " + dpStr);
        com.ratco.checkin.Classes.EventLog.system("Ignored message of " + deviceName + ": " + dpStr);
        long now = System.currentTimeMillis();
        if (now - lastWrite < 5000 || MyApp.My_PROJECT == null || MyApp.controlDeviceMe == null) {
            return;
        }
        lastWrite = now;
        try {
            Map<String, Object> row = new HashMap<>();
            row.put("device", deviceName);
            row.put("message", dpStr);
            row.put("time", now);
            FirebaseDatabase.getInstance().getReference(MyApp.My_PROJECT.projectName + "/ServerDevices/" + MyApp.controlDeviceMe.name + "/ignoredDp/" + (ringIndex++ % RING)).setValue(row);
        } catch (Exception e) {
            Log.d("ignoredDp", String.valueOf(e.getMessage()));
        }
    }
}
