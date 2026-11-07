package com.ratco.checkin;

import android.app.Activity;
import android.content.Context;
import android.net.ConnectivityManager;
import android.net.NetworkInfo;
import android.util.Log;

import com.google.firebase.FirebaseApp;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.database.Logger;
import com.ratco.checkin.Classes.Building;
import com.ratco.checkin.Classes.ControlDevice;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Classes.Floor;
import com.ratco.checkin.Classes.LocalDataStore;
import com.ratco.checkin.Classes.PROJECT;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Suite;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.thingclips.smart.android.user.bean.User;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.scene.model.NormalScene;

import java.util.ArrayList;
import java.util.List;

public class MyApp extends CoreApp {

    public static PROJECT My_PROJECT;
    public static ControlDevice controlDeviceMe;

    public static User TuyaUser ;
    public static List<HomeBean> PROJECT_HOMES;
    public static List<CheckinDevice> devices;
    public static List<NormalScene> scenes;
    public static List<Building> Buildings;
    public static List<Floor> Floors;
    public static List<Room> ROOMS ;
    public static List<Suite> suites ;
    public static List<Activity> Activities;
    public static LocalDataStore storage;
    public static boolean isInternetConnected;
    public static String applicationSide = "ServerApp";

    public MyApp() {
        super();
    }

    @Override
    public void onCreate() {
        super.onCreate();
        loginScreen = com.ratco.checkin.Activities.Login.class;
        com.ratco.checkin.Api.HotelConfig.setServer(BuildConfig.GRMS_SERVER);
        FirebaseApp.initializeApp(app);
        FirebaseDatabase.getInstance().setLogLevel(BuildConfig.DEBUG ? Logger.Level.DEBUG : Logger.Level.WARN);
        ThingHomeSdk.init(app);
        com.ratco.checkin.Classes.EventLog.start();
        com.ratco.checkin.Classes.Health.watchDatabase();
        PROJECT_HOMES = new ArrayList<>();
        Activities = new ArrayList<>();
        devices = new ArrayList<>();
        scenes = new ArrayList<>();
    }

    @Override
    public void onLowMemory() {
        super.onLowMemory();
    }

    @Override
    public void onTerminate() {
        super.onTerminate();
        ThingHomeSdk.onDestroy();
    }


    public static void setLocalStorage(LocalDataStore storage) {
        MyApp.storage = storage;
    }

    public static LocalDataStore getLocalStorage() {
        return MyApp.storage ;
    }

    public static void isNetworkAvailable(android.app.Application app, RequestCallback callback) {
        ConnectivityManager connectivityManager
                = (ConnectivityManager) app.getSystemService(Context.CONNECTIVITY_SERVICE);
        NetworkInfo activeNetworkInfo = connectivityManager != null ? connectivityManager.getActiveNetworkInfo() : null;
        if (activeNetworkInfo != null && activeNetworkInfo.isConnectedOrConnecting()) {
            isInternetAvailable(new RequestCallback() {
                @Override
                public void onSuccess() {
                    isInternetConnected = true;
                    callback.onSuccess();
                }

                @Override
                public void onFail(String error) {
                    isInternetConnected = false;
                    callback.onFail(error);
                }
            });
        }
        else {
            callback.onFail("no internet");
        }
    }
    // the server answers when the app asks for the facilities of the hotel (an open route); before the setup there is no hotel to ask
    static void isInternetAvailable(RequestCallback callback) {
        if (!com.ratco.checkin.Api.HotelConfig.exists(app)) {
            callback.onSuccess();
            return;
        }
        queue().add(new com.ratco.checkin.Api.GrmsRequest(com.android.volley.Request.Method.GET, com.ratco.checkin.Api.HotelConfig.server(app) + "facilitys/getfacilitys",
                response -> {
                    Log.d("bootingOp", "internet available");
                    callback.onSuccess();
                }, error -> {
                    Log.d("bootingOp", "internet unavailable");
                    callback.onFail(error.toString());
                }));
    }

    public static void finishActivities() {
        for (Activity act : Activities) {
            act.finishAffinity();
        }
    }
}
