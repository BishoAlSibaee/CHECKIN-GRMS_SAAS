package com.ratco.checkin.Activities;

import android.app.Activity;
import android.app.AlertDialog;
import android.content.Intent;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.widget.EditText;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.Request;
import com.ratco.checkin.Api.GrmsRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.Api.KeptLogin;
import com.ratco.checkin.Api.Session;
import com.google.firebase.messaging.FirebaseMessaging;
import com.google.gson.Gson;
import com.ratco.checkin.Api.Secure;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.CheckInHome;
import com.ratco.checkin.Classes.InstallerRequest;
import com.ratco.checkin.Classes.Project;
import com.ratco.checkin.Classes.Projects;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.R;
import com.thingclips.smart.android.user.api.ILoginCallback;
import com.thingclips.smart.android.user.bean.User;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.callback.IThingGetHomeListCallback;
import com.thingclips.smart.home.sdk.callback.IThingHomeResultCallback;

import org.json.JSONArray;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

/**
 * The installer who programs the smart devices of a hotel logs in either as an installer of the platform (user name, password, code of the authenticator app; he then
 * chooses one of the hotels he was given) or, with the code of the hotel, as an employee of that hotel (job number and password, the department Installer).
 * The server gives the app its token, the token of the database and the account of the smart home cloud of the hotel; nothing of that is kept in the app.
 */
public class Login extends AppCompatActivity {

