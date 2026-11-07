package com.ratco.checkin.Classes;

import com.ratco.checkin.Api.GrmsRequest;
import android.util.Log;
import android.widget.TextView;

import androidx.annotation.NonNull;

import com.android.volley.Request;
import com.android.volley.RequestQueue;
import com.android.volley.toolbox.StringRequest;
import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.Classes.Devices.CheckInIRControl;
import com.ratco.checkin.Classes.Devices.CheckInWindowSensor;
import com.ratco.checkin.Classes.Devices.CheckinAC;
import com.ratco.checkin.Classes.Devices.CheckinCurtain;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Classes.Devices.CheckinDoorSensor;
import com.ratco.checkin.Classes.Devices.CheckinGateway;
import com.ratco.checkin.Classes.Devices.CheckinLock;
import com.ratco.checkin.Classes.Devices.CheckinMotionSensor;
import com.ratco.checkin.Classes.Devices.CheckinPower;
import com.ratco.checkin.Classes.Devices.CheckinServiceSwitch;
import com.ratco.checkin.Classes.Devices.CheckinShutter;
import com.ratco.checkin.Classes.Devices.CheckinSwitch;
import com.ratco.checkin.Classes.Enumes.DeviceTypes;
import com.ratco.checkin.Classes.Enumes.MotionSensorsTypes;
import com.ratco.checkin.Interfaces.ACListener;
import com.ratco.checkin.Interfaces.CurtainListener;
import com.ratco.checkin.Interfaces.DoorListener;
import com.ratco.checkin.Interfaces.GetReservationType;
import com.ratco.checkin.Interfaces.IRControlListener;
import com.ratco.checkin.Interfaces.LockListener;
import com.ratco.checkin.Interfaces.MotionListener;
import com.ratco.checkin.Interfaces.PowerListener;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.RequestOrder;
import com.ratco.checkin.Interfaces.ServiceListener;
import com.ratco.checkin.Interfaces.ShutterListener;
import com.ratco.checkin.Interfaces.SwitchListener;
import com.ratco.checkin.MyApp;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneCondition;
import com.thingclips.smart.home.sdk.bean.scene.SceneTask;
import com.thingclips.smart.home.sdk.bean.scene.condition.rule.BoolRule;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONException;
import org.json.JSONObject;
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

public class Room extends Bed {
    String defaultImage = "https://images.tuyaeu.com/smart/rule/cover/starry.png";
    public int id ; // from server
    public int RoomNumber ; // from server
    public int Status ; // from server
    public int hotel ; // from server
    public int building_id ; // from server
    public int floor_id ; // from server
    public String RoomType ; // from server
    public int SuiteStatus ; // from server/**/
    public int SuiteNumber ; // from server
    public int SuiteId ; // from server
    public int ReservationNumber ; // from server
    public int roomStatus ; // from server
    public int ClientIn ; // from firebase
    public String message ; // from firebase
    public int selected ; // from firebase
    public int loading ; // from firebase
    public int Tablet ; // from server
    public String dep ; // from firebase
    public long Cleanup ; // from firebase
    public long Laundry ; // from firebase
    public long RoomService ; // from firebase
    public String RoomServiceText ; // from firebase
    public long Checkout ; // from firebase
    public long Restaurant ; // from firebase
    public int Facility ; // from server
    public long SOS ; // from firebase
    public long DND ; // from firebase
    public int online ; // from firebase
    public int powerStatus ; // from firebase
    public int curtainStatus ; // from firebase
    public int doorStatus ; // from firebase
    static int addCleanupCounter = 1 , cancelOrderCounter = 1 , addLaundryCounter = 1 , addCheckoutCounter = 1;

    public HomeBean RoomHome;
    ValueEventListener roomStatusListener,clientInListener,firstDoorOpenListener;

    public boolean byLink = false; // from firebase
    public String token ; // from server
    public Building building;
    public Floor floor;
    public List<CheckinSwitch> switches;
    List<CheckinServiceSwitch> services;
    CheckinPower power;
    List<CheckinGateway> gateways;
    List<CheckinAC> acs;
    List<CheckinDoorSensor> doorSensors;
    List<CheckInWindowSensor> windowSensors;
    List<CheckinCurtain> curtains;
    List<CheckInIRControl> irControls;
    public List<CheckinMotionSensor> motionSensors;
    List<CheckinLock> locks;
    List<CheckinShutter> shutters;
    List<NormalScene> scenes;
    public DatabaseReference fireRoom , devicesControlReference , devicesDataReference ;
    Timer acScenarioTimer , doorWarningTimer , electricTimer , pathRoomLightTimer , windowTimer, somebodyTimer, lightsOffTimer;
    TimerTask pathRoomLightsTask;
    boolean acScenarioStarted = false , firstDoorOpen = false , powerScene = false , somebody = false;
    String FirstRunDevices = "firstRunDevices";
    int pathRoomScheduleTime = 25;
    int powerScenarioTimeInMinutes = 30;
    long doorClosedAt = 0;
    volatile boolean presenceChecking = false;
    Timer powerOffTimer;
    int somebodyTimerCheckInMinutes = 1;


    // constructors
    public Room(int id, int roomNumber, int status, int hotel, int building_id, int floor_id, String roomType, int suiteStatus, int suiteNumber, int suiteId, int reservationNumber, int roomStatus, int clientIn, String message, int selected, int loading, int tablet, String dep, int cleanup, int laundry, int roomService, String roomServiceText, int checkout, int restaurant, int miniBarCheck, int facility, int SOS, int DND, int online, String lockGateway, String lockName, int powerStatus, int curtainStatus, int doorStatus, String token) {
        this.id = id;
        RoomNumber = roomNumber;
        Status = status;
        this.hotel = hotel;
        this.building_id = building_id;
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
        Facility = facility;
        this.SOS = SOS;
        this.DND = DND;
        this.online = online;
        this.powerStatus = powerStatus;
        this.curtainStatus = curtainStatus;
        this.doorStatus = doorStatus;
        this.token = token;
    }

    public Room(int id, int roomNumber, int status, int hotel, int building_id, int floor_id, String roomType, int suiteStatus, int suiteNumber, int suiteId, int reservationNumber, int roomStatus, int tablet, int facility) {
        this.id = id;
        RoomNumber = roomNumber;
        Status = status;
        this.hotel = hotel;
        this.building_id = building_id;
        this.floor_id = floor_id;
        RoomType = roomType;
        SuiteStatus = suiteStatus;
        SuiteNumber = suiteNumber;
        SuiteId = suiteId;
        ReservationNumber = reservationNumber;
        this.roomStatus = roomStatus;
        Tablet = tablet;
        Facility = facility;
    }

    public Room(JSONObject jsonRoom) throws JSONException {
        this.id = jsonRoom.getInt("id");
        this.building_id = jsonRoom.getInt("building_id");
        this.floor_id = jsonRoom.getInt("floor_id");
        this.hotel = jsonRoom.getInt("hotel");
        this.ReservationNumber = jsonRoom.getInt("ReservationNumber");
        this.Restaurant = jsonRoom.getInt("Restaurant");
        this.RoomNumber = jsonRoom.getInt("RoomNumber");
        this.RoomType = jsonRoom.getString("RoomType");
        this.Status = jsonRoom.getInt("Status");
        this.SuiteId = jsonRoom.getInt("SuiteId");
        this.SuiteNumber = jsonRoom.getInt("SuiteNumber");
        this.SuiteStatus = jsonRoom.getInt("SuiteStatus");
        this.token = jsonRoom.optString("token", "");
        this.Tablet = jsonRoom.getInt("Tablet");
        this.Facility = jsonRoom.getInt("Facility");
        this.roomStatus = jsonRoom.getInt("roomStatus");
    }


    // is has device functions
    public boolean isHasAC() {
        return acs != null && !acs.isEmpty();
    }
    public boolean isHasPower() {
        return power != null;
    }
    public boolean isHasLock() {
        return locks != null && !locks.isEmpty();
    }
    public boolean isHasMotion() {
        return motionSensors != null && !motionSensors.isEmpty();
    }
    public boolean isHasDoorSensor() {
        return doorSensors != null && !doorSensors.isEmpty();
    }
    public boolean isHasWindowSensor() {
        return windowSensors != null && !windowSensors.isEmpty();
    }
    public boolean isHasGateway() {
        return gateways != null && !gateways.isEmpty();
    }
    public boolean isHasSwitch() {
        return switches != null && !switches.isEmpty();
    }
    public boolean isHasCurtain() {
        return curtains != null && !curtains.isEmpty();
    }
    public boolean isHasShutter() {
        return shutters != null && !shutters.isEmpty();
    }
    public boolean isHasServiceSwitch() {
        return services != null && !services.isEmpty();
    }
    public boolean isHasIRControl() {
        return irControls != null && !irControls.isEmpty();
    }



    // get Device functions
    public CheckinLock getRoomLock() {
        return locks.get(0);
    }
    public CheckinGateway getRoomGateway() {
        if (isHasGateway()) {
            return gateways.get(0);
        }
        return null;
    }
    public CheckinDoorSensor getMainRoomDoorSensor() {
        return doorSensors.get(0);
    }
    public CheckinServiceSwitch getMainServiceSwitch() {
        if (isHasServiceSwitch()) {
            return services.get(0);
        }
        return null;
    }
    public CheckinPower getPowerModule() {
        return power;
    }
    public List<CheckinCurtain> getCurtains() {
        return curtains;
    }



