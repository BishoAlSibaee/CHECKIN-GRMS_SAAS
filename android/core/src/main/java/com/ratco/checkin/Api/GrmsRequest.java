package com.ratco.checkin.Api;

import com.android.volley.VolleyError;
import com.android.volley.DefaultRetryPolicy;
import com.android.volley.AuthFailureError;
import com.android.volley.Response;
import com.android.volley.toolbox.StringRequest;
import com.ratco.checkin.CoreApp;

import java.util.HashMap;
import java.util.Map;

/**
 * A request to the GRMS server: it names the hotel (X-Hotel) and carries the login token of the employee (Authorization: Bearer).
 * The token is sent to the server of the hotel only, never to another address.
 */
public class GrmsRequest extends StringRequest {
    private final boolean toOurServer;

    public GrmsRequest(int method, String url, Response.Listener<String> listener, Response.ErrorListener errorListener) {
        super(method, url, listener, errorListener);
        String server = CoreApp.app == null ? "" : HotelConfig.server(CoreApp.app);
        toOurServer = !server.isEmpty() && url != null && url.startsWith(server);
        // a request that answers too late is given up after 15 seconds; only a read is tried a second time (a write could be done twice)
        setRetryPolicy(new DefaultRetryPolicy(15000, method == Method.GET ? 1 : 0, 1f));
    }

    @Override
    public Map<String, String> getHeaders() throws AuthFailureError {
        Map<String, String> headers = new HashMap<>(super.getHeaders());
        if (toOurServer) {
            String hotel = HotelConfig.hotel(CoreApp.app);
            if (!hotel.isEmpty()) {
                headers.put("X-Hotel", hotel);
            }
            String token = token();
            if (token != null && !token.isEmpty()) {
                headers.put("Authorization", "Bearer " + token);
            }
        }
        return headers;
    }

    @Override
    public void deliverError(VolleyError error) {
        // the token is no good any more (ended, or the employee was removed): back to the login
        if (toOurServer && error != null && error.networkResponse != null && error.networkResponse.statusCode == 401) {
            CoreApp.sessionExpired();
        }
        super.deliverError(error);
    }

    private static String token() {
        if (CoreApp.My_USER != null && CoreApp.My_USER.my_token != null && !CoreApp.My_USER.my_token.isEmpty()) {
            return CoreApp.My_USER.my_token;
        }
        return CoreApp.Token;
    }
}
