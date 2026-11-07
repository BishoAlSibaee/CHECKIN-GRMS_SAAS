package com.ratco.checkin.Activities;

import android.app.Activity;
import android.app.AlertDialog;
import android.app.Dialog;
import android.os.Bundle;
import android.widget.ArrayAdapter;
import android.widget.Spinner;

import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.R;

/** Debug build only: shows one of the dialogs of the app by name (extra "which"), to look at the design. */
public class DialogsPreview extends Activity {
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.login);
        String which = getIntent().getStringExtra("which");
        if (which == null) {
            which = "rename";
        }
        switch (which) {
            case "rename": {
                Dialog d = new Dialog(this);
                d.setContentView(R.layout.rename_device_dialog);
                ((Spinner) d.findViewById(R.id.roomsspinner)).setAdapter(new ArrayAdapter<>(this, R.layout.spinners_item, new String[]{"101", "102", "Suite301"}));
                ((Spinner) d.findViewById(R.id.devicerenamespinner)).setAdapter(new ArrayAdapter<>(this, R.layout.spinners_item, new String[]{"Power", "AC", "ServiceSwitch"}));
                d.show();
                break;
            }
            case "home": {
                Dialog d = new Dialog(this);
                d.setContentView(R.layout.add_new_home_dialog);
                d.show();
                break;
            }
            case "admin": {
                Dialog d = new Dialog(this);
                d.setContentView(R.layout.add_administrator);
                d.show();
                break;
            }
            case "button": {
                Dialog d = new Dialog(this);
                d.setContentView(R.layout.rename_button_dialog);
                d.show();
                break;
            }
            case "wait": {
                new com.ratco.checkin.Dialogs.WaitDialog(this, "Getting devices...");
                break;
            }
            case "alert": {
                new AlertDialog.Builder(this).setTitle("Delete Home").setMessage("Are you sure the home has no devices?")
                        .setNegativeButton("No", (x, y) -> x.dismiss()).setPositiveButton("Yes", (x, y) -> x.dismiss()).create().show();
                break;
            }
            default:
                new MessageDialog("The device was not found in this home.", "error", this);
        }
    }
}
