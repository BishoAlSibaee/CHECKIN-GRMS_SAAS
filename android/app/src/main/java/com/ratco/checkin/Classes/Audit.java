package com.ratco.checkin.Classes;

import android.util.Log;

import com.android.volley.Request;
import com.ratco.checkin.Api.GrmsRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.Api.Secure;
import com.ratco.checkin.App;
import com.ratco.checkin.CoreApp;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.HashMap;
import java.util.Iterator;
import java.util.Map;

/**
 * Tells the server what the installer did with the smart home SDK or the database (the server writes down by itself what goes through it): the action is a name like
 * device.add or scenario.remove, the target says on what. An entry that could not be sent (no network) is kept on the phone and sent with the next one.
 */
public class Audit {
    private static final String QUEUE = "audit_queue";
    private static boolean flushing = false;

    public static void report(String action, String target, Object... detail) {
        try {
            JSONObject entry = new JSONObject();
            entry.put("action", action);
            entry.put("target", target == null ? "" : target);
            JSONObject d = new JSONObject();
            for (int i = 0; i + 1 < detail.length; i += 2) {
                d.put(String.valueOf(detail[i]), String.valueOf(detail[i + 1]));
            }
            entry.put("detail", d);
            entry.put("hotel", HotelConfig.hotel(CoreApp.app));
            synchronized (Audit.class) {
                JSONArray queue = queue();
                queue.put(entry);
                Secure.prefs(CoreApp.app).edit().putString(QUEUE, queue.toString()).apply();
            }
            flush();
        } catch (Exception e) {
            Log.d("audit", "not written: " + e.getMessage());
        }
    }

    private static JSONArray queue() {
        try {
            return new JSONArray(Secure.prefs(CoreApp.app).getString(QUEUE, "[]"));
        } catch (Exception e) {
            return new JSONArray();
        }
    }

    // sends the oldest entry; when the server has it the next one goes
    public static synchronized void flush() {
        if (flushing || CoreApp.app == null || CoreApp.Token == null) {
            return;
        }
        JSONArray queue = queue();
        if (queue.length() == 0) {
            return;
        }
        final JSONObject entry = queue.optJSONObject(0);
        if (entry == null || !entry.optString("hotel").equals(HotelConfig.hotel(CoreApp.app))) {
            // what was done in another hotel is told only inside that hotel (the token is of one hotel): it waits
            return;
        }
        flushing = true;
        CoreApp.queue().add(new GrmsRequest(Request.Method.POST, HotelConfig.server(CoreApp.app) + "roomsManagement/installerAudit", response -> {
            synchronized (Audit.class) {
                flushing = false;
                JSONArray rest = new JSONArray();
                JSONArray now = queue();
                for (int i = 1; i < now.length(); i++) {
                    rest.put(now.opt(i));
                }
                Secure.prefs(CoreApp.app).edit().putString(QUEUE, rest.toString()).apply();
            }
            flush();
        }, error -> {
            flushing = false;
            // a refused entry (422) would block the others forever: it is dropped; a network problem keeps it
            if (error.networkResponse != null && error.networkResponse.statusCode == 422) {
                synchronized (Audit.class) {
                    JSONArray rest = new JSONArray();
                    JSONArray now = queue();
                    for (int i = 1; i < now.length(); i++) {
                        rest.put(now.opt(i));
                    }
                    Secure.prefs(CoreApp.app).edit().putString(QUEUE, rest.toString()).apply();
                }
            }
        }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("action", entry.optString("action"));
                params.put("target", entry.optString("target"));
                JSONObject d = entry.optJSONObject("detail");
                if (d != null) {
                    for (Iterator<String> it = d.keys(); it.hasNext(); ) {
                        String k = it.next();
                        params.put("detail[" + k + "]", d.optString(k));
                    }
                }
                return params;
            }
        });
    }
}
