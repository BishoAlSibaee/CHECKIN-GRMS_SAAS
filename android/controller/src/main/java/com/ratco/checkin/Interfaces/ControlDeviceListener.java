package com.ratco.checkin.Interfaces;

public interface ControlDeviceListener {
    void onRoomsChanged();
    void onError(String error);
}
