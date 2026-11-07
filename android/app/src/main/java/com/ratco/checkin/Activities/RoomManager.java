package com.ratco.checkin.Activities;

import com.ratco.checkin.Classes.Audit;
import com.ratco.checkin.Api.GrmsRequest;
import android.Manifest;
import android.app.Activity;
import android.app.AlertDialog;
import android.content.Context;
import android.content.DialogInterface;
import android.content.Intent;
import android.content.pm.PackageManager;
import android.graphics.Color;
import android.net.wifi.ScanResult;
import android.net.wifi.WifiManager;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.view.WindowManager;
import android.widget.AdapterView;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.ListView;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;
import androidx.annotation.NonNull;
import androidx.core.app.ActivityCompat;
import androidx.core.content.ContextCompat;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;
import com.ratco.checkin.Adapters.Device_Adapter;
import com.ratco.checkin.Adapters.WifiAdapter;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.CheckInHome;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Dialogs.ScanningDialog;
import com.thingclips.smart.android.ble.api.LeScanSetting;
import com.thingclips.smart.android.ble.api.ScanType;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.api.IThingDeviceActivator;
import com.thingclips.smart.home.sdk.api.IThingGwSearcher;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.SharedUserInfoBean;
import com.thingclips.smart.home.sdk.builder.ActivatorBuilder;
import com.thingclips.smart.home.sdk.builder.ThingGwActivatorBuilder;
import com.thingclips.smart.home.sdk.builder.ThingGwSubDevActivatorBuilder;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.sdk.api.IMultiModeActivatorListener;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.api.IThingActivator;
import com.thingclips.smart.sdk.api.IThingActivatorGetToken;
import com.thingclips.smart.sdk.api.IThingDevice;
import com.thingclips.smart.sdk.api.IThingGateway;
import com.thingclips.smart.sdk.api.IThingSmartActivatorListener;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.thingclips.smart.sdk.bean.MultiModeActivatorBean;
import com.thingclips.smart.sdk.enums.ActivatorModelEnum;
import com.ttlock.bl.sdk.api.ExtendedBluetoothDevice;
import com.ttlock.bl.sdk.api.TTLockClient;
import com.ttlock.bl.sdk.callback.InitLockCallback;
import com.ttlock.bl.sdk.callback.ScanLockCallback;
import com.ttlock.bl.sdk.callback.SetNBServerCallback;
import com.ttlock.bl.sdk.constant.FeatureValue;
import com.ttlock.bl.sdk.entity.LockError;
import com.ttlock.bl.sdk.util.FeatureValueUtil;
import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.Timer;
import java.util.TimerTask;
import com.ratco.checkin.R;

