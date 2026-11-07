package com.ratco.checkin.Interfaces;

public interface MotionListener extends DeviceAction {
    void motionDetected();
    void nobody();
    void somebody();
    void illuminance();
}
