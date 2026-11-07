package com.ratco.checkin.Api;

import android.content.Context;
import android.content.SharedPreferences;
import android.os.Handler;
import android.os.Looper;
import android.util.Log;

import com.android.volley.Request;
import com.android.volley.toolbox.Volley;
import com.google.firebase.auth.FirebaseAuth;
import com.ratco.checkin.Classes.LocalDataStore;
import com.ratco.checkin.Classes.PROJECT;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.MyApp;

import org.json.JSONObject;

import java.util.Map;

/**
 * What the control device does to be allowed to work on the server of the hotel:
 *  - it keeps its own tokens (encrypted): the token of the device and the refresh token the server gave it when it was added;
 *  - it renews them before they end (the refresh token is swapped for a new pair);
 *  - it signs in to the database with the token of the server (it must be renewed every hour, the rules look at the time in it);
 *  - it takes the account of the smart home cloud of the hotel from the server (it is not kept in the phone).
 */
public class DeviceSession {
    private static final String TAG = "deviceSession";
    // the token of a device lives 7 days: it is renewed when the pair is older than 3 days
    private static final long RENEW_AFTER_MS = 3L * 24 * 60 * 60 * 1000;
    private static final long FIREBASE_EVERY_MS = 45L * 60 * 1000;
    private static final Handler handler = new Handler(Looper.getMainLooper());
    private static boolean renewing = false;
    private static Runnable firebaseTimer;

    private static SharedPreferences prefs(Context c) {
        return Secure.prefs(c);
    }

    public static boolean isPaired(Context c) {
        return !prefs(c).getString("dev_token", "").isEmpty() && prefs(c).getInt("dev_id", 0) > 0;
    }

    public static int deviceId(Context c) {
        return prefs(c).getInt("dev_id", 0);
    }

    // the pair that the server gave when the device was added or renewed
    public static void savePair(Context c, int deviceId, JSONObject pair) {
        prefs(c).edit()
                .putInt("dev_id", deviceId)
                .putString("dev_token", pair.optString("token", pair.optString("device_token", "")))
                .putString("dev_refresh", pair.optString("refresh_token", ""))
                .putLong("dev_saved_at", System.currentTimeMillis())
                .apply();
        CoreApp.Token = prefs(c).getString("dev_token", "");
    }

    // a service or a receiver that starts alone: the token of the device and the node of the hotel in the database from what was saved
    public static void applySaved(Context c) {
        CoreApp.Token = prefs(c).getString("dev_token", "");
        String node = prefs(c).getString("dev_node", "");
        if (MyApp.My_PROJECT != null && !node.isEmpty()) {
            MyApp.My_PROJECT.projectName = node;
        }
    }

    public static String savedNode(Context c, String fallback) {
        String node = prefs(c).getString("dev_node", "");
        return node.isEmpty() ? fallback : node;
    }

    // an administrator logged in only to do one thing (set the device up, unlock the screen, remove the device): his login ends at once
    public static void endStaffSession(Context c, String staffToken) {
        String url = HotelConfig.server(c) + "users/logout";
        com.ratco.checkin.CoreApp.queue().add(new com.ratco.checkin.Api.GrmsRequest(Request.Method.POST, url, response -> {
        }, error -> {
        }) {
            @Override
            public Map<String, String> getHeaders() throws com.android.volley.AuthFailureError {
                Map<String, String> headers = super.getHeaders();
                headers.put("Authorization", "Bearer " + staffToken);
                return headers;
            }
        });
    }

    // the requests that follow carry the token of the device again
    public static void restoreDeviceToken(Context c) {
        CoreApp.Token = prefs(c).getString("dev_token", "");
    }

    public static void forget(Context c) {
        prefs(c).edit().remove("dev_id").remove("dev_token").remove("dev_refresh").remove("dev_saved_at").remove("dev_node").apply();
        CoreApp.Token = null;
        stopTimer();
        try {
            FirebaseAuth.getInstance().signOut();
        } catch (Exception ignored) {
        }
    }

    // The tokens are loaded; the pair is renewed when it is old; the database and the smart home account are ready; then the callback.
    public static void ensureReady(Context c, RequestCallback callback) {
        if (!isPaired(c)) {
            callback.onFail("this device is not set up");
            return;
        }
        CoreApp.Token = prefs(c).getString("dev_token", "");
        // the project of the app (the hotel) from what was saved
        if (MyApp.My_PROJECT == null) {
            LocalDataStore storage = MyApp.getLocalStorage() != null ? MyApp.getLocalStorage() : new LocalDataStore();
            MyApp.My_PROJECT = storage.getProject("project");
            MyApp.controlDeviceMe = storage.getControlDevice("controlDevice");
        }
        renewIfOld(c, () -> firebaseSignIn(c, new RequestCallback() {
            @Override
            public void onSuccess() {
                // a hotel without a smart home account still works (rooms and orders), only the devices are missing
                loadSmartAccount(new RequestCallback() {
                    @Override
                    public void onSuccess() {
                        callback.onSuccess();
                    }

                    @Override
                    public void onFail(String error) {
                        Log.d(TAG, "no smart account: " + error);
                        callback.onSuccess();
                    }
                });
            }

            @Override
            public void onFail(String error) {
                callback.onFail(error);
            }
        }));
    }

