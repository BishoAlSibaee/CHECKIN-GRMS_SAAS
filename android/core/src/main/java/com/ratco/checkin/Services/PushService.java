package com.ratco.checkin.Services;

import androidx.annotation.NonNull;

import com.google.firebase.messaging.FirebaseMessagingService;
import com.google.firebase.messaging.RemoteMessage;
import com.ratco.checkin.Api.Push;

import java.util.Map;

/**
 * The pushes of the server. A new order comes as a notification (title and text), a cancelled order as data (title and message).
 * Both are shown with sound, also when the app is open (the system shows only the first kind, and only when the app is closed).
 */
public class PushService extends FirebaseMessagingService {

    @Override
    public void onNewToken(@NonNull String token) {
        super.onNewToken(token);
        Push.registerToken(this, token);
    }

    @Override
    public void onMessageReceived(@NonNull RemoteMessage message) {
        super.onMessageReceived(message);
        String title = null;
        String body = null;
        if (message.getNotification() != null) {
            title = message.getNotification().getTitle();
            body = message.getNotification().getBody();
        } else {
            Map<String, String> data = message.getData();
            title = data.get("title");
            body = data.get("message");
        }
        if (title == null && body == null) {
            return;
        }
        Push.show(this, title == null ? "" : title, body == null ? "" : body);
    }
}
