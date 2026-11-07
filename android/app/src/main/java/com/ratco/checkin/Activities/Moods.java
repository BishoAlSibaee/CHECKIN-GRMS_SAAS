package com.ratco.checkin.Activities;

import com.ratco.checkin.Classes.Audit;
import android.app.Activity;
import android.app.AlertDialog;
import android.app.Dialog;
import android.content.Intent;
import android.os.Bundle;
import android.util.Log;
import android.view.Gravity;
import android.view.View;
import android.view.Window;
import android.widget.Button;
import android.widget.EditText;
import android.widget.ImageButton;
import android.widget.LinearLayout;
import android.widget.TextView;
import android.widget.Toast;

import androidx.annotation.Nullable;
import androidx.recyclerview.widget.GridLayoutManager;
import androidx.recyclerview.widget.RecyclerView;
import java.text.MessageFormat;
import java.util.ArrayList;
import java.util.List;
import java.util.Objects;
import java.util.Timer;
import java.util.TimerTask;
import com.ratco.checkin.Adapters.Mood_adapter;
import com.ratco.checkin.App;
import com.ratco.checkin.Classes.FireBaseDB;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.Dialogs.WaitDialog;
import com.ratco.checkin.Dialogs.MessageDialog;
import com.ratco.checkin.Interfaces.CreteMoodsCallBack;
import com.ratco.checkin.R;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.home.sdk.bean.HomeBean;
import com.thingclips.smart.home.sdk.bean.scene.SceneBean;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.home.sdk.callback.IThingResultCallback;
import com.thingclips.smart.sdk.api.IResultCallback;

public class Moods extends Activity {

    Activity act ;
    public static List<Mood> MoodsScenes ;
    static List<Mood> livingMood,sleepMood,workMood,romanceMood,readMood,masterOffMood,lightsOnMood,oppositeMood1,oppositeMood2,oppositeMood3,oppositeMood4,oppositeMood5,oppositeMood6,oppositeMood7,oppositeMood8,otherMood1,otherMood2,otherMood3,otherMood4,otherMood5,otherMood6,otherMood7,otherMood8;
    static List<Mood> otherMoods;
    static RecyclerView MoodsRecycler;
    public static Mood editMood;
    public static Room room;
    static FireBaseDB fireBaseDB;


    @Override
    protected void onCreate(Bundle savedInstanceState) {
        super.onCreate(savedInstanceState);
        setContentView(R.layout.activity_moods);
        setActivity();
        setActivityActions();
    }

    @Override
    protected void onResume() {
        super.onResume();
        setScenes(act);
    }

    void setActivity() {
        act = this ;
        room = RoomManager.Room;
        fireBaseDB = new FireBaseDB(App.THE_PROJECT);
        MoodsRecycler = findViewById(R.id.moodsRecycler);
        MoodsScenes = new ArrayList<>() ;
        livingMood = new ArrayList<>() ;
        sleepMood = new ArrayList<>() ;
        workMood = new ArrayList<>() ;
        romanceMood = new ArrayList<>() ;
        readMood = new ArrayList<>() ;
        masterOffMood = new ArrayList<>() ;
        lightsOnMood = new ArrayList<>() ;
        oppositeMood1 = new ArrayList<>() ;
        oppositeMood2 = new ArrayList<>() ;
        oppositeMood3 = new ArrayList<>() ;
        oppositeMood4 = new ArrayList<>() ;
        oppositeMood5 = new ArrayList<>() ;
        oppositeMood6 = new ArrayList<>() ;
        oppositeMood7 = new ArrayList<>() ;
        oppositeMood8 = new ArrayList<>() ;
        otherMood1 = new ArrayList<>() ;
        otherMood2 = new ArrayList<>() ;
        otherMood3 = new ArrayList<>() ;
        otherMood4 = new ArrayList<>() ;
        otherMood5 = new ArrayList<>() ;
        otherMood6 = new ArrayList<>() ;
        otherMood7 = new ArrayList<>() ;
        otherMood8 = new ArrayList<>() ;
        otherMoods = new ArrayList<>() ;
    }

