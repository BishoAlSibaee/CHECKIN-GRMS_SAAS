package com.ratco.checkin;

import com.ratco.checkin.Activities.LogIn;
import android.app.Activity;
import android.app.Notification;
import com.ratco.checkin.Classes.ProjectsVariablesClass;
import com.ratco.checkin.Classes.ROOM;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import java.util.ArrayList;
import java.util.List;
import com.thingclips.smart.sdk.ThingSdk;
import com.thingclips.smart.sdk.bean.DeviceBean;

public class MyApp extends CoreApp {

    public static List<ROOM> Rooms;
    public static ProjectsVariablesClass ProjectVariables ;
    public static String ErrorsUrl = "https://ratco-solutions.com/Checkin/Test/php/insertError.php";
    public static String applicationSide = "ServiceApp";
    public static List<HomeBean> ProjectHomes;
    public static List<Notification> notifications;
    public static List<Activity> actList;
    public MyApp() {
        super();
    }

    @Override
    public void onCreate() {
        super.onCreate();
        loginScreen = LogIn.class;
        com.ratco.checkin.Api.HotelConfig.setServer(BuildConfig.GRMS_SERVER);
        Rooms = new ArrayList<>();
        ProjectHomes = new ArrayList<>();
        notifications = new ArrayList<>();
        actList = new ArrayList<>();
        ThingSdk.init(this);
    }

    @Override
    public void onLowMemory() {
        super.onLowMemory();
    }

    @Override
    public void onTerminate() {
        super.onTerminate();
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
