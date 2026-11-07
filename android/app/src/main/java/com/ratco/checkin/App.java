package com.ratco.checkin;


import com.google.firebase.FirebaseApp;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.ratco.checkin.Classes.CheckInActions;
import com.ratco.checkin.Classes.CheckInHome;
import com.ratco.checkin.Classes.CheckoutActions;
import com.ratco.checkin.Classes.ClientBackActions;
import com.ratco.checkin.Classes.FireBaseDB;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.PROJECT_VARIABLES;
import com.ratco.checkin.Classes.Project;
import com.ratco.checkin.Classes.Room;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.sdk.bean.DeviceBean;

import java.util.ArrayList;
import java.util.List;

public class App extends CoreApp {

    public static Project THE_PROJECT;
    public static List<CheckInHome> ProjectHomes;
    public static List<HomeBean> homeBeans ;
    public static List<Room> ROOMS;
    public static List<NormalScene> SCENES;
    public static List<Mood> moods;
    public static List<DeviceBean> Devices;
    public static String my_token;
    // the session of an installer of the platform (kept in memory only): it lets him choose or switch the hotel
    public static String installerToken;
    public static CheckInActions checkInActions ;
    public static CheckoutActions checkOutActions ;
    public static ClientBackActions clientBackActions ;
    public static PROJECT_VARIABLES ProjectVariables ;
    public static DatabaseReference MoodsRef;
    static FirebaseDatabase database ;
    public static FireBaseDB fireBaseDB;

    @Override
    public void onCreate() {
        super.onCreate();
        loginScreen = com.ratco.checkin.Activities.Login.class;
        CoreApp.onSessionEnd = com.ratco.checkin.Classes.DeviceEvents::endSession;
        // the old screens are made for a light background: the dark mode comes with the new design
        androidx.appcompat.app.AppCompatDelegate.setDefaultNightMode(androidx.appcompat.app.AppCompatDelegate.MODE_NIGHT_NO);
        com.ratco.checkin.Api.HotelConfig.setServer(BuildConfig.GRMS_SERVER);
        ProjectHomes = new ArrayList<>();
        homeBeans = new ArrayList<>();
        ROOMS = new ArrayList<>();
        SCENES = new ArrayList<>();
        Devices = new ArrayList<>();
        moods = new ArrayList<>();
        FirebaseApp.initializeApp(this);
        ThingHomeSdk.init(this);
        database = FirebaseDatabase.getInstance();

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

    public static Room getDeviceRoom(DeviceBean device) {
        String prefix = Room.prefixOfDevice(device.getName());
        for (int i=0;i<ROOMS.size();i++) {
            if (ROOMS.get(i).namePrefix().equals(prefix)) {
                return ROOMS.get(i);
            }
        }
        return null;
    }

    static String getRoomNumberFromDeviceName(DeviceBean d) {
        String n = "";
        if (d.getName().contains("Z")) {
            n = d.getName().split("Z")[0];
        }
        else if (d.getName().contains("P")) {
            n = d.getName().split("P")[0];
        }
        else if (d.getName().contains("M")) {
            n = d.getName().split("M")[0];
        }
        else if (d.getName().contains("D")) {
            n = d.getName().split("D")[0];
        }
        else if (d.getName().contains("S")) {
            n = d.getName().split("S")[0];
        }
        else if (d.getName().contains("A")) {
            n = d.getName().split("A")[0];
        }
        else if (d.getName().contains("C")) {
            n = d.getName().split("C")[0];
        }
        else if (d.getName().contains("L")) {
            n = d.getName().split("L")[0];
        }
        else if (d.getName().contains("I")) {
            n = d.getName().split("I")[0];
        }
        return n;
    }

    public static DeviceBean searchDeviceInList(List<DeviceBean> devices , String deviceId) {
        for (int i=0;i<devices.size();i++){
            if (devices.get(i).devId.equals(deviceId)) {
                return devices.get(i) ;
            }
        }
        return null ;
    }
}
