package com.ratco.checkin.Activities;

import com.ratco.checkin.Api.GrmsRequest;
import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.ActivityManager;
import android.app.AlarmManager;
import android.app.AlertDialog;
import android.app.Dialog;
import android.app.PendingIntent;
import android.app.admin.DevicePolicyManager;
import android.content.ComponentName;
import android.content.Context;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.drawable.Drawable;
import android.os.Bundle;
import android.os.Process;
import android.util.Log;
import android.view.View;
import android.view.Window;
import android.widget.Button;
import android.widget.EditText;
import android.widget.GridView;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;
import androidx.annotation.NonNull;
import androidx.appcompat.app.AppCompatActivity;
import androidx.core.app.ActivityCompat;
import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.messaging.FirebaseMessaging;
import com.ratco.checkin.Adapters.Devices_Adapter;
import com.ratco.checkin.Adapters.Rooms_Adapter_Base;
import com.ratco.checkin.Classes.Building;
import com.ratco.checkin.Classes.DBs.DevicesDataDB;
import com.ratco.checkin.Classes.DBs.LockDB;
import com.ratco.checkin.Classes.DBs.PropertyDB;
import com.ratco.checkin.Classes.DefaultExceptionHandler;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Classes.Floor;
import com.ratco.checkin.Classes.LocalDataStore;
import com.ratco.checkin.Classes.PROJECT_VARIABLES;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Tuya;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Dialogs.loadingDialog;
import com.ratco.checkin.Interfaces.CreteMoodsCallBack;
import com.ratco.checkin.Interfaces.DevicesListenerWatcherCallback;
import com.ratco.checkin.Interfaces.GerRoomsCallback;
import com.ratco.checkin.Interfaces.GetBuildingsCallback;
import com.ratco.checkin.Interfaces.GetDevicesCallback;
import com.ratco.checkin.Interfaces.GetFloorsCallback;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.getDeviceDataCallback;
import com.ratco.checkin.CoreApp;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.Services.MyDeviceAdminReceiver;
import com.ratco.checkin.Services.ServerService;
import com.ratco.checkin.Services.checkWorkingReceiver;
import com.thingclips.smart.android.user.api.ILoginCallback;
import com.thingclips.smart.android.user.bean.User;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.callback.IThingGetHomeListCallback;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import org.json.JSONException;
import org.json.JSONObject;
import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Objects;
import java.util.Timer;
import java.util.TimerTask;
import com.ratco.checkin.R;

