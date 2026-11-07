package com.ratco.checkin.Classes;

import com.ratco.checkin.Api.GrmsRequest;
import android.content.Context;
import android.os.Handler;
import android.os.Looper;
import android.util.Log;
import android.widget.Toast;

import com.android.volley.Request;
import com.android.volley.Response;
import com.android.volley.VolleyError;
import com.android.volley.toolbox.StringRequest;
import com.android.volley.toolbox.Volley;

import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.App;
import com.ratco.checkin.Interfaces.HomeBeanCallBack;
import com.ratco.checkin.Interfaces.SearchHomeCallBack;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneCondition;
import com.thingclips.smart.home.sdk.bean.scene.SceneTask;
import com.thingclips.smart.home.sdk.callback.IThingHomeResultCallback;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.api.IThingDevice;
import com.thingclips.smart.sdk.api.IThingGateway;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.Collections;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;

public class Room {
    // a suite is shown among the rooms (its devices are named Suite<number><Type> and live under S<number> in the database); it has no row in the table of rooms
    public boolean isSuite = false;
    public String suiteRooms = "";
    public int id ;
    public int RoomNumber ;
    public int Status ;
    public int hotel ;
    public int Building ;
    public int building_id ;
    public int Floor ;
    public int floor_id ;
    public String RoomType ;
    public int SuiteStatus ;
    public int SuiteNumber ;
    public int SuiteId ;
    public int ReservationNumber ;
    public int roomStatus ;
    public int ClientIn ;
    public String message ;
    public int selected ;
    public int loading ;
    public int Tablet ;
    public String dep ;
    public int Cleanup ;
    public int Laundry ;
    public int RoomService ;
    public String RoomServiceText ;
    public int Checkout ;
    public int Restaurant ;
    public int MiniBarCheck ;
    public int Facility ;
    public int SOS ;
    public int DND ;
    public int PowerSwitch ;
    public int DoorSensor ;
    public int MotionSensor ;
    public int Thermostat;
    public int ZBGateway ;
    public int online ;
    public int CurtainSwitch ;
    public int ServiceSwitch ;
    public int lock ;
    public int Switch1 ;
    public int Switch2 ;
    public int Switch3 ;
    public int Switch4 ;
    public int Switch5 ;
    public int Switch6 ;
    public int Switch7 ;
    public int Switch8 ;
    public int Switch9 ;
    public int Switch10 ;
    public int Switch11 ;
    public int Switch12 ;
    public int Switch13 ;
    public int Switch14 ;
    public int Switch15 ;
    public String LockGateway ;
    public String LockName ;
    public int powerStatus ;
    public int curtainStatus ;
    public int doorStatus ;
    public int DoorWarning ;
    public int temp ;
    public int TempSetPoint ;
    public int SetPointInterval ;
    public int CheckInModeTime ;
    public int CheckOutModeTime ;
    public String WelcomeMessage ;
    public String Logo ;
    public String token ;
    private DatabaseReference FireRoom ;
    private DeviceBean POWER_B;
    private DeviceBean AC_B;
    private DeviceBean GATEWAY_B;
    private DeviceBean DOORSENSOR_B;
    private DeviceBean MOTIONSENSOR_B;
    private DeviceBean MOTIONSENSOR_B1;
    private DeviceBean MOTIONSENSOR_B2;
    private DeviceBean MOTIONSENSOR_B3;
    private DeviceBean MOTIONSENSOR_B4;
    private DeviceBean MOTIONSENSOR_B5;
    private DeviceBean CURTAIN_B;
    private DeviceBean SERVICE1_B;
    private DeviceBean SERVICE2_B;
    private DeviceBean SWITCH1_B;
    private DeviceBean SWITCH2_B;
    private DeviceBean SWITCH3_B;
    private DeviceBean SWITCH4_B;
    private DeviceBean SWITCH5_B;
    private DeviceBean SWITCH6_B;
    private DeviceBean SWITCH7_B;
    private DeviceBean SWITCH8_B;
    private DeviceBean SWITCH9_B;
    private DeviceBean SWITCH10_B;
    private DeviceBean SWITCH11_B;
    private DeviceBean SWITCH12_B;
    private DeviceBean SWITCH13_B;
    private DeviceBean SWITCH14_B;
    private DeviceBean SWITCH15_B;
    private DeviceBean SHUTTER3;
    private DeviceBean SHUTTER1;
    private DeviceBean SHUTTER2;
    private DeviceBean LOCK_B ;
    private DeviceBean IR_B ;
    private DeviceBean IR_BControl1 ;
    private DeviceBean IR_BControl2 ;
    private DeviceBean IR_BControl3 ;
    private DeviceBean IR_BControl4 ;
    private IThingDevice POWER;
    private IThingDevice AC;
    private IThingDevice GATEWAY;
    private IThingDevice DOORSENSOR;
    private IThingDevice MOTIONSENSOR;
    private IThingDevice MOTIONSENSOR1;
    private IThingDevice MOTIONSENSOR2;
    private IThingDevice MOTIONSENSOR3;
    private IThingDevice MOTIONSENSOR4;
    private IThingDevice MOTIONSENSOR5;
    private IThingDevice CURTAIN;
    private IThingDevice SERVICE1;
    private IThingDevice SERVICE2;
    private IThingDevice SWITCH1;
    private IThingDevice SWITCH2;
    private IThingDevice SWITCH3;
    private IThingDevice SWITCH4;
    private IThingDevice SWITCH5;
    private IThingDevice SWITCH6;
    private IThingDevice SWITCH7;
    private IThingDevice SWITCH8;
    private IThingDevice SWITCH9;
    private IThingDevice SWITCH10;
    private IThingDevice SWITCH11;
    private IThingDevice SWITCH12;
    private IThingDevice SWITCH13;
    private IThingDevice SWITCH14;
    private IThingDevice SWITCH15;
    private IThingDevice LOCK ;
    private IThingDevice IR ;
    private IThingGateway WiredZBGateway ;
    private LockObj Lock ;
    public HomeBean Home;

    public List<Mood> moods;
    ValueEventListener CleanupListener , LaundryListener , CheckoutListener , DNDListener , SetPointIntervalListener , DoorWarningListener , roomStatusListener , CheckInModeTimeListener , CheckOutModeTimeListener , ClientInListener ;


