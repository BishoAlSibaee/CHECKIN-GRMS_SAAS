package com.ratco.checkin.Interfaces;

public interface IRControlListener extends DeviceAction{
    void onPowerOn();
    void onPowerOff();
    void onTempSet(String newTemp);
    void onFanSet(String newFan);
    void onModeSet(String newMode);
}
