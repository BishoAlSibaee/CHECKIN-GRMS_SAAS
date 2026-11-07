package com.ratco.checkin.Activities;

import com.ratco.checkin.Classes.Audit;
import static android.widget.LinearLayout.VERTICAL;
import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.Dialog;
import android.graphics.Color;
import android.os.Bundle;
import android.util.Log;
import android.view.Gravity;
import android.view.View;
import android.view.ViewGroup;
import android.view.Window;
import android.widget.ArrayAdapter;
import android.widget.Button;
import android.widget.ImageButton;
import android.widget.LinearLayout;
import android.widget.RadioButton;
import android.widget.SeekBar;
import android.widget.Spinner;
import android.widget.TextView;
import androidx.annotation.NonNull;
import androidx.annotation.Nullable;
import androidx.appcompat.app.AppCompatActivity;
import androidx.appcompat.widget.SwitchCompat;
import androidx.core.graphics.Insets;
import androidx.core.view.ViewCompat;
import androidx.core.view.WindowInsetsCompat;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import com.google.android.material.tabs.TabLayout;
import com.ratco.checkin.Adapters.MoodsTaskAdapter;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.CheckinDevice;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.MoodBtn;
import com.ratco.checkin.Classes.Moods_Constants;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.R;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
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
import java.util.TimeZone;
import java.util.Timer;
import java.util.TimerTask;

public class MakeMoodNew extends AppCompatActivity {
    Activity act;
    LinearLayout scheduleLayout, autoLayout, onDemandLayout, devicesLayout;
    Button saturday, sunday, monday, tuesday, wednesday, thursday, friday,increaseHours,decreaseHours,increaseMinutes,decreaseMinutes, scheduleCreateMood, automationCreateMood;
    boolean isSaturdaySelected = false, isSundaySelected = false, isMondaySelected = false, isTuesdaySelected = false, isWednesdaySelected = false, isThursdaySelected = false, isFridaySelected = false;
    String hours = "12", minutes = "00";
    List<Button> SelectedTaskButtons;
    List<MoodBtn> TaskMoodButtons;
    List<DeviceBean> devices;
    String moodName;
    TextView clock;
    List<CheckinDevice> checkinDevices;



