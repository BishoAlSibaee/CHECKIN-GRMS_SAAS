package com.ratco.checkin.Services;

import android.app.AlarmManager;
import android.app.PendingIntent;
import android.content.BroadcastReceiver;
import android.content.Context;
import android.content.Intent;
import android.os.Build;
import android.os.Process;
import android.util.Log;

import com.ratco.checkin.Activities.Login;

/**
 * The guard of the control device: an alarm wakes it every minute. When the service is not running, or its heartbeat stopped for three minutes, the app is
 * started again (a stopped heartbeat means the service is stuck: the process is killed after the screen of the app is started).
 * The alarm is set again before anything else, so the chain never breaks.
 */
public class checkWorkingReceiver extends BroadcastReceiver {

    private static final long EVERY_MS = 60 * 1000L;
    private static final long STALE_MS = 3 * 60 * 1000L;

    public static void arm(Context context) {
        Context app = context.getApplicationContext();
        PendingIntent pendingIntent = PendingIntent.getBroadcast(app, 0, new Intent(app, checkWorkingReceiver.class), PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
        AlarmManager mgr = (AlarmManager) app.getSystemService(Context.ALARM_SERVICE);
        long at = System.currentTimeMillis() + EVERY_MS;
        try {
            if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.S && !mgr.canScheduleExactAlarms()) {
                mgr.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, pendingIntent);
            } else {
                mgr.setExactAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, pendingIntent);
            }
        } catch (SecurityException e) {
            mgr.setAndAllowWhileIdle(AlarmManager.RTC_WAKEUP, at, pendingIntent);
        }
        Log.d("workingAlarm", "alarm set");
    }

    @Override
    public void onReceive(Context context, Intent intent) {
        arm(context);
        boolean serviceRuns = ServerService.isWorking;
        boolean stale = System.currentTimeMillis() - ServerService.lastHeartbeat > STALE_MS;
        Log.d("workingAlarm", "service runs " + serviceRuns + ", heartbeat stale " + stale);
        if (serviceRuns && !stale) {
            return;
        }
        Intent i = new Intent(context, Login.class);
        i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        context.startActivity(i);
        if (serviceRuns) {
            Process.killProcess(Process.myPid());
        }
    }
}
