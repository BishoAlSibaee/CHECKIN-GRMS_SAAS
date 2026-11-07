package com.ratco.checkin;

import android.app.Application;
import android.content.Intent;

import com.android.volley.RequestQueue;
import com.android.volley.toolbox.Volley;
import com.ratco.checkin.Api.KeptLogin;
import com.ratco.checkin.Api.Push;
import com.ratco.checkin.Api.Secure;
import com.ratco.checkin.Api.Session;
import com.ratco.checkin.Api.UiPrefs;
import com.ratco.checkin.Classes.Projects;
import com.ratco.checkin.Classes.User;

/**
 * What every app of the family shares: the employee that is logged in, his token, the hotel, one queue of requests, the end of a session.
 * Each app extends it (MyApp), gives its login screen (loginScreen) and the address of the server (HotelConfig.setServer).
 */
public class CoreApp extends Application {

    public static Application app;
    public static User My_USER;
    public static String Token;
    public static Projects MyProject;
    // the screen that opens when the session ends (set by the app)
    public static Class<?> loginScreen;
    // true while the app is going back to the login because the token is no good any more
    public static boolean sessionEnding = false;
    // what the app of the installer does when the session ends (it empties the log of the events)
    public static Runnable onSessionEnd;
    private static RequestQueue queue;

    @Override
    public void onCreate() {
        super.onCreate();
        app = this;
        UiPrefs.applySaved(this);
        Push.createChannel(this);
    }

    // one queue for the whole app
    public static synchronized RequestQueue queue() {
        if (queue == null) {
            queue = Volley.newRequestQueue(app);
        }
        return queue;
    }

    // The server refused the token (401): the employee is logged out, the login screen opens with a message.
    public static void sessionExpired() {
        if (sessionEnding || app == null || loginScreen == null) {
            return;
        }
        sessionEnding = true;
        Secure.prefs(app).edit().remove("user").apply();
        KeptLogin.clear(app);
        if (onSessionEnd != null) {
            onSessionEnd.run();
        }
        My_USER = null;
        Token = null;
        Session.signOut();
        Intent i = new Intent(app, loginScreen);
        i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TASK);
        i.putExtra("expired", true);
        app.startActivity(i);
    }

    public static String getResourceString(int id) {
        return app.getResources().getString(id);
    }
}
