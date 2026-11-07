package com.ratco.checkin.Classes.Devices;

import android.content.Context;
import android.util.Log;

import com.android.volley.Request;
import com.android.volley.toolbox.JsonObjectRequest;
import com.android.volley.toolbox.Volley;
import com.ratco.checkin.Classes.Logs;
import com.ratco.checkin.Classes.PROJECT_VARIABLES;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Classes.TuyaProxyRequest;
import com.ratco.checkin.Classes.Suite;
import com.ratco.checkin.Interfaces.DeviceAction;
import com.ratco.checkin.Interfaces.IRControlListener;
import com.ratco.checkin.Interfaces.Listen;
import com.ratco.checkin.Interfaces.RequestCallback;
import com.ratco.checkin.Interfaces.RequestOrder;
import com.ratco.checkin.Interfaces.SetInitialValues;
import com.thingclips.smart.android.common.utils.SHA256Util;
import com.thingclips.smart.sdk.api.IDevListener;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONException;
import org.json.JSONObject;
import java.io.UnsupportedEncodingException;
import java.util.Arrays;
import java.util.Calendar;
import java.util.HashMap;
import java.util.List;
import java.util.Locale;
import java.util.Map;
import java.util.Objects;

public class CheckInIRControl extends CheckinDevice implements Listen, SetInitialValues {


    private final String[] powerNames = {"switch","Switch","SWITCH","Power"};
    private final String[] setTempNames = {"Set Temperature","Set temperature","Temp Set"};
    private final String[] fanNames = {"Fan Speed Enum","Gear","FAN Speed","Fan Speed","Fan"};
    private final String[] modeNames = {"Mode"};

    public DeviceDPBool powerDp;
    public DeviceDPEnum fanDp;
    public DeviceDPEnum modeDp;
    public DeviceDPValue tempDp;

    IRControlListener ir;
    String utf = "UTF-8";
    public String GuestTemp = "22";

    private final String powerCode = "power";
    private final String tempCode = "temp";
    private final String modeCode = "mode";
    private final String windCode = "mode";
    public static String COOLING_MODE = "0";
    public static String HEATING_MODE = "1";
    public static String AUTO_MODE = "2";
    public static String AIR_SUPPLY_MODE = "3";
    public static String DEHUMIDIFICATION_MODE = "4";
    public static String FAN_AUTO = "0";
    public static String FAN_LOW = "1";
    public static String FAN_MIDDLE = "2";
    public static String FAN_HIGH = "3";
    public static String POWER_ON = "1";
    public static String POWER_OFF = "0";


    public CheckInIRControl(DeviceBean device, Room room) {
        super(device, room);
        Log.d("IRController","found "+device.getName());
    }

    public CheckInIRControl(DeviceBean device, Suite suite) {
        super(device, suite);
        Log.d("IRController","found "+device.name);
    }

    @Override
    public void setInitialCurrentValues(RequestCallback callback) {
        online = device.getIsOnline();
        List<String> powers = Arrays.asList(powerNames);
        for (DeviceDP dp:deviceDPS) {
            if (powers.contains(dp.dpName)) {
                powerDp = (DeviceDPBool) dp;
                break;
            }
        }
        List<String> temps = Arrays.asList(setTempNames);
        for (DeviceDP dp:deviceDPS) {
            if (temps.contains(dp.dpName)) {
                tempDp = (DeviceDPValue) dp;
                break;
            }
        }
        List<String> fans = Arrays.asList(fanNames);
        for (DeviceDP dp:deviceDPS) {
            if (fans.contains(dp.dpName)) {
                fanDp = (DeviceDPEnum) dp;
                break;
            }
        }
        List<String> modes = Arrays.asList(modeNames);
        for (DeviceDP dp:deviceDPS) {
            if (modes.contains(dp.dpName)) {
                modeDp = (DeviceDPEnum) dp;
                break;
            }
        }

        if (powerDp != null) {
            powerDp.current = Boolean.parseBoolean(dpText(device, powerDp.dpId));
            if (my_room != null) {
                if (powerDp.current) {
                    my_room.devicesControlReference.child(device.name).child("power").setValue(3);
                }
                else {
                    my_room.devicesControlReference.child(device.name).child("power").setValue(0);
                }
            }
            Log.d("irControlInfo",device.name+" power "+powerDp.dpId+" "+powerDp.current);
        }
        if (tempDp != null) {
            tempDp.current = dpText(device, tempDp.dpId);
            if (my_room != null) {
                my_room.devicesControlReference.child(device.name).child("temp").setValue(tempDp.current);
            }
            Log.d("irControlInfo",device.name+" temp "+tempDp.dpId+" "+tempDp.current);
        }
        if (fanDp != null) {
            fanDp.current = dpText(device, fanDp.dpId);
            if (my_room != null) {
                my_room.devicesControlReference.child(device.name).child("fan").setValue(fanDp.current);
            }
            Log.d("irControlInfo",device.name+" fan "+fanDp.dpId+" "+fanDp.current);
        }
        if (modeDp != null) {
            modeDp.current = dpText(device, modeDp.dpId);
            if (my_room != null) {
                my_room.devicesControlReference.child(device.name).child("mode").setValue(modeDp.current);
            }
            Log.d("irControlInfo",device.name+" mode "+modeDp.dpId+" "+modeDp.current);
        }
        callback.onSuccess();
    }

