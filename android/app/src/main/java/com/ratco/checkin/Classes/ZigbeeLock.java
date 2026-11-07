package com.ratco.checkin.Classes;

import android.content.Context;
import android.util.Log;

import com.android.volley.Request;
import com.android.volley.toolbox.Volley;
import com.ratco.checkin.Interfaces.RequestOrder;

import org.json.JSONException;
import org.json.JSONObject;

/** The test of a door lock of the cloud: a ticket without a password, then the door opened with it. The calls go through the server (it signs them). */
public class ZigbeeLock {

    // the server asks for the token of the cloud itself: the step is kept for the callers
    public static void getTokenFromApi(Context co, RequestOrder order) {
        order.onSuccess("server");
    }

    public static void getTicketId(String deviceId, Context co, RequestOrder order) {
        String url = "https://openapi.tuyaeu.com/v1.0/devices/" + deviceId + "/door-lock/password-ticket";
        Volley.newRequestQueue(co).add(new TuyaProxyRequest(Request.Method.POST, url, null, response -> {
            Log.d("ticketRequestResult", response.toString());
            try {
                if (response.getBoolean("success")) {
                    order.onSuccess(response.getJSONObject("result").getString("ticket_id"));
                } else {
                    order.onFailed(response.optString("msg", "failed"));
                }
            } catch (JSONException e) {
                order.onFailed(e.getMessage());
            }
        }, error -> order.onFailed(error.toString())));
    }

    public static void unlockWithoutPassword(String ticketId, String deviceId, Context co, RequestOrder order) {
        String url = "https://openapi.tuyaeu.com/v1.0/devices/" + deviceId + "/door-lock/password-free/open-door";
        JSONObject body = new JSONObject();
        try {
            body.put("ticket_id", ticketId);
        } catch (JSONException e) {
            order.onFailed(e.getMessage());
            return;
        }
        Volley.newRequestQueue(co).add(new TuyaProxyRequest(Request.Method.POST, url, body, response -> {
            try {
                if (response.getBoolean("success")) {
                    order.onSuccess(response.toString());
                } else {
                    order.onFailed(response.optString("msg", "failed"));
                }
            } catch (JSONException e) {
                order.onFailed(e.getMessage());
            }
        }, error -> order.onFailed(error.toString())));
    }
}