    public Room(int id, int roomNumber, int status, int hotel, int building, int building_id, int floor, int floor_id, String roomType, int suiteStatus, int suiteNumber, int suiteId, int reservationNumber, int roomStatus, int clientIn, String message, int selected, int loading, int tablet, String dep, int cleanup, int laundry, int roomService, String roomServiceText, int checkout, int restaurant, int miniBarCheck, int facility, int SOS, int DND, int powerSwitch, int doorSensor, int motionSensor, int thermostat, int ZBGateway, int online, int curtainSwitch, int serviceSwitch, int lock, int switch1, int switch2, int switch3, int switch4, int switch5, int switch6, int switch7, int switch8, String lockGateway, String lockName, int powerStatus, int curtainStatus, int doorStatus, int doorWarning, int temp, int tempSetPoint, int setPointInterval, int checkInModeTime, int checkOutModeTime, String welcomeMessage, String logo, String token) {
        this.id = id;
        RoomNumber = roomNumber;
        Status = status;
        this.hotel = hotel;
        Building = building;
        this.building_id = building_id;
        Floor = floor;
        this.floor_id = floor_id;
        RoomType = roomType;
        SuiteStatus = suiteStatus;
        SuiteNumber = suiteNumber;
        SuiteId = suiteId;
        ReservationNumber = reservationNumber;
        this.roomStatus = roomStatus;
        ClientIn = clientIn;
        this.message = message;
        this.selected = selected;
        this.loading = loading;
        Tablet = tablet;
        this.dep = dep;
        Cleanup = cleanup;
        Laundry = laundry;
        RoomService = roomService;
        RoomServiceText = roomServiceText;
        Checkout = checkout;
        Restaurant = restaurant;
        MiniBarCheck = miniBarCheck;
        Facility = facility;
        this.SOS = SOS;
        this.DND = DND;
        PowerSwitch = powerSwitch;
        DoorSensor = doorSensor;
        MotionSensor = motionSensor;
        Thermostat = thermostat;
        this.ZBGateway = ZBGateway;
        this.online = online;
        CurtainSwitch = curtainSwitch;
        ServiceSwitch = serviceSwitch;
        this.lock = lock;
        Switch1 = switch1;
        Switch2 = switch2;
        Switch3 = switch3;
        Switch4 = switch4;
        Switch5 = switch5;
        Switch6 = switch6;
        Switch7 = switch7;
        Switch8 = switch8;
        LockGateway = lockGateway;
        LockName = lockName;
        this.powerStatus = powerStatus;
        this.curtainStatus = curtainStatus;
        this.doorStatus = doorStatus;
        DoorWarning = doorWarning;
        this.temp = temp;
        TempSetPoint = tempSetPoint;
        SetPointInterval = setPointInterval;
        CheckInModeTime = checkInModeTime;
        CheckOutModeTime = checkOutModeTime;
        WelcomeMessage = welcomeMessage;
        Logo = logo;
        this.token = token;
    }
    public Room(JSONObject obj) {
        try {
            id = obj.getInt("id");
            RoomNumber = obj.getInt("RoomNumber");
            Status = obj.getInt("Status");
            hotel = obj.getInt("hotel");
            Building = obj.getInt("Building");
            building_id = obj.getInt("building_id");
            Floor = obj.getInt("Floor");
            floor_id = obj.getInt("floor_id");
            RoomType = obj.getString("RoomType");
            SuiteStatus = obj.getInt("SuiteStatus");
            SuiteNumber = obj.getInt("SuiteNumber");
            SuiteId = obj.getInt("SuiteId");
            ReservationNumber = obj.getInt("ReservationNumber");
            roomStatus = obj.getInt("roomStatus");
            ClientIn = obj.getInt("ClientIn");
            message = obj.getString("message");
            selected = obj.getInt("selected");
            loading = obj.getInt("loading");
            Tablet = obj.getInt("Tablet");
            dep = obj.getString("dep");
            Cleanup = obj.getInt("Cleanup");
            Laundry = obj.getInt("Laundry");
            RoomService = obj.getInt("RoomService");
            RoomServiceText = obj.getString("RoomServiceText");
            Checkout = obj.getInt("Checkout");
            Restaurant = obj.getInt("Restaurant");
            MiniBarCheck = obj.optInt("MiniBarCheck", 0);
            Facility = obj.getInt("Facility");
            SOS = obj.getInt("SOS");
            DND = obj.getInt("DND");
            PowerSwitch = obj.getInt("PowerSwitch");
            DoorSensor = obj.getInt("DoorSensor");
            MotionSensor = obj.getInt("MotionSensor");
            Thermostat = obj.getInt("Thermostat");
            ZBGateway = obj.getInt("ZBGateway");
            online = obj.getInt("online");
            CurtainSwitch = obj.getInt("CurtainSwitch");
            ServiceSwitch = obj.getInt("ServiceSwitch");
            lock = obj.getInt("lock");
            Switch1 = obj.getInt("Switch1");
            Switch2 = obj.getInt("Switch2");
            Switch3 = obj.getInt("Switch3");
            Switch4 = obj.getInt("Switch4");
            Switch5 = obj.getInt("Switch5");
            Switch6 = obj.getInt("Switch6");
            Switch7 = obj.getInt("Switch7");
            Switch8 = obj.getInt("Switch8");
            LockGateway = obj.getString("LockGateway");
            LockName = obj.getString("LockName");
            powerStatus = obj.getInt("powerStatus");
            curtainStatus = obj.getInt("curtainStatus");
            doorStatus = obj.getInt("doorStatus");
            DoorWarning = obj.getInt("DoorWarning");
            temp = obj.getInt("temp");
            TempSetPoint = obj.getInt("TempSetPoint");
            SetPointInterval = obj.getInt("SetPointInterval");
            CheckInModeTime = obj.getInt("CheckInModeTime");
            CheckOutModeTime = obj.getInt("CheckOutModeTime");
            WelcomeMessage = obj.getString("WelcomeMessage");
            Logo = obj.getString("Logo");
            token = obj.optString("token", "");
            Log.d("gettingBuildings", "room "+RoomNumber+" done");
        } catch (JSONException e) {
            Log.d("gettingBuildings", Objects.requireNonNull(e.toString()));
        }
        moods = new ArrayList<>();
    }

    public void setFireRoom(DatabaseReference fireRoom) {
        FireRoom = fireRoom;
    }

    public DatabaseReference getFireRoom() {
        return FireRoom;
    }

