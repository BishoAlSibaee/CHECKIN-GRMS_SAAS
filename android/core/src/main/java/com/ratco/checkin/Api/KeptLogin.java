package com.ratco.checkin.Api;

import android.content.Context;
import android.content.SharedPreferences;

/**
 * The login of the installer kept on the device for one working shift, so that he does not write his name, password and code again each time he opens the app.
 * Only the tokens are kept (never the password), in the encrypted store, and only until the end of the shift: after that the login is asked again.
 * It is removed when he logs out and when the server refuses the token.
 */
public class KeptLogin {
    public static final long SHIFT_MS = 8L * 60 * 60 * 1000;
    private static final String UNTIL = "kept_until";
    private static final String TOKEN = "kept_token";
    private static final String INSTALLER = "kept_installer";

    /** installerToken: the session of the platform (null for an employee of a hotel). */
    public static void save(Context context, String hotelToken, String installerToken) {
        if (hotelToken == null || hotelToken.isEmpty()) {
            return;
        }
        Secure.prefs(context).edit()
                .putLong(UNTIL, System.currentTimeMillis() + SHIFT_MS)
                .putString(TOKEN, hotelToken)
                .putString(INSTALLER, installerToken == null ? "" : installerToken)
                .apply();
    }

    /** The token of the hotel while the shift lasts, else null (and what was kept is removed). */
    public static String hotelToken(Context context) {
        SharedPreferences p = Secure.prefs(context);
        String token = p.getString(TOKEN, null);
        if (token == null || p.getLong(UNTIL, 0) < System.currentTimeMillis()) {
            clear(context);
            return null;
        }
        return token;
    }

    /** The session of the platform that goes with it, or null. */
    public static String installerToken(Context context) {
        String t = Secure.prefs(context).getString(INSTALLER, "");
        return t == null || t.isEmpty() ? null : t;
    }

    public static void clear(Context context) {
        Secure.prefs(context).edit().remove(UNTIL).remove(TOKEN).remove(INSTALLER).apply();
    }
}
