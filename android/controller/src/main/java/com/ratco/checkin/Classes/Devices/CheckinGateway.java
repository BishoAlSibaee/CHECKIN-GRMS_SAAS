package com.ratco.checkin.Classes.Devices;

import android.util.Log;

import com.ratco.checkin.Classes.LocalDataStore;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Suite;
import com.ratco.checkin.Interfaces.DeviceAction;
import com.ratco.checkin.Interfaces.Listen;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.SetInitialValues;
import com.thingclips.smart.sdk.api.IDeviceListener;
import com.thingclips.smart.sdk.bean.DeviceBean;

import java.util.Map;

public class CheckinGateway extends CheckinDevice implements Listen, SetInitialValues {

    public boolean currentOnline;

    public boolean firstOnlineListen = false;

    public CheckinGateway(DeviceBean device, Room room) {
        super(device,room);
    }

    public CheckinGateway(DeviceBean device, Suite suite) {
        super(device,suite);
    }

    @Override
    public void listen(DeviceAction action) {
        this.control.registerDeviceListener(new IDeviceListener() {
            @Override
            public void onDpUpdate(String devId, Map<String, Object> dpStr) {
if (!mine(devId, String.valueOf(dpStr))) {
    return;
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
                Log.d("onlineProblem" , device.name+" listener "+online);
                firstOnlineListen = true;
                currentOnline = online;
                action.online(online);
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

    @Override
    public void setInitialCurrentValues(RequestCallback callback) {
        Log.d("onlineProblem" , device.name+" init "+this.device.getIsOnline());
        currentOnline = this.device.getIsOnline();
        if (my_room != null) {
            my_room.setRoomOnline(this.device.getIsOnline());
        }
        else if (my_suite != null) {
            my_suite.setSuiteOnline(this.device.getIsOnline());
        }
        callback.onSuccess();
    }

    public void setInitialCurrentValuesOffline() {
        Log.d("onlineProblem" , device.name+" init "+this.device.getIsLocalOnline());
        currentOnline = this.device.getIsLocalOnline();
    }

    public void storeOnlineValue(LocalDataStore storage, boolean value) {
        storage.saveBoolean(value,this.device.name);
    }

    public boolean getStoredOnlineValue(LocalDataStore storage) {
        return storage.getBoolean(this.device.name);
    }

    public void deleteOnlineValue(LocalDataStore storage) {
        storage.deleteObject(this.device.name);
    }
}
