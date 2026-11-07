package com.ratco.checkin.Classes;

import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.sdk.bean.DeviceBean;
import java.util.ArrayList;
import java.util.List;

public class CheckInHome {
    public HomeBean Home;
    public List<DeviceBean> Devices;

    public CheckInHome(HomeBean home, List<DeviceBean> devices) {
        Home = home;
        Devices = devices;
    }

    public CheckInHome(HomeBean home) {
        Home = home;
        Devices = new ArrayList<>();
    }
}
