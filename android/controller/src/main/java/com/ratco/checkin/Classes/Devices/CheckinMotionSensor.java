package com.ratco.checkin.Classes.Devices;

import android.util.Log;

import com.ratco.checkin.Classes.Enumes.DpTypes;
import com.ratco.checkin.Classes.Enumes.MotionSensorsTypes;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Suite;
import com.ratco.checkin.Interfaces.DeviceAction;
import com.ratco.checkin.Interfaces.Listen;
import com.ratco.checkin.Interfaces.MotionListener;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.SetInitialValues;
import com.thingclips.smart.sdk.api.IDevListener;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONException;
import org.json.JSONObject;
import java.util.Arrays;
import java.util.List;
import java.util.Objects;

public class CheckinMotionSensor extends CheckinDevice implements SetInitialValues, Listen {

    private final String[] statusNames = {"State","PIR state","Motion State","condition","CONDITION","motion sensor status"};
    private final String[] batteryNames = {"Battery","Battery level","battery"};
    private final String[] illuminanceNames = {"illuminance"};
    DeviceDP statusDp;
    DeviceDPValue batteryDp;
    DeviceDPValue illuminanceDp;
    public boolean somebody = false;
    // the last time this sensor saw a movement (a state alone can be stale; the time says when)
    public volatile long lastMotionTime = 0;
    public String sensorType;



    public CheckinMotionSensor(DeviceBean device, Room room) {
        super(device,room);
        if (device.getCategoryCode().equals("hps_4z_1")) {
            sensorType = MotionSensorsTypes.microwave.name();
        }
        else {
            sensorType = MotionSensorsTypes.pir.name();
        }
    }

    public CheckinMotionSensor(DeviceBean device, Suite suite) {
        super(device,suite);
        if (device.getCategoryCode().equals("hps_4z_1")) {
            sensorType = MotionSensorsTypes.microwave.name();
        }
        else {
            sensorType = MotionSensorsTypes.pir.name();
        }
    }

    @Override
    public void setInitialCurrentValues(RequestCallback callback) {
        online = device.getIsOnline();
        List<String> statuses = Arrays.asList(statusNames);
        for (DeviceDP dp:deviceDPS) {
            if (statuses.contains(dp.dpName)) {
                statusDp = dp;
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
        List<String> illus = Arrays.asList(illuminanceNames);
        for (DeviceDP dp:deviceDPS) {
            if (illus.contains(dp.dpName)) {
                illuminanceDp = (DeviceDPValue) dp;
                break;
            }
        }
        if (statusDp != null) {
            if (statusDp.dpType == DpTypes.bool) {
                statusDp = statusDp.getDpBoolean();
                statusDp.getDpBoolean().current = Boolean.parseBoolean(dpText(device, statusDp.dpId));
                somebody = statusDp.getDpBoolean().current;
            }
            else if (statusDp.dpType == DpTypes.Enum) {
                statusDp = statusDp.getDpEnum();
                statusDp.getDpEnum().current = dpText(device, statusDp.dpId);
                String now = statusDp.getDpEnum().current;
                somebody = !now.isEmpty() && !now.equals("none") && !now.equals("Nobody");
            }
            if (somebody) {
                lastMotionTime = System.currentTimeMillis();
            }
            Log.d("motionInfo",device.name+statusDp.dpId+" current "+somebody);
        }
        if (batteryDp != null) {
            try {
                batteryDp.current = dpText(device, batteryDp.dpId);
                Log.d("motionInfo",device.name+" battery "+batteryDp.current);
            }
            catch (Exception e) {
                Log.d("motionInfo",device.name+" "+e.getMessage());
            }
        }
        if (illuminanceDp != null) {
            try {
                illuminanceDp.current = dpText(device, illuminanceDp.dpId);
                Log.d("motionInfo",device.name+" illuminance "+illuminanceDp.current);
            }
            catch (Exception e) {
                Log.d("motionInfo",device.name+" "+e.getMessage());
            }
        }
        callback.onSuccess();
    }

    @Override
    public void listen(DeviceAction action) {
        MotionListener motion = (MotionListener) action;
        this.control.registerDevListener(new IDevListener() {
            @Override
            public void onDpUpdate(String devId, String dpStr) {
                if (!mine(devId, String.valueOf(dpStr))) {
                    return;
                }
                Log.d("motionAction",device.name+" "+dpStr);
                JSONObject msg = DpEvent.parse(dpStr);
                if (msg == null) {
                    return;
                }
                if (statusDp != null && msg.has(String.valueOf(statusDp.dpId))) {
                    // a movement is a message of the state data point alone
                    if (msg.length() == 1) {
                        String id = String.valueOf(statusDp.dpId);
                        if (statusDp.dpType == DpTypes.bool) {
                            if (msg.optBoolean(id)) {
                                lastMotionTime = System.currentTimeMillis();
                                somebody = true;
                                motion.somebody();
                            } else {
                                somebody = false;
                                motion.nobody();
                            }
                        } else if (statusDp.dpType == DpTypes.Enum) {
                            switch (msg.optString(id)) {
                                case "true":
                                case "motion":
                                    lastMotionTime = System.currentTimeMillis();
                                    motion.motionDetected();
                                    break;
                                case "none":
                                case "Nobody":
                                    somebody = false;
                                    motion.nobody();
                                    break;
                                case "presence":
                                case "Somebody":
                                case "pir":
                                    lastMotionTime = System.currentTimeMillis();
                                    somebody = true;
                                    motion.somebody();
                                    break;
                            }
                        }
                    }
                    else {
                        DpEvent.ignored(device.name, dpStr);
                    }
                }
                if (illuminanceDp != null && msg.has(String.valueOf(illuminanceDp.dpId))) {
                    motion.illuminance();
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
                motion.online(online);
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
