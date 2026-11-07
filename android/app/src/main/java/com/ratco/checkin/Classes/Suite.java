package com.ratco.checkin.Classes;

import android.util.Log;

import org.json.JSONException;
import org.json.JSONObject;

import java.util.Objects;

public class Suite {
    int id;
    int SuiteNumber;
    String Rooms;
    String RoomsId;
    int Building;
    int BuildingId;
    int Floor;
    int FloorId;
    int Status;

    public Suite(int id, int suiteNumber, String rooms, String roomsId, int building, int buildingId, int floor, int floorId, int status) {
        this.id = id;
        SuiteNumber = suiteNumber;
        Rooms = rooms;
        RoomsId = roomsId;
        Building = building;
        BuildingId = buildingId;
        Floor = floor;
        FloorId = floorId;
        Status = status;
    }

    public Suite(JSONObject obj) {
        try {
            id = obj.getInt("id");
            SuiteNumber = obj.getInt("SuiteNumber");
            Rooms = obj.getString("Rooms");
            RoomsId = obj.getString("RoomsId");
            Building = obj.getInt("Building");
            BuildingId = obj.getInt("BuildingId");
            Floor = obj.getInt("Floor");
            FloorId = obj.getInt("FloorId");
            Status = obj.getInt("Status");
            Log.d("gettingBuildings", "suite "+SuiteNumber+" done");
        } catch (JSONException e) {
            Log.d("gettingBuildings", Objects.requireNonNull(e.getMessage()));
        }
    }
}
