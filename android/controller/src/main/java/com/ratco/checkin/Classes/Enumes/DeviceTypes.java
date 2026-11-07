package com.ratco.checkin.Classes.Enumes;

import com.ratco.checkin.Classes.Enumes.Power;
public enum DeviceTypes {
    Gateway,
    Power,
    Switch,
    Service,
    DoorSensor,
    WindowSensor,
    MotionSensor,
    AC,
    IR,
    IRControl,
    Lock,
    Shutter,
    Curtain,
    Unknown;

    public static DeviceTypes getDeviceType(String code) {
        if (com.ratco.checkin.Classes.Enumes.AC.getIsAc(code)) {
            return AC;
        }
        else if (com.ratco.checkin.Classes.Enumes.Curtain.getIsCurtain(code)) {
            return Curtain;
        }
        else if (com.ratco.checkin.Classes.Enumes.Power.getIsPower(code)) {
            return Power;
        }
        else if (com.ratco.checkin.Classes.Enumes.DoorSensor.getIsDoorSensor(code)) {
            return DoorSensor;
        }
        else if (com.ratco.checkin.Classes.Enumes.Gateway.getIsGateway(code)) {
            return Gateway;
        }
        else if (com.ratco.checkin.Classes.Enumes.MotionSensor.getIsMotionSensor(code)) {
            return MotionSensor;
        }
        else if (com.ratco.checkin.Classes.Enumes.Switch.getIsSwitch(code)) {
            return Switch;
        }
        else {
            return Unknown;
        }
    }

    public static DeviceTypes getDeviceType(String code,String deviceName) {
        if (com.ratco.checkin.Classes.Enumes.AC.getIsAc(code)) {
            return AC;
        }
        else if (com.ratco.checkin.Classes.Enumes.Curtain.getIsCurtain(code)) {
            return Curtain;
        }
        else if (com.ratco.checkin.Classes.Enumes.Power.getIsPower(code) && deviceName.contains("Power")) {
            return Power;
        }
        else if (com.ratco.checkin.Classes.Enumes.DoorSensor.getIsDoorSensor(code)) {
            return DoorSensor;
        }
        else if (com.ratco.checkin.Classes.Enumes.Gateway.getIsGateway(code)) {
            return Gateway;
        }
        else if (com.ratco.checkin.Classes.Enumes.MotionSensor.getIsMotionSensor(code)) {
            return MotionSensor;
        }
        else if (com.ratco.checkin.Classes.Enumes.Switch.getIsSwitch(code) && deviceName.contains("Service")) {
            return Service;
        }
        else if (com.ratco.checkin.Classes.Enumes.Switch.getIsSwitch(code)) {
            return Switch;
        }
        else if (com.ratco.checkin.Classes.Enumes.Shutter.getIsShutter(code) && deviceName.contains("Shutter")) {
            return Shutter;
        }
        else {
            return Unknown;
        }
    }
}
