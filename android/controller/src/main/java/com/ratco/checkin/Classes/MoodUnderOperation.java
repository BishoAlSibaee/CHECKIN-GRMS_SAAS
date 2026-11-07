package com.ratco.checkin.Classes;

import android.util.Log;

import androidx.annotation.Nullable;
import com.ratco.checkin.Classes.DBs.FireBaseDB;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Interfaces.MoodOperationCallback;
import com.ratco.checkin.Interfaces.MoodOperationPerformCallback;
import com.ratco.checkin.MyApp;
import com.thingclips.smart.home.sdk.ThingHomeSdk;
import com.thingclips.smart.scene.api.IResultCallback;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import java.util.ArrayList;
import java.util.HashMap;
import java.util.List;
import java.util.Map;
import java.util.Objects;
import java.util.TimeZone;

public class MoodUnderOperation {

    public int matchType;
    public String name;
    public String id;
    public int operation;
    public String homeId;
    public List<MoodCondition> conditions;
    public List<MoodAction> actions;
    public String roomNumber;
    public boolean isEnabled;

    public MoodUnderOperation(String id,String name,int matchType,int operation,String homeId,String roomNumber,boolean isEnabled,List<MoodCondition> conditions,List<MoodAction> actions) {
        this.operation = operation;
        this.id = id;
        this.name = name;
        this.matchType = matchType;
        this.homeId = homeId;
        this.conditions = conditions;
        this.actions = actions;
        this.roomNumber = roomNumber;
        this.isEnabled = isEnabled;
    }
    public boolean checkIsMoodAvailableInList(List<MoodUnderOperation> moodsUnderOperations) {
        for (MoodUnderOperation muo : moodsUnderOperations) {
            if (muo.operation == operation && muo.name.equals(name)) {
                return true;
            }
        }
        return false;
    }
    public void deleteMood(FireBaseDB fireBaseDB,MoodOperationCallback callback) {
        MoodUnderOperation m = this;
        ThingHomeSdk.getSceneServiceInstance().baseService().deleteSceneWithHomeId(Long.parseLong(homeId), id, new IResultCallback<>() {
            @Override
            public void onSuccess(Boolean result) {
                if (result) {
                    fireBaseDB.getMoodUnderOperationReference(m).removeValue();
                    fireBaseDB.makeMoodReference(m).removeValue();
                    callback.onSuccess();
                }
                else {
                    callback.onError("error");
                }
            }

            @Override
            public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                callback.onError(errorMessage);
            }
        });
    }
    public void enableMood(FireBaseDB fireBaseDB,MoodOperationCallback callback) {
        MoodUnderOperation m = this;
        ThingHomeSdk.getSceneServiceInstance().baseService().enableAutomation(id, new IResultCallback<>() {
            @Override
            public void onSuccess(Boolean result) {
                if (result) {
                    fireBaseDB.getMoodUnderOperationReference(m).removeValue();
                    fireBaseDB.setMoodEnabledOrDisabled(m,true);
                    callback.onSuccess();
                }
                else {
                    callback.onError("error");
                }
            }

            @Override
            public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                callback.onError(errorMessage);
            }
        });
    }
    public void disableMood(FireBaseDB fireBaseDB,MoodOperationCallback callback) {
        MoodUnderOperation m = this;
        ThingHomeSdk.getSceneServiceInstance().baseService().disableAutomation(id, new IResultCallback<>() {
            @Override
            public void onSuccess(Boolean result) {
                if (result) {
                    fireBaseDB.getMoodUnderOperationReference(m).removeValue();
                    fireBaseDB.setMoodEnabledOrDisabled(m,false);
                    callback.onSuccess();
                }
                else {
                    callback.onError("error");
                }
            }

            @Override
            public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                callback.onError(errorMessage);
            }
        });
    }
    public void addMood(FireBaseDB fireBaseDB,MoodOperationCallback callback) {
        MoodUnderOperation m = this;
        NormalScene ns = new NormalScene();
        ns.setName(name);
        ns.setMatchType(matchType);
        List<SceneCondition> conditions = new ArrayList<>();
        List<SceneAction> actions = new ArrayList<>();
        if (m.conditions != null) {
            for (MoodCondition mc : m.conditions) {
                SceneCondition cond = new SceneCondition();
                if (mc.type.equals("schedule")) {
                    cond.setEntityId("timer");
                    cond.setEntitySubIds("timer");
                    cond.setEntityType(6);
                    String loop = mc.loops;
                    Map<String, Object> timerMap = new HashMap<>();
                    timerMap.put("timeZoneId", TimeZone.getDefault().getID());
                    timerMap.put("loops", loop); // Mon Wed Fri
                    timerMap.put("time", mc.time);
                    List<Object> expr = new ArrayList<>();
                    expr.add(timerMap);
                    cond.setExpr(expr);
                }
                else if (mc.type.equals("device")) {
                    cond = Tuya.deviceCondition(mc.deviceId, mc.dp, "==", mc.dpStatus);
                }
                conditions.add(cond);
            }
        }
        if (m.actions != null) {
            for (MoodAction ma : m.actions) {
                HashMap<String, Object> taskMap = new HashMap<>();
                boolean val = ma.value.toString().equals("true");
                taskMap.put(String.valueOf(ma.dp), val);
                SceneAction action = new SceneAction();
                action.setEntityId(ma.deviceId);
                action.setActionExecutor("dpIssue");
                action.setExecutorProperty(taskMap);
                actions.add(action);
            }
        }
        ns.setConditions(conditions);
        ns.setActions(actions);
        if (m.actions != null && !m.actions.isEmpty()) {
            CheckinDevice cd = CheckinDevice.getDeviceById(MyApp.devices,m.actions.get(0).deviceId);

            if (cd != null) {
                ThingHomeSdk.getSceneServiceInstance().baseService().saveScene(cd.home.getHomeId(), ns, new IResultCallback<>() {
                    @Override
                    public void onSuccess(NormalScene result) {
                        m.id = result.getId();
                        m.homeId = String.valueOf(cd.home.getHomeId());
                        fireBaseDB.getMoodUnderOperationReference(m).removeValue();
                        fireBaseDB.writeMoodToFB(result,m);
                        if (MyApp.scenes != null) {
                            MyApp.scenes.add(result);
                        }
                        callback.onSuccess();
                    }

                    @Override
                    public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                        callback.onError(errorMessage);
                    }
                });
            }
            else {
                callback.onError("device is null");
            }
        }
        else {
            callback.onError("no actions");
        }
    }
    public void editMood(FireBaseDB fireBaseDB,MoodOperationCallback callback) {
        MoodUnderOperation m = this;
        NormalScene ns = null;
        for (NormalScene n : MyApp.scenes) {
            if (n.getId() != null) {
                if (n.getId().equals(m.id)) {
                    ns = n;
                    break;
                }
            }
        }
        if (ns != null) {
            List<SceneCondition> conditions = new ArrayList<>();
            List<SceneAction> actions = new ArrayList<>();
            if (m.conditions != null) {
                Log.d("moodsManager", "condition "+m.conditions.size());
                for (MoodCondition mc : m.conditions) {
                    SceneCondition cond = new SceneCondition();
                    if (mc.type.equals("schedule")) {
                        cond.setEntityId("timer");
                        cond.setEntitySubIds("timer");
                        cond.setEntityType(6);
                        String loop = mc.loops;
                        Map<String, Object> timerMap = new HashMap<>();
                        timerMap.put("timeZoneId", TimeZone.getDefault().getID());
                        timerMap.put("loops", loop); // Mon Wed Fri
                        timerMap.put("time", mc.time);
                        List<Object> expr = new ArrayList<>();
                        expr.add(timerMap);
                        cond.setExpr(expr);
                        conditions.add(cond);
                    }
                }
            }
            if (m.actions != null) {
                Log.d("moodsManager", "actions "+m.actions.size());
                for (MoodAction ma : m.actions) {
                    HashMap<String, Object> taskMap = new HashMap<>();
                    boolean val = ma.value.toString().equals("true");
                    taskMap.put(String.valueOf(ma.dp), val);
                    SceneAction action = new SceneAction();
                    action.setEntityId(ma.deviceId);
                    action.setActionExecutor("dpIssue");
                    action.setExecutorProperty(taskMap);
                    actions.add(action);
                }
            }
            ns.setConditions(conditions);
            ns.setActions(actions);
            ThingHomeSdk.getSceneServiceInstance().baseService().modifyScene(ns.getId(), ns, new IResultCallback<>() {
                @Override
                public void onSuccess(NormalScene result) {
                    fireBaseDB.getMoodUnderOperationReference(m).removeValue();
                    fireBaseDB.writeMoodToFB(result,m);
                    callback.onSuccess();
                }

                @Override
                public void onError(@Nullable String errorCode, @Nullable String errorMessage) {
                    callback.onError(errorMessage);
                }
            });
        }
        else {
            callback.onError("scene not found");
        }
    }
    public static void performOperation(FireBaseDB fireBaseDB ,MoodUnderOperation moodUnderOperation, MoodOperationPerformCallback callback) {
        if (moodUnderOperation.operation == Moods_Constants.delete.id) {
            moodUnderOperation.deleteMood(fireBaseDB,new MoodOperationCallback() {
                @Override
                public void onSuccess() {
                    if (MyApp.scenes != null) {
                        MyApp.scenes.removeIf(ns -> ns.getName().equals(moodUnderOperation.name));
                    }
                    callback.onSuccess();
                }

                @Override
                public void onError(String error) {
                    callback.onError(error);
                }
            });
        }
        else if (moodUnderOperation.operation == Moods_Constants.add.id) {
            moodUnderOperation.addMood(fireBaseDB,new MoodOperationCallback() {
                @Override
                public void onSuccess() {
                    moodUnderOperation.enableMood(fireBaseDB, new MoodOperationCallback() {
                        @Override
                        public void onSuccess() {
                            callback.onSuccess();
                        }

                        @Override
                        public void onError(String error) {
                            callback.onError(error);
                        }
                    });
                }

                @Override
                public void onError(String error) {
                    callback.onError(error);
                }
            });
        }
        else if (moodUnderOperation.operation == Moods_Constants.enable.id) {
            moodUnderOperation.enableMood(fireBaseDB,new MoodOperationCallback() {
                @Override
                public void onSuccess() {
                    callback.onSuccess();
                }

                @Override
                public void onError(String error) {
                    callback.onError(error);
                }
            });
        }
        else if (moodUnderOperation.operation == Moods_Constants.disable.id) {
            moodUnderOperation.disableMood(fireBaseDB,new MoodOperationCallback() {
                @Override
                public void onSuccess() {
                    callback.onSuccess();
                }

                @Override
                public void onError(String error) {
                    callback.onError(error);
                }
            });
        }
        else if (moodUnderOperation.operation == Moods_Constants.edit.id) {
            moodUnderOperation.editMood(fireBaseDB,new MoodOperationCallback() {
                @Override
                public void onSuccess() {
                    moodUnderOperation.enableMood(fireBaseDB, new MoodOperationCallback() {
                        @Override
                        public void onSuccess() {
                            callback.onSuccess();
                        }

                        @Override
                        public void onError(String error) {
                            callback.onError(error);
                        }
                    });
                }

                @Override
                public void onError(String error) {
                    callback.onError(error);
                }
            });
        }
    }
}
