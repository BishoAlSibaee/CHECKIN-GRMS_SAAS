package com.ratco.checkin;

import com.ratco.checkin.Activities.LogIn;
import com.ratco.checkin.Api.HotelConfig;

/** The application of the restaurant app: the common part is in the core. */
public class MyApp extends CoreApp {

    @Override
    public void onCreate() {
        super.onCreate();
        loginScreen = LogIn.class;
        HotelConfig.setServer(BuildConfig.GRMS_SERVER);
    }
}
