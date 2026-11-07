package com.ratco.checkin.Classes;

import android.util.Log;
import com.google.firebase.database.DatabaseReference;
import com.ratco.checkin.MyApp;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import org.json.JSONException;
import org.json.JSONObject;
import java.util.List;

public class Mood {
    NormalScene scene;;

    public Mood(NormalScene scene) {
        this.scene = scene;
    }
    public NormalScene getScene() {
        return scene;
    }
    public void setScene(NormalScene scene) {
        this.scene = scene;
    }
    public int getMatchType() {
        return scene.getMatchType();
    }
    public List<SceneCondition> getConditions() {
        return scene.getConditions();
    }
    public List<SceneAction> getTasks() {
        return scene.getActions();
    }
    public String getName() {
        return scene.getName();
    }
    public String getId() {
        return scene.getId();
    }

    public CheckinDevice getDeviceById(List<CheckinDevice> devices , String id) {
        for (CheckinDevice device :devices) {
            if (device.device.getDevId().equals(id)) {
                return device;
            }
        }
        return null;
    }

    public void writeMoodToFB(DatabaseReference moodRef) {
        moodRef.child("id").setValue(getId());
        moodRef.child("name").setValue(getName());
        moodRef.child("matchType").setValue(getMatchType());
        moodRef.child("isEnabled").setValue(scene.isEnabled());
        DatabaseReference conditionsRef = moodRef.child("conditions");
        if (getConditions() != null) {
            for (int i = 0; i < getConditions().size(); i++) {
                SceneCondition sc = getConditions().get(i);
                DatabaseReference condRef = conditionsRef.child(String.valueOf(i + 1));
                Moods_EntityType entityType = Moods_Constants.getSceneConditionEntityType(sc);
                condRef.child("type").setValue(entityType.name);
                if (entityType == Moods_Constants.device) {
                    CheckinDevice d = getDeviceById(MyApp.devices,sc.getEntityId());
                    if (d != null) {
                        Log.d("deviceName",d.device.getName());
                        condRef.child("deviceName").setValue(d.device.getName());
                    }
                    condRef.child("deviceId").setValue(sc.getEntityId());
                    condRef.child("dp").setValue(sc.getEntitySubIds());
                    if (sc.getExpr().get(0) != null) {
                        Object o = sc.getExpr().get(0);
                        if (o.toString().contains("true")) {
                            condRef.child("dpType").setValue("bool");
                            condRef.child("dpStatus").setValue(true);
                        } else if (o.toString().contains("false")) {
                            condRef.child("dpType").setValue("bool");
                            condRef.child("dpStatus").setValue(false);
                        } else {
                            String obRemoved = o.toString().replace("[", "");
                            obRemoved = obRemoved.replace("]", "");
                            obRemoved = obRemoved.replace("\"", "");
                            obRemoved = obRemoved.replace("$", "");
                            String[] parts = obRemoved.split(",");
                            if (parts[1] != null && parts[2] != null) {
                                boolean isLetters = parts[2].matches("[a-zA-Z]+");
                                if (isLetters) {
                                    // enum
                                    condRef.child("dpType").setValue("enum");
                                    condRef.child("dpEnum").setValue(parts[2]);
                                } else {
                                    // value
                                    condRef.child("dpType").setValue("value");
                                    condRef.child("dpValue").setValue(parts[2]);
                                    condRef.child("dpOperator").setValue(parts[1]);
                                }
                            }
                        }
                    }
                } else if (entityType == Moods_Constants.schedule) {
                    try {
                        JSONObject obj = new JSONObject(sc.getExpr().get(0).toString());
                        condRef.child("loops").setValue(obj.getString("loops"));
                        condRef.child("time").setValue(obj.getString("time"));
                        condRef.child("timeZoneId").setValue(obj.getString("timeZoneId"));
                    } catch (JSONException e) {
                        throw new RuntimeException(e);
                    }
                }
            }
        }
        DatabaseReference tasksRef = moodRef.child("actions");
        for (int i=0; i < getTasks().size();i++) {
            SceneAction st = getTasks().get(i);
            DatabaseReference taskRef = tasksRef.child(String.valueOf(i+1));
            CheckinDevice d = getDeviceById(MyApp.devices,st.getEntityId());
            if (d != null) {
                Log.d("deviceName", d.device.getName());
                taskRef.child("deviceName").setValue(d.device.getName());
            }
            taskRef.child("deviceId").setValue(st.getEntityId());
            Object[] keys = st.getExecutorProperty().keySet().toArray();
            Object[] values = st.getExecutorProperty().values().toArray();
            for (int j=0;j < keys.length;j++) {
                taskRef.child("dp").setValue(keys[j]);
                taskRef.child("value").setValue(values[j]);
            }
        }
    }

    public static NormalScene getSceneById(String id,List<NormalScene> scenes) {
        for (NormalScene ns : scenes) {
            if (ns.id().equals(id)) {
                return ns;
            }
        }
        return null;
    }
}
