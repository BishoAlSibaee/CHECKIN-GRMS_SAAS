package com.ratco.checkin.Classes;

import android.util.Log;

import org.json.JSONArray;
import org.json.JSONException;
import org.json.JSONObject;

import java.util.ArrayList;
import java.util.List;
import java.util.Objects;

public class Floor {
    int id;
    int building_id;
    int floorNumber;
    int rooms;

    List<Suite> suites;
    List<Room> roomsList;



    public Floor(int id, int building_id, int floorNumber, int rooms) {
        this.id = id;
        this.building_id = building_id;
        this.floorNumber = floorNumber;
        this.rooms = rooms;
    }

    public Floor(JSONObject obj) {
        try {
            id = obj.getInt("id");
            building_id = obj.getInt("building_id");
            floorNumber = obj.getInt("floorNumber");
            Log.d("gettingBuildings", "floor "+floorNumber+" done");
            JSONArray roomsArr = obj.getJSONArray("rooms");
            roomsList = new ArrayList<>();
            for (int i=0;i<roomsArr.length();i++) {
                roomsList.add(new Room(roomsArr.getJSONObject(i)));
            }
            JSONArray suitesArr = obj.getJSONArray("suites");
            suites = new ArrayList<>();
            for (int i=0;i<suitesArr.length();i++) {
                suites.add(new Suite(suitesArr.getJSONObject(i)));
            }
        } catch (JSONException e) {
            Log.d("gettingBuildings", Objects.requireNonNull(e.getMessage()));
        }
    }
}
