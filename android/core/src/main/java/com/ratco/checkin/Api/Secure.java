package com.ratco.checkin.Api;

import android.content.Context;
import android.content.SharedPreferences;
import android.util.Log;

import androidx.security.crypto.EncryptedSharedPreferences;
import androidx.security.crypto.MasterKey;

/**
 * What the phone keeps about the employee (the login token, the rooms, the restaurant) is encrypted with a key of the Android Keystore,
 * so a copy of the files of the app (backup, a rooted phone) does not give the login of the employee.
 */
public class Secure {
    private static SharedPreferences prefs;

    public static synchronized SharedPreferences prefs(Context context) {
        if (prefs != null) {
            return prefs;
        }
        Context app = context.getApplicationContext();
        for (int attempt = 0; attempt < 2 && prefs == null; attempt++) {
            try {
                MasterKey key = new MasterKey.Builder(app).setKeyScheme(MasterKey.KeyScheme.AES256_GCM).build();
                prefs = EncryptedSharedPreferences.create(app, "secure_pref", key,
                        EncryptedSharedPreferences.PrefKeyEncryptionScheme.AES256_SIV,
                        EncryptedSharedPreferences.PrefValueEncryptionScheme.AES256_GCM);
            } catch (Exception e) {
                // the key of the keystore is lost (a restored phone...): start with an empty store, the employee logs in again
                Log.d("secure", "store reset: " + e.getMessage());
                app.deleteSharedPreferences("secure_pref");
            }
        }
        if (prefs == null) {
            // the keystore does not work on this phone at all: nothing is kept
            prefs = app.getSharedPreferences("memory_only", Context.MODE_PRIVATE);
            prefs.edit().clear().apply();
        }
        // the plain file of the old versions (it held the login token)
        app.deleteSharedPreferences("MyPref");
        return prefs;
    }
}
