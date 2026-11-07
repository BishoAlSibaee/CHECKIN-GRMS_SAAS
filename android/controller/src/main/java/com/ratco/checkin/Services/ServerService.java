package com.ratco.checkin.Services;

import com.ratco.checkin.Api.GrmsRequest;
import android.app.Notification;
import android.app.NotificationChannel;
import android.app.NotificationManager;
import android.app.PendingIntent;
import android.app.Service;
import android.content.Context;
import android.content.Intent;
import android.graphics.Bitmap;
import android.graphics.BitmapFactory;
import android.os.Handler;
import android.os.IBinder;
import android.os.Looper;
import android.os.Process;
import android.util.Log;
import android.widget.TextView;

import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.core.app.NotificationCompat;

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
import com.ratco.checkin.Activities.Login;
import com.ratco.checkin.Activities.Rooms;
import com.ratco.checkin.Classes.Building;
import com.ratco.checkin.Classes.DBs.DevicesDataDB;
import com.ratco.checkin.Classes.DBs.FireBaseDB;
import com.ratco.checkin.Classes.DBs.PropertyDB;
import com.ratco.checkin.Classes.DefaultExceptionHandler;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Classes.LocalDataStore;
import com.ratco.checkin.Classes.Logs;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.MoodAction;
import com.ratco.checkin.Classes.MoodCondition;
import com.ratco.checkin.Classes.MoodUnderOperation;
import com.ratco.checkin.Classes.PROJECT_VARIABLES;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Suite;
import com.ratco.checkin.Classes.Tuya;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.DevicesListenerWatcherCallback;
import com.ratco.checkin.Interfaces.GetBuildingsCallback;
import com.ratco.checkin.Interfaces.GetDevicesCallback;
import com.ratco.checkin.Interfaces.GetHomeScenesCallback;
import com.ratco.checkin.Interfaces.MoodOperationPerformCallback;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.getDeviceDataCallback;
import com.ratco.checkin.MyApp;
import com.thingclips.smart.android.user.api.ILoginCallback;
import com.thingclips.smart.android.user.bean.User;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.callback.IThingGetHomeListCallback;
import com.ratco.checkin.R;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.sdk.api.INeedLoginListener;

import org.json.JSONException;
import org.json.JSONObject;

import java.io.File;
import java.util.ArrayList;
import java.util.Calendar;
import java.util.Collections;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Objects;
import java.util.Timer;
import java.util.TimerTask;

public class ServerService extends Service {
    public Service ser;
    DevicesDataDB db;
    LocalDataStore storage;
    RequestQueue REQ, REQ1, CLEANUP_QUEUE, LAUNDRY_QUEUE, CHECKOUT_QUEUE, DND_Queue, FirebaseTokenRegister;
    List<CheckinDevice> allDevices,unitsDevices;
    DatabaseReference ServerDevice, ProjectVariablesRef, DevicesControls, ProjectDevices;
    FirebaseDatabase database;
    PropertyDB pDB;
    public static boolean isWorking = false;
    static int reqCode = 10;
    static NotificationChannel channel;
    FireBaseDB fireBaseDB;
    List<MoodUnderOperation> moodsUnderOperations,tempMoodsUnderOperations;
    boolean moodWorking = false;
    boolean gettingScenes = false;


    public ServerService() {
        ser = this;
        db = new DevicesDataDB(MyApp.app);
        pDB = new PropertyDB(MyApp.app);
        storage = new LocalDataStore();
    }

    @Override
    public void onCreate() {
        super.onCreate();
        Log.d("ServiceLife","on create");
        MyApp.controlDeviceMe = storage.getControlDevice("controlDevice");
        MyApp.My_PROJECT = storage.getProject("project");
        if (MyApp.My_PROJECT == null || MyApp.controlDeviceMe == null) {
            // the device was not set up (or was removed): nothing to serve
            stopSelf();
            return;
        }
        com.ratco.checkin.Api.DeviceSession.applySaved(this);
        fireBaseDB = new FireBaseDB(MyApp.My_PROJECT);
        defineRequestQueues();
        defineLists();
        setFirebaseReferences();
        getFirebaseTokenContinually();
        watchNetwork();
        watchSmartLogin();
        holdWifi();
        startNightlyCheck();
    }

    @Nullable
    @Override
    public IBinder onBind(Intent intent) {
        Log.d("ServiceLife","bind");
        return null;
    }

    @Override
    public int onStartCommand(Intent intent, int flags, int startId) {
        Log.d("ServiceLife","start command");
        isWorking = true;
        lastHeartbeat = System.currentTimeMillis();
        checkWorkingReceiver.arm(this);
        Intent i = new Intent(getBaseContext(), Login.class);
        PendingIntent pIntent = PendingIntent.getActivity(MyApp.app.getBaseContext(), 0,new Intent(i), PendingIntent.FLAG_IMMUTABLE);
        Thread.setDefaultUncaughtExceptionHandler(new DefaultExceptionHandler(this,pIntent));
        if (intent != null) {
            if (intent.getAction() != null) {
                if (intent.getAction().equals("start")) {
                    startForegroundService("service started");
                    Log.d("MessageRecieved" , Rooms.activityRunning+"");
                    if (!Rooms.activityRunning) {
                        i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
                        startActivity(i);
                    }
                    gettingAndPreparingData();
                }
                else if (intent.getAction().equals("stop")) {
                    stopForegroundService();
                }
                else if (intent.getAction().equals("reGetDevicesDataFromFirebase")) {
                    Log.d("reGetData" , "start");
                    db.deleteAll();
                    Tuya.deleteHomesFromLocalStorage(storage);
                    stopListeners();
                    gettingAndPreparingData();
                }
            }
        }
        else {
            startForegroundService("service started");
            gettingAndPreparingData();
        }
        return START_STICKY;
    }

    @Override
    public void onDestroy() {
        super.onDestroy();
        isWorking = false;
        heartbeatStarted = false;
        retryHandler.removeCallbacksAndMessages(null);
        if (canary != null) {
            canary.stop();
            canary = null;
        }
        try {
            if (wifiLock != null && wifiLock.isHeld()) {
                wifiLock.release();
            }
        } catch (Exception ignored) {
        }
        try {
            if (networkCallback != null) {
                ((android.net.ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE)).unregisterNetworkCallback(networkCallback);
            }
        } catch (Exception ignored) {
        }
    }

    void defineRequestQueues() {
        REQ = Volley.newRequestQueue(ser);
        REQ1 = Volley.newRequestQueue(ser);
        CLEANUP_QUEUE = Volley.newRequestQueue(ser);
        LAUNDRY_QUEUE = Volley.newRequestQueue(ser);
        CHECKOUT_QUEUE = Volley.newRequestQueue(ser);
        DND_Queue = Volley.newRequestQueue(ser);
        FirebaseTokenRegister = Volley.newRequestQueue(ser);
    }

    void defineLists() {
        allDevices = new ArrayList<>();
        unitsDevices = new ArrayList<>();
        moodsUnderOperations = new ArrayList<>();
        tempMoodsUnderOperations = new ArrayList<>();
    }

    void setFirebaseReferences() {
        database = FirebaseDatabase.getInstance();//https://hotelservices-ebe66.firebaseio.com/
        ServerDevice = database.getReference(MyApp.My_PROJECT.projectName+"/ServerDevices/"+MyApp.controlDeviceMe.name);
        ProjectVariablesRef = database.getReference(MyApp.My_PROJECT.projectName+"/ProjectVariables");
        DevicesControls = database.getReference(MyApp.My_PROJECT.projectName+"/DevicesControls");
        ProjectDevices = database.getReference(MyApp.My_PROJECT.projectName+"/Devices");
    }

    // the tokens, the database and the smart home account are ready first; without the server the service goes on with what it has saved
    void gettingAndPreparingData() {
        booted = false;
        com.ratco.checkin.Classes.Health.booted = false;
        com.ratco.checkin.Api.DeviceSession.ensureReady(this, new RequestCallback() {
            @Override
            public void onSuccess() {
                gettingAndPreparingData0();
            }

            @Override
            public void onFail(String error) {
                Log.d("bootingOp", "session not ready: " + error);
                gettingAndPreparingData0();
            }
        });
    }

