package com.ratco.checkin.Classes;

import com.google.firebase.database.DatabaseReference;
import com.google.firebase.database.FirebaseDatabase;
import com.ratco.checkin.App;

public class FireBaseDB {

    static FireBaseDB fireBaseDB;
    static FirebaseDatabase database;
    static Project project;
    static DatabaseReference projectVariablesReference , devicesControlReference , templatesReference , devicesDataReference , moodsReference;

    public FireBaseDB(Project project) {
        FireBaseDB.database = FirebaseDatabase.getInstance();
        FireBaseDB.project = project;
    }

    public static FireBaseDB GetInstance(Project project) {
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
        return database.getReference(project.projectName+"/Rooms/B"+room.Building+"/F"+room.Floor+"/"+room.fireNode());
    }
    public DatabaseReference makeRoomMoodsReference(Room room) {
        return moodsReference.child(String.valueOf(room.RoomNumber));
    }
    public DatabaseReference makeRoomMoodsReference(String roomNumber) {
        return getMoodsReference().child(String.valueOf(roomNumber));
    }
    public DatabaseReference makeMoodReference(DatabaseReference roomMoodReference,Mood mood) {
        return roomMoodReference.child(mood.getName());
    }
    public DatabaseReference makeMoodReference(Mood mood) {
        String roomNumber = mood.getName().replaceAll("^([0-9]+).*", "$1");
        DatabaseReference roomMoodsRef = makeRoomMoodsReference(roomNumber);
        return roomMoodsRef.child(mood.getName());
    }

    public void setMoodEnabledOrDisabled(Mood mood,boolean status) {
        DatabaseReference roomMoodsRef = makeMoodReference(mood);
        roomMoodsRef.child("isEnabled").setValue(status);
    }
    public void removeMood(Mood mood) {
        DatabaseReference roomMoodsRef = makeMoodReference(mood);
        roomMoodsRef.removeValue();
    }

}
