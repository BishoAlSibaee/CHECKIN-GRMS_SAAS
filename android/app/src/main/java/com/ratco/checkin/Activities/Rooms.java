package com.ratco.checkin.Activities;

import com.ratco.checkin.Api.GrmsRequest;
import android.Manifest;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.AlertDialog;
import android.app.Dialog;
import android.content.Intent;
import android.content.SharedPreferences;
import android.content.pm.PackageManager;
import android.graphics.drawable.Drawable;
import android.os.Bundle;
import android.text.Editable;
import android.text.TextWatcher;
import android.util.Log;
import android.view.View;
import android.widget.AdapterView;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.EditText;
import android.widget.GridView;
import android.widget.LinearLayout;
import android.widget.ListView;
import android.widget.Spinner;
import android.widget.TextView;
import android.widget.Toast;
import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.recyclerview.widget.GridLayoutManager;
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
import com.ratco.checkin.Adapters.Device_Adapter;
import com.ratco.checkin.Adapters.Rooms_Adapter_Base;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.Building;
import com.ratco.checkin.Classes.CheckInActions;
import com.ratco.checkin.Classes.CheckInHome;
import com.ratco.checkin.Classes.CheckoutActions;
import com.ratco.checkin.Classes.ClientBackActions;
import com.ratco.checkin.Classes.FireBaseDB;
import com.ratco.checkin.Classes.LockObj;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.PROJECT_VARIABLES;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.DBs.LockDB;
import com.ratco.checkin.Dialogs.AddAdministratorDialog;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Dialogs.addNewHomeDialog;
import com.ratco.checkin.Interfaces.GetScenesCallback;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.RequestCallbackResult;
import com.thingclips.smart.android.device.api.IThingDeviceMultiControl;
import com.thingclips.smart.android.user.api.IRegisterCallback;
import com.thingclips.smart.android.user.bean.User;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.callback.IThingHomeResultCallback;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;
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

public class Rooms extends Activity {
    static RecyclerView DevicesRecycler;
    static GridView RoomsRecycler;
    public static List<Room> ROOMS;
    static String getRoomsUrl ;
    static Activity act ;
    static ArrayList<com.ratco.checkin.Classes.LockObj> Locks ;
    public static List<DeviceBean> Devices ;
    static FirebaseDatabase database ;
    IThingDeviceMultiControl iTuyaDeviceMultiControl ;
    static int checkInModeTime = 0 ;
    static int checkOutModeTime = 0 ;
    private LockDB lockDB ;
    static RequestQueue MessagesQueue;
    static boolean CHANGE_STATUS = false ;
    static com.ratco.checkin.Dialogs.WaitDialog loading;
    static RequestQueue REQ;
    EditText searchText ;
    static Rooms_Adapter_Base RoomsAdapter;
    static List<NormalScene> SCENES ;
    public static DatabaseReference ProjectVariablesRef , DevicesControls , ProjectDevices ,RoomTemplates,DevicesDataRef;
    public static CheckInHome SelectedHome;
    public static String New_Home_Name ;
    public static Room selectedRoom;
    List<com.ratco.checkin.Classes.Building> buildings;
    boolean scenesDone = false, roomsDone = false;



    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.rooms);
        setActivity();
        com.ratco.checkin.Classes.Audit.flush();
