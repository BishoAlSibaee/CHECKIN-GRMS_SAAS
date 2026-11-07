package com.ratco.checkin.Classes;

import android.app.Activity;
import android.app.AlarmManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.os.Process;
import android.util.Log;
import androidx.annotation.NonNull;

import com.ratco.checkin.Activities.Login;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.Services.ErrorService;

import java.io.File;
import java.util.Objects;

public class DefaultExceptionHandler implements Thread.UncaughtExceptionHandler {

    Service service ;
    Activity act;
    PendingIntent pendingIntent;

    public DefaultExceptionHandler(Service ser, PendingIntent pendingIntent) {
        service = ser ;
        this.pendingIntent = pendingIntent;
    }

    public DefaultExceptionHandler(Activity act, PendingIntent pendingIntent) {
        this.act = act ;
        this.pendingIntent = pendingIntent;
    }

    // A crash is kept in the log and the app starts again: at once from the service, and in three seconds by an alarm in any case (the process ends).
    @Override
    public void uncaughtException(@NonNull Thread t, @NonNull Throwable e) {
        EventLog.crash(e);
        Log.d("unExpectedCrash", String.valueOf(e.getMessage()));
        try {
            Context c = service != null ? service : (act != null ? act : MyApp.app);
            Intent intent = new Intent(c, Login.class);
            intent.addFlags(Intent.FLAG_ACTIVITY_CLEAR_TOP | Intent.FLAG_ACTIVITY_CLEAR_TASK | Intent.FLAG_ACTIVITY_NEW_TASK);
            PendingIntent pending = PendingIntent.getActivity(MyApp.app.getBaseContext(), 0, intent, PendingIntent.FLAG_IMMUTABLE | PendingIntent.FLAG_UPDATE_CURRENT);
            AlarmManager mgr = (AlarmManager) MyApp.app.getBaseContext().getSystemService(Context.ALARM_SERVICE);
            mgr.set(AlarmManager.RTC, System.currentTimeMillis() + 3000, pending);
            if (service != null) {
                service.startActivity(intent);
            }
        } catch (Throwable ignored) {
        }
        Process.killProcess(Process.myPid());
        System.exit(2);
    }

    public boolean trimCache(Context context) {
        try {
            File dir = context.getCacheDir();
            deleteDir(dir);
            return true;
        } catch (Exception e) {
            new MessageDialog(e.getMessage(),"error",context);
            return false;
        }
    }

    public boolean deleteDir(File dir) {
        if (dir != null && dir.isDirectory()) {
            String[] children = dir.list();
            if (children != null) {
                for (String child : children) {
                    boolean success = deleteDir(new File(dir, child));
                    if (!success) {
                        return false;
                    }
                }
            }
            return dir.delete();
        }
        else {
            return false;
        }
    }
}
