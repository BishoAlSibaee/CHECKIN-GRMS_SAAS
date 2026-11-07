package com.ratco.checkin.Dialogs;

import android.app.Dialog;
import android.content.Context;
import android.view.Window;
import android.widget.TextView;
import com.ratco.checkin.R;

public class WaitDialog
{
    private Dialog d ;

    public WaitDialog(Context c ) {
        d = new Dialog(c);
        d.setContentView(R.layout.loading_layout);
        d.setCancelable(false);
        Window w = d.getWindow();
        if (w != null) {
            w.setBackgroundDrawableResource(R.color.transparent);
        }
        d.show();
    }

    public WaitDialog(Context c, String Message ) {
        d = new Dialog(c);
        d.setContentView(R.layout.loading_layout);
        d.setCancelable(false);
        Window w = d.getWindow();
        if (w != null) {
            w.setBackgroundDrawableResource(R.color.transparent);
        }
        TextView m = d.findViewById(R.id.textViewdfsdf);
        m.setText(Message);
        d.show();
    }
    public void stop()
    {
        d.dismiss();
    }
}
