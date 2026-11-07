package com.ratco.checkin.Interfaces;

import com.thingclips.smart.sdk.bean.DeviceBean;

import java.util.List;

public interface GetHomeDevicesCallback {
    void devices(List<DeviceBean> devices);
    void oError(String error);
}