    public void setPOWER_B(DeviceBean POWER_B) {
        this.POWER_B = POWER_B;
    }

    public void setAC_B(DeviceBean AC_B) {
        this.AC_B = AC_B;
    }

    public void setGATEWAY_B(DeviceBean GATEWAY_B) {
        this.GATEWAY_B = GATEWAY_B;
    }

    public void setDOORSENSOR_B(DeviceBean DOORSENSOR_B) {
        this.DOORSENSOR_B = DOORSENSOR_B;
    }

    public void setMOTIONSENSOR_B(DeviceBean MOTIONSENSOR_B) {
        this.MOTIONSENSOR_B = MOTIONSENSOR_B;
    }

    public void setMOTIONSENSOR_B1(DeviceBean MOTIONSENSOR_B) {
        this.MOTIONSENSOR_B1 = MOTIONSENSOR_B;
    }

    public void setMOTIONSENSOR_B2(DeviceBean MOTIONSENSOR_B) {
        this.MOTIONSENSOR_B2 = MOTIONSENSOR_B;
    }

    public void setMOTIONSENSOR_B3(DeviceBean MOTIONSENSOR_B) {
        this.MOTIONSENSOR_B3 = MOTIONSENSOR_B;
    }

    public void setMOTIONSENSOR_B4(DeviceBean MOTIONSENSOR_B) {
        this.MOTIONSENSOR_B4 = MOTIONSENSOR_B;
    }

    public void setMOTIONSENSOR_B5(DeviceBean MOTIONSENSOR_B) {
        this.MOTIONSENSOR_B5 = MOTIONSENSOR_B;
    }

    public void setCURTAIN_B(DeviceBean CURTAIN_B) {
        this.CURTAIN_B = CURTAIN_B;
    }

    public void setSERVICE1_B(DeviceBean SERVICE_B) {
        this.SERVICE1_B = SERVICE_B;
    }

    public void setSWITCH1_B(DeviceBean SWITCH1_B) {
        this.SWITCH1_B = SWITCH1_B;
    }

    public void setSWITCH2_B(DeviceBean SWITCH2_B) {
        this.SWITCH2_B = SWITCH2_B;
    }

    public void setSWITCH3_B(DeviceBean SWITCH3_B) {
        this.SWITCH3_B = SWITCH3_B;
    }

    public void setSWITCH4_B(DeviceBean SWITCH4_B) {
        this.SWITCH4_B = SWITCH4_B;
    }

    public void setSWITCH5_B(DeviceBean SWITCH5_B) {
        this.SWITCH5_B = SWITCH5_B;
    }

    public void setSWITCH6_B(DeviceBean SWITCH6_B) {
        this.SWITCH6_B = SWITCH6_B;
    }

    public void setSWITCH7_B(DeviceBean SWITCH7_B) {
        this.SWITCH7_B = SWITCH7_B;
    }

    public void setSWITCH8_B(DeviceBean SWITCH8_B) {
        this.SWITCH8_B = SWITCH8_B;
    }

    public void setSWITCH9_B(DeviceBean SWITCH9_B) {
        this.SWITCH9_B = SWITCH9_B;
    }

    public void setSWITCH10_B(DeviceBean SWITCH10_B) {
        this.SWITCH10_B = SWITCH10_B;
    }

    public void setSWITCH11_B(DeviceBean SWITCH11_B) {
        this.SWITCH11_B = SWITCH11_B;
    }

    public void setSWITCH12_B(DeviceBean SWITCH12_B) {
        this.SWITCH12_B = SWITCH12_B;
    }

    public void setSWITCH13_B(DeviceBean SWITCH13_B) {
        this.SWITCH13_B = SWITCH13_B;
    }

    public void setSWITCH14_B(DeviceBean SWITCH14_B) {
        this.SWITCH14_B = SWITCH14_B;
    }

    public void setSWITCH15_B(DeviceBean SWITCH15_B) {
        this.SWITCH15_B = SWITCH15_B;
    }

    public DeviceBean getSHUTTER3() {
        return SHUTTER3;
    }

    public DeviceBean getSHUTTER1() {
        return SHUTTER1;
    }

    public DeviceBean getSHUTTER2() {
        return SHUTTER2;
    }

    public void setSHUTTER1(DeviceBean SHUTTER1) {
        this.SHUTTER1 = SHUTTER1;
    }

    public void setSHUTTER2(DeviceBean SHUTTER2) {
        this.SHUTTER2 = SHUTTER2;
    }

    public void setSHUTTER3(DeviceBean SHUTTER3) {
        this.SHUTTER3 = SHUTTER3;
    }

    public void setSWITCH5(IThingDevice SWITCH5) {
        this.SWITCH5 = SWITCH5;
    }

    public void setSWITCH6(IThingDevice SWITCH6) {
        this.SWITCH6 = SWITCH6;
    }

    public void setSWITCH7(IThingDevice SWITCH7) {
        this.SWITCH7 = SWITCH7;
    }

    public void setSWITCH8(IThingDevice SWITCH8) {
        this.SWITCH8 = SWITCH8;
    }

    public void setSWITCH9(IThingDevice SWITCH9) {
        this.SWITCH9 = SWITCH9;
    }

    public void setSWITCH10(IThingDevice SWITCH10) {
        this.SWITCH10 = SWITCH10;
    }

    public void setSWITCH11(IThingDevice SWITCH11) {
        this.SWITCH11 = SWITCH11;
    }

    public void setSWITCH12(IThingDevice SWITCH12) {
        this.SWITCH12 = SWITCH12;
    }

    public void setSWITCH13(IThingDevice SWITCH13) {
        this.SWITCH13 = SWITCH13;
    }

    public void setSWITCH14(IThingDevice SWITCH14) {
        this.SWITCH14 = SWITCH14;
    }

    public void setSWITCH15(IThingDevice SWITCH15) {
        this.SWITCH15 = SWITCH15;
    }

    public void setLOCK_B(DeviceBean LOCK_B) {
        this.LOCK_B = LOCK_B;
    }

    public DeviceBean getIR_B() {
        return IR_B;
    }

    public IThingDevice getIR() {
        return IR;
    }
    public DeviceBean getIR_BControl1() {
        return IR_BControl1;
    }

    public void setIR_BControl1(DeviceBean IR_BControl) {
        this.IR_BControl1 = IR_BControl;
    }
    public DeviceBean getIR_BControl2() {
        return IR_BControl2;
    }