    void gettingAndPreparingData0() {
        Log.d("bootingOp","getting data");
        startHeartbeat();
        com.ratco.checkin.Classes.RemoteMonitor.start(MyApp.My_PROJECT.projectName);
        com.ratco.checkin.Classes.RemoteCommands.start(MyApp.My_PROJECT.projectName, MyApp.controlDeviceMe.name, this::runRemoteCommand);
        PROJECT_VARIABLES.getProjectVariables(REQ,new RequestCallback() {
            @Override
            public void onSuccess() {
                Log.d("bootingOp","variables done "+ProjectVariablesRef);
                PROJECT_VARIABLES.setProjectVariablesFirebaseValues(ProjectVariablesRef);
                PROJECT_VARIABLES.setProjectVariablesFirebaseListeners(new RequestCallback() {
                    @Override
                    public void onSuccess() {
                        Log.d("bootingOp","variables firebase done");
                        MyApp.My_PROJECT.getProjectData(REQ, new GetBuildingsCallback() {
                            @Override
                            public void onSuccess(List<Building> buildings) {
                                Log.d("bootingOp","project data done: buildings "+MyApp.My_PROJECT.buildingList.size()+" floors "+MyApp.My_PROJECT.floorList.size()+" suites "+MyApp.My_PROJECT.suiteList.size()+" rooms "+MyApp.My_PROJECT.roomList.size()+" elevators "+MyApp.My_PROJECT.elevatorList.size());
                                MyApp.Buildings = buildings;
                                MyApp.Floors = MyApp.My_PROJECT.floorList;
                                MyApp.ROOMS = MyApp.My_PROJECT.roomList;
                                MyApp.suites = MyApp.My_PROJECT.suiteList;
                                Room.sortRoomsByNumber(MyApp.ROOMS);
                                Room.setRoomsBuildingsAndFloors(MyApp.ROOMS,MyApp.Buildings,MyApp.Floors);
                                Room.setRoomsFireRooms(MyApp.ROOMS,database);
                                Suite.setSuitesBuildingsAndFloors(MyApp.suites,MyApp.Buildings,MyApp.Floors);
                                Suite.setSuitesFireSuites(MyApp.suites,database);
                                if (Tuya.getIsLoggedInBefore(storage)) {
                                    Log.d("bootingOp","tuya log in before");
                                    Tuya.getProjectHomesLocally(storage, new IThingGetHomeListCallback() {
                                        @Override
                                        public void onSuccess(List<HomeBean> homeBeans) {
                                            Log.d("bootingOp","tuya project homes done "+homeBeans.size());
                                            MyApp.PROJECT_HOMES = homeBeans;
                                            Tuya.getProjectDevices(homeBeans,new GetDevicesCallback() {
                                                @Override
                                                public void devices(List<CheckinDevice> devices) {
                                                    MyApp.devices = devices;
                                                    allDevices = devices;
                                                    List<CheckinDevice> roomsDevices = Room.setRoomsDevices(MyApp.My_PROJECT.roomList,devices);
                                                    List<CheckinDevice> suitesDevices = Suite.setSuitesDevices(MyApp.My_PROJECT.suiteList,devices);
                                                    unitsDevices.addAll(roomsDevices);
                                                    unitsDevices.addAll(suitesDevices);
                                                    Log.d("bootingOp","tuya devices done "+devices.size()+" "+unitsDevices.size());
                                                    Tuya.gettingInitialDevicesData(unitsDevices,new getDeviceDataCallback() {
                                                        @Override
                                                        public void onSuccess() {
                                                            Log.d("bootingOp","getting initial done");
                                                            settingInitialDevicesData(unitsDevices, new RequestCallback() {
                                                                @Override
                                                                public void onSuccess() {
                                                                    Log.d("bootingOp","setting initial done");
                                                                    setAllListeners(Rooms.actionsNow);
                                                                    Tuya.setDevicesListenersWatcher(unitsDevices,setDevicesListenersCallback());
                                                                    Log.d("bootingOp","finish "+PROJECT_VARIABLES.CheckinModeTime);
                                                                    getMoodsForManagement();
                                                                    checkMoodsForManagement();
                                                                    startForegroundService("service booting done");
                                                                    bootDone();
                                                                }

                                                                @Override
                                                                public void onFail(String error) {

                                                                }
                                                            });
                                                        }

                                                        @Override
                                                        public void onError(String error) {
                                                            Log.d("bootingOp","getting devices data failed "+error);
                                                            restartWhenErrorGettingData("getting devices data failed "+error);
                                                        }
                                                    });
                                                }

                                                @Override
                                                public void onError(String error) {
                                                    Log.d("bootingOp","getting devices failed "+error);
                                                    restartWhenErrorGettingData("getting devices failed "+error);
                                                }
                                            });
                                            Tuya.getScenesNoTimer(homeBeans, new GetHomeScenesCallback() {
                                                @Override
                                                public void onSuccess(List<NormalScene> scenes) {
                                                    MyApp.scenes = scenes;
                                                    for (NormalScene s : scenes) {
                                                        Log.d("getScenes",s.getName()+" "+s.isEnabled());
                                                    }
                                                    Log.d("getScenes",scenes.size()+"");
                                                    Room.setRoomsScenes(MyApp.ROOMS,scenes);
                                                }

                                                @Override
                                                public void inFail(String error) {

                                                }
                                            });
                                        }

                                        @Override
                                        public void onError(String errorCode, String error) {
                                            Log.d("bootingOp","getting homes failed "+error);
                                            restartWhenErrorGettingData("getting homes failed "+error);
                                        }
                                    });
                                }
                                else {
                                    Log.d("bootingOp","tuya not log in before");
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
                                                    if (Tuya.getHomesFromStorage(storage).isEmpty()) {
                                                        Tuya.saveHomesToStorage(storage,homeBeans);
                                                    }
                                                    Tuya.getProjectDevices(homeBeans, new GetDevicesCallback() {
                                                        @Override
                                                        public void devices(List<CheckinDevice> devices) {
                                                            Log.d("bootingOp","tuya devices done "+devices.size());
                                                            MyApp.devices = devices;
                                                            allDevices = devices;
                                                            List<CheckinDevice> roomsDevices = Room.setRoomsDevices(MyApp.My_PROJECT.roomList,devices);
                                                            List<CheckinDevice> suitesDevices = Suite.setSuitesDevices(MyApp.My_PROJECT.suiteList,devices);
                                                            unitsDevices.addAll(roomsDevices);
                                                            unitsDevices.addAll(suitesDevices);
                                                            Tuya.gettingInitialDevicesData(unitsDevices,new getDeviceDataCallback() {
                                                                @Override
                                                                public void onSuccess() {
                                                                    Log.d("bootingOp","getting initial done");
                                                                    Log.d("devicesIds",Tuya.devicesIds.size()+" "+ allDevices.size());
                                                                    settingInitialDevicesData(unitsDevices, new RequestCallback() {
                                                                        @Override
                                                                        public void onSuccess() {
                                                                            Log.d("bootingOp","setting initial done");
                                                                            setAllListeners(Rooms.actionsNow);
                                                                            Tuya.setDevicesListenersWatcher(unitsDevices,setDevicesListenersCallback());
                                                                            getMoodsForManagement();
                                                                            checkMoodsForManagement();
                                                                            Log.d("bootingOp","finish "+PROJECT_VARIABLES.CheckinModeTime);
                                                                            startForegroundService("service booting done");
                                                                    bootDone();
                                                                        }

                                                                        @Override
                                                                        public void onFail(String error) {

                                                                        }
                                                                    });
                                                                }

                                                                @Override
                                                                public void onError(String error) {
                                                                    Log.d("bootingOp","getting devices data failed "+error);
                                                                    restartWhenErrorGettingData("getting devices data failed "+error);
                                                                }
                                                            });
                                                        }

                                                        @Override
                                                        public void onError(String error) {
                                                            Log.d("bootingOp","getting devices failed "+error);
                                                            restartWhenErrorGettingData("getting devices failed "+error);
                                                        }
                                                    });
                                                    Tuya.getScenesNoTimer(homeBeans, new GetHomeScenesCallback() {
                                                        @Override
                                                        public void onSuccess(List<NormalScene> scenes) {
                                                            MyApp.scenes = scenes;
                                                            for (NormalScene s : scenes) {
                                                                Log.d("getScenes",s.getName());
                                                            }
                                                            Log.d("getScenes",scenes.size()+"");
                                                            Room.setRoomsScenes(MyApp.ROOMS,scenes);
                                                        }

                                                        @Override
                                                        public void inFail(String error) {

                                                        }
                                                    });
                                                }

                                                @Override
                                                public void onError(String errorCode, String error) {
                                                    Log.d("bootingOp","getting homes failed "+error);
                                                    restartWhenErrorGettingData("getting homes failed "+error);
                                                }
                                            });
                                        }

                                        @Override
                                        public void onError(String code, String error) {
                                            Log.d("bootingOp","getting login t failed "+error);
                                            restartWhenErrorGettingData("getting login t failed "+error);
                                        }
                                    });
                                }
//                                Floor.getFloors(REQ,pDB, new GetFloorsCallback() {
//                                    @Override
//                                    public void onSuccess(List<Floor> floors) {
//                                        Log.d("bootingOp","floors done "+floors.size());
//
//                                        if (!pDB.isFloorsInserted()) {
//                                            PropertyDB.insertAllFloors(MyApp.Floors,pDB);
//                                        }
//                                        MyApp.controlDeviceMe.getMyRooms(ServerDevice,REQ,pDB, new GerRoomsCallback() {
//                                            @Override
//                                            public void onSuccess(List<Room> rooms) {
//                                                Log.d("bootingOp","rooms done "+rooms.size());
//
//                                                Room.sortRoomsByNumber(MyApp.ROOMS);
//                                                Room.setRoomsBuildingsAndFloors(MyApp.ROOMS,MyApp.Buildings,MyApp.Floors);
//                                                Room.setRoomsFireRooms(MyApp.ROOMS,database);
//                                                if (!pDB.isRoomsInserted()) {
//                                                    PropertyDB.insertAllRooms(MyApp.ROOMS,pDB);
//                                                }
//                                                Suite.getSuites(MyApp.My_PROJECT.url, REQ, new GetSuitesCallBack() {
//                                                    @Override
//                                                    public void onSuccess(List<Suite> suites) {
//                                                        Log.d("suites",suites.size()+"");
//                                                        MyApp.suites = suites;
//                                                        Suite.setSuitesBuildingsAndFloors(MyApp.suites,MyApp.Buildings,MyApp.Floors);
//                                                        Suite.setSuitesFireSuites(MyApp.suites,database);
//                                                        if (Tuya.getIsLoggedInBefore(storage)) {
//                                                            Log.d("bootingOp","tuya log in before");
//                                                            Tuya.getProjectHomes(MyApp.My_PROJECT,storage, new ITuyaGetHomeListCallback() {
//                                                                @Override
//                                                                public void onSuccess(List<HomeBean> homeBeans) {
//                                                                    Log.d("bootingOp","tuya project homes done "+homeBeans.size());
//                                                                    MyApp.PROJECT_HOMES = homeBeans;
//                                                                    if (Tuya.getHomesFromStorage(storage).isEmpty()) {
//                                                                        Tuya.saveHomesToStorage(storage,homeBeans);
//                                                                    }
//                                                                    Tuya.getDevicesNoTimersLocally(homeBeans,MyApp.ROOMS,MyApp.suites, new GetDevicesCallback() {
//                                                                        @Override
//                                                                        public void devices(List<CheckinDevice> devices) {
//                                                                            Log.d("bootingOp","tuya devices done "+devices.size());
//                                                                            for (Room r : MyApp.ROOMS) {
//                                                                                Log.d("switchesProb",r.RoomNumber+" "+r.switches.size());
//                                                                            }
//                                                                            Devices = devices;
//                                                                            Tuya.gettingInitialDevicesData(Devices,db, new getDeviceDataCallback() {
//                                                                                @Override
//                                                                                public void onSuccess() {
//                                                                                    Log.d("bootingOp","getting initial done");
//                                                                                    Log.d("devicesIds",Tuya.devicesIds.size()+" "+Devices.size());
//                                                                                    settingInitialDevicesData(Devices, new RequestCallback() {
//                                                                                        @Override
//                                                                                        public void onSuccess() {
//                                                                                            Log.d("bootingOp","setting initial done");
//                                                                                            setAllListeners(Rooms.actionsNow);
//                                                                                            //PROJECT_VARIABLES.setOnReservationExpirePowerOff(REQ,MyApp.ROOMS);
//                                                                                            Tuya.setDevicesListenersWatcher(Devices,setDevicesListenersCallback());
//                                                                                            Log.d("bootingOp","finish "+PROJECT_VARIABLES.CheckinModeTime);
//                                                                                            startForegroundService("service booting done");
//                                                                                        }
//
//                                                                                        @Override
//                                                                                        public void onFail(String error) {
//
//                                                                                        }
//                                                                                    });
//                                                                                }
//
//                                                                                @Override
//                                                                                public void onError(String error) {
//                                                                                    Log.d("bootingOp","getting devices data failed "+error);
//                                                                                    restartWhenErrorGettingData("getting devices data failed "+error);
//                                                                                }
//                                                                            });
//                                                                        }
//
//                                                                        @Override
//                                                                        public void onError(String error) {
//                                                                            Log.d("bootingOp","getting devices failed "+error);
//                                                                            restartWhenErrorGettingData("getting devices failed "+error);
//                                                                        }
//                                                                    });
//                                                                    Tuya.getScenesNoTimer(homeBeans, new GetHomeScenesCallback() {
//                                                                        @Override
//                                                                        public void onSuccess(List<SceneBean> scenes) {
//                                                                            for (SceneBean s : scenes) {
//                                                                                Log.d("getScenes",s.getName()+" "+s.isEnabled());
//                                                                            }
//                                                                            Log.d("getScenes",scenes.size()+"");
//                                                                            Room.setRoomsScenes(MyApp.ROOMS,scenes);
//                                                                        }
//
//                                                                        @Override
//                                                                        public void inFail(String error) {
//
//                                                                        }
//                                                                    });
//                                                                }
//
//                                                                @Override
//                                                                public void onError(String errorCode, String error) {
//                                                                    Log.d("bootingOp","getting homes failed "+error);
//                                                                    restartWhenErrorGettingData("getting homes failed "+error);
//                                                                }
//                                                            });
//                                                        }
//                                                        else {
//                                                            Log.d("bootingOp","tuya not log in before");
//                                                            Tuya.loginTuya(MyApp.My_PROJECT, new ILoginCallback() {
//                                                                @Override
//                                                                public void onSuccess(User user) {
//                                                                    Log.d("bootingOp","tuya login done");
//                                                                    MyApp.TuyaUser = user;
//                                                                    Tuya.getProjectHomes(MyApp.My_PROJECT,storage, new ITuyaGetHomeListCallback() {
//                                                                        @Override
//                                                                        public void onSuccess(List<HomeBean> homeBeans) {
//                                                                            Log.d("bootingOp","tuya project homes done "+homeBeans.size());
//                                                                            MyApp.PROJECT_HOMES = homeBeans;
//                                                                            if (Tuya.getHomesFromStorage(storage).isEmpty()) {
//                                                                                Tuya.saveHomesToStorage(storage,homeBeans);
//                                                                            }
//                                                                            Tuya.getDevicesNoTimers(homeBeans,MyApp.ROOMS,MyApp.suites, new GetDevicesCallback() {
//                                                                                @Override
//                                                                                public void devices(List<CheckinDevice> devices) {
//                                                                                    Log.d("bootingOp","tuya devices done "+devices.size());
//                                                                                    Devices = devices;
//                                                                                    Tuya.gettingInitialDevicesData(Devices,db, new getDeviceDataCallback() {
//                                                                                        @Override
//                                                                                        public void onSuccess() {
//                                                                                            Log.d("bootingOp","getting initial done");
//                                                                                            Log.d("devicesIds",Tuya.devicesIds.size()+" "+Devices.size());
//                                                                                            settingInitialDevicesData(Devices, new RequestCallback() {
//                                                                                                @Override
//                                                                                                public void onSuccess() {
//                                                                                                    Log.d("bootingOp","setting initial done");
//                                                                                                    setAllListeners(Rooms.actionsNow);
//                                                                                                    Tuya.setDevicesListenersWatcher(Devices,setDevicesListenersCallback());
//                                                                                                    Log.d("bootingOp","finish "+PROJECT_VARIABLES.CheckinModeTime);
//                                                                                                    startForegroundService("service booting done");
//                                                                                                }
//
//                                                                                                @Override
//                                                                                                public void onFail(String error) {
//
//                                                                                                }
//                                                                                            });
//                                                                                        }
//
//                                                                                        @Override
//                                                                                        public void onError(String error) {
//                                                                                            Log.d("bootingOp","getting devices data failed "+error);
//                                                                                            restartWhenErrorGettingData("getting devices data failed "+error);
//                                                                                        }
//                                                                                    });
//                                                                                }
//
//                                                                                @Override
//                                                                                public void onError(String error) {
//                                                                                    Log.d("bootingOp","getting devices failed "+error);
//                                                                                    restartWhenErrorGettingData("getting devices failed "+error);
//                                                                                }
//                                                                            });
//                                                                            Tuya.getScenesNoTimer(homeBeans, new GetHomeScenesCallback() {
//                                                                                @Override
//                                                                                public void onSuccess(List<SceneBean> scenes) {
//                                                                                    for (SceneBean s : scenes) {
//                                                                                        Log.d("getScenes",s.getName());
//                                                                                    }
//                                                                                    Log.d("getScenes",scenes.size()+"");
//                                                                                    Room.setRoomsScenes(MyApp.ROOMS,scenes);
//                                                                                }
//
//                                                                                @Override
//                                                                                public void inFail(String error) {
//
//                                                                                }
//                                                                            });
//                                                                        }
//
//                                                                        @Override
//                                                                        public void onError(String errorCode, String error) {
//                                                                            Log.d("bootingOp","getting homes failed "+error);
//                                                                            restartWhenErrorGettingData("getting homes failed "+error);
//                                                                        }
//                                                                    });
//                                                                }
//
//                                                                @Override
//                                                                public void onError(String code, String error) {
//                                                                    Log.d("bootingOp","getting login t failed "+error);
//                                                                    restartWhenErrorGettingData("getting login t failed "+error);
//                                                                }
//                                                            });
//                                                        }
//                                                    }
//
//                                                    @Override
//                                                    public void onError(String error) {
//                                                        Log.d("bootingOp","getting suites failed "+error);
//                                                        restartWhenErrorGettingData("getting suites failed "+error);
//                                                    }
//                                                });
//                                            }
//
//                                            @Override
//                                            public void onError(String error) {
//                                                Log.d("bootingOp","getting rooms failed "+error);
//                                                restartWhenErrorGettingData("getting rooms failed "+error);
//                                            }
//                                        });
//                                    }
//
//                                    @Override
//                                    public void onError(String error) {
//                                        Log.d("bootingOp","getting floors failed "+error);
//                                        restartWhenErrorGettingData("getting floors failed "+error);
//                                    }
//                                });
                            }

                            @Override
                            public void onError(String error) {
                                Log.d("bootingOp","project data error: "+error);
                                restartWhenErrorGettingData("getting buildings failed "+error);
                            }
                        });
                    }

