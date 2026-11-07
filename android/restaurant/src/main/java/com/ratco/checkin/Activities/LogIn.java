package com.ratco.checkin.Activities;

import android.app.AlertDialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.net.ConnectivityManager;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.widget.AdapterView;
import android.widget.ArrayAdapter;
import android.widget.ImageView;
import android.widget.LinearLayout;
import android.widget.Spinner;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.Request;
import com.google.android.material.textfield.TextInputLayout;
import com.google.gson.Gson;
import com.ratco.checkin.Api.GrmsRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.Api.Secure;
import com.ratco.checkin.Api.Session;
import com.ratco.checkin.Api.UiPrefs;
import com.ratco.checkin.BuildConfig;
import com.ratco.checkin.Classes.Projects;
import com.ratco.checkin.Classes.RESTAURANT_UNIT;
import com.ratco.checkin.Classes.User;
import com.ratco.checkin.Dialogs.LoadingDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.R;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;

/** The login of the restaurant app: the code of the hotel (first time), the facility, the user of the facility and his password. */
public class LogIn extends AppCompatActivity {
    private final List<RESTAURANT_UNIT> facilities = new ArrayList<>();
    private Spinner facilitySpinner;
    private TextInputLayout hotelCode, user, pass;
    private LinearLayout loginLayout, logoLayout;
    private ImageView logo;
    private LoadingDialog loading;
    private SharedPreferences prefs;
    private Gson g = new Gson();
    private boolean freshCode = false;
    private int count = 0;
    private Activity act;