    Button AddDelay;
    List<Button> automationSelectedConditionButtons,automationSelectedTaskButtons;
    List<MoodBtn> automationConditionMoodButtons,automationTaskMoodButtons;
    SwitchCompat PhysicalButton;
    Spinner Seconds,Minutes;
    TextView DelayCaption;
    LinearLayout delayLayout,addedDelayLayout, devicesLayout1,devicesLayout2;
    RadioButton OR , AND;
    int Selected_MATCH_TYPE = SceneBean.MATCH_TYPE_OR ;
    View.OnClickListener scenesSelectListener;



    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_make_mood_new);
        ViewCompat.setOnApplyWindowInsetsListener(findViewById(R.id.main), (v, insets) -> {
            Insets systemBars = insets.getInsets(WindowInsetsCompat.Type.systemBars());
            v.setPadding(systemBars.left, systemBars.top, systemBars.right, systemBars.bottom);
            return insets;
        });
        moodName = getIntent().getStringExtra("ModeName");
        devices = Room.getRoomDevices(RoomManager.Room);
        setActivity();
        setActivityActions();
        getAllDevicesConditionsList(devices);
    }

    void setActivity() {
        act = this;
        TextView moodNameView = findViewById(R.id.moodName);
        moodNameView.setText(moodName);
        TabLayout tl = findViewById(R.id.tabLayout);
        tl.addOnTabSelectedListener(new TabLayout.OnTabSelectedListener() {
            @Override
            public void onTabSelected(TabLayout.Tab tab) {
                switch (tab.getPosition()) {
                    case 0:
                        scheduleLayout.setVisibility(LinearLayout.VISIBLE);
                        autoLayout.setVisibility(LinearLayout.GONE);
                        onDemandLayout.setVisibility(LinearLayout.GONE);
                        break;
                    case 1:
                        setMoods();
                        getAllDevicesConditionsListAutomation(checkinDevices);
                        scheduleLayout.setVisibility(LinearLayout.GONE);
                        autoLayout.setVisibility(LinearLayout.VISIBLE);
                        onDemandLayout.setVisibility(LinearLayout.GONE);
                        break;
                    case 2:
                        scheduleLayout.setVisibility(LinearLayout.GONE);
                        autoLayout.setVisibility(LinearLayout.GONE);
                        onDemandLayout.setVisibility(LinearLayout.VISIBLE);
                        break;
                }
            }

            @Override
            public void onTabUnselected(TabLayout.Tab tab) {

            }

            @Override
            public void onTabReselected(TabLayout.Tab tab) {

            }
        });

        // schedule layout
        scheduleLayout = findViewById(R.id.scheduleLayout);
        autoLayout = findViewById(R.id.autoLayout);
        onDemandLayout = findViewById(R.id.onDemandLayout);
        increaseHours = findViewById(R.id.button5);
        decreaseHours = findViewById(R.id.button10);
        increaseMinutes = findViewById(R.id.button5ee);
        decreaseMinutes = findViewById(R.id.button10ee);
        devicesLayout = findViewById(R.id.scheduleDevicesLayout);
        saturday = findViewById(R.id.saturday);
        sunday = findViewById(R.id.sunday);
        monday = findViewById(R.id.monday);
        tuesday = findViewById(R.id.tuesday);
        wednesday = findViewById(R.id.wednesday);
        thursday = findViewById(R.id.thursday);
        friday = findViewById(R.id.friday);
        scheduleCreateMood = findViewById(R.id.button11);
        clock = findViewById(R.id.textClock);
        clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
        saturday.setBackgroundResource(R.drawable.button_gray);
        sunday.setBackgroundResource(R.drawable.button_gray);
        monday.setBackgroundResource(R.drawable.button_gray);
        tuesday.setBackgroundResource(R.drawable.button_gray);
        wednesday.setBackgroundResource(R.drawable.button_gray);
        thursday.setBackgroundResource(R.drawable.button_gray);
        friday.setBackgroundResource(R.drawable.button_gray);

        SelectedTaskButtons = new ArrayList<>();
        TaskMoodButtons = new ArrayList<>();
        checkinDevices = new ArrayList<>();

        // automation layout

        LinearLayout AndOr = findViewById(R.id.andOrLayout);
        AndOr.setVisibility(View.GONE);
        devicesLayout1 = findViewById(R.id.switchesLayout);
        devicesLayout2 = findViewById(R.id.switchesLayout0);
        addedDelayLayout = findViewById(R.id.addedDelayLayout);
        delayLayout = findViewById(R.id.delayLayoutContent);
        delayLayout.setVisibility(View.GONE);
        DelayCaption = findViewById(R.id.textView76);
        AddDelay = findViewById(R.id.button48);
        OR = findViewById(R.id.radioButton6);
        AND = findViewById(R.id.radioButton5);
        PhysicalButton = findViewById(R.id.switch1);
        SelectedTaskButtons = new ArrayList<>();
        TaskMoodButtons = new ArrayList<>();
        automationSelectedConditionButtons = new ArrayList<>();
        automationConditionMoodButtons = new ArrayList<>();
        automationSelectedTaskButtons = new ArrayList<>();
        automationTaskMoodButtons = new ArrayList<>();
        String[] secondsArr = new String[60];
        String[] minutesArr = new String[61];
        for (int i=0;i<secondsArr.length;i++) {
            secondsArr[i] = String.valueOf(i+1);
        }
        for (int i=0;i<minutesArr.length;i++) {
            minutesArr[i] = String.valueOf(i);
        }
        Seconds = findViewById(R.id.spinner5);
        Seconds.setAdapter(new ArrayAdapter<>(act,R.layout.spinners_item,secondsArr));
        Minutes = findViewById(R.id.spinner6);
        Minutes.setAdapter(new ArrayAdapter<>(act,R.layout.spinners_item,minutesArr));
        automationCreateMood = findViewById(R.id.button29);
    }

    void setActivityActions() {
        // schedule layout
        saturday.setOnClickListener(v->{
            if(isSaturdaySelected){
                saturday.setBackgroundResource(R.drawable.button_gray);
                isSaturdaySelected = false;
            }else{
                saturday.setBackgroundResource(R.drawable.button_blue);
                isSaturdaySelected = true;
            }
        });
        sunday.setOnClickListener(v->{
            if(isSundaySelected){
                sunday.setBackgroundResource(R.drawable.button_gray);
                isSundaySelected = false;
            }else{
                sunday.setBackgroundResource(R.drawable.button_blue);
                isSundaySelected = true;
            }
        });
        monday.setOnClickListener(v->{
            if(isMondaySelected){
                monday.setBackgroundResource(R.drawable.button_gray);
                isMondaySelected = false;
            }else{
                monday.setBackgroundResource(R.drawable.button_blue);
                isMondaySelected = true;
            }
        });
        tuesday.setOnClickListener(v->{
            if(isTuesdaySelected){
                tuesday.setBackgroundResource(R.drawable.button_gray);
                isTuesdaySelected = false;
            }else{
                tuesday.setBackgroundResource(R.drawable.button_blue);
                isTuesdaySelected = true;
            }
        });
        wednesday.setOnClickListener(v-> {
            if (isWednesdaySelected) {
                wednesday.setBackgroundResource(R.drawable.button_gray);
                isWednesdaySelected = false;
            } else {
                wednesday.setBackgroundResource(R.drawable.button_blue);
                isWednesdaySelected = true;

            }
        });
        thursday.setOnClickListener(v->{
            if(isThursdaySelected){
                thursday.setBackgroundResource(R.drawable.button_gray);
                isThursdaySelected = false;
            }else {
                thursday.setBackgroundResource(R.drawable.button_blue);
                isThursdaySelected = true;
            }
        });
        friday.setOnClickListener(v->{
            if(isFridaySelected){
                friday.setBackgroundResource(R.drawable.button_gray);
                isFridaySelected = false;
            }else {
                friday.setBackgroundResource(R.drawable.button_blue);
                isFridaySelected = true;
            }
        });
        increaseHours.setOnClickListener(v->{
            if(Integer.parseInt(hours) < 23) {
                int xx = Integer.parseInt(hours) + 1;
                hours = String.valueOf(xx);
                if (xx <10) {
                    hours = "0"+hours;
                }
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            }
            else {
                hours = "00";
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            }
        });
        decreaseHours.setOnClickListener(v->{
            if(Integer.parseInt(hours) > 0){
                int xx = Integer.parseInt(hours) - 1;
                hours = String.valueOf(xx);
                if (xx <10) {
                    hours = "0"+hours;
                }
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            }
            else {
                hours = "23";
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            }
        });
        increaseMinutes.setOnClickListener(v-> {
            if (Integer.parseInt(minutes) < 59) {
                int xx = Integer.parseInt(minutes) + 1;
                minutes = String.valueOf(xx);
                if (xx < 10) {
                    minutes = "0" + minutes;
                }
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            } else {
                minutes = "00";
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            }
        });
        decreaseMinutes.setOnClickListener(v->{
            if(Integer.parseInt(minutes) > 0){
                int xx = Integer.parseInt(minutes) - 1;
                minutes = String.valueOf(xx);
                if (xx < 10) {
                    minutes = "0" + minutes;
                }
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            }
            else {
                minutes = "59";
                clock.setText(MessageFormat.format("{0}:{1}", hours, minutes));
            }
        });
        scheduleCreateMood.setOnClickListener(v->{
            if (clock.getText() == null || clock.getText().toString().isEmpty()) {
                new MessageDialog("select time" , "Error", act);
                return;
            }
            if (TaskMoodButtons.isEmpty()) {
                new MessageDialog("select actions" , "Error", act);
                return;
            }
            SceneCondition condition = new SceneCondition();
            condition.setEntityId("timer");
            condition.setEntitySubIds("timer");
            condition.setEntityType(6);
            String loop = getLoop();
            Log.d("newMood",loop);
            Map<String, Object> timerMap = new HashMap<>();
            timerMap.put("timeZoneId", TimeZone.getDefault().getID());
            timerMap.put("loops", loop); // Mon Wed Fri
            timerMap.put("time", clock.getText().toString());
            List<Object> expr = new ArrayList<>();
            expr.add(timerMap);
            condition.setExpr(expr);
            List<SceneCondition> conditions = new ArrayList<>();
            conditions.add(condition);
            List<SceneAction> actions = new ArrayList<>();
            for (int i = 0; i< TaskMoodButtons.size(); i++) {
                HashMap<String, Object> taskMap = new HashMap<>();
                if (TaskMoodButtons.get(i).delay) {
                    Log.d("moodCreateProb" , (i+1)+"delay");
                    SceneAction action = new SceneAction(); //ThingHomeSdk.getSceneServiceInstance().createDelayTask(TaskMoodButtons.get(i).minutes,TaskMoodButtons.get(i).seconds);
                    action.setEntityId("delay");
                    action.setActionExecutor("delay");
                    Map<String, Object> dpMap = new HashMap<>();
                    dpMap.put("minutes", TaskMoodButtons.get(i).minutes); // تشغيل الـ DP
                    dpMap.put("seconds", TaskMoodButtons.get(i).seconds);
                    action.setExecutorProperty(dpMap);
                    actions.add(action);
                }
                else if (TaskMoodButtons.get(i).scene != null) {
                    Log.d("moodCreateProb" , (i+1)+"scene");
                    SceneAction action = new SceneAction(); //ThingHomeSdk.getSceneManagerInstance().createSceneTask(TaskMoodButtons.get(i).scene);
                    action.setEntityId(TaskMoodButtons.get(i).scene.getId());
                    action.setActionExecutor("scene");
                    if (TaskMoodButtons.get(i).scene.getConditions() == null) {
                        action.setActionExecutor("ruleTrigger");
                    }
                    else {
                        if (TaskMoodButtons.get(i).status) {
                            action.setActionExecutor("ruleEnable");
                        } else {
                            action.setActionExecutor("ruleDisable");
                        }
                    }
                    actions.add(action);
                }
                else {
                    switch (TaskMoodButtons.get(i).task.getType()) {
                        case "bool": {
                            Log.d("moodCreateProb", (i + 1) + "bool");
                            taskMap.put(String.valueOf(TaskMoodButtons.get(i).deviceDPId), TaskMoodButtons.get(i).status);
                            SceneAction action = new SceneAction(); //ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                            action.setEntityId(TaskMoodButtons.get(i).device.devId);
                            action.setActionExecutor("dpIssue");
                            action.setExecutorProperty(taskMap);
                            actions.add(action);
                            break;
                        }
                        case "enum": {
                            Log.d("moodCreateProb", (i + 1) + "enum " + TaskMoodButtons.get(i).deviceDPId + " " + TaskMoodButtons.get(i).statusString);
                            taskMap.put(String.valueOf(TaskMoodButtons.get(i).deviceDPId), TaskMoodButtons.get(i).statusString);
                            SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                            action.setEntityId(TaskMoodButtons.get(i).device.devId);
                            action.setActionExecutor("dpIssue");
                            action.setExecutorProperty(taskMap);
                            actions.add(action);
                            break;
                        }
                        case "value": {
                            Log.d("moodCreateProb", (i + 1) + "value");
                            taskMap.put(String.valueOf(TaskMoodButtons.get(i).deviceDPId), TaskMoodButtons.get(i).value);
                            SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                            action.setEntityId(TaskMoodButtons.get(i).device.devId);
                            action.setActionExecutor("dpIssue");
                            action.setExecutorProperty(taskMap);
                            actions.add(action);
                            break;
                        }
                    }
                }
            }
            NormalScene scene = new NormalScene();
            scene.setConditions(conditions);
            scene.setActions(actions);
            scene.setName(RoomManager.Room.namePrefix()+moodName);
            Log.d("SceneCreation","loops "+loop);
            Log.d("SceneCreation","time "+clock.getText().toString());
            ThingHomeSdk.getSceneServiceInstance().baseService().saveScene(RoomManager.Room.Home.getHomeId(), scene, new IResultCallback<>() {
                @Override
                public void onSuccess(NormalScene result) {
                    Audit.report("scenario.add", result.getName(), "scene_id", result.getId());
                    Mood m = new Mood(result,RoomManager.Room.Home);
                    Moods.room.moods.add(m);
                    App.moods.add(m);
                    m.writeMoodToFB(App.fireBaseDB.makeMoodReference(App.fireBaseDB.makeRoomMoodsReference(Moods.room),m));
                    new MessageDialog("done", "Success", act);
                }

                @Override
                public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                    new MessageDialog("error", errorMessage, act);
                }
            });
        });

        // automation layout
        AddDelay.setOnClickListener(view -> {
            int seconds = Integer.parseInt(Seconds.getSelectedItem().toString());
            int minutes = Integer.parseInt(Minutes.getSelectedItem().toString());
            MoodBtn mb = new MoodBtn(minutes,seconds);
            TaskMoodButtons.add(mb);
            Button b = new Button(act);
            b.setText(MessageFormat.format("delay {0} m :{1} s", minutes, seconds));
            addedDelayLayout.addView(b);
            b.setBackgroundResource(R.drawable.button_red);
            b.setPadding(5,0,5,0);
            SelectedTaskButtons.add(b);
            b.setOnClickListener(view1 -> {
                if (SelectedTaskButtons.contains(b)) {
                    SelectedTaskButtons.remove(b);
                    addedDelayLayout.removeView(b);
                    for (int i = 0; i< TaskMoodButtons.size(); i++) {
                        if (TaskMoodButtons.get(i) == mb) {
                            TaskMoodButtons.remove(i);
                            break;
                        }
                    }
                }
            });
        });
        DelayCaption.setOnClickListener(view -> {
            if (delayLayout.getVisibility() == View.VISIBLE) {
                delayLayout.setVisibility(View.GONE);
            }
            else {
                delayLayout.setVisibility(View.VISIBLE);
            }
        });
        OR.setOnCheckedChangeListener((compoundButton, b) -> {
            if (b) {
                AND.setChecked(false);
                Selected_MATCH_TYPE = SceneBean.MATCH_TYPE_OR;
            }
        });
        AND.setOnCheckedChangeListener((compoundButton, b) -> {
            if (b) {
                OR.setChecked(false);
                Selected_MATCH_TYPE = SceneBean.MATCH_TYPE_AND;
            }
        });
        OR.setChecked(true);
        PhysicalButton.setOnCheckedChangeListener((buttonView, isChecked) -> {
            LinearLayout AndOr = findViewById(R.id.andOrLayout);
            LinearLayout DelayLayout = findViewById(R.id.delayLayout);
            if (isChecked) {
                AndOr.setVisibility(View.VISIBLE);
                DelayLayout.setVisibility(View.GONE);
            }
            else {
                AndOr.setVisibility(View.GONE);
                DelayLayout.setVisibility(View.VISIBLE);
            }
        });
        scenesSelectListener = view -> {
            Button b = (Button) view;
            NormalScene s = null;
            for (NormalScene ss : RoomManager.MY_SCENES) {
                if (ss.getName().equals(b.getText().toString())) {
                    s = ss;
                }
            }
            Dialog d = new Dialog(act);
            d.setContentView(R.layout.mood_button_status);
            TextView title = d.findViewById(R.id.textView69);
            RadioButton on = d.findViewById(R.id.radioButton);
            RadioButton off = d.findViewById(R.id.radioButton2);
            title.setText(R.string.select_enable_or_disable);
            NormalScene finalS = s;
            if (s != null) {
                on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                    SelectedTaskButtons.add(b);
                    b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                    TaskMoodButtons.add(new MoodBtn(finalS,true));
                    d.dismiss();
                });

                off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                    SelectedTaskButtons.add(b);
                    b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                    TaskMoodButtons.add(new MoodBtn(finalS,false));
                    d.dismiss();
                });
                d.show();
            }
        };
        automationCreateMood.setOnClickListener(v -> {
            if (automationTaskMoodButtons.isEmpty()) {
                new MessageDialog("please select buttons first","No Buttons",act);
                return ;
            }
            WaitDialog loading = new WaitDialog(act);
            List<SceneCondition> condS = null;
            List<SceneAction> actions = new ArrayList<>();
            Log.d("moodCreateProb" , automationTaskMoodButtons.size()+" "+automationConditionMoodButtons.size());
            if (!automationConditionMoodButtons.isEmpty()) {
                condS = new ArrayList<>();
                for (int i=0;i<automationConditionMoodButtons.size();i++) {
                    switch (automationConditionMoodButtons.get(i).task.getType()) {
                        case "bool": {
                            //BoolRule rule = BoolRule.newInstance("dp" + ConditionMoodButtons.get(i).deviceDPId, ConditionMoodButtons.get(i).status);
                            SceneCondition cond = new SceneCondition();//SceneCondition.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).deviceDPId), rule);
                            cond.setEntityType(1);
                            cond.setEntityId(automationConditionMoodButtons.get(i).device.devId);
                            List<Object> objs = new ArrayList<>();
                            objs.add("[[\"$dp\""+automationConditionMoodButtons.get(i).deviceDPId+",\"==\","+automationConditionMoodButtons.get(i).status+"]]");
                            cond.setExpr(objs);
                            condS.add(cond);
                            break;
                        }
                        case "enum": {
                            //EnumRule rr = EnumRule.newInstance("dp" + ConditionMoodButtons.get(i).deviceDPId, ConditionMoodButtons.get(i).statusString);
                            SceneCondition cond = new SceneCondition();//.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).deviceDPId), rr);
                            cond.setEntityType(Moods_Constants.device.id);
                            cond.setEntityId(automationConditionMoodButtons.get(i).device.devId);
                            List<Object> objs = new ArrayList<>();
                            objs.add("[[\"$dp\""+automationConditionMoodButtons.get(i).deviceDPId+",\"==\","+automationConditionMoodButtons.get(i).statusString+"]]");
                            cond.setExpr(objs);
                            condS.add(cond);
                            break;
                        }
                        case "value": {
                            //ValueRule rr = ValueRule.newInstance("dp" + ConditionMoodButtons.get(i).task.getDpId(), ConditionMoodButtons.get(i).operator, ConditionMoodButtons.get(i).value);
                            SceneCondition cond = new SceneCondition();//.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).task.getDpId()), rr);
                            cond.setEntityType(Moods_Constants.device.id);
                            cond.setEntityId(automationConditionMoodButtons.get(i).device.devId);
                            List<Object> objs = new ArrayList<>();
                            objs.add("[[\"$dp\""+automationConditionMoodButtons.get(i).deviceDPId+",\"==\","+automationConditionMoodButtons.get(i).value+"]]");
                            cond.setExpr(objs);
                            condS.add(cond);
                            break;
                        }
                    }
                }
            }
            for (int i = 0; i< automationTaskMoodButtons.size(); i++) {
                //HashMap<String, Object> taskMap = new HashMap<>();
                if (automationTaskMoodButtons.get(i).delay) {
                    Log.d("moodCreateProb" , (i+1)+"delay");
                    SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDelayTask(TaskMoodButtons.get(i).minutes,TaskMoodButtons.get(i).seconds);
                    action.setEntityId("delay");
                    action.setActionExecutor("delay");
                    Map<String, Object> delayProps = new HashMap<>();
                    delayProps.put("minutes", automationTaskMoodButtons.get(i).minutes);
                    delayProps.put("seconds", automationTaskMoodButtons.get(i).seconds);
                    action.setExecutorProperty(delayProps);
                    actions.add(action);
                }
                else if (automationTaskMoodButtons.get(i).scene != null) {
                    Log.d("moodCreateProb" , (i+1)+"scene");
                    SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createSceneTask(TaskMoodButtons.get(i).scene);
                    action.setEntityId(automationTaskMoodButtons.get(i).scene.getId());
                    action.setExecutorProperty(null);
                    if (automationTaskMoodButtons.get(i).scene.getConditions() == null) {
                        action.setActionExecutor("ruleTrigger");
                    }
                    else {
                        if (automationTaskMoodButtons.get(i).status) {
                            action.setActionExecutor("ruleEnable");
                        } else {
                            action.setActionExecutor("ruleDisable");
                        }
                    }
                    actions.add(action);
                }
                else {
                    switch (automationTaskMoodButtons.get(i).task.getType()) {
                        case "bool": {
                            Log.d("moodCreateProb", (i + 1) + "bool");
                            //taskMap.put(String.valueOf(automationTaskMoodButtons.get(i).deviceDPId), automationTaskMoodButtons.get(i).status);
                            SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                            action.setActionExecutor("dpIssue");
                            action.setEntityId(automationTaskMoodButtons.get(i).device.devId);
                            action.setEntityName(automationTaskMoodButtons.get(i).device.getName());
                            Map<String, Object> props = new HashMap<>();
                            props.put("$dp"+automationTaskMoodButtons.get(i).deviceDPId,automationTaskMoodButtons.get(i).status);
                            action.setExecutorProperty(props);
                            actions.add(action);
                            break;
                        }
                        case "enum": {
                            Log.d("moodCreateProb", (i + 1) + "enum " + automationTaskMoodButtons.get(i).deviceDPId + " " + automationTaskMoodButtons.get(i).statusString);
                            //taskMap.put(String.valueOf(automationTaskMoodButtons.get(i).deviceDPId), automationTaskMoodButtons.get(i).statusString);
                            SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                            action.setActionExecutor("dpIssue");
                            action.setEntityId(automationTaskMoodButtons.get(i).device.devId);
                            action.setEntityName(automationTaskMoodButtons.get(i).device.getName());
                            Map<String, Object> props = new HashMap<>();
                            props.put("$dp"+automationTaskMoodButtons.get(i).deviceDPId,automationTaskMoodButtons.get(i).statusString);
                            action.setExecutorProperty(props);
                            actions.add(action);
                            break;
                        }
                        case "value": {
                            Log.d("moodCreateProb", (i + 1) + "value");
                            //taskMap.put(String.valueOf(automationTaskMoodButtons.get(i).deviceDPId), automationTaskMoodButtons.get(i).value);
                            SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                            action.setActionExecutor("dpIssue");
                            action.setEntityId(automationTaskMoodButtons.get(i).device.devId);
                            action.setEntityName(automationTaskMoodButtons.get(i).device.getName());
                            Map<String, Object> props = new HashMap<>();
                            props.put("$dp"+automationTaskMoodButtons.get(i).deviceDPId,automationTaskMoodButtons.get(i).value);
                            action.setExecutorProperty(props);
                            actions.add(action);
                            break;
                        }
                    }
                }
            }
            NormalScene scene = new NormalScene();
            scene.setName(RoomManager.Room.namePrefix()+moodName);
            scene.setActions(actions);
            scene.setConditions(condS);
            ThingHomeSdk.getSceneServiceInstance().baseService().saveScene(RoomManager.Room.Home.getHomeId(), scene, new com.thingclips.smart.scene.api.IResultCallback<>() {
                        @Override
                        public void onSuccess(NormalScene result) {
                            Log.d("MoodCreation", "create Scene Success");
                            Audit.report("scenario.add", result.getName(), "scene_id", result.getId());
                            ThingHomeSdk.getSceneServiceInstance().baseService().enableAutomation(result.getId(), new com.thingclips.smart.scene.api.IResultCallback<>() {
                                @Override
                                public void onSuccess(Boolean resultx) {
                                    loading.stop();
                                    Log.d("MoodCreation", "enable Scene Success");
                                    RoomManager.MY_SCENES.add(result);
                                    App.SCENES.add(result);
                                    Mood m = new Mood(result,RoomManager.Room.Home);
                                    App.moods.add(m);
                                    RoomManager.Room.moods.add(m);
                                    m.writeMoodToFB(App.fireBaseDB.makeMoodReference(App.fireBaseDB.makeRoomMoodsReference(Moods.room),m));
                                    new MessageDialog("Scene created", "Done", act, true);
                                }

                                @Override
                                public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                                    loading.stop();
                                    Log.d("MoodCreation", errorMessage + " " + errorCode);
                                    new MessageDialog(errorMessage + " " + errorCode, "Failed", act);
                                }
                            });
                        }

                        @Override
                        public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                            loading.stop();
                            Log.d("MoodCreation", errorMessage + " " + errorCode);
                            new MessageDialog(errorMessage + " " + errorCode, "Failed", act);
                        }
                    }
            );
        });
    }

    @NonNull
    private String getLoop() {
        String loop = "";
        if (isSundaySelected) {
            loop += "1";
        }
        else {
            loop += "0";
        }
        if (isMondaySelected) {
            loop += "1";
        }
        else {
            loop += "0";
        }
        if (isTuesdaySelected) {
            loop += "1";
        }
        else {
            loop += "0";
        }
        if (isWednesdaySelected) {
            loop += "1";
        }
        else {
            loop += "0";
        }
        if (isThursdaySelected) {
            loop += "1";
        }
        else {
            loop += "0";
        }
        if (isFridaySelected) {
            loop += "1";
        }
        else {
            loop += "0";
        }
        if (isSaturdaySelected) {
            loop += "1";
        }
        else {
            loop += "0";
        }
        return loop;
    }
    void getAllDevicesConditionsList(List<DeviceBean> devices) {
        for (int i=0;i<devices.size();i++) {
            Timer t = new Timer();
            int finalI = i;
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    getDeviceConditionsList(devices.get(finalI),devicesLayout);
                }
            },i*1000L);
        }
    }
    void getDeviceConditionsList(DeviceBean deviceBean,LinearLayout scheduleLayout) {
        LinearLayout subLayout = new LinearLayout(act);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.setMargins(3,3,3,3);
        subLayout.setLayoutParams(lp);
        subLayout.setPadding(10,10,10,10);
        subLayout.setOrientation(VERTICAL);
        subLayout.setBackgroundResource(R.drawable.button_gray);
        TextView name = new TextView(act);
        name.setText(deviceBean.getName());
        name.setTextColor(getResources().getColor(R.color.ds_text,null));
        name.setGravity(Gravity.CENTER);
        subLayout.addView(name);
        ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(deviceBean.devId, new IThingResultCallback<>() {
            @SuppressLint("SetTextI18n")
            @Override
            public void onSuccess(List<TaskListBean> tasks) {
                checkinDevices.add(new CheckinDevice(deviceBean,tasks));
                for (TaskListBean t : tasks) {
                    Log.d("deviceTasks", deviceBean.getName() + " " + t.getType());
                    Button b = new Button(act);
                    b.setText(t.getName());
                    switch (t.getType()) {
                        case "value":
                            b.setOnClickListener(vv -> {
                                Dialog d = new Dialog(act);
                                d.setContentView(R.layout.value_device_layout);
                                Window w = d.getWindow();
                                if (w != null) {
                                    w.setLayout(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                                    w.setBackgroundDrawableResource(R.color.transparent);
                                }
                                TextView name = d.findViewById(R.id.textView84);
                                name.setText(t.getName());
                                SeekBar bar = d.findViewById(R.id.seekBar4);
                                TextView val = d.findViewById(R.id.textView93);
                                val.setText(String.valueOf(t.getValueSchemaBean().getMax() / 2));
                                bar.setMin(t.getValueSchemaBean().getMin());
                                bar.setMax(t.getValueSchemaBean().getMax());
                                bar.setProgress(t.getValueSchemaBean().getMax() / 2);
                                bar.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
                                    @Override
                                    public void onProgressChanged(SeekBar seekBar, int i, boolean b) {
                                        val.setText(String.valueOf(seekBar.getProgress()));
                                    }

                                    @Override
                                    public void onStartTrackingTouch(SeekBar seekBar) {

                                    }

                                    @Override
                                    public void onStopTrackingTouch(SeekBar seekBar) {

                                    }
                                });
                                final String[] operator = new String[1];
                                for (String o : t.getOperators()) {
                                    Button bbb = new Button(act);
                                    bbb.setText(o);
                                    bbb.setBackgroundResource(R.drawable.button_gray);
                                    LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                                    lp.setMargins(3, 3, 3, 3);
                                    bbb.setLayoutParams(lp);
                                    bbb.setLayoutParams(lp);
                                    //operatorsLayout.addView(bbb);
                                    bbb.setOnClickListener(vvv -> {
                                        operator[0] = o;
//                                        for (int j = 0; j < operatorsLayout.getChildCount(); j++) {
//                                            Button bu = (Button) operatorsLayout.getChildAt(j);
//                                            if (vvv == operatorsLayout.getChildAt(j)) {
//                                                bu.setBackgroundResource(R.drawable.button_blue);
//                                            } else {
//                                                bu.setBackgroundResource(R.drawable.button_gray);
//                                            }
//                                        }
                                    });
                                }
                                Button okButton = d.findViewById(R.id.button62);
                                okButton.setText("ok");
                                okButton.setOnClickListener(v -> {
//                                    if (PhysicalButton.isChecked()) {
//                                        d.dismiss();
//                                        SelectedConditionButtons.add(b);
//                                        ConditionMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
//                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
//                                        String x = b.getText().toString();
//                                        b.setText(MessageFormat.format("{0}\n{1} {2}", x, val.getText().toString(), operator[0]));
//                                        SelectedTaskButtons.remove(b);
//                                    } else {
                                        SelectedTaskButtons.add(b);
                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                        b.setTextColor(getResources().getColor(R.color.ds_text, null));
                                        TaskMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
                                        String x = b.getText().toString();
                                        b.setText(MessageFormat.format("{0}\n{1}", x, val.getText().toString()));
                                        d.dismiss();
                                    //}
                                });
                                ImageButton closeButton = d.findViewById(R.id.imageButton6);
                                closeButton.setOnClickListener(v -> d.dismiss());
                                d.create();
                                d.show();
                            });
                            break;
                        case "enum":
                            b.setOnClickListener(v -> {
                                Dialog d = new Dialog(act);
                                LinearLayout mainLayout = new LinearLayout(d.getContext());
                                mainLayout.setPadding(10, 10, 10, 10);
                                mainLayout.setBackgroundResource(R.drawable.main_buttons_on);
                                mainLayout.setOrientation(VERTICAL);
                                TextView name = new TextView(d.getContext());
                                name.setText(t.getName());
                                name.setTextColor(getResources().getColor(R.color.ds_text, null));
                                name.setGravity(Gravity.CENTER);
                                mainLayout.addView(name);
                                for (Object o : t.getTasks().keySet()) {
                                    Log.d("deviceTasks", t.getName() + " " + o.toString());
                                    Button bb = new Button(d.getContext());
                                    bb.setText(o.toString());
                                    mainLayout.addView(bb);
                                    bb.setOnClickListener(vv -> {
//                                        if (PhysicalButton.isChecked()) {
//                                            d.dismiss();
//                                            SelectedConditionButtons.add(b);
//                                            ConditionMoodButtons.add(new MoodBtn(deviceBean, t, o.toString()));
//                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
//                                            String x = b.getText().toString();
//                                            b.setText(MessageFormat.format("{0}\n{1}", x, o));
//                                            SelectedTaskButtons.remove(b);
//                                        } else {
                                            SelectedTaskButtons.add(b);
                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                            TaskMoodButtons.add(new MoodBtn(deviceBean, t, o.toString()));
                                            String x = b.getText().toString();
                                            b.setText(MessageFormat.format("{0}\n{1}", x, o));
                                            d.dismiss();
                                        //}
                                    });
                                }
                                mainLayout.setBackgroundResource(R.drawable.dialog_bg);
                                mainLayout.setPadding(48, 48, 48, 48);
                                d.setContentView(mainLayout);
                                d.create();
                                d.show();
                            });
                            break;
                        case "bool":
                            b.setOnClickListener(createButtonClickListener(act, t.getName(), b, deviceBean, t));
                            break;
                    }
                    subLayout.addView(b);
                }
                scheduleLayout.addView(subLayout);
            }

            @Override
            public void onError(String errorCode, String errorMessage) {
                new MessageDialog(errorMessage, "Error", act);
            }
        });
    }
    View.OnClickListener createButtonClickListener(Activity act,String title,Button bu,DeviceBean d,TaskListBean t) {
        return view -> createButtonStatusDialogSelector(act,title,bu,d,t);
    }
    void createButtonStatusDialogSelector(Activity act, String titleText, Button bb, DeviceBean d, TaskListBean t) {
        if (d.getCategoryCode().equals("zig_wxkg")) {
            new MessageDialog("this device should be a condition not an action","must be condition",act);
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
                String x = bb.getText().toString();
                bb.setText(MessageFormat.format("{0}\n{1}", x, "ON"));
                TaskMoodButtons.add(new MoodBtn(d,t,true));
                D.dismiss();
            });
            off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                SelectedTaskButtons.add(bb);
                bb.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                String x = bb.getText().toString();
                bb.setText(MessageFormat.format("{0}\n{1}", x, "OFF"));
                TaskMoodButtons.add(new MoodBtn(d,t,false));
                D.dismiss();
            });
            D.show();
        }
    }


    // automation functions
    void createButtonStatusDialogSelectorAutomation(Activity act, String titleText, Button bb, DeviceBean d, TaskListBean t) {
        if (d.getCategoryCode().equals("zig_wxkg")) {
            new MessageDialog("this device should be a condition not an action","must be condition",act);
        }
        else {
            Dialog D = new Dialog(act);
            D.setContentView(R.layout.mood_button_status);
            TextView title = D.findViewById(R.id.textView69);
            RadioButton on = D.findViewById(R.id.radioButton);
            RadioButton off = D.findViewById(R.id.radioButton2);
            title.setText(titleText);
            on.setOnCheckedChangeListener((buttonView, isChecked) -> {
                automationSelectedTaskButtons.add(bb);
                bb.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                String x = bb.getText().toString();
                bb.setText(MessageFormat.format("{0}\n{1}", x, "ON"));
                automationTaskMoodButtons.add(new MoodBtn(d,t,true));
                D.dismiss();
            });
            off.setOnCheckedChangeListener((buttonView, isChecked) -> {
                automationSelectedTaskButtons.add(bb);
                bb.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                String x = bb.getText().toString();
                bb.setText(MessageFormat.format("{0}\n{1}", x, "OFF"));
                automationTaskMoodButtons.add(new MoodBtn(d,t,false));
                D.dismiss();
            });
            D.show();
        }
    }
    void createPhysicalButtonStatusDialogSelector(Activity act, String titleText, Button bb, DeviceBean d,TaskListBean t) {
        Dialog D = new Dialog(act);
        D.setContentView(R.layout.mood_button_status);
        TextView title = D.findViewById(R.id.textView69);
        RadioButton on = D.findViewById(R.id.radioButton);
        RadioButton off = D.findViewById(R.id.radioButton2);
        title.setText(titleText);
        on.setOnCheckedChangeListener((buttonView, isChecked) -> {
            automationSelectedConditionButtons.add(bb);
            automationConditionMoodButtons.add(new MoodBtn(d,t,true));
            bb.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
            String x = bb.getText().toString();
            bb.setText(MessageFormat.format("{0}\n{1}", x, "ON"));
            automationSelectedTaskButtons.remove(bb);
            D.dismiss();
        });
        off.setOnCheckedChangeListener((buttonView, isChecked) -> {
            automationSelectedConditionButtons.add(bb);
            automationConditionMoodButtons.add(new MoodBtn(d,t,false));
            bb.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
            String x = bb.getText().toString();
            bb.setText(MessageFormat.format("{0}\n{1}", x, "OFF"));
            automationSelectedTaskButtons.remove(bb);
            D.dismiss();
        });
        D.show();
    }
    View.OnClickListener createButtonClickListenerAutomation(Activity act,String title,Button bu,DeviceBean d,TaskListBean t) {
        return view -> {
            if (PhysicalButton.isChecked()) {
                if (automationSelectedConditionButtons.contains(bu)) {
                    automationSelectedConditionButtons.remove(bu);
                    bu.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< automationConditionMoodButtons.size(); i++) {
                        if (automationConditionMoodButtons.get(i).device == d && automationConditionMoodButtons.get(i).deviceDPId == t.getId()) {
                            automationConditionMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    createPhysicalButtonStatusDialogSelector(act,title,bu,d,t);
                }
            }
            else {
                createButtonStatusDialogSelectorAutomation(act,title,bu,d,t);
            }
        };
    }
    void setMoods() {
        RecyclerView scenesRecycler = findViewById(R.id.scenes_recycler);
        GridLayoutManager manager = new GridLayoutManager(act,8);
        scenesRecycler.setLayoutManager(manager);
        MoodsTaskAdapter adapter = new MoodsTaskAdapter(RoomManager.MY_SCENES,scenesSelectListener);
        scenesRecycler.setAdapter(adapter);
    }
    void getDeviceConditionsListAutomation(CheckinDevice checkinDevice,LinearLayout mainLayout) {
        LinearLayout subLayout = new LinearLayout(act);
        LinearLayout.LayoutParams lp0 = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp0.setMargins(3,3,3,3);
        subLayout.setLayoutParams(lp0);
        subLayout.setPadding(10,10,10,10);
        subLayout.setOrientation(VERTICAL);
        subLayout.setBackgroundResource(R.drawable.button_blue);
        TextView name0 = new TextView(act);
        name0.setText(checkinDevice.device.getName());
        name0.setTextColor(getResources().getColor(R.color.ds_text,null));
        name0.setGravity(Gravity.CENTER);
        subLayout.addView(name0);
        for (TaskListBean t : checkinDevice.deviceTasks) {
            Button b = new Button(act);
            b.setText(t.getName());
            switch (t.getType()) {
                case "value":
                    b.setOnClickListener(vv -> {
                        Dialog d = new Dialog(act);
                        d.setContentView(R.layout.value_device_layout);
                        Window w = d.getWindow();
                        if (w != null) {
                            w.setLayout(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                            w.setBackgroundDrawableResource(R.color.transparent);
                        }
                        TextView name = d.findViewById(R.id.textView84);
                        name.setText(t.getName());
                        SeekBar bar = d.findViewById(R.id.seekBar4);
                        TextView val = d.findViewById(R.id.textView93);
                        val.setText(String.valueOf(t.getValueSchemaBean().getMax() / 2));
                        bar.setMin(t.getValueSchemaBean().getMin());
                        bar.setMax(t.getValueSchemaBean().getMax());
                        bar.setProgress(t.getValueSchemaBean().getMax() / 2);
                        bar.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
                            @Override
                            public void onProgressChanged(SeekBar seekBar, int i, boolean b) {
                                val.setText(String.valueOf(seekBar.getProgress()));
                            }

                            @Override
                            public void onStartTrackingTouch(SeekBar seekBar) {

                            }

                            @Override
                            public void onStopTrackingTouch(SeekBar seekBar) {

                            }
                        });
                        LinearLayout operatorsLayout = d.findViewById(R.id.operators_layout);
                        if (PhysicalButton.isChecked()) {
                            operatorsLayout.setVisibility(View.VISIBLE);
                        } else {
                            operatorsLayout.setVisibility(View.GONE);
                        }
                        operatorsLayout.setGravity(Gravity.CENTER);
                        final String[] operator = new String[1];
                        for (String o : t.getOperators()) {
                            Button bbb = new Button(act);
                            bbb.setText(o);
                            bbb.setBackgroundResource(R.drawable.button_gray);
                            LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
                            lp.setMargins(3, 3, 3, 3);
                            bbb.setLayoutParams(lp);
                            bbb.setLayoutParams(lp);
                            operatorsLayout.addView(bbb);
                            bbb.setOnClickListener(vvv -> {
                                operator[0] = o;
                                for (int j = 0; j < operatorsLayout.getChildCount(); j++) {
                                    Button bu = (Button) operatorsLayout.getChildAt(j);
                                    if (vvv == operatorsLayout.getChildAt(j)) {
                                        bu.setBackgroundResource(R.drawable.button_blue);
                                    } else {
                                        bu.setBackgroundResource(R.drawable.button_gray);
                                    }
                                }
                            });
                        }
                        Button okButton = d.findViewById(R.id.button62);
                        okButton.setText(getResources().getString(R.string.ok));
                        okButton.setOnClickListener(v -> {
                            if (PhysicalButton.isChecked()) {
                                d.dismiss();
                                automationSelectedConditionButtons.add(b);
                                automationConditionMoodButtons.add(new MoodBtn(checkinDevice.device, t, bar.getProgress(), operator[0]));
                                b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                String x = b.getText().toString();
                                b.setText(MessageFormat.format("{0}\n{1} {2}", x, val.getText().toString(), operator[0]));
                                automationSelectedTaskButtons.remove(b);
                            } else {
                                automationSelectedTaskButtons.add(b);
                                b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                automationTaskMoodButtons.add(new MoodBtn(checkinDevice.device, t, bar.getProgress(), operator[0]));
                                String x = b.getText().toString();
                                b.setText(MessageFormat.format("{0}\n{1}", x, val.getText().toString()));
                                d.dismiss();
                            }
                        });
                        ImageButton closeButton = d.findViewById(R.id.imageButton6);
                        closeButton.setOnClickListener(v -> d.dismiss());
                        d.create();
                        d.show();
                    });
                    break;
                case "enum":
                    b.setOnClickListener(v -> {
                        Dialog d = new Dialog(act);
                        LinearLayout mainLayout0 = new LinearLayout(d.getContext());
                        mainLayout0.setPadding(10, 10, 10, 10);
                        mainLayout0.setBackgroundResource(R.drawable.main_buttons_on);
                        mainLayout0.setOrientation(VERTICAL);
                        TextView name = new TextView(d.getContext());
                        name.setText(t.getName());
                        name.setTextColor(getResources().getColor(R.color.ds_text, null));
                        name.setGravity(Gravity.CENTER);
                        mainLayout0.addView(name);
                        for (Object o : t.getTasks().keySet()) {
                            Log.d("deviceTasks", t.getName() + " " + o.toString());
                            Button bb = new Button(d.getContext());
                            bb.setText(o.toString());
                            mainLayout0.addView(bb);
                            bb.setOnClickListener(vv -> {
                                if (PhysicalButton.isChecked()) {
                                    d.dismiss();
                                    automationSelectedConditionButtons.add(b);
                                    automationConditionMoodButtons.add(new MoodBtn(checkinDevice.device, t, o.toString()));
                                    b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                    String x = b.getText().toString();
                                    b.setText(MessageFormat.format("{0}\n{1}", x, o));
                                    automationSelectedTaskButtons.remove(b);
                                } else {
                                    automationSelectedTaskButtons.add(b);
                                    b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                    automationTaskMoodButtons.add(new MoodBtn(checkinDevice.device, t, o.toString()));
                                    String x = b.getText().toString();
                                    b.setText(MessageFormat.format("{0}\n{1}", x, o));
                                    d.dismiss();
                                }
                            });
                        }
                        mainLayout0.setBackgroundResource(R.drawable.dialog_bg);
                        mainLayout0.setPadding(48, 48, 48, 48);
                        d.setContentView(mainLayout0);
                        d.create();
                        d.show();
                    });
                    break;
                case "bool":
                    b.setOnClickListener(createButtonClickListenerAutomation(act, t.getName(), b, checkinDevice.device, t));
                    break;
            }
            subLayout.addView(b);
        }
        mainLayout.addView(subLayout);
//        ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(checkinDevice.device.devId, new IThingResultCallback<>() {
//            @SuppressLint("SetTextI18n")
//            @Override
//            public void onSuccess(List<TaskListBean> result) {
//                for (TaskListBean t : result) {
//                    Log.d("deviceTasks", deviceBean.name + " " + t.getType());
//                    Button b = new Button(act);
//                    b.setText(t.getName());
//                    switch (t.getType()) {
//                        case "value":
//                            b.setOnClickListener(vv -> {
//                                Dialog d = new Dialog(act);
//                                d.setContentView(R.layout.value_device_layout);
//                                Window w = d.getWindow();
//                                if (w != null) {
//                                    w.setLayout(ViewGroup.LayoutParams.MATCH_PARENT, ViewGroup.LayoutParams.WRAP_CONTENT);
//                                    w.setBackgroundDrawableResource(R.color.transparent);
//                                }
//                                TextView name = d.findViewById(R.id.textView84);
//                                name.setText(t.getName());
//                                SeekBar bar = d.findViewById(R.id.seekBar4);
//                                TextView val = d.findViewById(R.id.textView93);
//                                val.setText(String.valueOf(t.getValueSchemaBean().getMax() / 2));
//                                bar.setMin(t.getValueSchemaBean().getMin());
//                                bar.setMax(t.getValueSchemaBean().getMax());
//                                bar.setProgress(t.getValueSchemaBean().getMax() / 2);
//                                bar.setOnSeekBarChangeListener(new SeekBar.OnSeekBarChangeListener() {
//                                    @Override
//                                    public void onProgressChanged(SeekBar seekBar, int i, boolean b) {
//                                        val.setText(String.valueOf(seekBar.getProgress()));
//                                    }
//
//                                    @Override
//                                    public void onStartTrackingTouch(SeekBar seekBar) {
//
//                                    }
//
//                                    @Override
//                                    public void onStopTrackingTouch(SeekBar seekBar) {
//
//                                    }
//                                });
//                                LinearLayout operatorsLayout = d.findViewById(R.id.operators_layout);
//                                if (PhysicalButton.isChecked()) {
//                                    operatorsLayout.setVisibility(View.VISIBLE);
//                                } else {
//                                    operatorsLayout.setVisibility(View.GONE);
//                                }
//                                operatorsLayout.setGravity(Gravity.CENTER);
//                                final String[] operator = new String[1];
//                                for (String o : t.getOperators()) {
//                                    Button bbb = new Button(act);
//                                    bbb.setText(o);
//                                    bbb.setBackgroundResource(R.drawable.button_gray);
//                                    LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
//                                    lp.setMargins(3, 3, 3, 3);
//                                    bbb.setLayoutParams(lp);
//                                    bbb.setLayoutParams(lp);
//                                    operatorsLayout.addView(bbb);
//                                    bbb.setOnClickListener(vvv -> {
//                                        operator[0] = o;
//                                        for (int j = 0; j < operatorsLayout.getChildCount(); j++) {
//                                            Button bu = (Button) operatorsLayout.getChildAt(j);
//                                            if (vvv == operatorsLayout.getChildAt(j)) {
//                                                bu.setBackgroundResource(R.drawable.button_blue);
//                                            } else {
//                                                bu.setBackgroundResource(R.drawable.button_gray);
//                                            }
//                                        }
//                                    });
//                                }
//                                Button okButton = d.findViewById(R.id.button62);
//                                okButton.setText("ok");
//                                okButton.setOnClickListener(v -> {
//                                    if (PhysicalButton.isChecked()) {
//                                        d.dismiss();
//                                        automationSelectedConditionButtons.add(b);
//                                        automationConditionMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
//                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
//                                        String x = b.getText().toString();
//                                        b.setText(MessageFormat.format("{0}\n{1} {2}", x, val.getText().toString(), operator[0]));
//                                        automationSelectedTaskButtons.remove(b);
//                                    } else {
//                                        automationSelectedTaskButtons.add(b);
//                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
//                                        automationTaskMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
//                                        String x = b.getText().toString();
//                                        b.setText(MessageFormat.format("{0}\n{1}", x, val.getText().toString()));
//                                        d.dismiss();
//                                    }
//                                });
//                                ImageButton closeButton = d.findViewById(R.id.imageButton6);
//                                closeButton.setOnClickListener(v -> {
//                                    d.dismiss();
//                                });
//                                d.create();
//                                d.show();
//                            });
//                            break;
//                        case "enum":
//                            b.setOnClickListener(v -> {
//                                Dialog d = new Dialog(act);
//                                LinearLayout mainLayout = new LinearLayout(d.getContext());
//                                mainLayout.setPadding(10, 10, 10, 10);
//                                mainLayout.setBackgroundResource(R.drawable.main_buttons_on);
//                                mainLayout.setOrientation(VERTICAL);
//                                TextView name = new TextView(d.getContext());
//                                name.setText(t.getName());
//                                name.setTextColor(getResources().getColor(R.color.ds_text, null));
//                                name.setGravity(Gravity.CENTER);
//                                mainLayout.addView(name);
//                                for (Object o : t.getTasks().keySet()) {
//                                    Log.d("deviceTasks", t.getName() + " " + o.toString());
//                                    Button bb = new Button(d.getContext());
//                                    bb.setText(o.toString());
//                                    mainLayout.addView(bb);
//                                    bb.setOnClickListener(vv -> {
//                                        if (PhysicalButton.isChecked()) {
//                                            d.dismiss();
//                                            automationSelectedConditionButtons.add(b);
//                                            automationConditionMoodButtons.add(new MoodBtn(deviceBean, t, o.toString()));
//                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
//                                            String x = b.getText().toString();
//                                            b.setText(MessageFormat.format("{0}\n{1}", x, o));
//                                            automationSelectedTaskButtons.remove(b);
//                                        } else {
//                                            automationSelectedTaskButtons.add(b);
//                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
//                                            automationTaskMoodButtons.add(new MoodBtn(deviceBean, t, o.toString()));
//                                            String x = b.getText().toString();
//                                            b.setText(MessageFormat.format("{0}\n{1}", x, o));
//                                            d.dismiss();
//                                        }
//                                    });
//                                }
//                                d.setContentView(mainLayout);
//                                d.create();
//                                d.show();
//                            });
//                            break;
//                        case "bool":
//                            b.setOnClickListener(createButtonClickListenerAutomation(act, t.getName(), b, deviceBean, t));
//                            break;
//                    }
//                    subLayout.addView(b);
//                }
//                mainLayout.addView(subLayout);
//            }
//
//            @Override
//            public void onError(String errorCode, String errorMessage) {
//                new MessageDialog(errorMessage, "Error", act);
//            }
//        });
    }
    void getAllDevicesConditionsListAutomation(List<CheckinDevice> devices) {
        if (devicesLayout1.getChildCount() != devices.size()) {
            devicesLayout1.removeAllViews();
            for (int i=0;i<devices.size();i++) {
                getDeviceConditionsListAutomation(devices.get(i),devicesLayout1);
            }
        }

    }
//    void setMoodName() {
//        Log.d("moodName",Moods.otherMoods.size()+" ");
//        if (getIntent().getExtras() != null) {
//            String name = getIntent().getExtras().getString("ModeName");
//            if (name != null) {
//                moodName = name;
//            }
//        }
//        else {
//            if (Moods.otherMoods.isEmpty()) {
//                moodName = "Other1 Mood";
//            }
//            else  {
//                for (int i=0;i<100;i++) {
//                    String m = "Other"+(i+1)+" Mood";
//                    if (!searchMoodNameInMoodsList(Moods.otherMoods, m)) {
//                        moodName = m;
//                        break;
//                    }
//                }
//            }
//        }
//        Log.d("moodName",moodName);
//    }
//    boolean searchMoodNameInMoodsList(List<Mood> moods,String name) {
//        for (Mood s :moods) {
//            Log.d("moodName",s.getName()+" "+name);
//            if (s.getName().contains(name)) {
//                return true;
//            }
//        }
//        return false;
//    }

}