    public void setIR_BControl2(DeviceBean IR_BControl) {
        this.IR_BControl2 = IR_BControl;
    }
    public DeviceBean getIR_BControl3() {
        return IR_BControl3;
    }

    public void setIR_BControl3(DeviceBean IR_BControl) {
        this.IR_BControl3 = IR_BControl;
    }
    public DeviceBean getIR_BControl4() {
        return IR_BControl4;
    }

    public void setIR_BControl4(DeviceBean IR_BControl) {
        this.IR_BControl4 = IR_BControl;
    }

    public void setIR_B(DeviceBean IR_B) {
        this.IR_B = IR_B;
    }

    public void setIR(IThingDevice IR) {
        this.IR = IR;
    }

    public void setSERVICE2_B(DeviceBean SERVICE2_B) {
        this.SERVICE2_B = SERVICE2_B;
    }

    public void setSERVICE2(IThingDevice SERVICE2) {
        this.SERVICE2 = SERVICE2;
    }

    public void setPOWER(IThingDevice POWER) {
        this.POWER = POWER;
    }

    public void setAC(IThingDevice AC) {
        this.AC = AC;
    }

    public void setGATEWAY(IThingDevice GATEWAY) {
        this.GATEWAY = GATEWAY;
    }

    public void setDOORSENSOR(IThingDevice DOORSENSOR) {
        this.DOORSENSOR = DOORSENSOR;
    }

    public void setMOTIONSENSOR(IThingDevice MOTIONSENSOR) {
        this.MOTIONSENSOR = MOTIONSENSOR;
    }

    public void setMOTIONSENSOR1(IThingDevice MOTIONSENSOR) {
        this.MOTIONSENSOR1 = MOTIONSENSOR;
    }

    public void setMOTIONSENSOR2(IThingDevice MOTIONSENSOR) {
        this.MOTIONSENSOR2 = MOTIONSENSOR;
    }

    public void setMOTIONSENSOR3(IThingDevice MOTIONSENSOR) {
        this.MOTIONSENSOR3 = MOTIONSENSOR;
    }

    public void setMOTIONSENSOR4(IThingDevice MOTIONSENSOR) {
        this.MOTIONSENSOR4 = MOTIONSENSOR;
    }

    public void setMOTIONSENSOR5(IThingDevice MOTIONSENSOR) {
        this.MOTIONSENSOR5 = MOTIONSENSOR;
    }

    public void setCURTAIN(IThingDevice CURTAIN) {
        this.CURTAIN = CURTAIN;
    }

    public void setSERVICE1(IThingDevice SERVICE) {
        this.SERVICE1 = SERVICE;
    }

    public void setSWITCH1(IThingDevice SWITCH1) {
        this.SWITCH1 = SWITCH1;
    }

    public void setSWITCH2(IThingDevice SWITCH2) {
        this.SWITCH2 = SWITCH2;
    }

    public void setSWITCH3(IThingDevice SWITCH3) {
        this.SWITCH3 = SWITCH3;
    }

    public void setSWITCH4(IThingDevice SWITCH4) {
        this.SWITCH4 = SWITCH4;
    }

    public void setLOCK(IThingDevice LOCK) {
        this.LOCK = LOCK;
    }

    public DeviceBean getPOWER_B() {
        return POWER_B;
    }

    public DeviceBean getAC_B() {
        return AC_B;
    }

    public DeviceBean getGATEWAY_B() {
        return GATEWAY_B;
    }

    public DeviceBean getDOORSENSOR_B() {
        return DOORSENSOR_B;
    }

    public DeviceBean getMOTIONSENSOR_B() {
        return MOTIONSENSOR_B;
    }
    public DeviceBean getMOTIONSENSOR_B1() {
        return MOTIONSENSOR_B1;
    }

    public DeviceBean getMOTIONSENSOR_B2() {
        return MOTIONSENSOR_B2;
    }

    public DeviceBean getMOTIONSENSOR_B3() {
        return MOTIONSENSOR_B3;
    }

    public DeviceBean getMOTIONSENSOR_B4() {
        return MOTIONSENSOR_B4;
    }

    public DeviceBean getMOTIONSENSOR_B5() {
        return MOTIONSENSOR_B5;
    }

    public DeviceBean getCURTAIN_B() {
        return CURTAIN_B;
    }

    public DeviceBean getSERVICE1_B() {
        return SERVICE1_B;
    }

    public DeviceBean getSERVICE2_B() {
        return SERVICE2_B;
    }

    public DeviceBean getSWITCH1_B() {
        return SWITCH1_B;
    }

    public DeviceBean getSWITCH2_B() {
        return SWITCH2_B;
    }

    public DeviceBean getSWITCH3_B() {
        return SWITCH3_B;
    }

    public DeviceBean getSWITCH4_B() {
        return SWITCH4_B;
    }

    public DeviceBean getSWITCH5_B() {
        return SWITCH5_B;
    }

    public DeviceBean getSWITCH6_B() {
        return SWITCH6_B;
    }

    public DeviceBean getSWITCH7_B() {
        return SWITCH7_B;
    }

    public DeviceBean getSWITCH8_B() {
        return SWITCH8_B;
    }

    public DeviceBean getSWITCH9_B() {
        return SWITCH9_B;
    }

    public DeviceBean getSWITCH10_B() {
        return SWITCH10_B;
    }

    public DeviceBean getSWITCH11_B() {
        return SWITCH11_B;
    }

    public DeviceBean getSWITCH12_B() {
        return SWITCH12_B;
    }

    public DeviceBean getSWITCH13_B() {
        return SWITCH13_B;
    }

    public DeviceBean getSWITCH14_B() {
        return SWITCH14_B;
    }

    public DeviceBean getSWITCH15_B() {
        return SWITCH15_B;
    }

    public IThingDevice getSWITCH5() {
        return SWITCH5;
    }

    public IThingDevice getSWITCH6() {
        return SWITCH6;
    }

    public IThingDevice getSWITCH7() {
        return SWITCH7;
    }

    public IThingDevice getSWITCH8() {
        return SWITCH8;
    }

    public IThingDevice getSWITCH9() {
        return SWITCH9;
    }

    public IThingDevice getSWITCH10() {
        return SWITCH10;
    }

    public IThingDevice getSWITCH11() {
        return SWITCH11;
    }

