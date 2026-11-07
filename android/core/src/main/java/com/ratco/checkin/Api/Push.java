package com.ratco.checkin.Api;

import android.Manifest;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.content.Context;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.media.AudioAttributes;
import android.media.RingtoneManager;
import android.net.Uri;
import android.os.Build;
import android.util.Log;

import androidx.core.app.NotificationCompat;
import androidx.core.app.NotificationManagerCompat;

import com.android.volley.Request;
import com.android.volley.toolbox.Volley;
import com.google.gson.Gson;
import com.ratco.checkin.Classes.Projects;
import com.ratco.checkin.Classes.User;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.core.R;

import java.util.HashMap;
import java.util.Map;

/**
 * The notifications of the orders: a channel with sound and vibration, the notification itself, and the registration of the phone token on the server.
 * The server pushes an order to the department of the order and to the Service department (every order).
 */
public class Push {
    public static final String CHANNEL = "orders";

    public static void createChannel(Context context) {
        if (Build.VERSION.SDK_INT < Build.VERSION_CODES.O) {
            return;
        }
        NotificationChannel channel = new NotificationChannel(CHANNEL, "Orders", NotificationManager.IMPORTANCE_HIGH);
        channel.setDescription("New orders of the rooms");
        channel.enableVibration(true);
        channel.setVibrationPattern(new long[]{0, 400, 200, 400});
        Uri sound = RingtoneManager.getDefaultUri(RingtoneManager.TYPE_NOTIFICATION);
        channel.setSound(sound, new AudioAttributes.Builder().setUsage(AudioAttributes.USAGE_NOTIFICATION).setContentType(AudioAttributes.CONTENT_TYPE_SONIFICATION).build());
        context.getSystemService(NotificationManager.class).createNotificationChannel(channel);
    }

    // shows a notification (nothing when the employee did not allow notifications)
    public static void show(Context context, String title, String body) {
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
                && context.checkSelfPermission(Manifest.permission.POST_NOTIFICATIONS) != PackageManager.PERMISSION_GRANTED) {
            Log.d("push", "notifications are not allowed");
            return;
        }
        createChannel(context);
        Intent open = new Intent(context, CoreApp.loginScreen);
        open.setFlags(Intent.FLAG_ACTIVITY_NEW_TASK | Intent.FLAG_ACTIVITY_CLEAR_TOP);
        PendingIntent pending = PendingIntent.getActivity(context, 0, open, PendingIntent.FLAG_UPDATE_CURRENT | PendingIntent.FLAG_IMMUTABLE);
        NotificationCompat.Builder builder = new NotificationCompat.Builder(context, CHANNEL)
                .setSmallIcon(context.getApplicationInfo().icon)
                .setContentTitle(title)
                .setContentText(body)
                .setStyle(new NotificationCompat.BigTextStyle().bigText(body))
                .setPriority(NotificationCompat.PRIORITY_HIGH)
                .setCategory(NotificationCompat.CATEGORY_MESSAGE)
                .setDefaults(NotificationCompat.DEFAULT_ALL)
                .setAutoCancel(true)
                .setContentIntent(pending);
        // one notification for each room and kind of order: a new one of the same kind replaces the old one
        NotificationManagerCompat.from(context).notify((title == null ? "" : title).hashCode(), builder.build());
    }

    // The phone has a new token (or an old one was lost): the server is told with the login of the employee that is saved in the phone.
    public static void registerToken(Context context, String token) {
        try {
            SharedPreferences prefs = Secure.prefs(context);
            String saved = prefs.getString("user", null);
            if (saved == null || !HotelConfig.exists(context)) {
                return;
            }
            User user = new Gson().fromJson(saved, User.class);
            if (user == null) {
                return;
            }
            // a user of a restaurant (job number 0) has his own route for the token of the phone
            final boolean facility = user.jobNumber == 0;
            if (CoreApp.My_USER == null) {
                CoreApp.My_USER = user;
            }
            if (CoreApp.MyProject == null) {
                CoreApp.MyProject = new Projects(0, HotelConfig.hotel(context), "", "", "", "", "no", "", HotelConfig.server(context));
            }
            String url = HotelConfig.server(context) + (facility ? "facilitys/setFacilityUserToken" : "users/modifyUserFirebaseToken");
            CoreApp.queue().add(new GrmsRequest(Request.Method.POST, url,
                    response -> Log.d("TokenResp", response), error -> Log.d("TokenResp", error.toString())) {
                @Override
                protected Map<String, String> getParams() {
                    Map<String, String> params = new HashMap<>();
                    params.put("token", token);
                    if (!facility) {
                        params.put("id", String.valueOf(user.id));
                    }
                    return params;
                }
            });
        } catch (Exception e) {
            Log.d("TokenResp", String.valueOf(e.getMessage()));
        }
    }
}
