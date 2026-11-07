package com.ratco.checkin.Activities;

import android.app.Activity;
import android.content.Intent;
import android.os.Bundle;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.TextView;

import androidx.appcompat.app.AppCompatActivity;

import com.android.volley.Request;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.ratco.checkin.Api.DeviceSession;
import com.ratco.checkin.Api.GrmsRequest;
import com.ratco.checkin.Api.HotelConfig;
import com.ratco.checkin.Classes.ControlDevice;
import com.ratco.checkin.Classes.LocalDataStore;
import com.ratco.checkin.Classes.PROJECT;
import com.ratco.checkin.Classes.Tuya;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.R;
import com.thingclips.smart.android.user.api.ILoginCallback;
import com.thingclips.smart.android.user.bean.User;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.callback.IThingGetHomeListCallback;

import org.json.JSONObject;

import java.util.HashMap;
import java.util.List;
import java.util.Map;

/**
 * The first start of a control device: the installer types the code of the hotel and the job number and the password of an administrator (or reception) of
 * the hotel, once. The device is added on the server and gets its own tokens (kept encrypted); the password of the employee is not kept.
 * The next starts need nobody.
 */
public class Login extends AppCompatActivity {

    private Activity act;
    private EditText hotelCode, jobNumber, password;
    LinearLayout loadingLayout, loginLayout;
    public static LocalDataStore storage;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.login);
        act = this;
        hotelCode = findViewById(R.id.editHotelCode);
        jobNumber = findViewById(R.id.editJobNumber);
        password = findViewById(R.id.editTextTextPersonName);
        loadingLayout = findViewById(R.id.loading_layout);
        loginLayout = findViewById(R.id.login_layout);
        storage = new LocalDataStore();
        MyApp.setLocalStorage(storage);
        CoreApp.sessionEnding = false;
        findViewById(R.id.button).setOnClickListener(v -> setup());
        boot();
    }

    // a device that was set up goes on without anybody; a new one asks for the installer
    void boot() {
        showCaption(getResources().getString(R.string.loading));
        if (HotelConfig.exists(this) && DeviceSession.isPaired(this)) {
            DeviceSession.ensureReady(this, new RequestCallback() {
                @Override
                public void onSuccess() {
                    goToRooms();
                }

                @Override
                public void onFail(String error) {
                    // without the server the device works on what it has saved (the rooms and the devices)
                    if (MyApp.My_PROJECT != null && MyApp.controlDeviceMe != null) {
                        goToRooms();
                    }
                    else {
                        prepareLoginLayout();
                        showError(error);
                    }
                }
            });
        }
        else {
            prepareLoginLayout();
        }
        if (getIntent().getBooleanExtra("expired", false)) {
            showError(getString(R.string.session_ended));
        }
    }

    void prepareLoginLayout() {
        showCaption(getResources().getString(R.string.login));
        loadingLayout.setVisibility(View.GONE);
        loginLayout.setVisibility(View.VISIBLE);
        hotelCode.setText(HotelConfig.hotel(this));
    }

    // the installer: login of an administrator, the device is added, the staff token is thrown away
    void setup() {
        showError("");
        final String code = hotelCode.getText().toString().trim();
        final String job = jobNumber.getText().toString().trim();
        final String pass = password.getText().toString();
        if (code.isEmpty() || job.isEmpty() || pass.isEmpty()) {
            showError(getString(R.string.enter_hotel_code) + " / " + getString(R.string.enter_job_number) + " / " + getString(R.string.enter_password));
            return;
        }
        HotelConfig.save(this, code);
        showCaption(getString(R.string.loading));
        String loginUrl = HotelConfig.server(this) + "users/login";
        CoreApp.Token = null;
        CoreApp.queue().add(new GrmsRequest(Request.Method.POST, loginUrl, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if (!"success".equals(answer.optString("result"))) {
                    showError(answer.optString("error", "login failed"));
                    return;
                }
                final String staffToken = answer.getString("my_token");
                CoreApp.Token = staffToken;
                addDevice(staffToken);
            } catch (Exception e) {
                showError(e.getMessage());
            }
        }, error -> showError(error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("job_number", job);
                params.put("password", pass);
                return params;
            }
        });
    }

    private void addDevice(String staffToken) {
        showCaption(getString(R.string.addControlDevice));
        String url = HotelConfig.server(this) + "roomsManagement/addControlDevice";
        CoreApp.queue().add(new GrmsRequest(Request.Method.GET, url, response -> {
            try {
                JSONObject answer = new JSONObject(response);
                if (!"success".equals(answer.optString("result"))) {
                    showError(answer.optString("error", "the device could not be added"));
                    return;
                }
                ControlDevice device = new ControlDevice(answer.getJSONObject("device"));
                // the staff login is not needed any more: it ends, the device works with its own tokens
                DeviceSession.endStaffSession(this, staffToken);
                DeviceSession.savePair(this, device.id, answer);
                MyApp.controlDeviceMe = device;
                MyApp.My_PROJECT = PROJECT.fromConfig(this);
                storage.saveControlDevice(device, "controlDevice");
                storage.saveProject(MyApp.My_PROJECT, "project");
                storage.saveBoolean(true, "firstRun");
                connect(device);
            } catch (Exception e) {
                showError(e.getMessage());
            }
        }, error -> showError(error.toString())));
    }

    // the database, the account of the smart home, the homes: then the rooms
    private void connect(ControlDevice device) {
        showCaption("database");
        DeviceSession.firebaseSignIn(this, new RequestCallback() {
            @Override
            public void onSuccess() {
                DatabaseReference myRef = FirebaseDatabase.getInstance().getReference(MyApp.My_PROJECT.projectName + "/ServerDevices/" + device.name);
                device.addControlDeviceToFirebase(myRef);
                showCaption("login to T");
                DeviceSession.loadSmartAccount(new RequestCallback() {
                    @Override
                    public void onSuccess() {
                        Tuya.loginTuya(MyApp.My_PROJECT, new ILoginCallback() {
                            @Override
                            public void onSuccess(User user) {
                                showCaption(getString(R.string.gettingHomes));
                                MyApp.TuyaUser = user;
                                Tuya.getProjectHomes(MyApp.My_PROJECT, new IThingGetHomeListCallback() {
                                    @Override
                                    public void onSuccess(List<HomeBean> homeBeans) {
                                        MyApp.PROJECT_HOMES = homeBeans;
                                        goToRooms();
                                    }

                                    @Override
                                    public void onError(String errorCode, String error) {
                                        showError("getting tuya homes failed \n" + error);
                                    }
                                });
                            }

                            @Override
                            public void onError(String code, String error) {
                                showError("login tuya failed \n" + error);
                            }
                        });
                    }

                    @Override
                    public void onFail(String error) {
                        // no smart home account for this hotel: the rooms still open
                        android.widget.Toast.makeText(act, error, android.widget.Toast.LENGTH_LONG).show();
                        goToRooms();
                    }
                });
            }

            @Override
            public void onFail(String error) {
                showError("database sign in failed \n" + error);
            }
        });
    }

    void goToRooms() {
        if (MyApp.My_PROJECT != null) {
            Intent i = new Intent(act, Rooms.class);
            act.startActivity(i);
            act.finish();
        }
    }

    void showCaption(String state) {
        TextView caption = findViewById(R.id.textView28);
        caption.setText(state);
    }

    void showError(String error) {
        loadingLayout.setVisibility(View.GONE);
        loginLayout.setVisibility(View.VISIBLE);
        TextView errorText = findViewById(R.id.textView);
        errorText.setText(error);
    }
}
