package com.ratco.checkin.Interfaces;

public interface ShutterListener extends DeviceAction {
    void openShutterOn();
    void openShutterOff();
    void closeShutterOn();
    void closeShutterOff();
}