                    @Override
                    public void onFail(String error) {
                        Log.d("bootingOp", "error "+error);
                    }
                });
            }

            @Override
            public void onFail(String error) {
                Log.d("bootingOp","getting variables failed "+error);
                restartWhenErrorGettingData("getting variables failed "+error);
            }
        });
    }

    void settingInitialDevicesData(List<CheckinDevice> devices,RequestCallback callback) {
        Room.resetDevicesControlNodes(MyApp.ROOMS);
        Suite.resetDevicesControlNodes(MyApp.suites);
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

    void setAllListeners(TextView actionsNow) {
        Log.d("bootingOp","setting listeners");
        Room.setRoomsDevicesListener(MyApp.ROOMS,actionsNow,CLEANUP_QUEUE,LAUNDRY_QUEUE,CHECKOUT_QUEUE);
        Room.setRoomsFireRoomsListener(MyApp.ROOMS);
        Room.setRoomsFireRoomsDevicesControlListener(MyApp.ROOMS);
        Suite.setSuitesFireSuitesListener(MyApp.suites);
        Suite.setSuitesDevicesListeners(MyApp.suites);
    }

    void stopListeners() {
        Log.d("reGetData" , "stop listeners");
        Room.stopAllRoomListeners(MyApp.ROOMS);
        Suite.stopSuitesDevicesListeners(MyApp.suites);
    }

    private void startForegroundService(String serviceText) {
        Log.d("ServiceLife", "Start foreground service.");
        // Create notification default intent.
        Intent intent = new Intent(this, Login.class);
        PendingIntent pendingIntent = PendingIntent.getActivity(this, reqCode, intent, PendingIntent.FLAG_IMMUTABLE);

        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.O) {
            if (channel == null) {
                channel = new NotificationChannel("N1", "ServiceNotification", NotificationManager.IMPORTANCE_HIGH);
                channel.setDescription("Service Notification Foreground");
                NotificationManager manager = getSystemService(NotificationManager.class);
                manager.createNotificationChannel(channel);
            }
        }

        // Create notification builder.
        NotificationCompat.Builder builder = new NotificationCompat.Builder(this,"N1");
        // Make notification show big text.
        NotificationCompat.BigTextStyle bigTextStyle = new NotificationCompat.BigTextStyle();
        bigTextStyle.setBigContentTitle("CHECKIN Service is On");
        bigTextStyle.bigText(serviceText);
        // Set big text style.
        builder.setStyle(bigTextStyle);
        builder.setWhen(System.currentTimeMillis());
        builder.setSmallIcon(R.mipmap.ic_launcher);
        Bitmap largeIconBitmap = BitmapFactory.decodeResource(getResources(), R.drawable.gateway);
        builder.setLargeIcon(largeIconBitmap);
        // Make the notification max priority.
        builder.setPriority(Notification.PRIORITY_MAX);
        // Make head-up notification.
        builder.setFullScreenIntent(pendingIntent, true);
        // Add Play button intent in notification.
        //Intent playIntent = new Intent(this, ServerService.class);
        //playIntent.setAction(ACTION_PLAY);
        //PendingIntent pendingPlayIntent = PendingIntent.getService(this, 0, playIntent, 0);
        //NotificationCompat.Action playAction = new NotificationCompat.Action(android.R.drawable.ic_media_play, "Play", pendingPlayIntent);
        //builder.addAction(playAction);
        // Add Pause button intent in notification.
        //Intent pauseIntent = new Intent(this, ServerService.class);
        //pauseIntent.setAction(ACTION_PAUSE);
        //PendingIntent pendingPrevIntent = PendingIntent.getService(this, 0, pauseIntent, 0);
        //NotificationCompat.Action prevAction = new NotificationCompat.Action(android.R.drawable.ic_media_pause, "Pause", pendingPrevIntent);
        //builder.addAction(prevAction);
        // Build the notification.
        Notification notification = builder.build();
        // Start foreground service.
        startForeground(1, notification);
    }

    public static void putAction(String serviceText,Service ser) {
        Log.d("ServiceLife", "Start foreground service.");
        // Create notification default intent.
        Intent intent = new Intent(ser, Login.class);
        PendingIntent pendingIntent = PendingIntent.getActivity(ser, reqCode, intent, PendingIntent.FLAG_IMMUTABLE);
        if (android.os.Build.VERSION.SDK_INT >= android.os.Build.VERSION_CODES.O) {
            if (channel == null) {
                channel = new NotificationChannel("N1", "ServiceNotification", NotificationManager.IMPORTANCE_HIGH);
                channel.setDescription("Service Notification Foreground");
                NotificationManager manager = ser.getSystemService(NotificationManager.class);
                manager.createNotificationChannel(channel);
            }
        }
        NotificationCompat.Builder builder = new NotificationCompat.Builder(ser,"N1");

        Calendar ca = Calendar.getInstance();
        String dateTime = ca.get(Calendar.YEAR)+"-"+ca.get(Calendar.MONTH)+"-"+ca.get(Calendar.DAY_OF_MONTH)+" "+ca.get(Calendar.HOUR_OF_DAY)+":"+ca.get(Calendar.MINUTE);

        // Make notification show big text.
        NotificationCompat.BigTextStyle bigTextStyle = new NotificationCompat.BigTextStyle();
        bigTextStyle.setBigContentTitle("CHECKIN Service is On");
        bigTextStyle.bigText(serviceText+" "+dateTime);
        // Set big text style.
        builder.setStyle(bigTextStyle);
        builder.setWhen(System.currentTimeMillis());
        builder.setSmallIcon(R.mipmap.ic_launcher);
        Bitmap largeIconBitmap = BitmapFactory.decodeResource(ser.getResources(), R.drawable.gateway);
        builder.setLargeIcon(largeIconBitmap);
        // Make the notification max priority.
        builder.setPriority(Notification.PRIORITY_MAX);
        // Make head-up notification.
        builder.setFullScreenIntent(pendingIntent, true);
        Notification notification = builder.build();
        // Start foreground service.
        ser.startForeground(1, notification);
    }

    private void stopForegroundService() {
        stopForeground(true);
        ser.stopSelf();
    }

    // The heartbeat: every minute (and at once when the start begins) the time of the database server is written in ServerDevices/<this device>/working;
    // the reception shows the device as stopped when it is older than two minutes. listenersWorking says that the devices of the rooms are connected (the boot finished).
    public static volatile long lastHeartbeat = 0;
    private boolean heartbeatStarted = false;
    private boolean booted = false;
    private ListenersCanary canary;
    private DevicesListenerWatcherCallback watcherCallback;

    public boolean isBooted() {
        return booted;
    }
    private final Runnable heartbeatTick = new Runnable() {
        @Override
        public void run() {
            try {
                lastHeartbeat = System.currentTimeMillis();
                com.ratco.checkin.Classes.Health.total = allDevices.size();
                com.ratco.checkin.Classes.Health.online = Tuya.onlineCount(allDevices);
                StringBuilder offline = new StringBuilder();
                for (CheckinDevice cd : allDevices) {
                    if (!cd.device.getIsOnline()) {
                        offline.append(offline.length() > 0 ? ", " : "").append(cd.device.getName());
                    }
                }
                com.ratco.checkin.Classes.Health.offlineNames = offline.toString();
                java.util.Map<String, Object> beat = new java.util.HashMap<>();
                beat.put("working", com.google.firebase.database.ServerValue.TIMESTAMP);
                beat.put("listenersWorking", booted && Tuya.ListenersWorking ? 1 : 0);
                ServerDevice.updateChildren(beat);
                Log.d(Logs.Running_Tag, "heartbeat");
            } catch (Exception e) {
                Log.d(Logs.Running_Tag, "heartbeat failed " + e.getMessage());
            }
            retryHandler.postDelayed(this, 60 * 1000L);
        }
    };

    void startHeartbeat() {
        if (heartbeatStarted) {
            return;
        }
        heartbeatStarted = true;
        retryHandler.post(heartbeatTick);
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
            FirebaseTokenRegister = Volley.newRequestQueue(ser) ;
        }
        FirebaseTokenRegister.add(re);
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
        }, 0,1000*60*60*24);
    }

    DevicesListenerWatcherCallback setDevicesListenersCallback() {
        return watcherCallback = new DevicesListenerWatcherCallback() {
            // No event came for a long time. The cheapest cure comes first and the next one only when the events do not come back:
            //   1. the listeners are registered again   2. the smart home login is renewed and the listeners registered again   3. the app is started again (at most once in 15 minutes)
            @Override
            public void onListenersStop() {
                recoveryStep++;
                noteRecovery();
                long minutes = (System.currentTimeMillis() - Tuya.LastListenersActionTime) / 60000;
                boolean network = isNetworkUp();
                com.ratco.checkin.Classes.EventLog.system("The devices stopped sending events: no event for " + minutes + " min, " + Tuya.onlineCount(allDevices) + " of " + allDevices.size() + " devices online, network " + (network ? "up" : "down") + ", recovery step " + recoveryStep);
                if(Tuya.ListenersWorking) {
                    startForegroundService("devices listeners stop");
                }
                Tuya.ListenersWorking = false;
                PROJECT_VARIABLES.setDevicesListenersWorking(0);
                PROJECT_VARIABLES.addServerStop();
                if (!network) {
                    // without the network nothing can be cured: it waits for it
                    recoveryStep = 0;
                    writeProblem("There is no network: the devices cannot send events");
                    Tuya.setDevicesListenersNotWorking(allDevices, this);
                    return;
                }
                if (recoveryStep == 1) {
                    retryHandler.post(() -> reregisterListeners("step 1"));
                    Tuya.setDevicesListenersNotWorking(allDevices, this);
                }
                else if (recoveryStep == 2) {
                    retryHandler.post(() -> renewSmartLogin(() -> reregisterListeners("step 2")));
                    Tuya.setDevicesListenersNotWorking(allDevices, this);
                }
                else {
                    restartTheApp();
                    Tuya.setDevicesListenersNotWorking(allDevices, this);
                }
            }

            @Override
            public void onListenersWork() {
                if (recoveryStep > 0) {
                    com.ratco.checkin.Classes.EventLog.system("The devices send events again (recovered at step " + recoveryStep + ")");
                    recoveryStep = 0;
                    clearProblem();
                }
                if(!Tuya.ListenersWorking) {
                    startForegroundService("devices listeners working");
                }
                Tuya.ListenersWorking = true;
                PROJECT_VARIABLES.setDevicesListenersWorking(1);
                PROJECT_VARIABLES.addServerStart();
                Tuya.setDevicesListenersWorking(allDevices,this);
            }
        };
    }

    private android.net.wifi.WifiManager.WifiLock wifiLock;

    // the Wi-Fi is not put to sleep while the service works (the device is on the mains: this costs nothing)
    private void holdWifi() {
        try {
            android.net.wifi.WifiManager wm = (android.net.wifi.WifiManager) getApplicationContext().getSystemService(Context.WIFI_SERVICE);
            wifiLock = wm.createWifiLock(android.os.Build.VERSION.SDK_INT >= 29 ? android.net.wifi.WifiManager.WIFI_MODE_FULL_LOW_LATENCY : android.net.wifi.WifiManager.WIFI_MODE_FULL_HIGH_PERF, "checkin:wifi");
            wifiLock.setReferenceCounted(false);
            wifiLock.acquire();
        } catch (Exception e) {
            Log.d("bootingOp", "wifi lock failed " + e.getMessage());
        }
    }

    private int recoveryStep = 0;
    private boolean reloginRunning = false;
    private boolean problemShown = false;
    private android.net.ConnectivityManager.NetworkCallback networkCallback;

    private boolean isNetworkUp() {
        try {
            android.net.ConnectivityManager cm = (android.net.ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
            android.net.NetworkCapabilities c = cm.getNetworkCapabilities(cm.getActiveNetwork());
            return c != null && c.hasCapability(android.net.NetworkCapabilities.NET_CAPABILITY_INTERNET) && c.hasCapability(android.net.NetworkCapabilities.NET_CAPABILITY_VALIDATED);
        } catch (Exception e) {
            return true;
        }
    }

    // the changes of the network are written in the log (the loss of the connection of the devices is often a loss of the network)
    private void watchNetwork() {
        try {
            android.net.ConnectivityManager cm = (android.net.ConnectivityManager) getSystemService(Context.CONNECTIVITY_SERVICE);
            networkCallback = new android.net.ConnectivityManager.NetworkCallback() {
                private String last = "";

                @Override
                public void onCapabilitiesChanged(@androidx.annotation.NonNull android.net.Network network, @androidx.annotation.NonNull android.net.NetworkCapabilities c) {
                    String kind = c.hasTransport(android.net.NetworkCapabilities.TRANSPORT_WIFI) ? "Wi-Fi" : (c.hasTransport(android.net.NetworkCapabilities.TRANSPORT_CELLULAR) ? "mobile data" : (c.hasTransport(android.net.NetworkCapabilities.TRANSPORT_ETHERNET) ? "Ethernet" : "other"));
                    String state = kind + (c.hasCapability(android.net.NetworkCapabilities.NET_CAPABILITY_VALIDATED) ? ", internet works" : ", NO internet");
                    if (!state.equals(last)) {
                        last = state;
                        com.ratco.checkin.Classes.EventLog.system("Network: " + state);
                    }
                }

                @Override
                public void onLost(@androidx.annotation.NonNull android.net.Network network) {
                    last = "";
                    com.ratco.checkin.Classes.EventLog.system("Network: lost");
                }
            };
            cm.registerDefaultNetworkCallback(networkCallback);
        } catch (Exception e) {
            Log.d("bootingOp", "network watch failed " + e.getMessage());
        }
    }

    // the session of the smart home account ended (or another login took it): the account is taken from the server again and the login is renewed
    private void watchSmartLogin() {
        try {
            com.thingclips.smart.home.sdk.ThingHomeSdk.setOnNeedLoginListener(new INeedLoginListener() {
                @Override
                public void onNeedLogin(Context context) {
                    com.ratco.checkin.Classes.EventLog.system("The smart home asked for a new login (the session ended)");
                    retryHandler.post(() -> renewSmartLogin(() -> reregisterListeners("new login")));
                }
            });
        } catch (Exception e) {
            Log.d("bootingOp", "need login listener failed " + e.getMessage());
        }
    }

    void renewSmartLogin(Runnable then) {
        if (reloginRunning || MyApp.My_PROJECT == null) {
            return;
        }
        reloginRunning = true;
        com.ratco.checkin.Api.DeviceSession.loadSmartAccount(new RequestCallback() {
            @Override
            public void onSuccess() {
                Tuya.loginTuya(MyApp.My_PROJECT, new com.thingclips.smart.android.user.api.ILoginCallback() {
                    @Override
                    public void onSuccess(com.thingclips.smart.android.user.bean.User user) {
                        MyApp.TuyaUser = user;
                        Tuya.getProjectHomes(MyApp.My_PROJECT, new IThingGetHomeListCallback() {
                            @Override
                            public void onSuccess(List<com.thingclips.smart.home.sdk.bean.HomeBean> homeBeans) {
                                MyApp.PROJECT_HOMES = homeBeans;
                                reloginRunning = false;
                                com.ratco.checkin.Classes.EventLog.system("The smart home login was renewed");
                                then.run();
                            }

                            @Override
                            public void onError(String errorCode, String error) {
                                reloginRunning = false;
                                com.ratco.checkin.Classes.EventLog.system("Renewing the login: the homes could not be read: " + error);
                                then.run();
                            }
                        });
                    }

                    @Override
                    public void onError(String code, String error) {
                        reloginRunning = false;
                        com.ratco.checkin.Classes.EventLog.system("Renewing the login failed: " + error);
                        writeProblem("The smart home login failed: " + error);
                        then.run();
                    }
                });
            }

            @Override
            public void onFail(String error) {
                reloginRunning = false;
                com.ratco.checkin.Classes.EventLog.system("The smart home account could not be taken from the server: " + error);
                then.run();
            }
        });
    }

    // the listeners of all the rooms are taken off and put again; the next check counts from now
    void reregisterListeners(String why) {
        com.ratco.checkin.Classes.EventLog.system("Registering the device listeners again (" + why + ")");
        try {
            Room.stopAllRoomListeners(MyApp.ROOMS);
            Suite.stopSuitesDevicesListeners(MyApp.suites);
            setAllListeners(Rooms.actionsNow);
            Tuya.LastListenersActionTime = System.currentTimeMillis();
        } catch (Exception e) {
            com.ratco.checkin.Classes.EventLog.system("Registering the listeners failed: " + e.getMessage());
        }
    }

    // ------------------------------------------------------------------ the restart in the night, only when it is needed
    // Every night after 04:00 the state of the app is looked at; the app is restarted only when something says that it needs it (and in any case after a week).
    private static final String[] NO_REASON = new String[0];

    private void startNightlyCheck() {
        retryHandler.postDelayed(new Runnable() {
            @Override
            public void run() {
                try {
                    nightlyTick();
                } catch (Exception e) {
                    Log.d("nightly", String.valueOf(e.getMessage()));
                }
                retryHandler.postDelayed(this, 60 * 1000L);
            }
        }, 60 * 1000L);
    }

    private void noteRecovery() {
        android.content.SharedPreferences p = getSharedPreferences("watchdog", Context.MODE_PRIVATE);
        long now = System.currentTimeMillis();
        StringBuilder keep = new StringBuilder();
        for (String t : p.getString("recoveries", "").split(",")) {
            if (!t.isEmpty() && now - Long.parseLong(t) < 24L * 60 * 60 * 1000) {
                keep.append(t).append(',');
            }
        }
        p.edit().putString("recoveries", keep.append(now).toString()).apply();
    }

    private int recoveriesToday() {
        android.content.SharedPreferences p = getSharedPreferences("watchdog", Context.MODE_PRIVATE);
        long now = System.currentTimeMillis();
        int n = 0;
        for (String t : p.getString("recoveries", "").split(",")) {
            if (!t.isEmpty() && now - Long.parseLong(t) < 24L * 60 * 60 * 1000) {
                n++;
            }
        }
        return n;
    }

    private boolean scenarioBusy() {
        if (MyApp.ROOMS != null) {
            for (Room r : new ArrayList<>(MyApp.ROOMS)) {
                if (r.isScenarioBusy()) {
                    return true;
                }
            }
        }
        return false;
    }

    private void nightlyTick() {
        Calendar c = Calendar.getInstance(Locale.getDefault());
        int hour = c.get(Calendar.HOUR_OF_DAY);
        if (hour < 4 || hour >= 6) {
            return;
        }
        android.content.SharedPreferences p = getSharedPreferences("watchdog", Context.MODE_PRIVATE);
        String today = c.get(Calendar.YEAR) + "-" + c.get(Calendar.DAY_OF_YEAR);
        if (today.equals(p.getString("nightChecked", ""))) {
            return;
        }
        // a scenario that waits for its time is not cut: the check is made a few minutes later
        if (scenarioBusy()) {
            return;
        }
        p.edit().putString("nightChecked", today).apply();
        long uptimeMs = android.os.SystemClock.elapsedRealtime() - Process.getStartElapsedRealtime();
        double hours = uptimeMs / 3600000.0;
        Runtime rt = Runtime.getRuntime();
        double memory = (rt.totalMemory() - rt.freeMemory()) * 100.0 / rt.maxMemory();
        int threads = Thread.getAllStackTraces().size();
        int recoveries = recoveriesToday();
        long canaryFailed = com.ratco.checkin.Classes.Health.canaryFailedAt;
        boolean canaryBad = canaryFailed > 0 && System.currentTimeMillis() - canaryFailed < 24L * 60 * 60 * 1000;
        List<String> reasons = new ArrayList<>();
        if (hours >= 24) {
            if (memory > 75) {
                reasons.add("memory " + Math.round(memory) + "%");
            }
            if (threads > 300) {
                reasons.add(threads + " threads");
            }
            if (recoveries > 2) {
                reasons.add(recoveries + " recoveries of the devices in a day");
            }
            if (canaryBad) {
                reasons.add("the test of the events failed in the last day");
            }
        }
        if (hours >= 7 * 24) {
            reasons.add("a week of work");
        }
        String state = "uptime " + Math.round(hours) + " h, memory " + Math.round(memory) + "%, " + threads + " threads, " + recoveries + " recoveries today";
        if (reasons.isEmpty()) {
            com.ratco.checkin.Classes.EventLog.system("Night check: nothing to restart (" + state + ")");
            return;
        }
        com.ratco.checkin.Classes.EventLog.system("Night check: the app is restarted because of " + String.join(", ", reasons) + " (" + state + ")");
        retryHandler.postDelayed(this::launchAndKill, 3000);
    }

    // what the reception can ask of this device
    String runRemoteCommand(String type) {
        switch (type) {
            case "restart_app":
                retryHandler.postDelayed(this::launchAndKill, 2500);
                return "the app restarts in a moment";
            case "reload_devices": {
                Intent i = new Intent(this, ServerService.class);
                i.setAction("reGetDevicesDataFromFirebase");
                startService(i);
                return "the devices are loaded again";
            }
            case "reregister_listeners":
                retryHandler.post(() -> reregisterListeners("remote command"));
                return "the listeners are registered again";
            case "renew_login":
                retryHandler.post(() -> renewSmartLogin(() -> reregisterListeners("remote command: new login")));
                return "the smart home login is renewed";
            case "run_test":
                return canary == null ? "the test is not ready yet (the start did not finish)" : canary.runNow();
            default:
                return "unknown command";
        }
    }

    void launchAndKill() {
        Intent i = getPackageManager().getLaunchIntentForPackage(getPackageName());
        if (i != null) {
            i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        }
        startActivity(i);
        Process.killProcess(Process.myPid());
    }

    // the last cure: the app is started again, never more than once in 15 minutes (a cause that stays would make a loop of restarts)
    void restartTheApp() {
        android.content.SharedPreferences p = getSharedPreferences("watchdog", Context.MODE_PRIVATE);
        long last = p.getLong("lastRestart", 0);
        long now = System.currentTimeMillis();
        if (now - last < 15 * 60 * 1000L) {
            recoveryStep = 2;
            com.ratco.checkin.Classes.EventLog.system("Restart skipped: the app was restarted " + ((now - last) / 60000) + " min ago and the devices are still silent");
            writeProblem("The devices send no events and a restart did not help: check the smart home account and the network");
            return;
        }
        p.edit().putLong("lastRestart", now).apply();
        com.ratco.checkin.Classes.EventLog.system("The devices send no events after the cures: the app is restarted");
        Intent i = getPackageManager().getLaunchIntentForPackage(getPackageName());
        if (i != null) {
            i.addFlags(Intent.FLAG_ACTIVITY_NEW_TASK);
        }
        startActivity(i);
        Process.killProcess(Process.myPid());
    }

    // what the reception reads (ServerDevices/<this device>/lastError)
    void writeProblem(String message) {
        try {
            java.util.Map<String, Object> row = new java.util.HashMap<>();
            row.put("message", message);
            row.put("time", System.currentTimeMillis());
            row.put("attempt", 0);
            ServerDevice.child("lastError").setValue(row);
            problemShown = true;
        } catch (Exception e) {
            Log.d("bootingOp", String.valueOf(e.getMessage()));
        }
    }

    void clearProblem() {
        if (problemShown) {
            problemShown = false;
            try {
                ServerDevice.child("lastError").removeValue();
            } catch (Exception e) {
                Log.d("bootingOp", String.valueOf(e.getMessage()));
            }
        }
    }

    // The start failed (no internet, the smart home account, the cloud...): it is tried again with longer waits (5, 15, 30, 60 seconds, then every 5 minutes),
    // and the reason is written where the reception can read it (ServerDevices/<this device>/lastError). It never gives up: when the internet is back the start succeeds alone.
    private int startAttempts = 0;
    private boolean retryPending = false;
    private final Handler retryHandler = new Handler(Looper.getMainLooper());

    void restartWhenErrorGettingData(String error) {
        startForegroundService(error);
        reportStartError(error);
        if (retryPending) {
            return;
        }
        retryPending = true;
        long[] waits = {5000, 15000, 30000, 60000};
        long wait = startAttempts < waits.length ? waits[startAttempts] : 5 * 60 * 1000L;
        startAttempts++;
        retryHandler.postDelayed(() -> {
            retryPending = false;
            startForegroundService("service started");
            gettingAndPreparingData();
        }, wait);
    }

    void reportStartError(String error) {
        String message = error;
        if (MyApp.My_PROJECT != null && (MyApp.My_PROJECT.TuyaUser == null || MyApp.My_PROJECT.TuyaUser.isEmpty())) {
            message = "the smart home (Tuya) account of this hotel is not set up; " + error;
        }
        Log.d("bootingOp", "start failed (attempt " + startAttempts + "): " + message);
        com.ratco.checkin.Classes.EventLog.system("Start failed (attempt " + (startAttempts + 1) + "): " + message);
        try {
            java.util.Map<String, Object> row = new java.util.HashMap<>();
            row.put("message", message);
            row.put("time", System.currentTimeMillis());
            row.put("attempt", startAttempts + 1);
            ServerDevice.child("lastError").setValue(row);
        } catch (Exception e) {
            Log.d("bootingOp", String.valueOf(e.getMessage()));
        }
    }

    void bootDone() {
        startAttempts = 0;
        booted = true;
        com.ratco.checkin.Classes.Health.booted = true;
        com.ratco.checkin.Classes.EventLog.system("Start finished: the devices of the rooms are connected");
        if (canary == null) {
            // the test of the events: two failures in a row start the cures of the watcher at once
            canary = new ListenersCanary(this, reason -> {
                com.ratco.checkin.Classes.EventLog.system("The test of the events failed: " + reason);
                if (watcherCallback != null) {
                    retryHandler.post(() -> watcherCallback.onListenersStop());
                }
            });
            canary.start();
        }
        checkWorkingReceiver.arm(this);
        try {
            ServerDevice.child("lastError").removeValue();
        } catch (Exception e) {
            Log.d("bootingOp", String.valueOf(e.getMessage()));
        }
    }

    public boolean trimCache(Context context) {
        try {
            File dir = context.getCacheDir();
            deleteDir(dir);
            return true;
        } catch (Exception e) {
            new MessageDialog(e.getMessage(),"error",context);
            return false;
        }
    }

    public boolean deleteDir(File dir) {
        if (dir != null && dir.isDirectory()) {
            String[] children = dir.list();
            if (children != null) {
                for (String child : children) {
                    boolean success = deleteDir(new File(dir, child));
                    if (!success) {
                        return false;
                    }
                }
            }
            return dir.delete();
        }
        else {
            return false;
        }
    }

    void getMoodsForManagement() {
        ValueEventListener vel = fireBaseDB.getMoodsForManagementsReference().addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    for (DataSnapshot dss : snapshot.getChildren()) {
                        String id = null;
                        String name = null;
                        int matchType = 0;
                        int operation = 0;
                        String homeId = null;
                        String roomNumber = null;
                        boolean isEnabled = false;
                        List<MoodCondition> conditions = new ArrayList<>();
                        List<MoodAction> actions = new ArrayList<>();
                        for (DataSnapshot dssS : dss.getChildren()) {
                            if (dssS.getKey() != null) {
                                if (dssS.getKey().equals("conditions")) {
                                    for (DataSnapshot dddss : dssS.getChildren()) {
                                        MoodCondition mc = null;
                                        int number = 0;
                                        String deviceId = null;
                                        String deviceName = null;
                                        int dp = 0;
                                        String dpStatus = null;
                                        String dpType = null;
                                        String loops = null;
                                        String time = null;
                                        String timeZoneId = null;
                                        String type = null;
                                        for (DataSnapshot dddsss : dddss.getChildren()) {
                                            if (dddsss.getKey() != null) {
                                                if (dddsss.getKey().equals("number")) {
                                                    if (dddsss.getValue() != null) {
                                                        number = Integer.parseInt(Objects.requireNonNull(dddsss.getValue()).toString());
                                                    }
                                                }
                                                if (dddsss.getKey().equals("deviceId")) {
                                                    if (dddsss.getValue() != null) {
                                                        deviceId = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("deviceName")) {
                                                    if (dddsss.getValue() != null) {
                                                        deviceName = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("dp") && dddsss.getValue() != null && !dddsss.getValue().toString().isEmpty()) {
                                                    if (dddsss.getValue() != null) {
                                                        dp = Integer.parseInt(dddsss.getValue().toString());
                                                    }
                                                }
                                                if (dddsss.getKey().equals("dpStatus")) {
                                                    if (dddsss.getValue() != null) {
                                                        dpStatus = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("dpType")) {
                                                    if (dddsss.getValue() != null) {
                                                        dpType = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("loops")) {
                                                    if (dddsss.getValue() != null) {
                                                        loops = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("time")) {
                                                    if (dddsss.getValue() != null) {
                                                        time = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("timeZoneId")) {
                                                    if (dddsss.getValue() != null) {
                                                        timeZoneId = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("type")) {
                                                    if (dddsss.getValue() != null) {
                                                        type = dddsss.getValue().toString();
                                                    }
                                                }
                                            }
                                        }
                                        if (deviceName != null && !deviceName.isEmpty()) {
                                            mc = new MoodCondition(number, type, deviceName, deviceId, dpType, dp,dpStatus);
                                        }
                                        if (loops != null && !loops.isEmpty()) {
                                            mc = new MoodCondition(number, type, loops, time, timeZoneId);
                                        }
                                        if (mc != null) {
                                            Log.d("moodsForM", "condition " + mc.number + " : " + mc.type);
                                            conditions.add(mc);
                                        }
                                    }
                                }
                                if (dssS.getKey().equals("actions")) {
                                    for (DataSnapshot dddss : dssS.getChildren()) {
                                        MoodAction ma = null;
                                        int number = 0;
                                        String deviceId = null;
                                        String deviceName = null;
                                        int dp = 0;
                                        Object value = null;

                                        for (DataSnapshot dddsss : dddss.getChildren()) {
                                            if (dddsss.getKey() != null) {
                                                if (dddsss.getKey().equals("number")) {
                                                    number = Integer.parseInt(Objects.requireNonNull(dddsss.getValue()).toString());
                                                }
                                                if (dddsss.getKey().equals("deviceId")) {
                                                    if (dddsss.getValue() != null) {
                                                        deviceId = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("deviceName")) {
                                                    if (dddsss.getValue() != null) {
                                                        deviceName = dddsss.getValue().toString();
                                                    }
                                                }
                                                if (dddsss.getKey().equals("dp") && dddsss.getValue() != null && !dddsss.getValue().toString().isEmpty()) {
                                                    dp = Integer.parseInt(dddsss.getValue().toString());
                                                }
                                                if (dddsss.getKey().equals("value")) {
                                                    value = dddsss.getValue();
                                                }
                                            }
                                        }
                                        if (deviceName != null && !deviceName.isEmpty()) {
                                            ma = new MoodAction(number, deviceName, deviceId, dp, value);
                                        }
                                        if (ma != null) {
                                            Log.d("moodsForM", "action " + ma.number + " : " + ma.deviceName);
                                            actions.add(ma);
                                        }
                                    }
                                }
                                if (dssS.getKey().equals("id")) {
                                    if (dssS.getValue() != null) {
                                        id = dssS.getValue().toString();
                                    }
                                }
                                if (dssS.getKey().equals("name")) {
                                    if (dssS.getValue() != null) {
                                        name = dssS.getValue().toString();
                                    }
                                }
                                if (dssS.getKey().equals("matchType")) {
                                    if (dssS.getValue() != null) {
                                        matchType = Integer.parseInt(dssS.getValue().toString());
                                    }
                                }
                                if (dssS.getKey().equals("operation")) {
                                    if (dssS.getValue() != null) {
                                        operation = Integer.parseInt(dssS.getValue().toString());
                                    }
                                }
                                if (dssS.getKey().equals("homeId")) {
                                    if (dssS.getValue() != null) {
                                        homeId = dssS.getValue().toString();
                                    }
                                }
                                if (dssS.getKey().equals("roomNumber")) {
                                    if (dssS.getValue() != null) {
                                        roomNumber = dssS.getValue().toString();
                                    }
                                }
                                if (dssS.getKey().equals("isEnabled")) {
                                    if (dssS.getValue() != null) {
                                        isEnabled = Boolean.parseBoolean(dssS.getValue().toString());
                                    }
                                }
                            }
                        }
                        MoodUnderOperation muo = new MoodUnderOperation(id,name,matchType,operation,homeId,roomNumber,isEnabled,conditions,actions);
                        if (moodWorking) {
                            if (!muo.checkIsMoodAvailableInList(tempMoodsUnderOperations) && !muo.checkIsMoodAvailableInList(moodsUnderOperations)) {
                                tempMoodsUnderOperations.add(muo);
                            }
                        }
                        else {
                            if (!muo.checkIsMoodAvailableInList(moodsUnderOperations)) {
                                moodsUnderOperations.add(muo);
                            }
                        }
                        Log.d("moodsForM" , "----------------------------" );
                    }
                    Log.d("moodsForM" , moodsUnderOperations.size()+"" );
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }
    void checkMoodsForManagement() {
        Timer t = new Timer();
        t.schedule(new TimerTask() {
            @Override
            public void run() {
                Log.d("moodsManager","timer started.. working: "+moodWorking);
                if (!moodWorking) {
                    workOnMoods();
                }
                checkMoodsForManagement();
            }
        },5000);
    }
    void workOnMoods() {
        Log.d("moodsManager","start working: "+moodsUnderOperations.size());
        if (!moodsUnderOperations.isEmpty()) {
            int lastIndex = moodsUnderOperations.size()-1;
            moodWorking = true;
            for (int i = 0; i < moodsUnderOperations.size(); i++) {
                Timer t = new Timer();
                int finalI = i;
                MoodUnderOperation m = moodsUnderOperations.get(i);
                //Log.d("moodsManager","mood: "+m.name +" index: "+finalI);
                t.schedule(new TimerTask() {
                    @Override
                    public void run() {
                        MoodUnderOperation.performOperation(fireBaseDB, m, new MoodOperationPerformCallback() {
                            @Override
                            public void onSuccess() {
                                Log.d("moodsManager","mood done: "+m.name +" index: "+finalI+" moods count: "+moodsUnderOperations.size());
                                if (finalI == lastIndex) {
                                    // finish
                                    moodWorking = false;
                                    if (!tempMoodsUnderOperations.isEmpty()) {
                                        moodsUnderOperations.addAll(tempMoodsUnderOperations);
                                        tempMoodsUnderOperations.clear();
                                    }
//                                    if (!gettingScenes) {
//                                        gettingScenes = true;
//                                        Tuya.getScenesNoTimer(MyApp.PROJECT_HOMES, new GetHomeScenesCallback() {
//                                            @Override
//                                            public void onSuccess(List<NormalScene> scenes) {
//                                                MyApp.scenes = scenes;
//                                                gettingScenes = false;
//                                            }
//
//                                            @Override
//                                            public void inFail(String error) {
//                                                gettingScenes = false;
//                                            }
//                                        });
//                                    }
                                            Log.d("moodsManager", "all finish");
                                    Log.d("moodsManager","____________________________________");
                                }
                                moodsUnderOperations.remove(m);
                            }

                            @Override
                            public void onError(String error) {
                                Log.d("moodsManager", "error "+error);
                                if (finalI == lastIndex) {
                                    // finish
                                    moodWorking = false;
                                    if (!tempMoodsUnderOperations.isEmpty()) {
                                        moodsUnderOperations.addAll(tempMoodsUnderOperations);
                                        tempMoodsUnderOperations.clear();
                                    }
//                                    if (!gettingScenes) {
//                                        gettingScenes = true;
//                                        Tuya.getScenesNoTimer(MyApp.PROJECT_HOMES, new GetHomeScenesCallback() {
//                                            @Override
//                                            public void onSuccess(List<NormalScene> scenes) {
//                                                MyApp.scenes = scenes;
//                                                gettingScenes = false;
//                                            }
//
//                                            @Override
//                                            public void inFail(String error) {
//                                                gettingScenes = false;
//                                            }
//                                        });
//                                    }
                                    Log.d("moodsManager","all finish");
                                    Log.d("moodsManager","____________________________________");
                                }
                                moodsUnderOperations.remove(m);
                            }
                        });
                    }
                },(i+1)*2000L);
            }
        }
    }

}