public class RoomManager extends Activity {
    public static Room Room;
    private TextView foundLockNewName;
    private TextView foundLock;
    private TextView lock;
    private TextView power;
    private TextView curtain;
    private TextView service;
    private TextView door;
    private TextView motion;
    private TextView switch1;
    private TextView switch2;
    private TextView switch3;
    private TextView switch4;
    private TextView switch5;
    private TextView switch6;
    private TextView switch7;
    private TextView switch8;
    private TextView ac;
    private TextView gateway;
    private TextView selectedWifi;
    private TextView foundWifiDevice;
    private TextView foundZigBeeDevice;
    private TextView foundWireZbGateway;
    private TextView wireZbGatewayNewName;
    private WifiManager wifiManager;
    private static Activity act;
    // the colours of yes and no
    static int OK_COLOR = 0xFF00936B, BAD_COLOR = 0xFFD93636;
    private ListView wifiList;
    private Spinner DeviceTypes, DeviceTypesZ, DeviceNumber, DeviceNumberZ;
    // the kinds offered in the two lists (the room number + device name is shown, the kind is kept here)
    private final List<String> offeredTypes = new ArrayList<>(), offeredTypesZ = new ArrayList<>();
    private EditText wifiPass;
    private String Token, NewName, NewNameZ;
    private DeviceBean FOUND;
    private IThingDevice FOUND_D;
    private IThingGateway FOUND_G;
    protected static final int REQUEST_PERMISSION_REQ_CODE = 11;
    private static final int WIFI_PERMISSION_CODE = 12;
    private static final int PAIR_WIFI_PERMISSION_CODE = 13;
    private android.content.BroadcastReceiver wifiScanReceiver;
    private ExtendedBluetoothDevice FOUND_LOCK;
    IThingActivator mTuyaActivator;
    IThingActivator mTuyaGWActivator;
    IThingGwSearcher mTuyaGwSearcher;
    IThingActivator mITuyaActivator;
    RequestQueue REQ;
    public static List<NormalScene> SCENES, MY_SCENES, LivingMood, SleepMood, WorkMood, RomanceMood, ReadMood, MasterOffMood;
    public static List<String> IMAGES;
    public static HomeBean HOME;
    public static List<DeviceBean> RoomDevices;
    public static DeviceBean IR;
    boolean running = false;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.room_manager);
        act = this;
        REQ = Volley.newRequestQueue(act);
        int id = Objects.requireNonNull(getIntent().getExtras()).getInt("RoomId");
        Log.d("problem", id + " " + Rooms.selectedRoom.RoomNumber);
        Room = Rooms.selectedRoom;
        setActivity();
        getWindow().setSoftInputMode(WindowManager.LayoutParams.SOFT_INPUT_STATE_HIDDEN);
        getSceneBGs();
        //Thread.setDefaultUncaughtExceptionHandler(new DefaultExceptionHandler(this));
        // the Wi-Fi section is open and the networks are listed at once
        findViewById(R.id.wifiLayout).setVisibility(View.VISIBLE);
        ((TextView) findViewById(R.id.textView36)).setCompoundDrawablesWithIntrinsicBounds(R.drawable.up, 0, R.drawable.wifi, 0);
        getWifiNetworks();
        initBtService();
        resetRoomDevices(act);

        WifiManager wifi = (WifiManager) getApplicationContext()
                .getSystemService(Context.WIFI_SERVICE);

        WifiManager.MulticastLock lock =
                wifi.createMulticastLock("tuya_discovery");

        lock.setReferenceCounted(true);
        lock.acquire();
    }

    @Override
    protected void onResume() {
        super.onResume();
        running = true;
    }

    @Override
    protected void onPostResume() {
        super.onPostResume();
    }

    @Override
    protected void onPause() {
        super.onPause();
        running = false;
    }

    @Override
    protected void onDestroy() {
        if (wifiScanReceiver != null) {
            try {
                unregisterReceiver(wifiScanReceiver);
            } catch (IllegalArgumentException e) {
                // it was not registered
            }
            wifiScanReceiver = null;
        }
        super.onDestroy();
    }

    @Override
    public void onRequestPermissionsResult(int requestCode, @NonNull String[] permissions, @NonNull int[] grantResults) {
        super.onRequestPermissionsResult(requestCode, permissions, grantResults);
        switch (requestCode) {
            case REQUEST_PERMISSION_REQ_CODE: {
                if (grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                    getScanLockCallback();
                }
                break;
            }
            case WIFI_PERMISSION_CODE: {
                if (grantResults.length > 0 && grantResults[0] == PackageManager.PERMISSION_GRANTED) {
                    getWifiNetworks();
                }
                break;
            }
            case PAIR_WIFI_PERMISSION_CODE: {
                if (hasPairingPermissions()) {
                    searchWifiDevice(new View(act));
                } else {
                    Toast.makeText(act, "The search of the devices needs the permissions of the location and of the nearby devices", Toast.LENGTH_LONG).show();
                }
                break;
            }
            case 10: {
                if (hasPairingPermissions()) {
                    searchMultiMoodGateway(new View(act));
                } else {
                    Toast.makeText(act, "The search of the devices needs the permissions of the location and of the nearby devices", Toast.LENGTH_LONG).show();
                }
                break;
            }
        }
    }

    void getWifiNetworks(View view) {
        getWifiNetworks();
    }

    // the networks around: shown at once from the last scan, then again when the new scan ends. The permission of the location is asked the first time.
    private void getWifiNetworks() {
        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            ActivityCompat.requestPermissions(this, new String[]{Manifest.permission.ACCESS_FINE_LOCATION}, WIFI_PERMISSION_CODE);
            return;
        }
        android.location.LocationManager lm = (android.location.LocationManager) getSystemService(Context.LOCATION_SERVICE);
        if (lm != null && !lm.isLocationEnabled()) {
            Toast.makeText(act, "Turn the location of the device on to see the Wi-Fi networks", Toast.LENGTH_LONG).show();
        }
        showWifiNetworks();
        if (wifiScanReceiver == null) {
            wifiScanReceiver = new android.content.BroadcastReceiver() {
                @Override
                public void onReceive(Context context, android.content.Intent intent) {
                    showWifiNetworks();
                }
            };
            registerReceiver(wifiScanReceiver, new android.content.IntentFilter(WifiManager.SCAN_RESULTS_AVAILABLE_ACTION));
        }
        try {
            if (!wifiManager.startScan()) {
                Log.d("wifiResult", "the scan was not started (too often): the last result is shown");
            }
        } catch (SecurityException e) {
            Log.d("wifiResult", "no scan: " + e.getMessage());
        }
    }

    private void showWifiNetworks() {
        if (ActivityCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            return;
        }
        List<ScanResult> results = new ArrayList<>(wifiManager.getScanResults());
        java.util.Collections.sort(results, (a, b) -> b.level - a.level);
        List<String> deviceList = new ArrayList<>();
        for (ScanResult scanResult : results) {
            String name = scanResult.SSID;
            if (name != null && !name.isEmpty() && !deviceList.contains(name)) {
                deviceList.add(name);
            }
        }
        WifiAdapter Adapter = new WifiAdapter(deviceList, act);
        wifiList.setAdapter(Adapter);
        wifiList.setNestedScrollingEnabled(true);
        wifiList.setOnItemClickListener((parent, view, position, id) -> selectedWifi.setText(deviceList.get(position)));
    }

    private void setActivity() {
        IMAGES = new ArrayList<>();
        SCENES = new ArrayList<>();
        MY_SCENES = new ArrayList<>();
        LivingMood = new ArrayList<>();
        SleepMood = new ArrayList<>();
        WorkMood = new ArrayList<>();
        RomanceMood = new ArrayList<>();
        ReadMood = new ArrayList<>();
        MasterOffMood = new ArrayList<>();
        RoomDevices = new ArrayList<>();
        HOME = Room.Home;
        if (Room.isRoomUnInstalled()) {
            HOME = Rooms.SelectedHome.Home;
        }
        else {
            for (CheckInHome h : App.ProjectHomes) {
                if (h.Devices != null) {
                    for (DeviceBean d : h.Devices) {
                        if (d.devId.equals(Room.getGATEWAY_B().devId)) {
                            HOME = h.Home;
                            break;
                        }
                    }
                }
            }
        }
        TextView caption = findViewById(R.id.roomManager_caption);
        lock = findViewById(R.id.room_Lock);
        power = findViewById(R.id.room_Power);
        curtain = findViewById(R.id.room_Curtain);
        service = findViewById(R.id.room_Service);
        door = findViewById(R.id.room_Doorsensor);
        motion = findViewById(R.id.room_Motion);
        switch1 = findViewById(R.id.room_Switch1);
        switch2 = findViewById(R.id.room_Switch2);
        switch3 = findViewById(R.id.room_Switch3);
        switch4 = findViewById(R.id.room_Switch4);
        switch5 = findViewById(R.id.room_Switch5);
        switch6 = findViewById(R.id.room_Switch6);
        switch7 = findViewById(R.id.room_Switch7);
        switch8 = findViewById(R.id.room_Switch8);
        selectedWifi = findViewById(R.id.selected_wifi);
        foundWifiDevice = findViewById(R.id.theFoundDevice);
        foundZigBeeDevice = findViewById(R.id.theFoundDeviceZbee);
        foundWireZbGateway = findViewById(R.id.wire_zbgate_found);
        wireZbGatewayNewName = findViewById(R.id.wire_zbgateway_newstaticName);
        foundLock = findViewById(R.id.foundlock);
        foundLockNewName = findViewById(R.id.foundLockNewName);
        ac = findViewById(R.id.room_AC);
        wifiPass = findViewById(R.id.wifi_pass);
        TextView WifiCaption = findViewById(R.id.textView36);
        LinearLayout WifiLayout = findViewById(R.id.wifiLayout);
        WifiCaption.setOnClickListener(view -> {
            if (WifiLayout.getVisibility() == View.VISIBLE) {
                WifiLayout.setVisibility(View.GONE);
                WifiCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.down,0,R.drawable.wifi,0);
            }
            else {
                WifiLayout.setVisibility(View.VISIBLE);
                WifiCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.up,0,R.drawable.wifi,0);
            }
        });
        LinearLayout ZigbeeLayout = findViewById(R.id.zigbeeLayout);
        TextView ZigbeeCaption = findViewById(R.id.textView37);
        ZigbeeCaption.setOnClickListener(view -> {
            if (ZigbeeLayout.getVisibility() == View.VISIBLE) {
                ZigbeeLayout.setVisibility(View.GONE);
                ZigbeeCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.down,0,R.drawable.zigbee,0);
            }
            else {
                ZigbeeLayout.setVisibility(View.VISIBLE);
                ZigbeeCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.up,0,R.drawable.zigbee,0);
            }
        });
        TextView LocksCaption = findViewById(R.id.textView2);
        LinearLayout LocksLayout = findViewById(R.id.locksLayout);
        LocksCaption.setOnClickListener(view -> {
            if (LocksLayout.getVisibility() == View.VISIBLE) {
                LocksLayout.setVisibility(View.GONE);
                LocksCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.down,0,android.R.drawable.stat_sys_data_bluetooth,0);
            }
            else {
                LocksLayout.setVisibility(View.VISIBLE);
                LocksCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.up,0,android.R.drawable.stat_sys_data_bluetooth,0);
            }
        });
        TextView DevicesCaption = findViewById(R.id.textView2vv);
        RecyclerView devicesR = act.findViewById(R.id.devicesRecycler);
        DevicesCaption.setOnClickListener(view -> {
            if (devicesR.getVisibility() == View.VISIBLE) {
                devicesR.setVisibility(View.GONE);
                DevicesCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.down,0,R.drawable.devices,0);
            }
            else {
                devicesR.setVisibility(View.VISIBLE);
                DevicesCaption.setCompoundDrawablesWithIntrinsicBounds(R.drawable.up,0,R.drawable.devices,0);
            }
        });
        DevicesCaption.setOnLongClickListener( v -> {
            if (App.THE_PROJECT.projectName.equals("P0003") || App.THE_PROJECT.projectName.equals("apiTest") || App.THE_PROJECT.projectName.equals("P0001") || App.THE_PROJECT.projectName.equals("P0002") || App.THE_PROJECT.projectName.equals("P0005")) {
                AlertDialog.Builder b = new AlertDialog.Builder(act);
                b.setTitle("share or unshared devices "+Room.getRoomDevices(Room).size())
                        .setMessage("share or unshared devices")
                        .setNegativeButton("unshare", new DialogInterface.OnClickListener() {
                            @Override
                            public void onClick(DialogInterface dialogInterface, int i) {
                                List<String> ids = new ArrayList<>();
                                for (DeviceBean d : Room.getRoomDevices(Room)) {
                                    ids.add(d.devId);
                                }
                                final int[] res = {0};
                                for (int x = 0; x < ids.size(); x++) {
                                    Timer t = new Timer();
                                    int finalX = x;
                                    t.schedule(new TimerTask() {
                                        @Override
                                        public void run() {
                                            ThingHomeSdk.getDeviceShareInstance().removeReceivedDevShare(ids.get(finalX), new IResultCallback() {
                                                @Override
                                                public void onError(String code, String error) {
                                                    res[0]++;
                                                    new MessageDialog(error, "error " + Room.getRoomDevices(Room).get(res[0] - 1).getName(), act);
                                                }

                                                @Override
                                                public void onSuccess() {
                                                    res[0]++;
                                                    if (res[0] == ids.size()) {
                                                        new MessageDialog("done", "done", act);
                                                    }
                                                }
                                            });
                                        }
                                    }, x * 2000L);
                                }
                            }
                        }).setPositiveButton("share", new DialogInterface.OnClickListener() {
                            @Override
                            public void onClick(DialogInterface dialogInterface, int i) {
                                List<String> ids = new ArrayList<>();
                                for (DeviceBean d : Room.getRoomDevices(Room)) {
                                    ids.add(d.devId);
                                }
                                String shareTo = "";
                                if (App.THE_PROJECT.projectName.equals("apiTest")) {
                                    shareTo = "samples.test.checkin@gmail.com";
                                }
                                else if (App.THE_PROJECT.projectName.equals("P0003")) {
                                    shareTo = "vendar.p0003@outlook.com";//"vender.p0003.1@gmail.com";
                                }
                                else if (App.THE_PROJECT.projectName.equals("P0001")) {
                                    shareTo = "checkin.p0001@outlook.com";
                                }
                                else if (App.THE_PROJECT.projectName.equals("P0002")) {
                                    shareTo = "checkin.ajm@gmail.com";
                                }
                                else if (App.THE_PROJECT.projectName.equals("P0005")) {
                                    shareTo = "p0005@checkin-grms.com";
                                }
                                if (!shareTo.isEmpty()) {
                                    ThingHomeSdk.getDeviceShareInstance().addShareWithHomeId(Room.Home.getHomeId(), "966", shareTo, ids, new IThingResultCallback<SharedUserInfoBean>() {
                                        @Override
                                        public void onSuccess(SharedUserInfoBean result) {
                                            new MessageDialog("done", "done", act);
                                        }

                                        @Override
                                        public void onError(String errorCode, String errorMessage) {
                                            new MessageDialog(errorCode + " " + errorMessage, "error", act);
                                        }
                                    });
                                }

                            }
                        }).create().show();
            }
            return true;
        });
        Button getWifi = findViewById(R.id.room_addWifi);
        getWifi.setOnClickListener(v -> getWifiNetworks());
        wifiList = findViewById(R.id.wifiList);
        wifiManager = (WifiManager) getApplicationContext().getSystemService(WIFI_SERVICE);
        if (!wifiManager.isWifiEnabled()) {
            Toast.makeText(act, "Turning WiFi ON...", Toast.LENGTH_LONG).show();
            wifiManager.setWifiEnabled(true);
        }
        gateway = findViewById(R.id.room_Gateway);
        DeviceTypes = findViewById(R.id.deviceNames_spinner);
        DeviceTypesZ = findViewById(R.id.deviceNames_spinnerZbee);
        findViewById(R.id.room_events).setOnClickListener(v -> startActivity(new Intent(act, EventsLogActivity.class).putExtra("prefix", Room.namePrefix())));
        findViewById(R.id.powerOnScene_btn).setOnClickListener(v -> {
            WaitDialog waiting = new WaitDialog(act);
            com.ratco.checkin.Classes.PowerOnScene.make(HOME, Room.namePrefix(), new ArrayList<>(RoomDevices), (ok, message) -> act.runOnUiThread(() -> {
                waiting.stop();
                new MessageDialog(message, ok ? "Done" : "Failed", act);
            }));
        });
        DeviceNumber = findViewById(R.id.deviceNumber_spinner);
        DeviceNumberZ = findViewById(R.id.deviceNumber_spinnerZbee);
        AdapterView.OnItemSelectedListener typeChanged = new AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(AdapterView<?> parent, View view, int position, long id) {
                fillNumbers(parent == DeviceTypes);
            }

            @Override
            public void onNothingSelected(AdapterView<?> parent) {
            }
        };
        DeviceTypes.setOnItemSelectedListener(typeChanged);
        DeviceTypesZ.setOnItemSelectedListener(typeChanged);
        refreshNamePickers();
        caption.setText(MessageFormat.format("Manage {0} - Home : {1}", Room.title(), HOME.getName()));
        setRoomDevices(act);
    }

    static void setRoomDevices(Activity act) {
        buildSummary(act);
        TextView lock = act.findViewById(R.id.room_Lock);
        if (Room.getLOCK_B() == null) {
            lock.setText(act.getResources().getString(R.string.no));
            lock.setTextColor(BAD_COLOR);
        }
        else {
            lock.setText(act.getResources().getString(R.string.yes));
            lock.setTextColor(OK_COLOR);
        }
        TextView switch1 = act.findViewById(R.id.room_Switch1);
        if (Room.getSWITCH1_B() == null) {
            switch1.setText(act.getResources().getString(R.string.no));
            switch1.setTextColor(BAD_COLOR);
        }
        else {
            switch1.setText(act.getResources().getString(R.string.yes));
            switch1.setTextColor(OK_COLOR);
        }
        TextView switch2 = act.findViewById(R.id.room_Switch2);
        if (Room.getSWITCH2_B() == null) {
            switch2.setText(act.getResources().getString(R.string.no));
            switch2.setTextColor(BAD_COLOR);
        }
        else {
            switch2.setText(act.getResources().getString(R.string.yes));
            switch2.setTextColor(OK_COLOR);
        }
        TextView switch3 = act.findViewById(R.id.room_Switch3);
        if (Room.getSWITCH3_B() == null) {
            switch3.setText(act.getResources().getString(R.string.no));
            switch3.setTextColor(BAD_COLOR);
        }
        else {
            switch3.setText(act.getResources().getString(R.string.yes));
            switch3.setTextColor(OK_COLOR);
        }
        TextView switch4 = act.findViewById(R.id.room_Switch4);
        if (Room.getSWITCH4_B() == null) {
            switch4.setText(act.getResources().getString(R.string.no));
            switch4.setTextColor(BAD_COLOR);
        }
        else {
            switch4.setText(act.getResources().getString(R.string.yes));
            switch4.setTextColor(OK_COLOR);
        }
        TextView switch5 = act.findViewById(R.id.room_Switch5);
        if (Room.getSWITCH5_B() == null) {
            switch5.setText(act.getResources().getString(R.string.no));
            switch5.setTextColor(BAD_COLOR);
        }
        else {
            switch5.setText(act.getResources().getString(R.string.yes));
            switch5.setTextColor(OK_COLOR);
        }
        TextView switch6 = act.findViewById(R.id.room_Switch6);
        if (Room.getSWITCH6_B() == null) {
            switch6.setText(act.getResources().getString(R.string.no));
            switch6.setTextColor(BAD_COLOR);
        }
        else {
            switch6.setText(act.getResources().getString(R.string.yes));
            switch6.setTextColor(OK_COLOR);
        }
        TextView switch7 = act.findViewById(R.id.room_Switch7);
        if (Room.getSWITCH7_B() == null) {
            switch7.setText(act.getResources().getString(R.string.no));
            switch7.setTextColor(BAD_COLOR);
        }
        else {
            switch7.setText(act.getResources().getString(R.string.yes));
            switch7.setTextColor(OK_COLOR);
        }
        TextView switch8 = act.findViewById(R.id.room_Switch8);
        if (Room.getSWITCH8_B() == null) {
            switch8.setText(act.getResources().getString(R.string.no));
            switch8.setTextColor(BAD_COLOR);
        }
        else {
            switch8.setText(act.getResources().getString(R.string.yes));
            switch8.setTextColor(OK_COLOR);
        }
        TextView curtain = act.findViewById(R.id.room_Curtain);
        if (Room.getCURTAIN_B() == null) {
            curtain.setText(act.getResources().getString(R.string.no));
            curtain.setTextColor(BAD_COLOR);
        }
        else {
            curtain.setText(act.getResources().getString(R.string.yes));
            curtain.setTextColor(OK_COLOR);
        }
        TextView motion = act.findViewById(R.id.room_Motion);
        if (Room.getMOTIONSENSOR_B1() == null) {
            motion.setText(act.getResources().getString(R.string.no));
            motion.setTextColor(BAD_COLOR);
        }
        else {
            motion.setText(act.getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
        }
        TextView door = act.findViewById(R.id.room_Doorsensor);
        if (Room.getDOORSENSOR_B() == null) {
            door.setText(act.getResources().getString(R.string.no));
            door.setTextColor(BAD_COLOR);
        }
        else {
            door.setText(act.getResources().getString(R.string.yes));
            door.setTextColor(OK_COLOR);
        }
        TextView power = act.findViewById(R.id.room_Power);
        if (Room.getPOWER_B() == null) {
            power.setText(act.getResources().getString(R.string.no));
            power.setTextColor(BAD_COLOR);
        }
        else {
            power.setText(act.getResources().getString(R.string.yes));
            power.setTextColor(OK_COLOR);
        }
        TextView service = act.findViewById(R.id.room_Service);
        if (Room.getSERVICE1_B() == null) {
            service.setText(act.getResources().getString(R.string.no));
            service.setTextColor(BAD_COLOR);
        }
        else {
            service.setText(act.getResources().getString(R.string.yes));
            service.setTextColor(OK_COLOR);
        }
        TextView ac = act.findViewById(R.id.room_AC);
        if (Room.getAC_B() == null) {
            ac.setText(act.getResources().getString(R.string.no));
            ac.setTextColor(BAD_COLOR);
        }
        else {
            ac.setText(act.getResources().getString(R.string.yes));
            ac.setTextColor(OK_COLOR);
        }
        TextView gateway = act.findViewById(R.id.room_Gateway);
        if ( Room.getGATEWAY_B() == null ) {
            gateway.setText(act.getResources().getString(R.string.no));
            gateway.setTextColor(BAD_COLOR);
        }
        else {
            gateway.setText(act.getResources().getString(R.string.yes));
            gateway.setTextColor(OK_COLOR);
        }
    }

    void getSceneBGs() {
        ThingHomeSdk.getSceneManagerInstance().getSceneBgs(new IThingResultCallback<ArrayList<String>>() {
            @Override
            public void onSuccess(ArrayList<String> strings) {
                Log.d("scenesAre","images get done");
                IMAGES = strings ;
                getScenes();
            }

            @Override
            public void onError(String s, String s1) {
                Log.d("scenesAre",s+" "+s1);
            }
        });
    }

    void getScenes() {
        SCENES = App.SCENES;
        for (NormalScene s : SCENES) {
            if (s.getName().contains(Room.namePrefix())) {
                MY_SCENES.add(s);
            }
        }
        if (!MY_SCENES.isEmpty()) {
            for (int i=0;i<MY_SCENES.size();i++) {
                Log.d("scenesAre","my scenes "+MY_SCENES.get(i).getName());
                if (MY_SCENES.get(i).getName().contains("Living")) {
                    LivingMood.add(MY_SCENES.get(i));
                }
                else if (MY_SCENES.get(i).getName().contains("Sleep")) {
                    SleepMood.add(MY_SCENES.get(i));
                }
                else if (MY_SCENES.get(i).getName().contains("Work")) {
                    WorkMood.add(MY_SCENES.get(i));
                }
                else if (MY_SCENES.get(i).getName().contains("Romance")) {
                    RomanceMood.add(MY_SCENES.get(i));
                }
                else if (MY_SCENES.get(i).getName().contains("Read")) {
                    ReadMood.add(MY_SCENES.get(i));
                }
                else if (MY_SCENES.get(i).getName().contains("MasterOff")) {
                    MasterOffMood.add(MY_SCENES.get(i));
                }
            }
        }
    }

    public void goToLightsControl(View view) {
        Intent i = new Intent(act,LightingControl.class);
        startActivity(i);
    }

    void getRoomDevices() {
        RoomDevices = com.ratco.checkin.Classes.Room.getRoomDevices(Room);
        setRoomDevices(act);
        resetRoomDevices(act);
    }

    // for Wifi Devices ___________________________________

    public void searchMultiMoodGateway(View view) {
        Log.d("multiMoodS","start");
        // Android 12 and later ask for the permission of the Bluetooth scan at run time: without it the scan finds nothing and says nothing
        if (!hasPairingPermissions()) {
            ActivityCompat.requestPermissions(act, pairingPermissions(), 10);
            return;
        }
        ScanningDialog d = new ScanningDialog(act,"Scanning MultiMood Gateway");
        d.show();
        d.setOnDismiss(dialogInterface -> ThingHomeSdk.getBleOperator().stopLeScan());
        LeScanSetting scanSetting = new LeScanSetting.Builder()
                .setTimeout(60000) // The duration of the scanning. Unit: milliseconds.
                .addScanType(ScanType.SINGLE) // ScanType.SINGLE: scans for Bluetooth LE devices.
                // .addScanType(ScanType.SIG_MESH): scans for other types of devices.
                .build();
        ThingHomeSdk.getBleOperator().startLeScan(scanSetting, bean -> {
            Log.d("multiMoodS","find "+bean.getName());
            ThingHomeSdk.getActivatorInstance().getActivatorToken(HOME.getHomeId(), new IThingActivatorGetToken() {
                @Override
                public void onSuccess(String token) {
                    Log.d("multiMoodS","token "+token);
                    MultiModeActivatorBean multiModeActivatorBean = new MultiModeActivatorBean();
                    multiModeActivatorBean.deviceType = bean.getDeviceType(); // The type of device.
                    multiModeActivatorBean.uuid = bean.getUuid(); // The UUID of the device.
                    multiModeActivatorBean.address = bean.getAddress(); // The IP address of the device.
                    multiModeActivatorBean.mac = bean.getMac(); // The MAC address of the device.
                    multiModeActivatorBean.ssid = selectedWifi.getText().toString(); // The SSID of the target Wi-Fi network.
                    multiModeActivatorBean.pwd = wifiPass.getText().toString(); // The password of the target Wi-Fi network.
                    multiModeActivatorBean.token = token; // The pairing token.
                    multiModeActivatorBean.homeId = HOME.getHomeId(); // The value of `homeId` for the current home.
                    multiModeActivatorBean.timeout = 120000;
                    ThingHomeSdk.getActivator().newMultiModeActivator().startActivator(multiModeActivatorBean, new IMultiModeActivatorListener() {
                        @Override
                        public void onSuccess(DeviceBean deviceBean) {
                            Log.d("multiMoodS","device paired "+deviceBean.getName());
                            d.close();
                            TextView deviceName = findViewById(R.id.theFoundDevice);
                            deviceName.setText(deviceBean.getName());
                            FOUND = deviceBean ;
                            FOUND_D = ThingHomeSdk.newDeviceInstance(FOUND.getDevId());
                            ThingHomeSdk.getBleOperator().stopLeScan();
                            new MessageDialog(deviceBean.getName(),"Success",act);
                        }

                        @Override
                        public void onFailure(int code, String msg, Object handle) {
                            Log.d("multiMoodS","pair error "+code+" "+msg);
                            d.close();
                            ThingHomeSdk.getBleOperator().stopLeScan();
                            try {
                                new MessageDialog(msg + " " + code, "Failed", act);
                            }catch(Exception e) {
                                Log.d("multiMoodS","pair error "+e.getMessage());
                            }
                        }
                    });
                }

                @Override
                public void onFailure(String errorCode, String errorMsg) {
                    d.close();
                    ThingHomeSdk.getBleOperator().stopLeScan();
                    new MessageDialog(errorMsg+" "+errorCode,"Failed",act);
                }
            });
        });
    }

    // what the search of the devices needs: the location (the name of the Wi-Fi network and the scan) and, from Android 12, the Bluetooth scan and connection
    private String[] pairingPermissions() {
        if (android.os.Build.VERSION.SDK_INT >= 31) {
            return new String[]{Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.BLUETOOTH_SCAN, Manifest.permission.BLUETOOTH_CONNECT};
        }
        return new String[]{Manifest.permission.ACCESS_FINE_LOCATION, Manifest.permission.ACCESS_COARSE_LOCATION};
    }

    private boolean hasPairingPermissions() {
        for (String permission : pairingPermissions()) {
            if (ActivityCompat.checkSelfPermission(act, permission) != PackageManager.PERMISSION_GRANTED) {
                return false;
            }
        }
        return true;
    }

    public void searchWifiDevice(View view) {
        if (!hasPairingPermissions()) {
            ActivityCompat.requestPermissions(act, pairingPermissions(), PAIR_WIFI_PERMISSION_CODE);
            return;
        }
        if (selectedWifi.getText() == null || selectedWifi.getText().toString().isEmpty()) {
            new MessageDialog("please select wifi network or write wifi name","wifi name ?",act);
            return;
        }
        if (wifiPass.getText() == null || wifiPass.getText().toString().isEmpty()) {
            new MessageDialog("please enter wifi password","wifi password ?",act);
            return;
        }
        ScanningDialog d = new ScanningDialog(act,"Scanning Wifi Device");
        ThingHomeSdk.getActivatorInstance().getActivatorToken(HOME.getHomeId(),
                new IThingActivatorGetToken() {
                    @Override
                    public void onSuccess(String token) {
                        Log.d("scanWifiDevice" , "token "+token+" "+selectedWifi.getText().toString()+" "+wifiPass.getText().toString());
                        Token = token ;
                        ActivatorBuilder builder = new ActivatorBuilder()
                                .setSsid(selectedWifi.getText().toString())
                                .setContext(act)
                                .setPassword(wifiPass.getText().toString())
                                .setActivatorModel(ActivatorModelEnum.THING_EZ)
                                .setTimeOut(100)
                                .setToken(Token)
                                .setListener(new IThingSmartActivatorListener() {

                                                 @Override
                                                 public void onError(String errorCode, String errorMsg) {
                                                     d.close();
                                                     mTuyaActivator.stop();
                                                     new MessageDialog(errorMsg+" "+errorCode,"Failed",act);
                                                 }
                                                 @Override
                                                 public void onActiveSuccess(DeviceBean devResp) {
                                                     Log.d("scanWifiDevice" , "success ");
                                                     Audit.report("device.add", devResp.getName(), "device_id", devResp.getDevId(), "room", Room.RoomNumber);
                                                     d.close();
                                                     foundWifiDevice.setText(devResp.getName());
                                                     FOUND = devResp ;
                                                     FOUND_D = ThingHomeSdk.newDeviceInstance(FOUND.getDevId());
                                                     mTuyaActivator.stop();
                                                     new MessageDialog(devResp.getName(),"Success",act);
                                                 }
                                                 @Override
                                                 public void onStep(String step, Object data) {
                                                     d.close();
                                                     try {
                                                         DeviceBean dd = (DeviceBean) data ;
                                                         foundWifiDevice.setText(dd.getName());
                                                         FOUND = dd ;
                                                         FOUND_D = ThingHomeSdk.newDeviceInstance(FOUND.getDevId());
                                                         mTuyaActivator.stop();
                                                         new MessageDialog(dd.getName(),"Success",act);
                                                     } catch (Exception e) {
                                                         new MessageDialog(e.getMessage(),"error",act);
                                                     }
                                                 }
                                             }
                                );
                        mTuyaActivator = ThingHomeSdk.getActivatorInstance().newMultiActivator(builder);
                        mTuyaActivator.start();
                        d.show();
                        d.setOnDismiss(dialogInterface -> mTuyaActivator.stop());//.setOnDismissListener(dialogInterface -> mTuyaActivator.stop());
                    }

                    @Override
                    public void onFailure(String s, String s1) {
                        mTuyaActivator.stop();
                        new MessageDialog(s1+" "+s,"Failed",act);
                    }
                });
    }

    // the icon of each kind of device
    private static int iconOf(String type) {
        switch (type) {
            case "Power": return R.drawable.ic_power;
            case "ZGatway": return R.drawable.ic_gateway;
            case "AC": return R.drawable.ic_ac;
            case "Lock": return R.drawable.ic_lock_small;
            case "DoorSensor": return R.drawable.ic_dev_door;
            case "MotionSensor": return R.drawable.ic_dev_motion;
            case "Curtain": return R.drawable.ic_dev_curtain;
            case "Shutter": return R.drawable.ic_dev_shutter;
            case "ServiceSwitch": return R.drawable.ic_dev_service;
            case "IR": return R.drawable.ic_dev_ir;
            default: return R.drawable.ic_dev_switch;
        }
    }

    // the top of the page: for each kind of device that the room has, its icon and how many there are
    static void buildSummary(Activity act) {
        android.widget.GridLayout grid = act.findViewById(R.id.deviceSummary);
        TextView empty = act.findViewById(R.id.deviceSummaryEmpty);
        if (grid == null || empty == null || RoomDevices == null) {
            return;
        }
        grid.removeAllViews();
        float dp = act.getResources().getDisplayMetrics().density;
        int shown = 0;
        for (String type : com.ratco.checkin.Classes.DeviceNames.TYPES) {
            int count = 0;
            for (DeviceBean d : RoomDevices) {
                if (d != null && com.ratco.checkin.Classes.DeviceNames.matches(d.getName(), Room.namePrefix(), type)) {
                    count++;
                }
            }
            if (count == 0) {
                continue;
            }
            LinearLayout chip = new LinearLayout(act);
            chip.setOrientation(LinearLayout.HORIZONTAL);
            chip.setGravity(android.view.Gravity.CENTER_VERTICAL);
            chip.setBackgroundResource(R.drawable.bg_chip);
            chip.setPadding((int) (12 * dp), (int) (8 * dp), (int) (14 * dp), (int) (8 * dp));
            chip.setContentDescription(type);
            android.widget.ImageView icon = new android.widget.ImageView(act);
            icon.setImageResource(iconOf(type));
            icon.setColorFilter(OK_COLOR);
            chip.addView(icon, new LinearLayout.LayoutParams((int) (24 * dp), (int) (24 * dp)));
            TextView number = new TextView(act);
            number.setText(String.valueOf(count));
            number.setTextSize(android.util.TypedValue.COMPLEX_UNIT_SP, 18);
            number.setTypeface(null, android.graphics.Typeface.BOLD);
            number.setTextColor(act.getColor(R.color.ds_text));
            LinearLayout.LayoutParams numberParams = new LinearLayout.LayoutParams(android.view.ViewGroup.LayoutParams.WRAP_CONTENT, android.view.ViewGroup.LayoutParams.WRAP_CONTENT);
            numberParams.setMarginStart((int) (8 * dp));
            chip.addView(number, numberParams);
            android.widget.GridLayout.LayoutParams params = new android.widget.GridLayout.LayoutParams();
            params.setMargins((int) (4 * dp), (int) (4 * dp), (int) (4 * dp), (int) (4 * dp));
            grid.addView(chip, params);
            shown++;
        }
        empty.setVisibility(shown == 0 ? View.VISIBLE : View.GONE);
    }

    // the names of the devices that are already in the room
    private List<String> namesInRoom() {
        List<String> names = new ArrayList<>();
        if (RoomDevices != null) {
            for (DeviceBean d : RoomDevices) {
                if (d != null && d.getName() != null) {
                    names.add(d.getName());
                }
            }
        }
        return names;
    }

    // the list of the kinds without the ones that have no number left, and the list of the numbers of the chosen kind
    void refreshNamePickers() {
        if (DeviceTypes == null || DeviceTypesZ == null) {
            return;
        }
        fillTypes(DeviceTypes, offeredTypes);
        fillTypes(DeviceTypesZ, offeredTypesZ);
        fillNumbers(true);
        fillNumbers(false);
    }

    private void fillTypes(Spinner spinner, List<String> offered) {
        int was = spinner.getSelectedItemPosition();
        String before = was >= 0 && was < offered.size() ? offered.get(was) : null;
        offered.clear();
        offered.addAll(com.ratco.checkin.Classes.DeviceNames.availableTypes(Room.namePrefix(), namesInRoom()));
        List<String> shown = new ArrayList<>();
        for (String type : offered) {
            shown.add(Room.namePrefix() + type);
        }
        spinner.setAdapter(new ArrayAdapter<>(act, R.layout.spinners_item, shown));
        if (before != null && offered.contains(before)) {
            spinner.setSelection(offered.indexOf(before));
        }
    }

    private void fillNumbers(boolean wifi) {
        Spinner types = wifi ? DeviceTypes : DeviceTypesZ;
        Spinner numbers = wifi ? DeviceNumber : DeviceNumberZ;
        List<String> offered = wifi ? offeredTypes : offeredTypesZ;
        int at = types.getSelectedItemPosition();
        if (at < 0 || at >= offered.size()) {
            numbers.setAdapter(null);
            numbers.setVisibility(View.GONE);
            return;
        }
        String type = offered.get(at);
        List<Integer> free = com.ratco.checkin.Classes.DeviceNames.freeNumbers(Room.namePrefix(), type, namesInRoom());
        Object before = numbers.getSelectedItem();
        numbers.setAdapter(new ArrayAdapter<>(act, R.layout.spinners_item, free));
        numbers.setVisibility(com.ratco.checkin.Classes.DeviceNames.hasNumber(type) ? View.VISIBLE : View.GONE);
        if (before != null && free.contains(before)) {
            numbers.setSelection(free.indexOf(before));
        }
    }

    // the name that the two lists make, or an empty text when nothing is left to choose
    private String chosenName(boolean wifi) {
        Spinner types = wifi ? DeviceTypes : DeviceTypesZ;
        Spinner numbers = wifi ? DeviceNumber : DeviceNumberZ;
        List<String> offered = wifi ? offeredTypes : offeredTypesZ;
        int at = types.getSelectedItemPosition();
        if (at < 0 || at >= offered.size() || numbers.getSelectedItem() == null) {
            return "";
        }
        return com.ratco.checkin.Classes.DeviceNames.fullName(Room.namePrefix(), offered.get(at), (Integer) numbers.getSelectedItem());
    }

    public void renameDevice(View view) {
        final String chosen = chosenName(true);
        if (!chosen.isEmpty()) {
            WaitDialog d = new WaitDialog(act);
            if (FOUND != null ) {
                ThingHomeSdk.newDeviceInstance(FOUND.getDevId()).renameDevice(chosen, new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        d.stop();
                        new MessageDialog(error+" "+code,"Failed",act);
                    }

                    @Override
                    public void onSuccess() {
                        d.stop();
                        Toast.makeText(act, "Name Changed Successfully", Toast.LENGTH_LONG).show();
                        NewName = chosen;
                        foundWifiDevice.setText(NewName);
                        foundWifiDevice.setTextColor(OK_COLOR);
                        FOUND.setName(NewName);
                    }
                });
            }
            else {
                d.stop();
                Toast.makeText( act,"Device is null " , Toast.LENGTH_LONG).show();
            }
        }
        else {
            Toast.makeText( act,"Write New Device Name " , Toast.LENGTH_LONG).show();
        }
    }

    public void saveDevice(View view) {
        if (NewName == null) {
            Toast.makeText(act,"Rename Device First " , Toast.LENGTH_LONG).show();
        }
        else if (NewName.equals(Room.namePrefix()+"Power")) {
            Room.setPOWER_B(FOUND);
            Room.setPOWER(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            power.setText(getResources().getString(R.string.yes));
            power.setTextColor(OK_COLOR);
            Room.setPowerSwitchStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"ZGatway")) {
            Room.setGATEWAY_B(FOUND);
            Room.setGATEWAY(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            gateway.setText(getResources().getString(R.string.yes));
            gateway.setTextColor(OK_COLOR);
            Room.setZBGatewayStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"AC")) {
            Room.setAC_B(FOUND);
            Room.setAC(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            ac.setText(getResources().getString(R.string.yes));
            ac.setTextColor(OK_COLOR);
            Room.setThermostatStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"DoorSensor")) {
            Room.setDOORSENSOR_B(FOUND);
            Room.setDOORSENSOR(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            door.setText(getResources().getString(R.string.yes));
            door.setTextColor(OK_COLOR);
            Room.setDoorSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"MotionSensor1")) {
            Room.setMOTIONSENSOR_B1(FOUND);
            Room.setMOTIONSENSOR1(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"MotionSensor2")) {
            Room.setMOTIONSENSOR_B2(FOUND);
            Room.setMOTIONSENSOR2(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"MotionSensor3")) {
            Room.setMOTIONSENSOR_B3(FOUND);
            Room.setMOTIONSENSOR3(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"MotionSensor4")) {
            Room.setMOTIONSENSOR_B4(FOUND);
            Room.setMOTIONSENSOR4(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"MotionSensor5")) {
            Room.setMOTIONSENSOR_B5(FOUND);
            Room.setMOTIONSENSOR5(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Curtain")) {
            Room.setCURTAIN_B(FOUND);
            Room.setCURTAIN(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            curtain.setText(getResources().getString(R.string.yes));
            curtain.setTextColor(OK_COLOR);
            Room.setCurtainSwitchStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"ServiceSwitch")) {
            Room.setSERVICE1_B(FOUND);
            Room.setSERVICE1(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            service.setText(getResources().getString(R.string.yes));
            service.setTextColor(OK_COLOR);
            Room.setServiceSwitchStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch1")) {
            Room.setSWITCH1_B(FOUND);
            Room.setSWITCH1(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch1.setText(getResources().getString(R.string.yes));
            switch1.setTextColor(OK_COLOR);
            Room.setSwitch1Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch2")) {
            Room.setSWITCH2_B(FOUND);
            Room.setSWITCH2(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch2.setText(getResources().getString(R.string.yes));
            switch2.setTextColor(OK_COLOR);
            Room.setSwitch2Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch3")) {
            Room.setSWITCH3_B(FOUND);
            Room.setSWITCH3(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch3.setText(getResources().getString(R.string.yes));
            switch3.setTextColor(OK_COLOR);
            Room.setSwitch3Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch4")) {
            Room.setSWITCH4_B(FOUND);
            Room.setSWITCH4(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch4.setText(getResources().getString(R.string.yes));
            switch4.setTextColor(OK_COLOR);
            Room.setSwitch4Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch5")) {
            Room.setSWITCH5_B(FOUND);
            Room.setSWITCH5(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch5.setText(getResources().getString(R.string.yes));
            switch5.setTextColor(OK_COLOR);
            Room.setSwitch5Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch6")) {
            Room.setSWITCH6_B(FOUND);
            Room.setSWITCH6(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch6.setText(getResources().getString(R.string.yes));
            switch6.setTextColor(OK_COLOR);
            Room.setSwitch6Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch7")) {
            Room.setSWITCH7_B(FOUND);
            Room.setSWITCH7(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch7.setText(getResources().getString(R.string.yes));
            switch7.setTextColor(OK_COLOR);
            Room.setSwitch7Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewName.equals(Room.namePrefix()+"Switch8")) {
            Room.setSWITCH8_B(FOUND);
            Room.setSWITCH8(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch8.setText(getResources().getString(R.string.yes));
            switch8.setTextColor(OK_COLOR);
            Room.setSwitch8Status(String.valueOf(Room.id),"1",act);
        }
        else {
            Toast.makeText(act,"Device Not Detected" , Toast.LENGTH_LONG).show();
        }
        RoomDevices.add(FOUND);
        resetRoomDevices(act);
        Rooms.refreshSystem();
    }

    //________________________________________________________


    // for Zigbee Devices_______________________________

    public void searchZigBeeDevice(View view) {
        if (Room.getGATEWAY_B() != null ) {
            Log.d("gatewayType","wifi");
            ScanningDialog d = new ScanningDialog(act,"Scanning ZIGBEE Device");
            ThingGwSubDevActivatorBuilder builder = new ThingGwSubDevActivatorBuilder()
                    .setDevId(Room.getGATEWAY_B().devId)
                    .setTimeOut(90)
                    .setListener(new IThingSmartActivatorListener() {

                                     @Override
                                     public void onError(String errorCode, String errorMsg) {
                                         d.close();
                                         mTuyaGWActivator.stop();
                                         new MessageDialog(errorMsg+" "+errorCode,"Failed",act);
                                     }
                                     @Override
                                     public void onActiveSuccess(DeviceBean devResp) {
                                         d.close();
                                         Audit.report("device.add", devResp.getName(), "device_id", devResp.getDevId(), "room", Room.RoomNumber);
                                         FOUND = devResp ;
                                         FOUND_D = ThingHomeSdk.newDeviceInstance(devResp.getDevId());
                                         foundZigBeeDevice.setText(devResp.getName());
                                         mTuyaGWActivator.stop();
                                         new MessageDialog(devResp.getName(),"Found",act);
                                     }
                                     @Override
                                     public void onStep(String step, Object data) {
                                         d.close();
                                         try {
                                             DeviceBean dd = (DeviceBean) data ;
                                             FOUND = dd ;
                                             FOUND_D = ThingHomeSdk.newDeviceInstance(dd.getDevId());
                                             new MessageDialog(dd.getName(),"Found",act);
                                             foundZigBeeDevice.setText(dd.getName());
                                             mTuyaGWActivator.stop();
                                             new MessageDialog(dd.getName(),"Found",act);
                                         } catch (Exception e) {
                                             mTuyaGWActivator.stop();
                                             new MessageDialog(e.getMessage(),"Error",act);
                                         }
                                     }
                                 });
            mTuyaGWActivator = ThingHomeSdk.getActivatorInstance(). newGwSubDevActivator(builder);
            mTuyaGWActivator.start();
            d.show();
            d.setOnDismiss(dialogInterface -> mTuyaGWActivator.stop());//.setOnDismissListener(dialogInterface -> mTuyaGWActivator.stop());
        }
        else if (Room.getWiredZBGateway() != null ) {
            Log.d("gatewayType","wired");
            ScanningDialog d = new ScanningDialog(act,"Scanning ZIGBEE Device");
            ThingGwSubDevActivatorBuilder builder = new ThingGwSubDevActivatorBuilder()
                    .setDevId(Room.getGATEWAY_B().devId)
                    .setTimeOut(150)
                    .setListener(new IThingSmartActivatorListener() {

                                     @Override
                                     public void onError(String errorCode, String errorMsg)
                                     {
                                         d.close();
                                         mTuyaGWActivator.stop();
                                     }

                                     @Override
                                     public void onActiveSuccess(DeviceBean devResp) {
                                         d.close();
                                         FOUND = devResp ;
                                         FOUND_D = ThingHomeSdk.newDeviceInstance(devResp.getDevId());
                                         Audit.report("device.add", devResp.getName(), "device_id", devResp.getDevId(), "room", Room.RoomNumber);
                                         Toast.makeText(act,"Device Saved" , Toast.LENGTH_LONG).show();
                                         foundZigBeeDevice.setText(devResp.getName());
                                         mTuyaGWActivator.stop();
                                     }

                                     @Override
                                     public void onStep(String step, Object data) {
                                         d.close();
                                         Rooms.CHANGE_STATUS = true ;
                                         mTuyaGWActivator.stop();
                                     }
                                 }
                    );
            mTuyaGWActivator = ThingHomeSdk.getActivatorInstance(). newGwSubDevActivator(builder);
            mTuyaGWActivator.start();
            d.show();
            d.setOnDismiss(dialogInterface -> mTuyaGWActivator.stop());//.setOnDismissListener(dialogInterface -> mTuyaGWActivator.stop());
        }
        else {
            Toast.makeText(act,"this Room Has No ZIGBEE Gateway",Toast.LENGTH_LONG).show();
        }
    }

    public void renameDeviceZ(View view) {
        final String chosen = chosenName(false);
        if (!chosen.isEmpty()) {
            WaitDialog d = new WaitDialog(act);
            if (FOUND_D != null ) {
                FOUND_D.renameDevice(chosen, new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        d.stop();
                        new MessageDialog(error+" "+code,"Failed",act);
                    }
                    @Override
                    public void onSuccess() {
                        d.stop();
                        NewNameZ = chosen;
                        FOUND.setName(NewNameZ);
                        foundZigBeeDevice.setText(NewNameZ);
                        foundZigBeeDevice.setTextColor(OK_COLOR);
                        Toast.makeText(act, "Name Changed Successfully", Toast.LENGTH_LONG).show();
                    }
                });
            }
            else {
                d.stop();
                Toast.makeText(act,"No Found Device",Toast.LENGTH_LONG).show();
            }
        }
        else {
            Toast.makeText( act,"Write New Device Name " , Toast.LENGTH_LONG).show();
        }
    }

    public void saveZigbeeDevice(View view) {
        if (NewNameZ == null) {
            Toast.makeText(act,"Rename Device First " , Toast.LENGTH_LONG).show();
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Power")) {
            Room.setPOWER_B(FOUND);
            Room.setPOWER(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            power.setText(getResources().getString(R.string.yes));
            power.setTextColor(OK_COLOR);
            Room.setPowerSwitchStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"ZGatway")) {
            Room.setGATEWAY_B(FOUND);
            Room.setGATEWAY(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            gateway.setText(getResources().getString(R.string.yes));
            gateway.setTextColor(OK_COLOR);
            Room.setZBGatewayStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"AC")) {
            Room.setAC_B(FOUND);
            Room.setAC(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            ac.setText(getResources().getString(R.string.yes));
            ac.setTextColor(OK_COLOR);
            Room.setThermostatStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"DoorSensor")) {
            Room.setDOORSENSOR_B(FOUND);
            Room.setDOORSENSOR(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            door.setText(getResources().getString(R.string.yes));
            door.setTextColor(OK_COLOR);
            Room.setDoorSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"MotionSensor1")) {
            Room.setMOTIONSENSOR_B1(FOUND);
            Room.setMOTIONSENSOR1(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"MotionSensor2")) {
            Room.setMOTIONSENSOR_B2(FOUND);
            Room.setMOTIONSENSOR2(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"MotionSensor3")) {
            Room.setMOTIONSENSOR_B3(FOUND);
            Room.setMOTIONSENSOR3(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"MotionSensor4")) {
            Room.setMOTIONSENSOR_B4(FOUND);
            Room.setMOTIONSENSOR4(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"MotionSensor5")) {
            Room.setMOTIONSENSOR_B5(FOUND);
            Room.setMOTIONSENSOR5(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            motion.setText(getResources().getString(R.string.yes));
            motion.setTextColor(OK_COLOR);
            Room.setMotionSensorStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Curtain")) {
            Room.setCURTAIN_B(FOUND);
            Room.setCURTAIN(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            curtain.setText(getResources().getString(R.string.yes));
            curtain.setTextColor(OK_COLOR);
            Room.setCurtainSwitchStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"ServiceSwitch")) {
            Room.setSERVICE1_B(FOUND);
            Room.setSERVICE1(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            service.setText(getResources().getString(R.string.yes));
            service.setTextColor(OK_COLOR);
            Room.setServiceSwitchStatus(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch1")) {
            Room.setSWITCH1_B(FOUND);
            Room.setSWITCH1(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch1.setText(getResources().getString(R.string.yes));
            switch1.setTextColor(OK_COLOR);
            Room.setSwitch1Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch2")) {
            Room.setSWITCH2_B(FOUND);
            Room.setSWITCH2(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch2.setText(getResources().getString(R.string.yes));
            switch2.setTextColor(OK_COLOR);
            Room.setSwitch2Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch3")) {
            Room.setSWITCH3_B(FOUND);
            Room.setSWITCH3(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch3.setText(getResources().getString(R.string.yes));
            switch3.setTextColor(OK_COLOR);
            Room.setSwitch3Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch4")) {
            Room.setSWITCH4_B(FOUND);
            Room.setSWITCH4(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch4.setText(getResources().getString(R.string.yes));
            switch4.setTextColor(OK_COLOR);
            Room.setSwitch4Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch5")) {
            Room.setSWITCH5_B(FOUND);
            Room.setSWITCH5(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch5.setText(getResources().getString(R.string.yes));
            switch5.setTextColor(OK_COLOR);
            Room.setSwitch5Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch6")) {
            Room.setSWITCH6_B(FOUND);
            Room.setSWITCH6(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch6.setText(getResources().getString(R.string.yes));
            switch6.setTextColor(OK_COLOR);
            Room.setSwitch6Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch7")) {
            Room.setSWITCH7_B(FOUND);
            Room.setSWITCH7(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch7.setText(getResources().getString(R.string.yes));
            switch7.setTextColor(OK_COLOR);
            Room.setSwitch7Status(String.valueOf(Room.id),"1",act);
        }
        else if (NewNameZ.equals(Room.namePrefix()+"Switch8")) {
            Room.setSWITCH8_B(FOUND);
            Room.setSWITCH8(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            switch8.setText(getResources().getString(R.string.yes));
            switch8.setTextColor(OK_COLOR);
            Room.setSwitch8Status(String.valueOf(Room.id),"1",act);
        }
        else {
            Toast.makeText(act,"Device Not Detected" , Toast.LENGTH_LONG).show();
        }
        if (App.searchDeviceInList(RoomDevices,FOUND.devId) == null) {
            RoomDevices.add(FOUND);
        }
        resetRoomDevices(act);
        Rooms.refreshSystem();
    }

    //____________________________________________________


    // for Wired Gateway Locks _______________________________

    public void searchWireZBGateway(View view) {
        Log.d("WiredProb","start search");
        ScanningDialog d = new ScanningDialog(act,"Scanning Wired Gateway Device");
        final boolean[] showing = {false};
        d.show();
//        ITuyaDeviceActivator a = TuyaHomeSdk.getActivatorInstance();
//        a.getActivatorToken(HOME.getHomeId(), new ITuyaActivatorGetToken() {
//            @Override
//            public void onSuccess(String token) {
//                Log.d("WiredProb","token done: "+token);
//                Token = token ;
//                TuyaGwActivatorBuilder builder = new TuyaGwActivatorBuilder()
//                        .setToken(Token)
//                        .setTimeOut(60)
//                        .setContext(act)
//                        //.setHgwBean(hgwBean)
//                        .setListener(new ITuyaSmartActivatorListener() {
//
//                            @Override
//                            public void onError(String errorCode, String errorMsg) {
//                                Log.d("WiredProb","error: "+errorMsg);
//                                d.close();
//                                mITuyaActivator.stop();
//                                Toast.makeText(act,errorMsg,Toast.LENGTH_LONG).show();
//                                new MessageDialog(errorMsg+" "+errorCode,"Failed",act);
//                            }
//                            @Override
//                            public void onActiveSuccess(DeviceBean devResp) {
//                                Log.d("WiredProb","add done");
//                                d.close();
//                                FOUND = devResp ;
//                                FOUND_G = TuyaHomeSdk.newGatewayInstance(devResp.devId);
//                                foundWireZbGateway.setText(FOUND.getName());
//                                foundWireZbGateway.setTextColor(OK_COLOR);
//                                wireZbGatewayNewName.setText(Room.namePrefix() + "ZGatway");
//                                wireZbGatewayNewName.setTextColor(Color.WHITE);
//                                mITuyaActivator.stop();
//                                new MessageDialog(devResp.name,"Found",act);
//                            }
//                            @Override
//                            public void onStep(String step, Object data) {
//                                Log.d("WiredProb","step: "+step);
//                                d.close();
//                                try {
//                                    DeviceBean dd = (DeviceBean) data;
//                                    Log.d("stepProblem", step + " " + dd.getName());
//                                    FOUND = dd;
//                                    FOUND_G = TuyaHomeSdk.newGatewayInstance(dd.devId);
//                                    foundWireZbGateway.setText(FOUND.getName());
//                                    foundWireZbGateway.setTextColor(OK_COLOR);
//                                    wireZbGatewayNewName.setText(Room.namePrefix() + "ZGatway");
//                                    wireZbGatewayNewName.setTextColor(Color.WHITE);
//                                    mITuyaActivator.stop();
//                                    new MessageDialog(dd.name, "Found", act);
//                                }
//                                catch (Exception e) {
//                                    new MessageDialog(e.getMessage(), "error", act);
//                                }
//                            }
//                        });
//
//                mITuyaActivator = TuyaHomeSdk.getActivatorInstance().newGwActivator(builder);
//                mITuyaActivator.start() ;
//                d.show().setOnDismissListener(dialogInterface -> mITuyaActivator.stop());
//            }
//            @Override
//            public void onFailure(String errorCode, String errorMsg) {
//                Log.d("WiredProb","token error: "+ errorMsg);
//                new MessageDialog(errorMsg,"error",act);
//            }
//        });

        mTuyaGwSearcher = ThingHomeSdk.getActivatorInstance().newThingGwActivator().newSearcher();
        Log.d("WiredProb","after search");
        mTuyaGwSearcher.registerGwSearchListener(hgwBean -> {
            Log.d("WiredProb","device found: "+hgwBean.getProductKey());
            IThingDeviceActivator a = ThingHomeSdk.getActivatorInstance();
            a.getActivatorToken(HOME.getHomeId(), new IThingActivatorGetToken() {
                @Override
                public void onSuccess(String token) {
                    Log.d("WiredProb","token done: "+token);
                    Token = token ;
                    ThingGwActivatorBuilder builder = new ThingGwActivatorBuilder()
                            .setToken(Token)
                            .setTimeOut(60)
                            .setContext(act)
                            .setHgwBean(hgwBean)
                            .setListener(new IThingSmartActivatorListener() {

                                             @Override
                                             public void onError(String errorCode, String errorMsg) {
                                                 Log.d("WiredProb","error: "+errorMsg);
                                                 d.close();
                                                 showing[0] = false;
                                                 mITuyaActivator.stop();
                                                 Toast.makeText(act,errorMsg,Toast.LENGTH_LONG).show();
                                                 new MessageDialog(errorMsg+" "+errorCode,"Failed",act);
                                             }
                                             @Override
                                             public void onActiveSuccess(DeviceBean devResp) {
                                                 Log.d("WiredProb","add done");
                                                 Audit.report("gateway.add", devResp.getName(), "device_id", devResp.getDevId(), "room", Room.RoomNumber);
                                                 d.close();
                                                 showing[0] = false;
                                                 FOUND = devResp ;
                                                 FOUND_G = ThingHomeSdk.newGatewayInstance(devResp.devId);
                                                 foundWireZbGateway.setText(FOUND.getName());
                                                 foundWireZbGateway.setTextColor(OK_COLOR);
                                                 wireZbGatewayNewName.setText(Room.namePrefix() + "ZGatway");
                                                 wireZbGatewayNewName.setTextColor(Color.WHITE);
                                                 mITuyaActivator.stop();
                                                 new MessageDialog(devResp.name,"Found",act);
                                             }
                                             @Override
                                             public void onStep(String step, Object data) {
                                                 Log.d("WiredProb","step: "+step);
                                                 d.close();
                                                 showing[0] = false;
                                                 try {
                                                     DeviceBean dd = (DeviceBean) data;
                                                     Log.d("stepProblem", step + " " + dd.getName());
                                                     FOUND = dd;
                                                     FOUND_G = ThingHomeSdk.newGatewayInstance(dd.devId);
                                                     foundWireZbGateway.setText(FOUND.getName());
                                                     foundWireZbGateway.setTextColor(OK_COLOR);
                                                     wireZbGatewayNewName.setText(Room.namePrefix() + "ZGatway");
                                                     wireZbGatewayNewName.setTextColor(Color.WHITE);
                                                     mITuyaActivator.stop();
                                                     new MessageDialog(dd.name, "Found", act);
                                                 }
                                                 catch (Exception e) {
                                                     mITuyaActivator.stop();
                                                     new MessageDialog(e.getMessage(), "error", act);
                                                 }
                                             }
                                         });
                    mITuyaActivator = ThingHomeSdk.getActivatorInstance().newGwActivator(builder);
                    mITuyaActivator.start() ;
                    mTuyaGwSearcher.unRegisterGwSearchListener();
                    if (!showing[0]) {
                        d.setOnDismiss(new DialogInterface.OnDismissListener() {
                            @Override
                            public void onDismiss(DialogInterface dialogInterface) {
                                showing[0] = false;
                                mITuyaActivator.stop();
                            }
                        });
                        showing[0] = true;
                    }
                }
                @Override
                public void onFailure(String errorCode, String errorMsg) {
                    Log.d("WiredProb","token error: "+ errorMsg);
                    new MessageDialog(errorMsg,"error",act);
                }
            });
        });
    }

    public void renameWiredGateway(View view) {
        if (FOUND != null) {
            FOUND_D = ThingHomeSdk.newDeviceInstance(FOUND.getDevId());
            FOUND_D.renameDevice(Room.namePrefix()+"ZGatway", new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    new MessageDialog(error+" "+code,"Failed",act);
                }
                @Override
                public void onSuccess() {
                    FOUND.setName(wireZbGatewayNewName.getText().toString());
                    foundWireZbGateway.setText(wireZbGatewayNewName.getText().toString());
                    foundWireZbGateway.setTextColor(OK_COLOR);
                }
            });
            Log.d("wiredNewName" , FOUND.name);
        }
        else {
            Toast.makeText( act,"Write New Device Name " , Toast.LENGTH_LONG).show();
        }
    }

    public void saveWiredGateway(View view) {
        if (!foundWireZbGateway.getText().toString().isEmpty()) {
            Room.setGATEWAY_B(FOUND);
            Room.setGATEWAY(ThingHomeSdk.newDeviceInstance(FOUND.getDevId()));
            gateway.setText(getResources().getString(R.string.yes));
            gateway.setTextColor(OK_COLOR);
            Room.setZBGatewayStatus(String.valueOf(Room.id),"1",act);
            RoomDevices.add(FOUND);
            resetRoomDevices(act);
            Rooms.refreshSystem();
        }
    }

    //____________________________________________________


    // for Bluetooth Locks _______________________________

    private void initBtService() {
        TTLockClient.getDefault().prepareBTService(getApplicationContext());
    }

    public void scanLocks(View view) {
        //check BT active
        boolean isBtEnable = TTLockClient.getDefault().isBLEEnabled(act);
        if (!isBtEnable) {
            TTLockClient.getDefault().requestBleEnable(act);
        }
        //start scan
        if (ContextCompat.checkSelfPermission(this, Manifest.permission.ACCESS_FINE_LOCATION) != PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{Manifest.permission.ACCESS_FINE_LOCATION}, REQUEST_PERMISSION_REQ_CODE);
            return;
        }

        getScanLockCallback();
    }

    private void getScanLockCallback() {
        WaitDialog l = new WaitDialog(act);
        TTLockClient.getDefault().startScanLock(new ScanLockCallback() {
            @Override
            public void onScanLockSuccess(ExtendedBluetoothDevice device)
            {
                l.stop();
                Rooms.CHANGE_STATUS = true ;
                FOUND_LOCK = device ;
                foundLock.setText(device.getName());
                TTLockClient.getDefault().stopScanLock();
                foundLockNewName.setText(Room.namePrefix() + "Lock");
            }

            @Override
            public void onFail(LockError error) {
                l.stop();
            }
        });
    }

    public void saveLock(View view) {
        if (!FOUND_LOCK.getName().equals(Room.namePrefix()+"Lock")) {
            Toast.makeText(act,"Please Rename Lock First ",Toast.LENGTH_LONG).show();
        }
        else {
            TTLockClient.getDefault().initLock(FOUND_LOCK, new InitLockCallback()
            {
                @Override
                public void onInitLockSuccess(String lockData) {
                    //this must be done after lock is initialized,call server api to post to your server
                    Rooms.CHANGE_STATUS = true ;
                    if ( FeatureValueUtil.isSupportFeature(lockData, FeatureValue.NB_LOCK) )
                    {
                        setNBServerForNBLock( lockData);
                    }
                    else {
                        WaitDialog l = new WaitDialog(act);
                        String url = "";
                        StringRequest request = new GrmsRequest(Request.Method.POST, url, response -> {
                            l.stop();
                            if (response.equals("1"))
                            {
                                Toast.makeText(act, "--lock is initialized success--", Toast.LENGTH_LONG).show();
                                lock.setTextColor(OK_COLOR);
                                lock.setText(getResources().getString(R.string.yes));
                                //upload2Server(lockData);
                            }
                        }, error -> {
                            l.stop();
                            Toast.makeText(act, error.getMessage(), Toast.LENGTH_LONG).show();
                        })
                        {
                            @Override
                            protected Map<String, String> getParams() {
                                Map<String,String> Params = new HashMap<>();
                                Params.put("room", String.valueOf(Room.RoomNumber));
                                Params.put("id",String.valueOf(Room.id) );
                                Params.put("value" , "1");
                                return Params;
                            }
                        };
                        Volley.newRequestQueue(act).add(request);
                    }
                }

                @Override
                public void onFail(LockError error)
                {
                    Toast.makeText(act, error.getErrorMsg(), Toast.LENGTH_LONG).show();
                    //ToastMaker.MakeToast(error.getErrorMsg(),act);
                }
            });
        }
    }

    public void renameLock(View view) {
        if (FOUND_LOCK != null) {
            FOUND_LOCK.setName(Room.namePrefix()+"Lock");
            foundLock.setText(FOUND_LOCK.getName());
            foundLock.setTextColor(OK_COLOR);
        }
        else {
            Toast.makeText(act,"Found Lock Is Null",Toast.LENGTH_LONG).show();
        }
    }

    public static void setNBServerForNBLock(final String lockData) {
        //NB server port
        short mNBServerPort = 8011;
        String mNBServerAddress = "192.127.123.11";
        TTLockClient.getDefault().setNBServerInfo(mNBServerPort, mNBServerAddress, lockData, new SetNBServerCallback() {
            @Override
            public void onSetNBServerSuccess(int battery) {
                Toast.makeText(act, "--set NB server success--", Toast.LENGTH_LONG).show();
                //upload2Server(lockData);
            }
            @Override
            public void onFail(LockError error) {
                Toast.makeText(act, error.getErrorMsg(), Toast.LENGTH_LONG).show();
                //no matter callback is success or fail,upload lockData to server.
                //upload2Server(lockData);
            }
        });
    }

//    public static void upload2Server(String lockData) {
//        Calendar c = Calendar.getInstance() ;
//        c.setTimeInMillis(System.currentTimeMillis());
//        String lockAlias = "MyTestLock" + c.get(Calendar.DAY_OF_MONTH);
//        ApiService apiService = RetrofitAPIManager.provideClientApi();
//        Call<ResponseBody> call = apiService.lockInit(ApiService.CLIENT_ID,Rooms.acc.getAccess_token() , lockData,lockAlias,System.currentTimeMillis());
//        RetrofitAPIManager.enqueue(call, new TypeToken<LockInitResultObj>() {
//        }, result -> {
//            if (!result.success) {
//                Toast.makeText(act, "-init fail-to server-", Toast.LENGTH_LONG).show();
//                return;
//            }
//            Toast.makeText(act, "--init lock success--", Toast.LENGTH_LONG).show();
//        }, requestError -> Toast.makeText(act, requestError.getMessage()+"error", Toast.LENGTH_LONG).show());
//    }

    public static void resetRoomDevices(Activity act) {
        RoomDevices = com.ratco.checkin.Classes.Room.getRoomDevices(Room);
        setRoomDevices(act);
        RecyclerView devicesR = act.findViewById(R.id.devicesRecycler);
        GridLayoutManager manager = new GridLayoutManager(act,8);
        devicesR.setLayoutManager(manager);
        Device_Adapter adapter = new Device_Adapter(RoomDevices);
        devicesR.setAdapter(adapter);
        if (act instanceof RoomManager) {
            ((RoomManager) act).refreshNamePickers();
        }
    }

    //____________________________________________________

}