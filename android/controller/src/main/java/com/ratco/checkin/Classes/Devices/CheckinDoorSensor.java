package com.ratco.checkin.Classes.Devices;

import android.util.Log;

import com.ratco.checkin.Classes.Enumes.DpTypes;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Suite;
import com.ratco.checkin.Interfaces.DeviceAction;
import com.ratco.checkin.Interfaces.DoorListener;
import com.ratco.checkin.Interfaces.Listen;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.SetInitialValues;
import com.thingclips.smart.sdk.api.IDevListener;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONException;
import org.json.JSONObject;
import java.util.Arrays;
import java.util.List;
import java.util.Objects;

public class CheckinDoorSensor extends CheckinDevice implements SetInitialValues, Listen {

    private final String[] statusNames = {"Door and window sensor","Door Sensor","门窗开关"};
    private final String[] batteryNames = {"Battery Level"};

    DeviceDPBool statusDp;
    DeviceDPValue batteryDp;
    public DoorListener doorListener;

    int Battery;

    public static String batteryFirebaseKey = "doorSensorBattery";

    public CheckinDoorSensor(DeviceBean device, Room room) {
        super(device,room);
    }

    public CheckinDoorSensor(DeviceBean device, Suite suite) {
        super(device,suite);
    }

    public boolean isDoorOpen() {
        if (statusDp != null) {
            return statusDp.current;
        }
        else {
            return false;
        }
    }

    @Override
    public void setInitialCurrentValues(RequestCallback callback) {
        if (my_room != null) {
            my_room.fireRoom.child("DoorSensor").setValue(1);
        }
        online = device.getIsOnline();
        List<String> statuses = Arrays.asList(statusNames);
        for (DeviceDP dp:deviceDPS) {
            if (statuses.contains(dp.dpName)) {
                statusDp = (DeviceDPBool) dp;
                break;
            }
        }
        List<String> batteries = Arrays.asList(batteryNames);
        for (DeviceDP dp:deviceDPS) {
            if (batteries.contains(dp.dpName)) {
                batteryDp = (DeviceDPValue) dp;
                break;
            }
        }
        if (statusDp == null) {
            Log.d("doorSensorInfo", device.name + " no door status data point: its events will not be heard");
        }
        else {
            String now = dpText(device, statusDp.dpId);
            statusDp.current = Boolean.parseBoolean(now);
            if (my_room != null && !now.isEmpty()) {
                my_room.fireRoom.child("doorStatus").setValue(statusDp.current ? 1 : 0);
            }
        }
        if (batteryDp != null) {
            batteryDp.current = dpText(device, batteryDp.dpId);
            if (my_room != null && !batteryDp.current.isEmpty()) {
                my_room.fireRoom.child(batteryFirebaseKey).setValue(batteryDp.current);
            }
        }
        callback.onSuccess();
    }

    @Override
    public void listen(DeviceAction action) {
        doorListener = (DoorListener) action;
        Log.d("doorAction",device.name+" listener set");
        this.control.registerDevListener(new IDevListener() {
            @Override
            public void onDpUpdate(String devId, String dpStr) {
                if (!mine(devId, String.valueOf(dpStr))) {
                    return;
                }
                Log.d("doorAction",device.name+" "+dpStr);
                JSONObject msg = DpEvent.parse(dpStr);
                if (msg == null) {
                    return;
                }
                if (statusDp != null && msg.has(String.valueOf(statusDp.dpId))) {
                    // only a message of this data point alone is a door event
                    if (msg.length() == 1) {
                        boolean status = Boolean.parseBoolean(msg.optString(String.valueOf(statusDp.dpId)));
                        statusDp.current = status;
                        if (status) {
                            doorListener.open();
                        } else {
                            doorListener.close();
                        }
                    }
                    else {
                        DpEvent.ignored(device.name, dpStr);
                    }
                }
                if (batteryDp != null && batteryDp.dpType == DpTypes.value && msg.has(String.valueOf(batteryDp.dpId))) {
                    try {
                        int battery = Integer.parseInt(msg.getString(String.valueOf(batteryDp.dpId)));
                        Battery = battery;
                        doorListener.battery(battery);
                    } catch (Exception e) {
                        Log.d("doorAction", String.valueOf(e.getMessage()));
                    }
                }
            }

            @Override
            public void onRemoved(String devId) {

            }

            @Override
            public void onStatusChanged(String devId, boolean online) {
                if (!mine(devId)) {
                    return;
                }
                com.ratco.checkin.Classes.EventLog.connection(unitNumber(), device.name, online);
                doorListener.online(online);
            }

            @Override
            public void onNetworkStatusChanged(String devId, boolean status) {

            }

            @Override
            public void onDevInfoUpdate(String devId) {

            }
        });
    }

    @Override
    public void unListen() {
        this.control.unRegisterDevListener();
    }
}
