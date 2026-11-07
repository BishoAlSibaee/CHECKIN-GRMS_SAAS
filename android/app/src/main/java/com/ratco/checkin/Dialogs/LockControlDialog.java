package com.ratco.checkin.Dialogs;

import android.app.Dialog;
import android.content.Context;
import android.util.Log;
import android.view.Window;
import android.widget.Button;
import android.widget.ImageView;
import android.widget.TextView;

import com.ratco.checkin.App;
import com.ratco.checkin.Classes.ZigbeeLock;
import com.ratco.checkin.Interfaces.RequestOrder;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.sdk.api.IDeviceListener;
import com.thingclips.smart.sdk.api.IThingDevice;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.ratco.checkin.R;
import java.util.Map;
import java.util.Timer;
import java.util.TimerTask;

public class LockControlDialog {

    private final Dialog D;
    private final DeviceBean Lock;

    public LockControlDialog(Context c, DeviceBean d) {
        this.D = new Dialog(c);
        this.Lock = d ;
        IThingDevice tLock = ThingHomeSdk.newDeviceInstance(Lock.devId);
        D.setContentView(R.layout.lock_control_dialog);
        D.setCancelable(false);
        Window w = D.getWindow();
        if (w != null) {
            w.setBackgroundDrawableResource(R.color.transparent);
        }
        TextView Name = D.findViewById(R.id.textView32r);
        Name.setText(Lock.getName());
        ImageView img = D.findViewById(R.id.imageView6);
        Button close = D.findViewById(R.id.button33);
        close.setOnClickListener(view -> close());
        Button open = D.findViewById(R.id.button2725);
        open.setOnClickListener(view -> ZigbeeLock.getTokenFromApi(c, new RequestOrder() {
            @Override
            public void onSuccess(String token) {
                Log.d("doorOpenResp" , "token "+token);
                ZigbeeLock.getTicketId(Lock.devId, c, new RequestOrder() {
                    @Override
                    public void onSuccess(String ticket) {
                        Log.d("doorOpenResp" , "ticket "+ticket);
                        ZigbeeLock.unlockWithoutPassword(ticket, Lock.devId, c, new RequestOrder() {
                            @Override
                            public void onSuccess(String res) {
                                Log.d("doorOpenResp" , "res "+res);
                            }

                            @Override
                            public void onFailed(String error) {
                                Log.d("openDoorResp" , "res "+error);
                            }
                        });
                    }

                    @Override
                    public void onFailed(String error) {
                        Log.d("doorOpenResp" , "ticket "+error);
                    }
                });
            }

            @Override
            public void onFailed(String error) {
                Log.d("doorOpenResp" , "token "+error);
            }
        }));
        tLock.registerDeviceListener(new IDeviceListener() {
            @Override
            public void onDpUpdate(String devId, Map<String, Object> dpStr) {
                Log.d("doorOpenLis" , dpStr.toString());
                if (dpStr.get("remote_no_dp_key") != null) {
                    img.setImageResource(R.drawable.lock_open);
                    Timer t = new Timer();
                    t.schedule(new TimerTask() {
                        @Override
                        public void run() {
                            img.setImageResource(R.drawable.lock_close);
                        }
                    },2000);
                }
            }

            @Override
            public void onRemoved(String devId) {

            }

            @Override
            public void onStatusChanged(String devId, boolean online) {

            }

            @Override
            public void onNetworkStatusChanged(String devId, boolean status) {

            }

            @Override
            public void onDevInfoUpdate(String devId) {

            }
        });
    }

    public void show() {
        D.show();
    }

    public void close() {
        D.dismiss();
    }
}
