package com.ratco.checkin.Classes.Devices;

import android.util.Log;

import androidx.annotation.NonNull;

import com.google.firebase.database.DataSnapshot;
import com.google.firebase.database.DatabaseError;
import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.ValueEventListener;
import com.ratco.checkin.Classes.LocalDataStore;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.Suite;
import com.ratco.checkin.Interfaces.DeviceAction;
import com.ratco.checkin.Interfaces.Listen;
import com.ratco.checkin.Interfaces.PowerListener;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.SetFirebaseDevicesControl;
import com.ratco.checkin.Interfaces.SetInitialValues;
import com.thingclips.smart.sdk.api.IDeviceListener;
import com.thingclips.smart.sdk.api.IResultCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.thingclips.smart.sdk.enums.ThingDevicePublishModeEnum;

import java.util.Map;
import java.util.Objects;

public class CheckinPower extends CheckinDevice implements SetInitialValues, Listen, SetFirebaseDevicesControl {

    public DeviceDPBool dp1;
    public DeviceDPBool dp2;

    public ValueEventListener powerControlListener;
    static int ind = 0;

    public boolean firstOnlineListen = false;



    public CheckinPower(DeviceBean device, Room room) {
        super(device,room);
    }

    public CheckinPower(DeviceBean device, Suite suite) {
        super(device,suite);
    }

