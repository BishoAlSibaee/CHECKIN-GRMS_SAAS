package com.ratco.checkin.Classes;

public class MoodAction {
    public int number;
    public int dp;
    public String deviceId;
    public String deviceName;
    public Object value;

    public MoodAction(int number,String deviceName,String deviceId,int dp,Object value) {
        this.number = number;
        this.deviceName = deviceName;
        this.deviceId = deviceId;
        this.dp = dp;
        this.value = value;
    }
}
