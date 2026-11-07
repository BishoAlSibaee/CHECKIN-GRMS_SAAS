package com.ratco.checkin.Classes;

import android.content.Context;
import android.content.SharedPreferences;
import android.util.Log;

import androidx.annotation.NonNull;

import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.database.ServerValue;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.CoreApp;

import java.util.HashMap;
import java.util.Map;

/**
 * The commands that the reception gives to this device (ServerDevices/<this device>/command = {type, at, by}): restart the app, reload the devices, register the
 * listeners again, renew the smart home login, run the test of the events. A command is done once (its time is kept), only when it is fresh (two minutes),
 * and the answer is written in ServerDevices/<this device>/commandResult.
 */
public final class RemoteCommands {

    public interface Runner {
        // does the command and returns the text of the answer
        String run(String type);
    }

    private static final long FRESH_MS = 2 * 60 * 1000L;
    private static boolean started = false;

    private RemoteCommands() {
    }

    public static synchronized void start(String node, String deviceName, Runner runner) {
        if (started || node == null || node.isEmpty() || deviceName == null) {
            return;
        }
        started = true;
        final DatabaseReference base = FirebaseDatabase.getInstance().getReference(node + "/ServerDevices/" + deviceName);
        final SharedPreferences prefs = CoreApp.app.getSharedPreferences("remoteCommands", Context.MODE_PRIVATE);
        base.child("command").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot s) {
                String type = s.child("type").getValue(String.class);
                Long at = s.child("at").getValue(Long.class);
                String by = s.child("by").getValue(String.class);
                if (type == null || at == null) {
                    return;
                }
                if (prefs.getLong("lastAt", 0) == at || Math.abs(RemoteMonitor.serverNow() - at) > FRESH_MS) {
                    return;
                }
                prefs.edit().putLong("lastAt", at).apply();
                EventLog.system("Remote command " + type + " from " + (by == null ? "unknown" : by));
                String answer;
                try {
                    answer = runner.run(type);
                } catch (Exception e) {
                    answer = "failed: " + e.getMessage();
                }
                Map<String, Object> result = new HashMap<>();
                result.put("type", type);
                result.put("at", at);
                result.put("message", answer);
                result.put("doneAt", ServerValue.TIMESTAMP);
                base.child("commandResult").setValue(result);
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                Log.d("remoteCommands", "not readable " + error.getMessage());
            }
        });
    }
}
