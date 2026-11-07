package com.ratco.checkin.Api;

import android.content.Context;
import android.content.SharedPreferences;


/**
 * Which hotel this phone works for: the code of the hotel, typed on the login screen the first time and kept in the phone.
 * It is asked again only after a long press (4 times) on the logo. The server is the same for every hotel (BuildConfig.GRMS_SERVER).
 */
public class HotelConfig {
    private static final String PREFS = "HotelConfig";
    // the address of the API (with a slash at the end): the app gives it when it starts (BuildConfig.GRMS_SERVER of the app)
    private static String serverAddress = "";

    public static void setServer(String address) {
        serverAddress = address == null ? "" : address;
    }

    public static boolean exists(Context c) {
        return !hotel(c).isEmpty();
    }

    // the address of the API with a slash at the end
    public static String server(Context c) {
        return serverAddress;
    }

    // the code of the hotel (sent as X-Hotel)
    public static String hotel(Context c) {
        return prefs(c).getString("hotel", "");
    }

    public static void save(Context c, String hotel) {
        prefs(c).edit().putString("hotel", hotel == null ? "" : hotel.trim().toLowerCase()).apply();
    }

    public static void clear(Context c) {
        prefs(c).edit().clear().apply();
    }

    private static SharedPreferences prefs(Context c) {
        return c.getApplicationContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
    }
}
