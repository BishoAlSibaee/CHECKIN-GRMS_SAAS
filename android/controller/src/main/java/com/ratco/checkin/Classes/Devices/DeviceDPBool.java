package com.ratco.checkin.Classes.Devices;


import com.ratco.checkin.Classes.Enumes.DpTypes;
import com.ratco.checkin.Interfaces.onOff;
import com.thingclips.smart.sdk.api.IResultCallback;

public class DeviceDPBool extends DeviceDP implements onOff {

    public BoolKeyValue boolValues;

    boolean current;

    public DeviceDPBool(long dpId, String dpName, DpTypes dpType, CheckinDevice device) {
        super(dpId, dpName, dpType,device);
    }

    @Override
    public void turnOn(IResultCallback result) {
        String onString = "{\" "+dpId+" \": true }";
        device.control.publishDps(onString, new IResultCallback() {
            @Override
            public void onError(String code, String error) {
                result.onError(code,error);
            }

            @Override
            public void onSuccess() {
                nowValue = boolValues.True;
                result.onSuccess();
            }
        });
    }

    @Override
    public void turnOff(IResultCallback result) {
        String onString = "{\""+dpId+"\": false}";
        device.control.publishDps(onString, new IResultCallback() {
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

    public boolean getCurrent() {
        return current;
    }

    public void setCurrent(boolean current) {
        this.current = current;
    }
}