    @Override
    public void listen(DeviceAction action) {
        ir = (IRControlListener) action;
        control.registerDevListener(new IDevListener() {
            @Override
            public void onDpUpdate(String devId, String dpStr) {
                if (!mine(devId, String.valueOf(dpStr))) {
                    return;
                }
                Log.d("irControlAction",device.name+" "+dpStr);
                try {
                    JSONObject obj = new JSONObject(dpStr);
                    if (powerDp != null) {
                        powerDp.setCurrent(obj.getBoolean(String.valueOf(powerDp.dpId)));
                        if (powerDp.getCurrent()) {
                            ir.onPowerOn();
                        }
                        else {
                            ir.onPowerOff();
                        }
                    }
                } catch (JSONException e) {
                    Log.d("error","no power "+e.getMessage());
                }
                try {
                    JSONObject obj = new JSONObject(dpStr);
                    if (tempDp != null) {
                        tempDp.setCurrent(obj.getString(String.valueOf(tempDp.dpId)));
                        ir.onTempSet(tempDp.getCurrent());
                    }
                } catch (JSONException e) {
                    Log.d("error","no temp "+e.getMessage());
                }
                try {
                    JSONObject obj = new JSONObject(dpStr);
                    if (modeDp != null) {
                        modeDp.setCurrent(obj.getString(String.valueOf(modeDp.dpId)));
                        ir.onModeSet(modeDp.getCurrent());
                    }
                } catch (JSONException e) {
                    Log.d("error","no mode "+e.getMessage());
                }
                try {
                    JSONObject obj = new JSONObject(dpStr);
                    if (fanDp != null) {
                        fanDp.setCurrent(obj.getString(String.valueOf(fanDp.dpId)));
                        ir.onFanSet(fanDp.getCurrent());
                    }
                } catch (JSONException e) {
                    Log.d("error","no fan "+e.getMessage());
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

    // the server holds the token of the cloud: the step goes on at once
    private void getTokenFromApi (Context co, RequestOrder order) {
        order.onSuccess("server");
    }

    public void sendMultipleKeys(DeviceBean remote, Context co,String power,String temp,String mode,String wind,RequestOrder callback) {
        String t = String.valueOf(Calendar.getInstance(Locale.getDefault()).getTimeInMillis());
        getTokenFromApi(co, new RequestOrder() {
            @Override
            public void onSuccess(String token) {
                String url = "/v2.0/infrareds/"+remote.getParentId()+"/air-conditioners/"+remote.devId+"/scenes/command";
                String unlockUrl = "https://openapi.tuyaeu.com"+url;
                String contentSHA256 = "";
                JSONObject params = new JSONObject();
                try {
                    params.put("power", power);
                    params.put("temp", temp);
                    params.put("mode", mode);
                    params.put("wind", wind);
                } catch (JSONException e) {
                    callback.onFailed(e.getMessage());
                }
                try {
                    contentSHA256 = SHA256Util.sha256(params.toString().getBytes(utf));
                } catch (UnsupportedEncodingException e) {
                    callback.onFailed(e.getMessage());
                }
                JsonObjectRequest tokenReq = new TuyaProxyRequest(Request.Method.POST, unlockUrl, params, response -> callback.onSuccess(response.toString())
                        , error -> callback.onFailed(error.toString())) {

                };
                Volley.newRequestQueue(co).add(tokenReq);
            }

            @Override
            public void onFailed(String error) {
                callback.onFailed(error);
            }
        });
    }

    public void sendSetPointCommand(Context co,RequestOrder callback) {
        sendMultipleKeys(device, co, POWER_ON, String.valueOf(PROJECT_VARIABLES.Temp), COOLING_MODE, FAN_AUTO, new RequestOrder() {
            @Override
            public void onSuccess(String token) {
                Log.d(Logs.acScenario+my_room.RoomNumber, my_room.RoomNumber+" setpoint sent");
                callback.onSuccess("done");
            }

            @Override
            public void onFailed(String error) {
                Log.d(Logs.acScenario+my_room.RoomNumber, my_room.RoomNumber+" setpoint send error "+error);
                callback.onFailed(error);
            }
        });
    }
    public void sendSetGuestTempCommand(Context co,RequestOrder callback) {
        sendMultipleKeys(device, co, POWER_ON, GuestTemp, COOLING_MODE, FAN_LOW, new RequestOrder() {
            @Override
            public void onSuccess(String token) {
                callback.onSuccess("done");
            }

            @Override
            public void onFailed(String error) {
                callback.onFailed(error);
            }
        });
    }
}
