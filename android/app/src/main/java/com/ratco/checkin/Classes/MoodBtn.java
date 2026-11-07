package com.ratco.checkin.Classes;

import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.sdk.bean.DeviceBean;

public class MoodBtn {

    public DeviceBean device;
    public int deviceDPId;
    public boolean status ;  // for boolean task
    public String statusString; // for enum task
    public int value; // for value task
    public String operator; // for value task

    public TaskListBean task;
    public boolean delay = false;
    public int minutes = 0 ;
    public int seconds = 0 ;

    public NormalScene scene;

    public MoodBtn(DeviceBean aSwitch, TaskListBean t, boolean status) {
        device = aSwitch;
        deviceDPId = (int) t.getDpId();
        this.status = status ;
        task = t;
    }
    public MoodBtn(DeviceBean aSwitch, int dpId, boolean status) {
        device = aSwitch;
        deviceDPId = dpId;
        this.status = status ;
    }

    public MoodBtn(DeviceBean aSwitch, TaskListBean t, String status) {
        device = aSwitch;
        deviceDPId = (int) t.getDpId();
        this.statusString = status ;
        task = t;
    }

    public MoodBtn(DeviceBean aSwitch, TaskListBean t, int val, String op) {
        device = aSwitch;
        deviceDPId = (int) t.getDpId();
        value = val ;
        task = t;
        operator = op;
    }

    public MoodBtn(int minutes, int seconds) {
        this.delay = true;
        this.minutes = minutes;
        this.seconds = seconds;
    }

    public MoodBtn(NormalScene scene , boolean enable) {
        this.scene = scene;
        this.status = enable;
    }
}
