package com.ratco.checkin.Interfaces;

public interface DoorListener extends DeviceAction {
    void open();
    void close();
    void battery(int battery);
}
