package com.ratco.checkin.Activities;

import com.ratco.checkin.Classes.Audit;
import static android.widget.LinearLayout.VERTICAL;

import android.annotation.SuppressLint;
import android.app.Activity;
import android.app.Dialog;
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
import android.widget.Switch;
import android.widget.TextView;
import androidx.annotation.Nullable;
import androidx.appcompat.widget.SwitchCompat;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import com.ratco.checkin.Adapters.MoodsTaskAdapter;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.MoodBtn;
import com.ratco.checkin.Classes.Moods_Constants;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.home.sdk.bean.scene.dev.TaskListBean;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import com.thingclips.smart.sdk.bean.DeviceBean;
import com.ratco.checkin.R;
import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Timer;
import java.util.TimerTask;

public class MakeMood extends Activity {

    Activity act ;
    String modeName ;
    Button AddDelay;
    List<Button> SelectedConditionButtons,SelectedTaskButtons;
    List<MoodBtn> ConditionMoodButtons,TaskMoodButtons;
    Switch PhysicalButton;
    Spinner Seconds,Minutes;
    TextView DelayCaption;
    LinearLayout delayLayout,addedDelayLayout, devicesLayout1,devicesLayout2;
    int powerId;
    RadioButton OR , AND;
    int Selected_MATCH_TYPE = SceneBean.MATCH_TYPE_OR ;
    List<DeviceBean> devices;
    View.OnClickListener scenesSelectListener;


    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_make_mood);
        setMoodName();
        setActivity();
        setActivityActions();
        setMoods();
        devices = Room.getRoomDevices(RoomManager.Room);
        getAllDevicesConditionsList(devices);
    }

    void setActivity() {
        act = this ;
        TextView ModeName = findViewById(R.id.textView68);
        ModeName.setText(modeName);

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
        SelectedConditionButtons = new ArrayList<>();
        ConditionMoodButtons = new ArrayList<>();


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
    }

    void setActivityActions() {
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
    }

    public void createMod(View view) {
        if (TaskMoodButtons.isEmpty()) {
            new MessageDialog("please select buttons first","No Buttons",act);
            return ;
        }
        WaitDialog loading = new WaitDialog(act);
        List<SceneCondition> condS = null;
        List<SceneAction> actions = new ArrayList<>();
        Log.d("moodCreateProb" , TaskMoodButtons.size()+" "+ConditionMoodButtons.size());
        if (!ConditionMoodButtons.isEmpty()) {
            condS = new ArrayList<>();
            for (int i=0;i<ConditionMoodButtons.size();i++) {
                switch (ConditionMoodButtons.get(i).task.getType()) {
                    case "bool": {
                        //BoolRule rule = BoolRule.newInstance("dp" + ConditionMoodButtons.get(i).deviceDPId, ConditionMoodButtons.get(i).status);
                        SceneCondition cond = new SceneCondition();//SceneCondition.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).deviceDPId), rule);
                        cond.setEntityType(Moods_Constants.device.id);
                        cond.setEntityId(ConditionMoodButtons.get(i).device.devId);
                        List<Object> objs = new ArrayList<>();
                        objs.add("[[\"$dp\""+ConditionMoodButtons.get(i).deviceDPId+",\"==\","+ConditionMoodButtons.get(i).status+"]]");
                        cond.setExpr(objs);
                        condS.add(cond);
                        break;
                    }
                    case "enum": {
                        //EnumRule rr = EnumRule.newInstance("dp" + ConditionMoodButtons.get(i).deviceDPId, ConditionMoodButtons.get(i).statusString);
                        SceneCondition cond = new SceneCondition();//.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).deviceDPId), rr);
                        cond.setEntityType(Moods_Constants.device.id);
                        cond.setEntityId(ConditionMoodButtons.get(i).device.devId);
                        List<Object> objs = new ArrayList<>();
                        objs.add("[[\"$dp\""+ConditionMoodButtons.get(i).deviceDPId+",\"==\","+ConditionMoodButtons.get(i).statusString+"]]");
                        cond.setExpr(objs);
                        condS.add(cond);
                        break;
                    }
                    case "value": {
                        //ValueRule rr = ValueRule.newInstance("dp" + ConditionMoodButtons.get(i).task.getDpId(), ConditionMoodButtons.get(i).operator, ConditionMoodButtons.get(i).value);
                        SceneCondition cond = new SceneCondition();//.createDevCondition(ConditionMoodButtons.get(i).device, String.valueOf(ConditionMoodButtons.get(i).task.getDpId()), rr);
                        cond.setEntityType(Moods_Constants.device.id);
                        cond.setEntityId(ConditionMoodButtons.get(i).device.devId);
                        List<Object> objs = new ArrayList<>();
                        objs.add("[[\"$dp\""+ConditionMoodButtons.get(i).deviceDPId+",\"==\","+ConditionMoodButtons.get(i).value+"]]");
                        cond.setExpr(objs);
                        condS.add(cond);
                        break;
                    }
                }
            }
        }
        for (int i = 0; i< TaskMoodButtons.size(); i++) {
            HashMap<String, Object> taskMap = new HashMap<>();
            if (TaskMoodButtons.get(i).delay) {
                Log.d("moodCreateProb" , (i+1)+"delay");
                SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDelayTask(TaskMoodButtons.get(i).minutes,TaskMoodButtons.get(i).seconds);
                action.setEntityId("delay");
                action.setActionExecutor("delay");
                Map<String, Object> delayProps = new HashMap<>();
                delayProps.put("minutes", TaskMoodButtons.get(i).minutes);
                delayProps.put("seconds", TaskMoodButtons.get(i).seconds);
                action.setExecutorProperty(delayProps);
                actions.add(action);
            }
            else if (TaskMoodButtons.get(i).scene != null) {
                Log.d("moodCreateProb" , (i+1)+"scene");
                SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createSceneTask(TaskMoodButtons.get(i).scene);
                action.setEntityId(TaskMoodButtons.get(i).scene.getId());
                action.setExecutorProperty(null);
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
                        SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                        action.setActionExecutor("dpIssue");
                        action.setEntityId(TaskMoodButtons.get(i).device.devId);
                        action.setEntityName(TaskMoodButtons.get(i).device.getName());
                        Map<String, Object> props = new HashMap<>();
                        props.put("$dp"+TaskMoodButtons.get(i).deviceDPId,TaskMoodButtons.get(i).status);
                        action.setExecutorProperty(props);
                        actions.add(action);
                        break;
                    }
                    case "enum": {
                        Log.d("moodCreateProb", (i + 1) + "enum " + TaskMoodButtons.get(i).deviceDPId + " " + TaskMoodButtons.get(i).statusString);
                        taskMap.put(String.valueOf(TaskMoodButtons.get(i).deviceDPId), TaskMoodButtons.get(i).statusString);
                        SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                        action.setActionExecutor("dpIssue");
                        action.setEntityId(TaskMoodButtons.get(i).device.devId);
                        action.setEntityName(TaskMoodButtons.get(i).device.getName());
                        Map<String, Object> props = new HashMap<>();
                        props.put("$dp"+TaskMoodButtons.get(i).deviceDPId,TaskMoodButtons.get(i).statusString);
                        action.setExecutorProperty(props);
                        actions.add(action);
                        break;
                    }
                    case "value": {
                        Log.d("moodCreateProb", (i + 1) + "value");
                        taskMap.put(String.valueOf(TaskMoodButtons.get(i).deviceDPId), TaskMoodButtons.get(i).value);
                        SceneAction action = new SceneAction();//ThingHomeSdk.getSceneManagerInstance().createDpTask(TaskMoodButtons.get(i).device.devId, taskMap);
                        action.setActionExecutor("dpIssue");
                        action.setEntityId(TaskMoodButtons.get(i).device.devId);
                        action.setEntityName(TaskMoodButtons.get(i).device.getName());
                        Map<String, Object> props = new HashMap<>();
                        props.put("$dp"+TaskMoodButtons.get(i).deviceDPId,TaskMoodButtons.get(i).value);
                        action.setExecutorProperty(props);
                        actions.add(action);
                        break;
                    }
                }
            }
        }
        NormalScene scene = new NormalScene();
        scene.setName(RoomManager.Room.namePrefix()+modeName);
        scene.setActions(actions);
        scene.setConditions(condS);
        ThingHomeSdk.getSceneServiceInstance().baseService().saveScene(RoomManager.Room.Home.getHomeId(), scene, new com.thingclips.smart.scene.api.IResultCallback<NormalScene>() {
                    @Override
                    public void onSuccess(NormalScene result) {
                        Log.d("MoodCreation", "create Scene Success");
                        Audit.report("scenario.add", result.getName(), "scene_id", result.getId());
                        Moods.MoodsScenes.add(new Mood(result,RoomManager.Room.Home));
                        ThingHomeSdk.getSceneServiceInstance().baseService().enableAutomation(result.getId(), new com.thingclips.smart.scene.api.IResultCallback<Boolean>() {
                            @Override
                            public void onSuccess(Boolean resultx) {
                                loading.stop();
                                Log.d("MoodCreation", "enable Scene Success");
                                RoomManager.MY_SCENES.add(result);
                                App.SCENES.add(result);
                                Mood m = new Mood(result,RoomManager.Room.Home);
                                App.moods.add(m);
                                RoomManager.Room.moods.add(m);
                                new MessageDialog("Scene created","Done",act,true);
                            }

                            @Override
                            public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                                loading.stop();
                                Log.d("MoodCreation", errorMessage + " " + errorCode);
                                new MessageDialog(errorMessage + " " + errorCode,"Failed",act);
                            }
                        });
                    }

                    @Override
                    public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                        loading.stop();
                        Log.d("MoodCreation", errorMessage + " " + errorCode);
                        new MessageDialog(errorMessage + " " + errorCode,"Failed",act);
                    }
                }
        );
