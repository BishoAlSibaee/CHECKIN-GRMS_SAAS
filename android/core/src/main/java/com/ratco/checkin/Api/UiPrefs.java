package com.ratco.checkin.Api;

import android.app.Activity;
import android.content.Context;
import android.content.SharedPreferences;

import androidx.appcompat.app.AppCompatDelegate;
import androidx.core.os.LocaleListCompat;

import com.google.android.material.dialog.MaterialAlertDialogBuilder;
import com.ratco.checkin.core.R;

/** The language and the colors (light / dark) of the app: the employee chooses, or the app follows the phone. */
public class UiPrefs {
    private static final String PREFS = "ui_prefs";

    private static SharedPreferences prefs(Context c) {
        return c.getApplicationContext().getSharedPreferences(PREFS, Context.MODE_PRIVATE);
    }

    // called when the app starts
    public static void applySaved(Context c) {
        AppCompatDelegate.setDefaultNightMode(prefs(c).getInt("night", AppCompatDelegate.MODE_NIGHT_FOLLOW_SYSTEM));
    }

    public static void showThemeDialog(Activity a) {
        final int[] modes = {AppCompatDelegate.MODE_NIGHT_FOLLOW_SYSTEM, AppCompatDelegate.MODE_NIGHT_NO, AppCompatDelegate.MODE_NIGHT_YES};
        String[] items = {a.getString(R.string.system_default), a.getString(R.string.theme_light), a.getString(R.string.theme_dark)};
        int saved = prefs(a).getInt("night", AppCompatDelegate.MODE_NIGHT_FOLLOW_SYSTEM);
        int checked = 0;
        for (int i = 0; i < modes.length; i++) {
            if (modes[i] == saved) {
                checked = i;
            }
        }
        new MaterialAlertDialogBuilder(a)
                .setTitle(R.string.theme)
                .setSingleChoiceItems(items, checked, (dialog, which) -> {
                    prefs(a).edit().putInt("night", modes[which]).apply();
                    dialog.dismiss();
                    AppCompatDelegate.setDefaultNightMode(modes[which]);
                })
                .setNegativeButton(R.string.cancel, null)
                .show();
    }

    public static void showLanguageDialog(Activity a) {
        final String[] tags = {"", "en", "ar"};
        String[] items = {a.getString(R.string.system_default), "English", "العربية"};
        String now = AppCompatDelegate.getApplicationLocales().toLanguageTags();
        int checked = 0;
        for (int i = 1; i < tags.length; i++) {
            if (now.startsWith(tags[i])) {
                checked = i;
            }
        }
        new MaterialAlertDialogBuilder(a)
                .setTitle(R.string.language)
                .setSingleChoiceItems(items, checked, (dialog, which) -> {
                    dialog.dismiss();
                    AppCompatDelegate.setApplicationLocales(tags[which].isEmpty() ? LocaleListCompat.getEmptyLocaleList() : LocaleListCompat.forLanguageTags(tags[which]));
                })
                .setNegativeButton(R.string.cancel, null)
                .show();
    }
}
