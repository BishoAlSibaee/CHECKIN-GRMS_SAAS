package com.ratco.checkin.Dialogs;

import android.app.AlertDialog;
import android.app.Dialog;
import android.content.Context;
import android.widget.Button;

import com.ratco.checkin.App;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Interfaces.SendOrderCallback;
import com.ratco.checkin.R;
import com.ratco.checkin.Classes.IRManager;
import com.thingclips.smart.sdk.bean.DeviceBean;

public class IRTestDialog {

    Dialog d;
    Button combine,power,temp,cancel,add;
    IRManager irManager;
    DeviceBean device;

    public IRTestDialog(Context context,DeviceBean device) {
        this.device = device;
        d = new Dialog(context);
        d.setContentView(R.layout.ir_test_dialog);
        irManager = new IRManager();
        combine = d.findViewById(R.id.button56);
        power = d.findViewById(R.id.button57);
        temp = d.findViewById(R.id.button58);
        cancel = d.findViewById(R.id.cancel);
        add = d.findViewById(R.id.add_remote);
        combine.setOnClickListener(v-> irManager.sendCombinationTestCommand(device, context, new SendOrderCallback() {
                @Override
                public void onSuccess(String result) {
                    new MessageDialog(result, "success", context);
                }

                @Override
                public void onFailed(String error) {
                    new MessageDialog(error, "error", context);
                }
            }));
        power.setOnClickListener(v-> irManager.sendPowerTestCommend(device, context, new SendOrderCallback() {
                @Override
                public void onSuccess(String result) {
                    new MessageDialog(result, "success", context);
                }

                @Override
                public void onFailed(String error) {
                    new MessageDialog(error, "error", context);
                }
            }));
        temp.setOnClickListener(v-> irManager.sendTempTestCommend(device, context, new SendOrderCallback() {
                @Override
                public void onSuccess(String result) {
                    new MessageDialog(result, "success", context);
                }

                @Override
                public void onFailed(String error) {
                    new MessageDialog(error, "error", context);
                }
            }));
        cancel.setOnClickListener(v-> d.dismiss());
        add.setOnClickListener(v->{
            AlertDialog.Builder b = new AlertDialog.Builder(context);
            b.setTitle("Add "+IRManager.brand.brand_name)
                    .setMessage("Add "+IRManager.brand.brand_name+" remote controller")
                    .setPositiveButton("Yes",(dialog,i)->{
                        Room r = App.getDeviceRoom(device);
                        if (r == null) {
                            new MessageDialog("No room selected", "error", context);
                            return;
                        }
                        irManager.addRemote(device,r, context, new SendOrderCallback() {
                            @Override
                            public void onSuccess(String result) {
                                new MessageDialog(result, "success", context);
                            }

                            @Override
                            public void onFailed(String error) {
                                new MessageDialog(error, "error", context);
                            }
                        });
                    })
                    .setNegativeButton("No",(dialog,i)-> close());
            b.create();
            b.show();
        });
        d.create();
        d.show();
    }

    void close() {
        d.dismiss();
    }
}
