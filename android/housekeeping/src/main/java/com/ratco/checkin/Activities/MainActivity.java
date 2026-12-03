package com.ratco.checkin.Activities;


import com.ratco.checkin.Classes.RoomWatchers;
import com.ratco.checkin.Api.Secure;
import com.ratco.checkin.Classes.Names;
import com.ratco.checkin.Api.UiPrefs;
import com.ratco.checkin.Api.GrmsRequest;
import com.ratco.checkin.Api.Session;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.AlertDialog;
import android.app.Dialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.graphics.Color;
import android.os.Build;
import android.os.Bundle;
import android.util.Log;
import android.view.Menu;
import android.view.MenuInflater;
import android.view.MenuItem;
import android.view.View;
import android.view.Window;
import android.widget.Button;
import android.widget.EditText;
import android.widget.ImageButton;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.NonNull;
import androidx.annotation.RequiresApi;
import androidx.appcompat.app.AppCompatActivity;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.LinearLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;
import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.database.ValueEventListener;
import com.google.firebase.messaging.FirebaseMessaging;
import com.google.gson.Gson;
import com.google.gson.reflect.TypeToken;
import com.ratco.checkin.Adapters.DND_Adapter;
import com.ratco.checkin.Adapters.OrdersAdapter;
import com.ratco.checkin.Adapters.OrdersGridAdapter;
import com.ratco.checkin.Classes.DefaultExceptionHandler;
import com.ratco.checkin.Classes.ProjectsVariablesClass;
import com.ratco.checkin.Classes.ROOM;
import com.ratco.checkin.Classes.User;
import com.ratco.checkin.Classes.cleanOrder;
import com.ratco.checkin.DBs.DNDDB;
import com.ratco.checkin.DBs.OrdersDB;
import com.ratco.checkin.Dialogs.LoadingDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.HomeBeanCallBack;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.RoomServiceCallback;
import com.ratco.checkin.Interfaces.VolleyCallback;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.TTLOCK.AccountInfo;
import com.ratco.checkin.TTLOCK.ApiService;
import com.ratco.checkin.TTLOCK.LockObj;
import com.ratco.checkin.TTLOCK.RetrofitAPIManager;
import com.thingclips.smart.android.user.api.ILoginCallback;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.callback.IThingGetHomeListCallback;
import com.thingclips.smart.home.sdk.callback.IThingHomeResultCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.ttlock.bl.sdk.util.DigitUtil;
import com.ttlock.bl.sdk.util.GsonUtil;
import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;
import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.Collections;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.Timer;
import java.util.TimerTask;
import com.ratco.checkin.R;

import retrofit2.Call;
import retrofit2.Callback;


public class MainActivity extends AppCompatActivity {
    private Activity act;
    private static String getRoomsUrl;
    static boolean activityStatus = false;
    private static FirebaseDatabase database;
    private static RecyclerView DNDRecycler,OrdersRecycler;
    // all the listeners of the rooms (closed together)
    private static final RoomWatchers watchers = new RoomWatchers();
    private static String DEP = "";
    static SharedPreferences sharedPreferences;
    static SharedPreferences.Editor editor ;
    public static final String SHARED_PREF_NAME = "MyPref";
    public final static String KEY_MyRooms = "MyRooms";
    private static AccountInfo accountInfo;
    static AccountInfo acc;
    static String password;
    static List<LockObj> lockObjects = new ArrayList<>();
    static List<DeviceBean> Devices;
    static List<ROOM> Rooms;
    static List<cleanOrder> list ;
    List<cleanOrder> dndList;
    OrdersDB orderDB;
    DNDDB dndDB;
    static public DatabaseReference MyFireUser, myRoomsReference;
    public static List<String> CurrentRoomsStatus;
    public static RequestQueue Q ;
    LoadingDialog loading;
    LinearLayout HOME,ROOMS_BTN;
    OrdersAdapter ADAPTER;
    DND_Adapter dnd_adapter;
    ImageButton ViewButton;
    LinearLayoutManager ordersManager;
    GridLayoutManager ordersGridManager;
    boolean isLists = true;
    Gson g;



    //--------------------------------------------------------
    //Activity Methods
    @Override
    protected void onStart() {
        super.onStart();
        activityStatus = true;
    }

    @Override
    protected void onPause() {
        super.onPause();
    }

    @Override
    protected void onStop() {
        super.onStop();
        activityStatus = false;
    }

    @Override
    public void onResume() {
        super.onResume();
    }

    @Override
    protected void onDestroy() {
        super.onDestroy();
        watchers.clear();
        if (loading != null) {
            loading.close();
        }
    }