//        ThingHomeSdk.getSceneManagerInstance().createScene(
//                RoomManager.Room.Home.getHomeId(),
//                RoomManager.Room.RoomNumber+modeName,
//                false,
//                RoomManager.IMAGES.get(0),
//                condS,
//                tasks,
//                null,
//                Selected_MATCH_TYPE,
//                new IThingResultCallback<SceneBean>() {
//                    @Override
//                    public void onSuccess(SceneBean sceneBean) {
//                        Log.d("MoodCreation", "create Scene Success");
//                        Moods.MoodsScenes.add(new Mood(sceneBean));
//                        ThingHomeSdk.newSceneInstance(sceneBean.getId()).enableScene(sceneBean.getId(), new IResultCallback() {
//                            @Override
//                            public void onSuccess() {
//                                loading.stop();
//                                Log.d("MoodCreation", "enable Scene Success");
//                                RoomManager.MY_SCENES.add(sceneBean);
//                                App.SCENES.add(sceneBean);
//                                new MessageDialog("Scene created","Done",act,true);
//                            }
//                            @Override
//                            public void onError(String errorCode, String errorMessage) {
//                                loading.stop();
//                                Log.d("MoodCreation", errorMessage + " " + errorCode);
//                                new MessageDialog(errorMessage + " " + errorCode,"Failed",act);
//                            }
//                        });
//                    }
//                    @Override
//                    public void onError(String errorCode, String errorMessage) {
//                        loading.stop();
//                        Log.d("MoodCreation", errorMessage + " " + errorCode);
//                        new MessageDialog(errorMessage + " " + errorCode,"Failed",act);
//                    }
//                });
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
    void createPhysicalButtonStatusDialogSelector(Activity act, String titleText, Button bb, DeviceBean d,TaskListBean t) {
        Dialog D = new Dialog(act);
        D.setContentView(R.layout.mood_button_status);
        TextView title = D.findViewById(R.id.textView69);
        RadioButton on = D.findViewById(R.id.radioButton);
        RadioButton off = D.findViewById(R.id.radioButton2);
        title.setText(titleText);
        on.setOnCheckedChangeListener((buttonView, isChecked) -> {
            SelectedConditionButtons.add(bb);
            ConditionMoodButtons.add(new MoodBtn(d,t,true));
            bb.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
            String x = bb.getText().toString();
            bb.setText(MessageFormat.format("{0}\n{1}", x, "ON"));
            SelectedTaskButtons.remove(bb);
            D.dismiss();
        });
        off.setOnCheckedChangeListener((buttonView, isChecked) -> {
            SelectedConditionButtons.add(bb);
            ConditionMoodButtons.add(new MoodBtn(d,t,false));
            bb.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
            String x = bb.getText().toString();
            bb.setText(MessageFormat.format("{0}\n{1}", x, "OFF"));
            SelectedTaskButtons.remove(bb);
            D.dismiss();
        });
        D.show();
    }
    View.OnClickListener createButtonClickListener(Activity act,String title,Button bu,DeviceBean d,TaskListBean t) {
        return view -> {
            if (PhysicalButton.isChecked()) {
                if (SelectedConditionButtons.contains(bu)) {
                    SelectedConditionButtons.remove(bu);
                    bu.setBackgroundResource(R.drawable.btn_bg_selector);
                    for (int i = 0; i< ConditionMoodButtons.size(); i++) {
                        if (ConditionMoodButtons.get(i).device == d && ConditionMoodButtons.get(i).deviceDPId == t.getId()) {
                            ConditionMoodButtons.remove(i);
                            break;
                        }
                    }
                }
                else {
                    createPhysicalButtonStatusDialogSelector(act,title,bu,d,t);
                }
            }
            else {
                createButtonStatusDialogSelector(act,title,bu,d,t);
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
    void getDeviceConditionsList(DeviceBean deviceBean,LinearLayout mainLayout) {
        LinearLayout subLayout = new LinearLayout(act);
        LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
        lp.setMargins(3,3,3,3);
        subLayout.setLayoutParams(lp);
        subLayout.setPadding(10,10,10,10);
        subLayout.setOrientation(VERTICAL);
        subLayout.setBackgroundResource(R.drawable.main_buttons_on);
        TextView name = new TextView(act);
        name.setText(deviceBean.getName());
        name.setTextColor(getResources().getColor(R.color.ds_text,null));
        name.setGravity(Gravity.CENTER);
        subLayout.addView(name);
        ThingHomeSdk.getSceneManagerInstance().getDeviceConditionOperationList(deviceBean.devId, new IThingResultCallback<>() {
            @SuppressLint("SetTextI18n")
            @Override
            public void onSuccess(List<TaskListBean> result) {
                for (TaskListBean t : result) {
                    Log.d("deviceTasks", deviceBean.name + " " + t.getType());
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
                                okButton.setText("ok");
                                okButton.setOnClickListener(v -> {
                                    if (PhysicalButton.isChecked()) {
                                        d.dismiss();
                                        SelectedConditionButtons.add(b);
                                        ConditionMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                        String x = b.getText().toString();
                                        b.setText(MessageFormat.format("{0}\n{1} {2}", x, val.getText().toString(), operator[0]));
                                        SelectedTaskButtons.remove(b);
                                    } else {
                                        SelectedTaskButtons.add(b);
                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                        TaskMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
                                        String x = b.getText().toString();
                                        b.setText(MessageFormat.format("{0}\n{1}", x, val.getText().toString()));
                                        d.dismiss();
                                    }
                                });
                                ImageButton closeButton = d.findViewById(R.id.imageButton6);
                                closeButton.setOnClickListener(v -> {
                                    d.dismiss();
                                });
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
                                        if (PhysicalButton.isChecked()) {
                                            d.dismiss();
                                            SelectedConditionButtons.add(b);
                                            ConditionMoodButtons.add(new MoodBtn(deviceBean, t, o.toString()));
                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
                                            String x = b.getText().toString();
                                            b.setText(MessageFormat.format("{0}\n{1}", x, o));
                                            SelectedTaskButtons.remove(b);
                                        } else {
                                            SelectedTaskButtons.add(b);
                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
                                            TaskMoodButtons.add(new MoodBtn(deviceBean, t, o.toString()));
                                            String x = b.getText().toString();
                                            b.setText(MessageFormat.format("{0}\n{1}", x, o));
                                            d.dismiss();
                                        }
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
                mainLayout.addView(subLayout);
            }

            @Override
            public void onError(String errorCode, String errorMessage) {
                new MessageDialog(errorMessage, "Error", act);
            }
        });
//        TuyaHomeSdk.getSceneManagerInstance().getDeviceTaskOperationList(deviceBean.devId, new ITuyaResultCallback<List<TaskListBean>>() {
//            @SuppressLint("SetTextI18n")
//            @Override
//            public void onSuccess(List<TaskListBean> result) {
//                for (TaskListBean t :result) {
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
//                                val.setText(String.valueOf((t.getValueSchemaBean().getMax()+t.getValueSchemaBean().getMin())/2));
//                                if (Build.VERSION.SDK_INT >= Build.VERSION_CODES.O) {
//                                    bar.setMin(t.getValueSchemaBean().getMin());
//                                }
//                                bar.setMax(t.getValueSchemaBean().getMax());
//                                bar.setProgress((t.getValueSchemaBean().getMax()+t.getValueSchemaBean().getMin())/2);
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
//                                Log.d("deviceTasks","operators "+t.getOperators());
//                                operatorsLayout.setGravity(Gravity.CENTER);
//                                final String[] operator = {"=="};
////                                for (String o : t.getOperators()) {
////                                    Button bbb = new Button(act);
////                                    bbb.setText(o);
////                                    bbb.setBackgroundResource(R.drawable.button_gray);
////                                    LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(ViewGroup.LayoutParams.WRAP_CONTENT, ViewGroup.LayoutParams.WRAP_CONTENT);
////                                    lp.setMargins(3,3,3,3);
////                                    bbb.setLayoutParams(lp);
////                                    bbb.setLayoutParams(lp);
////                                    operatorsLayout.addView(bbb);
////                                    bbb.setOnClickListener(vvv->{
////                                        operator[0] = o;
////                                        for (int j=0;j< operatorsLayout.getChildCount();j++) {
////                                            Button bu = (Button) operatorsLayout.getChildAt(j);
////                                            if (vvv == operatorsLayout.getChildAt(j)) {
////                                                bu.setBackgroundResource(R.drawable.button_blue);
////                                            }
////                                            else {
////                                                bu.setBackgroundResource(R.drawable.button_gray);
////                                            }
////                                        }
////                                    });
////                                }
//                                Log.d("deviceTasks","physical "+PhysicalButton.isChecked());
//                                if (PhysicalButton.isChecked()) {
//                                    operatorsLayout.setVisibility(View.VISIBLE);
//                                }
//                                else {
//                                    operatorsLayout.setVisibility(View.GONE);
//                                }
//
//                                Button okButton = d.findViewById(R.id.button62);
//                                okButton.setText("ok");
//                                okButton.setOnClickListener(v -> {
//                                    if (PhysicalButton.isChecked()) {
//                                        d.dismiss();
//                                        SelectedConditionButtons.add(b);
//                                        ConditionMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
//                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
//                                        String x = b.getText().toString();
//                                        b.setText(MessageFormat.format("{0}\n{1} {2}", x, val.getText().toString(), operator[0]));
//                                        SelectedTaskButtons.remove(b);
//                                    } else {
//                                        SelectedTaskButtons.add(b);
//                                        b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
//                                        TaskMoodButtons.add(new MoodBtn(deviceBean, t, bar.getProgress(), operator[0]));
//                                        String x = b.getText().toString();
//                                        b.setText(MessageFormat.format("{0}\n{1}", x, val.getText().toString()));
//                                        d.dismiss();
//                                    }
//                                });
//                                ImageButton closeButton = d.findViewById(R.id.imageButton6);
//                                closeButton.setOnClickListener(v->{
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
//                                            SelectedConditionButtons.add(b);
//                                            ConditionMoodButtons.add(new MoodBtn(deviceBean, t, o.toString()));
//                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected0);
//                                            String x = b.getText().toString();
//                                            b.setText(MessageFormat.format("{0}\n{1}", x, o));
//                                            SelectedTaskButtons.remove(b);
//                                        } else {
//                                            SelectedTaskButtons.add(b);
//                                            b.setBackgroundResource(R.drawable.btn_bg_normal_selected);
//                                            TaskMoodButtons.add(new MoodBtn(deviceBean,t, o.toString()));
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
//                            b.setOnClickListener(createButtonClickListener(act, t.getName(), b, deviceBean,t));
//                            break;
//                    }
//                    subLayout.addView(b);
//                }
//                mainLayout.addView(subLayout);
//            }
//
//            @Override
//            public void onError(String errorCode, String errorMessage) {
//                new MessageDialog(errorMessage,"Error",act);
//            }
//        });
    }
    void getAllDevicesConditionsList(List<DeviceBean> devices) {
        for (int i=0;i<devices.size();i++) {
            Timer t = new Timer();
            int finalI = i;
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    LinearLayout mainLayout = null;
                    if (devicesLayout1.getChildCount() <= 10) {
                        mainLayout = devicesLayout1;
                    }
                    else {
                        mainLayout = devicesLayout2;
                    }
                    getDeviceConditionsList(devices.get(finalI),mainLayout);
                }
            },i*1000L);
        }
    }
    void setMoodName() {
        Log.d("moodName",Moods.otherMoods.size()+" ");
        if (getIntent().getExtras() != null) {
            String name = getIntent().getExtras().getString("ModeName");
            if (name != null) {
                modeName = name;
            }
        }
        else {
            if (Moods.otherMoods.isEmpty()) {
                modeName = "Other1 Mood";
            }
            else  {
                for (int i=0;i<100;i++) {
                    String m = "Other"+(i+1)+" Mood";
                    if (!searchMoodNameInMoodsList(Moods.otherMoods, m)) {
                        modeName = m;
                        break;
                    }
                }
            }
        }
        Log.d("moodName",modeName);
    }
    boolean searchMoodNameInMoodsList(List<Mood> moods,String name) {
        for (Mood s :moods) {
            Log.d("moodName",s.getName()+" "+name);
            if (s.getName().contains(name)) {
                return true;
            }
        }
        return false;
    }
}