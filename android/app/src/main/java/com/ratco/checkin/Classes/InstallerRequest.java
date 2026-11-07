package com.ratco.checkin.Classes;

import com.android.volley.AuthFailureError;
import com.android.volley.DefaultRetryPolicy;
import com.android.volley.Response;
import com.android.volley.toolbox.StringRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.CoreApp;

import java.util.HashMap;
import java.util.Map;

/**
 * A request to the installer API of the server (api/installer/...): the installer of the platform has his own session token (not the token of a hotel), no hotel is named,
 * and a refused request (a wrong password, a session that ended) is the answer of the call, not the end of the session of a hotel.
 */
public class InstallerRequest extends StringRequest {
    private final String token;
    private final Map<String, String> params;

    public InstallerRequest(int method, String path, String token, Map<String, String> params, Response.Listener<String> listener, Response.ErrorListener errorListener) {
        super(method, HotelConfig.server(CoreApp.app) + "installer/" + path, listener, errorListener);
        this.token = token;
        this.params = params == null ? new HashMap<>() : params;
        setRetryPolicy(new DefaultRetryPolicy(15000, method == Method.GET ? 1 : 0, 1f));
    }

    @Override
    protected Map<String, String> getParams() {
        return params;
    }

    @Override
    public Map<String, String> getHeaders() throws AuthFailureError {
        Map<String, String> headers = new HashMap<>(super.getHeaders());
        headers.put("Accept", "application/json");
        if (token != null && !token.isEmpty()) {
            headers.put("Authorization", "Bearer " + token);
        }
        return headers;
    }
}
