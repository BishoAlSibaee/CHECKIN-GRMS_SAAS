package com.ratco.checkin.Classes;

public class MoodCondition {
    public int dp;
    public String dpType;
    public Object dpStatus;
    public int number;
    public String timeZoneId;
    public String loops;
    public String time;
    public String type;
    public String deviceId;
    public String deviceName;

    public MoodCondition(int number,String type,String deviceName,String deviceId,String dpType,int dp,Object dpStatus) {
        this.number = number;
        this.deviceId = deviceId;
        this.deviceName = deviceName;
        this.dp = dp;
        this.type = type;
        this.dpType = dpType;
        this.dpStatus = dpStatus;
    }
    public MoodCondition(int number,String type,String loops,String time,String timeZoneId) {
        this.number = number;
        this.type = type;
        this.loops = loops;
        this.time = time;
        this.timeZoneId = timeZoneId;
    }
}