    private Activity act;
    private EditText hotelCode, jobNumber, password, codeField;
    private View hotelCodeBox, codeBox, setupCard;
    private com.google.android.material.textfield.TextInputLayout userBox;
    private boolean platformMode = true;
    private View loginLayout, loading;
    private TextView message;
    private List<HomeBean> Homes;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.login);
        act = this;
        CoreApp.sessionEnding = false;
        hotelCode = findViewById(R.id.editHotelCode);
        jobNumber = findViewById(R.id.editJobNumber);
        password = findViewById(R.id.editTextTextPersonName);
        codeField = findViewById(R.id.editCode);
        hotelCodeBox = findViewById(R.id.hotelCodeBox);
        codeBox = findViewById(R.id.codeBox);
        setupCard = findViewById(R.id.setupCard);
        userBox = findViewById(R.id.userBox);
        loginLayout = findViewById(R.id.login_layout);
        loading = findViewById(R.id.loading_layout);
        message = findViewById(R.id.loginMessage);
        platformMode = !"hotel".equals(Secure.prefs(this).getString("login_mode", "platform"));
        com.google.android.material.button.MaterialButtonToggleGroup modes = findViewById(R.id.modeGroup);
        modes.check(platformMode ? R.id.modePlatform : R.id.modeHotel);
        modes.addOnButtonCheckedListener((group, id, checked) -> {
            if (checked) {
                platformMode = id == R.id.modePlatform;
                Secure.prefs(this).edit().putString("login_mode", platformMode ? "platform" : "hotel").apply();
                applyMode();
            }
        });
        applyMode();
        findViewById(R.id.button).setOnClickListener(v -> logIn());
        if (getIntent().getBooleanExtra("switchHotel", false) && App.installerToken != null) {
            busy(true);
            com.ratco.checkin.Classes.DeviceEvents.endSession();
            Session.signOut();
            CoreApp.Token = null;
            CoreApp.My_USER = null;
            chooseHotel();
            return;
        }
        if (getIntent().getBooleanExtra("expired", false)) {
            message.setText(R.string.session_ended);
            return;
        }
        resumeShift();
    }

    // the login of this shift is still kept on the device: go on without asking for the name, the password and the code
    private void resumeShift() {
        String token = KeptLogin.hotelToken(this);
        String saved = Secure.prefs(this).getString("user", null);
        if (token == null || saved == null || !HotelConfig.exists(this)) {
            return;
        }
        try {
            CoreApp.My_USER = new Gson().fromJson(saved, com.ratco.checkin.Classes.User.class);
            CoreApp.Token = token;
            App.my_token = token;
            App.installerToken = KeptLogin.installerToken(this);
            busy(true);
            startSession();
        } catch (Exception e) {
            Log.d("login", "the kept login was not used: " + e.getMessage());
            KeptLogin.clear(this);
            busy(false);
        }
    }

    // the fields of the one who logs in: an installer account (user name, password, code) or an employee of a hotel (hotel code, job number, password)
    private void applyMode() {
        hotelCodeBox.setVisibility(platformMode ? View.GONE : View.VISIBLE);
        codeBox.setVisibility(platformMode ? View.VISIBLE : View.GONE);
        userBox.setHint(getString(platformMode ? R.string.user_name : R.string.job_number));
        if (!platformMode && hotelCode.getText().toString().isEmpty()) {
            hotelCode.setText(HotelConfig.hotel(this));
        }
        setupCard.setVisibility(View.GONE);
        message.setText("");
    }

    private void showSetup(String secret, String uri) {
        setupCard.setVisibility(View.VISIBLE);
        ((TextView) findViewById(R.id.setupSecret)).setText(secret);
        try {
            com.google.zxing.common.BitMatrix m = new com.google.zxing.MultiFormatWriter().encode(uri, com.google.zxing.BarcodeFormat.QR_CODE, 400, 400);
            android.graphics.Bitmap bmp = android.graphics.Bitmap.createBitmap(400, 400, android.graphics.Bitmap.Config.RGB_565);
            for (int x = 0; x < 400; x++) {
                for (int y = 0; y < 400; y++) {
                    bmp.setPixel(x, y, m.get(x, y) ? android.graphics.Color.BLACK : android.graphics.Color.WHITE);
                }
            }
            ((android.widget.ImageView) findViewById(R.id.setupQr)).setImageBitmap(bmp);
        } catch (Exception e) {
            // the key written under it is enough
            Log.d("login", "QR not drawn: " + e.getMessage());
        }
    }

    private void busy(boolean busy) {
        loginLayout.setVisibility(busy ? View.GONE : View.VISIBLE);
        loading.setVisibility(busy ? View.VISIBLE : View.GONE);
    }

    private void showError(String error) {
        busy(false);
        message.setText(error);
    }

    // 1. the server checks the installer and gives him a token. With a hotel code he is an employee of that hotel (job number and password);
    //    without one he is an installer of the platform (user name, password and the code of the authenticator app) and chooses among the hotels he was given.
    private void logIn() {
        message.setText("");
        final String code = hotelCode.getText().toString().trim();
        final String job = jobNumber.getText().toString().trim();
        final String pass = password.getText().toString();
        if (job.isEmpty() || pass.isEmpty() || (!platformMode && code.isEmpty())) {
            showError(getString(R.string.enter_job_number) + " / " + getString(R.string.enter_password));
            return;
        }
        busy(true);
        CoreApp.Token = null;
        if (platformMode) {
            platformLogin(job, pass, codeField.getText().toString().trim());
        } else {
            hotelLogin(code, job, pass);
        }
    }

    private void hotelLogin(String code, String job, String pass) {
        HotelConfig.save(this, code);
        App.installerToken = null;
        CoreApp.queue().add(new GrmsRequest(Request.Method.POST, HotelConfig.server(this) + "users/login", response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if (!"success".equals(answer.optString("result"))) {
                    showError(answer.optString("error", "login failed"));
                    return;
                }
                CoreApp.Token = answer.getString("my_token");
                App.my_token = CoreApp.Token;
                rememberInstaller(answer.getJSONObject("user"));
                KeptLogin.save(this, CoreApp.Token, null);
                startSession();
            } catch (Exception e) {
                showError(String.valueOf(e.getMessage()));
            }
        }, error -> showError(error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("job_number", job);
                params.put("password", pass);
                params.put("department", "Installer");
                return params;
            }
        });
    }

    private void platformLogin(String user, String pass, String second) {
        Map<String, String> params = new HashMap<>();
        params.put("username", user);
        params.put("password", pass);
        if (!second.isEmpty()) {
            params.put("code", second);
        }
        CoreApp.queue().add(new InstallerRequest(Request.Method.POST, "login", null, params, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                App.installerToken = answer.getString("token");
                setupCard.setVisibility(View.GONE);
                codeField.setText("");
                JSONArray recovery = answer.optJSONArray("recovery_codes");
                if (recovery != null && recovery.length() > 0) {
                    StringBuilder sb = new StringBuilder(getString(R.string.recovery_message)).append("\n\n");
                    for (int i = 0; i < recovery.length(); i++) {
                        sb.append(recovery.getString(i)).append('\n');
                    }
                    busy(false);
                    new AlertDialog.Builder(act).setTitle(R.string.recovery_title).setMessage(sb.toString()).setCancelable(false)
                            .setPositiveButton(android.R.string.ok, (d, w) -> {
                                busy(true);
                                chooseHotel();
                            }).show();
                } else {
                    chooseHotel();
                }
            } catch (Exception e) {
                showError(String.valueOf(e.getMessage()));
            }
        }, error -> {
            JSONObject body = errorBody(error);
            if (body != null && body.optBoolean("second_step")) {
                // the second step: the first time the key of the authenticator app is given, afterwards only its code is asked
                JSONObject setup = body.optJSONObject("setup");
                if (setup != null) {
                    showSetup(setup.optString("secret"), setup.optString("uri"));
                }
                showError(getString(second.isEmpty() ? R.string.second_step_help : R.string.second_step_code));
                codeField.requestFocus();
                return;
            }
            showError(body != null ? body.optString("error", error.toString()) : error.toString());
        }));
    }

    private static JSONObject errorBody(com.android.volley.VolleyError error) {
        try {
            if (error.networkResponse != null && error.networkResponse.data != null) {
                return new JSONObject(new String(error.networkResponse.data, "UTF-8"));
            }
        } catch (Exception e) {
            // not a JSON answer
        }
        return null;
    }

    private static final int REQUEST_MAINTENANCE = 4711;

    @Override
    protected void onActivityResult(int requestCode, int resultCode, Intent data) {
        super.onActivityResult(requestCode, resultCode, data);
        if (requestCode == REQUEST_MAINTENANCE && App.installerToken != null) {
            busy(true);
            chooseHotel();
        }
    }

    // 1b. the hotels this installer may enter
    private void chooseHotel() {
        CoreApp.queue().add(new InstallerRequest(Request.Method.GET, "hotels", App.installerToken, null, response -> {
            try {
                JSONArray hotels = new JSONObject(response).getJSONArray("hotels");
                if (hotels.length() == 0) {
                    showError(getString(R.string.no_hotels));
                    return;
                }
                String[] names = new String[hotels.length()];
                for (int i = 0; i < hotels.length(); i++) {
                    names[i] = hotels.getJSONObject(i).getString("name") + "  (" + hotels.getJSONObject(i).getString("slug") + ")";
                }
                busy(false);
                new AlertDialog.Builder(act).setTitle(R.string.choose_hotel).setCancelable(false).setItems(names, (d, which) -> {
                    busy(true);
                    try {
                        enterHotel(hotels.getJSONObject(which).getString("slug"));
                    } catch (Exception e) {
                        showError(String.valueOf(e.getMessage()));
                    }
                }).setNeutralButton(R.string.menu_maintenance, (d, which) -> {
                    // the requests of all his hotels, without entering one; back here, the list of the hotels is shown again
                    startActivityForResult(new Intent(act, MaintenanceRequestsActivity.class), REQUEST_MAINTENANCE);
                }).show();
            } catch (Exception e) {
                showError(String.valueOf(e.getMessage()));
            }
        }, error -> {
            JSONObject body = errorBody(error);
            if (error.networkResponse != null && error.networkResponse.statusCode == 401) {
                App.installerToken = null;
            }
            showError(body != null ? body.optString("error", error.toString()) : error.toString());
        }));
    }

    // 1c. a token of the chosen hotel; from here on it is the same as the login of a hotel employee
    private void enterHotel(String slug) {
        Map<String, String> params = new HashMap<>();
        params.put("slug", slug);
        params.put("device_name", "installer app");
        CoreApp.queue().add(new InstallerRequest(Request.Method.POST, "enter", App.installerToken, params, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                HotelConfig.save(this, slug);
                App.ProjectHomes.clear();
                CoreApp.Token = answer.getString("my_token");
                App.my_token = CoreApp.Token;
                rememberInstaller(answer.getJSONObject("user"));
                KeptLogin.save(this, CoreApp.Token, App.installerToken);
                startSession();
            } catch (Exception e) {
                showError(String.valueOf(e.getMessage()));
            }
        }, error -> {
            JSONObject body = errorBody(error);
            showError(body != null ? body.optString("error", error.toString()) : error.toString());
        }));
    }

    // The installer is remembered (his name goes with the commands he gives to a control device) and the phone is registered for the pushes about the control devices
    private void rememberInstaller(JSONObject user) {
        try {
            com.ratco.checkin.Classes.User me = new com.ratco.checkin.Classes.User(user.getInt("id"), user.optString("name", ""), user.optInt("jobNumber", 0), user.optInt("mobile", 0), "Installer", "", user.optString("control", "all"), 1, CoreApp.Token);
            CoreApp.My_USER = me;
            Secure.prefs(this).edit().putString("user", new Gson().toJson(me)).apply();
            if (android.os.Build.VERSION.SDK_INT >= 33 && checkSelfPermission(android.Manifest.permission.POST_NOTIFICATIONS) != android.content.pm.PackageManager.PERMISSION_GRANTED) {
                requestPermissions(new String[]{android.Manifest.permission.POST_NOTIFICATIONS}, 301);
            }
            FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
                if (task.isSuccessful() && task.getResult() != null) {
                    com.ratco.checkin.Api.Push.registerToken(this, task.getResult());
                }
            });
        } catch (Exception e) {
            Log.d("push", "the installer could not be remembered: " + e.getMessage());
        }
    }

    // 2. the database and the account of the smart home cloud
    private void startSession() {
        CoreApp.MyProject = new Projects(0, HotelConfig.hotel(this), "", "", "", "", "no", "", HotelConfig.server(this));
        Session.prepare(this, false, new RequestCallback() {
            @Override
            public void onSuccess() {
                Projects p = CoreApp.MyProject;
                App.THE_PROJECT = new Project(0, p.projectName, "", "", p.TuyaUser, p.TuyaPassword, p.LockUser, p.LockPassword, p.Url);
                if (p.TuyaUser == null || p.TuyaUser.isEmpty()) {
                    // without a smart home account the devices cannot be programmed, but the control devices can still be seen and commanded
                    showError(getString(R.string.no_smart_account));
                    View controllersButton = findViewById(R.id.buttonOpenControllers);
                    controllersButton.setVisibility(View.VISIBLE);
                    controllersButton.setOnClickListener(v -> startActivity(new Intent(act, ControllersActivity.class)));
                    return;
                }
                logInFunction(App.THE_PROJECT);
            }

            @Override
            public void onFail(String error) {
                showError(error);
            }
        });
    }

    // 3. login to tuya and get the registered homes and get the the project homes, if there is no project home make one
    void logInFunction(Project p) {
        App.ProjectHomes.clear();
        String COUNTRY_CODE = "966";
        ThingHomeSdk.getUserInstance().loginWithEmail(COUNTRY_CODE, p.TuyaUser ,p.TuyaPassword , new ILoginCallback() {  //  "ratco.solution@gmail.com","Ratco@RDH"
            @Override
            public void onSuccess (User user) {
                Log.d("tuyaLoginResp","email: "+user.getEmail()+" uid: "+user.getUid());
                ThingHomeSdk.getHomeManagerInstance().queryHomeList(new IThingGetHomeListCallback() {
                    @Override
                    public void onError(String errorCode, String error) {
                        Log.d("tuyaLoginResp",error+" "+errorCode);
                        AlertDialog.Builder b = new AlertDialog.Builder(act);
                        b.setTitle("Tuya Login Error")
                                .setMessage("login to tuya failed \n "+error+" \n try again ?")
                                .setNegativeButton("Cancel", (dialogInterface, i) -> act.finish())
                                .setPositiveButton("Yes", (dialogInterface, i) -> logInFunction(App.THE_PROJECT))
                                .create().show();
                    }
                    @Override
                    public void onSuccess(List<HomeBean> homeBeans) {
                        //App.homeBeans = homeBeans ;
                        Homes = homeBeans ;
                        for(int i = 0; i< Homes.size(); i++) {
                            Log.d("tuyaHomeResp", Homes.get(i).getName());
                            if (Homes.get(i).getName().contains(App.THE_PROJECT.projectName)) {
                                App.ProjectHomes.add(new CheckInHome(Homes.get(i)));
                            }
                        }
                        if (!App.ProjectHomes.isEmpty()) {
                            Log.d("projectHomes",App.ProjectHomes.size()+" ");
                            for (CheckInHome c :App.ProjectHomes) {
                                Log.d("projectHomes",c.Home.getName()+" ");
                            }
                            Intent i = new Intent(act , Rooms.class);
                            act.startActivity(i);
                            act.finish();
                        }
                        else {
                            ThingHomeSdk.getHomeManagerInstance().createHome(App.THE_PROJECT.projectName, 0, 0,"ksa",new ArrayList<>(), new IThingHomeResultCallback() {
                                @Override
                                public void onSuccess(HomeBean bean) {
                                    App.ProjectHomes.add(new CheckInHome(bean));
                                    Intent i = new Intent(act , Rooms.class);
                                    act.startActivity(i);
                                    act.finish();
                                }
                                @Override
                                public void onError(String errorCode, String errorMsg) {
                                    // do something
                                    new MessageDialog(errorMsg+" "+errorCode,"Create Home Failed",act);
                                }
                            });
                        }
                    }
                });
            }

            @Override
            public void onError (String code, String error) {
                Log.d("tuyaLoginResp",error+" "+code);
                AlertDialog.Builder b = new AlertDialog.Builder(act);
                b.setTitle("Tuya Login Error")
                        .setMessage("login to tuya failed \n "+error+" \n try again ?")
                        .setNegativeButton("Cancel", (dialogInterface, i) -> act.finish()).setPositiveButton("Yes", (dialogInterface, i) -> logInFunction(App.THE_PROJECT)).create().show();
            }
        });
    }

    void getProjectHomes() {
        ThingHomeSdk.getHomeManagerInstance().queryHomeList(new IThingGetHomeListCallback() {
            @Override
            public void onError(String errorCode, String error) {
                Log.d("tuyaLoginResp",error+" "+errorCode);
                AlertDialog.Builder b = new AlertDialog.Builder(act);
                b.setTitle("Tuya Login Error")
                        .setMessage("login to tuya failed \n "+error+" \n try again ?")
                        .setNegativeButton("Cancel", (dialogInterface, i) -> act.finish())
                        .setPositiveButton("Yes", (dialogInterface, i) -> logInFunction(App.THE_PROJECT))
                        .create().show();
            }
            @Override
            public void onSuccess(List<HomeBean> homeBeans) {
                //App.homeBeans = homeBeans ;
                Homes = homeBeans ;
                for(int i = 0; i< Homes.size(); i++) {
                    Log.d("tuyaHomeResp", Homes.get(i).getName());
                    if (Homes.get(i).getName().contains(App.THE_PROJECT.projectName)) {
                        App.ProjectHomes.add(new CheckInHome(Homes.get(i)));
                    }
                }
                if (!App.ProjectHomes.isEmpty()) {
                    Log.d("projectHomes",App.ProjectHomes.size()+" ");
                    for (CheckInHome c :App.ProjectHomes) {
                        Log.d("projectHomes",c.Home.getName()+" ");
                    }
                    Intent i = new Intent(act , Rooms.class);
                    act.startActivity(i);
                    act.finish();
                }
                else {
                    ThingHomeSdk.getHomeManagerInstance().createHome(App.THE_PROJECT.projectName, 0, 0,"ksa",new ArrayList<>(), new IThingHomeResultCallback() {
                        @Override
                        public void onSuccess(HomeBean bean) {
                            App.ProjectHomes.add(new CheckInHome(bean));
                            Intent i = new Intent(act , Rooms.class);
                            act.startActivity(i);
                            act.finish();
                        }
                        @Override
                        public void onError(String errorCode, String errorMsg) {
                            // do something
                            new MessageDialog(errorMsg+" "+errorCode,"Create Home Failed",act);
                        }
                    });
                }
            }
        });
    }

}