    void setActivityActions() {
        Button living,sleep,work,romance,read,masterOff,lightsOn,opposite1,opposite2,opposite3,opposite4,opposite5,opposite6,opposite7,opposite8,other1,other2,other3,other4,other5,other6,other7,other8,powerScene;
        living = findViewById(R.id.livingMood);
        sleep = findViewById(R.id.sleepingMood);
        work = findViewById(R.id.workMood);
        romance = findViewById(R.id.romanceMood);
        read = findViewById(R.id.readingMood);
        masterOff = findViewById(R.id.masterOffMood);
        lightsOn = findViewById(R.id.lightsOnMood);
        opposite1 = findViewById(R.id.opposite1Mood);
        opposite2 = findViewById(R.id.opposite2Mood);
        opposite3 = findViewById(R.id.opposite3Mood);
        opposite4 = findViewById(R.id.opposite4Mood);
        opposite5 = findViewById(R.id.opposite5Mood);
        opposite6 = findViewById(R.id.opposite6Mood);
        opposite7 = findViewById(R.id.opposite7Mood);
        opposite8 = findViewById(R.id.opposite8Mood);
        other1 = findViewById(R.id.other1Mood);
        other2 = findViewById(R.id.other2Mood);
        other3 = findViewById(R.id.other3Mood);
        other4 = findViewById(R.id.other4Mood);
        other5 = findViewById(R.id.other5Mood);
        other6 = findViewById(R.id.other6Mood);
        other7 = findViewById(R.id.other7Mood);
        other8 = findViewById(R.id.other8Mood);
        powerScene =findViewById(R.id.powerScene);
        View.OnClickListener click = (v) ->{

        };
        living.setOnClickListener(createMoodButtonClickListener(livingMood,"Living"));
        sleep.setOnClickListener(createMoodButtonClickListener(sleepMood,"Sleep"));
        work.setOnClickListener(createMoodButtonClickListener(workMood,"Work"));
        romance.setOnClickListener(createMoodButtonClickListener(romanceMood,"Romance"));
        read.setOnClickListener(createMoodButtonClickListener(readMood,"Read"));
        masterOff.setOnClickListener(createMoodButtonClickListener(masterOffMood,"MasterOff"));
        lightsOn.setOnClickListener(createMoodButtonClickListener(lightsOnMood,"LightsOn"));
        opposite1.setOnClickListener(createMoodButtonClickListener(oppositeMood1,"Opposite1"));
        opposite2.setOnClickListener(createMoodButtonClickListener(oppositeMood2,"Opposite2"));
        opposite3.setOnClickListener(createMoodButtonClickListener(oppositeMood3,"Opposite3"));
        opposite4.setOnClickListener(createMoodButtonClickListener(oppositeMood4,"Opposite4"));
        opposite5.setOnClickListener(createMoodButtonClickListener(oppositeMood5,"Opposite5"));
        opposite6.setOnClickListener(createMoodButtonClickListener(oppositeMood6,"Opposite6"));
        opposite7.setOnClickListener(createMoodButtonClickListener(oppositeMood7,"Opposite7"));
        opposite8.setOnClickListener(createMoodButtonClickListener(oppositeMood8,"Opposite8"));
        other1.setOnClickListener(createMoodButtonClickListener(otherMood1,"Other1"));
        other2.setOnClickListener(createMoodButtonClickListener(otherMood2,"Other2"));
        other3.setOnClickListener(createMoodButtonClickListener(otherMood3,"Other3"));
        other4.setOnClickListener(createMoodButtonClickListener(otherMood4,"Other4"));
        other5.setOnClickListener(createMoodButtonClickListener(otherMood5,"Other5"));
        other6.setOnClickListener(createMoodButtonClickListener(otherMood6,"Other6"));
        other7.setOnClickListener(createMoodButtonClickListener(otherMood7,"Other7"));
        other8.setOnClickListener(createMoodButtonClickListener(otherMood8,"Other8"));
        powerScene.setOnClickListener(v ->{
            if (room.getPOWER_B() == null) {
                new MessageDialog("No power module in room number "+RoomManager.Room.RoomNumber,"No power module",act);
                return;
            }
            if (room.getDOORSENSOR_B() == null) {
                new MessageDialog("No door sensor in room number "+RoomManager.Room.RoomNumber,"No door sensor",act);
                return;
            }
            if (room.getMOTIONSENSOR_B() == null && room.getMOTIONSENSOR_B1() == null && room.getMOTIONSENSOR_B2() == null && room.getMOTIONSENSOR_B3() == null && room.getMOTIONSENSOR_B4() == null && room.getMOTIONSENSOR_B5() == null) {
                new MessageDialog("No door sensor in room number "+RoomManager.Room.RoomNumber,"No door sensor",act);
                return;
            }
            setMotionSensorDisappearDelay30s();

        });
        Button otherMoods = findViewById(R.id.otherMoods);
        otherMoods.setOnClickListener(view -> {
            Intent i = new Intent(act, MakeMood.class);
            startActivity(i);
        });
    }