    public void powerOn(IResultCallback result) {
        if (dp1 != null && dp2 != null) {
            Log.d("deviceListener"+device.name,"not null");
            this.control.publishDps("{\""+dp1.dpId+"\": "+dp1.boolValues.True+",\""+dp2.dpId+"\": "+dp2.boolValues.True+"}", ThingDevicePublishModeEnum.ThingDevicePublishModeHttp, new IResultCallback() {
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
        else {
            Log.d("deviceListener"+device.name,"null");
        }
    }

    public void powerOnOffline(IResultCallback result) {
        if (dp1 != null && dp2 != null) {
            Log.d("deviceListener"+device.name,"not null");
            this.control.publishDps("{\""+dp1.dpId+"\": "+dp1.boolValues.True+",\""+dp2.dpId+"\": "+dp2.boolValues.True+"}", new IResultCallback() {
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

    public void powerByCard(IResultCallback result) {
        if (dp1 != null && dp2 != null) {
            Log.d("deviceListener"+device.name,"not null");
            this.control.publishDps("{\""+dp1.dpId+"\": "+dp1.boolValues.True+",\""+dp2.dpId+"\": "+dp2.boolValues.False+"}", ThingDevicePublishModeEnum.ThingDevicePublishModeHttp, new IResultCallback() {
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

    public void powerByCardOffline(IResultCallback result) {
        if (dp1 != null && dp2 != null) {
            Log.d("deviceListener"+device.name,"not null");
            this.control.publishDps("{\""+dp1.dpId+"\": "+dp1.boolValues.True+",\""+dp2.dpId+"\": "+dp2.boolValues.False+"}",  new IResultCallback() {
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

    // one of the two switches is on (what the module last reported)
    public boolean isAnyOn() {
        return (dp1 != null && dp1.current) || (dp2 != null && dp2.current);
    }

    public void powerOff(IResultCallback result) {
        if (dp1 != null && dp2 != null) {
            Log.d("deviceListener"+device.name,"not null");
            this.control.publishDps("{\"" + dp1.dpId + "\": " + dp1.boolValues.False + " , \"" + dp2.dpId + "\": " + dp2.boolValues.False + "}", ThingDevicePublishModeEnum.ThingDevicePublishModeHttp, new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code, error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
        else {
            result.onError("no code", "the power data points are unknown");
        }
    }

    public void powerOffOffline(IResultCallback result) {
        if (dp1 != null && dp2 != null) {
            Log.d("deviceListener"+device.name,"not null");
            this.control.publishDps("{\"" + dp1.dpId + "\": " + dp1.boolValues.False + " , \"" + dp2.dpId + "\": " + dp2.boolValues.False + "}",  new IResultCallback() {
                @Override
                public void onError(String code, String error) {
                    result.onError(code, error);
                }

                @Override
                public void onSuccess() {
                    result.onSuccess();
                }
            });
        }
        else {
            result.onError("no code", "the power data points are unknown");
        }
    }

    @Override
    public void setInitialCurrentValues(RequestCallback callback) {
        if (my_room != null) {
            my_room.fireRoom.child("PowerSwitch").setValue(1);
        }
        online = device.getIsOnline();
        ind++;
        for (DeviceDP dp: deviceDPS) {
            if (dp.dpId == 1) {
                dp1 = (DeviceDPBool) dp;
            }
            else if (dp.dpId == 2) {
                dp2 = (DeviceDPBool) dp;
            }
        }
        if (dp1 != null) {
            dp1.current = Boolean.parseBoolean(dpText(device, dp1.dpId));
            Log.d("powerInfo",device.name+" dp1 ok "+dp1.current);
        }
        else {
            Log.d("powerInfo",device.name+" dp1 missing ");
        }
        if (dp2 != null) {
            dp2.current = Boolean.parseBoolean(dpText(device, dp2.dpId));
            Log.d("powerInfo",device.name+" dp2 ok "+dp2.current);
        }
        else {
            Log.d("powerInfo",device.name+" dp2 missing ");
        }

        if (dp1 != null && dp2 != null) {
            online = device.getIsOnline();
            if (dp1.current && dp2.current) {
                if (my_room != null) {
                    //my_room.setPowerStatus(2);
                    my_room.devicesControlReference.child(device.name).child("1").setValue(2);
                    Log.d("powerInfo",my_room.RoomNumber+" "+device.name+" on ");
                }
                else if (my_suite != null) {
                    //my_suite.setPowerStatus(2);
                    my_suite.devicesControlReference.child(device.name).child("1").setValue(2);
                    Log.d("powerInfo",my_suite.SuiteNumber+" "+device.name+" on ");
                }
            }
            else if (dp1.current) {
                if (my_room != null) {
                    //my_room.setPowerStatus(1);
                    my_room.devicesControlReference.child(device.name).child("1").setValue(1);
                    Log.d("powerInfo",my_room.RoomNumber+" "+device.name+" by card ");
                }
                else if (my_suite != null) {
                    //my_suite.setPowerStatus(1);
                    my_suite.devicesControlReference.child(device.name).child("1").setValue(1);
                    Log.d("powerInfo",my_suite.SuiteNumber+" "+device.name+" by card ");
                }
            }
            else if (!dp2.current) {
                if (my_room != null) {
                    //my_room.setPowerStatus(0);
                    my_room.devicesControlReference.child(device.name).child("1").setValue(0);
                    Log.d("powerInfo",my_room.RoomNumber+" "+device.name+" off ");
                }
                else if (my_suite != null) {
                    //my_suite.setPowerStatus(0);
                    my_suite.devicesControlReference.child(device.name).child("1").setValue(0);
                    Log.d("powerInfo",my_suite.SuiteNumber+" "+device.name+" off ");
                }
            }
        }

        callback.onSuccess();
    }

    public void setInitialCurrentValuesOffline(LocalDataStore storage) {
        ind++;
        for (DeviceDP dp: deviceDPS) {
            if (dp.dpId == 1) {
                dp1 = (DeviceDPBool) dp;
            }
            else if (dp.dpId == 2) {
                dp2 = (DeviceDPBool) dp;
            }
        }
        if (dp1 != null) {
            if (this.device.getIsLocalOnline()) {
                dp1.setCurrent(Boolean.parseBoolean(dpText(device, dp1.dpId)));
            }
            else {
                dp1.setCurrent(false);
            }
            if (this.device.name.contains("104")) {
                Log.d("powerProblem",dp1.current+"");
            }
//            if (storage.checkObjectStored(this.device.name+"Dp1")) {
//                dp1.setCurrent(getStoredDp1Value(storage));
//                if (my_room != null) {
//                    Log.d("storePowerV"+my_room.RoomNumber,"1 stored "+dp1.current);
//                }
//                else if (my_suite != null) {
//                    Log.d("storePowerV"+my_suite.SuiteNumber,"1 stored "+dp1.current);
//                }
//            }
//            else {
//                storeDp1Value(storage,dp1.current);
//                if (my_room != null) {
//                    Log.d("storePowerV"+my_room.RoomNumber,"1 not stored "+dp1.current);
//                }
//                else if (my_suite != null) {
//                    Log.d("storePowerV"+my_suite.SuiteNumber,"1 not stored "+dp1.current);
//                }
//            }
        }
        if (dp2 != null) {
            if (this.device.getIsLocalOnline()) {
                dp2.setCurrent(Boolean.parseBoolean(dpText(device, dp2.dpId)));
            }
            else {
                dp2.setCurrent(false);
            }
            if (this.device.name.contains("104")) {
                Log.d("powerProblem",dp2.current+"");
            }
//            if (storage.checkObjectStored(this.device.name+"Dp2")) {
//                dp2.setCurrent(getStoredDp2Value(storage));
//                if (my_room != null) {
//                    Log.d("storePowerV"+my_room.RoomNumber,"2 stored "+dp2.current);
//                }
//                else if (my_suite != null) {
//                    Log.d("storePowerV"+my_suite.SuiteNumber,"2 stored "+dp2.current);
//                }
//            }
//            else {
//                storeDp2Value(storage,dp2.current);
//                if (my_room != null) {
//                    Log.d("storePowerV"+my_room.RoomNumber,"2 not stored "+dp2.current);
//                }
//                else if (my_suite != null) {
//                    Log.d("storePowerV"+my_suite.SuiteNumber,"2 not stored "+dp2.current);
//                }
//            }
        }
    }

    @Override
    public void listen(DeviceAction action) {
        PowerListener power = (PowerListener) action;
        this.control.registerDeviceListener(new IDeviceListener() {
            @Override
            public void onDpUpdate(String devId, Map<String, Object> dpStr) {
                if (!mine(devId, String.valueOf(dpStr))) {
                    return;
                }
                Log.d("powerActionNew"+device.name,"device "+dpStr.toString());
                Object v1 = dp1 == null ? null : dpStr.get("switch_"+dp1.dpId);
                Object v2 = dp2 == null ? null : dpStr.get("switch_"+dp2.dpId);
                if (v1 == null && v2 == null) {
                    return;
                }
                boolean n1 = v1 != null ? Boolean.parseBoolean(v1.toString()) : dp1.current;
                boolean n2 = v2 != null ? Boolean.parseBoolean(v2.toString()) : dp2.current;
                // a message with more than one data point is an event only when the switches really changed (both of them change together when a scene turns the power off)
                if (dpStr.size() > 1 && (dp1 == null || n1 == dp1.current) && (dp2 == null || n2 == dp2.current)) {
                    DpEvent.ignored(device.name, dpStr.toString());
                    return;
                }
                if (dp1 != null) {
                    dp1.current = n1;
                }
                if (dp2 != null) {
                    dp2.current = n2;
                }
                if (dp1 != null && dp2 != null) {
                    if (dp1.current && dp2.current) {
                        power.powerOn();
                    }
                    else if (dp1.current) {
                        power.powerByCard();
                    }
                    else if (!dp2.current){
                        power.powerOff();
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
                firstOnlineListen = true;
                power.online(online);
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
    public void setFirebaseDevicesControl(DatabaseReference controlReference) {
        CheckinPower me = this;
        boolean[] first = {true};
        powerControlListener = controlReference.child(device.name).child("1").addValueEventListener(new ValueEventListener() {
            @Override
            public void onDataChange(@NonNull DataSnapshot snapshot) {
                com.ratco.checkin.Classes.CommandLog.seen(unitNumber(), device.name, snapshot);
                // a node that is not there yet (nobody gave a command) is the first answer too: the first command after it is a real one
                if (snapshot.getValue() == null) {
                    first[0] = false;
                }
                if (snapshot.getValue() != null) {
                    Log.d("powerActionNew"+device.name, "firebase"+snapshot.getValue().toString());
                    if (first[0]) {
                        first[0] = false;
                    }
                    else {
                        int value = Integer.parseInt(snapshot.getValue().toString());
                        if (value == 0) {
                            powerOff(new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    Log.d("deviceListener" + device.name, "error " + error);
                                }

                                @Override
                                public void onSuccess() {
                                    Log.d("deviceListener" + device.name, "done");
                                }
                            });
                        } else if (value == 1) {
                            Log.d("deviceListener" + device.name, "1");
                            powerByCard(new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    Log.d("deviceListener" + device.name, "error " + error);
                                }

                                @Override
                                public void onSuccess() {
                                    Log.d("deviceListener" + device.name, "done");
                                }
                            });
                        } else if (value == 2) {
                            Log.d("deviceListener" + device.name, "2");
                            powerOn(new IResultCallback() {
                                @Override
                                public void onError(String code, String error) {
                                    Log.d("deviceListener" + device.name, "error " + error + " " + code);
                                }

                                @Override
                                public void onSuccess() {
                                    Log.d("deviceListener" + device.name, "done");
                                }
                            });
                        }
                    }
                }
            }

            @Override
            public void onCancelled(@NonNull DatabaseError error) {

            }
        });
    }

    @Override
    public void removeFirebaseDevicesControl(DatabaseReference controlReference) {
        if (powerControlListener != null) {
            controlReference.child(device.name).child("1").removeEventListener(powerControlListener);
        }
    }

    public void storeDp1Value(LocalDataStore storage, boolean value) {
        storage.saveBoolean(value,this.device.name+"Dp1");
    }

    public boolean getStoredDp1Value(LocalDataStore storage) {
        return storage.getBoolean(this.device.name+"Dp1");
    }

    public void storeDp2Value(LocalDataStore storage, boolean value) {
        storage.saveBoolean(value,this.device.name+"Dp2");
    }

    public boolean getStoredDp2Value(LocalDataStore storage) {
        return storage.getBoolean(this.device.name+"Dp2");
    }

    public void deletePowerValues(LocalDataStore storage) {
        storage.deleteObject(this.device.name+"Dp1");
        storage.deleteObject(this.device.name+"Dp2");
    }

}