    @RequiresApi(api = Build.VERSION_CODES.N)
    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        if (MyApp.My_USER == null || MyApp.MyProject == null) {
            // the system killed the app in the background: the login screen logs the saved employee in again
            startActivity(new Intent(this, LogIn.class));
            finish();
            return;
        }
        setContentView(R.layout.activity_main);
        setActivity();
        getData();
        // Android 13 and above: the employee must allow the notifications of the orders
        if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.TIRAMISU
                && checkSelfPermission(android.Manifest.permission.POST_NOTIFICATIONS) != android.content.pm.PackageManager.PERMISSION_GRANTED) {
            requestPermissions(new String[]{android.Manifest.permission.POST_NOTIFICATIONS}, 77);
        }
        Thread.setDefaultUncaughtExceptionHandler(new DefaultExceptionHandler(this));
    }

    void setActivity() {
        defineLists();
        defineViews();
        setFirebase();
        setSharedPreferences();
        DEP = MyApp.My_USER.department;
    }

    void defineViews() {
        act = this;
        MyApp.actList.add(act);
        ViewButton = findViewById(R.id.imageButton3);
        TextView mainText = findViewById(R.id.mainText);
        mainText.setText(getString(R.string.orders_title, Names.department(this, MyApp.My_USER.department)));
        DNDRecycler = findViewById(R.id.dnd_recycler);
        OrdersRecycler = findViewById(R.id.orders_recycler);
        ordersManager = new LinearLayoutManager(act,RecyclerView.VERTICAL,false);
        ordersGridManager = new GridLayoutManager(act,3);
        OrdersRecycler.setLayoutManager(ordersManager);
        ADAPTER = new OrdersAdapter(list);
        OrdersRecycler.setAdapter(ADAPTER);
        Q = MyApp.queue();
        orderDB = new OrdersDB(act);
        dndDB = new DNDDB(act);
        orderDB.removeAll();
        GridLayoutManager manager = new GridLayoutManager(this, 4);
        manager.setOrientation(LinearLayoutManager.VERTICAL);
        DNDRecycler.setLayoutManager(manager);
        dnd_adapter = new DND_Adapter(dndList);
        DNDRecycler.setAdapter(dnd_adapter);
        HOME = findViewById(R.id.homeLayout);
        ROOMS_BTN = findViewById(R.id.roomsLayout);
        ROOMS_BTN.setOnClickListener(v -> {
            Intent i = new Intent(act,ROOMS.class);
            startActivity(i);
        });
        // the menu of the employee (the screen has no action bar): his name, the rooms, the password, the logout
        findViewById(R.id.account_button).setOnClickListener(v -> {
            android.widget.PopupMenu popup = new android.widget.PopupMenu(act, v);
            popup.getMenuInflater().inflate(R.menu.main_menu, popup.getMenu());
            popup.getMenu().getItem(0).setTitle(MyApp.My_USER.name);
            popup.setOnMenuItemClickListener(this::onOptionsItemSelected);
            popup.show();
        });
        ViewButton.setOnClickListener(v -> {
            if (OrdersRecycler.getLayoutManager() == ordersManager) {
                OrdersRecycler.setLayoutManager(ordersGridManager);
                ADAPTER = new OrdersGridAdapter(list);
                OrdersRecycler.setAdapter(ADAPTER);
                ViewButton.setImageResource(R.drawable.grid_icon);
                isLists = false;
            }
            else {
                OrdersRecycler.setLayoutManager(ordersManager);
                ADAPTER = new OrdersAdapter(list);
                OrdersRecycler.setAdapter(ADAPTER);
                ViewButton.setImageResource(R.drawable.list_icon);
                isLists = true;
            }
        });
        g = new Gson();
    }

    void defineLists() {
        Rooms = new ArrayList<>();
        list = new ArrayList<>();
        dndList = new ArrayList<>();
        Devices = new ArrayList<>();
        CurrentRoomsStatus = new ArrayList<>();
    }

    void setFirebase() {
        database = FirebaseDatabase.getInstance();
        // the employee may read only the list of his rooms here (the server writes it); the push token goes to the server
        MyFireUser = database.getReference(MyApp.MyProject.projectName + "/ServiceUsers/" + MyApp.My_USER.jobNumber);
        myRoomsReference = MyFireUser.child("control");
        Timer t = new Timer() ;
        TimerTask task = new TimerTask() {
            @Override
            public void run() {
                FirebaseMessaging.getInstance().getToken().addOnCompleteListener(act, task1 -> {
                    try {
                        if (task1.getResult() != null) {
                            String token = task1.getResult();
                            Log.d("TokenGetting","done");
                            sendRegistrationToServer(token, String.valueOf(MyApp.My_USER.id));
                        }
                        else {
                            Log.d("TokenGetting","failed");
                        }
                    }
                    catch (Exception e) {
                        Toast.makeText(getApplicationContext(),getString(R.string.no_google),Toast.LENGTH_SHORT).show();
                    }
                });
            }
        };
        t.scheduleAtFixedRate(task,0,1000*60*15);
    }

    void setSharedPreferences() {
        sharedPreferences = Secure.prefs(this);
        editor = sharedPreferences.edit();
    }

    @Override
    public boolean onCreateOptionsMenu(Menu menu) {
        MenuInflater inflater = getMenuInflater();
        inflater.inflate(R.menu.main_menu, menu);
        menu.getItem(0).setTitle(MyApp.My_USER.name);
        return super.onCreateOptionsMenu(menu);
    }

    @Override
    public boolean onOptionsItemSelected(MenuItem item) {
        if (item.getItemId() == R.id.button2) {
            Button x = findViewById(R.id.button2);
            sgnOut(x);
        }
        else if (item.getItemId() == R.id.goToRooms) {
            Intent i = new Intent(act, ROOMS.class);
            startActivity(i);
        }
        else if (item.getItemId() == R.id.language) {
            UiPrefs.showLanguageDialog(act);
        }
        else if (item.getItemId() == R.id.theme) {
            UiPrefs.showThemeDialog(act);
        }
        else if (item.getItemId() == R.id.changePassword) {
            changePasswordDialog();
        }
        return super.onOptionsItemSelected(item);
    }

    // getting data functions
    // ___________________________________________________________________________________________
    // yes
    void getData() {
        Log.d("bootUp","start");
        loading = new LoadingDialog(act);
        loading.show();
        getProjectVariables(new RequestCallback() {
            @Override
            public void onSuccess() {
                Log.d("bootUp","project variables success");
                setMyRoomsListener(new RequestCallback() {
                    @Override
                    public void onSuccess() {
                        Log.d("bootUp","rooms listener success");
                        getRooms(new RequestCallback() {
                            @Override
                            public void onSuccess() {
                                Log.d("bootUp","rooms success");
                                setRoomsListeners();
                                filterOrderByRoomNumber(list, Rooms);
                                filterDNDOrderByRoomNumber(dndList, Rooms);
                                filterOrdersByDepartment(list);
                                loginToTTLock(MyApp.MyProject.LockUser,MyApp.MyProject.LockPassword, new RequestCallback() {
                                    @Override
                                    public void onSuccess() {
                                        getTTLockLocks(new RequestCallback() {
                                            @Override
                                            public void onSuccess() {
                                            }

                                            @Override
                                            public void onFail(String error) {
                                                new MessageDialog(error,"Get Locks Failed",act);
                                            }
                                        });
                                    }

                                    @Override
                                    public void onFail(String error) {
                                        new MessageDialog(error,"Lock Login Failed",act);
                                    }
                                }); // lock
                                if (MyApp.MyProject.TuyaUser == null || MyApp.MyProject.TuyaUser.isEmpty()) {
                                    // the hotel has no smart home account saved on the server: the rooms work, the devices (power, lock) do not
                                    Log.d("bootUp","no smart home account");
                                    loading.close();
                                    Toast.makeText(act,getString(R.string.smart_account_missing),Toast.LENGTH_LONG).show();
                                } else goLogInToTuya(MyApp.MyProject.TuyaUser,MyApp.MyProject.TuyaPassword, new RequestCallback() {
                                    @Override
                                    public void onSuccess() {
                                        Log.d("bootUp","t login success");
                                        getTuyaHomes(new RequestCallback() {
                                            @Override
                                            public void onSuccess() {
                                                Log.d("bootUp","homes success");
                                                getTuyaDevices(new RequestCallback() {
                                                    @Override
                                                    public void onSuccess() {
                                                        Log.d("bootUp","devices success");
                                                        setRoomsDevices();
                                                        loading.close();
                                                    }

                                                    @Override
                                                    public void onFail(String error) {
                                                        Log.d("bootUp","devices failed: "+error);
                                                        loading.close();
                                                        createRestartGettingDataConfirmationDialog(error);
                                                    }
                                                });
                                            }

                                            @Override
                                            public void onFail(String error) {
                                                Log.d("bootUp","homes failed: "+error);
                                                loading.close();
                                                createRestartGettingDataConfirmationDialog(error);
                                            }
                                        });
                                    }

                                    @Override
                                    public void onFail(String error) {
                                        Log.d("bootUp","t login failed: "+error);
                                        loading.close();
                                        createRestartGettingDataConfirmationDialog(error);
                                    }
                                }); // tuya
                                if (ROOMS.act != null) {
                                    ROOMS.setTheRooms();
                                }
                            }

                            @Override
                            public void onFail(String error) {
                                Log.d("bootUp","get rooms failed: "+error);
                                loading.close();
                                createRestartGettingDataConfirmationDialog(error);
                            }
                        });
                    }

                    @Override
                    public void onFail(String error) {
                        Log.d("bootUp","rooms listener failed: "+error);
                        loading.close();
                        if (error.equals("0")) {
                            createRestartGettingDataConfirmationDialog("no rooms specified for you . please refer to reception");
                        }
                        else {
                            createRestartGettingDataConfirmationDialog(error);
                        }
                    }
                });
            }

            @Override
            public void onFail(String error) {
                Log.d("bootUp","project variables failed: "+error);
                loading.close();
                createRestartGettingDataConfirmationDialog(error);
            }
        });
    }

    // yes
    void getProjectVariables(RequestCallback callback) {
        String url = MyApp.MyProject.Url + "roomsManagement/getProjectVariables" ;
        StringRequest request = new GrmsRequest(Request.Method.GET, url, response -> {
            try {
                JSONObject row = new JSONObject(response);
                String switchButtons = row.optString("ServiceSwitchButtons", "");
                JSONObject ServiceSwitchButtons = new JSONObject(switchButtons.isEmpty() || switchButtons.equals("null") ? "{}" : switchButtons);
                MyApp.ProjectVariables = new ProjectsVariablesClass(row.getInt("id"),row.getString("projectName"),row.getInt("Hotel"),row.getInt("Temp"),row.getInt("Interval"),row.getInt("DoorWarning"),row.getInt("CheckinModeActive"),row.getInt("CheckInModeTime"),row.getString("CheckinActions"),row.getInt("CheckoutModeActive"),row.getInt("CheckOutModeTime"),row.getString("CheckoutActions"),row.getString("WelcomeMessage"),row.getString("Logo"),row.getInt("PoweroffClientIn"),row.getInt("PoweroffAfterHK"),row.getInt("ACSenarioActive"),row.getString("OnClientBack"),row.getInt("HKCleanupTime"));
                MyApp.ProjectVariables.setServiceSwitchButtons(ServiceSwitchButtons);
                callback.onSuccess();
            }
            catch (JSONException e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString()));
        Q.add(request);
    }

    // yes
    void setMyRoomsListener(RequestCallback callback) {
        myRoomsReference.addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot dataSnapshot) {
                if (dataSnapshot.getValue() != null) {
                    callback.onSuccess();
                } else {
                    callback.onFail("0");
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError databaseError) {
                callback.onFail(databaseError.getMessage());
            }
        });
    }

    // yes
    void getRooms(RequestCallback callback) {
        getRoomsUrl = MyApp.MyProject.Url + "users/getUserRooms";
        StringRequest re = new GrmsRequest(Request.Method.POST, getRoomsUrl, response -> {
            if (!response.equals("0")) {
                try {
                    JSONArray arr = new JSONArray(response);
                    removeOldListeners();
                    Rooms.clear();
                    list.clear();
                    dndList.clear();
                    for (int i = 0; i < arr.length(); i++) {
                        JSONObject row = arr.getJSONObject(i);
                        ROOM room = new ROOM(row.getInt("id"), row.getInt("RoomNumber"), row.getInt("hotel"), row.getInt("Building"), row.getInt("building_id"), row.getInt("Floor"), row.getInt("floor_id"), row.getString("RoomType"), row.getInt("SuiteStatus"), row.getInt("SuiteNumber"), row.getInt("SuiteId"), row.getInt("ReservationNumber"), row.getInt("roomStatus"), row.getInt("Tablet"), row.getString("dep"), row.getInt("Cleanup"), row.getInt("Laundry"), row.getInt("RoomService"), row.getInt("Checkout"), row.getInt("Restaurant"), row.getInt("SOS"), row.getInt("DND"), row.getInt("PowerSwitch"), row.getInt("DoorSensor"), row.getInt("MotionSensor"), row.getInt("Thermostat"), row.getInt("ZBGateway"), row.getInt("CurtainSwitch"), row.getInt("ServiceSwitch"), row.getInt("lock"), row.getInt("Switch1"), row.getInt("Switch2"), row.getInt("Switch3"), row.getInt("Switch4"), row.getString("LockGateway"), row.getString("LockName"), row.getInt("powerStatus"), row.getInt("curtainStatus"), row.getInt("doorStatus"), row.getInt("temp"), row.optString("token", ""),row.getInt("guestIs"));
                        room.setFireRoom(database.getReference(MyApp.MyProject.projectName + "/Rooms/B" + room.Building + "/F" + room.Floor + "/R" + room.RoomNumber));
                        Rooms.add(room);
                    }
                    sortRoomsByNumber(Rooms);
                    MyApp.Rooms = Rooms;
                    saveMyRoomsInSharedPreferences(Rooms);
                    callback.onSuccess();
                } catch (JSONException e) {
                    callback.onFail(e.getMessage());
                }
            } else {
                callback.onFail("failed to get my rooms");
            }
        }, error -> callback.onFail(error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> par = new HashMap<>();
                par.put("id", String.valueOf(MyApp.My_USER.id));
                return par;
            }
        };
        Q.add(re);
    }

    // yes
    public static void goLogInToTuya(String TU, String TP , RequestCallback callback) {
        ThingHomeSdk.getUserInstance().loginWithEmail("966", TU, TP, new ILoginCallback() {
            @Override
            public void onSuccess(com.thingclips.smart.android.user.bean.User user) {
                callback.onSuccess();
            }

            @Override
            public void onError(String code, String error) {
                callback.onFail(code+" "+error);
            }
        });
    }

    // yes
    void getTuyaHomes(RequestCallback callback) {
        Log.d("getHomes","start: ");
        ThingHomeSdk.getHomeManagerInstance().queryHomeList(new IThingGetHomeListCallback() {
            @Override
            public void onError(String errorCode, String error) {
                callback.onFail(errorCode + " " + error);
            }
            @Override
            public void onSuccess(List<HomeBean> homeBeans) {
                for (HomeBean h : homeBeans) {
                    if (h.getName().contains(MyApp.MyProject.projectName)) {
                        MyApp.ProjectHomes.add(h);
                    }
                }
                Log.d("getHomes","Done: "+MyApp.ProjectHomes.size());
                callback.onSuccess();
            }
        });
    }

    // yes
    static void getTuyaDevices(RequestCallback callback) {
        Log.d("getDevices","start: ");
        Devices.clear();
        getAllHomesDevices(new RequestCallback() {
            @Override
            public void onSuccess() {
                Log.d("getDevices","Done: "+ Devices.size());
                callback.onSuccess();
            }

            @Override
            public void onFail(String error) {
                callback.onFail(error);
            }
        });
    }

