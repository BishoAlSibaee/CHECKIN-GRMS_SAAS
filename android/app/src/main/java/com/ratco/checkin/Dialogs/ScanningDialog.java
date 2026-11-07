package com.ratco.checkin.Dialogs;

import android.app.Dialog;
import android.content.Context;
import android.content.DialogInterface;
import android.view.Window;
import android.widget.Button;
import android.widget.LinearLayout;
import android.widget.TextView;

import com.ratco.checkin.R;

public class ScanningDialog {

    private final Dialog d ;

    public ScanningDialog(Context c, String Message) {
        d = new Dialog(c);
        d.setContentView(R.layout.scanning_dialog);
        d.setCancelable(false);
        Window w = d.getWindow();
        if (w != null) {
            w.setLayout(LinearLayout.LayoutParams.MATCH_PARENT,LinearLayout.LayoutParams.WRAP_CONTENT);
            w.setBackgroundDrawableResource(R.color.transparent);
        }
        TextView message = d.findViewById(R.id.textViewdfsdf);
        Button stop = d.findViewById(R.id.button27);
        stop.setOnClickListener(view -> d.dismiss());
        message.setText(Message);
        //d.show();
    }

    public void show() {
        d.show();
    }

    public void setOnDismiss(DialogInterface.OnDismissListener listener) {
        d.setOnDismissListener(listener);
    }

    public void close()
    {
        d.dismiss();
    }
}
