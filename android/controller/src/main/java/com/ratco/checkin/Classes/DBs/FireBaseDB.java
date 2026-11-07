package com.ratco.checkin.Classes.DBs;

import android.util.Log;

import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.ratco.checkin.Classes.Devices.CheckinDevice;
import com.ratco.checkin.Classes.Mood;
import com.ratco.checkin.Classes.MoodUnderOperation;
import com.ratco.checkin.Classes.Moods_Constants;
import com.ratco.checkin.Classes.Moods_EntityType;
import com.ratco.checkin.Classes.PROJECT;
import com.ratco.checkin.Classes.Room;
import com.ratco.checkin.MyApp;
import com.thingclips.smart.scene.model.NormalScene;
import com.thingclips.smart.scene.model.action.SceneAction;
import com.thingclips.smart.scene.model.condition.SceneCondition;
import com.thingclips.smart.sdk.bean.DeviceBean;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.List;

public class FireBaseDB {

    private final static String dbAddress = "https://checkin-62774-default-rtdb.asia-southeast1.firebasedatabase.app/";
    static FireBaseDB fireBaseDB;
    static FirebaseDatabase database;
    static PROJECT project;
    static DatabaseReference projectVariablesReference , devicesControlReference , templatesReference , devicesDataReference , moodsReference,moodsForManagementsReference;

    public FireBaseDB(PROJECT project) {
        FireBaseDB.database = FirebaseDatabase.getInstance(dbAddress);
        FireBaseDB.project = project;
    }

    public static FireBaseDB GetInstance(PROJECT project) {
        if (fireBaseDB == null) {
            fireBaseDB = new FireBaseDB(project);
        }
        return fireBaseDB;
    }
    public DatabaseReference getProjectVariablesReference() {
        if (projectVariablesReference == null) {
            projectVariablesReference = database.getReference(project.projectName+"/ProjectVariables");
        }
        return projectVariablesReference;
    }
    public DatabaseReference getDevicesControlReference() {
        if (devicesControlReference == null) {
            devicesControlReference = database.getReference(project.projectName+"/Devices");
        }
        return devicesControlReference;
    }
    public DatabaseReference getTemplatesReference() {
        if (templatesReference == null) {
            templatesReference = database.getReference(project.projectName+"/Templates");
        }
        return templatesReference;
    }
    public DatabaseReference getDevicesDataReference() {
        if (devicesDataReference == null) {
            devicesDataReference = database.getReference(project.projectName+"/DevicesData");
        }
        return devicesDataReference;
    }
    public DatabaseReference getMoodsReference() {
        if (moodsReference == null) {
            moodsReference = database.getReference(project.projectName+"/Moods");
        }
        return moodsReference;
    }
    public DatabaseReference makeRoomReference(Room room) {
        return database.getReference(project.projectName+"/Rooms/B"+room.building.buildingNo+"/F"+room.floor.floorNumber+"/R"+room.RoomNumber);
    }
    public DatabaseReference makeRoomMoodsReference(Room room) {
        return moodsReference.child(String.valueOf(room.RoomNumber));
    }
    public DatabaseReference makeRoomMoodsReference(String roomNumber) {
        return getMoodsReference().child(String.valueOf(roomNumber));
    }
    public DatabaseReference makeMoodReference(DatabaseReference roomMoodReference, Mood mood) {
        return roomMoodReference.child(mood.getName());
    }
    public DatabaseReference makeMoodReference(MoodUnderOperation mood) {
        DatabaseReference roomMoodsRef = makeRoomMoodsReference(mood.roomNumber);
        return roomMoodsRef.child(mood.name);
    }
    public DeviceBean getDeviceById(List<CheckinDevice> devices , String id) {
        for (CheckinDevice device :devices) {
            if (device.device.getDevId().equals(id)) {
                return device.device;
            }
        }
        return null;
    }
    public void writeMoodToFB(NormalScene scene,MoodUnderOperation mood) {
        DatabaseReference moodRef = makeMoodReference(mood);
        moodRef.child("id").setValue(scene.getId());
        moodRef.child("name").setValue(scene.getName());
        moodRef.child("homeId").setValue(mood.homeId);
        moodRef.child("matchType").setValue(scene.getMatchType());
        moodRef.child("isEnabled").setValue(scene.isEnabled());
        DatabaseReference conditionsRef = moodRef.child("conditions");
        if (scene.getConditions() != null) {
            for (int i = 0; i < scene.getConditions().size(); i++) {
                SceneCondition sc = scene.getConditions().get(i);
                DatabaseReference condRef = conditionsRef.child(String.valueOf(i + 1));
                Moods_EntityType entityType = Moods_Constants.getSceneConditionEntityType(sc);
                condRef.child("type").setValue(entityType.name);
                if (entityType == Moods_Constants.device) {
                    DeviceBean d = getDeviceById(MyApp.devices,sc.getEntityId());
                    if (d != null) {
                        Log.d("deviceName",d.getName());
                        condRef.child("deviceName").setValue(d.getName());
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
        if (scene.getActions() != null) {
            for (int i = 0; i < scene.getActions().size(); i++) {
                SceneAction st = scene.getActions().get(i);
                DatabaseReference taskRef = tasksRef.child(String.valueOf(i + 1));
                DeviceBean d = getDeviceById(MyApp.devices, st.getEntityId());
                if (d != null) {
                    Log.d("deviceName", d.getName());
                    taskRef.child("deviceName").setValue(d.getName());
                }
                taskRef.child("deviceId").setValue(st.getEntityId());
                Object[] keys = st.getExecutorProperty().keySet().toArray();
                Object[] values = st.getExecutorProperty().values().toArray();
                for (int j = 0; j < keys.length; j++) {
                    taskRef.child("dp").setValue(keys[j].toString().replaceAll("[^0-9]", ""));
                    taskRef.child("value").setValue(values[j]);
                }
            }
        }
    }
    public void setMoodEnabledOrDisabled(MoodUnderOperation mood,boolean status) {
        DatabaseReference roomMoodsRef = makeMoodReference(mood);
        roomMoodsRef.child("isEnabled").setValue(status);
    }
    public void removeMood(MoodUnderOperation mood) {
        DatabaseReference roomMoodsRef = makeMoodReference(mood);
        roomMoodsRef.removeValue();
    }
    public DatabaseReference getMoodsForManagementsReference() {
        if (moodsReference == null) {
            moodsForManagementsReference  = database.getReference(project.projectName+"/MoodsManagement/");
        }
        return moodsForManagementsReference;
    }

    public DatabaseReference getMoodUnderOperationReference(MoodUnderOperation mood) {
        return database.getReference(project.projectName+"/MoodsManagement/"+mood.name);
    }

}
