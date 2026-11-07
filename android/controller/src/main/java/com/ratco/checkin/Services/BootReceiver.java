package com.ratco.checkin.Services;

import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.util.Log;

import com.ratco.checkin.Api.DeviceSession;
import com.ratco.checkin.Classes.EventLog;

/**
 * The control device is on the mains: after a power cut it starts again by itself, so the hotel does not wait for somebody to open the app.
 * Nothing is done for a device that was not set up.
 */
public class BootReceiver extends BroadcastReceiver {

    @Override
    public void onReceive(Context context, Intent intent) {
        String action = intent == null ? null : intent.getAction();
        Log.d("workingAlarm", "boot receiver " + action);
        if (!Intent.ACTION_BOOT_COMPLETED.equals(action)
                && !Intent.ACTION_MY_PACKAGE_REPLACED.equals(action)
                && !"android.intent.action.QUICKBOOT_POWERON".equals(action)
                && !"com.htc.intent.action.QUICKBOOT_POWERON".equals(action)) {
            return;
        }
        try {
            if (!DeviceSession.isPaired(context)) {
                return;
            }
            EventLog.system(Intent.ACTION_MY_PACKAGE_REPLACED.equals(action) ? "The app was updated: it starts again" : "The device was switched on: the app starts by itself");
            checkWorkingReceiver.arm(context);
            Intent service = new Intent(context, ServerService.class);
            service.setAction("start");
            context.startForegroundService(service);
        } catch (Exception e) {
            Log.d("workingAlarm", "boot start failed " + e.getMessage());
        }
    }
}
