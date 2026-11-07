package com.ratco.checkin.Classes;

import android.content.Context;

/** The names of the departments in the language of the app (the codes that go to the server stay in English). */
public class Names {
    public static String department(Context c, String code) {
        if (code == null) {
            return "";
        }
        int id = c.getResources().getIdentifier("dept_" + code, "string", c.getPackageName());
        return id == 0 ? code : c.getString(id);
    }
}
