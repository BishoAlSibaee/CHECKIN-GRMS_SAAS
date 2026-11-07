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

public class CheckInWindowSensor extends CheckinDevice implements SetInitialValues, Listen {
    private final String[] statusNames = {"Door and window sensor","Door Sensor","门窗开关"};
    private final String[] batteryNames = {"Battery Level"};

    DeviceDPBool statusDp;
    DeviceDPValue batteryDp;

    int Battery;

    public CheckInWindowSensor(DeviceBean device, Room room) {
        super(device, room);
    }

    public CheckInWindowSensor(DeviceBean device, Suite suite) {
        super(device, suite);
    }

    @Override
    public void setInitialCurrentValues(RequestCallback callback) {
        online = device.getIsOnline();
        List<String> statuses = Arrays.asList(statusNames);
        for (DeviceDP dp:deviceDPS) {
            if (statuses.contains(dp.dpName)) {
                statusDp = (DeviceDPBool) dp;
                break;
            }
            Log.d("windowStatus"+my_room.RoomNumber , dp.dpId+" "+dp.dpName);
        }
        List<String> batteries = Arrays.asList(batteryNames);
        for (DeviceDP dp:deviceDPS) {
            if (batteries.contains(dp.dpName)) {
                batteryDp = (DeviceDPValue) dp;
                break;
            }
        }
        if (statusDp != null) {
            statusDp.current = Boolean.parseBoolean(dpText(device, statusDp.dpId));
            Log.d("windowSensorInfo" , device.name+" status "+statusDp.current);
        }
        if (batteryDp != null) {
            batteryDp.current = dpText(device, batteryDp.dpId);
            Log.d("windowSensorInfo" , device.name+" battery "+batteryDp.current);
        }
        callback.onSuccess();
    }

    @Override
    public void listen(DeviceAction action) {
        DoorListener door = (DoorListener) action;
        this.control.registerDevListener(new IDevListener() {
            @Override
            public void onDpUpdate(String devId, String dpStr) {
                if (!mine(devId, String.valueOf(dpStr))) {
                    return;
                }
                Log.d("windowAction",dpStr);
                JSONObject msg = DpEvent.parse(dpStr);
                if (msg == null) {
                    return;
                }
                if (statusDp != null && msg.has(String.valueOf(statusDp.dpId))) {
                    if (msg.length() == 1) {
                        boolean status = Boolean.parseBoolean(msg.optString(String.valueOf(statusDp.dpId)));
                        statusDp.current = status;
                        if (status) {
                            door.open();
                        } else {
                            door.close();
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
                        door.battery(battery);
                    } catch (Exception e) {
                        Log.d("windowAction", String.valueOf(e.getMessage()));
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
                door.online(online);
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
