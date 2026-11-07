package com.ratco.checkin.Classes;

import android.app.Activity;
import android.util.Log;

import androidx.annotation.Nullable;

import com.ratco.checkin.Classes.DBs.DevicesDataDB;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Dialogs.ProgressDialog;
import com.ratco.checkin.Interfaces.DevicesListenerWatcherCallback;
import com.ratco.checkin.Interfaces.GetDevicesCallback;
import com.ratco.checkin.Interfaces.GetHomeDevicesCallback;
import com.ratco.checkin.Interfaces.GetHomeScenesCallback;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.getDeviceDataCallback;
import com.ratco.checkin.MyApp;
import com.thingclips.smart.android.user.api.ILoginCallback;
import com.thingclips.smart.android.user.bean.User;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.callback.IThingGetHomeListCallback;
import com.thingclips.smart.home.sdk.callback.IThingHomeResultCallback;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.scene.api.IResultCallback;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import com.thingclips.smart.scene.model.edit.PreCondition;
import com.thingclips.smart.scene.model.edit.PreConditionExpr;
import com.thingclips.smart.sdk.bean.DeviceBean;

import java.util.ArrayList;
import java.util.Arrays;
import java.util.Calendar;
import java.util.Collections;
import java.util.HashMap;
import java.util.LinkedHashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.TimeZone;
import java.util.Timer;
import java.util.TimerTask;

public class Tuya {

    static String CountryCode = "966";
    static User User;
    public static List<String> devicesIds = new ArrayList<>();
    public static boolean ListenersWorking = true;
    public static long ListenersWaitingTimeWorking = 100 * 60 * 1000;
    public static long ListenersWaitingTimeNotWorking = 50 * 60 * 1000;
    public static long LastListenersActionTime = 0;
    public static Timer ListenersTimerWorking;
    static int stopsCounter;

    public Tuya(String countryCode) {
        CountryCode = countryCode;
    }

    public static void loginTuya(PROJECT project, ILoginCallback result) {
        ThingHomeSdk.getUserInstance().loginWithEmail(CountryCode, project.TuyaUser, project.TuyaPassword, new ILoginCallback() {
            @Override
            public void onSuccess(User user) {
                User = user;
                result.onSuccess(user);
            }

            @Override
            public void onError(String code, String error) {
                result.onError(code,error);
            }
        });
    }

    public static boolean getIsLoggedInBefore(LocalDataStore storage) {
        return !Tuya.getHomesFromStorage(storage).isEmpty();
    }

    public static void getProjectHomesLocally(LocalDataStore storage, IThingGetHomeListCallback result) {
        if (!Tuya.getHomesFromStorage(storage).isEmpty()) {
            Log.d("bootingOp","homes locally");
            result.onSuccess(getHomesFromStorage(storage));
        }
    }
    public static void getProjectHomes(PROJECT project,IThingGetHomeListCallback result) {
        Log.d("bootingOp","homes internet");
        ThingHomeSdk.getHomeManagerInstance().queryHomeList(new IThingGetHomeListCallback() {
            @Override
            public void onSuccess(List<HomeBean> homeBeans) {
                List<HomeBean> homes = new ArrayList<>();
                if (project.projectName.equals("apiTest")) {
                    for (HomeBean hb : homeBeans) {
                        if (hb.getName().contains("Test")) {
                            homes.add(hb);
                        }
                    }
                }
                else {
                    for (HomeBean hb : homeBeans) {
                        if (hb.getName().contains(project.projectName)) {
                            homes.add(hb);
                        }
                    }
                }
                result.onSuccess(homes);
            }

            @Override
            public void onError(String errorCode, String error) {
                result.onError(errorCode,error);
            }
        });
    }