    // room set functions
    public void setRoomBuilding(List<Building> buildings) {
        for (Building b:buildings) {
            if (b.id == building_id) {
                building = b;
                break;
            }
        }
    }
    public void setRoomFloor(List<Floor> floors) {
        for (Floor f:floors) {
            if (f.id == floor_id) {
                floor = f;
                break;
            }
        }
    }
    public void setFireRoom(PROJECT p,FirebaseDatabase database) {
        fireRoom = database.getReference(p.projectName+"/Rooms/B"+building.buildingNo+"/F"+floor.floorNumber+"/R"+RoomNumber);
        devicesControlReference = database.getReference(p.projectName+"/Devices/"+RoomNumber);
        devicesDataReference = database.getReference(p.projectName+"/DevicesData/"+RoomNumber);
        fireRoom.addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.child("DND").getValue() != null) {
                    DND = Long.parseLong(Objects.requireNonNull(snapshot.child("DND").getValue()).toString());
                }
                else {
                    fireRoom.child("DND").setValue(0);
                }
                if (snapshot.child("Cleanup").getValue() != null) {
                    Cleanup = Long.parseLong(Objects.requireNonNull(snapshot.child("Cleanup").getValue()).toString());
                }
                else {
                    fireRoom.child("Cleanup").setValue(0);
                }
                if (snapshot.child("Laundry").getValue() != null) {
                    Laundry = Long.parseLong(Objects.requireNonNull(snapshot.child("Laundry").getValue()).toString());
                }
                else {
                    fireRoom.child("Laundry").setValue(0);
                }
                if (snapshot.child("RoomService").getValue() != null) {
                    RoomService = Long.parseLong(Objects.requireNonNull(snapshot.child("RoomService").getValue()).toString());
                }
                else {
                    fireRoom.child("RoomService").setValue(0);
                }
                if (snapshot.child("SOS").getValue() != null) {
                    SOS = Long.parseLong(Objects.requireNonNull(snapshot.child("SOS").getValue()).toString());
                }
                else {
                    fireRoom.child("SOS").setValue(0);
                }
                if (snapshot.child("Checkout").getValue() != null) {
                    Checkout = Long.parseLong(Objects.requireNonNull(snapshot.child("Checkout").getValue()).toString());
                }
                else {
                    fireRoom.child("Checkout").setValue(0);
                }
                if (snapshot.child("Restaurant").getValue() != null) {
                    Restaurant = Long.parseLong(Objects.requireNonNull(snapshot.child("Restaurant").getValue()).toString());
                }
                else {
                    fireRoom.child("Restaurant").setValue(0);
                }
                if (snapshot.child("ClientIn").getValue() != null) {
                    ClientIn = Integer.parseInt(Objects.requireNonNull(snapshot.child("ClientIn").getValue()).toString());
                }
                else {
                    fireRoom.child("ClientIn").setValue(0);
                }
                if (snapshot.child("selected").getValue() != null) {
                    selected = Integer.parseInt(Objects.requireNonNull(snapshot.child("selected").getValue()).toString());
                }
                else {
                    fireRoom.child("selected").setValue(0);
                }
                if (snapshot.child("loading").getValue() != null) {
                    loading = Integer.parseInt(Objects.requireNonNull(snapshot.child("loading").getValue()).toString());
                }
                else {
                    fireRoom.child("loading").setValue(0);
                }
                if (snapshot.child("online").getValue() != null) {
                    online = Integer.parseInt(Objects.requireNonNull(snapshot.child("online").getValue()).toString());
                }
                else {
                    fireRoom.child("online").setValue(0);
                }
                if (snapshot.child("powerStatus").getValue() != null) {
                    powerStatus = Integer.parseInt(Objects.requireNonNull(snapshot.child("powerStatus").getValue()).toString());
                }
                else {
                    //fireRoom.child("powerStatus").setValue(0);
                }
                if (snapshot.child("curtainStatus").getValue() != null) {
                    curtainStatus = Integer.parseInt(Objects.requireNonNull(snapshot.child("curtainStatus").getValue()).toString());
                }
                else {
                    fireRoom.child("curtainStatus").setValue(0);
                }
                if (snapshot.child("doorStatus").getValue() != null) {
                    doorStatus = Integer.parseInt(Objects.requireNonNull(snapshot.child("doorStatus").getValue()).toString());
                }
                else {
                    fireRoom.child("doorStatus").setValue(0);
                }
                if (snapshot.child("reservationType").getValue() != null) {
                    byLink = Integer.parseInt(Objects.requireNonNull(snapshot.child("reservationType").getValue()).toString()) == 1;
                }
                else {
                    fireRoom.child("reservationType").setValue(0);
                }
                if (snapshot.child("RoomServiceText").getValue() != null) {
                    RoomServiceText = Objects.requireNonNull(snapshot.child("RoomServiceText").getValue()).toString();
                }
                else {
                    fireRoom.child("RoomServiceText").setValue(0);
                }
                if (snapshot.child("dep").getValue() != null) {
                    dep = Objects.requireNonNull(snapshot.child("dep").getValue()).toString();
                }
                else {
                    fireRoom.child("dep").setValue(0);
                }
                if (snapshot.child("message").getValue() != null) {
                    message = Objects.requireNonNull(snapshot.child("message").getValue()).toString();
                }
                else {
                    fireRoom.child("dep").setValue("");
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }
    public void setFireRoom(FirebaseDatabase database) {
        fireRoom = database.getReference(MyApp.My_PROJECT.projectName+"/Rooms/B"+building.buildingNo+"/F"+floor.floorNumber+"/R"+RoomNumber);
        devicesControlReference = database.getReference(MyApp.My_PROJECT.projectName+"/Devices/"+RoomNumber);
        devicesDataReference = database.getReference(MyApp.My_PROJECT.projectName+"/DevicesData/"+RoomNumber);
        fireRoom.addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.child("DND").getValue() != null) {
                    DND = Long.parseLong(Objects.requireNonNull(snapshot.child("DND").getValue()).toString());
                }
                else {
                    fireRoom.child("DND").setValue(0);
                }
                if (snapshot.child("Cleanup").getValue() != null) {
                    Cleanup = Long.parseLong(Objects.requireNonNull(snapshot.child("Cleanup").getValue()).toString());
                }
                else {
                    fireRoom.child("Cleanup").setValue(0);
                }
                if (snapshot.child("Laundry").getValue() != null) {
                    Laundry = Long.parseLong(Objects.requireNonNull(snapshot.child("Laundry").getValue()).toString());
                }
                else {
                    fireRoom.child("Laundry").setValue(0);
                }
                if (snapshot.child("RoomService").getValue() != null) {
                    RoomService = Long.parseLong(Objects.requireNonNull(snapshot.child("RoomService").getValue()).toString());
                }
                else {
                    fireRoom.child("RoomService").setValue(0);
                }
                if (snapshot.child("SOS").getValue() != null) {
                    SOS = Long.parseLong(Objects.requireNonNull(snapshot.child("SOS").getValue()).toString());
                }
                else {
                    fireRoom.child("SOS").setValue(0);
                }
                if (snapshot.child("Checkout").getValue() != null) {
                    Checkout = Long.parseLong(Objects.requireNonNull(snapshot.child("Checkout").getValue()).toString());
                }
                else {
                    fireRoom.child("Checkout").setValue(0);
                }
                if (snapshot.child("Restaurant").getValue() != null) {
                    Restaurant = Long.parseLong(Objects.requireNonNull(snapshot.child("Restaurant").getValue()).toString());
                }
                else {
                    fireRoom.child("Restaurant").setValue(0);
                }
                if (snapshot.child("ClientIn").getValue() != null) {
                    ClientIn = Integer.parseInt(Objects.requireNonNull(snapshot.child("ClientIn").getValue()).toString());
                }
                else {
                    fireRoom.child("ClientIn").setValue(0);
                }
                if (snapshot.child("selected").getValue() != null) {
                    selected = Integer.parseInt(Objects.requireNonNull(snapshot.child("selected").getValue()).toString());
                }
                else {
                    fireRoom.child("selected").setValue(0);
                }
                if (snapshot.child("loading").getValue() != null) {
                    loading = Integer.parseInt(Objects.requireNonNull(snapshot.child("loading").getValue()).toString());
                }
                else {
                    fireRoom.child("loading").setValue(0);
                }
                if (snapshot.child("online").getValue() != null) {
                    online = Integer.parseInt(Objects.requireNonNull(snapshot.child("online").getValue()).toString());
                }
                else {
                    fireRoom.child("online").setValue(0);
                }
                if (snapshot.child("powerStatus").getValue() != null) {
                    powerStatus = Integer.parseInt(Objects.requireNonNull(snapshot.child("powerStatus").getValue()).toString());
                }
                else {
                    //fireRoom.child("powerStatus").setValue(0);
                }
                if (snapshot.child("curtainStatus").getValue() != null) {
                    curtainStatus = Integer.parseInt(Objects.requireNonNull(snapshot.child("curtainStatus").getValue()).toString());
                }
                else {
                    fireRoom.child("curtainStatus").setValue(0);
                }
                if (snapshot.child("doorStatus").getValue() != null) {
                    doorStatus = Integer.parseInt(Objects.requireNonNull(snapshot.child("doorStatus").getValue()).toString());
                }
                else {
                    fireRoom.child("doorStatus").setValue(0);
                }
                if (snapshot.child("reservationType").getValue() != null) {
                    byLink = Integer.parseInt(Objects.requireNonNull(snapshot.child("reservationType").getValue()).toString()) == 1;
                }
                else {
                    fireRoom.child("reservationType").setValue(0);
                }
                if (snapshot.child("RoomServiceText").getValue() != null) {
                    RoomServiceText = Objects.requireNonNull(snapshot.child("RoomServiceText").getValue()).toString();
                }
                else {
                    fireRoom.child("RoomServiceText").setValue(0);
                }
                if (snapshot.child("dep").getValue() != null) {
                    dep = Objects.requireNonNull(snapshot.child("dep").getValue()).toString();
                }
                else {
                    fireRoom.child("dep").setValue(0);
                }
                if (snapshot.child("message").getValue() != null) {
                    message = Objects.requireNonNull(snapshot.child("message").getValue()).toString();
                }
                else {
                    fireRoom.child("dep").setValue("");
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }
    public void setRoomScenes(List<NormalScene> scenes) {
        for (NormalScene s : scenes) {
            String roomNumber = Room.getRoomNumberFromSceneName(s);
            if (roomNumber != null) {
                if (roomNumber.equals(String.valueOf(RoomNumber)))  {
                    if (this.scenes == null) {
                        this.scenes = new ArrayList<>();
                    }
                    this.scenes.add(s);
                }
            }
        }
        if (this.scenes != null) {
            Log.d("getScenes",RoomNumber+" "+this.scenes.size()+" scenes");
        }
        else {
            Log.d("getScenes",RoomNumber+" scenes null");
        }
    }
    public List<CheckinDevice> setMyDevices(List<DeviceBean> devices, HomeBean homeBean) {
        List<CheckinDevice> devs = new ArrayList<>();
        RoomHome = homeBean;
        for (int i=0;i<devices.size();i++) {
            DeviceBean d = devices.get(i);
            if (d.getName().equals(DeviceTypes.Gateway.toString()+RoomNumber) || d.getName().equals(RoomNumber+"ZGatway") || d.getName().equals(RoomNumber+"Gatway") || d.getName().equals(RoomNumber+"Gateway")) {
                if (gateways == null) {
                    gateways = new ArrayList<>();
                }
                CheckinGateway g = new CheckinGateway(d,this);
                gateways.add(g);
                devs.add(g);
            }
            else if (d.getName().equals(RoomNumber+DeviceTypes.Power.toString())) {
                CheckinPower p = new CheckinPower(d,this);
                power = p;
                devs.add(p);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Lock")) {
                if (locks == null) {
                    locks = new ArrayList<>();
                }
                CheckinLock l = new CheckinLock(d,this);
                locks.add(l);
                devs.add(l);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "ServiceSwitch") || DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Service")) {
                if (services == null) {
                    services = new ArrayList<>();
                }
                CheckinServiceSwitch ss = new CheckinServiceSwitch(d,this);
                services.add(ss);
                devs.add(ss);
            }
            else if (d.getName().startsWith(RoomNumber+DeviceTypes.MotionSensor.toString())) {
                if (motionSensors == null) {
                    motionSensors = new ArrayList<>();
                }
                CheckinMotionSensor mm = new CheckinMotionSensor(d,this);
                motionSensors.add(mm);
                devs.add(mm);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Switch")||d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"6") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"7") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"8") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"9") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"10") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"11") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"12") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"13") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"14") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"15")) {
                if (switches == null) {
                    switches = new ArrayList<>();
                }
                CheckinSwitch sw = new CheckinSwitch(d,this);
                switches.add(sw);
                devs.add(sw);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "DoorSensor")) {
                if (doorSensors == null) {
                    doorSensors = new ArrayList<>();
                }
                CheckinDoorSensor ds = new CheckinDoorSensor(d,this);
                doorSensors.add(ds);
                devs.add(ds);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Curtain")) {
                if (curtains == null) {
                    curtains = new ArrayList<>();
                }
                CheckinCurtain cc = new CheckinCurtain(d,this);
                curtains.add(cc);
                devs.add(cc);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "AC")) {
                if (acs == null) {
                    acs = new ArrayList<>();
                }
                CheckinAC ca = new CheckinAC(d,this);
                acs.add(ca);
                devs.add(ca);
            }
            else if (d.getName().startsWith(RoomNumber+DeviceTypes.Shutter.toString())) {
                if (shutters == null) {
                    shutters = new ArrayList<>();
                }
                CheckinShutter shu = new CheckinShutter(d,this);
                shutters.add(shu);
                devs.add(shu);
            }
            else if (d.getName().startsWith(RoomNumber+DeviceTypes.WindowSensor.toString())) {
                if (windowSensors == null) {
                    windowSensors = new ArrayList<>();
                }
                CheckInWindowSensor ws = new CheckInWindowSensor(d,this);
                windowSensors.add(ws);
                devs.add(ws);
            }
            else if ((d.getName().startsWith(RoomNumber+DeviceTypes.IRControl.toString()) || DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "IR"))) {
                if (irControls == null) {
                    irControls = new ArrayList<>();
                }
                CheckInIRControl ic = new CheckInIRControl(d,this);
                irControls.add(ic);
                devs.add(ic);
            }
        }
        return devs;
    }
    public List<CheckinDevice> setRoomDevices(List<CheckinDevice> devices) {
        List<CheckinDevice> devs = new ArrayList<>();
        for (int i=0;i<devices.size();i++) {
            devices.get(i).my_room = this;
            DeviceBean d = devices.get(i).device;
            if (d.getName().equals(DeviceTypes.Gateway.toString()+RoomNumber) || d.getName().equals(RoomNumber+"ZGatway") || d.getName().equals(RoomNumber+"Gatway") || d.getName().equals(RoomNumber+"Gateway")|| d.getName().equals(RoomNumber+"ZGateway")) {
                if (gateways == null) {
                    gateways = new ArrayList<>();
                }
                RoomHome = devices.get(i).home;
                CheckinGateway g = new CheckinGateway(d,this);
                gateways.add(g);
                devs.add(g);
            }
            else if (d.getName().equals(RoomNumber+DeviceTypes.Power.toString())) {
                CheckinPower p = new CheckinPower(d,this);
                power = p;
                devs.add(p);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Lock")) {
                if (locks == null) {
                    locks = new ArrayList<>();
                }
                CheckinLock l = new CheckinLock(d,this);
                locks.add(l);
                devs.add(l);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "ServiceSwitch") || DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Service")) {
                if (services == null) {
                    services = new ArrayList<>();
                }
                CheckinServiceSwitch ss = new CheckinServiceSwitch(d,this);
                services.add(ss);
                devs.add(ss);
            }
            else if (d.getName().startsWith(RoomNumber+DeviceTypes.MotionSensor.toString())) {
                if (motionSensors == null) {
                    motionSensors = new ArrayList<>();
                }
                CheckinMotionSensor mm = new CheckinMotionSensor(d,this);
                motionSensors.add(mm);
                devs.add(mm);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Switch")||d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"6") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"7") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"8") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"9") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"10") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"11") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"12") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"13") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"14") || d.getName().equals(RoomNumber+DeviceTypes.Switch.toString()+"15")) {
                if (switches == null) {
                    switches = new ArrayList<>();
                }
                CheckinSwitch sw = new CheckinSwitch(d,this);
                switches.add(sw);
                devs.add(sw);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "DoorSensor")) {
                if (doorSensors == null) {
                    doorSensors = new ArrayList<>();
                }
                CheckinDoorSensor ds = new CheckinDoorSensor(d,this);
                doorSensors.add(ds);
                devs.add(ds);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "Curtain")) {
                if (curtains == null) {
                    curtains = new ArrayList<>();
                }
                CheckinCurtain cc = new CheckinCurtain(d,this);
                curtains.add(cc);
                devs.add(cc);
            }
            else if (DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "AC")) {
                if (acs == null) {
                    acs = new ArrayList<>();
                }
                CheckinAC ca = new CheckinAC(d,this);
                acs.add(ca);
                devs.add(ca);
            }
            else if (d.getName().startsWith(RoomNumber+DeviceTypes.Shutter.toString())) {
                if (shutters == null) {
                    shutters = new ArrayList<>();
                }
                CheckinShutter shu = new CheckinShutter(d,this);
                shutters.add(shu);
                devs.add(shu);
            }
            else if (d.getName().startsWith(RoomNumber+DeviceTypes.WindowSensor.toString())) {
                if (windowSensors == null) {
                    windowSensors = new ArrayList<>();
                }
                CheckInWindowSensor ws = new CheckInWindowSensor(d,this);
                windowSensors.add(ws);
                devs.add(ws);
            }
            else if ((d.getName().startsWith(RoomNumber+DeviceTypes.IRControl.toString()) || DeviceNameMatch.matches(d.getName(), String.valueOf(RoomNumber), "IR"))) {
                if (irControls == null) {
                    irControls = new ArrayList<>();
                }
                CheckInIRControl ic = new CheckInIRControl(d,this);
                irControls.add(ic);
                devs.add(ic);
            }
        }
        return devs;
    }



    // set room listeners
    public void setFireRoomListeners() {
        boolean[] firstRoomStatus = {true};
        roomStatusListener = fireRoom.child("roomStatus").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                Log.d("roomStatus",RoomNumber+"first? " + firstRoomStatus[0]);
                if (firstRoomStatus[0]) {
                    firstRoomStatus[0] = false;
                }
                else {
                    if (snapshot.getValue() != null ) {
                        int value = Integer.parseInt(snapshot.getValue().toString());
                        if (value == 3 && roomStatus != 3) {
                            // room status need preparation
                            Log.d("roomStatus",RoomNumber+" need preparation");
                        }
                        else if (value == 2 && roomStatus != 2) {
                            // room reserved
                            setFirstDoorOpen(true);
                            CheckinRunner.onReserved(Room.this);
                            Log.d("roomStatus",RoomNumber+" reserved");
                        }
                        else if (value == 1 && roomStatus != 1) {
                            // room is ready
                            Log.d("roomStatus",RoomNumber+" ready");
                        }
                        else if (value == 4 && roomStatus != 4) {
                            // room is under maintenance
                            Log.d("roomStatus",RoomNumber+" under maintenance");
                        }
                        roomStatus = value;
                    }
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
        clientInListener = fireRoom.child("ClientIn").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    ClientIn = Integer.parseInt(snapshot.getValue().toString());
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
        firstDoorOpenListener = fireRoom.child("firstDoorOpen").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    firstDoorOpen = Boolean.parseBoolean(snapshot.getValue().toString());
                    Log.d("checkinMood"+RoomNumber,"first door open value "+ firstDoorOpen);
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
        fireRoom.child("SuiteStatus").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    SuiteStatus = Integer.parseInt(Objects.requireNonNull(snapshot.getValue()).toString());
                }

            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }
    public void setRoomDevicesListener(TextView tv,RequestQueue CLEANUP_QUEUE,RequestQueue LAUNDRY_QUEUE,RequestQueue CHECKOUT_QUEUE) {
        fireRoom.child("acAtSetPoint").addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(DataSnapshot snapshot) {
                acAtSetPoint = snapshot.getValue() != null && snapshot.getValue().toString().equals("1");
            }

            @Override
            public void onCancelled(DatabaseError error) {
            }
        });
        Room r = this;
        if (isHasPower()) {
            power.listen(new PowerListener() {
                @Override
                public void powerOn() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomPowerStatus(2);
                    power.dp1.setCurrent(true);
                    power.dp2.setCurrent(true);
                    ControlDevice.setCurrentAction(tv,"Room " + RoomNumber + " power on");
                }

                @Override
                public void powerOff() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomPowerStatus(0);
                    power.dp1.setCurrent(false);
                    power.dp2.setCurrent(false);
                    ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " power off");
                }

                @Override
                public void powerByCard() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomPowerStatus(1);
                    power.dp1.setCurrent(true);
                    power.dp2.setCurrent(false);
                    ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " power byCard");
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    power.online = online;
                }
            });
        }
        if (isHasServiceSwitch()) {
            final boolean[] first = {true};
            getMainServiceSwitch().listen(new ServiceListener() {
                @Override
                public void cleanup() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" cleanup on");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        addCleanupOrder(CLEANUP_QUEUE);
                    //}
                    Log.d("suiteProb","room"+RoomNumber+" cleanup , suite status "+SuiteStatus);
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                s.getMainServiceSwitch().cleanupOn(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                            if (SuiteStatus == 2) {
                                Log.d("suiteProb","room"+RoomNumber+" cleanup , suite reserved");
                                s.cleanupSuiteRoomsExcept(true,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "Cleanup on room " + RoomNumber);
                }

                @Override
                public void cancelCleanup() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" cleanup off");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        cancelServiceOrder(CLEANUP_QUEUE,"Cleanup");
                    //}
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                if (s.checkCleanupSuiteRoomsCancelling(r)) {
                                    s.getMainServiceSwitch().cleanupOff(new IResultCallback() {
                                        @Override
                                        public void onError(String code, String error) {

                                        }

                                        @Override
                                        public void onSuccess() {

                                        }
                                    });
                                }
                            }
                            if (SuiteStatus == 2) {
                                s.cleanupSuiteRoomsExcept(false,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "Cleanup canceled room " + RoomNumber);
                }

                @Override
                public void laundry() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" laundry on");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        addLaundryOrder(LAUNDRY_QUEUE);
                    //}
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                s.getMainServiceSwitch().laundryOn(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                            if (SuiteStatus == 2) {
                                s.laundrySuiteRoomsExcept(true,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "Laundry on room " + RoomNumber);
                }

                @Override
                public void cancelLaundry() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" laundry off");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        cancelServiceOrder(LAUNDRY_QUEUE, "Laundry");
                    //}
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                if (s.checkLaundrySuiteRoomsCancelling(r)) {
                                    s.getMainServiceSwitch().laundryOff(new IResultCallback() {
                                        @Override
                                        public void onError(String code, String error) {

                                        }

                                        @Override
                                        public void onSuccess() {

                                        }
                                    });
                                }

                            }
                            if (SuiteStatus == 2) {
                                s.laundrySuiteRoomsExcept(false,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "Laundry canceled room " + RoomNumber);
                }

                @Override
                public void dnd() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" dnd on");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        addDndOrder();
                    //}
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                s.getMainServiceSwitch().dndOn(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }

                            if (SuiteStatus == 2) {
                                s.dndSuiteRoomsExcept(true,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "DND on room " + RoomNumber);
                }

                @Override
                public void cancelDnd() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" dnd off");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        cancelDndOrder();
                    //}
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                if (s.checkDndSuiteRoomsCancelling(r)) {
                                    s.getMainServiceSwitch().dndOff(new IResultCallback() {
                                        @Override
                                        public void onError(String code, String error) {

                                        }

                                        @Override
                                        public void onSuccess() {

                                        }
                                    });
                                }
                            }
                            if (SuiteStatus == 2) {
                                s.dndSuiteRoomsExcept(false,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "DND canceled room " + RoomNumber);
                }

                @Override
                public void checkout() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" checkout on");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        addCheckoutOrder(CHECKOUT_QUEUE);
                    //}
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                s.getMainServiceSwitch().checkoutOn(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                            if (SuiteStatus == 2) {
                                s.checkoutSuiteRoomsExcept(true,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "Checkout on room " + RoomNumber);
                }

                @Override
                public void cancelCheckout() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" checkout off");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //if (roomStatus == 2) {
                        cancelServiceOrder(CHECKOUT_QUEUE, "Checkout");
                    //}
                    if (SuiteStatus > 0) {
                        Suite s = getMySuite();
                        if (s != null) {
                            if (s.getMainServiceSwitch() != null) {
                                if (s.checkCheckoutSuiteRoomsCancelling(r)) {
                                    s.getMainServiceSwitch().checkoutOff(new IResultCallback() {
                                        @Override
                                        public void onError(String code, String error) {

                                        }

                                        @Override
                                        public void onSuccess() {

                                        }
                                    });
                                }
                            }
                            if (SuiteStatus == 2) {
                                s.checkoutSuiteRoomsExcept(false,r);
                            }
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "Checkout canceled room " + RoomNumber);
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    getMainServiceSwitch().online = online;
                    if (!isHasMotion()) {
                        setRoomSomebody(online);
                    }
                }

                @Override
                public void lightOn() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" dnd on");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    devicesControlReference.child(getMainServiceSwitch().device.name).child(String.valueOf(getMainServiceSwitch().light.dpId)).setValue(3);
                    ControlDevice.setCurrentAction(tv, "light on room " + RoomNumber);
                }

                @Override
                public void lightOff() {
                    if (first[0]) {
                        first[0] = false;
                        Log.d(FirstRunDevices,RoomNumber+" dnd on");
                    }
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    devicesControlReference.child(getMainServiceSwitch().device.name).child(String.valueOf(getMainServiceSwitch().light.dpId)).setValue(0);
                    ControlDevice.setCurrentAction(tv, "light off room " + RoomNumber);
                }
            });
        }
        if (isHasCurtain()) {
            for (CheckinCurtain cc:curtains) {
                cc.listen(new CurtainListener() {
                    @Override
                    public void open() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        setRoomCurtainStatus(1);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " curtain open");
                    }

                    @Override
                    public void close() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        setRoomCurtainStatus(0);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " curtain close");
                    }

                    @Override
                    public void stop() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }

                    @Override
                    public void online(boolean online) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        cc.online = online;
                    }
                });
            }
        }
        if (isHasSwitch()) {
            for (CheckinSwitch cs : switches) {
                final boolean[] first = {true};
                cs.listen(new SwitchListener() {
                    @Override
                    public void oneOn() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 1 on");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(3);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp1.dpId + " on");
                    }

                    @Override
                    public void oneOff() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 1 off");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(0);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp1.dpId + " off");
                    }

                    @Override
                    public void secondOn() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 2 on");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(3);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp2.dpId + " on");
                    }

                    @Override
                    public void secondOff() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 2 off");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(0);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp2.dpId + " off");
                    }

                    @Override
                    public void thirdOn() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 3 on");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp3.dpId)).setValue(3);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp3.dpId + " on");
                    }

                    @Override
                    public void thirdOff() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 3 off");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp3.dpId)).setValue(0);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp3.dpId + " off");
                    }

                    @Override
                    public void forthOn() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 4 on");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp4.dpId)).setValue(3);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp4.dpId + " on");
                    }

                    @Override
                    public void forthOff() {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" 4 off");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp4.dpId)).setValue(0);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " button " + cs.dp4.dpId + " off");
                    }

                    @Override
                    public void online(boolean online) {
                        if (first[0]) {
                            first[0] = false;
                            Log.d(FirstRunDevices,RoomNumber+" "+cs.device.name+" online");
                        }
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        cs.online = online;
                    }
                });
            }
        }
        if (isHasGateway()) {
            if (gateways.get(0) != null) {
                gateways.get(0).listen(this::setRoomOnline);
                gateways.get(0).listen(online -> {
                    getRoomGateway().online = online;
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomOnline(online);
                    ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " online " + online);
                });
            }
        }
        if (isHasLock()) {
            getRoomLock().listen(new LockListener() {
                @Override
                public void unlocked() {
                    Log.d("lock"+RoomNumber, "unlocked");
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    devicesControlReference.child(getRoomLock().device.name).child("1").setValue(0);
                    ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " lock unlocked");
                }

                @Override
                public void battery(int battery) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " lock battery " + battery);
                    setLockBattery(battery);
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    getRoomLock().online = online;
                }
            });
        }
        if (isHasAC()) {
            for (CheckinAC ca : acs) {
                ca.listen(new ACListener() {
                    @Override
                    public void onPowerOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(ca.device.name).child("power").setValue(3);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " ac turn on");
                    }

                    @Override
                    public void onPowerOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(ca.device.name).child("power").setValue(0);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " ac turn off");
                    }

                    @Override
                    public void onTempSet(String newTemp) {
                        //EventLog.scenario("ac", RoomNumber, RoomNumber+" temp set "+newTemp);
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        int intNewValue = Integer.parseInt(newTemp);
                        if (newTemp.length() > 2) {
                            double temp = intNewValue*0.1;
                            if (temp != PROJECT_VARIABLES.Temp) {
                                ca.clientSetTemp = newTemp;
                                fireRoom.child("acGuestTemp").child(ca.device.name).setValue(ca.clientSetTemp);
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" client temp saved "+ca.clientSetTemp);
                            }
                            fireRoom.child("temp").setValue(temp) ;
                        }
                        else {
                            if (intNewValue != PROJECT_VARIABLES.Temp) {
                                ca.clientSetTemp = newTemp;
                                fireRoom.child("acGuestTemp").child(ca.device.name).setValue(ca.clientSetTemp);
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" client temp saved "+ca.clientSetTemp);
                            }
                            fireRoom.child("temp").setValue(newTemp) ;
                        }
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " ac set to " + newTemp);
                    }

                    @Override
                    public void onTempCurrent(String currentTemp) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }

                    @Override
                    public void onFanSet(String newFan) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " ac fan set to " + newFan);
                    }

                    @Override
                    public void online(boolean online) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ca.online = online;
                    }
                });
            }
        }
        if (isHasDoorSensor()) {
            getMainRoomDoorSensor().listen(new DoorListener() {
                @Override
                public void open() {
                    Log.d("checkinMood"+RoomNumber,"first open"+MyApp.My_PROJECT.projectName);
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomDoorStatus(1);
                    stopRoomSomebodyCheck();
                    if (roomStatus == 2) {
                        Log.d("checkinMood"+RoomNumber,"first open "+firstDoorOpen);
                        if (firstDoorOpen) {
                            setFirstDoorOpen(false);
                            CheckinRunner.onFirstDoorOpen(Room.this);
                        }
                    }
                    ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " door open");
                }

                @Override
                public void close() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();     // update devices listeners checker status
                    ControlDevice.setCurrentAction(tv,"Room " + RoomNumber + " door close");                  // show the action on device screen
                    setRoomDoorStatus(0);                                                                           // set door status
                    startRoomSomebodyCheck();                                                                       // start checking somebody in room
                }

                @Override
                public void battery(int battery) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    ControlDevice.setCurrentAction(tv,"Room " + RoomNumber + " lock battery "+battery);
                    setDoorSensorBattery(battery);
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    getMainRoomDoorSensor().online = online;
                }
            });
        }
        if (isHasWindowSensor()) {
            for (CheckInWindowSensor ws : windowSensors) {
                ws.listen(new DoorListener() {
                    @Override
                    public void open() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        if (roomStatus == 2) {
                            Log.d("windowScenario", "start");
                            if (windowTimer == null) {
                                windowTimer = new Timer();
                            }
                            windowTimer.cancel();
                            windowTimer = new Timer();
                            windowTimer.schedule(new TimerTask() {
                                @Override
                                public void run() {
                                    if (isHasPower()) {
                                        Log.d("windowScenario", "run done");
                                    }
                                }
                            },1000 * 60 );
                        }
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " window open");
                    }

                    @Override
                    public void close() {
                        if (windowTimer != null) {
                            windowTimer.cancel();
                            Log.d("windowScenario", "timer canceled");
                        }
                    }

                    @Override
                    public void battery(int battery) {

                    }

                    @Override
                    public void online(boolean online) {

                    }
                });
            }
        }
        if (isHasMotion()) {
            for (CheckinMotionSensor ms : motionSensors) {
                // microwave sensor
                if (ms.sensorType.equals(MotionSensorsTypes.microwave.name())) {
                    ms.listen(new MotionListener() {
                        @Override
                        public void motionDetected() {
                            EventLog.scenario("presence", RoomNumber, RoomNumber+" motion detected from "+ms.sensorType+" "+ms.device.name);
                            restoreAcWhenBack();       // write log
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();                                 // update devices listeners checker status
                        }

                        @Override
                        public void nobody() {
                            EventLog.scenario("presence", RoomNumber, RoomNumber+" nobody from "+ms.sensorType+" "+ms.device.name);         // write log
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                            ms.somebody = false;                                                                                                // set sensor somebody status
                            if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && (isHasAC() || isHasIRControl()) ) {
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" nobody from "+ms.sensorType+" "+ms.device.name);
                            }
                            if (powerScenarioApplies()) {
                                EventLog.scenario("power", RoomNumber, RoomNumber+" nobody from "+ms.sensorType+" "+ms.device.name);
                            }
                            ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " microwave nobody");// write action on device screen
                        }

                        @Override
                        public void somebody() {
                            EventLog.scenario("presence", RoomNumber, RoomNumber+" somebody from "+ms.sensorType+" "+ms.device.name);            // write log
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();                               // update devices listeners checker status
                            if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && (isHasAC() || isHasIRControl()) ) {                     //check ac scenario requirements
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" somebody from "+ms.sensorType+" "+ms.device.name);           // write log
                                setAcToGuestTemperature();                                                                                             // reset temperature to guest temp
                            }
                            if (powerScenarioApplies()) {
                                EventLog.scenario("power", RoomNumber, RoomNumber+" somebody from "+ms.sensorType+" "+ms.device.name);
                            }
                            ms.somebody = true;                                                                                                       // set sensor somebody status
                            setRoomSomebody(true);                                                                                                    // set room somebody status
                            // the check is not cancelled: a presence sensor only says "presence" / "none", the answer is taken from its state when the interval ends
                            ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " microwave somebody");                                   // write action on device screen
                        }

                        @Override
                        public void illuminance() {
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        }

                        @Override
                        public void online(boolean online) {
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                            ms.online = online;
                        }
                    });
                }
                // pir sensor
                if (ms.sensorType.equals(MotionSensorsTypes.pir.name())) {
                    ms.listen(new MotionListener() {
                        @Override
                        public void motionDetected() {
                            EventLog.scenario("presence", RoomNumber, RoomNumber+" motion detected from "+ms.sensorType+" "+ms.device.name);
                            restoreAcWhenBack();       // write log
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();                                 // update devices listeners checker status
                        }

                        @Override
                        public void nobody() {
                            EventLog.scenario("presence", RoomNumber, RoomNumber+" nobody from "+ms.sensorType+" "+ms.device.name);                // write log
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();                                 // update devices listeners checker status
                            ms.somebody = false;                                                                                                        // set sensor somebody status
                            if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && (isHasAC() || isHasIRControl()) ) {
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" nobody from "+ms.sensorType+" "+ms.device.name);
                            }
                            if (powerScenarioApplies()) {
                                EventLog.scenario("power", RoomNumber, RoomNumber+" nobody from "+ms.sensorType+" "+ms.device.name);
                            }
                        }

                        @Override
                        public void somebody() {
                            EventLog.scenario("presence", RoomNumber, RoomNumber+" `somebody` from "+ms.sensorType+" "+ms.device.name);            // write log
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();                                 // update devices listeners checker status
                            ms.somebody = true;                                                                                                        // set sensor somebody status// stop somebody check timer// stop lights off scenario
                            if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && (isHasAC() || isHasIRControl()) ) {
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" somebody from "+ms.sensorType+" "+ms.device.name);   // check ac scenario requirements
                                setAcToGuestTemperature();
                            }
                            if (powerScenarioApplies()) {
                                EventLog.scenario("power", RoomNumber, RoomNumber+" somebody from "+ms.sensorType+" "+ms.device.name);
                            }
                            setRoomSomebody(true);
                            // the check is not cancelled: when the interval ends every sensor of the room is asked (somebodyAfterDoorClose)
                        }

                        @Override
                        public void illuminance() {
                            Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        }

                        @Override
                        public void online(boolean online) {
                            ms.online = online;
                        }
                    });
                }
            }
        }
        if (isHasShutter()) {
            for (CheckinShutter cs : shutters) {
                cs.listen(new ShutterListener() {
                    @Override
                    public void openShutterOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(3);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " open");
                    }

                    @Override
                    public void openShutterOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(0);
                    }

                    @Override
                    public void closeShutterOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(3);
                        ControlDevice.setCurrentAction(tv, "Room " + RoomNumber + " " + cs.device.name + " close");
                    }

                    @Override
                    public void closeShutterOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(0);
                    }

                    @Override
                    public void online(boolean online) {
                        cs.online = online;
                    }
                });
            }
        }
        if (isHasIRControl()) {
            for (CheckInIRControl ir : irControls) {
                ir.listen(new IRControlListener() {
                    @Override
                    public void onPowerOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.powerDp.setCurrent(true);
                    }

                    @Override
                    public void onPowerOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.powerDp.setCurrent(false);
                    }

                    @Override
                    public void onTempSet(String newTemp) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.tempDp.setCurrent(newTemp);
                        if (!newTemp.equals(String.valueOf(PROJECT_VARIABLES.Temp))) {
                            ir.GuestTemp = newTemp;
                        }
                    }

                    @Override
                    public void onFanSet(String newFan) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.fanDp.setCurrent(newFan);
                    }

                    @Override
                    public void onModeSet(String newMode) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.modeDp.setCurrent(newMode);
                    }

                    @Override
                    public void online(boolean online) {
                        ir.online = online;
                    }
                });
            }
        }
    }
    public void setRoomDevicesListener(RequestQueue CLEANUP_QUEUE,RequestQueue LAUNDRY_QUEUE,RequestQueue CHECKOUT_QUEUE) {
        Room r = this;
        if (isHasPower()) {
            Log.d("deviceListener"+RoomNumber,"power set");
            power.listen(new PowerListener() {
                @Override
                public void powerOn() {
                    Log.d("deviceListener"+RoomNumber,"power on");
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomPowerStatus(2);
                }

                @Override
                public void powerOff() {
                    Log.d("deviceListener"+RoomNumber,"power off");
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomPowerStatus(0);
                }

                @Override
                public void powerByCard() {
                    Log.d("deviceListener"+RoomNumber,"power card");
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomPowerStatus(1);
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                }
            });
        }
        if (isHasServiceSwitch()) {
            getMainServiceSwitch().listen(new ServiceListener() {
                @Override
                public void cleanup() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        addCleanupOrder(CLEANUP_QUEUE);
                    }
                    //ServerService.putAction("Cleanup on room " + RoomNumber);
                }

                @Override
                public void cancelCleanup() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        cancelServiceOrder(CLEANUP_QUEUE,"Cleanup");
                    }
                    //ServerService.putAction("Cleanup canceled room " + RoomNumber);
                }

                @Override
                public void laundry() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        addLaundryOrder(LAUNDRY_QUEUE);
                    }
                    //ServerService.putAction("Laundry on room " + RoomNumber);
                }

                @Override
                public void cancelLaundry() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        cancelServiceOrder(LAUNDRY_QUEUE, "Laundry");
                    }
                    //ServerService.putAction("Laundry canceled room " + RoomNumber);
                }

                @Override
                public void dnd() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        addDndOrder();
                    }
                    //ServerService.putAction("DND on room " + RoomNumber);
                }

                @Override
                public void cancelDnd() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        cancelDndOrder();
                    }
                    //ServerService.putAction("DND canceled room " + RoomNumber);
                }

                @Override
                public void checkout() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        addCheckoutOrder(CHECKOUT_QUEUE);
                    }
                    //ServerService.putAction("Checkout on room " + RoomNumber);
                }

                @Override
                public void cancelCheckout() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (roomStatus == 2) {
                        cancelServiceOrder(CHECKOUT_QUEUE, "Checkout");
                    }
                    //ServerService.putAction("Checkout canceled room " + RoomNumber);
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (!isHasMotion()) {
                        setRoomSomebody(online);
                    }
                }

                @Override
                public void lightOn() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    devicesControlReference.child(getMainServiceSwitch().device.name).child(String.valueOf(getMainServiceSwitch().light.dpId)).setValue(3);
                }

                @Override
                public void lightOff() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    devicesControlReference.child(getMainServiceSwitch().device.name).child(String.valueOf(getMainServiceSwitch().light.dpId)).setValue(0);
                }
            });
        }
        if (isHasCurtain()) {
            for (CheckinCurtain cc:curtains) {
                cc.listen(new CurtainListener() {
                    @Override
                    public void open() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        setRoomCurtainStatus(1);
                        //ServerService.putAction("Curtain open room " + RoomNumber);
                    }

                    @Override
                    public void close() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        setRoomCurtainStatus(0);
                        //ServerService.putAction("Curtain close room " + RoomNumber);
                    }

                    @Override
                    public void stop() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }

                    @Override
                    public void online(boolean online) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }
                });
            }
        }
        if (isHasSwitch()) {
            for (CheckinSwitch cs : switches) {
                cs.listen(new SwitchListener() {
                    @Override
                    public void oneOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(3);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp1.dpId+" on");
                    }

                    @Override
                    public void oneOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(0);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp1.dpId+" off");
                    }

                    @Override
                    public void secondOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(3);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp2.dpId+" on");
                    }

                    @Override
                    public void secondOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(0);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp2.dpId+" off");
                    }

                    @Override
                    public void thirdOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp3.dpId)).setValue(3);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp3.dpId+" on");
                    }

                    @Override
                    public void thirdOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp3.dpId)).setValue(0);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp3.dpId+" off");
                    }

                    @Override
                    public void forthOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp4.dpId)).setValue(3);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp4.dpId+" on");
                    }

                    @Override
                    public void forthOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp4.dpId)).setValue(0);
                        //ServerService.putAction("Room " + RoomNumber + " "+cs.device.name+ " button "+cs.dp4.dpId+" off");
                    }

                    @Override
                    public void online(boolean online) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }
                });
            }
        }
        if (isHasGateway()) {
            if (gateways.get(0) != null) {
                gateways.get(0).listen(this::setRoomOnline);
            }
        }
        if (isHasLock()) {
            getRoomLock().listen(new LockListener() {
                @Override
                public void unlocked() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    devicesControlReference.child(getRoomLock().device.name).child("1").setValue(0);
                    //ServerService.putAction("Room " + RoomNumber + " lock unlocked");
                }

                @Override
                public void battery(int battery) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    fireRoom.child("lockBattery").setValue(battery);
                    //ServerService.putAction("Room " + RoomNumber + " lock battery "+battery);
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                }
            });
        }
        if (isHasAC()) {
            for (CheckinAC ca : acs) {
                ca.listen(new ACListener() {
                    @Override
                    public void onPowerOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(ca.device.name).child("power").setValue(3);
                        //ServerService.putAction("Room " + RoomNumber + " ac turn on");
                    }

                    @Override
                    public void onPowerOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(ca.device.name).child("power").setValue(0);
                        //ServerService.putAction("Room " + RoomNumber + " ac turn off");
                    }

                    @Override
                    public void onTempSet(String newTemp) {
                        //EventLog.scenario("ac", RoomNumber, RoomNumber+" temp set "+newTemp);
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        int intNewValue = Integer.parseInt(newTemp);
                        if (newTemp.length() > 2) {
                            double temp = intNewValue*0.1;
                            if (temp != PROJECT_VARIABLES.Temp) {
                                ca.clientSetTemp = newTemp;
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" client temp saved "+ca.clientSetTemp);
                            }
                            fireRoom.child("temp").setValue(temp) ;
                        }
                        else {
                            if (intNewValue != PROJECT_VARIABLES.Temp) {
                                ca.clientSetTemp = newTemp;
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" client temp saved "+ca.clientSetTemp);
                            }
                            fireRoom.child("temp").setValue(newTemp) ;
                        }
                        //ServerService.putAction("Room " + RoomNumber + " ac set to "+newTemp);
                    }

                    @Override
                    public void onTempCurrent(String currentTemp) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }

                    @Override
                    public void onFanSet(String newFan) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        //ServerService.putAction("Room " + RoomNumber + " ac fan set to "+newFan);
                    }

                    @Override
                    public void online(boolean online) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }
                });
            }
        }
        if (isHasDoorSensor()) {
            getMainRoomDoorSensor().listen(new DoorListener() {
                @Override
                public void open() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    setRoomDoorStatus(1);
                    if (roomStatus == 2) {
                        Log.d("checkinMood"+RoomNumber,"room booked");
                        if (firstDoorOpen) {
                            Log.d("checkinMood"+RoomNumber,"first open");
                            firstDoorOpen = false;
                            CheckinRunner.onFirstDoorOpen(Room.this);
                        }
                    }
                    if (doorWarningTimer == null) {
                        doorWarningTimer = new Timer();
                        doorWarningTimer.schedule(new TimerTask() {
                            @Override
                            public void run() {
                                if (doorWarningTimer != null) {
                                    setRoomDoorStatus(2);
                                    doorWarningTimer.cancel();
                                    doorWarningTimer = null;
                                }
                            }
                        },PROJECT_VARIABLES.doorWarningMs());
                    }
                }

                @Override
                public void close() {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    if (doorWarningTimer != null) {
                        doorWarningTimer.cancel();
                        doorWarningTimer = null;
                    }
                    setRoomDoorStatus(0);
                }

                @Override
                public void battery(int battery) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    //ServerService.putAction("Room " + RoomNumber + " door sensor battery "+battery);
                }

                @Override
                public void online(boolean online) {
                    Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                }
            });
        }
        if (isHasWindowSensor()) {
            for (CheckInWindowSensor ws : windowSensors) {
                ws.listen(new DoorListener() {
                    @Override
                    public void open() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        if (roomStatus == 2) {
                            Log.d("windowScenario", "start");
                            if (windowTimer == null) {
                                windowTimer = new Timer();
                            }
                            windowTimer.cancel();
                            windowTimer = new Timer();
                            windowTimer.schedule(new TimerTask() {
                                @Override
                                public void run() {
                                    if (isHasPower()) {
                                        Log.d("windowScenario", "run done");
                                    }
                                }
                            },1000 * 60 );
                        }
                    }

                    @Override
                    public void close() {
                        if (windowTimer != null) {
                            windowTimer.cancel();
                            Log.d("windowScenario", "timer canceled");
                        }
                    }

                    @Override
                    public void battery(int battery) {

                    }

                    @Override
                    public void online(boolean online) {

                    }
                });
            }
        }
        if (isHasMotion()) {
            for (CheckinMotionSensor ms : motionSensors) {
                ms.listen(new MotionListener() {
                    @Override
                    public void motionDetected() {
                        EventLog.scenario("power", RoomNumber, RoomNumber+" motion detected");
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        if (RoomNumber == 110 || RoomNumber == 109) {
                            setRoomSomebody(true);
                            powerScene = false;
                            powerOnRoom(new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {

                                }

                                @Override
                                public void onSuccess() {

                                }
                            });

                        }
                        if (PROJECT_VARIABLES.isAcScenarioActive()) {
                            if (acScenarioStarted) {
                                acScenarioStarted = false;
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" scenario cancelled motion detected");
                            }
                            else {
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" motion detected temp back ");
                                for (CheckinAC ac :acs) {
                                    ac.setTemperature(Integer.parseInt(ac.clientSetTemp), new IResultCallback() {
                                        @Override
                                        public void onError(String code, String error) {
                                            EventLog.scenario("ac", RoomNumber, RoomNumber+" temp back error "+error+" "+ac.clientSetTemp );
                                        }

                                        @Override
                                        public void onSuccess() {
                                            EventLog.scenario("ac", RoomNumber, RoomNumber+" temp done "+ac.clientSetTemp);
                                        }
                                    });
                                }
                            }
                        }
                    }

                    @Override
                    public void nobody() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        EventLog.scenario("power", RoomNumber, RoomNumber+" nobody");
                        EventLog.scenario("ac", RoomNumber, RoomNumber+" nobody");
                        setRoomSomebody(false);
                        // for ac scenario
                        if (MyApp.My_PROJECT.projectName.equals("apiTest")) {
                            if (RoomNumber == 210 || RoomNumber == 104 || RoomNumber == 211) {
                                if (acScenarioStarted) {
                                    setAcToSetPoint();
                                    EventLog.scenario("ac", RoomNumber, RoomNumber + " setpoint done " + PROJECT_VARIABLES.Temp);
                                }
                            }
                        }
                    }

                    @Override
                    public void somebody() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        EventLog.scenario("power", RoomNumber, RoomNumber+" somebody");
                        EventLog.scenario("ac", RoomNumber, RoomNumber+" somebody");
                        setRoomSomebody(true);
                        if (MyApp.My_PROJECT.projectName.equals("apiTest")) {
                            if (RoomNumber == 211 || RoomNumber == 104) {
                                if (!powerScene) {
                                    powerOnRoom(new IResultCallback() {
                                        @Override
                                        public void onError(String code, String error) {

                                        }

                                        @Override
                                        public void onSuccess() {

                                        }
                                    });
                                } else {
                                    powerScene = false;
                                }
                            }
                            if (RoomNumber == 210 || RoomNumber == 1040 || RoomNumber == 211) {
                                if (!acScenarioStarted) {
                                    setAcToGuestTemperature();
                                } else {
                                    acScenarioStarted = false;
                                }
                            }
                        }
                    }

                    @Override
                    public void illuminance() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }

                    @Override
                    public void online(boolean online) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                    }
                });
            }
        }
        if (isHasShutter()) {
            for (CheckinShutter cs : shutters) {
                cs.listen(new ShutterListener() {
                    @Override
                    public void openShutterOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(3);
                    }

                    @Override
                    public void openShutterOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp1.dpId)).setValue(0);
                    }

                    @Override
                    public void closeShutterOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(3);
                    }

                    @Override
                    public void closeShutterOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        devicesControlReference.child(cs.device.name).child(String.valueOf(cs.dp2.dpId)).setValue(0);
                    }

                    @Override
                    public void online(boolean online) {
                        cs.online = online;
                    }
                });
            }
        }
        if (isHasIRControl()) {
            for (CheckInIRControl ir : irControls) {
                ir.listen(new IRControlListener() {
                    @Override
                    public void onPowerOn() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.powerDp.setCurrent(true);
                    }

                    @Override
                    public void onPowerOff() {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.powerDp.setCurrent(false);
                    }

                    @Override
                    public void onTempSet(String newTemp) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.tempDp.setCurrent(newTemp);
                    }

                    @Override
                    public void onFanSet(String newFan) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.fanDp.setCurrent(newFan);
                    }

                    @Override
                    public void onModeSet(String newMode) {
                        Tuya.LastListenersActionTime = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
                        ir.modeDp.setCurrent(newMode);
                    }

                    @Override
                    public void online(boolean online) {
                        ir.online = online;
                    }
                });
            }
        }
    }



    // stop listeners
    public void removeFireRoomListeners() {
        if (roomStatusListener != null) {
            fireRoom.child("roomStatus").removeEventListener(roomStatusListener);
        }
        if (clientInListener != null) {
            fireRoom.child("ClientIn").removeEventListener(clientInListener);
        }
        if (firstDoorOpenListener != null) {
            fireRoom.child("firstDoorOpen").removeEventListener(firstDoorOpenListener);
        }
    }
    public void stopListeningAllRoomDevices() {
        if (isHasPower()) {
            power.unListen();
        }
        if (isHasSwitch()) {
            for (CheckinSwitch sw : switches) {
                sw.unListen();
            }
        }
        if (isHasAC()) {
            for (CheckinAC sw : acs) {
                sw.unListen();
            }
        }
        if (isHasServiceSwitch()) {
            for (CheckinServiceSwitch sw : services) {
                sw.unListen();
            }
        }
        if (isHasLock()) {
            for (CheckinLock sw : locks) {
                sw.unListen();
            }
        }
        if (isHasDoorSensor()) {
            for (CheckinDoorSensor sw : doorSensors) {
                sw.unListen();
            }
        }
        if (isHasMotion()) {
            for (CheckinMotionSensor sw : motionSensors) {
                sw.unListen();
            }
        }
        if (isHasCurtain()) {
            for (CheckinCurtain sw : curtains) {
                sw.unListen();
            }
        }
        if (isHasWindowSensor()) {
            for (CheckInWindowSensor ws:windowSensors) {
                ws.unListen();
            }
        }
        if (isHasIRControl()) {
            for(CheckInIRControl ir:irControls) {
                ir.unListen();
            }
        }
    }



    // control devices
    public void powerOnRoom(IResultCallback result) {
        if (power == null) {
            result.onError("no code","room has no power module");
        }
        else {
            power.powerOn(new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code,error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
    }
    public void powerOnAfterMinutes(int minutes, RequestCallback callback) {
        if (power != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    powerOnRoom(new IResultCallback() {
                        @Override
                        public void onSuccess() {
                            callback.onSuccess();
                        }

                        @Override
                        public void onError(String code,String error) {
                            callback.onFail(error);
                        }
                    });
                }
            }, (long) minutes * 60 * 1000);
        }
    }
    public void powerOnRoomOffline(IResultCallback result) {
        if (power == null) {
            result.onError("no code","room has no power module");
        }
        else {
            power.powerOnOffline(new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code,error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
    }
    public void powerByCardRoom(IResultCallback result) {
        if (power == null) {
            result.onError("no code","room has no power module");
        }
        else {
            power.powerByCard(new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code,error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
    }
    public void powerByCardRoomOffline(IResultCallback result) {
        if (power == null) {
            result.onError("no code","room has no power module");
        }
        else {
            power.powerByCard(new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code,error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
    }
    public void powerByCardAfterMinutes(int minutes, RequestCallback callback) {
        if (power != null) {
            Log.d("checkinMood"+RoomNumber,"power card set after "+minutes+" minutes");
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    Log.d("checkinMood"+RoomNumber,"power card run");

                }
            }, (long) minutes * 60 * 1000);
        }
    }
    public void powerOffRoom(IResultCallback result) {
        if (power == null) {
            result.onError("no code","no power modules installed in this room");
        }
        else {
            power.powerOff(new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code,error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
    }
    public void powerOffRoomOffline(IResultCallback result) {
        if (power == null) {
            result.onError("no code","no power modules installed in this room");
        }
        else {
            power.powerOffOffline(new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code,error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
    }
    public void powerOffAfterMinutes(int minutes, RequestCallback callback) {
        if (power != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                }
            }, (long) minutes * 60 * 1000);
        }
    }
    // the lights of the check-in mood: empty for now (it was written for some projects only); it is set up later
    public void turnLightsOn() {
    }
    public void openCurtain() {
        if (isHasCurtain()) {
            for (CheckinCurtain cc : curtains) {
                cc.open(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {

                    }

                    @Override
                    public void onSuccess() {

                    }
                });
            }
        }
    }
    public void turnAcOn() {
        if (isHasAC()) {
            for (CheckinAC ac : acs) {
                ac.turnOn(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {

                    }

                    @Override
                    public void onSuccess() {

                    }
                });
            }
        }
    }
    // The room is put to the set point when nobody is in it (the scenario); the flag says it was done, so the guest temperature comes back once, when somebody is back.
    boolean acAtSetPoint = false;

    void setAcAtSetPoint(boolean value) {
        acAtSetPoint = value;
        fireRoom.child("acAtSetPoint").setValue(value ? 1 : 0);
    }

    public void setAcToSetPoint() {
        setAcAtSetPoint(true);
        if (isHasAC()) {
            for (CheckinAC ac : acs) {
                setAcSetPointWithRetry(ac, 0);
            }
        }
        if (isHasIRControl()) {
            // an infrared command always carries the whole state (power, temperature, mode, fan): it cannot change the temperature alone
            for (CheckInIRControl irc : irControls) {
                if (MyApp.app != null) {
                    irc.sendSetPointCommand(MyApp.app, new RequestOrder() {
                        @Override
                        public void onSuccess(String token) {
                            EventLog.scenario("ac", RoomNumber, RoomNumber+" set ac to set point sent "+irc.device.name);
                            EventLog.scenario("ac", RoomNumber, RoomNumber+"______________________________");
                        }

                        @Override
                        public void onFailed(String error) {
                            EventLog.scenario("ac", RoomNumber, RoomNumber+" set point send error "+error);
                            EventLog.scenario("ac", RoomNumber, RoomNumber+"______________________________");
                        }
                    });
                }
            }
        }
    }

    // a failed command is sent again (twice, 30 seconds apart) while the room is still empty
    void setAcSetPointWithRetry(CheckinAC ac, int attempt) {
        ac.setTemperature(PROJECT_VARIABLES.Temp, new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                EventLog.scenario("ac", RoomNumber, RoomNumber+" set ac to set point error "+ac.device.name+" "+ error+" attempt "+(attempt+1));
                if (attempt < 2) {
                    new Timer(true).schedule(new TimerTask() {
                        @Override
                        public void run() {
                            if (acAtSetPoint && !somebodyAfterDoorClose()) {
                                setAcSetPointWithRetry(ac, attempt + 1);
                            }
                        }
                    }, 30 * 1000L);
                }
            }

            @Override
            public void onSuccess() {
                EventLog.scenario("ac", RoomNumber, RoomNumber+" set ac to set point sent "+ac.device.name);
            }
        });
    }

    void restoreAcWhenBack() {
        if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && (isHasAC() || isHasIRControl())) {
            setAcToGuestTemperature();
        }
    }

    // somebody is back: the temperature of the guest returns, once (only when the scenario put the room to the set point)
    public void setAcToGuestTemperature() {
        if (!acAtSetPoint) {
            return;
        }
        setAcAtSetPoint(false);
        if (isHasAC()) {
            for (CheckinAC ac : acs) {
                if (ac.clientSetTemp != null && ac.setTempDp != null) {
                    if (!ac.clientSetTemp.equals(ac.setTempDp.getCurrent())) {
                        int v = Integer.parseInt(ac.clientSetTemp);
                        ac.setTemperature(v, new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" set client temp error "+error);
                                setAcAtSetPoint(true);
                            }

                            @Override
                            public void onSuccess() {
                                EventLog.scenario("ac", RoomNumber, RoomNumber+" set client temp done");
                            }
                        });
                        EventLog.scenario("ac", RoomNumber, RoomNumber+" temp return to guest temp ");
                    }
                }
            }
        }
        if (isHasIRControl()) {
            for(CheckInIRControl rc:irControls) {
                rc.sendSetGuestTempCommand(MyApp.app, new RequestOrder() {
                    @Override
                    public void onSuccess(String token) {

                    }

                    @Override
                    public void onFailed(String error) {
                        setAcAtSetPoint(true);
                    }
                });
            }
        }
    }
    public void cleanupRoomOn(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (!services.get(0).cleanup.getCurrent()) {
                services.get(0).cleanupOn(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }
    public void cleanupRoomOff(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (services.get(0).cleanup.getCurrent()) {
                services.get(0).cleanupOff(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }
    public void laundryRoomOn(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (!services.get(0).laundry.getCurrent()) {
                services.get(0).laundryOn(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }
    public void laundryRoomOff(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (services.get(0).laundry.getCurrent()) {
                getMainServiceSwitch().laundryOff(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }
    public void checkoutRoomOn(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (!services.get(0).checkout.getCurrent()) {
                services.get(0).checkoutOn(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }
    public void checkoutRoomOff(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (services.get(0).checkout.getCurrent()) {
                services.get(0).checkoutOff(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }
    public void dndRoomOn(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (!services.get(0).dnd.getCurrent()) {
                services.get(0).dndOn(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }
    public void dndRoomOff(IResultCallback result) {
        if (services == null || services.isEmpty()) {
            result.onError("no code","no service switch installed in this room");
        }
        else {
            if (services.get(0).dnd.getCurrent()) {
                services.get(0).dndOff(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        result.onError(code,error);
                    }

                    @Override
                    public void onSuccess() {
                        result.onSuccess();
                    }
                });
            }
        }
    }



    // service functions
    public void addCleanupOrder(RequestQueue Q) {
        if (getMainServiceSwitch().lastCleanup == 0) {
            Cleanup = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
            fireRoom.child("Cleanup").setValue(Cleanup);
        }
        fireRoom.child("dep").setValue("Cleanup");
        String url = MyApp.My_PROJECT.url + "reservations/addCleanupOrderControlDevice"+addCleanupCounter ;
        StringRequest addOrder = new GrmsRequest(Request.Method.POST,url, response -> {
            try {
                JSONObject result = new JSONObject(response);
                if (!result.getString("result").equals("success")) {
                    Log.d("addCleanupOrder", "error "+result.getString("error"));
                }
                else {
                    Log.d("addCleanupOrder", "done ");
                }
            } catch (JSONException e) {
                Log.d("addCleanupOrder", "error "+e.getMessage());
            }
        }, error -> Log.d("addCleanupOrder", "error "+error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> params = new HashMap<>();
                params.put("room_id" ,String.valueOf(id));
                return params;
            }
        };
        Q.add(addOrder);
        addCleanupCounter++;
        if (addCleanupCounter == 5) {
            addCleanupCounter = 1 ;
        }
    }
    public void addLaundryOrder(RequestQueue Q) {
        if (getMainServiceSwitch().lastLaundry == 0) {
            Laundry = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
            fireRoom.child("Laundry").setValue(Laundry);
        }
        fireRoom.child("dep").setValue("Laundry");
        Log.d("addLaundryRsp" , "started");
        String url = MyApp.My_PROJECT.url + "reservations/addLaundryOrderControlDevice"+addLaundryCounter;
        StringRequest addOrder = new GrmsRequest(Request.Method.POST,url, response -> {
            Log.d("addLaundryRsp" , response);
            try {
                JSONObject result = new JSONObject(response);
                if (!result.getString("result").equals("success")) {
                    Log.d("addLaundryRsp", result.getString("error"));
                }
            } catch (JSONException e) {
                Log.d("addLaundryRsp", e.toString());
            }
        }, error -> Log.d("addLaundryRsp" , error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> params = new HashMap<>();
                params.put("room_id" ,String.valueOf(id));
                return params;
            }
        };
        Q.add(addOrder);
        addLaundryCounter++;
        if (addLaundryCounter == 5) {
            addLaundryCounter = 1 ;
        }
    }
    public void addCheckoutOrder (RequestQueue Q) {
        if (getMainServiceSwitch().lastCheckout == 0) {
            Checkout = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
            fireRoom.child("Checkout").setValue(Checkout);
        }
        fireRoom.child("dep").setValue("Checkout");
        String url = MyApp.My_PROJECT.url + "reservations/addCheckoutOrderControlDevice"+addCheckoutCounter;
        StringRequest addOrder = new GrmsRequest(Request.Method.POST,url, response -> {
            Log.d("addCheckoutRsp" , response);
            try {
                JSONObject result = new JSONObject(response);
                if (!result.getString("result").equals("success")) {
                    Log.d("addCheckoutRsp", result.getString("error"));
                }
            } catch (JSONException e) {
                Log.d("addCheckoutRsp", e.toString());
            }
        }, error -> Log.d("addCheckoutRsp" , error.toString())) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> params = new HashMap<>();
                params.put("room_id" ,String.valueOf(id));
                return params;
            }
        };
        Q.add(addOrder);
        addCheckoutCounter++;
        if (addCheckoutCounter == 5) {
            addCheckoutCounter = 1 ;
        }
    }
    public void addDndOrder() {
        if (getMainServiceSwitch().lastDND == 0) {
            DND = Calendar.getInstance(Locale.getDefault()).getTimeInMillis();
            fireRoom.child("DND").setValue(DND);
        }
        fireRoom.child("dep").setValue("DND");
    }
    public void cancelDndOrder() {
        DND = 0;
        fireRoom.child("DND").setValue(DND);
    }
    public void cancelServiceOrder(RequestQueue Q,String type) {
        switch (type) {
            case "Cleanup":
                Cleanup = 0;
                fireRoom.child("Cleanup").setValue(0);
                break;
            case "Laundry":
                Laundry = 0;
                fireRoom.child("Laundry").setValue(0);
                break;
            case "Checkout":
                Checkout = 0;
                fireRoom.child("Checkout").setValue(0);
                break;
            case "RoomService":
                RoomService = 0;
                fireRoom.child("RoomService").setValue(0);
                break;
        }
        Log.d("remove"+type+"Order" , "pressed");
        String url = MyApp.My_PROJECT.url + "reservations/cancelServiceOrderControlDevice"+cancelOrderCounter;
        StringRequest removeOrder = new GrmsRequest(Request.Method.POST,url, response -> {
            try {
                JSONObject result = new JSONObject(response);
                if (!result.getString("result").equals("success")) {
                    Log.d("remove"+type+"Order" , "error "+result.getString("error"));
                }
            } catch (JSONException e) {
                Log.d("remove"+type+"Order" , "error "+e);
            }
        }, error -> Log.d("remove"+type+"Order" , "error "+error)) {
            @Override
            protected Map<String, String> getParams() {
                Map<String,String> params = new HashMap<>();
                params.put("room_id" ,String.valueOf(id));
                params.put("order_type",type);
                return params;
            }
        };
        Q.add(removeOrder);
        cancelOrderCounter++;
        if (cancelOrderCounter == 5) {
            cancelOrderCounter = 1 ;
        }
    }



    // set status
    public void setRoomOnline(boolean online) {
        if (online) {
            fireRoom.child("online").setValue(1);
        }
        else {
            fireRoom.child("online").setValue(0);
        }
    }
    public void setPowerStatus(int status) {
        fireRoom.child("powerStatus").setValue(status);
    }
    public void setRoomDoorStatus(int status) {
        this.doorStatus = status;
        RoomEvents.changed();
        fireRoom.child("doorStatus").setValue(status);
    }
    public void setRoomPowerStatus(int status) {
        this.powerStatus = status;
        RoomEvents.changed();
        fireRoom.child("powerStatus").setValue(status);
    }
    public void setRoomCurtainStatus(int status) {
        fireRoom.child("curtainStatus").setValue(status);
    }
    public void setRoomSomebody(boolean status) {
        somebody = false ;
        int val = 0;
        if (status) {
            val = 1;
        }
        this.ClientIn = val;
        RoomEvents.changed();
        fireRoom.child("ClientIn").setValue(val);
    }
    private void setFirstDoorOpen(boolean status) {
        firstDoorOpen = status;
        fireRoom.child("firstDoorOpen").setValue(firstDoorOpen);
    }
    private void setDoorSensorBattery(int battery) {
        fireRoom.child(CheckinDoorSensor.batteryFirebaseKey).setValue(battery);
    }
    private void setLockBattery(int battery) {
        fireRoom.child(CheckinLock.lockBatteryFirebaseKey).setValue(battery);
    }



    // get functions
    public void getReservation(RequestQueue queue,Room room) {
        queue.add(new GrmsRequest(Request.Method.GET, MyApp.My_PROJECT.url+"reservations/getRoomReservationNew?room_number="+room.RoomNumber, response -> Log.d("getReservation",response), error -> Log.d("getReservation",error.toString())));
    }
    public Suite getMySuite() {
        for (Suite s : MyApp.suites) {
            if (s.id == SuiteId) {
                return s;
            }
        }
        return null;
    }
    public List<CheckinDevice> getMyDevices() {
        List<CheckinDevice> devices = new ArrayList<>();
        if (isHasPower()) {
            devices.add(getPowerModule());
        }
        if (isHasAC()) {
            devices.addAll(acs);
        }
        if (isHasMotion()) {
            devices.addAll(motionSensors);
        }
        if (isHasCurtain()) {
            devices.addAll(curtains);
        }
        if (isHasLock()) {
            devices.addAll(locks);
        }
        if (isHasServiceSwitch()) {
            devices.addAll(services);
        }
        if (isHasDoorSensor()) {
            devices.addAll(doorSensors);
        }
        if (isHasGateway()) {
            devices.addAll(gateways);
        }
        if (isHasSwitch()) {
            devices.addAll(switches);
        }
        return devices;
    }
    public void getRoomReservationType(GetReservationType callback) {
        fireRoom.child("reservationType").addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    callback.onSuccess(Integer.parseInt(snapshot.getValue().toString()));
                }
                else {
                    callback.onError("type is null");
                }
            }

            // getting reservation  type failed
            @Override
            public void onCancelled(DatabaseError error) {
                callback.onError(error.toString());
            }
        });
    }
    boolean getIstMicrowaveSomebody() {
        if (motionSensors != null) {
            for (CheckinMotionSensor ms : motionSensors) {
                if (ms.sensorType.equals(MotionSensorsTypes.microwave.name())) {
                    if (ms.somebody) {
                        return true;
                    }
                }
            }
        }
        return false;
    }
    boolean isHasMicrowaveMotionSensor() {
        boolean status = false;
        if (isHasMotion()) {
            for (CheckinMotionSensor ms : motionSensors) {
                if (ms.sensorType.equals(MotionSensorsTypes.microwave.name())) {
                    status = true;
                    break;
                }
            }
        }
        return status;
    }
    boolean getIstPirSomebody() {
        if (motionSensors != null) {
            for (CheckinMotionSensor ms : motionSensors) {
                if (ms.sensorType.equals(MotionSensorsTypes.pir.name())) {
                    if (ms.somebody) {
                        return true;
                    }
                }
            }
        }
        return false;
    }




    // moods functions
    public NormalScene getLightsOnMood() {
        if (scenes != null) {
            for (NormalScene s : scenes) {
                if (s.getName().contains("LightsOn")) {
                    return s;
                }
            }
        }
        return null;
    }
    public NormalScene getMoodByName(String name) {
        if (scenes != null) {
            for (NormalScene s : scenes) {
                if (s.getName().equals(name)) {
                    return s;
                }
            }
        }
        return null;
    }
    void activateMood(String name) {
        NormalScene s = getMoodByName(name);
        if (s != null) {
            Log.d("lightsOnMood","mood found");
            ThingHomeSdk.newSceneInstance(s.getId()).enableScene(s.getId(), new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    Log.d("lightsOnMood","mood activate error "+error);
                }

                @Override
                public void onSuccess() {
                    Log.d("lightsOnMood","mood activated");
                }
            });
        }
        else {
            Log.d("lightsOnMood","mood null");
        }
    }
    void inActivateMood(String name) {
        Log.d("lightsOnMood","mood inactivate");
        NormalScene s = getMoodByName(name);
        if (s != null) {
            Log.d("lightsOnMood","mood found");
            Timer t = new Timer();
            if (MyApp.My_PROJECT.projectName.equals("P0003")) {
                t.schedule(new TimerTask() {
                    @Override
                    public void run() {
                        ThingHomeSdk.newSceneInstance(s.getId()).disableScene(s.getId(), new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {
                                Log.d("lightsOnMood","mood inactive error");
                            }

                            @Override
                            public void onSuccess() {
                                Log.d("lightsOnMood","mood inactivated");
                            }
                        });
                    }
                },1000 * 134);
            }
            else if (MyApp.My_PROJECT.projectName.equals("P0004")) {
                t.schedule(new TimerTask() {
                    @Override
                    public void run() {
                        ThingHomeSdk.newSceneInstance(s.getId()).disableScene(s.getId(), new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {
                                Log.d("lightsOnMood","mood inactive error");
                            }

                            @Override
                            public void onSuccess() {
                                Log.d("lightsOnMood","mood inactivated");
                            }
                        });
                    }
                },1000 * 15);
            }
        }
        else {
            Log.d("lightsOnMood","mood null");
        }
    }
    void runMood(String name,IResultCallback callback) {
        NormalScene s = getMoodByName(name);
        if (s != null) {
            ThingHomeSdk.newSceneInstance(s.getId()).executeScene(new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    Log.d("moodExecute"+name,"error "+error);
                    callback.onError(code,error);
                }

                @Override
                public void onSuccess() {
                    Log.d("moodExecute"+name,"done");
                    callback.onSuccess();
                }
            });
        }
    }
    public static boolean searchScene (List<SceneBean> list , String name) {
        for (int i=0 ; i<list.size();i++) {
            if (list.get(i).getName().equals(name)) {
                return false;
            }
        }
        return true;
    }
    public static String getRoomNumberFromSceneName(NormalScene s) {
        if (s.getName().contains("Living Mood")) {
            return s.getName().split("Living Mood")[0];
        }
        else if (s.getName().contains("Sleep Mood")) {
            return s.getName().split("Sleep Mood")[0];
        }
        else if (s.getName().contains("Work Mood")) {
            return s.getName().split("Work Mood")[0];
        }
        else if (s.getName().contains("Romance Mood")) {
            return s.getName().split("Romance Mood")[0];
        }
        else if (s.getName().contains("Read Mood")) {
            return s.getName().split("Read Mood")[0];
        }
        else if (s.getName().contains("MasterOff Mood")) {
            return s.getName().split("MasterOff Mood")[0];
        }
        else if (s.getName().contains("LightsOn")) {
            return s.getName().split("LightsOn")[0];
        }
        else if (s.getName().contains("Opposite")) {
            return s.getName().split("Opposite")[0];
        }
        else if (s.getName().contains("Other")) {
            return s.getName().split("Other")[0];
        }
        else {
            return null;
        }
    }
    public void createRoomServiceMoods(HomeBean h,List<SceneBean> list) {
        if (h != null) {
            if (PROJECT_VARIABLES.cleanupButton != 0 && PROJECT_VARIABLES.dndButton != 0) {
                if (getMainServiceSwitch() != null) {
                    if (getMainServiceSwitch().device.dps.get(String.valueOf(PROJECT_VARIABLES.cleanupButton)) != null && getMainServiceSwitch().device.dps.get(String.valueOf(PROJECT_VARIABLES.dndButton)) != null) {
                        if (searchScene(list,RoomNumber+"ServiceSwitchDNDScene2")) {
                            List<SceneCondition> condS = new ArrayList<>();
                            List<SceneTask> tasks = new ArrayList<>();
                            BoolRule rule = BoolRule.newInstance("dp" + PROJECT_VARIABLES.dndButton, true);
                            SceneCondition cond = SceneCondition.createDevCondition(getMainServiceSwitch().device, String.valueOf(PROJECT_VARIABLES.dndButton), rule);
                            condS.add(cond);
                            HashMap<String, Object> taskMap = new HashMap<>();
                            taskMap.put(String.valueOf(PROJECT_VARIABLES.cleanupButton), false); // Starts a device.
                            SceneTask task = ThingHomeSdk.getSceneManagerInstance().createDpTask(getMainServiceSwitch().device.devId, taskMap);
                            tasks.add(task);
                            ThingHomeSdk.getSceneManagerInstance().createScene(
                                    h.getHomeId(),
                                    RoomNumber + "ServiceSwitchDNDScene2", // The name of the scene.
                                    false,
                                    defaultImage,  // Indicates whether the scene is displayed on the homepage.
                                    condS, // The effective period. This parameter is optional.
                                    tasks, // The conditions.
                                    null,     // The tasks.
                                    SceneBean.MATCH_TYPE_AND, // The type of trigger conditions to match.
                                    new IThingResultCallback<SceneBean>() {
                                        @Override
                                        public void onSuccess(SceneBean sceneBean) {
                                            Log.d("SCENE_DND1", "createScene Success");
                                            ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new
                                                    IResultCallback() {
                                                        @Override
                                                        public void onSuccess() {
                                                            Log.d("SCENE_DND1", "enable Scene Success");
                                                        }

                                                        @Override
                                                        public void onError(String errorCode, String errorMessage) {
                                                            Log.d("SCENE_DND1", errorMessage + " " + errorCode);
                                                        }
                                                    });
                                        }

                                        @Override
                                        public void onError(String errorCode, String errorMessage) {
                                            Log.d("SCENE_DND1", errorMessage + " " + errorCode);
                                        }
                                    });
                        }
                        if (searchScene(list,RoomNumber + "ServiceSwitchCleanupScene")) {
                            List<SceneCondition> condS = new ArrayList<>();
                            List<SceneTask> tasks = new ArrayList<>();
                            BoolRule rule = BoolRule.newInstance("dp" + PROJECT_VARIABLES.cleanupButton, true);
                            SceneCondition cond = SceneCondition.createDevCondition(getMainServiceSwitch().device, String.valueOf(PROJECT_VARIABLES.cleanupButton), rule);
                            condS.add(cond);
                            HashMap<String, Object> taskMap = new HashMap<>();
                            taskMap.put(String.valueOf(PROJECT_VARIABLES.dndButton), false); // Starts a device.
                            SceneTask task = ThingHomeSdk.getSceneManagerInstance().createDpTask(getMainServiceSwitch().device.devId, taskMap);
                            tasks.add(task);
                            Timer t = new Timer();
                            t.schedule(new TimerTask() {
                                @Override
                                public void run() {
                                    ThingHomeSdk.getSceneManagerInstance().createScene(
                                            h.getHomeId(),
                                            RoomNumber + "ServiceSwitchCleanupScene", // The name of the scene.
                                            false,
                                            defaultImage,  // Indicates whether the scene is displayed on the homepage.
                                            condS, // The effective period. This parameter is optional.
                                            tasks, // The conditions.
                                            null,     // The tasks.
                                            SceneBean.MATCH_TYPE_AND, // The type of trigger conditions to match.
                                            new IThingResultCallback<SceneBean>() {
                                                @Override
                                                public void onSuccess(SceneBean sceneBean) {
                                                    Log.d("SCENE_Cleanup", "createScene Success");
                                                    ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new
                                                            IResultCallback() {
                                                                @Override
                                                                public void onSuccess() {
                                                                    Log.d("SCENE_Cleanup", "enable Scene Success");
                                                                }

                                                                @Override
                                                                public void onError(String errorCode, String errorMessage) {
                                                                    Log.d("SCENE_Cleanup", errorMessage);
                                                                }
                                                            });
                                                }

                                                @Override
                                                public void onError(String errorCode, String errorMessage) {
                                                    Log.d("SCENE_Cleanup", errorMessage);
                                                }
                                            });
                                }
                            },2000);

                        }
                    }
                }
            }
            if (PROJECT_VARIABLES.laundryButton != 0 && PROJECT_VARIABLES.dndButton != 0) {
                if (getMainServiceSwitch() != null) {
                    if (getMainServiceSwitch().device.dps.get(String.valueOf(PROJECT_VARIABLES.laundryButton)) != null && getMainServiceSwitch().device.dps.get(String.valueOf(PROJECT_VARIABLES.dndButton)) != null) {
                        if (searchScene(list,RoomNumber + "ServiceSwitchDNDScene3")) {
                            List<SceneCondition> condS = new ArrayList<>();
                            List<SceneTask> tasks = new ArrayList<>();
                            BoolRule rule = BoolRule.newInstance("dp" + PROJECT_VARIABLES.dndButton, true);
                            SceneCondition cond = SceneCondition.createDevCondition(getMainServiceSwitch().device, String.valueOf(PROJECT_VARIABLES.dndButton), rule);
                            condS.add(cond);
                            HashMap<String, Object> taskMap = new HashMap<>();
                            taskMap.put(String.valueOf(PROJECT_VARIABLES.laundryButton), false); // Starts a device.
                            SceneTask task = ThingHomeSdk.getSceneManagerInstance().createDpTask(getMainServiceSwitch().device.devId, taskMap);
                            tasks.add(task);
                            Timer t = new Timer();
                            t.schedule(new TimerTask() {
                                @Override
                                public void run() {
                                    ThingHomeSdk.getSceneManagerInstance().createScene(
                                            h.getHomeId(),
                                            RoomNumber + "ServiceSwitchDNDScene3", // The name of the scene.
                                            false,
                                            defaultImage,  // Indicates whether the scene is displayed on the homepage.
                                            condS, // The effective period. This parameter is optional.
                                            tasks, // The conditions.
                                            null,     // The tasks.
                                            SceneBean.MATCH_TYPE_AND, // The type of trigger conditions to match.
                                            new IThingResultCallback<SceneBean>() {
                                                @Override
                                                public void onSuccess(SceneBean sceneBean) {
                                                    Log.d("SCENE_DND2", "createScene Success");
                                                    ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new
                                                            IResultCallback() {
                                                                @Override
                                                                public void onSuccess() {
                                                                    Log.d("SCENE_DND2", "enable Scene Success");
                                                                }

                                                                @Override
                                                                public void onError(String errorCode, String errorMessage) {
                                                                    Log.d("SCENE_DND2", errorMessage);
                                                                }
                                                            });
                                                }

                                                @Override
                                                public void onError(String errorCode, String errorMessage) {
                                                    Log.d("SCENE_DND2", errorMessage);
                                                }
                                            });
                                }
                            }, 4000);

                        }
                        if (searchScene(list, RoomNumber + "ServiceSwitchLaundryScene")) {
                            List<SceneCondition> condS = new ArrayList<>();
                            List<SceneTask> tasks = new ArrayList<>();
                            BoolRule rule = BoolRule.newInstance("dp" + PROJECT_VARIABLES.laundryButton, true);
                            SceneCondition cond = SceneCondition.createDevCondition(getMainServiceSwitch().device, String.valueOf(PROJECT_VARIABLES.laundryButton), rule);
                            condS.add(cond);
                            HashMap<String, Object> taskMap = new HashMap<>();
                            taskMap.put(String.valueOf(PROJECT_VARIABLES.dndButton), false); // Starts a device.
                            SceneTask task = ThingHomeSdk.getSceneManagerInstance().createDpTask(getMainServiceSwitch().device.devId, taskMap);
                            tasks.add(task);
                            Timer t = new Timer();
                            t.schedule(new TimerTask() {
                                @Override
                                public void run() {
                                    ThingHomeSdk.getSceneManagerInstance().createScene(
                                            h.getHomeId(),
                                            RoomNumber + "ServiceSwitchLaundryScene", // The name of the scene.
                                            false,
                                            defaultImage,  // Indicates whether the scene is displayed on the homepage.
                                            condS, // The effective period. This parameter is optional.
                                            tasks, // The conditions.
                                            null,     // The tasks.
                                            SceneBean.MATCH_TYPE_AND, // The type of trigger conditions to match.
                                            new IThingResultCallback<SceneBean>() {
                                                @Override
                                                public void onSuccess(SceneBean sceneBean) {
                                                    Log.d("SCENE_Laundry", "createScene Success");
                                                    ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new
                                                            IResultCallback() {
                                                                @Override
                                                                public void onSuccess() {
                                                                    Log.d("SCENE_Laundry", "enable Scene Success");
                                                                }

                                                                @Override
                                                                public void onError(String errorCode, String errorMessage) {
                                                                    Log.d("SCENE_Laundry", errorMessage);
                                                                }
                                                            });
                                                }

                                                @Override
                                                public void onError(String errorCode, String errorMessage) {
                                                    Log.d("SCENE_Laundry", errorMessage);
                                                }
                                            });
                                }
                            },6000);

                        }
                    }
                }
            }
            if (PROJECT_VARIABLES.checkoutButton != 0 && PROJECT_VARIABLES.dndButton != 0) {
                if (getMainServiceSwitch() != null) {
                    if (getMainServiceSwitch().device.dps.get(String.valueOf(PROJECT_VARIABLES.checkoutButton)) != null && getMainServiceSwitch().device.dps.get(String.valueOf(PROJECT_VARIABLES.dndButton)) != null) {
                        if (searchScene(list, RoomNumber + "ServiceSwitchDNDScene4")) {
                            List<SceneCondition> condS = new ArrayList<>();
                            List<SceneTask> tasks = new ArrayList<>();
                            BoolRule rule = BoolRule.newInstance("dp" + PROJECT_VARIABLES.dndButton, true);
                            SceneCondition cond = SceneCondition.createDevCondition(getMainServiceSwitch().device, String.valueOf(PROJECT_VARIABLES.dndButton), rule);
                            condS.add(cond);
                            HashMap<String, Object> taskMap = new HashMap<>();
                            taskMap.put(String.valueOf(PROJECT_VARIABLES.checkoutButton), false); // Starts a device.
                            SceneTask task = ThingHomeSdk.getSceneManagerInstance().createDpTask(getMainServiceSwitch().device.devId, taskMap);
                            tasks.add(task);
                            Timer t = new Timer();
                            t.schedule(new TimerTask() {
                                @Override
                                public void run() {
                                    ThingHomeSdk.getSceneManagerInstance().createScene(
                                            h.getHomeId(),
                                            RoomNumber + "ServiceSwitchDNDScene4", // The name of the scene.
                                            false,
                                            defaultImage,  // Indicates whether the scene is displayed on the homepage.
                                            condS, // The effective period. This parameter is optional.
                                            tasks, // The conditions.
                                            null,     // The tasks.
                                            SceneBean.MATCH_TYPE_AND, // The type of trigger conditions to match.
                                            new IThingResultCallback<SceneBean>() {
                                                @Override
                                                public void onSuccess(SceneBean sceneBean) {
                                                    Log.d("SCENE_DND2", "createScene Success");
                                                    ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new
                                                            IResultCallback() {
                                                                @Override
                                                                public void onSuccess() {
                                                                    Log.d("SCENE_DND2", "enable Scene Success");
                                                                }

                                                                @Override
                                                                public void onError(String errorCode, String errorMessage) {
                                                                    Log.d("SCENE_DND2", errorMessage);
                                                                }
                                                            });
                                                }

                                                @Override
                                                public void onError(String errorCode, String errorMessage) {
                                                    Log.d("SCENE_DND2", errorMessage);
                                                }
                                            });
                                }
                            },8000);

                        }
                        if (searchScene(list, RoomNumber + "ServiceSwitchCheckoutScene")) {
                            List<SceneCondition> condS = new ArrayList<>();
                            List<SceneTask> tasks = new ArrayList<>();
                            BoolRule rule = BoolRule.newInstance("dp" + PROJECT_VARIABLES.checkoutButton, true);
                            SceneCondition cond = SceneCondition.createDevCondition(getMainServiceSwitch().device, String.valueOf(PROJECT_VARIABLES.checkoutButton), rule);
                            condS.add(cond);
                            HashMap<String, Object> taskMap = new HashMap<>();
                            taskMap.put(String.valueOf(PROJECT_VARIABLES.dndButton), false); // Starts a device.
                            SceneTask task = ThingHomeSdk.getSceneManagerInstance().createDpTask(getMainServiceSwitch().device.devId, taskMap);
                            tasks.add(task);
                            Timer t = new Timer();
                            t.schedule(new TimerTask() {
                                @Override
                                public void run() {
                                    ThingHomeSdk.getSceneManagerInstance().createScene(
                                            h.getHomeId(),
                                            RoomNumber + "ServiceSwitchCheckoutScene", // The name of the scene.
                                            false,
                                            defaultImage,  // Indicates whether the scene is displayed on the homepage.
                                            condS, // The effective period. This parameter is optional.
                                            tasks, // The conditions.
                                            null,     // The tasks.
                                            SceneBean.MATCH_TYPE_AND, // The type of trigger conditions to match.
                                            new IThingResultCallback<SceneBean>() {
                                                @Override
                                                public void onSuccess(SceneBean sceneBean) {
                                                    Log.d("SCENE_Laundry", "createScene Success");
                                                    ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new
                                                            IResultCallback() {
                                                                @Override
                                                                public void onSuccess() {
                                                                    Log.d("SCENE_Laundry", "enable Scene Success");
                                                                }

                                                                @Override
                                                                public void onError(String errorCode, String errorMessage) {
                                                                    Log.d("SCENE_Laundry", errorMessage);
                                                                }
                                                            });
                                                }

                                                @Override
                                                public void onError(String errorCode, String errorMessage) {
                                                    Log.d("SCENE_Laundry", errorMessage);
                                                }
                                            });
                                }
                            },10000);

                        }
                    }
                }
            }
        }
    }
    void turnOffPathRoomLights(PROJECT p,int sensorNumber) {
        if (p.projectName.equals("P0007")) {
            switch (RoomNumber) {
                case 101:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 4) {
                                if (cs.device.name.equals(RoomNumber+"Switch1")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 3)  {
                                if (cs.device.name.equals(RoomNumber+"Switch2")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                case 112:
                case 312:
                case 512:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 4) {
                                if (cs.device.name.equals(RoomNumber+"Switch2")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 5)  {
                                if (cs.device.name.equals(RoomNumber+"Switch3")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                case 201:
                case 501:
                case 601:
                case 801:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 4) {
                                if (cs.device.name.equals(RoomNumber+"Switch3")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 3)  {
                                if (cs.device.name.equals(RoomNumber+"Switch2")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                case 212:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 4) {
                                if (cs.device.name.equals(RoomNumber+"Switch3")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 5)  {
                                if (cs.device.name.equals(RoomNumber+"Switch2")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                case 301:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 4) {
                                if (cs.device.name.equals(RoomNumber+"Switch4")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 3)  {
                                if (cs.device.name.equals(RoomNumber+"Switch3")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                case 401:
                case 701:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 3) {
                                if (cs.device.name.equals(RoomNumber+"Switch2")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 4)  {
                                if (cs.device.name.equals(RoomNumber+"Switch3")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                case 412:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 4) {
                                if (cs.device.name.equals(RoomNumber+"Switch1")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 5)  {
                                if (cs.device.name.equals(RoomNumber+"Switch3")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                case 712:
                case 812:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (sensorNumber == 5) {
                                if (cs.device.name.equals(RoomNumber+"Switch3")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                            else if (sensorNumber == 4)  {
                                if (cs.device.name.equals(RoomNumber+"Switch2")) {
                                    if (cs.dp1 != null) {
                                        cs.dp1.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp2 != null) {
                                        cs.dp2.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp3 != null) {
                                        cs.dp3.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                    if (cs.dp4 != null) {
                                        cs.dp4.turnOff(new IResultCallback() {
                                            @Override
                                            public void onError(String code, String error) {

                                            }

                                            @Override
                                            public void onSuccess() {

                                            }
                                        });
                                    }
                                }
                            }
                        }
                    }
                    break;
                default:
                    for (CheckinSwitch cs : switches) {
                        if (cs != null) {
                            if (cs.dp1 != null) {
                                cs.dp1.turnOff(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                            if (cs.dp2 != null) {
                                cs.dp2.turnOff(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                            if (cs.dp3 != null) {
                                cs.dp3.turnOff(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                            if (cs.dp4 != null) {
                                cs.dp4.turnOff(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                        }
                    }
            }
        }
        else if (p.projectName.equals("apiTest")) {
            for (CheckinSwitch cs : switches) {
                if (cs != null) {
                    if (cs.dp1 != null) {
                        cs.dp1.turnOff(new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {

                            }

                            @Override
                            public void onSuccess() {

                            }
                        });
                    }
                    if (cs.dp2 != null) {
                        cs.dp2.turnOff(new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {

                            }

                            @Override
                            public void onSuccess() {

                            }
                        });
                    }
                    if (cs.dp3 != null) {
                        cs.dp3.turnOff(new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {

                            }

                            @Override
                            public void onSuccess() {

                            }
                        });
                    }
                    if (cs.dp4 != null) {
                        cs.dp4.turnOff(new IResultCallback() {
                            @Override
                            public void onError(String code, String error) {

                            }

                            @Override
                            public void onSuccess() {

                            }
                        });
                    }
                }
            }
        }
    }
    void turnOffAllPathRoomLights() {
        for (CheckinSwitch cs : switches) {
            if (cs != null) {
                if (cs.dp1 != null) {
                    cs.dp1.turnOff(new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {

                        }

                        @Override
                        public void onSuccess() {

                        }
                    });
                }
                if (cs.dp2 != null) {
                    cs.dp2.turnOff(new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {

                        }

                        @Override
                        public void onSuccess() {

                        }
                    });
                }
                if (cs.dp3 != null) {
                    cs.dp3.turnOff(new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {

                        }

                        @Override
                        public void onSuccess() {

                        }
                    });
                }
                if (cs.dp4 != null) {
                    cs.dp4.turnOff(new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {

                        }

                        @Override
                        public void onSuccess() {

                        }
                    });
                }
            }
        }
    }
    void stopPowerScenario() {
        powerScene = false;
        if (electricTimer != null) {
            electricTimer.cancel();
            electricTimer = null;
            EventLog.scenario("power", RoomNumber, RoomNumber+" power scenario cancelled");
            EventLog.scenario("power", RoomNumber, RoomNumber+"---------------------------------------");
        }
    }
    void stopSuiteRoomsPowerScenario() {
        if (SuiteStatus == 2) {
            Suite suite = getMySuite();
            if (suite != null) {
                suite.RoomsList.remove(this);
                for (Room r : suite.RoomsList) {
                }
            }
        }
    }
    void startPowerScenario() {
        EventLog.scenario("power", RoomNumber, RoomNumber+"---------------------------------------");
        EventLog.scenario("power", RoomNumber, RoomNumber+" power scenario started ");
        powerScene = true;
        if (electricTimer == null) {
            electricTimer = new Timer();
        }
        else {
            electricTimer.cancel();
            electricTimer = null;
        }
        electricTimer = new Timer();
        electricTimer.schedule(new TimerTask() {
            @Override
            public void run() {
                EventLog.scenario("power", RoomNumber, RoomNumber+" time out power scene: "+powerScene+" is somebody: "+getIstMicrowaveSomebody());
                if (powerScene && !getIstMicrowaveSomebody()) {
                    EventLog.scenario("power", RoomNumber, RoomNumber+" run power off");
                    powerScene = false;
                }
            }
        },1000L * 60 * powerScenarioTimeInMinutes);
    }
    void startSuiteRoomsPowerScenario() {
        if (SuiteStatus == 2) {
            Suite suite = getMySuite();
            if (suite != null) {
                suite.RoomsList.remove(this);
                for (Room r : suite.RoomsList) {
                }
            }
        }
    }
    void runNobodyMode(IResultCallback callback) {
        // TODO prepare what to do when nobody in room
        runMood(RoomNumber+"Other6 Mood", new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                callback.onError(code,error);
            }

            @Override
            public void onSuccess() {
                callback.onSuccess();
            }
        });
    }
    void runPowerOffMode() {
    }

    // Somebody is in the room when a sensor saw a movement after the door was closed (a microwave sensor also while it still reports presence).
    boolean somebodyAfterDoorClose() {
        if (motionSensors == null) {
            return false;
        }
        for (CheckinMotionSensor ms : motionSensors) {
            if (ms.sensorType.equals(MotionSensorsTypes.microwave.name())) {
                // a presence sensor holds "presence" while somebody is there: its state now is the answer
                if (ms.somebody) {
                    return true;
                }
            }
            else if (ms.lastMotionTime >= doorClosedAt) {
                // a PIR only pulses: a pulse after the door was closed means somebody moved inside
                return true;
            }
        }
        return false;
    }

    // A sensor that does not answer cannot say the room is empty: the power stays.
    boolean motionSensorOffline() {
        if (motionSensors == null) {
            return true;
        }
        for (CheckinMotionSensor ms : motionSensors) {
            if (!ms.online || !ms.device.getIsOnline()) {
                EventLog.scenario("power", RoomNumber, RoomNumber+" sensor "+ms.device.name+" is offline");
                return true;
            }
        }
        return false;
    }

    // The door was closed and nobody moved for the interval: the power goes off, with the nobody mood when the room has it and directly when it does not (or when it failed).
    // The power scenario works in this room: there is no power saver (it does the work with its card reader), the room has a door sensor and a power module,
    // the scenario is on for the hotel and, when the settings say so, the room is booked.
    boolean powerScenarioApplies() {
        return !PROJECT_VARIABLES.isPowerSaverInstalled() && isHasDoorSensor() && isHasPower()
                && PROJECT_VARIABLES.isPowerScenarioActive()
                && (!PROJECT_VARIABLES.isPowerScenarioBookedOnly() || roomStatus == 2);
    }

    void powerOffWhenNobody(int attempt) {
        // the settings may have changed while the interval was running (stopped for the hotel, or the room is not booked any more)
        if (!powerScenarioApplies()) {
            EventLog.scenario("power", RoomNumber, RoomNumber+" power scenario does not apply now (off for the hotel or the room is not booked), power stays");
            return;
        }
        if (isHasDoorSensor() && getMainRoomDoorSensor().isDoorOpen()) {
            EventLog.scenario("power", RoomNumber, RoomNumber+" door is open, power stays");
            return;
        }
        // a sensor that does not answer comes first: what it said last is old and says nothing about the room now (to take it off the wall one has to go in, so its last word is "somebody")
        if (motionSensorOffline()) {
            EventLog.scenario("power", RoomNumber, RoomNumber+" sensors do not answer, keep power");
            return;
        }
        if (somebodyAfterDoorClose()) {
            EventLog.scenario("power", RoomNumber, RoomNumber+" somebody in room, keep power");
            return;
        }
        EventLog.scenario("power", RoomNumber, RoomNumber+" nobody in room, power off, attempt "+(attempt+1));
        IResultCallback result = new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                EventLog.scenario("power", RoomNumber, RoomNumber+" power off failed "+code+" "+error);
                retryPowerOff(attempt);
            }

            @Override
            public void onSuccess() {
                EventLog.scenario("power", RoomNumber, RoomNumber+" power off sent");
                verifyPowerOff(attempt);
            }
        };
        if (attempt == 0 && getMoodByName(RoomNumber+"Other6 Mood") != null) {
            runNobodyMode(result);
        }
        else {
            powerOffRoom(result);
        }
    }

    void retryPowerOff(int attempt) {
        if (attempt >= 2) {
            EventLog.scenario("power", RoomNumber, RoomNumber+" power off failed 3 times, giving up");
            return;
        }
        scheduleAgain(attempt, 60 * 1000L);
    }

    // the command went out: some seconds later the power module must say that it is off
    void verifyPowerOff(int attempt) {
        if (powerOffTimer != null) {
            powerOffTimer.cancel();
        }
        powerOffTimer = new Timer();
        powerOffTimer.schedule(new TimerTask() {
            @Override
            public void run() {
                boolean stillOn = power != null && power.isAnyOn();
                if (stillOn) {
                    EventLog.scenario("power", RoomNumber, RoomNumber+" power is still on after the command");
                    retryPowerOff(attempt);
                }
                else {
                    EventLog.scenario("power", RoomNumber, RoomNumber+" power is off");
                }
            }
        }, 20 * 1000L);
    }

    void scheduleAgain(int attempt, long afterMs) {
        if (powerOffTimer != null) {
            powerOffTimer.cancel();
        }
        powerOffTimer = new Timer();
        powerOffTimer.schedule(new TimerTask() {
            @Override
            public void run() {
                powerOffWhenNobody(attempt + 1);
            }
        }, afterMs);
    }
    void startRoomSomebodyCheck() {
        if (isHasMotion()) {
            if (somebodyTimer == null) {
                somebodyTimer = new Timer();
            }
            else {
                somebodyTimer.cancel();
            }
            EventLog.scenario("presence", RoomNumber, RoomNumber+"______________________________");
            EventLog.scenario("presence", RoomNumber, RoomNumber+" somebody check started with "+PROJECT_VARIABLES.Interval+" minutes" );
            if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && isHasMotion() && (isHasAC() || isHasIRControl()) ) {
                EventLog.scenario("ac", RoomNumber, RoomNumber+"______________________________");
                EventLog.scenario("ac", RoomNumber, RoomNumber+" ac scenario started with "+PROJECT_VARIABLES.Interval+" minutes" );
            }
            if (powerScenarioApplies()) {
                EventLog.scenario("power", RoomNumber, RoomNumber+"______________________________");
                EventLog.scenario("power", RoomNumber, RoomNumber+" power scenario started with "+PROJECT_VARIABLES.Interval+" minutes" );
            }
            doorClosedAt = System.currentTimeMillis();
            presenceChecking = true;
            somebodyTimer = new Timer();
            somebodyTimer.schedule(new TimerTask() {
                @Override
                public void run() {
                    presenceChecking = false;
                    setRoomSomebody(somebodyAfterDoorClose());
                    EventLog.scenario("presence", RoomNumber, RoomNumber+" somebody check finish: Somebody = "+getIstMicrowaveSomebody());
                    EventLog.scenario("presence", RoomNumber, RoomNumber+"______________________________");
                    if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && isHasMotion() && (isHasAC() || isHasIRControl()) ) {
                        EventLog.scenario("ac", RoomNumber, RoomNumber+" ac scenario finish, somebody = "+somebodyAfterDoorClose());
                        if (motionSensorOffline()) {
                            EventLog.scenario("ac", RoomNumber, RoomNumber+" sensors do not answer, keep temperature");
                        }
                        else if (!somebodyAfterDoorClose()) {
                            setAcToSetPoint();
                            EventLog.scenario("ac", RoomNumber, RoomNumber+" nobody in room, put temperature to setpoint");
                            EventLog.scenario("ac", RoomNumber, RoomNumber+"______________________________");
                        }
                        else {
                            EventLog.scenario("ac", RoomNumber, RoomNumber+" somebody in room, keep temperature");
                            EventLog.scenario("ac", RoomNumber, RoomNumber+"______________________________");
                        }
                    }
                    if (powerScenarioApplies()) {
                        powerOffWhenNobody(0);
                    }
                }
            }, PROJECT_VARIABLES.intervalMs());
        }
    }
    // a scenario of this room is waiting for its time (the app must not be restarted now)
    public boolean isScenarioBusy() {
        return presenceChecking || powerOffTimer != null;
    }

    void stopRoomSomebodyCheck() {
        presenceChecking = false;
        if (somebodyTimer != null) {
            somebodyTimer.cancel();
        }
        if (powerOffTimer != null) {
            powerOffTimer.cancel();
            powerOffTimer = null;
        }
        EventLog.scenario("presence", RoomNumber, RoomNumber+" somebody check canceled");
        EventLog.scenario("presence", RoomNumber, RoomNumber+"---------------------------------------");
        if (PROJECT_VARIABLES.isAcScenarioActive() && isHasDoorSensor() && isHasMotion() && (isHasAC() || isHasIRControl()) ) {
            EventLog.scenario("ac", RoomNumber, RoomNumber+" ac scenario canceled");
            EventLog.scenario("ac", RoomNumber, RoomNumber+"______________________________");
        }
        if (powerScenarioApplies()) {
            EventLog.scenario("power", RoomNumber, RoomNumber+" power scenario canceled");
            EventLog.scenario("power", RoomNumber, RoomNumber+"______________________________");
        }
    }
    void startLightsOffScenario() {
        Log.d("lightscenario","start");
        if (isHasSwitch()) {
            if (lightsOffTimer == null) {
                lightsOffTimer = new Timer();
            }
            else {
                lightsOffTimer.cancel();
            }
            lightsOffTimer = new Timer();
            lightsOffTimer.schedule(new TimerTask() {
                @Override
                public void run() {
                    Log.d("lightscenario","run");
                    for (CheckinSwitch cs : switches) {
                        if (cs.device.name.equals(RoomNumber+"Switch1")) {
                            if (cs.dp4 != null) {
                                cs.dp4.turnOff(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                        }
                        else if (cs.device.name.equals(RoomNumber+"Switch2")) {
                            if (cs.dp2 != null) {
                                cs.dp2.turnOff(new IResultCallback() {
                                    @Override
                                    public void onError(String code, String error) {

                                    }

                                    @Override
                                    public void onSuccess() {

                                    }
                                });
                            }
                        }
                    }
                }
            }, 1000L * 60 * 3);
        }
    }
    void stopLightsOffScenario() {
        if (lightsOffTimer != null) {
            lightsOffTimer.cancel();
        }
    }



    // static functions
    public static void sortRoomsByNumber(List<Room> room) {
        for (int i = 0; i < room.size(); i++) {
            for (int j = 1; j < (room.size() - i); j++) {
                if (room.get(j - 1).RoomNumber > room.get(j).RoomNumber) {
                    Collections.swap(room, j, j - 1);
                }
            }
        }
    }
    public static void setRoomsBuildingsAndFloors(List<Room> rooms,List<Building> buildings,List<Floor> floors) {
        Log.d("roomBuildingFloor",floors.size()+" ");
        for (Floor f :floors) {
            Log.d("roomBuildingFloor",f.id+" "+f.floorNumber+" "+f.rooms);
        }
        for (Room r :rooms) {
            r.setRoomBuilding(buildings);
            r.setRoomFloor(floors);
            Log.d("roomBuildingFloor",r.RoomNumber+" "+r.building.buildingNo+" "+r.floor_id+" "+r.floor.floorNumber);
        }
    }
    public static void setRoomsFireRooms(List<Room> rooms,FirebaseDatabase database) {
        for (Room r :rooms) {
            r.setFireRoom(database);
        }
    }
    public static void setRoomsFireRooms(PROJECT p,List<Room> rooms,FirebaseDatabase database) {
        for (Room r :rooms) {
            r.setFireRoom(p,database);
        }
    }
    public static void setRoomsFireRoomsListener(List<Room> rooms) {
        for (Room r : rooms) {
            r.setFireRoomListeners();
        }
    }
    public static void removeRoomsFireRoomsListener(List<Room> rooms) {
        for (Room r : rooms) {
            r.removeFireRoomListeners();
        }
    }
    /** At the start the node of the controls of every room is removed: the devices write it again from what they are now (nothing of a device that was taken away stays) */
    public static void resetDevicesControlNodes(List<Room> rooms) {
        if (rooms == null) {
            return;
        }
        for (Room room : rooms) {
            if (room.devicesControlReference != null) {
                room.devicesControlReference.removeValue();
            }
        }
    }

    public static void setRoomsFireRoomsDevicesControlListener(List<Room> rooms) {
        for (Room room : rooms) {
            if (room.isHasPower()) {
                room.power.setFirebaseDevicesControl(room.devicesControlReference);
            }
            if (room.isHasCurtain()) {
                for (CheckinCurtain cc : room.curtains) {
                    cc.setFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasAC()) {
                for (CheckinAC ca : room.acs) {
                    ca.setFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasLock()) {
                for (CheckinLock cl : room.locks) {
                    cl.setFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasSwitch()) {
                for (CheckinSwitch cs : room.switches) {
                    cs.setFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasServiceSwitch()) {
                room.getMainServiceSwitch().setFirebaseDevicesControl(room.fireRoom);
            }
            if (room.isHasShutter()) {
                for (CheckinShutter cs : room.shutters) {
                    cs.setFirebaseDevicesControl(room.devicesControlReference);
                }
            }
        }
    }
    public static void removeRoomFireRoomsDevicesControlListener(List<Room> rooms){
        for (Room room : rooms) {
            if (room.isHasPower()) {
                room.power.removeFirebaseDevicesControl(room.devicesControlReference);
            }
            if (room.isHasCurtain()) {
                for (CheckinCurtain cc : room.curtains) {
                    cc.removeFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasAC()) {
                for (CheckinAC ca : room.acs) {
                    ca.removeFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasLock()) {
                for (CheckinLock cl : room.locks) {
                    cl.removeFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasSwitch()) {
                for (CheckinSwitch cs : room.switches) {
                    cs.removeFirebaseDevicesControl(room.devicesControlReference);
                }
            }
            if (room.isHasServiceSwitch()) {
                room.getMainServiceSwitch().removeFirebaseDevicesControl(room.devicesControlReference);
            }
        }
    }
    public static List<CheckinDevice> setRoomsDevices(List<Room> rooms,List<DeviceBean> devices,HomeBean homeBean) {
        List<CheckinDevice> devs = new ArrayList<>();
        for (Room r:rooms) {
            devs.addAll(r.setMyDevices(devices,homeBean));
        }
        return devs;
    }
    public static List<CheckinDevice> setRoomsDevices(List<Room> rooms,List<CheckinDevice> devices) {
        List<CheckinDevice> devs = new ArrayList<>();
        for (Room r:rooms) {
            devs.addAll(r.setRoomDevices(devices));
        }
        return devs;
    }
    public static void setRoomsScenes(List<Room> rooms,List<NormalScene> scenes) {
        for (Room r:rooms) {
            r.setRoomScenes(scenes);
        }
    }
    public static void setRoomsDevicesListener(List<Room> rooms,TextView tv,RequestQueue CQ,RequestQueue LQ,RequestQueue CHQ) {
        for (Room room:rooms) {
            Log.d("deviceListener"+room.RoomNumber,"started");
            room.setRoomDevicesListener(tv,CQ,LQ,CHQ);
        }
    }
    public static void setRoomsDevicesListener(List<Room> rooms,RequestQueue CQ,RequestQueue LQ,RequestQueue CHQ) {
        for (Room room:rooms) {
            Log.d("deviceListener"+room.RoomNumber,"started");
            //room.setRoomDevicesListener(CQ,LQ,CHQ);
        }
    }
    public static void stopListeningAllRoomsDevices(List<Room> rooms) {
        for (Room r :rooms) {
            r.stopListeningAllRoomDevices();
        }
    }
    public static void stopAllRoomListeners(List<Room> rooms) {
        Log.d("bootingOp","stop listeners");
        removeRoomsFireRoomsListener(rooms);
        removeRoomFireRoomsDevicesControlListener(rooms);
        stopListeningAllRoomsDevices(rooms);
    }
    public static void createRoomsServiceMoods(List<Room> rooms,List<SceneBean> scenes) {
        for (Room room:rooms) {
            room.createRoomServiceMoods(room.RoomHome,scenes);
        }
    }
    public static Room searchRoomInList(List<Room> rooms , int roomNumber) {
        if (rooms != null) {
            for (int i = 0; i<rooms.size(); i++) {
                if (rooms.get(i).RoomNumber == roomNumber) {
                    return rooms.get(i);
                }
            }
        }
        return null ;
    }



    // other functions
    public void showMessageOnReception(String message,int seconds) {
        fireRoom.child("message").setValue(message);
        Timer t = new Timer();
        t.schedule(new TimerTask() {
            @Override
            public void run() {
                fireRoom.child("message").setValue("");
            }
        },seconds* 1000L);
    }

}