    public IThingDevice getSWITCH12() {
        return SWITCH12;
    }

    public IThingDevice getSWITCH13() {
        return SWITCH13;
    }

    public IThingDevice getSWITCH14() {
        return SWITCH14;
    }

    public IThingDevice getSWITCH15() {
        return SWITCH15;
    }

    public DeviceBean getLOCK_B() {
        return LOCK_B;
    }

    public IThingDevice getPOWER() {
        return POWER;
    }

    public IThingDevice getAC() {
        return AC;
    }

    public IThingDevice getGATEWAY() {
        return GATEWAY;
    }

    public IThingDevice getDOORSENSOR() {
        return DOORSENSOR;
    }

    public IThingDevice getMOTIONSENSOR1() {
        return MOTIONSENSOR1;
    }
    public IThingDevice getMOTIONSENSOR2() {
        return MOTIONSENSOR2;
    }
    public IThingDevice getMOTIONSENSOR3() {
        return MOTIONSENSOR3;
    }
    public IThingDevice getMOTIONSENSOR4() {
        return MOTIONSENSOR4;
    }
    public IThingDevice getMOTIONSENSOR5() {
        return MOTIONSENSOR5;
    }

    public IThingDevice getCURTAIN() {
        return CURTAIN;
    }

    public IThingDevice getSERVICE1() {
        return SERVICE1;
    }

    public IThingDevice getSERVICE2() {
        return SERVICE2;
    }

    public IThingDevice getSWITCH1() {
        return SWITCH1;
    }

    public IThingDevice getSWITCH2() {
        return SWITCH2;
    }

    public IThingDevice getSWITCH3() {
        return SWITCH3;
    }

    public IThingDevice getSWITCH4() {
        return SWITCH4;
    }

    public IThingDevice getLOCK() {
        return LOCK;
    }

    public IThingGateway getWiredZBGateway() {
        return WiredZBGateway;
    }

    public void setWiredZBGateway(IThingGateway wiredZBGateway) {
        WiredZBGateway = wiredZBGateway;
    }

    public void setLock(LockObj lock) {
        Lock = lock;
    }

    public LockObj getLock() {
        return Lock;
    }

    public static void sortRoomsByNumber(List<Room> room) {
        for (int i = 0; i < room.size(); i++) {
            for (int j = 1; j < (room.size() - i); j++) {
                if (room.get(j - 1).RoomNumber > room.get(j).RoomNumber || (room.get(j - 1).RoomNumber == room.get(j).RoomNumber && !room.get(j - 1).isSuite && room.get(j).isSuite)) {
                    Collections.swap(room, j, j - 1);
                }
            }
        }
    }

