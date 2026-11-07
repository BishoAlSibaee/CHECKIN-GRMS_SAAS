package com.ratco.checkin.Activities;

import com.ratco.checkin.Classes.Audit;
import android.app.Activity;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.widget.Button;
import android.widget.Toast;

import com.ratco.checkin.Adapters.MultiControl_Adapter;
import com.ratco.checkin.Classes.MoodBtn;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.R;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;

import com.thingclips.smart.android.device.api.IThingDeviceMultiControl;
import com.thingclips.smart.android.device.bean.DeviceDpInfoBean;
import com.thingclips.smart.android.device.bean.MultiControlBean;
import com.thingclips.smart.android.device.bean.MultiControlLinkBean;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.sdk.api.IThingDataCallback;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;
import java.util.Random;
import java.util.Timer;
import java.util.TimerTask;

public class LightingDoubleControl extends Activity {

    Activity act ;
    public static DeviceBean FIRST , SECOND ;
    Button S1_1,S1_2,S1_3,S1_4,S2_1,S2_2,S2_3,S2_4,S3_1,S3_2,S3_3,S3_4,S4_1,S4_2,S4_3,S4_4 ,S5_1,S5_2,S5_3,S5_4 ,S6_1,S6_2,S6_3,S6_4 ,S7_1,S7_2,S7_3,S7_4 ,S8_1,S8_2,S8_3,S8_4 ,S9_1,S9_2,S9_3,S9_4 ,S10_1,S10_2,S10_3,S10_4 ,S11_1,S11_2,S11_3,S11_4 ,S12_1,S12_2,S12_3,S12_4 ,S13_1,S13_2,S13_3,S13_4 ,S14_1,S14_2,S14_3,S14_4 ,S15_1,S15_2,S15_3,S15_4, Service1,Service2,Service3,Service4, Service2_1,Service2_2,Service2_3,Service2_4,doorSensor;
    List<Button> SelectedButtons;
    List<MoodBtn> SelectedMoodButtons ;
    static IThingDeviceMultiControl iTuyaDeviceMultiControl;
    static List<MultiControlLinkBean.MultiGroupBean> MultiControlsList;
    static RecyclerView MultiControlRecycler;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_lighting_double_control);
        setActivity();
        setActivityActions();
        getDevicesMultiControl();
    }

    void setActivity() {
        act = this ;
        iTuyaDeviceMultiControl = ThingHomeSdk.getDeviceMultiControlInstance();
        SelectedMoodButtons = new ArrayList<>();
        SelectedButtons = new ArrayList<>();
        MultiControlsList = new ArrayList<>();
        MultiControlRecycler = findViewById(R.id.multi_recycler);
        GridLayoutManager manager = new GridLayoutManager(act,6);
        MultiControlRecycler.setLayoutManager(manager);
        //doorSensor = findViewById(R.id.button19237Av);
        S1_1 = findViewById(R.id.button272);
        S1_2 = findViewById(R.id.button192);
        S1_3 = findViewById(R.id.button172);
        S1_4 = findViewById(R.id.button282);
        S2_1 = findViewById(R.id.button2723);
        S2_2 = findViewById(R.id.button1923);
        S2_3 = findViewById(R.id.button1723);
        S2_4 = findViewById(R.id.button2823);
        S3_1 = findViewById(R.id.button27236);
        S3_2 = findViewById(R.id.button19236);
        S3_3 = findViewById(R.id.button17236);
        S3_4 = findViewById(R.id.button28236);
        S4_1 = findViewById(R.id.button27237);
        S4_2 = findViewById(R.id.button19237);
        S4_3 = findViewById(R.id.button17237);
        S4_4 = findViewById(R.id.button28237);
        S5_1 = findViewById(R.id.button2725);
        S5_2 = findViewById(R.id.button192r);
        S5_3 = findViewById(R.id.button1726);
        S5_4 = findViewById(R.id.button2842);
        S6_1 = findViewById(R.id.button2723j);
        S6_2 = findViewById(R.id.button1923j);
        S6_3 = findViewById(R.id.button1723j);
        S6_4 = findViewById(R.id.button2823j);
        S7_1 = findViewById(R.id.button27236k);
        S7_2 = findViewById(R.id.button19236k);
        S7_3 = findViewById(R.id.button17236k);
        S7_4 = findViewById(R.id.button28236k);
        S8_1 = findViewById(R.id.button27237a);
        S8_2 = findViewById(R.id.button19237A);
        S8_3 = findViewById(R.id.button17237a);
        S8_4 = findViewById(R.id.button28237a);

        S9_1 = findViewById(R.id.button27250);
        S9_2 = findViewById(R.id.button192r0);
        S9_3 = findViewById(R.id.button17260);
        S9_4 = findViewById(R.id.button28420);

        S10_1 = findViewById(R.id.button2723j0);
        S10_2 = findViewById(R.id.button1923j0);
        S10_3 = findViewById(R.id.button1723j0);
        S10_4 = findViewById(R.id.button2823j0);

        S11_1 = findViewById(R.id.button27236k0);
        S11_2 = findViewById(R.id.button19236k0);
        S11_3 = findViewById(R.id.button17236k0);
        S11_4 = findViewById(R.id.button28236k0);

        S12_1 = findViewById(R.id.button27237a0);
        S12_2 = findViewById(R.id.button19237A0);
        S12_3 = findViewById(R.id.button17237a0);
        S12_4 = findViewById(R.id.button28237a0);

        S13_1 = findViewById(R.id.button27251);
        S13_2 = findViewById(R.id.button192r1);
        S13_3 = findViewById(R.id.button17261);
        S13_4 = findViewById(R.id.button28421);

        S14_1 = findViewById(R.id.button2723j1);
        S14_2 = findViewById(R.id.button1923j1);
        S14_3 = findViewById(R.id.button1723j1);
        S14_4 = findViewById(R.id.button2823j1);

        S15_1 = findViewById(R.id.button27236k1);
        S15_2 = findViewById(R.id.button19236k1);
        S15_3 = findViewById(R.id.button17236k1);
        S15_4 = findViewById(R.id.button28236k1);

        Service1 = findViewById(R.id.button2725112);
        Service2 = findViewById(R.id.button192r112);
        Service3 = findViewById(R.id.button1726112);
        Service4 = findViewById(R.id.button2842112);

        Service2_1 = findViewById(R.id.button2723j1h);
        Service2_2 = findViewById(R.id.button1923j1f);
        Service2_3 = findViewById(R.id.button1723j1g);
        Service2_4 = findViewById(R.id.button2823jv1);

        if (RoomManager.Room.getSWITCH1_B() != null ) {
            if (RoomManager.Room.getSWITCH1_B().dps.get("4") == null) {
                S1_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH1_B().dps.get("3") == null) {
                S1_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH1_B().dps.get("2") == null) {
                S1_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH1_B().dps.get("1") == null) {
                S1_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S1_1.setVisibility(View.INVISIBLE);
            S1_2.setVisibility(View.INVISIBLE);
            S1_3.setVisibility(View.INVISIBLE);
            S1_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH2_B() != null ) {
            if (RoomManager.Room.getSWITCH2_B().dps.get("4") == null) {
                S2_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH2_B().dps.get("3") == null) {
                S2_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH2_B().dps.get("2") == null) {
                S2_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH2_B().dps.get("1") == null) {
                S2_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S2_1.setVisibility(View.INVISIBLE);
            S2_2.setVisibility(View.INVISIBLE);
            S2_3.setVisibility(View.INVISIBLE);
            S2_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH3_B() != null ) {
            if (RoomManager.Room.getSWITCH3_B().dps.get("4") == null) {
                S3_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH3_B().dps.get("3") == null) {
                S3_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH3_B().dps.get("2") == null) {
                S3_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH3_B().dps.get("1") == null) {
                S3_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S3_1.setVisibility(View.INVISIBLE);
            S3_2.setVisibility(View.INVISIBLE);
            S3_3.setVisibility(View.INVISIBLE);
            S3_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH4_B() != null ) {
            if (RoomManager.Room.getSWITCH4_B().dps.get("4") == null) {
                S4_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH4_B().dps.get("3") == null) {
                S4_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH4_B().dps.get("2") == null) {
                S4_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH4_B().dps.get("1") == null) {
                S4_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S4_1.setVisibility(View.INVISIBLE);
            S4_2.setVisibility(View.INVISIBLE);
            S4_3.setVisibility(View.INVISIBLE);
            S4_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH5_B() != null ) {
            if (RoomManager.Room.getSWITCH5_B().dps.get("4") == null) {
                S5_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH5_B().dps.get("3") == null) {
                S5_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH5_B().dps.get("2") == null) {
                S5_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH5_B().dps.get("1") == null) {
                S5_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S5_1.setVisibility(View.INVISIBLE);
            S5_2.setVisibility(View.INVISIBLE);
            S5_3.setVisibility(View.INVISIBLE);
            S5_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH6_B() != null ) {
            if (RoomManager.Room.getSWITCH6_B().dps.get("4") == null) {
                S6_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH6_B().dps.get("3") == null) {
                S6_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH6_B().dps.get("2") == null) {
                S6_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH6_B().dps.get("1") == null) {
                S6_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S6_1.setVisibility(View.INVISIBLE);
            S6_2.setVisibility(View.INVISIBLE);
            S6_3.setVisibility(View.INVISIBLE);
            S6_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH7_B() != null ) {
            if (RoomManager.Room.getSWITCH7_B().dps.get("4") == null) {
                S7_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH7_B().dps.get("3") == null) {
                S7_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH7_B().dps.get("2") == null) {
                S7_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH7_B().dps.get("1") == null) {
                S7_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S7_1.setVisibility(View.INVISIBLE);
            S7_2.setVisibility(View.INVISIBLE);
            S7_3.setVisibility(View.INVISIBLE);
            S7_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH8_B() != null ) {
            if (RoomManager.Room.getSWITCH8_B().dps.get("4") == null) {
                S8_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH8_B().dps.get("3") == null) {
                S8_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH8_B().dps.get("2") == null) {
                S8_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH8_B().dps.get("1") == null) {
                S8_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S8_1.setVisibility(View.INVISIBLE);
            S8_2.setVisibility(View.INVISIBLE);
            S8_3.setVisibility(View.INVISIBLE);
            S8_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH9_B() != null ) {
            if (RoomManager.Room.getSWITCH9_B().dps.get("4") == null) {
                S9_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH9_B().dps.get("3") == null) {
                S9_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH9_B().dps.get("2") == null) {
                S9_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH9_B().dps.get("1") == null) {
                S9_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S9_1.setVisibility(View.INVISIBLE);
            S9_2.setVisibility(View.INVISIBLE);
            S9_3.setVisibility(View.INVISIBLE);
            S9_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH10_B() != null ) {
            if (RoomManager.Room.getSWITCH10_B().dps.get("4") == null) {
                S10_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH10_B().dps.get("3") == null) {
                S10_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH10_B().dps.get("2") == null) {
                S10_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH10_B().dps.get("1") == null) {
                S10_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S10_1.setVisibility(View.INVISIBLE);
            S10_2.setVisibility(View.INVISIBLE);
            S10_3.setVisibility(View.INVISIBLE);
            S10_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH11_B() != null ) {
            if (RoomManager.Room.getSWITCH11_B().dps.get("4") == null) {
                S11_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH11_B().dps.get("3") == null) {
                S11_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH11_B().dps.get("2") == null) {
                S11_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH11_B().dps.get("1") == null) {
                S11_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S11_1.setVisibility(View.INVISIBLE);
            S11_2.setVisibility(View.INVISIBLE);
            S11_3.setVisibility(View.INVISIBLE);
            S11_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH12_B() != null ) {
            if (RoomManager.Room.getSWITCH12_B().dps.get("4") == null) {
                S12_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH12_B().dps.get("3") == null) {
                S12_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH12_B().dps.get("2") == null) {
                S12_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH12_B().dps.get("1") == null) {
                S12_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S12_1.setVisibility(View.INVISIBLE);
            S12_2.setVisibility(View.INVISIBLE);
            S12_3.setVisibility(View.INVISIBLE);
            S12_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH13_B() != null ) {
            if (RoomManager.Room.getSWITCH13_B().dps.get("4") == null) {
                S13_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH13_B().dps.get("3") == null) {
                S13_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH13_B().dps.get("2") == null) {
                S13_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH13_B().dps.get("1") == null) {
                S13_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S13_1.setVisibility(View.INVISIBLE);
            S13_2.setVisibility(View.INVISIBLE);
            S13_3.setVisibility(View.INVISIBLE);
            S13_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH14_B() != null ) {
            if (RoomManager.Room.getSWITCH14_B().dps.get("4") == null) {
                S14_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH14_B().dps.get("3") == null) {
                S14_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH14_B().dps.get("2") == null) {
                S14_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH14_B().dps.get("1") == null) {
                S14_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S14_1.setVisibility(View.INVISIBLE);
            S14_2.setVisibility(View.INVISIBLE);
            S14_3.setVisibility(View.INVISIBLE);
            S14_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSWITCH15_B() != null ) {
            if (RoomManager.Room.getSWITCH15_B().dps.get("4") == null) {
                S15_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH15_B().dps.get("3") == null) {
                S15_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH15_B().dps.get("2") == null) {
                S15_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH15_B().dps.get("1") == null) {
                S15_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S15_1.setVisibility(View.INVISIBLE);
            S15_2.setVisibility(View.INVISIBLE);
            S15_3.setVisibility(View.INVISIBLE);
            S15_4.setVisibility(View.INVISIBLE);
        }

        if (RoomManager.Room.getSERVICE1_B() != null ) {
            if (RoomManager.Room.getSERVICE1_B().dps.get("4") == null) {
                Service4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSERVICE1_B().dps.get("3") == null) {
                Service3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSERVICE1_B().dps.get("2") == null) {
                Service2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSERVICE1_B().dps.get("1") == null) {
                Service1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            Service1.setVisibility(View.INVISIBLE);
            Service2.setVisibility(View.INVISIBLE);
            Service3.setVisibility(View.INVISIBLE);
            Service4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getSERVICE2_B() != null ) {
            if (RoomManager.Room.getSERVICE2_B().dps.get("4") == null) {
                Service2_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSERVICE2_B().dps.get("3") == null) {
                Service2_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSERVICE2_B().dps.get("2") == null) {
                Service2_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSERVICE2_B().dps.get("1") == null) {
                Service2_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            Service2_1.setVisibility(View.INVISIBLE);
            Service2_2.setVisibility(View.INVISIBLE);
            Service2_3.setVisibility(View.INVISIBLE);
            Service2_4.setVisibility(View.INVISIBLE);
        }
        //setDevicesButtons();
    }

    void setActivityActions() {
        S1_1.setOnClickListener(setButtonListener(S1_1,RoomManager.Room.getSWITCH1_B(),1));
        S1_2.setOnClickListener(setButtonListener(S1_2,RoomManager.Room.getSWITCH1_B(),2));
        S1_3.setOnClickListener(setButtonListener(S1_3,RoomManager.Room.getSWITCH1_B(),3));
        S1_4.setOnClickListener(setButtonListener(S1_4,RoomManager.Room.getSWITCH1_B(),4));

        S2_1.setOnClickListener(setButtonListener(S2_1,RoomManager.Room.getSWITCH2_B(),1));
        S2_2.setOnClickListener(setButtonListener(S2_2,RoomManager.Room.getSWITCH2_B(),2));
        S2_3.setOnClickListener(setButtonListener(S2_3,RoomManager.Room.getSWITCH2_B(),3));
        S2_4.setOnClickListener(setButtonListener(S2_4,RoomManager.Room.getSWITCH2_B(),4));

        S3_1.setOnClickListener(setButtonListener(S3_1,RoomManager.Room.getSWITCH3_B(),1));
        S3_2.setOnClickListener(setButtonListener(S3_2,RoomManager.Room.getSWITCH3_B(),2));
        S3_3.setOnClickListener(setButtonListener(S3_3,RoomManager.Room.getSWITCH3_B(),3));
        S3_4.setOnClickListener(setButtonListener(S3_4,RoomManager.Room.getSWITCH3_B(),4));

        S4_1.setOnClickListener(setButtonListener(S4_1,RoomManager.Room.getSWITCH4_B(),1));
        S4_2.setOnClickListener(setButtonListener(S4_2,RoomManager.Room.getSWITCH4_B(),2));
        S4_3.setOnClickListener(setButtonListener(S4_3,RoomManager.Room.getSWITCH4_B(),3));
        S4_4.setOnClickListener(setButtonListener(S4_4,RoomManager.Room.getSWITCH4_B(),4));

        S5_1.setOnClickListener(setButtonListener(S5_1,RoomManager.Room.getSWITCH5_B(),1));
        S5_2.setOnClickListener(setButtonListener(S5_2,RoomManager.Room.getSWITCH5_B(),2));
        S5_3.setOnClickListener(setButtonListener(S5_3,RoomManager.Room.getSWITCH5_B(),3));
        S5_4.setOnClickListener(setButtonListener(S5_4,RoomManager.Room.getSWITCH5_B(),4));

        S6_1.setOnClickListener(setButtonListener(S6_1,RoomManager.Room.getSWITCH6_B(),1));
        S6_2.setOnClickListener(setButtonListener(S6_2,RoomManager.Room.getSWITCH6_B(),2));
        S6_3.setOnClickListener(setButtonListener(S6_3,RoomManager.Room.getSWITCH6_B(),3));
        S6_4.setOnClickListener(setButtonListener(S6_4,RoomManager.Room.getSWITCH6_B(),4));

        S7_1.setOnClickListener(setButtonListener(S7_1,RoomManager.Room.getSWITCH7_B(),1));
        S7_2.setOnClickListener(setButtonListener(S7_2,RoomManager.Room.getSWITCH7_B(),2));
        S7_3.setOnClickListener(setButtonListener(S7_3,RoomManager.Room.getSWITCH7_B(),3));
        S7_4.setOnClickListener(setButtonListener(S7_4,RoomManager.Room.getSWITCH7_B(),4));

        S8_1.setOnClickListener(setButtonListener(S8_1,RoomManager.Room.getSWITCH8_B(),1));
        S8_2.setOnClickListener(setButtonListener(S8_2,RoomManager.Room.getSWITCH8_B(),2));
        S8_3.setOnClickListener(setButtonListener(S8_3,RoomManager.Room.getSWITCH8_B(),3));
        S8_4.setOnClickListener(setButtonListener(S8_4,RoomManager.Room.getSWITCH8_B(),4));

        S9_1.setOnClickListener(setButtonListener(S9_1,RoomManager.Room.getSWITCH9_B(),1));
        S9_2.setOnClickListener(setButtonListener(S9_2,RoomManager.Room.getSWITCH9_B(),2));
        S9_3.setOnClickListener(setButtonListener(S9_3,RoomManager.Room.getSWITCH9_B(),3));
        S9_4.setOnClickListener(setButtonListener(S9_4,RoomManager.Room.getSWITCH9_B(),4));

        S10_1.setOnClickListener(setButtonListener(S10_1,RoomManager.Room.getSWITCH10_B(),1));
        S10_2.setOnClickListener(setButtonListener(S10_2,RoomManager.Room.getSWITCH10_B(),2));
        S10_3.setOnClickListener(setButtonListener(S10_3,RoomManager.Room.getSWITCH10_B(),3));
        S10_4.setOnClickListener(setButtonListener(S10_4,RoomManager.Room.getSWITCH10_B(),4));

        S11_1.setOnClickListener(setButtonListener(S11_1,RoomManager.Room.getSWITCH11_B(),1));
        S11_2.setOnClickListener(setButtonListener(S11_2,RoomManager.Room.getSWITCH11_B(),2));
        S11_3.setOnClickListener(setButtonListener(S11_3,RoomManager.Room.getSWITCH11_B(),3));
        S11_4.setOnClickListener(setButtonListener(S11_4,RoomManager.Room.getSWITCH11_B(),4));

        S12_1.setOnClickListener(setButtonListener(S12_1,RoomManager.Room.getSWITCH12_B(),1));
        S12_2.setOnClickListener(setButtonListener(S12_2,RoomManager.Room.getSWITCH12_B(),2));
        S12_3.setOnClickListener(setButtonListener(S12_3,RoomManager.Room.getSWITCH12_B(),3));
        S12_4.setOnClickListener(setButtonListener(S12_4,RoomManager.Room.getSWITCH12_B(),4));

        S13_1.setOnClickListener(setButtonListener(S13_1,RoomManager.Room.getSWITCH13_B(),1));
        S13_2.setOnClickListener(setButtonListener(S13_2,RoomManager.Room.getSWITCH13_B(),2));
        S13_3.setOnClickListener(setButtonListener(S13_3,RoomManager.Room.getSWITCH13_B(),3));
        S13_4.setOnClickListener(setButtonListener(S13_4,RoomManager.Room.getSWITCH13_B(),4));

        S14_1.setOnClickListener(setButtonListener(S14_1,RoomManager.Room.getSWITCH14_B(),1));
        S14_2.setOnClickListener(setButtonListener(S14_2,RoomManager.Room.getSWITCH14_B(),2));
        S14_3.setOnClickListener(setButtonListener(S14_3,RoomManager.Room.getSWITCH14_B(),3));
        S14_4.setOnClickListener(setButtonListener(S14_4,RoomManager.Room.getSWITCH14_B(),4));

        S15_1.setOnClickListener(setButtonListener(S15_1,RoomManager.Room.getSWITCH15_B(),1));
        S15_2.setOnClickListener(setButtonListener(S15_2,RoomManager.Room.getSWITCH15_B(),2));
        S15_3.setOnClickListener(setButtonListener(S15_3,RoomManager.Room.getSWITCH15_B(),3));
        S15_4.setOnClickListener(setButtonListener(S15_4,RoomManager.Room.getSWITCH15_B(),4));

        Service1.setOnClickListener(setButtonListener(Service1,RoomManager.Room.getSERVICE1_B(),1));
        Service2.setOnClickListener(setButtonListener(Service2,RoomManager.Room.getSERVICE1_B(),2));
        Service3.setOnClickListener(setButtonListener(Service3,RoomManager.Room.getSERVICE1_B(),3));
        Service4.setOnClickListener(setButtonListener(Service4,RoomManager.Room.getSERVICE1_B(),4));

        Service2_1.setOnClickListener(setButtonListener(Service2_1,RoomManager.Room.getSERVICE2_B(),1));
        Service2_2.setOnClickListener(setButtonListener(Service2_2,RoomManager.Room.getSERVICE2_B(),2));
        Service2_3.setOnClickListener(setButtonListener(Service2_3,RoomManager.Room.getSERVICE2_B(),3));
        Service2_4.setOnClickListener(setButtonListener(Service2_4,RoomManager.Room.getSERVICE2_B(),4));

    }

    View.OnClickListener setButtonListener(Button b,DeviceBean d,int dbId) {
        return new View.OnClickListener() {
            @Override
            public void onClick(View view) {
                if (SelectedButtons.contains(b)) {
                    SelectedButtons.remove(b);
                    b.setBackgroundResource(R.drawable.bg_btn_tonal);
                    for (MoodBtn mb :SelectedMoodButtons) {
                        if (mb.device == d) {
                            SelectedMoodButtons.remove(mb);
                            break;
                        }
                    }
                }
                else {
                    SelectedButtons.add(b);
                    b.setBackgroundResource(R.drawable.bg_mood_template);
                    SelectedMoodButtons.add(new MoodBtn(d,dbId,true));
                }
            }
        };
    }

    void createMultiControl() {
        if (SelectedMoodButtons.isEmpty()) {
            new MessageDialog(getResources().getString(R.string.pleaseSelectButtons),getResources().getString(R.string.selectButtons),act);
            return ;
        }
        if (SelectedMoodButtons.size() == 1) {
            new MessageDialog(getResources().getString(R.string.pleaseSelectOtherButtonsInMultiControl),getResources().getString(R.string.selectOtherButtons),act);
            return ;
        }
        JSONArray arr = new JSONArray();
        int x = new Random().nextInt(1000);
        for (MoodBtn mb : SelectedMoodButtons) {
            JSONObject groupDetails = new JSONObject() ;
            try {
                groupDetails.put("devId", mb.device.devId);
                groupDetails.put("dpId", mb.deviceDPId);
                groupDetails.put("id", x);
                groupDetails.put("enable", true);
            } catch (JSONException e) {
                Toast.makeText(act,"failed "+e.getMessage(),Toast.LENGTH_SHORT).show();
            }
            arr.put(groupDetails);
        }

        JSONObject multiControlBean = new JSONObject();
        try {
            multiControlBean.put("groupName", RoomManager.Room.namePrefix()+x);
            multiControlBean.put("groupType", 1);
            multiControlBean.put("groupDetail", arr);
            multiControlBean.put("id", x);
        } catch (JSONException e) {
            Toast.makeText(act,"failed "+e.getMessage(),Toast.LENGTH_SHORT).show();
        }

        iTuyaDeviceMultiControl.saveDeviceMultiControl(RoomManager.HOME.getHomeId(), multiControlBean.toString(), new IThingResultCallback<MultiControlBean>() {
                @Override
                public void onSuccess(MultiControlBean result) {
                    Toast.makeText(act,"double control created",Toast.LENGTH_SHORT).show();
                    Audit.report("double_control.add", String.valueOf(result.getId()), "room", RoomManager.Room.RoomNumber);
                    getDevicesMultiControl();
                    iTuyaDeviceMultiControl.enableMultiControl(result.getId(), new IThingResultCallback<Boolean>() {
                        @Override
                        public void onSuccess(Boolean result) {
                            Toast.makeText(act,"double control enabled",Toast.LENGTH_SHORT).show();
                            for (Button b : SelectedButtons) {
                                b.setBackgroundResource(R.drawable.bg_btn_tonal);
                            }
                            SelectedButtons.clear();
                            SelectedMoodButtons.clear();
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {
                            Toast.makeText(act,"failed "+errorMessage,Toast.LENGTH_SHORT).show();
                        }
                    });
                }

                @Override
                public void onError(String errorCode, String errorMessage) {
                    Toast.makeText(act,"failed "+errorMessage + " " +errorCode,Toast.LENGTH_SHORT).show();
                }
            });
    }

    public void create(View view) {
        createMultiControl();
    }

    public static void getDevicesMultiControl() {
        Log.d("multiControl",RoomManager.Room.RoomNumber+"");
        MultiControlsList.clear();
        if (RoomManager.Room.getSWITCH1_B() != null) {
            Log.d("multiControl", "switch1 available");
            iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH1_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                @Override
                public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                    Log.d("multiControl", "success");
                    for (int i = 0;i<result.size();i++) {
                        DeviceDpInfoBean ddb = result.get(i);
                        Log.d("multiControl 1 : ",ddb.getDpId()+" "+ddb.getName());
                        Timer t = new Timer();
                        t.schedule(new TimerTask() {
                            @Override
                            public void run() {
                                iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH1_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                    @Override
                                    public void onSuccess(MultiControlLinkBean result) {
                                        if (result.getMultiGroup() != null) {
                                            Log.d("multiControl 1 : ",result.getMultiGroup().getGroupName());
                                            if (!searchMultiControl(result.getMultiGroup())) {
                                                MultiControlsList.add(result.getMultiGroup());
                                                setMultiControlsRecycler();
                                            }
                                            Log.d("multiControl 1 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                            for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                Log.d("multiControl 1 : ",gdb.getDpId()+" "+gdb.getDevName());
                                            }
                                        }
                                    }

                                    @Override
                                    public void onError(String errorCode, String errorMessage) {
                                        Log.d("multiControl 1 : ",errorCode+" "+errorMessage);
                                    }
                                });
                            }
                        }, 2000L * i);

                    }
                }

                @Override
                public void onError(String errorCode, String errorMessage) {
                    Log.d("multiControl", errorCode+" "+errorMessage);
                }
            });
        }
        if (RoomManager.Room.getSWITCH2_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH2_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH2_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl 2 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl 2 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },1000);

        }
        if (RoomManager.Room.getSWITCH3_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH3_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH3_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl 3 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl 3 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },2000);
        }
        if (RoomManager.Room.getSWITCH4_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH4_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH4_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl 4 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl 4 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);
                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },3000);
        }
        if (RoomManager.Room.getSWITCH5_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH5_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH5_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl 5 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl 5 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },4000);
        }
        if (RoomManager.Room.getSWITCH6_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH6_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH6_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl 6 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl 6 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },5000);
        }
        if (RoomManager.Room.getSWITCH7_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH7_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH7_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl 7 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl 7 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },6000);
        }
        if (RoomManager.Room.getSWITCH8_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSWITCH8_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSWITCH8_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl 8 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl 8 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },6000);
        }
        if (RoomManager.Room.getSERVICE1_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSERVICE1_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSERVICE1_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl Service1 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl Service1 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },6000);
        }
        if (RoomManager.Room.getSERVICE2_B() != null) {
            Timer t = new Timer();
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    iTuyaDeviceMultiControl.getDeviceDpInfoList(RoomManager.Room.getSERVICE2_B().devId, new IThingDataCallback<ArrayList<DeviceDpInfoBean>>() {
                        @Override
                        public void onSuccess(ArrayList<DeviceDpInfoBean> result) {
                            for (int i=0;i<result.size();i++) {
                                DeviceDpInfoBean ddb = result.get(i);
                                Timer t = new Timer();
                                t.schedule(new TimerTask() {
                                    @Override
                                    public void run() {
                                        iTuyaDeviceMultiControl.queryLinkInfoByDp(RoomManager.Room.getSERVICE2_B().devId, ddb.getDpId(), new IThingDataCallback<MultiControlLinkBean>() {
                                            @Override
                                            public void onSuccess(MultiControlLinkBean result) {
                                                if (result.getMultiGroup() != null) {
                                                    if (!searchMultiControl(result.getMultiGroup())) {
                                                        MultiControlsList.add(result.getMultiGroup());
                                                        setMultiControlsRecycler();
                                                    }
                                                    Log.d("multiControl Service2 : ",result.getMultiGroup().getGroupName()+" "+result.getMultiGroup().getGroupDetail().size());
                                                    for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : result.getMultiGroup().getGroupDetail()) {
                                                        Log.d("multiControl Service2 : ",gdb.getDpId()+" "+gdb.getDevName());
                                                    }
                                                }
                                            }

                                            @Override
                                            public void onError(String errorCode, String errorMessage) {

                                            }
                                        });
                                    }
                                }, 2000L * i);

                            }
                        }

                        @Override
                        public void onError(String errorCode, String errorMessage) {

                        }
                    });
                }
            },6000);
        }
        setMultiControlsRecycler();
    }

    static void setMultiControlsRecycler() {
        Log.d("multiDetails","start "+MultiControlsList.size());
        for (MultiControlLinkBean.MultiGroupBean mg:MultiControlsList) {
            for (MultiControlLinkBean.MultiGroupBean.GroupDetailBean gdb : mg.getGroupDetail()) {
                Log.d("multiDetails",gdb.getStatus()+"");
            }
        }
        MultiControl_Adapter adapter = new MultiControl_Adapter(MultiControlsList);
        MultiControlRecycler.setAdapter(adapter);
    }

    static boolean searchMultiControl(MultiControlLinkBean.MultiGroupBean mc) {
        for (MultiControlLinkBean.MultiGroupBean MC : MultiControlsList) {
            if (MC.getId() == mc.getId()) {
                return true ;
            }
        }
        return false;
    }

}