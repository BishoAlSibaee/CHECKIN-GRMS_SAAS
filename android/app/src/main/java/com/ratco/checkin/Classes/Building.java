package com.ratco.checkin.Classes;

import android.util.Log;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;
import java.util.Objects;

public class Building {
    int id;
    int buildingNo;
    String buildingName;
    int floorsNumber;

    List<Floor> floors;

    public Building(int id, int buildingNo, String buildingName, int floorsNumber) {
        this.id = id;
        this.buildingNo = buildingNo;
        this.buildingName = buildingName;
        this.floorsNumber = floorsNumber;
    }

    public Building(JSONObject obj) {
        try {
            id = obj.getInt("id");
            buildingNo = obj.getInt("buildingNo");
            buildingName = obj.getString("buildingName");
            floorsNumber = obj.getInt("floorsNumber");
            floors = new ArrayList<>();
            JSONArray floorsArr = obj.getJSONArray("floors");
            for (int i = 0; i < floorsArr.length(); i++) {
                floors.add(new Floor(floorsArr.getJSONObject(i)));
            }
            Log.d("gettingBuildings", "building "+buildingNo+" done");
        } catch (JSONException e) {
            Log.d("gettingBuildings", Objects.requireNonNull(e.getMessage()));
        }
    }
}