    private static void renewIfOld(Context c, Runnable next) {
        long savedAt = prefs(c).getLong("dev_saved_at", 0);
        boolean old = System.currentTimeMillis() - savedAt > RENEW_AFTER_MS;
        if (!old || renewing) {
            next.run();
            return;
        }
        renewing = true;
        final String refresh = prefs(c).getString("dev_refresh", "");
        final int id = deviceId(c);
        String url = HotelConfig.server(c) + "roomsManagement/refreshControlDeviceToken";
        com.ratco.checkin.CoreApp.queue().add(new com.ratco.checkin.Api.GrmsRequest(Request.Method.POST, url, response -> {
            renewing = false;
            try {
                JSONObject answer = new JSONObject(response);
                if ("success".equals(answer.optString("result"))) {
                    savePair(c, id, answer);
                }
            } catch (Exception e) {
                Log.d(TAG, "renew answer: " + e.getMessage());
            }
            next.run();
        }, error -> {
            renewing = false;
            // offline: the old pair still works; a refused refresh token (401) is handled by the request that follows
            Log.d(TAG, "renew failed: " + error);
            next.run();
        }) {
            @Override
            public Map<String, String> getHeaders() throws com.android.volley.AuthFailureError {
                Map<String, String> headers = super.getHeaders();
                headers.put("Authorization", "Bearer " + refresh);
                return headers;
            }

            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new java.util.HashMap<>();
                params.put("device_id", String.valueOf(id));
                return params;
            }
        });
    }

    // the token of the database (valid one hour, its rules look at the time inside it): it is renewed every 45 minutes
    public static void firebaseSignIn(Context c, RequestCallback callback) {
        String url = HotelConfig.server(c) + "roomsManagement/deviceFirebaseToken";
        com.ratco.checkin.CoreApp.queue().add(new com.ratco.checkin.Api.GrmsRequest(Request.Method.POST, url, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if (!"success".equals(answer.optString("result"))) {
                    callback.onFail(answer.optString("error", "firebase token refused"));
                    return;
                }
                final String node = answer.getString("hotel");
                FirebaseAuth.getInstance().signInWithCustomToken(answer.getString("token")).addOnCompleteListener(task -> {
                    if (!task.isSuccessful()) {
                        callback.onFail(task.getException() == null ? "firebase sign in failed" : task.getException().getMessage());
                        return;
                    }
                    // the node of the hotel in the database
                    prefs(c).edit().putString("dev_node", node).apply();
                    if (MyApp.My_PROJECT != null) {
                        MyApp.My_PROJECT.projectName = node;
                    }
                    startTimer(c);
                    callback.onSuccess();
                });
            } catch (Exception e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString())));
    }

    private static void startTimer(Context c) {
        if (firebaseTimer != null) {
            return;
        }
        final Context app = c.getApplicationContext();
        firebaseTimer = new Runnable() {
            @Override
            public void run() {
                firebaseSignIn(app, new RequestCallback() {
                    @Override
                    public void onSuccess() {
                    }

                    @Override
                    public void onFail(String error) {
                        Log.d(TAG, "database sign in failed: " + error);
                    }
                });
                handler.postDelayed(this, FIREBASE_EVERY_MS);
            }
        };
        handler.postDelayed(firebaseTimer, FIREBASE_EVERY_MS);
    }

    private static void stopTimer() {
        if (firebaseTimer != null) {
            handler.removeCallbacks(firebaseTimer);
            firebaseTimer = null;
        }
    }

    // the accounts of the smart home cloud (Tuya) and of the locks: from the server, kept in memory only
    public static void loadSmartAccount(RequestCallback callback) {
        PROJECT project = MyApp.My_PROJECT;
        String url = HotelConfig.server(MyApp.app) + "roomsManagement/getSmartHomeAccount";
        com.ratco.checkin.CoreApp.queue().add(new com.ratco.checkin.Api.GrmsRequest(Request.Method.POST, url, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if ("success".equals(answer.optString("result")) && project != null) {
                    project.TuyaUser = answer.optString("smart_user", "");
                    project.TuyaPassword = answer.optString("smart_password", "");
                    project.LockUser = answer.isNull("lock_user") ? "" : answer.optString("lock_user", "");
                    project.LockPassword = answer.isNull("lock_password") ? "" : answer.optString("lock_password", "");
                    callback.onSuccess();
                } else {
                    callback.onFail(answer.optString("error", "the smart home account of this hotel is not set up"));
                }
            } catch (Exception e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString())));
    }
}
