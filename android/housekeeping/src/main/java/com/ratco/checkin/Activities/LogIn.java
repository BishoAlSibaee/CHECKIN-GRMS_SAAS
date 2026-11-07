package com.ratco.checkin.Activities;

import com.ratco.checkin.Api.Secure;
import com.ratco.checkin.Api.UiPrefs;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.Context;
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
import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.Volley;
import com.google.android.material.textfield.TextInputLayout;
import com.ratco.checkin.Api.GrmsRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.Api.Session;
import com.ratco.checkin.BuildConfig;
import com.google.gson.Gson;
import com.ratco.checkin.Classes.Projects;
import com.ratco.checkin.Classes.User;
import com.ratco.checkin.Dialogs.LoadingDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.VolleyCallback;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.R;
import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;


public class LogIn extends AppCompatActivity {
    public final String SHARED_PREF_NAME = "MyPref";
    private String jobNumber;
    private String password;
    private Activity act;
    private String loginUrl;
    private Spinner depS, projectNamesSpinner;
    private TextInputLayout pass, job, hotelCode;
    private boolean freshCode = false;
    LinearLayout loginLayout,logoLayout;
    TextView versionTV;
    int Version;
    int count = 0;
    ImageView secretProjectChange;
    SharedPreferences sharedPreferences;
    SharedPreferences.Editor editor ;
    RequestQueue Q;
    LoadingDialog loading;
    Gson g;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_log_in);
        setActivity();
        setActivityActions();
        MyApp.sessionEnding = false;
        if (getIntent().getBooleanExtra("expired", false)) {
            new MessageDialog(getString(R.string.session_ended), getString(R.string.session), this);
        }
        if (!isNetworkConnected()) {
            // no internet connection
            new MessageDialog(MyApp.getResourceString(R.string.noInternetMessage),MyApp.getResourceString(R.string.noInternetTitle),act,true);
        }
        else {
            // internet available
            loading = new LoadingDialog(this);
            if (!HotelConfig.exists(this)) {
                askHotelCode();
            }
            else {
                start();
            }
        }
    }

    // the project of the app is the hotel typed on the first start: the address of its server and (if needed) its name
    private Projects hotelProject() {
        return new Projects(0, HotelConfig.hotel(this), "", "", "", "", "no", "", HotelConfig.server(this));
    }

    private void start() {
        MyApp.MyProject = hotelProject();
        loading.show();
        checkHotel(new RequestCallback() {
            @Override
            public void onSuccess() {
                freshCode = false;
                hotelCode.setVisibility(View.GONE);
                projectNamesSpinner.setVisibility(View.GONE);
                User u = getUserDataFromSharedPreferences();
                if (u == null) {
                    loading.close();
                    prepareDepartments();
                    loginLayout.setVisibility(View.VISIBLE);
                }
                else {
                    // the saved employee: his token is sent with the next requests
                    MyApp.My_USER = u;
                    MyApp.Token = u.my_token;
                    if (u.jobNumber == 0) {
                        // the login of a user of a restaurant (the restaurant has its own app now)
                        forgetUser();
                        prepareDepartments();
                        loginLayout.setVisibility(View.VISIBLE);
                        loading.close();
                    }
                    else {
                        checkUser(String.valueOf(u.id),new VolleyCallback() {
                            @Override
                            public void onSuccess(String res) {
                                Log.d("checkUser",res);
                                if (res.contains("1")) {
                                    openSession(false, new Intent(act, MainActivity.class));
                                }
                                else {
                                    loading.close();
                                    forgetUser();
                                    loginLayout.setVisibility(View.VISIBLE);
                                    logoLayout.setVisibility(View.VISIBLE);
                                    prepareDepartments();
                                    new MessageDialog(getString(R.string.account_deleted), getString(R.string.warning), act);
                                }
                            }

                            @Override
                            public void onFailed(String error) {
                                openSession(false, new Intent(act, MainActivity.class));
                            }
                        });
                    }
                }
            }

            @Override
            public void onFail(String error) {
                loading.close();
                // the server does not know the hotel code (400): a code just typed, or a code that was saved wrong
                if (freshCode || String.valueOf(error).contains("ClientError")) {
                    // the code that was just typed does not open a hotel
                    freshCode = false;
                    HotelConfig.clear(act);
                    askHotelCode();
                    new MessageDialog(getString(R.string.hotel_not_found_message) + "\n" + error, getString(R.string.hotel_not_found), act);
                    return;
                }
                createRestartConfirmationDialog(error);
            }
        });
    }

    // signs in to the database with the token of the server and opens the screen; a token that is no good any more sends the employee back to the login
    private void openSession(boolean facility, Intent screen) {
        Session.prepare(this, facility, new RequestCallback() {
            @Override
            public void onSuccess() {
                loading.close();
                startActivity(screen);
                act.finish();
            }

            @Override
            public void onFail(String error) {
                loading.close();
                forgetUser();
                prepareDepartments();
                loginLayout.setVisibility(View.VISIBLE);
                logoLayout.setVisibility(View.VISIBLE);
                new MessageDialog(error, getString(R.string.login_again), act);
            }
        });
    }

    private void forgetUser() {
        saveUserDataToSharedPreferences(null);
        MyApp.My_USER = null;
        MyApp.Token = null;
    }

    // The code of the hotel is not known yet: the field is shown with the job number and the password. When the code is typed the app loads the hotel
    // (restaurants...). It is kept in the phone and asked again only after the logo is pressed long 4 times.
    private void askHotelCode() {
        loading.close();
        hotelCode.setVisibility(View.VISIBLE);
        prepareDepartments();
        loginLayout.setVisibility(View.VISIBLE);
        hotelCode.getEditText().setOnFocusChangeListener((v, hasFocus) -> {
            String typed = hotelCode.getEditText().getText().toString().trim();
            if (!hasFocus && !typed.isEmpty() && !HotelConfig.exists(act)) {
                useHotelCode(typed);
            }
        });
    }

    private void useHotelCode(String code) {
        HotelConfig.save(act, code);
        freshCode = true;
        loading.show();
        start();
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions, @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
    }

    void setActivity() {
        defineLists();
        defineViews();
    }

    void defineViews() {
        act = this;
        MyApp.actList.add(act);
        depS = findViewById(R.id.Login_department);
        loginLayout = findViewById(R.id.loginLayout);
        job = findViewById(R.id.Login_jobNumber);
        hotelCode = findViewById(R.id.Login_hotelCode);
        pass = findViewById(R.id.Login_password);
        projectNamesSpinner = findViewById(R.id.projectName);
        projectNamesSpinner.setVisibility(View.GONE);
        versionTV = findViewById(R.id.textView10);
        secretProjectChange = findViewById(R.id.imageView5);
        findViewById(R.id.login_language).setOnClickListener(v -> UiPrefs.showLanguageDialog(act));
        findViewById(R.id.login_theme).setOnClickListener(v -> UiPrefs.showThemeDialog(act));
        logoLayout = findViewById(R.id.logo_layout);
        sharedPreferences = Secure.prefs(this);
        editor = sharedPreferences.edit();
        loginLayout.setVisibility(View.GONE);
        logoLayout.setVisibility(View.VISIBLE);
        Version = BuildConfig.VERSION_CODE;
        versionTV.setText(getString(R.string.version) + " " + Version);
        Q = MyApp.queue();
        g = new Gson();
    }

    void defineLists() {
    }

    void setActivityActions() {
        secretProjectChange.setOnLongClickListener(v -> {
            count++;
            if (count == 4) {
                // the hotel is asked again (the saved employee is forgotten too)
                count = 0;
                HotelConfig.clear(act);
                forgetUser();
                restartApp();
            }
            return false;
        });
    }

    public void logInBtn(View view) {
        if (!HotelConfig.exists(this)) {
            String typed = hotelCode.getEditText().getText().toString().trim();
            if (typed.isEmpty()) {
                new MessageDialog(getString(R.string.enter_hotel_code), getString(R.string.hotel_code), act);
                return;
            }
            HotelConfig.save(this, typed);
            MyApp.MyProject = hotelProject();
        }
        loading.show();
        MyApp.My_USER = null;
        MyApp.Token = null;
        if (Objects.requireNonNull(job.getEditText()).getText() == null) {
            new MessageDialog(getString(R.string.enter_job_number), getString(R.string.job_number), act);
            return;
        }
        if (Objects.requireNonNull(pass.getEditText()).getText() == null) {
            new MessageDialog(getString(R.string.enter_password), getString(R.string.password), act);
            return;
        }
        loginUrl = MyApp.MyProject.Url + "users/login";
        jobNumber = Objects.requireNonNull(job.getEditText()).getText().toString();
        password = Objects.requireNonNull(pass.getEditText()).getText().toString();
        GrmsRequest re = new GrmsRequest(Request.Method.POST, loginUrl, response -> {
            Log.d("loginResp" , loginUrl);
            try {
                JSONObject result = new JSONObject(response);
                if (result.getString("result").equals("success")) {
                    loading.close();
                    Log.d("loginResp" , "success");
                    JSONObject user = new JSONObject(result.getString("user"));
                    MyApp.Token = result.getString("my_token");
                    if (user.getInt("logedin") == 0) {
                        new MessageDialog(getString(R.string.account_deleted), getString(R.string.warning), act);
                    }
                    else {
                        MyApp.My_USER = new User(user.getInt("id"),user.getString("name"),user.getInt("jobNumber"),user.getInt("mobile"),user.getString("department"),user.getString("token"),user.getString("control"),user.getInt("logedin"),MyApp.Token);
                        saveUserDataToSharedPreferences(MyApp.My_USER);
                        loading.show();
                        openSession(false, new Intent(act, MainActivity.class));
                    }
                }
                else {
                    loading.close();
                   new MessageDialog(result.getString("error"),"Failed",act);
                }
            } catch (JSONException e) {
                loading.close();
                new MessageDialog(e.getMessage(),"Failed",act);
            }
        }, error -> {
            loading.close();
            new MessageDialog(error.toString(),"Failed",act);
        }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("job_number", jobNumber);
                params.put("password", password);
                params.put("department", depS.getSelectedItem().toString());
                return params;
            }
        };
        Q.add(re);
    }

    void prepareDepartments() {
        String[] items = new String[]{"Service", "Laundry", "Cleanup", "RoomService", "Gym"};
        ArrayAdapter<String> adapter = new ArrayAdapter<>(this, R.layout.spinner_item, items);
        depS.setAdapter(adapter);
        job.setHint(getString(R.string.job_number));
        loginLayout.setVisibility(View.VISIBLE);
    }

    private boolean isNetworkConnected() {
        ConnectivityManager cm = (ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
        return cm.getActiveNetworkInfo() != null && cm.getActiveNetworkInfo().isConnected();
    }

    private void checkUser(String userId,VolleyCallback callback) {
        String checkUserUrl = MyApp.MyProject.Url + "users/checkUser";
        Log.d("checkUser", checkUserUrl +" "+userId);
        GrmsRequest request = new GrmsRequest(Request.Method.POST, checkUserUrl, response -> {
            Log.d("checkUser" , response);
            callback.onSuccess(response);
        }, error -> {
            Log.d("checkUser" , error.toString());
            callback.onFailed(error.toString());
        }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("user_id", userId);
                return params;
            }
        };
        Q.add(request);
    }

    // The hotel is checked: the list of the facilities is an open route, the server answers 400 for a code of a hotel it does not know.
    private void checkHotel(RequestCallback callback) {
        String url = MyApp.MyProject.Url + "facilitys/getfacilitys";
        Q.add(new GrmsRequest(Request.Method.GET, url, response -> callback.onSuccess(), error -> callback.onFail(error.toString())));
    }

    void restartApp() {
        act.finish();
        Intent i = new Intent(act,LogIn.class);
        startActivity(i);
    }

    void createRestartConfirmationDialog(String error) {
        AlertDialog.Builder builder = new AlertDialog.Builder(act);
        builder.setTitle(MyApp.getResourceString(R.string.restartDialogTitle));
        builder.setMessage(MyApp.getResourceString(R.string.restartDialogMessage)+"\n"+error);
        builder.setNegativeButton(MyApp.getResourceString(R.string.no), (dialog, which) -> {
            dialog.dismiss();
            act.finish();
        });
        builder.setPositiveButton(MyApp.getResourceString(R.string.yes), (dialog, which) -> {
            dialog.dismiss();
            restartApp();
        });
        builder.create().show();
    }

    User getUserDataFromSharedPreferences() {
        String stringUser = sharedPreferences.getString("user",null);
        return g.fromJson(stringUser,User.class);
    }

    void saveUserDataToSharedPreferences(User u) {
        if (u == null) {
            editor.remove("user");
            editor.apply();
        }
        else {
            String stringUser = g.toJson(u);
            editor.putString("user",stringUser);
            editor.apply();
        }
    }
}