//    static void getTuyaDevicesFromSharedPreferences(RequestCallback callback) {
//        Devices.clear();
//        try {
//            Gson g = new Gson();
//            for (ROOM r : MyApp.Rooms) {
//                String powerString = sharedPreferences.getString(r.RoomNumber + "Power", null);
//                if (powerString != null) {
//                    DeviceBean power = g.fromJson(powerString, DeviceBean.class);
//                    Devices.add(power);
//                    r.setPOWER(power);
//                    r.setPower(TuyaHomeSdk.newDeviceInstance(power.devId));
//                }
//                String lockString = sharedPreferences.getString(r.RoomNumber + "Lock", null);
//                if (lockString != null) {
//                    DeviceBean Lock = g.fromJson(lockString, DeviceBean.class);
//                    Devices.add(Lock);
//                    r.setLOCK_T(Lock);
//                    r.setLock_T(TuyaHomeSdk.newDeviceInstance(Lock.devId));
//                }
//            }
//            callback.onSuccess();
//        }
//        catch (Exception e) {
//            callback.onFail(e.getMessage());
//        }
//    }
//
//    static void removeTuyaDevicesFromSharedPreferences(RequestCallback callback) {
//        try {
//            for (ROOM r : MyApp.Rooms) {
//                String powerString = sharedPreferences.getString(r.RoomNumber + "Power", null);
//                if (powerString != null) {
//                    editor.remove(r.RoomNumber + "Power").commit();
//                }
//                String lockString = sharedPreferences.getString(r.RoomNumber + "Lock", null);
//                if (lockString != null) {
//                    editor.remove(r.RoomNumber + "Lock").commit();
//                }
//            }
//            callback.onSuccess();
//        }
//        catch (Exception e) {
//            callback.onFail(e.getMessage());
//        }
//    }

    static void getHomeDevices(int index, HomeBeanCallBack callBack) {
        HomeBean h = MyApp.ProjectHomes.get(index);
        Log.d("getDevices","home: "+index+" "+h.getName());
        ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeDetail(new IThingHomeResultCallback() {
            @Override
            public void onSuccess(HomeBean bean) {
                callBack.onSuccess(bean);
            }

            @Override
            public void onError(String errorCode, String errorMsg) {
                callBack.onFail(errorCode+" "+errorMsg);
            }
        });
    }

    static void getAllHomesDevices(RequestCallback callback) {
        if (MyApp.ProjectHomes.isEmpty()) {
            // the smart home account of the hotel has no home with the name of the hotel yet: the rooms work, there are no devices to read
            Log.d("getDevices","no home for the project");
            callback.onSuccess();
            return;
        }
        final int[] index = {0};
        getHomeDevices(index[0], new HomeBeanCallBack() {
            @Override
            public void onSuccess(HomeBean homeBean) {
                List<DeviceBean> total = new ArrayList<>();
                total.addAll(homeBean.getDeviceList());
                total.addAll(homeBean.getSharedDeviceList());
                for (DeviceBean d : total) {
                    if (MyApp.searchDeviceInList(Devices,d.devId) == null) {
                        Devices.add(d);
                    }
                }
                Log.d("getDevices","home: "+index[0]+" devices "+Devices.size());
                if (index[0] +1 < MyApp.ProjectHomes.size()) {
                    Log.d("getDevices","not finish");
                    index[0]++;
                    getHomeDevices(index[0],this);
                }
                if (index[0] +1 == MyApp.ProjectHomes.size()) {
                    Log.d("getDevices","finish");
                    callback.onSuccess();
                }
            }

            @Override
            public void onFail(String error) {
                Log.d("getDevices",error);
                callback.onFail(error);
            }
        });
    }

    // yes
    void setRoomsDevices() {
        for (DeviceBean d : Devices) {
            Log.d("tuyaHome", d.name);
            for (ROOM r : Rooms) {
                if (d.getName().equals(r.RoomNumber + "Power")) {
                    r.setPOWER(d);
                    r.setPower(ThingHomeSdk.newDeviceInstance(r.getPOWER().devId));
                }
                if (d.getName().equals(r.RoomNumber + "Lock")) {
                    Log.d("tuyaHome", "lock selected");
                    r.setLOCK_T(d);
                    r.setLock_T(ThingHomeSdk.newDeviceInstance(r.getLOCK_T().devId));
                }
            }
        }
    }

    // yes
    public static void loginToTTLock(String LU, String LP,RequestCallback callback) {
        if (MyApp.MyProject.LockUser.equals("no")) {
            Log.d("locksAre","no bluetooth locks");
            return;
        }
        ApiService apiService = RetrofitAPIManager.provideClientApi();
        String account = LU.trim();
        password = LP.trim();
        password = DigitUtil.getMD5(password);
        Call<String> call = apiService.auth(ApiService.CLIENT_ID, ApiService.CLIENT_SECRET, "password", account, password, ApiService.REDIRECT_URI);
        call.enqueue(new Callback<String>() {
            @Override
            public void onResponse(@NonNull Call<String> call, @NonNull retrofit2.Response<String> response) {
                String json = response.body();
                accountInfo = GsonUtil.toObject(json, AccountInfo.class);
                if (accountInfo != null) {
                    if (accountInfo.errcode == 0) {
                        accountInfo.setMd5Pwd(password);
                        acc = accountInfo;
                        callback.onSuccess();
                    }
                    else {
                        callback.onFail(String.valueOf(accountInfo.errcode));
                    }
                }
                else {
                    callback.onFail("lock account null");
                }
            }

            @Override
            public void onFailure(@NonNull Call<String> call, @NonNull Throwable t) {
                callback.onFail(t.getMessage());
            }
        });
    }

    // yes
    public static void getTTLockLocks(RequestCallback callback) {
        ApiService apiService = RetrofitAPIManager.provideClientApi();
        Call<String> call = apiService.getLockList(ApiService.CLIENT_ID, acc.getAccess_token(), 1, 100, System.currentTimeMillis());
        call.enqueue(new Callback<String>() {
            @Override
            public void onResponse(@NonNull Call<String> call, @NonNull retrofit2.Response<String> response) {
                String json = response.body();
                if (Objects.requireNonNull(json).contains("list")) {
                    try {
                        JSONObject jsonObject = new JSONObject(json);
                        JSONArray array = jsonObject.getJSONArray("list");
                        lockObjects = GsonUtil.toObject(array.toString(), new TypeToken<ArrayList<LockObj>>() {
                        });
                        for (LockObj o : lockObjects) {
                            for (ROOM r : Rooms) {
                                if (o.getLockAlias().equals(r.RoomNumber + "Lock")) {
                                    r.setLOCK(o);
                                }
                            }
                        }
                        callback.onSuccess();
                    } catch (JSONException e) {
                        callback.onFail(e.getMessage());
                    }
                }
                else {
                    callback.onFail("no list of locks");
                }
            }

            @Override
            public void onFailure(@NonNull Call<String> call, @NonNull Throwable t) {
                callback.onFail(t.getMessage());
            }
        });

    }

    // ___________________________________________________________________________________________

    // yes
    void sendRegistrationToServer(String token,String id) {
        String url = MyApp.MyProject.Url + "users/modifyUserFirebaseToken";
        StringRequest r = new GrmsRequest(Request.Method.POST, url, response -> Log.d("TokenResp", response), error -> Log.d("TokenResp", error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("token", token);
                params.put("id", id);
                return params;
            }
        };
        Q.add(r);
    }

    // yes
    public void sgnOut(View view) {
        loading.show();
        removeOldListeners();
        deleteToken(String.valueOf(MyApp.My_USER.id),new VolleyCallback() {
            @Override
            public void onSuccess(String res) {
                try {
                    loading.close();
                    JSONObject result = new JSONObject(res);
                    if (result.getString("result").equals("success")) {
                        Q.add(new GrmsRequest(Request.Method.POST, MyApp.MyProject.Url + "users/logout", r -> { }, e -> { }));
                        saveUserDataToSharedPreferences(null);
                        list.clear();
                        dndList.clear();
                        for (int i = 0; i < MyApp.actList.size(); i++) {
                            MyApp.actList.get(i).finish();
                        }
                        Session.signOut();
                        Intent i = new Intent(act, LogIn.class);
                        startActivity(i);
                    }
                    else {
                        loading.close();
                        new MessageDialog(result.getString("error"),"failed",act);
                    }
                } catch (JSONException e) {
                    loading.close();
                    new MessageDialog(e.getMessage(),"failed",act);
                }
            }

            @Override
            public void onFailed(String error) {
                loading.close();
                new MessageDialog(error,"failed",act);
            }
        });
    }

    // yes
    public static void sortRoomsByNumber(List<ROOM> room) {
        for (int i = 0; i < room.size(); i++) {
            for (int j = 1; j < (room.size() - i); j++) {
                if (room.get(j - 1).RoomNumber > room.get(j).RoomNumber) {
                    Collections.swap(room, j, j - 1);
                }
            }
        }
    }

    // The orders of the rooms: ONE listener for each room and kind of order. Its first answer is also the first reading of the room (there is no second
    // reading any more), and when all the rooms have answered the list is sorted and shown. Later answers change the list at once.
    void watchFlag(String kind) {
        final boolean isDnd = kind.equals("DND");
        final List<cleanOrder> target = isDnd ? dndList : list;
        final int total = Rooms.size();
        if (total == 0) {
            return;
        }
        final boolean[] answered = new boolean[total];
        final int[] answers = {0};
        for (int i = 0; i < total; i++) {
            final ROOM room = Rooms.get(i);
            final int pos = i;
            watchers.watch(room.getFireRoom().child(kind), new ValueEventListener() {
                @Override
                public void onDataChange(@NonNull DataSnapshot snapshot) {
                    boolean changed = false;
                    if (snapshot.getValue() != null) {
                        long value = 0;
                        try {
                            value = Long.parseLong(snapshot.getValue().toString());
                        } catch (NumberFormatException e) {
                            Log.d("watchFlag", kind + " " + room.RoomNumber + " " + e.getMessage());
                        }
                        int index = cleanOrder.searchOrderInList(target, room.RoomNumber, kind);
                        if (value > 0) {
                            if (index == -1) {
                                cleanOrder order = new cleanOrder(String.valueOf(room.RoomNumber), String.valueOf(target.size() + 1), kind, "", value, room);
                                target.add(order);
                                changed = true;
                                if (kind.equals("RoomService")) {
                                    loadRoomServiceText(order);
                                }
                            }
                        }
                        else if (index != -1) {
                            target.remove(index);
                            changed = true;
                        }
                    }
                    answerOf(pos, changed);
                }

                @Override
                public void onCancelled(@NonNull DatabaseError error) {
                    Log.d("watchFlag", kind + " " + room.RoomNumber + " " + error.getMessage());
                    answerOf(pos, false);
                }

                private void answerOf(int position, boolean changed) {
                    if (!answered[position]) {
                        answered[position] = true;
                        answers[0]++;
                        if (answers[0] == total) {
                            Log.d("ordersFinish", kind + " " + target.size());
                            if (isDnd) {
                                dnd_adapter = new DND_Adapter(dndList);
                                DNDRecycler.setAdapter(dnd_adapter);
                            }
                            else {
                                sortList(list);
                                refreshList();
                            }
                        }
                    }
                    else if (changed) {
                        if (isDnd) {
                            if (dnd_adapter != null) {
                                dnd_adapter.notifyDataSetChanged();
                            }
                        }
                        else {
                            refreshList();
                        }
                    }
                }
            });
        }
    }

    // the text of a room service order is read once, it fills in when it comes
    void loadRoomServiceText(cleanOrder order) {
        order.room.getRoomServiceText(new RoomServiceCallback() {
            @Override
            public void onSuccess(String res) {
                order.roomServiceText = res;
                refreshList();
            }

            @Override
            public void onFail(String error) {
            }
        });
    }

    // yes
    void setRoomsListeners() {
        watchers.clear();
        switch (DEP) {
            case "Cleanup":
                watchFlag("Cleanup");
                break;
            case "Laundry":
                watchFlag("Laundry");
                break;
            case "RoomService":
                watchFlag("RoomService");
                break;
            case "Service":
                watchFlag("Cleanup");
                watchFlag("Laundry");
                watchFlag("RoomService");
                break;
        }
        watchFlag("DND");
        watchFlag("SOS");
        for (int i = 0; i < Rooms.size(); i++) {
            final ROOM room = Rooms.get(i);
            watchers.watch(room.getFireRoom().child("roomStatus"), new ValueEventListener() {
                @Override
                public void onDataChange(@NonNull DataSnapshot dataSnapshot) {
                    if (dataSnapshot.getValue() != null) {
                        try {
                            room.roomStatus = Integer.parseInt(dataSnapshot.getValue().toString());
                        } catch (NumberFormatException e) {
                            Log.d("roomStatusAction" + room.RoomNumber, e.getMessage());
                        }
                    }
                }

                @Override
                public void onCancelled(@NonNull DatabaseError databaseError) {
                }
            });
        }
    }

    // yes
    public static void removeOldListeners() {
        watchers.clear();
    }

    // the error of a field is written under the field (the field of the form is a TextInputLayout)
    void fieldError(EditText field, String message) {
        if (field.getParent() != null && field.getParent().getParent() instanceof com.google.android.material.textfield.TextInputLayout) {
            ((com.google.android.material.textfield.TextInputLayout) field.getParent().getParent()).setError(message);
        }
        else {
            field.setError(message);
        }
    }

    // yes
    void changePasswordDialog() {
        Dialog D = new Dialog(act);
        D.setContentView(R.layout.change_password_dialog);
        Window window = D.getWindow();
        if (window != null) {
            window.setLayout(LinearLayout.LayoutParams.MATCH_PARENT, LinearLayout.LayoutParams.WRAP_CONTENT);
        }
        EditText oldPassword = D.findViewById(R.id.changePassword_oldPassword);
        EditText newPassword = D.findViewById(R.id.changePassword_NewPassword);
        EditText Confirm = D.findViewById(R.id.changePassword_ConNewPassword);
        Button cancel = D.findViewById(R.id.changePassword_cancel);
        Button send = D.findViewById(R.id.changePassword_send);
        cancel.setOnClickListener(v -> D.dismiss());
        send.setOnClickListener(v -> {
            String url = MyApp.MyProject.Url + "users/updatePassword";
            if (oldPassword.getText() == null || oldPassword.getText().toString().isEmpty()) {
                fieldError(oldPassword, getString(R.string.old_password));
                return;
            }
            if (newPassword.getText() == null || newPassword.getText().toString().isEmpty()) {
                fieldError(newPassword, getString(R.string.new_password));
                return;
            }
            if (Confirm.getText() == null || Confirm.getText().toString().isEmpty()) {
                fieldError(Confirm, getString(R.string.confirm_password));
                return;
            }
            LoadingDialog l = new LoadingDialog(act);
            StringRequest request = new GrmsRequest(Request.Method.POST, url, response -> {
                Log.d("passwordResp", response);
                l.close();
                try {
                    JSONObject result = new JSONObject(response);
                    if (result.getString("result").equals("success")) {
                        new MessageDialog(getString(R.string.updated),getString(R.string.updated),act);
                    }
                    else {
                        new MessageDialog(result.getString("error"),"error",act);
                    }
                } catch (JSONException e) {
                    new MessageDialog(e.getMessage(),"error",act);
                }
            }, error -> {
                Log.d("passwordResp", error.toString());
                l.close();
                new MessageDialog(error.toString(),"error",act);
            }) {
                @Override
                protected Map<String, String> getParams() {
                    Map<String, String> par = new HashMap<>();
                    par.put("old_password", oldPassword.getText().toString());
                    par.put("new_password", newPassword.getText().toString());
                    par.put("conf_password", newPassword.getText().toString());
                    par.put("job_number", String.valueOf(MyApp.My_USER.jobNumber));
                    par.put("my_token", MyApp.Token);
                    return par;
                }
            };
            MyApp.queue().add(request);
        });
        D.show();
    }

    // yes
    void deleteToken(String id,VolleyCallback callback) {
        String url = MyApp.MyProject.Url + "users/modifyUserFirebaseToken";
        StringRequest r = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.d("TokenResp", response);
            callback.onSuccess(response);
        }, error -> {
            Log.d("TokenResp", error.toString());
            callback.onFailed(error.toString());
        }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String, String> params = new HashMap<>();
                params.put("token", "0");
                params.put("id", id);
                return params;
            }
        };
        MyApp.queue().add(r);
    }

    // yes
    void filterOrderByRoomNumber(List<cleanOrder> orders, List<ROOM> rooms) {
        int x=0;
        while (x<orders.size()) {
            boolean status = false;
            for (int i = 0; i < rooms.size(); i++) {
                if (Integer.parseInt(orders.get(x).roomNumber) == rooms.get(i).RoomNumber) {
                    status = true;
                    break;
                }
            }
            if (status) {
                x++;
            }
            else {
                orders.remove(x);
            }
        }
        ADAPTER = new OrdersAdapter(orders);
        OrdersRecycler.setAdapter(ADAPTER);
    }

    // yes
    void filterDNDOrderByRoomNumber(List<cleanOrder> orders, List<ROOM> rooms) {
        int index = 0 ;
        while (index <orders.size()) {
            boolean status = false;
            for (int i = 0; i < rooms.size(); i++) {
                if (Integer.parseInt(orders.get(index).roomNumber) == rooms.get(i).RoomNumber) {
                    status = true;
                    break;
                }
            }
            if (status) {
                orders.remove(index);
            }
            else {
                index++;
            }
        }
        dnd_adapter = new DND_Adapter(orders);
        DNDRecycler.setAdapter(dnd_adapter);
    }

    // yes
    void filterOrdersByDepartment(List<cleanOrder> orders) {
        switch (DEP) {
            case "Cleanup":
                int index = 0;
                while (index < orders.size()) {
                    if (orders.get(index).dep.equals("Laundry") || orders.get(index).dep.equals("RoomService")) {
                        orders.remove(index);
                    }
                    else {
                        index++;
                    }
                }
                break;
            case "Laundry":
                int index0 = 0;
                while(index0 <orders.size()) {
                    if (orders.get(index0).dep.equals("Cleanup") || orders.get(index0).dep.equals("RoomService")) {
                        orders.remove(index0);
                    }
                    else {
                        index0++;
                    }
                }
                break;
            case "RoomService":
                for (int j = 0; j < orders.size(); j++) {
                    if (orders.get(j).dep.equals("Cleanup") || orders.get(j).dep.equals("Laundry")) {
                        orderDB.removeRow(Long.parseLong(orders.get(j).orderNumber));
                    }
                }
                int index1 = 0;
                while(index1 < orders.size()) {
                    if (orders.get(index1).dep.equals("Cleanup") || orders.get(index1).dep.equals("Laundry")) {
                        orders.remove(index1);
                    }
                    else {
                        index1++;
                    }
                }
                break;
        }
        ADAPTER = new OrdersAdapter(orders);
        OrdersRecycler.setAdapter(ADAPTER);
    }

    // yes
    static void saveMyRoomsInSharedPreferences(List<ROOM> rooms) {
        String theRooms = "";
        for (int i = 0; i < rooms.size(); i++) {
            if (i + 1 == rooms.size()) {
                theRooms = MessageFormat.format("{0}{1}", theRooms, rooms.get(i).RoomNumber);
            } else {
                theRooms = theRooms + rooms.get(i).RoomNumber + "-";
            }
        }
        SharedPreferences.Editor editor = sharedPreferences.edit();
        editor.putString(KEY_MyRooms, theRooms);
        editor.apply();
    }

    // yes
    void deleteUserDataFromSharedPreferences() {
        editor.putString("Id", null);
        editor.putString("Name", null);
        editor.putString("Control", null);
        editor.putString("JobNumber", null);
        editor.putString("Department", null);
        editor.apply();
    }

    // yes
    void createRestartGettingDataConfirmationDialog(String error) {
        AlertDialog.Builder builder = new AlertDialog.Builder(act);
        builder.setTitle(MyApp.getResourceString(R.string.restartGettingDataTitle));
        builder.setMessage(MyApp.getResourceString(R.string.restartGettingDataMessage)+"\n"+error);
        builder.setNegativeButton(MyApp.getResourceString(R.string.no), (dialog, which) -> {
            dialog.dismiss();
            act.finish();
        });
        builder.setPositiveButton(MyApp.getResourceString(R.string.yes), (dialog, which) -> {
            dialog.dismiss();
            getData();
        });
        builder.create().show();
    }

    private void sortList(List<cleanOrder> list) {
        for (int i = 0; i < list.size(); i++) {
            for (int j = 1; j < (list.size() - i); j++) {
                if (list.get(j - 1).date > list.get(j).date) {
                    Collections.swap(list, j, j - 1);
                }
            }
        }
    }

    void refreshList() {
        Log.d("adapterClass",isLists+" ");
        if (isLists) {
            ADAPTER = new OrdersAdapter(list);
            OrdersRecycler.setAdapter(ADAPTER);
        }
        else {
            ADAPTER = new OrdersGridAdapter(list);
            OrdersRecycler.setAdapter(ADAPTER);
        }
    }

    void saveUserDataToSharedPreferences(User u) {
        if (u == null) {
            editor.remove("user");
            editor.commit();
        }
        else {
            String stringUser = g.toJson(u);
            editor.putString("user",stringUser);
            editor.commit();
        }
    }
}