    public void setDoorSensorStatus(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomDoorSensorInstalled";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.e("doorSensor" , response);
                try {
                    JSONObject res = new JSONObject(response);
                    if (res.getString("result").equals("success")) {
                        Log.e("doorSensor" , "doorSensor updated successfully");
                    }
                    else {
                        Log.e("doorSensor" , "doorSensor update failed "+res.getString("error"));
                    }
                } catch (JSONException e) {
                    Log.e("doorSensor" , "doorSensor update failed "+e);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.e("doorSensor" , "doorSensor update failed "+error.toString());
            }
        })
        {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id",id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setServiceSwitchStatus(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomServiceSwitchInstalled";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.e("serviceSwitch" , response);
                try {
                    JSONObject res = new JSONObject(response);
                    if (res.getString("result").equals("success")) {
                        Log.e("serviceSwitch" , "serviceSwitch updated successfully");
                    }
                    else {
                        Log.e("serviceSwitch" , "serviceSwitch update failed "+res.getString("error"));
                    }
                } catch (JSONException e) {
                    Log.e("serviceSwitch" , "serviceSwitch update failed "+e);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.e("serviceSwitch" , "serviceSwitch update failed "+error.toString());
            }
        }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setThermostatStatus(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomThermostatInstalled";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.e("thermostat" , response);
                try {
                    JSONObject res = new JSONObject(response);
                    if (res.getString("result").equals("success")) {
                        Log.e("thermostat" , "thermostat updated successfully");
                    }
                    else {
                        Log.e("thermostat" , "thermostat update failed "+res.getString("error"));
                    }
                } catch (JSONException e) {
                    Log.e("thermostat" , "thermostat update failed "+e);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.e("thermostat" , "thermostat update failed "+error.toString());
            }
        }) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setPowerSwitchStatus(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomPowerSwitchInstalled";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.e("power " , response);
                try {
                    JSONObject res = new JSONObject(response);
                    if (res.getString("result").equals("success")) {
                        Log.e("power " , "power updated successfully");
                    }
                    else {
                        Log.e("power " , "power update failed "+res.getString("error"));
                    }
                } catch (JSONException e) {
                    Log.e("power " , "power update failed "+e);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.e("power " , "power update failed "+error.toString());
            }
        })
        {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setCurtainSwitchStatus(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomCurtainInstalled";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.e("curtain" , response);
                try {
                    JSONObject res = new JSONObject(response);
                    if (res.getString("result").equals("success")) {
                        Log.e("curtain" , "curtain updated successfully");
                    }
                    else {
                        Log.e("curtain" , "curtain update failed "+res.getString("error"));
                    }
                } catch (JSONException e) {
                    Log.e("curtain" , "curtain update failed "+e);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.e("curtain" , "curtain update failed "+error.toString());
            }
        }) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<String,String>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setMotionSensorStatus(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomMotionSensorInstalled";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("motion" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("motion" , "motion updated successfully");
                }
                else {
                    Log.e("motion" , "motion update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("motion" , "motion update failed "+e);
            }
        }, error -> Log.e("motion" , "motion update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch1Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch1Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("switch1" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("switch1" , "switch1 updated successfully");
                }
                else {
                    Log.e("switch1" , "switch1 update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("switch1" , "switch1 update failed "+e);
            }
        }, error -> Log.e("switch1" , "switch1 update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch2Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch2Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("switch2" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("switch2" , "switch2 updated successfully");
                }
                else {
                    Log.e("switch2" , "switch2 update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("switch2" , "switch2 update failed "+e);
            }
        }, error -> Log.e("switch2" , "switch2 update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch3Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch3Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("switch3" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("switch3" , "switch3 updated successfully");
                }
                else {
                    Log.e("switch3" , "switch3 update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("switch3" , "switch3 update failed "+e);
            }
        }, error -> Log.e("switch3" , "switch3 update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch4Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch4Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("switch4" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("switch4" , "switch4 updated successfully");
                }
                else {
                    Log.e("switch4" , "switch4 update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("switch4" , "switch4 update failed "+e);
            }
        }, error -> Log.e("switch4" , "switch4 update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch5Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch5Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("switch5" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("switch5" , "switch5 updated successfully");
                }
                else {
                    Log.e("switch5" , "switch5 update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("switch5" , "switch5 update failed "+e);
            }
        }, error -> Log.e("switch5" , "switch5 update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch6Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch4Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("switch4" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("switch4" , "switch4 updated successfully");
                }
                else {
                    Log.e("switch4" , "switch4 update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("switch4" , "switch4 update failed "+e);
            }
        }, error -> Log.e("switch4" , "switch4 update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch7Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch4Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, response -> {
            Log.e("switch4" , response);
            try {
                JSONObject res = new JSONObject(response);
                if (res.getString("result").equals("success")) {
                    Log.e("switch4" , "switch4 updated successfully");
                }
                else {
                    Log.e("switch4" , "switch4 update failed "+res.getString("error"));
                }
            } catch (JSONException e) {
                Log.e("switch4" , "switch4 update failed "+e);
            }
        }, error -> Log.e("switch4" , "switch4 update failed "+error.toString())) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setSwitch8Status(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomSwitch4Installed";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.e("switch4" , response);
                try {
                    JSONObject res = new JSONObject(response);
                    if (res.getString("result").equals("success")) {
                        Log.e("switch4" , "switch4 updated successfully");
                    }
                    else {
                        Log.e("switch4" , "switch4 update failed "+res.getString("error"));
                    }
                } catch (JSONException e) {
                    e.printStackTrace();
                    Log.e("switch4" , "switch4 update failed "+e);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.e("switch4" , "switch4 update failed "+error.toString());
            }
        }) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }

    public void setZBGatewayStatus(final String id, final String status, Context c) {
if (isSuite) {
            return;
        }
        String url = App.THE_PROJECT.url + "roomsManagement/modifyRoomGatewayInstalled";
        StringRequest tabR = new GrmsRequest(Request.Method.POST, url, new Response.Listener<String>() {
            @Override
            public void onResponse(String response) {
                Log.e("gateway" , response);
                try {
                    JSONObject res = new JSONObject(response);
                    if (res.getString("result").equals("success")) {
                        Log.e("gateway" , "gateway updated successfully");
                    }
                    else {
                        Log.e("gateway" , "gateway update failed "+res.getString("error"));
                    }
                } catch (JSONException e) {
                    e.printStackTrace();
                    Log.e("gateway" , "gateway update failed "+e);
                }
            }
        }, new Response.ErrorListener() {
            @Override
            public void onErrorResponse(VolleyError error) {
                Log.e("gateway" , "gateway update failed "+error.toString());
            }
        }) {
            @Override
            protected Map<String, String> getParams()  {
                Map<String,String> Params = new HashMap<>();
                Params.put("room_id", id);
                Params.put("room_status" , status);
                return Params;
            }
        };
        Volley.newRequestQueue(c).add(tabR);
    }
    // the start of the names of its devices: 101 for a room, Suite301 for a suite
    public String namePrefix() {
        return isSuite ? "Suite" + SuiteNumber : String.valueOf(RoomNumber);
    }

    // its node under Rooms/B../F../ in the database
    public String fireNode() {
        return isSuite ? "S" + SuiteNumber : "R" + RoomNumber;
    }

    public String title() {
        return isSuite ? "Suite " + SuiteNumber : String.valueOf(RoomNumber);
    }

    // the room (or suite) a device belongs to, from the start of its name: Suite301Power -> Suite301, 101Power -> 101, "" when the name has none
    public static String prefixOfDevice(String name) {
        if (name == null) {
            return "";
        }
        if (name.startsWith("Suite")) {
            java.util.regex.Matcher m = java.util.regex.Pattern.compile("^Suite(\\d+)").matcher(name);
            return m.find() ? "Suite" + m.group(1) : "";
        }
        String[] letters = {"Z", "P", "M", "D", "S", "A", "C", "L"};
        for (String l : letters) {
            if (name.contains(l)) {
                return name.split(l)[0];
            }
        }
        return "";
    }

    public static Room forSuite(JSONObject s) throws JSONException {
        int number = s.getInt("SuiteNumber");
        Room r = new Room(s.getInt("id"), number, 0, s.optInt("Hotel", 1), s.getInt("Building"), s.getInt("BuildingId"), s.getInt("Floor"), s.getInt("FloorId"), "Suite", 0, number, s.getInt("id"), 0, 0, 0, "", 0, 0, 0, "",
                0, 0, 0, "", 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, "", "", 0, 0, 0, 0, 0, 0, 0, 0, 0, "", "", "");
        r.isSuite = true;
        r.suiteRooms = s.optString("Rooms", "");
        return r;
    }

    public boolean isRoomUnInstalled() {
        return GATEWAY_B == null;
    }

    public boolean searchDeviceInRoom(DeviceBean device) {
        List<DeviceBean> roomDevices = Room.getRoomDevices(this);
        for (DeviceBean d : roomDevices) {
            if (d.getDevId().equals(device.getDevId())) {
                return true;
            }
        }
        return false;
    }

    public boolean searchDeviceNameInRoom(String deviceName) {
        List<DeviceBean> roomDevices = Room.getRoomDevices(this);
        for (DeviceBean d : roomDevices) {
            if (d.getName().contains(deviceName)) {
                return true;
            }
        }
        return false;
    }

    public DeviceBean searchDeviceNameInRoomDevices(String deviceName) {
        List<DeviceBean> roomDevices = Room.getRoomDevices(this);
        for (DeviceBean d : roomDevices) {
            if (d.getName().equals(deviceName)) {
                return d;
            }
        }
        return null;
    }

    DeviceBean getDeviceByName(DeviceBean d) {
        String name = d.name;
        if (name.contains("Power")) {
            return getPOWER_B();
        }
        else if (name.contains("Gat")) {
            return getGATEWAY_B();
        }
        else if (name.contains("AC")) {
            return getAC_B();
        }
        else if (name.contains("Lock")) {
            return getLOCK_B();
        }
        else if (name.contains("ServiceSwitch2")) {
            return getSERVICE2_B();
        }
        else if (name.contains("ServiceSwitch")) {
            return getSERVICE1_B();
        }
        else if (name.contains("Switch1")) {
            return getSWITCH1_B();
        }
        else if (name.contains("Switch2")) {
            return getSWITCH2_B();
        }
        else if (name.contains("Switch3")) {
            return getSWITCH3_B();
        }
        else if (name.contains("Switch4")) {
            return getSWITCH4_B();
        }
        else if (name.contains("Switch5")) {
            return getSWITCH5_B();
        }
        else if (name.contains("Switch6")) {
            return getSWITCH6_B();
        }
        else if (name.contains("Switch7")) {
            return getSWITCH7_B();
        }
        else if (name.contains("Switch8")) {
            return getSWITCH8_B();
        }
        else if (name.contains("DoorSensor")) {
            return getDOORSENSOR_B();
        }
        else if (name.contains("MotionSensor1")) {
            return getMOTIONSENSOR_B1();
        }
        else if (name.contains("Curtain")) {
            return getCURTAIN_B();
        }
        else {
            return null;
        }
    }

    public void setRoomDeviceByName(String name,DeviceBean d) {
        if (name.contains("Power")) {
            setPOWER_B(d);
        }
        else if (name.contains("Gat")) {
            setGATEWAY_B(d);
        }
        else if (name.contains("AC")) {
            setAC_B(d);
        }
        else if (name.contains("Lock")) {
            setLOCK_B(d);
        }
        else if (name.contains("ServiceSwitch2")) {
            setSERVICE2_B(d);
        }
        else if (name.contains("ServiceSwitch")) {
            setSERVICE1_B(d);
        }
        else if (name.contains("Switch1")) {
            setSWITCH1_B(d);
        }
        else if (name.contains("Switch2")) {
            setSWITCH2_B(d);
        }
        else if (name.contains("Switch3")) {
            setSWITCH3_B(d);
        }
        else if (name.contains("Switch4")) {
            setSWITCH4_B(d);
        }
        else if (name.contains("Switch5")) {
            setSWITCH5_B(d);
        }
        else if (name.contains("Switch6")) {
            setSWITCH6_B(d);
        }
        else if (name.contains("Switch7")) {
            setSWITCH7_B(d);
        }
        else if (name.contains("Switch8")) {
            setSWITCH8_B(d);
        }
        else if (name.contains("DoorSensor")) {
            setDOORSENSOR_B(d);
        }
        else if (name.contains("MotionSensor1")) {
            setMOTIONSENSOR_B1(d);
        }
        else if (name.contains("MotionSensor2")) {
            setMOTIONSENSOR_B2(d);
        }
        else if (name.contains("MotionSensor3")) {
            setMOTIONSENSOR_B3(d);
        }
        else if (name.contains("MotionSensor4")) {
            setMOTIONSENSOR_B4(d);
        }
        else if (name.contains("MotionSensor5")) {
            setMOTIONSENSOR_B5(d);
        }
        else if (name.contains("Curtain")) {
            setCURTAIN_B(d);
        }
    }

    public void setRoomScenes(List<Mood> allMoods) {
        moods = new ArrayList<>();
        for (int i=0 ; i< allMoods.size(); i++) {

            Mood md = allMoods.get(i);
            String name = md.getName();
            String roomNumber = name.replaceAll("^([0-9]+).*", "$1");
            String nn = String.valueOf(RoomNumber);
            if (roomNumber.equals(nn)) {
                moods.add(md);
            }
        }
        //Log.d("bootingUp",RoomNumber+" moods: "+moods.size());
    }

    public void writeRoomMoodsToFB(FireBaseDB fireBaseDB) {
        try {
            DatabaseReference roomRef = fireBaseDB.makeRoomMoodsReference(this);
            for (Mood md : moods) {
                DatabaseReference moodRef = fireBaseDB.makeMoodReference(roomRef, md);
                md.writeMoodToFB(moodRef);
            }
        }
        catch (Exception e) {
            Log.d("bootingUp","writeRoomsMoodsToFB error "+e.getMessage());
        }
    }

    //
    // static functions
    public static Room searchRoomInList(List<Room>rooms , int roomNumber) {
        if (rooms != null) {
            for (int i = 0; i<rooms.size(); i++) {
                if (rooms.get(i).RoomNumber == roomNumber) {
                    return rooms.get(i);
                }
            }
        }
        return null ;
    }

    public static void powerOnRoom(final Room THEROOM, final Context c) {
        if (THEROOM.getPOWER() != null ) {
            THEROOM.getPOWER().publishDps("{\"1\": true,\"2\": true}", new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    Log.d("powerOn",error);
                    Toast.makeText(c, THEROOM.RoomNumber+" Power on failed "+error, Toast.LENGTH_SHORT).show();
                }
                @Override
                public void onSuccess() {
                    Log.d("powerOn","success");
                }
            });
        }
    }

    public static void powerOffRoom(final Room THEROOM, final Context c) {
        new Handler(Looper.getMainLooper()).post(new Runnable() {
            @Override
            public void run() {
                if (THEROOM.getPOWER() != null ) {
                    if (THEROOM.roomStatus == 2) {
                        if (App.ProjectVariables.PoweroffClientIn == 1) {
                            THEROOM.getPOWER().publishDps("{\"1\": false,\"2\": false}", new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    Log.d("powerOff",error);
                                    Toast.makeText(c, THEROOM.RoomNumber+" Power off 1 failed "+error, Toast.LENGTH_SHORT).show();
                                }
                                @Override
                                public void onSuccess() {
                                    Log.d("powerOff","success");
                                }
                            });
                        }
                    }
                    else {
                        THEROOM.getPOWER().publishDps("{\"1\": false,\"2\": false}", new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {
                                Log.d("powerOff",error);
                                Toast.makeText(c, THEROOM.RoomNumber+" Power off 1 failed "+error, Toast.LENGTH_SHORT).show();
                            }
                            @Override
                            public void onSuccess() {
                                Log.d("powerOff","success");
                            }
                        });
                    }
                }
            }
        });
    }

    public static void powerByCard(final Room THEROOM, final Context c) {
        new Handler(Looper.getMainLooper()).post(new Runnable() {
            @Override
            public void run() {
                if (THEROOM.getPOWER() != null ) {
                    THEROOM.getPOWER().publishDps("{\"1\": true,\"2\": false}", new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {
                            Log.d("powerCard",error);
                            Toast.makeText(c, THEROOM.RoomNumber+" Power bycard failed " + error, Toast.LENGTH_SHORT).show();
                        }
                        @Override
                        public void onSuccess() {
                            Log.d("powerCard","success");
                        }
                    });
                }
            }
        });
    }

    public static List<DeviceBean> getRoomDevices(Room room) {
        List<DeviceBean> devices = new ArrayList<>();
        if (room.getPOWER_B() != null) {
            devices.add(room.getPOWER_B());
        }
        if (room.getGATEWAY_B() != null) {
            devices.add(room.getGATEWAY_B());
        }
        if (room.getSERVICE1_B() != null) {
            devices.add(room.getSERVICE1_B());
        }
        if (room.getSERVICE2_B() != null) {
            devices.add(room.getSERVICE2_B());
        }
        if (room.getSWITCH1_B() != null) {
            devices.add(room.getSWITCH1_B());
        }
        if (room.getSWITCH2_B() != null) {
            devices.add(room.getSWITCH2_B());
        }
        if (room.getSWITCH3_B() != null) {
            devices.add(room.getSWITCH3_B());
        }
        if (room.getSWITCH4_B() != null) {
            devices.add(room.getSWITCH4_B());
        }
        if (room.getSWITCH5_B() != null) {
            devices.add(room.getSWITCH5_B());
        }
        if (room.getSWITCH6_B() != null) {
            devices.add(room.getSWITCH6_B());
        }
        if (room.getSWITCH7_B() != null) {
            devices.add(room.getSWITCH7_B());
        }
        if (room.getSWITCH8_B() != null) {
            devices.add(room.getSWITCH8_B());
        }
        if (room.getSWITCH9_B() != null) {
            devices.add(room.getSWITCH9_B());
        }
        if (room.getSWITCH10_B() != null) {
            devices.add(room.getSWITCH10_B());
        }
        if (room.getSWITCH11_B() != null) {
            devices.add(room.getSWITCH11_B());
        }
        if (room.getSWITCH12_B() != null) {
            devices.add(room.getSWITCH12_B());
        }
        if (room.getSWITCH13_B() != null) {
            devices.add(room.getSWITCH13_B());
        }
        if (room.getSWITCH14_B() != null) {
            devices.add(room.getSWITCH14_B());
        }
        if (room.getSWITCH15_B() != null) {
            devices.add(room.getSWITCH15_B());
        }
        if (room.getSHUTTER1() != null) {
            devices.add(room.getSHUTTER1());
        }
        if (room.getSHUTTER2() != null) {
            devices.add(room.getSHUTTER2());
        }
        if (room.getSHUTTER3() != null) {
            devices.add(room.getSHUTTER3());
        }
        if (room.getDOORSENSOR_B() != null) {
            devices.add(room.getDOORSENSOR_B());
        }
        if (room.getMOTIONSENSOR_B() != null) {
            devices.add(room.getMOTIONSENSOR_B());
        }
        if (room.getMOTIONSENSOR_B1() != null) {
            devices.add(room.getMOTIONSENSOR_B1());
        }
        if (room.getMOTIONSENSOR_B2() != null) {
            devices.add(room.getMOTIONSENSOR_B2());
        }
        if (room.getMOTIONSENSOR_B3() != null) {
            devices.add(room.getMOTIONSENSOR_B3());
        }
        if (room.getMOTIONSENSOR_B4() != null) {
            devices.add(room.getMOTIONSENSOR_B4());
        }
        if (room.getMOTIONSENSOR_B5() != null) {
            devices.add(room.getMOTIONSENSOR_B5());
        }
        if (room.getLOCK_B() != null) {
            devices.add(room.getLOCK_B());
        }
        if (room.getAC_B() != null) {
            devices.add(room.getAC_B());
        }
        if (room.getCURTAIN_B() != null) {
            devices.add(room.getCURTAIN_B());
        }
        if (room.getIR_B() != null) {
            devices.add(room.getIR_B());
        }
        if (room.getIR_BControl1() != null) {
            devices.add(room.getIR_BControl1());
        }
        if (room.getIR_BControl2() != null) {
            devices.add(room.getIR_BControl2());
        }
        if (room.getIR_BControl3() != null) {
            devices.add(room.getIR_BControl3());
        }
        if (room.getIR_BControl4() != null) {
            devices.add(room.getIR_BControl4());
        }
        return devices;
    }

    public static void searchRoomInHome(CheckInHome homeBean , final Room room, final SearchHomeCallBack callBack) {
        ThingHomeSdk.newHomeInstance(homeBean.Home.getHomeId()).getHomeDetail(new IThingHomeResultCallback() {
            @Override
            public void onSuccess(HomeBean bean) {
                List<DeviceBean> roomDevices = Room.getRoomDevices(room);
                f1:
                for (DeviceBean rd : roomDevices) {
                    for (DeviceBean d : bean.getDeviceList()) {
                        if (rd.devId.equals(d.devId)) {
                            callBack.onSuccess(true);
                            break f1;
                        }
                    }
                }
                callBack.onSuccess(false);
            }

            @Override
            public void onError(String errorCode, String errorMsg) {
                callBack.onFail(errorMsg);
            }
        });
    }

    public static void getRoomHome(Room room, final List<CheckInHome> homes, final HomeBeanCallBack callBack) {
       for (int i=0;i<homes.size();i++) {
           final int finalI = i;
           Room.searchRoomInHome(homes.get(i), room, new SearchHomeCallBack() {
               @Override
               public void onSuccess(boolean result) {
                   if (result) {
                       callBack.onSuccess(homes.get(finalI).Home);
                   }
               }

               @Override
               public void onFail(String error) {
                    callBack.onFail(error);
               }
           });
       }
    }

    public static void setRoomsScenes(List<Mood> moods,List<Room> rooms) {
        for (Room r : rooms) {
            if (!r.isSuite) {
                r.setRoomScenes(moods);
            }
        }
        Log.d("bootingUp","setRoomsScenes finish");
    }

    public static void writeRoomsMoodsToFB(List<Room> rooms,FireBaseDB fireBaseDB) {
        for (Room r : rooms) {
            if (!r.isSuite) {
                r.writeRoomMoodsToFB(fireBaseDB);
            }
        }
        Log.d("bootingUp","writeRoomsMoodsToFB finish");
    }
}
