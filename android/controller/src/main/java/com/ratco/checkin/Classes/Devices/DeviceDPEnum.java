package com.ratco.checkin.Classes.Devices;

import android.util.Log;

import com.ratco.checkin.Classes.Enumes.DpTypes;
import com.ratco.checkin.Interfaces.enumControl;
import com.thingclips.smart.sdk.api.IResultCallback;

import java.util.Objects;

public class DeviceDPEnum extends DeviceDP implements enumControl {

    public EnumKeyValue enumKeyValue;

    public String current;

    public DeviceDPEnum(long dpId, String dpName, DpTypes dpType, CheckinDevice device) {
        super(dpId, dpName, dpType,device);
    }

    @Override
    public void sendOrder(int index, IResultCallback result) {
        try {
            String orderString = "{\"" + dpId + "\": \"" + enumKeyValue.enums.get(index).key + "\"}";
            device.control.publishDps(orderString, new IResultCallback() {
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
        catch (Exception e) {
            Log.d("servicesError", Objects.requireNonNull(e.getMessage()));
        }
    }

    public void setCurrent(String enu) {
        this.current = enu;
    }
    public String getCurrent() {
        return current;
    }
}
