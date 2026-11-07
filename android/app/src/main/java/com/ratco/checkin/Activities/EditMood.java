package com.ratco.checkin.Activities;

import com.ratco.checkin.Classes.Audit;
import android.app.Activity;
import android.app.Dialog;
import android.os.Bundle;
import android.util.Log;
import android.view.View;
import android.widget.Button;
import android.widget.EditText;
import android.widget.LinearLayout;
import android.widget.RadioButton;
import android.widget.Switch;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.Nullable;

import com.ratco.checkin.App;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.MoodBtn;
import com.ratco.checkin.Classes.Moods_Constants;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.ratco.checkin.R;
import com.thingclips.smart.home.sdk.bean.scene.condition.rule.BoolRule;
import com.thingclips.smart.home.sdk.bean.scene.condition.rule.EnumRule;
import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.scene.api.IResultCallback;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import com.thingclips.smart.sdk.bean.DeviceBean;
import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;

public class EditMood extends Activity {

    Activity act ;
    Button S1_1,S1_2,S1_3,S1_4,S2_1,S2_2,S2_3,S2_4,S3_1,S3_2,S3_3,S3_4,S4_1,S4_2,S4_3,S4_4 ,S5_1,S5_2,S5_3,S5_4 ,S6_1,S6_2,S6_3,S6_4 ,S7_1,S7_2,S7_3,S7_4 ,S8_1,S8_2,S8_3,S8_4,power1,power2,Shutter1Open,Shutter1Close,Shutter2Open,Shutter2Close,Shutter3Open,Shutter3Close,Service1,Service2,Service3,Service4,doorSensor,doorSensorClose,AC,AddDelay;
    List<Button> SelectedConditionButtons;
    List<MoodBtn> ConditionMoodButtons;
    List<Button> SelectedTaskButtons;
    List<MoodBtn> TaskMoodButtons;
    Mood MOOD ;
    Switch PhysicalButton;
    int powerId;

    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_edit_mood);
        setActivity();
        setActivityActions();
        drawMood();
    }

    void setActivity() {
        act = this ;
        MOOD = Moods.editMood;
        TextView ModeName = findViewById(R.id.textView68);
        ModeName.setText(MOOD.getName());
        SelectedTaskButtons = new ArrayList<>();
        TaskMoodButtons = new ArrayList<>();
        SelectedConditionButtons = new ArrayList<>();
        ConditionMoodButtons = new ArrayList<>();

        PhysicalButton = findViewById(R.id.switch1);

        doorSensor = findViewById(R.id.button19237Av);
        doorSensorClose = findViewById(R.id.button31);

        AC = findViewById(R.id.button19237Av0);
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
        Service1 = findViewById(R.id.button27);
        Service2 = findViewById(R.id.button19);
        Service3 = findViewById(R.id.button17);
        Service4 = findViewById(R.id.button28);

        power1 = findViewById(R.id.button1907);
        power2 = findViewById(R.id.button1707);

        Shutter1Open = findViewById(R.id.button19237Ac);
        Shutter1Close = findViewById(R.id.button17237ad);

        Shutter2Open = findViewById(R.id.button19237Ac00);
        Shutter2Close = findViewById(R.id.button17237ad00);

        Shutter3Open = findViewById(R.id.button19237Ac1);
        Shutter3Close = findViewById(R.id.button17237ad1);

        if (RoomManager.Room.getSWITCH1_B() != null ) {
            if (RoomManager.Room.getSWITCH1_B().getDps().get("4") == null) {
                S1_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH1_B().getDps().get("3") == null) {
                S1_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH1_B().getDps().get("2") == null) {
                S1_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH1_B().getDps().get("1") == null) {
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
            if (RoomManager.Room.getSWITCH2_B().getDps().get("4") == null) {
                S2_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH2_B().getDps().get("3") == null) {
                S2_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH2_B().getDps().get("2") == null) {
                S2_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH2_B().getDps().get("1") == null) {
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
            if (RoomManager.Room.getSWITCH3_B().getDps().get("4") == null) {
                S3_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH3_B().getDps().get("3") == null) {
                S3_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH3_B().getDps().get("2") == null) {
                S3_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH3_B().getDps().get("1") == null) {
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
            if (RoomManager.Room.getSWITCH4_B().getDps().get("4") == null) {
                S4_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH4_B().getDps().get("3") == null) {
                S4_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH4_B().getDps().get("2") == null) {
                S4_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH4_B().getDps().get("1") == null) {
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
            if (RoomManager.Room.getSWITCH5_B().getDps().get("4") == null) {
                S5_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH5_B().getDps().get("3") == null) {
                S5_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH5_B().getDps().get("2") == null) {
                S5_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH5_B().getDps().get("1") == null) {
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
            if (RoomManager.Room.getSWITCH6_B().getDps().get("4") == null) {
                S6_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH6_B().getDps().get("3") == null) {
                S6_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH6_B().getDps().get("2") == null) {
                S6_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH6_B().getDps().get("1") == null) {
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
            if (RoomManager.Room.getSWITCH7_B().getDps().get("4") == null) {
                S7_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH7_B().getDps().get("3") == null) {
                S7_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH7_B().getDps().get("2") == null) {
                S7_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH7_B().getDps().get("1") == null) {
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
            if (RoomManager.Room.getSWITCH8_B().getDps().get("4") == null) {
                S8_4.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH8_B().getDps().get("3") == null) {
                S8_3.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH8_B().getDps().get("2") == null) {
                S8_2.setVisibility(View.INVISIBLE);
            }
            if (RoomManager.Room.getSWITCH8_B().getDps().get("1") == null) {
                S8_1.setVisibility(View.INVISIBLE);
            }
        }
        else {
            S8_1.setVisibility(View.INVISIBLE);
            S8_2.setVisibility(View.INVISIBLE);
            S8_3.setVisibility(View.INVISIBLE);
            S8_4.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getAC_B() != null) {
            AC.setVisibility(View.VISIBLE);
            ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(RoomManager.Room.getAC_B().devId, new IThingResultCallback<List<TaskListBean>>() {
                @Override
                public void onSuccess(List<TaskListBean> result) {
                    for (int i=0 ; i<result.size();i++) {
                        if (result.get(i).getName().equals("Power") || result.get(i).getName().equals("switch") || result.get(i).getName().equals("Switch")) {
                            powerId = (int) result.get(i).getDpId();
                            Log.d("acPower",powerId+"");
                            break;
                        }
                    }
                }
                @Override
                public void onError(String errorCode, String errorMessage) {

                }
            });
        }
        else {
            AC.setVisibility(View.INVISIBLE);
        }
        if (RoomManager.Room.getCURTAIN_B() != null) {
            LinearLayout curtainLayout = findViewById(R.id.CurtainLayout);
            curtainLayout.setVisibility(View.VISIBLE);
            getCurtainDetails(RoomManager.Room.getCURTAIN_B(),curtainLayout);
        }
        else {
            LinearLayout curtainLayout = findViewById(R.id.CurtainLayout);
            curtainLayout.setVisibility(View.GONE);
        }
        if (RoomManager.Room.getSHUTTER1() == null) {
            LinearLayout shutterLayout = findViewById(R.id.shutter1Layout);
            shutterLayout.setVisibility(View.GONE);
        }
        else {
            LinearLayout shutterLayout = findViewById(R.id.shutter1Layout);
            shutterLayout.setVisibility(View.VISIBLE);
            if (RoomManager.Room.getSHUTTER1().getDps().get("1") == null) {
                Shutter1Close.setVisibility(View.GONE);
            }
            if (RoomManager.Room.getSHUTTER1().getDps().get("2") == null) {
                Shutter1Open.setVisibility(View.GONE);
            }
        }
        if (RoomManager.Room.getSHUTTER2() == null) {
            LinearLayout shutterLayout = findViewById(R.id.shutter2Layout);
            shutterLayout.setVisibility(View.GONE);
        }
        else {
            LinearLayout shutterLayout = findViewById(R.id.shutter2Layout);
            shutterLayout.setVisibility(View.VISIBLE);
            if (RoomManager.Room.getSHUTTER2().getDps().get("1") == null) {
                Shutter2Close.setVisibility(View.GONE);
            }
            if (RoomManager.Room.getSHUTTER2().getDps().get("2") == null) {
                Shutter2Open.setVisibility(View.GONE);
            }
        }
        if (RoomManager.Room.getSHUTTER3() == null) {
            LinearLayout shutterLayout = findViewById(R.id.shutter3Layout);
            shutterLayout.setVisibility(View.GONE);
        }
        else {
            LinearLayout shutterLayout = findViewById(R.id.shutter3Layout);
            shutterLayout.setVisibility(View.VISIBLE);
            if (RoomManager.Room.getSHUTTER3().getDps().get("1") == null) {
                Shutter3Close.setVisibility(View.GONE);
            }
            if (RoomManager.Room.getSHUTTER3().dps.get("2") == null) {
                Shutter3Open.setVisibility(View.GONE);
            }
        }
        if (RoomManager.Room.getDOORSENSOR_B() != null) {
            LinearLayout doorSensorLayout = findViewById(R.id.DoorSensorLayout);
            doorSensorLayout.setVisibility(View.VISIBLE);
        }
        else {
            LinearLayout doorSensorLayout = findViewById(R.id.DoorSensorLayout);
            doorSensorLayout.setVisibility(View.GONE);
        }
        switch (App.ProjectVariables.cleanupButton) {
            case 1 :
                Service1.setText(getResources().getString(R.string.cleanup));
                break;
            case 2 :
                Service2.setText(getResources().getString(R.string.cleanup));
                break;
            case 3 :
                Service3.setText(getResources().getString(R.string.cleanup));
                break;
            case 4 :
                Service4.setText(getResources().getString(R.string.cleanup));
                break;
        }
        switch (App.ProjectVariables.laundryButton) {
            case 1 :
                Service1.setText(getResources().getString(R.string.laundry));
                break;
            case 2 :
                Service2.setText(getResources().getString(R.string.laundry));
                break;
            case 3 :
                Service3.setText(getResources().getString(R.string.laundry));
                break;
            case 4 :
                Service4.setText(getResources().getString(R.string.laundry));
                break;
        }
        switch (App.ProjectVariables.checkoutButton) {
            case 1 :
                Service1.setText(getResources().getString(R.string.checkout));
                break;
            case 2 :
                Service2.setText(getResources().getString(R.string.checkout));
                break;
            case 3 :
                Service3.setText(getResources().getString(R.string.checkout));
                break;
            case 4 :
                Service4.setText(getResources().getString(R.string.checkout));
                break;
        }
        switch (App.ProjectVariables.dndButton) {
            case 1 :
                Service1.setText(getResources().getString(R.string.dnd));
                break;
            case 2 :
                Service2.setText(getResources().getString(R.string.dnd));
                break;
            case 3 :
                Service3.setText(getResources().getString(R.string.dnd));
                break;
            case 4 :
                Service4.setText(getResources().getString(R.string.dnd));
                break;
        }

    }

    void setActivityActions() {
        PhysicalButton.setOnCheckedChangeListener((buttonView, isChecked) -> {
        });

        doorSensor.setOnClickListener(view -> {
            if (!PhysicalButton.isChecked()) {
                new MessageDialog("door sensor must be the condition please turn the switch on ","switch on",act);
                return;
            }
            try {
                Log.d("doorSensor", RoomManager.Room.getDOORSENSOR_B().getDps().keySet().toArray()[0].toString());
                int x = Integer.parseInt(RoomManager.Room.getDOORSENSOR_B().getDps().keySet().toArray()[0].toString());
                createPhysicalButtonStatusDialogSelector(act, "Door Sensor ", doorSensor, RoomManager.Room.getDOORSENSOR_B(), x);
            }
            catch (Exception e) {
                new MessageDialog(e.getMessage(),"error",act);
            }
        });
        doorSensorClose.setOnClickListener(view->{
            if (!PhysicalButton.isChecked()) {
                new MessageDialog("door sensor must be the condition please turn the switch on ","switch on",act);
                return;
            }
            try {
                Log.d("doorSensor", RoomManager.Room.getDOORSENSOR_B().getDps().keySet().toArray()[0].toString());
                int x = Integer.parseInt(RoomManager.Room.getDOORSENSOR_B().getDps().keySet().toArray()[0].toString());
                createPhysicalButtonStatusDialogSelector(act, "Door Sensor ", doorSensor, RoomManager.Room.getDOORSENSOR_B(), x);
            }
            catch (Exception e) {
                new MessageDialog(e.getMessage(),"error",act);
            }
        });

        S1_1.setOnClickListener(createButtonClickListener(act,"Switch 1 Button 1",S1_1,RoomManager.Room.getSWITCH1_B(),1));
        S1_2.setOnClickListener(createButtonClickListener(act,"Switch 1 Button 2",S1_2,RoomManager.Room.getSWITCH1_B(),2));
        S1_3.setOnClickListener(createButtonClickListener(act,"Switch 1 Button 3",S1_3,RoomManager.Room.getSWITCH1_B(),3));
        S1_4.setOnClickListener(createButtonClickListener(act,"Switch 1 Button 4",S1_4,RoomManager.Room.getSWITCH1_B(),4));

        S2_1.setOnClickListener(createButtonClickListener(act,"Switch 2 Button 1",S2_1,RoomManager.Room.getSWITCH2_B(),1));
        S2_2.setOnClickListener(createButtonClickListener(act,"Switch 2 Button 2",S2_2,RoomManager.Room.getSWITCH2_B(),2));
        S2_3.setOnClickListener(createButtonClickListener(act,"Switch 2 Button 3",S2_3,RoomManager.Room.getSWITCH2_B(),3));
        S2_4.setOnClickListener(createButtonClickListener(act,"Switch 2 Button 4",S2_4,RoomManager.Room.getSWITCH2_B(),4));

        S3_1.setOnClickListener(createButtonClickListener(act,"Switch 3 Button 1",S3_1,RoomManager.Room.getSWITCH3_B(),1));
        S3_2.setOnClickListener(createButtonClickListener(act,"Switch 3 Button 2",S3_2,RoomManager.Room.getSWITCH3_B(),2));
        S3_3.setOnClickListener(createButtonClickListener(act,"Switch 3 Button 3",S3_3,RoomManager.Room.getSWITCH3_B(),3));
        S3_4.setOnClickListener(createButtonClickListener(act,"Switch 3 Button 4",S3_4,RoomManager.Room.getSWITCH3_B(),4));

        S4_1.setOnClickListener(createButtonClickListener(act,"Switch 4 Button 1",S4_1,RoomManager.Room.getSWITCH4_B(),1));
        S4_2.setOnClickListener(createButtonClickListener(act,"Switch 4 Button 2",S4_2,RoomManager.Room.getSWITCH4_B(),2));
        S4_3.setOnClickListener(createButtonClickListener(act,"Switch 4 Button 3",S4_3,RoomManager.Room.getSWITCH4_B(),3));
        S4_4.setOnClickListener(createButtonClickListener(act,"Switch 4 Button 4",S4_4,RoomManager.Room.getSWITCH4_B(),4));

        S5_1.setOnClickListener(createButtonClickListener(act,"Switch 5 Button 1",S5_1,RoomManager.Room.getSWITCH5_B(),1));
        S5_2.setOnClickListener(createButtonClickListener(act,"Switch 5 Button 2",S5_2,RoomManager.Room.getSWITCH5_B(),2));
        S5_3.setOnClickListener(createButtonClickListener(act,"Switch 5 Button 3",S5_3,RoomManager.Room.getSWITCH5_B(),3));
        S5_4.setOnClickListener(createButtonClickListener(act,"Switch 5 Button 4",S5_4,RoomManager.Room.getSWITCH5_B(),4));

        S6_1.setOnClickListener(createButtonClickListener(act,"Switch 6 Button 1",S6_1,RoomManager.Room.getSWITCH6_B(),1));
        S6_2.setOnClickListener(createButtonClickListener(act,"Switch 6 Button 2",S6_2,RoomManager.Room.getSWITCH6_B(),2));
        S6_3.setOnClickListener(createButtonClickListener(act,"Switch 6 Button 3",S6_3,RoomManager.Room.getSWITCH6_B(),3));
        S6_4.setOnClickListener(createButtonClickListener(act,"Switch 6 Button 4",S6_4,RoomManager.Room.getSWITCH6_B(),4));

        S7_1.setOnClickListener(createButtonClickListener(act,"Switch 7 Button 1",S7_1,RoomManager.Room.getSWITCH7_B(),1));
        S7_2.setOnClickListener(createButtonClickListener(act,"Switch 7 Button 2",S7_2,RoomManager.Room.getSWITCH7_B(),2));
        S7_3.setOnClickListener(createButtonClickListener(act,"Switch 7 Button 3",S7_3,RoomManager.Room.getSWITCH7_B(),3));
        S7_4.setOnClickListener(createButtonClickListener(act,"Switch 7 Button 4",S7_4,RoomManager.Room.getSWITCH7_B(),4));

        S8_1.setOnClickListener(createButtonClickListener(act,"Switch 8 Button 1",S8_1,RoomManager.Room.getSWITCH8_B(),1));
        S8_2.setOnClickListener(createButtonClickListener(act,"Switch 8 Button 2",S8_2,RoomManager.Room.getSWITCH8_B(),2));
        S8_3.setOnClickListener(createButtonClickListener(act,"Switch 8 Button 3",S8_3,RoomManager.Room.getSWITCH8_B(),3));
        S8_4.setOnClickListener(createButtonClickListener(act,"Switch 8 Button 4",S8_4,RoomManager.Room.getSWITCH8_B(),4));

        Shutter1Open.setOnClickListener(createButtonClickListener(act,"Shutter1 Button open", Shutter1Open,RoomManager.Room.getSHUTTER1(),2));
        Shutter1Close.setOnClickListener(createButtonClickListener(act,"Shutter1 Button close", Shutter1Close,RoomManager.Room.getSHUTTER1(),1));

        Shutter2Open.setOnClickListener(createButtonClickListener(act,"Shutter2 Button open", Shutter2Open,RoomManager.Room.getSHUTTER2(),2));
        Shutter2Close.setOnClickListener(createButtonClickListener(act,"Shutter2 Button close", Shutter2Close,RoomManager.Room.getSHUTTER2(),1));

        Shutter3Open.setOnClickListener(createButtonClickListener(act,"Shutter3 Button open", Shutter3Open,RoomManager.Room.getSHUTTER3(),2));
        Shutter3Close.setOnClickListener(createButtonClickListener(act,"Shutter3 Button close", Shutter3Close,RoomManager.Room.getSHUTTER3(),1));

        Service1.setOnClickListener(v -> {
            if (Service1.getText().toString().equals("DND")) {
                if (SelectedTaskButtons.contains(Service1)) {
                    SelectedTaskButtons.remove(Service1);
                    Service1.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< TaskMoodButtons.size(); i++) {
                        if (TaskMoodButtons.get(i).device == RoomManager.Room.getSERVICE1_B() && TaskMoodButtons.get(i).deviceDPId == App.ProjectVariables.dndButton) {
                            TaskMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    Dialog D = new Dialog(act);
                    D.setContentView(R.layout.mood_button_status);
                    TextView title = D.findViewById(R.id.textView69);
                    RadioButton on = D.findViewById(R.id.radioButton);
                    RadioButton off = D.findViewById(R.id.radioButton2);
                    title.setText(getResources().getString(R.string.dnd));
                    on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service1);
                        Service1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,true));
                        D.dismiss();
                    });
                    off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service1);
                        Service1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,false));
                        D.dismiss();
                    });
                    D.show();
                }
            }
        });
        Service2.setOnClickListener(v -> {
            if (Service2.getText().toString().equals("DND")) {
                if (SelectedTaskButtons.contains(Service2)) {
                    SelectedTaskButtons.remove(Service2);
                    Service2.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< TaskMoodButtons.size(); i++) {
                        if (TaskMoodButtons.get(i).device == RoomManager.Room.getSERVICE1_B() && TaskMoodButtons.get(i).deviceDPId == App.ProjectVariables.dndButton) {
                            TaskMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    Dialog D = new Dialog(act);
                    D.setContentView(R.layout.mood_button_status);
                    TextView title = D.findViewById(R.id.textView69);
                    RadioButton on = D.findViewById(R.id.radioButton);
                    RadioButton off = D.findViewById(R.id.radioButton2);
                    title.setText(getResources().getString(R.string.dnd));
                    on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service2);
                        Service2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,true));
                        D.dismiss();
                    });
                    off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service2);
                        Service2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,false));
                        D.dismiss();
                    });
                    D.show();
                }
            }
        });
        Service3.setOnClickListener(v -> {
            if (Service3.getText().toString().equals("DND")) {
                if (SelectedTaskButtons.contains(Service3)) {
                    SelectedTaskButtons.remove(Service3);
                    Service3.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< TaskMoodButtons.size(); i++) {
                        if (TaskMoodButtons.get(i).device == RoomManager.Room.getSERVICE1_B() && TaskMoodButtons.get(i).deviceDPId == App.ProjectVariables.dndButton) {
                            TaskMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    Dialog D = new Dialog(act);
                    D.setContentView(R.layout.mood_button_status);
                    TextView title = D.findViewById(R.id.textView69);
                    RadioButton on = D.findViewById(R.id.radioButton);
                    RadioButton off = D.findViewById(R.id.radioButton2);
                    title.setText(getResources().getString(R.string.dnd));
                    on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service3);
                        Service3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,true));
                        D.dismiss();
                    });
                    off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service3);
                        Service3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,false));
                        D.dismiss();
                    });
                    D.show();
                }
            }
        });
        Service4.setOnClickListener(v -> {
            if (Service4.getText().toString().equals("DND")) {
                if (SelectedTaskButtons.contains(Service4)) {
                    SelectedTaskButtons.remove(Service4);
                    Service4.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< TaskMoodButtons.size(); i++) {
                        if (TaskMoodButtons.get(i).device == RoomManager.Room.getSERVICE1_B() && TaskMoodButtons.get(i).deviceDPId == App.ProjectVariables.dndButton) {
                            TaskMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    Dialog D = new Dialog(act);
                    D.setContentView(R.layout.mood_button_status);
                    TextView title = D.findViewById(R.id.textView69);
                    RadioButton on = D.findViewById(R.id.radioButton);
                    RadioButton off = D.findViewById(R.id.radioButton2);
                    title.setText(getResources().getString(R.string.dnd));
                    on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service4);
                        Service4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,true));
                        D.dismiss();
                    });
                    off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        SelectedTaskButtons.add(Service4);
                        Service4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSERVICE1_B(),MyApp.ProjectVariables.dndButton,false));
                        D.dismiss();
                    });
                    D.show();
                }
            }
        });

        power1.setOnClickListener(createButtonClickListener(act,"power 1",power1,RoomManager.Room.getPOWER_B(),1));
        power2.setOnClickListener(createButtonClickListener(act,"power 2",power1,RoomManager.Room.getPOWER_B(),2));

        AC.setOnClickListener(createButtonClickListener(act,"AC Power",AC,RoomManager.Room.getAC_B(),powerId));

        LinearLayout moodsLayout = findViewById(R.id.scenesLayout);
        for (NormalScene s :RoomManager.MY_SCENES) {
            Button b = new Button(act);
            b.setText(s.getName());
            b.setOnClickListener(new View.OnClickListener() {
                @Override
                public void onClick(View view) {
                    Dialog d = new Dialog(act);
                    d.setContentView(R.layout.edit_mood_button_status);
                    TextView title = d.findViewById(R.id.textView69);
                    RadioButton on = d.findViewById(R.id.radioButton);
                    RadioButton off = d.findViewById(R.id.radioButton2);
                    EditText position = d.findViewById(R.id.position);
                    title.setText("select enable or disable");
                    on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        if (position.getText() == null || position.getText().toString().isEmpty()) {
                            Toast.makeText(act,"please enter position",Toast.LENGTH_SHORT).show();
                            return;
                        }
                        SelectedTaskButtons.add(b);
                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(s,true));
                        SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createSceneTask(s);
                        action.setEntityId(MOOD.getScene().getId());
                        action.setExecutorProperty(null);
                        action.setActionExecutor("ruleEnable");
                        int index = Integer.parseInt(position.getText().toString());
                        MOOD.getTasks().add(index,action);
                        d.dismiss();
                    });
                    off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                        if (position.getText() == null || position.getText().toString().isEmpty()) {
                            Toast.makeText(act,"please enter position",Toast.LENGTH_SHORT).show();
                            return;
                        }
                        SelectedTaskButtons.add(b);
                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                        //TaskMoodButtons.add(new MoodBtn(s,false));
                        SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createSceneTask(s);
                        action.setEntityId(MOOD.getScene().getId());
                        action.setExecutorProperty(null);
                        action.setActionExecutor("ruleDisable");
                        int index = Integer.parseInt(position.getText().toString());
                        MOOD.getTasks().add(index,action);
                        d.dismiss();
                    });
                    d.show();
                }
            });
            moodsLayout.addView(b);
        }

        Button save = findViewById(R.id.button50);
        save.setOnClickListener(view->{
            if (TaskMoodButtons.isEmpty()) {
                new MessageDialog("please select buttons first","No Buttons",act);
                return ;
            }
            String name = MOOD.getName();
            Log.d("savingMood","start "+name);
//            ThingHomeSdk.newSceneInstance(MOOD.getScene().getId()).modifyScene(MOOD.getScene(), new IThingResultCallback<SceneBean>() {
//                @Override
//                public void onSuccess(SceneBean result) {
//                    MOOD.setScene(result);
//                    new MessageDialog("mood save","done",act);
//                }
//
//                @Override
//                public void onError(String errorCode, String errorMessage) {
//                    new MessageDialog(errorMessage,"error",act);
//                }
//            });
            ThingHomeSdk.getSceneServiceInstance().baseService().modifyScene(MOOD.getScene().getId(), MOOD.getScene(), new com.thingclips.smart.scene.api.IResultCallback<NormalScene>() {
                @Override
                public void onSuccess(NormalScene result) {
                    MOOD.setScene(result);
                    Audit.report("scenario.edit", MOOD.getScene().getName(), "scene_id", MOOD.getScene().getId());
                    new MessageDialog("mood save","done",act);
                }

                @Override
                public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                    new MessageDialog(errorMessage,"error",act);
                }
            });
//            TuyaHomeSdk.newSceneInstance(MOOD.getId()).deleteScene(new IResultCallback() {
//                @Override
//                public void onError(String code, String error) {
//                    Log.d("savingMood","delete error " + error);
//                    new MessageDialog(error,"error",act);
//                }
//
//                @Override
//                public void onSuccess() {
//                    Log.d("savingMood","delete done");
//                    createMood(name, new ITuyaResultCallback<SceneBean>() {
//                        @Override
//                        public void onSuccess(SceneBean result) {
//                            Log.d("savingMood","new created");
//                            MyApp.SCENES.remove(MOOD);
//                            MyApp.SCENES.add(result);
//                            MOOD = result;
//                            new MessageDialog("mood save","done",act);
//                        }
//
//                        @Override
//                        public void onError(String errorCode, String errorMessage) {
//                            Log.d("savingMood","create error "+errorMessage);
//                            new MessageDialog(errorMessage,"error",act);
//                        }
//                    });
//                }
//            });
        });
    }

    void drawMood() {
        Log.d("moodDetails" , MOOD.getName());
        //Log.d("moodDetails" ,"conditions "+MOOD.getConditions().get(0).getExprDisplay()+" "+MOOD.getConditions().get(0).getExpr());
        if (MOOD.getConditions() != null) {
            for (com.thingclips.smart.scene.model.condition.SceneCondition sc : MOOD.getConditions()) {
                Log.d("moodDetails" , sc.getEntityName() + " "+sc.getEntitySubIds()+" "+sc.getExpr());
                if (sc.getEntityName() != null) {
                    if (sc.getEntityName().contains("Switch1")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S1_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S1_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S1_1.setText(MessageFormat.format("{0} {1}", S1_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S1_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S1_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S1_2.setText(MessageFormat.format("{0} {1}", S1_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S1_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S1_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S1_3.setText(MessageFormat.format("{0} {1}", S1_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S1_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S1_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S1_4.setText(MessageFormat.format("{0} {1}", S1_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Switch2")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S2_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S2_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S2_1.setText(MessageFormat.format("{0} {1}", S2_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S2_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S2_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S2_2.setText(MessageFormat.format("{0} {1}", S2_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S2_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S2_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S2_3.setText(MessageFormat.format("{0} {1}", S2_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S2_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S2_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S2_4.setText(MessageFormat.format("{0} {1}", S2_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Switch3")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S3_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S3_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S3_1.setText(MessageFormat.format("{0} {1}", S3_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S3_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S3_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S3_2.setText(MessageFormat.format("{0} {1}", S3_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S3_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S3_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S3_3.setText(MessageFormat.format("{0} {1}", S3_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S3_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S3_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S3_4.setText(MessageFormat.format("{0} {1}", S3_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Switch4")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S4_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S4_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S4_1.setText(MessageFormat.format("{0} {1}", S4_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S4_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S4_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S4_2.setText(MessageFormat.format("{0} {1}", S4_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S4_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S4_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S4_3.setText(MessageFormat.format("{0} {1}", S4_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S4_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S4_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S4_4.setText(MessageFormat.format("{0} {1}", S4_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Switch5")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S5_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S5_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S5_1.setText(MessageFormat.format("{0} {1}", S5_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S5_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S5_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S5_2.setText(MessageFormat.format("{0} {1}", S5_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S5_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S5_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S5_3.setText(MessageFormat.format("{0} {1}", S5_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S5_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S5_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S5_4.setText(MessageFormat.format("{0} {1}", S5_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Switch6")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S6_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S6_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S6_1.setText(MessageFormat.format("{0} {1}", S6_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S6_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S6_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S6_2.setText(MessageFormat.format("{0} {1}", S6_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S6_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S6_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S6_3.setText(MessageFormat.format("{0} {1}", S6_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S6_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S6_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S6_4.setText(MessageFormat.format("{0} {1}", S6_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Switch7")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S7_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S7_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S7_1.setText(MessageFormat.format("{0} {1}", S7_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S7_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S7_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S7_2.setText(MessageFormat.format("{0} {1}", S7_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S7_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S7_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S7_3.setText(MessageFormat.format("{0} {1}", S7_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S7_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S7_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S7_4.setText(MessageFormat.format("{0} {1}", S7_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Switch8")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(S8_1);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S8_1.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S8_1.setText(MessageFormat.format("{0} {1}", S8_1.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(S8_2);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S8_2.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S8_2.setText(MessageFormat.format("{0} {1}", S8_2.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "3":
                                SelectedConditionButtons.add(S8_3);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S8_3.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S8_3.setText(MessageFormat.format("{0} {1}", S8_3.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "4":
                                SelectedConditionButtons.add(S8_4);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                S8_4.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                S8_4.setText(MessageFormat.format("{0} {1}", S8_4.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Shutter1")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(Shutter1Close);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER1(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                Shutter1Close.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                Shutter1Close.setText(MessageFormat.format("{0} {1}", Shutter1Close.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(Shutter1Open);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER1(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                Shutter1Open.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                Shutter1Open.setText(MessageFormat.format("{0} {1}", Shutter1Open.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Shutter2")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(Shutter2Close);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER2(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                Shutter2Close.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                Shutter2Close.setText(MessageFormat.format("{0} {1}", Shutter2Close.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(Shutter2Open);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER2(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                Shutter2Open.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                Shutter2Open.setText(MessageFormat.format("{0} {1}", Shutter2Open.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("Shutter3")) {
                        switch (sc.getEntitySubIds()) {
                            case "1":
                                SelectedConditionButtons.add(Shutter3Close);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER3(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                Shutter3Close.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                Shutter3Close.setText(MessageFormat.format("{0} {1}", Shutter3Close.getText(), sc.getExpr().toString().contains("true")));
                                break;
                            case "2":
                                SelectedConditionButtons.add(Shutter3Open);
                                //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER3(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                                Shutter3Open.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                Shutter3Open.setText(MessageFormat.format("{0} {1}", Shutter3Open.getText(), sc.getExpr().toString().contains("true")));
                                break;
                        }
                    }
                    else if (sc.getEntityName().contains("DoorSensor")) {
                        if (sc.getEntitySubIds().equals("1") ) {
                            SelectedConditionButtons.add(doorSensor);
                            //ConditionMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER3(),Integer.parseInt(sc.getEntitySubIds()),sc.getExpr().toString().contains("true")));
                            doorSensor.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                            doorSensor.setText(MessageFormat.format("{0} {1}", doorSensor.getText(), sc.getExpr().toString().contains("true")));
                        }
                    }
                }
            }
        }
        Log.d("moodDetails" ,"actions");
        if (MOOD.getTasks() != null) {
            for (SceneAction st : MOOD.getTasks()) {
                //Log.d("moodDetails" , st.getEntityName() +" "+st.getExecutorProperty().keySet().toArray()[0]+" "+st.getExecutorProperty().toString());
                if (st.getEntityName() != null) {
                    if (st.getEntityName().contains("Switch1")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S1_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S1_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S1_1.setText(MessageFormat.format("{0} {1}", S1_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S1_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S1_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S1_2.setText(MessageFormat.format("{0} {1}", S1_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S1_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S1_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S1_3.setText(MessageFormat.format("{0} {1}", S1_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S1_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH1_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S1_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S1_4.setText(MessageFormat.format("{0} {1}", S1_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Switch2")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S2_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S2_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S2_1.setText(MessageFormat.format("{0} {1}", S2_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S2_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S2_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S2_2.setText(MessageFormat.format("{0} {1}", S2_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S2_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S2_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S2_3.setText(MessageFormat.format("{0} {1}", S2_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S2_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH2_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S2_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S2_4.setText(MessageFormat.format("{0} {1}", S2_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Switch3")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S3_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S3_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S3_1.setText(MessageFormat.format("{0} {1}", S3_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S3_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S3_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S3_2.setText(MessageFormat.format("{0} {1}", S3_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S3_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S3_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S3_3.setText(MessageFormat.format("{0} {1}", S3_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S3_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH3_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S3_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S3_4.setText(MessageFormat.format("{0} {1}", S3_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Switch4")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S4_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S4_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S4_1.setText(MessageFormat.format("{0} {1}", S4_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S4_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S4_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S4_2.setText(MessageFormat.format("{0} {1}", S4_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S4_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S4_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S4_3.setText(MessageFormat.format("{0} {1}", S4_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S4_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH4_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S4_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S4_4.setText(MessageFormat.format("{0} {1}", S4_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Switch5")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S5_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S5_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S5_1.setText(MessageFormat.format("{0} {1}", S5_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S5_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S5_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S5_2.setText(MessageFormat.format("{0} {1}", S5_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S5_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S5_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S5_3.setText(MessageFormat.format("{0} {1}", S5_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S5_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH5_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S5_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S5_4.setText(MessageFormat.format("{0} {1}", S5_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Switch6")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S6_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S6_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S6_1.setText(MessageFormat.format("{0} {1}", S6_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S6_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S6_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S6_2.setText(MessageFormat.format("{0} {1}", S6_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S6_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S6_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S6_3.setText(MessageFormat.format("{0} {1}", S6_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S6_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH6_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S6_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S6_4.setText(MessageFormat.format("{0} {1}", S6_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Switch7")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S7_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S7_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S7_1.setText(MessageFormat.format("{0} {1}", S7_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S7_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S7_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S7_2.setText(MessageFormat.format("{0} {1}", S7_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S7_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S7_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S7_3.setText(MessageFormat.format("{0} {1}", S7_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S7_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH7_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S7_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S7_4.setText(MessageFormat.format("{0} {1}", S7_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Switch8")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(S8_1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S8_1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S8_1.setText(MessageFormat.format("{0} {1}", S8_1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(S8_2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S8_2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S8_2.setText(MessageFormat.format("{0} {1}", S8_2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "3":
                                SelectedTaskButtons.add(S8_3);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S8_3.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S8_3.setText(MessageFormat.format("{0} {1}", S8_3.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "4":
                                SelectedTaskButtons.add(S8_4);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSWITCH8_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                S8_4.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                S8_4.setText(MessageFormat.format("{0} {1}", S8_4.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Shutter1")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(Shutter1Close);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER1(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                Shutter1Close.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                Shutter1Close.setText(MessageFormat.format("{0} {1}", Shutter1Close.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(Shutter1Open);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER1(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                Shutter1Open.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                Shutter1Open.setText(MessageFormat.format("{0} {1}", Shutter1Open.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Shutter2")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(Shutter2Close);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER2(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                Shutter2Close.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                Shutter2Close.setText(MessageFormat.format("{0} {1}", Shutter2Close.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(Shutter2Open);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER2(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                Shutter2Open.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                Shutter2Open.setText(MessageFormat.format("{0} {1}", Shutter2Open.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Shutter3")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(Shutter3Close);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER3(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                Shutter3Close.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                Shutter3Close.setText(MessageFormat.format("{0} {1}", Shutter3Close.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(Shutter3Open);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getSHUTTER3(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                Shutter3Open.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                Shutter3Open.setText(MessageFormat.format("{0} {1}", Shutter3Open.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                    if (st.getEntityName().contains("Power")) {
                        switch (st.getExecutorProperty().keySet().toArray()[0].toString()) {
                            case "1":
                                SelectedTaskButtons.add(power1);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getPOWER_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                power1.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                power1.setText(MessageFormat.format("{0} {1}", power1.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                            case "2":
                                SelectedTaskButtons.add(power2);
                                //TaskMoodButtons.add(new MoodBtn(RoomManager.Room.getPOWER_B(),Integer.parseInt(st.getExecutorProperty().keySet().toArray()[0].toString()),st.getExecutorProperty().toString().contains("true")));
                                power2.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                power2.setText(MessageFormat.format("{0} {1}", power2.getText(), st.getExecutorProperty().toString().contains("true")));
                                break;
                        }
                    }
                }
                else {
                    if (st.getEntityId() != null) {
                        for (NormalScene sb : RoomManager.MY_SCENES) {
                            if (sb.getId().equals(st.getEntityId())) {
                                LinearLayout moodsLayout = findViewById(R.id.scenesLayout);
                                for (int i=0;i< moodsLayout.getChildCount();i++) {
                                    Button b = (Button) moodsLayout.getChildAt(i);
                                    if (b.getText().equals(sb.getName())) {
                                        if (st.getActionExecutor() != null) {
                                            SelectedTaskButtons.add(b);
                                            TaskMoodButtons.add(new MoodBtn(sb,st.getActionExecutor().contains("Enable")));
                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                            b.setText(MessageFormat.format("{0} {1}", b.getText(), st.getActionExecutor().contains("Enable")));
                                        }
                                    }
                                }
                                break;
                            }
                        }
                    }
                }
            }
        }

    }

    View.OnClickListener createButtonClickListener(Activity act, String title, Button bu, DeviceBean d, int buNumber) {
        return view -> {
            if (PhysicalButton.isChecked()) {
                if (SelectedConditionButtons.contains(bu)) {
                    SelectedConditionButtons.remove(bu);
                    bu.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< ConditionMoodButtons.size(); i++) {
                        if (ConditionMoodButtons.get(i).device == d && ConditionMoodButtons.get(i).deviceDPId == buNumber) {
                            bu.setText(String.valueOf(buNumber));
                            ConditionMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    createPhysicalButtonStatusDialogSelector(act,title,bu,d,buNumber);
                }
            }
            else {
                if (SelectedTaskButtons.contains(bu)) {
                    SelectedTaskButtons.remove(bu);
                    bu.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< TaskMoodButtons.size(); i++) {
                        if (TaskMoodButtons.get(i).device == d && TaskMoodButtons.get(i).deviceDPId == buNumber) {
                            bu.setText(String.valueOf(buNumber));
                            TaskMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    createButtonStatusDialogSelector(act,title,bu,d,buNumber);
                }
            }
        };
    }

    void createPhysicalButtonStatusDialogSelector(Activity act, String titleText, Button bb, DeviceBean d,int buttonNumber) {
        if (d.getCategoryCode().equals("zig_wxkg")) {
            Dialog D = new Dialog(act);
            D.setContentView(R.layout.moos_dp_value_dialog);
            TextView title = D.findViewById(R.id.textView69);
            title.setText(titleText);
            LinearLayout options = D.findViewById(R.id.optionsLayout);
            ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(d.devId, new IThingResultCallback<List<TaskListBean>>() {
                @Override
                public void onSuccess(List<TaskListBean> result) {
                    for (TaskListBean t:result) {
                        if (buttonNumber == t.getDpId()) {
                            Object[] keys = t.getTasks().keySet().toArray();
                            for (Object o:keys) {
                                RadioButton r = new RadioButton(act);
                                r.setText(String.valueOf(o));
                                r.setTextColor(getResources().getColor(R.color.ds_text,null));
                                r.setOnCheckedChangeListener((compoundButton, b) -> {
                                    if (b) {
                                        SelectedConditionButtons.add(bb);
                                        //ConditionMoodButtons.add(new MoodBtn(d,buttonNumber,true));
                                        bb.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                        SelectedTaskButtons.remove(bb);
                                        D.dismiss();
                                    }
                                });
                                options.addView(r);
                            }
                            D.show();
                        }
                    }
                }

                @Override
                public void onError(String errorCode, String errorMessage) {

                }
            });
        }
        else {
            Dialog D = new Dialog(act);
            D.setContentView(R.layout.mood_button_status);
            TextView title = D.findViewById(R.id.textView69);
            RadioButton on = D.findViewById(R.id.radioButton);
            RadioButton off = D.findViewById(R.id.radioButton2);
            title.setText(titleText);
            on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                SelectedConditionButtons.add(bb);
                //ConditionMoodButtons.add(new MoodBtn(d,buttonNumber,true));
                bb.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                SelectedTaskButtons.remove(bb);
                bb.setText(MessageFormat.format("{0} true", bb.getText()));
                D.dismiss();
            });
            off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                SelectedConditionButtons.add(bb);
                //ConditionMoodButtons.add(new MoodBtn(d,buttonNumber,true));
                bb.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                bb.setText(MessageFormat.format("{0} false", bb.getText()));
                SelectedTaskButtons.remove(bb);
                D.dismiss();
            });
            D.show();
        }
    }

    void createButtonStatusDialogSelector(Activity act, String titleText, Button bb, DeviceBean d,int buttonNumber) {
        if (d.getCategoryCode().equals("zig_wxkg")) {
            new MessageDialog("this device should be a condition not an action","must be condition",act);
        }
        else if (d.getCategoryCode().equals("zig_cl")) {
            Dialog D = new Dialog(act);
            D.setContentView(R.layout.moos_dp_value_dialog);
            TextView title = D.findViewById(R.id.textView69);
            title.setText(titleText);
            LinearLayout options = D.findViewById(R.id.optionsLayout);
            ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(d.devId, new IThingResultCallback<List<TaskListBean>>() {
                @Override
                public void onSuccess(List<TaskListBean> result) {
                    for (TaskListBean t:result) {
                        if (buttonNumber == t.getDpId()) {
                            Object[] keys = t.getTasks().keySet().toArray();
                            for (Object o:keys) {
                                RadioButton r = new RadioButton(act);
                                r.setText(String.valueOf(o));
                                r.setTextColor(getResources().getColor(R.color.ds_text,null));
                                r.setOnCheckedChangeListener((compoundButton, b) -> {
                                    if (b) {
                                        SelectedTaskButtons.add(bb);
                                        bb.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                        //TaskMoodButtons.add(new MoodBtn(d,buttonNumber,String.valueOf(o)));
                                        D.dismiss();
                                    }
                                });
                                options.addView(r);
                            }
                            D.show();
                        }
                    }
                }

                @Override
                public void onError(String errorCode, String errorMessage) {

                }
            });
        }
        else {
            Dialog D = new Dialog(act);
            D.setContentView(R.layout.mood_button_status);
            TextView title = D.findViewById(R.id.textView69);
            RadioButton on = D.findViewById(R.id.radioButton);
            RadioButton off = D.findViewById(R.id.radioButton2);
            title.setText(titleText);
            on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                SelectedTaskButtons.add(bb);
                bb.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                //TaskMoodButtons.add(new MoodBtn(d,buttonNumber,true));
                bb.setText(MessageFormat.format("{0} true", bb.getText()));
                D.dismiss();
            });
            off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                SelectedTaskButtons.add(bb);
                bb.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                //TaskMoodButtons.add(new MoodBtn(d,buttonNumber,false));
                bb.setText(MessageFormat.format("{0} false", bb.getText()));
                D.dismiss();
            });
            D.show();
        }
    }

    void getCurtainDetails(DeviceBean d, LinearLayout layout) {
        ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(d.devId, new IThingResultCallback<List<TaskListBean>>() {
            @Override
            public void onSuccess(List<TaskListBean> result) {
                for (TaskListBean t:result) {
                    if (t.getName().equals("Control")) {
                        Log.d("deviceDetails",t.getName()+" "+t.getSchemaBean().property+" "+t.getSchemaBean().name+" "+t.getSchemaBean().id+" "+t.getSchemaBean().type+" "+t.getOperators().get(0)+" "+t.getTasks().keySet());
                        Button b = new Button(act);
                        b.setBackgroundResource(R.drawable.btn_bg_normal);
                        b.setText(t.getName());
                        b.setTextColor(getResources().getColor(R.color.ds_text,null));
                        b.setOnClickListener(createButtonClickListener(act,"Curtain "+t.getDpId(),b,d,(int)t.getDpId()));
                        layout.addView(b);
                    }
                }
            }

            @Override
            public void onError(String errorCode, String errorMessage) {

            }
        });
    }

    void createMood(String moodName,IResultCallback<NormalScene> callback) {
        NormalScene scene = new NormalScene();
        List<SceneCondition> condS = null;
        List<SceneAction> tasks = new ArrayList<>();
        if (!ConditionMoodButtons.isEmpty()) {
            condS = new ArrayList<>();
            for (int i=0;i<ConditionMoodButtons.size();i++) {
                if (ConditionMoodButtons.get(i).statusString == null) {
                    //BoolRule rule = BoolRule.newInstance("dp"+ConditionMoodButtons.get(i).deviceDPId, ConditionMoodButtons.get(i).status);
                    SceneCondition cond = new SceneCondition();//.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).deviceDPId),rule);
                    cond.setEntityType(Moods_Constants.device.id);
                    cond.setEntityId(ConditionMoodButtons.get(i).device.devId);
                    List<Object> objs = new ArrayList<>();
                    objs.add("[[\"$dp\""+ConditionMoodButtons.get(i).deviceDPId+",\"==\","+ConditionMoodButtons.get(i).status+"]]");
                    cond.setExpr(objs);
                    condS.add(cond);
                }
                else {
                    //EnumRule rr = EnumRule.newInstance("dp"+ConditionMoodButtons.get(i).deviceDPId,ConditionMoodButtons.get(i).statusString);
                    SceneCondition cond = new SceneCondition();//.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).deviceDPId),rr);
                    cond.setEntityType(Moods_Constants.device.id);
                    cond.setEntityId(ConditionMoodButtons.get(i).device.devId);
                    List<Object> objs = new ArrayList<>();
                    objs.add("[[\"$dp\""+ConditionMoodButtons.get(i).deviceDPId+",\"==\","+ConditionMoodButtons.get(i).statusString+"]]");
                    cond.setExpr(objs);
                    condS.add(cond);
                }
            }
        }
        for (int i = 0; i< TaskMoodButtons.size(); i++) {
            HashMap<String, Object> taskMap = new HashMap<>();
            if (TaskMoodButtons.get(i).delay) {
                SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDelayTask(TaskMoodButtons.get(i).minutes,TaskMoodButtons.get(i).seconds);
                action.setEntityId("delay");
                action.setActionExecutor("delay");
                Map<String, Object> delayProps = new HashMap<>();
                delayProps.put("minutes", TaskMoodButtons.get(i).minutes);
                delayProps.put("seconds", TaskMoodButtons.get(i).seconds);
                action.setExecutorProperty(delayProps);
                tasks.add(action);
            }
            else if (TaskMoodButtons.get(i).statusString == null) {
                taskMap.put(String.valueOf(TaskMoodButtons.get(i).deviceDPId), TaskMoodButtons.get(i).status);
                SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                action.setActionExecutor("dpIssue");
                action.setEntityId(TaskMoodButtons.get(i).device.devId);
                action.setEntityName(TaskMoodButtons.get(i).device.getName());
                Map<String, Object> props = new HashMap<>();
                props.put("$dp"+TaskMoodButtons.get(i).deviceDPId,TaskMoodButtons.get(i).status);
                action.setExecutorProperty(props);
                tasks.add(action);
            }
            else {
                taskMap.put(String.valueOf(TaskMoodButtons.get(i).deviceDPId), TaskMoodButtons.get(i).statusString);
                SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                action.setActionExecutor("dpIssue");
                action.setEntityId(TaskMoodButtons.get(i).device.devId);
                action.setEntityName(TaskMoodButtons.get(i).device.getName());
                Map<String, Object> props = new HashMap<>();
                props.put("$dp"+TaskMoodButtons.get(i).deviceDPId,TaskMoodButtons.get(i).statusString);
                action.setExecutorProperty(props);
                tasks.add(action);
            }
        }
        scene.setName(moodName);
        scene.setConditions(condS);
        scene.setActions(tasks);
        ThingHomeSdk.getSceneServiceInstance().baseService().saveScene(RoomManager.Room.Home.getHomeId(), scene, new IResultCallback<NormalScene>() {
            @Override
            public void onSuccess(NormalScene result) {
                ThingHomeSdk.getSceneServiceInstance().baseService().enableAutomation(result.getId(), new com.thingclips.smart.scene.api.IResultCallback<Boolean>() {
                    @Override
                    public void onSuccess(Boolean resultB) {
                        Log.d("MoodCreation", "enable Scene Success");
                        callback.onSuccess(result);
                    }

                    @Override
                    public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                        callback.onError(errorCode,errorMessage);
                    }
                });
            }

            @Override
            public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                callback.onError(errorCode,errorMessage);
            }
        });
//        ThingHomeSdk.getSceneManagerInstance().createScene(
//                RoomManager.Room.Home.getHomeId(),
//                moodName,
//                false,
//                RoomManager.IMAGES.get(0),
//                condS,
//                tasks,
//                null,
//                SceneBean.MATCH_TYPE_OR,
//                new IThingResultCallback<SceneBean>() {
//                    @Override
//                    public void onSuccess(SceneBean sceneBean) {
//                        Log.d("MoodCreation", "create Scene Success");
//                        ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new IResultCallback() {
//                            @Override
//                            public void onSuccess() {
//                                Log.d("MoodCreation", "enable Scene Success");
//                                callback.onSuccess(sceneBean);
//                            }
//                            @Override
//                            public void onError(String errorCode, String errorMessage) {
//                                callback.onError(errorCode,errorMessage);
//                            }
//                        });
//                    }
//                    @Override
//                    public void onError(String errorCode, String errorMessage) {
//                        callback.onError(errorCode,errorMessage);
//                    }
//                });
    }
}