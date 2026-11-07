package com.ratco.checkin.Classes;

import androidx.annotation.NonNull;

import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.Interfaces.RoomServiceCallback;
import com.ratco.checkin.TTLOCK.LockObj;
import com.thingclips.smart.sdk.api.IThingDevice;
import com.thingclips.smart.sdk.bean.DeviceBean;

public class ROOM {
    public int id;
    public int RoomNumber;
    public int Hotel;
    public int Building;
    public int BuildingId;
    public int Floor;
    public int FloorId;
    public String RoomType;
    public int SuiteStatus;
    public int SuiteNumber;
    public int SuiteId;
    public int ReservationNumber;
    public int roomStatus;
    public int Tablet;
    public String dep;
    public int Cleanup;
    public int Laundry;
    public int RoomService;
    public int Checkout;
    public int Restaurant;
    public int SOS;
    public int DND;
    public int PowerSwitch;
    public int DoorSensor;
    public int MotionSensor;
    public int Thermostat;
    public int ZBGateway;
    public int CurtainSwitch;
    public int ServiceSwitch;
    public int lock;
    public int Switch1;
    public int Switch2;
    public int Switch3;
    public int Switch4;
    String LockGateway;
    public String LockName;
    public int powerStatus;
    public int curtainStatus;
    public int doorStatus;
    public int temp;
    public String token;
    private LockObj LOCK;
    private IThingDevice Power;
    private IThingDevice lock_T;
    private DeviceBean POWER,LOCK_T;
    private DatabaseReference FireRoom;
    private int  guestIs;

    public ROOM(int id, int roomNumber, int hotel, int building, int buildingId, int floor, int floorId, String roomType, int suiteStatus, int suiteNumber, int suiteId, int reservationNumber, int roomStatus, int tablet, String dep, int cleanup, int laundry, int roomService, int checkout, int restaurant, int SOS, int DND, int powerSwitch, int doorSensor, int motionSensor, int thermostat, int ZBGateway, int curtainSwitch, int ServiceSwitch, int lock, int switch1, int switch2, int switch3, int switch4, String lockGateway, String lockName, int powerStatus, int curtainStatus, int doorStatus, int temp, String token, int guestIs) {
        this.id = id;
        RoomNumber = roomNumber;
        Hotel = hotel;
        Building = building;
        BuildingId = buildingId;
        Floor = floor;
        FloorId = floorId;
        RoomType = roomType;
        SuiteStatus = suiteStatus;
        SuiteNumber = suiteNumber;
        SuiteId = suiteId;
        ReservationNumber = reservationNumber;
        this.roomStatus = roomStatus;
        Tablet = tablet;
        this.dep = dep;
        Cleanup = cleanup;
        Laundry = laundry;
        RoomService = roomService;
        Checkout = checkout;
        Restaurant = restaurant;
        this.SOS = SOS;
        this.DND = DND;
        PowerSwitch = powerSwitch;
        DoorSensor = doorSensor;
        MotionSensor = motionSensor;
        Thermostat = thermostat;
        this.ZBGateway = ZBGateway;
        CurtainSwitch = curtainSwitch;
        this.ServiceSwitch = ServiceSwitch;
        this.lock = lock;
        Switch1 = switch1;
        Switch2 = switch2;
        Switch3 = switch3;
        Switch4 = switch4;
        LockGateway = lockGateway;
        LockName = lockName;
        this.powerStatus = powerStatus;
        this.curtainStatus = curtainStatus;
        this.doorStatus = doorStatus;
        this.temp = temp;
        this.token = token;
        this.guestIs = guestIs;
    }

    public void setLOCK(LockObj LOCK) {
        this.LOCK = LOCK;
    }

    public LockObj getLOCK() {
        return LOCK;
    }

    public void printRoomOnLog() {
    }

    public void setPower(IThingDevice power) {
        Power = power;
    }


    public IThingDevice getPower() {
        return Power;
    }

    public DeviceBean getPOWER() {
        return POWER;
    }

    public void setPOWER(DeviceBean POWER) {
        this.POWER = POWER;
    }

    public void setFireRoom(DatabaseReference fireRoom) {
        FireRoom = fireRoom;
    }

    public DatabaseReference getFireRoom() {
        return FireRoom;
    }

    public void setLock_T(IThingDevice lock_T) {
        this.lock_T = lock_T;
    }

    public void setLOCK_T(DeviceBean LOCK_T) {
        this.LOCK_T = LOCK_T;
    }

    public IThingDevice getLock_T() {
        return lock_T;
    }

    public DeviceBean getLOCK_T() {
        return LOCK_T;
    }

    public int getGuestIs() {
        return this.guestIs;
    }

    public void setGuestIs(int is) {
        this.guestIs = is;
    }

    public void getRoomServiceText(RoomServiceCallback callback) {
        getFireRoom().child("RoomServiceText").addListenerForSingleValueEvent(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                if (snapshot.getValue() != null) {
                    callback.onSuccess(snapshot.getValue().toString());
                }
                else {
                    callback.onFail("null");
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {
                callback.onFail(error.getMessage());
            }
        });
    }
}
