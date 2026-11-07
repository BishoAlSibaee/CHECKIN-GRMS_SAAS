package com.ratco.checkin.Classes;

import com.android.volley.AuthFailureError;
import com.android.volley.DefaultRetryPolicy;
import com.android.volley.Request;
import com.android.volley.Response;
import com.android.volley.VolleyError;
import com.android.volley.toolbox.JsonObjectRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.CoreApp;

import org.json.JSONException;
import org.json.JSONObject;

import java.net.URI;
import java.util.HashMap;
import java.util.Map;

/**
 * A call to the cloud of the smart home made through the server of the hotel (roomsManagement/tuyaProxy): the app says the method, the path and the body of the call
 * (the address of the cloud is only used to take the path from it) and the server signs it with the account of the hotel. The secret of the cloud project is not in the app.
 * The answer is the answer of the cloud.
 */
public class TuyaProxyRequest extends JsonObjectRequest {

    public TuyaProxyRequest(int method, String tuyaUrl, JSONObject body, Response.Listener<JSONObject> listener, Response.ErrorListener errorListener) {
        super(Request.Method.POST, HotelConfig.server(CoreApp.app) + "roomsManagement/tuyaProxy", wrap(method, tuyaUrl, body), listener, errorListener);
        setRetryPolicy(new DefaultRetryPolicy(20000, 0, 1f));
    }

    private static String methodName(int method) {
        switch (method) {
            case Request.Method.POST:
                return "POST";
            case Request.Method.PUT:
                return "PUT";
            case Request.Method.DELETE:
                return "DELETE";
            default:
                return "GET";
        }
    }

    private static JSONObject wrap(int method, String tuyaUrl, JSONObject body) {
        JSONObject wrapper = new JSONObject();
        try {
            URI uri = URI.create(tuyaUrl);
            String path = uri.getRawPath() + (uri.getRawQuery() != null ? "?" + uri.getRawQuery() : "");
            wrapper.put("method", methodName(method));
            wrapper.put("path", path);
            if (body != null) {
                wrapper.put("body", body);
            }
        } catch (JSONException e) {
            // the server refuses what it can not read
        }
        return wrapper;
    }

    @Override
    public Map<String, String> getHeaders() throws AuthFailureError {
        Map<String, String> headers = new HashMap<>(super.getHeaders());
        String hotel = HotelConfig.hotel(CoreApp.app);
        if (!hotel.isEmpty()) {
            headers.put("X-Hotel", hotel);
        }
        if (CoreApp.Token != null && !CoreApp.Token.isEmpty()) {
            headers.put("Authorization", "Bearer " + CoreApp.Token);
        }
        return headers;
    }

    @Override
    public void deliverError(VolleyError error) {
        if (error != null && error.networkResponse != null && error.networkResponse.statusCode == 401) {
            CoreApp.sessionExpired();
        }
        super.deliverError(error);
    }
}
