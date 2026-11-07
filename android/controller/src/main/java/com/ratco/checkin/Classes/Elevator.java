package com.ratco.checkin.Classes;

import org.json.JSONException;
import org.json.JSONObject;

public class Elevator {
    int id;
    int building_id;
    int number;
    String buildingName;
    int buildingNumber;

    public Elevator(int id, int building_id, int number, String buildingName, int buildingNumber) {
        this.id = id;
        this.building_id = building_id;
        this.number = number;
        this.buildingName = buildingName;
        this.buildingNumber = buildingNumber;
    }

    public Elevator(JSONObject obj) throws JSONException {
        int id = obj.getInt("id");
        int building_id = obj.getInt("building_id");
        int number = obj.getInt("number");
        String buildingName = obj.getString("buildingName");
        int buildingNumber = obj.getInt("buildingNumber");
    }
}