//        ThingHomeSdk.getUserInstance().sendVerifyCodeWithUserName("p0017@checkin-grms.com", "", "966", 1, new IResultCallback() {
//            @Override
//            public void onError(String code, String error) {
//                new MessageDialog(code+" "+error,"error",act);
//            }
//
//            @Override
//            public void onSuccess() {
//                new MessageDialog("sending code done","done",act);
//            }
//        });
//        ThingHomeSdk.getUserInstance().registerAccountWithEmail("966", "p0017@checkin-grms.com", "Ratco@RDH", "520325", new IRegisterCallback() {
//            @Override
//            public void onSuccess(User user) {
//                new MessageDialog("account created","done",act);
//            }
//
//            @Override
//            public void onError(String code, String error) {
//                new MessageDialog(code+" "+error,"error",act);
//            }
//        });
        getData();
        //getProjectBuildings();
        getSceneBGs();
        //Thread.setDefaultUncaughtExceptionHandler(new DefaultExceptionHandler(this));
    }

    @Override
    protected void onResume() {
        super.onResume();
        hideSystemUI();
    }

    private void setActivity() {
        act = this ;
        REQ = Volley.newRequestQueue(act);
        lockDB = new LockDB(act);
        if (!lockDB.isLoggedIn()) {
            lockDB.removeAll();
            lockDB.insertLock("off");
        }
        SCENES = new ArrayList<>();
        getRoomsUrl = App.THE_PROJECT.url + "roomsManagement/getRooms" ;
        searchText = findViewById(R.id.search_text);
        searchText.addTextChangedListener(new TextWatcher() {
            @Override
            public void beforeTextChanged(CharSequence charSequence, int i, int i1, int i2) {

            }

            @Override
            public void onTextChanged(CharSequence charSequence, int i, int i1, int i2) {

            }

            @Override
            public void afterTextChanged(Editable editable) {
                String Text = searchText.getText().toString() ;
                if (RoomsAdapter != null) {
                    RoomsAdapter.filter(Text);
                }
                if (DevicesRecycler.getVisibility() == View.VISIBLE) {
                    List<DeviceBean> Results = new ArrayList<>();
                    for (int i = 0 ; i < Devices.size() ; i++) {
                        if (Devices.get(i).getName().toLowerCase().contains(Text.toLowerCase())) {
                            Results.add(Devices.get(i));
                        }
                    }
                    DevicesRecycler.setAdapter(new Device_Adapter(Results));
                }
            }
        });
        MessagesQueue = Volley.newRequestQueue(act);
        TextView hotelName = findViewById(R.id.hotelName);
        hotelName.setText(App.THE_PROJECT.projectName);
        ROOMS = new ArrayList<>();
        Locks = new ArrayList<>();
        Devices = new ArrayList<>();
        buildings = new ArrayList<>();
        RoomsRecycler = findViewById(R.id.rooms_recycler);
        // as many columns as fit (a phone has two, a tablet more)
        int columns = Math.max(2, (int) (getResources().getDisplayMetrics().widthPixels / getResources().getDisplayMetrics().density / 170));
        GridLayoutManager managerD = new GridLayoutManager(act, columns);
        DevicesRecycler = findViewById(R.id.DevicesListView);
        DevicesRecycler.setLayoutManager(managerD);
        //database = FirebaseDatabase.getInstance(); // ("https://checkingrms-1dd04-default-rtdb.asia-southeast1.firebasedatabase.app/")
        App.fireBaseDB = FireBaseDB.GetInstance(App.THE_PROJECT);
        ProjectVariablesRef = App.fireBaseDB.getProjectVariablesReference();
        DevicesControls = App.fireBaseDB.getDevicesControlReference();
        ProjectDevices = App.fireBaseDB.getDevicesControlReference();
        RoomTemplates = App.fireBaseDB.getTemplatesReference();
        DevicesDataRef = App.fireBaseDB.getDevicesDataReference();
        App.MoodsRef = App.fireBaseDB.getMoodsReference();
        iTuyaDeviceMultiControl = ThingHomeSdk.getDeviceMultiControlInstance();
        com.google.android.material.button.MaterialButtonToggleGroup tabs = findViewById(R.id.tabs);
        tabs.addOnButtonCheckedListener((group, id, checked) -> {
            if (checked) {
                showDevices(id == R.id.tabDevices);
            }
        });
        RoomsRecycler.setVisibility(View.VISIBLE);
        DevicesRecycler.setVisibility(View.GONE);
        hideSystemUI();
    }

    // an installer of the platform goes back to the list of his hotels (his session of the platform is kept in memory)
    public void switchHotel(View view) {
        Intent i = new Intent(act, Login.class);
        i.putExtra("switchHotel", true);
        startActivity(i);
        finish();
    }

    // everything that is not the rooms themselves
    public void showMenu(View anchor) {
        android.widget.PopupMenu menu = new android.widget.PopupMenu(act, anchor);
        menu.inflate(R.menu.rooms_menu);
        menu.getMenu().findItem(R.id.menu_switch_hotel).setVisible(App.installerToken != null);
        menu.setOnMenuItemClickListener(item -> {
            int id = item.getItemId();
            if (id == R.id.menu_controllers) {
                openControllers(anchor);
            } else if (id == R.id.menu_maintenance) {
                startActivity(new Intent(act, MaintenanceRequestsActivity.class));
            } else if (id == R.id.menu_events) {
                startActivity(new Intent(act, EventsLogActivity.class));
            } else if (id == R.id.menu_switch_hotel) {
                switchHotel(anchor);
            } else if (id == R.id.menu_add_home) {
                addHome(anchor);
            } else if (id == R.id.menu_delete_home) {
                deleteHome(anchor);
            } else if (id == R.id.menu_add_admin) {
                openAddAdministratorDialog(anchor);
            } else if (id == R.id.menu_logout) {
                logOut(anchor);
            }
            return true;
        });
        menu.show();
    }

    public void openControllers(View view) {
        startActivity(new Intent(act, ControllersActivity.class));
    }

    public void getData() {
        loading = new WaitDialog(act);
        getProjectVariables(new RequestCallback() {
            @Override
            public void onSuccess() {
                Log.d("bootingUp","project variables success");
                getRooms(new RequestCallback() {
                    @Override
                    public void onSuccess() {
                        Log.d("bootingUp","rooms success");
                        Room.sortRoomsByNumber(ROOMS);
                        App.ROOMS = ROOMS ;
                        TextView hotelName = act.findViewById(R.id.hotelName);
                        hotelName.setText(act.getString(R.string.rooms_title, App.THE_PROJECT.projectName, ROOMS.size()));
                        //loginTTLock();
                        getTuyaDevices(new RequestCallback() {
                            @Override
                            public void onSuccess() {
                                Log.d("bootingUp","t login success");
                                if (Devices.isEmpty()) {
                                    Toast.makeText(act,"no devices",Toast.LENGTH_LONG).show();
                                }
                                else {
                                    roomsDone = true;
                                    setRoomsDevices();
                                    if (scenesDone) {
                                        Log.d("bootingUp",App.SCENES.size()+" "+App.ROOMS.size());
                                        Room.setRoomsScenes(App.moods,App.ROOMS);
                                        Room.writeRoomsMoodsToFB(App.ROOMS,App.fireBaseDB);
                                        Log.d("bootingUp","finish");
                                    }

                                }
                                runOnUiThread(() -> {
                                    Log.d("bootingUp","run");
                                    setRoomsAdapter();
                                    quickSort(Devices,0,Devices.size()-1);
                                    Device_Adapter adapter = new Device_Adapter(Devices);
                                    DevicesRecycler.setAdapter(adapter);
                                    setHomesSpinner();
                                    loading.stop();
                                });

                            }

                            @Override
                            public void onFail(String error) {
                                loading.stop();
                                AlertDialog.Builder b = new AlertDialog.Builder(act);
                                b.setTitle("Getting Devices Failed").setMessage(error)
                                        .setPositiveButton("yes", (dialogInterface, i) -> {
                                            dialogInterface.dismiss();
                                            getData();
                                        }).setNegativeButton("No", (dialogInterface, i) -> dialogInterface.dismiss()).create().show();
                            }
                        }) ;
                    }

                    @Override
                    public void onFail(String error) {
                        loading.stop();
                        AlertDialog.Builder b = new AlertDialog.Builder(act);
                        b.setTitle("Getting Rooms Failed").setMessage(error)
                                .setPositiveButton("yes", (dialogInterface, i) -> {
                                    dialogInterface.dismiss();
                                    getData();
                                }).setNegativeButton("No", (dialogInterface, i) -> dialogInterface.dismiss()).create().show();
                    }
                });
            }

            @Override
            public void onFail(String error) {
                loading.stop();
                AlertDialog.Builder b = new AlertDialog.Builder(act);
                b.setTitle("Project Variables Getting Failed").setMessage(error)
                        .setPositiveButton("yes", (dialogInterface, i) -> {
                            dialogInterface.dismiss();
                            getData();
                        }).setNegativeButton("No", (dialogInterface, i) -> dialogInterface.dismiss()).create().show();
            }
        });
    }

    /* getting project variables
    * then get rooms */
    private void getProjectVariables(RequestCallback callback) {
        String url = App.THE_PROJECT.url + "roomsManagement/getProjectVariables";
        StringRequest re = new GrmsRequest(Request.Method.GET, url, response -> {
            Log.d("projectVariables" , response);
            try {
                JSONObject row = new JSONObject(response);
                JSONObject ServiceSwitchButtons = new JSONObject(row.optString("ServiceSwitchButtons", "{}").isEmpty() ? "{}" : row.optString("ServiceSwitchButtons", "{}"));
                App.ProjectVariables = new PROJECT_VARIABLES(row.getInt("id"),row.getString("projectName"),row.getInt("Hotel"),row.getInt("Temp"),row.getInt("Interval"),row.getInt("DoorWarning"),row.getInt("CheckinModeActive"),row.getInt("CheckInModeTime"),row.getString("CheckinActions"),row.getInt("CheckoutModeActive"),row.getInt("CheckOutModeTime"),row.getString("CheckoutActions"),row.getString("WelcomeMessage"),row.getString("Logo"),row.getInt("PoweroffClientIn"),row.getInt("PoweroffAfterHK"),row.getInt("ACSenarioActive"),row.getString("OnClientBack"),row.getInt("HKCleanupTime"));
                App.ProjectVariables.setServiceSwitchButtons(ServiceSwitchButtons);
                App.checkInActions = new CheckInActions(App.ProjectVariables.CheckinActions);
                App.checkOutActions = new CheckoutActions(App.ProjectVariables.CheckoutActions);
                App.clientBackActions = new ClientBackActions(App.ProjectVariables.OnClientBack);
                callback.onSuccess();

            }
            catch (JSONException e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString()));
        if (REQ == null) {
            REQ = Volley.newRequestQueue(act);
        }
        REQ.add(re);
    }

    /* getting project rooms
    * then get Tuya devices*/
    public static void getRooms(RequestCallback callback) {
        Log.d("GettingRooms","start "+getRoomsUrl);
        StringRequest re = new GrmsRequest(Request.Method.GET, getRoomsUrl, response -> {
            Log.d("GettingRooms",response);
            if (response.equals("0")) {
                callback.onFail("no rooms detected ");
            }
            try {
                JSONArray arr = new JSONArray(response);
                ROOMS.clear();
                for (int i=0;i<arr.length();i++) {
                    JSONObject row = arr.getJSONObject(i);
                    int id = row.getInt("id");
                    int roomNumber = row.getInt("RoomNumber");
                    int status = row.getInt("Status");
                    int hotel = row.getInt("hotel");
                    int building = row.getInt("Building");
                    int building_id = row.getInt("building_id");
                    int floor = row.getInt("Floor");
                    int floor_id = row.getInt("floor_id");
                    String roomType = row.getString("RoomType");
                    int suiteStatus = row.getInt("SuiteStatus");
                    int suiteNumber = row.getInt("SuiteNumber");
                    int suiteId = row.getInt("SuiteId");
                    int reservationNumber = row.getInt("ReservationNumber");
                    int roomStatus = row.getInt("roomStatus");
                    int clientIn = row.getInt("ClientIn");
                    String message = row.getString("message");
                    int selected = row.getInt("selected");
                    int load = row.getInt("loading");
                    int tablet = row.getInt("Tablet");
                    String dep = row.getString("dep");
                    int cleanup = row.getInt("Cleanup");
                    int laundry = row.getInt("Laundry");
                    int roomService = row.getInt("RoomService");
                    String roomServiceText = row.getString("RoomServiceText");
                    int checkout = row.getInt("Checkout");
                    int restaurant = row.getInt("Restaurant");
                    int miniBarCheck = row.optInt("MiniBarCheck", 0);
                    int facility = row.getInt("Facility");
                    int SOS = row.getInt("SOS");
                    int DND = row.getInt("DND");
                    int powerSwitch = row.getInt("PowerSwitch");
                    int doorSensor = row.getInt("DoorSensor");
                    int motionSensor = row.getInt("MotionSensor");
                    int thermostat = row.getInt("Thermostat");
                    int ZBGateway = row.getInt("ZBGateway");
                    int online = row.getInt("online");
                    int curtainSwitch = row.getInt("CurtainSwitch");
                    int serviceSwitch = row.getInt("ServiceSwitch");
                    int lock = row.getInt("lock");
                    int switch1 = row.getInt("Switch1");
                    int switch2 = row.getInt("Switch2");
                    int switch3 = row.getInt("Switch3");
                    int switch4 = row.getInt("Switch4");
                    int switch5 = row.getInt("Switch5");
                    int switch6 = row.getInt("Switch6");
                    int switch7 = row.getInt("Switch7");
                    int switch8 = row.getInt("Switch8");
                    String lockGateway = row.getString("LockGateway");
                    String lockName = row.getString("LockName");
                    int powerStatus = row.getInt("powerStatus");
                    int curtainStatus = row.getInt("curtainStatus");
                    int doorStatus = row.getInt("doorStatus");
                    int doorWarning = row.getInt("DoorWarning");
                    int temp = row.getInt("temp");
                    int tempSetPoint = row.getInt("TempSetPoint");
                    int setPointInterval = row.getInt("SetPointInterval");
                    String welcomeMessage = row.getString("WelcomeMessage");
                    String logo = row.getString("Logo");
                    String token =row.optString("token", "");
                    Room room = new Room(id,roomNumber,status,hotel,building,building_id,floor,floor_id,roomType,suiteStatus,suiteNumber,suiteId,reservationNumber,roomStatus,clientIn,message,selected,load,tablet,dep,cleanup,laundry
                            ,roomService,roomServiceText,checkout,restaurant,miniBarCheck,facility,SOS,DND,powerSwitch,doorSensor,motionSensor,thermostat,ZBGateway,online,curtainSwitch,serviceSwitch,lock,switch1,switch2,switch3,switch4,switch5,switch6,switch7,switch8,lockGateway
                            ,lockName,powerStatus,curtainStatus,doorStatus,doorWarning,temp,tempSetPoint,setPointInterval,checkInModeTime,checkOutModeTime,welcomeMessage,logo,token);
                    room.setFireRoom(App.fireBaseDB.makeRoomReference(room));
                    ROOMS.add(room);
                }
                Log.d("GettingRooms",ROOMS.size()+"");
                getSuitesInto(callback);
            }
            catch (JSONException e) {
                callback.onFail(e.getMessage());
            }
        }, error -> callback.onFail(error.toString()));
        if (REQ == null) {
            REQ = Volley.newRequestQueue(act);
        }
        REQ.add(re);
    }

    // the suites join the rooms (a suite has devices of its own); a hotel without suites, or an answer that fails, leaves the rooms as they are
    static void getSuitesInto(RequestCallback callback) {
        StringRequest re = new GrmsRequest(Request.Method.GET, App.THE_PROJECT.url + "roomsManagement/getSuites", response -> {
            try {
                JSONArray arr = new JSONArray(response);
                for (int i = 0; i < arr.length(); i++) {
                    Room suite = Room.forSuite(arr.getJSONObject(i));
                    suite.setFireRoom(App.fireBaseDB.makeRoomReference(suite));
                    ROOMS.add(suite);
                }
                // each room that belongs to a suite is told its suite number by the server already (SuiteNumber)
            } catch (Exception e) {
                Log.d("GettingRooms", "suites not read: " + e.getMessage());
            }
            callback.onSuccess();
        }, error -> {
            Log.d("GettingRooms", "suites not read: " + error);
            callback.onSuccess();
        });
        REQ.add(re);
    }

    void getProjectBuildings() {
        String url = App.THE_PROJECT.url + "roomsManagement/getbuildings";
        StringRequest request = new GrmsRequest(Request.Method.GET, url, response -> {
            try {
                JSONArray arr = new JSONArray(response);
                for (int i=0;i<arr.length();i++) {
                    buildings.add(new Building(arr.getJSONObject(i)));
                }
            } catch (JSONException e) {
                Log.d("gettingBuildings", Objects.requireNonNull(e.getMessage()));
                new MessageDialog(e.getMessage(),"error getting buildings",act);
            }
        }, error -> {
            Log.d("gettingBuildings",error.toString());
            new MessageDialog(error.toString(),"error getting buildings",act);
        });
        REQ.add(request);
    }

    static void setRoomsAdapter() {
        RoomsAdapter = new Rooms_Adapter_Base(ROOMS, act);
        RoomsRecycler.setAdapter(RoomsAdapter);
        RoomsAdapter.filter(((EditText) act.findViewById(R.id.search_text)).getText().toString());
    }

    static void setHomesSpinner() {
        Spinner homes = act.findViewById(R.id.spinner3);
        String[] hs = new String[App.ProjectHomes.size()];
        for (int i=0;i<App.ProjectHomes.size();i++) {
            hs[i] = App.ProjectHomes.get(i).Home.getName();
        }
        ArrayAdapter<String> adapter = new ArrayAdapter<>(act,R.layout.spinners_item,hs);
        homes.setAdapter(adapter);
        homes.setOnItemSelectedListener(new AdapterView.OnItemSelectedListener() {
            @Override
            public void onItemSelected(AdapterView<?> adapterView, View view, int i, long l) {
                SelectedHome = App.ProjectHomes.get(i);
                TextView devicesCount = act.findViewById(R.id.textView30);
                if (App.ProjectHomes.get(i).Devices == null) {
                    devicesCount.setText(act.getString(R.string.devices_count, 0));
                } else {
                    devicesCount.setText(act.getString(R.string.devices_count, SelectedHome.Devices.size()));
                }
            }

            @Override
            public void onNothingSelected(AdapterView<?> adapterView) {

            }
        });
    }

    public static void refreshSystem() {
        loading = new WaitDialog(act);
        getTuyaDevices(new RequestCallback() {
            @Override
            public void onSuccess() {
                loading.stop();
                Toast.makeText(act,"Devices are: "+Devices.size(),Toast.LENGTH_LONG).show();
                setRoomsDevices();
                quickSort(Devices,0,Devices.size()-1);
                Device_Adapter adapter = new Device_Adapter(Devices);
                DevicesRecycler.setAdapter(adapter);
                setRoomsAdapter();
            }

            @Override
            public void onFail(String error) {
                new MessageDialog(error,"error",act);
                loading.stop();
            }
        });
        ProjectVariablesRef.child("RefreshSystemTime").addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    ProjectVariablesRef.child("RefreshSystemTime").setValue(10);
                    ProjectVariablesRef.child("RefreshSystemTime").setValue(snapshot.getValue());
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }

    static void getTuyaDevices(RequestCallback callback) {
        Log.d("getDevicesRun","started "+App.ProjectHomes.size());
        Devices.clear();
        final int[] x = {0};
        for (int i=0; i< App.ProjectHomes.size();i++) {
            int finalI = i;
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    ThingHomeSdk.newHomeInstance(App.ProjectHomes.get(finalI).Home.getHomeId()).getHomeDetail(new IThingHomeResultCallback() {
                        @Override
                        public void onSuccess(HomeBean homeBean) {
                            x[0]++;
                            App.ProjectHomes.get(finalI).Devices.clear();
                            App.ProjectHomes.get(finalI).Devices.addAll(homeBean.getDeviceList()); //= //homeBean.getDeviceList();
                            App.ProjectHomes.get(finalI).Devices.addAll(homeBean.getSharedDeviceList());
                            List<DeviceBean> ssdd = new ArrayList<>();
                            ssdd.addAll(homeBean.getDeviceList());
                            ssdd.addAll(homeBean.getSharedDeviceList());
                            for (DeviceBean d : ssdd) {
                                if (App.searchDeviceInList(Devices,d.devId) == null) {
                                    Devices.add(d);
                                    Room r = getRoomFromDeviceName(d,ROOMS);
                                    if (r != null) {
                                        r.Home = App.ProjectHomes.get(finalI).Home;
                                    }
                                    else {
                                        Log.d("getDevicesRun", d.getName()+" has no room");
                                    }
                                }
                            }
                            App.Devices = Devices;
                            if (x[0] == App.ProjectHomes.size()) {
                                Log.d("gettingDevices","devices "+Devices.size());
                                callback.onSuccess();
                            }
                        }
                        @Override
                        public void onError(String errorCode, String errorMsg) {
                            Log.d("gettingDevices","error "+errorMsg);
                            callback.onFail(errorCode+" "+errorMsg);
                        }
                    });
                }
            }, (long) i * 3 * 1000);
        }
    }

    static void getTuyaDevicesLocally(RequestCallback callback) {
        Log.d("getDevicesRun","started "+App.ProjectHomes.size());
        Devices.clear();
        final int[] x = {0};
        for (int i=0; i< App.ProjectHomes.size();i++) {
            Log.d("getDevicesRun","number "+i);
            int finalI = i;
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    Log.d("getDevicesRun","number "+ finalI +" run "+App.ProjectHomes.get(finalI).Home.getName());
                    ThingHomeSdk.newHomeInstance(App.ProjectHomes.get(finalI).Home.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                        @Override
                        public void onSuccess(HomeBean homeBean) {
                            x[0]++;
                            Log.d("gettingDevices","result "+x[0]+" "+homeBean.getDeviceList().size()+" "+App.ProjectHomes.get(finalI).Home.getName());
                            App.ProjectHomes.get(finalI).Devices.addAll(homeBean.getDeviceList()); //= //homeBean.getDeviceList();
                            App.ProjectHomes.get(finalI).Devices.addAll(homeBean.getSharedDeviceList());
                            List<DeviceBean> ssdd = new ArrayList<>();
                            ssdd.addAll(homeBean.getDeviceList());
                            ssdd.addAll(homeBean.getSharedDeviceList());
                            Log.d("getDevicesRun", homeBean.getDeviceList().size()+" normal");
                            Log.d("getDevicesRun", homeBean.getSharedDeviceList().size()+" shared");
                            for (DeviceBean d : ssdd) {
                                if (App.searchDeviceInList(Devices,d.devId) == null) {
                                    Devices.add(d);
                                    Room r = getRoomFromDeviceName(d,ROOMS);
                                    if (r != null) {
                                        r.Home = App.ProjectHomes.get(finalI).Home;
                                    }
                                    else {
                                        Log.d("getDevicesRun", d.getName()+" has no room");
                                    }
                                }
                            }
                            App.Devices = Devices;
                            if (x[0] == App.ProjectHomes.size()) {
                                Log.d("gettingDevices","devices "+Devices.size());
                                callback.onSuccess();
                            }
                        }
                        @Override
                        public void onError(String errorCode, String errorMsg) {
                            Log.d("gettingDevices","error "+errorMsg);
                            callback.onFail(errorCode+" "+errorMsg);
                        }
                    });
                }
            }, (long) i * 3 * 1000);
        }
    }

    static void setRoomsDevices() {
        for (int i=0;i<ROOMS.size();i++) {
            DeviceBean power = searchRoomDevice(Devices,ROOMS.get(i),"Power");
            if (power == null) {
                ROOMS.get(i).PowerSwitch = 0 ;
            }
            else {
                ROOMS.get(i).setPOWER_B(power);
                ROOMS.get(i).setPOWER(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getPOWER_B().devId));
                ROOMS.get(i).PowerSwitch = 1 ;
            }
            DeviceBean ac = searchRoomDevice(Devices,ROOMS.get(i),"AC") ;
            if (ac == null) {
                ROOMS.get(i).Thermostat = 0 ;
            }
            else {
                ROOMS.get(i).setAC_B(ac);
                ROOMS.get(i).setAC(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getAC_B().devId));
                ROOMS.get(i).Thermostat = 1 ;
            }
            DeviceBean ZGatway = searchRoomDevice(Devices,ROOMS.get(i),"ZGatway") ;
            if (ZGatway == null) {
                ROOMS.get(i).ZBGateway = 0 ;
            }
            else {
                ROOMS.get(i).setGATEWAY_B(ZGatway);
                ROOMS.get(i).setGATEWAY(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getGATEWAY_B().devId));
                ROOMS.get(i).setWiredZBGateway(ThingHomeSdk.newGatewayInstance(ROOMS.get(i).getGATEWAY_B().devId));
                ROOMS.get(i).ZBGateway = 1 ;
            }
            DeviceBean DoorSensor = searchRoomDevice(Devices,ROOMS.get(i),"DoorSensor") ;
            if (DoorSensor == null) {
                ROOMS.get(i).DoorSensor = 0 ;
            }
            else {
                ROOMS.get(i).setDOORSENSOR_B(DoorSensor);
                ROOMS.get(i).setDOORSENSOR(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getDOORSENSOR_B().devId));
                ROOMS.get(i).DoorSensor = 1 ;

            }
            DeviceBean MotionSensor = searchRoomDevice(Devices,ROOMS.get(i),"MotionSensor") ;
            if (MotionSensor == null) {
                ROOMS.get(i).MotionSensor = 0 ;
            }
            else {
                ROOMS.get(i).setMOTIONSENSOR_B(MotionSensor);
                ROOMS.get(i).setMOTIONSENSOR(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getMOTIONSENSOR_B().devId));
                ROOMS.get(i).MotionSensor = 1 ;
            }
            DeviceBean MotionSensor1 = searchRoomDevice(Devices,ROOMS.get(i),"MotionSensor1") ;
            if (MotionSensor1 == null) {
                ROOMS.get(i).MotionSensor = 0 ;
            }
            else {
                ROOMS.get(i).setMOTIONSENSOR_B1(MotionSensor1);
                ROOMS.get(i).setMOTIONSENSOR1(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getMOTIONSENSOR_B1().devId));
                ROOMS.get(i).MotionSensor = 1 ;
            }
            DeviceBean MotionSensor2 = searchRoomDevice(Devices,ROOMS.get(i),"MotionSensor2") ;
            if (MotionSensor2 == null) {
                ROOMS.get(i).MotionSensor = 0 ;
            }
            else {
                ROOMS.get(i).setMOTIONSENSOR_B2(MotionSensor2);
                ROOMS.get(i).setMOTIONSENSOR2(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getMOTIONSENSOR_B2().devId));
                ROOMS.get(i).MotionSensor = 1 ;
            }
            DeviceBean MotionSensor3 = searchRoomDevice(Devices,ROOMS.get(i),"MotionSensor3") ;
            if (MotionSensor3 == null) {
                ROOMS.get(i).MotionSensor = 0 ;
            }
            else {
                ROOMS.get(i).setMOTIONSENSOR_B3(MotionSensor3);
                ROOMS.get(i).setMOTIONSENSOR3(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getMOTIONSENSOR_B3().devId));
                ROOMS.get(i).MotionSensor = 1 ;
            }
            DeviceBean MotionSensor4 = searchRoomDevice(Devices,ROOMS.get(i),"MotionSensor4") ;
            if (MotionSensor4 == null) {
                ROOMS.get(i).MotionSensor = 0 ;
            }
            else {
                ROOMS.get(i).setMOTIONSENSOR_B4(MotionSensor4);
                ROOMS.get(i).setMOTIONSENSOR4(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getMOTIONSENSOR_B4().devId));
                ROOMS.get(i).MotionSensor = 1 ;
            }
            DeviceBean MotionSensor5 = searchRoomDevice(Devices,ROOMS.get(i),"MotionSensor5") ;
            if (MotionSensor5 == null) {
                ROOMS.get(i).MotionSensor = 0 ;
            }
            else {
                ROOMS.get(i).setMOTIONSENSOR_B5(MotionSensor5);
                ROOMS.get(i).setMOTIONSENSOR5(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getMOTIONSENSOR_B5().devId));
                ROOMS.get(i).MotionSensor = 1 ;
            }
            DeviceBean Curtain = searchRoomDevice(Devices,ROOMS.get(i),"Curtain") ;
            if (Curtain == null) {
                ROOMS.get(i).CurtainSwitch = 0 ;
            }
            else {
                ROOMS.get(i).setCURTAIN_B(Curtain);
                ROOMS.get(i).setCURTAIN(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getCURTAIN_B().devId));
                ROOMS.get(i).CurtainSwitch = 1 ;
            }
            DeviceBean ServiceSwitch = searchRoomDevice(Devices,ROOMS.get(i),"ServiceSwitch") ;
            if (ServiceSwitch == null) {
                ROOMS.get(i).ServiceSwitch = 0 ;
            }
            else {
                ROOMS.get(i).setSERVICE1_B(ServiceSwitch);
                ROOMS.get(i).setSERVICE1(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSERVICE1_B().devId));
                ROOMS.get(i).ServiceSwitch = 1 ;
            }
            DeviceBean ServiceSwitch2 = searchRoomDevice(Devices,ROOMS.get(i),"ServiceSwitch2") ;
            if (ServiceSwitch2 != null) {
                ROOMS.get(i).setSERVICE2_B(ServiceSwitch2);
                ROOMS.get(i).setSERVICE2(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSERVICE2_B().devId));
            }
            DeviceBean Switch1 = searchRoomDevice(Devices,ROOMS.get(i),"Switch1") ;
            if (Switch1 == null) {
                ROOMS.get(i).Switch1 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH1_B(Switch1);
                ROOMS.get(i).setSWITCH1(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH1_B().devId));
                ROOMS.get(i).Switch1 = 1 ;
            }
            DeviceBean Switch2 = searchRoomDevice(Devices,ROOMS.get(i),"Switch2") ;
            if (Switch2 == null) {
                ROOMS.get(i).Switch2 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH2_B(Switch2);
                ROOMS.get(i).setSWITCH2(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH2_B().devId));
                ROOMS.get(i).Switch2 = 1 ;
            }
            DeviceBean Switch3 = searchRoomDevice(Devices,ROOMS.get(i),"Switch3") ;
            if (Switch3 == null) {
                ROOMS.get(i).Switch3 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH3_B(Switch3);
                ROOMS.get(i).setSWITCH3(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH3_B().devId));
                ROOMS.get(i).Switch3 = 1 ;
            }
            DeviceBean Switch4 = searchRoomDevice(Devices,ROOMS.get(i),"Switch4") ;
            if (Switch4 == null) {
                ROOMS.get(i).Switch4 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH4_B(Switch4);
                ROOMS.get(i).setSWITCH4(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH4_B().devId));
                ROOMS.get(i).Switch4 = 1 ;
            }
            DeviceBean Switch5 = searchRoomDevice(Devices,ROOMS.get(i),"Switch5") ;
            if (Switch5 == null) {
                ROOMS.get(i).Switch5 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH5_B(Switch5);
                ROOMS.get(i).setSWITCH5(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH5_B().devId));
                ROOMS.get(i).Switch5 = 1 ;
            }
            DeviceBean Switch6 = searchRoomDevice(Devices,ROOMS.get(i),"Switch6") ;
            if (Switch6 == null) {
                ROOMS.get(i).Switch6 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH6_B(Switch6);
                ROOMS.get(i).setSWITCH6(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH6_B().devId));
                ROOMS.get(i).Switch6 = 1 ;
            }
            DeviceBean Switch7 = searchRoomDevice(Devices,ROOMS.get(i),"Switch7") ;
            if (Switch7 == null) {
                ROOMS.get(i).Switch7 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH7_B(Switch7);
                ROOMS.get(i).setSWITCH7(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH7_B().devId));
                ROOMS.get(i).Switch7 = 1 ;
            }
            DeviceBean Switch8 = searchRoomDevice(Devices,ROOMS.get(i),"Switch8") ;
            if (Switch8 == null) {
                ROOMS.get(i).Switch8 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH8_B(Switch8);
                ROOMS.get(i).setSWITCH8(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH8_B().devId));
                ROOMS.get(i).Switch8 = 1 ;
            }
            DeviceBean Switch9 = searchRoomDevice(Devices,ROOMS.get(i),"Switch9") ;
            if (Switch9 == null) {
                ROOMS.get(i).Switch9 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH9_B(Switch9);
                ROOMS.get(i).setSWITCH9(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH9_B().devId));
                ROOMS.get(i).Switch9 = 1 ;
            }
            DeviceBean Switch10 = searchRoomDevice(Devices,ROOMS.get(i),"Switch10") ;
            if (Switch10 == null) {
                ROOMS.get(i).Switch10 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH10_B(Switch10);
                ROOMS.get(i).setSWITCH10(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH10_B().devId));
                ROOMS.get(i).Switch10 = 1 ;
            }
            DeviceBean Switch11 = searchRoomDevice(Devices,ROOMS.get(i),"Switch11") ;
            if (Switch11 == null) {
                ROOMS.get(i).Switch11 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH11_B(Switch11);
                ROOMS.get(i).setSWITCH11(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH11_B().devId));
                ROOMS.get(i).Switch11 = 1 ;
            }
            DeviceBean Switch12 = searchRoomDevice(Devices,ROOMS.get(i),"Switch12") ;
            if (Switch12 == null) {
                ROOMS.get(i).Switch12 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH12_B(Switch12);
                ROOMS.get(i).setSWITCH12(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH12_B().devId));
                ROOMS.get(i).Switch12 = 1 ;
            }
            DeviceBean Switch13 = searchRoomDevice(Devices,ROOMS.get(i),"Switch13") ;
            if (Switch13 == null) {
                ROOMS.get(i).Switch13 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH13_B(Switch13);
                ROOMS.get(i).setSWITCH13(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH13_B().devId));
                ROOMS.get(i).Switch13 = 1 ;
            }
            DeviceBean Switch14 = searchRoomDevice(Devices,ROOMS.get(i),"Switch14") ;
            if (Switch14 == null) {
                ROOMS.get(i).Switch14 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH14_B(Switch14);
                ROOMS.get(i).setSWITCH14(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH14_B().devId));
                ROOMS.get(i).Switch14 = 1 ;
            }
            DeviceBean Switch15 = searchRoomDevice(Devices,ROOMS.get(i),"Switch15") ;
            if (Switch15 == null) {
                ROOMS.get(i).Switch15 = 0 ;
            }
            else {
                ROOMS.get(i).setSWITCH15_B(Switch15);
                ROOMS.get(i).setSWITCH15(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getSWITCH15_B().devId));
            }
            DeviceBean Shutter1 = searchRoomDevice(Devices,ROOMS.get(i),"Shutter1");
            if (Shutter1 != null) {
                ROOMS.get(i).setSHUTTER1(Shutter1);
            }
            DeviceBean Shutter2 = searchRoomDevice(Devices,ROOMS.get(i),"Shutter2");
            if (Shutter2 != null) {
                ROOMS.get(i).setSHUTTER2(Shutter2);
            }
            DeviceBean Shutter3 = searchRoomDevice(Devices,ROOMS.get(i),"Shutter3");
            if (Shutter3 != null) {
                ROOMS.get(i).setSHUTTER3(Shutter3);
            }
            DeviceBean lock = searchRoomDevice(Devices,ROOMS.get(i),"Lock") ;
            if (lock == null) {
                ROOMS.get(i).lock = 0 ;
            }
            else {
                ROOMS.get(i).setLOCK_B(lock);
                ROOMS.get(i).setLOCK(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getLOCK_B().devId));
                ROOMS.get(i).lock = 1 ;
            }
            DeviceBean ir = searchRoomDevice(Devices,ROOMS.get(i),"IR") ;
            if (ir != null) {
                ROOMS.get(i).setIR_B(ir);
                ROOMS.get(i).setIR(ThingHomeSdk.newDeviceInstance(ROOMS.get(i).getIR_B().devId));
            }
            DeviceBean irControl1 = searchRoomDevice(Devices,ROOMS.get(i),"IRControl1") ;
            if (irControl1 != null) {
                ROOMS.get(i).setIR_BControl1(irControl1);
            }
            DeviceBean irControl2 = searchRoomDevice(Devices,ROOMS.get(i),"IRControl2") ;
            if (irControl2 != null) {
                ROOMS.get(i).setIR_BControl2(irControl2);
            }
            DeviceBean irControl3 = searchRoomDevice(Devices,ROOMS.get(i),"IRControl3") ;
            if (irControl3 != null) {
                ROOMS.get(i).setIR_BControl3(irControl3);
            }
            DeviceBean irControl4 = searchRoomDevice(Devices,ROOMS.get(i),"IRControl4") ;
            if (irControl4 != null) {
                ROOMS.get(i).setIR_BControl4(irControl4);
            }
        }
    }

    public void refresh(View view) {
        refreshSystem();
    }

    private void showDevices(boolean devices) {
        hideSystemUI();
        RoomsRecycler.setVisibility(devices ? View.GONE : View.VISIBLE);
        DevicesRecycler.setVisibility(devices ? View.VISIBLE : View.GONE);
        if (devices) {
            searchText.setText(searchText.getText());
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

    void getScenes() {
        SCENES.clear();
        App.SCENES.clear();
        final int[] ind = {0};
        for (int i=0;i< App.ProjectHomes.size();i++) {
            int finalI = i;
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    getHomeScenes(App.ProjectHomes.get(finalI).Home, new GetScenesCallback() {
                        @Override
                        public void onSuccess(List<NormalScene> moods) {
                            ind[0]++;
                            SCENES.addAll(moods);
                            App.SCENES.addAll(moods);
                            if (ind[0] == App.ProjectHomes.size()) {
                                scenesDone = true;
                                for (NormalScene sb : App.SCENES) {
                                    App.moods.add(new Mood(sb,App.ProjectHomes.get(finalI).Home));
                                }
                                Log.d("TotalScenes:","total: "+SCENES.size());
                                final int[] x = {0};
                                for(int j=0; j<SCENES.size();j++) {
                                    NormalScene s = SCENES.get(j);
                                    Log.d("Scene","\n");
                                    Log.d("Scene",s.getName()+" "+s.getMatchType());
                                    if (s.getConditions() != null) {
                                        for (SceneCondition sc : s.getConditions()) {
                                            Log.d("SceneCondition", "Entity name " + sc.getEntityNameV2() + " . Entity Type: " + sc.getEntityType() + " . Cond Type: " + sc.getCondType() + " . Entity Id: " + sc.getEntityId() + " . Entity Sub Id: " + sc.getEntitySubIds());
                                            if (sc.getExtraInfo() != null) {
                                                Log.d("SceneConditionExtra", sc.getExtraInfo().getCityName() + " " + sc.getExtraInfo().getModuleName());
                                            }
                                            if (sc.getExpr() != null && !sc.getExpr().isEmpty()) {
                                                Log.d("SceneConditionObject", "objects");
                                                for (int i = 0; i < sc.getExpr().size(); i++) {
                                                    try {
                                                        Object o = sc.getExpr().get(i);
                                                        String obRemoved = o.toString().replace("[", "");
                                                        obRemoved = obRemoved.replace("]", "");
                                                        obRemoved = obRemoved.replace("\"", "");
                                                        obRemoved = obRemoved.replace("$", "");
                                                        String[] parts = obRemoved.split(",");
                                                        boolean isLetters = parts[2].matches("[a-zA-Z]+");
                                                        Log.d("SceneConditionObject", "third part letters? " + isLetters);
                                                        for (int m = 0; m < 3; m++) {
                                                            Log.d("SceneConditionObject", parts[m]);
                                                        }
                                                    }
                                                    catch (Exception e) {

                                                    }
                                                    //Log.d("SceneConditionObject", "obj "+(i+1)+" : "+obRemoved);
                                                }
                                            }
                                        }
                                    }
                                    if (s.getActions() != null) {
                                        for (SceneAction sa : s.getActions()) {
                                            Log.d("SceneTasks", "name "+sa.getActionDisplay() + " excuter " + sa.getActionExecutor() + " entity id " + sa.getEntityId());
                                            Object[] sss = sa.getExecutorProperty().keySet().toArray();
                                            Object[] vvv = sa.getExecutorProperty().values().toArray();
                                            for (int r = 0; r < sss.length; r++) {
                                                Log.d("SceneTasks", "key= " + sss[r] + " value= " + vvv[r]);
                                            }
                                        }
                                    }
                                }
                                if (roomsDone) {
                                    Room.setRoomsScenes(App.moods,App.ROOMS);
                                    Room.writeRoomsMoodsToFB(App.ROOMS,App.fireBaseDB);
                                }
                            }
                        }

                        @Override
                        public void onError(String error) {
                            new MessageDialog("getting tuya scenes failed "+error,"error",act);
                        }
                    });
                }
            },(long) i * 3 * 1000);
        }
    }

    void getHomeScenes(HomeBean h, GetScenesCallback callBack) {
        ThingHomeSdk.getSceneServiceInstance().baseService().getSimpleSceneAll(h.getHomeId(), new com.thingclips.smart.scene.api.IResultCallback<>() {
            @Override
            public void onSuccess(List<NormalScene> result) {
                callBack.onSuccess(result);
            }

            @Override
            public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                Log.d("scenesAre", errorCode + " " + errorMessage);
                callBack.onError(errorCode + " " + errorMessage);
            }
        });
    }

    void getSceneBGs() {
        getScenes();
//        TuyaHomeSdk.getSceneManagerInstance().getSceneBgs(new ITuyaResultCallback<ArrayList<String>>() {
//            @Override
//            public void onSuccess(ArrayList<String> strings) {
//                Log.d("scenesAre","images get done "+strings.get(0));
//                IMAGES = strings ;
//                getScenes();
//            }
//
//            @Override
//            public void onError(String s, String s1) {
//                Log.d("scenesAre",s+" "+s1);
//                new MessageDialog("getting tuya scenes failed "+s+" "+s1,"error",act);
//            }
//        });
    }

    static DeviceBean searchRoomDevice(List<DeviceBean> devices,Room room,String deviceType) {
        DeviceBean d = null ;
        for (int i=0; i<devices.size();i++) {
            if (devices.get(i).getName().equals(room.namePrefix()+deviceType)) {
                d = devices.get(i);
            }
        }
        return d ;
    }

    public void logOut(View view) {
        AlertDialog.Builder b = new AlertDialog.Builder(act);
        b
                .setTitle("Are you sure .?")
                .setMessage("Are you sure to log out ")
                .setPositiveButton("Yes", (dialogInterface, i) -> {
                    App.homeBeans.clear();
                    App.ProjectHomes.clear();
                    dialogInterface.dismiss();
                    com.ratco.checkin.Api.KeptLogin.clear(act);
                    com.ratco.checkin.Classes.DeviceEvents.endSession();
                    App.installerToken = null;
                    SharedPreferences.Editor editor = getSharedPreferences("MyProject", MODE_PRIVATE).edit();
                    editor.putString("projectName" , null);
                    editor.putString("tuyaUser" , null);
                    editor.putString("tuyaPassword" , null);
                    editor.putString("lockUser" , null);
                    editor.putString("lockPassword" , null);
                    editor.apply();
                    Intent x = new Intent(act,Login.class);
                    act.startActivity(x);
                    act.finish();
                })
                .setNegativeButton("No", (dialogInterface, i) -> dialogInterface.dismiss())
                .create().show();
    }

    public static void createTuyaHome(String pName, RequestCallbackResult callback) {
        List<String> rooms = new ArrayList<>();
        ThingHomeSdk.getHomeManagerInstance().createHome(pName, 0, 0, "", rooms, new IThingHomeResultCallback() {
            @Override
            public void onSuccess(HomeBean bean) {
                App.ProjectHomes.add(new CheckInHome(bean));
                setHomesSpinner();
                callback.onSuccess(bean.getName());
            }
            @Override
            public void onError(String errorCode, String errorMsg) {
                callback.onFail(errorCode+" "+errorMsg);
            }
        });
    }

    public void addHome(View view) {
        addNewHomeDialog d = new addNewHomeDialog(act,App.THE_PROJECT.projectName);
        d.show();
    }

    public void deleteHome(View view) {
        if (SelectedHome == null) {
            new MessageDialog("select home first","select home",act);
            return;
        }
        if (SelectedHome.Devices != null && !SelectedHome.Devices.isEmpty()) {
            new MessageDialog("this home has devices installed ","home has devices",act);
            return;
        }
        AlertDialog.Builder b = new AlertDialog.Builder(act);
        b.setTitle("Delete "+SelectedHome.Home.getName()+ " Home").setMessage("are you sure ..??")
                .setNegativeButton(getResources().getString(R.string.no), (dialogInterface, i) -> dialogInterface.dismiss()).setPositiveButton(getResources().getString(R.string.yes), (dialogInterface, i) -> ThingHomeSdk.newHomeInstance(SelectedHome.Home.getHomeId()).dismissHome(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        new MessageDialog(error,"Delete Failed",act);
                    }

                    @Override
                    public void onSuccess() {
                        dialogInterface.dismiss();
                        new MessageDialog("home deleted successfully","Deleted",act);
                        App.homeBeans.remove(SelectedHome.Home);
                        App.ProjectHomes.remove(SelectedHome);
                        setHomesSpinner();
                    }
                })).create().show();

    }

    static String getRoomNumberFromDeviceName(DeviceBean d) {
        return Room.prefixOfDevice(d.getName()).replace("Suite", "");
    }

    static Room getRoomFromDeviceName(DeviceBean d,List<Room> rooms) {
        String prefix = Room.prefixOfDevice(d.getName());
        for (Room r:rooms) {
            if (r.namePrefix().equals(prefix)) {
                return r;
            }
        }
        return null;
    }

    static int partition(List<DeviceBean> devices, int low, int high) {
        // Choosing the pivot
        DeviceBean pivot = devices.get(high);

        // Index of smaller element and indicates
        // the right position of pivot found so far
        int i = (low - 1);

        for (int j = low; j <= high - 1; j++) {

            // If current element is smaller than the pivot
            String numberOnly = getRoomNumberFromDeviceName(pivot);
            String numberOnly0 = getRoomNumberFromDeviceName(devices.get(j));
            int x = 0 ;
            int y = 0 ;
            try {
                if (!numberOnly.isEmpty()) {
                    x = Integer.parseInt(numberOnly);
                }
                if (!numberOnly0.isEmpty()) {
                    y = Integer.parseInt(numberOnly0);
                }
            }
            catch (Exception e) {
                Log.d("sortDevices",numberOnly+" "+numberOnly0);
            }

            if (y < x) {

                // Increment index of smaller element
                i++;
                Collections.swap(devices, i, j);
            }
        }
        Collections.swap(devices, i+1, high);
        return (i + 1);
    }

    static void quickSort(List<DeviceBean> devices, int low, int high) {
        if (low < high) {

            // pi is partitioning index, arr[p]
            // is now at right place
            int pi = partition(devices, low, high);

            // Separately sort elements before
            // partition and after partition
            quickSort(devices, low, pi - 1);
            quickSort(devices, pi + 1, high);
        }
    }

    public void openAddAdministratorDialog(View view) {
        new AddAdministratorDialog(act);
    }
}