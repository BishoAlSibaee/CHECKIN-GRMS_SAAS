package com.ratco.checkin.Dialogs;

import android.app.Dialog;
import android.content.Context;
import android.view.Window;
import android.widget.LinearLayout;
import com.ratco.checkin.core.R;

public class LoadingDialog {
    Context c;
    Dialog d;

    public LoadingDialog(Context c) {
        if (c != null) {
            this.c = c;
            d = new Dialog(c);
            d.setContentView(R.layout.loading_dialog);
            Window w = d.getWindow();
            if (w != null) {
                w.setLayout(LinearLayout.LayoutParams.WRAP_CONTENT,LinearLayout.LayoutParams.WRAP_CONTENT);
                w.setBackgroundDrawableResource(android.R.color.transparent);
            }
            d.setCancelable(false);
        }
    }

    // The screen may be gone (the employee changed the language or the colors, the system closed it) when a request answers: that is not an error.
    public void show() {
        try {
            if (d != null) {
                d.show();
            }
        } catch (RuntimeException e) {
            // the window of the screen is not there any more
        }
    }

    public void close() {
        try {
            if (d != null && d.isShowing()) {
                d.dismiss();
            }
        } catch (RuntimeException e) {
            // the window of the screen is not there any more
        }
    }


}
