package com.ratco.checkin.Interfaces;

public interface LockListener extends DeviceAction{
    void unlocked();
    void battery(int battery);
}