public class Rooms extends AppCompatActivity {
    GridView devicesListView , roomsListView ;
    Activity act ;
    //static ArrayList<LockObj> Locks ;
    //public static AccountInfo acc;
    static List<CheckinDevice> Devices ;
    static FirebaseDatabase database ;
    private LockDB lockDB ;
    Button toggle , resetDevices ;
    LinearLayout btnSLayout,mainLogo ;
    static RequestQueue MessagesQueue;
    loadingDialog loading;
    static RequestQueue REQ, REQ1 , CLEANUP_QUEUE , LAUNDRY_QUEUE , CHECKOUT_QUEUE ,DND_Queue,FirebaseTokenRegister ;
    static List<SceneBean> SCENES ;
    static List<String> IMAGES ;
    static DatabaseReference ServerDevice , ProjectVariablesRef , DevicesControls , ProjectDevices  ;
    static List<String> DoorSensor_Open,DoorSensor_Close;
    LocalDataStore storage;
    DevicesDataDB db;
    boolean alarmSet = false;
    public static TextView actionsNow;
    PropertyDB pDB;
    public static boolean activityRunning = false;


    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.rooms);
        Log.d("bootingOp","on create");
        setActivity();
        setActivityActions(act);
        getFirebaseTokenContinually();
        PendingIntent pIntent = PendingIntent.getActivity(MyApp.app.getBaseContext(), 0,new Intent(getIntent()), PendingIntent.FLAG_IMMUTABLE);
        Thread.setDefaultUncaughtExceptionHandler(new DefaultExceptionHandler(this,pIntent));
        // work by activity
        //gettingAndPreparingData(act);


        // work by foreground service
        Log.d("ServiceLife", "starting service");
        Intent i = new Intent(act, ServerService.class);
        i.setAction("start");
        if (!ServerService.isWorking) {
            startForegroundService(i);
        }

        if (ActivityCompat.checkSelfPermission(act,Manifest.permission.SYSTEM_ALERT_WINDOW) != PackageManager.PERMISSION_GRANTED) {
            act.requestPermissions(new String[]{Manifest.permission.SYSTEM_ALERT_WINDOW},200);
        }
        //requestTaskLock();
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions, @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        if (requestCode == 10) {
            if (permissions[0].equals(Manifest.permission.REBOOT)) {
                if (grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                    Log.d("workingAlarm","permission accept");
                    setKeepAppAliveAlarm(act);
                }
            }
        }
        else if (requestCode == 200) {
            if (permissions[0].equals(Manifest.permission.SYSTEM_ALERT_WINDOW)) {
                if (grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                    Log.d("workingAlarm","permission accept");
                }
            }
        }
    }

    @Override
    protected void onResume() {
        super.onResume();
        hideSystemUI();
        activityRunning = true;
    }

    @Override
    protected void onStop() {
        super.onStop();
        activityRunning = false;
    }


    private void setActivity() {
        act = this ;
        MyApp.Activities.add(act);
        db = new DevicesDataDB(act);
        pDB = new PropertyDB(act);
        defineViews();
        defineRequestQueues();
        defineLists();
        //iTuyaDeviceMultiControl = TuyaHomeSdk.getDeviceMultiControlInstance();
        setFirebaseReferences();
        //hideSystemUI();
        lockDevice();
        login();
        startRoomsWatcher();
        askBatteryExemption();
//setServerDeviceRunningFunction();
        Log.d("bootingOp","set activity");
    }

    // The service loads the rooms; the screen shows them as soon as they are there (before the smart home login finishes) and draws them again when something changes.
    private final android.os.Handler uiHandler = new android.os.Handler(android.os.Looper.getMainLooper());
    private com.ratco.checkin.Adapters.Rooms_Adapter_Base roomsAdapter;

    private void startRoomsWatcher() {
        com.ratco.checkin.Classes.RoomEvents.setListener(this::redrawRooms);
        uiHandler.post(new Runnable() {
            @Override
            public void run() {
                if (MyApp.ROOMS != null && !MyApp.ROOMS.isEmpty() && (roomsAdapter == null || roomsAdapter.list != MyApp.ROOMS)) {
                    roomsAdapter = new com.ratco.checkin.Adapters.Rooms_Adapter_Base(MyApp.ROOMS, act);
                    roomsListView.setAdapter(roomsAdapter);
                    // touching a room opens its events
                    roomsListView.setOnItemClickListener((parent, view, position, id) -> {
                        if (projectLocked()) {
                            return;
                        }
                        startActivity(new Intent(act, EventsActivity.class).putExtra("room", MyApp.ROOMS.get(position).RoomNumber));
                    });
                }
                redrawRooms();
                uiHandler.postDelayed(this, 3000);
            }
        });
    }

    public void openMaintenance(View view) {
        startActivity(new Intent(act, MaintenanceActivity.class));
    }

    private void addChip(android.widget.LinearLayout strip, String text, int state) {
        // state: 0 neutral, 1 good, 2 warning, 3 bad
        TextView chip = new TextView(this);
        chip.setText(text);
        chip.setTextSize(12);
        chip.setTextColor(androidx.core.content.ContextCompat.getColor(this, state == 0 ? R.color.ds_text_secondary : R.color.ds_on_status));
        chip.setPadding(dp(10), dp(4), dp(10), dp(4));
        android.graphics.drawable.GradientDrawable bg = new android.graphics.drawable.GradientDrawable();
        bg.setCornerRadius(dp(12));
        bg.setColor(androidx.core.content.ContextCompat.getColor(this, state == 1 ? R.color.ds_ready : (state == 2 ? R.color.ds_progress : (state == 3 ? R.color.ds_urgent : R.color.ds_card))));
        if (state == 0) {
            bg.setStroke(dp(1), androidx.core.content.ContextCompat.getColor(this, R.color.ds_outline));
        }
        chip.setBackground(bg);
        android.widget.LinearLayout.LayoutParams lp = new android.widget.LinearLayout.LayoutParams(android.view.ViewGroup.LayoutParams.WRAP_CONTENT, android.view.ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.setMarginEnd(dp(6));
        strip.addView(chip, lp);
    }

    private int dp(int v) {
        return (int) (v * getResources().getDisplayMetrics().density);
    }

    private String ago(long time) {
        long m = (System.currentTimeMillis() - time) / 60000;
        return m < 1 ? "now" : (m < 60 ? m + " min" : (m / 60) + " h");
    }

    // the strip of the state: the network, the database, the smart home, the events, the test of the events, the devices and the heartbeat of this device
    private void updateHealth() {
        android.widget.LinearLayout strip = findViewById(R.id.healthStrip);
        if (strip == null) {
            return;
        }
        strip.removeAllViews();
        boolean net = false;
        try {
            android.net.ConnectivityManager cm = (android.net.ConnectivityManager) getSystemService(CONNECTIVITY_SERVICE);
            android.net.NetworkCapabilities c = cm.getNetworkCapabilities(cm.getActiveNetwork());
            net = c != null && c.hasCapability(android.net.NetworkCapabilities.NET_CAPABILITY_VALIDATED);
        } catch (Exception ignored) {
        }
        addChip(strip, "Internet", net ? 1 : 3);
        addChip(strip, "Database", com.ratco.checkin.Classes.Health.firebaseConnected ? 1 : 3);
        boolean booted = com.ratco.checkin.Classes.Health.booted;
        addChip(strip, "Smart home", booted ? 1 : (MyApp.TuyaUser != null ? 2 : 3));
        if (booted) {
            long minutes = (System.currentTimeMillis() - com.ratco.checkin.Classes.Tuya.LastListenersActionTime) / 60000;
            addChip(strip, "Events " + minutes + " min ago", !com.ratco.checkin.Classes.Tuya.ListenersWorking ? 3 : (minutes < 10 ? 1 : 2));
            long ok = com.ratco.checkin.Classes.Health.canaryOkAt;
            long bad = com.ratco.checkin.Classes.Health.canaryFailedAt;
            if (ok == 0 && bad == 0) {
                addChip(strip, "Test: waiting", 0);
            } else if (bad > ok) {
                addChip(strip, "Test failed " + ago(bad), 3);
            } else {
                addChip(strip, "Test ok " + ago(ok) + " (" + com.ratco.checkin.Classes.Health.canaryMs + " ms)", 1);
            }
            int total = com.ratco.checkin.Classes.Health.total;
            int online = com.ratco.checkin.Classes.Health.online;
            String offlineNames = com.ratco.checkin.Classes.Health.offlineNames;
            addChip(strip, "Devices " + online + "/" + total + (online < total && !offlineNames.isEmpty() ? " (offline: " + offlineNames + ")" : ""), total == 0 ? 0 : (online == total ? 1 : (online * 10 >= total * 9 ? 2 : 3)));
        }
        long beat = System.currentTimeMillis() - com.ratco.checkin.Services.ServerService.lastHeartbeat;
        addChip(strip, "Service " + (beat < 150000 ? "running" : "stopped"), beat < 150000 ? 1 : 3);
    }

    public void openEvents(View view) {
        startActivity(new Intent(act, EventsActivity.class));
    }

    // the system is asked (once a week at most, only while it is not allowed yet) to let the app work without the limits of the battery saver
    @android.annotation.SuppressLint("BatteryLife")
    private void askBatteryExemption() {
        try {
            android.os.PowerManager pm = (android.os.PowerManager) getSystemService(POWER_SERVICE);
            android.content.SharedPreferences p = getSharedPreferences("watchdog", MODE_PRIVATE);
            long week = 7L * 24 * 60 * 60 * 1000;
            if (pm.isIgnoringBatteryOptimizations(getPackageName()) || System.currentTimeMillis() - p.getLong("batteryAsked", 0) < week) {
                return;
            }
            p.edit().putLong("batteryAsked", System.currentTimeMillis()).apply();
            Intent i = new Intent(android.provider.Settings.ACTION_REQUEST_IGNORE_BATTERY_OPTIMIZATIONS);
            i.setData(android.net.Uri.parse("package:" + getPackageName()));
            startActivity(i);
        } catch (Exception e) {
            Log.d("bootingOp", "battery exemption failed " + e.getMessage());
        }
    }

    private void redrawRooms() {
        updateHealth();
        if (roomsAdapter != null) {
            roomsAdapter.notifyDataSetChanged();
        }
        TextView summary = findViewById(R.id.roomsSummary);
        if (summary != null && MyApp.ROOMS != null) {
            int occupied = 0;
            for (com.ratco.checkin.Classes.Room r : MyApp.ROOMS) {
                if (r.roomStatus == 2) {
                    occupied++;
                }
            }
            summary.setText(MyApp.ROOMS.size() + " rooms · " + occupied + " occupied");
        }
    }

    @Override
    protected void onDestroy() {
        uiHandler.removeCallbacksAndMessages(null);
        com.ratco.checkin.Classes.RoomEvents.setListener(null);
        super.onDestroy();
    }

    void setActivityActions(Activity act) {
        // the screen is released by an administrator of the hotel (job number and password): his login ends at once.
        // Touching the logo of the hotel for a long time asks for it (the buttons are hidden while the project is locked).
        View.OnLongClickListener release = v -> {
            com.ratco.checkin.Api.StaffAuth.ask(act, staffToken -> {
                com.ratco.checkin.Api.DeviceSession.endStaffSession(act, staffToken);
                lockDB.modifyValue("off");
                showLock(false);
            });
            return false;
        };
        mainLogo.setOnLongClickListener(release);
        findViewById(R.id.imageView2).setOnLongClickListener(release);
        findViewById(R.id.hotelName).setOnLongClickListener(release);
    }

    // The lock of the project: the rooms stay on the screen with what they are doing, the buttons of the top are hidden and a room does not open its events.
    void showLock(boolean locked) {
        roomsListView.setVisibility(View.VISIBLE);
        devicesListView.setVisibility(View.GONE);
        mainLogo.setVisibility(View.GONE);
        btnSLayout.setVisibility(View.VISIBLE);
        findViewById(R.id.actionButtonsRow).setVisibility(locked ? View.GONE : View.VISIBLE);
    }

    boolean projectLocked() {
        return lockDB != null && !lockDB.getLockValue().equals("off");
    }

    void lockDevice() {
        lockDB = new LockDB(act);
        if (!lockDB.isLoggedIn()) {
            lockDB.removeAll();
            lockDB.insertLock("off");
        }
        showLock(projectLocked());
    }

    void setFirebaseReferences() {
        database = FirebaseDatabase.getInstance();//https://hotelservices-ebe66.firebaseio.com/
        ServerDevice = database.getReference(MyApp.My_PROJECT.projectName+"/ServerDevices/"+MyApp.controlDeviceMe.name);
        ProjectVariablesRef = database.getReference(MyApp.My_PROJECT.projectName+"/ProjectVariables");
        DevicesControls = database.getReference(MyApp.My_PROJECT.projectName+"/DevicesControls");
        ProjectDevices = database.getReference(MyApp.My_PROJECT.projectName+"/Devices");
    }

    void defineViews() {
        actionsNow = findViewById(R.id.textView26);
        toggle = findViewById(R.id.button9);
        mainLogo = findViewById(R.id.logoLyout) ;
        resetDevices = findViewById(R.id.button2);
        btnSLayout = findViewById(R.id.btnsLayout);
        roomsListView = findViewById(R.id.RoomsListView);
        devicesListView = findViewById(R.id.DevicesListView);
        TextView hotelName = findViewById(R.id.hotelName);
        hotelName.setText(MyApp.My_PROJECT.projectName);
        TextView ProjectName = findViewById(R.id.textView6);
        String x = "Project "+MyApp.My_PROJECT.projectName+" is Running";
        ProjectName.setText(x);
        mainLogo.setVisibility(View.GONE);
        roomsListView.setVisibility(View.VISIBLE);
        devicesListView.setVisibility(View.GONE);
        setActionText("Welcome",act);
        storage = new LocalDataStore();
    }

    void defineRequestQueues() {
        REQ = Volley.newRequestQueue(act);
        REQ1 = Volley.newRequestQueue(act);
        CLEANUP_QUEUE = Volley.newRequestQueue(act);
        LAUNDRY_QUEUE = Volley.newRequestQueue(act);
        CHECKOUT_QUEUE = Volley.newRequestQueue(act);
        DND_Queue = Volley.newRequestQueue(act);
        MessagesQueue = Volley.newRequestQueue(act);
    }

    void defineLists() {
        SCENES = new ArrayList<>();
        //Locks = new ArrayList<>();
        Devices = new ArrayList<>();
        DoorSensor_Open = new ArrayList<>();
        DoorSensor_Open.add("open");
        DoorSensor_Open.add("true");
        DoorSensor_Close = new ArrayList<>();
        DoorSensor_Close.add("closed"); DoorSensor_Close.add("false"); DoorSensor_Close.add("close");
    }
    //_________________________________________________________

    void gettingAndPreparingData(Activity act) {
        Log.d("bootingOp","getting data");
        loading = new loadingDialog(act);
        PROJECT_VARIABLES.getProjectVariables(REQ,new RequestCallback() {
            @Override
            public void onSuccess() {
                Log.d("bootingOp","variables done");
                //PROJECT_VARIABLES.setProjectVariablesFirebaseListeners();
                Building.getBuildings(REQ,pDB, new GetBuildingsCallback() {
                    @Override
                    public void onSuccess(List<Building> buildings) {
                        Log.d("bootingOp","buildings done "+buildings.size());
                        MyApp.Buildings = buildings;
                        Floor.getFloors(REQ,pDB, new GetFloorsCallback() {
                            @Override
                            public void onSuccess(List<Floor> floors) {
                                Log.d("bootingOp","floors done "+floors.size());
                                MyApp.Floors = floors;
                                MyApp.controlDeviceMe.getMyRooms(ServerDevice,REQ,pDB, new GerRoomsCallback() {
                                    @Override
                                    public void onSuccess(List<Room> rooms) {
                                        Log.d("bootingOp","rooms done "+rooms.size());
                                        MyApp.ROOMS = rooms;
                                        Room.sortRoomsByNumber(MyApp.ROOMS);
                                        Room.setRoomsBuildingsAndFloors(MyApp.ROOMS,MyApp.Buildings,MyApp.Floors);
                                        Room.setRoomsFireRooms(MyApp.ROOMS,database);
                                        TextView hotelName = act.findViewById(R.id.hotelName);
                                        hotelName.setText(MessageFormat.format("{0} {1} room", MyApp.My_PROJECT.projectName, MyApp.ROOMS.size()));
                                        Tuya.loginTuya(MyApp.My_PROJECT, new ILoginCallback() {
                                            @Override
                                            public void onSuccess(User user) {
                                                Log.d("bootingOp","tuya login done");
                                                MyApp.TuyaUser = user;
                                                Tuya.getProjectHomes(MyApp.My_PROJECT,new IThingGetHomeListCallback() {
                                                    @Override
                                                    public void onSuccess(List<HomeBean> homeBeans) {
                                                        Log.d("bootingOp","tuya project homes done "+homeBeans.size());
                                                        MyApp.PROJECT_HOMES = homeBeans;
                                                        Tuya.getDevices(homeBeans,MyApp.ROOMS, MyApp.suites, new GetDevicesCallback() {
                                                            @Override
                                                            public void devices(List<CheckinDevice> devices) {
                                                                Log.d("bootingOp","tuya devices done "+devices.size());
                                                                Devices = devices;
                                                                Tuya.gettingInitialDevicesData(act,Devices,db, new getDeviceDataCallback() {
                                                                    @Override
                                                                    public void onSuccess() {
                                                                        Log.d("bootingOp","getting initial done");
                                                                        for (String s :Tuya.devicesIds) {
                                                                            Log.d("devicesIds",s);
                                                                        }
                                                                        Log.d("devicesIds",Tuya.devicesIds.size()+" "+Devices.size());
                                                                        settingInitialDevicesData(Devices, new RequestCallback() {
                                                                            @Override
                                                                            public void onSuccess() {
                                                                                actionsNow = act.findViewById(R.id.textView26);
                                                                                showRooms(act);
                                                                                showDevices(act);
                                                                                setAllListeners(actionsNow);
                                                                                loading.stop();
                                                                                Tuya.setDevicesListenersWatcher(Devices,setDevicesListenersCallback());
                                                                                Log.d("bootingOp","finish");
                                                                            }

                                                                            @Override
                                                                            public void onFail(String error) {

                                                                            }
                                                                        });

                                                                    }

                                                                    @Override
                                                                    public void onError(String error) {
                                                                        loading.stop();
                                                                        createRestartConfirmationDialog(act,"getting devices failed \n"+error);
                                                                    }
                                                                });

                                                            }

                                                            @Override
                                                            public void onError(String error) {
                                                                loading.stop();
                                                                createRestartConfirmationDialog(act,"getting devices failed \n"+error);
                                                            }
                                                        });
//                                                        boolean firstRun = storage.getBoolean("firstRun");
//                                                        if (firstRun) {
//                                                            Tuya.getDevices(homeBeans,MyApp.ROOMS, new GetDevicesCallback() {
//                                                                @Override
//                                                                public void devices(List<CheckinDevice> devices) {
//                                                                    Log.d("bootingOp","tuya devices done "+devices.size());
//                                                                    Devices = devices;
//
//                                                                    Tuya.gettingInitialDevicesData(act,Devices,db, new getDeviceDataCallback() {
//                                                                        @Override
//                                                                        public void onSuccess() {
//                                                                            Log.d("bootingOp","getting initial done");
//                                                                            for (String s :Tuya.devicesIds) {
//                                                                                Log.d("devicesIds",s);
//                                                                            }
//                                                                            Log.d("devicesIds",Tuya.devicesIds.size()+" "+Devices.size());
//                                                                            settingInitialDevicesData(Devices);
//                                                                            TextView actionsNow = act.findViewById(R.id.textView26);
//                                                                            showRooms(act);
//                                                                            showDevices(act);
//                                                                            setAllListeners(actionsNow);
//                                                                            getSceneBGs();
//                                                                            loading.stop();
//                                                                            Tuya.setDevicesListenersWatcher(act);
//                                                                            Log.d("bootingOp","finish");
//                                                                        }
//
//                                                                        @Override
//                                                                        public void onError(String error) {
//                                                                            loading.stop();
//                                                                            createRestartConfirmationDialog(act,"getting devices failed \n"+error);
//                                                                        }
//                                                                    });
//
//                                                                }
//
//                                                                @Override
//                                                                public void onError(String error) {
//                                                                    loading.stop();
//                                                                    createRestartConfirmationDialog(act,"getting devices failed \n"+error);
//                                                                }
//                                                            });
//                                                        }
//                                                        else {
//                                                            Tuya.getLocalDevices(homeBeans, MyApp.ROOMS, new ArrayList<>(), new GetDevicesCallback() {
//                                                                @Override
//                                                                public void devices(List<CheckinDevice> devices) {
//                                                                    Log.d("bootingOp","tuya devices done locally "+devices.size());
//                                                                    Devices = devices;
//
//                                                                    Tuya.gettingInitialDevicesData(act,Devices,db, new getDeviceDataCallback() {
//                                                                        @Override
//                                                                        public void onSuccess() {
//                                                                            Log.d("bootingOp","getting initial done");
//                                                                            for (String s :Tuya.devicesIds) {
//                                                                                Log.d("devicesIds",s);
//                                                                            }
//                                                                            Log.d("devicesIds",Tuya.devicesIds.size()+" "+Devices.size());
//                                                                            settingInitialDevicesData(Devices);
//                                                                            TextView actionsNow = act.findViewById(R.id.textView26);
//                                                                            showRooms(act);
//                                                                            showDevices(act);
//                                                                            setAllListeners(actionsNow);
//                                                                            getSceneBGs();
//                                                                            loading.stop();
//                                                                            Tuya.setDevicesListenersWatcher(act);
//                                                                            Log.d("bootingOp","finish");
//                                                                        }
//
//                                                                        @Override
//                                                                        public void onError(String error) {
//                                                                            loading.stop();
//                                                                            createRestartConfirmationDialog(act,"getting devices failed \n"+error);
//                                                                        }
//                                                                    });
//                                                                }
//
//                                                                @Override
//                                                                public void onError(String error) {
//
//                                                                }
//                                                            });
//                                                        }
                                                    }

                                                    @Override
                                                    public void onError(String errorCode, String error) {
                                                        loading.stop();
                                                        createRestartConfirmationDialog(act,"getting homes failed \n"+error);
                                                    }
                                                });
                                            }

                                            @Override
                                            public void onError(String code, String error) {
                                                loading.stop();
                                                createRestartConfirmationDialog(act,"login tuya failed \n"+error);
                                            }
                                        });
                                    }

                                    @Override
                                    public void onError(String error) {
                                        loading.stop();
                                        createRestartConfirmationDialog(act,"getting rooms failed \n"+error);
                                    }
                                });
                            }

                            @Override
                            public void onError(String error) {
                                loading.stop();
                                createRestartConfirmationDialog(act,"getting floors failed \n"+error);
                            }
                        });
                    }

                    @Override
                    public void onError(String error) {
                        loading.stop();
                        createRestartConfirmationDialog(act,"getting buildings failed \n"+error);
                    }
                });
            }

            @Override
            public void onFail(String error) {
                loading.stop();
                createRestartConfirmationDialog(act,"getting project variables failed \n"+error);
            }
        });
    }

    static void setAllListeners(TextView actionsNow) {
        Log.d("bootingOp","setting listeners");
        Room.setRoomsDevicesListener(MyApp.ROOMS,actionsNow,CLEANUP_QUEUE,LAUNDRY_QUEUE,CHECKOUT_QUEUE);
        Room.setRoomsFireRoomsListener(MyApp.ROOMS);
        Room.setRoomsFireRoomsDevicesControlListener(MyApp.ROOMS);
    }

    static void showRooms(Activity act) {
        GridView roomsListView = act.findViewById(R.id.RoomsListView);
        Rooms_Adapter_Base adapterRooms = new Rooms_Adapter_Base(MyApp.ROOMS,act);
        act.runOnUiThread(() -> roomsListView.setAdapter(adapterRooms));
    }

    static void showDevices(Activity act) {
        GridView devicesListView = act.findViewById(R.id.DevicesListView);
        Devices_Adapter adapterDevices = new Devices_Adapter(Devices,act);
        act.runOnUiThread(() -> devicesListView.setAdapter(adapterDevices));
        devicesListView.setAdapter(adapterDevices);
    }

    void sendRegistrationToServer(String token) {
        String url = MyApp.My_PROJECT.url + "roomsManagement/modifyServerDeviceFirebaseToken" ;
        StringRequest re  = new GrmsRequest(Request.Method.POST, url, response -> Log.d("tokenRegister" , response), error -> Log.d("tokenRegister" , error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> par = new HashMap<>();
                par.put("token" , token);
                par.put("device_id", String.valueOf(MyApp.controlDeviceMe.id));
                return par;
            }
        };
        if (FirebaseTokenRegister == null) {
            FirebaseTokenRegister = Volley.newRequestQueue(act) ;
        }
        FirebaseTokenRegister.add(re);
    }

    public void toggleRoomsDevices(View view) {
        hideSystemUI();
        if (roomsListView.getVisibility() == View.VISIBLE) {
            roomsListView.setVisibility(View.GONE);
            devicesListView.setVisibility(View.VISIBLE);
            Button b = (Button) view;
            b.setText(getResources().getString(R.string.rooms));
            @SuppressLint("UseCompatLoadingForDrawables") Drawable d = getResources().getDrawable(R.drawable.ic_baseline_bedroom_child_24,null);
            b.setCompoundDrawablesWithIntrinsicBounds(null,null,d,null);
        }
        else if (roomsListView.getVisibility() == View.GONE) {
            roomsListView.setVisibility(View.VISIBLE);
            devicesListView.setVisibility(View.GONE);
            Button b = (Button) view;
            b.setText(getResources().getString(R.string.devices));
            @SuppressLint("UseCompatLoadingForDrawables") Drawable d = getResources().getDrawable(R.drawable.ic_baseline_podcasts_24,null);
            b.setCompoundDrawablesWithIntrinsicBounds(null,null,d,null);
        }
    }

    public void lockAndUnlock(View view) {
        hideSystemUI();
        if (lockDB.getLockValue().equals("off")) {
            lockDB.modifyValue("on");
            showLock(true);
        }
        else {
            // the buttons are hidden while it is locked: it is released with the long touch on the logo (an administrator), not with this button
            lockDB.modifyValue("off");
            showLock(false);
        }
    }

    private void hideSystemUI() {
        // Enables regular immersive mode.
        // For "lean back" mode, remove SYSTEM_UI_FLAG_IMMERSIVE.
        // Or for "sticky immersive," replace it with SYSTEM_UI_FLAG_IMMERSIVE_STICKY
        View decorView = getWindow().getDecorView();
        decorView.setSystemUiVisibility(
                View.SYSTEM_UI_FLAG_IMMERSIVE
                        // Set the content to appear under the system bars so that the
                        // content doesn't resize when the system bars hide and show.
                        | View.SYSTEM_UI_FLAG_LAYOUT_STABLE
                        | View.SYSTEM_UI_FLAG_LAYOUT_HIDE_NAVIGATION
                        | View.SYSTEM_UI_FLAG_LAYOUT_FULLSCREEN
                        // Hide the nav bar and status bar
                        | View.SYSTEM_UI_FLAG_HIDE_NAVIGATION
                        | View.SYSTEM_UI_FLAG_FULLSCREEN);
    }

    public void scanLockGateway(View view) {
        int REQUEST_PERMISSION_REQ_CODE = 18 ;
        if (act.checkSelfPermission( Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{Manifest.permission.ACCESS_FINE_LOCATION}, REQUEST_PERMISSION_REQ_CODE);
            return;
        }
        getScanGatewayCallback();
    }

    private void getScanGatewayCallback() {
    }

//    public void initLockGateway(View view) {
//
//        if (TheFoundGateway == null ) {
//            Log.d("lockGateway","no");
//        }
//        else {
//                GatewayClient.getDefault().connectGateway(TheFoundGateway, new ConnectCallback() {
//                    @Override
//                    public void onConnectSuccess(ExtendedBluetoothDevice device) {
//                        Toast.makeText(act,"gateway connected",Toast.LENGTH_LONG).show();
//                        EditText wifiName = findViewById(R.id.wifiName);
//                        EditText wifiPassword = findViewById(R.id.wifiPassword);
//                        configureGatewayInfo.uid = acc.getUid();
//                        configureGatewayInfo.userPwd = acc.getMd5Pwd();
//                        configureGatewayInfo.ssid = wifiName.getText().toString().trim();
//                        configureGatewayInfo.wifiPwd = wifiPassword.getText().toString().trim();
//                        configureGatewayInfo.plugName = device.getAddress();
//                        GatewayClient.getDefault().initGateway(configureGatewayInfo, new InitGatewayCallback() {
//                            @Override
//                            public void onInitGatewaySuccess(DeviceInfo deviceInfo) {
//                                Toast.makeText(act,"gateway init done",Toast.LENGTH_LONG).show();
//                                isInitSuccess(deviceInfo);
//                            }
//
//                            @Override
//                            public void onFail(GatewayError error) {
//                                Toast.makeText(act,error.getDescription(),Toast.LENGTH_LONG).show();
//                                finish();
//                            }
//                        });
//                    }
//
//                    @Override
//                    public void onDisconnected() {
//                        Toast.makeText(act, "gateway_out_of_time", Toast.LENGTH_LONG).show();
//                    }
//
//                });
//
//
//        }
//    }

//    private void isInitSuccess(DeviceInfo deviceInfo) {
//        ApiService apiService = RetrofitAPIManager.provideClientApi();
//        Call<String> call = apiService.gatewayIsInitSuccess(ApiService.CLIENT_ID, MyApplication.getmInstance().getAccountInfo().getAccess_token(), TheFoundGateway.getAddress(), System.currentTimeMillis());
//        LogUtil.d("call server isSuccess api");
//        call.enqueue(new Callback<String>() {
//            @Override
//            public void onResponse(@NonNull Call<String> call, @NonNull retrofit2.Response<String> response) {
//                String json = response.body();
//                if (!TextUtils.isEmpty(json)) {
//                    GatewayObj gatewayObj = GsonUtil.toObject(json, GatewayObj.class);
//                    if (gatewayObj.errcode == 0) {
//                        Toast.makeText(act, "init success", Toast.LENGTH_LONG).show();
//                        uploadGatewayDetail(deviceInfo, gatewayObj.getGatewayId());
//                    }
//                    else Toast.makeText(act,gatewayObj.errmsg,Toast.LENGTH_LONG).show();
//                }
//            }
//
//            @Override
//            public void onFailure(@NonNull Call<String> call, @NonNull Throwable t) {
//                Toast.makeText(act,t.getMessage(),Toast.LENGTH_LONG).show();
//                LogUtil.d("t.getMessage():" + t.getMessage());
//            }
//        });
//    }
//
//    private void uploadGatewayDetail(DeviceInfo deviceInfo, int gatewayId) {
//        ApiService apiService = RetrofitAPIManager.provideClientApi();
//        EditText wifiName = findViewById(R.id.wifiName);
//        Call<String> call = apiService.uploadGatewayDetail(ApiService.CLIENT_ID, MyApplication.getmInstance().getAccountInfo().getAccess_token(), gatewayId, deviceInfo.getModelNum(), deviceInfo.hardwareRevision, deviceInfo.getFirmwareRevision(), wifiName.getText().toString(), System.currentTimeMillis());
//        LogUtil.d("call server isSuccess api");
//        call.enqueue(new Callback<String>() {
//            @Override
//            public void onResponse(@NonNull Call<String> call, @NonNull retrofit2.Response<String> response) {
//                String json = response.body();
//                if (!TextUtils.isEmpty(json)) {
//                    ServerError error = GsonUtil.toObject(json, ServerError.class);
//                    if (error.errcode == 0)
//                        Toast.makeText(act,"Done",Toast.LENGTH_LONG).show();
//                    else Toast.makeText(act,error.errmsg,Toast.LENGTH_LONG).show();
//                }
//            }
//
//            @Override
//            public void onFailure(@NonNull Call<String> call, @NonNull Throwable t) {
//                Toast.makeText(act,t.getMessage(),Toast.LENGTH_LONG).show();
//                LogUtil.d("t.getMessage():" + t.getMessage());
//            }
//        });
//    }

    static void getScenes() {
        SCENES.clear();
        final int[] ind = {0};
        for (int i=0;i<MyApp.PROJECT_HOMES.size();i++) {
            HomeBean h = MyApp.PROJECT_HOMES.get(i);
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    getHomeScenes(h, new CreteMoodsCallBack() {
                        @Override
                        public void onSuccess(List<SceneBean> moods) {
                            ind[0]++;
                            SCENES.addAll(moods);
                            if (ind[0] == MyApp.PROJECT_HOMES.size()) {
                                Log.d("scenesAre","total: "+SCENES.size());
                                //TODO service scenario making check
                            }
                        }

                        @Override
                        public void onFail(String error) {

                        }
                    });
                }
            },(long) i * 5 * 1000);

        }
    }

    static void getHomeScenes(HomeBean h, CreteMoodsCallBack callBack) {
        ThingHomeSdk.getSceneManagerInstance().getSceneList(h.getHomeId(), new IThingResultCallback<>() {
            @Override
            public void onSuccess(List<SceneBean> result) {
                callBack.onSuccess(result);
            }

            @Override
            public void onError(String errorCode, String errorMessage) {
                callBack.onFail(errorCode + " " + errorMessage);
            }
        });
    }

    static void getSceneBGs() {
        ThingHomeSdk.getSceneManagerInstance().getSceneBgs(new IThingResultCallback<>() {
            @Override
            public void onSuccess(ArrayList<String> strings) {
                Log.d("scenesAre", "images get done");
                IMAGES = strings;
                getScenes();
            }

            @Override
            public void onError(String s, String s1) {
                Log.d("scenesAre", s + " " + s1);
            }
        });
    }

    public void goToLocks(View view) {
//        stopLockTask();
//        Intent i = new Intent(act,ServerService.class);
//        stopService(i);
//        act.finish();
        Process.killProcess(Process.myPid());
//        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
//            Log.d("ServiceLife","starting service");
//            Intent i = new Intent(act, ServerService.class);
//            i.setAction("start");
//            if (!ServerService.isWorking && !ServerService2.isWorking) {
//                startForegroundService(i);
//            }
//        }
//        else {
//            if (!ServerService.isWorking && !ServerService2.isWorking) {
//                startService(new Intent(act, ServerService.class));
//            }
//        }
    }

    public void logOut(View view) {
        AlertDialog.Builder b = new AlertDialog.Builder(act);
        b
                .setTitle("Are you sure .?")
                .setMessage("Are you sure to log out ")
                .setNegativeButton("No", (dialogInterface, i) -> dialogInterface.dismiss())
                .setPositiveButton("Yes", (dialogInterface, i) -> com.ratco.checkin.Api.StaffAuth.ask(act, staffToken -> {
                    // removing the device is the job of an administrator: his token is used for this call only
                    CoreApp.Token = staffToken;
                    MyApp.controlDeviceMe.deleteControlDevice(REQ, new RequestCallback() {
                    @Override
                    public void onSuccess() {
                        Log.d("deleteServer","done");
                        com.ratco.checkin.Api.DeviceSession.endStaffSession(act, staffToken);
                        com.ratco.checkin.Api.DeviceSession.forget(act);
                        storage.deleteAll();
                        db.deleteAll();
                        pDB.deleteAll();
                        Log.d("ServiceLife", "starting service");
                        Intent i = new Intent(act, ServerService.class);
                        i.setAction("stop");
                        startForegroundService(i);
                        startActivity(new Intent(act,Login.class));
                        act.finish();
                    }

                    @Override
                    public void onFail(String error) {
                        Log.d("deleteServer","error "+error);
                        com.ratco.checkin.Api.DeviceSession.endStaffSession(act, staffToken);
                        com.ratco.checkin.Api.DeviceSession.restoreDeviceToken(act);
                        loading.stop();
                        new MessageDialog(error,"error",act);
                    }
                });
                }))
                .create().show();
    }

    public void login() {
        String url = MyApp.My_PROJECT.url + "roomsManagement/modifyServerDeviceFirebaseStatus";
        StringRequest req = new GrmsRequest(Request.Method.POST, url, response -> Log.d("changeDeviceStatus" , response), error -> {
            Log.d("changeDeviceStatus" , error.toString());
            new MessageDialog(error.toString(),"error",act);
        }){
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("device_id", String.valueOf(MyApp.controlDeviceMe.id));
                params.put("status","1");
                return params;
            }
        };
        REQ.add(req);
    }

    static void setActionText(String action,Activity act) {
        int month = Calendar.getInstance(Locale.getDefault()).get(Calendar.MONTH) + 1 ;
        String time = Calendar.getInstance(Locale.getDefault()).get(Calendar.YEAR)+"-"+month+"-"+Calendar.getInstance(Locale.getDefault()).get(Calendar.DAY_OF_MONTH)
                +" "+Calendar.getInstance(Locale.getDefault()).get(Calendar.HOUR_OF_DAY)+":"+Calendar.getInstance(Locale.getDefault()).get(Calendar.MINUTE);
        TextView actionsNow = act.findViewById(R.id.textView26);
        actionsNow.setText(MessageFormat.format("{0}-{1}",action,time));
    }

    void getFirebaseTokenContinually() {
        Log.d("tokenRegister" , "start");
        Timer t = new Timer() ;
        t.schedule(new TimerTask() {
            @Override
            public void run() {
                Log.d("tokenRegister" , "run");
                FirebaseMessaging.getInstance().getToken().addOnCompleteListener(task -> {
                    if (!task.isSuccessful()) {
                        Log.d("tokenRegister" , "task null "+ Objects.requireNonNull(task.getException()).getMessage());
                        return;
                    }
                    String token = task.getResult();
                    sendRegistrationToServer(token);
                    Log.d("tokenRegister" , "run finish");
                });
            }
        }, 1000*60*60*24,1000*60*60*24);
    }

    void createRestartConfirmationDialog(Activity act,String message) {
        AlertDialog.Builder B = new AlertDialog.Builder(act);
        B.setTitle("Restart..?");
        B.setMessage(message);
        Dialog b = B.create();
        Timer t = new Timer();
        t.schedule(new TimerTask() {
            @Override
            public void run() {
                b.dismiss();
                gettingAndPreparingData(act);
            }
        },2000);
        act.runOnUiThread(b::show);
    }
    private void clearData() {
        try {
            ((ActivityManager) getSystemService(ACTIVITY_SERVICE)).clearApplicationUserData();
        } catch (Exception e) {
            Log.d("clearDataError", Objects.requireNonNull(e.getMessage()));
        }
    }

    void settingInitialDevicesData(List<CheckinDevice> devices,RequestCallback callback) {
        Room.resetDevicesControlNodes(MyApp.ROOMS);
        com.ratco.checkin.Classes.Suite.resetDevicesControlNodes(MyApp.suites);
        for (CheckinDevice cd : devices) {
            cd.setInitialCurrentValues(new RequestCallback() {
                @Override
                public void onSuccess() {
                    if (cd == devices.get(devices.size()-1)) {
                        callback.onSuccess();
                    }
                }

                @Override
                public void onFail(String error) {
                    callback.onFail(error);
                }
            });
        }
    }

    @SuppressLint("ScheduleExactAlarm")
    void setKeepAppAliveAlarm(Context context) {
        checkWorkingReceiver.arm(context);
    }

    DevicesListenerWatcherCallback setDevicesListenersCallback() {
        return new DevicesListenerWatcherCallback() {
            @Override
            public void onListenersStop() {
                Tuya.ListenersWorking = false;
                PROJECT_VARIABLES.setDevicesListenersWorking(0);
                PROJECT_VARIABLES.addServerStop();
                Room.stopAllRoomListeners(MyApp.ROOMS);
                gettingAndPreparingData(act);
                Tuya.setDevicesListenersNotWorking(Devices,this);
            }

            @Override
            public void onListenersWork() {
                Tuya.ListenersWorking = true;
                PROJECT_VARIABLES.setDevicesListenersWorking(1);
                Tuya.setDevicesListenersWorking(Devices,this);
            }
        };
    }

    private void requestTaskLock() {
        DevicePolicyManager dpm = (DevicePolicyManager) getSystemService(Context.DEVICE_POLICY_SERVICE);
        ComponentName deviceAdminReceiver = new ComponentName(this, MyDeviceAdminReceiver.class);
        if (dpm.isDeviceOwnerApp(this.getPackageName()))
        {
            String[] packages = {this.getPackageName()};
            dpm.setLockTaskPackages(deviceAdminReceiver, packages);
            if (dpm.isLockTaskPermitted(this.getPackageName())) {
                startLockTask();
            } else {
                Toast.makeText (this, "Lock screen is not permitted", Toast.LENGTH_SHORT).show ();
            }
        } else {
            Toast.makeText (this, "App is not a device administrator", Toast.LENGTH_SHORT).show ();
        }
    }

    public void reGetDevicesDataFromFirebase(View view) {
        Log.d("reGetData", "pressed 1");
        Intent i = new Intent(act, ServerService.class);
        i.setAction("reGetDevicesDataFromFirebase");
        startForegroundService(i);
    }
}