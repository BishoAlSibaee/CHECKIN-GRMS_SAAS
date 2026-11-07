package com.ratco.checkin.Interfaces;

import com.ratco.checkin.Classes.Devices.CheckinDevice;

import java.util.List;

public interface GetDevicesCallback {
    void devices(List<CheckinDevice> devices);
    void onError(String error);
}
