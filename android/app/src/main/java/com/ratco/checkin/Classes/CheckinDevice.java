package com.ratco.checkin.Classes;

import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.sdk.bean.DeviceBean;

import java.util.List;

public class CheckinDevice {
    public DeviceBean device;
    public List<TaskListBean> deviceTasks;

    public CheckinDevice(DeviceBean device,List<TaskListBean> deviceTasks) {
        this.device = device;
        this.deviceTasks = deviceTasks;
    }
}
