package com.ratco.checkin.Api;

import android.app.Activity;
import android.text.InputType;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.Toast;

import com.android.volley.Request;
import com.google.android.material.dialog.MaterialAlertDialogBuilder;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.R;

import org.json.JSONObject;

import java.util.HashMap;
import java.util.Map;

/**
 * A job that only an administrator may do on the control device (take the screen out of the lock, remove the device): he types his job number and his password,
 * the server answers with a login token, the code that asked for it uses it once and ends it (DeviceSession.endStaffSession).
 */
public class StaffAuth {

    public interface TokenCallback {
        void onToken(String staffToken);
    }

    public static void ask(Activity act, TokenCallback callback) {
        LinearLayout box = new LinearLayout(act);
        box.setOrientation(LinearLayout.VERTICAL);
        int pad = (int) (20 * act.getResources().getDisplayMetrics().density);
        box.setPadding(pad, pad / 2, pad, 0);
        EditText job = new EditText(act);
        job.setHint(R.string.job_number);
        job.setInputType(InputType.TYPE_CLASS_TEXT);
        EditText pass = new EditText(act);
        pass.setHint(R.string.password);
        pass.setInputType(InputType.TYPE_CLASS_TEXT | InputType.TYPE_TEXT_VARIATION_PASSWORD);
        box.addView(job);
        box.addView(pass);
        new MaterialAlertDialogBuilder(act)
                .setTitle(R.string.admin_login_title)
                .setView(box)
                .setNegativeButton(R.string.cancel, null)
                .setPositiveButton(R.string.login, (dialog, which) -> login(act, job.getText().toString().trim(), pass.getText().toString(), callback))
                .show();
    }

    private static void login(Activity act, String job, String pass, TokenCallback callback) {
        String url = HotelConfig.server(act) + "users/login";
        CoreApp.queue().add(new GrmsRequest(Request.Method.POST, url, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if ("success".equals(answer.optString("result"))) {
                    callback.onToken(answer.getString("my_token"));
                } else {
                    Toast.makeText(act, answer.optString("error", "login failed"), Toast.LENGTH_LONG).show();
                }
            } catch (Exception e) {
                Toast.makeText(act, String.valueOf(e.getMessage()), Toast.LENGTH_LONG).show();
            }
        }, error -> Toast.makeText(act, error.toString(), Toast.LENGTH_LONG).show()) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("job_number", job);
                params.put("password", pass);
                return params;
            }
        });
    }
}