    // android.app.Activity without an import of its own
    private static class Activity {
    }

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_log_in);
        prefs = Secure.prefs(this);
        facilitySpinner = findViewById(R.id.facility_spinner);
        hotelCode = findViewById(R.id.Login_hotelCode);
        user = findViewById(R.id.Login_jobNumber);
        pass = findViewById(R.id.Login_password);
        loginLayout = findViewById(R.id.loginLayout);
        logoLayout = findViewById(R.id.logo_layout);
        logo = findViewById(R.id.imageView5);
        ((TextView) findViewById(R.id.textView10)).setText(getString(R.string.version) + " " + BuildConfig.VERSION_CODE);
        findViewById(R.id.login_language).setOnClickListener(v -> UiPrefs.showLanguageDialog(this));
        findViewById(R.id.login_theme).setOnClickListener(v -> UiPrefs.showThemeDialog(this));
        loading = new LoadingDialog(this);
        loginLayout.setVisibility(View.GONE);
        logoLayout.setVisibility(View.VISIBLE);
        MyApp.sessionEnding = false;
        if (getIntent().getBooleanExtra("expired", false)) {
            new MessageDialog(getString(R.string.session_ended), getString(R.string.session), this);
        }
        // four long presses on the logo: the hotel is asked again
        logo.setOnLongClickListener(v -> {
            count++;
            if (count == 4) {
                count = 0;
                HotelConfig.clear(this);
                forgetUser();
                restart();
            }
            return false;
        });
        facilitySpinner.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
            }

            @Override
            public void onNothingSelected(AdapterView<?> parent) {
            }
        });
        if (!isNetworkConnected()) {
            new MessageDialog(getString(R.string.noInternetMessage), getString(R.string.noInternetTitle), this, true);
        }
        else if (!HotelConfig.exists(this)) {
            askHotelCode();
        }
        else {
            start();
        }
    }

    private boolean isNetworkConnected() {
        ConnectivityManager cm = (ConnectivityManager) getSystemService(CONNECTIVITY_SERVICE);
        return cm.getActiveNetworkInfo() != null && cm.getActiveNetworkInfo().isConnected();
    }

    private Projects hotelProject() {
        return new Projects(0, HotelConfig.hotel(this), "", "", "", "", "no", "", HotelConfig.server(this));
    }

    // The code of the hotel is not known yet: the field is shown; when it is typed the app loads the facilities of that hotel.
    private void askHotelCode() {
        loading.close();
        hotelCode.setVisibility(View.VISIBLE);
        loginLayout.setVisibility(View.VISIBLE);
        hotelCode.getEditText().setOnFocusChangeListener((v, hasFocus) -> {
            String typed = hotelCode.getEditText().getText().toString().trim();
            if (!hasFocus && !typed.isEmpty() && !HotelConfig.exists(this)) {
                HotelConfig.save(this, typed);
                freshCode = true;
                loading.show();
                start();
            }
        });
    }

    private void start() {
        MyApp.MyProject = hotelProject();
        loading.show();
        getFacilities(new RequestCallback() {
            @Override
            public void onSuccess() {
                freshCode = false;
                hotelCode.setVisibility(View.GONE);
                User saved = savedUser();
                if (saved == null) {
                    loading.close();
                    showFacilities();
                    loginLayout.setVisibility(View.VISIBLE);
                }
                else {
                    // the saved user of the facility: his token is sent with the next requests
                    MyApp.My_USER = saved;
                    MyApp.Token = saved.my_token;
                    openSession();
                }
            }

            @Override
            public void onFail(String error) {
                loading.close();
                // the server does not know the hotel code (400): a code just typed, or a code that was saved wrong
                if (freshCode || String.valueOf(error).contains("ClientError")) {
                    freshCode = false;
                    HotelConfig.clear(LogIn.this);
                    askHotelCode();
                    new MessageDialog(getString(R.string.hotel_not_found_message) + "\n" + error, getString(R.string.hotel_not_found), LogIn.this);
                    return;
                }
                AlertDialog.Builder b = new AlertDialog.Builder(LogIn.this);
                b.setTitle(R.string.restartDialogTitle).setMessage(getString(R.string.restartDialogMessage) + "\n" + error)
                        .setNegativeButton(R.string.no, (d, w) -> finish())
                        .setPositiveButton(R.string.yes, (d, w) -> restart()).show();
            }
        });
    }

    // the facilities of the hotel that take orders from the rooms (restaurants and coffee shops)
    private void getFacilities(RequestCallback callback) {
        facilities.clear();
        String url = MyApp.MyProject.Url + "facilitys/getfacilitys";
        MyApp.queue().add(new GrmsRequest(Request.Method.GET, url, response -> {
            try {
                JSONArray arr = new JSONArray(response);
                for (int i = 0; i < arr.length(); i++) {
                    JSONObject row = arr.getJSONObject(i);
                    if (row.getString("TypeName").equals("Restaurant") || row.getString("TypeName").equals("CoffeeShop")) {
                        facilities.add(new RESTAURANT_UNIT(row.getInt("id"), row.getInt("Hotel"), row.getInt("TypeId"), row.getString("TypeName"), row.getString("Name"), row.getInt("Control"), row.getString("photo")));
                    }
                }
                callback.onSuccess();
            } catch (JSONException e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString())));
    }

    private void showFacilities() {
        String[] names = new String[facilities.size()];
        for (int i = 0; i < facilities.size(); i++) {
            names[i] = facilities.get(i).Name;
        }
        facilitySpinner.setAdapter(new ArrayAdapter<>(this, R.layout.spinner_item, names));
        facilitySpinner.setVisibility(View.VISIBLE);
        findViewById(R.id.facility_label).setVisibility(View.VISIBLE);
    }

    public void logInBtn(View view) {
        if (!HotelConfig.exists(this)) {
            String typed = hotelCode.getEditText().getText().toString().trim();
            if (typed.isEmpty()) {
                new MessageDialog(getString(R.string.enter_hotel_code), getString(R.string.hotel_code), this);
                return;
            }
            HotelConfig.save(this, typed);
            MyApp.MyProject = hotelProject();
        }
        String name = Objects.requireNonNull(user.getEditText()).getText().toString();
        String password = Objects.requireNonNull(pass.getEditText()).getText().toString();
        if (facilities.isEmpty()) {
            new MessageDialog(getString(R.string.no_facilities), getString(R.string.failed), this);
            return;
        }
        if (name.isEmpty() || password.isEmpty()) {
            new MessageDialog(getString(R.string.enter_user_and_password), getString(R.string.failed), this);
            return;
        }
        final RESTAURANT_UNIT facility = facilities.get(facilitySpinner.getSelectedItemPosition());
        loading.show();
        MyApp.My_USER = null;
        MyApp.Token = null;
        String url = MyApp.MyProject.Url + "facilitys/loginFacilityUser";
        MyApp.queue().add(new GrmsRequest(Request.Method.POST, url, response -> {
            try {
                JSONObject result = new JSONObject(response);
                if (result.getString("result").equals("success")) {
                    JSONObject u = result.getJSONObject("user");
                    String token = result.getString("my_token");
                    MyApp.Token = token;
                    MyApp.My_USER = new User(u.getInt("id"), u.getString("Name"), 0, u.getInt("Mobile"), "Restaurant", u.getString("token"), "", 1, token);
                    saveUser(MyApp.My_USER);
                    saveFacility(facility);
                    openSession();
                }
                else {
                    loading.close();
                    new MessageDialog(result.getString("error"), getString(R.string.failed), this);
                }
            } catch (JSONException e) {
                loading.close();
                new MessageDialog(e.getMessage(), getString(R.string.failed), this);
            }
        }, error -> {
            loading.close();
            new MessageDialog(error.toString(), getString(R.string.failed), this);
        }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("user", name);
                params.put("password", password);
                params.put("facility_id", String.valueOf(facility.id));
                return params;
            }
        });
    }

    // signs in to the database with the token of the server, then opens the orders; a token that is no good any more sends the user back to the login
    private void openSession() {
        Session.prepare(this, true, new RequestCallback() {
            @Override
            public void onSuccess() {
                loading.close();
                startActivity(new Intent(LogIn.this, RestaurantOrders.class));
                finish();
            }

            @Override
            public void onFail(String error) {
                loading.close();
                forgetUser();
                showFacilities();
                loginLayout.setVisibility(View.VISIBLE);
                new MessageDialog(error, getString(R.string.login_again), LogIn.this);
            }
        });
    }

    private void restart() {
        finish();
        startActivity(new Intent(this, LogIn.class));
    }

    private User savedUser() {
        User u = g.fromJson(prefs.getString("user", null), User.class);
        return u != null && u.jobNumber == 0 ? u : null;
    }

    private void saveUser(User u) {
        prefs.edit().putString("user", g.toJson(u)).apply();
    }

    private void forgetUser() {
        prefs.edit().remove("user").apply();
        MyApp.My_USER = null;
        MyApp.Token = null;
    }

    // what the orders screen reads about the facility
    private void saveFacility(RESTAURANT_UNIT f) {
        prefs.edit()
                .putString("JobNumber", "0")
                .putString("Department", "Restaurant")
                .putString("FacilityId", String.valueOf(f.id))
                .putString("FacilityName", f.Name)
                .putString("FacilityPhoto", f.photo)
                .putString("FacilityType", f.TypeName)
                .putString("FacilityTypeId", String.valueOf(f.TypeId))
                .apply();
    }
}
