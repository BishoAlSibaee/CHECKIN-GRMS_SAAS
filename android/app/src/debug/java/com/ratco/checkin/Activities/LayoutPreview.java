package com.ratco.checkin.Activities;

import android.app.Activity;
import android.os.Bundle;
import android.view.View;

import com.ratco.checkin.R;

/** Debug build only: shows any layout of the app by name (extra "layout"), and marks the mood templates in "done" (comma separated ids) as created. */
public class LayoutPreview extends Activity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        String name = getIntent().getStringExtra("layout");
        int layout = getResources().getIdentifier(name == null ? "login" : name, "layout", getPackageName());
        setContentView(layout);
        String done = getIntent().getStringExtra("done");
        if (done != null) {
            for (String id : done.split(",")) {
                View v = findViewById(getResources().getIdentifier(id.trim(), "id", getPackageName()));
                if (v != null) {
                    v.setBackgroundResource(R.drawable.bg_mood_done);
                }
            }
        }
    }
}
