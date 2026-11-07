package com.ratco.checkin.Interfaces;


import com.ratco.checkin.Classes.ControlDevice;

public interface ControlDeviceCallback {
    void onSuccess(ControlDevice device);
    void onError(String error);
}
