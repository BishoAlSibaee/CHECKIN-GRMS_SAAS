package com.ratco.checkin.Dialogs;

import android.app.Activity;
import android.app.Dialog;
import android.content.Context;
import android.util.Log;
import android.view.View;
import android.view.Window;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;
import com.ratco.checkin.core.R;

public class MessageDialog {
    private String title;
    private String message;
    private Context c;
    Dialog d;

    // the short titles written in the code ("failed", "error"...) are shown in the language of the app
    private static String localTitle(Context c, String title) {
        if (title == null) {
            return "";
        }
        switch (title) {
            case "failed":
            case "Failed":
                return c.getString(R.string.failed);
            case "error":
            case "Error":
                return c.getString(R.string.error);
            case "Warning":
                return c.getString(R.string.warning);
            default:
                return title;
        }
    }

    public MessageDialog(String message, String title, Context c) {
        this.message = message;
        this.title = title;
        this.c = c;
        d = new Dialog(c);
        d.setContentView(R.layout.message_dialog);
        Window w = d.getWindow();
        if (w != null) {
            w.setLayout(LinearLayout.LayoutParams.MATCH_PARENT,LinearLayout.LayoutParams.WRAP_CONTENT);
        }
        TextView t = d.findViewById(R.id.messageDialog_title);
        t.setText(localTitle(c, title));
        TextView m = d.findViewById(R.id.messageDialog_message);
        m.setText(message);
        Button b = d.findViewById(R.id.messageDialog_ok);
        b.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                d.dismiss();
            }
        });
        d.show();
    }

    public MessageDialog(String message, String title, Context c, boolean close) {
        this.message = message;
        this.title = title;
        this.c = c;
        d = new Dialog(c);
        d.setContentView(R.layout.message_dialog);
        Window w = d.getWindow();
        if (w != null) {
            w.setLayout(LinearLayout.LayoutParams.MATCH_PARENT,LinearLayout.LayoutParams.WRAP_CONTENT);
        }
        TextView t = d.findViewById(R.id.messageDialog_title);
        t.setText(localTitle(c, title));
        TextView m = d.findViewById(R.id.messageDialog_message);
        m.setText(message);
        Button b = d.findViewById(R.id.messageDialog_ok);
        b.setOnClickListener(new View.OnClickListener() {
            @Override
            public void onClick(View v) {
                d.dismiss();
                if (close) {
                    try {
                        Activity act = (Activity) c;
                        act.finish();
                    }
                    catch (Exception e){
                        Log.d("closeActivity",e.getMessage());
                    }
                }
            }
        });
        d.show();
    }
}
