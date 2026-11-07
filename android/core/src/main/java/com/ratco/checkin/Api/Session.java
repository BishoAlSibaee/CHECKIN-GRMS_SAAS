package com.ratco.checkin.Api;

import android.content.Context;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.Volley;
import com.google.firebase.auth.FirebaseAuth;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.CoreApp;

import org.json.JSONObject;

/**
 * What the app does after the employee is logged in, before it touches anything else:
 *  1. asks the server for a Firebase token (the server decides what this employee may see) and signs in with it,
 *  2. takes the account of the smart home cloud / the lock account from the server (it is not in the app any more).
 */
public class Session {

    public static void prepare(Context context, boolean facility, RequestCallback callback) {
        RequestQueue queue = CoreApp.queue();
        String server = HotelConfig.server(context);
        String url = server + (facility ? "facilitys/firebaseToken" : "users/firebaseToken");
        queue.add(new GrmsRequest(Request.Method.POST, url, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if (!"success".equals(answer.optString("result"))) {
                    callback.onFail(answer.optString("error", "firebase token refused"));
                    return;
                }
                String hotelNode = answer.getString("hotel");
                FirebaseAuth.getInstance().signInWithCustomToken(answer.getString("token")).addOnCompleteListener(task -> {
                    if (!task.isSuccessful()) {
                        callback.onFail(task.getException() == null ? "firebase sign in failed" : task.getException().getMessage());
                        return;
                    }
                    // the node of the hotel in the database
                    CoreApp.MyProject.projectName = hotelNode;
                    if (facility) {
                        callback.onSuccess();
                    } else {
                        loadSmartAccount(queue, callback);
                    }
                });
            } catch (Exception e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString())));
    }

    private static void loadSmartAccount(RequestQueue queue, RequestCallback callback) {
        String url = CoreApp.MyProject.Url + "roomsManagement/getSmartHomeAccount";
        queue.add(new GrmsRequest(Request.Method.POST, url, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if ("success".equals(answer.optString("result"))) {
                    CoreApp.MyProject.TuyaUser = answer.optString("smart_user", "");
                    CoreApp.MyProject.TuyaPassword = answer.optString("smart_password", "");
                    // "no" is how the app says that the hotel has no Bluetooth locks
                    CoreApp.MyProject.LockUser = answer.isNull("lock_user") || answer.optString("lock_user").isEmpty() ? "no" : answer.getString("lock_user");
                    CoreApp.MyProject.LockPassword = answer.optString("lock_password", "");
                } else {
                    CoreApp.MyProject.TuyaUser = "";
                    CoreApp.MyProject.TuyaPassword = "";
                    CoreApp.MyProject.LockUser = "no";
                    CoreApp.MyProject.LockPassword = "";
                }
                callback.onSuccess();
            } catch (Exception e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString())));
    }

    public static void signOut() {
        FirebaseAuth.getInstance().signOut();
    }
}