    static void setMoods(Activity act) {
        GridLayoutManager manager = new GridLayoutManager(act, act.getResources().getInteger(R.integer.mood_list_columns));
        MoodsRecycler.setLayoutManager(manager);
        Mood_adapter adapter = new Mood_adapter(MoodsScenes);
        MoodsRecycler.setAdapter(adapter);
    }

    public static View.OnClickListener makeAdapterListener(Activity act,Mood mood) {
        return view -> {
            Dialog d = new Dialog(act);
            d.setContentView(R.layout.mood_dialog);
            d.setCancelable(false);
            Window w = d.getWindow();
            if (w != null) {
                w.setLayout(LinearLayout.LayoutParams.MATCH_PARENT,LinearLayout.LayoutParams.WRAP_CONTENT);
                w.setBackgroundDrawableResource(R.color.transparent);
            }
            TextView name = d.findViewById(R.id.textView50);
            TextView cond = d.findViewById(R.id.textView58);
            LinearLayout tasks = d.findViewById(R.id.tasksLayout);
            ImageButton cancel = d.findViewById(R.id.button43);
            Button rename = d.findViewById(R.id.button44);
            Button delete = d.findViewById(R.id.button45);
            Button edit = d.findViewById(R.id.button46);
            Button enable = d.findViewById(R.id.button47);
            if (mood.getScene().isEnabled()) {
                enable.setText(act.getResources().getString(R.string.disable));
            }
            else {
                enable.setText(act.getResources().getString(R.string.enable));
            }
            if (mood.getConditions() != null) {
                if (mood.getTasks() != null) {
                    name.setText(MessageFormat.format("{0} conditions: {1} actions: {2}", mood.getName(), mood.getConditions().size(), mood.getTasks().size()));
                }
                else {
                    name.setText(MessageFormat.format("{0} conditions: {1} ", mood.getName(), mood.getConditions().size()));
                }
            }
            else {
                if (mood.getTasks() != null) {
                    name.setText(MessageFormat.format("{0} actions: {1}", mood.getName(), mood.getTasks().size()));
                }
            }
            if (mood.getConditions() != null) {
                String conditions = "";
                for (int i=0 ; i < mood.getConditions().size() ; i++) {
                    SceneCondition sc = mood.getConditions().get(i);
                    conditions = conditions + sc.getEntityId()+" "+sc.getEntityName()+" "+sc.getEntitySubIds()+" "+sc.getEntityType()+" "+sc.getExpr().get(0).toString();
                    if (sc != mood.getConditions().get(mood.getConditions().size()-1)) {
                        conditions = conditions + "\n" ;
                    }
                }
                cond.setText(MessageFormat.format("Conditions is: \n {0}", conditions));
                cond.setTextColor(act.getResources().getColor(R.color.ds_accent_text,null));
            }
            else {
                cond.setVisibility(View.GONE);
            }
            if (mood.getTasks() != null) {
                for (SceneAction t : mood.getTasks()) {
                    try {
                        TextView tv = new TextView(act);
                        if (t.getEntityName() == null || t.getEntityName().equals("null")) {
                            if (t.getEntityId() != null) {
                                for (NormalScene sb :RoomManager.MY_SCENES) {
                                    if (sb.getId().equals(t.getEntityId())) {
                                        tv.setText(MessageFormat.format("{0} ", sb.getName()+" "));
                                        break;
                                    }
                                }
                            }

                        }
                        else  {
                            tv.setText(MessageFormat.format("{0} ", t.getEntityName()));
                        }
                        if (t.getActionExecutor() != null) {
                            tv.setText(MessageFormat.format("{0} {1}", tv.getText(), t.getActionExecutor()));
                        }
                        if (t.getExecutorProperty() != null) {
                            tv.setText(MessageFormat.format("{0} {1}", tv.getText(), t.getExecutorProperty().toString()));
                        }
                        tv.setTextColor(act.getResources().getColor(R.color.ds_text, null));
                        //tv.setTextSize(16);
                        tv.setGravity(Gravity.CENTER);
                        tasks.addView(tv);
                    }catch (Exception e) {
                        Log.d("actionsProb", Objects.requireNonNull(e.getMessage()));
                    }
                }
            }

            cancel.setOnClickListener(view1 -> d.dismiss());
            rename.setOnClickListener(view12 -> {
                AlertDialog.Builder b = new AlertDialog.Builder(act);
                final EditText input = new EditText(act);
                LinearLayout.LayoutParams lp = new LinearLayout.LayoutParams(
                        LinearLayout.LayoutParams.MATCH_PARENT,
                        LinearLayout.LayoutParams.MATCH_PARENT);
                input.setLayoutParams(lp);
                input.setText(mood.getName());
                b.setView(input);
                b.setTitle("Rename Mood "+mood.getName());
                b.setMessage("rename mood "+mood.getName());
                b.setNegativeButton("No", (dialogInterface, i) -> dialogInterface.dismiss());
                b.setPositiveButton("Yes", (dialogInterface, i) -> {
                    if (input.getText() == null || input.getText().toString().isEmpty()){
                        Toast.makeText(act,"enter new name",Toast.LENGTH_LONG).show();
                        return;
                    }
                    mood.getScene().setName(input.getText().toString());
                    ThingHomeSdk.getSceneServiceInstance().baseService().modifyScene(mood.getScene().getId(), mood.getScene(), new com.thingclips.smart.scene.api.IResultCallback<NormalScene>() {
                        @Override
                        public void onSuccess(NormalScene result) {
                            dialogInterface.dismiss();
                            d.dismiss();
                            Audit.report("scenario.rename", mood.getScene().getName(), "scene_id", mood.getScene().getId());
                            Moods.setMoods(act);
                            new MessageDialog("renamed","Done",act);
                        }

                        @Override
                        public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                            new MessageDialog(errorCode+" "+errorMessage,"error",act);
                        }
                    });
//                    ThingHomeSdk.newSceneInstance(mood.getScene().getId()).modifyScene(mood.getScene(), new IThingResultCallback<SceneBean>() {
//                        @Override
//                        public void onSuccess(SceneBean result) {
//                            dialogInterface.dismiss();
//                            d.dismiss();
//                            Moods.setMoods(act);
//                            new MessageDialog("renamed","Done",act);
//                        }
//
//                        @Override
//                        public void onError(String errorCode, String errorMessage) {
//                            new MessageDialog(errorCode+" "+errorMessage,"error",act);
//                        }
//                    });
                });
                b.create().show();
            });
            delete.setOnClickListener(view13 -> {
                AlertDialog.Builder b = new AlertDialog.Builder(act);
                b.setTitle("Delete "+mood.getName()+" mood ?");
                b.setMessage("are you sure ??");
                b.setNegativeButton("No", (dialogInterface, i) -> dialogInterface.dismiss());
                b.setPositiveButton("Yes", (dialogInterface, i) -> ThingHomeSdk.newSceneInstance(mood.getScene().getId()).deleteScene(new IResultCallback() {
                    @Override
                    public void onError(String code, String error) {
                        new MessageDialog(code+" "+error,"error",act);
                    }

                    @Override
                    public void onSuccess() {
                        dialogInterface.dismiss();
                        d.dismiss();
                        Audit.report("scenario.remove", mood.getScene().getName(), "scene_id", mood.getScene().getId());
                        fireBaseDB.removeMood(mood);
                        RoomManager.MY_SCENES.remove(mood);
                        App.SCENES.remove(mood);
                        RoomManager.SCENES.remove(mood);
                        room.moods.remove(mood);
                        setScenes(act);
                        new MessageDialog("deleted","Done",act);
                    }
                }));
                b.create().show();
            });
            edit.setOnClickListener(view14 -> {
                editMood = mood;
                act.startActivity(new Intent(act, EditMood.class));
                d.dismiss();
            });
            enable.setOnClickListener(view15 -> {
                if (mood.getScene().isEnabled()) {
                    ThingHomeSdk.newSceneInstance(mood.getScene().getId()).disableScene(mood.getScene().getId(), new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {
                            new MessageDialog(code+" "+error,"error",act);
                        }

                        @Override
                        public void onSuccess() {
                            mood.getScene().setEnabled(false);
                            fireBaseDB.setMoodEnabledOrDisabled(mood,false);
                            setMoods(act);
                            enable.setText(act.getResources().getString(R.string.enable));
                        }
                    });
                }
                else {
                    ThingHomeSdk.newSceneInstance(mood.getScene().getId()).enableScene(mood.getScene().getId(), new IResultCallback() {
                        @Override
                        public void onError(String code, String error) {
                            new MessageDialog(code+" "+error,"error",act);
                        }

                        @Override
                        public void onSuccess() {
                            mood.getScene().setEnabled(true);
                            fireBaseDB.setMoodEnabledOrDisabled(mood,true);
                            setMoods(act);
                            enable.setText(act.getResources().getString(R.string.disable));
                        }
                    });
                }
            });
            d.show();
        };
    }

    void getScenes() {
        WaitDialog loading = new WaitDialog(act);
        App.SCENES.clear();
        final int[] ind = {0};
        for (int i=0; i<App.ProjectHomes.size();i++) {
            Timer t = new Timer();
            int finalI = i;
            t.schedule(new TimerTask() {
                @Override
                public void run() {
                    getHomeScenes(App.ProjectHomes.get(finalI).Home, new CreteMoodsCallBack() {
                        @Override
                        public void onSuccess(List<SceneBean> moods) {
                            ind[0]++;
                            //App.SCENES.addAll(moods);
                            if (ind[0] == App.ProjectHomes.size()) {
                                loading.stop();
                                setScenes(act);
                            }
                        }

                        @Override
                        public void onFail(String error) {
                            loading.stop();
                        }
                    });
                }
            }, (long) i * 1000);

        }
    }

    void getHomeScenes(HomeBean h, CreteMoodsCallBack callBack) {
        ThingHomeSdk.getSceneManagerInstance().getSceneList(h.getHomeId(), new IThingResultCallback<List<SceneBean>>() {
            @Override
            public void onSuccess(List<SceneBean> result) {
                callBack.onSuccess(result);
            }

            @Override
            public void onError(String errorCode, String errorMessage) {
                callBack.onFail(errorCode+" "+errorMessage);
            }
        });
    }

    static void setScenes(Activity act) {
        Button living,sleep,work,romance,read,masterOff,lightsOn,opposite1,opposite2,opposite3,opposite4,opposite5,opposite6,opposite7,opposite8,other1,other2,other3,other4,other5,other6,other7,other8;
        living = act.findViewById(R.id.livingMood);
        sleep = act.findViewById(R.id.sleepingMood);
        work = act.findViewById(R.id.workMood);
        romance = act.findViewById(R.id.romanceMood);
        read = act.findViewById(R.id.readingMood);
        masterOff = act.findViewById(R.id.masterOffMood);
        lightsOn = act.findViewById(R.id.lightsOnMood);
        opposite1 = act.findViewById(R.id.opposite1Mood);
        opposite2 = act.findViewById(R.id.opposite2Mood);
        opposite3 = act.findViewById(R.id.opposite3Mood);
        opposite4 = act.findViewById(R.id.opposite4Mood);
        opposite5 = act.findViewById(R.id.opposite5Mood);
        opposite6 = act.findViewById(R.id.opposite6Mood);
        opposite7 = act.findViewById(R.id.opposite7Mood);
        opposite8 = act.findViewById(R.id.opposite8Mood);
        other1 = act.findViewById(R.id.other1Mood);
        other2 = act.findViewById(R.id.other2Mood);
        other3 = act.findViewById(R.id.other3Mood);
        other4 = act.findViewById(R.id.other4Mood);
        other5 = act.findViewById(R.id.other5Mood);
        other6 = act.findViewById(R.id.other6Mood);
        other7 = act.findViewById(R.id.other7Mood);
        other8 = act.findViewById(R.id.other8Mood);
        MoodsScenes.clear();
        livingMood.clear();
        sleepMood.clear();
        workMood.clear();
        romanceMood.clear();
        readMood.clear();
        masterOffMood.clear();
        lightsOnMood.clear();
        oppositeMood1.clear();
        oppositeMood2.clear();
        oppositeMood3.clear();
        oppositeMood4.clear();
        oppositeMood5.clear();
        oppositeMood6.clear();
        oppositeMood7.clear();
        oppositeMood8.clear();
        otherMood1.clear();
        otherMood2.clear();
        otherMood3.clear();
        otherMood4.clear();
        otherMood5.clear();
        otherMood6.clear();
        otherMood7.clear();
        otherMood8.clear();

        if (room.moods != null && !room.moods.isEmpty()) {
            for (int i=0; i < room.moods.size();i++) {
                try {
                    String roomNumber = room.moods.get(i).getScene().getName().replaceAll("^([0-9]+).*", "$1");;//getRoomNumberFromSceneName(room.moods.get(i).getScene());
                    int num = Integer.parseInt(roomNumber);
                    if (num == room.RoomNumber) {
                        MoodsScenes.add(room.moods.get(i));
                    }
                }
                catch (Exception e) {
                    Log.d("moodsException"+App.SCENES.get(i).getName() , Objects.requireNonNull(e.getMessage()));
                }
            }
        }

        if (!MoodsScenes.isEmpty()) {
            for (int i=0;i<MoodsScenes.size();i++) {
                if (MoodsScenes.get(i).getName().contains("Living")) {
                    livingMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Sleep")) {
                    sleepMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Work")) {
                    workMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Romance")) {
                    romanceMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Read")) {
                    readMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("MasterOff")) {
                    masterOffMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("LightsOn")) {
                    lightsOnMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite1")) {
                    oppositeMood1.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite2")) {
                    oppositeMood2.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite3")) {
                    oppositeMood3.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite4")) {
                    oppositeMood4.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite5")) {
                    oppositeMood5.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite6")) {
                    oppositeMood6.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite7")) {
                    oppositeMood7.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite8")) {
                    oppositeMood8.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other1")) {
                    otherMood1.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other2")) {
                    otherMood2.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other3")) {
                    otherMood3.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other4")) {
                    otherMood4.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other5")) {
                    otherMood5.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other6")) {
                    otherMood6.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other7")) {
                    otherMood7.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other8")) {
                    otherMood8.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
            }
        }
        if (!livingMood.isEmpty()) {
            living.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            living.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!sleepMood.isEmpty()) {
            sleep.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            sleep.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!workMood.isEmpty()) {
            work.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            work.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!romanceMood.isEmpty()) {
            romance.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            romance.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!readMood.isEmpty()) {
            read.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            read.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!masterOffMood.isEmpty()) {
            masterOff.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            masterOff.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood1.isEmpty()) {
            opposite1.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite1.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!lightsOnMood.isEmpty()) {
            lightsOn.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            lightsOn.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood2.isEmpty()) {
            opposite2.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite2.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood3.isEmpty()) {
            opposite3.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite3.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood4.isEmpty()) {
            opposite4.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite4.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood5.isEmpty()) {
            opposite5.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite5.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood6.isEmpty()) {
            opposite6.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite6.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood7.isEmpty()) {
            opposite7.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite7.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood8.isEmpty()) {
            opposite8.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite8.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood1.isEmpty()) {
            other1.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other1.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood2.isEmpty()) {
            other2.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other2.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood3.isEmpty()) {
            other3.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other3.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood4.isEmpty()) {
            other4.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other4.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood5.isEmpty()) {
            other5.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other5.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood6.isEmpty()) {
            other6.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other6.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood7.isEmpty()) {
            other7.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other7.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood8.isEmpty()) {
            other8.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other8.setBackgroundResource(R.drawable.bg_mood_template);
        }
        setMoods(act);
    }

    static String getRoomNumberFromSceneName(NormalScene d) {
        String n = "";
        if (d.getName().contains("Living")) {
            n = d.getName().split("Living")[0];
        }
        else if (d.getName().contains("Sleep")) {
            n = d.getName().split("Sleep")[0];
        }
        else if (d.getName().contains("Read")) {
            n = d.getName().split("Read")[0];
        }
        else if (d.getName().contains("Work")) {
            n = d.getName().split("Work")[0];
        }
        else if (d.getName().contains("Master")) {
            n = d.getName().split("Master")[0];
        }
        else if (d.getName().contains("Opposite")) {
            n = d.getName().split("Opposite")[0];
        }
        else if (d.getName().contains("Roman")) {
            n = d.getName().split("Romance")[0];
        }
        else if (d.getName().contains("Other")) {
            n = d.getName().split("Other")[0];
        }
        else if (d.getName().contains("Service")) {
            n = d.getName().split("Service")[0];
        }
        else if (d.getName().contains("Light")) {
            n = d.getName().split("Light")[0];
        }
        return n;
    }

    void setMotionSensorDisappearDelay30s() {
    }

    View.OnClickListener createMoodButtonClickListener(List<Mood> list,String name) {
        return v->{
            if (list.isEmpty()) {
                Intent i = new Intent(act,MakeMood.class);
                i.putExtra("ModeName",name);
                startActivity(i);
            }
        };
    }

    void prepareMoods() {
        Button living,sleep,work,romance,read,masterOff,lightsOn,opposite1,opposite2,opposite3,opposite4,opposite5,opposite6,opposite7,opposite8,other1,other2,other3,other4,other5,other6,other7,other8,powerScene;
        living = findViewById(R.id.livingMood);
        sleep = findViewById(R.id.sleepingMood);
        work = findViewById(R.id.workMood);
        romance = findViewById(R.id.romanceMood);
        read = findViewById(R.id.readingMood);
        masterOff = findViewById(R.id.masterOffMood);
        lightsOn = findViewById(R.id.lightsOnMood);
        opposite1 = findViewById(R.id.opposite1Mood);
        opposite2 = findViewById(R.id.opposite2Mood);
        opposite3 = findViewById(R.id.opposite3Mood);
        opposite4 = findViewById(R.id.opposite4Mood);
        opposite5 = findViewById(R.id.opposite5Mood);
        opposite6 = findViewById(R.id.opposite6Mood);
        opposite7 = findViewById(R.id.opposite7Mood);
        opposite8 = findViewById(R.id.opposite8Mood);
        other1 = findViewById(R.id.other1Mood);
        other2 = findViewById(R.id.other2Mood);
        other3 = findViewById(R.id.other3Mood);
        other4 = findViewById(R.id.other4Mood);
        other5 = findViewById(R.id.other5Mood);
        other6 = findViewById(R.id.other6Mood);
        other7 = findViewById(R.id.other7Mood);
        other8 = findViewById(R.id.other8Mood);

        if (room.moods != null && !room.moods.isEmpty()) {
            for (int i=0; i < room.moods.size();i++) {
                try {
                    String roomNumber = getRoomNumberFromSceneName(room.moods.get(i).getScene());
                    int num = Integer.parseInt(roomNumber);
                    if (num == room.RoomNumber) {
                        MoodsScenes.add(room.moods.get(i));
                    }
                }
                catch (Exception e) {
                    Log.d("moodsException"+App.SCENES.get(i).getName() , Objects.requireNonNull(e.getMessage()));
                }
            }
        }

        if (!MoodsScenes.isEmpty()) {
            for (int i=0;i<MoodsScenes.size();i++) {
                if (MoodsScenes.get(i).getName().contains("Living")) {
                    livingMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Sleep")) {
                    sleepMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Work")) {
                    workMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Romance")) {
                    romanceMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Read")) {
                    readMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("MasterOff")) {
                    masterOffMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("LightsOn")) {
                    lightsOnMood.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite1")) {
                    oppositeMood1.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite2")) {
                    oppositeMood2.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite3")) {
                    oppositeMood3.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite4")) {
                    oppositeMood4.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite5")) {
                    oppositeMood5.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite6")) {
                    oppositeMood6.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite7")) {
                    oppositeMood7.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Opposite8")) {
                    oppositeMood8.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other1")) {
                    otherMood1.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other2")) {
                    otherMood2.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other3")) {
                    otherMood3.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other4")) {
                    otherMood4.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other5")) {
                    otherMood5.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other6")) {
                    otherMood6.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other7")) {
                    otherMood7.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
                if (MoodsScenes.get(i).getName().contains("Other8")) {
                    otherMood8.add(MoodsScenes.get(i));
                    otherMoods.add(MoodsScenes.get(i));
                }
            }
        }
        if (!livingMood.isEmpty()) {
            living.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            living.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!sleepMood.isEmpty()) {
            sleep.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            sleep.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!workMood.isEmpty()) {
            work.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            work.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!romanceMood.isEmpty()) {
            romance.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            romance.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!readMood.isEmpty()) {
            read.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            read.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!masterOffMood.isEmpty()) {
            masterOff.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            masterOff.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood1.isEmpty()) {
            opposite1.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite1.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!lightsOnMood.isEmpty()) {
            lightsOn.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            lightsOn.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood2.isEmpty()) {
            opposite2.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite2.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood3.isEmpty()) {
            opposite3.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite3.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood4.isEmpty()) {
            opposite4.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite4.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood5.isEmpty()) {
            opposite5.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite5.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood6.isEmpty()) {
            opposite6.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite6.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood7.isEmpty()) {
            opposite7.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite7.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!oppositeMood8.isEmpty()) {
            opposite8.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            opposite8.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood1.isEmpty()) {
            other1.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other1.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood2.isEmpty()) {
            other2.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other2.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood3.isEmpty()) {
            other3.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other3.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood4.isEmpty()) {
            other4.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other4.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood5.isEmpty()) {
            other5.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other5.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood6.isEmpty()) {
            other6.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other6.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood7.isEmpty()) {
            other7.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other7.setBackgroundResource(R.drawable.bg_mood_template);
        }
        if (!otherMood8.isEmpty()) {
            other8.setBackgroundResource(R.drawable.bg_mood_done);
        }
        else {
            other8.setBackgroundResource(R.drawable.bg_mood_template);
        }
    }
}