    public static void getDevices(List<HomeBean> homeBeans, List<Room> rooms,List<Suite> suites, GetDevicesCallback callback) {
        List<CheckinDevice> Devices = new ArrayList<>();
        final int[] counter = {0};
        Log.d("getDevicesRun","homes "+homeBeans.size());
        for (int i = 0; i < homeBeans.size();i++) {
            HomeBean h = homeBeans.get(i);
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeDetail(new IThingHomeResultCallback() {
                        @Override
                        public void onSuccess(HomeBean bean) {
                            counter[0]++;
                            Log.d("getDevicesRun","_______________________________________");
                            Log.d("getDevicesRun","home "+counter[0]+" "+bean.getName()+" "+bean.getDeviceList().size());
                            Log.d("getDevicesRun","home "+counter[0]+" "+bean.getName()+" "+bean.getSharedDeviceList().size());
                            Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                            Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                            Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                            Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                            if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                                callback.devices(Devices);
                                Log.d("getDevicesRun","finish "+Devices.size());
                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMsg) {
                            callback.onError(errorCode+" "+errorMsg);
                        }
                    });
                }
            }, (long) i * 2000);

        }
    }

    public static void getDevicesNoTimers(List<HomeBean> homeBeans, List<Room> rooms,List<Suite> suites, GetDevicesCallback callback) {
        Log.d("getDevicesNew","______________");
        List<CheckinDevice> Devices = new ArrayList<>();
        final int[] counter = {0};
        HomeBean h = homeBeans.get(counter[0]);
        Log.d("getDevicesNew", h.getName());
        getHomeDevices(h, new GetHomeDevicesCallback() {
            @Override
            public void devices(List<DeviceBean> devices) {
                counter[0]++;
                Devices.addAll(Room.setRoomsDevices(rooms,devices,h));
                Devices.addAll(Suite.setSuitesDevices(suites,devices,h));
                Log.d("getDevicesNew", "devices "+Devices.size());
                if (counter[0] == homeBeans.size()) {
                    Log.d("getDevicesNew", "finish");
                    callback.devices(Devices);
                }
                else {
                    Log.d("getDevicesNew", "next");
                    HomeBean h = homeBeans.get(counter[0]);
                    Log.d("getDevicesNew", h.getName());
                    getHomeDevices(h,this);
                }
            }

            @Override
            public void oError(String error) {
                callback.onError(error);
            }
        });
    }
    public static void getProjectDevices(List<HomeBean> homeBeans,GetDevicesCallback callback) {
        List<CheckinDevice> Devices = new ArrayList<>();
        final int[] counter = {0};
        HomeBean h = homeBeans.get(counter[0]);
        getHomeDevices(h, new GetHomeDevicesCallback() {
            @Override
            public void devices(List<DeviceBean> devices) {
                counter[0]++;
                for (DeviceBean db : devices) {
                    Devices.add(new CheckinDevice(db,h));
                }
                if (counter[0] == homeBeans.size()) {
                    callback.devices(Devices);
                }
                else {
                    HomeBean h = homeBeans.get(counter[0]);
                    getHomeDevices(h,this);
                }
            }

            @Override
            public void oError(String error) {
                callback.onError(error);
            }
        });
    }

    public static void getDevicesNoTimersLocally(List<HomeBean> homeBeans, List<Room> rooms,List<Suite> suites, GetDevicesCallback callback) {
        Log.d("getDevicesLocally","______________");
        List<CheckinDevice> Devices = new ArrayList<>();
        final int[] counter = {0};
        HomeBean h = homeBeans.get(counter[0]);
        Log.d("getDevicesLocally", h.getName());
        getHomeDevicesLocally(h, new GetHomeDevicesCallback() {
            @Override
            public void devices(List<DeviceBean> devices) {
                counter[0]++;
                Devices.addAll(Room.setRoomsDevices(rooms,devices,h));
                Devices.addAll(Suite.setSuitesDevices(suites,devices,h));
                Log.d("getDevicesLocally", "devices "+Devices.size());
                if (counter[0] == homeBeans.size()) {
                    Log.d("getDevicesLocally", "finish");
                    callback.devices(Devices);
                }
                else {
                    Log.d("getDevicesLocally", "next");
                    HomeBean h = homeBeans.get(counter[0]);
                    Log.d("getDevicesLocally", h.getName());
                    getHomeDevicesLocally(h,this);
                }
            }

            @Override
            public void oError(String error) {
                callback.onError(error);
            }
        });
    }

    public static void getScenesNoTimer(List<HomeBean> homeBeans , GetHomeScenesCallback callback) {
        Log.d("getScenes","start");
        final int[] counter = {0};
        HomeBean h = homeBeans.get(counter[0]);
        List<NormalScene> Scenes = new ArrayList<>();
        getHomeScenes(h, new GetHomeScenesCallback() {
            @Override
            public void onSuccess(List<NormalScene> scenes) {
                Log.d("getScenes",h.getName());
                counter[0]++;
                Scenes.addAll(scenes);
                if (counter[0] == homeBeans.size()) {
                    Log.d("getScenes", "finish");
                    callback.onSuccess(Scenes);
                }
                else {
                    HomeBean h = homeBeans.get(counter[0]);
                    getHomeScenes(h,this);
                }
            }

            @Override
            public void inFail(String error) {
                callback.inFail(error);
            }
        });
    }

    static void getHomeDevices(HomeBean h, GetHomeDevicesCallback callback) {
        ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeDetail(new IThingHomeResultCallback() {
            @Override
            public void onSuccess(HomeBean bean) {
                List<DeviceBean> devices = bean.getDeviceList();
                devices.addAll(bean.getSharedDeviceList());
                callback.devices(devices);
            }

            @Override
            public void onError(String errorCode, String errorMsg) {
                callback.oError(errorMsg);
            }
        });
    }

    static void getHomeDevicesLocally(HomeBean h, GetHomeDevicesCallback callback) {
        ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
            @Override
            public void onSuccess(HomeBean bean) {
                List<DeviceBean> devices = bean.getDeviceList();
                devices.addAll(bean.getSharedDeviceList());
                callback.devices(devices);
            }

            @Override
            public void onError(String errorCode, String errorMsg) {
                callback.oError(errorMsg);
            }
        });
    }

    static void getHomeScenes(HomeBean h, GetHomeScenesCallback callback) {
//        ThingHomeSdk.getSceneManagerInstance().getSceneList(h.getHomeId(), new IThingResultCallback<List<SceneBean>>() {
//            @Override
//            public void onSuccess(List<SceneBean> scenes) {
//                callback.onSuccess(scenes);
//            }
//
//            @Override
//            public void onError(String errorCode, String errorMessage) {
//                callback.inFail(errorMessage);
//            }
//        });
        ThingHomeSdk.getSceneServiceInstance().baseService().getSimpleSceneAll(h.getHomeId(), new IResultCallback<List<NormalScene>>() {
            @Override
            public void onSuccess(List<NormalScene> scenes) {
                callback.onSuccess(scenes);
            }

            @Override
            public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                callback.inFail(errorMessage);
            }
        });
    }

    public static void getDevices2(List<HomeBean> homeBeans, List<Room> rooms, List<Suite> suites, GetDevicesCallback callback) {
        Runnable r = () -> {
            List<CheckinDevice> Devices = new ArrayList<>();
            final int[] counter = {0};
            Log.d("getDevicesRun","homes "+homeBeans.size());
            for (int i = 0; i < homeBeans.size();i++) {
                HomeBean h = homeBeans.get(i);
                Timer t = new Timer();
                t.schedule(new TimerTask() {
                    @Override
                    public void run() {
                        ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeDetail(new IThingHomeResultCallback() {
                            @Override
                            public void onSuccess(HomeBean bean) {
                                counter[0]++;
                                Log.d("getDevicesRun","_______________________________________");
                                Log.d("getDevicesRun","home "+counter[0]+" "+bean.getName()+" "+bean.getDeviceList().size());
                                Log.d("getDevicesRun","home "+counter[0]+" "+bean.getName()+" "+bean.getSharedDeviceList().size());
                                Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                                Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                                Log.d("getDevicesRun","rooms "+Devices.size());
                                Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                                Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                                Log.d("getDevicesRun","suites "+Devices.size());
                                if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                                    callback.devices(Devices);
                                    Log.d("getDevicesRun","finish "+Devices.size());
                                }
                            }

                            @Override
                            public void onError(String errorCode, String errorMsg) {
                                callback.onError(errorCode+" "+errorMsg);
                            }
                        });
                    }
                }, (long) i * 2000);

            }
        };
        Thread t = new Thread(r);
        t.start();
    }

    public static void getLocalDevices(List<HomeBean> homeBeans, List<Room> rooms,List<Suite> suites, GetDevicesCallback callback) {
        List<CheckinDevice> Devices = new ArrayList<>();
        final int[] counter = {0};
        if (!homeBeans.isEmpty()) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(0);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 1) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(1);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 2) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(2);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 3) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(3);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 4) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(4);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 5) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(5);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 6) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(6);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 7) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(7);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 8) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(8);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 9) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(9);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
        if (homeBeans.size() > 10) {
            Runnable r = () -> {
                HomeBean h = homeBeans.get(10);
                ThingHomeSdk.newHomeInstance(h.getHomeId()).getHomeLocalCache(new IThingHomeResultCallback() {
                    @Override
                    public void onSuccess(HomeBean bean) {
                        counter[0]++;
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getDeviceList(),h));
                        Devices.addAll(Room.setRoomsDevices(rooms,bean.getSharedDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getDeviceList(),h));
                        Devices.addAll(Suite.setSuitesDevices(suites,bean.getSharedDeviceList(),h));
                        if (counter[0] == MyApp.PROJECT_HOMES.size()) {
                            callback.devices(Devices);
                        }
                    }

                    @Override
                    public void onError(String errorCode, String errorMsg) {
                        callback.onError(errorCode+" "+errorMsg);
                    }
                });
            };
            Thread t = new Thread(r);
            t.start();
        }
    }

    public static void gettingInitialDevicesData(Activity act, List<CheckinDevice> devices,DevicesDataDB db, getDeviceDataCallback callback) {
        devicesIds.clear();
        final int[] index = {0};
        if (PROJECT_VARIABLES.isGettingDevicesData) {
            Log.d("bootingOp","getting devices data from firebase");
            for (int i=0;i<devices.size();i++) {
                CheckinDevice cd = devices.get(i);
                cd.getDeviceDpsFromFirebase(new getDeviceDataCallback() {
                    @Override
                    public void onSuccess() {
                        index[0]++;
                        if (index[0] == devices.size()) {
                            callback.onSuccess();
                        }
                    }

                    @Override
                    public void onError(String error) {
                        callback.onError(error);
                    }
                });
            }
        }
        else {
            Log.d("bootingOp","getting devices data from tuya");
            final int[] progress = {0};
            ProgressDialog p = new ProgressDialog(act,"Getting Devices Data",devices.size());
            p.show();
            for (int i=0;i<devices.size();i++) {
                CheckinDevice cd = devices.get(i);
                devicesIds.add(cd.device.devId);
                Timer t = new Timer();
                int finalI = i;
                t.schedule(new TimerTask() {
                    @Override
                    public void run() {
                        if (cd.my_room != null) {
                            cd.my_room.devicesDataReference.child(cd.device.name).child("id").setValue(cd.device.devId);
                        }
                        else if (cd.my_suite != null) {
                            cd.my_suite.devicesDataReference.child(cd.device.name).child("id").setValue(cd.device.devId);
                        }
                        cd.getDeviceDPs(new getDeviceDataCallback() {
                                @Override
                                public void onSuccess() {
                                    Log.d("devicesData",cd.device.name +" finish");
                                    progress[0]++;
                                    p.setProgress(progress[0]);
                                    if (finalI +1 == devices.size()) {
                                        PROJECT_VARIABLES.setGettingDevicesData(true);
                                        callback.onSuccess();
                                    }
                                }

                                @Override
                                public void onError(String error) {
                                    Log.d("devicesData",cd.device.name +" error "+error);
                                    callback.onError(error);
                                    p.close();
                                }
                            });
                    }
                },i*2000L);
            }
        }
    }

    public static void gettingInitialDevicesDataLocal(List<CheckinDevice> devices, DevicesDataDB db, getDeviceDataCallback callback)  {
        devicesIds.clear();
        final int[] index = {0};
        if (db.isDevicesDataSaved()) {
            db.getAllDevicesData(devices, new RequestCallback() {
                @Override
                public void onSuccess() {
                    callback.onSuccess();
                }

                @Override
                public void onFail(String error) {
                    callback.onError(error);
                }
            });
        }
        else if (PROJECT_VARIABLES.isGettingDevicesData) {
            Log.d("bootingOp","getting devices data from firebase "+devices.size());
            for (int i=0;i<devices.size();i++) {
                CheckinDevice cd = devices.get(i);
                cd.getDeviceDpsFromFirebase(new getDeviceDataCallback() {
                    @Override
                    public void onSuccess() {
                        index[0]++;
                        Log.d("bootingOp",cd.device.name+"getting devices data from firebase done "+index[0]);
                        if (index[0] == devices.size()) {
                            Log.d("bootingOp","getting devices data from firebase finish");
                            DevicesDataDB.saveDevicesData(devices, db, new RequestCallback() {
                                @Override
                                public void onSuccess() {
                                    callback.onSuccess();
                                }

                                @Override
                                public void onFail(String error) {
                                    callback.onError(error);
                                }
                            });

                        }
                    }

                    @Override
                    public void onError(String error) {
                        Log.d("bootingOp",cd.device.name+"error "+error);
                        callback.onError(error);
                    }
                });
            }
        }
        else {
            Log.d("bootingOp","getting devices data from tuya");
            for (int i=0;i<devices.size();i++) {
                CheckinDevice cd = devices.get(i);
                devicesIds.add(cd.device.devId);
                Timer t = new Timer();
                int finalI = i;
                t.schedule(new TimerTask() {
                    @Override
                    public void run() {
                        if (cd.my_room != null) {
                            cd.my_room.devicesDataReference.child(cd.device.name).child("id").setValue(cd.device.devId);
                        }
                        else if (cd.my_suite != null) {
                            cd.my_suite.devicesDataReference.child(cd.device.name).child("id").setValue(cd.device.devId);
                        }
                        cd.getDeviceDPs(new getDeviceDataCallback() {
                            @Override
                            public void onSuccess() {
                                Log.d("devicesData",cd.device.name +" finish");
                                if (finalI +1 == devices.size()) {
                                    PROJECT_VARIABLES.setGettingDevicesData(true);
                                    callback.onSuccess();
                                }
                            }

                            @Override
                            public void onError(String error) {
                                Log.d("devicesData",cd.device.name +" error "+error);
                                callback.onError(error);
                            }
                        });
                    }
                },i*2000L);
            }
        }
    }

    public static void gettingInitialDevicesData(List<CheckinDevice> devices,getDeviceDataCallback callback)  {
        devicesIds.clear();
        final int[] index = {0};
        if (PROJECT_VARIABLES.isGettingDevicesData) {
            for (int i=0;i<devices.size();i++) {
                CheckinDevice cd = devices.get(i);
                cd.getDeviceDpsFromFirebase(new getDeviceDataCallback() {
                    @Override
                    public void onSuccess() {
                        index[0]++;
                        if (index[0] == devices.size()) {
                            Log.d("bootingOp","getting devices data from firebase finish");
                            callback.onSuccess();
                        }
                    }

                    @Override
                    public void onError(String error) {
                        Log.d("bootingOp",cd.device.name+"error "+error);
                        callback.onError(error);
                    }
                });
            }
        }
        else {
            Log.d("bootingOp","getting devices data from tuya");
            for (int i=0;i<devices.size();i++) {
                CheckinDevice cd = devices.get(i);
                devicesIds.add(cd.device.devId);
                Timer t = new Timer();
                int finalI = i;
                t.schedule(new TimerTask() {
                    @Override
                    public void run() {
                        if (cd.my_room != null) {
                            cd.my_room.devicesDataReference.child(cd.device.name).child("id").setValue(cd.device.devId);
                        }
                        else if (cd.my_suite != null) {
                            cd.my_suite.devicesDataReference.child(cd.device.name).child("id").setValue(cd.device.devId);
                        }
                        cd.getDeviceDPs(new getDeviceDataCallback() {
                            @Override
                            public void onSuccess() {
                                Log.d("devicesData",cd.device.name +" finish");
                                if (finalI +1 == devices.size()) {
                                    PROJECT_VARIABLES.setGettingDevicesData(true);
                                    callback.onSuccess();
                                }
                            }

                            @Override
                            public void onError(String error) {
                                Log.d("devicesData",cd.device.name +" error "+error);
                                callback.onError(error);
                            }
                        });
                    }
                },i*2000L);
            }
        }
    }

    public static void setDevicesListenersWatcher(List<CheckinDevice> allDevices, DevicesListenerWatcherCallback callback) {
        if (ListenersWorking) {
            Log.d(Logs.Running_Tag,"listeners working");
            setDevicesListenersWorking(allDevices,callback);
        }
        else {
            Log.d(Logs.Running_Tag,"listeners stop");
            setDevicesListenersNotWorking(allDevices,callback);
        }
    }

    public static void setDevicesListenersWorking(List<CheckinDevice> devices,DevicesListenerWatcherCallback callback) {
        int minutes = getDevicesListenersWatcherTime(true, devices);
        ListenersWaitingTimeWorking = (long) minutes * 60 * 1000;
        Log.d("devicesListenersListener", "start "+minutes);
        if (ListenersTimerWorking == null) {
            ListenersTimerWorking = new Timer();
        }
        ListenersTimerWorking.schedule(new TimerTask() {
            @Override
            public void run() {
                long now = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                if (now > (LastListenersActionTime + ListenersWaitingTimeWorking)) {
                    Log.d("devicesListenersListener", "listeners stop");
                    callback.onListenersStop();
                }
                else {
                    Log.d("devicesListenersListener", "listeners working");
                    callback.onListenersWork();
                }
            }
        }, ListenersWaitingTimeWorking);
    }

    public static void setDevicesListenersNotWorking(List<CheckinDevice> devices,DevicesListenerWatcherCallback callback) {
        int minutes = getDevicesListenersWatcherTime(false, devices);
        ListenersWaitingTimeNotWorking = (long) minutes * 60 * 1000;
        Log.d("devicesListenersListener", "start "+minutes);
        if (ListenersTimerWorking == null) {
            ListenersTimerWorking = new Timer();
        }
        ListenersTimerWorking.schedule(new TimerTask() {
            @Override
            public void run() {
                long now = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                if (now > (LastListenersActionTime + ListenersWaitingTimeNotWorking)) {
                    Log.d("devicesListenersListener", "listeners stop");
                    callback.onListenersStop();
                }
                else {
                    Log.d("devicesListenersListener", "listeners working");
                    callback.onListenersWork();
                }
            }
        }, ListenersWaitingTimeNotWorking);
    }

    // At night (00:00 - 07:00) the hotel is quiet and minutes can pass without any event: the waiting time is three times longer, so a quiet night does not look like dead listeners.
    static int getDevicesListenersWatcherTime(boolean working, List<CheckinDevice> allDevices) {
        int minutes = getDevicesListenersWatcherBaseTime(working, allDevices);
        int hour = Calendar.getInstance(Locale.getDefault()).get(Calendar.HOUR_OF_DAY);
        if (hour < 7) {
            minutes *= 3;
        }
        return minutes;
    }

    static int getDevicesListenersWatcherBaseTime(boolean working, List<CheckinDevice> allDevices) {
        Log.d("devicesListenersListener", allDevices.size()+" all devices");
        List<CheckinDevice> onlineDevices = getOnlineDevices(allDevices);
        Log.d("devicesListenersListener", onlineDevices.size()+" device online");
        if (onlineDevices.size() <= 100) {
            Log.d("devicesListenersListener", " <= 100");
            if (working) {
                return 12;
            }
            else {
                return 6;
            }
        }
        else if ( onlineDevices.size() <= 300) {
            Log.d("devicesListenersListener", " <= 300");
            if (working) {
                return 10;
            }
            else {
                return 5;
            }
        }
        else if ( onlineDevices.size() <= 500) {
            Log.d("devicesListenersListener", " <= 500");
            if (working) {
                return 8;
            }
            else {
                return 4;
            }
        }
        else {
            Log.d("devicesListenersListener", " > 500");
            if (working) {
                return 6;
            }
            else {
                return 3;
            }
        }
    }

    // how many devices the cloud says are online (for the diagnosis of the watcher)
    public static int onlineCount(List<CheckinDevice> allDevices) {
        return getOnlineDevices(allDevices).size();
    }

    static List<CheckinDevice> getOnlineDevices(List<CheckinDevice> allDevices) {
        List<CheckinDevice> onlineDevices = new ArrayList<>();
        for(CheckinDevice cd : allDevices) {
            if (cd.device.getIsOnline()) {
                onlineDevices.add(cd);
            }
        }
        return onlineDevices;
    }

    static void implementStopActions(Activity act) {
        ListenersWorking = false;
        PROJECT_VARIABLES.setDevicesListenersWorking(0);
        PROJECT_VARIABLES.addServerStop();
        Room.stopAllRoomListeners(MyApp.ROOMS);
        act.finish();
    }

    static void implementWorkActions() {
        ListenersWorking = true;
        PROJECT_VARIABLES.setDevicesListenersWorking(1);
    }

    public static void saveHomesToStorage(LocalDataStore storage , List<HomeBean> homes) {
        storage.saveInteger(homes.size(),"homesCount");
        for (int i=0;i<homes.size();i++) {
            storage.saveObject(homes.get(i),"home"+i);
        }
    }

    public static List<HomeBean> getHomesFromStorage(LocalDataStore storage) {
        List<HomeBean> homes = new ArrayList<>();
        int count = storage.getInteger("homesCount");
        for (int i=0;i<count;i++) {
            homes.add((HomeBean) storage.getObject("home"+i,HomeBean.class));
        }
        return homes;
    }

    public static void deleteHomesFromLocalStorage(LocalDataStore storage) {
        Log.d("reGetData" , "delete all homes");
        int count = storage.getInteger("homesCount");
        for (int i=0;i<count;i++) {
            storage.deleteObject("home"+i);
        }
        storage.deleteObject("homesCount");
    }

    DevicesListenerWatcherCallback setDevicesListenersCallback() {
        return new DevicesListenerWatcherCallback() {
            @Override
            public void onListenersStop() {

            }

            @Override
            public void onListenersWork() {

            }
        };
    }



    public static SceneCondition timerCondition(String loops, String time) {
        SceneCondition condition = new SceneCondition();
        condition.setEntityId("timer");
        condition.setEntitySubIds("timer");
        condition.setEntityType(6);

        Map<String, Object> timerExpr = new HashMap<>();
        timerExpr.put("timeZoneId", TimeZone.getDefault().getID()); // مثال: "Asia/Riyadh"
        timerExpr.put("loops", loops);
        timerExpr.put("time", time);
        List<Object> expr = new ArrayList<>();
        expr.add(timerExpr);

        // expr يجب أن تكون دائمًا مصفوفة في الطبقة الخارجية — حتى لو كانت Map في الداخل
        condition.setExpr(expr);
        return condition;
    }

    public static SceneCondition deviceCondition(String deviceId, int dpId, String operator, Object value) {
        SceneCondition condition = new SceneCondition();
        condition.setEntityType(1);
        condition.setEntityId(deviceId);
        condition.setEntitySubIds(String.valueOf(dpId));
        List<Object> objs = new ArrayList<>();
        objs.add("[[\"$dp\""+dpId+",\""+operator+"\","+value+"]]");
        condition.setExpr(objs);
        return condition;
    }

    /**
     * (2) شروط الطقس — Weather
     * entityType = 3، و entityId هو معرّف المدينة (cityId) المأخوذ من getLocalCityAll()
     *
     * entitySubIds المتاحة:
     *   temp | humidity | condition | pm25 | aqi | sunsetrise | windSpeed
     */
    public static SceneCondition weatherCondition(String cityId,
                                                  String subId,
                                                  List<Object> expression,
                                                  String cityName) {
        SceneCondition condition = new SceneCondition();
        condition.setEntityId(cityId);
        condition.setEntitySubIds(subId);
        condition.setEntityType(3);
        condition.setExpr(Collections.<Object>singletonList(expression));

        // معلومات إضافية اختيارية لكن مفيدة للعرض في الواجهة
        // (ConditionExtraInfo — راجع getConditionAll لملء القيم الصحيحة)
        // condition.getExtraInfo().setCityName(cityName);
        // condition.getExtraInfo().setTempUnit("c");
        return condition;
    }

    /** 2-أ : درجة الحرارة أقل من 15 — expr : [["$temp","<",15]] */
    public static SceneCondition temperatureBelow(String cityId, int value) {
        return weatherCondition(cityId, "temp",
                Arrays.<Object>asList("$temp", "<", value), null);
    }

    /** 2-ب : الرطوبة — القيم: dryness / comfort / moist */
    public static SceneCondition humidityIs(String cityId, String value) {
        return weatherCondition(cityId, "humidity",
                Arrays.<Object>asList("$humidity", "==", value), null);
    }

    /** 2-ج : حالة الطقس — القيم: sunny / cloudy / rainy / snowy / hail ... */
    public static SceneCondition weatherIs(String cityId, String value) {
        return weatherCondition(cityId, "condition",
                Arrays.<Object>asList("$condition", "==", value), null);
    }

    /** 2-د : PM2.5 — القيم: fine / normal / bad */
    public static SceneCondition pm25Is(String cityId, String value) {
        return weatherCondition(cityId, "pm25",
                Arrays.<Object>asList("$pm25", "==", value), null);
    }

    /** 2-هـ : مؤشر جودة الهواء AQI — القيم: fine / normal / bad */
    public static SceneCondition aqiIs(String cityId, String value) {
        return weatherCondition(cityId, "aqi",
                Arrays.<Object>asList("$aqi", "==", value), null);
    }

    /** 2-و : الشروق والغروب — القيم: sunrise / sunset */
    public static SceneCondition sunriseSunset(String cityId, String value) {
        return weatherCondition(cityId, "sunsetrise",
                Arrays.<Object>asList("$sunsetrise", "==", value), null);
    }

    /** 2-ز : سرعة الرياح */
    public static SceneCondition windSpeedAbove(String cityId, int value) {
        return weatherCondition(cityId, "windSpeed",
                Arrays.<Object>asList("$windSpeed", ">", value), null);
    }

    /**
     * (3) شرط حالة جهاز — Device
     * entityType = 1، entityId = devId، entitySubIds = رقم الـ DP
     * expr : [["$dp1","==",true]]
     *
     * ⚠️ لا تستخدم نفس الجهاز كشرط ومهمة في المشهد نفسه (يسبب تعارضًا).
     * احصل على قائمة الـ DPs الصالحة كشرط عبر: getConditionDeviceDpAll(deviceId, cb)
     */


    /** 3-أ : الجهاز يعمل (DP بولياني) — [["$dp1","==",true]] */
    public static SceneCondition deviceIsOn(String deviceId, int dpId) {
        return deviceCondition(deviceId, dpId, "==", Boolean.TRUE);
    }

    /** 3-ب : قيمة رقمية (Value) — [["$dp2",">",30]] */
    public static SceneCondition deviceValueAbove(String deviceId, int dpId, int value) {
        return deviceCondition(deviceId, dpId, ">", value);
    }

    /** 3-ج : قيمة تعدادية (Enum) — [["$dp4","==","pir"]] */
    public static SceneCondition deviceEnumEquals(String deviceId, int dpId, String enumValue) {
        return deviceCondition(deviceId, dpId, "==", enumValue);
    }

    /**
     * (4) شرط تغيّر الموقع الجغرافي — Geofence
     * entityType = 10
     * القيم الشائعة لـ entitySubIds : "geofence"، وللتعبير: "inGeofence" / "outGeofence"
     * ⚠️ هذا النوع غير موثّق تفصيليًا في الصفحة المرجعية — تحقق من القيم المعادة
     *    من getConditionAll() قبل الاعتماد عليه.
     */
    public static SceneCondition geofenceCondition(String geofenceId,
                                                   String enterOrExit, // inGeofence | outGeofence
                                                   double lat,
                                                   double lng,
                                                   int radiusMeters,
                                                   String title) {
        SceneCondition condition = new SceneCondition();
        condition.setEntityId(geofenceId);
        condition.setEntitySubIds("geofence");
        condition.setEntityType(10);
        condition.setExpr(Collections.<Object>singletonList(
                Arrays.<Object>asList("$geofence", "==", enterOrExit)));

        // ConditionExtraInfo : center / radius / geotitle
        // Map<String, Double> center = new HashMap<>();
        // center.put("lat", lat);
        // center.put("lon", lng);
        // condition.getExtraInfo().setCenter(center);
        // condition.getExtraInfo().setRadius(radiusMeters);
        // condition.getExtraInfo().setGeotitle(title);
        return condition;
    }

    /**
     * (5) شرط وصول أحد أفراد المنزل — Member comes home
     * entityType = 11
     * ⚠️ غير موثّق تفصيليًا؛ استخرج entityId/entitySubIds الصحيحة من getConditionAll().
     */
    public static SceneCondition memberComesHomeCondition(String memberEntityId, String subId) {
        SceneCondition condition = new SceneCondition();
        condition.setEntityId(memberEntityId);
        condition.setEntitySubIds(subId);
        condition.setEntityType(11);
        condition.setExpr(Collections.<Object>singletonList(
                Arrays.<Object>asList("$member", "==", "arrive")));
        return condition;
    }

    /**
     * (6) شرط تشغيل مشهد آخر (Tap-to-run كمُحفِّز)
     * entityType = 99، entityId = sceneId للمشهد اليدوي
     */
    public static SceneCondition tapToRunCondition(String sceneId) {
        SceneCondition condition = new SceneCondition();
        condition.setEntityId(sceneId);
        condition.setEntitySubIds(sceneId);
        condition.setEntityType(99);
        condition.setExpr(Collections.<Object>singletonList(
                Arrays.<Object>asList("$manual", "==", true)));
        return condition;
    }


    /* ========================================================================
     *  القسم الثاني : أنواع المهام  (SceneAction)
     *  الخصائص الحاسمة: entityId / actionExecutor / executorProperty
     * ======================================================================== */

    /**
     * (1) التحكم بجهاز عادي — dpIssue
     *
     * ملاحظة مهمة حول مفتاح executorProperty:
     *   - جدول التوثيق يستخدم رقم الـ DP كنص:      {"1": true}
     *   - المثال البرمجي في التوثيق يستخدم:        {"$dp1": true}
     *   الصيغة الأولى هي الأكثر شيوعًا في الـ SDK. جرّب الأولى، وإن رفض الخادم فاستخدم الثانية.
     */
    public static SceneAction deviceAction(String deviceId, int dpId, Object value) {
        SceneAction action = new SceneAction();
        action.setEntityId(deviceId);
        action.setActionExecutor("dpIssue");

        Map<String, Object> executorProperty = new HashMap<>();
        executorProperty.put(String.valueOf(dpId), value);  // مثال: {"1": true}
        action.setExecutorProperty(executorProperty);
        return action;
    }

    /** 1-أ : تشغيل/إطفاء (Boolean DP) */
    public static SceneAction turnDevice(String deviceId, int switchDpId, boolean on) {
        return deviceAction(deviceId, switchDpId, on);
    }

    /** 1-ب : ضبط قيمة رقمية مثل السطوع (Value DP) */
    public static SceneAction setDeviceValue(String deviceId, int dpId, int value) {
        return deviceAction(deviceId, dpId, value);
    }

    /** 1-ج : ضبط وضع (Enum DP) */
    public static SceneAction setDeviceEnum(String deviceId, int dpId, String enumValue) {
        return deviceAction(deviceId, dpId, enumValue);
    }

    /** 1-د : عدة DPs في مهمة واحدة لنفس الجهاز */
    public static SceneAction deviceMultiDpAction(String deviceId, Map<String, Object> dpMap) {
        SceneAction action = new SceneAction();
        action.setEntityId(deviceId);
        action.setActionExecutor("dpIssue");
        action.setExecutorProperty(new HashMap<>(dpMap));
        return action;
    }

    /**
     * (2) التحكم بمجموعة أجهزة — deviceGroupDpIssue
     * entityId = groupId، وبقية الخصائص مطابقة لمهمة الجهاز العادي.
     */
    public static SceneAction groupAction(String groupId, int dpId, Object value) {
        SceneAction action = new SceneAction();
        action.setEntityId(groupId);
        action.setActionExecutor("deviceGroupDpIssue");

        Map<String, Object> executorProperty = new HashMap<>();
        executorProperty.put(String.valueOf(dpId), value);
        action.setExecutorProperty(executorProperty);
        return action;
    }

    /**
     * (3) تشغيل مشهد آخر — ruleTrigger
     * executorProperty غير مطلوبة.
     */
    public static SceneAction triggerSceneAction(String sceneId) {
        SceneAction action = new SceneAction();
        action.setEntityId(sceneId);
        action.setActionExecutor("ruleTrigger");
        action.setExecutorProperty(new HashMap<String, Object>());
        return action;
    }

    /** (4) تفعيل أتمتة — ruleEnable */
    public static SceneAction enableAutomationAction(String automationSceneId) {
        SceneAction action = new SceneAction();
        action.setEntityId(automationSceneId);
        action.setActionExecutor("ruleEnable");
        action.setExecutorProperty(new HashMap<String, Object>());
        return action;
    }

    /** (5) تعطيل أتمتة — ruleDisable */
    public static SceneAction disableAutomationAction(String automationSceneId) {
        SceneAction action = new SceneAction();
        action.setEntityId(automationSceneId);
        action.setActionExecutor("ruleDisable");
        action.setExecutorProperty(new HashMap<String, Object>());
        return action;
    }

    /**
     * (6) تأخير — delay
     * الحد الأقصى خمس ساعات (300 دقيقة).
     * بعض إصدارات الـ SDK تقبل أيضًا مفتاحي "hours" و "days".
     */
    public static SceneAction delayAction(int minutes, int seconds) {
        SceneAction action = new SceneAction();
        action.setEntityId("delay");
        action.setActionExecutor("delay");

        Map<String, Object> executorProperty = new LinkedHashMap<>();
        executorProperty.put("minutes", String.valueOf(minutes));
        executorProperty.put("seconds", String.valueOf(seconds));
        action.setExecutorProperty(executorProperty);
        return action;
    }

    /**
     * (7) إرسال إشعار داخل التطبيق — appPushTrigger
     * executorProperty غير موصوفة في التوثيق المرجعي؛ الشائع أنها فارغة
     * وأن نص الإشعار يُولَّد من الخادم.
     */
    public static SceneAction pushNotificationAction() {
        SceneAction action = new SceneAction();
        action.setEntityId("");
        action.setActionExecutor("appPushTrigger");
        action.setExecutorProperty(new HashMap<String, Object>());
        return action;
    }

    /**
     * (8) مكالمة هاتفية — mobileVoiceSend   (خدمة مدفوعة / تتطلب تفعيلًا)
     */
    public static SceneAction voiceCallAction(String phoneNumber, String countryCode) {
        SceneAction action = new SceneAction();
        action.setEntityId("");
        action.setActionExecutor("mobileVoiceSend");

        Map<String, Object> executorProperty = new LinkedHashMap<>();
        executorProperty.put("phone", phoneNumber);
        executorProperty.put("countryCode", countryCode); // مثال: "966"
        action.setExecutorProperty(executorProperty);
        return action;
    }

    /**
     * (9) رسالة نصية SMS — smsSend   (خدمة مدفوعة / تتطلب تفعيلًا)
     */
    public static SceneAction smsAction(String phoneNumber, String countryCode) {
        SceneAction action = new SceneAction();
        action.setEntityId("");
        action.setActionExecutor("smsSend");

        Map<String, Object> executorProperty = new LinkedHashMap<>();
        executorProperty.put("phone", phoneNumber);
        executorProperty.put("countryCode", countryCode);
        action.setExecutorProperty(executorProperty);
        return action;
    }

    /**
     * (10) التحكم بجهاز أشعة تحت الحمراء — irIssue
     * entityId = معرّف الجهاز الفرعي تحت بوابة الأشعة.
     * البنية الدقيقة لـ executorProperty تعتمد على نوع الريموت — استخرجها من
     * getActionDeviceDpAll() للجهاز.
     */
    public static SceneAction irAction(String irDeviceId, Map<String, Object> irProperty) {
        SceneAction action = new SceneAction();
        action.setEntityId(irDeviceId);
        action.setActionExecutor("irIssue");
        action.setExecutorProperty(new HashMap<>(irProperty));
        return action;
    }

    /**
     * (11) التحكم بجهاز أشعة تحت الحمراء بأكواد IR حقيقية — irIssueVii
     */
    public static SceneAction irCodeAction(String irDeviceId, Map<String, Object> irCodeProperty) {
        SceneAction action = new SceneAction();
        action.setEntityId(irDeviceId);
        action.setActionExecutor("irIssueVii");
        action.setExecutorProperty(new HashMap<>(irCodeProperty));
        return action;
    }

    /**
     * (12) عكس الحالة (تشغيل ↔ إطفاء) — toggle
     * تُستخدم عندما لا تريد تحديد قيمة ثابتة بل عكس القيمة الحالية للـ DP.
     */
    public static SceneAction toggleAction(String deviceId, int dpId) {
        SceneAction action = new SceneAction();
        action.setEntityId(deviceId);
        action.setActionExecutor("toggle");

        Map<String, Object> executorProperty = new HashMap<>();
        executorProperty.put(String.valueOf(dpId), "toggle");
        action.setExecutorProperty(executorProperty);
        return action;
    }

    /**
     * (13) زيادة/إنقاص بمقدار خطوة — dpStep
     * مفيدة مثلًا لرفع السطوع بمقدار 10 في كل تنفيذ.
     * القيم الصحيحة للخطوة تأتي من stepHighDpProperty / stepLowDpProperty
     * في ActionDeviceDataPointDetail.
     */
    public static SceneAction stepAction(String deviceId, int dpId, int step) {
        SceneAction action = new SceneAction();
        action.setEntityId(deviceId);
        action.setActionExecutor("dpStep");

        Map<String, Object> executorProperty = new HashMap<>();
        executorProperty.put(String.valueOf(dpId), step); // موجب = زيادة، سالب = إنقاص
        action.setExecutorProperty(executorProperty);
        return action;
    }


    /* ========================================================================
     *  القسم الثالث : الفترة النشطة (PreCondition) — اختيارية
     *  إن لم تُحدَّد، يعمل المشهد طوال اليوم.
     * ======================================================================== */

    /**
     * @param timeInterval  custom | daytime | night | allDay
     * @param loops         "1111111" يوميًا ... إلخ
     */
    public static PreCondition activePeriod(String timeInterval,
                                            String loops,
                                            String start,
                                            String end,
                                            String cityId,
                                            String cityName) {
        PreConditionExpr expr = new PreConditionExpr();
        expr.setTimeInterval(timeInterval);
        expr.setLoops(loops);
        expr.setStart(start);   // "00:00"
        expr.setEnd(end);       // "23:59"
        expr.setCityId(cityId);
        expr.setCityName(cityName);
        expr.setTimeZoneId(TimeZone.getDefault().getID());

        PreCondition preCondition = new PreCondition();
        preCondition.setCondType("timeCheck");  // قيمة ثابتة
        preCondition.setExpr(expr);
        return preCondition;
    }


    /* ========================================================================
     *  القسم الرابع : تجميع المشهد وحفظه
     * ======================================================================== */

    /**
     * مشهد يدوي (Tap-to-run) — بلا شروط
     */
    public static void createTapToRunScene(long homeId, String livingRoomLightId) {
        List<SceneAction> actions = new ArrayList<>();
        actions.add(turnDevice(livingRoomLightId, 1, true));
        actions.add(setDeviceValue(livingRoomLightId, 3, 500));   // السطوع
        actions.add(delayAction(0, 30));                          // انتظر 30 ثانية
        actions.add(pushNotificationAction());

        NormalScene scene = new NormalScene();
        scene.setName("وضع القراءة");
        scene.setCoverIcon("https://images.tuyacn.com/smart/scene_icon/cover_1.png");
        scene.setStickyOnTop(true);           // إظهاره في الصفحة الرئيسية
        scene.setActions(actions);            // لا نضع conditions إطلاقًا
        // scene.setRuleGenre(1);             // 1 = Tap-to-run (يُستنتج تلقائيًا غالبًا)

        saveScene(homeId, scene);
    }

    /**
     * أتمتة (Automation) — شروط متعددة + فترة نشطة
     */
    public static void createAutomationScene(long homeId,
                                             String cityId,
                                             String sensorDeviceId,
                                             String acDeviceId,
                                             String acGroupId,
                                             String otherSceneId) {
        // --- الشروط ---
        List<SceneCondition> conditions = new ArrayList<>();
        conditions.add(temperatureBelow(cityId, 15));                 // الطقس
        conditions.add(deviceIsOn(sensorDeviceId, 1));                // حالة جهاز
        //conditions.add(timerCondition("0111110", "08:00", "20260813")); // جدولة

        // --- المهام ---
        List<SceneAction> actions = new ArrayList<>();
        actions.add(turnDevice(acDeviceId, 1, true));                 // تشغيل جهاز
        actions.add(setDeviceEnum(acDeviceId, 4, "hot"));             // ضبط وضع
        actions.add(groupAction(acGroupId, 1, true));                 // مجموعة أجهزة
        actions.add(delayAction(1, 30));                              // تأخير
        actions.add(triggerSceneAction(otherSceneId));                // تشغيل مشهد آخر
        actions.add(disableAutomationAction(otherSceneId));           // تعطيل أتمتة
        actions.add(stepAction(acDeviceId, 3, 10));                   // خطوة

        // --- الفترة النشطة ---
        List<PreCondition> preConditions = new ArrayList<>();
        preConditions.add(activePeriod("custom", "1111111", "06:00", "22:00", cityId, "Riyadh"));

        NormalScene scene = new NormalScene();
        scene.setName("تدفئة الصباح");
        scene.setCoverIcon("https://images.tuyacn.com/smart/scene_icon/cover_2.png");
        scene.setConditions(conditions);
        scene.setActions(actions);
        scene.setPreConditions(preConditions);
        scene.setEnabled(true);
        scene.setStickyOnTop(false);
        // scene.setMatchType(1); // 1 = يجب تحقق كل الشروط، 2 = يكفي تحقق أحدها

        saveScene(homeId, scene);
    }

    /** الحفظ */
    private static void saveScene(long homeId, NormalScene scene) {
        ThingHomeSdk.getSceneServiceInstance().baseService()
                .saveScene(homeId, scene, new IResultCallback<NormalScene>() {
                    @Override
                    public void onSuccess(NormalScene result) {
                        // result.getId() هو sceneId المطلوب لاحقًا للتعديل/الحذف/التشغيل
                        //android.util.Log.d(TAG, "Scene saved: " + result.getId());
                    }

                    @Override
                    public void onError(String errorCode, String errorMessage) {
                        //android.util.Log.e(TAG, "Save failed: " + errorCode + " / " + errorMessage);
                    }
                });
    }

}
